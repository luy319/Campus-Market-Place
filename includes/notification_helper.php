<?php
declare(strict_types=1);

if (!function_exists('createNotification')) {
    function createNotification(
        PDO $pdo,
        int $userId,
        string $title,
        string $message,
        string $type = 'system',
        ?string $linkUrl = null
    ): bool {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, link_url, is_read)
                VALUES (:user_id, :title, :message, :type, :link_url, 0)
            ");
            return $stmt->execute([
                ':user_id'  => $userId,
                ':title'    => $title,
                ':message'  => $message,
                ':type'     => $type,
                ':link_url' => $linkUrl,
            ]);
        } catch (Throwable $e) {
            error_log('Notification insert failed: ' . $e->getMessage());
            return false;
        }
    }
}