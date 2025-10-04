<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer tous les utilisateurs
$sql = "SELECT * FROM utilisateurs ORDER BY id DESC";
$result = mysqli_query($conn, $sql);
$users = mysqli_fetch_all($result, MYSQLI_ASSOC);

// Actions sur les utilisateurs
if (isset($_POST['action'])) {
    $user_id = $_POST['user_id'];
    
    switch ($_POST['action']) {
        case 'delete':
            $delete_sql = "DELETE FROM utilisateurs WHERE id = ? AND id != ?"; // Empêche de se supprimer soi-même
            $stmt = mysqli_prepare($conn, $delete_sql);
            mysqli_stmt_bind_param($stmt, "ii", $user_id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            break;
            
        case 'toggle_status':
            $current_status = $_POST['current_status'];
            $new_status = ($current_status == 'admin') ? 'user' : 'admin';
            $update_sql = "UPDATE utilisateurs SET status = ? WHERE id = ? AND id != ?";
            $stmt = mysqli_prepare($conn, $update_sql);
            mysqli_stmt_bind_param($stmt, "sii", $new_status, $user_id, $_SESSION['user_id']);
            mysqli_stmt_execute($stmt);
            break;
    }
    
    header("Location: gestion_utilisateurs.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Utilisateurs</title>
    <link rel="stylesheet" href="../css/gestion_utilisateurs.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../utilisateurs/ajouter_utilisateur.php" class="nav-btn">➕ Ajouter un Utilisateur</a>
            <a href="../connexion/parametres.php" class="nav-btn">⚙️ Paramètres</a>
        </div>

        <div class="stats-cards">
            <div class="stat-card">
                <div class="stat-number"><?php echo count($users); ?></div>
                <div class="stat-label">Utilisateurs Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($users, fn($u) => $u['status'] == 'admin')); ?></div>
                <div class="stat-label">Administrateurs</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo count(array_filter($users, fn($u) => $u['status'] == 'user')); ?></div>
                <div class="stat-label">Utilisateurs</div>
            </div>
        </div>

        <div class="users-table">
            <div class="table-header">
                <h2>Liste des Utilisateurs</h2>
                <div class="total-users"><?php echo count($users); ?> utilisateurs</div>
            </div>
            
            <?php if (count($users) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom & Prénom</th>
                            <th>Email</th>
                            <th>Téléphone</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <tr>
                                <td><?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['nom'] . ' ' . $user['prenom']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['telephone']); ?></td>
                                <td>
                                    <span class="status-badge <?php echo $user['status'] == 'admin' ? 'status-admin' : 'status-user'; ?>">
                                        <?php echo $user['status'] == 'admin' ? 'Admin' : 'Utilisateur'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <input type="hidden" name="current_status" value="<?php echo $user['status']; ?>">
                                                <button type="submit" name="action" value="toggle_status" class="btn btn-warning">
                                                    <?php echo $user['status'] == 'admin' ? '👤 User' : '👑 Admin'; ?>
                                                </button>
                                            </form>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cet utilisateur ?');">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" name="action" value="delete" class="btn btn-danger">🗑️ Suppr</button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #666; font-style: italic;">Vous</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-data">
                    <h3>Aucun utilisateur trouvé</h3>
                    <p>Il n'y a pas encore d'utilisateurs inscrits.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>