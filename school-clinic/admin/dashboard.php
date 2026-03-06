<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

// Handle appointment approval/rejection
if (isset($_GET['action']) && isset($_GET['id'])) {
    $appointment_id = (int)$_GET['id'];
    $action = $_GET['action'];
    
    if ($action == 'approve') {
        $status = 'confirmed';
        $message = "Appointment approved successfully!";
    } elseif ($action == 'reject') {
        $status = 'cancelled';
        $message = "Appointment rejected successfully!";
    } elseif ($action == 'complete') {
        $status = 'completed';
        $message = "Appointment marked as completed!";
    }
    
    if (isset($status)) {
        $update_query = "UPDATE appointments SET status = '$status' WHERE id = $appointment_id";
        if ($conn->query($update_query)) {
            $_SESSION['success'] = $message;
        } else {
            $_SESSION['error'] = "Error updating appointment: " . $conn->error;
        }
    }
    
    header("Location: dashboard.php");
    exit();
}

// Get statistics
$students_count = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'] ?? 0;
$today_visits = $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE visit_date = CURDATE()")->fetch_assoc()['count'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;
$confirmed_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'confirmed'")->fetch_assoc()['count'] ?? 0;
$completed_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0;
$cancelled_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")->fetch_assoc()['count'] ?? 0;

