<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";

requireLogin();

$userId = (int)$_SESSION["user_id"];
$isAdmin = isAdmin();

$pageTitle = "Dashboard";

/* =========================================================
   STATISTIQUES
========================================================= */

$where = $isAdmin ? "" : "WHERE user_id = ?";
$params = $isAdmin ? [] : [$userId];

$sql = "
    SELECT
        COUNT(*) AS total,

        COUNT(*) FILTER (
            WHERE statut = 'En attente'
        ) AS pending,

        COUNT(*) FILTER (
            WHERE statut = 'En cours'
        ) AS progress,

        COUNT(*) FILTER (
            WHERE statut = 'Terminée'
        ) AS completed,

        COUNT(*) FILTER (
            WHERE date_fin < CURRENT_DATE
              AND statut <> 'Terminée'
        ) AS overdue,

        COUNT(*) FILTER (
            WHERE priorite = 'Normale'
        ) AS priority_normal,

        COUNT(*) FILTER (
            WHERE priorite = 'Moyenne'
        ) AS priority_medium,

        COUNT(*) FILTER (
            WHERE priorite = 'Haute'
        ) AS priority_high

    FROM tasks
    $where
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$stats = $stmt->fetch(PDO::FETCH_ASSOC);

$total = (int)$stats["total"];
$pending = (int)$stats["pending"];
$progress = (int)$stats["progress"];
$completed = (int)$stats["completed"];
$overdue = (int)$stats["overdue"];

$priorityNormal = (int)$stats["priority_normal"];
$priorityMedium = (int)$stats["priority_medium"];
$priorityHigh = (int)$stats["priority_high"];

/* =========================================================
   TAUX DE RÉALISATION
========================================================= */

$completionRate = $total > 0
    ? round(($completed / $total) * 100, 1)
    : 0;

/* =========================================================
   TÂCHES URGENTES
========================================================= */

$sqlUrgent = "
    SELECT
        id,
        titre,
        priorite,
        statut,
        date_fin
    FROM tasks
    WHERE date_fin IS NOT NULL
      AND date_fin <= CURRENT_DATE + INTERVAL '7 days'
      AND statut <> 'Terminée'
";

$urgentParams = [];

if (!$isAdmin) {
    $sqlUrgent .= " AND user_id = ?";
    $urgentParams[] = $userId;
}

$sqlUrgent .= "
    ORDER BY date_fin ASC
    LIMIT 5
";

$stmtUrgent = $pdo->prepare($sqlUrgent);
$stmtUrgent->execute($urgentParams);

$urgentTasks = $stmtUrgent->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   HEADER
========================================================= */

require __DIR__ . "/includes/header.php";

?>

<div class="page-header">

    <div>
        <h1 class="page-title">Dashboard</h1>

        <p class="page-description">
            <?= $isAdmin
                ? "Vue globale des tâches de la plateforme"
                : "Vue d'ensemble de vos tâches assignées"
            ?>
        </p>
    </div>

    <a href="tasks.php" class="btn btn-secondary">
        Voir les tâches
    </a>

</div>

<!-- =========================================================
     STATISTIQUES
========================================================= -->

<div class="stats-grid">

    <div class="stat-card stat-purple">
        <div class="stat-icon">📋</div>

        <div class="stat-content">
            <div class="stat-number"><?= $total ?></div>
            <div class="stat-label">Total des tâches</div>
        </div>
    </div>

    <div class="stat-card stat-green">
        <div class="stat-icon">✓</div>

        <div class="stat-content">
            <div class="stat-number"><?= $completed ?></div>
            <div class="stat-label">Terminées</div>
        </div>
    </div>

    <div class="stat-card stat-blue">
        <div class="stat-icon">↻</div>

        <div class="stat-content">
            <div class="stat-number"><?= $progress ?></div>
            <div class="stat-label">En cours</div>
        </div>
    </div>

    <div class="stat-card stat-orange">
        <div class="stat-icon">⏳</div>

        <div class="stat-content">
            <div class="stat-number"><?= $pending ?></div>
            <div class="stat-label">En attente</div>
        </div>
    </div>

    <div class="stat-card stat-red">
        <div class="stat-icon">⚠</div>

        <div class="stat-content">
            <div class="stat-number"><?= $overdue ?></div>
            <div class="stat-label">En retard</div>
        </div>
    </div>

