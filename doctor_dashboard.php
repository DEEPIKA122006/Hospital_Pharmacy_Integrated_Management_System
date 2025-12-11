<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Doctor Dashboard — A2D2</title>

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
    justify-content:space-between;
}

.header-left{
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
    box-shadow:0 8px 25px rgba(0,0,0,0.2);
}

.title{font-size:20px;font-weight:700}
.sub{font-size:13px;color:#777}

.logout-btn a{
    padding:10px 18px;
    background:linear-gradient(135deg,#ff5c5c,#ff0000);
    color:white;
    border-radius:12px;
    text-decoration:none;
    font-weight:600;
}
.logout-btn a:hover{
    opacity:0.9;
}

.container{max-width:1200px;margin:0 auto;}
.card{background:rgba(255,255,255,0.85);padding:28px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);margin-bottom:20px;backdrop-filter:blur(6px);}
.section-title{font-size:22px;margin-bottom:16px;}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;}
.box{background:white;padding:20px;border-radius:18px;box-shadow:0 8px 20px rgba(0,0,0,0.08);text-align:center;}
.btn{margin-top:10px;padding:10px 16px;border-radius:12px;background:linear-gradient(135deg,#7b61ff,#00d4ff);border:0;color:white;font-weight:600;cursor:pointer;}
.btn:hover{transform:translateY(-2px);transition:.2s;}
</style>

</head>

<body>
<div class="header">
    <div class="header-left">
        <div class="logo-block">A2D2</div>
        <div>
            <div class="title">Doctor Dashboard</div>
            <div class="sub">Welcome, Dr. <?= htmlspecialchars($_SESSION['name']) ?></div>
        </div>
    </div>
    <div class="logout-btn">
        <a href="logout.php">Logout</a>
    </div>
</div>

<div class="container">

    <div class="card">
        <h2 class="section-title">Doctor Tools</h2>

        <div class="grid">
            <div class="box">
                <h3>Appointments</h3>
                <p>View today's appointments</p>
                <a href="doctor_appointments.php" class="btn">Open</a>
            </div>

            <div class="box">
                <h3>Diagnosis & E-Prescriptions</h3>
                <p>Add/update diagnosis and prescribe medicines</p>
                <a href="doctor_patient_dashboard.php" class="btn">Open</a>
            </div>
        </div>
    </div>

</div>

</body>
</html>
