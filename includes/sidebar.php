<?php

$currentPage = basename($_SERVER["PHP_SELF"]);

$isAdmin = isAdmin();

$userName = $_SESSION["nom"] ?? "Utilisateur";

$userInitial = mb_strtoupper(
    mb_substr($userName, 0, 1, "UTF-8"),
    "UTF-8"
);

?>

<aside class="sidebar">

    <!-- BRAND -->

    <div class="brand">

        <div class="brand-icon">
            ✓
        </div>

        <div>

            <div class="brand-name">
                TaskManager
            </div>

            <div class="brand-subtitle">
                Gestion des tâches
            </div>

        </div>

    </div>

    <!-- NAVIGATION -->

    <nav class="sidebar-nav">

        <div class="nav-title">
            MENU
        </div>

        <!-- DASHBOARD -->

        <a
            href="dashboard.php"
            class="nav-link <?= $currentPage === 'dashboard.php' ? 'active' : '' ?>"
        >

            <span class="nav-icon">
                ▦
            </span>

            <span>
                Dashboard
            </span>

        </a>

        <?php if ($isAdmin): ?>

            <!-- ADMINISTRATION -->

            <div class="nav-title">
                ADMINISTRATION
            </div>

            <!-- UTILISATEURS -->

            <a
                href="users.php"
                class="nav-link <?= $currentPage === 'users.php' ? 'active' : '' ?>"
            >

                <span class="nav-icon">
                    ♙
                </span>

                <span>
                    Utilisateurs
                </span>

            </a>

            <!-- LISTE DES TÂCHES -->

            <a
                href="tasks.php"
                class="nav-link <?= $currentPage === 'tasks.php' ? 'active' : '' ?>"
            >

                <span class="nav-icon">
                    ☷
                </span>

                <span>
                    Liste des tâches
                </span>

            </a>

            <!-- HISTORIQUE DES TÂCHES -->

            <a
                href="task_history.php"
                class="nav-link <?= $currentPage === 'task_history.php' ? 'active' : '' ?>"
            >

                <span class="nav-icon">
                    📜
                </span>

                <span>
                    Historique des tâches
                </span>

            </a>

        <?php endif; ?>

    </nav>

    <!-- SIDEBAR BOTTOM -->

    <div class="sidebar-bottom">

        <div class="sidebar-user">

            <div class="user-avatar">

                <?= htmlspecialchars(
                    $userInitial,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>

            </div>

            <div class="user-info">

                <strong>

                    <?= htmlspecialchars(
                        $userName,
                        ENT_QUOTES,
                        "UTF-8"
                    ) ?>

                </strong>

                <small>

                    <?= $isAdmin
                        ? "Administrateur"
                        : "Utilisateur"
                    ?>

                </small>

            </div>

        </div>

        <!-- DÉCONNEXION -->

        <a
            href="logout.php"
            class="logout-link"
        >

            <span>
                ↪
            </span>

            Déconnexion

        </a>

    </div>

</aside>