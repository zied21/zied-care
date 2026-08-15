<?php

session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'dentist') {
    die("Access denied ❌");
}

$dentist_id = $_SESSION['user_id'];

/* ================= GET REQUESTS ================= */
$stmt = $db->prepare("
    SELECT cr.id, cr.reason, cr.status,
           u.username AS patient_name
    FROM certificate_requests cr
    JOIN users u ON u.id = cr.patient_id
    WHERE cr.dentist_id = :dentist_id
    ORDER BY cr.id DESC
");

$stmt->execute(['dentist_id' => $dentist_id]);
$requests = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>
    <title>Dentist Dashboard</title>

    <style>
        body { font-family: Arial; background:#f4f4f4; }

        table {
            width:90%;
            margin:40px auto;
            border-collapse:collapse;
            background:white;
        }

        th, td {
            padding:12px;
            border:1px solid #ddd;
            text-align:center;
        }

        th {
            background:#2c3e50;
            color:white;
        }

        .btn {
            padding:6px 10px;
            border:none;
            cursor:pointer;
            border-radius:5px;
            text-decoration:none;
            color:white;
        }

        .create { background:green; }
        .accept { background:#2980b9; }
        .reject { background:#e74c3c; }

        .pending { color:orange; font-weight:bold; }
        .accepted { color:green; font-weight:bold; }
        .rejected { color:red; font-weight:bold; }
    </style>
</head>

<body>

<h2 style="text-align:center;">🦷 Dentist Requests Dashboard</h2>

<table>
    <tr>
        <th>Patient</th>
        <th>Reason</th>
        <th>Status</th>
        <th>Actions</th>
    </tr>

    <?php foreach ($requests as $r) { ?>
        <tr>
            <td><?= htmlspecialchars($r['patient_name']) ?></td>
            <td><?= htmlspecialchars($r['reason']) ?></td>

            <td>
                <span class="<?= $r['status'] ?>">
                    <?= strtoupper($r['status']) ?>
                </span>
            </td>

            <td>

                <!-- CREATE CERTIFICATE -->
                <?php if ($r['status'] == 'pending') { ?>
                    <a class="btn create"
                       href="creer_certif.php?req_id=<?= $r['id'] ?>">
                        Créer certificat
                    </a>

                    <a class="btn reject"
                       href="update_status.php?id=<?= $r['id'] ?>&status=rejected">
                        Reject
                    </a>
                <?php } ?>

                <?php if ($r['status'] == 'accepted') { ?>
                    ✔ Done
                <?php } ?>

            </td>
        </tr>
    <?php } ?>

</table>

</body>
</html>