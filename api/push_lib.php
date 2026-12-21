<?php
/*
School Connect - Mobile API Module
Copyright (C) 2026, High Point Education
*/

// push_lib.php — phone alerts (module 1.16.38). Shared code, not an
// endpoint. Included by push_register.php, push_verify.php, auth.php (the
// "catch-up" run after app requests), messenger_wall_count.php and the
// cron script cli/pushAlerts.php.
//
// HOW IT WORKS
//   Gibbon has no hook a module can listen to when a notification is
//   created (core's NotificationSender writes straight to
//   gibbonNotification), so alerts are found by a run that repeats:
//   cron every 5 minutes (cli/pushAlerts.php), plus a catch-up run after
//   app requests, at most once a minute, when cron hasn't run for 10
//   minutes. Each run:
//     1. Bell: gibbonNotification rows still New whose timestamp is from
//        the last run's second onwards and before this run's second (so a
//        notification written in the same second as a run is never lost
//        or sent twice). Gibbon writes timestamp with MySQL NOW() both when
//        it adds a notification and when it bumps the count of an
//        identical one (NotificationGateway, v30), so comparing with NOW()
//        catches both. One alert per person per run.
//     2. Message Wall: messages on today's wall that weren't there at the
//        last run; each person gets an alert if one of them is on their
//        wall (same targeting as the app's Message Wall).
//     3. Absence: once a day, at the school's chosen time, to parents of
//        children whose latest school mark today is absent (optionally
//        late). Same "latest mark" rule as Insights.
//   No alerts between 20:00 and 06:30 school time: anything new waits for
//   the first run after 06:30.
//
// WHAT LEAVES THE SCHOOL'S SERVER
//   Alerts go to High Point's relay (portal.highpointedu.com/license/
//   push.php), which holds the Firebase key and passes them to Google
//   Firebase Cloud Messaging (and, for iPhones, Apple). Each alert is the
//   device's push token, the school's name, a fixed sentence with no names
//   or details ("You have a new notification."), the kind of alert, the
//   unread count for the app badge and this server's host name. Details
//   stay on the school's server; the app loads them when the alert is
//   tapped.
//
// RELAY AUTHENTICATION
//   The first time it needs to send, the module creates a random secret
//   (setting pushSecret) and registers it with the relay. The relay checks
//   the request really comes from this school by calling push_verify.php
//   on this server's absoluteURL, which answers HMAC("verify:" . challenge)
//   with the secret, only for 2 minutes after registering. Every send is
//   then signed with HMAC("send:" . body). The two prefixes keep a verify
//   answer from ever being usable as a send signature.
//
// SETTINGS (gibbonSetting, scope 'School Connect'; set in the app)
//   pushEnabled, pushBell, pushWall, pushAbsence, pushAbsenceLate (Y/N),
//   pushAbsenceTime (HH:MM), pushAbsenceText (optional). Internal:
//   pushSecret, pushVerifyUntil, pushState (JSON), pushLastRun,
//   pushLastCron, pushLastResult.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(404);
    exit;
}

require_once __DIR__ . '/i18n_mo.php';

const GIBBON_CONNECT_PUSH_RELAY = 'https://portal.highpointedu.com/license/push.php';
const GIBBON_CONNECT_PUSH_QUIET_START = '20:00';
const GIBBON_CONNECT_PUSH_QUIET_END = '06:30';
const GIBBON_CONNECT_PUSH_BATCH = 500;

/** The relay's address. The environment variable is for local testing only. */
function gibbonConnectPushRelayURL(): string
{
    $env = getenv('SCHOOL_CONNECT_PUSH_RELAY');
    return is_string($env) && $env !== '' ? $env : GIBBON_CONNECT_PUSH_RELAY;
}

