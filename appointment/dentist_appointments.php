<?php
session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['username']) || $_SESSION['role'] != 'dentist') {
    die("Accès refusé");
}

$dentist_username = $_SESSION['username'];

if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = $_GET['id'];
    $action = $_GET['action'];

    if ($action == 'confirm') {
        $stmt = $db->prepare("UPDATE appointments SET state='confirmed' WHERE id=? AND dentist_username=?");
        $stmt->execute([$id, $dentist_username]);
    }

    if ($action == 'cancel') {
        $stmt = $db->prepare("UPDATE appointments SET state='cancelled' WHERE id=? AND dentist_username=?");
        $stmt->execute([$id, $dentist_username]);
    }

    header("Location: dentist_appointments.php");
    exit;
}

$stmt = $db->prepare("SELECT * FROM appointments WHERE dentist_username=? ORDER BY appointment_date, appointment_time");
$stmt->execute([$dentist_username]);
$appointments = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Mes Rendez-vous</title>

<style>
body {
    font-family: 'Segoe UI', sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 20px;
}

.container {
    max-width: 1000px;
    margin: auto;
}

h2 {
    text-align: center;
    color: #2c3e50;
}

.card {
    background: #fff;
    padding: 20px;
    border-radius: 15px;
    box-shadow: 0 5px 15px rgba(0,0,0,0.08);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 20px;
}

th {
    background: #3498db;
    color: white;
    padding: 12px;
}

td {
    padding: 12px;
    text-align: center;
    border-bottom: 1px solid #eee;
}

tr:hover {
    background: #f1f9ff;
}

.status {
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
}

.pending { background: #f39c12; color: white; }
.confirmed { background: #2ecc71; color: white; }
.cancelled { background: #e74c3c; color: white; }

.btn {
    padding: 6px 12px;
    border-radius: 8px;
    text-decoration: none;
    font-size: 13px;
    margin: 2px;
}

.btn-confirm {
    background: #2ecc71;
    color: white;
}

.btn-cancel {
    background: #e74c3c;
    color: white;
}

.btn:hover {
    opacity: 0.8;
}
</style>

</head>
<body>

<div class="container">
    <h2>🦷 Mes Rendez-vous</h2>

    <div class="card">
        <table>
            <tr>
                <th>Patient</th>
                <th>Date</th>
                <th>Heure</th>
                <th>Status</th>
                <th>Action</th>
            </tr>

            <?php foreach($appointments as $a): ?>
            <tr>
                <td><?= $a['patient_username'] ?></td>
                <td><?= $a['appointment_date'] ?></td>
                <td><?= $a['appointment_time'] ?></td>

                <td>
                    <span class="status <?= $a['state'] ?>">
                        <?= $a['state'] ?>
                    </span>
                </td>

                <td>
                    <?php if ($a['state'] == 'pending'): ?>
                        <a class="btn btn-confirm" href="?action=confirm&id=<?= $a['id'] ?>">✔ Confirm</a>
                        <a class="btn btn-cancel" href="?action=cancel&id=<?= $a['id'] ?>">✖ Cancel</a>
                    <?php else: ?>
                        ---
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>

        </table>
    </div>
</div>

</body>
</html>