<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

// Handle Add Record
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_record'])) {
    $student_id = (int)$_POST['student_id'];
    $complaint = mysqli_real_escape_string($conn, $_POST['complaint']);
    $diagnosis = mysqli_real_escape_string($conn, $_POST['diagnosis']);
    $temperature = $_POST['temperature'] !== '' ? (float)$_POST['temperature'] : 'NULL';
    $blood_pressure = mysqli_real_escape_string($conn, $_POST['blood_pressure']);
    $heart_rate = $_POST['heart_rate'] !== '' ? (int)$_POST['heart_rate'] : 'NULL';
    $medication = mysqli_real_escape_string($conn, $_POST['medication']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $query = "INSERT INTO clinic_records (student_id, visit_date, visit_time, complaint, diagnosis, temperature, blood_pressure, heart_rate, medication, notes, status) 
              VALUES ($student_id, CURDATE(), CURTIME(), '$complaint', '$diagnosis', $temperature, '$blood_pressure', $heart_rate, '$medication', '$notes', '$status')";
    
    if ($conn->query($query)) {
        $_SESSION['success'] = "Clinic record added successfully!";
    } else {
        $_SESSION['error'] = "Error adding record: " . $conn->error;
    }
    
    header("Location: records.php");
    exit();
}

// Handle Edit Record
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['edit_record'])) {
    $id = (int)$_POST['record_id'];
    $complaint = mysqli_real_escape_string($conn, $_POST['complaint']);
    $diagnosis = mysqli_real_escape_string($conn, $_POST['diagnosis']);
    $temperature = $_POST['temperature'] !== '' ? (float)$_POST['temperature'] : 'NULL';
    $blood_pressure = mysqli_real_escape_string($conn, $_POST['blood_pressure']);
    $heart_rate = $_POST['heart_rate'] !== '' ? (int)$_POST['heart_rate'] : 'NULL';
    $medication = mysqli_real_escape_string($conn, $_POST['medication']);
    $notes = mysqli_real_escape_string($conn, $_POST['notes']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    
    $query = "UPDATE clinic_records SET 
              complaint = '$complaint',
              diagnosis = '$diagnosis',
              temperature = $temperature,
              blood_pressure = '$blood_pressure',
              heart_rate = $heart_rate,
              medication = '$medication',
              notes = '$notes',
              status = '$status'
              WHERE id = $id";
    
    if ($conn->query($query)) {
        $_SESSION['success'] = "Record updated successfully!";
    } else {
        $_SESSION['error'] = "Error updating record: " . $conn->error;
    }
    
    header("Location: records.php");
    exit();
}

// Handle Delete Record
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    $query = "DELETE FROM clinic_records WHERE id = $id";
    if ($conn->query($query)) {
        $_SESSION['success'] = "Record deleted successfully!";
    } else {
        $_SESSION['error'] = "Error deleting record: " . $conn->error;
    }
    
    header("Location: records.php");
    exit();
}

// Handle Update Status (Quick actions from table)
if (isset($_GET['update_status']) && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $status = mysqli_real_escape_string($conn, $_GET['update_status']);
    
    $query = "UPDATE clinic_records SET status = '$status' WHERE id = $id";
    if ($conn->query($query)) {
        $_SESSION['success'] = "Record status updated to $status!";
    } else {
        $_SESSION['error'] = "Error updating status: " . $conn->error;
    }
    
    header("Location: records.php");
    exit();
}

// Get filter parameters
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';
$filter_status = isset($_GET['status']) ? mysqli_real_escape_string($conn, $_GET['status']) : '';
$filter_date = isset($_GET['date']) ? mysqli_real_escape_string($conn, $_GET['date']) : '';

// Build query with filters
$query = "
    SELECT cr.*, s.full_name, s.student_id, s.class, s.section 
    FROM clinic_records cr
    JOIN students s ON cr.student_id = s.id
    WHERE 1=1
";

