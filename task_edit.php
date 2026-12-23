<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/mail.php";
require_once __DIR__ . "/config/task_history.php";

requireLogin();

$isAdmin = isAdmin();
$userId = (int)$_SESSION["user_id"];

$pageTitle = "Modifier la tâche";
$error = "";

/* =========================================================
   SESSION ET PROTECTION CSRF
========================================================= */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

/* =========================================================
   FONCTIONS UTILITAIRES
========================================================= */

function taskEditEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function taskEditValidDate($date): bool
{
    if ($date === "") {
        return true;
    }

    if (!is_string($date)) {
        return false;
    }

    $d = DateTimeImmutable::createFromFormat(
        "!Y-m-d",
        $date
    );

    return $d !== false
        && $d->format("Y-m-d") === $date;
}

/* =========================================================
   IDENTIFIANT DE LA TÂCHE
========================================================= */

$taskId = filter_input(
    INPUT_GET,
    "id",
    FILTER_VALIDATE_INT,
    [
        "options" => ["min_range" => 1]
    ]
);

if (!$taskId) {
    header("Location: dashboard.php");
    exit;
}

/* =========================================================
   RÉCUPÉRATION DE LA TÂCHE
========================================================= */

if ($isAdmin) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM tasks
        WHERE id = ?
    ");

    $stmt->execute([$taskId]);

} else {

    $stmt = $pdo->prepare("
        SELECT *
        FROM tasks
        WHERE id = ?
          AND user_id = ?
    ");

    $stmt->execute([
        $taskId,
        $userId
    ]);
}

$task = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$task) {
    http_response_code(404);
    exit("Tâche introuvable ou accès interdit.");
}

/* =========================================================
   LISTE DES UTILISATEURS ACTIFS
========================================================= */

$users = [];

