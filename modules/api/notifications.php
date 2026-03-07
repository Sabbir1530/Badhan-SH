<?php

require_once __DIR__ . '/../../config/app.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated']);
    exit;
}

$pdo = getDBConnection();
$user = getCurrentUser();
$notifications = getUserNotifications($pdo, $user['id'], 20);


if (!empty($notifications)) {
    $ids = array_column($notifications, 'id');
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $updateStmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE id IN ({$placeholders})");
    $updateStmt->execute($ids);
}

echo json_encode([
    'success'       => true,
    'notifications' => $notifications,
    'unread_count'  => getUnreadNotificationCount($pdo, $user['id']),
]);
