<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'student') {
    $auth->redirect('../login.php');
}

// Get student information
$user_id = (int)$_SESSION['user_id'];
$student_query = "
    SELECT s.* FROM students s 
    JOIN users u ON s.student_id = u.student_id 
    WHERE u.id = $user_id
";
$student_result = $conn->query($student_query);

if ($student_result && $student_result->num_rows > 0) {
    $student = $student_result->fetch_assoc();
    $student_id = $student['id'];
} else {
    $_SESSION['error'] = "Student record not found.";
    $auth->redirect('dashboard.php');
}

// Handle appointment cancellation
if (isset($_GET['cancel'])) {
    $appointment_id = (int)$_GET['cancel'];
    $update = $conn->query("UPDATE appointments SET status = 'cancelled' WHERE id = $appointment_id AND student_id = $student_id");
    if ($update) {
        $_SESSION['success'] = "✅ Appointment cancelled successfully.";
    } else {
        $_SESSION['error'] = "❌ Error cancelling appointment.";
    }
    header("Location: appointments-list.php");
    exit();
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

// Filter
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';

// Build query - FIXED to ensure we get all appointments
$query = "SELECT * FROM appointments WHERE student_id = $student_id";

if ($filter != 'all') {
    $query .= " AND status = '$filter'";
}

$query .= " ORDER BY 
    CASE status
        WHEN 'pending' THEN 1
        WHEN 'confirmed' THEN 2
        WHEN 'completed' THEN 3
        ELSE 4
    END,
    appointment_date DESC, 
    appointment_time DESC";

// Get total records for pagination
$total_records_result = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id" . ($filter != 'all' ? " AND status = '$filter'" : ''));
$total_records = $total_records_result ? $total_records_result->fetch_assoc()['count'] : 0;
$total_pages = ceil($total_records / $limit);

// Get appointments with pagination - FIXED to ensure we get results
$appointments = $conn->query($query . " LIMIT $offset, $limit");

// Debug: Check if appointments exist
$debug_count = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id")->fetch_assoc()['count'] ?? 0;
error_log("📊 Student Appointments - Total appointments for student ID $student_id: " . $debug_count);

// Get statistics
$total_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id")->fetch_assoc()['count'] ?? 0;
$pending_count = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'pending'")->fetch_assoc()['count'] ?? 0;
$confirmed_count = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'confirmed'")->fetch_assoc()['count'] ?? 0;
$completed_count = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'completed'")->fetch_assoc()['count'] ?? 0;
$cancelled_count = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'cancelled'")->fetch_assoc()['count'] ?? 0;

// Get upcoming appointment
$upcoming = $conn->query("
    SELECT * FROM appointments 
    WHERE student_id = $student_id 
    AND appointment_date >= CURDATE() 
    AND status IN ('pending', 'confirmed')
    ORDER BY appointment_date ASC, appointment_time ASC
    LIMIT 1
")->fetch_assoc();

// Check for success/error messages from session
$success_message = '';
$error_message = '';

if (isset($_SESSION['success'])) {
    $success_message = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error_message = $_SESSION['error'];
    unset($_SESSION['error']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Appointments - School Clinic</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Page wrapper for sidebar layout */
        .page-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles - Black Theme */
        .sidebar {
            width: 280px;
            background: #1a1a2e;
            background: linear-gradient(135deg, #16213e 0%, #1a1a2e 100%);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            box-shadow: 5px 0 30px rgba(0, 0, 0, 0.5);
            z-index: 1000;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(0, 0, 0, 0.2);
            color: white;
        }

        .sidebar-header i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
            color: #4cc9f0;
        }

        .sidebar-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
            color: white;
        }

        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.8;
            color: #ccc;
        }

        .sidebar-menu {
            padding: 1.5rem 0;
            list-style: none;
        }

        .sidebar-menu-item {
            list-style: none;
        }

        .sidebar-menu-link {
            display: flex;
            align-items: center;
            padding: 1rem 1.5rem;
            color: #ccc;
            text-decoration: none;
            transition: all 0.3s ease;
            gap: 1rem;
            border-left: 3px solid transparent;
        }

        .sidebar-menu-link i {
            width: 24px;
            font-size: 1.2rem;
            color: #4cc9f0;
            transition: all 0.3s ease;
        }

        .sidebar-menu-link:hover {
            background: rgba(255, 255, 255, 0.1);
            padding-left: 2rem;
            color: white;
            border-left: 3px solid #4cc9f0;
        }

        .sidebar-menu-link:hover i {
            transform: scale(1.1);
            color: white;
        }

        .sidebar-menu-link.active {
            background: rgba(76, 201, 240, 0.15);
            color: white;
            border-left: 3px solid #4cc9f0;
        }

        .sidebar-menu-link.active i {
            color: white;
        }

        .sidebar-footer {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1rem 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            color: #ccc;
            font-size: 0.8rem;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        /* Top Bar */
        .top-bar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 1rem 2rem;
            border-radius: 15px;
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .page-title {
            font-size: 1.5rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .page-title i {
            color: var(--primary-color);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            text-transform: uppercase;
        }

        /* Alert Messages */
        .alert {
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideIn 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .alert-success {
            background: linear-gradient(135deg, #4caf50 0%, #45a049 100%);
            color: white;
            border-left: 5px solid #2e7d32;
        }

        .alert-error {
            background: linear-gradient(135deg, #f44336 0%, #d32f2f 100%);
            color: white;
            border-left: 5px solid #b71c1c;
        }

        .alert i {
            font-size: 1.2rem;
            margin-right: 0.5rem;
        }

        .alert .close-alert {
            cursor: pointer;
            font-size: 1.2rem;
            transition: transform 0.3s ease;
            color: white;
        }

        .alert .close-alert:hover {
            transform: scale(1.2);
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        /* Success checkmark animation */
        .success-checkmark {
            display: inline-block;
            animation: checkmark 0.5s ease-in-out;
        }

        @keyframes checkmark {
            0% {
                transform: scale(0);
                opacity: 0;
            }
            50% {
                transform: scale(1.2);
            }
            100% {
                transform: scale(1);
                opacity: 1;
            }
        }

        /* Quick Actions */
        .quick-actions {
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .btn-3d {
            padding: 12px 30px;
            border: none;
            border-radius: 50px;
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            justify-content: center;
            text-decoration: none;
        }

        .btn-3d:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }

        /* Student Info Card */
        .student-info {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            color: white;
            display: flex;
            align-items: center;
            gap: 1.5rem;
            box-shadow: 0 10px 20px rgba(0,0,0,0.2);
        }

        .student-avatar {
            width: 70px;
            height: 70px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            font-weight: bold;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }

        .student-details h3 {
            font-size: 1.5rem;
            margin-bottom: 0.3rem;
        }

        .student-details p {
            opacity: 0.9;
            margin-bottom: 0.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            border: 1px solid rgba(255,255,255,0.2);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark-color);
        }

        .stat-label {
            color: #666;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Filter Section */
        .filter-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }

        .filter-group {
            flex: 1;
            min-width: 150px;
            position: relative;
        }

        .filter-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }

        .filter-select {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 40px;
            border: 2px solid rgba(0,0,0,0.05);
            border-radius: 10px;
            font-size: 0.9rem;
            background: white;
        }

        /* Appointments Container */
        .appointments-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.2);
        }

        .appointment-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 1px solid rgba(0,0,0,0.05);
        }

        .appointment-card:hover {
            transform: translateX(5px);
            box-shadow: 0 10px 25px rgba(67,97,238,0.15);
        }

        .appointment-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1rem;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .appointment-date {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .date-badge {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 10px;
            text-align: center;
            min-width: 80px;
        }

        .date-badge .day {
            font-size: 1.5rem;
            font-weight: bold;
            line-height: 1;
        }

        .date-badge .month {
            font-size: 0.8rem;
            opacity: 0.9;
        }

        .date-info .day-name {
            font-weight: 600;
            color: var(--dark-color);
        }

        .date-info .time {
            color: #666;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        /* Status Badges */
        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .status-pending {
            background: rgba(255, 152, 0, 0.1);
            color: #ff9800;
            border: 1px solid #ff9800;
        }

        .status-confirmed {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
            border: 1px solid #4caf50;
        }

        .status-completed {
            background: rgba(33, 150, 243, 0.1);
            color: #2196f3;
            border: 1px solid #2196f3;
        }

        .status-cancelled {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
            border: 1px solid #f44336;
        }

        .appointment-body {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .appointment-reason {
            flex: 2;
        }

        .appointment-reason h4 {
            font-size: 1rem;
            color: #666;
            margin-bottom: 0.3rem;
        }

        .appointment-reason p {
            color: var(--dark-color);
            font-weight: 500;
        }

        .appointment-actions {
            display: flex;
            gap: 0.5rem;
        }

        .btn-action {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            text-decoration: none;
            color: white;
        }

        .btn-view { background: linear-gradient(135deg, #2196f3, #1976d2); }
        .btn-cancel { background: linear-gradient(135deg, #f44336, #d32f2f); }
        .btn-reschedule { background: linear-gradient(135deg, #ff9800, #f57c00); }
        .btn-book { background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0,0,0,0.2);
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
        }

        .empty-state i {
            font-size: 4rem;
            margin-bottom: 1rem;
            color: #ccc;
        }

        .empty-state h3 {
            color: #666;
            margin-bottom: 0.5rem;
        }

        .empty-state p {
            color: #999;
            margin-bottom: 1.5rem;
        }

        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 2rem;
        }

        .page-btn {
            padding: 0.5rem 1rem;
            border: 2px solid rgba(0,0,0,0.05);
            border-radius: 8px;
            background: white;
            color: var(--dark-color);
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .page-btn:hover {
            background: var(--primary-color);
            color: white;
            border-color: var(--primary-color);
        }

        .page-btn.active {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-color: var(--primary-color);
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .sidebar {
                width: 80px;
            }
            
            .sidebar-header h3,
            .sidebar-header p,
            .sidebar-menu-link span {
                display: none;
            }
            
            .sidebar-menu-link {
                justify-content: center;
                padding: 1rem;
            }
            
            .main-content {
                margin-left: 80px;
            }
        }

        @media (max-width: 768px) {
            .student-info {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .appointment-header {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .appointment-body {
                flex-direction: column;
                align-items: flex-start;
            }
            
            .appointment-actions {
                width: 100%;
                justify-content: flex-end;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .btn-3d {
                width: 100%;
            }
            
            .filter-section {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <div class="page-wrapper">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <i class="fas fa-clinic-medical"></i>
                <h3>School Clinic</h3>
                <p>Student Portal</p>
            </div>
            <ul class="sidebar-menu">
                <li class="sidebar-menu-item"><a href="dashboard.php" class="sidebar-menu-link"><i class="fas fa-tachometer-alt"></i><span>Dashboard</span></a></li>
                <li class="sidebar-menu-item"><a href="profile.php" class="sidebar-menu-link"><i class="fas fa-user-circle"></i><span>My Profile</span></a></li>
                <li class="sidebar-menu-item"><a href="book-appointment.php" class="sidebar-menu-link"><i class="fas fa-calendar-plus"></i><span>Book Appointment</span></a></li>
                <li class="sidebar-menu-item"><a href="medical-history.php" class="sidebar-menu-link"><i class="fas fa-notes-medical"></i><span>Medical History</span></a></li>
                <li class="sidebar-menu-item"><a href="appointments-list.php" class="sidebar-menu-link active"><i class="fas fa-calendar-check"></i><span>My Appointments</span></a></li>
                <li class="sidebar-menu-item"><a href="health-tips.php" class="sidebar-menu-link"><i class="fas fa-heartbeat"></i><span>Health Tips</span></a></li>
                <li class="sidebar-menu-item"><a href="contact-clinic.php" class="sidebar-menu-link"><i class="fas fa-envelope"></i><span>Contact Clinic</span></a></li>
                <li class="sidebar-menu-item" style="margin-top: auto;"><a href="../logout.php" class="sidebar-menu-link"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></li>
            </ul>
            <div class="sidebar-footer"><i class="fas fa-shield-alt"></i> Secure Portal</div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title"><i class="fas fa-calendar-check"></i> My Appointments</div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($student['full_name'] ?? $_SESSION['username']); ?></span>
                    <div class="user-avatar"><?php echo strtoupper(substr($student['full_name'] ?? $_SESSION['username'], 0, 1)); ?></div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="book-appointment.php" class="btn-3d">
                    <i class="fas fa-calendar-plus"></i> Book New Appointment
                </a>
                <a href="dashboard.php" class="btn-3d" style="background: linear-gradient(135deg, #9e9e9e, #757575);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Student Info -->
            <div class="student-info">
                <div class="student-avatar">
                    <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                </div>
                <div class="student-details">
                    <h3><?php echo htmlspecialchars($student['full_name']); ?></h3>
                    <p><i class="fas fa-id-card"></i> ID: <?php echo htmlspecialchars($student['student_id']); ?></p>
                    <p><i class="fas fa-graduation-cap"></i> 
                        <?php echo htmlspecialchars($student['class'] ?? 'Not set') . ' ' . htmlspecialchars($student['section'] ?? ''); ?>
                    </p>
                </div>
            </div>

            <!-- Success Message -->
            <?php if($success_message): ?>
                <div class="alert alert-success">
                    <div>
                        <i class="fas fa-check-circle success-checkmark"></i>
                        <?php echo $success_message; ?>
                    </div>
                    <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
                </div>
            <?php endif; ?>

            <!-- Error Message -->
            <?php if($error_message): ?>
                <div class="alert alert-error">
                    <div>
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error_message; ?>
                    </div>
                    <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
                </div>
            <?php endif; ?>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $total_appointments; ?></div>
                    <div class="stat-label">Total</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ff9800;"><?php echo $pending_count; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #4caf50;"><?php echo $confirmed_count; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #2196f3;"><?php echo $completed_count; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f44336;"><?php echo $cancelled_count; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <i class="fas fa-filter"></i>
                    <select class="filter-select" onchange="window.location.href='?filter='+this.value">
                        <option value="all" <?php echo $filter == 'all' ? 'selected' : ''; ?>>All Appointments</option>
                        <option value="pending" <?php echo $filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
            </div>

            <!-- Appointments List -->
            <div class="appointments-container">
                <?php if($appointments && $appointments->num_rows > 0): ?>
                    <?php while($app = $appointments->fetch_assoc()): ?>
                        <div class="appointment-card">
                            <div class="appointment-header">
                                <div class="appointment-date">
                                    <div class="date-badge">
                                        <div class="day"><?php echo date('d', strtotime($app['appointment_date'])); ?></div>
                                        <div class="month"><?php echo date('M', strtotime($app['appointment_date'])); ?></div>
                                    </div>
                                    <div class="date-info">
                                        <div class="day-name"><?php echo date('l', strtotime($app['appointment_date'])); ?></div>
                                        <div class="time"><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($app['appointment_time'])); ?></div>
                                    </div>
                                </div>
                                <span class="status-badge status-<?php echo $app['status']; ?>">
                                    <?php echo ucfirst($app['status']); ?>
                                </span>
                            </div>
                            <div class="appointment-body">
                                <div class="appointment-reason">
                                    <h4>Reason for visit:</h4>
                                    <p><?php echo htmlspecialchars($app['reason']); ?></p>
                                </div>
                                <div class="appointment-actions">
                                    <button class="btn-action btn-view" onclick="viewAppointment(<?php echo htmlspecialchars(json_encode($app)); ?>)">
                                        <i class="fas fa-eye"></i> View
                                    </button>
                                    <?php if($app['status'] == 'pending' || $app['status'] == 'confirmed'): ?>
                                        <a href="?cancel=<?php echo $app['id']; ?>" class="btn-action btn-cancel" onclick="return confirm('Are you sure you want to cancel this appointment?')">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>

                    <!-- Pagination -->
                    <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <a href="?page=<?php echo max(1, $page-1); ?>&filter=<?php echo $filter; ?>" class="page-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?page=<?php echo $i; ?>&filter=<?php echo $filter; ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>
                        <a href="?page=<?php echo min($total_pages, $page+1); ?>&filter=<?php echo $filter; ?>" class="page-btn <?php echo $page >= $total_pages ? 'disabled' : ''; ?>">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-calendar-times"></i>
                        <h3>No appointments found</h3>
                        <p>You haven't booked any appointments yet.</p>
                        <a href="book-appointment.php" class="btn-action btn-book" style="padding: 0.8rem 2rem;">
                            <i class="fas fa-plus"></i> Book Your First Appointment
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- View Appointment Modal -->
    <div id="viewAppointmentModal" class="modal" style="display: none; position: fixed; z-index: 2000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); backdrop-filter: blur(5px);">
        <div class="modal-content" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); margin: 2rem auto; padding: 2rem; border-radius: 20px; width: 90%; max-width: 500px; box-shadow: 0 30px 60px rgba(0,0,0,0.5);">
            <div class="modal-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; color: white;">
                <h2><i class="fas fa-calendar-check"></i> Appointment Details</h2>
                <span class="close" onclick="closeModal('viewAppointmentModal')" style="color: white; font-size: 2rem; font-weight: bold; cursor: pointer;">&times;</span>
            </div>
            <div class="appointment-details" id="appointmentDetails" style="background: rgba(255,255,255,0.1); border-radius: 15px; padding: 1.5rem; color: white;"></div>
        </div>
    </div>

    <script>
    function viewAppointment(app) {
        const details = document.getElementById('appointmentDetails');
        details.innerHTML = `
            <div style="display: flex; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div style="width: 120px; font-weight: 600;">Date:</div>
                <div style="flex: 1;">${new Date(app.appointment_date).toLocaleDateString('en-US', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</div>
            </div>
            <div style="display: flex; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div style="width: 120px; font-weight: 600;">Time:</div>
                <div style="flex: 1;">${new Date('1970-01-01T' + app.appointment_time).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })}</div>
            </div>
            <div style="display: flex; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div style="width: 120px; font-weight: 600;">Reason:</div>
                <div style="flex: 1;">${app.reason || '-'}</div>
            </div>
            <div style="display: flex; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div style="width: 120px; font-weight: 600;">Status:</div>
                <div style="flex: 1;"><span class="status-badge status-${app.status}">${app.status}</span></div>
            </div>
            <div style="display: flex; margin-bottom: 1rem; padding-bottom: 0.5rem; border-bottom: 1px solid rgba(255,255,255,0.1);">
                <div style="width: 120px; font-weight: 600;">Booked on:</div>
                <div style="flex: 1;">${new Date(app.created_at).toLocaleDateString()}</div>
            </div>
        `;
        openModal('viewAppointmentModal');
    }

    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }

    // Auto-hide alerts after 8 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(alert) {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 300);
        });
    }, 8000);

    // Close alert when clicking the X
    document.querySelectorAll('.close-alert').forEach(btn => {
        btn.addEventListener('click', function() {
            this.parentElement.style.display = 'none';
        });
    });
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>