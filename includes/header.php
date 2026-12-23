<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pageTitle)) {
    $pageTitle = "TaskManager";
}

$userName = $_SESSION["nom"] ?? "Utilisateur";

$userInitial = mb_strtoupper(
    mb_substr($userName, 0, 1, "UTF-8"),
    "UTF-8"
);

$userRole = isAdmin()
    ? "Administrateur"
    : "Utilisateur";

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        <?= htmlspecialchars(
            $pageTitle,
            ENT_QUOTES,
            "UTF-8"
        ) ?> - TaskManager
    </title>

    <link
        rel="icon"
        type="image/jpeg"
        href="assets/images/tunisie-telecom.jpg"
    >

    <link
        rel="stylesheet"
        type="text/css"
        href="assets/style.css?v=<?= time() ?>"
    >

</head>

<body>

<div class="app">

    <?php require __DIR__ . "/sidebar.php"; ?>

    <main class="main-content">

        <header class="topbar">

            <div class="topbar-user">

                <div class="mini-avatar">

                    <?= htmlspecialchars(
                        $userInitial,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </div>

                <div class="topbar-user-info">

                    <strong>

                        <?= htmlspecialchars(
                            $userName,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>

                    </strong>

                    <span>
                        <?= $userRole ?>
                    </span>

                </div>

            </div>

        </header>

        <section class="page-content">