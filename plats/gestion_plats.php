<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les plats avec leurs catégories
$sql = "SELECT p.*, c.nom as categorie_nom 
        FROM plats p 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        ORDER BY p.created_at DESC";
$result = mysqli_query($conn, $sql);
$plats = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Récupérer les catégories pour les formulaires
$categories_result = mysqli_query($conn, "SELECT * FROM categories WHERE statut = 'actif'");
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Actions sur les plats
if (isset($_POST['action'])) {
    $plat_id = $_POST['plat_id'];
    
    switch ($_POST['action']) {
        case 'delete':
            $delete_sql = "DELETE FROM plats WHERE id = ?";
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "i", $plat_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'toggle_status':
            $current_status = $_POST['current_status'];
            $new_status = ($current_status == 'disponible') ? 'indisponible' : 'disponible';
            $update_sql = "UPDATE plats SET statut = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "si", $new_status, $plat_id);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'toggle_vedette':
            $current_vedette = $_POST['current_vedette'];
            $new_vedette = $current_vedette ? 0 : 1;
            $update_sql = "UPDATE plats SET en_vedette = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "ii", $new_vedette, $plat_id);
            mysqli_stmt_execute($stmt);
            break;
    }
    
    header("Location: ../plats/gestion_plats.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Plats</title>
    <link rel="stylesheet" href="../css/gestion_plats.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../plats/ajouter_plat.php" class="nav-btn">🍴 Ajouter Plat</a>
            <a href="../plats/gestion_categories.php" class="nav-btn">📁 Gestion des Catégories</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">🍽️</div>
                <div class="stat-number"><?php echo count($plats); ?></div>
                <div class="stat-label">Plats Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo count(array_filter($plats, fn($p) => $p['statut'] == 'disponible')); ?></div>
                <div class="stat-label">Plats Disponibles</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">⭐</div>
                <div class="stat-number"><?php echo count(array_filter($plats, fn($p) => $p['en_vedette'])); ?></div>
                <div class="stat-label">En Vedette</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📁</div>
                <div class="stat-number"><?php echo count($categories); ?></div>
                <div class="stat-label">Catégories</div>
            </div>
        </div>

        <div class="plats-table">
            <div class="table-header">
                <h2>📋 Liste des Plats</h2>
                <a href="../plats/ajouter_plat.php" class="btn-add">➕ Ajouter un Plat</a>
            </div>
            
            <?php if (count($plats) > 0): ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Image</th>
                                <th>Nom</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Statut</th>
                                <th>Vedette</th>
                                <th>Temps Préparation</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($plats as $plat): ?>
                                <tr>
                                    <td class="plat-image">
                                        <?php if ($plat['image']): ?>
                                            <img src="./images/plats/<?php echo $plat['image']; ?>" alt="<?php echo htmlspecialchars($plat['nom']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">🖼️</div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="plat-info">
                                        <strong><?php echo htmlspecialchars($plat['nom']); ?></strong>
                                        <small><?php echo htmlspecialchars(substr($plat['description'], 0, 50)) . '...'; ?></small>
                                    </td>
                                    <td>
                                        <span class="categorie-badge"><?php echo htmlspecialchars($plat['categorie_nom'] ?? 'Non catégorisé'); ?></span>
                                    </td>
                                    <td class="plat-prix"><?php echo number_format($plat['prix'], 2, ',', ' '); ?> FCFA</td>
                                    <td>
                                        <span class="status-badge <?php echo $plat['statut'] == 'disponible' ? 'status-disponible' : 'status-indisponible'; ?>">
                                            <?php echo $plat['statut'] == 'disponible' ? '✅ Disponible' : '❌ Indisponible'; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <form method="POST" class="inline-form">
                                            <input type="hidden" name="plat_id" value="<?php echo $plat['id']; ?>">
                                            <input type="hidden" name="current_vedette" value="<?php echo $plat['en_vedette']; ?>">
                                            <button type="submit" name="action" value="toggle_vedette" class="btn-vedette <?php echo $plat['en_vedette'] ? 'active' : ''; ?>">
                                                <?php echo $plat['en_vedette'] ? '⭐' : '☆'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td><?php echo $plat['temps_preparation']; ?> min</td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="modifier_plat.php?id=<?php echo $plat['id']; ?>" class="btn-action btn-edit">✏️</a>
                                            <form method="POST" class="inline-form">
                                                <input type="hidden" name="plat_id" value="<?php echo $plat['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $plat['statut']; ?>">
                                                <button type="submit" name="action" value="toggle_status" class="btn-action btn-status">
                                                    <?php echo $plat['statut'] == 'disponible' ? '⏸️' : '▶️'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" class="inline-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce plat ?');">
                                                <input type="hidden" name="plat_id" value="<?php echo $plat['id']; ?>">
                                                <button type="submit" name="action" value="delete" class="btn-action btn-delete">🗑️</button>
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
                    <div class="no-data-icon">🍽️</div>
                    <h3>Aucun plat trouvé</h3>
                    <p>Commencez par ajouter votre premier plat au menu.</p>
                    <a href="../plats/ajouter_plat.php" class="btn-add">➕ Ajouter un Plat</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>