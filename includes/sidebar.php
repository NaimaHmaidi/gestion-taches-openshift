<?php

$currentPage = basename($_SERVER['PHP_SELF']);

?>

<aside class="sidebar">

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


    <nav class="sidebar-nav">

        <div class="nav-title">
            MENU
        </div>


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


       


        <?php if (isAdmin()): ?>

            <div class="nav-title">
                ADMINISTRATION
            </div>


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
<a
    href="tasks.php"
    class="nav-link <?= $currentPage === 'tasks.php' ? 'active' : '' ?>"
>
    <span class="nav-icon">☷</span>
    <span>Liste des tâches</span>
</a>
        <?php endif; ?>

    </nav>


    <div class="sidebar-bottom">

        <div class="sidebar-user">

            <div class="user-avatar">

                <?= strtoupper(
                    substr(
                        $_SESSION['nom'] ?? 'U',
                        0,
                        1
                    )
                ) ?>

            </div>


            <div class="user-info">

                <strong>
                    <?= htmlspecialchars(
                        $_SESSION['nom'] ?? 'Utilisateur'
                    ) ?>
                </strong>

                <small>
                    <?= isAdmin()
                        ? 'Administrateur'
                        : 'Utilisateur'
                    ?>
                </small>

            </div>

        </div>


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