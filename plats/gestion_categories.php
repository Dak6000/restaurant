<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Traitement de l'ajout de catégorie
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['ajouter'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    // Vérifier si la catégorie existe déjà
    $check_sql = "SELECT id FROM categories WHERE nom = ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "s", $nom);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $erreur = "Cette catégorie existe déjà !";
    } else {
        // Insérer la nouvelle catégorie
        $insert_sql = "INSERT INTO categories (nom, description, statut, created_at) VALUES (?, ?, 'actif', NOW())";
        $stmt = mysqli_prepare($conn, $insert_sql);
        mysqli_stmt_bind_param($stmt, "ss", $nom, $description);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Catégorie ajoutée avec succès !";
            $_POST = array(); // Vider le formulaire
        } else {
            $erreur = "Erreur lors de l'ajout de la catégorie : " . mysqli_error($conn);
        }
    }
}

// Traitement de la modification de catégorie
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier'])) {
    $id = intval($_POST['id']);
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    
    // Vérifier si une autre catégorie a déjà ce nom
    $check_sql = "SELECT id FROM categories WHERE nom = ? AND id != ?";
    $stmt = mysqli_prepare($conn, $check_sql);
    mysqli_stmt_bind_param($stmt, "si", $nom, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_store_result($stmt);
    
    if (mysqli_stmt_num_rows($stmt) > 0) {
        $erreur = "Une autre catégorie avec ce nom existe déjà !";
    } else {
        // Mettre à jour la catégorie
        $update_sql = "UPDATE categories SET nom = ?, description = ?, updated_at = NOW() WHERE id = ?";
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "ssi", $nom, $description, $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Catégorie modifiée avec succès !";
        } else {
            $erreur = "Erreur lors de la modification : " . mysqli_error($conn);
        }
    }
}

// Traitement de la suppression de catégorie
if (isset($_GET['supprimer'])) {
    $id = intval($_GET['supprimer']);
    
    // Vérifier s'il y a des plats dans cette catégorie
    $check_plats_sql = "SELECT COUNT(*) as nb_plats FROM plats WHERE categorie_id = ?";
    $stmt = mysqli_prepare($conn, $check_plats_sql);
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $data = mysqli_fetch_assoc($result);
    
    if ($data['nb_plats'] > 0) {
        $erreur = "Impossible de supprimer cette catégorie : " . $data['nb_plats'] . " plat(s) y sont associé(s).";
    } else {
        // Supprimer la catégorie
        $delete_sql = "DELETE FROM categories WHERE id = ?";
        $stmt = mysqli_prepare($conn, $delete_sql);
        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Catégorie supprimée avec succès !";
        } else {
            $erreur = "Erreur lors de la suppression : " . mysqli_error($conn);
        }
    }
}

// Récupérer toutes les catégories avec le nombre de plats
$categories_sql = "SELECT c.*, COUNT(p.id) as nb_plats 
                   FROM categories c 
                   LEFT JOIN plats p ON c.id = p.categorie_id 
                   GROUP BY c.id 
                   ORDER BY c.created_at DESC";