function gibbonConnectPushEnsureTables(PDO $pdo): void
{
    static $done = false;
    if ($done) return;
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `gibbonConnectPushDevice` (
          `gibbonConnectPushDeviceID` int(11) NOT NULL AUTO_INCREMENT,
          `token` varchar(255) NOT NULL,
          `gibbonPersonID` varchar(20) NOT NULL,
          `platform` varchar(10) NOT NULL,
          `appVersion` varchar(30) NOT NULL DEFAULT '',
          `bell` enum('Y','N') NOT NULL DEFAULT 'Y',
          `wall` enum('Y','N') NOT NULL DEFAULT 'Y',
          `absence` enum('Y','N') NOT NULL DEFAULT 'Y',
          `created` datetime NOT NULL,
          `lastSeen` datetime NOT NULL,
          PRIMARY KEY (`gibbonConnectPushDeviceID`),
          UNIQUE KEY `token` (`token`),
          KEY `idx_gibbonConnectPushDevice_person` (`gibbonPersonID`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
    $done = true;
}

function gibbonConnectPushGet(PDO $pdo, string $name, string $default = ''): string
{
    $stmt = $pdo->prepare("SELECT value FROM gibbonSetting WHERE scope = 'School Connect' AND name = ? LIMIT 1");
    $stmt->execute([$name]);
    $value = $stmt->fetchColumn();
    return $value === false || $value === null ? $default : (string) $value;
}

function gibbonConnectPushSet(PDO $pdo, string $name, string $value): void
{
    $stmt = $pdo->prepare("UPDATE gibbonSetting SET value = ? WHERE scope = 'School Connect' AND name = ?");
    $stmt->execute([$value, $name]);
    if ($stmt->rowCount() === 0) {
        $exists = $pdo->prepare("SELECT 1 FROM gibbonSetting WHERE scope = 'School Connect' AND name = ?");
        $exists->execute([$name]);
        if (!$exists->fetchColumn()) {
            $pdo->prepare("INSERT INTO gibbonSetting (scope, name, nameDisplay, description, value) VALUES ('School Connect', ?, ?, '', ?)")
                ->execute([$name, $name, $value]);
        }
    }
}

/** Gibbon's System setting, e.g. timezone, absoluteURL, organisationName. */
function gibbonConnectPushSystem(PDO $pdo, string $name): string
{
    $stmt = $pdo->prepare("SELECT value FROM gibbonSetting WHERE scope = 'System' AND name = ? LIMIT 1");
    $stmt->execute([$name]);
    return (string) ($stmt->fetchColumn() ?: '');
}

/** This school's host name, from Gibbon's absoluteURL (cron has no HTTP_HOST). */
function gibbonConnectPushHost(PDO $pdo): string
{
    // With the port if there is one, like HTTP_HOST in the licence check.
    $parts = parse_url(gibbonConnectPushSystem($pdo, 'absoluteURL'));
    $host = ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if ($host === '') $host = $_SERVER['HTTP_HOST'] ?? '';
    return strtolower(trim($host));
}

/**
 * The IDs of messages on $authUser's Message Wall on $date
 * (['personID' => …, 'schoolYearID' => …]). The same targeting as
 * messenger_wall.php; messenger_wall_count.php counts these.
 */
function gibbonConnectWallMessageIDs(PDO $pdo, array $authUser, string $date): array
{
    $roleStmt = $pdo->prepare("
        SELECT gibbonRole.gibbonRoleID, gibbonRole.category
        FROM gibbonRole
        JOIN gibbonPerson ON (FIND_IN_SET(gibbonRole.gibbonRoleID, gibbonPerson.gibbonRoleIDAll))
        WHERE gibbonPerson.gibbonPersonID = :gibbonPersonID
    ");
    $roleStmt->execute(['gibbonPersonID' => $authUser['personID']]);
    $roles = $roleStmt->fetchAll(PDO::FETCH_ASSOC);

    $roleIDs = array_column($roles, 'gibbonRoleID');
    $roleCategories = array_values(array_unique(array_column($roles, 'category')));

    $childrenStmt = $pdo->prepare("
        SELECT DISTINCT child.gibbonPersonID
        FROM gibbonFamilyAdult
        JOIN gibbonFamily ON (gibbonFamily.gibbonFamilyID = gibbonFamilyAdult.gibbonFamilyID)
        JOIN gibbonFamilyChild ON (gibbonFamilyChild.gibbonFamilyID = gibbonFamily.gibbonFamilyID)
        JOIN gibbonPerson AS child ON (gibbonFamilyChild.gibbonPersonID = child.gibbonPersonID)
        WHERE gibbonFamilyAdult.gibbonPersonID = :gibbonPersonID
        AND gibbonFamilyAdult.childDataAccess = 'Y' AND child.status = 'Full'
    ");
    $childrenStmt->execute(['gibbonPersonID' => $authUser['personID']]);
    $childrenIDs = $childrenStmt->fetchAll(PDO::FETCH_COLUMN);

    $dateWhere = "(:date BETWEEN gibbonMessenger.messageWall_dateStart AND gibbonMessenger.messageWall_dateEnd)";
    $unionParts = [];
    $params = ['date' => $date];

    if (!empty($roleIDs)) {
        $placeholders = [];
        foreach ($roleIDs as $i => $roleID) {
            $key = "role$i";
            $placeholders[] = ":$key";
            $params[$key] = $roleID;
        }
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Role' AND $dateWhere
             AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
        ";
    }

    if (!empty($roleCategories)) {
        $placeholders = [];
        foreach ($roleCategories as $i => $category) {
            $key = "roleCategory$i";
            $placeholders[] = ":$key";
            $params[$key] = $category;
        }
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Role Category' AND $dateWhere
             AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
        ";
    }

    $params['gibbonPersonIDSelf'] = $authUser['personID'];
    $unionParts[] = "
        (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
         JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
         WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Individuals' AND $dateWhere
         AND gibbonMessengerTarget.id = :gibbonPersonIDSelf)
    ";

    if (!empty($childrenIDs)) {
        $childPlaceholders = [];
        foreach ($childrenIDs as $i => $childID) {
            $key = "child$i";
            $childPlaceholders[] = ":$key";
            $params[$key] = $childID;
        }
        $childList = implode(',', $childPlaceholders);
        $params['gibbonSchoolYearIDYear'] = $authUser['schoolYearID'];
        $params['gibbonSchoolYearIDForm'] = $authUser['schoolYearID'];

        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonStudentEnrolment ON (gibbonMessengerTarget.id = gibbonStudentEnrolment.gibbonYearGroupID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Year Group' AND $dateWhere
             AND gibbonMessengerTarget.parents = 'Y'
             AND gibbonStudentEnrolment.gibbonPersonID IN ($childList)
             AND gibbonStudentEnrolment.gibbonSchoolYearID = :gibbonSchoolYearIDYear)
        ";
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonStudentEnrolment ON (gibbonMessengerTarget.id = gibbonStudentEnrolment.gibbonFormGroupID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Form Group' AND $dateWhere
             AND gibbonMessengerTarget.parents = 'Y'
             AND gibbonStudentEnrolment.gibbonPersonID IN ($childList)
             AND gibbonStudentEnrolment.gibbonSchoolYearID = :gibbonSchoolYearIDForm)
        ";
    }

    if (in_array('Student', $roleCategories, true)) {
        $params['gibbonSchoolYearIDStudentYear'] = $authUser['schoolYearID'];
        $params['gibbonPersonIDStudentYear'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonStudentEnrolment ON (gibbonMessengerTarget.id = gibbonStudentEnrolment.gibbonYearGroupID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Year Group' AND $dateWhere
             AND gibbonMessengerTarget.students = 'Y'
             AND gibbonStudentEnrolment.gibbonPersonID = :gibbonPersonIDStudentYear
             AND gibbonStudentEnrolment.gibbonSchoolYearID = :gibbonSchoolYearIDStudentYear)
        ";
        $params['gibbonSchoolYearIDStudentForm'] = $authUser['schoolYearID'];
        $params['gibbonPersonIDStudentForm'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonStudentEnrolment ON (gibbonMessengerTarget.id = gibbonStudentEnrolment.gibbonFormGroupID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Form Group' AND $dateWhere
             AND gibbonMessengerTarget.students = 'Y'
             AND gibbonStudentEnrolment.gibbonPersonID = :gibbonPersonIDStudentForm
             AND gibbonStudentEnrolment.gibbonSchoolYearID = :gibbonSchoolYearIDStudentForm)
        ";
    }

    if (in_array('Staff', $roleCategories, true)) {
        $params['gibbonSchoolYearIDStaffYear1'] = $authUser['schoolYearID'];
        $params['gibbonPersonIDStaffYear1'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT DISTINCT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonCourse ON (FIND_IN_SET(gibbonMessengerTarget.id, gibbonCourse.gibbonYearGroupIDList))
             JOIN gibbonCourseClass ON (gibbonCourse.gibbonCourseID = gibbonCourseClass.gibbonCourseID)
             JOIN gibbonCourseClassPerson ON (gibbonCourseClass.gibbonCourseClassID = gibbonCourseClassPerson.gibbonCourseClassID)
             JOIN gibbonStaff ON (gibbonCourseClassPerson.gibbonPersonID = gibbonStaff.gibbonPersonID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Year Group' AND gibbonMessengerTarget.staff = 'Y'
             AND $dateWhere
             AND gibbonStaff.gibbonPersonID = :gibbonPersonIDStaffYear1
             AND gibbonCourse.gibbonSchoolYearID = :gibbonSchoolYearIDStaffYear1)
        ";

        $params['gibbonSchoolYearIDStaffYear2'] = $authUser['schoolYearID'];
        $params['gibbonPersonIDStaffYear2'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT DISTINCT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonYearGroup ON (gibbonYearGroup.gibbonYearGroupID = gibbonMessengerTarget.id)
             JOIN gibbonStudentEnrolment ON (gibbonStudentEnrolment.gibbonYearGroupID = gibbonYearGroup.gibbonYearGroupID)
             JOIN gibbonFormGroup ON (gibbonFormGroup.gibbonFormGroupID = gibbonStudentEnrolment.gibbonFormGroupID)
             JOIN gibbonStaff ON (gibbonFormGroup.gibbonPersonIDTutor = gibbonStaff.gibbonPersonID OR gibbonFormGroup.gibbonPersonIDTutor2 = gibbonStaff.gibbonPersonID OR gibbonFormGroup.gibbonPersonIDTutor3 = gibbonStaff.gibbonPersonID)
             WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Year Group' AND gibbonMessengerTarget.staff = 'Y'
             AND $dateWhere
             AND gibbonStaff.gibbonPersonID = :gibbonPersonIDStaffYear2
             AND gibbonStudentEnrolment.gibbonSchoolYearID = :gibbonSchoolYearIDStaffYear2)
        ";

        $tutorStmt = $pdo->prepare("
            SELECT gibbonFormGroupID FROM gibbonFormGroup
            WHERE gibbonSchoolYearID = :gibbonSchoolYearID
            AND (gibbonPersonIDTutor = :gibbonPersonID1 OR gibbonPersonIDTutor2 = :gibbonPersonID2 OR gibbonPersonIDTutor3 = :gibbonPersonID3)
        ");
        $tutorStmt->execute([
            'gibbonSchoolYearID' => $authUser['schoolYearID'],
            'gibbonPersonID1' => $authUser['personID'],
            'gibbonPersonID2' => $authUser['personID'],
            'gibbonPersonID3' => $authUser['personID'],
        ]);
        $tutoredFormGroupIDs = $tutorStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($tutoredFormGroupIDs)) {
            $formPlaceholders = [];
            foreach ($tutoredFormGroupIDs as $i => $formGroupID) {
                $key = "tutoredForm$i";
                $formPlaceholders[] = ":$key";
                $params[$key] = $formGroupID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Form Group' AND gibbonMessengerTarget.staff = 'Y'
                 AND $dateWhere
                 AND gibbonMessengerTarget.id IN (" . implode(',', $formPlaceholders) . "))
            ";
        }
    }

    // ── Course / Class / Activity / Group — same logic as
    // messenger_wall.php, minimal SELECT since only a count is needed.
    // See that file for the full explanation of each branch. ────────────
    $ownCourseStmt = $pdo->prepare("
        SELECT DISTINCT gibbonCourse.gibbonCourseID
        FROM gibbonCourse
        JOIN gibbonCourseClass ON (gibbonCourse.gibbonCourseID = gibbonCourseClass.gibbonCourseID)
        JOIN gibbonCourseClassPerson ON (gibbonCourseClassPerson.gibbonCourseClassID = gibbonCourseClass.gibbonCourseClassID)
        WHERE gibbonCourse.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonCourseClassPerson.gibbonPersonID = :gibbonPersonID
        AND gibbonCourseClassPerson.role NOT LIKE '%- Left'
    ");
    $ownCourseStmt->execute(['gibbonSchoolYearID' => $authUser['schoolYearID'], 'gibbonPersonID' => $authUser['personID']]);
    $ownCourseIDs = $ownCourseStmt->fetchAll(PDO::FETCH_COLUMN);

    $ownClassStmt = $pdo->prepare("
        SELECT DISTINCT gibbonCourseClass.gibbonCourseClassID
        FROM gibbonCourse
        JOIN gibbonCourseClass ON (gibbonCourse.gibbonCourseID = gibbonCourseClass.gibbonCourseID)
        JOIN gibbonCourseClassPerson ON (gibbonCourseClassPerson.gibbonCourseClassID = gibbonCourseClass.gibbonCourseClassID)
        WHERE gibbonCourse.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonCourseClassPerson.gibbonPersonID = :gibbonPersonID
        AND gibbonCourseClassPerson.role NOT LIKE '%- Left'
    ");
    $ownClassStmt->execute(['gibbonSchoolYearID' => $authUser['schoolYearID'], 'gibbonPersonID' => $authUser['personID']]);
    $ownClassIDs = $ownClassStmt->fetchAll(PDO::FETCH_COLUMN);

    foreach (['Staff' => 'staff', 'Student' => 'students'] as $cat => $flag) {
        if (!empty($ownCourseIDs) && in_array($cat, $roleCategories, true)) {
            $placeholders = [];
            foreach ($ownCourseIDs as $i => $courseID) {
                $key = "course{$flag}{$i}";
                $placeholders[] = ":$key";
                $params[$key] = $courseID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Course' AND gibbonMessengerTarget.$flag = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
        if (!empty($ownClassIDs) && in_array($cat, $roleCategories, true)) {
            $placeholders = [];
            foreach ($ownClassIDs as $i => $classID) {
                $key = "class{$flag}{$i}";
                $placeholders[] = ":$key";
                $params[$key] = $classID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Class' AND gibbonMessengerTarget.$flag = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
    }

    if (!empty($childrenIDs)) {
        $childPlaceholdersForCourse = [];
        foreach ($childrenIDs as $i => $childID) {
            $key = "coursechild$i";
            $childPlaceholdersForCourse[] = ":$key";
        }
        $childListForCourse = implode(',', $childPlaceholdersForCourse);

        $childCourseStmt = $pdo->prepare("
            SELECT DISTINCT gibbonCourse.gibbonCourseID
            FROM gibbonCourse
            JOIN gibbonCourseClass ON (gibbonCourse.gibbonCourseID = gibbonCourseClass.gibbonCourseID)
            JOIN gibbonCourseClassPerson ON (gibbonCourseClassPerson.gibbonCourseClassID = gibbonCourseClass.gibbonCourseClassID)
            WHERE gibbonCourse.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonCourseClassPerson.gibbonPersonID IN ($childListForCourse)
            AND gibbonCourseClassPerson.role NOT LIKE '%- Left'
        ");
        $childCourseStmt->execute(array_merge(['gibbonSchoolYearID' => $authUser['schoolYearID']], array_combine(array_map(fn($k) => ltrim($k, ':'), $childPlaceholdersForCourse), $childrenIDs)));
        $childCourseIDs = $childCourseStmt->fetchAll(PDO::FETCH_COLUMN);

        $childClassStmt = $pdo->prepare("
            SELECT DISTINCT gibbonCourseClass.gibbonCourseClassID
            FROM gibbonCourse
            JOIN gibbonCourseClass ON (gibbonCourse.gibbonCourseID = gibbonCourseClass.gibbonCourseID)
            JOIN gibbonCourseClassPerson ON (gibbonCourseClassPerson.gibbonCourseClassID = gibbonCourseClass.gibbonCourseClassID)
            WHERE gibbonCourse.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonCourseClassPerson.gibbonPersonID IN ($childListForCourse)
            AND gibbonCourseClassPerson.role NOT LIKE '%- Left'
        ");
        $childClassStmt->execute(array_merge(['gibbonSchoolYearID' => $authUser['schoolYearID']], array_combine(array_map(fn($k) => ltrim($k, ':'), $childPlaceholdersForCourse), $childrenIDs)));
        $childClassIDs = $childClassStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($childCourseIDs)) {
            $placeholders = [];
            foreach ($childCourseIDs as $i => $courseID) {
                $key = "coursepar$i";
                $placeholders[] = ":$key";
                $params[$key] = $courseID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Course' AND gibbonMessengerTarget.parents = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
        if (!empty($childClassIDs)) {
            $placeholders = [];
            foreach ($childClassIDs as $i => $classID) {
                $key = "classpar$i";
                $placeholders[] = ":$key";
                $params[$key] = $classID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Class' AND gibbonMessengerTarget.parents = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
    }

    if (in_array('Staff', $roleCategories, true)) {
        $activityStaffStmt = $pdo->prepare("
            SELECT gibbonActivity.gibbonActivityID FROM gibbonActivity
            JOIN gibbonActivityStaff ON (gibbonActivityStaff.gibbonActivityID = gibbonActivity.gibbonActivityID)
            WHERE gibbonActivity.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonActivityStaff.gibbonPersonID = :gibbonPersonID
        ");
        $activityStaffStmt->execute(['gibbonSchoolYearID' => $authUser['schoolYearID'], 'gibbonPersonID' => $authUser['personID']]);
        $activityStaffIDs = $activityStaffStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($activityStaffIDs)) {
            $placeholders = [];
            foreach ($activityStaffIDs as $i => $activityID) {
                $key = "actstaff$i";
                $placeholders[] = ":$key";
                $params[$key] = $activityID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Activity' AND gibbonMessengerTarget.staff = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
    }

    if (in_array('Student', $roleCategories, true)) {
        $activityStudentStmt = $pdo->prepare("
            SELECT gibbonActivity.gibbonActivityID FROM gibbonActivity
            JOIN gibbonActivityStudent ON (gibbonActivityStudent.gibbonActivityID = gibbonActivity.gibbonActivityID)
            WHERE gibbonActivity.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonActivityStudent.gibbonPersonID = :gibbonPersonID
            AND gibbonActivityStudent.status = 'Accepted'
        ");
        $activityStudentStmt->execute(['gibbonSchoolYearID' => $authUser['schoolYearID'], 'gibbonPersonID' => $authUser['personID']]);
        $activityStudentIDs = $activityStudentStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($activityStudentIDs)) {
            $placeholders = [];
            foreach ($activityStudentIDs as $i => $activityID) {
                $key = "actstudent$i";
                $placeholders[] = ":$key";
                $params[$key] = $activityID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Activity' AND gibbonMessengerTarget.students = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
    }

    if (!empty($childrenIDs)) {
        $childPlaceholdersForActivity = [];
        foreach ($childrenIDs as $i => $childID) {
            $key = "actchild$i";
            $childPlaceholdersForActivity[] = ":$key";
        }
        $childListForActivity = implode(',', $childPlaceholdersForActivity);

        $activityParentStmt = $pdo->prepare("
            SELECT DISTINCT gibbonActivity.gibbonActivityID FROM gibbonActivity
            JOIN gibbonActivityStudent ON (gibbonActivityStudent.gibbonActivityID = gibbonActivity.gibbonActivityID)
            WHERE gibbonActivity.gibbonSchoolYearID = :gibbonSchoolYearID AND gibbonActivityStudent.gibbonPersonID IN ($childListForActivity)
            AND gibbonActivityStudent.status = 'Accepted'
        ");
        $activityParentStmt->execute(array_merge(['gibbonSchoolYearID' => $authUser['schoolYearID']], array_combine(array_map(fn($k) => ltrim($k, ':'), $childPlaceholdersForActivity), $childrenIDs)));
        $activityParentIDs = $activityParentStmt->fetchAll(PDO::FETCH_COLUMN);

        if (!empty($activityParentIDs)) {
            $placeholders = [];
            foreach ($activityParentIDs as $i => $activityID) {
                $key = "actpar$i";
                $placeholders[] = ":$key";
                $params[$key] = $activityID;
            }
            $unionParts[] = "
                (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
                 JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
                 WHERE gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Activity' AND gibbonMessengerTarget.parents = 'Y'
                 AND $dateWhere AND gibbonMessengerTarget.id IN (" . implode(',', $placeholders) . "))
            ";
        }
    }

    if (in_array('Staff', $roleCategories, true)) {
        $params['gibbonPersonIDGroupStaff'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonGroupPerson ON (gibbonMessengerTarget.id = gibbonGroupPerson.gibbonGroupID)
             WHERE gibbonGroupPerson.gibbonPersonID = :gibbonPersonIDGroupStaff
             AND gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Group' AND gibbonMessengerTarget.staff = 'Y'
             AND $dateWhere)
        ";
    }
    if (in_array('Student', $roleCategories, true)) {
        $params['gibbonPersonIDGroupStudent'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonGroupPerson ON (gibbonMessengerTarget.id = gibbonGroupPerson.gibbonGroupID)
             WHERE gibbonGroupPerson.gibbonPersonID = :gibbonPersonIDGroupStudent
             AND gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Group' AND gibbonMessengerTarget.students = 'Y'
             AND $dateWhere)
        ";
    }
    if (!empty($childrenIDs)) {
        $childPlaceholdersForGroup = [];
        foreach ($childrenIDs as $i => $childID) {
            $key = "groupchild$i";
            $childPlaceholdersForGroup[] = ":$key";
            $params[$key] = $childID;
        }
        $params['gibbonPersonIDGroupParent'] = $authUser['personID'];
        $unionParts[] = "
            (SELECT gibbonMessenger.gibbonMessengerID FROM gibbonMessenger
             JOIN gibbonMessengerTarget ON (gibbonMessengerTarget.gibbonMessengerID = gibbonMessenger.gibbonMessengerID)
             JOIN gibbonGroupPerson ON (gibbonMessengerTarget.id = gibbonGroupPerson.gibbonGroupID)
             WHERE (gibbonGroupPerson.gibbonPersonID = :gibbonPersonIDGroupParent OR gibbonGroupPerson.gibbonPersonID IN (" . implode(',', $childPlaceholdersForGroup) . "))
             AND gibbonMessenger.status = 'Sent' AND gibbonMessengerTarget.type = 'Group' AND gibbonMessengerTarget.parents = 'Y'
             AND $dateWhere)
        ";
    }


    $sql = "SELECT DISTINCT gibbonMessengerID FROM (" . implode(' UNION ', $unionParts) . ") AS combined";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return array_map(function ($id) { return (string) (int) $id; }, $stmt->fetchAll(PDO::FETCH_COLUMN));
}

// ── Alert text in each person's language ─────────────────────────────────

/** The person's Gibbon language code, as i18n.php chooses it. */
function gibbonConnectPushLanguage(PDO $pdo, $personID): string
{
    $stmt = $pdo->prepare("SELECT i.code FROM gibbonPerson p JOIN gibboni18n i ON (i.gibboni18nID = p.gibboni18nIDPersonal) WHERE p.gibbonPersonID = ? LIMIT 1");
    $stmt->execute([$personID]);
    $code = $stmt->fetchColumn();
    if (!$code) {
        $code = $pdo->query("SELECT code FROM gibboni18n WHERE systemDefault = 'Y' LIMIT 1")->fetchColumn();
    }
    return is_string($code) && preg_match('/^[a-z]{2,3}_[A-Z]{2}$/', $code) ? $code : 'en_GB';
}

/** Translations for $code: the module's .mo over core's, plus the plural table. */
function gibbonConnectPushStrings(PDO $pdo, string $code): array
{
    static $cache = [];
    if (isset($cache[$code])) return $cache[$code];
    $absolutePath = rtrim(gibbonConnectPushSystem($pdo, 'absolutePath') ?: dirname(__DIR__, 3), '/\\');
    $aliases = ['ca_CA' => 'ca_ES', 'ca_ES' => 'ca_CA'];
    $moduleFile = $absolutePath . '/modules/School Connect/i18n/' . $code . '/LC_MESSAGES/School Connect.mo';
    if (!is_file($moduleFile) && isset($aliases[$code])) {
        $moduleFile = $absolutePath . '/modules/School Connect/i18n/' . $aliases[$code] . '/LC_MESSAGES/School Connect.mo';
    }
    $core = gibbonConnectReadMo($absolutePath . '/i18n/' . $code . '/LC_MESSAGES/gibbon.mo');
    $module = gibbonConnectReadMo($moduleFile);
    $strings = array_merge($core['strings'] ?? [], $module['strings'] ?? []);
    $plurals = array_merge($core['plurals'] ?? [], $module['plurals'] ?? []);
    $forms = ($module['pluralForms'] ?? '') ?: ($core['pluralForms'] ?? '');
    return $cache[$code] = [$strings, $plurals, gibbonConnectPluralTable($forms)['table']];
}

/**
 * One alert sentence in the person's language. With $plural, $n picks the
 * form and replaces {count}. Falls back to the English text.
 */
function gibbonConnectPushText(PDO $pdo, $personID, string $singular, ?string $plural = null, int $n = 1): string
{
    [$strings, $plurals, $table] = gibbonConnectPushStrings($pdo, gibbonConnectPushLanguage($pdo, $personID));
    if ($plural === null) {
        $text = $strings[$singular] ?? $singular;
    } else {
        $index = $n < 200 ? ($table[$n] ?? ($n == 1 ? 0 : 1)) : ($table[100 + ($n % 100)] ?? 1);
        $text = $plurals[$singular][$index] ?? ($n == 1 ? $singular : $plural);
        if ($text === '') $text = $n == 1 ? $singular : $plural;
    }
    return str_replace('{count}', (string) $n, $text);
}

// ── Relay ─────────────────────────────────────────────────────────────────

/** POSTs JSON to the relay. Returns the decoded answer, or null. */
function gibbonConnectPushPost(string $body, array $headers = []): ?array
{
    if (!function_exists('curl_init')) return null;
    $ch = curl_init(gibbonConnectPushRelayURL());
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER     => array_merge(['Content-Type: application/json'], $headers),
    ]);
    $response = curl_exec($ch);
    curl_close($ch);
    if (!is_string($response)) return null;
    $decoded = json_decode($response, true);
    return is_array($decoded) ? $decoded : null;
}

/** Registers a new secret with the relay. Returns an error text, or '' on success. */
function gibbonConnectPushRegister(PDO $pdo): string
{
    $absoluteURL = rtrim(gibbonConnectPushSystem($pdo, 'absoluteURL'), '/');
    if ($absoluteURL === '') return 'Gibbon absoluteURL is not set';
    $secret = bin2hex(random_bytes(32));
    gibbonConnectPushSet($pdo, 'pushSecret', $secret);
    gibbonConnectPushSet($pdo, 'pushVerifyUntil', (string) (time() + 120));
    $answer = gibbonConnectPushPost(json_encode([
        'action'     => 'register',
        'school_url' => gibbonConnectPushHost($pdo),
        'verify_url' => $absoluteURL . '/modules/School%20Connect/api/push_verify.php',
        'secret'     => $secret,
    ]));
    gibbonConnectPushSet($pdo, 'pushVerifyUntil', '0');
    if (!empty($answer['success'])) return '';
    gibbonConnectPushSet($pdo, 'pushSecret', '');
    return 'register: ' . (is_array($answer) ? (string) ($answer['reason'] ?? $answer['message'] ?? 'refused') : 'relay unreachable');
}

/**
 * Sends alerts through the relay. Each message: token, title, body, kind,
 * badge. Deletes tokens Firebase reports as no longer valid.
 * Returns ['sent' => n, 'failed' => n, 'error' => ''].
 */
function gibbonConnectPushSend(PDO $pdo, array $messages): array
{
    $report = ['sent' => 0, 'failed' => 0, 'error' => ''];
    if (!$messages) return $report;

    if (gibbonConnectPushGet($pdo, 'pushSecret') === '') {
        $error = gibbonConnectPushRegister($pdo);
        if ($error !== '') {
            $report['failed'] = count($messages);
            $report['error'] = $error;
            return $report;
        }
    }
    $secret = gibbonConnectPushGet($pdo, 'pushSecret');
    $host = gibbonConnectPushHost($pdo);

    foreach (array_chunk($messages, GIBBON_CONNECT_PUSH_BATCH) as $batch) {
        $body = json_encode([
            'action'     => 'send',
            'school_url' => $host,
            'ts'         => time(),
            'nonce'      => bin2hex(random_bytes(8)),
            'messages'   => array_map(function ($m) use ($host) {
                return [
                    'token' => $m['token'],
                    'title' => $m['title'],
                    'body'  => $m['body'],
                    'badge' => (int) $m['badge'],
                    'data'  => ['kind' => $m['kind'], 'school' => $host],
                ];
            }, $batch),
        ]);
        $answer = gibbonConnectPushPost($body, ['X-School-Connect-Signature: ' . hash_hmac('sha256', 'send:' . $body, $secret)]);

        if (!is_array($answer) || empty($answer['success'])) {
            $report['failed'] += count($batch);
            $reason = is_array($answer) ? (string) ($answer['reason'] ?? 'refused') : 'relay unreachable';
            $report['error'] = 'send: ' . $reason;
            // The relay doesn't know this school's secret (e.g. it was
            // reset): register again at the next run.
            if ($reason === 'not_registered' || $reason === 'bad_signature') {
                gibbonConnectPushSet($pdo, 'pushSecret', '');
            }
            continue;
        }
        $results = $answer['results'] ?? [];
        foreach ($batch as $i => $m) {
            $r = $results[$i] ?? null;
            if (!empty($r['ok'])) {
                $report['sent']++;
            } else {
                $report['failed']++;
                // The relay passes on Firebase's reason (e.g. an iPhone
                // key problem); keep the first one for the Manage page.
                if ($report['error'] === '' && !empty($r['error'])) {
                    $report['error'] = 'firebase: ' . substr(preg_replace('/[^A-Za-z0-9_ .:\-]/', '', (string) $r['error']), 0, 120);
                }
                if (!empty($r['unregistered'])) {
                    $pdo->prepare("DELETE FROM gibbonConnectPushDevice WHERE token = ?")->execute([$m['token']]);
                }
            }
        }
    }
    return $report;
}

// ── The run ───────────────────────────────────────────────────────────────

/** The current school year's ID, or null. */
function gibbonConnectPushSchoolYear(PDO $pdo): ?string
{
    $id = $pdo->query("SELECT gibbonSchoolYearID FROM gibbonSchoolYear WHERE status = 'Current' LIMIT 1")->fetchColumn();
    return $id ? (string) $id : null;
}

/** Core's isSchoolOpen(): in a term, a school day of the week, not a School Closure. */
function gibbonConnectPushSchoolOpen(PDO $pdo, ?string $schoolYearID, string $date): bool
{
    if ($schoolYearID === null) return false;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gibbonSchoolYearTerm WHERE gibbonSchoolYearID = ? AND ? BETWEEN firstDay AND lastDay");
    $stmt->execute([$schoolYearID, $date]);
    if (!$stmt->fetchColumn()) return false;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gibbonDaysOfWeek WHERE nameShort = ? AND schoolDay = 'Y'");
    $stmt->execute([date('D', strtotime($date))]);
    if (!$stmt->fetchColumn()) return false;
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gibbonSchoolYearSpecialDay WHERE date = ? AND type = 'School Closure'");
    $stmt->execute([$date]);
    return !$stmt->fetchColumn();
}

/** Messages on today's wall (any audience). */
function gibbonConnectPushActiveWall(PDO $pdo, string $date): array
{
    $stmt = $pdo->prepare("SELECT gibbonMessengerID FROM gibbonMessenger WHERE status = 'Sent' AND :date BETWEEN messageWall_dateStart AND messageWall_dateEnd");
    $stmt->execute(['date' => $date]);
    return array_map(function ($id) { return (string) (int) $id; }, $stmt->fetchAll(PDO::FETCH_COLUMN));
}

/** Devices of people who want this kind of alert: [personID => [token, …]]. */
function gibbonConnectPushDevices(PDO $pdo, string $kind, ?array $personIDs = null): array
{
    $sql = "SELECT d.gibbonPersonID, d.token FROM gibbonConnectPushDevice d
        JOIN gibbonPerson p ON (p.gibbonPersonID = d.gibbonPersonID)
        WHERE d.$kind = 'Y' AND p.status = 'Full' AND p.canLogin = 'Y'";
    $params = [];
    if ($personIDs !== null) {
        if (!$personIDs) return [];
        $sql .= ' AND p.gibbonPersonID IN (' . implode(',', array_fill(0, count($personIDs), '?')) . ')';
        $params = array_values($personIDs);
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $devices = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $devices[(string) (int) $row['gibbonPersonID']][] = $row['token'];
    }
    return $devices;
}

/** Unread bell notifications per person, for the app badge. */
function gibbonConnectPushBadge(PDO $pdo, string $personID): int
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM gibbonNotification WHERE gibbonPersonID = ? AND status = 'New'");
    $stmt->execute([$personID]);
    return (int) $stmt->fetchColumn();
}

/** Whether $time (HH:MM) is inside the night-time pause. */
function gibbonConnectPushQuiet(string $time): bool
{
    return $time >= GIBBON_CONNECT_PUSH_QUIET_START || $time < GIBBON_CONNECT_PUSH_QUIET_END;
}

/**
 * Children (personID => true) whose latest school mark on $date is absent,
 * or late too with $late. Same rules as Insights: the latest mark wins
 * (timestampTaken, then ID); "Left" codes count as present; class
 * registers count only when Attendance's countClassAsSchool is Y.
 */
function gibbonConnectPushAbsentChildren(PDO $pdo, string $date, bool $late): array
{
    $countClass = $pdo->query("SELECT value FROM gibbonSetting WHERE scope = 'Attendance' AND name = 'countClassAsSchool'")->fetchColumn() === 'Y';
    $ctx = $countClass ? '1=1' : "l2.context <> 'Class'";
    $ctx1 = $countClass ? '1=1' : "l.context <> 'Class'";
    $stmt = $pdo->prepare("
        SELECT l.gibbonPersonID, l.direction, ac.scope
        FROM gibbonAttendanceLogPerson l
        JOIN gibbonPerson p ON (p.gibbonPersonID = l.gibbonPersonID)
        LEFT JOIN gibbonAttendanceCode ac ON (ac.name = l.type)
        WHERE l.date = :date AND $ctx1 AND p.status = 'Full'
        AND l.gibbonAttendanceLogPersonID = (
            SELECT l2.gibbonAttendanceLogPersonID FROM gibbonAttendanceLogPerson l2
            WHERE l2.gibbonPersonID = l.gibbonPersonID AND l2.date = l.date AND $ctx
            ORDER BY l2.timestampTaken DESC, l2.gibbonAttendanceLogPersonID DESC
            LIMIT 1)
    ");
    $stmt->execute(['date' => $date]);
    $children = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $scope = (string) $row['scope'];
        $absent = $row['direction'] === 'Out' && $scope !== 'Offsite - Left';
        $isLate = in_array($scope, ['Onsite - Late', 'Offsite - Late'], true);
        if ($absent || ($late && $isLate)) $children[(string) (int) $row['gibbonPersonID']] = true;
    }
    return $children;
}

/**
 * One run: finds what's new since the last run and sends the alerts.
 * $trigger is 'cron' or 'app'. Returns a short report.
 */
function gibbonConnectPushRun(PDO $pdo, string $trigger = 'cron'): array
{
    $timezone = gibbonConnectPushSystem($pdo, 'timezone');
    date_default_timezone_set($timezone !== '' ? $timezone : 'UTC');
    gibbonConnectPushEnsureTables($pdo);

    if ($trigger === 'cron') gibbonConnectPushSet($pdo, 'pushLastCron', (string) time());
    if (gibbonConnectPushGet($pdo, 'pushEnabled', 'N') !== 'Y') return ['status' => 'off'];

    $lockName = 'gibbonConnectPush_' . $pdo->query('SELECT DATABASE()')->fetchColumn();
    $lock = $pdo->prepare('SELECT GET_LOCK(?, 0)');
    $lock->execute([$lockName]);
    if ((int) $lock->fetchColumn() !== 1) return ['status' => 'busy'];

    try {
        gibbonConnectPushSet($pdo, 'pushLastRun', (string) time());
        $dbNow = (string) $pdo->query('SELECT NOW()')->fetchColumn();
        $today = date('Y-m-d');
        $time = date('H:i');
        $absenceTime = gibbonConnectPushGet($pdo, 'pushAbsenceTime', '10:00');
        $state = json_decode(gibbonConnectPushGet($pdo, 'pushState'), true);

        // First run after alerts are turned on: start from now, so nothing
        // that happened before goes out as an alert.
        if (!is_array($state)) {
            $state = [
                'bellSince'   => $dbNow,
                'wallSeen'    => gibbonConnectPushActiveWall($pdo, $today),
                'absenceDone' => $time >= $absenceTime ? $today : '',
            ];
            gibbonConnectPushSet($pdo, 'pushState', json_encode($state));
            return ['status' => 'started'];
        }

        if (gibbonConnectPushQuiet($time)) return ['status' => 'night'];

        $schoolName = gibbonConnectPushSystem($pdo, 'organisationNameShort') ?: gibbonConnectPushSystem($pdo, 'organisationName') ?: 'School Connect';
        $alerts = []; // personID => ['kind' => …, 'body' => …]
        $add = function (string $personID, string $kind, string $body) use (&$alerts) {
            // One alert per person per run; a bell alert wins, as the bell
            // usually says the most.
            if (!isset($alerts[$personID]) || $kind === 'bell') {
                $alerts[$personID] = ['kind' => $kind, 'body' => $body];
            }
        };

        // 1. Bell
        if (gibbonConnectPushGet($pdo, 'pushBell', 'Y') === 'Y') {
            $devices = gibbonConnectPushDevices($pdo, 'bell');
            if ($devices) {
                $stmt = $pdo->prepare("SELECT gibbonPersonID, COUNT(*) AS n FROM gibbonNotification
                    WHERE status = 'New' AND timestamp >= :since AND timestamp < :now
                    GROUP BY gibbonPersonID");
                $stmt->execute(['since' => $state['bellSince'], 'now' => $dbNow]);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $personID = (string) (int) $row['gibbonPersonID'];
                    if (!isset($devices[$personID])) continue;
                    $add($personID, 'bell', gibbonConnectPushText($pdo, $personID,
                        'You have {count} new notification.', 'You have {count} new notifications.', (int) $row['n']));
                }
            }
        }
        $state['bellSince'] = $dbNow;

        // 2. Message Wall
        $active = gibbonConnectPushActiveWall($pdo, $today);
        $new = array_values(array_diff($active, $state['wallSeen'] ?? []));
        if ($new && gibbonConnectPushGet($pdo, 'pushWall', 'Y') === 'Y') {
            $schoolYearID = gibbonConnectPushSchoolYear($pdo);
            if ($schoolYearID !== null) {
                foreach (array_keys(gibbonConnectPushDevices($pdo, 'wall')) as $personID) {
                    // Gibbon stores person IDs zero-padded ('0000000001'),
                    // and Individuals targets compare them as text.
                    $ids = gibbonConnectWallMessageIDs($pdo, ['personID' => str_pad($personID, 10, '0', STR_PAD_LEFT), 'schoolYearID' => $schoolYearID], $today);
                    if (array_intersect($ids, $new)) {
                        $add($personID, 'wall', gibbonConnectPushText($pdo, $personID, 'New message from your school.'));
                    }
                }
            }
        }
        $state['wallSeen'] = $active;

        // 3. Absence, once a day
        if (gibbonConnectPushGet($pdo, 'pushAbsence', 'N') === 'Y' && ($state['absenceDone'] ?? '') !== $today && $time >= $absenceTime) {
            if (gibbonConnectPushSchoolOpen($pdo, gibbonConnectPushSchoolYear($pdo), $today)) {
                $children = gibbonConnectPushAbsentChildren($pdo, $today, gibbonConnectPushGet($pdo, 'pushAbsenceLate', 'N') === 'Y');
                if ($children) {
                    $ids = array_keys($children);
                    $stmt = $pdo->prepare("SELECT fa.gibbonPersonID AS parent, COUNT(DISTINCT fc.gibbonPersonID) AS n
                        FROM gibbonFamilyChild fc
                        JOIN gibbonFamilyAdult fa ON (fa.gibbonFamilyID = fc.gibbonFamilyID AND fa.childDataAccess = 'Y')
                        WHERE fc.gibbonPersonID IN (" . implode(',', array_fill(0, count($ids), '?')) . ")
                        GROUP BY fa.gibbonPersonID");
                    $stmt->execute($ids);
                    $parents = [];
                    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $parents[(string) (int) $row['parent']] = (int) $row['n'];
                    $custom = trim(gibbonConnectPushGet($pdo, 'pushAbsenceText'));
                    foreach (array_keys(gibbonConnectPushDevices($pdo, 'absence', array_keys($parents))) as $personID) {
                        $add($personID, 'absence', $custom !== '' ? $custom : gibbonConnectPushText($pdo, $personID,
                            'Attendance update for your child.', 'Attendance update for your children.', $parents[$personID]));
                    }
                }
            }
            $state['absenceDone'] = $today;
        }

        gibbonConnectPushSet($pdo, 'pushState', json_encode($state));

        // Send: one message per device
        $messages = [];
        if ($alerts) {
            // gibbonPersonID is stored as text ('0000000012'): compare as numbers.
            $stmt = $pdo->prepare("SELECT gibbonPersonID, token, bell, wall, absence FROM gibbonConnectPushDevice WHERE CAST(gibbonPersonID AS UNSIGNED) IN ("
                . implode(',', array_fill(0, count($alerts), '?')) . ")");
            $stmt->execute(array_map('intval', array_keys($alerts)));
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $personID = (string) (int) $row['gibbonPersonID'];
                $alert = $alerts[$personID] ?? null;
                if ($alert === null || $row[$alert['kind']] !== 'Y') continue;
                $messages[] = [
                    'token' => $row['token'],
                    'title' => $schoolName,
                    'body'  => $alert['body'],
                    'kind'  => $alert['kind'],
                    'badge' => gibbonConnectPushBadge($pdo, $personID),
                ];
            }
        }
        $report = gibbonConnectPushSend($pdo, $messages);
        $report = ['status' => 'done', 'trigger' => $trigger, 'time' => date('Y-m-d H:i'), 'alerts' => count($alerts)] + $report;
        gibbonConnectPushSet($pdo, 'pushLastResult', json_encode($report));
        // The last run that had something to send, so the Manage page can
        // still show it after later runs found nothing new.
        if ($messages) gibbonConnectPushSet($pdo, 'pushLastSend', json_encode($report));

        // Devices nobody has opened the app on for 60 days
        $pdo->exec("DELETE FROM gibbonConnectPushDevice WHERE lastSeen < (NOW() - INTERVAL 60 DAY)");
        return $report;
    } finally {
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
    }
}

/**
 * Catch-up run after an app request, for servers where cron hasn't run in
 * the last 10 minutes. At most once a minute per school, and only where
 * PHP can finish the app's response first, so the app never waits for it.
 */
function gibbonConnectPushMaybeRun(PDO $pdo): void
{
    if (!function_exists('fastcgi_finish_request') && !function_exists('litespeed_finish_request')) return;
    if (time() - (int) gibbonConnectPushGet($pdo, 'pushLastCron', '0') < 600) return;
    if (gibbonConnectPushGet($pdo, 'pushLastRun', '') === '') gibbonConnectPushSet($pdo, 'pushLastRun', '0');
    $claim = $pdo->prepare("UPDATE gibbonSetting SET value = ? WHERE scope = 'School Connect' AND name = 'pushLastRun' AND CAST(value AS UNSIGNED) < ?");
    $claim->execute([(string) time(), time() - 60]);
    if ($claim->rowCount() !== 1) return;

    register_shutdown_function(function () use ($pdo) {
        try {
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
            ignore_user_abort(true);
            gibbonConnectPushRun($pdo, 'app');
        } catch (Throwable $e) {
            error_log('School Connect push catch-up run: ' . $e->getMessage());
        }
    });
}
