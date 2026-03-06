<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

// Get date range for reports
$end_date = date('Y-m-d');
$start_date = date('Y-m-d', strtotime('-30 days'));

if (isset($_GET['start_date']) && isset($_GET['end_date'])) {
    $start_date = mysqli_real_escape_string($conn, $_GET['start_date']);
    $end_date = mysqli_real_escape_string($conn, $_GET['end_date']);
}

$report_type = isset($_GET['type']) ? $_GET['type'] : 'overview';

// Get statistics for overview
$stats = [
    'total_students' => $conn->query("SELECT COUNT(*) as count FROM students")->fetch_assoc()['count'] ?? 0,
    'total_records' => $conn->query("SELECT COUNT(*) as count FROM clinic_records")->fetch_assoc()['count'] ?? 0,
    'total_appointments' => $conn->query("SELECT COUNT(*) as count FROM appointments")->fetch_assoc()['count'] ?? 0,
    'pending_appointments' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'pending'")->fetch_assoc()['count'] ?? 0,
    'confirmed_appointments' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'confirmed'")->fetch_assoc()['count'] ?? 0,
    'completed_appointments' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'completed'")->fetch_assoc()['count'] ?? 0,
    'cancelled_appointments' => $conn->query("SELECT COUNT(*) as count FROM appointments WHERE status = 'cancelled'")->fetch_assoc()['count'] ?? 0,
];

