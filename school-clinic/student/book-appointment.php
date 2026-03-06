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
    $_SESSION['error'] = "Student record not found. Please update your profile.";
    $auth->redirect('profile.php');
}

// Handle appointment booking
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['book_appointment'])) {
    // Get and sanitize form data
    $appointment_date = mysqli_real_escape_string($conn, $_POST['appointment_date']);
    $appointment_time = mysqli_real_escape_string($conn, $_POST['appointment_time']);
    $reason = mysqli_real_escape_string($conn, $_POST['reason']);
    
    // Validate date
    $today = date('Y-m-d');
    if ($appointment_date < $today) {
        $error = "Appointment date cannot be in the past!";
    } 
    // Validate time (clinic hours: 8 AM to 5 PM)
    else {
        $time = strtotime($appointment_time);
        $min_time = strtotime('08:00:00');
        $max_time = strtotime('17:00:00');
        
        if ($time < $min_time || $time > $max_time) {
            $error = "Appointments are only available from 8:00 AM to 5:00 PM.";
        } else {
            // Check if student already has a pending/confirmed appointment on this date
            $check_query = "SELECT id, status FROM appointments 
                           WHERE student_id = $student_id 
                           AND appointment_date = '$appointment_date' 
                           AND status IN ('pending', 'confirmed')";
            $check_result = $conn->query($check_query);
            
            if ($check_result && $check_result->num_rows > 0) {
                $existing = $check_result->fetch_assoc();
                $error = "You already have a " . $existing['status'] . " appointment on this date!";
            } else {
                // Format date and time to ensure proper format
                $appointment_date = date('Y-m-d', strtotime($appointment_date));
                $appointment_time = date('H:i:s', strtotime($appointment_time));
                
                // Insert new appointment with pending status
                $query = "INSERT INTO appointments (student_id, appointment_date, appointment_time, reason, status, created_at) 
                          VALUES ($student_id, '$appointment_date', '$appointment_time', '$reason', 'pending', NOW())";
                
                // Execute the query and check if successful with error logging
                if ($conn->query($query)) {
                    $appointment_id = $conn->insert_id;
                    
                    // Log success to error log
                    error_log("✅ SUCCESS: Appointment #$appointment_id saved for student #$student_id");
                    error_log("📅 Date: $appointment_date | Time: $appointment_time");
                    error_log("📝 Reason: $reason");
                    
                    // Set success message in session - THIS IS THE MESSAGE THAT WILL SHOW
                    $_SESSION['success'] = "✅ Your appointment request has been sent to the admin for approval. You will be notified once approved.";
                    
                    // Redirect to appointments list to see the pending appointment
                    header("Location: appointments-list.php");
                    exit();
                } else {
                    // Log error to error log
                    error_log("❌ ERROR: Failed to save appointment - " . $conn->error);
                    error_log("🔍 QUERY: " . $query);
                    
                    $error = "Database error: " . $conn->error . " - Please try again or contact support.";
                }
            }
        }
    }
}

// Get available time slots
$time_slots = [
    '08:00:00' => '8:00 AM',
    '08:30:00' => '8:30 AM',
    '09:00:00' => '9:00 AM',
    '09:30:00' => '9:30 AM',
    '10:00:00' => '10:00 AM',
    '10:30:00' => '10:30 AM',
    '11:00:00' => '11:00 AM',
    '11:30:00' => '11:30 AM',
    '13:00:00' => '1:00 PM',
    '13:30:00' => '1:30 PM',
    '14:00:00' => '2:00 PM',
    '14:30:00' => '2:30 PM',
    '15:00:00' => '3:00 PM',
    '15:30:00' => '3:30 PM',
    '16:00:00' => '4:00 PM',
    '16:30:00' => '4:30 PM'
];

