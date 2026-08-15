<?php
require '../../config/Database.php';

$db = (new Database())->connect();

$dentist = $_GET['dentist'];
$date = $_GET['date'];

// Création des horaires (10h → 17h)
$allTimes = [];
for ($h = 10; $h <= 17; $h++) {
    $allTimes[] = sprintf("%02d:00:00", $h);
}

// Récupérer horaires déjà réservés
$stmt = $db->prepare("SELECT appointment_time FROM appointments 
                      WHERE username_dentist = ? AND appointment_date = ?");
$stmt->execute([$dentist, $date]);

$booked = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Filtrer
$available = array_diff($allTimes, $booked);

// Réponse JSON
echo json_encode(array_values($available));