if ($isAdmin) {

    $stmtUsers = $pdo->query("
        SELECT id, nom, email, role
        FROM users
        WHERE statut = 'actif'
        ORDER BY nom ASC
    ");

    $users = $stmtUsers->fetchAll(PDO::FETCH_ASSOC);
}

/* =========================================================
   MODIFICATION DE LA TÂCHE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    $titre = trim($_POST["titre"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $dateDebut = trim($_POST["date_debut"] ?? "");
    $dateFin = trim($_POST["date_fin"] ?? "");
    $priorite = $_POST["priorite"] ?? "Normale";
    $statut = $_POST["statut"] ?? "En attente";

    $allowedPriorities = ["Normale", "Moyenne", "Haute"];
    $allowedStatuses = ["En attente", "En cours", "Terminée"];

    /* =====================================================
       VALIDATION
    ===================================================== */

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {

        $error = "Session invalide. Rechargez la page.";

    } elseif ($titre === "") {

        $error = "Le titre de la tâche est obligatoire.";

    } elseif (mb_strlen($titre, "UTF-8") > 255) {

        $error = "Le titre est trop long.";

    } elseif (!in_array($priorite, $allowedPriorities, true)) {

        $error = "Priorité invalide.";

    } elseif (!in_array($statut, $allowedStatuses, true)) {

        $error = "Statut invalide.";

    } elseif (
        !taskEditValidDate($dateDebut)
        || !taskEditValidDate($dateFin)
    ) {

        $error = "Format de date invalide.";

    } elseif (
        $dateDebut !== ""
        && $dateFin !== ""
        && $dateFin < $dateDebut
    ) {

        $error = "La date de fin doit être après la date de début.";

    } else {

        try {

            /* =============================================
               DÉMARRER TRANSACTION
            ============================================= */

            $pdo->beginTransaction();

            /* =============================================
               RELIRE LA TÂCHE AVEC VERROUILLAGE
            ============================================= */

            if ($isAdmin) {

                $stmtCurrent = $pdo->prepare("
                    SELECT *
                    FROM tasks
                    WHERE id = ?
                    FOR UPDATE
                ");

                $stmtCurrent->execute([$taskId]);

            } else {

                $stmtCurrent = $pdo->prepare("
                    SELECT *
                    FROM tasks
                    WHERE id = ?
                      AND user_id = ?
                    FOR UPDATE
                ");

                $stmtCurrent->execute([
                    $taskId,
                    $userId
                ]);
            }

            $currentTask = $stmtCurrent->fetch(PDO::FETCH_ASSOC);

            if (!$currentTask) {
                throw new RuntimeException(
                    "Tâche introuvable ou accès refusé."
                );
            }

            $oldAssignedUserId = $currentTask["user_id"] !== null
                ? (int)$currentTask["user_id"]
                : null;

            /* =============================================
               DÉTERMINER LE RESPONSABLE
            ============================================= */

            $assignedUserId = $oldAssignedUserId;
            $recipient = null;

            if ($isAdmin) {

                $postedUserId = $_POST["user_id"] ?? "";

                if (
                    !is_string($postedUserId)
                    || $postedUserId === ""
                ) {
                    throw new InvalidArgumentException(
                        "Veuillez sélectionner un utilisateur."
                    );
                }

                $assignedUserId = filter_var(
                    $postedUserId,
                    FILTER_VALIDATE_INT,
                    [
                        "options" => ["min_range" => 1]
                    ]
                );

                if ($assignedUserId === false) {
                    throw new InvalidArgumentException(
                        "Responsable invalide."
                    );
                }

                $stmtUser = $pdo->prepare("
                    SELECT id, nom, email
                    FROM users
                    WHERE id = ?
                      AND statut = 'actif'
                ");

                $stmtUser->execute([$assignedUserId]);
                $recipient = $stmtUser->fetch(PDO::FETCH_ASSOC);

                if (!$recipient) {
                    throw new InvalidArgumentException(
                        "Utilisateur introuvable ou inactif."
                    );
                }
            }

            /* =============================================
               PRÉPARER LES NOUVELLES VALEURS
            ============================================= */

            $newValues = [
                "titre" => $titre,
                "description" => $description !== ""
                    ? $description
                    : null,
                "date_debut" => $dateDebut !== ""
                    ? $dateDebut
                    : null,
                "date_fin" => $dateFin !== ""
                    ? $dateFin
                    : null,
                "priorite" => $priorite,
                "statut" => $statut,
                "user_id" => $assignedUserId
            ];

            /* =============================================
               MISE À JOUR POSTGRESQL
            ============================================= */

            $stmtUpdate = $pdo->prepare("
                UPDATE tasks
                SET
                    titre = ?,
                    description = ?,
                    date_debut = ?,
                    date_fin = ?,
                    priorite = ?,
                    statut = ?,
                    user_id = ?
                WHERE id = ?
            ");

            $stmtUpdate->execute([
                $newValues["titre"],
                $newValues["description"],
                $newValues["date_debut"],
                $newValues["date_fin"],
                $newValues["priorite"],
                $newValues["statut"],
                $newValues["user_id"],
                $taskId
            ]);

            /* =============================================
               HISTORIQUE DES MODIFICATIONS
            ============================================= */

            $historyCount = 0;

            foreach ($newValues as $field => $newValue) {

                $oldValue = $currentTask[$field] ?? null;

                // Normaliser pour comparer.
                $oldNormalized = $oldValue === null
                    ? null
                    : (string)$oldValue;

                $newNormalized = $newValue === null
                    ? null
                    : (string)$newValue;

                if ($oldNormalized !== $newNormalized) {

                    enregistrerHistorique(
                        $pdo,
                        $taskId,
                        $userId,
                        "modification",
                        $field,
                        $oldNormalized,
                        $newNormalized
                    );

                    $historyCount++;
                }
            }

            /* =============================================
               VALIDER TRANSACTION
            ============================================= */

            $pdo->commit();

            error_log(
                "[TASK] Modification tâche ID : "
                . $taskId
                . " | Historique : "
                . $historyCount
                . " changement(s)."
            );

            /* =============================================
               NOTIFICATION DE RÉAFFECTATION
            ============================================= */

            $assignmentChanged = (
                $isAdmin
                && $recipient !== null
                && $oldAssignedUserId !== (int)$assignedUserId
            );

            if ($assignmentChanged) {

                try {

                    if (!function_exists("envoyerEmailAffectation")) {
                        throw new RuntimeException(
                            "Fonction envoyerEmailAffectation absente."
                        );
                    }

                    error_log(
                        "[TASK] Réaffectation tâche ID : "
                        . $taskId
                    );

                    $emailSent = envoyerEmailAffectation(
                        $recipient["nom"],
                        $recipient["email"],
                        $titre,
                        $description,
                        $priorite,
                        $dateFin !== "" ? $dateFin : null
                    );

                    if ($emailSent === true) {

                        error_log(
                            "[TASK] Notification de réaffectation acceptée."
                        );

                    } else {

                        error_log(
                            "[TASK] Échec notification de réaffectation."
                        );
                    }

                } catch (Throwable $mailError) {

                    error_log(
                        "[TASK] Erreur notification : "
                        . $mailError->getMessage()
                    );
                }
            }

            /* =============================================
               REDIRECTION
            ============================================= */

            header("Location: dashboard.php");
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            if ($e instanceof InvalidArgumentException) {

                $error = $e->getMessage();

            } else {

                error_log(
                    "[TASK] Erreur modification/historique : "
                    . $e->getMessage()
                );

                $error = "Impossible de modifier la tâche.";
            }
        }
    }
}

/* =========================================================
   HEADER
========================================================= */

require __DIR__ . "/includes/header.php";

?>

<div class="page-header">

    <div>
        <h1 class="page-title">
            Modifier la tâche
        </h1>

        <p class="page-description">
            Modifier les informations et l'utilisateur assigné
        </p>
    </div>

    <a href="dashboard.php" class="btn btn-secondary">
        ← Retour
    </a>

</div>

<?php if ($error): ?>

    <div class="alert alert-error">
        <?= taskEditEscape($error) ?>
    </div>

<?php endif; ?>

<div
    class="card form-card"
    style="margin: 0 auto 20px; width: 100%; max-width: 1800px;"
>

    <div class="card-header">

        <div>

            <div class="card-title">
                <?= taskEditEscape($task["titre"]) ?>
            </div>

            <div class="card-subtitle">
                Modification de la tâche
            </div>

        </div>

    </div>

    <div class="form-body">

        <form method="POST">

            <!-- CSRF -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= taskEditEscape($csrfToken) ?>"
            >

            <div class="form-grid">

                <!-- TITRE -->

                <div class="form-group full">

                    <label class="form-label" for="titre">
                        Titre *
                    </label>

                    <input
                        type="text"
                        id="titre"
                        name="titre"
                        class="form-control"
                        maxlength="255"
                        value="<?= taskEditEscape(
                            $_POST["titre"] ?? $task["titre"]
                        ) ?>"
                        required
                    >

                </div>

                <!-- DESCRIPTION -->

                <div class="form-group full">

                    <label class="form-label" for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                    ><?= taskEditEscape(
                        $_POST["description"]
                        ?? $task["description"]
                        ?? ""
                    ) ?></textarea>

                </div>

                <!-- DATE DÉBUT -->

                <div class="form-group">

                    <label class="form-label" for="date_debut">
                        Date de début
                    </label>

                    <input
                        type="date"
                        id="date_debut"
                        name="date_debut"
                        class="form-control"
                        value="<?= taskEditEscape(
                            $_POST["date_debut"]
                            ?? $task["date_debut"]
                            ?? ""
                        ) ?>"
                    >

                </div>

                <!-- DATE FIN -->

                <div class="form-group">

                    <label class="form-label" for="date_fin">
                        Date de fin
                    </label>

                    <input
                        type="date"
                        id="date_fin"
                        name="date_fin"
                        class="form-control"
                        value="<?= taskEditEscape(
                            $_POST["date_fin"]
                            ?? $task["date_fin"]
                            ?? ""
                        ) ?>"
                    >

                </div>

                <!-- PRIORITÉ -->

                <div class="form-group">

                    <label class="form-label" for="priorite">
                        Priorité
                    </label>

                    <select
                        id="priorite"
                        name="priorite"
                        class="form-control"
                    >

                        <?php
                        $selectedPriority =
                            $_POST["priorite"]
                            ?? $task["priorite"];

                        foreach (
                            ["Normale", "Moyenne", "Haute"]
                            as $priorityOption
                        ):
                        ?>

                            <option
                                value="<?= taskEditEscape($priorityOption) ?>"
                                <?= $selectedPriority === $priorityOption
                                    ? "selected"
                                    : "" ?>
                            >
                                <?= taskEditEscape($priorityOption) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- STATUT -->

                <div class="form-group">

                    <label class="form-label" for="statut">
                        Statut
                    </label>

                    <select
                        id="statut"
                        name="statut"
                        class="form-control"
                    >

                        <?php
                        $selectedStatus =
                            $_POST["statut"]
                            ?? $task["statut"];

                        foreach (
                            ["En attente", "En cours", "Terminée"]
                            as $statusOption
                        ):
                        ?>

                            <option
                                value="<?= taskEditEscape($statusOption) ?>"
                                <?= $selectedStatus === $statusOption
                                    ? "selected"
                                    : "" ?>
                            >
                                <?= taskEditEscape($statusOption) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- ASSIGNATION ADMIN UNIQUEMENT -->

                <?php if ($isAdmin): ?>

                    <div class="form-group full">

                        <label class="form-label" for="user_id">
                            Assigner à
                        </label>

                        <select
                            id="user_id"
                            name="user_id"
                            class="form-control"
                            required
                        >

                            <?php
                            $selectedUserId =
                                $_POST["user_id"]
                                ?? $task["user_id"];
                            ?>

                            <?php foreach ($users as $user): ?>

                                <option
                                    value="<?= (int)$user["id"] ?>"
                                    <?= (string)$selectedUserId
                                        === (string)$user["id"]
                                        ? "selected"
                                        : "" ?>
                                >

                                    <?= taskEditEscape($user["nom"]) ?>

                                    -

                                    <?= taskEditEscape($user["email"]) ?>

                                    <?php if ($user["role"] === "admin"): ?>
                                        (Administrateur)
                                    <?php endif; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                <?php else: ?>

                    <div class="form-group full">

                        <label class="form-label">
                            Responsable
                        </label>

                        <p>
                            Vous ne pouvez pas modifier
                            le responsable de cette tâche.
                        </p>

                    </div>

                <?php endif; ?>

            </div>

            <div class="form-actions">

                <a
                    href="dashboard.php"
                    class="btn btn-secondary"
                >
                    Annuler
                </a>

                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    ✓ Enregistrer les modifications
                </button>

            </div>

        </form>

    </div>

</div>

<?php

require __DIR__ . "/includes/footer.php";

?>