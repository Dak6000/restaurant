<?php
session_start();
include './connexion/db.php';

// Récupérer les plats disponibles
$sql = "SELECT p.*, c.nom as categorie_nom 
        FROM plats p 
        LEFT JOIN categories c ON p.categorie_id = c.id 
        WHERE p.statut = 'disponible' 
        ORDER BY p.en_vedette DESC, p.created_at DESC";
$result = mysqli_query($conn, $sql);
$plats = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Récupérer les catégories
$categories_result = mysqli_query($conn, "SELECT * FROM categories WHERE statut = 'actif'");
$categories = mysqli_fetch_all($categories_result, MYSQLI_ASSOC);

// Grouper les plats par catégorie
$plats_par_categorie = [];
foreach ($plats as $plat) {
    $categorie_nom = $plat['categorie_nom'] ?: 'Non catégorisé';
    if (!isset($plats_par_categorie[$categorie_nom])) {
        $plats_par_categorie[$categorie_nom] = [];
    }
    $plats_par_categorie[$categorie_nom][] = $plat;
}

// Ajouter au panier
if (isset($_POST['ajouter_panier'])) {
    $plat_id = intval($_POST['plat_id']);
    $quantite = intval($_POST['quantite']);
    
    // Vérifier si le plat existe et est disponible
    $plat_sql = "SELECT * FROM plats WHERE id = ? AND statut = 'disponible'";
    $stmt = mysqli_prepare($conn, $plat_sql);
    mysqli_stmt_bind_param($stmt, "i", $plat_id);
    mysqli_stmt_execute($stmt);
    $plat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    
    if ($plat) {
        // Initialiser le panier s'il n'existe pas
        if (!isset($_SESSION['panier'])) {
            $_SESSION['panier'] = [];
        }
        
        // Vérifier si le plat est déjà dans le panier
        $found = false;
        foreach ($_SESSION['panier'] as &$item) {
            if ($item['plat_id'] == $plat_id) {
                $item['quantite'] += $quantite;
                $found = true;
                break;
            }
        }
        
        // Ajouter le plat au panier
        if (!$found) {
            $_SESSION['panier'][] = [
                'plat_id' => $plat_id,
                'nom' => $plat['nom'],
                'prix' => $plat['prix'],
                'quantite' => $quantite,
                'image' => $plat['image']
            ];
        }
        
        $_SESSION['success'] = "Plat ajouté au panier!";
    }
    
    header("Location: index.php");
    exit();
}

// Déterminer le type d'utilisateur
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && $_SESSION['user_status'] == 'admin';
$user_name = $is_logged_in ? $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'] : '';
$panier_count = isset($_SESSION['panier']) ? count($_SESSION['panier']) : 0;

// Catégorie sélectionnée (si fournie)
$categorie_selectionnee = $_GET['categorie'] ?? null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant - Accueil</title>
    <link rel="stylesheet" href="./css/index.css">
