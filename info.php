<!DOCTYPE html>
<html>
<head>
    <title>Info</title>
</head>
<body>

<h3>Les informations :</h3>

<table border="1">

<tr><td>Nom</td><td><?php echo $_POST['name'] ?? ''; ?></td></tr>
<tr><td>Prénom</td><td><?php echo $_POST['prenom'] ?? ''; ?></td></tr>

<tr>
<td>Date</td>
<td>
<?php 
echo ($_POST['jour'] ?? '') . "/" . ($_POST['mois'] ?? '') . "/" . ($_POST['annee'] ?? '');
?>
</td>
</tr>

<tr><td>Situation</td><td><?php echo $_POST['situation'] ?? ''; ?></td></tr>
<tr><td>Email</td><td><?php echo $_POST['mail'] ?? ''; ?></td></tr>
<tr><td>Site</td><td><?php echo $_POST['site'] ?? ''; ?></td></tr>
<tr><td>Login</td><td><?php echo $_POST['login'] ?? ''; ?></td></tr>

<tr><td>Catégorie</td><td><?php echo $_POST['categorie'] ?? ''; ?></td></tr>

<tr>
<td>Langages</td>
<td>
<?php 
if (!empty($_POST['lang'])) {
    echo implode(", ", $_POST['lang']);
} else {
    echo "Aucun";
}
?>
</td>
</tr>

</table>

</body>
</html>