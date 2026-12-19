<?php
/*
School Connect - Mobile API Module
Copyright (C) 2026, High Point Education
*/

// license.php — shared licence check, included by login.php,
// login_google.php and session_check.php (not an endpoint itself).
//
// Asks High Point's licence server whether this school may use School
// Connect, sending ONLY this server's own host name (HTTP_HOST), the
// number of students enrolled this school year (one whole number, see
// gibbonConnectStudentCount below) and, from module 1.16.37, the version
// of this School Connect module (from version.php). No names, records,
// user, student or session data are ever sent.
//
// A successful "allowed" answer is cached on the school's own server for
// 24 hours (table gibbonConnectLicenseCache), so the licence server is
// contacted at most once a day per school instead of at every sign-in and
// session check. This is what the School Connect privacy policy promises.
//
// Deliberate choices:
//   - Only "allowed" answers are cached. A "not allowed" answer is
//     rechecked every time, so a school that has just been registered or
//     reactivated never waits up to a day to get in.
//   - A cached answer can run up to 24 hours past a trial's end date, and
//     trialDaysLeft can be up to a day stale. Both are acceptable.
//   - Fails OPEN exactly as before: if the licence server is unreachable
//     or anything errors, login is allowed, so a network hiccup never
//     locks out a school mid-class.
//   - Cache problems (e.g. no CREATE privilege) never block the remote
//     check; they only mean the result isn't cached.
//
// Update notice (module 1.16.25): check.php's answer also carries
// latestModuleVersion. After a fresh (not cached) check, if that is newer
// than this server's module files, gibbonConnectNotifyUpdate() puts one
// Gibbon notification (the bell) in front of everyone allowed to Manage
// Modules, once per new version. Schools can turn it off with the School
// Connect setting updateNotices = 'N' (app Settings). Nothing extra is
// sent to the licence server for this: it is only part of its answer.
//
// Licence notice (module 1.16.36): when the licence server refuses this
// site (not registered, trial ended, licence expired, suspended),
// gibbonConnectNotifyLicence() puts one Gibbon notification in front of
// everyone allowed to Manage Modules, linking to the module's page, which
// shows the licence and a Start your free trial button. Once per state,
// again after 7 days if nothing has changed (setting licenceNotice), and
// the state is cleared as soon as the site is allowed again. So the person
// who installed the module hears about it the first time a teacher or
// parent is refused, instead of only through that teacher or parent.
//
// Returns [bool $allowed, ?array $licenseData].
//
// gibbonConnectLicenseMessage() below turns a refusal into the message the
// app shows. Every user of the school sees it (students and parents too),
// so it speaks to them and points the school's Gibbon administrator to the
// next step for each reason check.php gives.

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(404);
    exit;
}

/**
 * The message shown in the app when the licence check refuses a school.
 * $licenseData is the decoded answer from check.php; its 'reason' is one of
 * school_not_registered, trial_expired or school_suspended.
 */
function gibbonConnectLicenseMessage(?array $licenseData): string
{
    $reason = $licenseData['reason'] ?? '';

    if ($reason === 'school_not_registered') {
        return "School Connect hasn't been set up for this school yet. "
            . "Please ask your school's Gibbon administrator: they can start a free trial "
            . 'at portal.highpointedu.com/license/trial.php';
    }
    if ($reason === 'trial_expired') {
        return "This school's School Connect trial has ended. "
            . "Please ask your school's Gibbon administrator to contact tieku@highpointedu.com to continue.";
    }
    return 'School Connect is not currently active for this school. '
        . "Please ask your school's Gibbon administrator to contact tieku@highpointedu.com.";
}

/**
 * The number of students enrolled at the school today, in the school year
 * marked Current, or null if it can't be worked out. Sent with the licence
 * check so High Point can see the size of each subscribing school; a
 * single number, never names or records.
 *
 * Same rule as Gibbon core's StudentGateway::getStudentEnrolmentCount()
 * (v30.0.01): people enrolled in a form group of the current year whose
 * Gibbon status is Full and whose start/end dates include today. DISTINCT
 * so nobody is counted twice. Never throws.
 */
