<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit;
}
require_once "db.php"; // database connection

$consultation_fee = 500; // standard fee
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Staff Dashboard — A2D2</title>
<style>
body{
    margin:0;font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
    padding:30px;
}
.header{max-width:1200px;margin:0 auto 30px;display:flex;gap:14px;align-items:center;}
.logo-block{width:70px;height:70px;border-radius:18px;display:flex;justify-content:center;align-items:center;background:linear-gradient(135deg,#7b61ff,#00d4ff);color:#fff;font-weight:800;font-size:20px;}
.title{font-size:20px;font-weight:700}
.sub{font-size:13px;color:#777}
.container{max-width:1200px;margin:auto;}
.card{background:rgba(255,255,255,0.85);padding:28px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
.box{background:white;padding:20px;border-radius:18px;text-align:center;box-shadow:0 8px 20px rgba(0,0,0,0.08);}
.btn{background:linear-gradient(135deg,#7b61ff,#00d4ff);padding:10px 16px;border:0;color:white;font-weight:600;border-radius:12px;cursor:pointer;}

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
        <div class="title">Staff Dashboard</div>
        <div class="sub">General Operations</div>
    </div>
</div>

<div class="container">
    <div class="card">
        <h2 class="section-title">Staff Tools</h2>
        <div class="grid">
            <!-- Register Patient -->
            <div class="box">
                <h3>Register Patient</h3>
                <p>Add new patient details</p>
                <a href="register_patient.php" class="btn">Open</a>
            </div>

            <!-- Update Patient -->
            <div class="box">
                <h3>Update Patient</h3>
                <p>Edit patient information</p>
                <a href="update_patient.php" class="btn">Open</a>
            </div>

            <!-- Generate Hospital Bill -->
            <div class="box">
                <h3>Generate Bill</h3>
                <p>Standard consultation fee: ₹<?= $consultation_fee ?></p>
                <a href="generate_bill.php" class="btn">Open</a>
            </div>

            <!-- Patient Report -->
            <div class="box">
                <h3>Patient Report</h3>
                <p>View details and bill history of a patient</p>
                <a href="patient_report.php" class="btn">Open</a>
            </div>
        </div>
    </div>
</div>

</body>
</html>
