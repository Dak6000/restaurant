<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Vérifier l'ID du plat
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: gestion_plats.php");
    exit();
}

$plat_id = intval($_GET['id']);

// Récupérer les informations du plat
$sql = "SELECT p.*, c.nom as categorie_nom 
        FROM plats p 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        WHERE p.id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $plat_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$plat = mysqli_fetch_assoc($result);

if (!$plat) {
    header("Location: gestion_plats.php");
    exit();
}

// Récupérer les catégories pour le select
$categories_sql = "SELECT * FROM categories WHERE statut = 'actif' ORDER BY nom";
$categories_result = mysqli_query($conn, $categories_sql);
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

$success = '';
$error = '';

// Traitement du formulaire de modification
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['modifier'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $prix = floatval($_POST['prix']);
    $categorie_id = !empty($_POST['categorie_id']) ? intval($_POST['categorie_id']) : NULL;
    $ingredients = mysqli_real_escape_string($conn, $_POST['ingredients']);
    $temps_preparation = intval($_POST['temps_preparation']);
    $statut = mysqli_real_escape_string($conn, $_POST['statut']);
    $en_vedette = isset($_POST['en_vedette']) ? 1 : 0;

    // Validation
    $errors = [];

    if (empty($nom)) {
        $errors[] = "Le nom du plat est obligatoire.";
    }

    if ($prix <= 0) {
        $errors[] = "Le prix doit être supérieur à 0.";
    }

    // Gestion de l'upload d'image
    $image_name = $plat['image'];
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        $file_type = $_FILES['image']['type'];
        
        if (in_array($file_type, $allowed_types)) {
            $image_name = uniqid() . '_' . $_FILES['image']['name'];
            $upload_dir = './images/plats/';
            
            // Créer le dossier s'il n'existe pas
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            // Supprimer l'ancienne image si elle existe
            if (!empty($plat['image']) && file_exists($upload_dir . $plat['image'])) {
                unlink($upload_dir . $plat['image']);
            }
            
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        } else {
            $errors[] = "Le format d'image n'est pas supporté. Utilisez JPEG, PNG ou GIF.";
        }
    }

    if (empty($errors)) {
        // Mise à jour
        $update_sql = "UPDATE plats SET 
                        nom = ?, 
                        description = ?, 
                        prix = ?, 
                        image = ?, 
                        categorie_id = ?, 
                        ingredients = ?, 
                        temps_preparation = ?, 
                        statut = ?, 
                        en_vedette = ?,
                        updated_at = NOW()
                      WHERE id = ?";
        
        $stmt = mysqli_prepare($conn, $update_sql);
        mysqli_stmt_bind_param($stmt, "ssdsisissi", 
            $nom, $description, $prix, $image_name, $categorie_id, 
            $ingredients, $temps_preparation, $statut, $en_vedette, $plat_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Plat modifié avec succès!";
            // Mettre à jour les données affichées
            $plat['nom'] = $nom;
            $plat['description'] = $description;
            $plat['prix'] = $prix;
            $plat['categorie_id'] = $categorie_id;
            $plat['ingredients'] = $ingredients;
            $plat['temps_preparation'] = $temps_preparation;
            $plat['statut'] = $statut;
            $plat['en_vedette'] = $en_vedette;
            $plat['image'] = $image_name;
            
            header("Location: gestion_plats.php");
            exit();
        } else {
            $errors[] = "Erreur lors de la modification: " . mysqli_error($conn);
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un Plat</title>
    <link rel="stylesheet" href="../css/ajouter_plat.css">
</head>
<body>
    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="gestion_plats.php" class="nav-btn">🍽️ Gestion des Plats</a>
            <a href="ajouter_plat.php" class="nav-btn">➕ Ajouter Plat</a>
            <a href="../plats/gestion_categories.php" class="nav-btn">📁 Catégories</a>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="success">✅ <?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error">❌ <?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="plat-form">
                <h2>✏️ Modifier le Plat</h2>
                
                <div class="form-grid">
                    <div class="form-group full-width">
                        <label for="nom">Nom du plat *</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo htmlspecialchars($plat['nom']); ?>">
                    </div>

                    <div class="form-group full-width">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="3" required><?php echo htmlspecialchars($plat['description']); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="prix">Prix (FCFA) *</label>
                        <input type="number" id="prix" name="prix" step="0.01" min="0" required value="<?php echo number_format($plat['prix'], 2, '.', ''); ?>">
                    </div>

                    <div class="form-group">
                        <label for="categorie_id">Catégorie</label>
                        <select id="categorie_id" name="categorie_id">
                            <option value="">Sans catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" <?php echo ($plat['categorie_id'] == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="temps_preparation">Temps de préparation (min)</label>
                        <input type="number" id="temps_preparation" name="temps_preparation" min="0" value="<?php echo $plat['temps_preparation']; ?>">
                    </div>

                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="disponible" <?php echo ($plat['statut'] == 'disponible') ? 'selected' : ''; ?>>Disponible</option>
                            <option value="indisponible" <?php echo ($plat['statut'] == 'indisponible') ? 'selected' : ''; ?>>Indisponible</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="ingredients">Ingrédients</label>
                        <textarea id="ingredients" name="ingredients" rows="4" placeholder="Listez les ingrédients principaux..."><?php echo htmlspecialchars($plat['ingredients'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="image">Image du plat</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <div class="info-text">Formats supportés: JPEG, PNG, GIF (max 2MB). Laisser vide pour conserver l'image actuelle.</div>
                        
                        <!-- Aperçu de l'image actuelle -->
                        <?php if (!empty($plat['image'])): ?>
                            <div class="current-image">
                                <p><strong>Image actuelle :</strong></p>
                                <div class="image-preview">
                                    <img src="./images/plats/<?php echo $plat['image']; ?>" alt="<?php echo htmlspecialchars($plat['nom']); ?>" style="max-width: 200px; max-height: 150px;">
                                    <div class="image-info">
                                        <small><?php echo $plat['image']; ?></small>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="en_vedette" value="1" <?php echo $plat['en_vedette'] ? 'checked' : ''; ?>>
                            <span class="checkmark"></span>
                            Mettre en vedette ⭐
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="modifier" class="btn btn-primary">💾 Enregistrer les modifications</button>
                    <a href="gestion_plats.php" class="btn btn-secondary">↩️ Retour à la liste</a>
                </div>
            </form>

            <!-- Informations supplémentaires -->
            <div class="info-card">
                <h3>📊 Informations du Plat</h3>
                <div class="info-item">
                    <strong>ID :</strong> <?php echo $plat['id']; ?>
                </div>
                <div class="info-item">
                    <strong>Créé le :</strong> <?php echo date('d/m/Y à H:i', strtotime($plat['created_at'])); ?>
                </div>
                <div class="info-item">
                    <strong>Dernière modification :</strong> 
                    <?php echo isset($plat['updated_at']) ? date('d/m/Y à H:i', strtotime($plat['updated_at'])) : 'Jamais modifié'; ?>
                </div>
                <div class="info-item">
                    <strong>Catégorie actuelle :</strong> 
                    <?php echo $plat['categorie_nom'] ? htmlspecialchars($plat['categorie_nom']) : 'Aucune'; ?>
                </div>
                <div class="info-item">
                    <strong>Statut :</strong> 
                    <span class="status-badge <?php echo $plat['statut'] == 'disponible' ? 'status-disponible' : 'status-indisponible'; ?>">
                        <?php echo $plat['statut'] == 'disponible' ? '✅ Disponible' : '❌ Indisponible'; ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>En vedette :</strong> 
                    <?php echo $plat['en_vedette'] ? '⭐ Oui' : '☆ Non'; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Aperçu de la nouvelle image
        document.getElementById('image').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    // Créer ou mettre à jour l'aperçu
                    let preview = document.querySelector('.new-image-preview');
                    if (!preview) {
                        preview = document.createElement('div');
                        preview.className = 'new-image-preview';
                        preview.innerHTML = '<p><strong>Nouvelle image :</strong></p><div class="image-preview"><img src="' + e.target.result + '" alt="Aperçu" style="max-width: 200px; max-height: 150px;"><div class="image-info"><small>' + file.name + '</small></div></div>';
                        document.querySelector('.current-image')?.insertAdjacentElement('afterend', preview);
                    } else {
                        preview.querySelector('img').src = e.target.result;
                        preview.querySelector('.image-info small').textContent = file.name;
                    }
                };
                reader.readAsDataURL(file);
            }
        });

        // Validation du formulaire
        document.querySelector('.plat-form').addEventListener('submit', function(e) {
            const nom = document.getElementById('nom').value.trim();
            const prix = document.getElementById('prix').value;
            
            if (nom === '') {
                e.preventDefault();
                alert('Veuillez saisir un nom pour le plat.');
                return false;
            }
            
            if (parseFloat(prix) <= 0) {
                e.preventDefault();
                alert('Le prix doit être supérieur à 0.');
                return false;
            }
        });
    </script>
</body>
</html>