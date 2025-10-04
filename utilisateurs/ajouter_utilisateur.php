<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

$success = '';
$error = '';

if (isset($_POST['submit'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $prenom = mysqli_real_escape_string($conn, $_POST['prenom']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
    $adresse = mysqli_real_escape_string($conn, $_POST['adresse']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $status = mysqli_real_escape_string($conn, $_POST['status']);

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

    if (empty($errors)) {
        // Hash du mot de passe
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Insertion
        $sql = "INSERT INTO utilisateurs (nom, prenom, email, telephone, adresse, password, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssssss", $nom, $prenom, $email, $telephone, $adresse, $hashed_password, $status);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Utilisateur créé avec succès! Statut: " . ($status == 'admin' ? 'Administrateur' : 'Utilisateur');
            // Réinitialiser le formulaire
            $_POST = array();
        } else {
            $errors[] = "Erreur lors de la création: " . mysqli_error($conn);
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
    
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Utilisateur</title>
    <link rel="stylesheet" href="../css/ajouter_utilisateur.css">
</head>
<body>

    <?php include '../navbar.php'; ?>


    <div class="container">
        <div class="navigation">
            <a href="admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="gestion_utilisateurs.php" class="nav-btn">👥 Gestion des Utilisateurs</a>
            <a href="../plats/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" class="user-form">
                <h2>Informations Personnelles</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" id="prenom" name="prenom" required value="<?php echo isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email">Email *</label>
                        <input type="email" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="telephone">Téléphone *</label>
                        <input type="tel" id="telephone" name="telephone" required value="<?php echo isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="adresse">Adresse *</label>
                        <textarea id="adresse" name="adresse" required><?php echo isset($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="status">Statut *</label>
                        <select id="status" name="status" required>
                            <option value="user" <?php echo (isset($_POST['status']) && $_POST['status'] == 'user') ? 'selected' : ''; ?>>Utilisateur</option>
                            <option value="admin" <?php echo (isset($_POST['status']) && $_POST['status'] == 'admin') ? 'selected' : ''; ?>>Administrateur</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="password">Mot de passe *</label>
                        <input type="password" id="password" name="password" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirmer le mot de passe *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="submit" class="btn btn-primary">➕ Créer l'utilisateur</button>
                    <a href="gestion_utilisateurs.php" class="btn btn-secondary">↩️ Retour à la liste</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>