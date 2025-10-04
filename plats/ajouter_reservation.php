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
    $nom_client = mysqli_real_escape_string($conn, $_POST['nom_client']);
    $email_client = mysqli_real_escape_string($conn, $_POST['email_client']);
    $telephone_client = mysqli_real_escape_string($conn, $_POST['telephone_client']);
    $date_reservation = mysqli_real_escape_string($conn, $_POST['date_reservation']);
    $heure_reservation = mysqli_real_escape_string($conn, $_POST['heure_reservation']);
    $nombre_personnes = intval($_POST['nombre_personnes']);
    $statut = mysqli_real_escape_string($conn, $_POST['statut']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);

    // Validation
    $errors = [];

    if (empty($nom_client)) {
        $errors[] = "Le nom du client est obligatoire.";
    }

    if (empty($email_client) || !filter_var($email_client, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email du client est invalide.";
    }

    if (empty($date_reservation)) {
        $errors[] = "La date de réservation est obligatoire.";
    }

    if (empty($heure_reservation)) {
        $errors[] = "L'heure de réservation est obligatoire.";
    }

    if ($nombre_personnes < 1 || $nombre_personnes > 20) {
        $errors[] = "Le nombre de personnes doit être entre 1 et 20.";
    }

    // Vérifier si la date n'est pas dans le passé
    $date_time_reservation = $date_reservation . ' ' . $heure_reservation;
    if (strtotime($date_time_reservation) < time()) {
        $errors[] = "La date et l'heure de réservation ne peuvent pas être dans le passé.";
    }

    if (empty($errors)) {
        // Insertion
        $sql = "INSERT INTO reservations (utilisateur_id, nom_client, email_client, telephone_client, date_reservation, heure_reservation, nombre_personnes, statut, notes) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "isssssiss", $_SESSION['user_id'], $nom_client, $email_client, $telephone_client, $date_reservation, $heure_reservation, $nombre_personnes, $statut, $notes);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Réservation créée avec succès!";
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
    <title>Ajouter une Réservation</title>
    <link rel="stylesheet" href="../css/ajouter_reservation.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../plats/gestion_reservations.php" class="nav-btn">📅 Gestion des Réservations</a>
            <a href="../plats/calendrier_reservations.php" class="nav-btn">📆 Calendrier</a>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" class="reservation-form">
                <h2>📋 Informations de la Réservation</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom_client">Nom du client *</label>
                        <input type="text" id="nom_client" name="nom_client" required value="<?php echo isset($_POST['nom_client']) ? htmlspecialchars($_POST['nom_client']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="email_client">Email *</label>
                        <input type="email" id="email_client" name="email_client" required value="<?php echo isset($_POST['email_client']) ? htmlspecialchars($_POST['email_client']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="telephone_client">Téléphone *</label>
                        <input type="tel" id="telephone_client" name="telephone_client" required value="<?php echo isset($_POST['telephone_client']) ? htmlspecialchars($_POST['telephone_client']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="date_reservation">Date de réservation *</label>
                        <input type="date" id="date_reservation" name="date_reservation" required value="<?php echo isset($_POST['date_reservation']) ? htmlspecialchars($_POST['date_reservation']) : ''; ?>" min="<?php echo date('Y-m-d'); ?>">
                    </div>

                    <div class="form-group">
                        <label for="heure_reservation">Heure de réservation *</label>
                        <select id="heure_reservation" name="heure_reservation" required>
                            <option value="">Sélectionnez une heure</option>
                            <?php
                            // Générer les créneaux horaires
                            $heures = [];
                            for ($h = 11; $h <= 22; $h++) {
                                for ($m = 0; $m < 60; $m += 30) {
                                    $heure = sprintf('%02d:%02d', $h, $m);
                                    $heures[] = $heure;
                                }
                            }
                            foreach ($heures as $heure): ?>
                                <option value="<?php echo $heure; ?>" <?php echo (isset($_POST['heure_reservation']) && $_POST['heure_reservation'] == $heure) ? 'selected' : ''; ?>>
                                    <?php echo $heure; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="nombre_personnes">Nombre de personnes *</label>
                        <select id="nombre_personnes" name="nombre_personnes" required>
                            <option value="">Sélectionnez</option>
                            <?php for ($i = 1; $i <= 20; $i++): ?>
                                <option value="<?php echo $i; ?>" <?php echo (isset($_POST['nombre_personnes']) && $_POST['nombre_personnes'] == $i) ? 'selected' : ''; ?>>
                                    <?php echo $i; ?> personne<?php echo $i > 1 ? 's' : ''; ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="en_attente" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'en_attente') ? 'selected' : 'selected'; ?>>⏳ En attente</option>
                            <option value="confirmee" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'confirmee') ? 'selected' : ''; ?>>✅ Confirmée</option>
                            <option value="annulee" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'annulee') ? 'selected' : ''; ?>>❌ Annulée</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="notes">Notes (optionnel)</label>
                        <textarea id="notes" name="notes" rows="4" placeholder="Allergies, préférences de table, occasion spéciale..."><?php echo isset($_POST['notes']) ? htmlspecialchars($_POST['notes']) : ''; ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="submit" class="btn btn-primary">➕ Créer la réservation</button>
                    <a href="../plats/gestion_reservations.php" class="btn btn-secondary">↩️ Retour à la liste</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Mettre à jour la date minimale pour aujourd'hui
        document.getElementById('date_reservation').min = new Date().toISOString().split('T')[0];
    </script>
</body>
</html>