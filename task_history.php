<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit("Accès interdit.");
}

$pageTitle = "Historique des tâches";

/* =========================================================
   FONCTIONS
========================================================= */

function historyEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function historyDate($value): string
{
    if (empty($value)) {
        return "-";
    }

    try {
        $date = new DateTimeImmutable($value);

        return $date
            ->setTimezone(new DateTimeZone("Africa/Tunis"))
            ->format("d/m/Y à H:i");

    } catch (Exception $e) {
        return "-";
    }
}

/* =========================================================
   RÉCUPÉRATION HISTORIQUE
========================================================= */

$stmt = $pdo->query("
    SELECT
        h.id,
        h.task_id,
        h.action,
        h.field_name,
        h.old_value,
        h.new_value,
        h.created_at,

        u.nom AS utilisateur,
        t.titre AS titre_tache,

        old_user.nom AS ancien_responsable,
        new_user.nom AS nouveau_responsable

    FROM task_history h

    LEFT JOIN users u
        ON u.id = h.user_id

    LEFT JOIN tasks t
        ON t.id = h.task_id

    LEFT JOIN users old_user
        ON h.field_name = 'user_id'
        AND h.old_value ~ '^[0-9]+$'
        AND old_user.id = CASE
            WHEN h.old_value ~ '^[0-9]+$'
            THEN h.old_value::integer
            ELSE NULL
        END

    LEFT JOIN users new_user
        ON h.field_name = 'user_id'
        AND h.new_value ~ '^[0-9]+$'
        AND new_user.id = CASE
            WHEN h.new_value ~ '^[0-9]+$'
            THEN h.new_value::integer
            ELSE NULL
        END

    ORDER BY h.created_at DESC, h.id DESC
    LIMIT 200
");

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================================================
   LABELS
========================================================= */

$actionLabels = [
    "creation" => "Création",
    "modification" => "Modification",
    "suppression" => "Suppression"
];

$fieldLabels = [
    "titre" => "Titre",
    "description" => "Description",
    "date_debut" => "Date de début",
    "date_fin" => "Date de fin",
    "priorite" => "Priorité",
    "statut" => "Statut",
    "user_id" => "Responsable"
];

/* =========================================================
   HEADER
========================================================= */

require __DIR__ . "/includes/header.php";

?>

<div class="page-header">

    <div>
        <h1 class="page-title">Historique des tâches</h1>
        <p class="page-description">
            Suivi des créations, modifications et suppressions.
        </p>
    </div>

    <a href="tasks.php" class="btn btn-secondary">
        ← Liste des tâches
    </a>

</div>

<!-- RECHERCHE -->

<div class="search-box" style="margin-bottom:25px;">

    <input
        type="text"
        id="historySearch"
        class="search-input"
        placeholder="Rechercher une tâche, un utilisateur, une action..."
        autocomplete="off"
        style="
            width:100%;
            padding:15px;
            border:1px solid #dbe1e8;
            border-radius:10px;
        "
    >

</div>

<div class="card">

    <div class="card-header">
        <div>
            <h2 class="card-title">Journal des activités</h2>
            <p class="card-subtitle">
                200 dernières actions enregistrées
            </p>
        </div>

        <span class="badge badge-blue">
            <?= count($history) ?> événement(s)
        </span>
    </div>

    <?php if (!empty($history)): ?>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Utilisateur</th>
                        <th>Tâche</th>
                        <th>Action</th>
                        <th>Champ</th>
                        <th>Ancienne valeur</th>
                        <th>Nouvelle valeur</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($history as $item): ?>

                    <?php

                    $action = $item["action"];
                    $field = $item["field_name"] ?? "";

                    $actionLabel =
                        $actionLabels[$action] ?? $action;

                    $fieldLabel =
                        $fieldLabels[$field] ?? $field;

                    $badgeClass = "badge-blue";

                    if ($action === "creation") {
                        $badgeClass = "badge-green";
                    } elseif ($action === "suppression") {
                        $badgeClass = "badge-red";
                    }

                    // Titre de la tâche
                    $taskTitle = $item["titre_tache"];

                    if (
                        empty($taskTitle)
                        && $action === "suppression"
                    ) {
                        $taskTitle = $item["old_value"];
                    }

                    if (empty($taskTitle)) {
                        $taskTitle = "Tâche #" . $item["task_id"];
                    }

                    // Valeurs anciennes et nouvelles
                    $oldValue = $item["old_value"] ?? "-";
                    $newValue = $item["new_value"] ?? "-";

                    if ($field === "user_id") {

                        $oldValue =
                            $item["ancien_responsable"]
                            ?? (
                                $item["old_value"] !== null
                                    ? "Utilisateur #" . $item["old_value"]
                                    : "Non assigné"
                            );

                        $newValue =
                            $item["nouveau_responsable"]
                            ?? (
                                $item["new_value"] !== null
                                    ? "Utilisateur #" . $item["new_value"]
                                    : "Non assigné"
                            );
                    }

                    ?>

                    <tr class="history-row">

                        <td>
                            <?= historyEscape(
                                historyDate($item["created_at"])
                            ) ?>
                        </td>

                        <td>
                            <strong>
                                <?= historyEscape(
                                    $item["utilisateur"]
                                    ?? "Utilisateur supprimé"
                                ) ?>
                            </strong>
                        </td>

                        <td>
                            <div class="task-name">
                                <?= historyEscape($taskTitle) ?>
                            </div>
                        </td>

                        <td>
                            <span class="badge <?= $badgeClass ?>">
                                <?= historyEscape($actionLabel) ?>
                            </span>
                        </td>

                        <td>
                            <?= historyEscape($fieldLabel ?: "-") ?>
                        </td>

                        <td>
                            <?= historyEscape($oldValue) ?>
                        </td>

                        <td>
                            <?= historyEscape($newValue) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                </tbody>

            </table>

        </div>

        <div
            id="noHistoryResult"
            class="empty-state"
            style="display:none;padding:30px;"
        >
            Aucun résultat pour cette recherche.
        </div>

    <?php else: ?>

        <div class="empty-state">
            <div class="empty-icon">📜</div>
            <div class="empty-title">Aucun historique</div>
            <div class="empty-text">
                Les modifications apparaîtront ici.
            </div>
        </div>

    <?php endif; ?>

</div>

<script>

const historySearch = document.getElementById("historySearch");
const historyRows = document.querySelectorAll(".history-row");
const noHistoryResult = document.getElementById("noHistoryResult");

if (historySearch) {

    historySearch.addEventListener("input", function () {

        const search = this.value.toLowerCase().trim();
        let visible = 0;

        historyRows.forEach(function (row) {

            const text = row.textContent.toLowerCase();

            if (text.includes(search)) {
                row.style.display = "";
                visible++;
            } else {
                row.style.display = "none";
            }
        });

        if (noHistoryResult) {
            noHistoryResult.style.display =
                (search !== "" && visible === 0)
                ? "block"
                : "none";
        }
    });
}

</script>

<?php require __DIR__ . "/includes/footer.php"; ?>