// Get daily visits for the selected period
$daily_visits = $conn->query("
    SELECT visit_date, COUNT(*) as count 
    FROM clinic_records 
    WHERE visit_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY visit_date 
    ORDER BY visit_date
");

// Get most common complaints
$common_complaints = $conn->query("
    SELECT complaint, COUNT(*) as count 
    FROM clinic_records 
    WHERE visit_date BETWEEN '$start_date' AND '$end_date'
    GROUP BY complaint 
    ORDER BY count DESC 
    LIMIT 10
");

// Get blood type distribution
$blood_types = $conn->query("
    SELECT blood_group, COUNT(*) as count 
    FROM students 
    WHERE blood_group IS NOT NULL AND blood_group != ''
    GROUP BY blood_group 
    ORDER BY count DESC
");

// Get class distribution
$class_distribution = $conn->query("
    SELECT class, COUNT(*) as count 
    FROM students 
    WHERE class IS NOT NULL AND class != ''
    GROUP BY class 
    ORDER BY count DESC
");

// Get monthly trends
$monthly_trends = $conn->query("
    SELECT 
        DATE_FORMAT(visit_date, '%Y-%m') as month,
        COUNT(*) as visits,
        COUNT(DISTINCT student_id) as unique_students
    FROM clinic_records 
    WHERE visit_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(visit_date, '%Y-%m')
    ORDER BY month DESC
");

// Get top students with most visits
$top_students = $conn->query("
    SELECT 
        s.full_name,
        s.student_id,
        s.class,
        COUNT(cr.id) as visit_count,
        MAX(cr.visit_date) as last_visit
    FROM students s
    LEFT JOIN clinic_records cr ON s.id = cr.student_id
    GROUP BY s.id
    HAVING visit_count > 0
    ORDER BY visit_count DESC
    LIMIT 10
");

// Get appointment success rate
$appointment_stats = $conn->query("
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
        SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
        SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending
    FROM appointments
    WHERE appointment_date BETWEEN '$start_date' AND '$end_date'
")->fetch_assoc();

// Get total counts for sidebar
$total_students = $stats['total_students'];
$total_records = $stats['total_records'];
$pending_appointments = $stats['pending_appointments'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - School Clinic</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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

        /* Report Navigation */
        .report-nav {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 1rem;
            margin-bottom: 2rem;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .report-nav-item {
            padding: 0.8rem 1.5rem;
            border-radius: 10px;
            text-decoration: none;
            color: var(--dark-color);
            font-weight: 600;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .report-nav-item:hover {
            background: rgba(67, 97, 238, 0.1);
            transform: translateY(-2px);
        }

        .report-nav-item.active {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        /* Date Range Picker */
        .date-range {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            display: flex;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
        }

        .date-input {
            flex: 1;
            min-width: 200px;
            position: relative;
        }

        .date-input i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }

        .date-input input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 40px;
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 0.9rem;
        }

        .generate-btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .export-btn {
            padding: 0.8rem 2rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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
            border-radius: 15px;
            padding: 1.5rem;
            display: flex;
            align-items: center;
            gap: 1rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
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
        }

        .stat-details p {
            color: #666;
            font-size: 0.9rem;
        }

        /* Chart Grid */
        .chart-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .chart-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }

        .chart-card.full-width {
            grid-column: 1 / -1;
        }

        .chart-title {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: var(--dark-color);
        }

        .chart-container {
            height: 300px;
            position: relative;
        }

        /* Data Tables */
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table th {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 0.8rem;
            text-align: left;
        }

        .data-table td {
            padding: 0.8rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }

        .data-table tr:hover {
            background: rgba(67, 97, 238, 0.05);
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
            
            .main-content {
                margin-left: 80px;
            }
            
            .chart-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .date-range {
                flex-direction: column;
            }
            
            .date-input {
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
                    <a href="appointments.php" class="sidebar-menu-link">
                        <i class="fas fa-calendar-check"></i>
                        <span>Appointments</span>
                        <?php if($pending_appointments > 0): ?>
                            <span class="badge"><?php echo $pending_appointments; ?></span>
                        <?php endif; ?>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="reports.php" class="sidebar-menu-link active">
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
                    <i class="fas fa-chart-bar"></i>
                    Reports & Analytics
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Report Navigation -->
            <div class="report-nav">
                <a href="?type=overview" class="report-nav-item <?php echo $report_type == 'overview' ? 'active' : ''; ?>">
                    <i class="fas fa-chart-pie"></i> Overview
                </a>
                <a href="?type=visits" class="report-nav-item <?php echo $report_type == 'visits' ? 'active' : ''; ?>">
                    <i class="fas fa-calendar-check"></i> Visit Reports
                </a>
                <a href="?type=students" class="report-nav-item <?php echo $report_type == 'students' ? 'active' : ''; ?>">
                    <i class="fas fa-users"></i> Student Analytics
                </a>
                <a href="?type=appointments" class="report-nav-item <?php echo $report_type == 'appointments' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Appointment Reports
                </a>
                <a href="?type=medical" class="report-nav-item <?php echo $report_type == 'medical' ? 'active' : ''; ?>">
                    <i class="fas fa-notes-medical"></i> Medical Statistics
                </a>
            </div>

            <!-- Date Range Picker -->
            <form class="date-range" method="GET">
                <input type="hidden" name="type" value="<?php echo $report_type; ?>">
                <div class="date-input">
                    <i class="fas fa-calendar"></i>
                    <input type="date" name="start_date" value="<?php echo $start_date; ?>" required>
                </div>
                <div class="date-input">
                    <i class="fas fa-calendar"></i>
                    <input type="date" name="end_date" value="<?php echo $end_date; ?>" required>
                </div>
                <button type="submit" class="generate-btn">
                    <i class="fas fa-sync-alt"></i> Generate Report
                </button>
                <a href="export_report.php?type=<?php echo $report_type; ?>&start_date=<?php echo $start_date; ?>&end_date=<?php echo $end_date; ?>" class="export-btn">
                    <i class="fas fa-file-excel"></i> Export to Excel
                </a>
            </form>

            <?php if($report_type == 'overview'): ?>
                <!-- Overview Report -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon primary">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $stats['total_students']; ?></h3>
                            <p>Total Students</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-notes-medical"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $stats['total_records']; ?></h3>
                            <p>Clinic Records</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $stats['total_appointments']; ?></h3>
                            <p>Total Appointments</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $stats['completed_appointments']; ?></h3>
                            <p>Completed</p>
                        </div>
                    </div>
                </div>

                <div class="chart-grid">
                    <!-- Daily Visits Chart -->
                    <div class="chart-card">
                        <div class="chart-title">
                            <i class="fas fa-chart-line" style="color: var(--primary-color);"></i>
                            Daily Visits (<?php echo date('M d', strtotime($start_date)); ?> - <?php echo date('M d, Y', strtotime($end_date)); ?>)
                        </div>
                        <div class="chart-container">
                            <canvas id="dailyVisitsChart"></canvas>
                        </div>
                    </div>

                    <!-- Appointment Status Chart -->
                    <div class="chart-card">
                        <div class="chart-title">
                            <i class="fas fa-chart-pie" style="color: var(--success-color);"></i>
                            Appointment Status Distribution
                        </div>
                        <div class="chart-container">
                            <canvas id="appointmentStatusChart"></canvas>
                        </div>
                    </div>

                    <!-- Monthly Trends -->
                    <div class="chart-card full-width">
                        <div class="chart-title">
                            <i class="fas fa-chart-bar" style="color: var(--info-color);"></i>
                            Monthly Trends (Last 6 Months)
                        </div>
                        <div class="chart-container">
                            <canvas id="monthlyTrendsChart"></canvas>
                        </div>
                    </div>
                </div>

            <?php elseif($report_type == 'visits'): ?>
                <!-- Visit Reports -->
                <div class="chart-grid">
                    <div class="chart-card full-width">
                        <div class="chart-title">
                            <i class="fas fa-calendar-alt"></i> Daily Visit Log
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Number of Visits</th>
                                    <th>Unique Students</th>
                                    <th>Most Common Complaint</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $daily_log = $conn->query("
                                    SELECT 
                                        visit_date,
                                        COUNT(*) as visits,
                                        COUNT(DISTINCT student_id) as unique_students,
                                        (
                                            SELECT complaint 
                                            FROM clinic_records cr2 
                                            WHERE cr2.visit_date = cr.visit_date 
                                            GROUP BY complaint 
                                            ORDER BY COUNT(*) DESC 
                                            LIMIT 1
                                        ) as top_complaint
                                    FROM clinic_records cr
                                    WHERE visit_date BETWEEN '$start_date' AND '$end_date'
                                    GROUP BY visit_date
                                    ORDER BY visit_date DESC
                                ");
                                while($log = $daily_log->fetch_assoc()):
                                ?>
                                <tr>
                                    <td><?php echo date('M d, Y', strtotime($log['visit_date'])); ?></td>
                                    <td><strong><?php echo $log['visits']; ?></strong></td>
                                    <td><?php echo $log['unique_students']; ?></td>
                                    <td><?php echo $log['top_complaint'] ?: 'N/A'; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif($report_type == 'students'): ?>
                <!-- Student Analytics -->
                <div class="chart-grid">
                    <!-- Blood Type Distribution -->
                    <div class="chart-card">
                        <div class="chart-title">
                            <i class="fas fa-tint"></i> Blood Type Distribution
                        </div>
                        <div class="chart-container">
                            <canvas id="bloodTypeChart"></canvas>
                        </div>
                    </div>

                    <!-- Class Distribution -->
                    <div class="chart-card">
                        <div class="chart-title">
                            <i class="fas fa-graduation-cap"></i> Class Distribution
                        </div>
                        <div class="chart-container">
                            <canvas id="classDistributionChart"></canvas>
                        </div>
                    </div>

                    <!-- Top Students -->
                    <div class="chart-card full-width">
                        <div class="chart-title">
                            <i class="fas fa-trophy"></i> Top Students by Clinic Visits
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Student Name</th>
                                    <th>Student ID</th>
                                    <th>Class</th>
                                    <th>Visit Count</th>
                                    <th>Last Visit</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while($student = $top_students->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($student['full_name']); ?></strong></td>
                                    <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                    <td><?php echo htmlspecialchars($student['class'] ?: 'N/A'); ?></td>
                                    <td><?php echo $student['visit_count']; ?></td>
                                    <td><?php echo $student['last_visit'] ? date('M d, Y', strtotime($student['last_visit'])) : 'N/A'; ?></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif($report_type == 'appointments'): ?>
                <!-- Appointment Reports -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon warning">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $appointment_stats['pending'] ?? 0; ?></h3>
                            <p>Pending</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon success">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $appointment_stats['confirmed'] ?? 0; ?></h3>
                            <p>Confirmed</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon info">
                            <i class="fas fa-check-double"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $appointment_stats['completed'] ?? 0; ?></h3>
                            <p>Completed</p>
                        </div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-icon danger">
                            <i class="fas fa-times-circle"></i>
                        </div>
                        <div class="stat-details">
                            <h3><?php echo $appointment_stats['cancelled'] ?? 0; ?></h3>
                            <p>Cancelled</p>
                        </div>
                    </div>
                </div>

                <div class="chart-grid">
                    <div class="chart-card full-width">
                        <div class="chart-title">
                            <i class="fas fa-chart-line"></i> Appointment Trends
                        </div>
                        <div class="chart-container">
                            <canvas id="appointmentTrendsChart"></canvas>
                        </div>
                    </div>
                </div>

            <?php elseif($report_type == 'medical'): ?>
                <!-- Medical Statistics -->
                <div class="chart-grid">
                    <!-- Common Complaints -->
                    <div class="chart-card full-width">
                        <div class="chart-title">
                            <i class="fas fa-notes-medical"></i> Most Common Complaints
                        </div>
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Complaint/Symptom</th>
                                    <th>Frequency</th>
                                    <th>Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $total_complaints = 0;
                                $complaints_data = [];
                                while($complaint = $common_complaints->fetch_assoc()) {
                                    $complaints_data[] = $complaint;
                                    $total_complaints += $complaint['count'];
                                }
                                
                                foreach($complaints_data as $complaint):
                                    $percentage = round(($complaint['count'] / $total_complaints) * 100, 1);
                                ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($complaint['complaint']); ?></td>
                                    <td><?php echo $complaint['count']; ?></td>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                                            <div style="width: 100px; height: 8px; background: rgba(0,0,0,0.1); border-radius: 4px;">
                                                <div style="width: <?php echo $percentage; ?>%; height: 100%; background: linear-gradient(90deg, var(--primary-color), var(--secondary-color)); border-radius: 4px;"></div>
                                            </div>
                                            <?php echo $percentage; ?>%
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Initialize charts based on report type
    document.addEventListener('DOMContentLoaded', function() {
        <?php if($report_type == 'overview'): ?>
            // Daily Visits Chart
            const dailyCtx = document.getElementById('dailyVisitsChart').getContext('2d');
            new Chart(dailyCtx, {
                type: 'line',
                data: {
                    labels: [<?php 
                        $dates = [];
                        $counts = [];
                        $daily_visits->data_seek(0);
                        while($visit = $daily_visits->fetch_assoc()) {
                            $dates[] = "'" . date('M d', strtotime($visit['visit_date'])) . "'";
                            $counts[] = $visit['count'];
                        }
                        echo implode(',', $dates);
                    ?>],
                    datasets: [{
                        label: 'Number of Visits',
                        data: [<?php echo implode(',', $counts); ?>],
                        borderColor: '#4361ee',
                        backgroundColor: 'rgba(67, 97, 238, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    }
                }
            });

            // Appointment Status Chart
            const statusCtx = document.getElementById('appointmentStatusChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['Pending', 'Confirmed', 'Completed', 'Cancelled'],
                    datasets: [{
                        data: [
                            <?php echo $stats['pending_appointments']; ?>,
                            <?php echo $stats['confirmed_appointments']; ?>,
                            <?php echo $stats['completed_appointments']; ?>,
                            <?php echo $stats['cancelled_appointments']; ?>
                        ],
                        backgroundColor: [
                            '#ff9800',
                            '#4caf50',
                            '#2196f3',
                            '#f44336'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

            // Monthly Trends Chart
            const monthlyCtx = document.getElementById('monthlyTrendsChart').getContext('2d');
            new Chart(monthlyCtx, {
                type: 'bar',
                data: {
                    labels: [<?php 
                        $months = [];
                        $visits = [];
                        $unique = [];
                        $monthly_trends->data_seek(0);
                        while($trend = $monthly_trends->fetch_assoc()) {
                            $months[] = "'" . date('M Y', strtotime($trend['month'] . '-01')) . "'";
                            $visits[] = $trend['visits'];
                            $unique[] = $trend['unique_students'];
                        }
                        echo implode(',', array_reverse($months));
                    ?>],
                    datasets: [
                        {
                            label: 'Total Visits',
                            data: [<?php echo implode(',', array_reverse($visits)); ?>],
                            backgroundColor: '#4361ee',
                            borderRadius: 5
                        },
                        {
                            label: 'Unique Students',
                            data: [<?php echo implode(',', array_reverse($unique)); ?>],
                            backgroundColor: '#4cc9f0',
                            borderRadius: 5
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'bottom'
                        }
                    }
                }
            });

        <?php elseif($report_type == 'students'): ?>
            // Blood Type Chart
            const bloodCtx = document.getElementById('bloodTypeChart').getContext('2d');
            new Chart(bloodCtx, {
                type: 'pie',
                data: {
                    labels: [<?php 
                        $blood_labels = [];
                        $blood_counts = [];
                        $blood_types->data_seek(0);
                        while($blood = $blood_types->fetch_assoc()) {
                            $blood_labels[] = "'" . $blood['blood_group'] . "'";
                            $blood_counts[] = $blood['count'];
                        }
                        echo implode(',', $blood_labels);
                    ?>],
                    datasets: [{
                        data: [<?php echo implode(',', $blood_counts); ?>],
                        backgroundColor: [
                            '#e91e63',
                            '#9c27b0',
                            '#673ab7',
                            '#3f51b5',
                            '#2196f3',
                            '#03a9f4',
                            '#00bcd4',
                            '#009688'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

            // Class Distribution Chart
            const classCtx = document.getElementById('classDistributionChart').getContext('2d');
            new Chart(classCtx, {
                type: 'bar',
                data: {
                    labels: [<?php 
                        $class_labels = [];
                        $class_counts = [];
                        $class_distribution->data_seek(0);
                        while($class = $class_distribution->fetch_assoc()) {
                            $class_labels[] = "'" . $class['class'] . "'";
                            $class_counts[] = $class['count'];
                        }
                        echo implode(',', $class_labels);
                    ?>],
                    datasets: [{
                        label: 'Number of Students',
                        data: [<?php echo implode(',', $class_counts); ?>],
                        backgroundColor: '#4cc9f0',
                        borderRadius: 5
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });

        <?php elseif($report_type == 'appointments'): ?>
            // Appointment Trends Chart
            const trendCtx = document.getElementById('appointmentTrendsChart').getContext('2d');
            
            <?php
            $trend_data = $conn->query("
                SELECT 
                    appointment_date,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled
                FROM appointments
                WHERE appointment_date BETWEEN '$start_date' AND '$end_date'
                GROUP BY appointment_date
                ORDER BY appointment_date
            ");
            
            $trend_labels = [];
            $trend_total = [];
            $trend_completed = [];
            $trend_cancelled = [];
            
            while($trend = $trend_data->fetch_assoc()) {
                $trend_labels[] = "'" . date('M d', strtotime($trend['appointment_date'])) . "'";
                $trend_total[] = $trend['total'];
                $trend_completed[] = $trend['completed'];
                $trend_cancelled[] = $trend['cancelled'];
            }
            ?>
            
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: [<?php echo implode(',', $trend_labels); ?>],
                    datasets: [
                        {
                            label: 'Total Appointments',
                            data: [<?php echo implode(',', $trend_total); ?>],
                            borderColor: '#4361ee',
                            tension: 0.4
                        },
                        {
                            label: 'Completed',
                            data: [<?php echo implode(',', $trend_completed); ?>],
                            borderColor: '#4caf50',
                            tension: 0.4
                        },
                        {
                            label: 'Cancelled',
                            data: [<?php echo implode(',', $trend_cancelled); ?>],
                            borderColor: '#f44336',
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false
                }
            });
        <?php endif; ?>
    });
    </script>

    <script src="../assets/js/main.js"></script>
</body>
</html>