<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/mail.php";
require_once __DIR__ . "/config/task_history.php";

requireLogin();

if (!isAdmin()) {
    http_response_code(403);
    exit("Accès interdit. Réservé à l'administrateur.");
}

$pageTitle = "Nouvelle tâche";
$error = "";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION["csrf_token"];

function taskEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function validTaskDate($date): bool
{
    if (!is_string($date)) {
        return false;
    }

    $d = DateTimeImmutable::createFromFormat("!Y-m-d", $date);

    return $d !== false && $d->format("Y-m-d") === $date;
}

$stmt = $pdo->query("
    SELECT id, nom, email
    FROM users
    WHERE statut = 'actif'
    ORDER BY nom
");

$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $submittedToken = $_POST["csrf_token"] ?? "";

    $titre = trim($_POST["titre"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $date_debut = trim($_POST["date_debut"] ?? "");
    $date_fin = trim($_POST["date_fin"] ?? "");
    $statut = $_POST["statut"] ?? "En attente";
    $priorite = $_POST["priorite"] ?? "Normale";

    $allowedStatuses = ["En attente", "En cours", "Terminée"];
    $allowedPriorities = ["Normale", "Moyenne", "Haute"];

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        $error = "Session invalide.";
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
        $error = "Date invalide.";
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

            $postedUserId = $_POST["user_id"] ?? "";

            if ($postedUserId !== "") {

                $user_id = filter_var(
                    $postedUserId,
                    FILTER_VALIDATE_INT,
                    ["options" => ["min_range" => 1]]
                );

                if ($user_id === false) {
                    throw new InvalidArgumentException(
                        "Responsable invalide."
                    );
                }

                $stmt = $pdo->prepare("
                    SELECT id, nom, email
                    FROM users
                    WHERE id = ?
                    AND statut = 'actif'
                ");

                $stmt->execute([$user_id]);
                $assignedUser = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$assignedUser) {
                    throw new InvalidArgumentException(
                        "Responsable introuvable ou inactif."
                    );
                }
            }

            $pdo->beginTransaction();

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
                throw new RuntimeException("Création impossible.");
            }

            enregistrerHistorique(
                $pdo,
                $taskId,
                (int)$_SESSION["user_id"],
                "creation",
                "titre",
                null,
                $titre
            );

            $pdo->commit();

            if ($assignedUser !== null) {

                try {

                    $emailSent = envoyerEmailAffectation(
                        $assignedUser["nom"],
                        $assignedUser["email"],
                        $titre,
                        $description,
                        $priorite,
                        $date_fin !== "" ? $date_fin : null
                    );

                    error_log(
                        $emailSent === true
                        ? "[TASK] Notification acceptée par Brevo."
                        : "[TASK] Échec notification."
                    );

                } catch (Throwable $e) {
                    error_log("[TASK] Email : " . $e->getMessage());
                }
            }

            header("Location: tasks.php");
            exit;

        } catch (Throwable $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log("[TASK] Création : " . $e->getMessage());

            $error = $e instanceof InvalidArgumentException
                ? $e->getMessage()
                : "Impossible de créer la tâche.";
        }
    }
}

require __DIR__ . "/includes/header.php";

?>

<div class="page-header">
    <div>
        <h1 class="page-title">Nouvelle tâche</h1>
        <p class="page-description">
            Créer et assigner une nouvelle tâche
        </p>
    </div>
</div>

<div class="card form-card"
     style="margin:0 auto 20px;width:100%;max-width:1800px;">

    <div class="card-header">
        <div>
            <div class="card-title">Informations de la tâche</div>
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

            <input
                type="hidden"
                name="csrf_token"
                value="<?= taskEscape($csrfToken) ?>"
            >

            <div class="form-grid">

                <div class="form-group full">
                    <label class="form-label" for="titre">Titre *</label>

                    <input
                        type="text"
                        id="titre"
                        name="titre"
                        class="form-control"
                        maxlength="255"
                        value="<?= taskEscape($_POST["titre"] ?? "") ?>"
                        required
                    >
                </div>

                <div class="form-group full">
                    <label class="form-label" for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                    ><?= taskEscape($_POST["description"] ?? "") ?></textarea>
                </div>

                <div class="form-group">
                    <label class="form-label" for="date_debut">
                        Date de début
                    </label>

                    <input
                        type="date"
                        id="date_debut"
                        name="date_debut"
                        class="form-control"
                        value="<?= taskEscape($_POST["date_debut"] ?? "") ?>"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="date_fin">
                        Date de fin
                    </label>

                    <input
                        type="date"
                        id="date_fin"
                        name="date_fin"
                        class="form-control"
                        value="<?= taskEscape($_POST["date_fin"] ?? "") ?>"
                    >
                </div>

                <div class="form-group">
                    <label class="form-label" for="statut">Statut</label>

                    <select name="statut" id="statut" class="form-control">

                        <?php foreach (
                            ["En attente", "En cours", "Terminée"]
                            as $option
                        ): ?>

                            <option
                                value="<?= taskEscape($option) ?>"
                                <?= ($_POST["statut"] ?? "En attente") === $option
                                    ? "selected" : "" ?>
                            >
                                <?= taskEscape($option) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label" for="priorite">
                        Priorité
                    </label>

                    <select
                        name="priorite"
                        id="priorite"
                        class="form-control"
                    >

                        <?php foreach (
                            ["Normale", "Moyenne", "Haute"]
                            as $option
                        ): ?>

                            <option
                                value="<?= taskEscape($option) ?>"
                                <?= ($_POST["priorite"] ?? "Normale") === $option
                                    ? "selected" : "" ?>
                            >
                                <?= taskEscape($option) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group full">
                    <label class="form-label" for="user_id">
                        Responsable
                    </label>

                    <select
                        name="user_id"
                        id="user_id"
                        class="form-control"
                    >

                        <option value="">-- Non assigné --</option>

                        <?php foreach ($users as $user): ?>

                            <option
                                value="<?= (int)$user["id"] ?>"
                                <?= (string)($_POST["user_id"] ?? "")
                                    === (string)$user["id"]
                                    ? "selected" : "" ?>
                            >
                                <?= taskEscape($user["nom"]) ?>
                                -
                                <?= taskEscape($user["email"]) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>

            </div>

            <div class="form-actions">
                <a href="tasks.php" class="btn btn-secondary">
                    Annuler
                </a>

                <button type="submit" class="btn btn-primary">
                    ✓ Créer la tâche
                </button>
            </div>

        </form>
    </div>
</div>

<?php require __DIR__ . "/includes/footer.php"; ?>