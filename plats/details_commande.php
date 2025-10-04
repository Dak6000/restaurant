<?php
session_start();
include '../connexion/db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: ../connexion/login.php");
    exit();
}

// Vérifier si l'ID de commande est fourni
if (!isset($_GET['id'])) {
    header("Location: commandes.php");
    exit();
}

$commande_id = intval($_GET['id']);

// Récupérer les détails de la commande
$sql = "SELECT c.*, u.nom as user_nom, u.prenom as user_prenom, u.email as user_email, 
               u.telephone as user_telephone, u.adresse as user_adresse
        FROM commandes c 
        LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id 
        WHERE c.id = ? AND (c.utilisateur_id = ? OR ? = 'admin')";
$stmt = mysqli_prepare($conn, $sql);
$is_admin = ($_SESSION['user_status'] == 'admin') ? 'admin' : 'user';
mysqli_stmt_bind_param($stmt, "iis", $commande_id, $_SESSION['user_id'], $is_admin);
mysqli_stmt_execute($stmt);
$commande = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$commande) {
    header("Location: ../plats/commandes.php");
    exit();
}

// Récupérer les items de la commande
$items_sql = "SELECT ci.*, p.nom as plat_nom, p.description as plat_description, p.image as plat_image
              FROM commande_items ci 
              LEFT JOIN plats p ON ci.plat_id = p.id 
              WHERE ci.commande_id = ?";
$stmt_items = mysqli_prepare($conn, $items_sql);
mysqli_stmt_bind_param($stmt_items, "i", $commande_id);
mysqli_stmt_execute($stmt_items);
$items = mysqli_fetch_all(mysqli_stmt_get_result($stmt_items), MYSQLI_ASSOC);

