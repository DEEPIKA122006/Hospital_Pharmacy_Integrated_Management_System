<?php
require_once __DIR__ . '/db.php';
session_start();

// Allow only admin and pharmacist
if (!isset($_SESSION['role']) || !in_array($_SESSION['role'], ['admin', 'pharmacist'])) {
    echo "<div style='padding:20px;color:red;font-weight:bold;'>Access Denied</div>";
    exit;
}

$report = [];
$total_for_day = 0;
$selected_date = $_GET['date'] ?? "";

if ($selected_date) {

    // FIXED QUERY → DOCTOR REFERRAL FROM patients TABLE
    $sql = "
        SELECT 
            pb.id AS bill_id,
            pat.name AS patient_name,
            rd.name AS referred_doctor_name,  
            pbi.medicine_name,
            pbi.quantity,
            pbi.price
        FROM pharmacy_bills pb
        JOIN pharmacy_bill_items pbi ON pb.id = pbi.bill_id
        LEFT JOIN patients pat ON pb.patient_id = pat.id
        LEFT JOIN doctors rd ON pat.referred_doctor_id = rd.id
        WHERE DATE(pb.created_at) = ?
        ORDER BY pb.id DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $selected_date);
    $stmt->execute();
    $report = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    foreach ($report as $row) {
        $total_for_day += ($row['quantity'] * $row['price']);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Pharmacy Report</title>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 30px;
            background: linear-gradient(135deg, #e3f6ff, #ffffff);
        }
        .card {
            background: rgba(255,255,255,0.85);
            padding: 28px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            max-width: 1200px;
            margin: auto;
            margin-bottom: 30px;
        }
        h2 {
            text-align: center;
            color: #043873;
            margin-bottom: 20px;
        }
        /* Home Button at top-right */
        .home-btn {
            position: fixed;
            top: 20px;
            right: 30px;
            z-index: 999;
        }
        .home-btn a {
            padding: 10px 18px;
            background: linear-gradient(135deg, #7b61ff, #00d4ff);
            color: white;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table th, table td {
            border-bottom: 1px solid #ddd;
            padding: 10px;
            text-align: center;
        }
        table th {
            background: linear-gradient(135deg, #7b61ff, #00d4ff);
            color: white;
        }
        .total-box {
            margin-top: 20px;
            text-align: right;
            font-size: 18px;
            font-weight: bold;
        }
        .form-box {
            text-align: center;
            margin-bottom: 20px;
        }
        input[type="date"] {
            padding: 10px;
            width: 220px;
            border-radius: 8px;
            border: 1px solid #ccc;
        }
        button {
            padding: 10px 18px;
            background: linear-gradient(135deg, #7b61ff, #00d4ff);
            color: white;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
        }
        button:hover {
            opacity: 0.9;
        }
    </style>
</head>
<body>

<!-- Home Button -->
<div class="home-btn">
    <a href="pharmacy_dashboard.php">Go to Home</a>
</div>

<div class="card">

    <h2>Pharmacy Report</h2>

    <div class="form-box">
        <form method="GET">
            <label><strong>Select Date: </strong></label>
            <input type="date" name="date" required value="<?= htmlspecialchars($selected_date) ?>">
            <button type="submit">Generate</button>
        </form>
    </div>

    <?php if ($selected_date): ?>
        <h3>Report for <?= htmlspecialchars($selected_date) ?></h3>

        <?php if (count($report) == 0): ?>
            <p>No records found.</p>
        <?php else: ?>

            <table>
                <tr>
                    <th>Bill ID</th>
                    <th>Patient Name</th>
                    <th>Doctor Referred By</th>
                    <th>Medicine</th>
                    <th>Quantity</th>
                    <th>Price (₹)</th>
                    <th>Total (₹)</th>
                </tr>

                <?php foreach ($report as $row): ?>
                    <tr>
                        <td><?= $row['bill_id'] ?></td>
                        <td><?= htmlspecialchars($row['patient_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['referred_doctor_name'] ?? 'N/A') ?></td>
                        <td><?= htmlspecialchars($row['medicine_name']) ?></td>
                        <td><?= $row['quantity'] ?></td>
                        <td><?= number_format($row['price'], 2) ?></td>
                        <td><?= number_format($row['quantity'] * $row['price'], 2) ?></td>
                    </tr>
                <?php endforeach; ?>

            </table>

            <div class="total-box">
                Total Amount for the Day: ₹<?= number_format($total_for_day, 2) ?>
            </div>

        <?php endif; ?>

    <?php endif; ?>

</div>

</body>
</html>
