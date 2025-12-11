<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'pharmacist') {
    header("Location: login.php");
    exit;
}

$prescription_items = [];
$error = '';
$success = '';
$bill_generated = false;

// Fetch patients who have prescriptions
$patients = $conn->query("
    SELECT DISTINCT p.id, p.name, p.dob 
    FROM patients p
    JOIN prescriptions pr ON p.id = pr.patient_id
    ORDER BY p.name
");

// --------------------------------------
// LOAD PRESCRIPTION WHEN PATIENT SELECTED
// --------------------------------------
if (isset($_POST['patient_id'])) {
    $patient_id = (int)$_POST['patient_id'];

    $prescription = $conn->query("
        SELECT * FROM prescriptions 
        WHERE patient_id = $patient_id 
        ORDER BY created_at DESC 
        LIMIT 1
    ")->fetch_assoc();

    if ($prescription) {
        $prescription_id = $prescription['id'];

        // Load prescription items
        $items = $conn->query("
            SELECT 
                pi.*, 
                m.name AS med_name, 
                m.sale_price
            FROM prescription_items pi
            JOIN medicines m ON pi.medicine_id = m.id
            WHERE pi.prescription_id = $prescription_id
        ");

        while ($row = $items->fetch_assoc()) {
            $prescription_items[] = $row;
        }
    }
}

// --------------------------------------
// ISSUE MEDICINES AND GENERATE BILL
// --------------------------------------
if (isset($_POST['issue_medicine'])) {
    $patient_id = (int)$_POST['patient_id'];

    // Fetch latest prescription
    $prescription = $conn->query("
        SELECT * FROM prescriptions 
        WHERE patient_id = $patient_id 
        ORDER BY created_at DESC 
        LIMIT 1
    ")->fetch_assoc();

    if (!$prescription) {
        $error = "No prescription found.";
    } else {
        $prescription_id = $prescription['id'];

        // Load prescription items
        $items = $conn->query("
            SELECT 
                pi.*, 
                m.name AS med_name, 
                m.sale_price, 
                pi.medicine_id
            FROM prescription_items pi
            JOIN medicines m ON pi.medicine_id = m.id
            WHERE pi.prescription_id = $prescription_id
        ");

        $prescription_items = [];
        while ($row = $items->fetch_assoc()) {
            $prescription_items[] = $row;
        }

        // STOCK CHECK
        $insufficient = [];
        foreach ($prescription_items as $item) {
            $med_name = $item['med_name'];
            $qty_needed = $item['quantity'];

            $stock = $conn->query("
                SELECT SUM(stock_qty) AS total 
                FROM medicines 
                WHERE name = '$med_name'
            ")->fetch_assoc()['total'];

            if ($stock < $qty_needed) {
                $insufficient[] = $med_name;
            }
        }

        if (!empty($insufficient)) {
            $error = "Insufficient stock for: " . implode(", ", $insufficient);
        } else {
            // DEDUCT STOCK FIFO
            foreach ($prescription_items as $item) {
                $med_name = $item['med_name'];
                $qty = $item['quantity'];

                $batches = $conn->query("
                    SELECT id, stock_qty 
                    FROM medicines 
                    WHERE name = '$med_name' AND stock_qty > 0
                    ORDER BY expiry_date ASC
                ");

                while ($row = $batches->fetch_assoc()) {
                    if ($qty <= 0) break;

                    $deduct = min($row['stock_qty'], $qty);

                    $conn->query("
                        UPDATE medicines 
                        SET stock_qty = stock_qty - $deduct 
                        WHERE id = {$row['id']}
                    ");

                    $qty -= $deduct;
                }
            }

            // CALCULATE BILL AMOUNT
            $total = 0;
            foreach ($prescription_items as $item) {
                $total += ($item['quantity'] * $item['sale_price']);
            }

            // INSERT PHARMACY BILL
            $stmt = $conn->prepare("
                INSERT INTO pharmacy_bills 
                (patient_id, doctor_id, total_amount, created_at) 
                VALUES (?, ?, ?, NOW())
            ");

            $stmt->bind_param(
                "iid",
                $patient_id,
                $prescription['doctor_id'],
                $total
            );
            $stmt->execute();
            $bill_id = $stmt->insert_id;

            // INSERT BILL ITEMS
            foreach ($prescription_items as $item) {
                $stmt2 = $conn->prepare("
                    INSERT INTO pharmacy_bill_items 
                    (bill_id, medicine_id, medicine_name, quantity, price) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt2->bind_param(
                    "iisid",
                    $bill_id,
                    $item['medicine_id'],
                    $item['med_name'],
                    $item['quantity'],
                    $item['sale_price']
                );
                $stmt2->execute();
            }

            $success = "Medicines issued successfully. Bill Amount: ₹" . number_format($total, 2);
            $bill_generated = true;
        }
    }
}

// ------------------------------
// FETCH PATIENT + REFERRED DOCTOR
// ------------------------------
if ($bill_generated) {
    $patient = $conn->query("SELECT * FROM patients WHERE id = $patient_id")->fetch_assoc();

    $ref_doc = "Not Assigned";
    if (!empty($patient['referred_doctor_id'])) {
        $x = $conn->query("
            SELECT name 
            FROM doctors 
            WHERE id = {$patient['referred_doctor_id']}
        ")->fetch_assoc();

        if ($x) {
            $ref_doc = $x['name'];
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Issue Medicines — A2D2</title>
<style>
body{
    margin:0;
    padding:30px;
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
}
.card{
    background:#fff;
    padding:25px;
    border-radius:20px;
    box-shadow:0 8px 25px rgba(0,0,0,0.1);
    max-width:1100px;
    margin:auto;
    position:relative;
}
.table{
    width:100%;
    border-collapse:collapse;
    margin-top:20px;
}
.table th,.table td{
    border-bottom:1px solid #ddd;
    padding:10px;
    text-align:center;
}
.btn{
    padding:10px 14px;
    border-radius:12px;
    background:#4c6ef5;
    color:white;
    border:none;
    font-weight:600;
    cursor:pointer;
}
.error{
    color:red;
    margin-bottom:10px;
}
.success{
    color:green;
    margin-bottom:10px;
}
/* Home button top-right */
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
/* Styled select dropdown */
select{
    width:100%;
    padding:10px;
    border-radius:8px;
    border:1px solid #ccc;
    margin-bottom:15px;
    font-size:16px;
}
</style>
</head>
<body>

<!-- Home Button -->
<div class="home-btn">
    <a href="pharmacy_dashboard.php">Go to Home</a>
</div>

<div class="card">
    <h2>Issue Medicines</h2>

    <?= $error ? "<div class='error'>$error</div>" : "" ?>
    <?= $success ? "<div class='success'>$success</div>" : "" ?>

    <!-- PATIENT SELECT -->
    <form method="POST">
        <label>Select Patient</label>
        <select name="patient_id" onchange="this.form.submit()" required>
            <option value="">-- Select --</option>
            <?php while ($p = $patients->fetch_assoc()): ?>
                <option value="<?= $p['id'] ?>" 
                    <?= (isset($_POST['patient_id']) && $_POST['patient_id'] == $p['id']) ? 'selected' : '' ?>>
                    <?= $p['name'] ?> (<?= $p['dob'] ?>)
                </option>
            <?php endwhile; ?>
        </select>
    </form>

    <?php if (!empty($prescription_items) && !$bill_generated && !$error): ?>
        <h3>Prescription Items</h3>
        <table class="table">
            <tr>
                <th>Medicine</th>
                <th>Qty</th>
                <th>Stock</th>
                <th>Price</th>
            </tr>
            <?php foreach ($prescription_items as $item): ?>
            <tr>
                <td><?= $item['med_name'] ?></td>
                <td><?= $item['quantity'] ?></td>
                <td>
                    <?php
                        $stock = $conn->query("
                            SELECT SUM(stock_qty) AS total 
                            FROM medicines 
                            WHERE name = '{$item['med_name']}'
                        ")->fetch_assoc()['total'];
                        echo $stock;
                    ?>
                </td>
                <td><?= number_format($item['sale_price'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
        </table>

        <form method="POST">
            <input type="hidden" name="patient_id" value="<?= $_POST['patient_id'] ?>">
            <button class="btn" name="issue_medicine">Issue Medicines & Generate Bill</button>
        </form>
    <?php endif; ?>

    <?php if ($bill_generated): ?>
        <h3>Pharmacy Bill</h3>

        <p><b>Patient:</b> <?= $patient['name'] ?></p>
        <p><b>Doctor Referred By:</b> <?= $ref_doc ?></p>

        <table class="table">
            <tr>
                <th>Medicine</th>
                <th>Qty</th>
                <th>Price</th>
                <th>Total</th>
            </tr>
            <?php foreach ($prescription_items as $item): ?>
            <tr>
                <td><?= $item['med_name'] ?></td>
                <td><?= $item['quantity'] ?></td>
                <td><?= number_format($item['sale_price'], 2) ?></td>
                <td><?= number_format($item['quantity'] * $item['sale_price'], 2) ?></td>
            </tr>
            <?php endforeach; ?>
            <tr>
                <td colspan="3"><b>Total Bill</b></td>
                <td><b>₹<?= number_format($total, 2) ?></b></td>
            </tr>
        </table>
    <?php endif; ?>

</div>
</body>
</html>
