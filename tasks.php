<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";

requireLogin();

$userId = (int)$_SESSION["user_id"];
$isAdmin = isAdmin();

$pageTitle = "Liste des tâches";

/* =========================================================
   PROTECTION CSRF
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

/* =========================================================
   ÉCHAPPEMENT HTML
========================================================= */

function tasksEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

/* =========================================================
   RÉCUPÉRATION DES TÂCHES
========================================================= */

if ($isAdmin) {

    $stmt = $pdo->query("
        SELECT
            tasks.*,
            users.nom AS user_nom,
            users.email AS user_email
        FROM tasks
        LEFT JOIN users
            ON tasks.user_id = users.id
        ORDER BY tasks.created_at DESC
    ");

    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);

} else {

    $stmt = $pdo->prepare("
        SELECT
            tasks.*,
            users.nom AS user_nom,
            users.email AS user_email
        FROM tasks
        LEFT JOIN users
            ON tasks.user_id = users.id
        WHERE tasks.user_id = ?
        ORDER BY tasks.created_at DESC
    ");

    $stmt->execute([$userId]);

    $tasks = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* =========================================================
   HEADER
========================================================= */

require __DIR__ . "/includes/header.php";

?>

<!-- =========================================================
     HEADER PAGE
========================================================= -->

<div
    class="page-header"
    style="
        width:100%;
        max-width:1400px;
        margin:0 auto 25px;
    "
>

    <div>
        <h1 class="page-title">
            Liste des tâches
        </h1>

        <p class="page-description">
            <?= $isAdmin
                ? "Toutes les tâches de la plateforme"
                : "Vos tâches assignées"
            ?>
        </p>
    </div>

    <?php if ($isAdmin): ?>

        <div style="display:flex;gap:10px;flex-wrap:wrap;">

            <a
                href="task_history.php"
                class="btn btn-secondary"
            >
                📜 Historique
            </a>

            <a
                href="task_add.php"
                class="btn btn-primary"
            >
                + Nouvelle tâche
            </a>

        </div>

    <?php endif; ?>

</div>

<!-- =========================================================
     RECHERCHE
========================================================= -->

<div
    class="search-box"
    style="
        width:100%;
        max-width:1400px;
        margin:0 auto 30px;
    "
>

    <input
        type="text"
        id="taskSearch"
        class="search-input"
        placeholder="🔍 Rechercher une tâche..."
        autocomplete="off"
        style="
            width:100%;
            height:58px;
            border:1px solid #dbe1e8;
            border-radius:11px;
            background:#ffffff;
            padding:0 20px;
            color:#1e293b;
            font-size:16px;
            outline:none;
            box-shadow:0 2px 6px rgba(0,0,0,0.05);
        "
    >

</div>

<!-- =========================================================
     LISTE DES TÂCHES
========================================================= -->

<div class="card">

    <div class="card-header">

        <div>
            <h2 class="card-title">
                Tâches
            </h2>

            <p class="card-subtitle">
                Liste des tâches enregistrées
            </p>
        </div>

        <span class="badge badge-blue">
            <?= count($tasks) ?> tâche(s)
        </span>

    </div>

    <?php if (!empty($tasks)): ?>

        <!-- TABLEAU -->

        <div class="table-container">

            <table>

                <thead>
                    <tr>

                        <th>Tâche</th>

                        <?php if ($isAdmin): ?>
                            <th>Utilisateur</th>
                        <?php endif; ?>

                        <th>Début</th>
                        <th>Fin</th>
                        <th>Priorité</th>
                        <th>Statut</th>
                        <th>Actions</th>

                    </tr>
                </thead>

                <tbody>

                <?php foreach ($tasks as $task): ?>

                    <?php

                    $searchData = mb_strtolower(
                        $task["titre"] . " " .
                        ($task["description"] ?? "") . " " .
                        ($task["user_nom"] ?? "") . " " .
                        ($task["user_email"] ?? "") . " " .
                        ($task["statut"] ?? "") . " " .
                        ($task["priorite"] ?? ""),
                        "UTF-8"
                    );

                    /* =====================================
                       PRIORITÉ
                    ===================================== */

                    $priorityClass = "badge-gray";

                    if ($task["priorite"] === "Haute") {
                        $priorityClass = "badge-red";
                    } elseif ($task["priorite"] === "Moyenne") {
                        $priorityClass = "badge-orange";
                    } elseif ($task["priorite"] === "Normale") {
                        $priorityClass = "badge-blue";
                    }

                    /* =====================================
                       STATUT
                    ===================================== */

                    $statusClass = "badge-gray";

                    if ($task["statut"] === "Terminée") {
                        $statusClass = "badge-green";
                    } elseif ($task["statut"] === "En cours") {
                        $statusClass = "badge-blue";
                    } elseif ($task["statut"] === "En attente") {
                        $statusClass = "badge-orange";
                    }

                    ?>

                    <tr
                        class="task-row"
                        data-search="<?= tasksEscape($searchData) ?>"
                    >

                        <!-- TÂCHE -->

                        <td>

                            <div class="task-name">
                                <?= tasksEscape($task["titre"]) ?>
                            </div>

                            <?php if (!empty($task["description"])): ?>

                                <div class="task-description">

                                    <?= tasksEscape(
                                        mb_strimwidth(
                                            $task["description"],
                                            0,
                                            80,
                                            "..."
                                        )
                                    ) ?>

                                </div>

                            <?php endif; ?>

                        </td>

                        <!-- UTILISATEUR -->

                        <?php if ($isAdmin): ?>

                            <td>

                                <?php if (!empty($task["user_nom"])): ?>

                                    <div class="user-name">
                                        <?= tasksEscape($task["user_nom"]) ?>
                                    </div>

                                    <div class="user-email">
                                        <?= tasksEscape($task["user_email"]) ?>
                                    </div>

                                <?php else: ?>

                                    <span class="badge badge-gray">
                                        Non assignée
                                    </span>

                                <?php endif; ?>

                            </td>

                        <?php endif; ?>

                        <!-- DATE DÉBUT -->

                        <td>

                            <?= !empty($task["date_debut"])
                                ? date(
                                    "d/m/Y",
                                    strtotime($task["date_debut"])
                                )
                                : "-"
                            ?>

                        </td>

                        <!-- DATE FIN -->

                        <td>

                            <?= !empty($task["date_fin"])
                                ? date(
                                    "d/m/Y",
                                    strtotime($task["date_fin"])
                                )
                                : "-"
                            ?>

                        </td>

                        <!-- PRIORITÉ -->

                        <td>

                            <span class="badge <?= $priorityClass ?>">
                                <?= tasksEscape($task["priorite"]) ?>
                            </span>

                        </td>

                        <!-- STATUT -->

                        <td>

                            <span class="badge <?= $statusClass ?>">
                                <?= tasksEscape($task["statut"]) ?>
                            </span>

                        </td>

                        <!-- ACTIONS -->

                        <td>

                            <div class="actions">

                                <!-- MODIFIER -->

                                <a
                                    href="task_edit.php?id=<?= (int)$task["id"] ?>"
                                    class="action-btn action-edit"
                                    title="<?= $isAdmin
                                        ? "Modifier"
                                        : "Modifier priorité, statut et responsable"
                                    ?>"
                                >
                                    ✎
                                </a>

                                <!-- SUPPRIMER ADMIN UNIQUEMENT -->

                                <?php if ($isAdmin): ?>

                                    <form
                                        method="POST"
                                        action="task_delete.php"
                                        style="display:inline;margin:0;"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer cette tâche ?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?= (int)$task["id"] ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= tasksEscape($csrfToken) ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="action-btn action-delete"
                                            title="Supprimer"
                                            style="
                                                border:none;
                                                cursor:pointer;
                                                font-family:inherit;
                                            "
                                        >
                                            ×
                                        </button>

                                    </form>

                                <?php endif; ?>

                            </div>

                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <!-- AUCUN RÉSULTAT RECHERCHE -->

        <div
            id="noSearchResult"
            class="task-empty-state"
            style="display:none;"
        >

            <div class="task-empty-icon">
                🔍
            </div>

            <h3 class="task-empty-title">
                Aucun résultat
            </h3>

            <p class="task-empty-description">
                Aucune tâche ne correspond à votre recherche.
            </p>

        </div>

    <?php else: ?>

        <!-- AUCUNE TÂCHE -->

        <div class="task-empty-state">

            <div class="task-empty-icon">
                📋
            </div>

            <h3 class="task-empty-title">
                Aucune tâche pour le moment
            </h3>

            <p class="task-empty-description">

                <?php if ($isAdmin): ?>

                    Aucune tâche n'a encore été créée.
                    Commencez par ajouter une nouvelle tâche
                    et assignez-la à un utilisateur.

                <?php else: ?>

                    Vous n'avez actuellement aucune tâche assignée.
                    Les nouvelles tâches apparaîtront ici
                    dès qu'un administrateur ou un responsable
                    vous en attribuera une.

                <?php endif; ?>

            </p>

            <?php if ($isAdmin): ?>

                <a
                    href="task_add.php"
                    class="btn btn-primary"
                >
                    + Créer une tâche
                </a>

            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<!-- =========================================================
     STYLE EMPTY STATE
========================================================= -->

<style>

.task-empty-state {
    display:flex;
    flex-direction:column;
    align-items:center;
    justify-content:center;
    text-align:center;
    padding:65px 25px;
    min-height:320px;
    background:#ffffff;
    border-radius:14px;
}

.task-empty-icon {
    display:flex;
    align-items:center;
    justify-content:center;
    width:90px;
    height:90px;
    margin-bottom:25px;
    background:#eef2ff;
    border-radius:24px;
    font-size:42px;
}

.task-empty-title {
    font-size:24px;
    font-weight:700;
    color:#1e293b;
    margin-bottom:12px;
}

.task-empty-description {
    max-width:520px;
    font-size:15px;
    line-height:1.8;
    color:#64748b;
    margin-bottom:25px;
}

.task-empty-state .btn {
    margin-top:5px;
    padding:13px 25px;
    border-radius:10px;
    font-weight:600;
}

@media (max-width:768px) {
    .task-empty-state {
        padding:45px 20px;
        min-height:280px;
    }

    .task-empty-title {
        font-size:20px;
    }

    .task-empty-description {
        font-size:14px;
    }
}

</style>

<!-- =========================================================
     RECHERCHE JAVASCRIPT
========================================================= -->

<script>

const searchInput = document.getElementById("taskSearch");
const taskRows = document.querySelectorAll(".task-row");
const noSearchResult = document.getElementById("noSearchResult");

if (searchInput) {

    searchInput.addEventListener("input", function () {

        const search = this.value.toLowerCase().trim();
        let visibleRows = 0;

        taskRows.forEach(function (row) {

            const data = row.getAttribute("data-search") || "";

            if (data.includes(search)) {
                row.style.display = "";
                visibleRows++;
            } else {
                row.style.display = "none";
            }
        });

        if (noSearchResult) {
            noSearchResult.style.display =
                (search !== "" && visibleRows === 0)
                ? "flex"
                : "none";
        }
    });
}

</script>

<?php require __DIR__ . "/includes/footer.php"; ?>