<?php

function enregistrerHistorique(
    PDO $pdo,
    ?int $taskId,
    int $userId,
    string $action,
    ?string $field = null,
    ?string $oldValue = null,
    ?string $newValue = null
): void {

    $stmt = $pdo->prepare("
        INSERT INTO task_history (
            task_id,
            user_id,
            action,
            field_name,
            old_value,
            new_value
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $taskId,
        $userId,
        $action,
        $field,
        $oldValue,
        $newValue
    ]);
}