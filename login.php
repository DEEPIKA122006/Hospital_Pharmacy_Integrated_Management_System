<?php
session_start();
require_once __DIR__ . "/db.php";


$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === '' || $password === '') {
        $error = "Please enter username and password.";
    } else {

        $stmt = $conn->prepare("SELECT id, name, password, role FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {

            if ($password === $row['password']) {

                $_SESSION['user_id'] = $row['id'];
                $_SESSION['username'] = $username;
                $_SESSION['role'] = $row['role'];
                $_SESSION['name'] = $row['name'];

                switch ($row['role']) {
                    case 'admin': header("Location: admin_home.php"); exit;
                    case 'doctor': header("Location: doctor_dashboard.php"); exit;
                    case 'pharmacist': header("Location: pharmacy_dashboard.php"); exit;
                    case 'staff': header("Location: staff_dashboard.php"); exit;
                    case 'patient': header("Location: patient_home.php"); exit;
                }

            } else {
                $error = "Incorrect password.";
            }
        } else {
            $error = "User not found.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>A2D2 — Login</title>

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

input{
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
        
        <h2>Login</h2>

        <?php if($error): ?>
        <div class="error"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <label class="label">Username</label>
            <input type="text" name="username">

            <label class="label">Password</label>
            <input type="password" name="password">

            <button class="btn" type="submit">Login</button>
        </form>

        <p>Don't have an account? <a href="signup.php">Sign Up</a></p>

    </div>
</div>

</body>
</html>
