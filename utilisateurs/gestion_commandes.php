<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer toutes les commandes avec informations utilisateur
$sql = "SELECT c.*, u.nom as user_nom, u.prenom as user_prenom, u.email as user_email,
               COUNT(ci.id) as nb_items,
               SUM(ci.sous_total) as total_items
        FROM commandes c 
        LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id 
        LEFT JOIN commande_items ci ON c.id = ci.commande_id
        GROUP BY c.id
        ORDER BY c.created_at DESC";
$result = mysqli_query($conn, $sql);
$commandes = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Récupérer les statistiques
$total_commandes = count($commandes);
$commandes_aujourdhui = count(array_filter($commandes, function($c) {
    return date('Y-m-d', strtotime($c['created_at'])) == date('Y-m-d');
}));
$commandes_en_attente = count(array_filter($commandes, function($c) {
    return $c['statut'] == 'en_attente';
}));
$chiffre_affaires = array_sum(array_column($commandes, 'total'));

// Actions sur les commandes
if (isset($_POST['action'])) {
    $commande_id = $_POST['commande_id'];
    
    switch ($_POST['action']) {
        case 'changer_statut':
            $nouveau_statut = mysqli_real_escape_string($conn, $_POST['nouveau_statut']);
            $update_sql = "UPDATE commandes SET statut = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $nouveau_statut, $commande_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'supprimer':
            // Supprimer d'abord les items de la commande
            $delete_items_sql = "DELETE FROM commande_items WHERE commande_id = ?";
            $stmt = mysqli_prepare($conn, $delete_items_sql);
            mysqli_stmt_bind_param($stmt, "i", $commande_id);
            mysqli_stmt_execute($stmt);
            
            // Puis supprimer la commande
            $delete_sql = "DELETE FROM commandes WHERE id = ?";
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "i", $commande_id);
            mysqli_stmt_execute($stmt);
            break;
    }
    
    header("Location: gestion_commandes.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Commandes - Admin</title>
    <link rel="stylesheet" href="../css/gestion_commandes.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <div class="admin-header">
            <h1>📊 Gestion des Commandes</h1>
            <a href="admin_dashboard.php" class="btn btn-primary">📊 Tableau de bord</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">📦</div>
                <div class="stat-number"><?php echo $total_commandes; ?></div>
                <div class="stat-label">Commandes Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📅</div>
                <div class="stat-number"><?php echo $commandes_aujourdhui; ?></div>
                <div class="stat-label">Aujourd'hui</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⏳</div>
                <div class="stat-number"><?php echo $commandes_en_attente; ?></div>
                <div class="stat-label">En Attente</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">💰</div>
                <div class="stat-number"><?php echo number_format($chiffre_affaires, 0, ',', ' '); ?> FCFA</div>
                <div class="stat-label">Chiffre d'Affaires</div>
            </div>
        </div>

        <div class="commandes-table">
            <div class="table-header">
                <h2>📋 Liste des Commandes</h2>
                <div class="table-actions">
                    <button class="btn btn-primary" onclick="filtrerCommandes()">🔍 Filtrer</button>
                    <button class="btn btn-success" onclick="exporterCommandes()">📄 Exporter</button>
                </div>
            </div>
            
            <?php if (count($commandes) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Numéro</th>
                                <th>Client</th>
                                <th>Date</th>
                                <th>Articles</th>
                                <th>Total</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($commandes as $commande): ?>
                                <tr class="commande-row <?php echo $commande['statut']; ?>">
                                    <td class="commande-numero">
                                        <strong>#<?php echo $commande['numero_commande']; ?></strong>
                                    </td>
                                    <td class="client-info">
                                        <div class="client-name"><?php echo htmlspecialchars($commande['user_prenom'] . ' ' . $commande['user_nom']); ?></div>
                                        <div class="client-email">📧 <?php echo htmlspecialchars($commande['user_email']); ?></div>
                                    </td>
                                    <td class="commande-date">
                                        <div class="date"><?php echo date('d/m/Y', strtotime($commande['created_at'])); ?></div>
                                        <div class="time">🕒 <?php echo date('H:i', strtotime($commande['created_at'])); ?></div>
                                    </td>
                                    <td class="commande-items">
                                        <span class="items-count"><?php echo $commande['nb_items']; ?> article(s)</span>
                                    </td>
                                    <td class="commande-total">
                                        <strong><?php echo number_format($commande['total'], 2, ',', ' '); ?> FCFA</strong>
                                    </td>
                                    <td class="commande-statut">
                                        <form method="POST" class="statut-form">
                                            <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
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
                                    </td>
                                    <td class="commande-actions">
                                        <div class="action-buttons">
                                            <a href="../plats/details_commande.php?id=<?php echo $commande['id']; ?>" class="btn-action btn-view" title="Voir détails">
                                                👁️
                                            </a>
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette commande ? Cette action est irréversible.');">
                                                <input type="hidden" name="commande_id" value="<?php echo $commande['id']; ?>">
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
                    <div class="no-data-icon">📦</div>
                    <h3>Aucune commande trouvée</h3>
                    <p>Il n'y a pas encore de commandes passées sur le site.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Filtres (cachés par défaut) -->
        <div class="filters-panel" id="filtersPanel" style="display: none;">
            <h3>🔍 Filtres des Commandes</h3>
            <div class="filters-grid">
                <div class="filter-group">
                    <label for="filter_statut">Statut:</label>
                    <select id="filter_statut">
                        <option value="">Tous les statuts</option>
                        <option value="en_attente">⏳ En attente</option>
                        <option value="confirmee">✅ Confirmée</option>
                        <option value="en_preparation">👨‍🍳 En préparation</option>
                        <option value="pret">🎯 Prête</option>
                        <option value="livree">📦 Livrée</option>
                        <option value="annulee">❌ Annulée</option>
                    </select>
                </div>
                <div class="filter-group">
                    <label for="filter_date">Date:</label>
                    <input type="date" id="filter_date">
                </div>
                <div class="filter-group">
                    <label for="filter_client">Client:</label>
                    <input type="text" id="filter_client" placeholder="Nom du client">
                </div>
                <div class="filter-actions">
                    <button class="btn btn-primary" onclick="appliquerFiltres()">✅ Appliquer</button>
                    <button class="btn btn-secondary" onclick="reinitialiserFiltres()">🔄 Réinitialiser</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        function filtrerCommandes() {
            const panel = document.getElementById('filtersPanel');
            panel.style.display = panel.style.display === 'none' ? 'block' : 'none';
        }
        
        function appliquerFiltres() {
            const statut = document.getElementById('filter_statut').value;
            const date = document.getElementById('filter_date').value;
            const client = document.getElementById('filter_client').value.toLowerCase();
            
            const rows = document.querySelectorAll('.commande-row');
            
            rows.forEach(row => {
                let show = true;
                
                // Filtre par statut
                if (statut && !row.classList.contains(statut)) {
                    show = false;
                }
                
                // Filtre par date
                if (date) {
                    const rowDate = row.querySelector('.date').textContent;
                    const filterDate = new Date(date).toLocaleDateString('fr-FR');
                    if (rowDate !== filterDate) {
                        show = false;
                    }
                }
                
                // Filtre par client
                if (client) {
                    const clientName = row.querySelector('.client-name').textContent.toLowerCase();
                    if (!clientName.includes(client)) {
                        show = false;
                    }
                }
                
                row.style.display = show ? '' : 'none';
            });
            
            document.getElementById('filtersPanel').style.display = 'none';
        }
        
        function reinitialiserFiltres() {
            document.getElementById('filter_statut').value = '';
            document.getElementById('filter_date').value = '';
            document.getElementById('filter_client').value = '';
            
            const rows = document.querySelectorAll('.commande-row');
            rows.forEach(row => row.style.display = '');
        }
        
        function exporterCommandes() {
            alert('Fonction d\'export à implémenter (CSV/Excel)');
            // Ici vous pourriez ajouter une fonction pour exporter en CSV ou Excel
        }
    </script>
</body>
</html>