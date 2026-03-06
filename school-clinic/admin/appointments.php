<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

// Handle appointment status updates
if (isset($_GET['action']) && isset($_GET['id'])) {
    $appointment_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    $valid_actions = ['approve', 'reject', 'complete', 'pending'];
    if (in_array($action, $valid_actions)) {
        $status = $action == 'approve' ? 'confirmed' : ($action == 'reject' ? 'cancelled' : $action);
        
        $update_query = "UPDATE appointments SET status = '$status' WHERE id = $appointment_id";
        if ($conn->query($update_query)) {
            $_SESSION['success'] = "Appointment " . ($status == 'confirmed' ? 'approved' : $status) . " successfully!";
        } else {
            $_SESSION['error'] = "Error updating appointment: " . $conn->error;
        }
    }
    
    header("Location: appointments.php");
    exit();
}

// Handle appointment deletion
if (isset($_GET['delete'])) {
    $appointment_id = (int)$_GET['delete'];
    
    $delete_query = "DELETE FROM appointments WHERE id = $appointment_id";
    if ($conn->query($delete_query)) {
        $_SESSION['success'] = "Appointment deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting appointment: " . $conn->error;
    }
    
    header("Location: appointments.php");
    exit();
}

// Handle adding new appointment manually
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_appointment'])) {
    $student_id = (int)$_POST['student_id'];
    $appointment_date = mysqli_real_escape_string($conn, $_POST['appointment_date']);
    $appointment_time = mysqli_real_escape_string($conn, $_POST['appointment_time']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    // Validate date
    $today = date('Y-m-d');
    if ($appointment_date < $today && $status != 'completed') {
        $_SESSION['error'] = "Appointment date cannot be in the past!";
    } else {
        $query = "INSERT INTO appointments (student_id, appointment_date, appointment_time, reason, status, created_at) 
                  VALUES ($student_id, '$appointment_date', '$appointment_time', '$reason', '$status', NOW())";
        
        if ($conn->query($query)) {
            $_SESSION['success'] = "Appointment added successfully!";
        } else {
            $_SESSION['error'] = "Error adding appointment: " . $conn->error;
        }
    }
    
    header("Location: appointments.php");
    exit();
}

// Get filter parameters
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$filter_date = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';
$filter_student = isset($_GET['student']) ? mysqli_real_escape_string($conn, $_GET['student']) : '';
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query with filters - FIXED to show ALL appointments
$query = "
    SELECT a.*, s.full_name, s.student_id, s.class, s.section, s.emergency_contact 
    FROM appointments a
    JOIN students s ON a.student_id = s.id
    WHERE 1=1
";

if ($filter_status) {
    $query .= " AND a.status = '$filter_status'";
}

if ($filter_date) {
    $query .= " AND a.appointment_date = '$filter_date'";
}

if ($filter_student) {
    $query .= " AND s.id = $filter_student";
}

if ($search) {
    $query .= " AND (s.full_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR a.reason LIKE '%$search%')";
}

$query .= " ORDER BY 
    CASE a.status
        WHEN 'pending' THEN 1
        WHEN 'confirmed' THEN 2
        WHEN 'completed' THEN 3
        ELSE 4
    END,
    a.appointment_date DESC,
    a.appointment_time DESC";

$appointments = $conn->query($query);
$total_appointments = $appointments ? $appointments->num_rows : 0;

// Get statistics - UPDATED to ensure counts are accurate
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'] ?? 0,
    'pending' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0,
    'confirmed' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'confirmed'")->fetch_assoc()['count'] ?? 0,
    'completed' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0,
    'cancelled' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")->fetch_assoc()['count'] ?? 0,
    'today' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date = CURDATE()")->fetch_assoc()['count'] ?? 0,
    'upcoming' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE appointment_date >= CURDATE() AND status IN ('pending', 'confirmed')")->fetch_assoc()['count'] ?? 0
];

// Get students for dropdown
$students = $conn->query("SELECT id, full_name, student_id FROM students ORDER BY full_name");

