<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/task_history.php";

requireLogin();

/* =========================================================
   SESSION ET CSRF
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/* =========================================================
   AUTORISER UNIQUEMENT POST
========================================================= */

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Méthode non autorisée.");
}

/* =========================================================
   VÉRIFIER CSRF
========================================================= */

$submittedToken = $_POST["csrf_token"] ?? "";

if (
    !is_string($submittedToken)
    || !hash_equals($_SESSION["csrf_token"], $submittedToken)
) {
    http_response_code(403);
    exit("Session invalide. Rechargez la page.");
}

/* =========================================================
   IDENTIFIANT DE LA TÂCHE
========================================================= */

$taskId = filter_var(
    $_POST["id"] ?? null,
    FILTER_VALIDATE_INT,
    [
        "options" => [
            "min_range" => 1
        ]
    ]
);

if ($taskId === false || $taskId === null) {
    header("Location: dashboard.php");
    exit;
}

/* =========================================================
   SUPPRESSION AVEC HISTORIQUE
========================================================= */

try {

    $pdo->beginTransaction();

    /* =====================================================
       RÉCUPÉRER ET VERROUILLER LA TÂCHE
    ===================================================== */

    $stmt = $pdo->prepare("
        SELECT id, titre, user_id
        FROM tasks
        WHERE id = ?
        FOR UPDATE
    ");

    $stmt->execute([$taskId]);

    $task = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$task) {
        $pdo->rollBack();
        header("Location: dashboard.php");
        exit;
    }

    /* =====================================================
       VÉRIFIER LES DROITS
    ===================================================== */

    if (
        !isAdmin()
        && (int)$task["user_id"] !== (int)$_SESSION["user_id"]
    ) {
        $pdo->rollBack();

        http_response_code(403);
        exit("Accès interdit.");
    }

    /* =====================================================
       ENREGISTRER L'HISTORIQUE
    ===================================================== */

    enregistrerHistorique(
        $pdo,
        $taskId,
        (int)$_SESSION["user_id"],
        "suppression",
        "titre",
        (string)$task["titre"],
        null
    );

    /* =====================================================
       SUPPRIMER LA TÂCHE
    ===================================================== */

    $stmtDelete = $pdo->prepare("
        DELETE FROM tasks
        WHERE id = ?
    ");

    $stmtDelete->execute([$taskId]);

    /* =====================================================
       VALIDER TRANSACTION
    ===================================================== */

    $pdo->commit();

    error_log(
        "[TASK] Suppression tâche ID : "
        . $taskId
        . " | Historique enregistré."
    );

    header("Location: dashboard.php");
    exit;

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log(
        "[TASK] Erreur suppression/historique : "
        . $e->getMessage()
    );

    http_response_code(500);
    exit("Impossible de supprimer la tâche.");
}