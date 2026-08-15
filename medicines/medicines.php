<?php
require_once("config.php");

// SEARCH
$search = $_GET['search'] ?? "";

// ADD / EDIT
if(isset($_POST['save'])){
    $id = $_POST['id'];
    $name = $_POST['name'];
    $price = $_POST['price'];
    $quantity = $_POST['quantity'];
    $info = $_POST['info'];

    if($quantity == 0) $status = "out_of_stock";
    elseif($quantity < 5) $status = "faible";
    else $status = "en_stock";

    if($id == ""){
        pg_query($conn, "INSERT INTO medicaments(name,price,quantity,info,status)
        VALUES ('$name','$price','$quantity','$info','$status')");
    } else {
        pg_query($conn, "UPDATE medicaments 
        SET name='$name', price='$price', quantity='$quantity', info='$info', status='$status'
        WHERE id=$id");
    }
}

// DELETE
if(isset($_GET['delete'])){
    $id = $_GET['delete'];
    pg_query($conn, "DELETE FROM medicaments WHERE id=$id");
}

// FETCH
$query = "SELECT * FROM medicaments WHERE name ILIKE '%$search%' ORDER BY id DESC";
$result = pg_query($conn, $query);

// EDIT LOAD
$editData = null;
if(isset($_GET['edit'])){
    $id = $_GET['edit'];
    $res = pg_query($conn, "SELECT * FROM medicaments WHERE id=$id");
    $editData = pg_fetch_assoc($res);
}
?>

<!DOCTYPE html>

<html lang="en">
<head>
<meta charset="UTF-8">
<title>Medicines</title>

<!-- Bootstrap -->

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
body{background:#f4f6f9}
.card{border-radius:15px}
</style>

</head>

<body>

<div class="container mt-4">

<h2 class="text-center mb-4">💊 Gestion Medicaments</h2>

<!-- 🔍 SEARCH -->

<form method="GET" class="d-flex mb-3">
    <input type="text" name="search" class="form-control me-2" placeholder="Recherche..." value="<?= $search ?>">
    <button class="btn btn-primary">Search</button>
</form>

<div class="row">

<!-- FORM -->

<div class="col-md-4">
<div class="card p-3 shadow">

<h5><?= $editData ? "✏️ Edit" : "➕ Add" ?> Medicament</h5>

<form method="POST">
<input type="hidden" name="id" value="<?= $editData['id'] ?? '' ?>">

<input type="text" name="name" class="form-control mb-2" placeholder="Name"
value="<?= $editData['name'] ?? '' ?>" required>

<input type="number" name="price" class="form-control mb-2" placeholder="Price"
value="<?= $editData['price'] ?? '' ?>" required>

<input type="number" name="quantity" class="form-control mb-2" placeholder="Quantity"
value="<?= $editData['quantity'] ?? '' ?>" required>

<textarea name="info" class="form-control mb-2" placeholder="Info"><?= $editData['info'] ?? '' ?></textarea>

<button name="save" class="btn btn-success w-100">💾 Save</button>

</form>

</div>
</div>

<!-- TABLE -->

<div class="col-md-8">
<div class="card p-3 shadow">

<table class="table table-hover text-center">
<thead class="table-dark">
<tr>
<th>ID</th>
<th>Name</th>
<th>Price</th>
<th>Qty</th>
<th>Status</th>
<th>Actions</th>
</tr>
</thead>

<tbody>

<?php while($row = pg_fetch_assoc($result)): ?>

<tr>
<td><?= $row['id'] ?></td>
<td><?= $row['name'] ?></td>
<td><?= $row['price'] ?> DT</td>
<td><?= $row['quantity'] ?></td>

<td>
<?php
if($row['status']=="en_stock") echo "<span class='badge bg-success'>En stock</span>";
elseif($row['status']=="faible") echo "<span class='badge bg-warning'>Faible</span>";
elseif($row['status']=="out_of_stock") echo "<span class='badge bg-danger'>Out</span>";
else echo "<span class='badge bg-info'>Arrivage</span>";
?>
</td>

<td>
<a href="?edit=<?= $row['id'] ?>" class="btn btn-sm btn-primary">Edit</a>
<button onclick="confirmDelete(<?= $row['id'] ?>)" class="btn btn-sm btn-danger">Delete</button>
</td>

</tr>
<?php endwhile; ?>

</tbody>
</table>

</div>
</div>

</div>

</div>

<!-- JS -->

<script>
function confirmDelete(id){
    if(confirm("Are you sure to delete?")){
        window.location.href = "?delete=" + id;
    }
}
</script>

</body>
</html>