$categories_result = mysqli_query($conn, $categories_sql);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Catégorie à modifier (si ID fourni)
$categorie_a_modifier = null;
if (isset($_GET['modifier'])) {
    $id = intval($_GET['modifier']);
    foreach ($categories as $categorie) {
        if ($categorie['id'] == $id) {
            $categorie_a_modifier = $categorie;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories</title>
    <link rel="stylesheet" href="../css/gestion_categories.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../plats/gestion_plats.php" class="nav-btn">🍽️ Plats</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-icon">📁</div>
                <div class="stat-number"><?php echo count($categories); ?></div>
                <div class="stat-label">Catégories Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">✅</div>
                <div class="stat-number"><?php echo count(array_filter($categories, fn($c) => $c['statut'] == 'actif')); ?></div>
                <div class="stat-label">Catégories Actives</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">🍽️</div>
                <div class="stat-number"><?php echo array_sum(array_column($categories, 'nb_plats')); ?></div>
                <div class="stat-label">Plats Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon">📊</div>
                <div class="stat-number">
                    <?php 
                    $moyenne = count($categories) > 0 ? array_sum(array_column($categories, 'nb_plats')) / count($categories) : 0;
                    echo number_format($moyenne, 1);
                    ?>
                </div>
                <div class="stat-label">Plats/Catégorie</div>
            </div>
        </div>

        <!-- Messages d'alerte -->
        <?php if (isset($erreur)): ?>
            <div class="alert alert-error">
                ❌ <?php echo $erreur; ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($success)): ?>
            <div class="alert alert-success">
                ✅ <?php echo $success; ?>
            </div>
        <?php endif; ?>

        <div class="categories-content">
            <!-- Formulaire d'ajout/modification -->
            <div class="form-section">
                <h2><?php echo $categorie_a_modifier ? '✏️ Modifier la Catégorie' : '➕ Ajouter une Catégorie'; ?></h2>
                
                <form method="POST" class="category-form">
                    <?php if ($categorie_a_modifier): ?>
                        <input type="hidden" name="id" value="<?php echo $categorie_a_modifier['id']; ?>">
                    <?php endif; ?>
                    
                    <div class="form-group">
                        <label for="nom">Nom de la catégorie *</label>
                        <input type="text" id="nom" name="nom" 
                               value="<?php echo $categorie_a_modifier ? htmlspecialchars($categorie_a_modifier['nom']) : ($_POST['nom'] ?? ''); ?>" 
                               required
                               placeholder="Ex: Entrées, Plats principaux...">
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" 
                                  placeholder="Description de la catégorie..."><?php echo $categorie_a_modifier ? htmlspecialchars($categorie_a_modifier['description'] ?? '') : ($_POST['description'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <?php if ($categorie_a_modifier): ?>
                            <button type="submit" name="modifier" class="btn-modifier">💾 Enregistrer</button>
                            <a href="gestion_categories.php" class="btn-annuler">❌ Annuler</a>
                        <?php else: ?>
                            <button type="submit" name="ajouter" class="btn-add">➕ Ajouter la Catégorie</button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>

            <!-- Liste des catégories -->
            <div class="categories-table">
                <div class="table-header">
                    <h2>📋 Liste des Catégories</h2>
                    <div class="table-actions">
                        <span class="table-count"><?php echo count($categories); ?> catégorie(s)</span>
                    </div>
                </div>
                
                <?php if (count($categories) > 0): ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Nom</th>
                                    <th>Description</th>
                                    <th>Plats</th>
                                    <th>Statut</th>
                                    <th>Création</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($categories as $categorie): ?>
                                    <tr class="<?php echo $categorie_a_modifier && $categorie_a_modifier['id'] == $categorie['id'] ? 'editing' : ''; ?>">
                                        <td class="categorie-info">
                                            <strong><?php echo htmlspecialchars($categorie['nom']); ?></strong>
                                        </td>
                                        <td>
                                            <span class="categorie-desc"><?php echo htmlspecialchars($categorie['description'] ?? 'Aucune description'); ?></span>
                                        </td>
                                        <td>
                                            <span class="plats-count"><?php echo $categorie['nb_plats']; ?> plat(s)</span>
                                        </td>
                                        <td>
                                            <span class="status-badge <?php echo $categorie['statut'] == 'actif' ? 'status-actif' : 'status-inactif'; ?>">
                                                <?php echo $categorie['statut'] == 'actif' ? '✅ Actif' : '❌ Inactif'; ?>
                                            </span>
                                        </td>
                                        <td class="creation-date">
                                            <?php echo date('d/m/Y', strtotime($categorie['created_at'])); ?>
                                        </td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="gestion_categories.php?modifier=<?php echo $categorie['id']; ?>" class="btn-action btn-edit">✏️</a>
                                                <?php if ($categorie['nb_plats'] == 0): ?>
                                                    <a href="gestion_categories.php?supprimer=<?php echo $categorie['id']; ?>" 
                                                       class="btn-action btn-delete"
                                                       onclick="return confirm('Êtes-vous sûr de vouloir supprimer la catégorie \"<?php echo addslashes($categorie['nom']); ?>\" ?')">
                                                        🗑️
                                                    </a>
                                                <?php else: ?>
                                                    <span class="btn-action btn-disabled" title="Impossible de supprimer - plats associés">
                                                        🔒
                                                    </span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <div class="no-data-icon">📁</div>
                        <h3>Aucune catégorie trouvée</h3>
                        <p>Commencez par ajouter votre première catégorie.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Validation du formulaire
        document.querySelector('.category-form')?.addEventListener('submit', function(e) {
            const nom = document.getElementById('nom').value.trim();
            
            if (nom === '') {
                e.preventDefault();
                alert('Veuillez saisir un nom pour la catégorie.');
                return false;
            }
            
            if (nom.length < 2) {
                e.preventDefault();
                alert('Le nom de la catégorie doit contenir au moins 2 caractères.');
                return false;
            }
        });

        // Auto-focus sur le champ nom quand on modifie
        <?php if ($categorie_a_modifier): ?>
            document.getElementById('nom').focus();
        <?php endif; ?>

        // Scroll vers le formulaire quand on modifie
        <?php if ($categorie_a_modifier): ?>
            document.querySelector('.form-section').scrollIntoView({ behavior: 'smooth' });
        <?php endif; ?>
    </script>
</body>
</html>