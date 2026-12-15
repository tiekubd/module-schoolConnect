<?php
/**
 * School Connect API — feature access (module 1.16.32)
 *
 * Returns which app features the signed-in role may use, by the same Gibbon
 * permissions the website uses (Admin › User Admin › Manage Permissions).
 * The app shows or hides each feature from this; every endpoint checks the
 * same permission itself (gibbonConnectRequireFeature in auth.php).
 *
 * Response: { success, version: 1, features: { markbook, planner,
 *   logBehaviour, masterTimetable, adminUsers, adminFamilies, adminStaff,
 *   adminCourses, adminCourseEnrol, adminStudentEnrol, adminSchool,
 *   schoolConnect, impersonate } }   (each true/false)
 *
 * Apps before 1.16.33 don't call this and keep their role-name rules.
 */
require_once __DIR__ . '/cors.php';
require_once __DIR__ . '/../../../config.php';
require_once __DIR__ . '/auth.php';

header('Content-Type: application/json');

try {
    $pdo = new PDO(
        'mysql:host=' . $databaseServer . ';dbname=' . $databaseName . ';charset=utf8',
        $databaseUsername, $databasePassword,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    error_log('School Connect access.php DB connection error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'A server error occurred. Please try again later.']);
    exit;
}

$authUser = gibbonConnectRequireAuth($pdo);

echo json_encode([
    'success'  => true,
    'version'  => 1,
    'features' => gibbonConnectFeatureAccess($pdo, $authUser),
]);
