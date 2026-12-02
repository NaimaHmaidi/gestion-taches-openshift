<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";

$error = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    // Vérification du nom
    if ($nom === "") {

        $error = "Veuillez saisir votre nom.";

    // Vérification email
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Veuillez saisir une adresse email valide.";

    // Vérification mot de passe
    } elseif (strlen($password) < 6) {

        $error = "Le mot de passe doit contenir au moins 6 caractères.";

    // Confirmation
    } elseif ($password !== $confirmPassword) {

        $error = "Les mots de passe ne correspondent pas.";

    } else {

        try {

            // Vérifier si l'email existe déjà
            $stmt = $pdo->prepare(
                "SELECT id FROM users WHERE email = ?"
            );

            $stmt->execute([$email]);

            if ($stmt->fetch()) {

                $error = "Cette adresse email existe déjà.";

            } else {

                // Hash du mot de passe
                $hashedPassword = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                /*
                 * IMPORTANT :
                 * Aucun rôle lors de l'inscription.
                 */
                $role = null;

                /*
                 * Le compte reste en attente
                 * jusqu'à attribution d'un rôle.
                 */
                $statut = "en_attente";

                // Création du compte
                $stmt = $pdo->prepare("
                    INSERT INTO users
                    (nom, email, password, role, statut)
                    VALUES (?, ?, ?, ?, ?)
                ");

                $stmt->execute([
                    $nom,
                    $email,
                    $hashedPassword,
                    $role,
                    $statut
                ]);

                $success = "
                    Votre compte a été créé avec succès.
                    <br><br>
                    Votre compte est actuellement en attente
                    d'attribution d'un rôle par un administrateur.
                    <br>
                    Vous recevrez un email lorsque votre rôle sera attribué.
                ";
            }

        } catch (PDOException $e) {

            $error = "Erreur lors de la création du compte.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Inscription - TaskManager</title>

    <style>

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        .register-container {
            width: 100%;
            max-width: 480px;
            padding: 20px;
        }

        .register-box {
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .logo {
            text-align: center;
            margin-bottom: 25px;
        }

        .logo h1 {
            color: #6366f1;
            margin-bottom: 8px;
        }

        .logo p {
            color: #777;
        }

        .form-group {
            margin-bottom: 18px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
            color: #333;
        }

        input {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 15px;
            outline: none;
        }

        input:focus {
            border-color: #6366f1;
        }

        button {
            width: 100%;
            padding: 13px;
            border: none;
            border-radius: 8px;
            background: #6366f1;
            color: white;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover {
            background: #4f46e5;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            padding: 13px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #777;
        }

        .login-link a {
            color: #6366f1;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>

<div class="register-container">

    <div class="register-box">

        <div class="logo">

            <h1>TaskManager</h1>

            <p>Créer un compte</p>

        </div>


        <?php if ($error): ?>

            <div class="error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <?php if ($success): ?>

            <div class="success">
                <?= $success ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-group">

                <label for="nom">
                    Nom
                </label>

                <input
                    type="text"
                    id="nom"
                    name="nom"
                    required
                    value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                >

            </div>


            <div class="form-group">

                <label for="email">
                    Adresse email
                </label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                >

            </div>


            <div class="form-group">

                <label for="password">
                    Mot de passe
                </label>

                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                >

            </div>


            <div class="form-group">

                <label for="confirm_password">
                    Confirmer le mot de passe
                </label>

                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    required
                >

            </div>


            <button type="submit">
                Créer mon compte
            </button>

        </form>


        <div class="login-link">

            Déjà un compte ?

            <a href="login.php">
                Se connecter
            </a>

        </div>

    </div>

</div>

</body>

</html>