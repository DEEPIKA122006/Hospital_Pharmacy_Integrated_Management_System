<?php
session_start();
require_once "db.php";

// Ensure doctor login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit;
}

$doctor_name = $_SESSION['name']; // Doctor's name from session

// Check if a date is submitted
$selected_date = $_POST['appointment_date'] ?? '';

$appointments = [];
if ($selected_date) {
    $sql = "SELECT a.*, p.name AS patient_name, d.name AS doctor_name 
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN doctors d ON a.doctor_id = d.id
            WHERE d.name = ? AND DATE(a.appointment_date) = ?
            ORDER BY a.appointment_time";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $doctor_name, $selected_date);
    $stmt->execute();
    $appointments = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Doctor Appointments — A2D2</title>
<style>
body {
    margin:0;
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
    padding:30px;
}
.header {
    max-width:1200px;
    margin:0 auto 20px;
    display:flex;
    align-items:center;
    gap:14px;
    justify-content:space-between;
}
.header-left {
    display:flex;
    align-items:center;
    gap:14px;
}
.logo-block {
    width:70px;height:70px;
    border-radius:18px;
    display:flex;align-items:center;justify-content:center;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;font-weight:800;font-size:20px;
}
.title{font-size:20px;font-weight:700}
.sub{font-size:13px;color:#777}
.home-btn a{
    padding:8px 16px;
    border-radius:12px;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    text-decoration:none;
    font-weight:600;
}
.home-btn a:hover{opacity:0.9;}

.container{max-width:1200px;margin:0 auto;}
.card{
    background:rgba(255,255,255,0.85);
    padding:28px;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
    margin-bottom:20px;
    backdrop-filter:blur(6px);
}
.table{
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
}
.table th,.table td{
    border-bottom:1px solid #ddd;
    padding:10px;
    text-align:left;
}
.table th{
    background:#eef;
}
form{margin-bottom:20px; display:flex; flex-wrap:wrap; align-items:center; gap:10px;}
input[type=date]{
    padding:8px 12px; 
    font-size:14px; 
    border-radius:8px; 
    border:1px solid #ccc;
}
input[type=submit]{
    padding:8px 16px; 
    font-size:14px; 
    cursor:pointer; 
    border-radius:8px;
    border:none;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    font-weight:600;
}
</style>
</head>
<body>

<div class="header">
    <div class="header-left">
        <div class="logo-block">A2D2</div>
        <div>
            <div class="title">Appointments</div>
            <div class="sub">Dr. <?= htmlspecialchars($doctor_name) ?></div>
        </div>
    </div>
    <div class="header-right">
        <span class="home-btn"><a href="doctor_dashboard.php">Go to Home</a></span>
    </div>
</div>

<div class="container">
    <div class="card">
        <form method="post">
            <label for="appointment_date">Select Date: </label>
            <input type="date" name="appointment_date" id="appointment_date" value="<?= htmlspecialchars($selected_date) ?>" required>
            <input type="submit" value="Show Appointments">
        </form>

        <?php if($selected_date): ?>
            <h3>Appointments for <?= htmlspecialchars($selected_date) ?></h3>
            <table class="table">
                <tr>
                    <th>Time</th>
                    <th>Patient Name</th>
                    <th>Reason</th>
                    <th>Status</th>
                </tr>
                <?php if($appointments && $appointments->num_rows > 0): ?>
                    <?php while($a = $appointments->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['appointment_time']) ?></td>
                        <td><?= htmlspecialchars($a['patient_name']) ?></td>
                        <td><?= htmlspecialchars($a['reason']) ?></td>
                        <td><?= htmlspecialchars($a['status']) ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="4">No appointments scheduled for this date.</td></tr>
                <?php endif; ?>
            </table>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
