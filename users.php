<?php

require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/config/auth.php";
require_once __DIR__ . "/config/mail.php";

requireLogin();

if (!isAdmin()) {
    header("Location: dashboard.php");
    exit;
}

$pageTitle = "Utilisateurs";

$success = "";
$error = "";


/* =========================================================
   MODIFIER UTILISATEUR
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && ($_POST["action"] ?? "") === "edit_user"
) {

    $userId = (int)($_POST["user_id"] ?? 0);
    $newRole = trim($_POST["role"] ?? "");
    $newStatus = trim($_POST["statut"] ?? "");

    $allowedRoles = ["user", "admin"];
    $allowedStatuses = ["actif", "en_attente", "bloque"];

    if ($userId <= 0) {

        $error = "Utilisateur invalide.";

    } elseif ($userId === (int)$_SESSION["user_id"]) {

        $error = "Vous ne pouvez pas modifier votre propre compte.";

    } elseif (!in_array($newRole, $allowedRoles, true)) {

        $error = "Rôle invalide.";

    } elseif (!in_array($newStatus, $allowedStatuses, true)) {

        $error = "Statut invalide.";

    } else {

        try {

            /* Récupérer l'utilisateur */

            $stmt = $pdo->prepare("
                SELECT
                    id,
                    nom,
                    email,
                    role,
                    statut
                FROM users
                WHERE id = ?
            ");

            $stmt->execute([$userId]);

            $userToModify = $stmt->fetch();


            if (!$userToModify) {

                $error = "Utilisateur introuvable.";

            } else {

                $oldRole = $userToModify["role"];

                /*
                 * Vérifier si c'est la première attribution
                 * d'un rôle.
                 */

                $firstRoleAssignment = empty($oldRole);

                /*
                 * Si aucun rôle n'existait avant,
                 * le compte devient automatiquement actif.
                 */

                if ($firstRoleAssignment) {
                    $newStatus = "actif";
                }

                /*
                 * Vérifier si le rôle a changé.
                 */

                $roleChanged = ($oldRole !== $newRole);


                /* Mise à jour */

                $stmt = $pdo->prepare("
                    UPDATE users
                    SET
                        role = ?,
                        statut = ?
                    WHERE id = ?
                ");

                $stmt->execute([
                    $newRole,
                    $newStatus,
                    $userId
                ]);


                /*
                 * Envoyer un email uniquement
                 * lorsque le rôle change.
                 */

                $emailSent = true;

                if ($roleChanged) {

                    $emailSent = envoyerEmailActivation(
                        $userToModify["nom"],
                        $userToModify["email"],
                        $newRole
                    );
                }


                $roleLabel =
                    ($newRole === "admin")
                    ? "Administrateur"
                    : "Utilisateur";


                /* Messages */

                if ($roleChanged && !$emailSent) {

                    $success =
                        "Utilisateur modifié avec succès.<br>
                        <strong>Attention :</strong>
                        l'email de notification n'a pas pu être envoyé.";

                } elseif ($roleChanged && $firstRoleAssignment) {

                    $success =
                        "Le rôle <strong>"
                        . htmlspecialchars(
                            $roleLabel,
                            ENT_QUOTES,
                            "UTF-8"
                        )
                        . "</strong> a été attribué.
                        Le compte a été activé.
                        Un email de notification a été envoyé.";

                } elseif ($roleChanged) {

                    $success =
                        "Le rôle de l'utilisateur a été modifié.
                        Un email de notification a été envoyé.";

                } else {

                    $success =
                        "Les informations de l'utilisateur
                        ont été modifiées avec succès.";
                }
            }

        } catch (PDOException $e) {

            $error =
                "Erreur lors de la modification de l'utilisateur.";
        }
    }
}


/* =========================================================
   SUPPRIMER UTILISATEUR
========================================================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST"
    && ($_POST["action"] ?? "") === "delete_user"
) {

    $userId = (int)($_POST["user_id"] ?? 0);


    if ($userId <= 0) {

        $error = "Utilisateur invalide.";

    } elseif ($userId === (int)$_SESSION["user_id"]) {

        $error =
            "Vous ne pouvez pas supprimer votre propre compte.";

    } else {

        try {

            $stmt = $pdo->prepare("
                DELETE FROM users
                WHERE id = ?
            ");

            $stmt->execute([$userId]);


            if ($stmt->rowCount() > 0) {

                $success =
                    "Utilisateur supprimé avec succès.";

            } else {

                $error =
                    "Utilisateur introuvable.";
            }

        } catch (PDOException $e) {

            $error =
                "Impossible de supprimer cet utilisateur.";
        }
    }
}


/* =========================================================
   STATISTIQUES
========================================================= */

