<?php
session_start();
require_once "db.php";

// Ensure patient login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header("Location: login.php");
    exit;
}

// Get logged-in patient info
$user_id = $_SESSION['user_id'] ?? 0;

// Fetch patient record
$stmt = $conn->prepare("SELECT * FROM patients WHERE user_id=?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$patient_result = $stmt->get_result();

if ($patient_result->num_rows === 0) {
    die("No patient record found for your account.");
}

$patient = $patient_result->fetch_assoc();
$patient_id = $patient['id'];
$patient_name = $patient['name'];

// Get selected date
$selected_date = $_POST['report_date'] ?? null;

/* ---------------------------------------------------------
   1. AUTO UPDATE APPOINTMENT STATUS IF PRESCRIPTION EXISTS
--------------------------------------------------------- */
if ($selected_date) {
    $check_pres = $conn->prepare("SELECT id FROM prescriptions WHERE patient_id=? AND DATE(created_at)=?");
    $check_pres->bind_param("is", $patient_id, $selected_date);
    $check_pres->execute();
    $has_pres = $check_pres->get_result()->num_rows;

    if ($has_pres > 0) {
        $update = $conn->prepare("UPDATE appointments SET status='Completed' WHERE patient_id=? AND DATE(appointment_date)=?");
        $update->bind_param("is", $patient_id, $selected_date);
        $update->execute();
    }
}

/* ---------------------------------------------------------
   2. FETCH APPOINTMENTS WITH DOCTOR NAME
--------------------------------------------------------- */
$appt_sql = "
    SELECT a.id, a.appointment_date, a.appointment_time, a.reason, a.status,
           d.name AS doctor_name
    FROM appointments a
    LEFT JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id=?
";
if ($selected_date) {
    $appt_sql .= " AND DATE(a.appointment_date)=?";
}
$appt_sql .= " ORDER BY a.appointment_date DESC, a.appointment_time DESC";

$appt_stmt = $conn->prepare($appt_sql);
if ($selected_date) {
    $appt_stmt->bind_param("is", $patient_id, $selected_date);
} else {
    $appt_stmt->bind_param("i", $patient_id);
}
$appt_stmt->execute();
$appt_result = $appt_stmt->get_result();

/* ---------------------------------------------------------
   3. FETCH PRESCRIPTIONS & DIAGNOSIS USING patient_id
--------------------------------------------------------- */
$pres_sql = "
    SELECT id, doctor_name, notes, created_at
    FROM prescriptions
    WHERE patient_id=?
";
if ($selected_date) {
    $pres_sql .= " AND DATE(created_at)=?";
}
$pres_sql .= " ORDER BY created_at DESC";

$pres_stmt = $conn->prepare($pres_sql);
if ($selected_date) {
    $pres_stmt->bind_param("is", $patient_id, $selected_date);
} else {
    $pres_stmt->bind_param("i", $patient_id);
}
$pres_stmt->execute();
$pres_result = $pres_stmt->get_result();

/* ---------------------------------------------------------
   4. FETCH PHARMACY BILLS
--------------------------------------------------------- */
$bill_sql = "
    SELECT id, total_amount, created_at 
    FROM pharmacy_bills 
    WHERE patient_id=?
";
if ($selected_date) {
    $bill_sql .= " AND DATE(created_at)=?";
}
$bill_sql .= " ORDER BY created_at DESC";

$bill_stmt = $conn->prepare($bill_sql);
if ($selected_date) {
    $bill_stmt->bind_param("is", $patient_id, $selected_date);
} else {
    $bill_stmt->bind_param("i", $patient_id);
}
$bill_stmt->execute();
$bill_result = $bill_stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Patient Reports — A2D2</title>
<style>
body { margin:0; padding:25px; background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb); font-family: Arial, sans-serif; }
.header { font-size:26px; font-weight:bold; text-align:center; margin-bottom:20px; position:relative; }
.card { background:white; padding:20px; border-radius:12px; box-shadow:0 4px 14px rgba(0,0,0,0.15); max-width:900px; margin:0 auto 20px auto; }
h3 { margin-top:0; }
table { width:100%; border-collapse:collapse; margin-top:15px; }
th, td { padding:10px; border-bottom:1px solid #ccc; text-align:left; }
th { background:#eef; }
.btn { padding:10px 16px; border:none; border-radius:8px; background:linear-gradient(135deg,#7b61ff,#00d4ff); color:white; cursor:pointer; margin-top:10px; font-size:14px; text-decoration:none; display:inline-block; }
.btn:hover{ opacity:0.9; }
input[type="date"] { width:100%; padding:10px; border-radius:8px; border:1px solid #ccc; margin-top:5px; margin-bottom:15px; }
</style>
</head>
<body>

<div class="header">
    Patient Reports
    <a href="patient_home.php" class="btn" style="position:absolute; right:0; top:0;">Home</a>
</div>

<div class="card">
    <form method="POST">
        <h3>Select Date</h3>
        <input type="date" name="report_date" required value="<?= htmlspecialchars($selected_date) ?>">
        <button type="submit" class="btn">Generate Report</button>
    </form>
</div>

<?php if ($selected_date): ?>

<div class="card">
    <button class="btn" onclick="window.print()">Print / Download PDF</button>
</div>

<div class="card">
    <h3>Patient Details</h3>
    <p><strong>Name:</strong> <?= htmlspecialchars($patient_name) ?></p>
</div>

<!-- APPOINTMENTS -->
<div class="card">
    <h3>Appointments</h3>
    <?php if ($appt_result->num_rows === 0): ?>
        <p>No appointments found for this date.</p>
    <?php else: ?>
    <table>
        <tr>
            <th>Doctor</th>
            <th>Date</th>
            <th>Time</th>
            <th>Reason</th>
            <th>Status</th>
        </tr>
        <?php while($row = $appt_result->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['doctor_name'] ?? 'Unknown') ?></td>
                <td><?= htmlspecialchars($row['appointment_date']) ?></td>
                <td><?= htmlspecialchars($row['appointment_time']) ?></td>
                <td><?= htmlspecialchars($row['reason']) ?></td>
                <td><?= htmlspecialchars($row['status']) ?></td>
            </tr>
        <?php endwhile; ?>
    </table>
    <?php endif; ?>
</div>

<!-- PRESCRIPTIONS & DIAGNOSIS -->
<div class="card">
    <h3>Prescriptions & Diagnosis</h3>

    <?php if ($pres_result->num_rows === 0): ?>
        <p>No prescriptions found for this date.</p>
    <?php else: ?>
        <?php while($pres = $pres_result->fetch_assoc()): ?>
            <p><strong>Date:</strong> <?= htmlspecialchars($pres['created_at']) ?> |
               <strong>Doctor:</strong> <?= htmlspecialchars($pres['doctor_name']) ?></p>
            <p><strong>Diagnosis / Notes:</strong><br><?= nl2br(htmlspecialchars($pres['notes'])) ?></p>

            <?php
            // Fetch medicines prescribed for this prescription
            $items_stmt = $conn->prepare("
                SELECT m.name AS med_name, pi.quantity
                FROM prescription_items pi
                LEFT JOIN medicines m ON pi.medicine_id = m.id
                WHERE pi.prescription_id=?
            ");
            $items_stmt->bind_param("i", $pres['id']);
            $items_stmt->execute();
            $items_res = $items_stmt->get_result();
            ?>

            <?php if ($items_res->num_rows > 0): ?>
                <ul>
                    <?php while($item = $items_res->fetch_assoc()): ?>
                        <li><?= htmlspecialchars($item['med_name']) ?> — Qty: <?= htmlspecialchars($item['quantity']) ?></li>
                    <?php endwhile; ?>
                </ul>
            <?php else: ?>
                <p><em>No medicines prescribed.</em></p>
            <?php endif; ?>

            <hr>
        <?php endwhile; ?>
    <?php endif; ?>
</div>

<!-- PHARMACY BILLS -->
<div class="card">
    <h3>Pharmacy Bills</h3>
    <?php if ($bill_result->num_rows === 0): ?>
        <p>No pharmacy bills found for this date.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>Bill ID</th>
                <th>Total Amount</th>
                <th>Date</th>
            </tr>
            <?php while($bill = $bill_result->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($bill['id']) ?></td>
                    <td><?= htmlspecialchars($bill['total_amount']) ?></td>
                    <td><?= htmlspecialchars($bill['created_at']) ?></td>
                </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

<?php endif; ?>

</body>
</html>
