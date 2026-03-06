<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

// Handle Add Student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_student'])) {
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $student_id = mysqli_real_escape_string($conn, $_POST['student_id']);
    $class = mysqli_real_escape_string($conn, $_POST['class']);
    $section = mysqli_real_escape_string($conn, $_POST['section']);
    $dob = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group']);
    $emergency_contact = mysqli_real_escape_string($conn, $_POST['emergency_contact']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
    // Check if student ID already exists
    $check = $conn->query("SELECT id FROM students WHERE student_id = '$student_id'");
    if ($check->num_rows > 0) {
        $_SESSION['error'] = "Student ID already exists!";
    } else {
        $query = "INSERT INTO students (full_name, student_id, class, section, date_of_birth, gender, blood_group, emergency_contact, address) 
                  VALUES ('$full_name', '$student_id', '$class', '$section', '$dob', '$gender', '$blood_group', '$emergency_contact', '$address')";
        
        if ($conn->query($query)) {
            // Also create user account for student
            $email = strtolower(str_replace(' ', '', $full_name)) . '@student.edu';
            $password = password_hash($student_id, PASSWORD_DEFAULT); // Default password is student ID
            $conn->query("INSERT INTO users (student_id, username, email, password, role) 
                         VALUES ('$student_id', '$full_name', '$email', '$password', 'student')");
            
            $_SESSION['success'] = "Student added successfully!";
        } else {
            $_SESSION['error'] = "Error adding student: " . $conn->error;
        }
    }
    
    header("Location: students.php");
    exit();
}

// Handle Edit Student
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_student'])) {
    $id = (int)$_POST['student_id'];
    $full_name = mysqli_real_escape_string($conn, $_POST['full_name']);
    $class = mysqli_real_escape_string($conn, $_POST['class']);
    $section = mysqli_real_escape_string($conn, $_POST['section']);
    $dob = mysqli_real_escape_string($conn, $_POST['date_of_birth']);
    $gender = mysqli_real_escape_string($conn, $_POST['gender']);
    $blood_group = mysqli_real_escape_string($conn, $_POST['blood_group']);
    $emergency_contact = mysqli_real_escape_string($conn, $_POST['emergency_contact']);
    $address = mysqli_real_escape_string($conn, $_POST['address']);
    
    $query = "UPDATE students SET 
              full_name = '$full_name',
              class = '$class',
              section = '$section',
              date_of_birth = '$dob',
              gender = '$gender',
              blood_group = '$blood_group',
              emergency_contact = '$emergency_contact',
              address = '$address'
              WHERE id = $id";
    
    if ($conn->query($query)) {
        // Update user account
        $student = $conn->query("SELECT student_id FROM students WHERE id = $id")->fetch_assoc();
        $conn->query("UPDATE users SET username = '$full_name' WHERE student_id = '{$student['student_id']}'");
        
        $_SESSION['success'] = "Student updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating student: " . $conn->error;
    }
    
    header("Location: students.php");
    exit();
}

// Handle Delete Student
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Get student_id before deleting
    $student = $conn->query("SELECT student_id FROM students WHERE id = $id")->fetch_assoc();
    
    if ($student) {
        // Delete from users first (foreign key constraint)
        $conn->query("DELETE FROM users WHERE student_id = '{$student['student_id']}'");
        
        // Delete from students
        $conn->query("DELETE FROM students WHERE id = $id");
        
        $_SESSION['success'] = "Student deleted successfully!";
    } else {
        $_SESSION['error'] = "Student not found!";
    }
    
    header("Location: students.php");
    exit();
}

// Handle View Single Student
if (isset($_GET['view'])) {
    $id = (int)$_GET['view'];
    $view_student = $conn->query("SELECT * FROM students WHERE id = $id")->fetch_assoc();
    if (!$view_student) {
        $_SESSION['error'] = "Student not found!";
        header("Location: students.php");
        exit();
    }
}

// Get search query
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Build query
$query = "SELECT * FROM students";
if ($search) {
    $query .= " WHERE full_name LIKE '%$search%' OR student_id LIKE '%$search%' OR class LIKE '%$search%'";
}
$query .= " ORDER BY id DESC";

$students = $conn->query($query);
$total_students = $students->num_rows;

