<?php
session_start();
if ($_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "a2d2_db");

// ADD USER
if (isset($_POST['add_user'])) {
    $name = $_POST['name'];
    $username = $_POST['username'];
    $password = $_POST['password'];  
    $role = $_POST['role'];

    // insert into db
    $conn->query("INSERT INTO users (name, username, password, role)
                  VALUES ('$name','$username','$password','$role')");
}

// DELETE USER
if (isset($_GET['del'])) {
    $conn->query("DELETE FROM users WHERE id=".$_GET['del']);
}

$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Manage Users</title>
<style>

body{
  margin:0;
  padding:25px;
  font-family:Poppins, Inter, sans-serif;
  background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
}

.header{
  display:flex;
  justify-content:space-between;
  align-items:center;
  background:rgba(255,255,255,0.6);
  padding:15px 22px;
  border-radius:14px;
  box-shadow:0 10px 30px rgba(0,0,0,0.08);
  margin-bottom:25px;
}

.logo-block{
  width:70px;height:70px;
  border-radius:16px;
  background:linear-gradient(135deg,#7b61ff,#00d4ff);
  color:#fff;font-weight:800;
  display:flex;align-items:center;justify-content:center;
  font-size:18px;
}

.title{font-weight:700;font-size:18px;}
.sub{font-size:12px;color:#555;}

.nav a{
  padding:8px 16px;
  border-radius:999px;
  text-decoration:none;
  font-weight:600;
  background:rgba(255,255,255,0.8);
  box-shadow:0 4px 14px rgba(0,0,0,0.05);
  color:#074;
  margin-left:6px;
}
.nav a.ghost{
  background:transparent;
  border:1px solid #ddd;
  color:#777;
}

.container{
  max-width:1200px;
  margin:auto;
  display:grid;
  gap:22px;
}

.card{
  background:rgba(255,255,255,0.75);
  border:1px solid rgba(255,255,255,0.4);
  padding:22px;
  border-radius:14px;
  box-shadow:0 10px 30px rgba(0,0,0,0.06);
}

input,select{
  width:100%;
  padding:10px;
  border-radius:10px;
  border:1px solid #e2e8f0;
  margin-bottom:10px;
}

.btn{
  background:linear-gradient(90deg,#7b61ff,#00d4ff);
  padding:10px 16px;
  border:0;
  border-radius:12px;
  color:white;
  font-weight:700;
  cursor:pointer;
  box-shadow:0 8px 24px rgba(0,0,0,0.12);
}

table{
  width:100%;
  border-collapse:collapse;
  background:white;
  margin-top:12px;
}

th,td{
  padding:10px;
  border-bottom:1px solid #eee;
}

th{
  background:#f6f9ff;
  color:#333;
  font-weight:700;
}

</style>
</head>
<body>

<!-- HEADER -->
<div class="header">
    <div style="display:flex;align-items:center;gap:14px;">
        <div class="logo-block">A2D2</div>
        <div>
            <div class="title">A2D2 Multispeciality Hospital & Pharmacy</div>
            <div class="sub">Smart Integrated Management System</div>
        </div>
    </div>

    <div class="nav">
        <a href="admin_home.php">Dashboard</a>
        <a href="admin_manage_users.php">Users</a>
        <a href="admin_patient_records.php">Patients</a>
        <a href="admin_pharmacy_stock.php">Pharmacy</a>
        <a href="login.php" class="ghost">Logout</a>
    </div>
</div>

<div class="container">

<!-- ADD USER FORM -->
<div class="card">
<h2>Add New User</h2>

<form method="POST">

<input type="text" name="name" placeholder="Full Name" required>
<input type="text" name="username" placeholder="Username" required>
<input type="text" name="password" placeholder="Password" required>

<select name="role" required>
  <option value="">Select Role</option>
  <option value="admin">Admin</option>
  <option value="doctor">Doctor</option>
  <option value="pharmacist">Pharmacist</option>
  <option value="staff">Staff</option>
  <option value="patient">Patient</option>
</select>

<button class="btn" name="add_user">Add User</button>

</form>
</div>

<!-- USERS TABLE -->
<div class="card">
<h2>All Users</h2>

<table>
<tr>
<th>ID</th>
<th>Name</th>
<th>Username</th>
<th>Role</th>
<th>Created</th>
<th>Action</th>
</tr>

<?php while($u = $users->fetch_assoc()): ?>
<tr>
<td><?= $u['id'] ?></td>
<td><?= $u['name'] ?></td>
<td><?= $u['username'] ?></td>
<td><?= $u['role'] ?></td>
<td><?= $u['created_at'] ?></td>

<td><a href="?del=<?= $u['id'] ?>" style="color:red;">Delete</a></td>
</tr>
<?php endwhile; ?>

</table>
</div>

</div>

</body>
</html>
