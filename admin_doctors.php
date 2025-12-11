<?php
session_start();
require_once "db.php";

// Only allow admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// -------------------
// ADD DOCTOR
// -------------------
if (isset($_POST['add_doctor'])) {
    $name = trim($_POST['name']);
    $spec = trim($_POST['specialization']);
    $contact = trim($_POST['contact']);
    $email = trim($_POST['email']);

    // Insert doctor safely
    $stmt = $conn->prepare("INSERT INTO doctors (name, specialization, contact, email) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $spec, $contact, $email);
    if ($stmt->execute()) {
        $_SESSION['msg'] = "Doctor added successfully!";
    } else {
        $_SESSION['msg'] = "Error: " . $stmt->error;
    }
    $stmt->close();
    header("Location: admin_doctors.php");
    exit;
}

// -------------------
// DELETE DOCTOR
// -------------------
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Delete doctor slots first to maintain FK integrity
    $stmt = $conn->prepare("DELETE FROM doctor_slots WHERE doctor_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    // Delete doctor
    $stmt = $conn->prepare("DELETE FROM doctors WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: admin_doctors.php");
    exit;
}

// -------------------
// ADD SLOT
// -------------------
if (isset($_POST['add_slot'])) {
    $doctor_id = (int)$_POST['doctor_id'];
    $slot = $_POST['slot_time'];

    $stmt = $conn->prepare("INSERT INTO doctor_slots (doctor_id, slot_time) VALUES (?, ?)");
    $stmt->bind_param("is", $doctor_id, $slot);
    $stmt->execute();
    $stmt->close();

    header("Location: admin_doctors.php");
    exit;
}

// -------------------
// GET DOCTORS
// -------------------
$doctors = $conn->query("SELECT * FROM doctors ORDER BY specialization, name");
?>
<!DOCTYPE html>
<html>
<head>
<title>Manage Doctors</title>

<style>
body{
    margin:0; padding:28px;
    font-family: Arial;
    background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
}
.card{
    background:white; padding:20px;
    border-radius:14px;
    box-shadow:0 4px 14px rgba(0,0,0,0.1);
    max-width:1100px; margin:auto; margin-bottom:25px;
}
input,select{
    width:100%; padding:10px;
    border:1px solid #ccc; border-radius:8px;
    margin-bottom:14px;
}
.btn{
    background:#7b61ff; padding:10px 16px;
    color:white; border-radius:10px;
    text-decoration:none; border:0; cursor:pointer;
}
.table{
    width:100%; border-collapse:collapse; margin-top:15px;
}
.table th,.table td{
    border-bottom:1px solid #ddd; padding:10px;
}
.delete-btn{
    color:white; background:#d9534f;
    padding:6px 10px; border-radius:8px; text-decoration:none;
}
.slot-box{
    display:inline-block;
    background:#e7f3ff; color:#035;
    padding:6px 12px; border-radius:6px; margin:3px;
}
.msg {
    background:#dff0d8; color:#3c763d;
    padding:10px 14px; border-radius:8px;
    margin-bottom:20px; border:1px solid #d6e9c6;
}
</style>
</head>

<body>

<div class="card">
<h2>Add New Doctor</h2>

<?php
if(isset($_SESSION['msg'])){
    echo "<div class='msg'>".$_SESSION['msg']."</div>";
    unset($_SESSION['msg']);
}
?>

<form method="POST">
    <input type="hidden" name="add_doctor">

    <label>Name</label>
    <input type="text" name="name" required>

    <label>Specialization</label>
    <input type="text" name="specialization" required placeholder="Cardiology, Dermatology...">

    <label>Contact</label>
    <input type="text" name="contact">

    <label>Email</label>
    <input type="email" name="email">

    <button class="btn">Add Doctor</button>
</form>
</div>

<div class="card">
<h2>Doctor List</h2>

<table class="table">
<tr>
    <th>Name</th>
    <th>Specialization</th>
    <th>Contact</th>
    <th>Email</th>
    <th>Slots</th>
    <th>Actions</th>
</tr>

<?php while($d = $doctors->fetch_assoc()): ?>
<tr>
    <td><?= htmlspecialchars($d['name']) ?></td>
    <td><?= htmlspecialchars($d['specialization']) ?></td>
    <td><?= htmlspecialchars($d['contact']) ?></td>
    <td><?= htmlspecialchars($d['email']) ?></td>

    <td>
        <?php
        $sid = (int)$d['id'];
        $slots_stmt = $conn->prepare("SELECT slot_time FROM doctor_slots WHERE doctor_id = ? ORDER BY slot_time");
        $slots_stmt->bind_param("i", $sid);
        $slots_stmt->execute();
        $slots_result = $slots_stmt->get_result();
        while ($s = $slots_result->fetch_assoc()):
            echo "<span class='slot-box'>".htmlspecialchars($s['slot_time'])."</span>";
        endwhile;
        $slots_stmt->close();
        ?>
        <br><br>
        <!-- Add slot -->
        <form method="POST" style="margin-top:10px;">
            <input type="hidden" name="doctor_id" value="<?= $d['id'] ?>">
            <input type="hidden" name="add_slot">
            <input type="time" name="slot_time" required>
            <button class="btn" style="padding:6px 12px;">Add Slot</button>
        </form>
    </td>

    <td>
        <a class="delete-btn" href="admin_doctors.php?delete=<?= $d['id'] ?>" onclick="return confirm('Delete doctor?')">Delete</a>
    </td>
</tr>
<?php endwhile; ?>

</table>
</div>

</body>
</html>