</head>
<body>
    <!-- Header -->
    <header class="header">
        <div class="container">
            <div class="logo">
                <a href="index.php" style="text-decoration: none; color: inherit;">
                    <h1>🍽️ Mon Restaurant</h1>
                </a>
            </div>
            <nav class="nav">
                <!-- Liens communs à tous -->
                <a href="index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                    🏠 Accueil
                </a>
                
                <?php if ($is_logged_in): ?>
                    <!-- Liens pour utilisateurs connectés -->
                    <a href="plats/commandes.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'commandes.php' ? 'active' : ''; ?>">
                        📦 Mes Commandes
                    </a>
                    <a href="utilisateurs/profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                        👤 Mon Profil
                    </a>
                    
                    <?php if ($is_admin): ?>
                        <!-- Liens réservés aux administrateurs -->
                        <a href="utilisateurs/admin_dashboard.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                            👑 Tableau de bord
                        </a>
                        <a href="utilisateurs/gestion_commandes.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_commandes.php' ? 'active' : ''; ?>">
                            📊 Commandes
                        </a>
                        <a href="plats/gestion_reservations.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_reservations.php' ? 'active' : ''; ?>">
                            📅 Réservations
                        </a>
                        <a href="plats/gestion_plats.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_plats.php' ? 'active' : ''; ?>">
                            🍴 Plats
                        </a>
                        <a href="plats/gestion_categories.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_categories.php' ? 'active' : ''; ?>">
                            📁 Catégories
                        </a>
                        <a href="utilisateurs/gestion_utilisateurs.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_utilisateurs.php' ? 'active' : ''; ?>">
                            👥 Utilisateurs
                        </a>
                        <a href="utilisateurs/statistiques.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : ''; ?>">
                            📈 Statistiques
                        </a>
                    <?php endif; ?>
                    
                    <!-- Panier (visible pour tous les utilisateurs connectés) -->
                    <a href="plats/panier.php" class="nav-link panier <?php echo basename($_SERVER['PHP_SELF']) == 'panier.php' ? 'active' : ''; ?>">
                        🛒 Panier 
                        <?php if ($panier_count > 0): ?>
                            <span class="panier-count"><?php echo $panier_count; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <!-- Déconnexion -->
                    <a href="connexion/logout.php" class="nav-link logout">
                        🚪 Déconnexion
                    </a>
                    
                <?php else: ?>
                    <!-- Liens pour visiteurs non connectés -->
                    <a href="connexion/login.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">
                        🔐 Connexion
                    </a>
                    <a href="connexion/register.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">
                        📝 Inscription
                    </a>
                <?php endif; ?>
            </nav>
            
            <!-- Menu mobile -->
            <div class="mobile-menu-btn">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
        
        <!-- Menu mobile -->
        <div class="mobile-menu">
            <a href="index.php" class="mobile-nav-link">🏠 Accueil</a>
            
            <?php if ($is_logged_in): ?>
                <a href="plats/commandes.php" class="mobile-nav-link">📦 Mes Commandes</a>
                <a href="utilisateurs/profile.php" class="mobile-nav-link">👤 Mon Profil</a>

                <?php if ($is_admin): ?>
                    <a href="utilisateurs/admin_dashboard.php" class="mobile-nav-link admin">👑 Tableau de bord</a>
                    <a href="utilisateurs/gestion_commandes.php" class="mobile-nav-link admin">📊 Commandes</a>
                    <a href="plats/gestion_reservations.php" class="mobile-nav-link admin">📅 Réservations</a>
                    <a href="plats/gestion_plats.php" class="mobile-nav-link admin">🍴 Plats</a>
                    <a href="plats/gestion_categories.php" class="mobile-nav-link admin">📁 Catégories</a>
                    <a href="utilisateurs/gestion_utilisateurs.php" class="mobile-nav-link admin">👥 Utilisateurs</a>
                    <a href="utilisateurs/statistiques.php" class="mobile-nav-link admin">📈 Statistiques</a>
                <?php endif; ?>
                
                <a href="plats/panier.php" class="mobile-nav-link panier">
                    🛒 Panier 
                    <?php if ($panier_count > 0): ?>
                        <span class="panier-count"><?php echo $panier_count; ?></span>
                    <?php endif; ?>
                </a>
                <a href="connexion/logout.php" class="mobile-nav-link logout">🚪 Déconnexion</a>
            <?php else: ?>
                <a href="connexion/login.php" class="mobile-nav-link">🔐 Connexion</a>
                <a href="connexion/register.php" class="mobile-nav-link">📝 Inscription</a>
            <?php endif; ?>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <div class="hero-content">
                <h1>Bienvenue au Restaurant</h1>
                <p>Découvrez une expérience culinaire exceptionnelle avec nos plats préparés avec des ingrédients frais et locaux.</p>
                <a href="#menu" class="btn btn-primary">Découvrir le Menu</a>
            </div>
        </div>
    </section>

    <!-- Messages -->
    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
        </div>
    <?php endif; ?>

    <!-- Catégories -->
    <section id="categories" class="categories">
        <div class="container">
            <h2>📁 Nos Catégories</h2>
            <div class="categories-grid">
                <?php foreach ($categories as $categorie): ?>
                    <a href="index.php?categorie=<?php echo urlencode($categorie['nom']); ?>#menu" 
                       class="categorie-card <?php echo $categorie_selectionnee == $categorie['nom'] ? 'active' : ''; ?>">
                        <div class="categorie-icon">🍽️</div>
                        <h3><?php echo htmlspecialchars($categorie['nom']); ?></h3>
                        <p><?php echo htmlspecialchars($categorie['description']); ?></p>
                        <?php if (isset($plats_par_categorie[$categorie['nom']])): ?>
                            <span class="plat-count"><?php echo count($plats_par_categorie[$categorie['nom']]); ?> plat(s)</span>
                        <?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if ($categorie_selectionnee): ?>
                <div class="categorie-selected">
                    <h3>Catégorie : <?php echo htmlspecialchars($categorie_selectionnee); ?></h3>
                    <a href="index.php#menu" class="btn btn-secondary">Voir tout le menu</a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Menu -->
    <section id="menu" class="menu">
        <div class="container">
            <h2>📋 Notre Menu</h2>
            
            <?php if (count($plats) > 0): ?>
                <?php if ($categorie_selectionnee && isset($plats_par_categorie[$categorie_selectionnee])): ?>
                    <!-- Afficher seulement les plats de la catégorie sélectionnée -->
                    <div class="categorie-section">
                        <h3 class="categorie-title"><?php echo htmlspecialchars($categorie_selectionnee); ?></h3>
                        <div class="plats-grid">
                            <?php foreach ($plats_par_categorie[$categorie_selectionnee] as $plat): ?>
                                <div class="plat-card <?php echo $plat['en_vedette'] ? 'vedette' : ''; ?>">
                                    <?php if ($plat['en_vedette']): ?>
                                        <div class="badge-vedette">⭐ En Vedette</div>
                                    <?php endif; ?>
                                    
                                    <div class="plat-image">
                                        <?php if ($plat['image']): ?>
                                            <img src="./plats/images/plats/<?php echo $plat['image']; ?>" alt="<?php echo htmlspecialchars($plat['nom']); ?>">
                                        <?php else: ?>
                                            <div class="no-image">🍽️</div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="plat-info">
                                        <h3><?php echo htmlspecialchars($plat['nom']); ?></h3>
                                        <p class="plat-description"><?php echo htmlspecialchars($plat['description']); ?></p>
                                        <div class="plat-details">
                                            <span class="categorie"><?php echo htmlspecialchars($plat['categorie_nom']); ?></span>
                                            <span class="temps">⏱️ <?php echo $plat['temps_preparation']; ?> min</span>
                                        </div>
                                        <div class="plat-prix"><?php echo number_format($plat['prix'], 2, ',', ' '); ?> FCFA</div>
                                        
                                        <?php if (isset($_SESSION['user_id'])): ?>
                                            <form method="POST" class="add-to-cart-form">
                                                <input type="hidden" name="plat_id" value="<?php echo $plat['id']; ?>">
                                                <div class="quantite-group">
                                                    <label>Quantité:</label>
                                                    <input type="number" name="quantite" value="1" min="1" max="10" class="quantite-input">
                                                </div>
                                                <button type="submit" name="ajouter_panier" class="btn btn-add-cart">
                                                    🛒 Ajouter au panier
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <a href="connexion/login.php" class="btn btn-secondary">🔐 Connectez-vous pour commander</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Afficher tous les plats groupés par catégorie -->
                    <?php foreach ($plats_par_categorie as $categorie_nom => $plats_categorie): ?>
                        <div class="categorie-section">
                            <h3 class="categorie-title"><?php echo htmlspecialchars($categorie_nom); ?></h3>
                            <div class="plats-grid">
                                <?php foreach ($plats_categorie as $plat): ?>
                                    <div class="plat-card <?php echo $plat['en_vedette'] ? 'vedette' : ''; ?>">
                                        <?php if ($plat['en_vedette']): ?>
                                            <div class="badge-vedette">⭐ En Vedette</div>
                                        <?php endif; ?>
                                        
                                        <div class="plat-image">
                                            <?php if ($plat['image']): ?>
                                                <img src="./plats/images/plats/<?php echo $plat['image']; ?>" alt="<?php echo htmlspecialchars($plat['nom']); ?>">
                                            <?php else: ?>
                                                <div class="no-image">🍽️</div>
                                            <?php endif; ?>
                                        </div>
                                        
                                        <div class="plat-info">
                                            <h3><?php echo htmlspecialchars($plat['nom']); ?></h3>
                                            <p class="plat-description"><?php echo htmlspecialchars($plat['description']); ?></p>
                                            <div class="plat-details">
                                                <span class="categorie"><?php echo htmlspecialchars($plat['categorie_nom']); ?></span>
                                                <span class="temps">⏱️ <?php echo $plat['temps_preparation']; ?> min</span>
                                            </div>
                                            <div class="plat-prix"><?php echo number_format($plat['prix'], 2, ',', ' '); ?> FCFA</div>
                                            
                                            <?php if (isset($_SESSION['user_id'])): ?>
                                                <form method="POST" class="add-to-cart-form">
                                                    <input type="hidden" name="plat_id" value="<?php echo $plat['id']; ?>">
                                                    <div class="quantite-group">
                                                        <label>Quantité:</label>
                                                        <input type="number" name="quantite" value="1" min="1" max="10" class="quantite-input">
                                                    </div>
                                                    <button type="submit" name="ajouter_panier" class="btn btn-add-cart">
                                                        🛒 Ajouter au panier
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <a href="connexion/login.php" class="btn btn-secondary">🔐 Connectez-vous pour commander</a>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php else: ?>
                <div class="no-plats">
                    <h3>🍽️ Aucun plat disponible pour le moment</h3>
                    <p>Revenez plus tard pour découvrir notre menu.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3>🍽️ Mon Restaurant</h3>
                    <p>Une expérience culinaire unique avec des saveurs exceptionnelles.</p>
                </div>
                <div class="footer-section">
                    <h4>Contact</h4>
                    <p>📞 +33 1 23 45 67 89</p>
                    <p>📧 contact@restaurant.com</p>
                    <p>📍 123 Rue du Restaurant, Paris</p>
                </div>
                <div class="footer-section">
                    <h4>Horaires</h4>
                    <p>Lun - Ven: 11h30 - 14h30, 19h - 22h</p>
                    <p>Sam - Dim: 12h - 15h, 19h - 23h</p>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2024 Mon Restaurant. Tous droits réservés.</p>
            </div>
        </div>
    </footer>

    <style>
        /* Styles généraux */
        body {
            margin: 0;
            padding: 0;
            font-family: 'Arial', sans-serif;
            background: #f8f9fa;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }

        /* Header */
        .header {
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            backdrop-filter: blur(10px);
        }

        .header .container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 20px;
        }

        .logo h1 {
            color: #8B4513;
            font-size: 24px;
            margin: 0;
        }

        .nav {
            display: flex;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .nav-link {
            text-decoration: none;
            color: #333;
            font-weight: 500;
            padding: 8px 16px;
            border-radius: 5px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 14px;
            white-space: nowrap;
        }

        .nav-link:hover,
        .nav-link.active {
            background: #8B4513;
            color: white;
        }

        .nav-link.admin {
            background: #8B4513;
            color: white;
        }

        .nav-link.admin:hover,
        .nav-link.admin.active {
            background: #8B4513;
        }

        .nav-link.panier {
            position: relative;
            background: #28a745;
            color: white;
        }

        .nav-link.panier:hover {
            background: #218838;
        }

        .nav-link.logout {
            background: #dc3545;
            color: white;
        }

        .nav-link.logout:hover {
            background: #c82333;
        }

        .panier-count {
            position: absolute;
            top: -8px;
            right: -8px;
            background: #dc3545;
            color: white;
            border-radius: 50%;
            width: 20px;
            height: 20px;
            font-size: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #8B4513 0%, #654321 100%);
            color: white;
            padding: 150px 0 80px;
            text-align: center;
        }

        .hero-content h1 {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .hero-content p {
            font-size: 1.2rem;
            margin-bottom: 2rem;
            opacity: 0.9;
        }

        .btn {
            display: inline-block;
            padding: 12px 30px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #ffc107;
            color: #333;
        }

        .btn-primary:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #545b62;
        }

        /* Alertes */
        .alert {
            padding: 15px 20px;
            border-radius: 8px;
            margin: 20px;
            border-left: 4px solid;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border-left-color: #28a745;
        }

        /* Catégories */
        .categories {
            padding: 80px 0;
            background: white;
        }

        .categories h2 {
            text-align: center;
            margin-bottom: 3rem;
            color: #333;
            font-size: 2.5rem;
        }

        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
        }

        .categorie-card {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 12px;
            text-align: center;
            text-decoration: none;
            color: inherit;
            transition: all 0.3s;
            border: 2px solid transparent;
            cursor: pointer;
        }

        .categorie-card:hover,
        .categorie-card.active {
            background: #8B4513;
            color: white;
            transform: translateY(-5px);
            border-color: #8B4513;
        }

        .categorie-card.active {
            background: #8B4513;
            color: white;
        }

        .categorie-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
        }

        .categorie-card h3 {
            margin: 0 0 1rem 0;
            font-size: 1.3rem;
        }

        .categorie-card p {
            margin: 0 0 1rem 0;
            opacity: 0.8;
        }

        .plat-count {
            background: rgba(255, 255, 255, 0.2);
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 0.9rem;
        }

        .categorie-selected {
            text-align: center;
            margin-top: 2rem;
            padding: 1rem;
            background: #e7f3ff;
            border-radius: 8px;
        }

        /* Menu */
        .menu {
            padding: 80px 0;
            background: #f8f9fa;
        }

        .menu h2 {
            text-align: center;
            margin-bottom: 3rem;
            color: #333;
            font-size: 2.5rem;
        }

        .categorie-section {
            margin-bottom: 4rem;
        }

        .categorie-title {
            color: #8B4513;
            font-size: 2rem;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #8B4513;
        }

        .plats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
        }

        .plat-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s;
            position: relative;
        }

        .plat-card:hover {
            transform: translateY(-5px);
        }

        .plat-card.vedette {
            border: 2px solid #ffc107;
        }

        .badge-vedette {
            position: absolute;
            top: 10px;
            right: 10px;
            background: #ffc107;
            color: #333;
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 600;
            z-index: 2;
        }

        .plat-image {
            height: 200px;
            overflow: hidden;
        }

        .plat-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.3s;
        }

        .plat-card:hover .plat-image img {
            transform: scale(1.1);
        }

        .no-image {
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #e9ecef;
            font-size: 3rem;
        }

        .plat-info {
            padding: 1.5rem;
        }

        .plat-info h3 {
            margin: 0 0 1rem 0;
            color: #333;
            font-size: 1.3rem;
        }

        .plat-description {
            color: #666;
            margin: 0 0 1rem 0;
            line-height: 1.4;
        }

        .plat-details {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .categorie {
            background: #e7f1ff;
            color: #0066cc;
            padding: 4px 8px;
            border-radius: 12px;
        }

        .temps {
            color: #666;
        }

        .plat-prix {
            font-size: 1.5rem;
            font-weight: bold;
            color: #8B4513;
            margin-bottom: 1rem;
        }

        .add-to-cart-form {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .quantite-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantite-input {
            width: 60px;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
            text-align: center;
        }

        .btn-add-cart {
            background: #28a745;
            color: white;
            width: 100%;
        }

        .btn-add-cart:hover {
            background: #218838;
        }

        .no-plats {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .no-plats h3 {
            margin: 0 0 1rem 0;
            color: #333;
        }

        /* Footer */
        .footer {
            background: #333;
            color: white;
            padding: 3rem 0 1rem;
        }

        .footer-content {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .footer-section h3,
        .footer-section h4 {
            margin: 0 0 1rem 0;
            color: #ffc107;
        }

        .footer-section p {
            margin: 0.5rem 0;
            opacity: 0.8;
        }

        .footer-bottom {
            text-align: center;
            padding-top: 2rem;
            border-top: 1px solid #555;
            opacity: 0.7;
        }

        /* Menu mobile */
        .mobile-menu-btn {
            display: none;
            flex-direction: column;
            cursor: pointer;
            gap: 4px;
        }

        .mobile-menu-btn span {
            width: 25px;
            height: 3px;
            background: #8B4513;
            transition: 0.3s;
        }

        .mobile-menu {
            display: none;
            flex-direction: column;
            background: white;
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            border-top: 1px solid #E0E0E0;
        }

        .mobile-nav-link {
            padding: 15px 20px;
            text-decoration: none;
            color: #333;
            border-bottom: 1px solid #E0E0E0;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .mobile-nav-link:last-child {
            border-bottom: none;
        }

        .mobile-nav-link:hover {
            background: #f8f9fa;
        }

        .mobile-nav-link.admin {
            background: #FFF3CD;
        }

        .mobile-nav-link.panier {
            background: #E8F5E8;
        }

        .mobile-nav-link.logout {
            background: #FFEBEE;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .nav {
                gap: 10px;
            }
            
            .nav-link {
                padding: 6px 12px;
                font-size: 13px;
            }
        }

        @media (max-width: 768px) {
            .nav {
                display: none;
            }
            
            .mobile-menu-btn {
                display: flex;
            }
            
            .mobile-menu.active {
                display: flex;
            }
            
            .hero-content h1 {
                font-size: 2rem;
            }
            
            .categories-grid {
                grid-template-columns: 1fr;
            }
            
            .plats-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .header .container {
                padding: 0.8rem 15px;
            }
            
            .logo h1 {
                font-size: 20px;
            }
            
            .hero {
                padding: 120px 0 60px;
            }
        }
    </style>

    <script>
        // Gestion du menu mobile
        document.addEventListener('DOMContentLoaded', function() {
            const menuBtn = document.querySelector('.mobile-menu-btn');
            const mobileMenu = document.querySelector('.mobile-menu');
            
            if (menuBtn && mobileMenu) {
                menuBtn.addEventListener('click', function() {
                    mobileMenu.classList.toggle('active');
                    // Animation des barres du bouton
                    const spans = menuBtn.querySelectorAll('span');
                    spans.forEach(span => span.classList.toggle('active'));
                });
                
                // Fermer le menu en cliquant à l'extérieur
                document.addEventListener('click', function(event) {
                    if (!event.target.closest('.header')) {
                        mobileMenu.classList.remove('active');
                    }
                });
            }

            // Scroll doux pour les ancres
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });
        });
    </script>
</body>
</html>