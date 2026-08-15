<?php
session_start();

// protection: role = admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: ../views/auth/login.php?role=admin");
    exit;
}

$username = $_SESSION['username'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; }
        nav {
            background: #e74c3c; padding: 10px; color: white;
        }
        nav a {
            color: white; text-decoration: none; margin-right: 15px;
        }
        nav a:hover { text-decoration: underline; }
        .content { padding: 20px; }
    </style>
</head>
<body>

<nav>
    <strong>Admin Dashboard</strong> |
    <a href="#">Mon Profil</a>
    <a href="#">Gérer Utilisateurs</a>
    <a href="#">Statistiques</a>
    <a href="../medicines/add_medicines.php"> pharmacie</a>
    <a href="../views/auth/logout.php">Déconnecter</a>
</nav>

<div class="content">
    <h1>Bienvenue l'admin <?php echo htmlspecialchars($username); ?> !</h1>
    <p>Choisissez une option depuis le menu ci-dessus pour gérer le système.</p>
</div>

</body>
</html>