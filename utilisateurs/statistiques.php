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

// Récupérer la période (défaut: 30 derniers jours)
$period = isset($_GET['period']) ? $_GET['period'] : '30days';
$start_date = '';
$end_date = date('Y-m-d');

switch ($period) {
    case 'today':
        $start_date = date('Y-m-d');
        break;
    case '7days':
        $start_date = date('Y-m-d', strtotime('-7 days'));
        break;
    case '30days':
        $start_date = date('Y-m-d', strtotime('-30 days'));
        break;
    case '90days':
        $start_date = date('Y-m-d', strtotime('-90 days'));
        break;
    case 'this_month':
        $start_date = date('Y-m-01');
        break;
    case 'last_month':
        $start_date = date('Y-m-01', strtotime('-1 month'));
        $end_date = date('Y-m-t', strtotime('-1 month'));
        break;
    case 'this_year':
        $start_date = date('Y-01-01');
        break;
    default:
        $start_date = date('Y-m-d', strtotime('-30 days'));
}

// Filtrer les commandes par période
$commandes_periode = array_filter($commandes, function($c) use ($start_date, $end_date) {
    $commande_date = date('Y-m-d', strtotime($c['created_at']));
    return $commande_date >= $start_date && $commande_date <= $end_date;
});

// Statistiques générales
$total_commandes = count($commandes_periode);
$commandes_livrees = count(array_filter($commandes_periode, function($c) {
    return $c['statut'] == 'livree';
}));
$commandes_annulees = count(array_filter($commandes_periode, function($c) {
    return $c['statut'] == 'annulee';
}));
$commandes_en_attente = count(array_filter($commandes_periode, function($c) {
    return $c['statut'] == 'en_attente';
}));

// Chiffre d'affaires (uniquement commandes livrées)
$chiffre_affaires = array_sum(array_column(
    array_filter($commandes_periode, function($c) {
        return $c['statut'] == 'livree';
    }), 
    'total'
));

// Panier moyen (uniquement commandes livrées)
$panier_moyen = $commandes_livrees > 0 ? $chiffre_affaires / $commandes_livrees : 0;

// Clients uniques
$clients_ids = array_unique(array_column($commandes_periode, 'utilisateur_id'));
$clients_uniques = count($clients_ids);

// Commandes par statut
$statuts_counts = [
    'en_attente' => $commandes_en_attente,
    'confirmee' => count(array_filter($commandes_periode, function($c) { return $c['statut'] == 'confirmee'; })),
    'en_preparation' => count(array_filter($commandes_periode, function($c) { return $c['statut'] == 'en_preparation'; })),
    'pret' => count(array_filter($commandes_periode, function($c) { return $c['statut'] == 'pret'; })),
    'livree' => $commandes_livrees,
    'annulee' => $commandes_annulees
];

// Évolution du chiffre d'affaires (30 derniers jours)
$ca_evolution = [];
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $commandes_du_jour = array_filter($commandes, function($c) use ($date) {
        return date('Y-m-d', strtotime($c['created_at'])) == $date && $c['statut'] == 'livree';
    });
    $ca_jour = array_sum(array_column($commandes_du_jour, 'total'));
    $nb_commandes_jour = count($commandes_du_jour);
    
    $ca_evolution[] = [
        'date' => $date,
        'chiffre_affaires' => $ca_jour,
        'nb_commandes' => $nb_commandes_jour
    ];
}

// Plats les plus populaires (uniquement commandes livrées)
$plats_populaires_sql = "SELECT 
    p.nom,
    p.prix,
    SUM(ci.quantite) as total_vendu,
    SUM(ci.sous_total) as chiffre_affaires
    FROM commande_items ci
    JOIN plats p ON ci.plat_id = p.id
    JOIN commandes c ON ci.commande_id = c.id
    WHERE c.created_at BETWEEN ? AND ? 
    AND c.statut = 'livree'
    GROUP BY p.id
    ORDER BY total_vendu DESC
    LIMIT 10";
