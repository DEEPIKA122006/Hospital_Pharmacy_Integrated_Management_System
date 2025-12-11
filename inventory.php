<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: login.php");
    exit;
}

// Add / Update medicine
if(isset($_POST['save_medicine'])){
    $id = $_POST['id'] ?? null;
    $name = $_POST['name'];
    $brand = $_POST['brand'];
    $batch_no = $_POST['batch_no'];
    $expiry = $_POST['expiry_date'];
    $sale_price = $_POST['sale_price'];
    $stock = $_POST['stock_qty'];

    if($id){ // update
        $stmt = $conn->prepare("UPDATE medicines SET name=?, brand=?, batch_no=?, expiry_date=?, sale_price=?, stock_qty=? WHERE id=?");
        $stmt->bind_param("ssssdii",$name,$brand,$batch_no,$expiry,$sale_price,$stock,$id);
        $stmt->execute();
        $msg = "Medicine updated successfully!";
    } else { // add new
        $stmt = $conn->prepare("INSERT INTO medicines (name, brand, batch_no, expiry_date, sale_price, stock_qty) VALUES (?,?,?,?,?,?)");
        $stmt->bind_param("ssssdi",$name,$brand,$batch_no,$expiry,$sale_price,$stock);
        $stmt->execute();
        $msg = "Medicine added successfully!";
    }
}

// Fetch all medicines
$medicines = $conn->query("SELECT * FROM medicines ORDER BY name");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Inventory — A2D2</title>
<style>
body{
    margin:0;
    padding:30px;
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
}
.card{
    background:rgba(255,255,255,0.85);
    padding:28px;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
    max-width:1000px;
    margin:auto;
    margin-bottom:30px;
}
input,select{
    width:100%;
    padding:10px;
    margin-bottom:10px;
    border-radius:8px;
    border:1px solid #ccc;
}
.btn{
    padding:10px 16px;
    border-radius:12px;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    border:0;
    color:white;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
}
.success{
    color:green;
    margin-bottom:10px;
}
.table{
    width:100%;
    border-collapse:collapse;
}
.table th,.table td{
    border-bottom:1px solid #ddd;
    padding:10px;
    text-align:center;
}
h2{
    text-align:center;
    margin-bottom:20px;
}
/* Home button top-right */
.home-btn{
    position: fixed;
    top: 20px;
    right: 30px;
    z-index: 999;
}
.home-btn a{
    padding:10px 18px;
    background: linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    border-radius:12px;
    text-decoration:none;
    font-weight:600;
}
</style>
</head>
<body>

<!-- Home Button -->
<div class="home-btn">
    <a href="pharmacy_dashboard.php">Go to Home</a>
</div>

<div class="card">
    <h2>Medicine Inventory</h2>
    <?php if(isset($msg)) echo "<div class='success'>$msg</div>"; ?>

    <form method="POST">
        <input type="hidden" name="id">
        <label>Medicine Name</label>
        <input type="text" name="name" required>

        <label>Brand</label>
        <input type="text" name="brand">

        <label>Batch No</label>
        <input type="text" name="batch_no">

        <label>Expiry Date</label>
        <input type="date" name="expiry_date">

        <label>Sale Price</label>
        <input type="number" name="sale_price" step="0.01" required>

        <label>Stock Quantity</label>
        <input type="number" name="stock_qty" required>

        <button class="btn" name="save_medicine">Save Medicine</button>
    </form>
</div>

<div class="card">
    <h2>All Medicines</h2>
    <table class="table">
        <tr>
            <th>Name</th>
            <th>Brand</th>
            <th>Batch</th>
            <th>Expiry</th>
            <th>Price</th>
            <th>Stock</th>
        </tr>
        <?php while($m = $medicines->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($m['name']) ?></td>
                <td><?= htmlspecialchars($m['brand']) ?></td>
                <td><?= htmlspecialchars($m['batch_no']) ?></td>
                <td><?= htmlspecialchars($m['expiry_date']) ?></td>
                <td><?= number_format($m['sale_price'],2) ?></td>
                <td><?= htmlspecialchars($m['stock_qty']) ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
</div>

</body>
</html>
