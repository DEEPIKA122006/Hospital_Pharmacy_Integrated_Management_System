<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$date = null;
$hospital_bills = [];
$pharmacy_bills = [];
$hospital_total = 0;
$pharmacy_total = 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $date = $_POST['report_date'];

    // Fetch hospital bills
    $stmt = $conn->prepare("
        SELECT hb.id, hb.amount, hb.created_at, 
               p.name AS patient_name, d.name AS doctor_name
        FROM hospital_bills hb
        JOIN patients p ON hb.patient_id = p.id
        LEFT JOIN doctors d ON hb.doctor_id = d.id
        WHERE DATE(hb.created_at) = ?
        ORDER BY hb.created_at ASC
    ");
    $stmt->bind_param("s", $date);
    $stmt->execute();
    $hospital_bills = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($hospital_bills as $hb) {
        $hospital_total += $hb['amount'];
    }

    // Fetch pharmacy bills and total
    $stmt2 = $conn->prepare("
        SELECT pb.id AS bill_id, p.name AS patient_name, d.name AS doctor_name, 
               SUM(pbi.quantity * pbi.price) AS total_amount
        FROM pharmacy_bills pb
        JOIN pharmacy_bill_items pbi ON pb.id = pbi.bill_id
        JOIN patients p ON pb.patient_id = p.id
        LEFT JOIN doctors d ON p.referred_doctor_id = d.id
        WHERE DATE(pb.created_at) = ?
        GROUP BY pb.id
        ORDER BY pb.id ASC
    ");
    $stmt2->bind_param("s", $date);
    $stmt2->execute();
    $pharmacy_bills = $stmt2->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($pharmacy_bills as $pb) {
        $pharmacy_total += $pb['total_amount'];
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Combined Bill Report</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin:0;
            padding:25px;
            background: linear-gradient(135deg,#f0f7ff,#fff7fb);
        }
        .card {
            background:white;
            padding:30px;
            border-radius:12px;
            box-shadow:0 4px 14px rgba(0,0,0,0.15);
            max-width:1000px;
            margin:20px auto;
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
            width:220px;
            border-radius:8px;
            border:1px solid #ccc;
        }
        .btn {
            padding:10px 16px;
            border:none;
            border-radius:8px;
            font-weight:bold;
            background: linear-gradient(135deg,#7b61ff,#00d4ff);
            color:white;
            cursor:pointer;
        }
        .btn:hover{opacity:0.9;}
        table {
            width:100%;
            border-collapse:collapse;
            margin-top:15px;
            table-layout: fixed;
        }
        th, td {
            border-bottom:1px solid #ccc;
            padding:10px;
            text-align:center;
            word-wrap: break-word;
        }
        th { background:#eef; }
        h2, h3 { margin-top:0; text-align:center; }
        p { font-weight:bold; text-align:right; margin-top:10px; }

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
    <h2>Combined Bills Report</h2>

    <form method="POST">
        <label>Select Date:</label>
        <input type="date" name="report_date" required value="<?= htmlspecialchars($date) ?>">
        <button class="btn">Generate Report</button>
        <?php if ($date && (count($hospital_bills) > 0 || count($pharmacy_bills) > 0)): ?>
            <button type="button" class="btn" onclick="window.print()">Print Report</button>
        <?php endif; ?>
    </form>

    <?php if ($date && (count($hospital_bills) > 0 || count($pharmacy_bills) > 0)): ?>

        <!-- Hospital Bills -->
        <h3>Hospital Bills (Date: <?= htmlspecialchars($date) ?>)</h3>
        <?php if (count($hospital_bills) === 0): ?>
            <p>No hospital bills found for this date.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Bill ID</th>
                    <th>Patient Name</th>
                    <th>Doctor</th>
                    <th>Amount (₹)</th>
                </tr>
                <?php foreach ($hospital_bills as $hb): ?>
                <tr>
                    <td><?= $hb['id'] ?></td>
                    <td><?= htmlspecialchars($hb['patient_name']) ?></td>
                    <td><?= htmlspecialchars($hb['doctor_name'] ?? 'N/A') ?></td>
                    <td><?= number_format($hb['amount'],2) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            <p>Total Hospital Bills: ₹<?= number_format($hospital_total,2) ?></p>
        <?php endif; ?>

        <!-- Pharmacy Bills -->
        <h3>Pharmacy Bills (Date: <?= htmlspecialchars($date) ?>)</h3>
        <?php if (count($pharmacy_bills) === 0): ?>
            <p>No pharmacy bills found for this date.</p>
        <?php else: ?>
            <table>
                <tr>
                    <th>Bill ID</th>
                    <th>Patient Name</th>
                    <th>Doctor Referred By</th>
                    <th>Total Amount (₹)</th>
                </tr>
                <?php foreach ($pharmacy_bills as $pb): ?>
                <tr>
                    <td><?= $pb['bill_id'] ?></td>
                    <td><?= htmlspecialchars($pb['patient_name']) ?></td>
                    <td><?= htmlspecialchars($pb['doctor_name'] ?? 'N/A') ?></td>
                    <td><?= number_format($pb['total_amount'],2) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            <p>Total Pharmacy Bills: ₹<?= number_format($pharmacy_total,2) ?></p>
        <?php endif; ?>

        <!-- Grand Total -->
        <h3>Grand Total: ₹<?= number_format($hospital_total + $pharmacy_total,2) ?></h3>

    <?php elseif($date): ?>
        <p>No bills found for <?= htmlspecialchars($date) ?>.</p>
    <?php endif; ?>

</div>

</body>
</html>
