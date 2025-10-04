<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les réservations avec les informations utilisateur
$sql = "SELECT r.*, u.nom as user_nom, u.prenom as user_prenom 
        FROM reservations r 
        LEFT JOIN utilisateurs u ON r.utilisateur_id = u.id 
        ORDER BY r.date_reservation DESC, r.heure_reservation DESC";
$result = mysqli_query($conn, $sql);
$reservations = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Récupérer les statistiques
$total_reservations = count($reservations);
$reservations_aujourdhui = count(array_filter($reservations, function($r) {
    return $r['date_reservation'] == date('Y-m-d');
}));
$reservations_confirmees = count(array_filter($reservations, function($r) {
    return $r['statut'] == 'confirmee';
}));
$reservations_en_attente = count(array_filter($reservations, function($r) {
    return $r['statut'] == 'en_attente';
}));

// Actions sur les réservations
if (isset($_POST['action'])) {
    $reservation_id = $_POST['reservation_id'];
    
    switch ($_POST['action']) {
        case 'confirmer':
            $update_sql = "UPDATE reservations SET statut = 'confirmee' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "i", $reservation_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'annuler':
            $update_sql = "UPDATE reservations SET statut = 'annulee' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "i", $reservation_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'terminer':
            $update_sql = "UPDATE reservations SET statut = 'terminee' WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "i", $reservation_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'supprimer':
            $delete_sql = "DELETE FROM reservations WHERE id = ?";
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "i", $reservation_id);
            mysqli_stmt_execute($stmt);
            break;
    }
    
    header("Location: ../plats/gestion_reservations.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Réservations</title>
    <link rel="stylesheet" href="../css/gestion_reservations.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../plats/ajouter_reservation.php" class="nav-btn">➕ Ajouter Réservation</a>
            <a href="../plats/calendrier_reservations.php" class="nav-btn">📆 Calendrier</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-number"><?php echo $total_reservations; ?></div>
                <div class="stat-label">Réservations Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-number"><?php echo $reservations_aujourdhui; ?></div>
                <div class="stat-label">Aujourd'hui</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo $reservations_confirmees; ?></div>
                <div class="stat-label">Confirmées</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $reservations_en_attente; ?></div>
                <div class="stat-label">En Attente</div>
            </div>
        </div>

        <div class="reservations-table">
            <div class="table-header">
                <h2>📋 Liste des Réservations</h2>
                <a href="../plats/ajouter_reservation.php" class="btn-add">➕ Ajouter une Réservation</a>
            </div>
            
            <?php if (count($reservations) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Contact</th>
                                <th>Date & Heure</th>
                                <th>Personnes</th>
                                <th>Statut</th>
                                <th>Créée par</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $reservation): ?>
                                <tr class="<?php echo $reservation['date_reservation'] == date('Y-m-d') ? 'today' : ''; ?>">
                                    <td class="client-info">
                                        <strong><?php echo htmlspecialchars($reservation['nom_client']); ?></strong>
                                    </td>
                                    <td class="contact-info">
                                        <div>📧 <?php echo htmlspecialchars($reservation['email_client']); ?></div>
                                        <div>📞 <?php echo htmlspecialchars($reservation['telephone_client']); ?></div>
                                    </td>
                                    <td class="datetime-info">
                                        <div class="date"><?php echo date('d/m/Y', strtotime($reservation['date_reservation'])); ?></div>
                                        <div class="time">🕒 <?php echo date('H:i', strtotime($reservation['heure_reservation'])); ?></div>
                                    </td>
                                    <td class="personnes">
                                        <span class="badge-personnes">👥 <?php echo $reservation['nombre_personnes']; ?></span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $reservation['statut']; ?>">
                                            <?php
                                            $statuts = [
                                                'confirmee' => '✅ Confirmée',
                                                'en_attente' => '⏳ En attente',
                                                'annulee' => '❌ Annulée',
                                                'terminee' => '🎯 Terminée'
                                            ];
                                            echo $statuts[$reservation['statut']];
                                            ?>
                                        </span>
                                    </td>
                                    <td class="created-by">
                                        <?php if ($reservation['user_nom']): ?>
                                            <?php echo htmlspecialchars($reservation['user_prenom'] . ' ' . $reservation['user_nom']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Client externe</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="notes">
                                        <?php if ($reservation['notes']): ?>
                                            <div class="notes-tooltip">
                                                <span class="notes-preview"><?php echo htmlspecialchars(substr($reservation['notes'], 0, 30)) . '...'; ?></span>
                                                <div class="tooltip-text"><?php echo htmlspecialchars($reservation['notes']); ?></div>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if ($reservation['statut'] == 'en_attente'): ?>
                                                <form method="POST" class="inline-form">
                                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                    <button type="submit" name="action" value="confirmer" class="btn-action btn-confirm" title="Confirmer">
                                                        ✅
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if (in_array($reservation['statut'], ['en_attente', 'confirmee'])): ?>
                                                <form method="POST" class="inline-form">
                                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                    <button type="submit" name="action" value="annuler" class="btn-action btn-cancel" title="Annuler">
                                                        ❌
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <?php if ($reservation['statut'] == 'confirmee'): ?>
                                                <form method="POST" class="inline-form">
                                                    <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                    <button type="submit" name="action" value="terminer" class="btn-action btn-complete" title="Terminer">
                                                        🎯
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette réservation ?');">
                                                <input type="hidden" name="reservation_id" value="<?php echo $reservation['id']; ?>">
                                                <button type="submit" name="action" value="supprimer" class="btn-action btn-delete" title="Supprimer">
                                                    🗑️
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📅</div>
                    <h3>Aucune réservation trouvée</h3>
                    <p>Commencez par ajouter votre première réservation.</p>
                    <a href="../plats/ajouter_reservation.php" class="btn-add">➕ Ajouter une Réservation</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>