$stmt = $pdo->query("
    SELECT

        COUNT(*) AS total,

        COUNT(*) FILTER (
            WHERE statut = 'actif'
        ) AS actifs,

        COUNT(*) FILTER (
            WHERE statut = 'en_attente'
        ) AS attente,

        COUNT(*) FILTER (
            WHERE statut = 'bloque'
        ) AS bloques,

        COUNT(*) FILTER (
            WHERE role = 'admin'
        ) AS admins

    FROM users
");

$stats = $stmt->fetch();


/* =========================================================
   LISTE DES UTILISATEURS
========================================================= */

$stmt = $pdo->query("
    SELECT
        id,
        nom,
        email,
        role,
        statut
    FROM users
    ORDER BY id DESC
");

$users = $stmt->fetchAll();


/* =========================================================
   HEADER
========================================================= */

require_once __DIR__ . "/includes/header.php";

?>


<div class="users-page">


    <!-- =====================================================
         HEADER PAGE
    ====================================================== -->

    <div class="users-header">

        <div>

            <h1>
                Gestion des utilisateurs
            </h1>

            <p>
                Gérez les comptes, les rôles et les statuts
                des utilisateurs.
            </p>

        </div>

    </div>


    <!-- =====================================================
         MESSAGE SUCCÈS
    ====================================================== -->

    <?php if (!empty($success)): ?>

        <div class="custom-alert success-alert">

            <span class="alert-icon">
                ✓
            </span>

            <div>
                <?= $success ?>
            </div>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         MESSAGE ERREUR
    ====================================================== -->

    <?php if (!empty($error)): ?>

        <div class="custom-alert error-alert">

            <span class="alert-icon">
                !
            </span>

            <div>
                <?= htmlspecialchars(
                    $error,
                    ENT_QUOTES,
                    "UTF-8"
                ) ?>
            </div>

        </div>

    <?php endif; ?>


    <!-- =====================================================
         STATISTIQUES
    ====================================================== -->

    <div class="users-stats">


        <!-- TOTAL -->

        <div class="user-stat-card">

            <div class="stat-icon purple">
                👥
            </div>

            <div>

                <span>
                    Total utilisateurs
                </span>

                <strong>
                    <?= (int)$stats["total"] ?>
                </strong>

            </div>

        </div>


        <!-- ACTIFS -->

        <div class="user-stat-card">

            <div class="stat-icon green">
                ✓
            </div>

            <div>

                <span>
                    Utilisateurs actifs
                </span>

                <strong>
                    <?= (int)$stats["actifs"] ?>
                </strong>

            </div>

        </div>


        <!-- ATTENTE -->

        <div class="user-stat-card">

            <div class="stat-icon orange">
                ⏳
            </div>

            <div>

                <span>
                    En attente
                </span>

                <strong>
                    <?= (int)$stats["attente"] ?>
                </strong>

            </div>

        </div>


        <!-- BLOQUES -->

        <div class="user-stat-card">

            <div class="stat-icon red">
                !
            </div>

            <div>

                <span>
                    Bloqués
                </span>

                <strong>
                    <?= (int)$stats["bloques"] ?>
                </strong>

            </div>

        </div>

    </div>


    <!-- =====================================================
         TABLE UTILISATEURS
    ====================================================== -->

    <div class="users-card">


        <div class="users-card-header">

            <div>

                <h2>
                    Liste des utilisateurs
                </h2>

                <p>
                    Gestion des comptes et des accès
                </p>

            </div>


            <div class="users-count">

                <?= count($users) ?>

                utilisateur(s)

            </div>

        </div>


        <!-- TABLE -->

        <div class="users-table-container">

            <table class="users-table">

                <thead>

                    <tr>

                        <th>
                            Utilisateur
                        </th>

                        <th>
                            Email
                        </th>

                        <th>
                            Rôle
                        </th>

                        <th>
                            Statut
                        </th>

                        <th class="actions-column">
                            Actions
                        </th>

                    </tr>

                </thead>


                <tbody>


                <?php if (empty($users)): ?>

                    <tr>

                        <td colspan="5">

                            <div class="empty-users">

                                <div class="empty-users-icon">
                                    👥
                                </div>

                                <strong>
                                    Aucun utilisateur
                                </strong>

                                <span>
                                    Aucun utilisateur enregistré.
                                </span>

                            </div>

                        </td>

                    </tr>


                <?php else: ?>


                    <?php foreach ($users as $user): ?>

                        <?php

                        $userName =
                            $user["nom"] ?? "Utilisateur";

                        $initial =
                            strtoupper(
                                substr(
                                    $userName,
                                    0,
                                    1
                                )
                            );

                        ?>


                        <tr>


                            <!-- UTILISATEUR -->

                            <td>

                                <div class="user-profile">

                                    <div class="user-avatar-table">

                                        <?= htmlspecialchars(
                                            $initial,
                                            ENT_QUOTES,
                                            "UTF-8"
                                        ) ?>

                                    </div>


                                    <div class="user-profile-info">

                                        <strong>

                                            <?= htmlspecialchars(
                                                $userName,
                                                ENT_QUOTES,
                                                "UTF-8"
                                            ) ?>

                                        </strong>


                                        <?php if (
                                            (int)$user["id"]
                                            ===
                                            (int)$_SESSION["user_id"]
                                        ): ?>

                                            <small>
                                                Votre compte
                                            </small>

                                        <?php endif; ?>

                                    </div>

                                </div>

                            </td>


                            <!-- EMAIL -->

                            <td>

                                <span class="user-email-table">

                                    <?= htmlspecialchars(
                                        $user["email"],
                                        ENT_QUOTES,
                                        "UTF-8"
                                    ) ?>

                                </span>

                            </td>


                            <!-- ROLE -->

                            <td>

                                <?php if (
                                    $user["role"] === "admin"
                                ): ?>

                                    <span class="role-badge role-admin">
                                        Administrateur
                                    </span>

                                <?php elseif (
                                    $user["role"] === "user"
                                ): ?>

                                    <span class="role-badge role-user">
                                        Utilisateur
                                    </span>

                                <?php else: ?>

                                    <span class="role-badge role-none">
                                        Aucun rôle
                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- STATUT -->

                            <td>

                                <?php if (
                                    $user["statut"] === "actif"
                                ): ?>

                                    <span class="status-badge status-active">

                                        <span class="status-dot"></span>

                                        Actif

                                    </span>

                                <?php elseif (
                                    $user["statut"] === "en_attente"
                                ): ?>

                                    <span class="status-badge status-pending">

                                        <span class="status-dot"></span>

                                        En attente

                                    </span>

                                <?php elseif (
                                    $user["statut"] === "bloque"
                                ): ?>

                                    <span class="status-badge status-blocked">

                                        <span class="status-dot"></span>

                                        Bloqué

                                    </span>

                                <?php else: ?>

                                    <span class="status-badge status-pending">

                                        Inconnu

                                    </span>

                                <?php endif; ?>

                            </td>


                            <!-- ACTIONS -->

                            <td>

                                <?php if (
                                    (int)$user["id"]
                                    ===
                                    (int)$_SESSION["user_id"]
                                ): ?>

                                    <span class="current-account">
                                        Compte actuel
                                    </span>

                                <?php else: ?>

                                    <div class="user-actions">


                                        <!-- MODIFIER -->

                                        <button
                                            type="button"
                                            class="user-btn user-btn-edit"
                                            onclick='openEditModal(
                                                <?= (int)$user["id"] ?>,
                                                <?= json_encode(
                                                    $userName,
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                                ) ?>,
                                                <?= json_encode(
                                                    $user["role"] ?? "",
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                                ) ?>,
                                                <?= json_encode(
                                                    $user["statut"] ?? "",
                                                    JSON_HEX_TAG |
                                                    JSON_HEX_APOS |
                                                    JSON_HEX_AMP |
                                                    JSON_HEX_QUOT
                                                ) ?>
                                            )'
                                        >

                                            ✎
                                            Modifier

                                        </button>


                                        


                                        <!-- SUPPRIMER -->

                                        <form
                                            method="POST"
                                            onsubmit="return confirm(
                                                'Voulez-vous vraiment supprimer cet utilisateur ?'
                                            );"
                                        >

                                            <input
                                                type="hidden"
                                                name="action"
                                                value="delete_user"
                                            >

                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= (int)$user["id"] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="user-btn user-btn-delete"
                                            >

                                                🗑
                                                Supprimer

                                            </button>

                                            <!-- RESET PASSWORD -->

                                        <a
                                            href="reset_password.php?id=<?= (int)$user["id"] ?>"
                                            class="user-btn user-btn-reset"
                                            title="Réinitialiser le mot de passe"
                                        >

                                            🔑
                                            Mot de passe

                                        </a>

                                        </form>


                                    </div>

                                <?php endif; ?>

                            </td>


                        </tr>


                    <?php endforeach; ?>


                <?php endif; ?>


                </tbody>

            </table>

        </div>

    </div>


