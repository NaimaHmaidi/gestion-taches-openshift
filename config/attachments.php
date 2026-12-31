<?php

/**
 * =========================================================
 * TASKMANAGER - CONFIGURATION PIÈCES JOINTES
 * PHP 8.2 + PostgreSQL + OpenShift
 * =========================================================
 */

declare(strict_types=1);

/* =========================================================
   CONFIGURATION
========================================================= */

const TASK_ATTACHMENT_MAX_SIZE = 5 * 1024 * 1024;

const TASK_ATTACHMENT_STORAGE_PATH = "/var/taskmanager-uploads";

/* =========================================================
   TYPES MIME AUTORISÉS
========================================================= */

function taskAttachmentAllowedTypes(): array
{
    return [
        "application/pdf" => "pdf",

        "image/jpeg" => "jpg",

        "image/png" => "png",

        "application/vnd.openxmlformats-officedocument.wordprocessingml.document"
            => "docx"
    ];
}

/* =========================================================
   VÉRIFIER LE STOCKAGE
========================================================= */

function taskAttachmentCheckStorage(): void
{
    $path = TASK_ATTACHMENT_STORAGE_PATH;

    if (!is_dir($path)) {
        throw new RuntimeException(
            "Le dossier de stockage est introuvable."
        );
    }

    if (!is_writable($path)) {
        throw new RuntimeException(
            "Le dossier de stockage n'est pas accessible en écriture."
        );
    }
}

/* =========================================================
   VÉRIFIER LES PERMISSIONS SUR UNE TÂCHE
========================================================= */

function taskAttachmentCanAccess(
    PDO $pdo,
    int $taskId,
    int $userId,
    bool $isAdmin
): bool {

    if ($taskId <= 0 || $userId <= 0) {
        return false;
    }

    if ($isAdmin) {
        $stmt = $pdo->prepare("
            SELECT 1
            FROM tasks
            WHERE id = ?
            LIMIT 1
        ");

        $stmt->execute([$taskId]);

    } else {

        $stmt = $pdo->prepare("
            SELECT 1
            FROM tasks
            WHERE id = ?
              AND user_id = ?
            LIMIT 1
        ");

        $stmt->execute([
            $taskId,
            $userId
        ]);
    }

    return (bool)$stmt->fetchColumn();
}

/* =========================================================
   VÉRIFIER UN FICHIER UPLOADÉ
========================================================= */

function taskAttachmentValidateUpload(array $file): array
{
    if (
        !isset($file["error"])
        || !is_int($file["error"])
    ) {
        throw new RuntimeException(
            "Informations du fichier invalides."
        );
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new RuntimeException(
            "Erreur lors du téléchargement du fichier."
        );
    }

    if (
        empty($file["tmp_name"])
        || !is_uploaded_file($file["tmp_name"])
    ) {
        throw new RuntimeException(
            "Fichier uploadé invalide."
        );
    }

    $size = (int)($file["size"] ?? 0);

    if ($size <= 0) {
        throw new RuntimeException(
            "Le fichier est vide."
        );
    }

    if ($size > TASK_ATTACHMENT_MAX_SIZE) {
        throw new RuntimeException(
            "Le fichier dépasse la taille maximale de 5 Mo."
        );
    }

    /* =====================================================
       DÉTECTION MIME
    ===================================================== */

    if (!class_exists("finfo")) {
        throw new RuntimeException(
            "Extension PHP fileinfo absente."
        );
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);

    $mimeType = $finfo->file($file["tmp_name"]);

    $allowedTypes = taskAttachmentAllowedTypes();

    if (
        !is_string($mimeType)
        || !isset($allowedTypes[$mimeType])
    ) {
        throw new RuntimeException(
            "Type de fichier non autorisé."
        );
    }

    /* =====================================================
       VÉRIFIER EXTENSION
    ===================================================== */

    $originalName = basename(
        str_replace(
            "\\",
            "/",
            (string)($file["name"] ?? "")
        )
    );

    $extension = strtolower(
        pathinfo($originalName, PATHINFO_EXTENSION)
    );

    $expectedExtension = $allowedTypes[$mimeType];

    if (
        $extension !== $expectedExtension
        && !(
            $mimeType === "image/jpeg"
            && $extension === "jpeg"
        )
    ) {
        throw new RuntimeException(
            "L'extension ne correspond pas au type du fichier."
        );
    }

    /* =====================================================
       NOM SÉCURISÉ
    ===================================================== */

    $storedName = bin2hex(random_bytes(24))
        . "."
        . $expectedExtension;

    return [
        "original_name" => $originalName,
        "stored_name" => $storedName,
        "mime_type" => $mimeType,
        "file_size" => $size
    ];
}

/* =========================================================
   CHEMIN SÉCURISÉ
========================================================= */

function taskAttachmentStorageFile(string $storedName): string
{
    if (
        !preg_match(
            '/^[a-f0-9]{48}\.(pdf|jpg|png|docx)$/',
            $storedName
        )
    ) {
        throw new RuntimeException(
            "Nom de fichier stocké invalide."
        );
    }

    return TASK_ATTACHMENT_STORAGE_PATH
        . DIRECTORY_SEPARATOR
        . $storedName;
}

/* =========================================================
   FORMAT TAILLE
========================================================= */

function taskAttachmentFormatSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . " octets";
    }

    if ($bytes < 1024 * 1024) {
        return round($bytes / 1024, 1) . " Ko";
    }

    return round(
        $bytes / (1024 * 1024),
        2
    ) . " Mo";
}