if ($search) {
    $query .= " AND (s.full_name LIKE '%$search%' OR s.student_id LIKE '%$search%' OR cr.complaint LIKE '%$search%' OR cr.diagnosis LIKE '%$search%')";
}

if ($filter_status) {
    $query .= " AND cr.status = '$filter_status'";
}

if ($filter_date) {
    $query .= " AND cr.visit_date = '$filter_date'";
}

$query .= " ORDER BY cr.visit_date DESC, cr.visit_time DESC";

$records = $conn->query($query);
$total_records = $records->num_rows;

// Get statistics
$stats = [
    'total' => $conn->query("SELECT COUNT(*) as count FROM clinic_records")->fetch_assoc()['count'] ?? 0,
    'today' => $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE visit_date = CURDATE()")->fetch_assoc()['count'] ?? 0,
    'pending' => $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0,
    'treated' => $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE status = 'treated'")->fetch_assoc()['count'] ?? 0,
    'referred' => $conn->query("SELECT COUNT(*) as count FROM clinic_records WHERE status = 'referred'")->fetch_assoc()['count'] ?? 0
];

// Get students for dropdown
$students = $conn->query("SELECT id, full_name, student_id FROM students ORDER BY full_name");

// Get total counts for sidebar
$total_students = $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'] ?? 0;
$total_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'] ?? 0;
$pending_appointments = $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0;

// Get single record for editing if ID is provided
$edit_record = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_record = $conn->query("
        SELECT cr.*, s.full_name, s.student_id 
        FROM clinic_records cr
        JOIN students s ON cr.student_id = s.id
        WHERE cr.id = $edit_id
    ")->fetch_assoc();
    
    if (!$edit_record) {
        $_SESSION['error'] = "Record not found!";
        header("Location: records.php");
        exit();
    }
}