$stmt = mysqli_prepare($conn, $plats_populaires_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$plats_populaires = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Clients les plus actifs (uniquement commandes livrées)
$clients_actifs_sql = "SELECT 
    u.prenom,
    u.nom,
    u.email,
    COUNT(c.id) as nb_commandes,
    SUM(c.total) as total_depense
    FROM utilisateurs u
    JOIN commandes c ON u.id = c.utilisateur_id
    WHERE c.created_at BETWEEN ? AND ? 
    AND c.statut = 'livree'
    GROUP BY u.id
    ORDER BY total_depense DESC
    LIMIT 10";
$stmt = mysqli_prepare($conn, $clients_actifs_sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$clients_actifs = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// Heures de pointe (uniquement commandes livrées)
$heures_pointe = [];
for ($heure = 0; $heure < 24; $heure++) {
    $commandes_heure = array_filter($commandes_periode, function($c) use ($heure) {
        return date('H', strtotime($c['created_at'])) == $heure && $c['statut'] == 'livree';
    });
    $nb_commandes_heure = count($commandes_heure);
    $ca_heure = array_sum(array_column($commandes_heure, 'total'));
    
    if ($nb_commandes_heure > 0) {
        $heures_pointe[] = [
            'heure' => $heure,
            'nb_commandes' => $nb_commandes_heure,
            'chiffre_affaires' => $ca_heure
        ];
    }
}

// Trier par nombre de commandes et garder le top 5
usort($heures_pointe, function($a, $b) {
    return $b['nb_commandes'] - $a['nb_commandes'];
});
$heures_pointe = array_slice($heures_pointe, 0, 5);

// Taux de performance
$taux_livraison = $total_commandes > 0 ? ($commandes_livrees / $total_commandes) * 100 : 0;
$taux_annulation = $total_commandes > 0 ? ($commandes_annulees / $total_commandes) * 100 : 0;

// Préparer les données pour les graphiques
$dates = [];
$ca_data = [];
$commandes_data = [];

foreach ($ca_evolution as $day) {
    $dates[] = date('d/m', strtotime($day['date']));
    $ca_data[] = floatval($day['chiffre_affaires']);
    $commandes_data[] = intval($day['nb_commandes']);
}

// Données pour le graphique des statuts
$statuts_labels = [];
$statuts_data = [];
$statuts_colors = [
    'en_attente' => '#ffc107',
    'confirmee' => '#17a2b8',
    'en_preparation' => '#28a745',
    'pret' => '#007bff',
    'livree' => '#6f42c1',
    'annulee' => '#dc3545'
];

foreach ($statuts_counts as $statut => $count) {
    if ($count > 0) {
        $statuts_labels[] = ucfirst(str_replace('_', ' ', $statut));
        $statuts_data[] = intval($count);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Statistiques - Admin</title>
    <link rel="stylesheet" href="../css/statistiques.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <div class="stats-header">
            <h1>📈 Tableau de Bord des Statistiques</h1>
            <div class="period-selector">
                <form method="GET" class="period-form">
                    <label for="period">Période:</label>
                    <select name="period" id="period" onchange="this.form.submit()">
                        <option value="today" <?php echo $period == 'today' ? 'selected' : ''; ?>>Aujourd'hui</option>
                        <option value="7days" <?php echo $period == '7days' ? 'selected' : ''; ?>>7 derniers jours</option>
                        <option value="30days" <?php echo $period == '30days' ? 'selected' : ''; ?>>30 derniers jours</option>
                        <option value="90days" <?php echo $period == '90days' ? 'selected' : ''; ?>>90 derniers jours</option>
                        <option value="this_month" <?php echo $period == 'this_month' ? 'selected' : ''; ?>>Ce mois</option>
                        <option value="last_month" <?php echo $period == 'last_month' ? 'selected' : ''; ?>>Mois dernier</option>
                        <option value="this_year" <?php echo $period == 'this_year' ? 'selected' : ''; ?>>Cette année</option>
                    </select>
                </form>
                <div class="export-actions">
                    <a href="gestion_commandes.php" class="btn btn-secondary">📋 Commandes</a>
                    <button class="btn btn-success" onclick="exporterPDF()">📄 PDF</button>
                </div>
            </div>
        </div>

        <!-- Cartes de statistiques générales -->
        <div class="stats-grid">
            <div class="stat-card primary">
                <div class="stat-icon">💰</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($chiffre_affaires, 0, ',', ' '); ?> FCFA</div>
                    <div class="stat-label">Chiffre d'Affaires</div>
                    <div class="stat-subtext"><?php echo $commandes_livrees; ?> commandes livrées</div>
                </div>
            </div>

            <div class="stat-card success">
                <div class="stat-icon">📦</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo $total_commandes; ?></div>
                    <div class="stat-label">Commandes Total</div>
                    <div class="stat-subtext"><?php echo $clients_uniques; ?> clients uniques</div>
                </div>
            </div>

            <div class="stat-card warning">
                <div class="stat-icon">🛒</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($panier_moyen, 2, ',', ' '); ?> FCFA</div>
                    <div class="stat-label">Panier Moyen</div>
                    <div class="stat-subtext">Commandes livrées uniquement</div>
                </div>
            </div>

            <div class="stat-card info">
                <div class="stat-icon">📊</div>
                <div class="stat-content">
                    <div class="stat-number"><?php echo number_format($taux_livraison, 1); ?>%</div>
                    <div class="stat-label">Taux de Livraison</div>
                    <div class="stat-subtext"><?php echo number_format($taux_annulation, 1); ?>% d'annulation</div>
                </div>
            </div>
        </div>

        <!-- Graphiques principaux -->
        <div class="charts-grid">
            <!-- Évolution du chiffre d'affaires -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3>📊 Évolution du Chiffre d'Affaires</h3>
                    <span class="chart-subtitle">30 derniers jours (uniquement commandes livrées)</span>
                </div>
                <div class="chart-container">
                    <canvas id="caChart"></canvas>
                </div>
            </div>

            <!-- Répartition des commandes par statut -->
            <div class="chart-card">
                <div class="chart-header">
                    <h3>🎯 Statuts des Commandes</h3>
                    <span class="chart-subtitle">Répartition sur la période</span>
                </div>
                <div class="chart-container">
                    <canvas id="statutsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Tableaux détaillés -->
        <div class="tables-grid">
            <!-- Plats les plus populaires -->
            <div class="table-card">
                <div class="table-header">
                    <h3>🍽️ Plats les Plus Populaires</h3>
                    <span class="table-count">Top 10 (uniquement commandes livrées)</span>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Plat</th>
                                <th>Quantité</th>
                                <th>Chiffre d'Affaires</th>
                                <th>Prix Moyen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plats_populaires as $plat): ?>
                                <tr>
                                    <td class="plat-name"><?php echo htmlspecialchars($plat['nom']); ?></td>
                                    <td class="plat-quantity"><?php echo $plat['total_vendu']; ?></td>
                                    <td class="plat-ca"><?php echo number_format($plat['chiffre_affaires'], 2, ',', ' '); ?> FCFA</td>
                                    <td class="plat-price"><?php echo number_format($plat['prix'], 2, ',', ' '); ?> FCFA</td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($plats_populaires)): ?>
                                <tr>
                                    <td colspan="4" class="no-data">Aucune donnée disponible</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Clients les plus actifs -->
            <div class="table-card">
                <div class="table-header">
                    <h3>👥 Clients les Plus Actifs</h3>
                    <span class="table-count">Top 10 (uniquement commandes livrées)</span>
                </div>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Commandes</th>
                                <th>Total Dépensé</th>
                                <th>Panier Moyen</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($clients_actifs as $client): ?>
                                <tr>
                                    <td class="client-info">
                                        <div class="client-name"><?php echo htmlspecialchars($client['prenom'] . ' ' . $client['nom']); ?></div>
                                        <div class="client-email"><?php echo htmlspecialchars($client['email']); ?></div>
                                    </td>
                                    <td class="client-orders"><?php echo $client['nb_commandes']; ?></td>
                                    <td class="client-total"><?php echo number_format($client['total_depense'], 2, ',', ' '); ?> FCFA</td>
                                    <td class="client-average"><?php echo number_format(($client['total_depense'] / max(1, $client['nb_commandes'])), 2, ',', ' '); ?> FCFA</td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($clients_actifs)): ?>
                                <tr>
                                    <td colspan="4" class="no-data">Aucune donnée disponible</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Statistiques supplémentaires -->
        <div class="additional-stats">
            <div class="stats-row">
                <!-- Détails par statut -->
                <div class="stats-card">
                    <h4>📋 Détails par Statut</h4>
                    <div class="detailed-stats">
                        <?php foreach ($statuts_counts as $statut => $count): ?>
                            <?php if ($count > 0): ?>
                                <div class="stat-detail">
                                    <span class="stat-detail-label"><?php echo ucfirst(str_replace('_', ' ', $statut)); ?>:</span>
                                    <span class="stat-detail-value"><?php echo $count; ?> commandes</span>
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                        <?php if ($total_commandes == 0): ?>
                            <div class="no-data">Aucune commande sur cette période</div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Heures de pointe -->
                <div class="stats-card">
                    <h4>⏰ Heures de Pointe</h4>
                    <div class="peak-hours">
                        <?php foreach ($heures_pointe as $heure): ?>
                            <div class="peak-hour">
                                <span class="hour"><?php echo $heure['heure']; ?>h</span>
                                <span class="orders"><?php echo $heure['nb_commandes']; ?> commandes</span>
                                <span class="revenue"><?php echo number_format($heure['chiffre_affaires'], 0, ',', ' '); ?> FCFA</span>
                            </div>
                        <?php endforeach; ?>
                        <?php if (empty($heures_pointe)): ?>
                            <div class="no-data">Aucune donnée disponible</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Données pour les graphiques
        const dates = <?php echo json_encode($dates); ?>;
        const caData = <?php echo json_encode($ca_data); ?>;
        const commandesData = <?php echo json_encode($commandes_data); ?>;
        const statutsLabels = <?php echo json_encode($statuts_labels); ?>;
        const statutsData = <?php echo json_encode($statuts_data); ?>;
        const statutsColors = <?php echo json_encode(array_values($statuts_colors)); ?>;

        // Graphique d'évolution du CA
        const caCtx = document.getElementById('caChart').getContext('2d');
        const caChart = new Chart(caCtx, {
            type: 'line',
            data: {
                labels: dates,
                datasets: [
                    {
                        label: 'Chiffre d\'Affaires (FCFA)',
                        data: caData,
                        borderColor: '#8B4513',
                        backgroundColor: 'rgba(139, 69, 19, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4
                    },
                    {
                        label: 'Commandes Livrées',
                        data: commandesData,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        borderWidth: 2,
                        fill: true,
                        tension: 0.4,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Chiffre d\'Affaires (€)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Commandes Livrées'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                }
            }
        });

        // Graphique des statuts de commandes
        const statutsCtx = document.getElementById('statutsChart').getContext('2d');
        const statutsChart = new Chart(statutsCtx, {
            type: 'doughnut',
            data: {
                labels: statutsLabels,
                datasets: [{
                    data: statutsData,
                    backgroundColor: statutsColors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'bottom',
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.raw || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? Math.round((value / total) * 100) : 0;
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });

        // Fonctions d'export
        function exporterPDF() {
            alert('Fonction d\'export PDF à implémenter');
        }

        // Actualisation automatique
        function actualiserDonnees() {
            location.reload();
        }

        // Actualiser toutes les 2 minutes
        setInterval(actualiserDonnees, 120000);
    </script>
</body>
</html>