<?php
include '../connexion/db.php';
session_start();

// Code secret pour créer un compte admin (à changer en production)
define('ADMIN_SECRET_CODE', 'RESTAURANT2024');

if (isset($_POST['submit'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $prenom = mysqli_real_escape_string($conn, $_POST['prenom']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
    $adresse = mysqli_real_escape_string($conn, $_POST['adresse']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $admin_code = isset($_POST['admin_code']) ? $_POST['admin_code'] : '';

    // Validation
    $errors = [];

    if ($password !== $confirm_password) {
        $errors[] = "Les mots de passe ne correspondent pas.";
    }

    if (strlen($password) < 6) {
        $errors[] = "Le mot de passe doit contenir au moins 6 caractères.";
    }

    // Vérifier si l'email existe déjà
    $check_email = "SELECT id FROM utilisateurs WHERE email = ?";
    $stmt = mysqli_prepare($conn, $check_email);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $errors[] = "Cet email est déjà utilisé.";
    }

    // Déterminer le statut
    $status = 'user'; // Par défaut, statut utilisateur
    if (!empty($admin_code)) {
        if ($admin_code === ADMIN_SECRET_CODE) {
            $status = 'admin';
        } else {
            $errors[] = "Code administrateur incorrect.";
        }
    }

    if (empty($errors)) {
        // Hash du mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insertion
        $sql = "INSERT INTO utilisateurs (nom, prenom, email, telephone, adresse, password, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssss", $nom, $prenom, $email, $telephone, $adresse, $hashed_password, $status);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Inscription réussie! ";
            if ($status == 'admin') {
                $success .= "Compte administrateur créé avec succès!";
            } else {
                $success .= "Vous pouvez maintenant vous connecter.";
                header("Location: ../connexion/login.php");
                exit();
            }
        } else {
            $errors[] = "Erreur lors de l'inscription: " . mysqli_error($conn);
        }
    }
    
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant - Inscription</title>
    <link rel="stylesheet" href="../css/formulaire.css">
</head>
<body>
    <form action="register.php" method="post" class="form">
        <h2>Inscription</h2>
        
        <?php if (!empty($errors)): ?>
            <?php foreach ($errors as $error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>

        <div class="form-group">
            <label for="nom">Nom:</label>
            <input type="text" id="nom" name="nom" required value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="prenom">Prénom:</label>
            <input type="text" id="prenom" name="prenom" required value="<?php echo isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="email">Email:</label>
            <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="telephone">Téléphone:</label>
            <input type="tel" id="telephone" name="telephone" required value="<?php echo isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="adresse">Adresse:</label>
            <textarea id="adresse" name="adresse" required><?php echo isset($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : ''; ?></textarea>
        </div>

        <div class="form-group">
            <label for="password">Mot de passe:</label>
            <input type="password" id="password" name="password" required minlength="6">
            <div class="info-text">Le mot de passe doit contenir au moins 6 caractères</div>
        </div>

        <div class="form-group">
            <label for="confirm_password">Confirmer le mot de passe:</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <!-- Section code administrateur -->
        <div class="admin-code-section">
            <h3>ⓘ Code Administrateur (Optionnel)</h3>
            <div class="form-group">
                <label for="admin_code">Code secret administrateur:</label>
                <input type="password" id="admin_code" name="admin_code" placeholder="Laissez vide pour un compte utilisateur normal">
                <div class="info-text">
                    Si vous disposez du code secret, vous pouvez créer un compte administrateur. 
                    Sinon, laissez ce champ vide pour créer un compte utilisateur standard.
                </div>
            </div>
        </div>

        <button type="submit" name="submit">S'inscrire</button>
        
        <p style="text-align: center; margin-top: 20px;">
            Déjà un compte: <a href="../connexion/login.php">Connexion</a>
        </p>
    </form>

    <script>
        // Masquer/afficher la section admin code en fonction du focus
        document.getElementById('admin_code').addEventListener('focus', function() {
            this.parentElement.parentElement.style.background = '#e3f2fd';
        });
        
        document.getElementById('admin_code').addEventListener('blur', function() {
            if (this.value === '') {
                this.parentElement.parentElement.style.background = '#f8f9fa';
            }
        });
    </script>
</body>
</html>