</div>


<!-- =========================================================
     MODAL MODIFICATION
========================================================= -->

<div
    class="edit-modal-overlay"
    id="editModal"
    onclick="closeModalOutside(event)"
>

    <div class="edit-modal">


        <!-- HEADER MODAL -->

        <div class="edit-modal-header">

            <div>

                <h2>
                    Modifier l'utilisateur
                </h2>

                <p>
                    Modifier le rôle et le statut
                </p>

            </div>


            <button
                type="button"
                class="modal-close"
                onclick="closeEditModal()"
            >

                ×

            </button>

        </div>


        <!-- BODY MODAL -->

        <div class="edit-modal-body">


            <!-- UTILISATEUR -->

            <div class="modal-user">

                <div
                    class="modal-avatar"
                    id="modalUserAvatar"
                >
                    U
                </div>

                <div>

                    <strong id="modalUserName">
                        Utilisateur
                    </strong>

                    <small>
                        Compte utilisateur
                    </small>

                </div>

            </div>


            <!-- FORMULAIRE -->

            <form method="POST">

                <input
                    type="hidden"
                    name="action"
                    value="edit_user"
                >

                <input
                    type="hidden"
                    name="user_id"
                    id="modalUserId"
                >


                <!-- ROLE -->

                <div class="modal-field">

                    <label for="modalRole">
                        Rôle
                    </label>

                    <select
                        name="role"
                        id="modalRole"
                        required
                    >

                        <option value="user">
                            Utilisateur
                        </option>

                        <option value="admin">
                            Administrateur
                        </option>

                    </select>

                </div>


                <!-- STATUT -->

                <div class="modal-field">

                    <label for="modalStatus">
                        Statut
                    </label>

                    <select
                        name="statut"
                        id="modalStatus"
                        required
                    >

                        <option value="en_attente">
                            En attente
                        </option>

                        <option value="actif">
                            Actif
                        </option>

                        <option value="bloque">
                            Bloqué
                        </option>

                    </select>

                </div>


                <!-- ACTIONS -->

                <div class="modal-actions">

                    <button
                        type="button"
                        class="modal-cancel"
                        onclick="closeEditModal()"
                    >

                        Annuler

                    </button>


                    <button
                        type="submit"
                        class="modal-save"
                    >

                        ✓
                        Enregistrer

                    </button>

                </div>


            </form>

        </div>

    </div>

