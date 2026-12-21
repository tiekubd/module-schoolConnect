<?php
/**
 * School Connect API — phone alerts: this device (module 1.16.38)
 *
 * POST JSON, signed in:
 *   {action: 'register', token, platform: 'android'|'ios', appVersion,
 *    bell?, wall?, absence?: 'Y'|'N'}
 *       Saves (or moves to this person) the device's Firebase push token.
 *       The app calls this after sign-in, at each start and when Firebase
 *       gives it a new token. bell/wall/absence are the person's own
 *       choices for this device; left out, they stay as they were (Y for a
 *       new device).
 *   {action: 'unregister', token}
 *       Forgets the token. The app calls this before signing out.
 *   {action: 'status', token?}
 *       What the school has turned on, and this device's choices.
 *
 * The answer always carries 'school': which alerts the school sends
 * (enabled, bell, wall, absence), so the app shows only those switches.
 *
 * Impersonate User sessions never register a device: the admin's phone
 * must not start receiving the other person's alerts.
 * See push_lib.php for how alerts are found and sent.
 */

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/push_lib.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('School Connect push_register.php DB connection error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    exit;
}

$authUser = gibbonConnectRequireAuth($pdo);
$input = json_decode(file_get_contents('php://input'), true) ?? [];
$action = trim((string) ($input['action'] ?? ''));
$token = trim((string) ($input['token'] ?? ''));

try {
    gibbonConnectPushEnsureTables($pdo);

    $enabled = gibbonConnectPushGet($pdo, 'pushEnabled', 'N') === 'Y';
    $school = [
        'enabled' => $enabled,
        'bell'    => $enabled && gibbonConnectPushGet($pdo, 'pushBell', 'Y') === 'Y',
        'wall'    => $enabled && gibbonConnectPushGet($pdo, 'pushWall', 'Y') === 'Y',
        'absence' => $enabled && gibbonConnectPushGet($pdo, 'pushAbsence', 'N') === 'Y',
    ];
    $device = function () use ($pdo, $token, $authUser) {
        if ($token === '') return null;
        $stmt = $pdo->prepare("SELECT bell, wall, absence FROM gibbonConnectPushDevice WHERE token = ? AND gibbonPersonID = ? LIMIT 1");
        $stmt->execute([$token, $authUser['personID']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? ['bell' => $row['bell'] === 'Y', 'wall' => $row['wall'] === 'Y', 'absence' => $row['absence'] === 'Y'] : null;
    };
    $validToken = $token !== '' && strlen($token) <= 255 && preg_match('/^[A-Za-z0-9_:\-\.]+$/', $token);

    if ($action === 'status') {
        echo json_encode(['success' => true, 'school' => $school, 'device' => $device()]);
        exit;
    }

    if ($action === 'unregister') {
        if ($token !== '') {
            $pdo->prepare("DELETE FROM gibbonConnectPushDevice WHERE token = ?")->execute([$token]);
        }
        echo json_encode(['success' => true, 'school' => $school]);
        exit;
    }

    if ($action === 'register') {
        if (!$validToken) {
            echo json_encode(['success' => false, 'message' => 'Invalid token.']);
            exit;
        }
        if (!empty($authUser['isImpersonation'])) {
            echo json_encode(['success' => true, 'school' => $school, 'device' => null, 'skipped' => 'impersonation']);
            exit;
        }
        $platform = in_array($input['platform'] ?? '', ['android', 'ios'], true) ? $input['platform'] : 'android';
        $appVersion = substr(preg_replace('/[^0-9A-Za-z.+\-]/', '', (string) ($input['appVersion'] ?? '')), 0, 30);
        $now = gibbonConnectNow();

        $existing = $pdo->prepare("SELECT gibbonPersonID, appVersion, bell, wall, absence FROM gibbonConnectPushDevice WHERE token = ? LIMIT 1");
        $existing->execute([$token]);
        $row = $existing->fetch(PDO::FETCH_ASSOC);
        // Someone else signed in on this phone: the token moves to them,
        // with fresh choices.
        $same = $row && (int) $row['gibbonPersonID'] === (int) $authUser['personID'];
        if ($appVersion === '' && $same) $appVersion = (string) $row['appVersion'];
        $choice = function ($key) use ($input, $row, $same) {
            $v = $input[$key] ?? null;
            if ($v === 'Y' || $v === 'N') return $v;
            return $same ? $row[$key] : 'Y';
        };

        if ($row) {
            $pdo->prepare("UPDATE gibbonConnectPushDevice SET gibbonPersonID = ?, platform = ?, appVersion = ?, bell = ?, wall = ?, absence = ?, lastSeen = ?"
                . ($same ? '' : ', created = ?') . " WHERE token = ?")
                ->execute(array_merge([$authUser['personID'], $platform, $appVersion, $choice('bell'), $choice('wall'), $choice('absence'), $now],
                    $same ? [] : [$now], [$token]));
        } else {
            $pdo->prepare("INSERT INTO gibbonConnectPushDevice (token, gibbonPersonID, platform, appVersion, bell, wall, absence, created, lastSeen) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)")
                ->execute([$token, $authUser['personID'], $platform, $appVersion, $choice('bell'), $choice('wall'), $choice('absence'), $now, $now]);
        }
        echo json_encode(['success' => true, 'school' => $school, 'device' => $device()]);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action']);
} catch (Throwable $e) {
    error_log('School Connect push_register.php error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not save this device.']);
}
