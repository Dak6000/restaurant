<?php
session_start();
include '../connexion/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les données utilisateur
$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM utilisateurs WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

// Mise à jour du profil
if (isset($_POST['update_profile'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $prenom = mysqli_real_escape_string($conn, $_POST['prenom']);
    $telephone = mysqli_real_escape_string($conn, $_POST['telephone']);
    $adresse = mysqli_real_escape_string($conn, $_POST['adresse']);

    $update_sql = "UPDATE utilisateurs SET nom = ?, prenom = ?, telephone = ?, adresse = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_sql);
    mysqli_stmt_bind_param($stmt, "ssssi", $nom, $prenom, $telephone, $adresse, $user_id);
    
    if (mysqli_stmt_execute($stmt)) {
        // Mettre à jour la session
        $_SESSION['user_nom'] = $nom;
        $_SESSION['user_prenom'] = $prenom;
        $_SESSION['user_telephone'] = $telephone;
        $_SESSION['user_adresse'] = $adresse;
        
        $success = "Profil mis à jour avec succès!";
        // Recharger les données
        $user = array_merge($user, ['nom' => $nom, 'prenom' => $prenom, 'telephone' => $telephone, 'adresse' => $adresse]);
    } else {
        $error = "Erreur lors de la mise à jour: " . mysqli_error($conn);
    }
}

// Changement de mot de passe
if (isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    if (!password_verify($current_password, $user['password'])) {
        $password_error = "Mot de passe actuel incorrect.";
    } elseif ($new_password !== $confirm_password) {
        $password_error = "Les nouveaux mots de passe ne correspondent pas.";
    } elseif (strlen($new_password) < 6) {
        $password_error = "Le mot de passe doit contenir au moins 6 caractères.";
    } else {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update_sql = "UPDATE utilisateurs SET password = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $password_success = "Mot de passe changé avec succès!";
        } else {
            $password_error = "Erreur lors du changement de mot de passe.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mon Profil</title>
    <link rel="stylesheet" href="../css/profile.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <!-- Section informations personnelles -->
        <div class="profile-section">
            <h2>📝 Informations personnelles</h2>
            
            <?php if (isset($success)): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" class="profile-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom *</label>
                        <input type="text" id="nom" name="nom" value="<?php echo htmlspecialchars($user['nom']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="prenom">Prénom *</label>
                        <input type="text" id="prenom" name="prenom" value="<?php echo htmlspecialchars($user['prenom']); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" value="<?php echo htmlspecialchars($user['email']); ?>" disabled>
                        <div class="info-text">L'email ne peut pas être modifié</div>
                    </div>

                    <div class="form-group">
                        <label for="telephone">Téléphone *</label>
                        <input type="tel" id="telephone" name="telephone" value="<?php echo htmlspecialchars($user['telephone']); ?>" required>
                    </div>

                    <div class="form-group full-width">
                        <label for="adresse">Adresse *</label>
                        <textarea id="adresse" name="adresse" rows="3" required><?php echo htmlspecialchars($user['adresse']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="status">Statut</label>
                        <input type="text" id="status" value="<?php echo $user['status'] == 'admin' ? '👑 Administrateur' : '👤 Utilisateur'; ?>" disabled>
                    </div>
                </div>

                <button type="submit" name="update_profile" class="btn btn-primary">💾 Mettre à jour le profil</button>
            </form>
        </div>

        <!-- Section changement de mot de passe -->
        <div class="profile-section">
            <h2>🔒 Changer le mot de passe</h2>
            
            <?php if (isset($password_success)): ?>
                <div class="success"><?php echo $password_success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($password_error)): ?>
                <div class="error"><?php echo $password_error; ?></div>
            <?php endif; ?>

            <form method="POST" class="profile-form">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="current_password">Mot de passe actuel *</label>
                        <input type="password" id="current_password" name="current_password" required>
                    </div>

                    <div class="form-group">
                        <label for="new_password">Nouveau mot de passe *</label>
                        <input type="password" id="new_password" name="new_password" required minlength="6">
                        <div class="info-text">Minimum 6 caractères</div>
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">Confirmer le nouveau mot de passe *</label>
                        <input type="password" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                </div>

                <button type="submit" name="change_password" class="btn btn-primary">🔄 Changer le mot de passe</button>
            </form>
        </div>

        <!-- Section informations compte -->
        <div class="profile-section">
            <h2>📊 Informations du compte</h2>
            <div class="account-info">
                <div class="info-item">
                    <span class="info-label">Date d'inscription:</span>
                    <span class="info-value"><?php echo date('d/m/Y', strtotime($user['created_at'] ?? 'now')); ?></span>
                </div>
                <div class="info-item">
                    <span class="info-label">Dernière connexion:</span>
                    <span class="info-value"><?php echo date('d/m/Y à H:i', strtotime($_SESSION['login_time'] ?? 'now')); ?></span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>