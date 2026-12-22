<?php

require_once __DIR__ . "/config/database.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Veuillez remplir tous les champs.";

    } else {

        try {

            $stmt = $pdo->prepare("
                SELECT *
                FROM users
                WHERE email = ?
                LIMIT 1
            ");

            $stmt->execute([$email]);

            $user = $stmt->fetch();

            if (!$user) {

                $error = "Email ou mot de passe incorrect.";

            } elseif (!password_verify($password, $user["password"])) {

                $error = "Email ou mot de passe incorrect.";

            } elseif (empty($user["role"])) {

                /*
                 * Aucun rôle attribué
                 */
                $error = "
                    Votre compte a bien été créé,
                    mais aucun rôle ne vous a encore été attribué.
                    <br><br>
                    Veuillez attendre la validation par un administrateur.
                ";

            } elseif (($user["statut"] ?? "") !== "actif") {

                /*
                 * Rôle existe mais compte pas actif
                 */
                $error = "
                    Votre compte n'est pas encore actif.
                    <br><br>
                    Veuillez attendre la validation par un administrateur.
                ";

            } else {

                /*
                 * Connexion réussie
                 */
                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["id"];
                $_SESSION["nom"] = $user["nom"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];

                header("Location: dashboard.php");
                exit;
            }

        } catch (PDOException $e) {

            $error = "Une erreur est survenue lors de la connexion.";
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

    <title>Connexion - TaskManager</title>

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

        .login-container {
            width: 100%;
            max-width: 430px;
            padding: 20px;
        }

        .login-box {
            background: white;
            padding: 35px;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
        }

        .logo {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo h1 {
            color: #6366f1;
            margin-bottom: 8px;
        }

        .logo p {
            color: #777;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 7px;
            font-weight: 600;
        }

        input {
            width: 100%;
            padding: 13px;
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
            line-height: 1.5;
        }

        .register-link {
            text-align: center;
            margin-top: 20px;
            color: #777;
        }

        .register-link a {
            color: #6366f1;
            text-decoration: none;
            font-weight: bold;
        }

    </style>

</head>

<body>
<div class="login-container">

    <div class="login-box">

        <div class="logo">

            <img
                src="assets/images/tunisie-telecom.jpg"
                alt="Tunisie Telecom"
                style="width: 80px; height: auto; display: block; margin: 0 0 12px auto;"
            >

            <h1>TaskManager</h1>

            <p>Connexion à votre compte</p>

        </div>


        <?php if ($error): ?>

            <div class="error">
                <?= $error ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-group">

                <label for="email">
                    Email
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


            <button type="submit">
                Se connecter
            </button>

        </form>


        <div class="register-link">

            Vous n'avez pas encore de compte ?

            <a href="register.php">
                Créer un compte
            </a>

        </div>

    </div>

</div>

</body>

</html>