function gibbonConnectStudentCount(PDO $pdo): ?int
{
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(DISTINCT gibbonPerson.gibbonPersonID)
            FROM gibbonPerson
            JOIN gibbonStudentEnrolment ON (gibbonPerson.gibbonPersonID = gibbonStudentEnrolment.gibbonPersonID)
            JOIN gibbonFormGroup ON (gibbonStudentEnrolment.gibbonFormGroupID = gibbonFormGroup.gibbonFormGroupID)
            JOIN gibbonSchoolYear ON (gibbonFormGroup.gibbonSchoolYearID = gibbonSchoolYear.gibbonSchoolYearID)
            WHERE gibbonSchoolYear.status = 'Current'
            AND gibbonPerson.status = 'Full'
            AND (gibbonPerson.dateStart IS NULL OR gibbonPerson.dateStart <= CURDATE())
            AND (gibbonPerson.dateEnd IS NULL OR gibbonPerson.dateEnd >= CURDATE())
        ");
        $stmt->execute();
        $count = $stmt->fetchColumn();
        return $count === false ? null : (int) $count;
    } catch (Throwable $e) {
        return null;
    }
}

function gibbonConnectCheckLicense(PDO $pdo, bool $notify = true): array
{
    $host = strtolower(trim($_SERVER['HTTP_HOST'] ?? ''));

    // ── Cached answer (less than 24 hours old) ───────────────────────────────
    $cacheAvailable = true;
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `gibbonConnectLicenseCache` (
              `schoolHost` varchar(255) NOT NULL,
              `response` text NOT NULL,
              `checkedAt` datetime NOT NULL,
              PRIMARY KEY (`schoolHost`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");

        // NOW() on both sides, so PHP's timezone setting never matters here
        $stmt = $pdo->prepare("
            SELECT response FROM gibbonConnectLicenseCache
            WHERE schoolHost = ? AND checkedAt > (NOW() - INTERVAL 1 DAY)
            LIMIT 1
        ");
        $stmt->execute([$host]);
        $cached = $stmt->fetchColumn();
        if ($cached !== false) {
            $decoded = json_decode($cached, true);
            if (is_array($decoded)) {
                return [true, $decoded];
            }
        }
    } catch (Throwable $e) {
        $cacheAvailable = false;
    }

    // ── Ask the licence server ───────────────────────────────────────────────
    try {
        $licenseUrl = 'https://portal.highpointedu.com/license/check.php?school_url='
                    . urlencode($host);
        $students = gibbonConnectStudentCount($pdo);
        if ($students !== null) {
            $licenseUrl .= '&students=' . $students;
        }
        $moduleVersion = null; // set by version.php
        if (is_file(__DIR__ . '/../version.php')) {
            include __DIR__ . '/../version.php';
        }
        if (is_string($moduleVersion) && preg_match('/^\d+(\.\d+){1,3}$/', $moduleVersion)) {
            $licenseUrl .= '&version=' . rawurlencode($moduleVersion);
        }

        if (function_exists('curl_init')) {
            $ch = curl_init($licenseUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 3);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            $licenseResponse = curl_exec($ch);
            curl_close($ch);
        } elseif (ini_get('allow_url_fopen')) {
            $ctx = stream_context_create(['http' => ['timeout' => 3]]);
            $licenseResponse = @file_get_contents($licenseUrl, false, $ctx);
        } else {
            $licenseResponse = false;
        }

        if ($licenseResponse === false) {
            return [true, null]; // unreachable: fail open, retry next time
        }

        $licenseData = json_decode($licenseResponse, true);
        if (!is_array($licenseData)) {
            return [true, null]; // unreadable answer: fail open
        }

        if (isset($licenseData['allowed']) && $licenseData['allowed'] === false) {
            if ($notify) {
                gibbonConnectNotifyLicence($pdo, (string) ($licenseData['reason'] ?? ''));
            }
            return [false, $licenseData]; // never cached, see header
        }
        gibbonConnectClearLicenceNotice($pdo);

        if ($cacheAvailable) {
            try {
                $encoded = json_encode($licenseData);
                $upsert = $pdo->prepare("
                    INSERT INTO gibbonConnectLicenseCache (schoolHost, response, checkedAt)
                    VALUES (?, ?, NOW())
                    ON DUPLICATE KEY UPDATE response = ?, checkedAt = NOW()
                ");
                $upsert->execute([$host, $encoded, $encoded]);
            } catch (Throwable $e) {
                // Not cached this time; the next sign-in simply checks again.
            }
        }

        gibbonConnectNotifyUpdate($pdo, $licenseData['latestModuleVersion'] ?? null);

        return [true, $licenseData];
    } catch (Throwable $e) {
        return [true, null]; // any unexpected error: fail open
    }
}

/**
 * Tells this school's module administrators, through Gibbon's own
 * notifications, that a newer School Connect module is available.
 *
 * Runs at most once a day (only after a fresh licence check) and notifies
 * once per new version: the version last notified is kept in the School
 * Connect setting updateNoticeVersion. Recipients are everyone with
 * permission for System Admin > Manage Modules, the people who can install
 * the update. Same duplicate rule as Gibbon core's NotificationSender: an
 * identical unread notification is bumped instead of added again.
 *
 * Never throws and never affects sign-in.
 */
function gibbonConnectNotifyUpdate(PDO $pdo, $latest): void
{
    try {
        if (!is_string($latest) || !preg_match('/^\d+(\.\d+){1,3}$/', $latest)) {
            return;
        }
        $moduleVersion = null;
        if (is_file(__DIR__ . '/../version.php')) {
            include __DIR__ . '/../version.php';
        }
        if (!is_string($moduleVersion) || version_compare($latest, $moduleVersion, '<=')) {
            return;
        }

        $setting = $pdo->prepare("SELECT gibbonSettingID, value FROM gibbonSetting WHERE scope = 'School Connect' AND name = ?");
        $setting->execute(['updateNotices']);
        $enabled = $setting->fetch(PDO::FETCH_ASSOC);
        if ($enabled && $enabled['value'] === 'N') {
            return;
        }
        $setting->execute(['updateNoticeVersion']);
        $last = $setting->fetch(PDO::FETCH_ASSOC);
        if ($last && $last['value'] === $latest) {
            return;
        }

        gibbonConnectNotifyModuleAdmins($pdo, sprintf(
            'School Connect %s is available (this server has %s). Download it, copy the School Connect folder over the old one, then click Update in System Admin > Manage Modules.',
            $latest, $moduleVersion
        ));

        if ($last) {
            $pdo->prepare('UPDATE gibbonSetting SET value = ? WHERE gibbonSettingID = ?')->execute([$latest, $last['gibbonSettingID']]);
        } else {
            $pdo->prepare("INSERT INTO gibbonSetting (scope, name, nameDisplay, description, value) VALUES ('School Connect', 'updateNoticeVersion', 'updateNoticeVersion', '', ?)")->execute([$latest]);
        }
    } catch (Throwable $e) {
        // A notice is a nicety: never let it affect sign-in.
    }
}

/**
 * One Gibbon notification, linking to the module's page, for everyone with
 * permission for System Admin > Manage Modules (the people who install and
 * update modules). Same duplicate rule as Gibbon core's NotificationSender:
 * an identical unread notification is bumped instead of added again.
 * Throws on database errors; callers catch.
 */
function gibbonConnectNotifyModuleAdmins(PDO $pdo, string $text): void
{
    $moduleID = $pdo->query("SELECT gibbonModuleID FROM gibbonModule WHERE name = 'School Connect'")->fetchColumn() ?: null;
    $recipients = $pdo->query("
        SELECT DISTINCT gibbonPerson.gibbonPersonID
        FROM gibbonPerson
        JOIN gibbonPermission ON (FIND_IN_SET(gibbonPermission.gibbonRoleID, gibbonPerson.gibbonRoleIDAll))
        JOIN gibbonAction ON (gibbonAction.gibbonActionID = gibbonPermission.gibbonActionID)
        JOIN gibbonModule ON (gibbonModule.gibbonModuleID = gibbonAction.gibbonModuleID)
        WHERE gibbonModule.name = 'System Admin' AND gibbonAction.name = 'Manage Modules'
        AND gibbonPerson.status = 'Full' AND gibbonPerson.canLogin = 'Y'
    ")->fetchAll(PDO::FETCH_COLUMN);

    $link = '/index.php?q=/modules/School Connect/index.php';
    $find = $pdo->prepare("SELECT gibbonNotificationID FROM gibbonNotification WHERE gibbonPersonID = ? AND text = ? AND status = 'New' LIMIT 1");
    $bump = $pdo->prepare('UPDATE gibbonNotification SET count = count + 1, timestamp = NOW() WHERE gibbonNotificationID = ?');
    $add  = $pdo->prepare("INSERT INTO gibbonNotification (gibbonPersonID, status, gibbonModuleID, count, text, actionLink, timestamp) VALUES (?, 'New', ?, 1, ?, ?, NOW())");
    foreach ($recipients as $personID) {
        $find->execute([$personID, $text]);
        $existing = $find->fetchColumn();
        if ($existing) {
            $bump->execute([$existing]);
        } else {
            $add->execute([$personID, $moduleID, $text, $link]);
        }
    }
}

/**
 * Tells this school's module administrators that the licence server has
 * refused this site, so they can act (see the header). $reason is
 * check.php's: school_not_registered, trial_expired, licence_expired or
 * school_suspended. Notifies once per reason, and again once 7 days have
 * passed with the same reason; the last notice is kept in the School
 * Connect setting licenceNotice as "reason|YYYY-MM-DD".
 *
 * Never throws and never affects sign-in.
 */
function gibbonConnectNotifyLicence(PDO $pdo, string $reason): void
{
    try {
        $texts = [
            'school_not_registered' => "School Connect: teachers, students and parents can't sign in to the app yet, because this Gibbon site isn't registered. Open School Connect to start a free 30-day trial.",
            'trial_expired'         => 'School Connect: the free trial for this Gibbon site has ended, so nobody can sign in to the app. Open School Connect to see how to continue.',
            'licence_expired'       => 'School Connect: the licence for this Gibbon site has expired, so nobody can sign in to the app. Open School Connect to see how to renew.',
        ];
        $key  = isset($texts[$reason]) ? $reason : 'not_active';
        $text = $texts[$key] ?? 'School Connect: the app is not active for this Gibbon site, so nobody can sign in. Open School Connect to see who to contact.';

        $setting = $pdo->prepare("SELECT gibbonSettingID, value FROM gibbonSetting WHERE scope = 'School Connect' AND name = 'licenceNotice'");
        $setting->execute();
        $row = $setting->fetch(PDO::FETCH_ASSOC);
        [$lastKey, $lastDate] = array_pad(explode('|', (string) ($row['value'] ?? '')), 2, '');
        $today = date('Y-m-d');
        if ($lastKey === $key && $lastDate !== '' && $lastDate > date('Y-m-d', strtotime('-7 days'))) {
            return; // told them about this less than a week ago
        }

        gibbonConnectNotifyModuleAdmins($pdo, $text);

        $value = $key . '|' . $today;
        if ($row) {
            $pdo->prepare('UPDATE gibbonSetting SET value = ? WHERE gibbonSettingID = ?')->execute([$value, $row['gibbonSettingID']]);
        } else {
            $pdo->prepare("INSERT INTO gibbonSetting (scope, name, nameDisplay, description, value) VALUES ('School Connect', 'licenceNotice', 'licenceNotice', '', ?)")->execute([$value]);
        }
    } catch (Throwable $e) {
        // A notice is a nicety: never let it affect sign-in.
    }
}

/**
 * Forgets the last licence notice once the site is allowed again, so a
 * later refusal is announced at once. Runs only after a fresh (not cached)
 * "allowed" answer, so at most once a day. Never throws.
 */
function gibbonConnectClearLicenceNotice(PDO $pdo): void
{
    try {
        $pdo->exec("UPDATE gibbonSetting SET value = '' WHERE scope = 'School Connect' AND name = 'licenceNotice' AND value <> ''");
    } catch (Throwable $e) {
    }
}
