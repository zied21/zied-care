<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require __DIR__ . '/../config/Database.php';

$db = (new Database())->connect();

if (!isset($_SESSION['username'])) {
    die("Login required");
}

$username = $_SESSION['username'];

// حذف profile إذا ضغط delete
if (isset($_GET['delete']) && $_GET['delete'] == 1) {
    $stmt = $db->prepare("DELETE FROM profil WHERE username = ?");
    $stmt->execute([$username]);
    echo "<script>alert('Profil supprimé'); window.location='creer_profil.php';</script>";
    exit;
}

// جلب البيانات
$stmt = $db->prepare("SELECT * FROM profil WHERE username = ?");
$stmt->execute([$username]);
$profil = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profil) {
    echo "⚠ Vous n'avez pas encore créé de profil. <a href='creer_profil.php'>Créer Profil</a>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon Profil — DentaCare Pro</title>
<style>
    body { font-family: 'DM Sans', sans-serif; background: #f9f5ef; padding: 20px; }
    h1 { color: #4A7C6F; margin-bottom: 20px; }
    table { width: 100%; border-collapse: collapse; background: #fff; box-shadow: 0 4px 12px rgba(0,0,0,.08); border-radius: 8px; overflow: hidden; }
    th, td { padding: 12px 16px; text-align: left; border-bottom: 1px solid #e2d9cc; }
    th { background: #4A7C6F; color: #fff; }
    td { color: #2B2B2B; }
    tr:last-child td { border-bottom: none; }
    .buttons { margin-top: 20px; display: flex; gap: 12px; }
    .btn { padding: 10px 18px; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; }
    .btn-print { background: #6FA898; color: #fff; }
    .btn-edit { background: #B89A5A; color: #fff; }
    .btn-delete { background: #E25C5C; color: #fff; }
</style>
</head>
<body>

<h1>Mon Profil</h1>

<table>
    <tr><th>Champ</th><th>Valeur</th></tr>
    <tr><td>Nom</td><td><?= htmlspecialchars($profil['nom']) ?></td></tr>
    <tr><td>Prénom</td><td><?= htmlspecialchars($profil['prenom']) ?></td></tr>
    <tr><td>Sexe</td><td><?= htmlspecialchars($profil['sexe']) ?></td></tr>
    <tr><td>Nationalité</td><td><?= htmlspecialchars($profil['nationalite']) ?></td></tr>
    <tr><td>Date de naissance</td><td><?= htmlspecialchars($profil['date_naissance']) ?> (Age: <?= $profil['age'] ?> ans)</td></tr>
    <tr><td>Lieu de naissance</td><td><?= htmlspecialchars($profil['lieu_naissance']) ?></td></tr>
    <tr><td>Gouvernorat</td><td><?= htmlspecialchars($profil['governorat']) ?></td></tr>
    <tr><td>Rue</td><td><?= htmlspecialchars($profil['rue']) ?></td></tr>
    <tr><td>Code Zip</td><td><?= htmlspecialchars($profil['code_zip']) ?></td></tr>
    <tr><td>Maladie</td><td><?= htmlspecialchars($profil['maladie']) ?></td></tr>
    <tr><td>Blood Type</td><td><?= htmlspecialchars($profil['blood_type']) ?></td></tr>
    <tr><td>Type Paiement</td><td><?= htmlspecialchars($profil['type_paiement']) ?></td></tr>
    <?php if ($profil['type_paiement'] == 'card'): ?>
    <tr><td>Numero Card</td><td><?= htmlspecialchars($profil['numero_card']) ?></td></tr>
    <tr><td>Type Card</td><td><?= htmlspecialchars($profil['type_card']) ?></td></tr>
    <?php endif; ?>
</table>

<div class="buttons">
    <button class="btn btn-print" onclick="window.print()">Imprimer</button>
    <a href="edit_profil.php" class="btn btn-edit">Editer</a>
    <a href="?delete=1" onclick="return confirm('Voulez-vous vraiment supprimer votre profil ?');" class="btn btn-delete">Supprimer</a>
</div>

</body>
</html>