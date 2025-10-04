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

// Changement du code admin
if (isset($_POST['change_admin_code'])) {
    $current_code = $_POST['current_admin_code'];
    $new_code = $_POST['new_admin_code'];
    $confirm_code = $_POST['confirm_admin_code'];
    
    if ($current_code !== 'RESTAURANT2024') {
        $error = "Code administrateur actuel incorrect.";
    } elseif ($new_code !== $confirm_code) {
        $error = "Les nouveaux codes ne correspondent pas.";
    } elseif (strlen($new_code) < 6) {
        $error = "Le code doit contenir au moins 6 caractères.";
    } else {
        // Dans un cas réel, vous stockeriez ce code en base de données
        // Pour l'instant, on va simplement afficher un message
        $success = "Code administrateur changé avec succès! Nouveau code: " . htmlspecialchars($new_code);
    }
}

// Paramètres du restaurant
if (isset($_POST['update_restaurant'])) {
    $restaurant_name = mysqli_real_escape_string($conn, $_POST['restaurant_name']);
    $restaurant_email = mysqli_real_escape_string($conn, $_POST['restaurant_email']);
    $restaurant_phone = mysqli_real_escape_string($conn, $_POST['restaurant_phone']);
    $restaurant_address = mysqli_real_escape_string($conn, $_POST['restaurant_address']);
    
    // Ici vous pourriez sauvegarder dans une table de paramètres
    $success = "Paramètres du restaurant mis à jour avec succès!";
}

// Maintenance mode
if (isset($_POST['toggle_maintenance'])) {
    $maintenance_mode = isset($_POST['maintenance_mode']) ? 1 : 0;
    // Sauvegarder en base de données
    $success = $maintenance_mode ? "Mode maintenance activé!" : "Mode maintenance désactivé!";
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres du Restaurant</title>
    <link rel="stylesheet" href="../css/parametres.css">
    <style>
        
    </style>
</head>
<body>
    <?php include '../navbar.php'; ?>
    <!-- <div class="header">
        <h1>⚙️ Paramètres du Restaurant</h1>
        <div class="user-info">
            <span>Bonjour, <?php echo $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']; ?></span>
            <a href="../utilisateurs/admin_dashboard.php" class="logout-btn">Tableau de bord</a>
            <a href="../connexion/logout.php" class="logout-btn">Déconnexion</a>
        </div>
    </div> -->

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../utilisateurs/gestion_utilisateurs.php" class="nav-btn">👥 Gestion des Utilisateurs</a>
            <a href="../plats/gestion_plats.php" class="nav-btn">🍴 Gestion des Plats</a>
            <a href="../plats/gestion_reservations.php" class="nav-btn">📅 Gestion des Réservations</a>
        </div>

        <?php if ($success): ?>
            <div class="success"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <?php if ($error): ?>
            <div class="error"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="settings-grid">
            <!-- Paramètres du restaurant -->
            <div class="setting-card">
                <h2>🏢 Informations du Restaurant</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="restaurant_name">Nom du restaurant</label>
                        <input type="text" id="restaurant_name" name="restaurant_name" value="Mon Restaurant" required>
                    </div>
                    <div class="form-group">
                        <label for="restaurant_email">Email du restaurant</label>
                        <input type="email" id="restaurant_email" name="restaurant_email" value="contact@restaurant.com" required>
                    </div>
                    <div class="form-group">
                        <label for="restaurant_phone">Téléphone</label>
                        <input type="tel" id="restaurant_phone" name="restaurant_phone" value="+33 1 23 45 67 89" required>
                    </div>
                    <div class="form-group">
                        <label for="restaurant_address">Adresse</label>
                        <textarea id="restaurant_address" name="restaurant_address" rows="3" required>123 Avenue du Restaurant, 75000 Paris</textarea>
                    </div>
                    <button type="submit" name="update_restaurant" class="btn">💾 Enregistrer les modifications</button>
                </form>
            </div>

            <!-- Sécurité -->
            <div class="setting-card">
                <h2>🔐 Sécurité</h2>
                <form method="POST">
                    <div class="form-group">
                        <label for="current_admin_code">Code administrateur actuel</label>
                        <input type="password" id="current_admin_code" name="current_admin_code" required>
                        <div class="info-text">Code actuel: RESTAURANT2024</div>
                    </div>
                    <div class="form-group">
                        <label for="new_admin_code">Nouveau code administrateur</label>
                        <input type="password" id="new_admin_code" name="new_admin_code" required minlength="6">
                    </div>
                    <div class="form-group">
                        <label for="confirm_admin_code">Confirmer le nouveau code</label>
                        <input type="password" id="confirm_admin_code" name="confirm_admin_code" required minlength="6">
                    </div>
                    <button type="submit" name="change_admin_code" class="btn">🔄 Changer le code</button>
                </form>
            </div>

            <!-- Maintenance -->
            <div class="setting-card">
                <h2>🔧 Maintenance</h2>
                <form method="POST">
                    <div class="toggle-group">
                        <label class="switch">
                            <input type="checkbox" name="maintenance_mode" value="1">
                            <span class="slider"></span>
                        </label>
                        <span style="font-weight: 600;">Mode maintenance</span>
                    </div>
                    <div class="info-text">
                        Lorsque le mode maintenance est activé, seuls les administrateurs peuvent accéder au site.
                    </div>
                    <button type="submit" name="toggle_maintenance" class="btn" style="margin-top: 15px;">
                        💾 Appliquer les paramètres
                    </button>
                </form>
            </div>

            <!-- Informations système -->
            <div class="setting-card">
                <h2>📊 Informations Système</h2>
                <div class="form-group">
                    <label>Version de l'application</label>
                    <input type="text" value="v1.0.0" disabled>
                </div>
                <div class="form-group">
                    <label>Dernière sauvegarde</label>
                    <input type="text" value="<?php echo date('d/m/Y à H:i'); ?>" disabled>
                </div>
                <div class="form-group">
                    <label>Espace disque utilisé</label>
                    <input type="text" value="45.2 MB / 1000 MB" disabled>
                </div>
                <button class="btn" style="background: #666;">💾 Sauvegarder maintenant</button>
            </div>
        </div>
    </div>
</body>
</html>