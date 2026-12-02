<?php

require_once "config/database.php";
require_once "config/auth.php";

requireLogin();

$userId = $_SESSION["user_id"];


/*
|--------------------------------------------------------------------------
| STATISTIQUES
|--------------------------------------------------------------------------
*/

if (isAdmin()) {

    // Total des tâches
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM tasks
    ");

    $total = (int) $stmt->fetchColumn();


    // Tâches en attente
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM tasks
        WHERE statut = 'En attente'
    ");

    $pending = (int) $stmt->fetchColumn();


    // Tâches en cours
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM tasks
        WHERE statut = 'En cours'
    ");

    $progress = (int) $stmt->fetchColumn();


    // Tâches terminées
    $stmt = $pdo->query("
        SELECT COUNT(*)
        FROM tasks
        WHERE statut = 'Terminée'
    ");

    $completed = (int) $stmt->fetchColumn();

} else {

    // Total des tâches de l'utilisateur
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM tasks
        WHERE user_id = ?
    ");

    $stmt->execute([$userId]);

    $total = (int) $stmt->fetchColumn();


    // Tâches en attente
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM tasks
        WHERE user_id = ?
        AND statut = 'En attente'
    ");

    $stmt->execute([$userId]);

    $pending = (int) $stmt->fetchColumn();


    // Tâches en cours
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM tasks
        WHERE user_id = ?
        AND statut = 'En cours'
    ");

    $stmt->execute([$userId]);

    $progress = (int) $stmt->fetchColumn();


    // Tâches terminées
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM tasks
        WHERE user_id = ?
        AND statut = 'Terminée'
    ");

    $stmt->execute([$userId]);

    $completed = (int) $stmt->fetchColumn();
}


/*
|--------------------------------------------------------------------------
| PAGE
|--------------------------------------------------------------------------
*/

$pageTitle = "Dashboard";

require_once "includes/header.php";

?>


<!-- =========================================================
     HEADER
========================================================= -->

<div
    class="page-header"
   
>

    <div>

        <h1 class="page-title">
            Dashboard
        </h1>

        <p class="page-description">
            Vue d'ensemble de vos tâches
        </p>

    </div>


  

</div>



<!-- =========================================================
     STATISTIQUES
========================================================= -->

<div class="stats-grid">


    <!-- =====================================================
         TOTAL
    ====================================================== -->

    <div class="stat-card stat-purple">

        <div class="stat-icon">
            📋
        </div>

        <div class="stat-content">

            <div class="stat-number">
                <?= $total ?>
            </div>

            <div class="stat-label">
                Total des tâches
            </div>

        </div>

    </div>



    <!-- =====================================================
         TERMINÉES
    ====================================================== -->

    <div class="stat-card stat-green">

        <div class="stat-icon">
            ✓
        </div>

        <div class="stat-content">

            <div class="stat-number">
                <?= $completed ?>
            </div>

            <div class="stat-label">
                Tâches terminées
            </div>

        </div>

    </div>



    <!-- =====================================================
         EN ATTENTE
    ====================================================== -->

    <div class="stat-card stat-orange">

        <div class="stat-icon">
            ⏳
        </div>

        <div class="stat-content">

            <div class="stat-number">
                <?= $pending ?>
            </div>

            <div class="stat-label">
                En attente
            </div>

        </div>

    </div>



    <!-- =====================================================
         EN COURS
    ====================================================== -->

    <div class="stat-card stat-blue">

        <div class="stat-icon">
            ↻
        </div>

        <div class="stat-content">

            <div class="stat-number">
                <?= $progress ?>
            </div>

            <div class="stat-label">
                En cours
            </div>

        </div>

    </div>

</div>



<!-- =========================================================
     ESPACE ENTRE LES STATISTIQUES ET LE GRAPHIQUE
========================================================= -->

<div style="height: 22px;"></div>



<!-- =========================================================
     GRAPHIQUE
========================================================= -->

<div
  
    class="card chart-card"
    style="
        width: 100%;
        max-width: 1800px;
        margin: 0 auto;
        height: 500px;
    "
>



    <!-- HEADER GRAPHIQUE -->

    <div class="card-header"  style="
        width: 100%;
        max-width: 1600px;
        margin: 0 auto;
        height: 200px;
    ">

        <div>

            <h2 class="card-title">
                État des tâches
            </h2>

            <p class="card-subtitle">
                Répartition des tâches par statut
            </p>

        </div>


        <!-- BOUTON VOIR LA LISTE -->

        <a
            href="tasks.php"
            class="btn btn-secondary"
        >
            Voir les tâches
        </a>

    </div>



    <!-- =====================================================
         GRAPHIQUE
    ====================================================== -->

    <div class="chart-container">

        <canvas id="tasksStatusChart"></canvas>

    </div>


</div>



<!-- =========================================================
     CHART.JS
========================================================= -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>


<script>

const ctx = document.getElementById("tasksStatusChart");


if (ctx) {

    new Chart(ctx, {

        type: "bar",

        data: {

            labels: [
                "En attente",
                "En cours",
                "Terminée"
            ],

            datasets: [

                {

                    label: "Nombre de tâches",

                    data: [
                        <?= $pending ?>,
                        <?= $progress ?>,
                        <?= $completed ?>
                    ],

                    backgroundColor: [
                        "#f59e0b",
                        "#3b82f6",
                        "#22c55e"
                    ],

                    borderRadius: 7,

                    barThickness: 40

                }

            ]

        },


        options: {

            responsive: true,

            maintainAspectRatio: false,


            plugins: {

                legend: {

                    display: false

                }

            },


            scales: {

                y: {

                    beginAtZero: true,

                    ticks: {

                        precision: 0

                    }

                },


                x: {

                    grid: {

                        display: false

                    }

                }

            }

        }

    });

}

</script>



<?php

require_once "includes/footer.php";

?>