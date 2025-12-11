<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Pharmacist Dashboard — A2D2</title>

<style>
body{
    margin:0;
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
    padding:30px;
}
.header{
    max-width:1200px;
    margin:0 auto 30px;
    display:flex;
    align-items:center;
    gap:14px;
}
.logo-block{
    width:70px;
    height:70px;
    border-radius:18px;
    display:flex;
    align-items:center;
    justify-content:center;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    font-weight:800;
    font-size:20px;
}
.title{font-size:20px;font-weight:700}
.sub{font-size:13px;color:#777}
.container{max-width:1200px;margin:0 auto;}
.card{
    background:rgba(255,255,255,0.85);
    padding:28px;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
.box{
    background:white;
    padding:20px;
    border-radius:18px;
    text-align:center;
    box-shadow:0 8px 20px rgba(0,0,0,0.08);
}
.btn{
    margin-top:10px;
    padding:10px 16px;
    border-radius:12px;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    border:0;
    color:white;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
    display:inline-block;
}
.btn:hover{transform:translateY(-2px);transition:.2s;}

/* Logout button top-right */
.logout-btn{
    position: fixed;
    top: 20px;
    right: 30px;
    z-index: 999;
}
.logout-btn a{
    padding:10px 18px;
    background: linear-gradient(135deg,#ff6161,#ff0000);
    color:white;
    border-radius:12px;
    text-decoration:none;
    font-weight:600;
}
.logout-btn a:hover{
    opacity:0.9;
}
</style>

</head>

<body>

<!-- Logout Button -->
<div class="logout-btn">
    <a href="logout.php">Logout</a>
</div>

<div class="header">
    <div class="logo-block">A2D2</div>
    <div>
        <div class="title">Pharmacy Dashboard</div>
        <div class="sub">Medicine Inventory & Sales</div>
    </div>
</div>

<div class="container">

    <div class="card">
        <h2 class="section-title">Pharmacy Tools</h2>

        <div class="grid">
            <!-- Pharmacy Report Section -->
            <div class="card">
                <h2>Pharmacy Report</h2>
                <p>Generate daily medicine dispensing reports.</p>
                
                <form action="pharmacy_report.php" method="GET">
                    <button type="submit" class="btn">Generate Pharmacy Report</button>
                </form>
            </div>

            <div class="box">
                <h3>Medicine Stock</h3>
                <p>Update & track stock</p>
                <a href="inventory.php" class="btn">Open</a>
            </div>

            <div class="box">
                <h3>Issue Medicines</h3>
                <p>Bill & dispense medicines</p>
                <a href="issue_medicine.php" class="btn">Open</a>
            </div>

            <div class="box">
                <h3>Expiry Alerts</h3>
                <p>Check near-expiry items</p>
                <a href="expiry_alerts.php" class="btn">Open</a>
            </div>
        </div>
    </div>

</div>

</body>
</html>
