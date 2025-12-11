<?php
session_start();
require_once "db.php";

// Ensure doctor login
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'doctor') {
    header("Location: login.php");
    exit;
}

$doctor_name = $_SESSION['name']; // use name instead of doctor_id

// Fetch all patients
$patients_res = $conn->query("SELECT * FROM patients ORDER BY name");
$patients_arr = [];
while($p = $patients_res->fetch_assoc()){
    $patients_arr[$p['id']] = $p;
}

// Fetch all medicines
$medicines_res = $conn->query("SELECT * FROM medicines ORDER BY name");
$medicines_arr = [];
while($m = $medicines_res->fetch_assoc()){
    $medicines_arr[$m['id']] = $m;
}

// Handle form submission (diagnosis + prescription)
if(isset($_POST['save_all'])){
    $patient_id = $_POST['patient_id'];
    $diag_notes = $_POST['notes'] ?? '';
    $diag_date = $_POST['diag_date'] ?? date('Y-m-d');

    // INSERT using doctor_name (no doctor_id)
    $stmt = $conn->prepare("INSERT INTO prescriptions (patient_id, doctor_name, notes, created_at) VALUES (?,?,?,?)");
    $stmt->bind_param("isss", $patient_id, $doctor_name, $diag_notes, $diag_date);
    $stmt->execute();
    $pres_id = $stmt->insert_id;

    // Insert prescription items
    if(isset($_POST['medicine_id']) && isset($_POST['quantity'])){
        foreach($_POST['medicine_id'] as $index => $med_id){
            $qty = $_POST['quantity'][$index] ?? 1;
            $stmt2 = $conn->prepare("INSERT INTO prescription_items (prescription_id, medicine_id, quantity) VALUES (?,?,?)");
            $stmt2->bind_param("iii", $pres_id, $med_id, $qty);
            $stmt2->execute();
        }
    }

    $success = "Diagnosis and prescription saved successfully!";
}

// If patient selected, fetch previous diagnoses BY doctor_name
$selected_patient_id = $_POST['patient_id'] ?? null;
$previous_diagnoses = [];
if($selected_patient_id){
    $stmt = $conn->prepare("SELECT * 
                            FROM prescriptions 
                            WHERE patient_id = ? AND doctor_name = ? 
                            ORDER BY created_at DESC");
    $stmt->bind_param("is", $selected_patient_id, $doctor_name);
    $stmt->execute();
    $result = $stmt->get_result();
    while($row = $result->fetch_assoc()){
        $previous_diagnoses[] = $row;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Patient Dashboard — A2D2</title>
<style>
body{margin:0;font-family:'Poppins',sans-serif;background:linear-gradient(135deg,#e3f6ff,#ffffff);padding:30px;}
.header{max-width:1200px;margin:0 auto 30px;display:flex;align-items:center;justify-content:space-between;gap:14px;}
.header-left{display:flex;align-items:center;gap:14px;}
.logo-block{width:70px;height:70px;border-radius:18px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#7b61ff,#00d4ff);color:white;font-weight:800;font-size:20px;}
.title{font-size:20px;font-weight:700}
.sub{font-size:13px;color:#777}
.home-btn a{padding:8px 16px;border-radius:12px;background:linear-gradient(135deg,#7b61ff,#00d4ff);color:white;text-decoration:none;font-weight:600;}
.home-btn a:hover{opacity:0.9;}
.container{max-width:1200px;margin:0 auto;}
.card{background:rgba(255,255,255,0.85);padding:28px;border-radius:20px;box-shadow:0 10px 30px rgba(0,0,0,0.1);margin-bottom:20px;backdrop-filter:blur(6px);}
input,textarea,select{width:100%;padding:10px;margin-bottom:14px;border-radius:8px;border:1px solid #ccc;}
.btn{padding:10px 16px;border-radius:12px;background:linear-gradient(135deg,#7b61ff,#00d4ff);border:0;color:white;font-weight:600;cursor:pointer;}
.success{color:green;margin-bottom:10px;}
.medicine-row{display:flex;gap:10px;margin-bottom:10px;}
.medicine-row select,input{flex:1;}
.previous-diagnosis{margin-top:20px;}
.previous-diagnosis h4{margin-bottom:6px;}
.previous-diagnosis p{margin:4px 0;padding:6px 10px;background:#eef6ff;border-radius:6px;}
</style>
</head>
<body>

<div class="header">
    <div class="header-left">
        <div class="logo-block">A2D2</div>
        <div>
            <div class="title">Patient Dashboard</div>
            <div class="sub">Dr. <?= htmlspecialchars($_SESSION['name']) ?></div>
        </div>
    </div>
    <div class="header-right">
        <span class="home-btn"><a href="doctor_dashboard.php">Go to Home</a></span>
    </div>
</div>

<div class="container">
    <div class="card">
        <?php if(isset($success)) echo "<div class='success'>$success</div>"; ?>
        <form method="POST">

            <label>Select Patient</label>
            <select name="patient_id" id="patient_id" onchange="this.form.submit()" required>
                <option value="">-- Choose Patient --</option>
                <?php foreach($patients_arr as $p): ?>
                    <option value="<?= $p['id'] ?>" <?= ($selected_patient_id==$p['id'])?'selected':'' ?>>
                        <?= $p['name'] ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <?php if($selected_patient_id): ?>
                <?php 
                    $dob = $patients_arr[$selected_patient_id]['dob'] ?? null;
                    $age = $dob ? floor((time() - strtotime($dob)) / (365.25*24*60*60)) : '';
                ?>
                <label>Patient Age</label>
                <input type="number" name="age" value="<?= $age ?>" readonly>

                <label>Diagnosis Date</label>
                <input type="date" name="diag_date" value="<?= date('Y-m-d') ?>" required>

                <label>Diagnosis / Notes</label>
                <textarea name="notes" rows="4" placeholder="Enter diagnosis or notes"></textarea>

                <label>Medicines</label>
                <div id="medicines-container">
                    <div class="medicine-row">
                        <select name="medicine_id[]" required>
                            <option value="">-- Choose Medicine --</option>
                            <?php foreach($medicines_arr as $m): ?>
                                <option value="<?= $m['id'] ?>"><?= $m['name'] ?> (Stock: <?= $m['stock_qty'] ?? '0' ?>)</option>
                            <?php endforeach; ?>
                        </select>
                        <input type="number" name="quantity[]" min="1" value="1" placeholder="Quantity" required>
                    </div>
                </div>
                <button type="button" class="btn" onclick="addMedicine()">Add Another Medicine</button>
                <br><br>
                <button type="submit" name="save_all" class="btn">Save Diagnosis & Prescription</button>
            <?php endif; ?>
        </form>

        <?php if($previous_diagnoses): ?>
            <div class="previous-diagnosis">
                <h3>Previous Diagnoses & Prescriptions (By You)</h3>
                <?php foreach($previous_diagnoses as $diag): ?>
                    <h4><?= date('d-m-Y', strtotime($diag['created_at'])) ?> — Dr. <?= htmlspecialchars($_SESSION['name']) ?></h4>
                    <p><?= nl2br(htmlspecialchars($diag['notes'])) ?></p>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
function addMedicine(){
    const container = document.getElementById('medicines-container');
    const row = container.children[0].cloneNode(true);
    row.querySelector('input').value = 1;
    container.appendChild(row);
}
</script>

</body>
</html>
