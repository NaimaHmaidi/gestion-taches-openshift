<?php

require_once "config/database.php";
require_once "config/auth.php";

requireLogin();

$pageTitle = "Nouvelle tâche";

$error = "";

$users = [];

if (isAdmin()) {

    $users = $pdo
        ->query(
            "SELECT id, nom, email
             FROM users
             ORDER BY nom"
        )
        ->fetchAll();
}


if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $titre = trim($_POST["titre"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $date_debut = $_POST["date_debut"] ?? null;
    $date_fin = $_POST["date_fin"] ?? null;
    $statut = $_POST["statut"] ?? "En attente";
    $priorite = $_POST["priorite"] ?? "Normale";


    if ($titre === "") {

        $error = "Le titre est obligatoire.";

    } else {

        if (isAdmin()) {

            $user_id = !empty($_POST["user_id"])
                ? (int) $_POST["user_id"]
                : null;

        } else {

            $user_id = $_SESSION["user_id"];
        }


        $stmt = $pdo->prepare(
            "INSERT INTO tasks
            (
                titre,
                description,
                date_debut,
                date_fin,
                statut,
                priorite,
                user_id
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );


        $stmt->execute([
            $titre,
            $description ?: null,
            $date_debut ?: null,
            $date_fin ?: null,
            $statut,
            $priorite,
            $user_id
        ]);


        header("Location: dashboard.php");
        exit;
    }
}

require "includes/header.php";

?>


<div class="page-header" >

    <div>

        <h1 class="page-title">
            Nouvelle tâche
        </h1>

        <p class="page-description">
            Créer une nouvelle tâche
        </p>

    </div>

</div>


<div class="card form-card" style="margin: 0 auto 20px; width: 100%; max-width: 1800px;">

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
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-grid">


                <div class="form-group full">

                    <label class="form-label">
                        Titre *
                    </label>

                    <input
                        type="text"
                        name="titre"
                        class="form-control"
                        placeholder="Ex : Installer un serveur"
                        value="<?= htmlspecialchars(
                            $_POST['titre'] ?? ''
                        ) ?>"
                        required
                    >

                </div>


                <div class="form-group full">

                    <label class="form-label">
                        Description
                    </label>

                    <textarea
                        name="description"
                        class="form-control"
                        placeholder="Description de la tâche..."
                    ><?= htmlspecialchars(
                        $_POST['description'] ?? ''
                    ) ?></textarea>

                </div>


                <div class="form-group">

                    <label class="form-label">
                        Date de début
                    </label>

                    <input
                        type="date"
                        name="date_debut"
                        class="form-control"
                        value="<?= htmlspecialchars(
                            $_POST['date_debut'] ?? ''
                        ) ?>"
                    >

                </div>


                <div class="form-group">

                    <label class="form-label">
                        Date de fin
                    </label>

                    <input
                        type="date"
                        name="date_fin"
                        class="form-control"
                        value="<?= htmlspecialchars(
                            $_POST['date_fin'] ?? ''
                        ) ?>"
                    >

                </div>


                <div class="form-group">

                    <label class="form-label">
                        Statut
                    </label>

                    <select
                        name="statut"
                        class="form-control"
                    >

                        <option value="En attente">
                            En attente
                        </option>

                        <option value="En cours">
                            En cours
                        </option>

                        <option value="Terminée">
                            Terminée
                        </option>

                    </select>

                </div>


                <div class="form-group">

                    <label class="form-label">
                        Priorité
                    </label>

                    <select
                        name="priorite"
                        class="form-control"
                    >

                        <option value="Normale">
                            Normale
                        </option>

                        <option value="Moyenne">
                            Moyenne
                        </option>

                        <option value="Haute">
                            Haute
                        </option>

                    </select>

                </div>


                <?php if (isAdmin()): ?>

                    <div class="form-group full">

                        <label class="form-label">
                            Responsable
                        </label>

                        <select
                            name="user_id"
                            class="form-control"
                        >

                            <option value="">
                                -- Non assigné --
                            </option>

                            <?php foreach ($users as $user): ?>

                                <option
                                    value="<?= $user['id'] ?>"
                                >

                                    <?= htmlspecialchars(
                                        $user['nom']
                                    ) ?>

                                    —
                                    <?= htmlspecialchars(
                                        $user['email']
                                    ) ?>

                                </option>

                            <?php endforeach; ?>

                        </select>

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
                    ✓ Créer la tâche
                </button>

            </div>

        </form>

    </div>

</div>


<?php require "includes/footer.php"; ?>