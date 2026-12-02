<?php

require_once "config/database.php";
require_once "config/auth.php";

requireLogin();

/*
|--------------------------------------------------------------------------
| ADMIN UNIQUEMENT
|--------------------------------------------------------------------------
*/

if (!isAdmin()) {
    header("Location: dashboard.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| RÉCUPÉRER ID
|--------------------------------------------------------------------------
*/

$userId = filter_input(
    INPUT_GET,
    'id',
    FILTER_VALIDATE_INT
);

if (!$userId) {
    header("Location: users.php");
    exit;
}


/*
|--------------------------------------------------------------------------
| RÉCUPÉRER UTILISATEUR
|--------------------------------------------------------------------------
*/

$stmt = $pdo->prepare("
    SELECT
        id,
        nom,
        email,
        role
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);

$user = $stmt->fetch();


if (!$user) {

    header("Location: users.php");
    exit;

}


$error = "";
$success = "";


/*
|--------------------------------------------------------------------------
| RESET PASSWORD
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $password = $_POST["password"] ?? "";
    $passwordConfirm = $_POST["password_confirm"] ?? "";


    /*
    |----------------------------------------------------------------------
    | Validation
    |----------------------------------------------------------------------
    */

    if ($password === "" || $passwordConfirm === "") {

        $error = "Veuillez remplir tous les champs.";

    } elseif (strlen($password) < 6) {

        $error = "Le mot de passe doit contenir au moins 6 caractères.";

    } elseif ($password !== $passwordConfirm) {

        $error = "Les deux mots de passe ne correspondent pas.";

    } else {


        /*
        |------------------------------------------------------------------
        | HASH PASSWORD
        |------------------------------------------------------------------
        */

        $hashedPassword = password_hash(
            $password,
            PASSWORD_DEFAULT
        );


        /*
        |------------------------------------------------------------------
        | UPDATE
        |------------------------------------------------------------------
        */

        $stmt = $pdo->prepare("
            UPDATE users
            SET password = ?
            WHERE id = ?
        ");

        $stmt->execute([
            $hashedPassword,
            $userId
        ]);


        $success = "Le mot de passe a été réinitialisé avec succès.";
    }
}


$pageTitle = "Réinitialiser le mot de passe";

require "includes/header.php";

?>


<!-- =========================================================
     HEADER
========================================================= -->

<div class="page-header">

    <div>

        <h1 class="page-title">
            Réinitialiser le mot de passe
        </h1>

        <p class="page-description">
            Modifier le mot de passe d'un utilisateur
        </p>

    </div>


    <a
        href="users.php"
        class="btn btn-secondary"
    >
        ← Retour
    </a>

</div>


<!-- =========================================================
     MESSAGES
========================================================= -->

<?php if ($success): ?>

    <div class="alert alert-success">

        <?= htmlspecialchars($success) ?>

    </div>

<?php endif; ?>


<?php if ($error): ?>

    <div class="alert alert-error">

        <?= htmlspecialchars($error) ?>

    </div>

<?php endif; ?>


<!-- =========================================================
     USER INFORMATION
========================================================= -->

<div
    class="card form-card"
    style="margin: 0 auto 20px; width: 100%; max-width: 900px;"
>


    <!-- HEADER -->

    <div class="card-header">

        <div>

            <div class="card-title">
                <?= htmlspecialchars($user["nom"]) ?>
            </div>

            <div class="card-subtitle">
                <?= htmlspecialchars($user["email"]) ?>
            </div>

        </div>


        <?php if ($user["role"] === "admin"): ?>

            <span class="badge badge-blue">
                Administrateur
            </span>

        <?php else: ?>

            <span class="badge badge-gray">
                Utilisateur
            </span>

        <?php endif; ?>

    </div>


    <!-- FORM -->

    <div class="form-body">

        <form method="POST">


            <!-- NOUVEAU PASSWORD -->

            <div class="form-group">

                <label
                    for="password"
                    class="form-label"
                >
                    Nouveau mot de passe *
                </label>


                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    placeholder="Minimum 6 caractères"
                    minlength="6"
                    required
                >

            </div>


            <!-- CONFIRMATION -->

            <div
                class="form-group"
                style="margin-top: 18px;"
            >

                <label
                    for="password_confirm"
                    class="form-label"
                >
                    Confirmer le mot de passe *
                </label>


                <input
                    type="password"
                    id="password_confirm"
                    name="password_confirm"
                    class="form-control"
                    placeholder="Retaper le nouveau mot de passe"
                    minlength="6"
                    required
                >

            </div>


            <!-- ACTIONS -->

            <div class="form-actions">


                <a
                    href="users.php"
                    class="btn btn-secondary"
                >
                    Annuler
                </a>


                <button
                    type="submit"
                    class="btn btn-primary"
                >
                    🔑 Réinitialiser le mot de passe
                </button>


            </div>


        </form>

    </div>

</div>


<?php require "includes/footer.php"; ?>