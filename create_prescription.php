<?php
require_once __DIR__ . '/includes/auth.php';
require_login();
require_once __DIR__ . '/includes/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header("Location: prescriptions.php"); exit; }

$patient_id = (int)$_POST['patient_id'];
$doctor_id = (int)$_POST['doctor_id'];
$notes = trim($_POST['notes'] ?? '');
$items_raw = trim($_POST['items'] ?? ''); // expected "1:2,3:1"

$stmt = $mysqli->prepare("INSERT INTO prescriptions (patient_id, doctor_id, notes, created_at) VALUES (?, ?, ?, NOW())");
$stmt->bind_param("iis", $patient_id, $doctor_id, $notes);
$stmt->execute();
$presc_id = $stmt->insert_id;
$stmt->close();

if ($items_raw !== '') {
    $pairs = array_filter(array_map('trim', explode(',', $items_raw)));
    foreach($pairs as $pair) {
        if (strpos($pair, ':') === false) continue;
        list($mid, $qty) = explode(':', $pair);
        $mid = (int)trim($mid);
        $qty = (int)trim($qty);
        if ($mid <= 0 || $qty <= 0) continue;

        // insert item
        $s = $mysqli->prepare("INSERT INTO prescription_items (prescription_id, medicine_id, quantity) VALUES (?, ?, ?)");
        $s->bind_param("iii", $presc_id, $mid, $qty);
        $s->execute();
        $s->close();
        // NOTE: don't reduce stock here; pharmacist will dispense and reduce stock.
    }
}

// redirect to prescriptions list (not yet implemented listing - for demo redirect to prescriptions)
header("Location: prescriptions.php");
exit;
