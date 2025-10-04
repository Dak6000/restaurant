<?php
session_start();
include '../connexion/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion/login.php");
    exit();
}

// Mettre à jour les quantités
if (isset($_POST['update_quantite'])) {
    $plat_id = intval($_POST['plat_id']);
    $quantite = intval($_POST['quantite']);
    
    if ($quantite > 0) {
        foreach ($_SESSION['panier'] as &$item) {
            if ($item['plat_id'] == $plat_id) {
                $item['quantite'] = $quantite;
                break;
            }
        }
    }
    header("Location: ../plats/panier.php");
    exit();
}

// Supprimer un article
if (isset($_POST['supprimer'])) {
    $plat_id = intval($_POST['plat_id']);
    
    $_SESSION['panier'] = array_filter($_SESSION['panier'], function($item) use ($plat_id) {
        return $item['plat_id'] != $plat_id;
    });

    header("Location: ../plats/panier.php");
    exit();
}

// Vider le panier
if (isset($_POST['vider_panier'])) {
    unset($_SESSION['panier']);
    header("Location: ../plats/panier.php");
    exit();
}

// Passer commande
if (isset($_POST['passer_commande'])) {
    if (!empty($_SESSION['panier'])) {
        // Calculer le total
        $total = 0;
        foreach ($_SESSION['panier'] as $item) {
            $total += $item['prix'] * $item['quantite'];
        }
        
        // Générer un numéro de commande unique
        $numero_commande = 'CMD' . date('Ymd') . str_pad(mt_rand(1, 999), 3, '0', STR_PAD_LEFT);
        
        // Créer la commande
        $commande_sql = "INSERT INTO commandes (utilisateur_id, numero_commande, total, notes) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $commande_sql);
        $notes = $_POST['notes'] ?? '';
        mysqli_stmt_bind_param($stmt, "isds", $_SESSION['user_id'], $numero_commande, $total, $notes);
        
        if (mysqli_stmt_execute($stmt)) {
            $commande_id = mysqli_insert_id($conn);
            
            // Ajouter les items de commande
            foreach ($_SESSION['panier'] as $item) {
                $sous_total = $item['prix'] * $item['quantite'];
                $item_sql = "INSERT INTO commande_items (commande_id, plat_id, quantite, prix_unitaire, sous_total) VALUES (?, ?, ?, ?, ?)";
                $stmt_item = mysqli_prepare($conn, $item_sql);
                mysqli_stmt_bind_param($stmt_item, "iiidd", $commande_id, $item['plat_id'], $item['quantite'], $item['prix'], $sous_total);
                mysqli_stmt_execute($stmt_item);
            }
            
            // Vider le panier
            unset($_SESSION['panier']);
            $_SESSION['success'] = "Commande passée avec succès! Numéro: $numero_commande";
            header("Location: ../plats/commandes.php");
            exit();
        }
    }
}

$panier = $_SESSION['panier'] ?? [];
$total_panier = 0;
foreach ($panier as $item) {
    $total_panier += $item['prix'] * $item['quantite'];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panier - Restaurant</title>
    <link rel="stylesheet" href="../css/panier.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <h1>🛒 Votre Panier</h1>
        
        <?php if (empty($panier)): ?>
            <div class="panier-vide">
                <div class="empty-icon">🛒</div>
                <h2>Votre panier est vide</h2>
                <p>Découvrez nos délicieux plats et ajoutez-les à votre panier.</p>
                <a href="../index.php" class="btn btn-primary">Découvrir le Menu</a>
            </div>
        <?php else: ?>
            <div class="panier-content">
                <div class="panier-items">
                    <?php foreach ($panier as $item): ?>
                        <div class="panier-item">
                            <div class="item-image">
                                <?php if ($item['image']): ?>
                                    <img src="./images/plats/<?php echo $item['image']; ?>" alt="<?php echo htmlspecialchars($item['nom']); ?>">
                                <?php else: ?>
                                    <div class="no-image">🍽️</div>
                                <?php endif; ?>
                            </div>
                            <div class="item-info">
                                <h3><?php echo htmlspecialchars($item['nom']); ?></h3>
                                <div class="item-prix"><?php echo number_format($item['prix'], 2, ',', ' '); ?> FCFA</div>
                            </div>
                            <div class="item-actions">
                                <form method="POST" class="quantite-form">
                                    <input type="hidden" name="plat_id" value="<?php echo $item['plat_id']; ?>">
                                    <label>Quantité:</label>
                                    <input type="number" name="quantite" value="<?php echo $item['quantite']; ?>" min="1" max="10" class="quantite-input">
                                    <button type="submit" name="update_quantite" class="btn btn-update">🔄</button>
                                </form>
                                <form method="POST" class="delete-form">
                                    <input type="hidden" name="plat_id" value="<?php echo $item['plat_id']; ?>">
                                    <button type="submit" name="supprimer" class="btn btn-delete">🗑️</button>
                                </form>
                            </div>
                            <div class="item-sous-total">
                                <?php echo number_format($item['prix'] * $item['quantite'], 2, ',', ' '); ?> FCFA
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="panier-actions">
                        <form method="POST">
                            <button type="submit" name="vider_panier" class="btn btn-danger" onclick="return confirm('Vider tout le panier ?')">
                                🗑️ Vider le panier
                            </button>
                        </form>
                    </div>
                </div>
                
                <div class="panier-summary">
                    <div class="summary-card">
                        <h3>📋 Récapitulatif</h3>
                        <div class="summary-line">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($total_panier, 2, ',', ' '); ?> FCFA</span>
                        </div>
                        <div class="summary-line">
                            <span>Frais de service:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="summary-line total">
                            <span>Total:</span>
                            <span><?php echo number_format($total_panier, 2, ',', ' '); ?> FCFA</span>
                        </div>
                        
                        <form method="POST" class="commande-form">
                            <div class="form-group">
                                <label for="notes">Notes pour la commande (optionnel):</label>
                                <textarea id="notes" name="notes" rows="3" placeholder="Allergies, préférences..."></textarea>
                            </div>
                            <button type="submit" name="passer_commande" class="btn btn-primary btn-commander">
                                ✅ Passer la commande
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>