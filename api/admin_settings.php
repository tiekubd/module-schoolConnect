<?php
/**
 * School Connect API — Admin Settings
 *
 * Generic get/set for gibbonSetting rows under scope='School Connect' —
 * built generic rather than Jitsi-specific, since this is explicitly
 * described as the first of more settings to come. Adding a future
 * setting means adding its name to SETTABLE_NAMES below, not building a
 * new endpoint.
 *
 * ACCESS SPLIT: 'get' is readable by any authenticated role — the
 * settings here (starting with virtualClassroomEnabled) control what
 * ordinary users see elsewhere in the app (e.g. whether the Join Virtual
 * Class button renders at all), so Teachers/Students/Parents legitimately
 * need to read this, not just Administrators. 'set' is Administrator-only.
 */

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/../../../config.php';
require_once __DIR__.'/auth.php';

header('Content-Type: application/json');

// Whitelist — never let client input choose an arbitrary setting name to
// read/write, even scoped to 'School Connect'. Add new entries here as
// more settings are introduced; each is a plain 'Y'/'N' toggle for now.
// otherRegistersAdminOnly (module 1.16.23+): 'Y' keeps View Daily
// Attendance's Other Registers (By Class / By Form Group) to Administrators;
// 'N' (default) follows each role's Attendance permissions.
// updateNotices (module 1.16.25): 'Y' (default) lets license.php notify
// module administrators in Gibbon when a newer module is released; 'N'
// turns those notices off.
// Phone alerts (module 1.16.38, see push_lib.php): pushEnabled (default
// 'N'), pushBell and pushWall (default 'Y'), pushAbsence and
// pushAbsenceLate (default 'N'), pushAbsenceTime ('HH:MM', default 10:00)
// and pushAbsenceText (the parents' alert; empty = the standard sentence).
const SETTABLE_NAMES = ['virtualClassroomEnabled', 'otherRegistersAdminOnly', 'updateNotices',
    'pushEnabled', 'pushBell', 'pushWall', 'pushAbsence', 'pushAbsenceLate', 'pushAbsenceTime', 'pushAbsenceText'];

/** Whether $value is allowed for setting $name. */
function gibbonConnectSettingValid(string $name, string $value): bool
{
    if ($name === 'pushAbsenceTime') return (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value);
    if ($name === 'pushAbsenceText') return mb_strlen($value) <= 150 && strpos($value, '<') === false;
    return in_array($value, ['Y', 'N'], true);
}

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('School Connect admin_settings.php DB connection error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    exit;
}

$authUser = gibbonConnectRequireAuth($pdo);

$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = trim($input['action'] ?? '');

