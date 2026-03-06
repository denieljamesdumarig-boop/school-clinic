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

// Check if student data exists
if ($student_result && $student_result->num_rows > 0) {
    $student = $student_result->fetch_assoc();
    $student_id = $student['id'];
} else {
    // Create student record if it doesn't exist
    $insert_query = "INSERT INTO students (user_id, student_id, full_name) 
                     SELECT id, student_id, username FROM users WHERE id = $user_id";
    $conn->query($insert_query);
    
    // Fetch again
    $student_result = $conn->query($student_query);
    $student = $student_result->fetch_assoc();
    $student_id = $student['id'];
}

// Get student's clinic records
$records_query = "
    SELECT * FROM clinic_records 
    WHERE student_id = $student_id 
    ORDER BY visit_date DESC, visit_time DESC 
    LIMIT 5
";
$records = $conn->query($records_query);

// Get student's appointments
$appointments_query = "
    SELECT * FROM appointments 
    WHERE student_id = $student_id 
    ORDER BY 
        CASE status
            WHEN 'pending' THEN 1
            WHEN 'confirmed' THEN 2
            WHEN 'completed' THEN 3
            ELSE 4
        END,
        appointment_date ASC, 
        appointment_time ASC
    LIMIT 5
";
$appointments = $conn->query($appointments_query);

// Get statistics
$total_visits = $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE student_id = $student_id")->fetch_assoc()['count'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'pending'")->fetch_assoc()['count'] ?? 0;
$confirmed_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'confirmed'")->fetch_assoc()['count'] ?? 0;

