<?php
session_start();
require_once '../config.php';
require_once '../includes/functions.php';

// Check if hospital is logged in
if (!isset($_SESSION['hospital_id'])) {
    setFlashMessage('Please login to access dashboard', 'danger');
    redirect(SITE_URL . 'hospital/login.php');
}

$page_title = 'Hospital Dashboard - COVID Care System';
require_once '../includes/header.php';
require_once '../includes/navbar.php';

$hospital_id = $_SESSION['hospital_id'];

// Get hospital details
$hospital = getRecord($conn, 'hospitals', 'hospital_id', $hospital_id);

// Get statistics
$stats = getHospitalStats($conn, $hospital_id);

// Get recent appointments
$appointments = getHospitalAppointments($conn, $hospital_id, null, null, 5);
?>

<style>
    .dashboard-header { background: linear-gradient(135deg, #0d6efd, #0b5ed7); padding: 60px 0; margin-bottom: 40px; color: white; }
    .dashboard-header .container { text-align: center; }
    .dashboard-header h1 { font-size: 42px; font-weight: 700; margin-bottom: 10px; }
    .dashboard-header p { font-size: 18px; opacity: 0.9; }
    .stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 25px; margin-bottom: 40px; }
    .stat-card { background: white; border-radius: 15px; padding: 30px 20px; text-align: center; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; border-bottom: 4px solid #0d6efd; }
    .stat-icon { width: 70px; height: 70px; background: #e7f1ff; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px; color: #0d6efd; font-size: 30px; }
    .stat-number { font-size: 36px; font-weight: 800; color: #0d6efd; margin-bottom: 5px; }
    .stat-label { color: #6c757d; font-size: 15px; font-weight: 500; text-transform: uppercase; }
    .section-title { margin: 40px 0 25px; }
    .section-title h2 { font-size: 28px; font-weight: 700; color: #333; }
    .card { background: white; border-radius: 15px; padding: 25px; box-shadow: 0 5px 20px rgba(0,0,0,0.05); border: 1px solid #eee; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; padding: 12px; background: #f8f9fa; color: #333; font-weight: 600; border-bottom: 2px solid #dee2e6; }
    td { padding: 12px; color: #6c757d; border-bottom: 1px solid #eee; }
    .badge { display: inline-block; padding: 5px 12px; border-radius: 50px; font-size: 12px; font-weight: 600; }
    .badge-pending { background: #fff3cd; color: #856404; }
    .badge-approved { background: #d1e7dd; color: #0f5132; }
    .badge-completed { background: #cfe2ff; color: #084298; }
    .row { display: grid; grid-template-columns: 1fr 1fr; gap: 25px; margin-bottom: 40px; }
    @media (max-width: 992px) { .stats-grid { grid-template-columns: repeat(2, 1fr); } .row { grid-template-columns: 1fr; } }
    @media (max-width: 768px) { .stats-grid { grid-template-columns: 1fr; } }
</style>

<section class="dashboard-header">
    <div class="container">
        <h1>Welcome, <?php echo htmlspecialchars($hospital['name']); ?>!</h1>
        <p>Manage your hospital's appointments and patients</p>
    </div>
</section>

<main class="container" style="padding-bottom: 50px;">
    <!-- Statistics -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-calendar-check"></i></div>
            <div class="stat-number"><?php echo $stats['total_appointments']; ?></div>
            <div class="stat-label">Total Appointments</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-hourglass-half"></i></div>
            <div class="stat-number"><?php echo $stats['pending_appointments']; ?></div>
            <div class="stat-label">Pending</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-users"></i></div>
            <div class="stat-number"><?php echo $stats['total_patients']; ?></div>
            <div class="stat-label">Total Patients</div>
        </div>
        <div class="stat-card">
            <div class="stat-icon"><i class="fas fa-calendar-day"></i></div>
            <div class="stat-number"><?php echo $stats['today_appointments']; ?></div>
            <div class="stat-label">Today's Appointments</div>
        </div>
    </div>
    
    <!-- Recent Appointments -->
    <div class="section-title">
        <h2>Recent Appointments</h2>
    </div>
    <div class="card">
        <?php if (!empty($appointments)): ?>
            <table>
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Time</th>
                        <th>Patient</th>
                        <th>Type</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($appointments, 0, 5) as $apt): ?>
                    <tr>
                        <td><?php echo date('d M Y', strtotime($apt['appointment_date'])); ?></td>
                        <td><?php echo date('h:i A', strtotime($apt['appointment_time'])); ?></td>
                        <td><?php echo htmlspecialchars($apt['patient_name']); ?></td>
                        <td><?php echo ucfirst($apt['appointment_type']); ?></td>
                        <td>
                            <?php
                            $class = '';
                            if ($apt['status'] == 'pending') $class = 'badge-pending';
                            elseif ($apt['status'] == 'approved') $class = 'badge-approved';
                            elseif ($apt['status'] == 'completed') $class = 'badge-completed';
                            ?>
                            <span class="badge <?php echo $class; ?>"><?php echo ucfirst($apt['status']); ?></span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-muted">No appointments found.</p>
        <?php endif; ?>
    </div>
    
    <!-- Quick Actions -->
    <div class="row" style="margin-top: 40px;">
        <div class="card">
            <h3 style="margin-bottom: 20px;">Quick Actions</h3>
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                <a href="<?php echo SITE_URL; ?>hospital/appointments.php" class="btn btn-primary" style="text-align: center; padding: 15px; background: #0d6efd; color: white; text-decoration: none; border-radius: 8px;">View All Appointments</a>
                <a href="<?php echo SITE_URL; ?>hospital/patients.php" class="btn btn-primary" style="text-align: center; padding: 15px; background: #0d6efd; color: white; text-decoration: none; border-radius: 8px;">View Patients</a>
                <a href="<?php echo SITE_URL; ?>hospital/update_test.php" class="btn btn-primary" style="text-align: center; padding: 15px; background: #0d6efd; color: white; text-decoration: none; border-radius: 8px;">Update Test Results</a>
                <a href="<?php echo SITE_URL; ?>hospital/update_vaccination.php" class="btn btn-primary" style="text-align: center; padding: 15px; background: #0d6efd; color: white; text-decoration: none; border-radius: 8px;">Update Vaccination</a>
            </div>
        </div>
        <div class="card">
            <h3 style="margin-bottom: 20px;">Hospital Info</h3>
            <p><strong>Name:</strong> <?php echo htmlspecialchars($hospital['name']); ?></p>
            <p><strong>Email:</strong> <?php echo htmlspecialchars($hospital['email']); ?></p>
            <p><strong>Phone:</strong> <?php echo htmlspecialchars($hospital['phone']); ?></p>
            <p><strong>Address:</strong> <?php echo htmlspecialchars($hospital['address']); ?>, <?php echo htmlspecialchars($hospital['city']); ?></p>
            <p><strong>Status:</strong> <span class="badge badge-success"><?php echo ucfirst($hospital['status']); ?></span></p>
        </div>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?>