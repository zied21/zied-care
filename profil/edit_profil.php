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

// جلب البيانات الحالية
$stmt = $db->prepare("SELECT * FROM profil WHERE username = ?");
$stmt->execute([$username]);
$profil = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$profil) {
    echo "⚠ Vous n'avez pas encore créé de profil. <a href='creer_profil.php'>Créer Profil</a>";
    exit;
}

// تحديث البيانات إذا ضغط save
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nom = $_POST['nom'];
    $prenom = $_POST['prenom'];
    $sexe = $_POST['sexe'];
    $nationalite = $_POST['nationalite'];
    $date_naissance = $_POST['date_naissance'];
    $lieu_naissance = $_POST['lieu_naissance'];
    $governorat = $_POST['governorat'];
    $rue = $_POST['rue'];
    $code_zip = $_POST['code_zip'];
    $maladie = $_POST['maladie'];
    $blood_type = $_POST['blood_type'];
    $type_paiement = $_POST['type_paiement'];
    $numero_card = ($type_paiement == 'card') ? $_POST['numero_card'] : null;
    $type_card = ($type_paiement == 'card') ? $_POST['type_card'] : null;

    // حساب العمر
    $age = null;
    if (!empty($date_naissance)) {
        $birthDate = new DateTime($date_naissance);
        $today = new DateTime();
        $age = $today->diff($birthDate)->y;
    }

    $stmt = $db->prepare("UPDATE profil SET 
        nom=?, prenom=?, sexe=?, nationalite=?, date_naissance=?, lieu_naissance=?, age=?, 
        governorat=?, rue=?, code_zip=?, maladie=?, blood_type=?, type_paiement=?, numero_card=?, type_card=? 
        WHERE username=?");

    $stmt->execute([
        $nom, $prenom, $sexe, $nationalite, $date_naissance, $lieu_naissance, $age,
        $governorat, $rue, $code_zip, $maladie, $blood_type, $type_paiement, $numero_card, $type_card, $username
    ]);

    echo "<script>alert('Profil mis à jour avec succès'); window.location='mon_profil.php';</script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Modifier Profil — DentaCare Pro</title>
<style>
    body { font-family: 'DM Sans', sans-serif; background: #f9f5ef; padding: 20px; }
    h1 { color: #4A7C6F; margin-bottom: 20px; }
    form { background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,.08); max-width: 600px; }
    label { display: block; margin-top: 12px; font-weight: 500; }
    input, select { width: 100%; padding: 8px 12px; margin-top: 4px; border-radius: 6px; border: 1px solid #ccc; }
    button { margin-top: 20px; padding: 10px 18px; background: #6FA898; color: #fff; border: none; border-radius: 6px; cursor: pointer; font-weight: 500; }
</style>
</head>
<body>

<h1>Modifier Profil</h1>

<form method="POST">
    <label>Nom:</label>
    <input type="text" name="nom" value="<?= htmlspecialchars($profil['nom']) ?>" required>

    <label>Prénom:</label>
    <input type="text" name="prenom" value="<?= htmlspecialchars($profil['prenom']) ?>" required>

    <label>Sexe:</label>
    <select name="sexe">
        <option <?= $profil['sexe']=='Homme' ? 'selected' : '' ?>>Homme</option>
        <option <?= $profil['sexe']=='Femme' ? 'selected' : '' ?>>Femme</option>
    </select>

    <label>Nationalité:</label>
    <input type="text" name="nationalite" value="<?= htmlspecialchars($profil['nationalite']) ?>">

    <label>Date de naissance:</label>
    <input type="date" name="date_naissance" value="<?= $profil['date_naissance'] ?>">

    <label>Lieu de naissance:</label>
    <input type="text" name="lieu_naissance" value="<?= htmlspecialchars($profil['lieu_naissance']) ?>">

    <label>Gouvernorat:</label>
    <input type="text" name="governorat" value="<?= htmlspecialchars($profil['governorat']) ?>">

    <label>Rue:</label>
    <input type="text" name="rue" value="<?= htmlspecialchars($profil['rue']) ?>">

    <label>Code Zip:</label>
    <input type="text" name="code_zip" value="<?= htmlspecialchars($profil['code_zip']) ?>">

    <label>Maladie:</label>
    <input type="text" name="maladie" value="<?= htmlspecialchars($profil['maladie']) ?>">

    <label>Blood Type:</label>
    <input type="text" name="blood_type" value="<?= htmlspecialchars($profil['blood_type']) ?>">

    <label>Type Paiement:</label>
    <select name="type_paiement" onchange="toggleCardFields(this.value)">
        <option value="espece" <?= $profil['type_paiement']=='espece' ? 'selected' : '' ?>>Espece</option>
        <option value="card" <?= $profil['type_paiement']=='card' ? 'selected' : '' ?>>Card</option>
    </select>

    <div id="cardFields" style="display: <?= $profil['type_paiement']=='card' ? 'block' : 'none' ?>;">
        <label>Numero Card:</label>
        <input type="text" name="numero_card" value="<?= htmlspecialchars($profil['numero_card']) ?>">
        <label>Type Card:</label>
        <input type="text" name="type_card" value="<?= htmlspecialchars($profil['type_card']) ?>">
    </div>

    <button type="submit">Enregistrer les modifications</button>
</form>

<script>
function toggleCardFields(value) {
    document.getElementById('cardFields').style.display = (value=='card') ? 'block' : 'none';
}
</script>

</body>
</html>