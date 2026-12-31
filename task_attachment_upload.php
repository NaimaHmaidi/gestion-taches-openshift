<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/attachments.php";

requireLogin();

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

$taskId = filter_var(
    $_POST["task_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$taskId) {
    http_response_code(400);
    exit("Tâche invalide.");
}

$userId = (int)$_SESSION["user_id"];
$isAdmin = isAdmin();

if (!taskAttachmentCanAccess($pdo, $taskId, $userId, $isAdmin)) {
    http_response_code(403);
    exit("Accès interdit.");
}

if (
    !isset($_FILES["attachment"])
    || !is_array($_FILES["attachment"])
) {
    http_response_code(400);
    exit("Aucun fichier sélectionné.");
}

$storedPath = null;

try {

    taskAttachmentCheckStorage();

    $file = $_FILES["attachment"];

    $validated = taskAttachmentValidateUpload($file);

    $storedPath = taskAttachmentStorageFile(
        $validated["stored_name"]
    );

    if (!move_uploaded_file($file["tmp_name"], $storedPath)) {
        throw new RuntimeException(
            "Impossible d'enregistrer le fichier."
        );
    }

    chmod($storedPath, 0640);

    $stmt = $pdo->prepare("
        INSERT INTO task_attachments (
            task_id,
            uploaded_by,
            original_name,
            stored_name,
            mime_type,
            file_size
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $taskId,
        $userId,
        $validated["original_name"],
        $validated["stored_name"],
        $validated["mime_type"],
        $validated["file_size"]
    ]);

    error_log(
        "[ATTACHMENT] Upload réussi. Tâche ID : " . $taskId
    );

    header("Location: task_edit.php?id=" . $taskId);
    exit;

} catch (Throwable $e) {

    if ($storedPath !== null && is_file($storedPath)) {
        unlink($storedPath);
    }

    error_log(
        "[ATTACHMENT] Erreur upload : " . $e->getMessage()
    );

    http_response_code(400);
    exit("Impossible d'ajouter la pièce jointe.");
}