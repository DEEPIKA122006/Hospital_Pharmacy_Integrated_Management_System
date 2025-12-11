<?php
include "db.php";

$doctor_id = $_POST['doctor_id'];
$date = $_POST['date'];

// Doctor’s daily time slots (you can customize)
$start = strtotime("09:00");
$end   = strtotime("17:00");
$interval = 30 * 60; // 30 minutes

// Fetch already booked slots
$stmt = $conn->prepare("SELECT appointment_time FROM appointments WHERE doctor_id=? AND appointment_date=?");
$stmt->bind_param("is", $doctor_id, $date);
$stmt->execute();
$result = $stmt->get_result();

$booked = [];
while ($row = $result->fetch_assoc()) {
    $booked[] = $row['appointment_time'];
}

$options = "";

for ($time = $start; $time <= $end; $time += $interval) {
    $slot = date("H:i", $time);

    if (in_array($slot, $booked)) {
        $options .= "<option value='' disabled>$slot (Booked)</option>";
    } else {
        $options .= "<option value='$slot'>$slot</option>";
    }
}

echo $options;
?>
