<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

function create_notification(
    int $userId,
    string $message,
    ?int $appointmentId = null
): bool {
    $pdo = db();

    $sql = "INSERT INTO notifications
            (user_id, message, appointment_id)
            VALUES (:user_id, :message, :appointment_id)";

    $statement = $pdo->prepare($sql);

    return $statement->execute([
        'user_id' => $userId,
        'message' => $message,
        'appointment_id' => $appointmentId
    ]);
}

function get_user_notifications(
    int $userId,
    int $limit = 10
): array {
    $pdo = db();

    $limit = max(1, min($limit, 50));

    $sql = "SELECT id, message, is_read, appointment_id, created_at
            FROM notifications
            WHERE user_id = :user_id
            ORDER BY created_at DESC
            LIMIT :limit";

    $statement = $pdo->prepare($sql);

    $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
    $statement->bindValue(':limit', $limit, PDO::PARAM_INT);

    $statement->execute();

    return $statement->fetchAll();
}

function mark_notification_as_read(
    int $notificationId,
    int $userId
): bool {
    $pdo = db();

    $sql = "UPDATE notifications
            SET is_read = 1
            WHERE id = :notification_id
            AND user_id = :user_id";

    $statement = $pdo->prepare($sql);

    return $statement->execute([
        'notification_id' => $notificationId,
        'user_id' => $userId
    ]);
}