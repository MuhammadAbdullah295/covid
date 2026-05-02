<?php
session_start();
require_once '../config.php';
require_once '../includes/functions.php';

// Check if hospital is logged in
if (!isset($_SESSION['hospital_id'])) {
    setFlashMessage('Please login to update test results', 'danger');
    redirect(SITE_URL . 'hospital/login.php');
}

$page_title = 'Update Test Results - Hospital Panel';
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$hospital_id = $_SESSION['hospital_id'];
$error = '';
$success = '';

// Get appointment ID from URL
$appointment_id = isset($_GET['appointment_id']) ? (int)$_GET['appointment_id'] : 0;

// If form submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $appointment_id = (int)$_POST['appointment_id'];
    $patient_id = (int)$_POST['patient_id'];
    $result = sanitize($_POST['result']);
    $notes = sanitize($_POST['notes']);
    $test_date = date('Y-m-d');
    
    // Insert test result
    $query = "INSERT INTO test_results (appointment_id, patient_id, hospital_id, test_date, result, notes) 
              VALUES ($appointment_id, $patient_id, $hospital_id, '$test_date', '$result', '$notes')";
    
    if (mysqli_query($conn, $query)) {
        // Update appointment status
        mysqli_query($conn, "UPDATE appointments SET status = 'completed' WHERE appointment_id = $appointment_id");
        $success = "Test results updated successfully!";
    } else {
        $error = "Failed to update test results.";
    }
}

// Get pending test appointments
$query = "SELECT a.*, p.name as patient_name, p.patient_id 
          FROM appointments a
          JOIN patients p ON a.patient_id = p.patient_id
          WHERE a.hospital_id = $hospital_id AND a.appointment_type = 'test' AND a.status = 'approved'
          ORDER BY a.appointment_date DESC";
$result = mysqli_query($conn, $query);
$appointments = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $appointments[] = $row;
    }
}

// Get specific appointment if ID provided
$selected_appointment = null;
if ($appointment_id > 0) {
    foreach ($appointments as $apt) {
        if ($apt['appointment_id'] == $appointment_id) {
            $selected_appointment = $apt;
            break;
        }
    }
}
?>

<style>
    .page-header { background: linear-gradient(135deg, #0d6efd, #0b5ed7); padding: 60px 0; margin-bottom: 40px; color: white; text-align: center; }
    .page-header h1 { font-size: 42px; font-weight: 700; margin-bottom: 10px; }
    .container { max-width: 800px; }
    .card { background: white; border-radius: 15px; padding: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; margin-bottom: 30px; }
    .form-group { margin-bottom: 20px; }
    .form-group label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; }
    .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e9ecef; border-radius: 8px; font-size: 15px; }
    .form-control:focus { outline: none; border-color: #0d6efd; }
    .btn { padding: 12px 25px; background: #0d6efd; color: white; border: none; border-radius: 8px; font-size: 16px; cursor: pointer; }
    .btn:hover { background: #0b5ed7; }
    .alert-danger { padding: 12px; border-radius: 8px; margin-bottom: 20px; background: #f8d7da; color: #842029; }
    .alert-success { padding: 12px; border-radius: 8px; margin-bottom: 20px; background: #d1e7dd; color: #0f5132; }
    .appointment-list { margin-bottom: 30px; }
    .appointment-item { padding: 15px; border: 1px solid #eee; border-radius: 8px; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
    .appointment-item:hover { background: #f8f9fa; }
</style>

<section class="page-header">
    <div class="container">
        <h1>Update Test Results</h1>
        <p>Update COVID-19 test results for patients</p>
    </div>
</section>

<main class="container" style="padding-bottom: 50px;">
    <?php if ($error): ?>
        <div class="alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($success): ?>
        <div class="alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if (!$selected_appointment): ?>
        <div class="card">
            <h3 style="margin-bottom: 20px;">Select an Appointment</h3>
            <?php if (!empty($appointments)): ?>
                <div class="appointment-list">
                    <?php foreach ($appointments as $apt): ?>
                    <a href="?appointment_id=<?php echo $apt['appointment_id']; ?>" style="text-decoration: none; color: inherit;">
                        <div class="appointment-item">
                            <div>
                                <strong><?php echo htmlspecialchars($apt['patient_name']); ?></strong><br>
                                <small><?php echo date('d M Y', strtotime($apt['appointment_date'])); ?> at <?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></small>
                            </div>
                            <span style="color: #0d6efd;">Select →</span>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-center text-muted">No approved test appointments found.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="card">
            <h3 style="margin-bottom: 20px;">Update Test Results for <?php echo htmlspecialchars($selected_appointment['patient_name']); ?></h3>
            <p><strong>Appointment Date:</strong> <?php echo date('d M Y', strtotime($selected_appointment['appointment_date'])); ?></p>
            
            <form method="POST">
                <input type="hidden" name="appointment_id" value="<?php echo $selected_appointment['appointment_id']; ?>">
                <input type="hidden" name="patient_id" value="<?php echo $selected_appointment['patient_id']; ?>">
                
                <div class="form-group">
                    <label>Test Result</label>
                    <select class="form-control" name="result" required>
                        <option value="">Select Result</option>
                        <option value="positive">Positive</option>
                        <option value="negative">Negative</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label>Notes (Optional)</label>
                    <textarea class="form-control" name="notes" rows="3" placeholder="Any additional notes..."></textarea>
                </div>
                
                <button type="submit" class="btn">Update Results</button>
                <a href="update_test.php" class="btn" style="background: #6c757d; margin-left: 10px;">Cancel</a>
            </form>
        </div>
    <?php endif; ?>
</main>

<?php require_once '../includes/footer.php'; ?>