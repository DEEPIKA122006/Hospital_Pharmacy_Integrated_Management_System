<?php
require_once "db.php";

// Validate request
if (!isset($_POST['doctor_id']) || !isset($_POST['date'])) {
    echo "Invalid request!";
    exit;
}

$doctor_id = (int)$_POST['doctor_id'];
$date = $_POST['date'];

if (!$doctor_id || !$date) {
    echo "Invalid request!";
    exit;
}

// STANDARD TIME SLOTS
$time_slots = [
    "09:00 AM", "09:30 AM", "10:00 AM", "10:30 AM",
    "11:00 AM", "11:30 AM", "12:00 PM",

    "02:00 PM", "02:30 PM", "03:00 PM", "03:30 PM",
    "04:00 PM", "04:30 PM"
];

// Fetch booked slots for the selected doctor/date
$stmt = $conn->prepare("
    SELECT appointment_time 
    FROM appointments 
    WHERE doctor_id = ? AND appointment_date = ?
");
$stmt->bind_param("is", $doctor_id, $date);
$stmt->execute();
$res = $stmt->get_result();

$booked = [];
while ($row = $res->fetch_assoc()) {
    $booked[] = $row['appointment_time'];
}

// Output slot list
foreach ($time_slots as $slot) {
    $is_booked = in_array($slot, $booked);

    if ($is_booked) {
        echo "<div class='slot booked' data-time='$slot'>$slot (Booked)</div>";
    } else {
        echo "<div class='slot free' data-time='$slot'>$slot</div>";
    }
}
?>
