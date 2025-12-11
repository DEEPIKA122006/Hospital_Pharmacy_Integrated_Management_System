<?php
session_start();
require_once "db.php";

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit;
}

$error = $success = "";

// Fetch patients & doctors
$patients = $conn->query("SELECT id, name FROM patients ORDER BY name ASC");
$doctors = $conn->query("SELECT id, name FROM doctors ORDER BY name ASC");

// Handle update
if (isset($_POST['update_patient'])) {
    $patient_id = (int)$_POST['patient_id'];
    $name = trim($_POST['name']);
    $dob = $_POST['dob'];
    $doctor_id = (int)$_POST['doctor_id'];

    if ($patient_id <= 0 || $name == "" || $dob == "" || $doctor_id <= 0) {
        $error = "Please fill all fields.";
    } else {
        $stmt = $conn->prepare("UPDATE patients SET name=?, dob=?, referred_doctor_id=? WHERE id=?");
        $stmt->bind_param("ssii", $name, $dob, $doctor_id, $patient_id);
        if ($stmt->execute()) {
            $success = "Patient updated successfully!";
        } else {
            $error = "Error updating patient.";
        }
    }
}

// Fetch selected patient
$selected_patient = null;
if(isset($_POST['patient_id']) && $_POST['patient_id'] != "") {
    $pid = (int)$_POST['patient_id'];
    $selected_patient = $conn->query("SELECT * FROM patients WHERE id=$pid")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Update Patient — A2D2</title>
<style>
body{margin:0;padding:30px;font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#e3f6ff,#ffffff);}
.card{background:rgba(255,255,255,0.85);padding:28px;border-radius:20px;max-width:600px;margin:auto;box-shadow:0 10px 30px rgba(0,0,0,0.1);}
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

<div class="card">
<h2>Update Patient</h2>
<?php if($error) echo "<div class='error'>$error</div>"; ?>
<?php if($success) echo "<div class='success'>$success</div>"; ?>

<form method="POST">
    <label>Select Patient</label>
    <select name="patient_id" onchange="this.form.submit()">
        <option value="">-- Select Patient --</option>
        <?php while($p = $patients->fetch_assoc()): ?>
            <option value="<?= $p['id'] ?>" <?= ($selected_patient && $selected_patient['id']==$p['id'])?'selected':'' ?>>
                <?= htmlspecialchars($p['name']) ?>
            </option>
        <?php endwhile; ?>
    </select>
</form>

<?php if($selected_patient): ?>
<form method="POST">
    <input type="hidden" name="patient_id" value="<?= $selected_patient['id'] ?>">
    <label>Patient Name</label>
    <input type="text" name="name" value="<?= htmlspecialchars($selected_patient['name']) ?>" required>

    <label>Date of Birth</label>
    <input type="date" name="dob" value="<?= $selected_patient['dob'] ?>" required>

    <label>Referred Doctor</label>
    <select name="doctor_id" required>
        <?php while($doc = $doctors->fetch_assoc()): ?>
            <option value="<?= $doc['id'] ?>" <?= ($selected_patient['referred_doctor_id']==$doc['id'])?'selected':'' ?>>
                <?= htmlspecialchars($doc['name']) ?>
            </option>
        <?php endwhile; ?>
    </select>

    <button class="btn" name="update_patient">Update Patient</button>
</form>
<?php endif; ?>

</div>
</body>
</html>