// Get single record for viewing
$view_record = null;
if (isset($_GET['view'])) {
    $view_id = (int)$_GET['view'];
    $view_record = $conn->query("
        SELECT cr.*, s.full_name, s.student_id, s.class, s.section, s.blood_group, s.emergency_contact, s.address
        FROM clinic_records cr
        JOIN students s ON cr.student_id = s.id
        WHERE cr.id = $view_id
    ")->fetch_assoc();
    
    if (!$view_record) {
        $_SESSION['error'] = "Record not found!";
        header("Location: records.php");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clinic Records - School Clinic</title>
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
            background: rgba(255, 255, 255, 0.95);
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
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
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
            transition: all 0.3s ease;
        }

        .btn-add:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 97, 238, 0.3);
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
            white-space: nowrap;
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
            white-space: nowrap;
        }

        tr:hover {
            background: rgba(67, 97, 238, 0.05);
        }

        .status-badge {
            padding: 0.4rem 1rem;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-block;
            text-transform: uppercase;
        }

        .status-pending {
            background: rgba(255, 152, 0, 0.1);
            color: #ff9800;
            border: 1px solid #ff9800;
        }

        .status-treated {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
            border: 1px solid #4caf50;
        }

        .status-referred {
            background: rgba(33, 150, 243, 0.1);
            color: #2196f3;
            border: 1px solid #2196f3;
        }

        .action-buttons {
            display: flex;
            gap: 0.3rem;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 0.4rem 0.8rem;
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

        .btn-view {
            background: linear-gradient(135deg, #2196f3, #1976d2);
        }

        .btn-edit {
            background: linear-gradient(135deg, #ff9800, #f57c00);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }

        .btn-treated {
            background: linear-gradient(135deg, #4caf50, #45a049);
        }

        .btn-referred {
            background: linear-gradient(135deg, #2196f3, #1976d2);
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
            overflow-y: auto;
        }

        .modal-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            margin: 2rem auto;
            padding: 2rem;
            border-radius: 20px;
            width: 90%;
            max-width: 700px;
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

        /* View Details Styles */
        .view-details {
            background: rgba(255, 255, 255, 0.1);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            color: white;
        }

        .detail-section {
            margin-bottom: 1.5rem;
        }

        .detail-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 1rem;
            color: rgba(255, 255, 255, 0.9);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            padding-bottom: 0.5rem;
        }

        .detail-row {
            display: flex;
            margin-bottom: 0.8rem;
        }

        .detail-label {
            width: 150px;
            font-weight: 600;
            opacity: 0.9;
        }

        .detail-value {
            flex: 1;
        }

        .vital-signs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .vital-item {
            background: rgba(255, 255, 255, 0.15);
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
        }

        .vital-label {
            font-size: 0.8rem;
            opacity: 0.8;
            margin-bottom: 0.3rem;
        }

        .vital-value {
            font-size: 1.5rem;
            font-weight: bold;
        }

        /* Form Styles */
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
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
            
            .filter-section {
                flex-direction: column;
            }
            
            .filter-group {
                width: 100%;
            }
            
            .form-row {
                grid-template-columns: 1fr;
            }
            
            .top-bar {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .vital-signs {
                grid-template-columns: 1fr;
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
                    <a href="records.php" class="sidebar-menu-link active">
                        <i class="fas fa-notes-medical"></i>
                        <span>Records</span>
                        <span class="badge"><?php echo $stats['total']; ?></span>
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
                    <i class="fas fa-notes-medical"></i>
                    Clinic Records Management
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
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

            <!-- Statistics Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon primary">
                        <i class="fas fa-notes-medical"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['total']; ?></h3>
                        <p>Total Records</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon success">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['today']; ?></h3>
                        <p>Today's Visits</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon warning">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['pending']; ?></h3>
                        <p>Pending</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['treated']; ?></h3>
                        <p>Treated</p>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon info">
                        <i class="fas fa-share"></i>
                    </div>
                    <div class="stat-details">
                        <h3><?php echo $stats['referred']; ?></h3>
                        <p>Referred</p>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <i class="fas fa-search"></i>
                    <input type="text" class="filter-input" id="searchInput" placeholder="Search by student name, ID, complaint..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-group">
                    <i class="fas fa-filter"></i>
                    <select class="filter-input" id="statusFilter">
                        <option value="">All Status</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="treated" <?php echo $filter_status == 'treated' ? 'selected' : ''; ?>>Treated</option>
                        <option value="referred" <?php echo $filter_status == 'referred' ? 'selected' : ''; ?>>Referred</option>
                    </select>
                </div>
                <div class="filter-group">
                    <i class="fas fa-calendar"></i>
                    <input type="date" class="filter-input" id="dateFilter" value="<?php echo $filter_date; ?>">
                </div>
                <button class="filter-btn" onclick="applyFilters()">
                    <i class="fas fa-filter"></i> Apply Filters
                </button>
                <a href="records.php" class="reset-btn">
                    <i class="fas fa-redo"></i> Reset
                </a>
                <button class="btn-add" onclick="openModal('addRecordModal')">
                    <i class="fas fa-plus"></i> Add New Record
                </button>
            </div>

            <!-- Records Table -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Student</th>
                            <th>Student ID</th>
                            <th>Complaint</th>
                            <th>Diagnosis</th>
                            <th>Temperature</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($records && $records->num_rows > 0): ?>
                            <?php while($record = $records->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo date('M d, Y', strtotime($record['visit_date'])); ?></td>
                                <td><?php echo date('g:i A', strtotime($record['visit_time'])); ?></td>
                                <td><strong><?php echo htmlspecialchars($record['full_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($record['student_id']); ?></td>
                                <td><?php echo htmlspecialchars(substr($record['complaint'], 0, 15)) . (strlen($record['complaint']) > 15 ? '...' : ''); ?></td>
                                <td><?php echo $record['diagnosis'] ? htmlspecialchars(substr($record['diagnosis'], 0, 10)) . '...' : '-'; ?></td>
                                <td><?php echo $record['temperature'] ? $record['temperature'] . '°C' : '-'; ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $record['status']; ?>">
                                        <?php echo ucfirst($record['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($record['status'] == 'pending'): ?>
                                            <a href="?update_status=treated&id=<?php echo $record['id']; ?>" class="btn-action btn-treated" title="Mark as Treated" onclick="return confirm('Mark this record as treated?')">
                                                <i class="fas fa-check"></i>
                                            </a>
                                            <a href="?update_status=referred&id=<?php echo $record['id']; ?>" class="btn-action btn-referred" title="Mark as Referred" onclick="return confirm('Mark this record as referred?')">
                                                <i class="fas fa-share"></i>
                                            </a>
                                        <?php endif; ?>
                                        <a href="#" onclick="openViewModal(<?php echo htmlspecialchars(json_encode($record)); ?>)" class="btn-action btn-view" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?edit=<?php echo $record['id']; ?>" class="btn-action btn-edit" title="Edit" onclick="openEditModal(<?php echo htmlspecialchars(json_encode($record)); ?>); return false;">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?delete=<?php echo $record['id']; ?>" class="btn-action btn-delete" title="Delete" onclick="return confirm('Are you sure you want to delete this record?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="9" class="empty-state">
                                    <i class="fas fa-notes-medical"></i>
                                    <br>No clinic records found
                                    <?php if($search || $filter_status || $filter_date): ?>
                                        <br><small>Try adjusting your filters</small>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <div class="table-footer">
                    <div class="table-info">
                        Showing <strong><?php echo $total_records; ?></strong> record(s)
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Record Modal -->
    <div id="addRecordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-plus-circle"></i> Add Clinic Record</h2>
                <span class="close" onclick="closeModal('addRecordModal')">&times;</span>
            </div>
            
            <form method="POST" action="" onsubmit="return validateForm()">
                <div class="form-group">
                    <i class="fas fa-user-graduate"></i>
                    <select class="form-control" name="student_id" required>
                        <option value="">Select Student *</option>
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
                    <i class="fas fa-comment"></i>
                    <textarea class="form-control" name="complaint" placeholder="Complaint / Symptoms *" rows="2" required></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-stethoscope"></i>
                    <textarea class="form-control" name="diagnosis" placeholder="Diagnosis" rows="2"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-thermometer-half"></i>
                        <input type="number" step="0.1" class="form-control" name="temperature" placeholder="Temperature (°C)">
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-heartbeat"></i>
                        <input type="text" class="form-control" name="blood_pressure" placeholder="Blood Pressure (e.g., 120/80)">
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-heart"></i>
                        <input type="number" class="form-control" name="heart_rate" placeholder="Heart Rate (bpm)">
                    </div>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-pills"></i>
                    <textarea class="form-control" name="medication" placeholder="Medication Prescribed" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-clipboard"></i>
                    <textarea class="form-control" name="notes" placeholder="Additional Notes" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-tag"></i>
                    <select class="form-control" name="status" required>
                        <option value="pending">Pending</option>
                        <option value="treated">Treated</option>
                        <option value="referred">Referred</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="add_record" class="btn-3d" style="flex: 1;">
                        <i class="fas fa-save"></i> Save Record
                    </button>
                    <button type="button" class="btn-3d" style="flex: 1; background: linear-gradient(135deg, #9e9e9e, #757575);" onclick="closeModal('addRecordModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Edit Record Modal -->
    <div id="editRecordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-edit"></i> Edit Clinic Record</h2>
                <span class="close" onclick="closeModal('editRecordModal')">&times;</span>
            </div>
            
            <form method="POST" action="" id="editRecordForm">
                <input type="hidden" name="record_id" id="edit_record_id">
                
                <div class="form-group">
                    <i class="fas fa-user-graduate"></i>
                    <input type="text" class="form-control" id="edit_student_name" readonly disabled style="background: #f5f5f5;">
                </div>
                
                <div class="form-group">
                    <i class="fas fa-comment"></i>
                    <textarea class="form-control" name="complaint" id="edit_complaint" placeholder="Complaint / Symptoms *" rows="2" required></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-stethoscope"></i>
                    <textarea class="form-control" name="diagnosis" id="edit_diagnosis" placeholder="Diagnosis" rows="2"></textarea>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-thermometer-half"></i>
                        <input type="number" step="0.1" class="form-control" name="temperature" id="edit_temperature" placeholder="Temperature (°C)">
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-heartbeat"></i>
                        <input type="text" class="form-control" name="blood_pressure" id="edit_blood_pressure" placeholder="Blood Pressure">
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-heart"></i>
                        <input type="number" class="form-control" name="heart_rate" id="edit_heart_rate" placeholder="Heart Rate">
                    </div>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-pills"></i>
                    <textarea class="form-control" name="medication" id="edit_medication" placeholder="Medication Prescribed" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-clipboard"></i>
                    <textarea class="form-control" name="notes" id="edit_notes" placeholder="Additional Notes" rows="2"></textarea>
                </div>
                
                <div class="form-group">
                    <i class="fas fa-tag"></i>
                    <select class="form-control" name="status" id="edit_status" required>
                        <option value="pending">Pending</option>
                        <option value="treated">Treated</option>
                        <option value="referred">Referred</option>
                    </select>
                </div>
                
                <div style="display: flex; gap: 1rem; margin-top: 2rem;">
                    <button type="submit" name="edit_record" class="btn-3d" style="flex: 1;">
                        <i class="fas fa-save"></i> Update Record
                    </button>
                    <button type="button" class="btn-3d" style="flex: 1; background: linear-gradient(135deg, #9e9e9e, #757575);" onclick="closeModal('editRecordModal')">
                        <i class="fas fa-times"></i> Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- View Record Modal -->
    <div id="viewRecordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2><i class="fas fa-file-medical"></i> Record Details</h2>
                <span class="close" onclick="closeModal('viewRecordModal')">&times;</span>
            </div>
            
            <div class="view-details">
                <div class="detail-section">
                    <div class="detail-title">
                        <i class="fas fa-user"></i> Student Information
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Student Name:</div>
                        <div class="detail-value" id="view_full_name"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Student ID:</div>
                        <div class="detail-value" id="view_student_id"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Class/Section:</div>
                        <div class="detail-value" id="view_class_section"></div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-title">
                        <i class="fas fa-calendar"></i> Visit Information
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Date & Time:</div>
                        <div class="detail-value" id="view_datetime"></div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-label">Status:</div>
                        <div class="detail-value" id="view_status"></div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-title">
                        <i class="fas fa-heartbeat"></i> Vital Signs
                    </div>
                    <div class="vital-signs">
                        <div class="vital-item">
                            <div class="vital-label">Temperature</div>
                            <div class="vital-value" id="view_temperature">-</div>
                        </div>
                        <div class="vital-item">
                            <div class="vital-label">Blood Pressure</div>
                            <div class="vital-value" id="view_blood_pressure">-</div>
                        </div>
                        <div class="vital-item">
                            <div class="vital-label">Heart Rate</div>
                            <div class="vital-value" id="view_heart_rate">-</div>
                        </div>
                    </div>
                </div>

                <div class="detail-section">
                    <div class="detail-title">
                        <i class="fas fa-comment"></i> Complaint
                    </div>
                    <p id="view_complaint" style="margin: 0; color: white;"></p>
                </div>

                <div class="detail-section" id="diagnosis_section" style="display: none;">
                    <div class="detail-title">
                        <i class="fas fa-stethoscope"></i> Diagnosis
                    </div>
                    <p id="view_diagnosis" style="margin: 0; color: white;"></p>
                </div>

                <div class="detail-section" id="medication_section" style="display: none;">
                    <div class="detail-title">
                        <i class="fas fa-pills"></i> Medication
                    </div>
                    <p id="view_medication" style="margin: 0; color: white;"></p>
                </div>

                <div class="detail-section" id="notes_section" style="display: none;">
                    <div class="detail-title">
                        <i class="fas fa-clipboard"></i> Additional Notes
                    </div>
                    <p id="view_notes" style="margin: 0; color: white;"></p>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem; justify-content: center; margin-top: 1rem;">
                <button class="btn-3d" onclick="closeModal('viewRecordModal')">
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

    // Open edit modal with record data
    function openEditModal(record) {
        document.getElementById('edit_record_id').value = record.id;
        document.getElementById('edit_student_name').value = record.full_name + ' (' + record.student_id + ')';
        document.getElementById('edit_complaint').value = record.complaint || '';
        document.getElementById('edit_diagnosis').value = record.diagnosis || '';
        document.getElementById('edit_temperature').value = record.temperature || '';
        document.getElementById('edit_blood_pressure').value = record.blood_pressure || '';
        document.getElementById('edit_heart_rate').value = record.heart_rate || '';
        document.getElementById('edit_medication').value = record.medication || '';
        document.getElementById('edit_notes').value = record.notes || '';
        document.getElementById('edit_status').value = record.status || 'pending';
        
        openModal('editRecordModal');
    }

    // Open view modal with record data
    function openViewModal(record) {
        document.getElementById('view_full_name').textContent = record.full_name || '-';
        document.getElementById('view_student_id').textContent = record.student_id || '-';
        document.getElementById('view_class_section').textContent = (record.class || '') + ' ' + (record.section || '');
        
        let dateTime = record.visit_date ? new Date(record.visit_date).toLocaleDateString() : '-';
        dateTime += ' at ';
        dateTime += record.visit_time ? new Date('1970-01-01T' + record.visit_time).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'}) : '-';
        document.getElementById('view_datetime').textContent = dateTime;
        
        let statusBadge = '<span class="status-badge status-' + record.status + '">' + record.status + '</span>';
        document.getElementById('view_status').innerHTML = statusBadge;
        
        document.getElementById('view_temperature').textContent = record.temperature ? record.temperature + '°C' : '-';
        document.getElementById('view_blood_pressure').textContent = record.blood_pressure || '-';
        document.getElementById('view_heart_rate').textContent = record.heart_rate ? record.heart_rate + ' bpm' : '-';
        
        document.getElementById('view_complaint').textContent = record.complaint || '-';
        
        if (record.diagnosis) {
            document.getElementById('diagnosis_section').style.display = 'block';
            document.getElementById('view_diagnosis').textContent = record.diagnosis;
        } else {
            document.getElementById('diagnosis_section').style.display = 'none';
        }
        
        if (record.medication) {
            document.getElementById('medication_section').style.display = 'block';
            document.getElementById('view_medication').textContent = record.medication;
        } else {
            document.getElementById('medication_section').style.display = 'none';
        }
        
        if (record.notes) {
            document.getElementById('notes_section').style.display = 'block';
            document.getElementById('view_notes').textContent = record.notes;
        } else {
            document.getElementById('notes_section').style.display = 'none';
        }
        
        openModal('viewRecordModal');
    }

    // Apply filters function
    function applyFilters() {
        const search = document.getElementById('searchInput').value;
        const status = document.getElementById('statusFilter').value;
        const date = document.getElementById('dateFilter').value;
        
        let url = 'records.php?';
        if (search) url += 'search=' + encodeURIComponent(search) + '&';
        if (status) url += 'status=' + encodeURIComponent(status) + '&';
        if (date) url += 'date=' + encodeURIComponent(date) + '&';
        
        url = url.replace(/[&?]$/, '');
        window.location.href = url || 'records.php';
    }

    // Form validation
    function validateForm() {
        const complaint = document.querySelector('textarea[name="complaint"]').value;
        
        if (!complaint.trim()) {
            alert('Please enter the complaint/symptoms');
            return false;
        }
        
        return true;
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