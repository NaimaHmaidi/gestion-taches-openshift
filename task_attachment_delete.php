<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/attachments.php";

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit("Accès interdit.");
}

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée.");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$token = $_POST["csrf_token"] ?? "";

if (
    !is_string($token)
    || !isset($_SESSION["csrf_token"])
    || !hash_equals($_SESSION["csrf_token"], $token)
) {
    http_response_code(403);
    exit("Session invalide.");
}

$attachmentId = filter_var(
    $_POST["attachment_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$attachmentId) {
    http_response_code(400);
    exit("Pièce jointe invalide.");
}

try {

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT id, task_id, stored_name
        FROM task_attachments
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$attachmentId]);

    $attachment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$attachment) {
        $pdo->rollBack();
        http_response_code(404);
        exit("Pièce jointe introuvable.");
    }

    $filePath = taskAttachmentStorageFile(
        $attachment["stored_name"]
    );

    $stmt = $pdo->prepare("
        DELETE FROM task_attachments
        WHERE id = ?
    ");

    $stmt->execute([$attachmentId]);

    $pdo->commit();

    if (is_file($filePath) && !unlink($filePath)) {
        error_log(
            "[ATTACHMENT] Fichier physique non supprimé : "
            . $attachmentId
        );
    }

    header(
        "Location: task_edit.php?id="
        . (int)$attachment["task_id"]
    );
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "[ATTACHMENT] Erreur suppression : " . $e->getMessage()
    );

    http_response_code(500);
    exit("Impossible de supprimer la pièce jointe.");
}