<?php
session_start();
require __DIR__ . '/../config/Database.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    die("Access denied");
}

$db = (new Database())->connect();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $birthDate = $_POST['date_naissance'] ?? '';
    $age = 0;

    if ($birthDate) {
        $age = (int) date_diff(date_create($birthDate), date_create('today'))->y;
    }

    $stmt = $db->prepare("
        INSERT INTO profil (
            username, nom, prenom, sexe, nationalite, date_naissance, age,
            lieu_naissance, governorat, rue, code_zip, maladie, blood_type,
            type_paiement, numero_card, type_card
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ON CONFLICT(username) DO UPDATE SET
            nom = excluded.nom,
            prenom = excluded.prenom,
            sexe = excluded.sexe,
            nationalite = excluded.nationalite,
            date_naissance = excluded.date_naissance,
            age = excluded.age,
            lieu_naissance = excluded.lieu_naissance,
            governorat = excluded.governorat,
            rue = excluded.rue,
            code_zip = excluded.code_zip,
            maladie = excluded.maladie,
            blood_type = excluded.blood_type,
            type_paiement = excluded.type_paiement,
            numero_card = excluded.numero_card,
            type_card = excluded.type_card
    ");

    $stmt->execute([
        $_SESSION['username'],
        $_POST['nom'] ?? '',
        $_POST['prenom'] ?? '',
        $_POST['sexe'] ?? '',
        $_POST['nationalite'] ?? '',
        $birthDate,
        $age,
        $_POST['lieu_naissance'] ?? '',
        $_POST['governorat'] ?? '',
        $_POST['rue'] ?? '',
        $_POST['code_zip'] ?? '',
        $_POST['maladie'] ?? '',
        $_POST['blood_type'] ?? '',
        $_POST['type_paiement'] ?? 'espece',
        $_POST['numero_card'] ?? '',
        $_POST['type_card'] ?? '',
    ]);

    header('Location: mon_profil.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer Profil</title>

<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
        font-family: 'Segoe UI', sans-serif;
    }

    body {
        background: linear-gradient(135deg, #4facfe, #00f2fe);
        min-height: 100vh;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .container {
        background: #fff;
        padding: 30px;
        border-radius: 20px;
        width: 100%;
        max-width: 700px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.2);
    }

    h2 {
        text-align: center;
        margin-bottom: 20px;
        color: #333;
    }

    .grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 15px;
    }

    .full {
        grid-column: span 2;
    }

    label {
        font-size: 14px;
        color: #555;
    }

    input, select {
        width: 100%;
        padding: 10px;
        border-radius: 10px;
        border: 1px solid #ddd;
        margin-top: 5px;
        transition: 0.3s;
    }

    input:focus, select:focus {
        border-color: #4facfe;
        outline: none;
        box-shadow: 0 0 5px rgba(79,172,254,0.5);
    }

    .btn {
        margin-top: 20px;
        width: 100%;
        padding: 12px;
        border: none;
        border-radius: 10px;
        background: linear-gradient(135deg, #43e97b, #38f9d7);
        color: white;
        font-size: 16px;
        cursor: pointer;
        transition: 0.3s;
    }

    .btn:hover {
        transform: scale(1.03);
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }

    .card-fields {
        display: none;
    }
</style>
</head>

<body>

<div class="container">
    <h2>Créer Profil Patient</h2>

    <form method="POST">
        <div class="grid">

            <div>
                <label>Nom</label>
                <input type="text" name="nom" required>
            </div>

            <div>
                <label>Prénom</label>
                <input type="text" name="prenom" required>
            </div>

            <div>
                <label>Sexe</label>
                <select name="sexe">
                    <option>Homme</option>
                    <option>Femme</option>
                </select>
            </div>

            <div>
                <label>Nationalité</label>
                <input type="text" name="nationalite">
            </div>

            <div>
                <label>Date de naissance</label>
                <input type="date" name="date_naissance">
            </div>

            <div>
                <label>Lieu de naissance</label>
                <input type="text" name="lieu_naissance">
            </div>

            <div>
                <label>Gouvernorat</label>
                <input type="text" name="governorat">
            </div>

            <div>
                <label>Rue</label>
                <input type="text" name="rue">
            </div>

            <div>
                <label>Code ZIP</label>
                <input type="text" name="code_zip">
            </div>

            <div>
                <label>Maladie</label>
                <input type="text" name="maladie">
            </div>

            <div>
                <label>Groupe sanguin</label>
                <input type="text" name="blood_type">
            </div>

            <div>
                <label>Type paiement</label>
                <select name="type_paiement" id="paymentType">
                    <option value="espece">Espèce</option>
                    <option value="card">Carte</option>
                </select>
            </div>

            <div class="card-fields full" id="cardFields">
                <label>Numéro carte</label>
                <input type="text" name="numero_card">

                <label style="margin-top:10px; display:block;">Type carte</label>
                <input type="text" name="type_card">
            </div>

        </div>

        <button class="btn" type="submit">Créer Profil</button>
    </form>
</div>

<script>
    const paymentType = document.getElementById('paymentType');
    const cardFields = document.getElementById('cardFields');

    paymentType.addEventListener('change', () => {
        if (paymentType.value === 'card') {
            cardFields.style.display = 'block';
        } else {
            cardFields.style.display = 'none';
        }
    });
</script>

</body>
</html>
