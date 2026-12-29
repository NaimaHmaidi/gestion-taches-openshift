<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/task_history.php";

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit("Accès interdit. Réservé à l'administrateur.");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée.");
}

$submittedToken = $_POST["csrf_token"] ?? "";

if (
    !is_string($submittedToken)
    || !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    http_response_code(403);
    exit("Session invalide.");
}

$taskId = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$taskId) {
    header("Location: tasks.php");
    exit;
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT id, titre
        FROM tasks
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$taskId]);

    $task = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$task) {
        $pdo->rollBack();
        header("Location: tasks.php");
        exit;
    }

    enregistrerHistorique(
        $pdo,
        $taskId,
        (int)$_SESSION["user_id"],
        "suppression",
        "titre",
        (string)$task["titre"],
        null
    );

    $stmt = $pdo->prepare("
        DELETE FROM tasks WHERE id = ?
    ");

    $stmt->execute([$taskId]);

    $pdo->commit();

    header("Location: tasks.php");
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("[TASK] Suppression : " . $e->getMessage());

    http_response_code(500);
    exit("Impossible de supprimer la tâche.");
}