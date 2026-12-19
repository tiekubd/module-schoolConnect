<?php
// auth.php — include AFTER cors.php, config.php, and PDO setup in every
// protected endpoint. Call gibbonConnectRequireAuth($pdo) to validate the
// request's Bearer token. On success it returns:
//   ['personID' => ..., 'role' => ..., 'category' => ..., 'roleID' => ...,
//    'hasMultipleRoles' => bool, 'schoolYearID' => ..., 'isCurrentYear' => bool]
// On failure it sends a 401 JSON response and exits — the calling endpoint
// does not need to do anything further in that case.
//
// IMPORTANT: 'role' is the NAME of whichever role the user has SELECTED
// (defaults to their gibbonRoleIDPrimary if they haven't switched). Every
// endpoint that branches on role — permission checks, "Administrator sees
// all classes vs Teacher sees their own" style queries, etc — already reads
// $authUser['role'], so role-switching works everywhere automatically once
// this resolution is correct here. No endpoint-by-endpoint sweep needed,
// unlike school year (which is used to filter query results, not just gate
// access, so each endpoint needed its own change).
//
// 'category' is Gibbon's own fixed classification for the role — 'Staff',
// 'Student', 'Parent', or 'Other' — regardless of what a school names or
// adds as a custom role (e.g. a school's own "Principal" role is still
// category 'Staff'). PREFER THIS over checking 'role' against a literal
// name list wherever the real intent is "any staff member" / "any
// student" / etc, rather than one specific named role — a hardcoded name
// list silently excludes any custom role a school has added.
//
// 'schoolYearID' is the year the user has SELECTED (defaults to the
// Current year if they haven't switched). Every endpoint that used to run:
//   SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE status='Current' LIMIT 1
// should use $authUser['schoolYearID'] instead.

/**
 * The current date and time as Gibbon itself writes it: PHP's clock in the
 * school's timezone (set from gibbonSetting System/timezone in
 * gibbonConnectRequireAuth below), as 'Y-m-d H:i:s'.
 *
 * Use this, never MySQL NOW(), for any timestamp written to a Gibbon table.
 * Gibbon never changes the database connection's timezone and stores its
 * own local-time strings, so NOW() (the database server's clock, often UTC)
 * recorded times hours off from Gibbon's: an attendance register taken at
 * 20:09 in Houston showed in Gibbon as 02:09 the next day. NOW() is still
 * fine for School Connect's own tables, where it is only ever compared
 * with NOW() again.
 */
function gibbonConnectNow(): string {
    return date('Y-m-d H:i:s');
}

/**
 * The app's sign-in token for this request, or '' if none was sent.
 *
 * The app sends it as "Authorization: Bearer <token>". Some hosting setups
 * (seen on Nginx in front of Apache/PHP-CGI) strip the Authorization header
 * before PHP runs, so the login works but every request after it fails and
 * the app returns to the login screen. From app 1.16.14 the app also sends
 * the token in a custom "X-School-Connect-Token" header, which servers pass
 * through untouched. Checked here, in order:
 *   1. Authorization via getallheaders() (either key casing)
 *   2. $_SERVER['HTTP_AUTHORIZATION'] (PHP-FPM, or rewritten by .htaccess)
 *   3. $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] (Apache after an internal redirect)
 *   4. X-School-Connect-Token
 */
/**
 * Gibbon's System Settings → First Day Of The Week: 'Monday', 'Sunday' or
 * 'Saturday', as Gibbon's own calendars use it. Monday if unset or unknown
 * (what the app always used before module 1.16.21).
 */
function gibbonConnectFirstDayOfWeek(PDO $pdo): string {
    $stmt = $pdo->prepare("SELECT value FROM gibbonSetting WHERE scope = 'System' AND name = 'firstDayOfTheWeek'");
    $stmt->execute();
    $v = (string) $stmt->fetchColumn();
    return in_array($v, ['Monday', 'Sunday', 'Saturday'], true) ? $v : 'Monday';
}

