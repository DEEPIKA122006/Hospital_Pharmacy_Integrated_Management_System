<?php
session_start();
require_once "db.php";

// Ensure patient login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'patient') {
    header("Location: login.php");
    exit;
}

$message = "";

// Get the patient table ID for the logged-in user
$patient_user_id = $_SESSION['user_id'];
$chk = $conn->prepare("SELECT id FROM patients WHERE user_id=?");
$chk->bind_param("i", $patient_user_id);
$chk->execute();
$chk_result = $chk->get_result();

if ($chk_result->num_rows === 0) {
    die("You are not registered as a patient. Please contact admin.");
}

$patient_row = $chk_result->fetch_assoc();
$patient_id = $patient_row['id'];

// Handle booking
if ($_SERVER['REQUEST_METHOD'] === "POST") {
    $doctor_id = (int)($_POST['doctor_id'] ?? 0);
    $date      = $_POST['appointment_date'] ?? '';
    $timeslot  = $_POST['timeslot'] ?? '';
    $reason    = $_POST['reason'] ?? '';

    if ($doctor_id && $date && $timeslot) {
        // Check if doctor exists
        $chk_doc = $conn->prepare("SELECT id FROM doctors WHERE id=?");
        $chk_doc->bind_param("i", $doctor_id);
        $chk_doc->execute();
        $doc_res = $chk_doc->get_result();

        if ($doc_res->num_rows === 0) {
            $message = "Selected doctor does not exist.";
        } else {
            // Insert appointment
            $stmt = $conn->prepare("
                INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("iisss", $patient_id, $doctor_id, $date, $timeslot, $reason);

            if ($stmt->execute()) {
                $message = "Appointment booked successfully!";
            } else {
                $message = "Error booking appointment: " . $stmt->error;
            }
        }
    } else {
        $message = "Please select doctor, date and time slot.";
    }
}

// Fetch appointment history
$history = $conn->prepare("
    SELECT a.*, d.name AS doctor_name, d.specialization
    FROM appointments a
    JOIN doctors d ON a.doctor_id = d.id
    WHERE a.patient_id = ?
    ORDER BY a.appointment_date DESC, a.appointment_time DESC
");
$history->bind_param("i", $patient_id);
$history->execute();
$result = $history->get_result();
?>


<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Book Appointment — A2D2</title>
<style>
body{
    margin:0;
    padding:25px;
    background:linear-gradient(135deg,#f0f7ff,#f6fff6,#fff7fb);
    font-family: Arial, sans-serif;
}
.header{ font-size:24px; font-weight:bold; text-align:center; margin-bottom:20px; position:relative; }

.card{
    background:white;
    padding:20px;
    border-radius:12px;
    box-shadow:0 4px 14px rgba(0,0,0,0.15);
    max-width:900px;
    margin:0 auto 20px auto;
}
label{ font-weight:bold; margin-top:10px; display:block; }
input, select, textarea{
    width:100%;
    padding:10px;
    border-radius:8px;
    border:1px solid #ccc;
    margin-top:5px;
    margin-bottom:15px;
}
.btn{
    background:linear-gradient(135deg,#7b61ff,#00d4ff);
    padding:10px 16px;
    border:none;
    color:white;
    font-weight:bold;
    border-radius:8px;
    cursor:pointer;
    text-decoration: none;
    font-size: 14px;
}
.btn:hover{ opacity:0.9; }

/* Time Slot Styles */
.slot{
    padding:10px;
    margin:6px 0;
    border-radius:6px;
    cursor:pointer;
}

.slot.free{
    background:#d9ffe0;
    border:1px solid #72d18b;
}

.slot.booked{
    background:#ffd6d6;
    border:1px solid #ff7a7a;
    cursor:not-allowed;
}

.slot.selected{
    background:#00c853 !important;
    color:white;
    border:1px solid #009624;
}

/* History Table */
table { width:100%; border-collapse:collapse; margin-top:15px; }
th, td { padding:10px; border-bottom:1px solid #ccc; text-align:left; }
th { background:#eef; }
</style>
</head>
<body>

<div class="header">
    Book a New Appointment
    <a href="patient_home.php" class="btn" style="position:absolute; right:0; top:0;">Go to Home</a>
</div>

<div class="card">
<?php if ($message): ?>
    <p style="color:green; font-weight:bold;"><?= htmlspecialchars($message) ?></p>
<?php endif; ?>

<form method="POST">

    <label>Choose Doctor</label>
    <select name="doctor_id" id="doctor_id" required>
        <option value="">-- Select Doctor --</option>
        <?php
        $spec_q = $conn->query("SELECT DISTINCT specialization FROM doctors ORDER BY specialization");
        while ($sp = $spec_q->fetch_assoc()):
            echo "<optgroup label='".htmlspecialchars($sp['specialization'])."'>";
            $dstmt = $conn->prepare("SELECT id, name FROM doctors WHERE specialization=?");
            $dstmt->bind_param("s", $sp['specialization']);
            $dstmt->execute();
            $dres = $dstmt->get_result();
            while ($doc = $dres->fetch_assoc()):
                echo "<option value='{$doc['id']}'>".htmlspecialchars($doc['name'])."</option>";
            endwhile;
            echo "</optgroup>";
        endwhile;
        ?>
    </select>

    <label>Select Date</label>
    <input type="date" name="appointment_date" id="appointment_date" required>

    <label>Select Time Slot</label>
    <div id="slot_area" style="padding:10px; background:#f8f8f8; border-radius:8px;">
        Select doctor & date first
    </div>

    <input type="hidden" name="timeslot" id="timeslot">

    <label>Reason (optional)</label>
    <textarea name="reason" placeholder="Describe your issue..."></textarea>

    <button type="submit" class="btn">Book Appointment</button>
</form>
</div>

<!-- Appointment History -->
<div class="header">My Appointment History</div>
<div class="card">
<table>
    <tr>
        <th>Doctor</th>
        <th>Specialization</th>
        <th>Date</th>
        <th>Time</th>
        <th>Status</th>
    </tr>

    <?php while ($row = $result->fetch_assoc()): ?>
        <tr>
            <td><?= htmlspecialchars($row['doctor_name']) ?></td>
            <td><?= htmlspecialchars($row['specialization']) ?></td>
            <td><?= htmlspecialchars($row['appointment_date']) ?></td>
            <td><?= htmlspecialchars($row['appointment_time']) ?></td>
            <td><?= htmlspecialchars($row['status']) ?></td>
        </tr>
    <?php endwhile; ?>
</table>
</div>

<script>
document.getElementById("doctor_id").addEventListener("change", loadSlots);
document.getElementById("appointment_date").addEventListener("change", loadSlots);

function loadSlots() {
    let doc = document.getElementById("doctor_id").value;
    let date = document.getElementById("appointment_date").value;
    if (doc === "" || date === "") {
        document.getElementById("slot_area").innerHTML = "Select doctor & date first";
        return;
    }

    let xhr = new XMLHttpRequest();
    xhr.open("POST", "fetch_slots_display.php", true);
    xhr.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xhr.onload = function() {
        document.getElementById("slot_area").innerHTML = this.responseText;
        document.querySelectorAll(".slot.free").forEach(slot => {
            slot.addEventListener("click", function () {
                document.querySelectorAll(".slot").forEach(s => s.classList.remove("selected"));
                this.classList.add("selected");
                document.getElementById("timeslot").value = this.dataset.time;
            });
        });
    };
    xhr.send("doctor_id=" + doc + "&date=" + date);
}
</script>

</body>
</html>
