<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit("Accès interdit.");
}

$pageTitle = "Historique des tâches";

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
        t.titre AS titre_tache
    FROM task_history h
    LEFT JOIN users u ON u.id = h.user_id
    LEFT JOIN tasks t ON t.id = h.task_id
    ORDER BY h.created_at DESC, h.id DESC
    LIMIT 200
");

$history = $stmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . "/includes/header.php";

?>

<div class="page-header">
    <div>
        <h1 class="page-title">
            Historique des tâches
        </h1>
        <p class="page-description">
            Suivi des actions effectuées sur les tâches
        </p>
    </div>
</div>

<div class="card">

    <div class="card-header">
        <div class="card-title">
            Journal des activités
        </div>
    </div>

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
                $taskTitle = $item["titre_tache"];

                if (
                    empty($taskTitle)
                    && $item["action"] === "suppression"
                ) {
                    $taskTitle = $item["old_value"];
                }

                if (empty($taskTitle)) {
                    $taskTitle = "Tâche #" . $item["task_id"];
                }
                ?>

                <tr>

                    <td>
                        <?= htmlspecialchars(
                            $item["created_at"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item["utilisateur"] ?? "Utilisateur supprimé",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $taskTitle,
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item["action"],
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item["field_name"] ?? "-",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item["old_value"] ?? "-",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                    <td>
                        <?= htmlspecialchars(
                            $item["new_value"] ?? "-",
                            ENT_QUOTES,
                            "UTF-8"
                        ) ?>
                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (empty($history)): ?>
                <tr>
                    <td colspan="7" style="text-align:center;padding:30px;">
                        Aucun historique disponible.
                    </td>
                </tr>
            <?php endif; ?>

            </tbody>

        </table>

    </div>

</div>

<?php require __DIR__ . "/includes/footer.php"; ?>