<?php
// includes/notify.php


function addNotification(mysqli $conn, string $role, string $recipientId, string $message): bool {
    $stmt = $conn->prepare("INSERT INTO notification (recipient_role, recipient_id, message) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $role, $recipientId, $message);
    return $stmt->execute();
}