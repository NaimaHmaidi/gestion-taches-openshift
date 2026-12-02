<?php

require_once "config/database.php";
require_once "config/auth.php";

requireLogin();

$id = (int) ($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: dashboard.php");
    exit;
}


/* Récupérer la tâche */

$stmt = $pdo->prepare(
    "SELECT user_id FROM tasks WHERE id = ?"
);

$stmt->execute([$id]);

$task = $stmt->fetch();


if (!$task) {

    header("Location: dashboard.php");
    exit;
}


/* Vérifier les droits */

if (
    !isAdmin()
    &&
    (int)$task['user_id'] !== (int)$_SESSION['user_id']
) {

    header("Location: dashboard.php");
    exit;
}


/* Supprimer */

$stmt = $pdo->prepare(
    "DELETE FROM tasks WHERE id = ?"
);

$stmt->execute([$id]);


header("Location: dashboard.php");
exit;