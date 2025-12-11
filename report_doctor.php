<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
require_once "db.php";

$step = 1;
$doctor_name = null;
$date = null;
$data = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_name = trim($_POST['doctor_name'] ?? '');
    $date = $_POST['report_date'] ?? '';
    $step = 2;

    // Fetch appointments for the doctor name on the selected date
    $sql = "
        SELECT a.*, 
               p.name AS patient_name, 
               d.id AS doctor_id, 
               d.name AS doctor_name, 
               d.specialization,
               (
                   SELECT COUNT(*) 
                   FROM prescriptions pr
                   WHERE pr.patient_id = a.patient_id
               ) AS pres_count
        FROM appointments a
        JOIN patients p ON a.patient_id = p.id
        JOIN doctors d ON a.doctor_id = d.id
        WHERE d.name = ?
          AND DATE(a.appointment_date) = ?
        ORDER BY a.appointment_time ASC
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        die("Prepare failed: " . $conn->error);
    }
    $stmt->bind_param("ss", $doctor_name, $date);
    $stmt->execute();
    $data = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Doctor Report</title>
<meta charset="utf-8">
<style>
body {
    margin:0;
    padding:28px;
    font-family:Arial, sans-serif;
    background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
}
.card {
    background:white;
    padding:20px;
    border-radius:14px;
    box-shadow:0 4px 14px rgba(0,0,0,0.1);
    max-width:900px;
    margin:20px auto;
}
input,select{
    width:100%;
    padding:10px;
    margin-top:8px;
    margin-bottom:14px;
    border-radius:8px;
    border:1px solid #ccc;
}
.btn {
    padding:10px 16px;
    border:none;
    border-radius:8px;
    font-weight:bold;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    cursor:pointer;
}
.btn:hover{opacity:0.9;}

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

.notice{color:#666;margin:12px 0;}

.print-btn{
    padding:10px 16px;
    background:#28a745;
    color:white;
    border-radius:8px;
    border:0;
    cursor:pointer;
    margin-bottom:10px;
}

.back{
    display:inline-block;
    margin-top:10px;
    padding:8px 12px;
    background:#eee;
    border-radius:8px;
    text-decoration:none;
    color:#333;
}

/* Top-right home button */
.home-btn{
    position:fixed;
    top:20px;
    right:20px;
    padding:8px 14px;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    border-radius:8px;
    text-decoration:none;
    font-weight:bold;
    z-index:1000;
}
.home-btn:hover{opacity:0.9;}
</style>
<script>
function printReport() {
    window.print();
}
</script>
</head>
<body>

<!-- Top-right Go to Home button -->
<a href="admin_home.php" class="home-btn">Go to Home</a>

<div class="card">
    <h2>Doctor Report</h2>

    <?php if ($step === 1): ?>

    <form method="POST">
        <label>Select Doctor</label>
        <select name="doctor_name" required>
            <option value="">-- Select Doctor --</option>
            <?php
            $dr = $conn->query("SELECT name, specialization FROM doctors ORDER BY specialization, name");
            while ($d = $dr->fetch_assoc()):
                $dn = htmlspecialchars($d['name']);
                $spec = htmlspecialchars($d['specialization']);
                echo "<option value=\"{$dn}\">{$dn} ({$spec})</option>";
            endwhile;
            ?>
        </select>

        <label>Select Date</label>
        <input type="date" name="report_date" required>

        <button class="btn" type="submit">Generate Report</button>
    </form>

    <?php else: ?>

    <?php if (!$data || $data->num_rows === 0): ?>
        <h3>No appointments found for <?= htmlspecialchars($doctor_name) ?> on <?= htmlspecialchars($date) ?></h3>
        <a class="back" href="report_doctor.php">Back</a>
    <?php else: ?>

        <?php
        $first = $data->fetch_assoc();
        $displayDoctor = htmlspecialchars($first['doctor_name'] ?? $doctor_name);
        $data->data_seek(0); // rewind
        ?>

        <button class="print-btn" onclick="printReport()">Print Report</button>

        <h3>Doctor: <?= $displayDoctor ?></h3>
        <h4>Date: <?= htmlspecialchars($date) ?></h4>

        <table class="table" role="table" aria-label="Appointments">
            <thead>
                <tr>
                    <th>Patient Name</th>
                    <th>Time</th>
                    <th>Status</th>
                    <th>Reason</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($row = $data->fetch_assoc()): 
                $status = ($row['pres_count'] > 0) ? 'Completed' : ($row['status'] ?? '');
            ?>
                <tr>
                    <td><?= htmlspecialchars($row['patient_name']) ?></td>
                    <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                    <td><?= htmlspecialchars($status) ?></td>
                    <td><?= htmlspecialchars($row['reason']) ?></td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>

        <a class="back" href="report_doctor.php">Back</a>
    <?php endif; ?>

    <?php endif; ?>
</div>

</body>
</html>