// ── Who may take which register (Gibbon core v30's permissions) ─────────────
// isActionAccessible() for the person's current role, as the website checks:
//   Form group: "Attendance By Form Group_all" any form group;
//               "Attendance By Form Group_myGroups" only those they tutor.
//   Class:      "Attendance By Class" (attendance_take_byCourseClass.php).
// Before 1.16.19 the app went by role name (Teacher / Administrator only),
// which left out custom roles and the module didn't check saves at all.
function gibbonConnectAttendanceActions(PDO $pdo, $roleID): array
{
    $stmt = $pdo->prepare("SELECT gibbonAction.name
        FROM gibbonAction
        JOIN gibbonModule ON (gibbonModule.gibbonModuleID = gibbonAction.gibbonModuleID)
        JOIN gibbonPermission ON (gibbonPermission.gibbonActionID = gibbonAction.gibbonActionID)
        WHERE gibbonModule.name = 'Attendance' AND gibbonModule.active = 'Y'
        AND gibbonPermission.gibbonRoleID = ?
        AND (gibbonAction.URLList LIKE '%attendance_take_byFormGroup.php%'
          OR gibbonAction.URLList LIKE '%attendance_take_byCourseClass.php%')");
    $stmt->execute([$roleID]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}

/** ['formGroup' => 'all'|'myGroups'|'', 'class' => bool, 'myFormGroupIDs' => [...]] */
function gibbonConnectAttendanceAccess(PDO $pdo, array $authUser): array
{
    $actions = gibbonConnectAttendanceActions($pdo, $authUser['roleID'] ?? '');
    $formGroup = in_array('Attendance By Form Group_all', $actions, true) ? 'all'
        : (in_array('Attendance By Form Group_myGroups', $actions, true) ? 'myGroups' : '');
    $mine = [];
    if (!empty($authUser['schoolYearID'])) {
        $pid = $authUser['personID'];
        $stmt = $pdo->prepare("SELECT gibbonFormGroupID FROM gibbonFormGroup
            WHERE gibbonSchoolYearID = ? AND attendance = 'Y'
            AND (gibbonPersonIDTutor = ? OR gibbonPersonIDTutor2 = ? OR gibbonPersonIDTutor3 = ?)");
        $stmt->execute([$authUser['schoolYearID'], $pid, $pid, $pid]);
        $mine = array_map(fn($id) => (string) (int) $id, $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
    return [
        'formGroup'      => $formGroup,
        'class'          => in_array('Attendance By Class', $actions, true),
        'myFormGroupIDs' => $mine,
    ];
}

/**
 * Does this role hold this Gibbon action? (module 1.16.32)
 * Same rule as core's isActionAccessible(): a permission row for the role,
 * on an active module. Pass several action names to ask "any of these".
 */
function gibbonConnectCanAction(PDO $pdo, $roleID, string $module, $actions): bool
{
    static $cache = [];
    $actions = (array) $actions;
    $key = $roleID . '|' . $module . '|' . implode(',', $actions);
    if (isset($cache[$key])) return $cache[$key];
    if (!$roleID || !$actions) return $cache[$key] = false;
    $marks = implode(',', array_fill(0, count($actions), '?'));
    $stmt = $pdo->prepare("SELECT 1 FROM gibbonAction
        JOIN gibbonModule ON (gibbonModule.gibbonModuleID = gibbonAction.gibbonModuleID)
        JOIN gibbonPermission ON (gibbonPermission.gibbonActionID = gibbonAction.gibbonActionID)
        WHERE gibbonModule.name = ? AND gibbonModule.active = 'Y'
        AND gibbonPermission.gibbonRoleID = ? AND gibbonAction.name IN ($marks) LIMIT 1");
    $stmt->execute(array_merge([$module, $roleID], $actions));
    return $cache[$key] = (bool) $stmt->fetchColumn();
}

/**
 * The Gibbon actions each app feature follows (module 1.16.32). Before this,
 * these features went by role name ("Administrator" / "Teacher"), which
 * left out schools' own roles (e.g. "School Administrator", "Support Staff").
 * Keys are what api/access.php returns and what the endpoints check.
 */
function gibbonConnectFeatureActions(): array
{
    return [
        'markbook'          => ['Markbook', ['View Markbook_allClassesAllData', 'View Markbook_myClasses']],
        'planner'           => ['Planner', ['Lesson Planner_viewEditAllClasses', 'Lesson Planner_viewAllEditMyClasses',
                                            'Lesson Planner_viewOnly', 'Lesson Planner_viewMyClasses']],
        'logBehaviour'      => ['Behaviour', ['Manage Behaviour Records_all', 'Manage Behaviour Records_my']],
        'masterTimetable'   => ['Timetable', ['View Master Timetable']],
        'adminUsers'        => ['User Admin', ['Manage Users_edit', 'Manage Users_editDelete']],
        'adminFamilies'     => ['User Admin', ['Manage Families']],
        'adminStaff'        => ['Staff', ['Manage Staff_general', 'Manage Staff_confidential']],
        'adminCourses'      => ['Timetable Admin', ['Manage Courses & Classes']],
        'adminCourseEnrol'  => ['Timetable Admin', ['Course Enrolment by Class', 'Course Enrolment by Person']],
        'adminStudentEnrol' => ['Admissions', ['Student Enrolment']],
        'adminSchool'       => ['School Admin', ['Manage School Years', 'Manage Terms', 'Days of the Week', 'Manage Special Days']],
        'schoolConnect'     => ['School Connect', ['Manage School Connect']],
        // Shown in the Admin screen; impersonate.php adds its own stricter
        // checks (config allow-list, primary Administrator role).
        'impersonate'       => ['System Admin', ['Impersonate User']],
    ];
}

/** [feature => bool] for the signed-in role. Staff features need a Staff role. */
function gibbonConnectFeatureAccess(PDO $pdo, array $authUser): array
{
    $out = [];
    $isStaff = ($authUser['category'] ?? '') === 'Staff';
    foreach (gibbonConnectFeatureActions() as $feature => [$module, $actions]) {
        $out[$feature] = $isStaff && gibbonConnectCanAction($pdo, $authUser['roleID'] ?? '', $module, $actions);
    }
    return $out;
}

/** Stop with 403 unless the signed-in role has this feature. */
function gibbonConnectRequireFeature(PDO $pdo, array $authUser, string $feature, string $message): void
{
    $access = gibbonConnectFeatureAccess($pdo, $authUser);
    if (empty($access[$feature])) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => $message]);
        exit;
    }
}

/**
 * The term a term picker opens on (1.16.34): the term containing today; between
 * terms, the latest term that has begun (so after Term 1 ends it stays on Term 1
 * until Term 2 starts, not the year's last term); before the first term, the
 * first. A past year therefore opens on its last term, as before. $terms: rows
 * with gibbonSchoolYearTermID, firstDay, lastDay, in firstDay order.
 */
function gibbonConnectDefaultTermID(array $terms, string $today): ?string
{
    $started = null;
    foreach ($terms as $t) {
        if ($today >= $t['firstDay'] && $today <= $t['lastDay']) return (string) $t['gibbonSchoolYearTermID'];
        if ($t['firstDay'] <= $today) $started = (string) $t['gibbonSchoolYearTermID'];
    }
    return $started ?? (isset($terms[0]) ? (string) $terms[0]['gibbonSchoolYearTermID'] : null);
}

function gibbonConnectCanTakeFormGroup(array $access, $formGroupID): bool
{
    if ($access['formGroup'] === 'all') return true;
    return $access['formGroup'] === 'myGroups'
        && in_array((string) (int) $formGroupID, $access['myFormGroupIDs'], true);
}

/**
 * The school's week for month calendars, as Gibbon core v30's Student History
 * (modules/Attendance/src/StudentHistoryData.php): weeks start on System
 * Settings > First Day Of The Week, and show only the days ticked as school
 * days in School Admin > Days of the Week. Returns
 *   'start' => 'Monday' | 'Sunday' | 'Saturday'
 *   'days'  => school days' short names ('Mon', ...) in the order they fall
 *              in such a week, e.g. ['Sun','Mon','Tue','Wed','Thu'].
 */
function gibbonConnectSchoolWeek(PDO $pdo): array {
    $start = gibbonConnectFirstDayOfWeek($pdo);
    $school = array_flip($pdo->query("SELECT nameShort FROM gibbonDaysOfWeek WHERE schoolDay = 'Y'")->fetchAll(PDO::FETCH_COLUMN));
    $days = [];
    $d = new DateTime('next ' . $start);
    for ($i = 0; $i < 7; $i++, $d->modify('+1 day')) {
        if (isset($school[$d->format('D')])) $days[] = $d->format('D');
    }
    return ['start' => $start, 'days' => $days ?: ['Mon', 'Tue', 'Wed', 'Thu', 'Fri']];
}

/** $date moved back to the first day of its week (Gibbon's First Day Of The Week). */
function gibbonConnectWeekStartFor(DateTime $date, string $weekStart): DateTime {
    while ($date->format('l') !== $weekStart) $date->modify('-1 day');
    return $date;
}

function gibbonConnectBearerToken(): string {
    $headers = function_exists('getallheaders') ? getallheaders() : [];
    $headers = is_array($headers) ? array_change_key_case($headers, CASE_LOWER) : [];

    $candidates = [
        $headers['authorization'] ?? '',
        $_SERVER['HTTP_AUTHORIZATION'] ?? '',
        $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '',
    ];
    foreach ($candidates as $value) {
        if (is_string($value) && preg_match('/Bearer\s+([A-Za-z0-9]+)/i', $value, $m)) {
            return $m[1];
        }
    }

    $custom = $headers['x-school-connect-token'] ?? ($_SERVER['HTTP_X_SCHOOL_CONNECT_TOKEN'] ?? '');
    if (is_string($custom) && preg_match('/^[A-Za-z0-9]+$/', trim($custom))) {
        return trim($custom);
    }
    return '';
}

function gibbonConnectRequireAuth(PDO $pdo): array {
    // Defensive, self-healing table creation — see login.php for the full
    // rationale. Included here too as defense-in-depth: every legitimate
    // call path requires login.php to have run first (no token exists
    // without it), but this guards against the table being missing for
    // any other reason on a given request.
    static $tableChecked = false;
    if (!$tableChecked) {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `gibbonConnectSession` (
              `gibbonConnectSessionID` int(11) NOT NULL AUTO_INCREMENT,
              `token` varchar(64) NOT NULL,
              `gibbonPersonID` varchar(20) NOT NULL,
              `role` varchar(50) NOT NULL,
              `selectedSchoolYearID` int(10) unsigned DEFAULT NULL,
              `selectedRoleID` varchar(20) DEFAULT NULL,
              `created` datetime NOT NULL,
              `expires` datetime NOT NULL,
              `lastUsed` datetime NOT NULL,
              PRIMARY KEY (`gibbonConnectSessionID`),
              UNIQUE KEY `token` (`token`),
              KEY `idx_gibbonConnectSession_token` (`token`),
              KEY `idx_gibbonConnectSession_expires` (`expires`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
        $tableChecked = true;
    }

    // Apply the school's configured timezone (gibbonSetting: System/timezone)
    // before any date/time logic runs. Without this, PHP's date()/time()
    // calls fall back to the server's raw default (often UTC), which can
    // silently disagree with both the school's actual local time and
    // whatever timezone the requesting device is in — this is what caused
    // an out-of-term date to briefly show as "today" during Timetable
    // testing. Every endpoint calls this function first, so setting it
    // here applies it everywhere with no per-endpoint changes needed.
    static $timezoneSet = false;
    if (!$timezoneSet) {
        $tzStmt = $pdo->query("SELECT value FROM gibbonSetting WHERE scope = 'System' AND name = 'timezone' LIMIT 1");
        $timezone = $tzStmt->fetchColumn();
        date_default_timezone_set(!empty($timezone) ? $timezone : 'UTC');
        $timezoneSet = true;
    }

    $token = gibbonConnectBearerToken();
    if ($token === '') {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Missing or invalid Authorization header']);
        exit;
    }

    $stmt = $pdo->prepare("
        SELECT gibbonPersonID, role, expires, selectedSchoolYearID, selectedRoleID
        FROM gibbonConnectSession
        WHERE token = ?
        LIMIT 1
    ");
    $stmt->execute([$token]);
    $session = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$session || strtotime($session['expires']) < time()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Session expired, please log in again']);
        exit;
    }

    // An Impersonate User token (see impersonate.php) has a fixed 2-hour
    // life: it is never extended, so an impersonation can't linger. The
    // table only exists from module 1.16.09; before that, nothing is an
    // impersonation.
    $isImpersonation = false;
    try {
        $impStmt = $pdo->prepare("SELECT 1 FROM gibbonConnectImpersonation WHERE token = ? LIMIT 1");
        $impStmt->execute([$token]);
        $isImpersonation = (bool) $impStmt->fetchColumn();
    } catch (PDOException $e) {
        $isImpersonation = false;
    }

    if ($isImpersonation) {
        $update = $pdo->prepare("UPDATE gibbonConnectSession SET lastUsed = NOW() WHERE token = ?");
        $update->execute([$token]);
    } else {
        // Sliding expiry: extend session on activity so active users are never
        // logged out mid-use, while idle/stolen tokens still die eventually.
        $newExpires = date('Y-m-d H:i:s', strtotime('+30 days'));
        $update = $pdo->prepare("UPDATE gibbonConnectSession SET lastUsed = NOW(), expires = ? WHERE token = ?");
        $update->execute([$newExpires, $token]);
    }

    // ── Resolve the active school year ──────────────────────────────────────
    $currentYearStmt = $pdo->query("
        SELECT gibbonSchoolYearID, name
        FROM gibbonSchoolYear WHERE status = 'Current' LIMIT 1
    ");
    $currentYear = $currentYearStmt->fetch(PDO::FETCH_ASSOC);
    $currentYearID = $currentYear['gibbonSchoolYearID'] ?? null;

    $activeYearID = $session['selectedSchoolYearID'] ?: $currentYearID;
    $isCurrentYear = ($activeYearID == $currentYearID);

    // Guard against a stale/deleted selected year (e.g. year was removed
    // from Gibbon after the user switched to it) — fall back to Current
    // rather than silently querying with an invalid ID everywhere.
    if (!$isCurrentYear) {
        $checkStmt = $pdo->prepare("SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE gibbonSchoolYearID = ? LIMIT 1");
        $checkStmt->execute([$activeYearID]);
        if (!$checkStmt->fetch()) {
            $activeYearID = $currentYearID;
            $isCurrentYear = true;
        }
    }

    // ── Resolve the active role ───────────────────────────────────────────────
    $personStmt = $pdo->prepare("
        SELECT gibbonRoleIDPrimary, gibbonRoleIDAll
        FROM gibbonPerson WHERE gibbonPersonID = ? LIMIT 1
    ");
    $personStmt->execute([$session['gibbonPersonID']]);
    $personRow = $personStmt->fetch(PDO::FETCH_ASSOC);

    $primaryRoleID = $personRow['gibbonRoleIDPrimary'] ?? null;
    $allRoleIDsRaw = !empty($personRow['gibbonRoleIDAll']) ? $personRow['gibbonRoleIDAll'] : $primaryRoleID;
    $availableRoleIDs = array_values(array_filter(array_map('trim', explode(',', (string)$allRoleIDsRaw))));
    if (empty($availableRoleIDs) && $primaryRoleID) {
        $availableRoleIDs = [$primaryRoleID];
    }

    // Use the selected role only if it's still one this person actually
    // holds (guards against a role being removed from their account after
    // they switched to it) — otherwise fall back to their primary role.
    // Cast to int before comparing — gibbonConnectSession.selectedRoleID
    // (plain INT) and gibbonRole.gibbonRoleID (ZEROFILL, reached here via
    // gibbonPerson.gibbonRoleIDAll) can render differently as strings for
    // the same role (e.g. "1" vs "001"). A strict string in_array() would
    // wrongly reject a legitimate role switch and silently fall back to
    // the primary role on every request — the switch would appear to work
    // in the UI but never actually take effect server-side.
    $activeRoleID = $session['selectedRoleID'];
    $availableRoleIDsAsInts = array_map('intval', $availableRoleIDs);
    if (!$activeRoleID || !in_array((int) $activeRoleID, $availableRoleIDsAsInts, true)) {
        $activeRoleID = $primaryRoleID;
    }

    // Resolve the role ID to its name AND category.
    //
    // 'role' (name) is what every existing endpoint branches on
    // ('Administrator', 'Teacher', etc) — a school-editable label that can
    // be renamed or duplicated with a custom name (e.g. a "Principal" role
    // a school added themselves). Kept exactly as before for backward
    // compatibility.
    //
    // 'category' is new: Gibbon's own underlying classification for the
    // role — 'Staff', 'Student', 'Parent', or 'Other' — fixed regardless
    // of what a school names or adds as a custom role. This is what
    // Gibbon core itself actually keys real permission logic on (see
    // e.g. student_search.php's own "All Students" filter, which already
    // joins on gibbonRole.category = 'Student' rather than a name list).
    //
    // A hardcoded check like in_array($authUser['role'], ['Administrator',
    // 'Teacher', 'Support Staff']) silently excludes any custom-named
    // staff role (a real bug we hit: a school's "Principal" role, which
    // Gibbon itself correctly treats as category 'Staff', failed every
    // endpoint that checked the literal name list instead). New checks —
    // and existing ones as they get revisited — should prefer
    // $authUser['category'] === 'Staff' over an ever-growing, always-
    // incomplete list of literal role names.
    $roleName = $session['role']; // fallback: whatever was recorded at login
    $roleCategory = null;
    if ($activeRoleID) {
        $roleStmt = $pdo->prepare("SELECT name, category FROM gibbonRole WHERE gibbonRoleID = ? LIMIT 1");
        $roleStmt->execute([$activeRoleID]);
        $roleRow = $roleStmt->fetch(PDO::FETCH_ASSOC);
        if ($roleRow) {
            $roleName = $roleRow['name'];
            $roleCategory = $roleRow['category'];
        }
    }

    // Phone alerts (module 1.16.38): a catch-up run after this request, for
    // schools whose cron isn't running. Only when alerts are on; the run
    // itself starts after the app has its answer (see push_lib.php,
    // gibbonConnectPushMaybeRun). Never allowed to break the request.
    static $pushChecked = false;
    if (!$pushChecked) {
        $pushChecked = true;
        try {
            $pushStmt = $pdo->query("SELECT value FROM gibbonSetting WHERE scope = 'School Connect' AND name = 'pushEnabled' LIMIT 1");
            if ($pushStmt->fetchColumn() === 'Y') {
                require_once __DIR__ . '/push_lib.php';
                gibbonConnectPushMaybeRun($pdo);
            }
        } catch (Throwable $e) {
            error_log('School Connect push catch-up check: ' . $e->getMessage());
        }
    }

    return [
        'personID'         => $session['gibbonPersonID'],
        'role'             => $roleName,
        'category'         => $roleCategory,
        'roleID'           => $activeRoleID,
        'hasMultipleRoles' => count($availableRoleIDs) > 1,
        'schoolYearID'     => $activeYearID,
        'isCurrentYear'    => $isCurrentYear,
        'isImpersonation'  => $isImpersonation,
        'token'            => $token,
    ];
}

// Convenience helper: call this when an endpoint allows a request to act on
// a *different* person's data (e.g. a teacher viewing a student profile).
// Any Staff member (category, not a literal role-name list — see auth.php
// header) can access another person's data; anyone else falls back to
// their own, except a Parent viewing their own genuinely linked child
// (see below).
//
// Usage:
//   $authUser = gibbonConnectRequireAuth($pdo);
//   $targetPersonID = gibbonConnectResolvePersonID($input['personID'] ?? null, $authUser, $pdo);
//
// CHANGED: previously took an explicit $rolesAllowedToViewOthers array
// from each caller. Checked across all 8 real call sites in this codebase
// (homework_calendar.php, markbook.php, my_timetable.php, planner.php,
// reports_byStudent.php, reports_download.php, student_profile.php,
// timetable.php) — every single one passed the identical literal list,
// ['Administrator', 'Teacher', 'Support Staff'], with zero exceptions.
// That parameter never actually expressed anything narrower than "any
// Staff member" in practice, so it's been replaced with a direct category
// check here instead — fixing, in one place, the same bug we found in
// student_search.php/staff_directory.php: a school's custom-named staff
// role (e.g. "Principal") failing a literal name-list check even though
// Gibbon itself correctly classifies it as category 'Staff'.
//
// Pass $pdo to also allow a Parent to view their own child's data, verified
// against gibbonFamilyAdult/gibbonFamilyChild (childDataAccess='Y') rather
// than a blanket category check — a Parent should only ever see their own
// children, never "any student".
function gibbonConnectResolvePersonID(?string $requestedPersonID, array $authUser, ?PDO $pdo = null): string {
    if (empty($requestedPersonID)) {
        return $authUser['personID'];
    }
    if ($authUser['category'] === 'Staff') {
        return $requestedPersonID;
    }
    if ($authUser['category'] === 'Parent' && $pdo !== null) {
        $check = $pdo->prepare("
            SELECT fa.gibbonPersonID
            FROM gibbonFamilyAdult fa
            JOIN gibbonFamilyChild fc ON fc.gibbonFamilyID = fa.gibbonFamilyID
            WHERE fa.gibbonPersonID = ? AND fc.gibbonPersonID = ?
            AND fa.childDataAccess = 'Y' LIMIT 1
        ");
        $check->execute([$authUser['personID'], $requestedPersonID]);
        if ($check->fetch()) {
            return $requestedPersonID;
        }
    }
    return $authUser['personID'];
}
