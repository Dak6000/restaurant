<?php
// Démarrer la session si pas déjà fait
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Déterminer le type d'utilisateur
$is_logged_in = isset($_SESSION['user_id']);
$is_admin = $is_logged_in && $_SESSION['user_status'] == 'admin';
$user_name = $is_logged_in ? $_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom'] : '';
$panier_count = isset($_SESSION['panier']) ? count($_SESSION['panier']) : 0;
?>

<header class="header">
    <div class="container">
        <div class="logo">
            <a href="../index.php" style="text-decoration: none; color: inherit;">
                <h1>🍽️ Mon Restaurant</h1>
            </a>
        </div>
        <nav class="nav">
            <!-- Liens communs à tous -->
            <a href="../index.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                🏠 Accueil
            </a>
            
            <?php if ($is_logged_in): ?>
                <!-- Liens pour utilisateurs connectés -->
                <a href="../plats/commandes.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'commandes.php' ? 'active' : ''; ?>">
                    📦 Mes Commandes
                </a>
                <a href="../utilisateurs/profile.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'profile.php' ? 'active' : ''; ?>">
                    👤 Mon Profil
                </a>
                
                <?php if ($is_admin): ?>
                    <!-- Liens réservés aux administrateurs -->
                    <a href="../utilisateurs/admin_dashboard.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'admin_dashboard.php' ? 'active' : ''; ?>">
                        👑 Tableau de bord
                    </a>
                    <a href="../utilisateurs/gestion_commandes.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_commandes.php' ? 'active' : ''; ?>">
                        📊 Commandes
                    </a>
                    <a href="../plats/gestion_reservations.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_reservations.php' ? 'active' : ''; ?>">
                        📅 Réservations
                    </a>
                    <a href="../plats/gestion_plats.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_plats.php' ? 'active' : ''; ?>">
                        🍴 Plats
                    </a>
                    <a href="../plats/gestion_categories.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_categories.php' ? 'active' : ''; ?>">
                        📁 Catégories
                    </a>
                    <a href="../utilisateurs/gestion_utilisateurs.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'gestion_utilisateurs.php' ? 'active' : ''; ?>">
                        👥 Utilisateurs
                    </a>
                    <a href="../utilisateurs/statistiques.php" class="nav-link admin <?php echo basename($_SERVER['PHP_SELF']) == 'statistiques.php' ? 'active' : ''; ?>">
                        📈 Statistiques
                    </a>
                <?php endif; ?>
                
                <!-- Panier (visible pour tous les utilisateurs connectés) -->
                <a href="../plats/panier.php" class="nav-link panier <?php echo basename($_SERVER['PHP_SELF']) == 'panier.php' ? 'active' : ''; ?>">
                    🛒 Panier 
                    <?php if ($panier_count > 0): ?>
                        <span class="panier-count"><?php echo $panier_count; ?></span>
                    <?php endif; ?>
                </a>
                
                <!-- Déconnexion -->
                <a href="../connexion/logout.php" class="nav-link logout">
                    🚪 Déconnexion
                </a>
                
            <?php else: ?>
                <!-- Liens pour visiteurs non connectés -->
                <a href="../connexion/login.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'login.php' ? 'active' : ''; ?>">
                    🔐 Connexion
                </a>
                <a href="../connexion/register.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'register.php' ? 'active' : ''; ?>">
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
        <a href="../index.php" class="mobile-nav-link">🏠 Accueil</a>
        
        <?php if ($is_logged_in): ?>
            <a href="../plats/commandes.php" class="mobile-nav-link">📦 Mes Commandes</a>
            <a href="../utilisateurs/profile.php" class="mobile-nav-link">👤 Mon Profil</a>

            <?php if ($is_admin): ?>
                <a href="../utilisateurs/admin_dashboard.php" class="mobile-nav-link admin">👑 Tableau de bord</a>
                <a href="../utilisateurs/gestion_commandes.php" class="mobile-nav-link admin">📊 Commandes</a>
                <a href="../plats/gestion_reservations.php" class="mobile-nav-link admin">📅 Réservations</a>
                <a href="../plats/gestion_plats.php" class="mobile-nav-link admin">🍴 Plats</a>
                <a href="../plats/gestion_categories.php" class="mobile-nav-link admin">📁 Catégories</a>
                <a href="../utilisateurs/gestion_utilisateurs.php" class="mobile-nav-link admin">👥 Utilisateurs</a>
                <a href="../utilisateurs/statistiques.php" class="mobile-nav-link admin">📈 Statistiques</a>
            <?php endif; ?>
            
            <a href="../plats/panier.php" class="mobile-nav-link panier">
                🛒 Panier 
                <?php if ($panier_count > 0): ?>
                    <span class="panier-count"><?php echo $panier_count; ?></span>
                <?php endif; ?>
            </a>
            <a href="../connexion/logout.php" class="mobile-nav-link logout">🚪 Déconnexion</a>
        <?php else: ?>
            <a href="../connexion/login.php" class="mobile-nav-link">🔐 Connexion</a>
            <a href="../connexion/register.php" class="mobile-nav-link">📝 Inscription</a>
        <?php endif; ?>
    </div>
</header>

<style>
/* Styles de base pour la navbar */
.header {
    background: rgba(255, 255, 255, 0.95);
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
    position: relative;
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
    max-width: 1200px;
    margin: 0 auto;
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
}

@media (max-width: 480px) {
    .header .container {
        padding: 0.8rem 15px;
    }
    
    .logo h1 {
        font-size: 20px;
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
});
</script>