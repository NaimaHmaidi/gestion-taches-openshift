<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/mail.php";
require_once __DIR__ . "/config/task_history.php";

requireLogin();

$pageTitle = "Nouvelle tâche";
$error = "";
$users = [];

$isAdmin = isAdmin();

/* =========================================================
   SÉCURITÉ CSRF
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

function taskEscape($value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        "UTF-8"
    );
}

function validTaskDate($date): bool
{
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
   LISTE DES UTILISATEURS ACTIFS
========================================================= */

if ($isAdmin) {

    $stmt = $pdo->query("
        SELECT id, nom, email
        FROM users
        WHERE statut = 'actif'
        ORDER BY nom
    ");

    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* =========================================================
   CRÉATION D'UNE TÂCHE
========================================================= */

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    $titre = trim($_POST["titre"] ?? "");
    $description = trim($_POST["description"] ?? "");

    $date_debut = trim($_POST["date_debut"] ?? "");
    $date_fin = trim($_POST["date_fin"] ?? "");

    $statut = $_POST["statut"] ?? "En attente";
    $priorite = $_POST["priorite"] ?? "Normale";

    $allowedStatuses = [
        "En attente",
        "En cours",
        "Terminée"
    ];

    $allowedPriorities = [
        "Normale",
        "Moyenne",
        "Haute"
    ];

    /* =====================================================
       VALIDATION
    ===================================================== */

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {

        $error = "Session invalide. Rechargez la page.";

    } elseif ($titre === "") {

        $error = "Le titre est obligatoire.";

    } elseif (mb_strlen($titre, "UTF-8") > 255) {

        $error = "Le titre est trop long.";

    } elseif (!in_array($statut, $allowedStatuses, true)) {

        $error = "Statut invalide.";

    } elseif (!in_array($priorite, $allowedPriorities, true)) {

        $error = "Priorité invalide.";

    } elseif (
        ($date_debut !== "" && !validTaskDate($date_debut))
        || ($date_fin !== "" && !validTaskDate($date_fin))
    ) {

        $error = "Format de date invalide.";

    } elseif (
        $date_debut !== ""
        && $date_fin !== ""
        && $date_fin < $date_debut
    ) {

        $error = "La date de fin doit être après la date de début.";

    } else {

        try {

            $user_id = null;
            $assignedUser = null;

            /* =============================================
               RESPONSABLE
            ============================================= */

            if ($isAdmin) {

                $postedUserId = $_POST["user_id"] ?? "";

                if ($postedUserId !== "") {

                    $user_id = filter_var(
                        $postedUserId,
                        FILTER_VALIDATE_INT,
                        [
                            "options" => [
                                "min_range" => 1
                            ]
                        ]
                    );

                    if ($user_id === false) {
                        throw new InvalidArgumentException(
                            "Identifiant du responsable invalide."
                        );
                    }

                    $stmt = $pdo->prepare("
                        SELECT id, nom, email
                        FROM users
                        WHERE id = ?
                          AND statut = 'actif'
                        LIMIT 1
                    ");

                    $stmt->execute([$user_id]);

                    $assignedUser = $stmt->fetch(
                        PDO::FETCH_ASSOC
                    );

                    if (!$assignedUser) {
                        throw new InvalidArgumentException(
                            "Responsable introuvable ou compte inactif."
                        );
                    }
                }

            } else {

                $user_id = (int)$_SESSION["user_id"];
            }

            /* =============================================
               TRANSACTION POSTGRESQL
            ============================================= */

            $pdo->beginTransaction();

            /* =============================================
               ENREGISTRER LA TÂCHE
            ============================================= */

            $stmt = $pdo->prepare("
                INSERT INTO tasks (
                    titre,
                    description,
                    date_debut,
                    date_fin,
                    statut,
                    priorite,
                    user_id
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
                RETURNING id
            ");

            $stmt->execute([
                $titre,
                $description !== "" ? $description : null,
                $date_debut !== "" ? $date_debut : null,
                $date_fin !== "" ? $date_fin : null,
                $statut,
                $priorite,
                $user_id
            ]);

            $taskId = (int)$stmt->fetchColumn();

            if ($taskId <= 0) {
                throw new RuntimeException(
                    "Impossible de récupérer l'identifiant de la tâche."
                );
            }

            /* =============================================
               HISTORIQUE DE CRÉATION
            ============================================= */

            enregistrerHistorique(
                $pdo,
                $taskId,
                (int)$_SESSION["user_id"],
                "creation",
                "titre",
                null,
                $titre
            );

            /* =============================================
               VALIDER LA TRANSACTION
            ============================================= */

            $pdo->commit();

            error_log(
                "[TASK] Tâche créée et historique enregistré. ID : "
                . $taskId
            );

            /* =============================================
               NOTIFICATION AUTOMATIQUE BREVO
            ============================================= */

            if (
                $isAdmin
                && $assignedUser !== null
            ) {

                try {

                    if (!function_exists("envoyerEmailAffectation")) {
                        throw new RuntimeException(
                            "Fonction envoyerEmailAffectation() absente."
                        );
                    }

                    error_log(
                        "[TASK] Tentative notification tâche ID : "
                        . $taskId
                    );

                    $emailSent = envoyerEmailAffectation(
                        $assignedUser["nom"],
                        $assignedUser["email"],
                        $titre,
                        $description,
                        $priorite,
                        $date_fin !== "" ? $date_fin : null
                    );

                    if ($emailSent === true) {

                        error_log(
                            "[TASK] Notification acceptée par Brevo. "
                            . "Tâche ID : " . $taskId
                        );

                    } else {

                        error_log(
                            "[TASK] Échec notification. "
                            . "Tâche ID : " . $taskId
                        );
                    }

                } catch (Throwable $mailError) {

                    error_log(
                        "[TASK] Erreur email tâche "
                        . $taskId . " : "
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
                    "[TASK] Erreur création/historique : "
                    . $e->getMessage()
                );

                $error = "Erreur lors de la création de la tâche.";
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
            Nouvelle tâche
        </h1>

        <p class="page-description">
            Créer une nouvelle tâche
        </p>
    </div>

</div>

<div
    class="card form-card"
    style="margin: 0 auto 20px; width: 100%; max-width: 1800px;"
>

    <div class="card-header">

        <div>
            <div class="card-title">
                Informations de la tâche
            </div>

            <div class="card-subtitle">
                Remplissez les informations ci-dessous
            </div>
        </div>

    </div>

    <div class="form-body">

        <?php if ($error): ?>

            <div class="alert alert-error">
                <?= taskEscape($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <!-- CSRF -->

            <input
                type="hidden"
                name="csrf_token"
                value="<?= taskEscape($csrfToken) ?>"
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
                        placeholder="Ex : Installer un serveur"
                        maxlength="255"
                        value="<?= taskEscape(
                            $_POST["titre"] ?? ""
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
                        placeholder="Description de la tâche..."
                    ><?= taskEscape(
                        $_POST["description"] ?? ""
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
                        value="<?= taskEscape(
                            $_POST["date_debut"] ?? ""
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
                        value="<?= taskEscape(
                            $_POST["date_fin"] ?? ""
                        ) ?>"
                    >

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
                            $_POST["statut"] ?? "En attente";

                        foreach (
                            ["En attente", "En cours", "Terminée"]
                            as $statusOption
                        ):
                        ?>

                            <option
                                value="<?= taskEscape($statusOption) ?>"
                                <?= $selectedStatus === $statusOption
                                    ? "selected"
                                    : "" ?>
                            >
                                <?= taskEscape($statusOption) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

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
                            $_POST["priorite"] ?? "Normale";

                        foreach (
                            ["Normale", "Moyenne", "Haute"]
                            as $priorityOption
                        ):
                        ?>

                            <option
                                value="<?= taskEscape($priorityOption) ?>"
                                <?= $selectedPriority === $priorityOption
                                    ? "selected"
                                    : "" ?>
                            >
                                <?= taskEscape($priorityOption) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- RESPONSABLE -->

                <?php if ($isAdmin): ?>

                    <div class="form-group full">

                        <label class="form-label" for="user_id">
                            Responsable
                        </label>

                        <select
                            id="user_id"
                            name="user_id"
                            class="form-control"
                        >

                            <option value="">
                                -- Non assigné --
                            </option>

                            <?php foreach ($users as $user): ?>

                                <option
                                    value="<?= (int)$user["id"] ?>"
                                    <?= (string)($_POST["user_id"] ?? "")
                                        === (string)$user["id"]
                                        ? "selected"
                                        : "" ?>
                                >

                                    <?= taskEscape($user["nom"]) ?>

                                    -

                                    <?= taskEscape($user["email"]) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

                        <small>
                            Une notification par email sera envoyée
                            au responsable sélectionné.
                        </small>

                    </div>

                <?php endif; ?>

            </div>

            <!-- ACTIONS -->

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
                    ✓ Créer la tâche
                </button>

            </div>

        </form>

    </div>

</div>

<?php

require __DIR__ . "/includes/footer.php";

?>