// Get total counts for sidebar
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'] ?? 0;
$total_records = $conn->query("SELECT COUNT(*) as count FROM clinic_records")->fetch_assoc()['count'] ?? 0;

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

// Debug: Check if appointments table has records
$debug_count = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'] ?? 0;
error_log("📊 Admin Appointments Page - Total appointments in DB: " . $debug_count);
error_log("📊 Admin Appointments Page - Completed appointments: " . $stats['completed']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Appointments Management - School Clinic</title>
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
            position: relative;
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

        .sidebar-menu-link .badge {
            position: absolute;
            right: 1.5rem;
            background: #ff9800;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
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

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1rem;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.2);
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
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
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

        .filter-input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 40px;
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 0.9rem;
            background: white;
        }

        .filter-input:focus {
            outline: none;
            border-color: var(--primary-color);
        }

        .filter-btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .filter-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .reset-btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #9e9e9e, #757575);
            color: white;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-weight: 600;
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

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.4rem 0.6rem;
            border: none;
            border-radius: 5px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.2rem;
            text-decoration: none;
            color: white;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }

        .btn-approve {
            background: linear-gradient(135deg, #4caf50, #45a049);
        }

        .btn-reject {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }

        .btn-complete {
            background: linear-gradient(135deg, #2196f3, #1976d2);
        }

        .btn-pending {
            background: linear-gradient(135deg, #ff9800, #f57c00);
        }

        .btn-view {
            background: linear-gradient(135deg, #9e9e9e, #757575);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            overflow-x: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 1rem;
            font-weight: 600;
            text-align: left;
            font-size: 0.9rem;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
            font-size: 0.9rem;
        }

        tr:hover {
            background: rgba(67, 97, 238, 0.05);
        }

        .empty-state {
            text-align: center;
            padding: 3rem !important;
            color: #666;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }

        .table-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 1.5rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .table-info {
            color: #666;
            font-size: 0.9rem;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 2000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 20px;
            width: 90%;
            max-width: 500px;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
        }

        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            color: white;
        }

        .close {
            color: white;
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s ease;
        }

        .close:hover {
            transform: scale(1.2);
        }

        .form-group {
            margin-bottom: 1rem;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
            z-index: 1;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.2);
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
        }

        .btn-3d:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }

        /* Quick Actions */
        .quick-actions {
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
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
            
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .filter-section {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .btn-3d {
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
                <p>Admin Panel</p>
            </div>
            
            <ul class="sidebar-menu">
                <li class="sidebar-menu-item">
                    <a href="dashboard.php" class="sidebar-menu-link">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="students.php" class="sidebar-menu-link">
                        <i class="fas fa-users"></i>
                        <span>Students</span>
                        <span class="badge"><?php echo $total_students; ?></span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="records.php" class="sidebar-menu-link">
                        <i class="fas fa-notes-medical"></i>
                        <span>Records</span>
                        <span class="badge"><?php echo $total_records; ?></span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="appointments.php" class="sidebar-menu-link active">
                        <i class="fas fa-calendar-check"></i>
                        <span>Appointments</span>
                        <?php if($stats['pending'] > 0): ?>
                            <span class="badge"><?php echo $stats['pending']; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="reports.php" class="sidebar-menu-link">
                        <i class="fas fa-chart-bar"></i>
                        <span>Reports</span>
                    </a>
                </li>
                <li class="sidebar-menu-item" style="margin-top: auto;">
                    <a href="../logout.php" class="sidebar-menu-link">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </li>
            </ul>
            
            <div class="sidebar-footer">
                <i class="fas fa-shield-alt"></i> Secure Admin Panel
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <i class="fas fa-calendar-check"></i>
                    Appointments Management
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                    </div>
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

            <!-- Statistics Cards - Now showing all stats including completed -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['total']; ?></div>
                    <div class="stat-label">Total</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #ff9800;"><?php echo $stats['pending']; ?></div>
                    <div class="stat-label">Pending</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #4caf50;"><?php echo $stats['confirmed']; ?></div>
                    <div class="stat-label">Confirmed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #2196f3;"><?php echo $stats['completed']; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number" style="color: #f44336;"><?php echo $stats['cancelled']; ?></div>
                    <div class="stat-label">Cancelled</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo $stats['today']; ?></div>
                    <div class="stat-label">Today</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <button class="btn-3d" onclick="openModal('addAppointmentModal')">
                    <i class="fas fa-plus"></i> Add Appointment
                </button>
                <a href="appointments.php?status=pending" class="btn-3d" style="background: linear-gradient(135deg, #ff9800, #f57c00);">
                    <i class="fas fa-clock"></i> View Pending (<?php echo $stats['pending']; ?>)
                </a>
                <a href="appointments.php?status=completed" class="btn-3d" style="background: linear-gradient(135deg, #2196f3, #1976d2);">
                    <i class="fas fa-check-double"></i> View Completed (<?php echo $stats['completed']; ?>)
                </a>
                <a href="appointments.php" class="btn-3d" style="background: linear-gradient(135deg, #4cc9f0, #4895ef);">
                    <i class="fas fa-sync-alt"></i> Refresh
                </a>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <i class="fas fa-search"></i>
                    <input type="text" class="filter-input" id="searchInput" placeholder="Search by student, reason..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-group">
                    <i class="fas fa-filter"></i>
                    <select class="filter-input" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="confirmed" <?php echo $filter_status == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                        <option value="completed" <?php echo $filter_status == 'completed' ? 'selected' : ''; ?>>Completed</option>
                        <option value="cancelled" <?php echo $filter_status == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                    </select>
                </div>
                <div class="filter-group">
                    <i class="fas fa-calendar"></i>
                    <input type="date" class="filter-input" id="dateFilter" value="<?php echo $filter_date; ?>">
                </div>
                <div class="filter-group">
                    <i class="fas fa-user-graduate"></i>
                    <select class="filter-input" id="studentFilter">
                        <option value="">All Students</option>
                        <?php 
                        $students->data_seek(0);
                        while($student = $students->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $student['id']; ?>" <?php echo $filter_student == $student['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($student['full_name']); ?>
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button class="filter-btn" onclick="applyFilters()">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <a href="appointments.php" class="reset-btn">
                    <i class="fas fa-redo"></i> Reset
                </a>
            </div>

            <!-- Appointments Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($appointments && $appointments->num_rows > 0): ?>
                            <?php while($app = $appointments->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($app['appointment_date'])); ?></td>
                                <td><strong><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></strong></td>
                                <td>
                                    <strong><?php echo htmlspecialchars($app['full_name']); ?></strong>
                                    <br><small><?php echo htmlspecialchars($app['class'] ?: '') . ' ' . htmlspecialchars($app['section'] ?: ''); ?></small>
                                </td>
                                <td><?php echo htmlspecialchars($app['student_id']); ?></td>
                                <td>
                                    <span title="<?php echo htmlspecialchars($app['reason']); ?>">
                                        <?php echo htmlspecialchars(substr($app['reason'], 0, 20)) . (strlen($app['reason']) > 20 ? '...' : ''); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $app['status']; ?>">
                                        <?php echo ucfirst($app['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($app['emergency_contact'] ?: 'N/A'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($app['status'] == 'pending'): ?>
                                            <a href="?action=approve&id=<?php echo $app['id']; ?>" class="btn-action btn-approve" title="Approve" onclick="return confirm('Approve this appointment?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?action=reject&id=<?php echo $app['id']; ?>" class="btn-action btn-reject" title="Reject" onclick="return confirm('Reject this appointment?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php elseif($app['status'] == 'confirmed'): ?>
                                            <a href="?action=complete&id=<?php echo $app['id']; ?>" class="btn-action btn-complete" title="Mark as Completed" onclick="return confirm('Mark this appointment as completed?')">
                                                <i class="fas fa-check-double"></i>
                                            </a>
                                            <a href="?action=reject&id=<?php echo $app['id']; ?>" class="btn-action btn-reject" title="Cancel" onclick="return confirm('Cancel this appointment?')">
                                                <i class="fas fa-times"></i>
                                            </a>
                                        <?php elseif($app['status'] == 'completed'): ?>
                                            <span class="status-badge status-completed" style="font-size:0.7rem; padding:0.2rem 0.5rem;">Completed</span>
                                        <?php endif; ?>
                                        <a href="#" onclick="viewAppointment(<?php echo $app['id']; ?>)" class="btn-action btn-view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?delete=<?php echo $app['id']; ?>" class="btn-action btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this appointment?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="empty-state">
                                    <i class="fas fa-calendar-times" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                                    <h3>No Appointments Found</h3>
                                    <p>There are no appointments in the database yet.</p>
                                    <?php if($search || $filter_status || $filter_date || $filter_student): ?>
                                        <p><small>Try adjusting your filters or <a href="appointments.php">reset</a> to see all appointments.</small></p>
                                    <?php else: ?>
                                        <p><small>Click the "Add Appointment" button above to create a new appointment.</small></p>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Footer -->
            <div class="table-footer">
                <div class="table-info">
                    Showing <strong><?php echo $total_appointments; ?></strong> appointment(s)
                </div>
            </div>
        </div>
    </div>

    <!-- Add Appointment Modal -->
    <div id="addAppointmentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add New Appointment</h2>
                <span class="close" onclick="closeModal('addAppointmentModal')">&times;</span>
            </div>
            
            <form method="POST" action="">
                <div class="form-group">
                    <i class="fas fa-user-graduate"></i>
                    <select class="form-control" name="student_id" required>
                        <option value="">Select Student</option>
                        <?php 
                        $students->data_seek(0);
                        while($student = $students->fetch_assoc()): 
                        ?>
                        <option value="<?php echo $student['id']; ?>">
                            <?php echo htmlspecialchars($student['full_name']); ?> (<?php echo htmlspecialchars($student['student_id']); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-calendar"></i>
                    <input type="date" class="form-control" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-clock"></i>
                    <input type="time" class="form-control" name="appointment_time" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-comment"></i>
                    <textarea class="form-control" name="reason" placeholder="Reason for appointment" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-tag"></i>
                    <select class="form-control" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="confirmed">Confirmed</option>
                        <option value="completed">Completed</option>
                        <option value="cancelled">Cancelled</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="add_appointment" class="btn-3d" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Appointment
                    </button>
                    <button type="button" class="btn-3d" style="flex: 1; background: linear-gradient(135deg, #9e9e9e, #757575);" onclick="closeModal('addAppointmentModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    function applyFilters() {
        const search = document.getElementById('searchInput').value;
        const status = document.getElementById('statusFilter').value;
        const date = document.getElementById('dateFilter').value;
        const student = document.getElementById('studentFilter').value;
        
        let url = 'appointments.php?';
        if (search) url += 'search=' + encodeURIComponent(search) + '&';
        if (status) url += 'status=' + encodeURIComponent(status) + '&';
        if (date) url += 'date=' + encodeURIComponent(date) + '&';
        if (student) url += 'student=' + encodeURIComponent(student) + '&';
        
        url = url.replace(/[&?]$/, '');
        window.location.href = url || 'appointments.php';
    }

    function viewAppointment(id) {
        alert('View appointment details for ID: ' + id);
        // You can implement a modal or redirect to view page
    }

    // Search on enter key
    document.getElementById('searchInput').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            applyFilters();
        }
    });

    // Status filter on change
    document.getElementById('statusFilter').addEventListener('change', function() {
        applyFilters();
    });

    // Student filter on change
    document.getElementById('studentFilter').addEventListener('change', function() {
        applyFilters();
    });

    // Date filter on change
    document.getElementById('dateFilter').addEventListener('change', function() {
        applyFilters();
    });

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(alert) {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 300);
        });
    }, 5000);
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>