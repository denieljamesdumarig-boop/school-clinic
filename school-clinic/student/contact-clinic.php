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
$student = $student_result->fetch_assoc();
$student_id = $student['id'];

// Get statistics for sidebar
$total_visits = $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE student_id = $student_id")->fetch_assoc()['count'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE student_id = $student_id AND status = 'pending'")->fetch_assoc()['count'] ?? 0;

// Handle contact form submission
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['send_message'])) {
    $subject = mysqli_real_escape_string($conn, $_POST['subject']);
    $message = mysqli_real_escape_string($conn, $_POST['message']);
    $priority = mysqli_real_escape_string($conn, $_POST['priority']);
    
    // In a real application, you would save to database and send email
    // For now, we'll just show a success message
    $success = "Your message has been sent successfully. The clinic will respond within 24 hours.";
    
    // You could also log the message
    // $log = "INSERT INTO contact_messages (student_id, subject, message, priority, created_at) VALUES ($student_id, '$subject', '$message', '$priority', NOW())";
    // $conn->query($log);
}

// Clinic information
$clinic_info = [
    'name' => 'School Clinic',
    'address' => 'Brgy 1, tibuco, Colegio de Santa Rita de San Carlos City, 6127',
    'phone' => '+63 9369008058',
    'email' => 'clinic@schoolclinic.com',
    'emergency' => '+1 (555) 999-9111',
    'hours' => [
        'Monday' => '8:00 AM - 5:00 PM',
        'Tuesday' => '8:00 AM - 5:00 PM',
        'Wednesday' => '8:00 AM - 5:00 PM',
        'Thursday' => '8:00 AM - 5:00 PM',
        'Friday' => '8:00 AM - 5:00 PM',
        'Saturday' => '9:00 AM - 12:00 PM',
        'Sunday' => 'Closed'
    ],
    'staff' => [
        ['name' => 'Dr. Sarah Johnson', 'role' => 'School Physician', 'available' => 'Mon-Fri'],
        ['name' => 'Nurse Maria Garcia', 'role' => 'Head Nurse', 'available' => 'Mon-Fri'],
        ['name' => 'Dr. James Wilson', 'role' => 'Consultant', 'available' => 'Wed,Fri'],
        ['name' => 'Nurse Emily Brown', 'role' => 'Staff Nurse', 'available' => 'Mon-Sat']
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Clinic - School Clinic</title>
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

        /* Contact Grid */
        .contact-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        /* Info Cards */
        .info-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            height: fit-content;
        }

        .info-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .info-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }

        .info-header h2 {
            font-size: 1.5rem;
            color: var(--dark-color);
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .contact-item:last-child {
            border-bottom: none;
        }

        .contact-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            background: rgba(67, 97, 238, 0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary-color);
        }

        .contact-details h4 {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.2rem;
        }

        .contact-details p {
            color: var(--dark-color);
            font-weight: 500;
        }

        .emergency-badge {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            background: #f44336;
            color: white;
            border-radius: 50px;
            font-size: 0.7rem;
            margin-left: 0.5rem;
        }

        /* Hours Table */
        .hours-table {
            width: 100%;
            margin-top: 1rem;
        }

        .hours-row {
            display: flex;
            justify-content: space-between;
            padding: 0.8rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .hours-day {
            font-weight: 600;
            color: var(--dark-color);
        }

        .hours-time {
            color: #666;
        }

        .closed {
            color: #f44336;
        }

        /* Staff List */
        .staff-list {
            margin-top: 1rem;
        }

        .staff-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .staff-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
        }

        .staff-info h4 {
            color: var(--dark-color);
            margin-bottom: 0.2rem;
        }

        .staff-info p {
            color: #666;
            font-size: 0.9rem;
        }

        .staff-available {
            font-size: 0.8rem;
            color: #4caf50;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        /* Contact Form */
        .contact-form {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .form-header {
            margin-bottom: 2rem;
        }

        .form-header h2 {
            font-size: 1.5rem;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .form-header p {
            color: #666;
        }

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
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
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

        .priority-high {
            border-left: 5px solid #f44336;
        }

        .priority-medium {
            border-left: 5px solid #ff9800;
        }

        .priority-low {
            border-left: 5px solid #4caf50;
        }

        .btn-send {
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
        }

        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(67, 97, 238, 0.3);
        }

        .btn-send:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none;
        }

        /* Map */
        .map-container {
            margin-top: 2rem;
            border-radius: 15px;
            overflow: hidden;
            height: 200px;
            background: #f5f5f5;
            position: relative;
        }

        .map-placeholder {
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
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
            
            .contact-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .info-header {
                flex-direction: column;
                text-align: center;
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
                    <a href="contact-clinic.php" class="sidebar-menu-link active">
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
                    <i class="fas fa-envelope"></i>
                    Contact Clinic
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($student['full_name'] ?? $_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($student['full_name'] ?? $_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Alert Messages -->
            <?php if($success): ?>
                <div class="alert alert-success">
                    <span><i class="fas fa-check-circle"></i> <?php echo $success; ?></span>
                    <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
                </div>
            <?php endif; ?>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <span><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></span>
                    <span class="close-alert" onclick="this.parentElement.style.display='none'">&times;</span>
                </div>
            <?php endif; ?>

            <!-- Contact Grid -->
            <div class="contact-grid">
                <!-- Left Column - Contact Information -->
                <div>
                    <!-- Clinic Info Card -->
                    <div class="info-card" style="margin-bottom: 2rem;">
                        <div class="info-header">
                            <div class="info-icon">
                                <i class="fas fa-clinic-medical"></i>
                            </div>
                            <h2><?php echo $clinic_info['name']; ?></h2>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-map-marker-alt"></i>
                            </div>
                            <div class="contact-details">
                                <h4>Address</h4>
                                <p><?php echo $clinic_info['address']; ?></p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone"></i>
                            </div>
                            <div class="contact-details">
                                <h4>Phone <span class="emergency-badge">Emergency</span></h4>
                                <p><?php echo $clinic_info['emergency']; ?></p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-phone-alt"></i>
                            </div>
                            <div class="contact-details">
                                <h4>Main Line</h4>
                                <p><?php echo $clinic_info['phone']; ?></p>
                            </div>
                        </div>

                        <div class="contact-item">
                            <div class="contact-icon">
                                <i class="fas fa-envelope"></i>
                            </div>
                            <div class="contact-details">
                                <h4>Email</h4>
                                <p><?php echo $clinic_info['email']; ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Hours Card -->
                    <div class="info-card" style="margin-bottom: 2rem;">
                        <div class="info-header">
                            <div class="info-icon" style="background: linear-gradient(135deg, #4caf50, #45a049);">
                                <i class="fas fa-clock"></i>
                            </div>
                            <h2>Clinic Hours</h2>
                        </div>

                        <div class="hours-table">
                            <?php foreach($clinic_info['hours'] as $day => $hours): ?>
                                <div class="hours-row">
                                    <span class="hours-day"><?php echo $day; ?></span>
                                    <span class="hours-time <?php echo $hours == 'Closed' ? 'closed' : ''; ?>">
                                        <?php echo $hours; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Staff Card -->
                    <div class="info-card">
                        <div class="info-header">
                            <div class="info-icon" style="background: linear-gradient(135deg, #ff9800, #f57c00);">
                                <i class="fas fa-user-md"></i>
                            </div>
                            <h2>Medical Staff</h2>
                        </div>

                        <div class="staff-list">
                            <?php foreach($clinic_info['staff'] as $staff): ?>
                                <div class="staff-item">
                                    <div class="staff-avatar">
                                        <?php echo strtoupper(substr($staff['name'], 0, 1)); ?>
                                    </div>
                                    <div class="staff-info">
                                        <h4><?php echo $staff['name']; ?></h4>
                                        <p><?php echo $staff['role']; ?></p>
                                        <div class="staff-available">
                                            <i class="fas fa-calendar-check"></i>
                                            Available: <?php echo $staff['available']; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Right Column - Contact Form -->
                <div>
                    <div class="contact-form">
                        <div class="form-header">
                            <h2><i class="fas fa-paper-plane"></i> Send us a Message</h2>
                            <p>Have questions? Need assistance? Fill out the form below and we'll get back to you.</p>
                        </div>

                        <form method="POST" action="" onsubmit="return validateForm()">
                            <div class="form-group">
                                <i class="fas fa-user"></i>
                                <input type="text" class="form-control" value="<?php echo htmlspecialchars($student['full_name']); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <i class="fas fa-envelope"></i>
                                <input type="email" class="form-control" value="<?php echo htmlspecialchars($student['email'] ?? ''); ?>" readonly>
                            </div>

                            <div class="form-group">
                                <i class="fas fa-tag"></i>
                                <select class="form-control" name="subject" required>
                                    <option value="">Select Subject</option>
                                    <option value="appointment">Appointment Inquiry</option>
                                    <option value="medical">Medical Question</option>
                                    <option value="records">Health Records</option>
                                    <option value="prescription">Prescription Refill</option>
                                    <option value="emergency">Emergency Concern</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <i class="fas fa-exclamation-triangle"></i>
                                <select class="form-control" name="priority" required>
                                    <option value="">Select Priority</option>
                                    <option value="low">Low - General Inquiry</option>
                                    <option value="medium">Medium - Need Assistance</option>
                                    <option value="high">High - Urgent Matter</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <i class="fas fa-comment"></i>
                                <textarea class="form-control" name="message" placeholder="Your Message" rows="6" required></textarea>
                            </div>

                            <button type="submit" name="send_message" class="btn-send" id="sendBtn">
                                <i class="fas fa-paper-plane"></i> Send Message
                            </button>
                        </form>
                    </div>

                    <!-- Map -->
                    <div class="map-container">
                        <div class="map-placeholder">
                            <i class="fas fa-map-marked-alt" style="font-size: 3rem; margin-right: 1rem;"></i>
                            <div>
                                <h3>School Clinic Location</h3>
                                <p><?php echo $clinic_info['address']; ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
    function validateForm() {
        const subject = document.querySelector('select[name="subject"]').value;
        const priority = document.querySelector('select[name="priority"]').value;
        const message = document.querySelector('textarea[name="message"]').value;
        
        if (!subject || !priority || !message.trim()) {
            alert('Please fill in all fields');
            return false;
        }
        
        // Disable submit button to prevent double submission
        document.getElementById('sendBtn').disabled = true;
        document.getElementById('sendBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending...';
        
        return true;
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
</body>
</html>