// Actions admin sur la commande
if (isset($_POST['action']) && $_SESSION['user_status'] == 'admin') {
    switch ($_POST['action']) {
        case 'changer_statut':
            $nouveau_statut = mysqli_real_escape_string($conn, $_POST['nouveau_statut']);
            $update_sql = "UPDATE commandes SET statut = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $nouveau_statut, $commande_id);
            mysqli_stmt_execute($stmt);
            $commande['statut'] = $nouveau_statut;
            $_SESSION['success'] = "Statut de la commande mis à jour!";
            break;
            
        case 'ajouter_notes':
            $notes = mysqli_real_escape_string($conn, $_POST['notes']);
            $update_sql = "UPDATE commandes SET notes = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $notes, $commande_id);
            mysqli_stmt_execute($stmt);
            $commande['notes'] = $notes;
            $_SESSION['success'] = "Notes mises à jour!";
            break;
    }
    
    header("Location: details_commande.php?id=" . $commande_id);
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Détails de la Commande - Restaurant</title>
    <link rel="stylesheet" href="../css/details_commande.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
            </div>
        <?php endif; ?>

        <div class="commande-header">
            <div class="header-left">
                <h1>📋 Détails de la Commande</h1>
                <div class="commande-info">
                    <div class="info-item">
                        <span class="info-label">Numéro de commande:</span>
                        <span class="info-value">#<?php echo $commande['numero_commande']; ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date de commande:</span>
                        <span class="info-value"><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                    </div>
                </div>
            </div>
            <div class="header-right">
                <div class="statut-commande status-<?php echo $commande['statut']; ?>">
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
                <?php if ($_SESSION['user_status'] == 'admin'): ?>
                    <form method="POST" class="statut-form">
                        <select name="nouveau_statut" class="statut-select" onchange="this.form.submit()">
                            <option value="en_attente" <?php echo $commande['statut'] == 'en_attente' ? 'selected' : ''; ?>>⏳ En attente</option>
                            <option value="confirmee" <?php echo $commande['statut'] == 'confirmee' ? 'selected' : ''; ?>>✅ Confirmée</option>
                            <option value="en_preparation" <?php echo $commande['statut'] == 'en_preparation' ? 'selected' : ''; ?>>👨‍🍳 En préparation</option>
                            <option value="pret" <?php echo $commande['statut'] == 'pret' ? 'selected' : ''; ?>>🎯 Prête</option>
                            <option value="livree" <?php echo $commande['statut'] == 'livree' ? 'selected' : ''; ?>>📦 Livrée</option>
                            <option value="annulee" <?php echo $commande['statut'] == 'annulee' ? 'selected' : ''; ?>>❌ Annulée</option>
                        </select>
                        <input type="hidden" name="action" value="changer_statut">
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="commande-content">
            <!-- Informations client -->
            <div class="info-section">
                <h2>👤 Informations Client</h2>
                <div class="info-grid">
                    <div class="info-card">
                        <h3>Coordonnées</h3>
                        <div class="info-details">
                            <div class="detail-item">
                                <span class="detail-label">Nom:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_prenom'] . ' ' . $commande['user_nom']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Email:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_email']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Téléphone:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_telephone']); ?></span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Adresse:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($commande['user_adresse']); ?></span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="info-card">
                        <h3>📝 Notes de commande</h3>
                        <?php if ($_SESSION['user_status'] == 'admin'): ?>
                            <form method="POST" class="notes-form">
                                <textarea name="notes" rows="4" placeholder="Ajoutez des notes internes pour cette commande..."><?php echo htmlspecialchars($commande['notes'] ?? ''); ?></textarea>
                                <button type="submit" name="action" value="ajouter_notes" class="btn btn-primary">
                                    💾 Enregistrer les notes
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="notes-content">
                                <?php if (!empty($commande['notes'])): ?>
                                    <p><?php echo htmlspecialchars($commande['notes']); ?></p>
                                <?php else: ?>
                                    <p class="text-muted">Aucune note pour cette commande.</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Détails des articles -->
            <div class="items-section">
                <h2>🍽️ Articles Commandés</h2>
                <div class="items-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Article</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th>Sous-total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr class="item-row">
                                    <td class="item-info">
                                        <div class="item-image">
                                            <?php if ($item['plat_image']): ?>
                                                <img src="./images/plats/<?php echo $item['plat_image']; ?>" alt="<?php echo htmlspecialchars($item['plat_nom']); ?>">
                                            <?php else: ?>
                                                <div class="no-image">🍽️</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="item-details">
                                            <h4><?php echo htmlspecialchars($item['plat_nom']); ?></h4>
                                            <?php if ($item['plat_description']): ?>
                                                <p class="item-description"><?php echo htmlspecialchars($item['plat_description']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="item-prix"><?php echo number_format($item['prix_unitaire'], 2, ',', ' '); ?> FCFA</td>
                                    <td class="item-quantite"><?php echo $item['quantite']; ?></td>
                                    <td class="item-sous-total"><?php echo number_format($item['sous_total'], 2, ',', ' '); ?> FCFA</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Récapitulatif et Historique sur la même ligne -->
            <div class="summary-timeline-row">
                <!-- Récapitulatif -->
                <div class="summary-section">
                    <div class="summary-card">
                        <h3>💰 Récapitulatif</h3>
                        <div class="summary-line">
                            <span>Sous-total:</span>
                            <span><?php echo number_format($commande['total'], 2, ',', ' '); ?> FCFA</span>
                        </div>
                        <div class="summary-line">
                            <span>Frais de service:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="summary-line">
                            <span>Frais de livraison:</span>
                            <span>Gratuit</span>
                        </div>
                        <div class="summary-line total">
                            <span>Total:</span>
                            <span><?php echo number_format($commande['total'], 2, ',', ' '); ?> FCFA</span>
                        </div>
                        
                        <?php if ($_SESSION['user_status'] == 'admin'): ?>
                            <div class="admin-actions">
                                <button class="btn btn-warning" onclick="imprimerCommande()">🖨️ Imprimer</button>
                                <button class="btn btn-info" onclick="exporterPDF()">📄 Exporter PDF</button>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Timeline de la commande -->
                <div class="timeline-section">
                    <h2>⏱️ Historique de la commande</h2>
                    <div class="timeline">
                        <div class="timeline-item <?php echo in_array($commande['statut'], ['confirmee', 'en_preparation', 'pret', 'livree']) ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>✅ Commande confirmée</h4>
                                <span class="timeline-date"><?php echo date('d/m/Y à H:i', strtotime($commande['created_at'])); ?></span>
                                <p>La commande a été passée et confirmée.</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($commande['statut'], ['en_preparation', 'pret', 'livree']) ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>👨‍🍳 En préparation</h4>
                                <span class="timeline-date">
                                    <?php echo in_array($commande['statut'], ['en_preparation', 'pret', 'livree']) ? date('d/m/Y à H:i', strtotime($commande['updated_at'])) : 'En attente'; ?>
                                </span>
                                <p>Les chefs préparent votre commande.</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo in_array($commande['statut'], ['pret', 'livree']) ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>🎯 Prête</h4>
                                <span class="timeline-date">
                                    <?php echo in_array($commande['statut'], ['pret', 'livree']) ? date('d/m/Y à H:i', strtotime($commande['updated_at'])) : 'En attente'; ?>
                                </span>
                                <p>La commande est prête à être récupérée.</p>
                            </div>
                        </div>
                        
                        <div class="timeline-item <?php echo $commande['statut'] == 'livree' ? 'completed' : ''; ?>">
                            <div class="timeline-dot"></div>
                            <div class="timeline-content">
                                <h4>📦 Terminée</h4>
                                <span class="timeline-date">
                                    <?php echo $commande['statut'] == 'livree' ? date('d/m/Y à H:i', strtotime($commande['updated_at'])) : 'En attente'; ?>
                                </span>
                                <p>La commande a été livrée/récupérée.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="commande-actions">
            <a href="../plats/commandes.php" class="btn btn-secondary">↩️ Retour aux commandes</a>
            <?php if ($_SESSION['user_status'] == 'admin'): ?>
                <a href="../utilisateurs/gestion_commandes.php" class="btn btn-primary">📊 Gestion des commandes</a>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function imprimerCommande() {
            window.print();
        }
        
        function exporterPDF() {
            alert('Fonction d\'export PDF à implémenter');
            // Ici vous pourriez intégrer une librairie comme jsPDF
        }
        
        // Auto-submit du formulaire de statut
        document.querySelector('.statut-select')?.addEventListener('change', function() {
            this.form.submit();
        });
    </script>
</body>
</html>