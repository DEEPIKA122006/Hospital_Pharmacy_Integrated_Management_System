<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit;
}

$selected_patient_id = $_GET['patient_id'] ?? '';
$report = [];
$total_amount = 0;

// Fetch patients
$patients = $conn->query("SELECT * FROM patients ORDER BY name ASC");

// Fetch patient bills
if ($selected_patient_id) {
    $sql = "
        SELECT hb.id AS bill_id, d.name AS doctor_name, hb.amount, hb.created_at
        FROM hospital_bills hb
        LEFT JOIN doctors d ON hb.doctor_id=d.id
        WHERE hb.patient_id=?
        ORDER BY hb.created_at DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $selected_patient_id);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($report as $row) {
        $total_amount += $row['amount'];
    }

    $patient_name = $conn->query("SELECT name FROM patients WHERE id=$selected_patient_id")->fetch_assoc()['name'];
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Patient Report — A2D2</title>
<style>
body{margin:0;padding:30px;font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#e3f6ff,#ffffff);}
.container{max-width:1200px;margin:auto;position:relative;}
.card{background:rgba(255,255,255,0.85);padding:28px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);}
select,input,button{padding:10px;margin-bottom:10px;border-radius:8px;border:1px solid #ccc;}
button{background:linear-gradient(135deg,#7b61ff,#00d4ff);color:white;border:none;cursor:pointer;padding:8px 18px;}
table{width:100%;border-collapse:collapse;margin-top:15px;}
th, td{border:1px solid #ddd;padding:10px;text-align:center;}
th{background:linear-gradient(135deg,#7b61ff,#00d4ff);color:white;}
.total-box{text-align:right;font-weight:bold;margin-top:15px;font-size:16px;}

/* Go to Home Button */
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
.home-btn a:hover{
    opacity:0.9;
}
</style>
</head>
<body>

<!-- Go to Home Button -->
<div class="home-btn">
    <a href="staff_dashboard.php">Go to Home</a>
</div>

<div class="container">
    <div class="card">
        <h2>Patient Report</h2>

        <form method="GET">
            <label>Select Patient: </label>
            <select name="patient_id" required onchange="this.form.submit()">
                <option value="">-- Select Patient --</option>
                <?php while($p = $patients->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>" <?= ($selected_patient_id==$p['id'])?'selected':'' ?>><?= $p['name'] ?></option>
                <?php endwhile; ?>
            </select>
        </form>

        <?php if ($selected_patient_id): ?>
            <h3>Report for <?= htmlspecialchars($patient_name) ?></h3>

            <?php if(count($report)===0): ?>
                <p>No bills found for this patient.</p>
            <?php else: ?>
                <table>
                    <tr>
                        <th>Bill ID</th>
                        <th>Doctor Referred By</th>
                        <th>Amount (₹)</th>
                        <th>Date</th>
                    </tr>
                    <?php foreach($report as $row): ?>
                        <tr>
                            <td><?= $row['bill_id'] ?></td>
                            <td><?= htmlspecialchars($row['doctor_name'] ?? 'N/A') ?></td>
                            <td><?= number_format($row['amount'],2) ?></td>
                            <td><?= date('d-m-Y', strtotime($row['created_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
                <div class="total-box">
                    Total Amount: ₹<?= number_format($total_amount,2) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

    </div>
</div>

</body>
</html>
