<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Traitement du formulaire d'ajout
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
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
        $insert_sql = "INSERT INTO categories (nom, description, created_at) VALUES (?, ?, NOW())";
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

// Récupérer toutes les catégories existantes
$categories_sql = "SELECT * FROM categories ORDER BY nom";
$categories_result = mysqli_query($conn, $categories_sql);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Catégories - Admin</title>
    <link rel="stylesheet" href="../css/gestion_categories.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container main-container">
        <div class="admin-header">
            <h1>🏷️ Gestion des Catégories</h1>
            <div class="header-actions">
                <a href="gestion_plats.php" class="btn btn-secondary">🍽️ Gestion Plats</a>
                <a href="admin_dashboard.php" class="btn btn-info">📊 Tableau de Bord</a>
            </div>
        </div>

        <div class="categories-grid">
            <!-- Formulaire d'ajout -->
            <div class="form-card">
                <h2>➕ Ajouter une Catégorie</h2>
                <?php if (isset($erreur)): ?>
                    <div class="alert alert-error"><?php echo $erreur; ?></div>
                <?php endif; ?>
                <?php if (isset($success)): ?>
                    <div class="alert alert-success"><?php echo $success; ?></div>
                <?php endif; ?>
                
                <form method="POST" class="category-form">
                    <div class="form-group">
                        <label for="nom">Nom de la catégorie *</label>
                        <input type="text" id="nom" name="nom" value="<?php echo $_POST['nom'] ?? ''; ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Description de la catégorie..."><?php echo $_POST['description'] ?? ''; ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">➕ Ajouter la Catégorie</button>
                </form>
            </div>

            <!-- Liste des catégories existantes -->
            <div class="list-card">
                <h2>📋 Catégories Existantes</h2>
                <?php if (count($categories) > 0): ?>
                    <div class="categories-list">
                        <?php foreach ($categories as $categorie): ?>
                            <div class="categorie-item">
                                <div class="categorie-info">
                                    <h4><?php echo htmlspecialchars($categorie['nom']); ?></h4>
                                    <?php if (!empty($categorie['description'])): ?>
                                        <p class="categorie-desc"><?php echo htmlspecialchars($categorie['description']); ?></p>
                                    <?php endif; ?>
                                    <small>Créée le : <?php echo date('d/m/Y', strtotime($categorie['created_at'])); ?></small>
                                </div>
                                <div class="categorie-actions">
                                    <a href="modifier_categorie.php?id=<?php echo $categorie['id']; ?>" class="btn-action btn-edit" title="Modifier">
                                        ✏️
                                    </a>
                                    <form method="POST" action="supprimer_categorie.php" class="inline-form" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ? Les plats associés deviendront sans catégorie.');">
                                        <input type="hidden" name="id" value="<?php echo $categorie['id']; ?>">
                                        <button type="submit" class="btn-action btn-delete" title="Supprimer">
                                            🗑️
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <div class="no-data-icon">🏷️</div>
                        <h3>Aucune catégorie</h3>
                        <p>Commencez par ajouter votre première catégorie.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Validation du formulaire
        document.querySelector('.category-form').addEventListener('submit', function(e) {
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
    </script>
</body>
</html>