// Get statistics for sidebar
$total_visits = $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE student_id = $student_id")->fetch_assoc()['count'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'pending'")->fetch_assoc()['count'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book Appointment - School Clinic</title>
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

        /* Alert Messages - Enhanced for success message */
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

        /* Booking Container */
        .booking-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .booking-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 30px 60px rgba(0, 0, 0, 0.5);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .booking-header {
            text-align: center;
            margin-bottom: 2rem;
            color: white;
        }

        .booking-header h2 {
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .booking-header h2 i {
            color: #87ceeb;
        }

        /* Student Info Card */
        .student-info {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 1rem;
            margin-bottom: 1.5rem;
            color: white;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .student-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .student-details h3 {
            margin: 0;
            font-size: 1.2rem;
        }

        .student-details p {
            margin: 0.2rem 0 0;
            opacity: 0.9;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        /* Form Styles */
        .form-group {
            margin-bottom: 1.5rem;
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

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1em;
        }

        /* Section Label */
        .section-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: white;
        }

        .section-label i {
            color: #87ceeb;
            margin-right: 0.3rem;
        }

        /* Time Slot Grid */
        .time-slot-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 0.5rem;
            margin: 1rem 0 1.5rem;
        }

        .time-slot {
            padding: 0.6rem 0.3rem;
            text-align: center;
            background: white;
            border: 2px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 0.85rem;
            font-weight: 500;
            color: var(--dark-color);
        }

        .time-slot:hover {
            border-color: var(--primary-color);
            background: rgba(255, 255, 255, 0.9);
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.1);
        }

        .time-slot.selected {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            border-color: var(--primary-color);
            transform: scale(0.98);
        }

        /* Book Button */
        .btn-book {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-book:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(67, 97, 238, 0.4);
        }

        .btn-book:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        /* Action Buttons Row */
        .action-buttons-row {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        .btn-save {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        .btn-cancel {
            flex: 1;
            padding: 1rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #9e9e9e, #757575);
            color: white;
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            text-decoration: none;
        }

        .btn-save:hover, .btn-cancel:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.2);
        }

        /* Pending Info */
        .pending-info {
            background: rgba(255, 152, 0, 0.1);
            border-left: 5px solid #ff9800;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            color: #ff9800;
            background: rgba(255, 152, 0, 0.2);
            backdrop-filter: blur(10px);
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
            color: white;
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
            
            .time-slot-grid {
                grid-template-columns: repeat(2, 1fr);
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
            
            .action-buttons-row {
                flex-direction: column;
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
                    <a href="dashboard.php" class="sidebar-menu-link">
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
                    <a href="book-appointment.php" class="sidebar-menu-link active">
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
                <i class="fas fa-shield-alt"></i> Secure Portal
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <i class="fas fa-calendar-plus"></i>
                    Book Appointment
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($student['full_name'] ?? $_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($student['full_name'] ?? $_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="appointments-list.php" class="btn-3d" style="background: linear-gradient(135deg, #4cc9f0, #4895ef);">
                    <i class="fas fa-calendar-check"></i> View My Appointments
                </a>
                <a href="dashboard.php" class="btn-3d" style="background: linear-gradient(135deg, #9e9e9e, #757575);">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>

            <!-- Pending Info (if user has pending appointments) -->
            <?php if($pending_appointments > 0): ?>
            <div class="pending-info">
                <i class="fas fa-clock"></i>
                <div class="pending-info-content">
                    <h4>You have <?php echo $pending_appointments; ?> pending appointment(s)</h4>
                    <p>Your appointments are waiting for approval from the clinic staff. You'll be notified once confirmed.</p>
                </div>
            </div>
            <?php endif; ?>

            <!-- Booking Container -->
            <div class="booking-container">
                <!-- Booking Card -->
                <div class="booking-card">
                    <div class="booking-header">
                        <h2>
                            <i class="fas fa-calendar-plus"></i>
                            Add New Appointment
                        </h2>
                    </div>

                    <!-- Student Info -->
                    <div class="student-info">
                        <div class="student-avatar">
                            <?php echo strtoupper(substr($student['full_name'], 0, 1)); ?>
                        </div>
                        <div class="student-details">
                            <h3><?php echo htmlspecialchars($student['full_name']); ?></h3>
                            <p><i class="fas fa-id-card"></i> <?php echo htmlspecialchars($student['student_id']); ?></p>
                            <p><i class="fas fa-graduation-cap"></i> 
                                <?php echo htmlspecialchars($student['class'] ?? '') . ' ' . htmlspecialchars($student['section'] ?? ''); ?>
                            </p>
                        </div>
                    </div>

                    <!-- Booking Form -->
                    <form method="POST" action="" id="bookingForm" onsubmit="return validateForm()">
                        <input type="hidden" name="student_id" value="<?php echo $student_id; ?>">
                        
                        <!-- Date Selection -->
                        <label class="section-label">
                            <i class="fas fa-calendar-alt"></i> Date
                        </label>
                        <div class="form-group">
                            <i class="fas fa-calendar"></i>
                            <input type="date" class="form-control" name="appointment_date" id="appointment_date" 
                                   min="<?php echo date('Y-m-d'); ?>" 
                                   max="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" 
                                   value="<?php echo isset($_POST['appointment_date']) ? $_POST['appointment_date'] : ''; ?>" 
                                   required>
                        </div>

                        <!-- Time Selection -->
                        <label class="section-label">
                            <i class="fas fa-clock"></i> Time
                        </label>
                        <div class="form-group">
                            <i class="fas fa-clock"></i>
                            <select class="form-control" name="appointment_time" id="appointment_time" required>
                                <option value="">Select a time</option>
                                <?php foreach($time_slots as $time_value => $time_label): ?>
                                    <option value="<?php echo $time_value; ?>" 
                                        <?php echo (isset($_POST['appointment_time']) && $_POST['appointment_time'] == $time_value) ? 'selected' : ''; ?>>
                                        <?php echo $time_label; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Quick Time Selection Grid -->
                        <label class="section-label">
                            <i class="fas fa-bolt"></i> Quick Select
                        </label>
                        <div class="time-slot-grid" id="timeSlotGrid">
                            <?php foreach($time_slots as $time_value => $time_label): ?>
                                <div class="time-slot" onclick="selectTimeSlot('<?php echo $time_value; ?>', this)">
                                    <?php echo $time_label; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Reason -->
                        <label class="section-label">
                            <i class="fas fa-comment"></i> Reason for appointment
                        </label>
                        <div class="form-group">
                            <i class="fas fa-comment"></i>
                            <textarea class="form-control" name="reason" id="reason" 
                                      placeholder="e.g., fever, headache, check-up, etc." 
                                      rows="3" required><?php echo isset($_POST['reason']) ? htmlspecialchars($_POST['reason']) : ''; ?></textarea>
                        </div>

                        <!-- Status (hidden - always pending) -->
                        <input type="hidden" name="status" value="pending">

                        <!-- Action Buttons -->
                        <div class="action-buttons-row">
                            <button type="submit" name="book_appointment" class="btn-save" id="submitBtn">
                                <i class="fas fa-save"></i> Submit Request
                            </button>
                            <a href="dashboard.php" class="btn-cancel">
                                <i class="fas fa-times"></i> Cancel
                            </a>
                        </div>
                    </form>

                    <!-- Note about approval - THIS IS THE MESSAGE STUDENTS WILL SEE -->
                    <p style="text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: white; background: rgba(0,0,0,0.2); padding: 0.8rem; border-radius: 5px;">
                        <i class="fas fa-info-circle"></i> 
                        Your request will be sent to the admin for approval. You will be notified once approved.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Function to select time slot from grid
    function selectTimeSlot(timeValue, element) {
        // Update the dropdown
        document.getElementById('appointment_time').value = timeValue;
        
        // Remove selected class from all time slots
        const slots = document.querySelectorAll('.time-slot');
        slots.forEach(slot => {
            slot.classList.remove('selected');
        });
        
        // Add selected class to clicked slot
        element.classList.add('selected');
    }

    // Form validation
    function validateForm() {
        const date = document.getElementById('appointment_date').value;
        const time = document.getElementById('appointment_time').value;
        const reason = document.getElementById('reason').value.trim();
        
        if (!date) {
            alert('Please select an appointment date');
            return false;
        }
        
        if (!time) {
            alert('Please select an appointment time');
            return false;
        }
        
        if (!reason) {
            alert('Please enter the reason for your appointment');
            return false;
        }
        
        // Format date for display
        const selectedDate = new Date(date);
        const formattedDate = selectedDate.toLocaleDateString('en-US', { 
            weekday: 'long', 
            year: 'numeric', 
            month: 'long', 
            day: 'numeric' 
        });
        
        // Get selected time text
        const selectedTime = document.querySelector(`#appointment_time option[value="${time}"]`).textContent;
        
        const confirmMessage = `Confirm your appointment request:\n\n` +
                              `Date: ${formattedDate}\n` +
                              `Time: ${selectedTime}\n` +
                              `Reason: ${reason}\n\n` +
                              `Your request will be sent to the admin for approval.\n\n` +
                              `Click OK to proceed.`;
        
        if (!confirm(confirmMessage)) {
            return false;
        }
        
        // Disable submit button to prevent double submission
        document.getElementById('submitBtn').disabled = true;
        document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending Request...';
        
        return true;
    }

    // Set min date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('appointment_date').setAttribute('min', today);

    // Preselect time slot if coming from POST
    window.onload = function() {
        const selectedTime = '<?php echo isset($_POST['appointment_time']) ? $_POST['appointment_time'] : ''; ?>';
        if (selectedTime) {
            const slots = document.querySelectorAll('.time-slot');
            slots.forEach(slot => {
                if (slot.textContent.trim() === document.querySelector(`#appointment_time option[value="${selectedTime}"]`).textContent.trim()) {
                    slot.classList.add('selected');
                }
            });
        }
    }

    // Auto-hide alerts after 5 seconds (this will work on the redirect page)
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>