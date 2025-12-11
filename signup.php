<?php
require_once __DIR__ . "/db.php";

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if ($name == "" || $username == "" || $password == "" || $role == "") {
        $message = "Please fill all fields.";
    } else {
        // CHECK IF USERNAME ALREADY EXISTS
        $check = $conn->prepare("SELECT id FROM users WHERE username=?");
        $check->bind_param("s", $username);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $message = "Username already taken!";
        } else {
            // INSERT INTO USERS TABLE
            $stmt = $conn->prepare("INSERT INTO users (name, username, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt) {
                $stmt->bind_param("ssss", $name, $username, $password, $role);
                if ($stmt->execute()) {
                    // AUTO-REGISTER PATIENT
                    if ($role === "patient") {
                        $user_id = $stmt->insert_id;
                        $stmt2 = $conn->prepare("INSERT INTO patients (user_id, name) VALUES (?, ?)");
                        if ($stmt2) {
                            $stmt2->bind_param("is", $user_id, $name);
                            $stmt2->execute();
                        }
                    }
                    header("Location: login.php?signup=1");
                    exit;
                } else {
                    $message = "Error creating account: " . $stmt->error;
                }
            } else {
                $message = "Database error: " . $conn->error;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>A2D2 — Sign Up</title>

<style>
body{
    margin:0;
    font-family:'Poppins',sans-serif;
    background:linear-gradient(135deg,#e3f6ff,#ffffff);
    padding:30px;
}
.header{
    max-width:1200px;
    margin:0 auto 30px;
    display:flex;
    align-items:center;
    gap:14px;
}
.logo-block{
    width:70px;height:70px;
    border-radius:18px;
    display:flex;align-items:center;justify-content:center;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:#fff;font-weight:800;font-size:20px;
    box-shadow:0 8px 25px rgba(0,0,0,0.2);
}
.title{font-size:20px;font-weight:700}
.sub{font-size:13px;color:#777}
.container{
    max-width:420px;
    margin:40px auto;
}
.card{
    background:rgba(255,255,255,0.85);
    padding:28px;
    border-radius:20px;
    box-shadow:0 10px 30px rgba(0,0,0,0.1);
    backdrop-filter:blur(6px);
}
h2{margin:0;text-align:center;font-size:22px;margin-bottom:18px;}
.label{margin-top:12px;margin-bottom:5px;font-weight:500;color:#444}
input,select{
    width:100%;
    padding:12px;
    border-radius:12px;
    border:1px solid #d9e7f7;
    font-size:15px;
}
.btn{
    width:100%;
    margin-top:18px;
    padding:12px;
    border:0;
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    color:white;
    font-weight:700;
    border-radius:12px;
    cursor:pointer;
    box-shadow:0 8px 20px rgba(0,0,0,0.15);
}
.btn:hover{
    transform:translateY(-2px);
    transition:0.2s;
}
.error{text-align:center;color:#c00;margin-bottom:10px;}
p{text-align:center;margin-top:10px;}
a{color:#7b61ff;font-weight:600;text-decoration:none;}
</style>

</head>

<body>

<div class="header">
    <div class="logo-block">A2D2</div>
    <div>
        <div class="title">A2D2 Multispeciality Hospital & Pharmacy</div>
        <div class="sub">Smart Integrated Management System</div>
    </div>
</div>

<div class="container">

    <div class="card">
        
        <h2>Create Account</h2>

        <?php if($message): ?>
        <div class="error"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <form method="POST">

            <label class="label">Full Name</label>
            <input type="text" name="name" required>

            <label class="label">Username</label>
            <input type="text" name="username" required>

            <label class="label">Password</label>
            <input type="password" name="password" required>

            <label class="label">Select Role</label>
            <select name="role" required>
                <option value="">-- Select Role --</option>
                <option value="admin">Admin</option>
                <option value="doctor">Doctor</option>
                <option value="pharmacist">Pharmacist</option>
                <option value="staff">Staff</option>
                <option value="patient">Patient</option>
            </select>

            <button class="btn" type="submit">Sign Up</button>
        </form>

        <p>Already have an account? <a href="login.php">Login</a></p>

    </div>
</div>

</body>
</html>
