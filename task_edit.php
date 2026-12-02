<?php

require_once "config/database.php";
require_once "config/auth.php";

requireLogin();

$userId = $_SESSION["user_id"];
$role   = $_SESSION["role"] ?? "user";

$taskId = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);

if (!$taskId) {
    header("Location: dashboard.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| RÉCUPÉRER LA TÂCHE
|--------------------------------------------------------------------------
*/

if (isAdmin()) {

    $stmt = $pdo->prepare("
        SELECT *
        FROM tasks
        WHERE id = ?
    ");

    $stmt->execute([$taskId]);

} else {

    // User normal ne peut modifier/réassigner
    // qu'une tâche qui lui appartient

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

$task = $stmt->fetch();

if (!$task) {

    header("Location: dashboard.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| LISTE DES UTILISATEURS
|--------------------------------------------------------------------------
*/

$stmtUsers = $pdo->query("
    SELECT id, nom, email, role
    FROM users
    ORDER BY nom ASC
");

$users = $stmtUsers->fetchAll();


$error = "";
$success = "";


/*
|--------------------------------------------------------------------------
| MODIFICATION
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $titre       = trim($_POST["titre"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $dateDebut   = $_POST["date_debut"] ?? null;
    $dateFin     = $_POST["date_fin"] ?? null;
    $priorite    = $_POST["priorite"] ?? "Normale";
    $statut      = $_POST["statut"] ?? "En attente";
    $assignedUserId = filter_input(
        INPUT_POST,
        "user_id",
        FILTER_VALIDATE_INT
    );


    /*
    |--------------------------------------------------------------------------
    | VALIDATION
    |--------------------------------------------------------------------------
    */

    if ($titre === "") {

        $error = "Le titre de la tâche est obligatoire.";

    } elseif (
        !in_array(
            $priorite,
            ["Normale", "Moyenne", "Haute"],
            true
        )
    ) {

        $error = "Priorité invalide.";

    } elseif (
        !in_array(
            $statut,
            ["En attente", "En cours", "Terminée"],
            true
        )
    ) {

        $error = "Statut invalide.";

    } elseif (!$assignedUserId) {

        $error = "Veuillez sélectionner un utilisateur.";

    } else {

        /*
        |--------------------------------------------------------------------------
        | VÉRIFIER QUE L'UTILISATEUR EXISTE
        |--------------------------------------------------------------------------
        */

        $stmtCheckUser = $pdo->prepare("
            SELECT id
            FROM users
            WHERE id = ?
        ");

        $stmtCheckUser->execute([
            $assignedUserId
        ]);

        $targetUser = $stmtCheckUser->fetch();


        if (!$targetUser) {

            $error = "Utilisateur sélectionné invalide.";

        } else {

            /*
            |--------------------------------------------------------------------------
            | UPDATE
            |--------------------------------------------------------------------------
            */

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
                $titre,
                $description !== "" ? $description : null,
                $dateDebut !== "" ? $dateDebut : null,
                $dateFin !== "" ? $dateFin : null,
                $priorite,
                $statut,
                $assignedUserId,
                $taskId
            ]);

            header("Location: dashboard.php");
            exit;
        }
    }
}


/*
|--------------------------------------------------------------------------
| PAGE
|--------------------------------------------------------------------------
*/

$pageTitle = "Modifier la tâche";

require "includes/header.php";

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


    <a
        href="dashboard.php"
        class="btn btn-secondary"
    >
        ← Retour
    </a>

</div>


<?php if ($error): ?>

    <div class="alert alert-error">
        <?= htmlspecialchars($error) ?>
    </div>

<?php endif; ?>


<div
    class="card form-card"
    style="margin: 0 auto 20px; width: 100%; max-width: 1800px;"
>


    <div class="card-header">

        <div>

            <div class="card-title">
                <?= htmlspecialchars($task["titre"]) ?>
            </div>

            <div class="card-subtitle">
                Modification de la tâche
            </div>

        </div>

    </div>


    <div class="form-body">


        <form method="POST">


            <div class="form-grid">


                <!-- TITRE -->

                <div class="form-group full">

                    <label
                        class="form-label"
                        for="titre"
                    >
                        Titre *
                    </label>

                    <input
                        type="text"
                        id="titre"
                        name="titre"
                        class="form-control"
                        value="<?= htmlspecialchars($task["titre"]) ?>"
                        required
                    >

                </div>


                <!-- DESCRIPTION -->

                <div class="form-group full">

                    <label
                        class="form-label"
                        for="description"
                    >
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        class="form-control"
                    ><?= htmlspecialchars($task["description"] ?? "") ?></textarea>

                </div>


                <!-- DATE DÉBUT -->

                <div class="form-group">

                    <label
                        class="form-label"
                        for="date_debut"
                    >
                        Date de début
                    </label>

                    <input
                        type="date"
                        id="date_debut"
                        name="date_debut"
                        class="form-control"
                        value="<?= htmlspecialchars($task["date_debut"] ?? "") ?>"
                    >

                </div>


                <!-- DATE FIN -->

                <div class="form-group">

                    <label
                        class="form-label"
                        for="date_fin"
                    >
                        Date de fin
                    </label>

                    <input
                        type="date"
                        id="date_fin"
                        name="date_fin"
                        class="form-control"
                        value="<?= htmlspecialchars($task["date_fin"] ?? "") ?>"
                    >

                </div>


                <!-- PRIORITÉ -->

                <div class="form-group">

                    <label
                        class="form-label"
                        for="priorite"
                    >
                        Priorité
                    </label>

                    <select
                        id="priorite"
                        name="priorite"
                        class="form-control"
                    >

                        <option
                            value="Normale"
                            <?= $task["priorite"] === "Normale" ? "selected" : "" ?>
                        >
                            Normale
                        </option>

                        <option
                            value="Moyenne"
                            <?= $task["priorite"] === "Moyenne" ? "selected" : "" ?>
                        >
                            Moyenne
                        </option>

                        <option
                            value="Haute"
                            <?= $task["priorite"] === "Haute" ? "selected" : "" ?>
                        >
                            Haute
                        </option>

                    </select>

                </div>


                <!-- STATUT -->

                <div class="form-group">

                    <label
                        class="form-label"
                        for="statut"
                    >
                        Statut
                    </label>

                    <select
                        id="statut"
                        name="statut"
                        class="form-control"
                    >

                        <option
                            value="En attente"
                            <?= $task["statut"] === "En attente" ? "selected" : "" ?>
                        >
                            En attente
                        </option>

                        <option
                            value="En cours"
                            <?= $task["statut"] === "En cours" ? "selected" : "" ?>
                        >
                            En cours
                        </option>

                        <option
                            value="Terminée"
                            <?= $task["statut"] === "Terminée" ? "selected" : "" ?>
                        >
                            Terminée
                        </option>

                    </select>

                </div>


                <!-- ASSIGNATION -->

                <div class="form-group full">

                    <label
                        class="form-label"
                        for="user_id"
                    >
                        Assigner à
                    </label>

                    <select
                        id="user_id"
                        name="user_id"
                        class="form-control"
                        required
                    >

                        <?php foreach ($users as $user): ?>

                            <option
                                value="<?= $user["id"] ?>"
                                <?= (int)$task["user_id"] === (int)$user["id"]
                                    ? "selected"
                                    : ""
                                ?>
                            >

                                <?= htmlspecialchars($user["nom"]) ?>

                                -
                                <?= htmlspecialchars($user["email"]) ?>

                                <?php if ($user["role"] === "admin"): ?>
                                    (Administrateur)
                                <?php endif; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>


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


<?php require "includes/footer.php"; ?>