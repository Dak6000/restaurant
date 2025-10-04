<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer les catégories
$categories_result = mysqli_query($conn, "SELECT * FROM categories WHERE statut = 'actif'");
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

$success = '';
$error = '';

if (isset($_POST['submit'])) {
    $nom = mysqli_real_escape_string($conn, $_POST['nom']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $prix = floatval($_POST['prix']);
    $categorie_id = intval($_POST['categorie_id']);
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
    $image_name = '';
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
            
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_name);
        } else {
            $errors[] = "Le format d'image n'est pas supporté. Utilisez JPEG, PNG ou GIF.";
        }
    }

    if (empty($errors)) {
        // Insertion
        $sql = "INSERT INTO plats (nom, description, prix, image, categorie_id, ingredients, temps_preparation, statut, en_vedette) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssdsisisi", $nom, $description, $prix, $image_name, $categorie_id, $ingredients, $temps_preparation, $statut, $en_vedette);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = "Plat créé avec succès!";
            // Réinitialiser le formulaire
            $_POST = array();
            header("Location: gestion_plats.php");
            exit();
        } else {
            $errors[] = "Erreur lors de la création: " . mysqli_error($conn);
        }
    }
    
    if (!empty($errors)) {
        $error = implode('<br>', $errors);
    }
    
    mysqli_stmt_close($stmt);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un Plat</title>
    <link rel="stylesheet" href="../css/ajouter_plat.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../plats/gestion_plats.php" class="nav-btn">🍽️ Gestion des Plats</a>
            <a href="../plats/gestion_categories.php" class="nav-btn">📁 Gestion des Catégories</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="form-container">
            <?php if ($success): ?>
                <div class="success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="error"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data" class="plat-form">
                <h2>Informations du Plat</h2>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">Nom du plat *</label>
                        <input type="text" id="nom" name="nom" required value="<?php echo isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="3" required><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="prix">Prix (FCFA) *</label>
                        <input type="number" id="prix" name="prix" step="0.01" min="0" required value="<?php echo isset($_POST['prix']) ? htmlspecialchars($_POST['prix']) : ''; ?>">
                    </div>

                    <div class="form-group">
                        <label for="categorie_id">Catégorie *</label>
                        <select id="categorie_id" name="categorie_id" required>
                            <option value="">Sélectionnez une catégorie</option>
                            <?php foreach ($categories as $categorie): ?>
                                <option value="<?php echo $categorie['id']; ?>" <?php echo (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $categorie['id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($categorie['nom']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="temps_preparation">Temps de préparation (min)</label>
                        <input type="number" id="temps_preparation" name="temps_preparation" min="0" value="<?php echo isset($_POST['temps_preparation']) ? htmlspecialchars($_POST['temps_preparation']) : '15'; ?>">
                    </div>

                    <div class="form-group">
                        <label for="statut">Statut *</label>
                        <select id="statut" name="statut" required>
                            <option value="disponible" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'disponible') ? 'selected' : 'selected'; ?>>Disponible</option>
                            <option value="indisponible" <?php echo (isset($_POST['statut']) && $_POST['statut'] == 'indisponible') ? 'selected' : ''; ?>>Indisponible</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ingredients">Ingrédients</label>
                        <textarea id="ingredients" name="ingredients" rows="4" placeholder="Listez les ingrédients principaux..."><?php echo isset($_POST['ingredients']) ? htmlspecialchars($_POST['ingredients']) : ''; ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="image">Image du plat</label>
                        <input type="file" id="image" name="image" accept="image/*">
                        <div class="info-text">Formats supportés: JPEG, PNG, GIF (max 2MB)</div>
                    </div>

                    <div class="form-group">
                        <label class="checkbox-label">
                            <input type="checkbox" name="en_vedette" value="1" <?php echo (isset($_POST['en_vedette']) && $_POST['en_vedette']) ? 'checked' : ''; ?>>
                            <span class="checkmark"></span>
                            Mettre en vedette ⭐
                        </label>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" name="submit" class="btn btn-primary">➕ Créer le plat</button>
                    <a href="../plats/gestion_plats.php" class="btn btn-secondary">↩️ Retour à la liste</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>