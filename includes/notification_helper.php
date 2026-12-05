<?php
function createNotification(PDO $pdo, int $userId, string $title, string $message, string $type = 'system', ?string $link = null): void {
    $stmt = $pdo->prepare("
        INSERT INTO notifications (user_id, title, message, type, link)
        VALUES (:uid, :title, :msg, :type, :link)
    ");
    $stmt->execute([
        ':uid'   => $userId,
        ':title' => $title,
        ':msg'   => $message,
        ':type'  => $type,
        ':link'  => $link
    ]);
}