// Get upcoming appointment
$upcoming = $conn->query("
    SELECT * FROM appointments 
    WHERE student_id = $student_id 
    AND appointment_date >= CURDATE() 
    AND status IN ('pending', 'confirmed')
    ORDER BY appointment_date ASC, appointment_time ASC
    LIMIT 1
")->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - School Clinic</title>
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

        /* Welcome Banner */
        .welcome-banner {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .welcome-banner h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .welcome-banner p {
            color: #666;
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

        /* Student Info Cards */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
        }

        .info-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(67, 97, 238, 0.2);
        }

        .info-label {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-label i {
            color: var(--primary-color);
        }

        .info-value {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        /* Upcoming Appointment Card */
        .upcoming-card {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .upcoming-info h3 {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            opacity: 0.9;
        }

        .upcoming-info .date {
            font-size: 1.5rem;
            font-weight: bold;
            margin-bottom: 0.3rem;
        }

        .upcoming-info .time {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .upcoming-badge {
            background: rgba(255, 255, 255, 0.2);
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
        }

        /* Quick Actions */
        .quick-actions {
            display: flex;
            gap: 1rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .action-btn.primary {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .action-btn.primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(67, 97, 238, 0.3);
        }

        .action-btn.secondary {
            background: white;
            color: var(--dark-color);
            border: 2px solid var(--primary-color);
        }

        .action-btn.secondary:hover {
            background: var(--primary-color);
            color: white;
            transform: translateY(-2px);
        }

        /* Content Grid */
        .content-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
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
            font-size: 1.3rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-header h3 i {
            color: var(--primary-color);
        }

        /* Tables */
        .table-container {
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

        .status-badge {
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
            text-transform: uppercase;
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

        .empty-state {
            text-align: center;
            padding: 2rem !important;
            color: #666;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }

        .book-now-btn {
            display: inline-block;
            padding: 0.8rem 2rem;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: 600;
            margin-top: 0.5rem;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .book-now-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(67, 97, 238, 0.4);
        }

        .book-now-btn i {
            margin-right: 0.5rem;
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

        textarea.form-control {
            padding-top: 12px;
            resize: vertical;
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
            
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .quick-actions {
                flex-direction: column;
            }
            
            .action-btn {
                width: 100%;
                justify-content: center;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .upcoming-card {
                flex-direction: column;
                text-align: center;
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
                <li class="sidebar-menu-item">
                    <a href="dashboard.php" class="sidebar-menu-link active">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="profile.php" class="sidebar-menu-link">
                        <i class="fas fa-user-circle"></i>
                        <span>My Profile</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="book-appointment.php" class="sidebar-menu-link">
                        <i class="fas fa-calendar-plus"></i>
                        <span>Book Appointment</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="medical-history.php" class="sidebar-menu-link">
                        <i class="fas fa-notes-medical"></i>
                        <span>Medical History</span>
                        <?php if($total_visits > 0): ?>
                            <span style="margin-left: auto; background: #4cc9f0; color: white; padding: 0.2rem 0.5rem; border-radius: 50px; font-size: 0.7rem;">
                                <?php echo $total_visits; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="appointments-list.php" class="sidebar-menu-link">
                        <i class="fas fa-calendar-check"></i>
                        <span>My Appointments</span>
                        <?php if($pending_appointments > 0): ?>
                            <span style="margin-left: auto; background: #ff9800; color: white; padding: 0.2rem 0.5rem; border-radius: 50px; font-size: 0.7rem;">
                                <?php echo $pending_appointments; ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="health-tips.php" class="sidebar-menu-link">
                        <i class="fas fa-heartbeat"></i>
                        <span>Health Tips</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="contact-clinic.php" class="sidebar-menu-link">
                        <i class="fas fa-envelope"></i>
                        <span>Contact Clinic</span>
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
                <i class="fas fa-shield-alt"></i> Student Portal
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <i class="fas fa-tachometer-alt"></i>
                    Student Dashboard
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($student['full_name'] ?? $_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($student['full_name'] ?? $_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Welcome Banner -->
            <div class="welcome-banner">
                <h1>Welcome back, <?php echo htmlspecialchars(explode(' ', $student['full_name'] ?? $_SESSION['username'])[0]); ?>! 👋</h1>
                <p>Your health is our priority. Here's your health summary and upcoming appointments.</p>
            </div>

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-notes-medical"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_visits; ?></h3>
                        <p>Total Visits</p>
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
                    <div class="stat-icon success">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $confirmed_appointments; ?></h3>
                        <p>Confirmed</p>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $confirmed_appointments + $pending_appointments; ?></h3>
                        <p>Total Appointments</p>
                    </div>
                </div>
            </div>

            <!-- Student Info Cards -->
            <div class="info-grid">
                <div class="info-card">
                    <div class="info-label">
                        <i class="fas fa-id-card"></i>
                        Student ID
                    </div>
                    <div class="info-value"><?php echo htmlspecialchars($student['student_id'] ?? $_SESSION['student_id']); ?></div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">
                        <i class="fas fa-graduation-cap"></i>
                        Class & Section
                    </div>
                    <div class="info-value">
                        <?php 
                        $class = $student['class'] ?? 'Not set';
                        $section = $student['section'] ?? '';
                        echo htmlspecialchars($class . ($section ? ' ' . $section : '')); 
                        ?>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">
                        <i class="fas fa-tint"></i>
                        Blood Group
                    </div>
                    <div class="info-value">
                        <?php if(!empty($student['blood_group'])): ?>
                            <span style="background: linear-gradient(135deg, #e91e63, #c2185b); color: white; padding: 0.3rem 1rem; border-radius: 50px; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($student['blood_group']); ?>
                            </span>
                        <?php else: ?>
                            Not set
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="info-card">
                    <div class="info-label">
                        <i class="fas fa-phone-alt"></i>
                        Emergency Contact
                    </div>
                    <div class="info-value"><?php echo htmlspecialchars($student['emergency_contact'] ?? 'Not set'); ?></div>
                </div>
            </div>

            <!-- Upcoming Appointment -->
            <?php if($upcoming): ?>
            <div class="upcoming-card">
                <div class="upcoming-info">
                    <h3><i class="fas fa-bell"></i> Upcoming Appointment</h3>
                    <div class="date"><?php echo date('l, F j, Y', strtotime($upcoming['appointment_date'])); ?></div>
                    <div class="time"><i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($upcoming['appointment_time'])); ?></div>
                </div>
                <div class="upcoming-badge">
                    <?php echo ucfirst($upcoming['status']); ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="book-appointment.php" class="action-btn primary">
                    <i class="fas fa-calendar-plus"></i> Book Appointment
                </a>
                <a href="profile.php" class="action-btn secondary">
                    <i class="fas fa-user-edit"></i> Update Profile
                </a>
                <a href="medical-history.php" class="action-btn secondary">
                    <i class="fas fa-notes-medical"></i> View Medical History
                </a>
            </div>

            <!-- Content Grid -->
            <div class="content-grid">
                <!-- Recent Clinic Visits -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-notes-medical"></i>
                            Recent Clinic Visits
                        </h3>
                        <a href="medical-history.php" style="color: var(--primary-color); font-size: 0.9rem; text-decoration: none;">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Complaint</th>
                                    <th>Diagnosis</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($records && $records->num_rows > 0): ?>
                                    <?php while($record = $records->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($record['visit_date'])); ?></td>
                                        <td><?php echo date('g:i A', strtotime($record['visit_time'])); ?></td>
                                        <td><?php echo htmlspecialchars(substr($record['complaint'], 0, 20)) . (strlen($record['complaint']) > 20 ? '...' : ''); ?></td>
                                        <td><?php echo $record['diagnosis'] ? htmlspecialchars(substr($record['diagnosis'], 0, 15)) . '...' : '-'; ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $record['status']; ?>">
                                                <?php echo ucfirst($record['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="5" class="empty-state">
                                            <i class="fas fa-notes-medical"></i>
                                            <br>No clinic records found
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Appointments Section - UPDATED WITH NEW BOOK NOW BUTTON -->
                <div class="card">
                    <div class="card-header">
                        <h3>
                            <i class="fas fa-calendar-alt"></i>
                            My Appointments
                        </h3>
                        <a href="appointments-list.php" style="color: var(--primary-color); font-size: 0.9rem; text-decoration: none;">
                            View All <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                    
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Reason</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if($appointments && $appointments->num_rows > 0): ?>
                                    <?php while($app = $appointments->fetch_assoc()): ?>
                                    <tr>
                                        <td><?php echo date('M d, Y', strtotime($app['appointment_date'])); ?></td>
                                        <td><?php echo date('g:i A', strtotime($app['appointment_time'])); ?></td>
                                        <td><?php echo htmlspecialchars(substr($app['reason'], 0, 20)) . (strlen($app['reason']) > 20 ? '...' : ''); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $app['status']; ?>">
                                                <?php echo ucfirst($app['status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="empty-state">
                                            <i class="fas fa-calendar-times" style="font-size: 3rem; color: #ccc; margin-bottom: 1rem;"></i>
                                            <br>No appointments found
                                            <br>
                                            <br>
                                            <a href="book-appointment.php" class="book-now-btn">
                                                <i class="fas fa-plus-circle"></i> Book Now
                                            </a>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Book Appointment Modal (Quick Book from Dashboard) -->
    <div id="bookAppointmentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-calendar-plus"></i> Quick Book Appointment</h2>
                <span class="close" onclick="closeModal('bookAppointmentModal')">&times;</span>
            </div>
            
            <form action="book-appointment.php" method="POST">
                <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                
                <div class="form-group">
                    <i class="fas fa-calendar"></i>
                    <input type="date" class="form-control" name="appointment_date" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-clock"></i>
                    <select class="form-control" name="appointment_time" required>
                        <option value="">Select Time</option>
                        <option value="08:00:00">8:00 AM</option>
                        <option value="09:00:00">9:00 AM</option>
                        <option value="10:00:00">10:00 AM</option>
                        <option value="11:00:00">11:00 AM</option>
                        <option value="13:00:00">1:00 PM</option>
                        <option value="14:00:00">2:00 PM</option>
                        <option value="15:00:00">3:00 PM</option>
                        <option value="16:00:00">4:00 PM</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-comment"></i>
                    <textarea class="form-control" name="reason" placeholder="Reason for appointment (e.g., fever, headache, check-up)" rows="3" required></textarea>
                </div>
                
                <button type="submit" name="book_appointment" class="btn-3d" style="width: 100%;">
                    <i class="fas fa-check"></i> Book Appointment
                </button>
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

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
            document.body.style.overflow = 'auto';
        }
    }
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>