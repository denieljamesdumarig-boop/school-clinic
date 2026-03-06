<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

// Get all appointments with student details
$query = "
    SELECT a.*, s.full_name, s.student_id, s.class, s.section 
    FROM appointments a
    LEFT JOIN students s ON a.student_id = s.id
    ORDER BY a.id DESC
    LIMIT 50
";
$result = $conn->query($query);

// Get total count
$total = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'];

// Check table structure
$table_info = $conn->query("DESCRIBE appointments");
$columns = [];
while($col = $table_info->fetch_assoc()) {
    $columns[] = $col['Field'];
}

// Check if student_id exists in students table
$student_check = $conn->query("SELECT id, full_name, student_id FROM students LIMIT 5");
$students_exist = $student_check->num_rows;

// Get today's appointments count
$today = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = CURDATE()")->fetch_assoc()['count'];

// Get pending count
$pending = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Appointments - School Clinic</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; }
        h1 { color: #333; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2.5rem; font-weight: bold; color: #4361ee; }
        .stat-label { color: #666; font-size: 0.9rem; text-transform: uppercase; }
        .table-container { background: white; border-radius: 10px; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #4361ee; color: white; padding: 12px; text-align: left; }
        td { padding: 12px; border-bottom: 1px solid #ddd; }
        tr:hover { background: #f5f5f5; }
        .pending { background: #fff3cd; color: #856404; padding: 5px 10px; border-radius: 5px; font-weight: bold; }
        .confirmed { background: #d4edda; color: #155724; padding: 5px 10px; border-radius: 5px; font-weight: bold; }
        .completed { background: #cce5ff; color: #004085; padding: 5px 10px; border-radius: 5px; font-weight: bold; }
        .cancelled { background: #f8d7da; color: #721c24; padding: 5px 10px; border-radius: 5px; font-weight: bold; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .info-box { background: #e7f3ff; border-left: 5px solid #2196f3; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
        .warning-box { background: #fff3cd; border-left: 5px solid #ffc107; padding: 15px; margin-bottom: 20px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Appointment Debug Page</h1>
        
        <div class="info-box">
            <h3>System Information</h3>
            <p><strong>Database:</strong> <?php echo DB_NAME; ?></p>
            <p><strong>Appointments table columns:</strong> <?php echo implode(', ', $columns); ?></p>
            <p><strong>Students in database:</strong> <?php echo $students_exist; ?></p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $total; ?></div>
                <div class="stat-label">Total Appointments</div>
            </div>
            <div class="stat-card">
                <div class="stat-number" style="color: #ff9800;"><?php echo $pending; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $today; ?></div>
                <div class="stat-label">Today's Appointments</div>
            </div>
        </div>

        <?php if ($total == 0): ?>
            <div class="warning-box">
                <h3>⚠️ No appointments found in database!</h3>
                <p>This means:</p>
                <ul>
                    <li>No appointments have been booked yet</li>
                    <li>OR the appointments table is empty</li>
                    <li>OR there might be an issue with the database connection</li>
                </ul>
                <p><strong>Try booking an appointment first from the student portal.</strong></p>
            </div>
        <?php endif; ?>

        <?php if ($result && $result->num_rows > 0): ?>
            <h2>📋 All Appointments (Latest First)</h2>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Class</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr>
                            <td><strong>#<?php echo $row['id']; ?></strong></td>
                            <td><?php echo htmlspecialchars($row['full_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($row['student_id'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars(($row['class'] ?? '') . ' ' . ($row['section'] ?? '')); ?></td>
                            <td><?php echo date('M d, Y', strtotime($row['appointment_date'])); ?></td>
                            <td><?php echo date('g:i A', strtotime($row['appointment_time'])); ?></td>
                            <td><?php echo htmlspecialchars($row['reason'] ?? 'N/A'); ?></td>
                            <td>
                                <span class="<?php echo $row['status']; ?>">
                                    <?php echo strtoupper($row['status'] ?? 'UNKNOWN'); ?>
                                </span>
                            </td>
                            <td><?php echo $row['created_at'] ? date('M d, g:i A', strtotime($row['created_at'])) : 'N/A'; ?></td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="warning-box">
                <h3>No appointments to display</h3>
                <p>Try these steps:</p>
                <ol>
                    <li>Go to <strong>student/book-appointment.php</strong> and book an appointment</li>
                    <li>Check if you see a success message</li>
                    <li>Refresh this page</li>
                </ol>
            </div>
        <?php endif; ?>

        <div style="margin-top: 30px; display: flex; gap: 10px;">
            <a href="appointments.php" style="background: #4361ee; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Go to Appointments Page</a>
            <a href="dashboard.php" style="background: #6c757d; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">Back to Dashboard</a>
            <a href="debug-appointments.php" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">⟳ Refresh</a>
        </div>
    </div>
</body>
</html>