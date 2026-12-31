<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/attachments.php";

requireLogin();

$attachmentId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$attachmentId) {
    http_response_code(400);
    exit("Pièce jointe invalide.");
}

$stmt = $pdo->prepare("
    SELECT
        id,
        task_id,
        original_name,
        stored_name,
        mime_type,
        file_size
    FROM task_attachments
    WHERE id = ?
");

$stmt->execute([$attachmentId]);

$attachment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$attachment) {
    http_response_code(404);
    exit("Fichier introuvable.");
}

$userId = (int)$_SESSION["user_id"];
$isAdmin = isAdmin();

if (!taskAttachmentCanAccess(
    $pdo,
    (int)$attachment["task_id"],
    $userId,
    $isAdmin
)) {
    http_response_code(403);
    exit("Accès interdit.");
}

try {

    $filePath = taskAttachmentStorageFile(
        $attachment["stored_name"]
    );

    if (!is_file($filePath) || !is_readable($filePath)) {
        http_response_code(404);
        exit("Fichier indisponible.");
    }

    $downloadName = str_replace(
        ["\r", "\n", '"', "\\"],
        "",
        $attachment["original_name"]
    );

    if ($downloadName === "") {
        $downloadName = "piece-jointe";
    }

    header("Content-Type: application/octet-stream");
    header("X-Content-Type-Options: nosniff");

    header(
        "Content-Disposition: attachment; filename=\""
        . $downloadName
        . "\""
    );

    header("Content-Length: " . filesize($filePath));
    header("Cache-Control: private, no-store");

    readfile($filePath);
    exit;

} catch (Throwable $e) {

    error_log(
        "[ATTACHMENT] Erreur téléchargement : "
        . $e->getMessage()
    );

    http_response_code(500);
    exit("Erreur de téléchargement.");
}