<?php
session_start();
include '../connexion/db.php';

// Vérification admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_status'] != 'admin') {
    header("Location: ../connexion/login.php");
    exit();
}

// Récupérer le mois et l'année actuels
$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');

// Calculer le premier jour du mois
$first_day = mktime(0, 0, 0, $month, 1, $year);
$month_name = date('F', $first_day);
$days_in_month = date('t', $first_day);
$first_day_of_week = date('w', $first_day);

// Récupérer les réservations du mois
$start_date = date('Y-m-01', $first_day);
$end_date = date('Y-m-t', $first_day);

$sql = "SELECT * FROM reservations 
        WHERE date_reservation BETWEEN ? AND ? 
        AND statut IN ('confirmee', 'en_attente')
        ORDER BY date_reservation, heure_reservation";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "ss", $start_date, $end_date);
mysqli_stmt_execute($stmt);
$reservations_result = mysqli_stmt_get_result($stmt);
$reservations = [];

while ($row = mysqli_fetch_assoc($reservations_result)) {
    $day = date('j', strtotime($row['date_reservation']));
    $reservations[$day][] = $row;
}

// Navigation des mois
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month == 0) {
    $prev_month = 12;
    $prev_year = $year - 1;
}

$next_month = $month + 1;
$next_year = $year;
if ($next_month == 13) {
    $next_month = 1;
    $next_year = $year + 1;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendrier des Réservations</title>
    <link rel="stylesheet" href="../css/calendrier_reservations.css">
</head>
<body>

    <?php include '../navbar.php'; ?>

    <div class="container">
        <div class="navigation">
            <a href="../utilisateurs/admin_dashboard.php" class="nav-btn">📊 Tableau de bord</a>
            <a href="../plats/gestion_reservations.php" class="nav-btn">📅 Gestion des Réservations</a>
            <a href="../plats/ajouter_reservation.php" class="nav-btn">➕ Ajouter Réservation</a>
        </div>

        <div class="calendar-container">
            <div class="calendar-header">
                <a href="calendrier_reservations.php?month=<?php echo $prev_month; ?>&year=<?php echo $prev_year; ?>" class="nav-month">
                    ◀️ <?php echo date('F', mktime(0, 0, 0, $prev_month, 1, $prev_year)); ?>
                </a>
                <h2><?php echo $month_name . ' ' . $year; ?></h2>
                <a href="calendrier_reservations.php?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>" class="nav-month">
                    <?php echo date('F', mktime(0, 0, 0, $next_month, 1, $next_year)); ?> ▶️
                </a>
            </div>

            <div class="calendar">
                <div class="calendar-weekdays">
                    <div class="weekday">Lun</div>
                    <div class="weekday">Mar</div>
                    <div class="weekday">Mer</div>
                    <div class="weekday">Jeu</div>
                    <div class="weekday">Ven</div>
                    <div class="weekday">Sam</div>
                    <div class="weekday">Dim</div>
                </div>

                <div class="calendar-days">
                    <?php
                    // Cases vides pour le début du mois
                    for ($i = 0; $i < ($first_day_of_week + 6) % 7; $i++) {
                        echo '<div class="day empty"></div>';
                    }

                    // Cases des jours du mois
                    for ($day = 1; $day <= $days_in_month; $day++) {
                        $current_date = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-' . str_pad($day, 2, '0', STR_PAD_LEFT);
                        $is_today = ($current_date == date('Y-m-d'));
                        $has_reservations = isset($reservations[$day]);
                        
                        echo '<div class="day ' . ($is_today ? 'today' : '') . '">';
                        echo '<div class="day-number">' . $day . '</div>';
                        
                        if ($has_reservations) {
                            echo '<div class="reservations-count">';
                            echo '<span class="count-badge">' . count($reservations[$day]) . '</span>';
                            echo '</div>';
                            
                            echo '<div class="reservations-list">';
                            foreach ($reservations[$day] as $reservation) {
                                $status_class = $reservation['statut'] == 'confirmee' ? 'confirmed' : 'pending';
                                echo '<div class="reservation-item ' . $status_class . '">';
                                echo '<div class="reservation-time">🕒 ' . date('H:i', strtotime($reservation['heure_reservation'])) . '</div>';
                                echo '<div class="reservation-name">' . htmlspecialchars($reservation['nom_client']) . '</div>';
                                echo '<div class="reservation-persons">👥 ' . $reservation['nombre_personnes'] . '</div>';
                                echo '</div>';
                            }
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }
                    ?>
                </div>
            </div>

            <div class="calendar-legend">
                <div class="legend-item">
                    <div class="legend-color today"></div>
                    <span>Aujourd'hui</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color confirmed"></div>
                    <span>Réservation confirmée</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color pending"></div>
                    <span>Réservation en attente</span>
                </div>
            </div>
        </div>
    </div>
</body>
</html>