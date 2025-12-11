<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: login.php");
    exit;
}

// Fetch medicines expiring within 30 days
$medicines = $conn->query("SELECT * FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL 30 DAY) ORDER BY expiry_date ASC");
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Expiry Alerts — A2D2</title>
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
    position:relative;
}
.table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}
.table th,.table td{
    border-bottom:1px solid #ddd;
    padding:10px;
    text-align:center;
}
.alert{
    color:red;
    font-weight:600;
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
    <h2>Expiry Alerts (Next 30 days)</h2>

    <?php if($medicines->num_rows == 0): ?>
        <p>No medicines nearing expiry.</p>
    <?php else: ?>
        <table class="table">
            <tr>
                <th>Name</th>
                <th>Batch</th>
                <th>Expiry Date</th>
                <th>Stock</th>
            </tr>
            <?php while($m = $medicines->fetch_assoc()): ?>
                <tr>
                    <td><?= $m['name'] ?></td>
                    <td><?= $m['batch_no'] ?></td>
                    <td class="alert"><?= $m['expiry_date'] ?></td>
                    <td><?= $m['stock_qty'] ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>