</div>


<script>

/* =========================================================
   OUVRIR MODAL
========================================================= */

function openEditModal(id, name, role, status)
{
    document.getElementById("modalUserId").value = id;

    document.getElementById("modalUserName").textContent =
        name;

    document.getElementById("modalUserAvatar").textContent =
        name.charAt(0).toUpperCase();

    document.getElementById("modalRole").value =
        role || "user";

    document.getElementById("modalStatus").value =
        status || "en_attente";

    document.getElementById("editModal").classList.add("show");

    document.body.style.overflow = "hidden";
}


/* =========================================================
   FERMER MODAL
========================================================= */

function closeEditModal()
{
    document
        .getElementById("editModal")
        .classList.remove("show");

    document.body.style.overflow = "";
}


/* =========================================================
   FERMER EN CLIQUANT À L'EXTÉRIEUR
========================================================= */

function closeModalOutside(event)
{
    const modal =
        document.getElementById("editModal");

    if (event.target === modal) {

        closeEditModal();

    }
}


/* =========================================================
   FERMER AVEC ESC
========================================================= */

document.addEventListener(
    "keydown",
    function(event)
    {

        if (event.key === "Escape") {

            closeEditModal();

        }

    }
);

</script>


<?php

/* =========================================================
   FOOTER
========================================================= */

if (
    file_exists(
        __DIR__ . "/includes/footer.php"
    )
) {

    require_once __DIR__ . "/includes/footer.php";

} else {

    echo "</section></main></div></body></html>";

}

?>