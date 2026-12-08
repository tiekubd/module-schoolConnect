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
Staff roles only (role category Staff), and only while the Attendance module
is active.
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
        'myFormGroupIDs' => [], 'myClassIDs' => [],
    ];
    if (($u['category'] ?? '') !== 'Staff' || empty($u['schoolYearID'])) return $none;
    $active = $pdo->query("SELECT 1 FROM gibbonModule WHERE name = 'Attendance' AND active = 'Y'")->fetchColumn();
    if (!$active) return $none;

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
        'myFormGroupIDs' => $myFG,
        'myClassIDs'     => $myCL,
    ];
    $out['available'] = $out['registers']['formGroups'] !== '' || $out['registers']['classes'] !== ''
        || $out['mix'] !== '' || in_array(true, $out['trends'], true) || $out['students'] !== '';
    return $out;
}

/** The access answer the app sees (without the ID lists). */
function gibbonInsightsPublicAccess(array $a): array
{
    unset($a['myFormGroupIDs'], $a['myClassIDs']);
    return $a;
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
        $rates = [];
        foreach ($byWeek as [$present, $absent]) {
            $rates[] = [
                'present' => $present,
                'absent'  => $absent,
                'rate'    => ($present + $absent) > 0 ? round(100 * $present / ($present + $absent), 1) : null,
            ];
        }
        unset($s['days'], $s['seq']);
        $s['weeks'] = $rates;
        $out[] = $s;
    }
    return $out;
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

        $collect = function (PDOStatement $stmt) {
            $out = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $id = (string) $r['id'];
                if (!isset($out[$id])) $out[$id] = ['id' => $id, 'nameShort' => $r['nameShort'], 'name' => $r['name'],
                    'seq' => $r['seq'], 'days' => []];
                $out[$id]['days'][$r['date']] = [(int) $r['present'], (int) $r['absent']];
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
            $add = function (array &$list, string $id, string $short, string $name, $seq, string $date, int $wasIn) {
                if (!isset($list[$id])) $list[$id] = ['id' => $id, 'nameShort' => $short, 'name' => $name, 'seq' => $seq, 'days' => []];
                $list[$id]['days'][$date][$wasIn ? 0 : 1] = ($list[$id]['days'][$date][$wasIn ? 0 : 1] ?? 0) + 1;
            };
            foreach ($marks as [$pid, $date, $wasIn]) {
                $e = $enrol[(int) $pid] ?? null;
                if (!$e) continue;  // not enrolled this year
                if ($access['trends']['school']) {
                    $add($school, (string) $e['gibbonYearGroupID'], $e['ygShort'], $e['ygName'], (int) $e['sequenceNumber'], $date, (int) $wasIn);
                }
                if ($access['trends']['formGroups'] && isset($mine[(int) $e['gibbonFormGroupID']])) {
                    $add($tutor, (string) $e['gibbonFormGroupID'], $e['fgShort'], $e['fgName'], strlen($e['fgName']), $date, (int) $wasIn);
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
            $series['school'] = gibbonInsightsWeekly($school, $weeks, $weekOf);
            $series['formGroups'] = gibbonInsightsWeekly($tutor, $weeks, $weekOf);
        }

        if ($access['trends']['classes']) {
            // The class register marks themselves (one per student per lesson).
            $stmt = $pdo->prepare("SELECT l.date, cc.gibbonCourseClassID AS id,
                    CONCAT(c.nameShort, '.', cc.nameShort) AS nameShort, c.name, CONCAT(c.nameShort, '.', cc.nameShort) AS seq,
                    SUM(l.direction = 'In') AS present, SUM(l.direction = 'Out') AS absent
                FROM gibbonAttendanceLogPerson l
                JOIN gibbonCourseClass cc ON (cc.gibbonCourseClassID = l.gibbonCourseClassID)
                JOIN gibbonCourse c ON (c.gibbonCourseID = cc.gibbonCourseID)
                WHERE l.context = 'Class' AND c.gibbonSchoolYearID = :year
                AND l.date BETWEEN :rangeStart AND :rangeEnd
                AND cc.gibbonCourseClassID IN (" . gibbonInsightsIDs($access['myClassIDs']) . ")
                GROUP BY l.date, cc.gibbonCourseClassID, c.nameShort, cc.nameShort, c.name");
            $stmt->execute($params);
            $series['classes'] = gibbonInsightsWeekly($collect($stmt), $weeks, $weekOf);
        }

        echo json_encode([
            'success'  => true,
            'range'    => $range,
            'termName' => $termName,
            'start'    => $start,
            'end'      => $until,
            'firstDayOfTheWeek' => $firstDay,
            'weeks'    => array_values($weeks),
            'series'   => $series,   // each: [{id, nameShort, name, weeks: [{present, absent, rate|null}]}]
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

    echo json_encode(['success' => false, 'message' => 'Unknown action']);

} catch (PDOException $e) {
    error_log('School Connect insights.php DB error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
}
