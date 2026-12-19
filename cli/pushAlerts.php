<?php
/*
School Connect - Mobile API Module
Copyright (C) 2026, High Point Education
*/

// Phone alerts sender (module 1.16.38). Run every 5 minutes:
//
//   */5 * * * * cd "/path/to/gibbon/modules/School Connect/cli" && php pushAlerts.php
//
// Hosts without cron can call it from an outside scheduler instead, with
// Gibbon's Remote CLI Key (System Admin › Privacy Settings › Remote CLI Key):
//   https://<gibbon>/modules/School%20Connect/cli/pushAlerts.php?remoteCLIKey=<key>
//
// It does nothing until phone alerts are turned on in the app (School
// Connect settings), and nothing at night (20:00–06:30 school time).
// See api/push_lib.php for what it sends.

require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/../api/push_lib.php';

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('School Connect pushAlerts.php DB connection error: ' . $e->getMessage());
    echo "Database connection failed.\n";
    exit(1);
}

if (php_sapi_name() !== 'cli') {
    $stmt = $pdo->query("SELECT value FROM gibbonSetting WHERE scope = 'System Admin' AND name = 'remoteCLIKey' LIMIT 1");
    $key = (string) ($stmt->fetchColumn() ?: '');
    $given = (string) ($_GET['remoteCLIKey'] ?? '');
    if ($key === '' || !hash_equals($key, $given)) {
        http_response_code(403);
        echo 'This script cannot be run from a browser, only via CLI.';
        exit;
    }
    header('Content-Type: text/plain');
}

$report = gibbonConnectPushRun($pdo, 'cron');
echo json_encode($report) . "\n";
