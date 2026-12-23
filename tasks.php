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
   FONCTION ÉCHAPPEMENT HTML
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
   LISTE DES TÂCHES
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

require_once __DIR__ . "/includes/header.php";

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
                : "Vos tâches personnelles"
            ?>
        </p>
    </div>

    <div style="display:flex;gap:10px;flex-wrap:wrap;">

        <?php if ($isAdmin): ?>

            <a
                href="task_history.php"
                class="btn btn-secondary"
            >
                📜 Historique
            </a>

        <?php endif; ?>

        <a
            href="task_add.php"
            class="btn btn-primary"
        >
            + Nouvelle tâche
        </a>

    </div>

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
        position:relative;
    "
>

    <div
        class="search-icon"
        style="
            position:absolute;
            left:20px;
            top:50%;
            transform:translateY(-50%);
            font-size:22px;
            pointer-events:none;
        "
    >
        🔍
    </div>

    <input
        type="text"
        id="taskSearch"
        class="search-input"
        placeholder="Rechercher une tâche, un utilisateur..."
        autocomplete="off"
        style="
            width:100%;
            height:58px;
            border:1px solid #dbe1e8;
            border-radius:11px;
            background:#ffffff;
            padding:0 20px 0 55px;
            color:#1e293b;
            font-size:18px;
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

    </div>

    <?php if (count($tasks) > 0): ?>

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

                    /* =====================================
                       DONNÉES RECHERCHE
                    ===================================== */

                    $searchData = mb_strtolower(
                        $task["titre"] . " " .
                        ($task["description"] ?? "") . " " .
                        ($task["user_nom"] ?? "") . " " .
                        ($task["user_email"] ?? "") . " " .
                        ($task["statut"] ?? "") . " " .
                        ($task["priorite"] ?? ""),
                        "UTF-8"
                    );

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

                                    <div class="user-cell">

                                        <div>

                                            <div class="user-name">
                                                <?= tasksEscape(
                                                    $task["user_nom"]
                                                ) ?>
                                            </div>

                                            <div class="user-email">
                                                <?= tasksEscape(
                                                    $task["user_email"]
                                                ) ?>
                                            </div>

                                        </div>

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

                            <?php

                            $prioriteClass = "badge-gray";

                            if ($task["priorite"] === "Haute") {
                                $prioriteClass = "badge-red";
                            } elseif ($task["priorite"] === "Moyenne") {
                                $prioriteClass = "badge-orange";
                            } elseif ($task["priorite"] === "Normale") {
                                $prioriteClass = "badge-blue";
                            }

                            ?>

                            <span class="badge <?= $prioriteClass ?>">
                                <?= tasksEscape($task["priorite"]) ?>
                            </span>

                        </td>

                        <!-- STATUT -->

                        <td>

                            <?php

                            $statusClass = "badge-gray";

                            if ($task["statut"] === "Terminée") {
                                $statusClass = "badge-green";
                            } elseif ($task["statut"] === "En cours") {
                                $statusClass = "badge-blue";
                            } elseif ($task["statut"] === "En attente") {
                                $statusClass = "badge-orange";
                            }

                            ?>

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
                                    title="Modifier"
                                >
                                    ✎
                                </a>

                                <!-- SUPPRIMER POST + CSRF -->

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
            class="empty-state"
            style="display:none;"
        >

            <div class="empty-icon">🔍</div>

            <div class="empty-title">
                Aucun résultat
            </div>

            <div class="empty-text">
                Aucune tâche ne correspond à votre recherche.
            </div>

        </div>

    <?php else: ?>

        <!-- AUCUNE TÂCHE -->

        <div class="empty-state">

            <div class="empty-icon">✓</div>

            <div class="empty-title">
                Aucune tâche
            </div>

            <div class="empty-text">
                Vous n'avez aucune tâche pour le moment.
            </div>

            <a
                href="task_add.php"
                class="btn btn-primary"
            >
                Créer une tâche
            </a>

        </div>

    <?php endif; ?>

</div>

<!-- =========================================================
     RECHERCHE JAVASCRIPT
========================================================= -->

<script>

const searchInput = document.getElementById("taskSearch");
const taskRows = document.querySelectorAll(".task-row");
const noSearchResult = document.getElementById("noSearchResult");

if (searchInput) {

    searchInput.addEventListener("input", function () {

        const search = this.value
            .toLowerCase()
            .trim();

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

            noSearchResult.style.display = (
                search !== "" && visibleRows === 0
            ) ? "block" : "none";
        }
    });
}

</script>

<?php

require_once __DIR__ . "/includes/footer.php";

?>