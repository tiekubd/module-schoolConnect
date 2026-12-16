<?php
/*
School Connect - Mobile API Module
Copyright (C) 2026, High Point Education

Insights (module 1.16.27+): read-only attendance charts for staff.
Aggregates only, except the absent list, which needs the same permission as
Gibbon core v30's Attendance > Students Not Present, and the students-to-watch
list (1.16.28+), which follows Attendance > Consecutive Absences.

POST, JSON body {action, ...}. Actions:

  access     which Insights this person may see (the app shows the dashboard
             button only if `available` is true)
  registers  Insight 1: registers taken on `date` (default today), one entry
             per form group / class, for the donuts
  mix        Insight 2: attendance codes on `date` by year group (whole school)
             or by form group (a tutor's own groups)
  absent     Insight 2 drill-down: students absent on `date`; optional
             yearGroupID or formGroupID
  trends     Insight 3: weekly attendance rate over `range` ('term', the
             default, or 'year') up to `until` (default today)
  students   Insight 4 (1.16.28+): students with absent or late days over
             `range` ('weeks', the default: the 4 weeks to `until`, or
             'term'), most absences first
  markbook   Insight 7 (1.16.29+): this term's markbook columns by class
             (markbookClass: one class's columns)
  enrolment  Insight 8 (1.16.31+): current students by year group and form
             group, new this year, left this year, not returned from last
             year, with lists of new students and leavers
  behaviour  Insight 6 (1.16.30+): behaviour records over `range` ('weeks',
             the default: the 4 weeks to `until`, or 'term'): totals by
             type, week by week, by year group, and the students with
             records, most negative first
  admissions Insight 9 (1.16.33+): admission applications for this school
             year or the next (`schoolYearID`): by status, year group
             applied for, month received and milestone, with the list of
             applications; see the action for the definitions
  engagement Insight 11 (1.16.34+): parent engagement: families of this
             year's students who signed in (website or app) this term,
             earlier, never, or can't sign in; parent sign-ins week by week
             over 12 months; by form group; the list of families with their
             parents' last sign-in. See the action for the definitions
  planning   Insight 5 (1.16.30+): timetabled lessons with a lesson plan:
             this week and next (or, in a holiday, the last school week),
             this term week by week, by class and by teacher; see
             gibbonInsightsPlanningData() for the definitions

Definitions (checked against school data, December 2026):
  - A register is taken when it has a gibbonAttendanceLogFormGroup /
    gibbonAttendanceLogCourseClass row that day (core's Form Groups Not
    Registered, Classes Not Registered). A register's In / Out counts use each
    student's latest mark in that register.
  - Registers whose students are all off timetable that day (a special day of
    type Off Timetable), or that have no students, are left out, as core's
    Not Registered reports skip them.
  - A student's school attendance for a day is their LATEST mark that day,
    leaving out class registers unless Attendance setting "Count Class
    Attendance as School Attendance" is Y (core's Attendance Trends and
    Students Not Present). Core keeps the earlier mark when a register is
    re-saved with a different code, so only the latest is current.
    Present = latest mark is In, or a code with scope "Offsite - Left" (Left,
    Left - Early: they came in and went home). Absent = any other Out code.
    Ties on timestamp: the higher gibbonAttendanceLogPersonID.
  - Class rates (a teacher's classes) use class register marks only:
    In / (In + Out), one mark per student per lesson.
  - Trend weeks start on System Settings > First Day Of The Week; days the
    school is closed (outside terms, not a school day, School Closure) are
    left out. Students with no mark on a day are not in that day's rate.
  - Students to watch: an ABSENT day is a day whose latest mark is absent (as
    above, so Left is not an absence; core's Consecutive Absences counts it
    as one). A LATE day is a day that isn't absent and has at least one late
    mark (scope "Onsite - Late" or "Offsite - Late"), counted once per day
    (core's lateness count counts every late mark). The rate is absent days
    out of days with a mark. "In a row" is the run of absent days up to the
    student's latest marked day; days without a mark for them don't break
    it. Closed days are left out.

Who sees what (core's permissions for the matching reports, current role):
  registers  form groups: all with "Form Groups Not Registered", else those
             they tutor; classes: all with "Classes Not Registered", else
             those they teach
  mix        whole school by year group with "Students Not Present", else
             their tutor groups; absent: the same
  trends     school by year group with "Attendance Trends"; their tutor groups
             and the classes they teach for anyone who has them
  students   whole school with "Consecutive Absences", else their tutor groups
  markbook   all classes with View Markbook_allClassesAllData, else the
             classes they teach with View Markbook_myClasses
  enrolment  whole school with Form Group Summary or Age & Gender Summary
             (Students); the new-student and leaver lists also need
             Admissions > New Students / Left Students
  behaviour  whole school with View Behaviour Records_all, else the records
             they created (View or Manage Behaviour Records_my)
  admissions Admissions > Manage Applications (whole school); only shown
             when the school has at least one application
  engagement User Admin > Manage Families (whole school); only shown when a
             student enrolled this year belongs to a family
  planning   all classes and teachers with Lesson Planner_viewEditAllClasses
             or _viewOnly, else the classes they teach (no teacher list)
Staff roles only (role category Staff). The attendance insights need the
Attendance module active; markbook, planning, behaviour and enrolment do not.
*/

require_once __DIR__ . '/cors.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once __DIR__ . '/../../../config.php';

// ── Helpers ─────────────────────────────────────────────────────────────────

/** Core's isActionAccessible() for a role: an action of $module whose URLList holds $file. */
function gibbonInsightsCan(PDO $pdo, $roleID, string $module, string $file): bool
{
    static $cache = [];
    $key = "$roleID|$module|$file";
    if (isset($cache[$key])) return $cache[$key];
    $stmt = $pdo->prepare("SELECT 1 FROM gibbonAction
        JOIN gibbonModule ON (gibbonModule.gibbonModuleID = gibbonAction.gibbonModuleID)
        JOIN gibbonPermission ON (gibbonPermission.gibbonActionID = gibbonAction.gibbonActionID)
        WHERE gibbonAction.URLList LIKE :file AND gibbonPermission.gibbonRoleID = :role
        AND gibbonModule.name = :module AND gibbonModule.active = 'Y' LIMIT 1");
    $stmt->execute(['file' => '%' . $file . '%', 'role' => $roleID, 'module' => $module]);
    return $cache[$key] = (bool) $stmt->fetchColumn();
}

/** As gibbonInsightsCan, for a grouped action named in core (e.g. "View
 *  Markbook_allClassesAllData"), where several actions share one file. */
function gibbonInsightsCanAction(PDO $pdo, $roleID, string $module, string $action): bool
{
    static $cache = [];
    $key = "$roleID|$module|$action";
    if (isset($cache[$key])) return $cache[$key];
    $stmt = $pdo->prepare("SELECT 1 FROM gibbonAction
        JOIN gibbonModule ON (gibbonModule.gibbonModuleID = gibbonAction.gibbonModuleID)
        JOIN gibbonPermission ON (gibbonPermission.gibbonActionID = gibbonAction.gibbonActionID)
        WHERE gibbonAction.name = :action AND gibbonPermission.gibbonRoleID = :role
        AND gibbonModule.name = :module AND gibbonModule.active = 'Y' LIMIT 1");
    $stmt->execute(['action' => $action, 'role' => $roleID, 'module' => $module]);
    return $cache[$key] = (bool) $stmt->fetchColumn();
}

/** Markbook access (1.16.29+): 'all' with View Markbook_allClassesAllData,
 *  'own' with View Markbook_myClasses for someone who teaches classes this
 *  year, else ''. Also the classes they teach. */
function gibbonInsightsMarkbookAccess(PDO $pdo, array $u): array
{
    $role = $u['roleID'] ?? '';
    $stmt = $pdo->prepare("SELECT DISTINCT cc.gibbonCourseClassID
        FROM gibbonCourseClassPerson ccp
        JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = ccp.gibbonCourseClassID)
        JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE ccp.gibbonPersonID = :p AND ccp.role = 'Teacher' AND c.gibbonSchoolYearID = :year");
    $stmt->execute(['p' => $u['personID'], 'year' => $u['schoolYearID']]);
    $mine = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    if (gibbonInsightsCanAction($pdo, $role, 'Markbook', 'View Markbook_allClassesAllData')) $scope = 'all';
    elseif ($mine && gibbonInsightsCanAction($pdo, $role, 'Markbook', 'View Markbook_myClasses')) $scope = 'own';
    else $scope = '';
    return [$scope, $mine];
}

function gibbonInsightsIDs(array $ids): string
{
    $ids = array_map('intval', $ids);
    return $ids ? implode(',', $ids) : '0';
}

/** What this person may see, plus their own form groups and classes (IDs). */
function gibbonInsightsAccess(PDO $pdo, array $u): array
{
    $none = [
        'available' => false,
        'registers' => ['formGroups' => '', 'classes' => ''],
        'mix'       => '',
        'trends'    => ['school' => false, 'formGroups' => false, 'classes' => false],
        'students'  => '',
        'markbook'  => '',
        'planning'  => '',
        'behaviour' => '',
        'enrolment' => '',
        'admissions' => '',
        'engagement' => '',
        'myFormGroupIDs' => [], 'myClassIDs' => [], 'myMarkbookClassIDs' => [], 'myPlanningClassIDs' => [],
    ];
    if (($u['category'] ?? '') !== 'Staff' || empty($u['schoolYearID'])) return $none;
    [$none['markbook'], $none['myMarkbookClassIDs']] = gibbonInsightsMarkbookAccess($pdo, $u);
    [$none['planning'], $none['myPlanningClassIDs']] = gibbonInsightsPlanningAccess($pdo, $u);
    $none['behaviour'] = gibbonInsightsBehaviourAccess($pdo, $u);
    $none['enrolment'] = gibbonInsightsEnrolmentAccess($pdo, $u);
    $none['admissions'] = gibbonInsightsAdmissionsAccess($pdo, $u);
    $none['engagement'] = gibbonInsightsEngagementAccess($pdo, $u);
    $none['available'] = $none['markbook'] !== '' || $none['planning'] !== '' || $none['behaviour'] !== ''
        || $none['enrolment'] !== '' || $none['admissions'] !== '' || $none['engagement'] !== '';
    $active = $pdo->query("SELECT 1 FROM gibbonModule WHERE name = 'Attendance' AND active = 'Y'")->fetchColumn();
    if (!$active) return $none;  // Markbook, planning and behaviour may still be available

    $pid = $u['personID'];
    $year = $u['schoolYearID'];
    $role = $u['roleID'] ?? '';

    $stmt = $pdo->prepare("SELECT gibbonFormGroupID FROM gibbonFormGroup
        WHERE gibbonSchoolYearID = :year AND attendance = 'Y'
        AND :p IN (gibbonPersonIDTutor, gibbonPersonIDTutor2, gibbonPersonIDTutor3)");
    $stmt->execute(['year' => $year, 'p' => $pid]);
    $myFG = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $stmt = $pdo->prepare("SELECT DISTINCT cc.gibbonCourseClassID
        FROM gibbonCourseClassPerson ccp
        JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = ccp.gibbonCourseClassID)
        JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE ccp.gibbonPersonID = :p AND ccp.role = 'Teacher'
        AND c.gibbonSchoolYearID = :year AND cc.attendance = 'Y'");
    $stmt->execute(['p' => $pid, 'year' => $year]);
    $myCL = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));

    $fgAll    = gibbonInsightsCan($pdo, $role, 'Attendance', 'report_formGroupsNotRegistered_byDate.php');
    $clAll    = gibbonInsightsCan($pdo, $role, 'Attendance', 'report_courseClassesNotRegistered_byDate.php');
    $mixAll   = gibbonInsightsCan($pdo, $role, 'Attendance', 'report_studentsNotPresent_byDate.php');
    $trendAll = gibbonInsightsCan($pdo, $role, 'Attendance', 'report_graph_byType.php');
    $watchAll = gibbonInsightsCan($pdo, $role, 'Attendance', 'report_consecutiveAbsences.php');

    $out = [
        'registers' => [
            'formGroups' => $fgAll ? 'all' : ($myFG ? 'own' : ''),
            'classes'    => $clAll ? 'all' : ($myCL ? 'own' : ''),
        ],
        'mix'    => $mixAll ? 'all' : ($myFG ? 'own' : ''),
        'trends' => ['school' => $trendAll, 'formGroups' => (bool) $myFG, 'classes' => (bool) $myCL],
        'students' => $watchAll ? 'all' : ($myFG ? 'own' : ''),
        'markbook' => $none['markbook'],
        'planning' => $none['planning'],
        'behaviour' => $none['behaviour'],
        'enrolment' => $none['enrolment'],
        'admissions' => $none['admissions'],
        'engagement' => $none['engagement'],
        'myFormGroupIDs' => $myFG,
        'myClassIDs'     => $myCL,
        'myMarkbookClassIDs' => $none['myMarkbookClassIDs'],
        'myPlanningClassIDs' => $none['myPlanningClassIDs'],
    ];
    $out['available'] = $out['registers']['formGroups'] !== '' || $out['registers']['classes'] !== ''
        || $out['mix'] !== '' || in_array(true, $out['trends'], true) || $out['students'] !== ''
        || $out['markbook'] !== '' || $out['planning'] !== '' || $out['behaviour'] !== '' || $out['enrolment'] !== ''
        || $out['admissions'] !== '' || $out['engagement'] !== '';
    return $out;
}

/** The access answer the app sees (without the ID lists). */
function gibbonInsightsPublicAccess(array $a): array
{
    unset($a['myFormGroupIDs'], $a['myClassIDs'], $a['myMarkbookClassIDs'], $a['myPlanningClassIDs']);
    return $a;
}

/**
 * A column's name for the app: [full, short]. Column names hold 40
 * characters; when a name is exactly that long and its description starts
 * with it, the name was cut off from the description (e.g. long learning
 * objectives), so the full text is the description and the short form ends
 * with "…". Any other name is shown as it is.
 */
function gibbonInsightsColumnName(string $name, ?string $description): array
{
    $desc = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $description)));
    if (mb_strlen($name) === 40 && $desc !== '' && mb_strlen($desc) > 40 && mb_substr($desc, 0, 40) === $name) {
        return [mb_strimwidth($desc, 0, 200, '…'), rtrim($name) . '…'];
    }
    return [$name, $name];
}

