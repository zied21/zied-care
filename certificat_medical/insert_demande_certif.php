<?php

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

/* ================= GET DATA ================= */
$patient_id = $_SESSION['user_id'];
$dentist_id = $_POST['dentist_id'] ?? null;
$reason = $_POST['reason'] ?? null;

if (!$dentist_id || !$reason) {
    die("Missing data ❌");
}

/* ================= INSERT ================= */
$stmt = $db->prepare("
    INSERT INTO certificate_requests (patient_id, dentist_id, reason)
    VALUES (:patient_id, :dentist_id, :reason)
");

$stmt->execute([
    'patient_id' => $patient_id,
    'dentist_id' => $dentist_id,
    'reason' => $reason
]);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Success</title>
    <style>
        body {
            font-family: Arial;
            display:flex;
            justify-content:center;
            align-items:center;
            height:100vh;
            background:#f4f4f4;
        }

        .alert {
            background:#d4edda;
            color:#155724;
            padding:20px;
            border-radius:10px;
            border:1px solid #c3e6cb;
            text-align:center;
        }

        a {
            display:block;
            margin-top:10px;
            color:green;
            text-decoration:none;
            font-weight:bold;
        }
    </style>
</head>
<body>

<div class="alert">
    ✅ Certificat demandé avec succès !
    <a href="demande_certif.php">Retour</a>
</div>

</body>
</html>