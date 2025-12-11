<?php
session_start();
require_once "db.php";

// Ensure only staff can access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit;
}

$error = $success = "";

// Fetch doctors
$doctors = $conn->query("SELECT id, name FROM doctors ORDER BY name ASC");

if (isset($_POST['register_patient'])) {
    $name = trim($_POST['name']);
    $dob = $_POST['dob'];
    $doctor_id = (int)$_POST['doctor_id'];

    if ($name == "" || $dob == "" || $doctor_id <= 0) {
        $error = "Please fill all fields.";
    } else {

        // Generate username and default password
        $username = strtolower(str_replace(' ', '_', $name)) . rand(10,99);
        $password = '123456'; // default password
        $role = 'patient';

        // Insert into users table
        $stmt1 = $conn->prepare("INSERT INTO users (name, username, password, role) VALUES (?,?,?,?)");
        $stmt1->bind_param("ssss", $name, $username, $password, $role);

        if ($stmt1->execute()) {
            $user_id = $stmt1->insert_id;

            // Insert into patients table
            $stmt2 = $conn->prepare("INSERT INTO patients (user_id, name, dob, referred_doctor_id) VALUES (?,?,?,?)");
            $stmt2->bind_param("issi", $user_id, $name, $dob, $doctor_id);

            if ($stmt2->execute()) {
                $success = "Patient registered successfully!<br>
                            Username: <b>$username</b><br>
                            Password: <b>$password</b>";
            } else {
                $error = "Error inserting patient details: " . $stmt2->error;
            }

        } else {
            $error = "Error creating patient user: " . $stmt1->error;
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Register Patient — A2D2</title>
<style>
body{
    margin:0;
    padding:30px;
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
}
.card{
    background:rgba(255,255,255,0.85);
    padding:28px;
    border-radius:20px;
    max-width:600px;
    margin:auto;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
}
input,select{
    width:100%;
    padding:10px;
    margin-bottom:10px;
    border-radius:8px;
    border:1px solid #ccc;
}
.btn{
    padding:12px 18px;
    border-radius:12px;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    border:0;
    color:white;
    font-weight:600;
    cursor:pointer;
}
.success{
    color:green;
    margin-bottom:10px;
    font-weight:bold;
}
.error{
    color:red;
    margin-bottom:10px;
    font-weight:bold;
}
h2{text-align:center;margin-bottom:20px;}
label{font-weight:500;margin-bottom:5px;display:block;}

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
    <h2>Register Patient</h2>

    <?php if($error) echo "<div class='error'>$error</div>"; ?>
    <?php if($success) echo "<div class='success'>$success</div>"; ?>

    <form method="POST">
        <label>Patient Name</label>
        <input type="text" name="name" required>

        <label>Date of Birth</label>
        <input type="date" name="dob" required>

        <label>Referred Doctor</label>
        <select name="doctor_id" required>
            <option value="">-- Select Doctor --</option>
            <?php while($doc = $doctors->fetch_assoc()): ?>
                <option value="<?= $doc['id'] ?>"><?= htmlspecialchars($doc['name']) ?></option>
            <?php endwhile; ?>
        </select>

        <button class="btn" name="register_patient">Register Patient</button>
    </form>
</div>

</body>
</html>
