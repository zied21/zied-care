<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();

require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

/* ================= GET DENTISTS (PDO) ================= */
$stmt = $db->prepare("SELECT id, username FROM users WHERE role = :role");
$stmt->execute(['role' => 'dentist']);
$dentists = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Demande Certificat</title>

    <style>
        body { font-family: Arial; background:#f4f4f4; }
        .box {
            width:400px;
            margin:50px auto;
            background:white;
            padding:20px;
            border-radius:10px;
            box-shadow: 0 0 10px rgba(0,0,0,0.1);
        }
        input, select, textarea {
            width:100%;
            margin:10px 0;
            padding:8px;
        }
        button {
            background:green;
            color:white;
            padding:10px;
            border:none;
            width:100%;
            cursor:pointer;
        }
        button:hover {
            background:#0a8f3c;
        }
    </style>
</head>

<body>

<div class="box">
    <h2>Demande Certificat Médical 🦷</h2>

    <form method="POST" action="insert_demande_certif.php">

        <label>Patient</label>
        <input type="text" value="<?= htmlspecialchars($_SESSION['username']) ?>" readonly>

        <label>Dentist</label>
        <select name="dentist_id" required>
            <?php foreach ($dentists as $d) { ?>
                <option value="<?= $d['id'] ?>">
                    <?= htmlspecialchars($d['username']) ?>
                </option>
            <?php } ?>
        </select>

        <label>Reason</label>
        <textarea name="reason" required></textarea>

        <button type="submit">Demander</button>

    </form>
</div>

</body>
</html>