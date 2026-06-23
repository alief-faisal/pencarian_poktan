<?php
header('Content-Type: application/json');
session_start();
require_once '../config/database.php';

$unread_chats = 0;
if (isset($_SESSION['id'])) {
    $uid = intval($_SESSION['id']);
    $notif_res = query("SELECT COUNT(*) as total FROM messages WHERE receiver_id = $uid");
    if (!empty($notif_res)) {
        $unread_chats = intval($notif_res[0]['total']);
    }
}

echo json_encode(['unread_chats' => $unread_chats]);