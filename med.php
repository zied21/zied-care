<!DOCTYPE html>

<head>
    <title>Formulaire</title>
</head>
<body>

<form method="POST" action="info.php">

<table border="1">

<tr>
<td><label>Nom</label></td>
<td><input type="text" name="name"></td>
</tr><br>

<tr>
<td><label>Prénom</label></td>
<td><input type="text" name="prenom"></td>
</tr><br>

<tr>
<td><label>Date de naissance</label></td>
<td>
Jour <input type="text" name="jour">
Mois <input type="text" name="mois">
Année <input type="text" name="annee">
</td>
</tr><br>

<tr>
<td><label>Situation</label></td>
<td>
<input type="radio" name="situation" value="célibataire"> Célibataire
<input type="radio" name="situation" value="Marié"> Marié
<input type="radio" name="situation" value="Divorcé"> Divorcé
</td>
</tr><br>

<tr>
<td><label>Email</label></td>
<td><input type="email" name="mail"></td>
</tr><br>

<tr>
<td><label>Site web</label></td>
<td><input type="text" name="site"></td>
</tr><br>

<tr>
<td><label>Login</label></td>
<td><input type="text" name="login"></td>
</tr><br>

<tr>
<td><label>Password</label></td>
<td><input type="password" name="password"></td>
</tr><br>

<tr>
<td><label>Langages</label></td>
<td>
<input type="checkbox" name="lang[]" value="C"> C
<input type="checkbox" name="lang[]" value="C++"> C++
<input type="checkbox" name="lang[]" value="Java"> Java
<input type="checkbox" name="lang[]" value="PHP"> PHP
</td>
</tr><br>

<tr>
<td><label>Catégorie</label></td>
<td>
<select name="categorie">
<option>Sport</option>
<option>Politique</option>
<option>Technologie</option>
<option>Media</option>
<option>Musique</option>
</select>
</td>
</tr>
<br>

<tr>
<td><button type="submit" name="print">Imprimer</button></td>
<td><button type="reset">Remise à zéro</button></td>
</tr>

</table>

</form>

<hr>

<?php
if(isset($_POST['print'])){

    echo "<h3>Les informations :</h3>";
    echo "<table border='1'>";

    echo "<tr><td>Nom</td><td>".$_POST['name']."</td></tr>";
    echo "<tr><td>Prénom</td><td>".$_POST['prenom']."</td></tr>";
    echo "<tr><td>Date</td><td>".$_POST['jour']."/".$_POST['mois']."/".$_POST['annee']."</td></tr>";
    echo "<tr><td>Situation</td><td>".$_POST['situation']."</td></tr>";
    echo "<tr><td>Email</td><td>".$_POST['mail']."</td></tr>";
    echo "<tr><td>Site</td><td>".$_POST['site']."</td></tr>";
    echo "<tr><td>Login</td><td>".$_POST['login']."</td></tr>";
    echo "<tr><td>Catégorie</td><td>".$_POST['categorie']."</td></tr>";

    
    if(!empty($_POST['lang'])){
        echo "<tr><td>Langages</td><td>".implode(", ", $_POST['lang'])."</td></tr>";
    }

    echo "</table>";
}
?>

</body>
</html>