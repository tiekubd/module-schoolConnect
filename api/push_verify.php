<?php
/**
 * School Connect API — phone alerts: relay check (module 1.16.38)
 *
 * Called by High Point's relay, not by the app. When this module registers
 * a new secret with the relay (push_lib.php, gibbonConnectPushRegister),
 * the relay calls this page on the school's own address with a one-time
 * challenge, to check the registration really comes from this school.
 * The answer is HMAC-SHA256("verify:" . challenge) with the secret.
 *
 * It answers only during the 2 minutes after a registration starts
 * (setting pushVerifyUntil), and never reveals the secret. The "verify:"
 * prefix means an answer can never be reused as the signature of an alert
 * (those sign "send:" . body).
 */

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/push_lib.php';

header('Content-Type: application/json');

$challenge = (string) ($_GET['challenge'] ?? $_POST['challenge'] ?? '');
if (!preg_match('/^[A-Za-z0-9]{32,128}$/', $challenge)) {
    echo json_encode(['success' => false]);
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $secret = gibbonConnectPushGet($pdo, 'pushSecret');
    $until = (int) gibbonConnectPushGet($pdo, 'pushVerifyUntil', '0');
    if ($secret === '' || time() > $until) {
        echo json_encode(['success' => false]);
        exit;
    }
    echo json_encode(['success' => true, 'response' => hash_hmac('sha256', 'verify:' . $challenge, $secret)]);
} catch (Throwable $e) {
    error_log('School Connect push_verify.php error: ' . $e->getMessage());
    echo json_encode(['success' => false]);
}