try {
    if ($action === 'get') {
        $placeholders = implode(',', array_fill(0, count(SETTABLE_NAMES), '?'));
        $stmt = $pdo->prepare("SELECT name, value FROM gibbonSetting WHERE scope = 'School Connect' AND name IN ($placeholders)");
        $stmt->execute(SETTABLE_NAMES);

        $settings = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $settings[$row['name']] = $row['value'];
        }
        // Defaults for any setting that's never been saved yet.
        // virtualClassroomEnabled defaults 'N': most schools haven't
        // actually configured Jitsi (jitsiRoomSecret unset), so an
        // on-by-default button would just be a dead end that errors on
        // every tap for the majority of schools — better to require an
        // explicit opt-in once a school has confirmed it actually works
        // for them.
        $settings['virtualClassroomEnabled'] = $settings['virtualClassroomEnabled'] ?? 'N';
        $settings['otherRegistersAdminOnly'] = $settings['otherRegistersAdminOnly'] ?? 'N';
        $settings['updateNotices'] = $settings['updateNotices'] ?? 'Y';
        $settings['pushEnabled'] = $settings['pushEnabled'] ?? 'N';
        $settings['pushBell'] = $settings['pushBell'] ?? 'Y';
        $settings['pushWall'] = $settings['pushWall'] ?? 'Y';
        $settings['pushAbsence'] = $settings['pushAbsence'] ?? 'N';
        $settings['pushAbsenceLate'] = $settings['pushAbsenceLate'] ?? 'N';
        $settings['pushAbsenceTime'] = $settings['pushAbsenceTime'] ?? '10:00';
        $settings['pushAbsenceText'] = $settings['pushAbsenceText'] ?? '';

        $answer = ['success' => true, 'settings' => $settings];
        // For people who manage School Connect: whether the alerts sender
        // is running (cron, or catch-up runs after app requests).
        if (gibbonConnectFeatureAccess($pdo, $authUser)['schoolConnect']) {
            $status = [];
            $stmt = $pdo->query("SELECT name, value FROM gibbonSetting WHERE scope = 'School Connect' AND name IN ('pushLastCron', 'pushLastRun', 'pushLastResult')");
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) $status[$row['name']] = $row['value'];
            $answer['push'] = [
                'serverTime' => time(),
                'lastCron'   => (int) ($status['pushLastCron'] ?? 0),
                'lastRun'    => (int) ($status['pushLastRun'] ?? 0),
                'lastResult' => json_decode($status['pushLastResult'] ?? 'null', true),
            ];
        }
        echo json_encode($answer);
        exit;
    }

    if ($action === 'set') {
        // Module 1.16.32: Gibbon's "Manage School Connect" permission (the
        // module's own settings page), not the role name.
        if (!gibbonConnectFeatureAccess($pdo, $authUser)['schoolConnect']) {
            echo json_encode(['success' => false, 'message' => 'Not permitted to change School Connect settings.']);
            exit;
        }

        $name = trim($input['name'] ?? '');
        $value = trim($input['value'] ?? '');

        if (!in_array($name, SETTABLE_NAMES, true)) {
            echo json_encode(['success' => false, 'message' => 'Unknown setting.']);
            exit;
        }
        if (!gibbonConnectSettingValid($name, $value)) {
            echo json_encode(['success' => false, 'message' => 'Invalid value.']);
            exit;
        }

        // These rows don't necessarily exist yet for scope='Gibbon
        // Connect' (unlike core Gibbon settings, which are pre-seeded by
        // install SQL) — check-then-insert-or-update rather than
        // assuming an UPDATE will ever match a row.
        $checkStmt = $pdo->prepare("SELECT gibbonSettingID FROM gibbonSetting WHERE scope = 'School Connect' AND name = :name");
        $checkStmt->execute(['name' => $name]);
        $existingID = $checkStmt->fetchColumn();

        if ($existingID) {
            $pdo->prepare("UPDATE gibbonSetting SET value = :value WHERE gibbonSettingID = :id")
                ->execute(['value' => $value, 'id' => $existingID]);
        } else {
            $pdo->prepare("INSERT INTO gibbonSetting (scope, name, nameDisplay, description, value) VALUES ('School Connect', :name, :name, '', :value)")
                ->execute(['name' => $name, 'value' => $value]);
        }

        // Auto-provision Jitsi config the first time a school actually
        // opts in — this is what keeps the module's "no database writes
        // until you use a feature" promise true end to end. Without this,
        // turning the toggle on would render a Join button that fails on
        // every tap, since jitsiServerURL/jitsiRoomSecret would still be
        // missing. Only runs once: the check-then-skip below means this
        // never overwrites values a school may have customized since.
        if ($name === 'virtualClassroomEnabled' && $value === 'Y') {
            $jitsiDefaults = [
                'jitsiServerURL'  => 'https://meet.jit.si',
                'jitsiRoomSecret' => bin2hex(random_bytes(24)),
            ];
            foreach ($jitsiDefaults as $defaultName => $defaultValue) {
                $existsStmt = $pdo->prepare("SELECT 1 FROM gibbonSetting WHERE scope = 'School Connect' AND name = :name");
                $existsStmt->execute(['name' => $defaultName]);
                if (!$existsStmt->fetchColumn()) {
                    $pdo->prepare("INSERT INTO gibbonSetting (scope, name, nameDisplay, description, value) VALUES ('School Connect', :name, :name, '', :value)")
                        ->execute(['name' => $defaultName, 'value' => $defaultValue]);
                }
            }
        }

        // Phone alerts turned off: forget where the sender had got to, so
        // turning them on again starts fresh instead of sending alerts for
        // everything that happened while they were off.
        if ($name === 'pushEnabled' && $value === 'N') {
            $pdo->prepare("UPDATE gibbonSetting SET value = '' WHERE scope = 'School Connect' AND name = 'pushState'")->execute();
        }

        echo json_encode(['success' => true]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
} catch (Exception $e) {
    error_log('School Connect admin_settings.php error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not process settings request.']);
}
