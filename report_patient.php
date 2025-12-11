<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$date = null;
$data = null;
$consultation_fee = 500; // Fixed consultation fee

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['report_date'];

    $sql = "
    SELECT 
        a.*, 
        p.name AS patient_name,
        d.name AS doctor_name,
        d.specialization,
        $consultation_fee AS consultation_fee,
        IFNULL(pb.pharmacy_total, 0) AS pharmacy_total,
        ($consultation_fee + IFNULL(pb.pharmacy_total, 0)) AS total_bill
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN doctors d ON a.doctor_id = d.id
    LEFT JOIN (
        SELECT pb.patient_id, SUM(pbi.quantity * pbi.price) AS pharmacy_total
        FROM pharmacy_bills pb
        JOIN pharmacy_bill_items pbi ON pb.id = pbi.bill_id
        WHERE DATE(pb.created_at) = ?
        GROUP BY pb.patient_id
    ) pb ON pb.patient_id = a.patient_id
    WHERE DATE(a.appointment_date) = ?
    ORDER BY a.appointment_time ASC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $date, $date);
    $stmt->execute();
    $data = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html>
<head>
<title>Patient Report</title>
<style>
body {
    margin:0;
    padding:28px;
    font-family: Arial, sans-serif;
    background: linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
}
.card {
    background:white;
    padding:30px;
    border-radius:14px;
    box-shadow:0 4px 14px rgba(0,0,0,0.1);
    max-width:1000px;
    margin:auto;
    position:relative;
}
form {
    display:flex;
    align-items:center;
    gap:15px;
    margin-bottom:20px;
    flex-wrap: wrap;
}
input[type="date"] {
    padding:10px;
    width:200px;
    border-radius:8px;
    border:1px solid #ccc;
}
/* Updated button styling */
.btn {
    padding:10px 18px;
    background: linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    border-radius:8px;
    text-decoration:none;
    border:0;
    cursor:pointer;
    font-weight:600;
}
.btn:hover {opacity:0.9;}

.table {
    width:100%;
    border-collapse:collapse;
    margin-top:15px;
    table-layout: fixed;
}
.table th, .table td {
    border-bottom:1px solid #ddd;
    padding:10px;
    word-wrap: break-word;
    text-align:center;
}
.table th {
    background:#eef;
}
h2, h3 {
    margin-top:0;
    text-align:center;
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
</head>

<body>

<!-- Top-right Go to Home button -->
<a href="admin_home.php" class="home-btn">Go to Home</a>

<div class="card">
<h2>Patient Report</h2>

<form method="POST">
    <label>Select Date:</label>
    <input type="date" name="report_date" required value="<?= htmlspecialchars($date) ?>">
    <button class="btn">Generate Report</button>
    <?php if ($date && $data && $data->num_rows > 0): ?>
        <button type="button" class="btn" onclick="window.print()">Print Report</button>
    <?php endif; ?>
</form>

<?php if ($data && $data->num_rows > 0): ?>
<h3>Patient Visits on <?= htmlspecialchars($date) ?></h3>

<table class="table">
<tr>
    <th>Patient</th>
    <th>Doctor</th>
    <th>Specialization</th>
    <th>Diagnosis / Reason</th>
    <th>Consultation Fee (₹)</th>
    <th>Pharmacy Bill (₹)</th>
    <th>Total Bill (₹)</th>
</tr>

<?php while ($r = $data->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($r['patient_name']) ?></td>
    <td><?= htmlspecialchars($r['doctor_name']) ?></td>
    <td><?= htmlspecialchars($r['specialization']) ?></td>
    <td><?= htmlspecialchars($r['reason']) ?></td>
    <td><?= number_format($r['consultation_fee'], 2) ?></td>
    <td><?= number_format($r['pharmacy_total'], 2) ?></td>
    <td><b><?= number_format($r['total_bill'], 2) ?></b></td>
</tr>
<?php endwhile; ?>

</table>
<?php elseif($date): ?>
<p style="text-align:center;">No patient visits found for <?= htmlspecialchars($date) ?>.</p>
<?php endif; ?>

</div>
</body>
</html>
