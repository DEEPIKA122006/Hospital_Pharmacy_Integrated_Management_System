<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Admin Dashboard</title>

<style>
body{
    margin:0;
    padding:28px;
    font-family: Arial, sans-serif;
    background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
}

/* Header */
.header{
    max-width:1200px;
    margin:0 auto 20px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    background:rgba(255,255,255,0.8);
    padding:18px 22px;
    border-radius:14px;
    box-shadow:0 10px 30px rgba(0,0,0,0.08);
}
.logo-block{
    width:70px;
    height:70px;
    border-radius:16px;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:#fff;
    font-size:18px;
    font-weight:800;
    display:flex;
    align-items:center;
    justify-content:center;
}
.title{ font-size:18px; font-weight:700; }
.sub{ font-size:12px; color:#555; }

.nav a{
    padding:8px 16px;
    text-decoration:none;
    background:white;
    color:#444;
    font-weight:bold;
    border-radius:20px;
    border:1px solid #ddd;
    margin-left:8px;
}
.nav a:hover{
    background:#e9e9e9;
}

/* Cards */
.container{
    max-width:1200px;
    margin:20px auto;
    display:grid;
    grid-template-columns:repeat(auto-fit, minmax(280px, 1fr));
    gap:20px;
}
.card{
    background:white;
    padding:25px 20px;
    border-radius:14px;
    box-shadow:0 4px 14px rgba(0,0,0,0.08);
    display:flex;
    flex-direction:column;
    justify-content:space-between;
}
.card h3{
    margin-top:0;
    margin-bottom:10px;
    font-size:20px;
}
.card p{
    flex-grow:1;
    font-size:14px;
    color:#555;
}

/* Gradient button */
.btn{
    padding:10px 18px;
    background: linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    font-weight:bold;
    text-decoration:none;
    border-radius:10px;
    display:inline-block;
    text-align:center;
    margin-top:15px;
    transition:opacity 0.2s;
}
.btn:hover{
    opacity:0.9;
}
</style>

</head>
<body>

<!-- HEADER -->
<div class="header">
    <div style="display:flex; align-items:center; gap:14px;">
        <div class="logo-block">A2D2</div>
        <div>
            <div class="title">A2D2 Multispeciality Hospital & Pharmacy</div>
            <div class="sub">Smart Integrated Management System</div>
        </div>
    </div>

    <div class="nav">
        <a href="admin_manage_users.php">Manage Users</a>
        <a href="admin_doctors.php">Manage Doctors</a>
        <a href="login.php">Logout</a>
    </div>
</div>

<h2 style="text-align:center; margin-bottom:20px;">Admin Reports</h2>

<div class="container">

    <!-- CARD 1: Doctor Reports -->
    <div class="card">
        <h3>Doctor Reports</h3>
        <p>Daily doctor schedules, consultations & patient list</p>
        <a href="report_doctor.php" class="btn">Open</a>
    </div>

    <!-- CARD 2: Bill Reports -->
    <div class="card">
        <h3>Bill Reports</h3>
        <p>Hospital + Pharmacy bills for selected date</p>
        <a href="report_bills.php" class="btn">Open</a>
    </div>

    <!-- CARD 3: Patient Reports -->
    <div class="card">
        <h3>Patient Reports</h3>
        <p>Patient diagnosis, bills & doctor consulted</p>
        <a href="report_patient.php" class="btn">Open</a>
    </div>

</div>

</body>
</html>
