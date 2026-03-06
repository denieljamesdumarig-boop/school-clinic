<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

$auth = new Auth($conn);
if (!$auth->isLoggedIn() || $_SESSION['role'] != 'admin') {
    $auth->redirect('../login.php');
}

if (isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $query = "
        SELECT cr.*, s.full_name, s.student_id, s.class, s.section, s.blood_group, s.emergency_contact
        FROM clinic_records cr
        JOIN students s ON cr.student_id = s.id
        WHERE cr.id = $id
    ";
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $record = $result->fetch_assoc();
    } else {
        $_SESSION['error'] = "Record not found";
        header("Location: records.php");
        exit();
    }
} else {
    header("Location: records.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Record - School Clinic</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .page-wrapper {
            display: flex;
            min-height: 100vh;
        }
        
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
        }

        .sidebar-menu-link i {
            width: 24px;
            font-size: 1.2rem;
            color: var(--primary-color);
        }

        .sidebar-menu-link:hover {
            background: linear-gradient(135deg, rgba(67, 97, 238, 0.1), rgba(76, 201, 240, 0.1));
            padding-left: 2rem;
        }

        .sidebar-menu-link.active {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
        }

        .sidebar-menu-link.active i {
            color: white;
        }

        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 2rem;
        }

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
        }

        .page-title {
            font-size: 1.5rem;
            color: var(--dark-color);
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
        }

        .record-container {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.2);
        }

        .record-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid rgba(0, 0, 0, 0.1);
        }

        .record-status {
            padding: 0.5rem 1.5rem;
            border-radius: 50px;
            font-weight: 600;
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

        .info-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 2rem;
            margin-bottom: 2rem;
        }

        .info-card {
            background: rgba(0, 0, 0, 0.02);
            border-radius: 15px;
            padding: 1.5rem;
        }

        .info-title {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .info-value {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark-color);
        }

        .vital-signs {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1rem;
            margin-top: 1rem;
        }

        .vital-item {
            text-align: center;
            padding: 1rem;
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.05);
        }

        .vital-label {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 0.3rem;
        }

        .vital-value {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary-color);
        }

        .vital-unit {
            font-size: 0.8rem;
            color: #999;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 2px solid rgba(0, 0, 0, 0.1);
        }

        @media (max-width: 768px) {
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
            
            .info-grid {
                grid-template-columns: 1fr;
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
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="records.php" class="sidebar-menu-link active">
                        <i class="fas fa-notes-medical"></i>
                        <span>Records</span>
                    </a>
                </li>
                <li class="sidebar-menu-item">
                    <a href="appointments.php" class="sidebar-menu-link">
                        <i class="fas fa-calendar-check"></i>
                        <span>Appointments</span>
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
                    <i class="fas fa-file-medical"></i>
                    Record Details
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Record Container -->
            <div class="record-container">
                <div class="record-header">
                    <div>
                        <h2 style="margin-bottom: 0.5rem;">Clinic Visit Record</h2>
                        <p style="color: #666;">
                            <i class="fas fa-calendar"></i> <?php echo date('F j, Y', strtotime($record['visit_date'])); ?> at 
                            <i class="fas fa-clock"></i> <?php echo date('g:i A', strtotime($record['visit_time'])); ?>
                        </p>
                    </div>
                    <div>
                        <span class="record-status status-<?php echo $record['status']; ?>">
                            <?php echo ucfirst($record['status']); ?>
                        </span>
                    </div>
                </div>

                <!-- Student Information -->
                <div class="info-grid">
                    <div class="info-card">
                        <div class="info-title">
                            <i class="fas fa-user-graduate" style="color: var(--primary-color);"></i>
                            Student Information
                        </div>
                        <div class="info-value"><?php echo htmlspecialchars($record['full_name']); ?></div>
                        <div style="margin-top: 0.5rem; color: #666;">
                            <div><strong>Student ID:</strong> <?php echo htmlspecialchars($record['student_id']); ?></div>
                            <div><strong>Class:</strong> <?php echo htmlspecialchars($record['class'] ?: 'N/A'); ?> <?php echo htmlspecialchars($record['section'] ?: ''); ?></div>
                            <div><strong>Blood Group:</strong> <?php echo htmlspecialchars($record['blood_group'] ?: 'N/A'); ?></div>
                            <div><strong>Emergency Contact:</strong> <?php echo htmlspecialchars($record['emergency_contact'] ?: 'N/A'); ?></div>
                        </div>
                    </div>

                    <div class="info-card">
                        <div class="info-title">
                            <i class="fas fa-notes-medical" style="color: var(--success-color);"></i>
                            Visit Information
                        </div>
                        <div style="margin-top: 0.5rem;">
                            <div style="margin-bottom: 1rem;">
                                <strong>Complaint:</strong>
                                <p style="margin-top: 0.3rem; color: #666;"><?php echo nl2br(htmlspecialchars($record['complaint'])); ?></p>
                            </div>
                            <?php if($record['diagnosis']): ?>
                            <div>
                                <strong>Diagnosis:</strong>
                                <p style="margin-top: 0.3rem; color: #666;"><?php echo nl2br(htmlspecialchars($record['diagnosis'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Vital Signs -->
                <div class="info-card full-width" style="margin-bottom: 2rem;">
                    <div class="info-title">
                        <i class="fas fa-heartbeat" style="color: var(--danger-color);"></i>
                        Vital Signs
                    </div>
                    <div class="vital-signs">
                        <div class="vital-item">
                            <div class="vital-label">Temperature</div>
                            <div class="vital-value"><?php echo $record['temperature'] ?: '--'; ?></div>
                            <div class="vital-unit">°C</div>
                        </div>
                        <div class="vital-item">
                            <div class="vital-label">Blood Pressure</div>
                            <div class="vital-value"><?php echo $record['blood_pressure'] ?: '--'; ?></div>
                            <div class="vital-unit">mmHg</div>
                        </div>
                        <div class="vital-item">
                            <div class="vital-label">Heart Rate</div>
                            <div class="vital-value"><?php echo $record['heart_rate'] ?: '--'; ?></div>
                            <div class="vital-unit">bpm</div>
                        </div>
                    </div>
                </div>

                <!-- Medication and Notes -->
                <?php if($record['medication']): ?>
                <div class="info-card full-width" style="margin-bottom: 2rem;">
                    <div class="info-title">
                        <i class="fas fa-pills" style="color: var(--warning-color);"></i>
                        Medication Prescribed
                    </div>
                    <p style="color: #666;"><?php echo nl2br(htmlspecialchars($record['medication'])); ?></p>
                </div>
                <?php endif; ?>

                <?php if($record['notes']): ?>
                <div class="info-card full-width">
                    <div class="info-title">
                        <i class="fas fa-clipboard" style="color: var(--info-color);"></i>
                        Additional Notes
                    </div>
                    <p style="color: #666;"><?php echo nl2br(htmlspecialchars($record['notes'])); ?></p>
                </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <a href="records.php" class="btn-3d" style="background: linear-gradient(135deg, #9e9e9e, #757575);">
                        <i class="fas fa-arrow-left"></i> Back to Records
                    </a>
                    <?php if($record['status'] == 'pending'): ?>
                        <a href="?update_status=treated&id=<?php echo $record['id']; ?>" class="btn-3d" style="background: linear-gradient(135deg, #4caf50, #45a049);" onclick="return confirm('Mark this record as treated?')">
                            <i class="fas fa-check"></i> Mark as Treated
                        </a>
                        <a href="?update_status=referred&id=<?php echo $record['id']; ?>" class="btn-3d" style="background: linear-gradient(135deg, #2196f3, #1976d2);" onclick="return confirm('Mark this record as referred?')">
                            <i class="fas fa-share"></i> Mark as Referred
                        </a>
                    <?php endif; ?>
                    <a href="#" onclick="window.print()" class="btn-3d" style="background: linear-gradient(135deg, #ff9800, #f57c00);">
                        <i class="fas fa-print"></i> Print Record
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>