// Get recent clinic visits
$recent_visits = $conn->query("
    SELECT cr.*, s.full_name 
    FROM clinic_records cr
    JOIN students s ON cr.student_id = s.id
    ORDER BY cr.visit_date DESC, cr.visit_time DESC
    LIMIT 5
");

// FIXED: Get ALL appointment requests - removed date filter to show everything
$appointments = $conn->query("
    SELECT a.*, s.full_name, s.student_id, s.class, s.section, s.emergency_contact
    FROM appointments a
    JOIN students s ON a.student_id = s.id
    ORDER BY 
        CASE a.status
            WHEN 'pending' THEN 1
            WHEN 'confirmed' THEN 2
            WHEN 'completed' THEN 3
            ELSE 4
        END,
        a.created_at DESC
    LIMIT 10
");

// Debug: Check if appointments exist
$debug_count = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'] ?? 0;
error_log("📊 Admin Dashboard - Total appointments in DB: " . $debug_count);
error_log("📊 Admin Dashboard - Pending appointments: " . $pending_appointments);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - School Clinic</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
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

        .sidebar-menu-link span {
            font-weight: 500;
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
            margin-left: auto;
            background: #ff9800;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.7rem;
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
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            animation: slideIn 0.3s ease;
        }

        .alert-success {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
            border-left: 5px solid #4caf50;
        }

        .alert-error {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
            border-left: 5px solid #f44336;
        }

        .close-alert {
            cursor: pointer;
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }

        .close-alert:hover {
            transform: scale(1.2);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .stat-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.2);
        }

        .stat-icon {
            width: 60px;
            height: 60px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .stat-icon.primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .stat-icon.success {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
        }

        .stat-icon.warning {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            color: white;
        }

        .stat-icon.danger {
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
        }

        .stat-icon.info {
            background: linear-gradient(135deg, #2196f3, #1976d2);
            color: white;
        }

        .stat-details h3 {
            font-size: 2rem;
            margin-bottom: 0.2rem;
            color: var(--dark-color);
        }

        .stat-details p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 10px;
            background: white;
            color: var(--dark-color);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .action-btn.success {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
        }

        .action-btn.warning {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            color: white;
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1.5fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        /* Cards */
        .card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .card-header h3 {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--dark-color);
            font-size: 1.2rem;
        }

        .card-header h3 i {
            color: var(--primary-color);
        }

        .view-all {
            color: var(--primary-color);
            text-decoration: none;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
        }

        .view-all:hover {
            transform: translateX(3px);
        }

        /* Tables */
        .table-responsive {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            text-align: left;
            padding: 1rem 0.5rem;
            color: #666;
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
        }

        td {
            padding: 1rem 0.5rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        tr:hover {
            background: rgba(67, 97, 238, 0.05);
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

        .status-treated {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
            border: 1px solid #4caf50;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }

        .btn-icon {
            padding: 0.5rem 0.8rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 0.8rem;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
            text-decoration: none;
            color: white;
            font-weight: 600;
        }

        .btn-icon:hover {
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

        .btn-view {
            background: linear-gradient(135deg, #9e9e9e, #757575);
        }

        /* Info Box */
        .info-box {
            background: rgba(33, 150, 243, 0.1);
            border-left: 5px solid #2196f3;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .info-box i {
            font-size: 1.5rem;
            color: #2196f3;
        }

        .info-box-content h4 {
            font-weight: 600;
            margin-bottom: 0.2rem;
            color: #0a4da4;
        }

        .info-box-content p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Pending Info */
        .pending-info {
            background: rgba(255, 152, 0, 0.1);
            border-left: 5px solid #ff9800;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .pending-info i {
            font-size: 1.5rem;
            color: #ff9800;
        }

        .pending-info-content h4 {
            font-weight: 600;
            margin-bottom: 0.2rem;
            color: #ff9800;
        }

        .pending-info-content p {
            color: #666;
        }

        /* Approval Flow */
        .approval-flow {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            border: 1px dashed var(--primary-color);
        }

        .approval-flow i {
            font-size: 2rem;
            color: var(--primary-color);
        }

        .approval-flow-content h4 {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.2rem;
        }

        .approval-flow-content p {
            font-size: 0.85rem;
            color: #999;
        }

        /* Quick Action Row */
        .quick-action-row {
            display: flex;
            gap: 0.8rem;
            margin-bottom: 1rem;
            flex-wrap: wrap;
        }

        .quick-action-btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 20px;
            background: white;
            color: var(--dark-color);
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            text-decoration: none;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        .quick-action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(67, 97, 238, 0.2);
        }

        .quick-action-btn i {
            color: var(--primary-color);
        }

        /* Status Summary */
        .status-summary {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            padding-top: 1.5rem;
            border-top: 1px solid rgba(0, 0, 0, 0.1);
        }

        .status-item {
            flex: 1;
            text-align: center;
            padding: 0.8rem;
            border-radius: 12px;
            background: rgba(0, 0, 0, 0.02);
            transition: all 0.3s ease;
        }

        .status-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .status-count {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.2rem;
        }

        .status-label {
            font-size: 0.8rem;
            color: #666;
        }

        /* Today's Schedule */
        .today-schedule {
            margin-top: 2rem;
        }

        /* Debug Info (hidden by default) */
        .debug-info {
            background: #2d2d2d;
            color: #00ff00;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-family: monospace;
            font-size: 0.85rem;
            display: none; /* Hide in production */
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
            
            .content-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
            
            .status-summary {
                flex-direction: column;
            }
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
    </style>
</head>
<body>
    <!-- Sidebar - Black Theme -->
    <div class="sidebar">
        <div class="sidebar-header">
            <i class="fas fa-clinic-medical"></i>
            <h3>School Clinic</h3>
            <p>Admin Panel</p>
        </div>
        
        <ul class="sidebar-menu">
            <li class="sidebar-menu-item">
                <a href="dashboard.php" class="sidebar-menu-link active">
                    <i class="fas fa-tachometer-alt"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="students.php" class="sidebar-menu-link">
                    <i class="fas fa-users"></i>
                    <span>Students</span>
                    <span class="badge"><?php echo $students_count; ?></span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="records.php" class="sidebar-menu-link">
                    <i class="fas fa-notes-medical"></i>
                    <span>Records</span>
                </a>
            </li>
            <li class="sidebar-menu-item">
                <a href="appointments.php" class="sidebar-menu-link">
                    <i class="fas fa-calendar-check"></i>
                    <span>Appointments</span>
                    <?php if($pending_appointments > 0): ?>
                        <span class="badge"><?php echo $pending_appointments; ?></span>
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
                <i class="fas fa-tachometer-alt"></i>
                Dashboard
            </div>
            <div class="user-info">
                <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <div class="user-avatar">
                    <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                </div>
            </div>
        </div>

        <!-- Debug Info (hidden, remove in production) -->
        <div class="debug-info">
            <strong>🔧 DEBUG INFO:</strong><br>
            Total Appointments in DB: <?php echo $debug_count; ?><br>
            Pending: <?php echo $pending_appointments; ?><br>
            Confirmed: <?php echo $confirmed_appointments; ?><br>
            Completed: <?php echo $completed_appointments; ?><br>
            Cancelled: <?php echo $cancelled_appointments; ?><br>
        </div>

        <!-- Alert Messages -->
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success">
                <span><i class="fas fa-check-circle"></i> <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></span>
                <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
            </div>
        <?php endif; ?>
        
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-error">
                <span><i class="fas fa-exclamation-circle"></i> <?php echo $_SESSION['error']; unset($_SESSION['error']); ?></span>
                <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
            </div>
        <?php endif; ?>

        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon primary">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $students_count; ?></h3>
                    <p>Total Students</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon success">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $today_visits; ?></h3>
                    <p>Today's Visits</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon warning">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $pending_appointments; ?></h3>
                    <p>Pending</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon info">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $confirmed_appointments; ?></h3>
                    <p>Confirmed</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon info">
                    <i class="fas fa-check-double"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $completed_appointments; ?></h3>
                    <p>Completed</p>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon danger">
                    <i class="fas fa-times-circle"></i>
                </div>
                <div class="stat-details">
                    <h3><?php echo $cancelled_appointments; ?></h3>
                    <p>Cancelled</p>
                </div>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="quick-actions">
            <a href="students.php?action=add" class="action-btn primary">
                <i class="fas fa-user-plus"></i> Add New Student
            </a>
            <a href="records.php?action=add" class="action-btn success">
                <i class="fas fa-notes-medical"></i> Add Clinic Record
            </a>
            <a href="appointments.php" class="action-btn warning">
                <i class="fas fa-calendar-alt"></i> Manage All Appointments
            </a>
        </div>

        <!-- Pending Info - Shows when there are pending appointments -->
        <?php if($pending_appointments > 0): ?>
        <div class="pending-info">
            <i class="fas fa-clock"></i>
            <div class="pending-info-content">
                <h4>You have <?php echo $pending_appointments; ?> pending appointment request(s)</h4>
                <p>Review and approve/reject these requests below.</p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Content Grid -->
        <div class="content-grid">
            <!-- Recent Clinic Visits -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-history"></i>
                        Recent Clinic Visits
                    </h3>
                    <a href="records.php" class="view-all">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Date</th>
                                <th>Complaint</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($recent_visits && $recent_visits->num_rows > 0): ?>
                                <?php while($visit = $recent_visits->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($visit['full_name']); ?></strong></td>
                                    <td><?php echo date('M d, Y', strtotime($visit['visit_date'])); ?></td>
                                    <td><?php echo htmlspecialchars(substr($visit['complaint'], 0, 20)) . (strlen($visit['complaint']) > 20 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $visit['status']; ?>">
                                            <?php echo ucfirst($visit['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <a href="records.php?view=<?php echo $visit['id']; ?>" class="btn-icon btn-view">
                                            <i class="fas fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" style="text-align: center; padding: 2rem;">
                                        <i class="fas fa-notes-medical" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                        <h4 style="color: #666;">No recent visits</h4>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Appointment Requests - FIXED to show all appointments -->
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-calendar-check"></i>
                        Appointment Requests
                    </h3>
                    <span class="status-badge status-pending"><?php echo $pending_appointments; ?> Pending</span>
                </div>

                <!-- Clinic Hours Info -->
                <div class="info-box">
                    <i class="fas fa-clock"></i>
                    <div class="info-box-content">
                        <h4>Clinic Hours</h4>
                        <p>Monday to Friday, 8:00 AM - 5:00 PM</p>
                    </div>
                </div>

                <!-- Approval Flow -->
                <div class="approval-flow">
                    <i class="fas fa-tasks"></i>
                    <div class="approval-flow-content">
                        <h4>Appointment Management</h4>
                        <p>Approve, Reject, or Mark as Completed</p>
                    </div>
                </div>

                <!-- Quick Action Buttons -->
                <div class="quick-action-row">
                    <a href="appointments.php?status=pending" class="quick-action-btn">
                        <i class="fas fa-clock"></i> View All Pending
                    </a>
                    <a href="appointments.php" class="quick-action-btn">
                        <i class="fas fa-calendar-alt"></i> Manage All
                    </a>
                </div>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Student</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($appointments && $appointments->num_rows > 0): ?>
                                <?php while($app = $appointments->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo htmlspecialchars($app['full_name']); ?></strong>
                                        <br><small style="color: #666;"><?php echo htmlspecialchars($app['student_id']); ?></small>
                                    </td>
                                    <td><?php echo date('M d, Y', strtotime($app['appointment_date'])); ?></td>
                                    <td><strong><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></strong></td>
                                    <td>
                                        <span title="<?php echo htmlspecialchars($app['reason']); ?>">
                                            <?php echo htmlspecialchars(substr($app['reason'], 0, 15)) . (strlen($app['reason']) > 15 ? '...' : ''); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $app['status']; ?>">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php if($app['status'] == 'pending'): ?>
                                                <a href="?action=approve&id=<?php echo $app['id']; ?>" class="btn-icon btn-approve" title="Approve" onclick="return confirm('Approve this appointment?')">
                                                    <i class="fas fa-check"></i> Approve
                                                </a>
                                                <a href="?action=reject&id=<?php echo $app['id']; ?>" class="btn-icon btn-reject" title="Reject" onclick="return confirm('Reject this appointment?')">
                                                    <i class="fas fa-times"></i> Reject
                                                </a>
                                            <?php elseif($app['status'] == 'confirmed'): ?>
                                                <a href="?action=complete&id=<?php echo $app['id']; ?>" class="btn-icon btn-complete" title="Mark as Completed" onclick="return confirm('Mark this appointment as completed?')">
                                                    <i class="fas fa-check-double"></i> Complete
                                                </a>
                                                <a href="?action=reject&id=<?php echo $app['id']; ?>" class="btn-icon btn-reject" title="Cancel" onclick="return confirm('Cancel this appointment?')">
                                                    <i class="fas fa-times"></i> Cancel
                                                </a>
                                            <?php endif; ?>
                                            <a href="appointments.php?view=<?php echo $app['id']; ?>" class="btn-icon btn-view" title="View Details">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" style="text-align: center; padding: 2rem;">
                                        <i class="fas fa-calendar-check" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                        <h4 style="color: #666;">No Appointments Found</h4>
                                        <p style="color: #999;">No appointment requests at the moment.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Status Summary -->
                <div class="status-summary">
                    <div class="status-item">
                        <div class="status-count" style="color: #ff9800;"><?php echo $pending_appointments; ?></div>
                        <div class="status-label">Pending</div>
                    </div>
                    <div class="status-item">
                        <div class="status-count" style="color: #4caf50;"><?php echo $confirmed_appointments; ?></div>
                        <div class="status-label">Confirmed</div>
                    </div>
                    <div class="status-item">
                        <div class="status-count" style="color: #2196f3;"><?php echo $completed_appointments; ?></div>
                        <div class="status-label">Completed</div>
                    </div>
                    <div class="status-item">
                        <div class="status-count" style="color: #f44336;"><?php echo $cancelled_appointments; ?></div>
                        <div class="status-label">Cancelled</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Today's Schedule -->
        <div class="today-schedule">
            <div class="card">
                <div class="card-header">
                    <h3>
                        <i class="fas fa-clock"></i>
                        Today's Schedule (<?php echo date('F j, Y'); ?>)
                    </h3>
                </div>
                
                <?php
                $today_appointments = $conn->query("
                    SELECT a.*, s.full_name, s.student_id, s.emergency_contact
                    FROM appointments a
                    JOIN students s ON a.student_id = s.id
                    WHERE a.appointment_date = CURDATE() AND a.status IN ('confirmed', 'pending')
                    ORDER BY a.appointment_time ASC
                ");
                ?>
                
                <div class="table-responsive">
                    <table>
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Student</th>
                                <th>ID</th>
                                <th>Reason</th>
                                <th>Status</th>
                                <th>Contact</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($today_appointments && $today_appointments->num_rows > 0): ?>
                                <?php while($app = $today_appointments->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></strong></td>
                                    <td><?php echo htmlspecialchars($app['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($app['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars(substr($app['reason'], 0, 20)) . (strlen($app['reason']) > 20 ? '...' : ''); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $app['status']; ?>">
                                            <?php echo ucfirst($app['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($app['emergency_contact'] ?: 'N/A'); ?></td>
                                    <td>
                                        <?php if($app['status'] == 'confirmed'): ?>
                                            <a href="records.php?action=add&student=<?php echo $app['student_id']; ?>" class="btn-icon btn-success" style="background: linear-gradient(135deg, #4caf50, #45a049); color: white;">
                                                <i class="fas fa-notes-medical"></i> Add Record
                                            </a>
                                        <?php elseif($app['status'] == 'pending'): ?>
                                            <a href="?action=approve&id=<?php echo $app['id']; ?>" class="btn-icon btn-approve">
                                                <i class="fas fa-check"></i> Approve
                                            </a>
                                            <a href="?action=reject&id=<?php echo $app['id']; ?>" class="btn-icon btn-reject">
                                                <i class="fas fa-times"></i> Reject
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 2rem;">
                                        <i class="fas fa-calendar-day" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                        <h4 style="color: #666;">No Appointments Today</h4>
                                        <p style="color: #999;">No appointments scheduled for today.</p>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Close alerts
    document.querySelectorAll('.close-alert').forEach(btn => {
        btn.addEventListener('click', function() {
            this.parentElement.style.display = 'none';
        });
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(alert) {
            alert.style.opacity = '0';
            setTimeout(function() {
                alert.style.display = 'none';
            }, 300);
        });
    }, 5000);

    // Optional: Toggle debug info (press D key)
    document.addEventListener('keydown', function(e) {
        if (e.key === 'd' || e.key === 'D') {
            const debug = document.querySelector('.debug-info');
            if (debug) {
                debug.style.display = debug.style.display === 'none' ? 'block' : 'none';
            }
        }
    });
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>