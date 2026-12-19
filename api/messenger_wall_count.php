<?php
/**
 * School Connect API — Messenger: Message Wall count
 *
 * Lightweight companion to messenger_wall.php, for the app-bar badge.
 * Returns only a count of today's messages — matches core's own badge
 * logic exactly: index.php caches getMessages('array') (today, no date
 * param) each session and the header badge shows count() of that array
 * (source verified against GibbonEdu/core, src/UI/Components/Header.php
 * getStatusTray() + resources/templates/tray.twig.html).
 *
 * DELIBERATELY SEPARATE FROM messenger_wall.php, not a shared call: that
 * endpoint updates gibbonPerson.messengerLastRead (read-tracking) on
 * every call. If this badge check reused it directly, just loading the
 * dashboard would silently mark messages "read" before the user ever
 * opened the wall — this endpoint never touches that column.
 *
 * The targeting UNION query is the same as messenger_wall.php's. From
 * module 1.16.38 it lives in push_lib.php (gibbonConnectWallMessageIDs),
 * shared with phone alerts — if the targeting logic changes in
 * messenger_wall.php, mirror the change there.
 */

require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/../../../config.php';
require_once __DIR__.'/auth.php';
require_once __DIR__ . '/push_lib.php';

header('Content-Type: application/json');

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername,
        $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('School Connect messenger_wall_count.php DB connection error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    exit;
}

$authUser = gibbonConnectRequireAuth($pdo);
$date = date('Y-m-d'); // always today, matching core's badge (not date-navigable)

try {
    // Module 1.16.38: the targeting query moved into push_lib.php, so phone
    // alerts (which messages are on whose wall) and this badge always agree.
    $count = count(gibbonConnectWallMessageIDs($pdo, $authUser, $date));

    echo json_encode(['success' => true, 'count' => $count]);
} catch (Exception $e) {
    error_log('School Connect messenger_wall_count.php error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Could not load message count.']);
}