</div>

<!-- =========================================================
     TAUX DE RÉALISATION
========================================================= -->

<div class="card" style="margin-top:25px;">

    <div class="card-header">
        <div>
            <h2 class="card-title">Taux de réalisation</h2>
            <p class="card-subtitle">
                Pourcentage des tâches terminées
            </p>
        </div>

        <strong style="font-size:26px;color:#6366f1;">
            <?= $completionRate ?>%
        </strong>
    </div>

    <div style="padding:25px;">

        <div style="
            width:100%;
            height:15px;
            background:#e2e8f0;
            border-radius:20px;
            overflow:hidden;
        ">

            <div style="
                width:<?= $completionRate ?>%;
                height:100%;
                background:linear-gradient(90deg,#6366f1,#22c55e);
                border-radius:20px;
            "></div>

        </div>

        <p style="margin-top:15px;color:#64748b;">
            <?= $completed ?> tâche(s) terminée(s)
            sur <?= $total ?> tâche(s).
        </p>

    </div>
</div>

<!-- =========================================================
     GRAPHIQUES
========================================================= -->

<div style="
    display:grid;
    grid-template-columns:repeat(auto-fit,minmax(320px,1fr));
    gap:25px;
    margin-top:25px;
">

    <!-- STATUT -->

    <div class="card">

        <div class="card-header">
            <div>
                <h2 class="card-title">État des tâches</h2>
                <p class="card-subtitle">
                    Répartition par statut
                </p>
            </div>
        </div>

        <div style="height:330px;padding:25px;">
            <canvas id="statusChart"></canvas>
        </div>

    </div>

    <!-- PRIORITÉ -->

    <div class="card">

        <div class="card-header">
            <div>
                <h2 class="card-title">Priorité des tâches</h2>
                <p class="card-subtitle">
                    Répartition par priorité
                </p>
            </div>
        </div>

        <div style="height:330px;padding:25px;">
            <canvas id="priorityChart"></canvas>
        </div>

    </div>

</div>

<!-- =========================================================
     TÂCHES URGENTES
========================================================= -->

<div class="card" style="margin-top:25px;">

    <div class="card-header">
        <div>
            <h2 class="card-title">
                ⚠ Tâches à surveiller
            </h2>

            <p class="card-subtitle">
                Tâches en retard ou à échéance dans les 7 jours
            </p>
        </div>
    </div>

    <?php if (!empty($urgentTasks)): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Tâche</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Date limite</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($urgentTasks as $task): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars(
                                $task["titre"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $task["priorite"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <td>
                            <?= htmlspecialchars(
                                $task["statut"],
                                ENT_QUOTES,
                                "UTF-8"
                            ) ?>
                        </td>

                        <td>
                            <?= date(
                                "d/m/Y",
                                strtotime($task["date_fin"])
                            ) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php else: ?>

        <div style="
            padding:35px;
            text-align:center;
            color:#64748b;
        ">
            ✅ Aucune tâche urgente pour le moment.
        </div>

    <?php endif; ?>

</div>

<!-- =========================================================
     CHART.JS
========================================================= -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>

const statusCtx = document.getElementById("statusChart");

if (statusCtx) {

    new Chart(statusCtx, {
        type: "bar",

        data: {
            labels: ["En attente", "En cours", "Terminée"],

            datasets: [{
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
                borderRadius: 8,
                barThickness: 42
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: { display: false }
            },

            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                },

                x: {
                    grid: { display: false }
                }
            }
        }
    });
}

const priorityCtx = document.getElementById("priorityChart");

if (priorityCtx) {

    new Chart(priorityCtx, {
        type: "doughnut",

        data: {
            labels: ["Normale", "Moyenne", "Haute"],

            datasets: [{
                data: [
                    <?= $priorityNormal ?>,
                    <?= $priorityMedium ?>,
                    <?= $priorityHigh ?>
                ],

                backgroundColor: [
                    "#3b82f6",
                    "#f59e0b",
                    "#ef4444"
                ],

                borderWidth: 0
            }]
        },

        options: {
            responsive: true,
            maintainAspectRatio: false,

            plugins: {
                legend: {
                    position: "bottom"
                }
            }
        }
    });
}

</script>

<?php require __DIR__ . "/includes/footer.php"; ?>