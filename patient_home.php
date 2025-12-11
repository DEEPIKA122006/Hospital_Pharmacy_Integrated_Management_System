<?php
session_start();

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header("Location: login.php");
    exit;
}

$name = $_SESSION['name'];
?>

<!DOCTYPE html>
<html>
<head>
<title>Patient Dashboard</title>

<style>
body{
  margin:0;
  padding:25px;
  font-family:Poppins, Inter, sans-serif;
  background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
}

/* HEADER */
.header{
  display:flex;
  justify-content:space-between;
  align-items:center;
  background:rgba(255,255,255,0.6);
  padding:15px 22px;
  border-radius:14px;
  box-shadow:0 10px 30px rgba(0,0,0,0.08);
  margin-bottom:25px;
}

.logo-block{
  width:70px;height:70px;
  border-radius:16px;
  background:linear-gradient(135deg,#7b61ff,#00d4ff);
  color:#fff;font-weight:800;
  display:flex;align-items:center;justify-content:center;
  font-size:18px;
}

.title{font-weight:700;font-size:18px;}
.sub{font-size:12px;color:#555;}

.nav a{
  padding:8px 16px;
  border-radius:999px;
  text-decoration:none;
  font-weight:600;
  background:rgba(255,255,255,0.8);
  box-shadow:0 4px 14px rgba(0,0,0,0.05);
  color:#074;
  margin-left:6px;
}
.nav a.ghost{
  background:transparent;
  border:1px solid #ddd;
  color:#777;
}

/* GRID */
.container{
  max-width:1200px;
  margin:auto;
  display:grid;
  grid-template-columns:1fr 1fr 1fr;
  gap:22px;
}

.card{
  background:rgba(255,255,255,0.75);
  border:1px solid rgba(255,255,255,0.4);
  padding:22px;
  border-radius:14px;
  box-shadow:0 10px 30px rgba(0,0,0,0.06);
}

.btn{
  background:linear-gradient(90deg,#7b61ff,#00d4ff);
  padding:10px 16px;
  border:0;
  border-radius:12px;
  color:white;
  font-weight:700;
  cursor:pointer;
  text-decoration:none;
  display:inline-block;
  margin-top:14px;
}

h2,h3{
  margin:0 0 12px 0;
}
</style>

</head>
<body>

<!-- HEADER -->
<div class="header">
    <div style="display:flex;align-items:center;gap:14px;">
        <div class="logo-block">A2D2</div>
        <div>
            <div class="title">Patient Dashboard</div>
            <div class="sub">Welcome, <?= htmlspecialchars($name) ?></div>
        </div>
    </div>

    <div class="nav">
        <a href="patient_home.php">Home</a>
        <a href="login.php" class="ghost">Logout</a>
    </div>
</div>

<h2 style="text-align:center;">Patient Portal</h2>

<div class="container">

    <!-- My Appointments -->
    <div class="card">
        <h3>My Appointments</h3>
        <p>View upcoming visits</p>
        <a class="btn" href="patient_appointments.php">Open</a>
    </div>

    <!-- My Reports -->
    <div class="card">
        <h3>My Reports and E-Prescriptions</h3>
        <p>View test results</p>
        <a class="btn" href="patient_reports.php">Open</a>
    </div>

</div>

</body>
</html>
