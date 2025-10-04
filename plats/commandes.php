<?php
session_start();
include '../connexion/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les commandes de l'utilisateur
$sql = "SELECT c.*, 
               COUNT(ci.id) as nb_items,
               GROUP_CONCAT(p.nom SEPARATOR ', ') as plats_noms
        FROM commandes c
        LEFT JOIN commande_items ci ON c.id = ci.commande_id
        LEFT JOIN plats p ON ci.plat_id = p.id
        WHERE c.utilisateur_id = ?
        GROUP BY c.id
        ORDER BY c.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);
$commandes = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Commandes - Restaurant</title>
    <link rel="stylesheet" href="../css/commandes.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <h1>📦 Mes Commandes</h1>
        
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <?php if (count($commandes) > 0): ?>
            <div class="commandes-grid">
                <?php foreach ($commandes as $commande): ?>
                    <div class="commande-card status-<?php echo $commande['statut']; ?>">
                        <div class="commande-header">
                            <div class="commande-info">
                                <h3>Commande #<?php echo $commande['numero_commande']; ?></h3>
                                <span class="commande-date"><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                            </div>
                            <div class="commande-statut <?php echo $commande['statut']; ?>">
                                <?php
                                $statuts = [
                                    'en_attente' => '⏳ En attente',
                                    'confirmee' => '✅ Confirmée',
                                    'en_preparation' => '👨‍🍳 En préparation',
                                    'pret' => '🎯 Prête',
                                    'livree' => '📦 Livrée',
                                    'annulee' => '❌ Annulée'
                                ];
                                echo $statuts[$commande['statut']];
                                ?>
                            </div>
                        </div>
                        
                        <div class="commande-details">
                            <div class="detail-item">
                                <span class="detail-label">Plats commandés:</span>
                                <span class="detail-value"><?php echo $commande['nb_items']; ?> article(s)</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Total:</span>
                                <span class="detail-value prix"><?php echo number_format($commande['total'], 2, ',', ' '); ?> FCFA</span>
                            </div>
                            <?php if ($commande['notes']): ?>
                                <div class="detail-item">
                                    <span class="detail-label">Notes:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($commande['notes']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="commande-actions">
                            <a href="details_commande.php?id=<?php echo $commande['id']; ?>" class="btn btn-primary">
                                📋 Voir les détails
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-commandes">
                <div class="empty-icon">📦</div>
                <h2>Aucune commande passée</h2>
                <p>Vous n'avez pas encore passé de commande.</p>
                <a href="../index.php" class="btn btn-primary">Découvrir le Menu</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>