/** The Markbook term: the latest term that has started (as Trends). */
function gibbonInsightsMarkbookTerm(PDO $pdo, $yearID, string $today): ?array
{
    $stmt = $pdo->prepare("SELECT gibbonSchoolYearTermID AS id, name, firstDay, lastDay FROM gibbonSchoolYearTerm
        WHERE gibbonSchoolYearID = ? AND firstDay <= ? ORDER BY firstDay DESC LIMIT 1");
    $stmt->execute([$yearID, $today]);
    $t = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$t) {  // before the first term: the first one
        $stmt = $pdo->prepare("SELECT gibbonSchoolYearTermID AS id, name, firstDay, lastDay FROM gibbonSchoolYearTerm
            WHERE gibbonSchoolYearID = ? ORDER BY firstDay LIMIT 1");
        $stmt->execute([$yearID]);
        $t = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    return $t ?: null;
}

/**
 * Markbook big picture for this term (module 1.16.29+), following Gibbon core's
 * Markbook (modules/Markbook/src/MarkbookView.php and markbook_view):
 *  - this term's columns: assigned to the term, or dated inside it;
 *  - MARKED column: complete = 'Y';
 *  - students: role Student, status Full, started and not left (core's class
 *    list), so marks of students who left the class don't count;
 *  - MISSING mark: a marked column and a student with no mark in it (no
 *    comment for a comment-only column), unless they joined the class after
 *    the complete date. Unlike core's red cell, the complete date need not
 *    have passed (teachers often set it to the last day of term);
 *  - AVERAGE by type: as core, marked columns on the default assessment scale
 *    if numeric, numeric marks only (raw marks / max when Use Raw Attainment
 *    is on), each column by its weighting when column weighting is on, else
 *    all the same; one average per student, then the mean over students.
 * Classes with no students, and classes not reportable, are left out.
 */
function gibbonInsightsMarkbookData(PDO $pdo, $yearID, ?array $term, ?array $ids, string $today): array
{
    $only = $ids === null ? '' : 'AND cc.gibbonCourseClassID IN (' . gibbonInsightsIDs($ids) . ')';
    $stmt = $pdo->prepare("SELECT cc.gibbonCourseClassID AS id, CONCAT(c.nameShort, '.', cc.nameShort) AS nameShort,
            c.name AS course
        FROM gibbonCourseClass cc JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE c.gibbonSchoolYearID = ? AND cc.reportable = 'Y' $only");
    $stmt->execute([$yearID]);
    $classes = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $classes[(int) $r['id']] = $r;
    if (!$classes) return ['classes' => [], 'detail' => [], 'percent' => false];
    $in = gibbonInsightsIDs(array_keys($classes));

    $teachers = [];
    $stmt = $pdo->query("SELECT DISTINCT ccp.gibbonCourseClassID, p.title, p.preferredName, p.surname
        FROM gibbonCourseClassPerson ccp JOIN gibbonPerson p ON (p.gibbonPersonID = ccp.gibbonPersonID)
        WHERE ccp.gibbonCourseClassID IN ($in) AND ccp.role = 'Teacher' AND p.status = 'Full'
        ORDER BY p.surname, p.preferredName");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $teachers[(int) $r['gibbonCourseClassID']][] = trim($r['preferredName'] . ' ' . $r['surname']);
    }

    $students = [];  // classID => personID => [dateEnrolled, person]
    $stmt = $pdo->prepare("SELECT ccp.gibbonCourseClassID, ccp.dateEnrolled, p.gibbonPersonID, p.firstName,
            p.preferredName, p.surname, p.image_240
        FROM gibbonCourseClassPerson ccp JOIN gibbonPerson p ON (p.gibbonPersonID = ccp.gibbonPersonID)
        WHERE ccp.gibbonCourseClassID IN ($in) AND ccp.role = 'Student' AND p.status = 'Full'
        AND (p.dateStart IS NULL OR p.dateStart <= :today) AND (p.dateEnd IS NULL OR p.dateEnd >= :today)");
    $stmt->execute(['today' => $today]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $students[(int) $r['gibbonCourseClassID']][(int) $r['gibbonPersonID']] = [$r['dateEnrolled'], $r];
    }

    $columns = [];  // classID => [column]
    if ($term) {
        $stmt = $pdo->prepare("SELECT m.gibbonMarkbookColumnID AS id, m.gibbonCourseClassID, m.name, m.description, m.type, m.date,
                m.complete, m.completeDate, m.attainment, m.gibbonScaleIDAttainment AS scaleID,
                m.attainmentWeighting AS weighting, m.attainmentRaw, m.attainmentRawMax
            FROM gibbonMarkbookColumn m
            WHERE m.gibbonCourseClassID IN ($in)
            AND (m.gibbonSchoolYearTermID = :term OR (m.date IS NOT NULL AND m.date BETWEEN :first AND :last))
            ORDER BY m.sequenceNumber, m.date, m.gibbonMarkbookColumnID");
        $stmt->execute(['term' => $term['id'], 'first' => $term['firstDay'], 'last' => $term['lastDay']]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $columns[(int) $r['gibbonCourseClassID']][] = $r;
    }

    $entries = [];  // columnID => personID => [value, raw, hasComment]
    $colIDs = [];
    foreach ($columns as $list) foreach ($list as $col) if ($col['complete'] === 'Y') $colIDs[] = (int) $col['id'];
    if ($colIDs) {
        $stmt = $pdo->query("SELECT gibbonMarkbookColumnID, gibbonPersonIDStudent, attainmentValue, attainmentValueRaw,
                (comment IS NOT NULL AND comment <> '') AS hasComment
            FROM gibbonMarkbookEntry WHERE gibbonMarkbookColumnID IN (" . gibbonInsightsIDs($colIDs) . ")");
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$cid, $pid, $v, $raw, $hasComment]) {
            $entries[(int) $cid][(int) $pid] = [(string) $v, $raw, (bool) $hasComment];
        }
    }

    $settings = [];
    foreach ($pdo->query("SELECT scope, name, value FROM gibbonSetting WHERE (scope = 'System' AND name = 'defaultAssessmentScale')
            OR (scope = 'Markbook' AND name IN ('enableColumnWeighting', 'enableRawAttainment'))")->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $settings[$r['name']] = $r['value'];
    }
    $defaultScale = (int) ($settings['defaultAssessmentScale'] ?? 0);
    $scale = $defaultScale ? $pdo->query("SELECT name, nameShort, `numeric` FROM gibbonScale WHERE gibbonScaleID = $defaultScale")->fetch(PDO::FETCH_ASSOC) : null;
    $numericScale = $scale && $scale['numeric'] === 'Y';
    // As core: averages show a % sign when the default scale is a percentage.
    $percent = $scale && (stripos($scale['name'], 'percent') !== false || $scale['nameShort'] === '%');
    $weighting = ($settings['enableColumnWeighting'] ?? 'N') === 'Y';
    $useRaw = ($settings['enableRawAttainment'] ?? 'N') === 'Y';

    $out = [];
    $detail = [];
    foreach ($classes as $id => $c) {
        $list = $students[$id] ?? [];
        if (!$list) continue;  // no students
        $cols = $columns[$id] ?? [];
        $marked = 0; $lastMarked = null; $due = 0; $missing = 0;
        $sums = [];  // type => personID => [weighted sum, weight]
        $colOut = [];
        $missingBy = [];  // personID => [column names]
        foreach ($cols as $col) {
            $cid = (int) $col['id'];
            [$fullName, $shortName] = gibbonInsightsColumnName($col['name'], $col['description']);
            $col['name'] = $shortName;
            $isMarked = $col['complete'] === 'Y';
            $colDue = 0; $colMissing = 0; $colSum = 0; $colN = 0;
            if ($isMarked) {
                $marked++;
                if ($col['completeDate'] && $col['completeDate'] > (string) $lastMarked) $lastMarked = $col['completeDate'];
                $averageable = $numericScale && (int) $col['scaleID'] === $defaultScale;
                $w = $weighting ? (float) $col['weighting'] : 1.0;
                foreach ($list as $pid => [$enrolled]) {
                    if ($enrolled && $col['completeDate'] && $enrolled > $col['completeDate']) continue;  // joined later
                    $colDue++;
                    [$v, $raw, $hasComment] = $entries[$cid][$pid] ?? ['', null, false];
                    $filled = $col['attainment'] === 'Y' ? $v !== '' : $hasComment;
                    if (!$filled) {
                        $colMissing++;
                        $missingBy[$pid][] = $col['name'];
                        continue;
                    }
                    if (!$averageable || !is_numeric(rtrim($v, '%'))) continue;
                    $value = (float) rtrim($v, '%');
                    if ($useRaw && strpos($v, '%') !== false && $col['attainmentRaw'] === 'Y'
                        && (float) $raw > 0 && (float) $col['attainmentRawMax'] > 0) {
                        $value = 100 * (float) $raw / (float) $col['attainmentRawMax'];
                    }
                    $colSum += $value; $colN++;
                    if ($w > 0) {
                        $sums[$col['type']][$pid][0] = ($sums[$col['type']][$pid][0] ?? 0) + $value * $w;
                        $sums[$col['type']][$pid][1] = ($sums[$col['type']][$pid][1] ?? 0) + $w;
                    }
                }
            }
            $due += $colDue; $missing += $colMissing;
            $colOut[] = [
                'id' => (string) $col['id'], 'name' => $fullName, 'type' => $col['type'], 'date' => $col['date'],
                'marked' => $isMarked, 'completeDate' => $isMarked ? $col['completeDate'] : null,
                'weighting' => $weighting && $col['weighting'] !== null ? (float) $col['weighting'] : null,
                'due' => $colDue, 'missing' => $colMissing,
                'average' => $colN ? round($colSum / $colN, 1) : null,
            ];
        }
        $averages = [];
        ksort($sums);
        foreach ($sums as $type => $byStudent) {
            $per = array_map(fn($x) => $x[0] / $x[1], array_filter($byStudent, fn($x) => $x[1] > 0));
            if ($per) $averages[] = ['type' => $type, 'average' => round(array_sum($per) / count($per), 1), 'students' => count($per)];
        }
        $out[] = [
            'id'         => (string) $id,
            'nameShort'  => $c['nameShort'],
            'course'     => $c['course'],
            'teachers'   => $teachers[$id] ?? [],
            'students'   => count($list),
            'columns'    => count($cols),
            'marked'     => $marked,
            'lastMarked' => $lastMarked,
            'due'        => $due,
            'missing'    => $missing,
            'averages'   => $averages,  // [{type, average, students}], numeric default scale only
        ];
        $miss = [];
        foreach ($missingBy as $pid => $names) {
            $p = $list[$pid][1];
            $miss[] = ['personID' => (string) $p['gibbonPersonID'], 'firstName' => $p['firstName'],
                'preferredName' => $p['preferredName'], 'surname' => $p['surname'], 'image_240' => $p['image_240'],
                'columns' => $names];
        }
        usort($miss, fn($a, $b) => [count($b['columns']), $a['surname'], $a['preferredName']]
            <=> [count($a['columns']), $b['surname'], $b['preferredName']]);
        $detail[$id] = ['columns' => $colOut, 'missingStudents' => $miss];
    }
    // Least complete first: classes with columns, by share marked, then most
    // missing marks; classes with no columns this term last.
    usort($out, function ($a, $b) {
        $ka = [$a['columns'] === 0 ? 1 : 0, $a['columns'] ? $a['marked'] / $a['columns'] : 0, -$a['missing'], $a['nameShort']];
        $kb = [$b['columns'] === 0 ? 1 : 0, $b['columns'] ? $b['marked'] / $b['columns'] : 0, -$b['missing'], $b['nameShort']];
        return $ka <=> $kb;
    });
    return ['classes' => $out, 'detail' => $detail, 'percent' => $percent];
}

/** Lesson planning access (1.16.30+), following the Planner's grouped
 *  actions (planner.php): 'all' with Lesson Planner_viewEditAllClasses or
 *  Lesson Planner_viewOnly (all classes), 'own' with
 *  Lesson Planner_viewAllEditMyClasses or _viewMyClasses for someone who
 *  teaches classes this year, else ''. Also the classes they teach. */
function gibbonInsightsPlanningAccess(PDO $pdo, array $u): array
{
    $role = $u['roleID'] ?? '';
    $stmt = $pdo->prepare("SELECT DISTINCT cc.gibbonCourseClassID
        FROM gibbonCourseClassPerson ccp
        JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = ccp.gibbonCourseClassID)
        JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE ccp.gibbonPersonID = :p AND ccp.role = 'Teacher' AND c.gibbonSchoolYearID = :year");
    $stmt->execute(['p' => $u['personID'], 'year' => $u['schoolYearID']]);
    $mine = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    if (gibbonInsightsCanAction($pdo, $role, 'Planner', 'Lesson Planner_viewEditAllClasses')
        || gibbonInsightsCanAction($pdo, $role, 'Planner', 'Lesson Planner_viewOnly')) $scope = 'all';
    elseif ($mine && (gibbonInsightsCanAction($pdo, $role, 'Planner', 'Lesson Planner_viewAllEditMyClasses')
        || gibbonInsightsCanAction($pdo, $role, 'Planner', 'Lesson Planner_viewMyClasses'))) $scope = 'own';
    else $scope = '';
    return [$scope, $mine];
}

/** Enrolment access (1.16.31+), following the Students and Admissions
 *  reports: 'all' with Form Group Summary or Age & Gender Summary (Students),
 *  else ''. The lists of new students and leavers each also need the
 *  Admissions report (New Students / Left Students), checked in the action. */
function gibbonInsightsEnrolmentAccess(PDO $pdo, array $u): string
{
    $role = $u['roleID'] ?? '';
    return gibbonInsightsCanAction($pdo, $role, 'Students', 'Form Group Summary')
        || gibbonInsightsCanAction($pdo, $role, 'Students', 'Age & Gender Summary') ? 'all' : '';
}

/** Admissions access (1.16.33+): 'all' with Admissions > Manage
 *  Applications, else ''. Also '' when the school has no applications at all
 *  (schools that don't take applications in Gibbon don't get an empty tab). */
function gibbonInsightsAdmissionsAccess(PDO $pdo, array $u): string
{
    if (!gibbonInsightsCanAction($pdo, $u['roleID'] ?? '', 'Admissions', 'Manage Applications')) return '';
    try {
        $any = $pdo->query("SELECT 1 FROM gibbonAdmissionsApplication a
            JOIN gibbonForm f ON (f.gibbonFormID = a.gibbonFormID AND f.type = 'Application')
            LIMIT 1")->fetchColumn();
    } catch (PDOException $e) {
        return '';  // no admissions tables
    }
    return $any ? 'all' : '';
}

/** Parent engagement access (1.16.34+): 'all' with User Admin > Manage
 *  Families (the insight lists parents by name), else ''. Also '' when no
 *  student enrolled this year belongs to a family. */
function gibbonInsightsEngagementAccess(PDO $pdo, array $u): string
{
    if (!gibbonInsightsCanAction($pdo, $u['roleID'] ?? '', 'User Admin', 'Manage Families')) return '';
    $stmt = $pdo->prepare("SELECT 1 FROM gibbonStudentEnrolment se
        JOIN gibbonFamilyChild fc ON (fc.gibbonPersonID = se.gibbonPersonID)
        WHERE se.gibbonSchoolYearID = ? LIMIT 1");
    $stmt->execute([$u['schoolYearID']]);
    return $stmt->fetchColumn() ? 'all' : '';
}

/** Behaviour access (1.16.30+), following the Behaviour module's grouped
 *  actions: 'all' with View Behaviour Records_all (behaviour_view.php: every
 *  student), 'own' with View Behaviour Records_my or Manage Behaviour
 *  Records_my (the records they created), else ''. */
function gibbonInsightsBehaviourAccess(PDO $pdo, array $u): string
{
    $role = $u['roleID'] ?? '';
    if (gibbonInsightsCanAction($pdo, $role, 'Behaviour', 'View Behaviour Records_all')) return 'all';
    if (gibbonInsightsCanAction($pdo, $role, 'Behaviour', 'View Behaviour Records_my')
        || gibbonInsightsCanAction($pdo, $role, 'Behaviour', 'Manage Behaviour Records_my')) return 'own';
    return '';
}

/**
 * Lesson planning (module 1.16.30+). Definitions, from Gibbon core and checked
 * on Stepping Stones' data (December 2026):
 *  - TIMETABLED LESSON: a class in a timetable period on a date
 *    (gibbonTTDayRowClass x gibbonTTDayDate) of an active timetable of the
 *    year, on an open day (in a term, a school day of the week, not a School
 *    Closure), not a special day with Cancel Classes (core 30's Timetable),
 *    and the class not wholly off timetable (it has students that day and all
 *    are in an Off Timetable day's groups: getIsClassOffTimetableByDate).
 *  - PLANNED: a lesson plan for the class that day whose times overlap the
 *    lesson. Core matches plans to periods by exact start and end time, but
 *    teachers often write one plan for a double period, or other times; a
 *    plan whose end is not after its start (12:45-01:30) counts from its
 *    start. HOMEWORK: an overlapping plan has homework set.
 *  - A lesson's TEACHERS: class role Teacher, status Full, not excused from
 *    that period (gibbonTTDayRowClassException); a shared lesson counts for
 *    each teacher.
 *  - Weeks start on First Day Of The Week. TERM = latest term started (else
 *    the first); "term" counts are lessons from its first day to today.
 *  - Weeks shown: this week and next week while there are lessons; in a
 *    holiday, the last week with lessons (kind 'last').
 * $ids: null for all classes, else these classes.
 */
function gibbonInsightsPlanningData(PDO $pdo, $yearID, ?array $ids, string $today): array
{
    $term = gibbonInsightsMarkbookTerm($pdo, $yearID, $today);
    $empty = ['term' => $term, 'weeks' => [], 'trend' => [],
        'summary' => ['lessons' => 0, 'planned' => 0, 'homework' => 0], 'classes' => [], 'teachers' => []];
    if (!$term) return $empty;

    $firstDay = gibbonConnectFirstDayOfWeek($pdo);
    $weekOf = function (string $d) use ($firstDay): string {
        return gibbonConnectWeekStartFor(new DateTime($d), $firstDay)->format('Y-m-d');
    };
    $thisWeek = $weekOf($today);
    $nextWeek = (new DateTime($thisWeek))->modify('+7 days')->format('Y-m-d');
    $from = $term['firstDay'];
    $to = (new DateTime($nextWeek))->modify('+6 days')->format('Y-m-d');
    if ($to < $from) return $empty;

    // Days with classes: open days, less Cancel Classes days.
    $dates = [];
    for ($d = new DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) $dates[] = $d->format('Y-m-d');
    $open = gibbonInsightsOpenDates($pdo, $yearID, $dates);
    $stmt = $pdo->prepare("SELECT DISTINCT date FROM gibbonSchoolYearSpecialDay WHERE cancelClasses = 'Y' AND date BETWEEN ? AND ?");
    $stmt->execute([$from, $to]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $d) unset($open[$d]);

    $only = $ids === null ? '' : 'AND rc.gibbonCourseClassID IN (' . gibbonInsightsIDs($ids) . ')';
    $stmt = $pdo->prepare("SELECT rc.gibbonTTDayRowClassID AS slot, rc.gibbonCourseClassID AS class, dd.date,
            cr.timeStart, cr.timeEnd
        FROM gibbonTTDayDate dd
        JOIN gibbonTTDay d ON (d.gibbonTTDayID = dd.gibbonTTDayID)
        JOIN gibbonTT tt ON (tt.gibbonTTID = d.gibbonTTID AND tt.gibbonSchoolYearID = :year AND tt.active = 'Y')
        JOIN gibbonTTDayRowClass rc ON (rc.gibbonTTDayID = d.gibbonTTDayID)
        JOIN gibbonTTColumnRow cr ON (cr.gibbonTTColumnRowID = rc.gibbonTTColumnRowID)
        WHERE dd.date BETWEEN :from AND :to $only
        ORDER BY dd.date, cr.timeStart");
    $stmt->execute(['year' => $yearID, 'from' => $from, 'to' => $to]);
    $lessons = array_filter($stmt->fetchAll(PDO::FETCH_ASSOC), fn($l) => isset($open[$l['date']]));
    if (!$lessons) return $empty;

    // Classes wholly off timetable, on Off Timetable days.
    $off = [];  // date => [classID => true]
    $stmt = $pdo->prepare("SELECT DISTINCT date FROM gibbonSchoolYearSpecialDay WHERE type = 'Off Timetable' AND date BETWEEN ? AND ?");
    $stmt->execute([$from, $to]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $date) {
        if (!isset($open[$date])) continue;
        $s = $pdo->prepare("SELECT ccp.gibbonCourseClassID AS id, COUNT(*) AS total,
                SUM(" . GIBBON_INSIGHTS_ON_TIMETABLE . ") AS onTimetable
            FROM gibbonCourseClassPerson ccp
            JOIN gibbonPerson p ON (p.gibbonPersonID = ccp.gibbonPersonID)
            JOIN gibbonStudentEnrolment se ON (se.gibbonPersonID = p.gibbonPersonID AND se.gibbonSchoolYearID = :year)
            WHERE ccp.role = 'Student' AND " . GIBBON_INSIGHTS_ACTIVE . "
            GROUP BY ccp.gibbonCourseClassID");
        $s->execute(['year' => $yearID, 'date' => $date]);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if ((int) $r['total'] > 0 && (int) $r['onTimetable'] === 0) $off[$date][(int) $r['id']] = true;
        }
    }

    // Plans, by class and date: [start, effective end, homework].
    $onlyP = $ids === null ? '' : 'AND gibbonCourseClassID IN (' . gibbonInsightsIDs($ids) . ')';
    $stmt = $pdo->prepare("SELECT gibbonCourseClassID AS class, date, timeStart, timeEnd, homework
        FROM gibbonPlannerEntry WHERE date BETWEEN ? AND ? AND timeStart IS NOT NULL $onlyP");
    $stmt->execute([$from, $to]);
    $plans = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $p) {
        $end = ($p['timeEnd'] !== null && $p['timeEnd'] > $p['timeStart'])
            ? $p['timeEnd'] : date('H:i:s', strtotime('2000-01-01 ' . $p['timeStart']) + 60);
        $plans[(int) $p['class'] . '|' . $p['date']][] = [$p['timeStart'], $end, $p['homework'] === 'Y'];
    }

    // Classes, their teachers, and periods teachers are excused from.
    $onlyC = $ids === null ? '' : 'AND cc.gibbonCourseClassID IN (' . gibbonInsightsIDs($ids) . ')';
    $stmt = $pdo->prepare("SELECT cc.gibbonCourseClassID AS id, CONCAT(c.nameShort, '.', cc.nameShort) AS nameShort,
            c.name AS course
        FROM gibbonCourseClass cc JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE c.gibbonSchoolYearID = ? $onlyC");
    $stmt->execute([$yearID]);
    $classInfo = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $classInfo[(int) $r['id']] = $r;

    $stmt = $pdo->prepare("SELECT ccp.gibbonCourseClassID AS class, p.gibbonPersonID AS id, p.preferredName, p.surname
        FROM gibbonCourseClassPerson ccp
        JOIN gibbonPerson p ON (p.gibbonPersonID = ccp.gibbonPersonID)
        JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = ccp.gibbonCourseClassID)
        JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE c.gibbonSchoolYearID = ? AND ccp.role = 'Teacher' AND p.status = 'Full' $onlyC
        ORDER BY p.surname, p.preferredName");
    $stmt->execute([$yearID]);
    $teachersOf = [];  // classID => [personID => true]
    $people = [];      // personID => [preferredName, surname]
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
        $teachersOf[(int) $r['class']][(int) $r['id']] = true;
        $people[(int) $r['id']] = [$r['preferredName'], $r['surname']];
    }
    $stmt = $pdo->prepare("SELECT x.gibbonTTDayRowClassID AS slot, x.gibbonPersonID AS id
        FROM gibbonTTDayRowClassException x
        JOIN gibbonTTDayRowClass rc ON (rc.gibbonTTDayRowClassID = x.gibbonTTDayRowClassID)
        JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = rc.gibbonCourseClassID)
        JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
        WHERE c.gibbonSchoolYearID = ? $onlyC");
    $stmt->execute([$yearID]);
    $excused = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $excused[(int) $r['slot'] . '|' . (int) $r['id']] = true;

    // Count.
    $zero = ['lessons' => 0, 'planned' => 0, 'homework' => 0];
    $add = function (array &$t, bool $planned, bool $hw) {
        $t['lessons']++;
        if ($planned) $t['planned']++;
        if ($hw) $t['homework']++;
    };
    $weeks = [];    // weekStart => counts + start/end dates
    $classes = [];  // classID => ['term' => counts, 'weeks' => [weekStart => counts], 'nextUnplanned' => date]
    $teachers = []; // personID => ['term' => counts, 'weeks' => [...], 'classes' => [id => true]]
    foreach ($lessons as $l) {
        $cid = (int) $l['class'];
        if (isset($off[$l['date']][$cid])) continue;
        $planned = false; $hw = false;
        foreach ($plans[$cid . '|' . $l['date']] ?? [] as [$ps, $pe, $ph]) {
            if ($ps < $l['timeEnd'] && $pe > $l['timeStart']) {
                $planned = true;
                if ($ph) $hw = true;
            }
        }
        $w = $weekOf($l['date']);
        $toDate = $l['date'] <= $today;
        if (!isset($weeks[$w])) $weeks[$w] = $zero + ['start' => $l['date'], 'end' => $l['date']];
        $add($weeks[$w], $planned, $hw);
        $weeks[$w]['end'] = max($weeks[$w]['end'], $l['date']);

        if (!isset($classes[$cid])) $classes[$cid] = ['term' => $zero, 'weeks' => [], 'nextUnplanned' => null];
        $c = &$classes[$cid];
        if ($toDate) $add($c['term'], $planned, $hw);
        if (!isset($c['weeks'][$w])) $c['weeks'][$w] = $zero;
        $add($c['weeks'][$w], $planned, $hw);
        if (!$planned && $l['date'] >= $today && ($c['nextUnplanned'] === null || $l['date'] < $c['nextUnplanned'])) {
            $c['nextUnplanned'] = $l['date'];
        }
        unset($c);

        foreach (array_keys($teachersOf[$cid] ?? []) as $pid) {
            if (isset($excused[(int) $l['slot'] . '|' . $pid])) continue;
            if (!isset($teachers[$pid])) $teachers[$pid] = ['term' => $zero, 'weeks' => [], 'classes' => []];
            $t = &$teachers[$pid];
            $t['classes'][$cid] = true;
            if ($toDate) $add($t['term'], $planned, $hw);
            if (!isset($t['weeks'][$w])) $t['weeks'][$w] = $zero;
            $add($t['weeks'][$w], $planned, $hw);
            unset($t);
        }
    }
    ksort($weeks);

    // Weeks to show.
    $shown = [];
    if (isset($weeks[$thisWeek])) {
        $shown[$thisWeek] = 'this';
        if (isset($weeks[$nextWeek])) $shown[$nextWeek] = 'next';
    } elseif (isset($weeks[$nextWeek])) {
        $shown[$nextWeek] = 'next';
    } else {
        $past = array_filter(array_keys($weeks), fn($w) => $w < $thisWeek);
        if ($past) $shown[max($past)] = 'last';
    }
    $weekCounts = function (array $byWeek) use ($shown, $zero): array {
        $out = [];
        foreach (array_keys($shown) as $w) $out[] = $byWeek[$w] ?? $zero;
        return $out;
    };
    $pct = fn(array $t) => $t['lessons'] ? $t['planned'] / $t['lessons'] : 2;  // no lessons: last

    $outClasses = [];
    foreach ($classes as $cid => $c) {
        $names = [];
        foreach (array_keys($teachersOf[$cid] ?? []) as $pid) $names[] = $people[$pid][0] . ' ' . $people[$pid][1];
        $outClasses[] = [
            'id' => (string) $cid,
            'nameShort' => $classInfo[$cid]['nameShort'] ?? (string) $cid,
            'course' => $classInfo[$cid]['course'] ?? '',
            'teachers' => implode(', ', $names),
            'term' => $c['term'],
            'weeks' => $weekCounts($c['weeks']),
            'nextUnplanned' => $c['nextUnplanned'],
        ];
    }
    usort($outClasses, fn($a, $b) => [$pct($a['term']), $a['nameShort']] <=> [$pct($b['term']), $b['nameShort']]);

    $outTeachers = [];
    foreach ($teachers as $pid => $t) {
        $outTeachers[] = [
            'id' => (string) $pid,
            'name' => $people[$pid][0] . ' ' . $people[$pid][1],
            'preferredName' => $people[$pid][0],
            'surname' => $people[$pid][1],
            'classes' => count($t['classes']),
            'term' => $t['term'],
            'weeks' => $weekCounts($t['weeks']),
        ];
    }
    usort($outTeachers, fn($a, $b) => [$pct($a['term']), $a['surname'], $a['preferredName']] <=> [$pct($b['term']), $b['surname'], $b['preferredName']]);

    $summary = $zero;
    foreach ($classes as $c) foreach ($c['term'] as $k => $v) $summary[$k] += $v;

    $outWeeks = [];
    foreach ($shown as $w => $kind) {
        $outWeeks[] = ['kind' => $kind, 'start' => $weeks[$w]['start'], 'end' => $weeks[$w]['end'],
            'lessons' => $weeks[$w]['lessons'], 'planned' => $weeks[$w]['planned'], 'homework' => $weeks[$w]['homework']];
    }
    $trend = [];
    foreach ($weeks as $w => $v) {
        $trend[] = ['week' => $w, 'start' => $v['start'], 'end' => $v['end'],
            'lessons' => $v['lessons'], 'planned' => $v['planned'], 'homework' => $v['homework']];
    }

    return ['term' => $term, 'weeks' => $outWeeks, 'trend' => $trend, 'summary' => $summary,
        'classes' => $outClasses, 'teachers' => $outTeachers];
}

/** First and last day of the selected school year. */
function gibbonInsightsYear(PDO $pdo, $yearID): array
{
    $stmt = $pdo->prepare("SELECT firstDay, lastDay FROM gibbonSchoolYear WHERE gibbonSchoolYearID = ?");
    $stmt->execute([$yearID]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: ['firstDay' => date('Y-m-d'), 'lastDay' => date('Y-m-d')];
}

/**
 * The day asked for: $input[$key] if valid, else today. Never after today
 * (attendance can't be taken ahead) and kept within the selected school year.
 */
function gibbonInsightsDate(array $input, string $key, array $year): string
{
    $today = date('Y-m-d');
    $d = (string) ($input[$key] ?? '');
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !strtotime($d)) $d = $today;
    if ($d > $today) $d = $today;
    if ($d > $year['lastDay']) $d = $year['lastDay'];
    if ($d < $year['firstDay']) $d = $year['firstDay'];
    return $d;
}

/**
 * The dates from $dates on which the school is open, as a set. Same rules
 * as attendance.php's gibbonConnectOpenDates() (core's isSchoolOpen): inside
 * a term of the year, a school day of the week, not a School Closure.
 */
function gibbonInsightsOpenDates(PDO $pdo, $schoolYearID, array $dates): array
{
    if (!$dates) return [];
    $terms = $pdo->prepare("SELECT firstDay, lastDay FROM gibbonSchoolYearTerm WHERE gibbonSchoolYearID = ?");
    $terms->execute([$schoolYearID]);
    $terms = $terms->fetchAll(PDO::FETCH_ASSOC);
    $schoolDays = array_flip($pdo->query("SELECT nameShort FROM gibbonDaysOfWeek WHERE schoolDay = 'Y'")->fetchAll(PDO::FETCH_COLUMN));
    $closed = $pdo->prepare("SELECT date FROM gibbonSchoolYearSpecialDay WHERE type = 'School Closure' AND date BETWEEN ? AND ?");
    $closed->execute([min($dates), max($dates)]);
    $closed = array_flip($closed->fetchAll(PDO::FETCH_COLUMN));
    $open = [];
    foreach ($dates as $d) {
        $inTerm = false;
        foreach ($terms as $t) {
            if ($d >= $t['firstDay'] && $d <= $t['lastDay']) { $inTerm = true; break; }
        }
        if ($inTerm && isset($schoolDays[date('D', strtotime($d))]) && !isset($closed[$d])) $open[$d] = true;
    }
    return $open;
}

function gibbonInsightsCountClass(PDO $pdo): bool
{
    $stmt = $pdo->prepare("SELECT value FROM gibbonSetting WHERE scope = 'Attendance' AND name = 'countClassAsSchool'");
    $stmt->execute();
    return $stmt->fetchColumn() === 'Y';
}

/** Students counted on :date (status Full, within their start and end dates); alias p. */
const GIBBON_INSIGHTS_ACTIVE = "p.status = 'Full'
    AND (p.dateStart IS NULL OR p.dateStart <= :date)
    AND (p.dateEnd IS NULL OR p.dateEnd >= :date)";

/** Not off timetable on :date (core's SchoolYearSpecialDayGateway); alias se. */
const GIBBON_INSIGHTS_ON_TIMETABLE = "NOT EXISTS (SELECT 1 FROM gibbonSchoolYearSpecialDay sd
    WHERE sd.date = :date AND sd.type = 'Off Timetable'
    AND (FIND_IN_SET(se.gibbonYearGroupID, sd.gibbonYearGroupIDList)
      OR FIND_IN_SET(se.gibbonFormGroupID, sd.gibbonFormGroupIDList)))";

/** SQL condition: mark l2 counts as school attendance. */
function gibbonInsightsContext(bool $countClass, string $alias): string
{
    return $countClass ? '1=1' : "$alias.context <> 'Class'";
}

/** SQL: l.gibbonAttendanceLogPersonID is the student's latest school mark on l.date. */
function gibbonInsightsLatestCondition(bool $countClass): string
{
    return "l.gibbonAttendanceLogPersonID = (
        SELECT l2.gibbonAttendanceLogPersonID FROM gibbonAttendanceLogPerson l2
        WHERE l2.gibbonPersonID = l.gibbonPersonID AND l2.date = l.date
        AND " . gibbonInsightsContext($countClass, 'l2') . "
        ORDER BY l2.timestampTaken DESC, l2.gibbonAttendanceLogPersonID DESC
        LIMIT 1)";
}

/** SQL: 1 if mark l counts as present (In, or a Left code), else 0. */
const GIBBON_INSIGHTS_PRESENT = "(l.direction = 'In' OR EXISTS (SELECT 1 FROM gibbonAttendanceCode ac
    WHERE ac.name = l.type AND ac.scope = 'Offsite - Left'))";

/**
 * SQL derived table (gibbonPersonID, date, wasIn): each student's latest
 * school mark per day between :rangeStart and :rangeEnd. Same result as the
 * correlated "ORDER BY timestampTaken DESC, ID DESC LIMIT 1" (steps 2–3 of
 * the verification SQL), done set-wise so a whole year stays fast: latest
 * timestamp per student and day, then the highest ID at that timestamp.
 * A missing timestamp sorts first, as in ORDER BY ... DESC.
 */
function gibbonInsightsLatestMarks(bool $countClass): string
{
    $ctx1 = gibbonInsightsContext($countClass, 'l1');
    $ctx0 = gibbonInsightsContext($countClass, 'l0');
    return "(SELECT x.gibbonPersonID, x.date, " . GIBBON_INSIGHTS_PRESENT . " AS wasIn
        FROM (
            SELECT l1.gibbonPersonID, l1.date, MAX(l1.gibbonAttendanceLogPersonID) AS id
            FROM gibbonAttendanceLogPerson l1
            JOIN (
                SELECT l0.gibbonPersonID, l0.date, MAX(COALESCE(l0.timestampTaken, '1970-01-02')) AS ts
                FROM gibbonAttendanceLogPerson l0
                WHERE l0.date BETWEEN :rangeStart AND :rangeEnd AND $ctx0
                GROUP BY l0.gibbonPersonID, l0.date
            ) m ON (m.gibbonPersonID = l1.gibbonPersonID AND m.date = l1.date
                AND COALESCE(l1.timestampTaken, '1970-01-02') = m.ts)
            WHERE l1.date BETWEEN :rangeStart AND :rangeEnd AND $ctx1
            GROUP BY l1.gibbonPersonID, l1.date
        ) x
        JOIN gibbonAttendanceLogPerson l ON (l.gibbonAttendanceLogPersonID = x.id))";
}

/** Adds weekly totals to $series[id]['days'][date] = [present, absent]. */
function gibbonInsightsWeekly(array $series, array $weeks, array $weekOf): array
{
    $out = [];
    foreach ($series as $s) {
        $byWeek = array_fill_keys(array_keys($weeks), [0, 0]);
        foreach ($s['days'] as $date => [$present, $absent]) {
            if (!isset($weekOf[$date])) continue;  // closed day
            $byWeek[$weekOf[$date]][0] += $present;
            $byWeek[$weekOf[$date]][1] += $absent;
        }
        $students = gibbonInsightsWeeklyStudents([$s], $weeks, $weekOf);
        $rates = [];
        $i = 0;
        foreach ($byWeek as [$present, $absent]) {
            $rates[] = [
                'present'  => $present,
                'absent'   => $absent,
                'rate'     => ($present + $absent) > 0 ? round(100 * $present / ($present + $absent), 1) : null,
                'students' => $students[$i++],  // different students marked that week (1.16.29+)
            ];
        }
        unset($s['days'], $s['seq'], $s['people']);
        $s['weeks'] = $rates;
        $out[] = $s;
    }
    return $out;
}

/** Different students marked each week across the given series: their
 *  'people' [date => [personID => true]], one count per week. */
function gibbonInsightsWeeklyStudents(array $series, array $weeks, array $weekOf): array
{
    $byWeek = array_fill_keys(array_keys($weeks), []);
    foreach ($series as $s) {
        foreach ($s['people'] ?? [] as $date => $ids) {
            if (!isset($weekOf[$date])) continue;  // closed day
            $byWeek[$weekOf[$date]] += $ids;
        }
    }
    return array_values(array_map('count', $byWeek));
}

// ── Request ─────────────────────────────────────────────────────────────────

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$input  = json_decode(file_get_contents('php://input'), true) ?: [];
$action = trim((string) ($input['action'] ?? ''));

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES => true]
    );
    // Emulated prepares (PDO's MySQL default, set here explicitly) let a named
    // parameter such as :date appear more than once in one statement.

    require_once __DIR__ . '/auth.php';
    $authUser = gibbonConnectRequireAuth($pdo);
    $access = gibbonInsightsAccess($pdo, $authUser);
    $yearID = $authUser['schoolYearID'];

    if ($action === 'access') {
        echo json_encode(['success' => true] + gibbonInsightsPublicAccess($access));
        exit;
    }

    if (!$access['available']) {
        echo json_encode(['success' => false, 'message' => "You don't have access to Insights."]);
        exit;
    }

    $year = gibbonInsightsYear($pdo, $yearID);
    $countClass = gibbonInsightsCountClass($pdo);

    // ── REGISTERS (Insight 1) ─────────────────────────────────────────────
    if ($action === 'registers') {
        $date = gibbonInsightsDate($input, 'date', $year);
        $open = isset(gibbonInsightsOpenDates($pdo, $yearID, [$date])[$date]);
        $formGroups = [];
        $classes = [];
        $scopeFG = $access['registers']['formGroups'];
        $scopeCL = $access['registers']['classes'];

        if ($open && $scopeFG !== '') {
            $own = $scopeFG === 'own' ? 'AND fg.gibbonFormGroupID IN (' . gibbonInsightsIDs($access['myFormGroupIDs']) . ')' : '';
            $stmt = $pdo->prepare("SELECT
                    fg.gibbonFormGroupID AS id, fg.nameShort, fg.name,
                    (SELECT COUNT(*) FROM gibbonStudentEnrolment se JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
                        WHERE se.gibbonFormGroupID = fg.gibbonFormGroupID AND se.gibbonSchoolYearID = :year
                        AND " . GIBBON_INSIGHTS_ACTIVE . ") AS students,
                    (SELECT COUNT(*) FROM gibbonStudentEnrolment se JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
                        WHERE se.gibbonFormGroupID = fg.gibbonFormGroupID AND se.gibbonSchoolYearID = :year
                        AND " . GIBBON_INSIGHTS_ACTIVE . " AND " . GIBBON_INSIGHTS_ON_TIMETABLE . ") AS onTimetable,
                    EXISTS (SELECT 1 FROM gibbonAttendanceLogFormGroup lfg
                        WHERE lfg.gibbonFormGroupID = fg.gibbonFormGroupID AND lfg.date = :date) AS taken,
                    (SELECT GROUP_CONCAT(CONCAT(t.preferredName, ' ', t.surname)
                            ORDER BY t.gibbonPersonID = fg.gibbonPersonIDTutor DESC, t.surname SEPARATOR ', ')
                        FROM gibbonPerson t
                        WHERE t.gibbonPersonID IN (fg.gibbonPersonIDTutor, fg.gibbonPersonIDTutor2, fg.gibbonPersonIDTutor3)
                    ) AS staff,
                    COALESCE(SUM(l.direction = 'In'), 0)  AS inCount,
                    COALESCE(SUM(l.direction = 'Out'), 0) AS outCount
                FROM gibbonFormGroup fg
                LEFT JOIN gibbonAttendanceLogPerson l ON (
                    l.context = 'Form Group' AND l.gibbonFormGroupID = fg.gibbonFormGroupID AND l.date = :date
                    AND l.gibbonAttendanceLogPersonID = (
                        SELECT MAX(l2.gibbonAttendanceLogPersonID) FROM gibbonAttendanceLogPerson l2
                        WHERE l2.gibbonPersonID = l.gibbonPersonID AND l2.date = l.date
                        AND l2.context = 'Form Group' AND l2.gibbonFormGroupID = l.gibbonFormGroupID))
                WHERE fg.gibbonSchoolYearID = :year AND fg.attendance = 'Y' $own
                GROUP BY fg.gibbonFormGroupID, fg.nameShort, fg.name
                ORDER BY LENGTH(fg.name), fg.name");
            $stmt->execute(['year' => $yearID, 'date' => $date]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ((int) $r['onTimetable'] === 0) continue;  // no students, or all off timetable
                $in = (int) $r['inCount']; $out = (int) $r['outCount']; $n = (int) $r['students'];
                $formGroups[] = [
                    'id' => (string) $r['id'], 'nameShort' => $r['nameShort'], 'name' => $r['name'],
                    'staff' => (string) $r['staff'], 'students' => $n, 'taken' => (bool) $r['taken'],
                    'in' => $in, 'out' => $out, 'notMarked' => max(0, $n - $in - $out),
                ];
            }
        }

        if ($open && $scopeCL !== '') {
            $own = $scopeCL === 'own' ? 'AND cc.gibbonCourseClassID IN (' . gibbonInsightsIDs($access['myClassIDs']) . ')' : '';
            $stmt = $pdo->prepare("SELECT
                    cc.gibbonCourseClassID AS id, c.nameShort AS course, cc.nameShort AS class, c.name AS courseName,
                    (SELECT COUNT(*) FROM gibbonCourseClassPerson ccp
                        JOIN gibbonPerson p ON (p.gibbonPersonID = ccp.gibbonPersonID)
                        JOIN gibbonStudentEnrolment se ON (se.gibbonPersonID = p.gibbonPersonID AND se.gibbonSchoolYearID = :year)
                        WHERE ccp.gibbonCourseClassID = cc.gibbonCourseClassID AND ccp.role = 'Student'
                        AND " . GIBBON_INSIGHTS_ACTIVE . ") AS students,
                    (SELECT COUNT(*) FROM gibbonCourseClassPerson ccp
                        JOIN gibbonPerson p ON (p.gibbonPersonID = ccp.gibbonPersonID)
                        JOIN gibbonStudentEnrolment se ON (se.gibbonPersonID = p.gibbonPersonID AND se.gibbonSchoolYearID = :year)
                        WHERE ccp.gibbonCourseClassID = cc.gibbonCourseClassID AND ccp.role = 'Student'
                        AND " . GIBBON_INSIGHTS_ACTIVE . " AND " . GIBBON_INSIGHTS_ON_TIMETABLE . ") AS onTimetable,
                    EXISTS (SELECT 1 FROM gibbonAttendanceLogCourseClass lcc
                        WHERE lcc.gibbonCourseClassID = cc.gibbonCourseClassID AND lcc.date = :date) AS taken,
                    (SELECT GROUP_CONCAT(CONCAT(t.preferredName, ' ', t.surname) ORDER BY t.surname SEPARATOR ', ')
                        FROM gibbonCourseClassPerson ccp JOIN gibbonPerson t ON (t.gibbonPersonID = ccp.gibbonPersonID)
                        WHERE ccp.gibbonCourseClassID = cc.gibbonCourseClassID AND ccp.role = 'Teacher' AND t.status = 'Full'
                    ) AS staff,
                    COALESCE(SUM(l.direction = 'In'), 0)  AS inCount,
                    COALESCE(SUM(l.direction = 'Out'), 0) AS outCount
                FROM gibbonCourseClass cc
                JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
                LEFT JOIN gibbonAttendanceLogPerson l ON (
                    l.context = 'Class' AND l.gibbonCourseClassID = cc.gibbonCourseClassID AND l.date = :date
                    AND l.gibbonAttendanceLogPersonID = (
                        SELECT MAX(l2.gibbonAttendanceLogPersonID) FROM gibbonAttendanceLogPerson l2
                        WHERE l2.gibbonPersonID = l.gibbonPersonID AND l2.date = l.date
                        AND l2.context = 'Class' AND l2.gibbonCourseClassID = l.gibbonCourseClassID))
                WHERE c.gibbonSchoolYearID = :year AND cc.attendance = 'Y' $own
                AND EXISTS (SELECT 1 FROM gibbonTTDayRowClass r
                    JOIN gibbonTTDayDate d ON (d.gibbonTTDayID = r.gibbonTTDayID)
                    WHERE r.gibbonCourseClassID = cc.gibbonCourseClassID AND d.date = :date)
                GROUP BY cc.gibbonCourseClassID, c.nameShort, cc.nameShort, c.name
                ORDER BY c.nameShort, cc.nameShort");
            $stmt->execute(['year' => $yearID, 'date' => $date]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                if ((int) $r['onTimetable'] === 0) continue;
                $in = (int) $r['inCount']; $out = (int) $r['outCount']; $n = (int) $r['students'];
                $classes[] = [
                    'id' => (string) $r['id'], 'nameShort' => $r['course'] . '.' . $r['class'], 'name' => $r['courseName'],
                    'staff' => (string) $r['staff'], 'students' => $n, 'taken' => (bool) $r['taken'],
                    'in' => $in, 'out' => $out, 'notMarked' => max(0, $n - $in - $out),
                ];
            }
        }

        $taken = fn(array $list) => ['taken' => count(array_filter($list, fn($x) => $x['taken'])), 'total' => count($list)];
        echo json_encode([
            'success'    => true,
            'date'       => $date,
            'schoolOpen' => $open,
            'scope'      => $access['registers'],
            'formGroups' => $formGroups,
            'classes'    => $classes,
            'totals'     => ['formGroups' => $taken($formGroups), 'classes' => $taken($classes)],
        ]);
        exit;
    }

    // ── MIX (Insight 2) ───────────────────────────────────────────────────
    if ($action === 'mix') {
        $scope = $access['mix'];
        if ($scope === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $date = gibbonInsightsDate($input, 'date', $year);
        $open = isset(gibbonInsightsOpenDates($pdo, $yearID, [$date])[$date]);

        if ($scope === 'all') {
            $groupJoin = "JOIN gibbonYearGroup g ON (g.gibbonYearGroupID = se.gibbonYearGroupID)";
            $groupCols = "g.gibbonYearGroupID AS id, g.nameShort, g.name, g.sequenceNumber AS seq";
            $groupBy   = "g.gibbonYearGroupID, g.nameShort, g.name, g.sequenceNumber";
            $own = '';
        } else {
            $groupJoin = "JOIN gibbonFormGroup g ON (g.gibbonFormGroupID = se.gibbonFormGroupID)";
            $groupCols = "g.gibbonFormGroupID AS id, g.nameShort, g.name, 0 AS seq";  // sorted by name length below
            $groupBy   = "g.gibbonFormGroupID, g.nameShort, g.name";
            $own = 'AND se.gibbonFormGroupID IN (' . gibbonInsightsIDs($access['myFormGroupIDs']) . ')';
        }
        $stmt = $pdo->prepare("SELECT $groupCols,
                l.type AS code, l.direction,
                CASE WHEN l.gibbonAttendanceLogPersonID IS NULL THEN NULL
                     WHEN " . GIBBON_INSIGHTS_PRESENT . " THEN 1 ELSE 0 END AS present,
                COUNT(*) AS students
            FROM gibbonStudentEnrolment se
            JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
            $groupJoin
            LEFT JOIN gibbonAttendanceLogPerson l ON (
                l.gibbonAttendanceLogPersonID = (
                    SELECT l2.gibbonAttendanceLogPersonID FROM gibbonAttendanceLogPerson l2
                    WHERE l2.gibbonPersonID = se.gibbonPersonID AND l2.date = :date
                    AND " . gibbonInsightsContext($countClass, 'l2') . "
                    ORDER BY l2.timestampTaken DESC, l2.gibbonAttendanceLogPersonID DESC
                    LIMIT 1))
            WHERE se.gibbonSchoolYearID = :year AND " . GIBBON_INSIGHTS_ACTIVE . " $own
            GROUP BY $groupBy, l.type, l.direction, present");
        $stmt->execute(['year' => $yearID, 'date' => $date]);

        $groups = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $id = (string) $r['id'];
            if (!isset($groups[$id])) {
                $groups[$id] = ['id' => $id, 'nameShort' => $r['nameShort'], 'name' => $r['name'], 'seq' => (int) $r['seq'],
                    'present' => 0, 'absent' => 0, 'noRecord' => 0, 'total' => 0, 'codes' => []];
            }
            $n = (int) $r['students'];
            $groups[$id]['total'] += $n;
            if ($r['present'] === null) {
                $groups[$id]['noRecord'] += $n;
            } else {
                $groups[$id][(int) $r['present'] === 1 ? 'present' : 'absent'] += $n;
                $groups[$id]['codes'][] = ['code' => $r['code'], 'direction' => $r['direction'],
                    'present' => (int) $r['present'] === 1, 'students' => $n];
            }
        }
        // The school's codes, in their order, for the legend and colours
        // (the app colours by direction and scope, so a school's own codes work).
        $codes = $pdo->query("SELECT name, nameShort, direction, scope FROM gibbonAttendanceCode
            WHERE active = 'Y' ORDER BY sequenceNumber, name")->fetchAll(PDO::FETCH_ASSOC);
        $order = array_flip(array_column($codes, 'name'));
        foreach ($groups as &$g) {
            usort($g['codes'], fn($a, $b) => ($order[$a['code']] ?? 999) <=> ($order[$b['code']] ?? 999)
                ?: ($b['present'] <=> $a['present']));
        }
        unset($g);
        $groups = array_values($groups);
        if ($scope === 'own') foreach ($groups as &$g) $g['seq'] = strlen($g['name']);
        unset($g);
        usort($groups, fn($a, $b) => [$a['seq'], $a['name']] <=> [$b['seq'], $b['name']]);
        foreach ($groups as &$g) unset($g['seq']);
        unset($g);

        echo json_encode([
            'success'    => true,
            'date'       => $date,
            'schoolOpen' => $open,
            'scope'      => $scope,       // 'all': year groups; 'own': the person's form groups
            'groups'     => $groups,
            'codes'      => $codes,
            'totals'     => [
                'present'  => array_sum(array_column($groups, 'present')),
                'absent'   => array_sum(array_column($groups, 'absent')),
                'noRecord' => array_sum(array_column($groups, 'noRecord')),
                'total'    => array_sum(array_column($groups, 'total')),
            ],
        ]);
        exit;
    }

    // ── ABSENT (Insight 2 drill-down) ─────────────────────────────────────
    if ($action === 'absent') {
        $scope = $access['mix'];
        if ($scope === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $date = gibbonInsightsDate($input, 'date', $year);
        $params = ['year' => $yearID, 'date' => $date];
        $filter = '';
        $ygID = (string) ($input['yearGroupID'] ?? '');
        $fgID = (string) ($input['formGroupID'] ?? '');
        if ($scope === 'own') {
            $mine = $access['myFormGroupIDs'];
            if ($fgID !== '' && !in_array((int) $fgID, $mine, true)) {
                echo json_encode(['success' => false, 'message' => "You don't have access to this form group."]);
                exit;
            }
            $filter .= ' AND se.gibbonFormGroupID IN (' . gibbonInsightsIDs($mine) . ')';
            $ygID = '';  // tutors filter by form group only
        }
        if ($fgID !== '') { $filter .= ' AND se.gibbonFormGroupID = :fg'; $params['fg'] = $fgID; }
        if ($ygID !== '') { $filter .= ' AND se.gibbonYearGroupID = :yg'; $params['yg'] = $ygID; }

        $stmt = $pdo->prepare("SELECT p.gibbonPersonID, p.preferredName, p.surname,
                fg.nameShort AS formGroup, yg.nameShort AS yearGroup,
                l.type AS code, l.reason, l.comment
            FROM gibbonStudentEnrolment se
            JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
            JOIN gibbonFormGroup fg ON (fg.gibbonFormGroupID = se.gibbonFormGroupID)
            JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = se.gibbonYearGroupID)
            JOIN gibbonAttendanceLogPerson l ON (
                l.gibbonAttendanceLogPersonID = (
                    SELECT l2.gibbonAttendanceLogPersonID FROM gibbonAttendanceLogPerson l2
                    WHERE l2.gibbonPersonID = se.gibbonPersonID AND l2.date = :date
                    AND " . gibbonInsightsContext($countClass, 'l2') . "
                    ORDER BY l2.timestampTaken DESC, l2.gibbonAttendanceLogPersonID DESC
                    LIMIT 1))
            WHERE se.gibbonSchoolYearID = :year AND " . GIBBON_INSIGHTS_ACTIVE . " $filter
            AND NOT " . GIBBON_INSIGHTS_PRESENT . "
            ORDER BY yg.sequenceNumber, LENGTH(fg.name), fg.name, p.surname, p.preferredName");
        $stmt->execute($params);
        $students = array_map(fn($r) => [
            'personID' => (string) $r['gibbonPersonID'],
            'preferredName' => $r['preferredName'], 'surname' => $r['surname'],
            'formGroup' => $r['formGroup'], 'yearGroup' => $r['yearGroup'],
            'code' => $r['code'], 'reason' => $r['reason'], 'comment' => $r['comment'],
        ], $stmt->fetchAll(PDO::FETCH_ASSOC));

        echo json_encode(['success' => true, 'date' => $date, 'students' => $students, 'count' => count($students)]);
        exit;
    }

    // ── TRENDS (Insight 3) ────────────────────────────────────────────────
    if ($action === 'trends') {
        $until = gibbonInsightsDate($input, 'until', $year);
        $range = ($input['range'] ?? 'term') === 'year' ? 'year' : 'term';
        $start = $year['firstDay'];
        $termName = null;
        if ($range === 'term') {
            $stmt = $pdo->prepare("SELECT name, firstDay FROM gibbonSchoolYearTerm
                WHERE gibbonSchoolYearID = ? AND firstDay <= ? ORDER BY firstDay DESC LIMIT 1");
            $stmt->execute([$yearID, $until]);
            if ($t = $stmt->fetch(PDO::FETCH_ASSOC)) { $start = $t['firstDay']; $termName = $t['name']; }
        }

        // Open days and the school weeks they fall in.
        $dates = [];
        for ($d = new DateTime($start); $d->format('Y-m-d') <= $until; $d->modify('+1 day')) $dates[] = $d->format('Y-m-d');
        $open = gibbonInsightsOpenDates($pdo, $yearID, $dates);
        $firstDay = gibbonConnectFirstDayOfWeek($pdo);
        $weeks = [];   // weekStart => [start, end] of open days
        $weekOf = [];  // open date => weekStart
        foreach (array_keys($open) as $d) {
            $ws = gibbonConnectWeekStartFor(new DateTime($d), $firstDay)->format('Y-m-d');
            $weekOf[$d] = $ws;
            if (!isset($weeks[$ws])) $weeks[$ws] = ['start' => $d, 'end' => $d];
            $weeks[$ws]['end'] = $d;
        }
        ksort($weeks);
        $params = ['year' => $yearID, 'rangeStart' => $start, 'rangeEnd' => $until];
        $series = ['school' => [], 'formGroups' => [], 'classes' => []];
        $students = ['school' => [], 'formGroups' => [], 'classes' => []];  // all lines together, per week

        $collect = function (PDOStatement $stmt) {
            $out = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $id = (string) $r['id'];
                if (!isset($out[$id])) $out[$id] = ['id' => $id, 'nameShort' => $r['nameShort'], 'name' => $r['name'],
                    'seq' => $r['seq'], 'days' => [], 'people' => []];
                $day = $out[$id]['days'][$r['date']] ?? [0, 0];
                $out[$id]['days'][$r['date']] = [$day[0] + (int) $r['present'], $day[1] + (int) $r['absent']];
                $out[$id]['people'][$r['date']][(int) $r['gibbonPersonID']] = true;
            }
            uasort($out, fn($a, $b) => [$a['seq'], $a['name']] <=> [$b['seq'], $b['name']]);
            return $out;
        };

        // School and tutor-group series: each student's latest mark per day,
        // fetched on its own and grouped here. (Joined to other tables in one
        // statement, MariaDB re-runs the grouped subquery once per student,
        // "LATERAL DERIVED": seconds instead of milliseconds.)
        if ($access['trends']['school'] || $access['trends']['formGroups']) {
            $stmt = $pdo->prepare("SELECT d.gibbonPersonID, d.date, d.wasIn FROM " . gibbonInsightsLatestMarks($countClass) . " d");
            $stmt->execute(['rangeStart' => $start, 'rangeEnd' => $until]);
            $marks = $stmt->fetchAll(PDO::FETCH_NUM);

            $stmt = $pdo->prepare("SELECT se.gibbonPersonID, yg.gibbonYearGroupID, yg.nameShort AS ygShort, yg.name AS ygName,
                    yg.sequenceNumber, fg.gibbonFormGroupID, fg.nameShort AS fgShort, fg.name AS fgName
                FROM gibbonStudentEnrolment se
                JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = se.gibbonYearGroupID)
                JOIN gibbonFormGroup fg ON (fg.gibbonFormGroupID = se.gibbonFormGroupID)
                WHERE se.gibbonSchoolYearID = :year");
            $stmt->execute(['year' => $yearID]);
            $enrol = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $enrol[(int) $r['gibbonPersonID']] = $r;

            $mine = array_flip($access['myFormGroupIDs']);
            $school = [];
            $tutor = [];
            $add = function (array &$list, string $id, string $short, string $name, $seq, string $date, int $wasIn, int $pid) {
                if (!isset($list[$id])) $list[$id] = ['id' => $id, 'nameShort' => $short, 'name' => $name, 'seq' => $seq, 'days' => [], 'people' => []];
                $list[$id]['days'][$date][$wasIn ? 0 : 1] = ($list[$id]['days'][$date][$wasIn ? 0 : 1] ?? 0) + 1;
                $list[$id]['people'][$date][$pid] = true;
            };
            foreach ($marks as [$pid, $date, $wasIn]) {
                $e = $enrol[(int) $pid] ?? null;
                if (!$e) continue;  // not enrolled this year
                if ($access['trends']['school']) {
                    $add($school, (string) $e['gibbonYearGroupID'], $e['ygShort'], $e['ygName'], (int) $e['sequenceNumber'], $date, (int) $wasIn, (int) $pid);
                }
                if ($access['trends']['formGroups'] && isset($mine[(int) $e['gibbonFormGroupID']])) {
                    $add($tutor, (string) $e['gibbonFormGroupID'], $e['fgShort'], $e['fgName'], strlen($e['fgName']), $date, (int) $wasIn, (int) $pid);
                }
            }
            foreach ([&$school, &$tutor] as &$list) {
                foreach ($list as &$sr) {
                    foreach ($sr['days'] as &$pa) $pa = [$pa[0] ?? 0, $pa[1] ?? 0];
                    unset($pa);
                }
                unset($sr);
                uasort($list, fn($a, $b) => [$a['seq'], $a['name']] <=> [$b['seq'], $b['name']]);
            }
            unset($list);
            $students['school'] = gibbonInsightsWeeklyStudents($school, $weeks, $weekOf);
            $students['formGroups'] = gibbonInsightsWeeklyStudents($tutor, $weeks, $weekOf);
            $series['school'] = gibbonInsightsWeekly($school, $weeks, $weekOf);
            $series['formGroups'] = gibbonInsightsWeekly($tutor, $weeks, $weekOf);
        }

        if ($access['trends']['classes']) {
            // The class register marks themselves (one per student per lesson).
            $stmt = $pdo->prepare("SELECT l.date, l.gibbonPersonID, cc.gibbonCourseClassID AS id,
                    CONCAT(c.nameShort, '.', cc.nameShort) AS nameShort, c.name, CONCAT(c.nameShort, '.', cc.nameShort) AS seq,
                    SUM(l.direction = 'In') AS present, SUM(l.direction = 'Out') AS absent
                FROM gibbonAttendanceLogPerson l
                JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = l.gibbonCourseClassID)
                JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
                WHERE l.context = 'Class' AND c.gibbonSchoolYearID = :year
                AND l.date BETWEEN :rangeStart AND :rangeEnd
                AND cc.gibbonCourseClassID IN (" . gibbonInsightsIDs($access['myClassIDs']) . ")
                GROUP BY l.date, l.gibbonPersonID, cc.gibbonCourseClassID, c.nameShort, cc.nameShort, c.name");
            $stmt->execute($params);
            $classes = $collect($stmt);
            $students['classes'] = gibbonInsightsWeeklyStudents($classes, $weeks, $weekOf);
            $series['classes'] = gibbonInsightsWeekly($classes, $weeks, $weekOf);
        }

        echo json_encode([
            'success'  => true,
            'range'    => $range,
            'termName' => $termName,
            'start'    => $start,
            'end'      => $until,
            'firstDayOfTheWeek' => $firstDay,
            'weeks'    => array_values($weeks),
            'series'   => $series,   // each: [{id, nameShort, name, weeks: [{present, absent, rate|null, students}]}]
            'students' => $students, // per scope: different students marked each week, all lines together (1.16.29+)
            'scope'    => $access['trends'],
        ]);
        exit;
    }

    // ── STUDENTS TO WATCH (Insight 4) ─────────────────────────────────────
    if ($action === 'students') {
        $scope = $access['students'];
        if ($scope === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $until = gibbonInsightsDate($input, 'until', $year);
        $range = ($input['range'] ?? 'weeks') === 'term' ? 'term' : 'weeks';
        $termName = null;
        if ($range === 'term') {
            $start = $year['firstDay'];
            $stmt = $pdo->prepare("SELECT name, firstDay FROM gibbonSchoolYearTerm
                WHERE gibbonSchoolYearID = ? AND firstDay <= ? ORDER BY firstDay DESC LIMIT 1");
            $stmt->execute([$yearID, $until]);
            if ($t = $stmt->fetch(PDO::FETCH_ASSOC)) { $start = $t['firstDay']; $termName = $t['name']; }
        } else {
            $start = (new DateTime($until))->modify('-27 days')->format('Y-m-d');
            if ($start < $year['firstDay']) $start = $year['firstDay'];
        }
        $dates = [];
        for ($d = new DateTime($start); $d->format('Y-m-d') <= $until; $d->modify('+1 day')) $dates[] = $d->format('Y-m-d');
        $open = gibbonInsightsOpenDates($pdo, $yearID, $dates);

        // The students in scope (enrolled this year, current on `until`).
        $own = $scope === 'own' ? 'AND se.gibbonFormGroupID IN (' . gibbonInsightsIDs($access['myFormGroupIDs']) . ')' : '';
        $stmt = $pdo->prepare("SELECT p.gibbonPersonID, p.firstName, p.preferredName, p.surname, p.image_240,
                fg.nameShort AS formGroup, yg.nameShort AS yearGroup, yg.sequenceNumber AS ygSeq
            FROM gibbonStudentEnrolment se
            JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
            JOIN gibbonFormGroup fg ON (fg.gibbonFormGroupID = se.gibbonFormGroupID)
            JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = se.gibbonYearGroupID)
            WHERE se.gibbonSchoolYearID = :year AND " . GIBBON_INSIGHTS_ACTIVE . " $own");
        $stmt->execute(['year' => $yearID, 'date' => $until]);
        $people = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) $people[(int) $r['gibbonPersonID']] = $r;

        // Each student's latest school mark per day (as Trends), and the days
        // with any late mark. Fetched on their own and combined here.
        $stmt = $pdo->prepare("SELECT d.gibbonPersonID, d.date, d.wasIn FROM " . gibbonInsightsLatestMarks($countClass) . " d");
        $stmt->execute(['rangeStart' => $start, 'rangeEnd' => $until]);
        $marks = $stmt->fetchAll(PDO::FETCH_NUM);

        $stmt = $pdo->prepare("SELECT DISTINCT l.gibbonPersonID, l.date
            FROM gibbonAttendanceLogPerson l
            JOIN gibbonAttendanceCode c ON (c.name = l.type)
            WHERE l.date BETWEEN :rangeStart AND :rangeEnd
            AND c.scope IN ('Onsite - Late', 'Offsite - Late')
            AND " . gibbonInsightsContext($countClass, 'l'));
        $stmt->execute(['rangeStart' => $start, 'rangeEnd' => $until]);
        $lateOn = [];
        foreach ($stmt->fetchAll(PDO::FETCH_NUM) as [$pid, $date]) $lateOn[(int) $pid][$date] = true;

        $days = [];  // personID => [date => absent (bool)]
        foreach ($marks as [$pid, $date, $wasIn]) {
            $pid = (int) $pid;
            if (!isset($people[$pid]) || !isset($open[$date])) continue;
            $days[$pid][$date] = !(int) $wasIn;
        }

        $students = [];
        foreach ($days as $pid => $byDate) {
            krsort($byDate);  // newest first
            $absent = 0; $late = 0; $lastAbsent = null; $run = 0; $since = null; $inRun = true;
            foreach ($byDate as $date => $isAbsent) {
                if ($isAbsent) {
                    $absent++;
                    $lastAbsent = $lastAbsent ?? $date;
                    if ($inRun) { $run++; $since = $date; }
                } else {
                    $inRun = false;
                    if (isset($lateOn[$pid][$date])) $late++;
                }
            }
            if ($absent === 0 && $late === 0) continue;
            $p = $people[$pid];
            $students[] = [
                'personID'      => (string) $p['gibbonPersonID'],
                'firstName'     => $p['firstName'],
                'preferredName' => $p['preferredName'],
                'surname'       => $p['surname'],
                'image_240'     => $p['image_240'],
                'formGroup'     => $p['formGroup'],
                'yearGroup'     => $p['yearGroup'],
                'absentDays'    => $absent,
                'lateDays'      => $late,
                'markedDays'    => count($byDate),
                'rate'          => round(100 * $absent / count($byDate), 1),  // absent out of marked days
                'lastAbsent'    => $lastAbsent,
                'absentInARow'  => $run,     // up to the latest marked day
                'absentSince'   => $run > 0 ? $since : null,
                '_ygSeq'        => (int) $p['ygSeq'],
            ];
        }
        usort($students, fn($a, $b) => [$b['absentDays'], $b['absentInARow'], $a['_ygSeq'], $a['formGroup'], $a['surname'], $a['preferredName']]
            <=> [$a['absentDays'], $a['absentInARow'], $b['_ygSeq'], $b['formGroup'], $b['surname'], $b['preferredName']]);
        foreach ($students as &$st) unset($st['_ygSeq']);
        unset($st);

        echo json_encode([
            'success'  => true,
            'range'    => $range,
            'termName' => $termName,
            'start'    => $start,
            'end'      => $until,
            'openDays' => count($open),
            'studentsMarked' => count($days),
            'scope'    => $scope,      // 'all': whole school; 'own': the person's form groups
            'students' => $students,   // absent or late at least once, most absences first
        ]);
        exit;
    }

    // ── BEHAVIOUR (Insight 6) ─────────────────────────────────────────────
    // As core's Find Behaviour Patterns (BehaviourGateway::
    // queryBehaviourPatternsBySchoolYear): this year's records of students
    // enrolled this year with status Full. 'own': the records they created.
    if ($action === 'behaviour') {
        $scope = $access['behaviour'];
        if ($scope === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $until = gibbonInsightsDate($input, 'until', $year);
        $range = ($input['range'] ?? 'weeks') === 'term' ? 'term' : 'weeks';
        $termName = null;
        if ($range === 'term') {
            $start = $year['firstDay'];
            $stmt = $pdo->prepare("SELECT name, firstDay FROM gibbonSchoolYearTerm
                WHERE gibbonSchoolYearID = ? AND firstDay <= ? ORDER BY firstDay DESC LIMIT 1");
            $stmt->execute([$yearID, $until]);
            if ($t = $stmt->fetch(PDO::FETCH_ASSOC)) { $start = $t['firstDay']; $termName = $t['name']; }
        } else {
            $start = (new DateTime($until))->modify('-27 days')->format('Y-m-d');
            if ($start < $year['firstDay']) $start = $year['firstDay'];
        }

        // School weeks in the range (open days), so weeks with no records show.
        $dates = [];
        for ($d = new DateTime($start); $d->format('Y-m-d') <= $until; $d->modify('+1 day')) $dates[] = $d->format('Y-m-d');
        $open = gibbonInsightsOpenDates($pdo, $yearID, $dates);
        $firstDay = gibbonConnectFirstDayOfWeek($pdo);
        $zero = ['positive' => 0, 'negative' => 0, 'observation' => 0];
        $weeks = [];
        $weekStart = function (string $d) use ($firstDay): string {
            return gibbonConnectWeekStartFor(new DateTime($d), $firstDay)->format('Y-m-d');
        };
        foreach (array_keys($open) as $d) {
            $w = $weekStart($d);
            if (!isset($weeks[$w])) $weeks[$w] = ['start' => $d, 'end' => $d] + $zero;
            $weeks[$w]['end'] = $d;
        }

        // Current students (enrolled this year, status Full) and year groups.
        $stmt = $pdo->prepare("SELECT p.gibbonPersonID, p.firstName, p.preferredName, p.surname, p.image_240,
                fg.nameShort AS formGroup, yg.gibbonYearGroupID AS ygID, yg.nameShort AS yearGroup, yg.name AS ygName,
                yg.sequenceNumber AS ygSeq
            FROM gibbonStudentEnrolment se
            JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
            JOIN gibbonFormGroup fg ON (fg.gibbonFormGroupID = se.gibbonFormGroupID)
            JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = se.gibbonYearGroupID)
            WHERE se.gibbonSchoolYearID = ? AND p.status = 'Full'");
        $stmt->execute([$yearID]);
        $people = [];
        $yearGroups = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $people[(int) $r['gibbonPersonID']] = $r;
            $yg = (int) $r['ygID'];
            if (!isset($yearGroups[$yg])) {
                $yearGroups[$yg] = ['id' => (string) $yg, 'nameShort' => $r['yearGroup'], 'name' => $r['ygName'],
                    'students' => 0, '_seq' => (int) $r['ygSeq'], '_neg' => [], '_pos' => []] + $zero;
            }
            $yearGroups[$yg]['students']++;
        }

        $mine = $scope === 'own' ? 'AND b.gibbonPersonIDCreator = :me' : '';
        $stmt = $pdo->prepare("SELECT b.gibbonBehaviourID, b.gibbonPersonID, b.date, b.type, b.descriptor, b.level,
                b.gibbonPersonIDCreator, b.comment,
                c.title AS creatorTitle, c.preferredName AS creatorPreferred, c.surname AS creatorSurname,
                (SELECT COUNT(*) FROM gibbonBehaviourFollowUp f WHERE f.gibbonBehaviourID = b.gibbonBehaviourID) AS followUps
            FROM gibbonBehaviour b
            LEFT JOIN gibbonPerson c ON (c.gibbonPersonID = b.gibbonPersonIDCreator)
            WHERE b.gibbonSchoolYearID = :year AND b.date BETWEEN :start AND :until $mine
            ORDER BY b.date, b.gibbonBehaviourID");
        $params = ['year' => $yearID, 'start' => $start, 'until' => $until];
        if ($scope === 'own') $params['me'] = $authUser['personID'];
        $stmt->execute($params);

        $summary = $zero;
        $students = [];
        $recorders = [];
        $records = [];  // 1.16.33+: every record, for the list (newest first below)
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $b) {
            $pid = (int) $b['gibbonPersonID'];
            if (!isset($people[$pid])) continue;  // not a current student
            $key = strtolower($b['type']);
            if (!isset($zero[$key])) continue;
            $p = $people[$pid];
            $summary[$key]++;
            $recorders[(int) $b['gibbonPersonIDCreator']] = true;
            $w = $weekStart($b['date']);
            if (!isset($weeks[$w])) $weeks[$w] = ['start' => $b['date'], 'end' => $b['date']] + $zero;  // e.g. a weekend
            $weeks[$w][$key]++;
            $yg = (int) $p['ygID'];
            $yearGroups[$yg][$key]++;
            if ($key === 'negative') $yearGroups[$yg]['_neg'][$pid] = true;
            if ($key === 'positive') $yearGroups[$yg]['_pos'][$pid] = true;
            if (!isset($students[$pid])) {
                $students[$pid] = [
                    'personID' => (string) $p['gibbonPersonID'], 'firstName' => $p['firstName'],
                    'preferredName' => $p['preferredName'], 'surname' => $p['surname'], 'image_240' => $p['image_240'],
                    'formGroup' => $p['formGroup'], 'yearGroup' => $p['yearGroup'],
                    'last' => null, 'lastNegative' => null, 'lastPositive' => null, '_seq' => (int) $p['ygSeq'],
                ] + $zero;
            }
            $st = &$students[$pid];
            $st[$key]++;
            $st['last'] = $b['date'];  // records come oldest first
            $rec = ['date' => $b['date'], 'descriptor' => (string) $b['descriptor'], 'level' => (string) $b['level']];
            if ($key === 'negative') $st['lastNegative'] = $rec;
            if ($key === 'positive') $st['lastPositive'] = $rec;
            unset($st);
            // The record itself. Its date is the incident date; the timestamp is
            // left out because Gibbon updates it on every edit or follow-up.
            $records[] = [
                'id' => (string) $b['gibbonBehaviourID'], 'date' => $b['date'], 'type' => $b['type'],
                'descriptor' => (string) $b['descriptor'], 'level' => (string) $b['level'],
                'comment' => (string) $b['comment'], 'followUps' => (int) $b['followUps'],
                'recordedBy' => trim(($b['creatorPreferred'] ?? '') . ' ' . ($b['creatorSurname'] ?? '')),
                'personID' => (string) $p['gibbonPersonID'], 'firstName' => $p['firstName'],
                'preferredName' => $p['preferredName'], 'surname' => $p['surname'], 'image_240' => $p['image_240'],
                'formGroup' => $p['formGroup'], 'yearGroup' => $p['yearGroup'],
            ];
        }
        ksort($weeks);
        $records = array_reverse($records);  // newest first (date, then entry order)

        $students = array_values($students);
        usort($students, fn($a, $b) => [$b['negative'], $b['lastNegative']['date'] ?? '', $b['positive'], $a['_seq'], $a['surname'], $a['preferredName']]
            <=> [$a['negative'], $a['lastNegative']['date'] ?? '', $a['positive'], $b['_seq'], $b['surname'], $b['preferredName']]);
        foreach ($students as &$st) unset($st['_seq']);
        unset($st);

        uasort($yearGroups, fn($a, $b) => [$a['_seq'], $a['nameShort']] <=> [$b['_seq'], $b['nameShort']]);
        $outYG = [];
        foreach ($yearGroups as $yg) {
            $yg['studentsNegative'] = count($yg['_neg']);
            $yg['studentsPositive'] = count($yg['_pos']);
            unset($yg['_seq'], $yg['_neg'], $yg['_pos']);
            $outYG[] = $yg;
        }
        $outWeeks = [];
        foreach ($weeks as $w => $v) $outWeeks[] = ['week' => $w] + $v;

        echo json_encode([
            'success'    => true,
            'scope'      => $scope,      // 'all': whole school; 'own': the records they created
            'range'      => $range,
            'termName'   => $termName,
            'start'      => $start,
            'end'        => $until,
            'summary'    => $summary + ['students' => count($students), 'recordedBy' => count($recorders)],
            'weeks'      => $outWeeks,   // [{week, start, end, positive, negative, observation}]
            'yearGroups' => $outYG,      // year groups with current students, in order
            'students'   => $students,   // students with records, most negative first
            'records'    => $records,    // 1.16.33+: each record, newest first
        ]);
        exit;
    }

    // ── ENROLMENT (Insight 8) ─────────────────────────────────────────────
    // Gibbon core's rules: current students = enrolled this year, status Full,
    // dateStart empty or <= today, dateEnd empty or >= today (Age & Gender
    // Summary); new = enrolled this year, status Full, not enrolled in the
    // previous school year (Admissions > New Students); left = enrolled this
    // year, status Left (Admissions > Left Students, without a date range:
    // schools often leave dateEnd empty). Not returned = enrolled last year,
    // not this year.
    if ($action === 'enrolment') {
        if ($access['enrolment'] === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $role = $authUser['roleID'] ?? '';
        $canNew = gibbonInsightsCanAction($pdo, $role, 'Admissions', 'New Students');
        $canLeft = gibbonInsightsCanAction($pdo, $role, 'Admissions', 'Left Students');
        $today = date('Y-m-d');

        $stmt = $pdo->prepare("SELECT gibbonSchoolYearID, name FROM gibbonSchoolYear
            WHERE sequenceNumber = (SELECT MAX(sequenceNumber) FROM gibbonSchoolYear
                WHERE sequenceNumber < (SELECT sequenceNumber FROM gibbonSchoolYear WHERE gibbonSchoolYearID = ?))");
        $stmt->execute([$yearID]);
        $prev = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $stmt = $pdo->prepare("SELECT name FROM gibbonSchoolYear WHERE gibbonSchoolYearID = ?");
        $stmt->execute([$yearID]);
        $yearName = (string) $stmt->fetchColumn();
        $prevID = $prev['gibbonSchoolYearID'] ?? 0;

        $stmt = $pdo->prepare("SELECT p.gibbonPersonID, p.firstName, p.preferredName, p.surname, p.image_240, p.gender,
                p.status, p.dateStart, p.dateEnd,
                yg.gibbonYearGroupID AS ygID, yg.nameShort AS ygShort, yg.name AS ygName, yg.sequenceNumber AS ygSeq,
                fg.gibbonFormGroupID AS fgID, fg.nameShort AS fgShort, fg.name AS fgName,
                t.preferredName AS tutorPreferred, t.surname AS tutorSurname,
                (SELECT COUNT(*) FROM gibbonStudentEnrolment pe
                    WHERE pe.gibbonPersonID = p.gibbonPersonID AND pe.gibbonSchoolYearID = :prev) AS enrolledLastYear
            FROM gibbonStudentEnrolment se
            JOIN gibbonPerson p ON (p.gibbonPersonID = se.gibbonPersonID)
            JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = se.gibbonYearGroupID)
            JOIN gibbonFormGroup fg ON (fg.gibbonFormGroupID = se.gibbonFormGroupID)
            LEFT JOIN gibbonPerson t ON (t.gibbonPersonID = fg.gibbonPersonIDTutor)
            WHERE se.gibbonSchoolYearID = :year
            ORDER BY yg.sequenceNumber, fg.nameShort, p.surname, p.preferredName");
        $stmt->execute(['year' => $yearID, 'prev' => $prevID]);

        $zero = ['current' => 0, 'female' => 0, 'male' => 0, 'new' => 0, 'left' => 0];
        $summary = $zero;
        $yearGroups = [];
        $formGroups = [];
        $newStudents = [];
        $leftStudents = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $current = $r['status'] === 'Full'
                && (empty($r['dateStart']) || $r['dateStart'] <= $today)
                && (empty($r['dateEnd']) || $r['dateEnd'] >= $today);
            $isNew = $r['status'] === 'Full' && (int) $r['enrolledLastYear'] === 0;
            $isLeft = $r['status'] === 'Left';
            $yg = (int) $r['ygID'];
            $fg = (int) $r['fgID'];
            if (!isset($yearGroups[$yg])) {
                $yearGroups[$yg] = ['id' => (string) $yg, 'nameShort' => $r['ygShort'], 'name' => $r['ygName']] + $zero;
            }
            if (!isset($formGroups[$fg])) {
                $formGroups[$fg] = ['id' => (string) $fg, 'nameShort' => $r['fgShort'], 'name' => $r['fgName'],
                    'yearGroup' => $r['ygShort'],
                    'tutor' => trim(($r['tutorPreferred'] ?? '') . ' ' . ($r['tutorSurname'] ?? '')),
                    '_yg' => []] + $zero;
            }
            // a form group's place: the year group most of its students are in
            $formGroups[$fg]['_yg'][$r['ygShort']] = ($formGroups[$fg]['_yg'][$r['ygShort']] ?? [(int) $r['ygSeq'], 0]);
            $formGroups[$fg]['_yg'][$r['ygShort']][1]++;
            foreach ([&$summary, &$yearGroups[$yg], &$formGroups[$fg]] as &$t) {
                if ($current) {
                    $t['current']++;
                    if ($r['gender'] === 'F') $t['female']++;
                    if ($r['gender'] === 'M') $t['male']++;
                }
                if ($isNew) $t['new']++;
                if ($isLeft) $t['left']++;
            }
            unset($t);
            $person = [
                'personID' => (string) $r['gibbonPersonID'], 'firstName' => $r['firstName'],
                'preferredName' => $r['preferredName'], 'surname' => $r['surname'], 'image_240' => $r['image_240'],
                'yearGroup' => $r['ygShort'], 'formGroup' => $r['fgShort'],
            ];
            if ($isNew && $canNew) $newStudents[] = $person + ['dateStart' => $r['dateStart']];
            if ($isLeft && $canLeft) $leftStudents[] = $person + ['dateEnd' => $r['dateEnd']];
        }

        foreach ($formGroups as &$f) {
            uasort($f['_yg'], fn($a, $b) => $b[1] <=> $a[1] ?: $a[0] <=> $b[0]);
            $f['yearGroup'] = array_key_first($f['_yg']);
            $f['_seq'] = reset($f['_yg'])[0];
            unset($f['_yg']);
        }
        unset($f);
        $formGroups = array_values($formGroups);
        usort($formGroups, fn($a, $b) => [$a['_seq'], $a['nameShort']] <=> [$b['_seq'], $b['nameShort']]);
        foreach ($formGroups as &$f) unset($f['_seq']);
        unset($f);

        $lastYear = 0;
        $notReturned = 0;
        if ($prevID) {
            $stmt = $pdo->prepare("SELECT COUNT(*) AS enrolled,
                    SUM(NOT EXISTS (SELECT 1 FROM gibbonStudentEnrolment se
                        WHERE se.gibbonPersonID = pe.gibbonPersonID AND se.gibbonSchoolYearID = :year)) AS notReturned
                FROM gibbonStudentEnrolment pe WHERE pe.gibbonSchoolYearID = :prev");
            $stmt->execute(['year' => $yearID, 'prev' => $prevID]);
            $c = $stmt->fetch(PDO::FETCH_ASSOC);
            $lastYear = (int) ($c['enrolled'] ?? 0);
            $notReturned = (int) ($c['notReturned'] ?? 0);
        }

        echo json_encode([
            'success'      => true,
            'today'        => $today,
            'year'         => $yearName,
            'previousYear' => $prev['name'] ?? null,
            'summary'      => $summary + ['lastYear' => $lastYear, 'notReturned' => $notReturned],
            'yearGroups'   => array_values($yearGroups),  // in year group order
            'formGroups'   => $formGroups,  // by their main year group, then name
            'newStudents'  => $canNew ? $newStudents : null,    // null: no access to New Students
            'leftStudents' => $canLeft ? $leftStudents : null,  // null: no access to Left Students
        ]);
        exit;
    }

    // ── ADMISSIONS (Insight 9) ────────────────────────────────────────────
    // Applications as Admissions > Manage Applications lists them (core
    // AdmissionsApplicationGateway::queryApplicationsBySchoolYear):
    //   - forms of type 'Application' only;
    //   - an application's year is the year it applies for, or, when that is
    //     empty, the school year whose dates contain the day it was created;
    //   - 'Incomplete' (started, never submitted) is left out of everything
    //     except its own count, as core hides it by default.
    // Years offered: the current school year and the next one. Default: the
    // next year if it has submitted applications (schools take applications
    // for next year during this one), else the current year.
    // Milestones: the school's own list (Application Form > milestones), in
    // its order; for open applications (Pending, Waiting List) how many have
    // each one ticked. Schools use milestones as a checklist that includes
    // outcomes, so they are counted one by one, not as "progress".
    if ($action === 'admissions') {
        if ($access['admissions'] === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $statuses = ['Pending', 'Waiting List', 'Accepted', 'Rejected', 'Withdrawn'];

        $stmt = $pdo->prepare("SELECT gibbonSchoolYearID, name, status, sequenceNumber FROM gibbonSchoolYear
            WHERE gibbonSchoolYearID = :year
            OR sequenceNumber = (SELECT MIN(sequenceNumber) FROM gibbonSchoolYear
                WHERE sequenceNumber > (SELECT sequenceNumber FROM gibbonSchoolYear WHERE gibbonSchoolYearID = :year))
            ORDER BY sequenceNumber");
        $stmt->execute(['year' => $yearID]);
        $years = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // which year each application belongs to (core's rule)
        $yearOf = "COALESCE(sy.gibbonSchoolYearID, yc.gibbonSchoolYearID)";
        $from = "FROM gibbonAdmissionsApplication a
            JOIN gibbonForm f ON (f.gibbonFormID = a.gibbonFormID AND f.type = 'Application')
            LEFT JOIN gibbonSchoolYear sy ON (sy.gibbonSchoolYearID = a.gibbonSchoolYearID)
            LEFT JOIN gibbonSchoolYear yc ON (sy.gibbonSchoolYearID IS NULL
                AND a.timestampCreated BETWEEN yc.firstDay AND yc.lastDay)";

        $ids = array_map(fn($y) => (int) $y['gibbonSchoolYearID'], $years);
        $stmt = $pdo->query("SELECT $yearOf AS y, SUM(a.status <> 'Incomplete') AS submitted
            $from WHERE $yearOf IN (" . implode(',', $ids ?: [0]) . ") GROUP BY y");
        $submittedByYear = array_map('intval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));

        $yearList = [];
        foreach ($years as $y) {
            $id = (int) $y['gibbonSchoolYearID'];
            $yearList[] = ['id' => (string) $id, 'name' => $y['name'], 'status' => $y['status'],
                'current' => $id === (int) $yearID, 'submitted' => $submittedByYear[$id] ?? 0];
        }
        $next = count($yearList) > 1 ? $yearList[1] : null;
        $selected = (int) ($input['schoolYearID'] ?? 0);
        if (!in_array($selected, $ids, true)) {
            $selected = ($next && $next['submitted'] > 0) ? (int) $next['id'] : (int) $yearID;
        }

        $stmt = $pdo->prepare("SELECT a.gibbonAdmissionsApplicationID AS id, a.status, a.priority,
                a.milestones, a.timestampCreated,
                JSON_UNQUOTE(JSON_EXTRACT(a.data, '$.preferredName')) AS preferredName,
                JSON_UNQUOTE(JSON_EXTRACT(a.data, '$.firstName')) AS firstName,
                JSON_UNQUOTE(JSON_EXTRACT(a.data, '$.surname')) AS surname,
                yg.gibbonYearGroupID AS ygID, yg.nameShort AS ygShort, yg.name AS ygName, yg.sequenceNumber AS ygSeq
            $from
            LEFT JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = a.gibbonYearGroupID)
            WHERE $yearOf = :sel
            ORDER BY FIELD(a.status, 'Pending', 'Waiting List', 'Accepted', 'Rejected', 'Withdrawn', 'Incomplete'),
                a.priority DESC, a.timestampCreated DESC");
        $stmt->execute(['sel' => $selected]);

        $milestoneNames = array_values(array_filter(array_map('trim', explode(',',
            (string) $pdo->query("SELECT value FROM gibbonSetting
                WHERE scope = 'Application Form' AND name = 'milestones'")->fetchColumn()))));
        $milestoneOpen = array_fill_keys($milestoneNames, 0);

        $zero = array_fill_keys($statuses, 0);
        $summary = $zero;
        $incomplete = 0;
        $yearGroups = [];
        $months = [];
        $open = 0;
        $applications = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if ($r['status'] === 'Incomplete') { $incomplete++; continue; }
            if (!isset($summary[$r['status']])) continue;
            $summary[$r['status']]++;
            $yg = $r['ygID'] ? (int) $r['ygID'] : 0;
            if (!isset($yearGroups[$yg])) {
                $yearGroups[$yg] = ['id' => (string) $yg, 'nameShort' => $r['ygShort'], 'name' => $r['ygName'],
                    '_seq' => $r['ygID'] ? (int) $r['ygSeq'] : PHP_INT_MAX, 'total' => 0] + $zero;
            }
            $yearGroups[$yg][$r['status']]++;
            $yearGroups[$yg]['total']++;
            $month = substr((string) $r['timestampCreated'], 0, 7);
            if ($month !== '') $months[$month] = ($months[$month] ?? 0) + 1;

            $ticked = array_keys(json_decode((string) $r['milestones'], true) ?: []);
            $isOpen = $r['status'] === 'Pending' || $r['status'] === 'Waiting List';
            if ($isOpen) {
                $open++;
                foreach ($ticked as $m) if (isset($milestoneOpen[$m])) $milestoneOpen[$m]++;
            }
            $applications[] = [
                'id' => (string) $r['id'],
                'preferredName' => $r['preferredName'] ?: $r['firstName'],
                'surname' => $r['surname'],
                'status' => $r['status'],
                'yearGroupID' => (string) $yg,
                'yearGroup' => $r['ygShort'],
                'date' => substr((string) $r['timestampCreated'], 0, 10),
                // in the school's milestone order
                'milestones' => array_values(array_intersect($milestoneNames, $ticked)),
            ];
        }
        uasort($yearGroups, fn($a, $b) => $a['_seq'] <=> $b['_seq']);
        foreach ($yearGroups as &$g) unset($g['_seq']);
        unset($g);
        ksort($months);

        echo json_encode([
            'success'      => true,
            'today'        => date('Y-m-d'),
            'years'        => $yearList,          // this year, then next (if set up)
            'schoolYearID' => (string) $selected,
            'summary'      => $summary + ['total' => array_sum($summary), 'open' => $open, 'incomplete' => $incomplete],
            'yearGroups'   => array_values($yearGroups),  // year group order; id '0' = none chosen
            'months'       => array_map(fn($m, $n) => ['month' => $m, 'count' => $n], array_keys($months), $months),
            'milestones'   => array_map(fn($m) => ['name' => $m, 'open' => $milestoneOpen[$m]], $milestoneNames),
            'applications' => $applications,      // Manage Applications' order
        ]);
        exit;
    }

    // ── PARENT ENGAGEMENT (Insight 11) ────────────────────────────────────
    /*
     * Families = families with a student enrolled this school year (person
     * status Full); a family with children in two form groups is in both.
     * Parents = the family's adults with person status Full, leaving out
     * anyone who is also staff (a gibbonStaff record): their sign-ins are
     * mostly for work. A family whose adults are all staff is 'staff' and
     * isn't judged.
     * A parent's last activity = the later of gibbonPerson.lastTimestamp (last
     * sign-in, website or app; core and the module both set it) and their
     * latest School Connect session use (gibbonConnectSession.lastUsed, not
     * impersonation sessions). The app keeps people signed in for weeks, so
     * lastUsed is what shows they still use it.
     * Family status, first that applies: active (a parent active since the
     * term began: the latest term of the year begun by today, so reports sent
     * after term ends still count; no terms: the school year), earlier
     * (active before that), never (a parent may sign in but none ever has),
     * noLogin (no parent may sign in: canLogin N, or no adults).
     * Weekly sign-ins: Gibbon's log, 'Login - Success' by those parents in the
     * last 12 months (gibbonModuleID School Connect = app, else website);
     * weeks start on First Day Of The Week.
     */
    if ($action === 'engagement') {
        if ($access['engagement'] === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $today = date('Y-m-d');

        $stmt = $pdo->prepare("SELECT name, firstDay, lastDay FROM gibbonSchoolYearTerm
            WHERE gibbonSchoolYearID = ? AND firstDay <= ? ORDER BY firstDay DESC LIMIT 1");
        $stmt->execute([$yearID, $today]);
        $term = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $since = $term ? $term['firstDay'] : $year['firstDay'];

        // This year's students in families, with form group and year group
        $stmt = $pdo->prepare("SELECT fc.gibbonFamilyID AS fam, s.gibbonPersonID AS sid,
                s.preferredName, s.surname,
                fg.gibbonFormGroupID AS fgID, fg.nameShort AS fgShort, fg.name AS fgName,
                yg.sequenceNumber AS ygSeq
            FROM gibbonStudentEnrolment se
            JOIN gibbonPerson s ON (s.gibbonPersonID = se.gibbonPersonID AND s.status = 'Full')
            JOIN gibbonFamilyChild fc ON (fc.gibbonPersonID = se.gibbonPersonID)
            LEFT JOIN gibbonFormGroup fg ON (fg.gibbonFormGroupID = se.gibbonFormGroupID)
            LEFT JOIN gibbonYearGroup yg ON (yg.gibbonYearGroupID = se.gibbonYearGroupID)
            WHERE se.gibbonSchoolYearID = ?
            ORDER BY yg.sequenceNumber, fg.nameShort, s.surname, s.preferredName");
        $stmt->execute([$yearID]);
        $families = [];   // famID => ['children' => [], 'fg' => [fgID => true]]
        $formGroups = []; // fgID => info
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $f = (int) $r['fam'];
            $fg = $r['fgID'] ? (int) $r['fgID'] : 0;
            if (!isset($formGroups[$fg])) {
                $formGroups[$fg] = ['id' => (string) $fg, 'nameShort' => $r['fgShort'], 'name' => $r['fgName'],
                    '_seq' => $r['fgID'] ? (int) $r['ygSeq'] : PHP_INT_MAX];
            }
            $families[$f]['fg'][$fg] = true;
            $families[$f]['children'][(int) $r['sid']] = ['preferredName' => $r['preferredName'],
                'surname' => $r['surname'], 'formGroup' => $r['fgShort']];
        }

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM gibbonStudentEnrolment se
            JOIN gibbonPerson s ON (s.gibbonPersonID = se.gibbonPersonID AND s.status = 'Full')
            WHERE se.gibbonSchoolYearID = ?
            AND NOT EXISTS (SELECT 1 FROM gibbonFamilyChild fc WHERE fc.gibbonPersonID = se.gibbonPersonID)");
        $stmt->execute([$yearID]);
        $noFamily = (int) $stmt->fetchColumn();

        // Their adults
        $adults = [];  // famID => list
        $parentIDs = [];
        if ($families) {
            $stmt = $pdo->query("SELECT fa.gibbonFamilyID AS fam, p.gibbonPersonID AS pid, p.title,
                    p.preferredName, p.surname, p.canLogin, p.lastTimestamp, st.gibbonStaffID IS NOT NULL AS isStaff
                FROM gibbonFamilyAdult fa
                JOIN gibbonPerson p ON (p.gibbonPersonID = fa.gibbonPersonID AND p.status = 'Full')
                LEFT JOIN gibbonStaff st ON (st.gibbonPersonID = p.gibbonPersonID)
                WHERE fa.gibbonFamilyID IN (" . gibbonInsightsIDs(array_keys($families)) . ")
                ORDER BY fa.contactPriority, p.surname, p.preferredName");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $adults[(int) $r['fam']][] = $r;
                if (!$r['isStaff']) $parentIDs[(int) $r['pid']] = true;
            }
        }

        // Latest app use per person (the tables appear on first use)
        $appLast = [];
        if ($parentIDs) {
            $idList = gibbonInsightsIDs(array_keys($parentIDs));
            $hasImp = (bool) $pdo->query("SHOW TABLES LIKE 'gibbonConnectImpersonation'")->fetchColumn();
            if ($pdo->query("SHOW TABLES LIKE 'gibbonConnectSession'")->fetchColumn()) {
                $stmt = $pdo->query("SELECT cs.gibbonPersonID + 0 AS pid, MAX(cs.lastUsed) AS lastUsed
                    FROM gibbonConnectSession cs
                    WHERE cs.gibbonPersonID + 0 IN ($idList)"
                    . ($hasImp ? " AND cs.token NOT IN (SELECT token FROM gibbonConnectImpersonation)" : '') . "
                    GROUP BY cs.gibbonPersonID + 0");
                $appLast = array_map('strval', $stmt->fetchAll(PDO::FETCH_KEY_PAIR));
            }
        }

        $statuses = ['active', 'earlier', 'never', 'noLogin', 'staff'];
        $zero = array_fill_keys($statuses, 0);
        $summary = $zero + ['families' => 0, 'appEver' => 0, 'appThisTerm' => 0, 'parentsActive' => 0];
        foreach ($formGroups as &$g) $g += $zero + ['families' => 0];
        unset($g);
        $list = [];
        foreach ($families as $famID => $f) {
            $parents = [];
            $last = null; $lastApp = null; $canSignIn = false; $staffOnly = true;
            foreach ($adults[$famID] ?? [] as $a) {
                if ($a['isStaff']) continue;
                $staffOnly = false;
                $pid = (int) $a['pid'];
                $web = $a['lastTimestamp'] ?: null;
                $app = $appLast[$pid] ?? null;
                $act = max((string) $web, (string) $app) ?: null;
                if ($a['canLogin'] === 'Y') $canSignIn = true;
                if ($act !== null && ($last === null || $act > $last)) $last = $act;
                if ($app !== null && ($lastApp === null || $app > $lastApp)) $lastApp = $app;
                if ($act !== null && substr($act, 0, 10) >= $since) $summary['parentsActive']++;
                $parents[] = [
                    'name' => trim($a['preferredName'] . ' ' . $a['surname']),
                    'title' => $a['title'],
                    'canLogin' => $a['canLogin'] === 'Y',
                    'lastActive' => $act ? substr($act, 0, 10) : null,
                    'lastApp' => $app ? substr($app, 0, 10) : null,
                ];
            }
            $hasAdults = count($adults[$famID] ?? []) > 0;
            if ($staffOnly && $hasAdults) $status = 'staff';
            elseif ($last !== null && substr($last, 0, 10) >= $since) $status = 'active';
            elseif ($last !== null) $status = 'earlier';
            elseif ($canSignIn) $status = 'never';
            else $status = 'noLogin';

            $summary['families']++;
            $summary[$status]++;
            if ($lastApp !== null) $summary['appEver']++;
            if ($lastApp !== null && substr($lastApp, 0, 10) >= $since) $summary['appThisTerm']++;
            foreach (array_keys($f['fg']) as $fg) {
                $formGroups[$fg][$status]++;
                $formGroups[$fg]['families']++;
            }
            $list[] = [
                'id' => (string) $famID,
                'status' => $status,
                'lastActive' => $last ? substr($last, 0, 10) : null,
                'usesApp' => $lastApp !== null,
                'formGroupIDs' => array_map('strval', array_keys($f['fg'])),
                'children' => array_values($f['children']),
                'parents' => $parents,
            ];
        }
        if ($list) {
            $names = $pdo->query("SELECT gibbonFamilyID + 0, name FROM gibbonFamily
                WHERE gibbonFamilyID IN (" . gibbonInsightsIDs(array_keys($families)) . ")")->fetchAll(PDO::FETCH_KEY_PAIR);
            foreach ($list as &$l) $l['name'] = $names[(int) $l['id']] ?? '';
            unset($l);
            usort($list, fn($a, $b) => strcasecmp($a['name'], $b['name']));
        }
        uasort($formGroups, fn($a, $b) => [$a['_seq'], (string) $a['nameShort']] <=> [$b['_seq'], (string) $b['nameShort']]);
        foreach ($formGroups as &$g) unset($g['_seq']);
        unset($g);

        // Parent sign-ins week by week, last 12 months
        $firstDay = gibbonConnectFirstDayOfWeek($pdo);
        $from = gibbonConnectWeekStartFor((new DateTime($today))->modify('-12 months'), $firstDay);
        $weeks = [];
        for ($d = clone $from; $d->format('Y-m-d') <= $today; $d->modify('+7 days')) {
            $weeks[$d->format('Y-m-d')] = ['start' => $d->format('Y-m-d'), 'parents' => [], 'website' => 0, 'app' => 0];
        }
        if ($parentIDs) {
            $stmt = $pdo->prepare("SELECT l.gibbonPersonID + 0 AS pid, DATE(l.timestamp) AS d,
                    l.gibbonModuleID IS NOT NULL AND l.gibbonModuleID = (SELECT gibbonModuleID FROM gibbonModule WHERE name = 'School Connect') AS isApp
                FROM gibbonLog l
                WHERE l.title = 'Login - Success' AND l.timestamp >= ?
                AND l.gibbonPersonID IN (" . gibbonInsightsIDs(array_keys($parentIDs)) . ")");
            $stmt->execute([$from->format('Y-m-d')]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $w = gibbonConnectWeekStartFor(new DateTime($r['d']), $firstDay)->format('Y-m-d');
                if (!isset($weeks[$w])) continue;
                $weeks[$w]['parents'][(int) $r['pid']] = true;
                $weeks[$w][$r['isApp'] ? 'app' : 'website']++;
            }
        }
        $weekList = array_map(fn($w) => ['start' => $w['start'], 'parents' => count($w['parents']),
            'website' => $w['website'], 'app' => $w['app']], array_values($weeks));

        $stmt = $pdo->prepare("SELECT name, firstDay, lastDay FROM gibbonSchoolYearTerm
            WHERE lastDay >= ? AND firstDay <= ? ORDER BY firstDay");
        $stmt->execute([$from->format('Y-m-d'), $today]);
        $terms = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode([
            'success'    => true,
            'today'      => $today,
            'since'      => $since,
            'termName'   => $term['name'] ?? null,     // null: no terms, so the school year
            'summary'    => $summary,                  // family counts by status; parentsActive = parents
            'noFamily'   => $noFamily,                 // this year's students in no family
            'weeks'      => $weekList,                 // 12 months, oldest first
            'terms'      => $terms,                    // terms in those 12 months, to mark term ends
            'formGroups' => array_values($formGroups), // year group order; id '0' = no form group
            'families'   => $list,                     // by family name
        ]);
        exit;
    }

    // ── MARKBOOK (Insight 7) ──────────────────────────────────────────────
    if ($action === 'markbook' || $action === 'markbookClass') {
        $scope = $access['markbook'];
        if ($scope === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $today = date('Y-m-d');
        $term = gibbonInsightsMarkbookTerm($pdo, $yearID, $today);
        $ids = null;  // null: all this year's classes
        if ($action === 'markbookClass') {
            $id = (int) ($input['classID'] ?? 0);
            if ($scope === 'own' && !in_array($id, $access['myMarkbookClassIDs'], true)) {
                echo json_encode(['success' => false, 'message' => "You don't have access to this class."]);
                exit;
            }
            $ids = [$id];
        } elseif ($scope === 'own') {
            $ids = $access['myMarkbookClassIDs'];
        }
        $mb = gibbonInsightsMarkbookData($pdo, $yearID, $term, $ids, $today);

        if ($action === 'markbookClass') {
            $c = $mb['classes'][0] ?? null;
            if (!$c) {
                echo json_encode(['success' => false, 'message' => 'Class not found.']);
                exit;
            }
            echo json_encode(['success' => true, 'term' => $term, 'percent' => $mb['percent'], 'class' => $c] + $mb['detail'][$c['id']]);
            exit;
        }
        $classes = $mb['classes'];
        echo json_encode([
            'success' => true,
            'term'    => $term,    // {id, name, firstDay, lastDay} or null
            'percent' => $mb['percent'],  // averages are percentages (show a % sign)
            'scope'   => $scope,   // 'all': whole school; 'own': the classes they teach
            'summary' => [
                'classes'       => count($classes),
                'withColumns'   => count(array_filter($classes, fn($c) => $c['columns'] > 0)),
                'nothingMarked' => count(array_filter($classes, fn($c) => $c['columns'] > 0 && $c['marked'] === 0)),
                'allMarked'     => count(array_filter($classes, fn($c) => $c['columns'] > 0 && $c['marked'] === $c['columns'] && $c['missing'] === 0)),
                'withMissing'   => count(array_filter($classes, fn($c) => $c['missing'] > 0)),
                'missing'       => array_sum(array_column($classes, 'missing')),
            ],
            'classes' => $classes,  // least complete first
        ]);
        exit;
    }

    // ── LESSON PLANNING (Insight 5) ───────────────────────────────────────
    if ($action === 'planning') {
        $scope = $access['planning'];
        if ($scope === '') {
            echo json_encode(['success' => false, 'message' => "You don't have access to this insight."]);
            exit;
        }
        $today = date('Y-m-d');
        $pl = gibbonInsightsPlanningData($pdo, $yearID, $scope === 'own' ? $access['myPlanningClassIDs'] : null, $today);
        echo json_encode([
            'success'  => true,
            'scope'    => $scope,     // 'all': whole school; 'own': the classes they teach
            'today'    => $today,
            'term'     => $pl['term'],     // {id, name, firstDay, lastDay} or null
            'weeks'    => $pl['weeks'],    // [{kind: this|next|last, start, end, lessons, planned, homework}]
            'trend'    => $pl['trend'],    // this term, week by week (to the end of next week)
            'summary'  => $pl['summary'],  // this term to today: {lessons, planned, homework}
            'classes'  => $pl['classes'],  // least planned first; weeks[] matches weeks[]
            'teachers' => $scope === 'all' ? $pl['teachers'] : [],
        ]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);

} catch (PDOException $e) {
    error_log('School Connect insights.php DB error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
}
