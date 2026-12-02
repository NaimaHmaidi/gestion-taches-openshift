<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pageTitle)) {
    $pageTitle = "TaskManager";
}

/*---------------------------------------------------
*/

?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

   <meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>
  Bienvenue sur TaskManager ✅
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

                    <?= strtoupper(
                        substr(
                            $_SESSION['nom'] ?? 'U',
                            0,
                            1
                        )
                    ) ?>

                </div>

                <div class="topbar-user-info">

                    <strong>
                        <?= htmlspecialchars(
                            $_SESSION['nom'] ?? 'Utilisateur'
                        ) ?>
                    </strong>

                    <span>
                        <?= isAdmin()
                            ? 'Administrateur'
                            : 'Utilisateur'
                        ?>
                    </span>

                </div>

            </div>

        </header>

        <section class="page-content">