<?php

error_reporting(E_ALL);
ini_set('display_errors', 1);
// good
session_start();   

require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

/* ================= SECURITY ================= */

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'patient') {
    die("Access denied ❌");
}

$patient_id = $_SESSION['user_id'];

/* ================= PAY SESSION ================= */

if (isset($_GET['pay'])) {

    $session_id = $_GET['pay'];

    $update = $db->prepare("
        UPDATE sessions
        SET status_session = 'paid'
        WHERE id = ?
        AND patient_id = ?
    ");

    $update->execute([$session_id, $patient_id]);

    header("Location: sessions_patient.php?success=1");
    exit;
}

/* ================= GET SESSIONS ================= */

$sql = "
SELECT 
    s.id,
    s.operation_name,
    s.total_price,
    s.status_session,
    s.session_date,
    d.username AS dentist

FROM sessions s

JOIN users d 
ON s.dentist_id = d.id

WHERE s.patient_id = ?

ORDER BY s.id DESC
";

$stmt = $db->prepare($sql);
$stmt->execute([$patient_id]);

$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html>
<head>

    <title>My Dental Sessions</title>

    <style>

        body{
            font-family: Arial;
            background: #f4f7fb;
            padding: 30px;
        }

        h2{
            text-align: center;
            color: #333;
        }

        .success{
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }

        table{
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 0 15px rgba(0,0,0,0.1);
        }

        th{
            background: #ff4da6;
            color: white;
            padding: 15px;
        }

        td{
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: center;
        }

        tr:hover{
            background: #fafafa;
        }

        .paid{
            color: green;
            font-weight: bold;
        }

        .non_paid{
            color: red;
            font-weight: bold;
        }

        .btn{

            padding: 8px 14px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            color: white;
            font-size: 14px;
        }

        .pay{
            background: #28a745;
        }

        .pay:hover{
            background: #218838;
        }

        .done{
            color: green;
            font-size: 18px;
        }

        .price{
            font-weight: bold;
            color: #444;
        }

    </style>

</head>

<body>

<h2>🦷 My pro Dental Sessions</h2>

<?php if(isset($_GET['success'])) { ?>
    <div class="success">
        ✅ Payment completed successfully
    </div>
<?php } ?>

<table>

    <tr>
        <th>ID</th>
        <th>Dentist</th>
        <th>Operation</th>
        <th>Price</th>
        <th>Status</th>
        <th>Date</th>
        <th>Action</th>
    </tr>

    <?php foreach ($sessions as $s) { ?>

        <tr>

            <td><?= $s['id'] ?></td>

            <td>
                Dr. <?= htmlspecialchars($s['dentist']) ?>
            </td>

            <td>
                <?= htmlspecialchars($s['operation_name']) ?>
            </td>

            <td class="price">
                <?= $s['total_price'] ?> DT
            </td>

            <td class="<?= $s['status_session'] ?>">

                <?= strtoupper($s['status_session']) ?>

            </td>

            <td>
                <?= $s['session_date'] ?>
            </td>

            <td>

                <?php if($s['status_session'] == 'non_paid') { ?>

                    <a 
                       class="btn pay"
                       href="?pay=<?= $s['id'] ?>"
                    >
                       💳 Pay
                    </a>

                <?php } else { ?>

                    <span class="done">
                        ✅ Paid
                    </span>

                <?php } ?>

            </td>

        </tr>

    <?php } ?>

</table>

</body>
</html>