// Get statistics
$total_students_count = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'] ?? 0;
$total_records = $conn->query("SELECT COUNT(*) as count FROM clinic_records")->fetch_assoc()['count'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;

// Get student for edit if ID is provided
$edit_student = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_student = $conn->query("SELECT * FROM students WHERE id = $edit_id")->fetch_assoc();
    if (!$edit_student) {
        $_SESSION['error'] = "Student not found!";
        header("Location: students.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Management - School Clinic</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        /* Page wrapper for sidebar layout */
        .page-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
        /* Sidebar Styles */
        .sidebar {
            width: 280px;
            background: rgba(#1a1a2e to #16213e);
            backdrop-filter: blur(10px);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            box-shadow: 5px 0 30px rgba(0, 0, 0, 0.1);
            z-index: 1000;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 2rem 1.5rem;
            text-align: center;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .sidebar-header i {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }

        .sidebar-header h3 {
            font-size: 1.2rem;
            font-weight: 600;
        }

        .sidebar-header p {
            font-size: 0.9rem;
            opacity: 0.9;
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
            color: #333;
            text-decoration: none;
            transition: all 0.3s ease;
            gap: 1rem;
            position: relative;
        }

        .sidebar-menu-link i {
            width: 24px;
            font-size: 1.2rem;
            color: var(--primary-color);
            transition: all 0.3s ease;
        }

        .sidebar-menu-link:hover {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1), rgba(76, 201, 240, 0.1));
            padding-left: 2rem;
        }

        .sidebar-menu-link:hover i {
            transform: scale(1.1);
            color: var(--secondary-color);
        }

        .sidebar-menu-link.active {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
        }

        .sidebar-menu-link.active i {
            color: white;
        }

        .sidebar-menu-link .badge {
            position: absolute;
            right: 1.5rem;
            background: var(--warning-color);
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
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

        .stat-details h3 {
            font-size: 2rem;
            margin-bottom: 0.2rem;
            color: var(--dark-color);
        }

        .stat-details p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Table Styles */
        .table-container {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            overflow-x: auto;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .table-title {
            font-size: 1.3rem;
            font-weight: 600;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .table-search {
            position: relative;
            width: 300px;
        }

        .table-search i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }

        .table-search input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 40px;
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 25px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .table-search input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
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
        }

        th:first-child {
            border-top-left-radius: 10px;
        }

        th:last-child {
            border-top-right-radius: 10px;
        }

        td {
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        tr:hover {
            background: rgba(67, 97, 238, 0.05);
        }

        .action-buttons {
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

        .btn-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 10px rgba(0, 0, 0, 0.2);
        }

        .btn-view {
            background: linear-gradient(135deg, #2196f3, #1976d2);
        }

        .btn-edit {
            background: linear-gradient(135deg, #ff9800, #f57c00);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }

        .btn-add {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            text-decoration: none;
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

        .empty-state {
            text-align: center;
            padding: 3rem !important;
            color: #999;
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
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
            max-width: 600px;
            max-height: 90vh;
            overflow-y: auto;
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

        /* View Student Details */
        .view-details {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: white;
        }

        .detail-row {
            display: flex;
            margin-bottom: 1rem;
            padding-bottom: 0.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .detail-label {
            width: 150px;
            font-weight: 600;
            opacity: 0.9;
        }

        .detail-value {
            flex: 1;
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
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .table-header {
                flex-direction: column;
                gap: 1rem;
            }
            
            .table-search {
                width: 100%;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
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
                    <a href="students.php" class="sidebar-menu-link active">
                        <i class="fas fa-users"></i>
                        <span>Students</span>
                        <span class="badge"><?php echo $total_students_count; ?></span>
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
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Top Bar -->
            <div class="top-bar">
                <div class="page-title">
                    <i class="fas fa-users"></i>
                    Students Management
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-users"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_students_count; ?></h3>
                        <p>Total Students</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-notes-medical"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $total_records; ?></h3>
                        <p>Clinic Records</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $pending_appointments; ?></h3>
                        <p>Pending Appointments</p>
                    </div>
                </div>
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

            <!-- Main Table Section -->
            <div class="table-container">
                <div class="table-header">
                    <div class="table-title">
                        <i class="fas fa-list"></i>
                        Student List
                    </div>
                    <div style="display: flex; gap: 1rem; align-items: center;">
                        <div class="table-search">
                            <i class="fas fa-search"></i>
                            <form method="GET" action="" id="searchForm" style="display: inline;">
                                <input type="text" name="search" placeholder="Search students..." value="<?php echo htmlspecialchars($search); ?>" onchange="this.form.submit()">
                            </form>
                        </div>
                        <button class="btn-add" onclick="openModal('addStudentModal')">
                            <i class="fas fa-plus"></i> Add New Student
                        </button>
                    </div>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Full Name</th>
                            <th>Class</th>
                            <th>Section</th>
                            <th>Blood Group</th>
                            <th>Emergency Contact</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($students && $students->num_rows > 0): ?>
                            <?php while($student = $students->fetch_assoc()): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($student['student_id']); ?></strong></td>
                                <td><?php echo htmlspecialchars($student['full_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['class'] ?: '-'); ?></td>
                                <td><?php echo htmlspecialchars($student['section'] ?: '-'); ?></td>
                                <td>
                                    <?php if($student['blood_group']): ?>
                                        <span style="background: linear-gradient(135deg, #e91e63, #c2185b); color: white; padding: 0.3rem 0.8rem; border-radius: 50px; font-size: 0.8rem;">
                                            <?php echo htmlspecialchars($student['blood_group']); ?>
                                        </span>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['emergency_contact'] ?: '-'); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?view=<?php echo $student['id']; ?>" class="btn-action btn-view" title="View Details" onclick="openViewModal(<?php echo htmlspecialchars(json_encode($student)); ?>); return false;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?edit=<?php echo $student['id']; ?>" class="btn-action btn-edit" title="Edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($student)); ?>); return false;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $student['id']; ?>" class="btn-action btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this student? This will also delete all their records and appointments.')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-state">
                                    <i class="fas fa-users"></i>
                                    <br>No students found
                                    <?php if($search): ?>
                                        <br><small>Try adjusting your search criteria</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="table-footer">
                    <div class="table-info">
                        Showing <strong><?php echo $total_students; ?></strong> student(s)
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Student Modal -->
    <div id="addStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-plus"></i> Add New Student</h2>
                <span class="close" onclick="closeModal('addStudentModal')">&times;</span>
            </div>
            
            <form method="POST" action="" onsubmit="return validateForm()">
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" class="form-control" name="full_name" placeholder="Full Name" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-id-card"></i>
                    <input type="text" class="form-control" name="student_id" placeholder="Student ID" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-graduation-cap"></i>
                    <input type="text" class="form-control" name="class" placeholder="Class (e.g., BSIT 2)" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-layer-group"></i>
                    <input type="text" class="form-control" name="section" placeholder="Section (e.g., A)" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-calendar"></i>
                    <input type="date" class="form-control" name="date_of_birth" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-venus-mars"></i>
                    <select class="form-control" name="gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-tint"></i>
                    <select class="form-control" name="blood_group">
                        <option value="">Select Blood Group</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input type="text" class="form-control" name="emergency_contact" placeholder="Emergency Contact" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-map-marker-alt"></i>
                    <textarea class="form-control" name="address" placeholder="Address" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="add_student" class="btn-3d" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Student
                    </button>
                    <button type="button" class="btn-3d" style="flex: 1; background: linear-gradient(135deg, #9e9e9e, #757575);" onclick="closeModal('addStudentModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Student Modal -->
    <div id="editStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Student</h2>
                <span class="close" onclick="closeModal('editStudentModal')">&times;</span>
            </div>
            
            <form method="POST" action="" id="editStudentForm">
                <input type="hidden" name="student_id" id="edit_id">
                
                <div class="form-group">
                    <i class="fas fa-user"></i>
                    <input type="text" class="form-control" name="full_name" id="edit_full_name" placeholder="Full Name" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-graduation-cap"></i>
                    <input type="text" class="form-control" name="class" id="edit_class" placeholder="Class" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-layer-group"></i>
                    <input type="text" class="form-control" name="section" id="edit_section" placeholder="Section" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-calendar"></i>
                    <input type="date" class="form-control" name="date_of_birth" id="edit_dob" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-venus-mars"></i>
                    <select class="form-control" name="gender" id="edit_gender" required>
                        <option value="">Select Gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-tint"></i>
                    <select class="form-control" name="blood_group" id="edit_blood_group">
                        <option value="">Select Blood Group</option>
                        <option value="A+">A+</option>
                        <option value="A-">A-</option>
                        <option value="B+">B+</option>
                        <option value="B-">B-</option>
                        <option value="O+">O+</option>
                        <option value="O-">O-</option>
                        <option value="AB+">AB+</option>
                        <option value="AB-">AB-</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-phone"></i>
                    <input type="text" class="form-control" name="emergency_contact" id="edit_emergency_contact" placeholder="Emergency Contact" required>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-map-marker-alt"></i>
                    <textarea class="form-control" name="address" id="edit_address" placeholder="Address" rows="3"></textarea>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="edit_student" class="btn-3d" style="flex: 1;">
                        <i class="fas fa-save"></i> Update Student
                    </button>
                    <button type="button" class="btn-3d" style="flex: 1; background: linear-gradient(135deg, #9e9e9e, #757575);" onclick="closeModal('editStudentModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Student Modal -->
    <div id="viewStudentModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-user-circle"></i> Student Details</h2>
                <span class="close" onclick="closeModal('viewStudentModal')">&times;</span>
            </div>
            
            <div class="view-details">
                <div class="detail-row">
                    <div class="detail-label">Student ID:</div>
                    <div class="detail-value" id="view_student_id"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Full Name:</div>
                    <div class="detail-value" id="view_full_name"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Class:</div>
                    <div class="detail-value" id="view_class"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Section:</div>
                    <div class="detail-value" id="view_section"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Date of Birth:</div>
                    <div class="detail-value" id="view_dob"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Gender:</div>
                    <div class="detail-value" id="view_gender"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Blood Group:</div>
                    <div class="detail-value" id="view_blood_group"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Emergency Contact:</div>
                    <div class="detail-value" id="view_emergency_contact"></div>
                </div>
                <div class="detail-row">
                    <div class="detail-label">Address:</div>
                    <div class="detail-value" id="view_address"></div>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: center;">
                <button class="btn-3d" onclick="closeModal('viewStudentModal')">
                    <i class="fas fa-times"></i> Close
                </button>
            </div>
        </div>
    </div>

    <script>
    // Modal functions
    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'block';
        document.body.style.overflow = 'hidden';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    // Open edit modal with student data
    function openEditModal(student) {
        document.getElementById('edit_id').value = student.id;
        document.getElementById('edit_full_name').value = student.full_name;
        document.getElementById('edit_class').value = student.class || '';
        document.getElementById('edit_section').value = student.section || '';
        document.getElementById('edit_dob').value = student.date_of_birth || '';
        document.getElementById('edit_gender').value = student.gender || '';
        document.getElementById('edit_blood_group').value = student.blood_group || '';
        document.getElementById('edit_emergency_contact').value = student.emergency_contact || '';
        document.getElementById('edit_address').value = student.address || '';
        
        openModal('editStudentModal');
    }

    // Open view modal with student data
    function openViewModal(student) {
        document.getElementById('view_student_id').textContent = student.student_id || '-';
        document.getElementById('view_full_name').textContent = student.full_name || '-';
        document.getElementById('view_class').textContent = student.class || '-';
        document.getElementById('view_section').textContent = student.section || '-';
        document.getElementById('view_dob').textContent = student.date_of_birth ? new Date(student.date_of_birth).toLocaleDateString() : '-';
        document.getElementById('view_gender').textContent = student.gender || '-';
        document.getElementById('view_blood_group').textContent = student.blood_group || '-';
        document.getElementById('view_emergency_contact').textContent = student.emergency_contact || '-';
        document.getElementById('view_address').textContent = student.address || '-';
        
        openModal('viewStudentModal');
    }

    // Form validation
    function validateForm() {
        let studentId = document.querySelector('input[name="student_id"]').value;
        let phone = document.querySelector('input[name="emergency_contact"]').value;
        
        // Validate student ID (alphanumeric)
        if (!/^[a-zA-Z0-9]+$/.test(studentId)) {
            alert('Student ID must contain only letters and numbers');
            return false;
        }
        
        // Validate phone number (simple validation)
        if (!/^[0-9+\-\s]+$/.test(phone)) {
            alert('Please enter a valid phone number');
            return false;
        }
        
        return true;
    }

    // Search on enter
    document.querySelector('input[name="search"]').addEventListener('keyup', function(e) {
        if (e.key === 'Enter') {
            document.getElementById('searchForm').submit();
        }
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