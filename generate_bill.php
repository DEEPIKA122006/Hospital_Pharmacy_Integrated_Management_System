<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit;
}

$error = '';
$success = '';
$bill_generated = false;
$consultation_fee = 500; // Standard fee

// Fetch patients
$patients = $conn->query("SELECT * FROM patients ORDER BY name ASC");

// Handle bill generation
if (isset($_POST['generate_bill'])) {
    $patient_id = (int)$_POST['patient_id'];

    // Fetch patient
    $patient = $conn->query("SELECT * FROM patients WHERE id=$patient_id")->fetch_assoc();
    if (!$patient) {
        $error = "Patient not found.";
    } else {
        $doctor_id = $patient['referred_doctor_id'];

        $stmt = $conn->prepare("INSERT INTO hospital_bills (patient_id, doctor_id, amount, created_at) VALUES (?, ?, ?, NOW())");
        $stmt->bind_param("iid", $patient_id, $doctor_id, $consultation_fee);
        $stmt->execute();
        $bill_id = $stmt->insert_id;

        $success = "Hospital bill generated successfully! Bill ID: $bill_id, Amount: ₹$consultation_fee";
        $bill_generated = true;
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Generate Hospital Bill — A2D2</title>
<style>
body{margin:0;padding:30px;font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#e3f6ff,#ffffff);}
.container{max-width:1200px;margin:auto;position:relative;}
.card{background:rgba(255,255,255,0.85);padding:28px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);}
input,select{width:100%;padding:10px;margin-bottom:10px;border-radius:8px;border:1px solid #ccc;}
.btn{padding:10px 16px;border-radius:12px;background:linear-gradient(135deg,#7b61ff,#00d4ff);border:0;color:white;font-weight:600;cursor:pointer;}
.success{color:green;margin-bottom:10px;}
.error{color:red;margin-bottom:10px;}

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
        <h2>Generate Hospital Bill</h2>

        <?php if($error) echo "<div class='error'>$error</div>"; ?>
        <?php if($success) echo "<div class='success'>$success</div>"; ?>

        <form method="POST">
            <label>Choose Patient</label>
            <select name="patient_id" required>
                <option value="">-- Select Patient --</option>
                <?php while($p = $patients->fetch_assoc()): ?>
                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                <?php endwhile; ?>
            </select>
            <button class="btn" name="generate_bill">Generate Bill</button>
        </form>

        <?php if($bill_generated): ?>
            <p><strong>Patient:</strong> <?= htmlspecialchars($patient['name']) ?></p>
            <p><strong>Doctor Referred By:</strong> 
                <?php
                $doctor = $conn->query("SELECT name FROM doctors WHERE id=".$patient['referred_doctor_id'])->fetch_assoc();
                echo htmlspecialchars($doctor['name'] ?? 'N/A');
                ?>
            </p>
            <p><strong>Amount:</strong> ₹<?= number_format($consultation_fee,2) ?></p>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
