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

// Health tips data (in a real app, this would come from database)
$health_tips = [
    [
        'category' => 'general',
        'icon' => 'fa-heartbeat',
        'color' => '#e91e63',
        'title' => 'Stay Hydrated',
        'content' => 'Drink at least 8 glasses of water daily to maintain good health and prevent dehydration.',
        'source' => 'WHO',
        'likes' => 234,
        'saves' => 89
    ],
    [
        'category' => 'nutrition',
        'icon' => 'fa-apple-alt',
        'color' => '#4caf50',
        'title' => 'Balanced Diet',
        'content' => 'Include fruits, vegetables, whole grains, and lean proteins in your daily meals for optimal nutrition.',
        'source' => 'Harvard Health',
        'likes' => 189,
        'saves' => 67
    ],
    [
        'category' => 'fitness',
        'icon' => 'fa-running',
        'color' => '#2196f3',
        'title' => 'Regular Exercise',
        'content' => 'Aim for at least 30 minutes of moderate physical activity daily to boost immunity and mental health.',
        'source' => 'CDC',
        'likes' => 312,
        'saves' => 156
    ],
    [
        'category' => 'mental',
        'icon' => 'fa-brain',
        'color' => '#9c27b0',
        'title' => 'Mental Wellness',
        'content' => 'Practice mindfulness and take regular breaks during study sessions to reduce stress and anxiety.',
        'source' => 'Psychology Today',
        'likes' => 178,
        'saves' => 92
    ],
    [
        'category' => 'sleep',
        'icon' => 'fa-bed',
        'color' => '#3f51b5',
        'title' => 'Quality Sleep',
        'content' => 'Get 7-9 hours of sleep nightly. Maintain a consistent sleep schedule even on weekends.',
        'source' => 'Sleep Foundation',
        'likes' => 267,
        'saves' => 134
    ],
    [
        'category' => 'hygiene',
        'icon' => 'fa-hands',
        'color' => '#00bcd4',
        'title' => 'Hand Hygiene',
        'content' => 'Wash hands frequently with soap for at least 20 seconds to prevent the spread of infections.',
        'source' => 'CDC',
        'likes' => 423,
        'saves' => 201
    ],
    [
        'category' => 'immunity',
        'icon' => 'fa-shield-alt',
        'color' => '#ff9800',
        'title' => 'Boost Immunity',
        'content' => 'Consume vitamin C-rich foods like citrus fruits, and get adequate sunlight for vitamin D.',
        'source' => 'Mayo Clinic',
        'likes' => 156,
        'saves' => 78
    ],
    [
        'category' => 'posture',
        'icon' => 'fa-user-md',
        'color' => '#795548',
        'title' => 'Good Posture',
        'content' => 'Maintain proper posture while studying. Take breaks every 30 minutes to stretch.',
        'source' => 'Spine Health',
        'likes' => 198,
        'saves' => 87
    ],
    [
        'category' => 'eye-care',
        'icon' => 'fa-eye',
        'color' => '#607d8b',
        'title' => 'Eye Care',
        'content' => 'Follow the 20-20-20 rule: Every 20 minutes, look at something 20 feet away for 20 seconds.',
        'source' => 'AAO',
        'likes' => 289,
        'saves' => 145
    ],
    [
        'category' => 'stress',
        'icon' => 'fa-spa',
        'color' => '#8bc34a',
        'title' => 'Stress Management',
        'content' => 'Practice deep breathing exercises and maintain a healthy work-life balance.',
        'source' => 'APA',
        'likes' => 234,
        'saves' => 112
    ],
    [
        'category' => 'first-aid',
        'icon' => 'fa-briefcase-medical',
        'color' => '#f44336',
        'title' => 'Basic First Aid',
        'content' => 'Keep a basic first aid kit handy. Learn CPR and emergency response procedures.',
        'source' => 'Red Cross',
        'likes' => 345,
        'saves' => 178
    ],
    [
        'category' => 'vaccination',
        'icon' => 'fa-syringe',
        'color' => '#009688',
        'title' => 'Stay Vaccinated',
        'content' => 'Keep up with recommended vaccinations. Check with the school clinic for schedules.',
        'source' => 'WHO',
        'likes' => 167,
        'saves' => 89
    ]
];

// Categories for filtering
$categories = [
    'all' => 'All Tips',
    'general' => 'General Health',
    'nutrition' => 'Nutrition',
    'fitness' => 'Fitness',
    'mental' => 'Mental Health',
    'sleep' => 'Sleep',
    'hygiene' => 'Hygiene',
    'immunity' => 'Immunity',
    'posture' => 'Posture',
    'eye-care' => 'Eye Care',
    'stress' => 'Stress Management',
    'first-aid' => 'First Aid',
    'vaccination' => 'Vaccination'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Tips - School Clinic</title>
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

        /* Hero Section */
        .hero-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 3rem 2rem;
            margin-bottom: 2rem;
            color: white;
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .hero-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            animation: rotate 20s linear infinite;
        }

        @keyframes rotate {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero-content h1 {
            font-size: 2.5rem;
            margin-bottom: 1rem;
        }

        .hero-content p {
            font-size: 1.1rem;
            opacity: 0.95;
            max-width: 600px;
            margin: 0 auto;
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
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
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
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 0.9rem;
            background: white;
        }

        .search-box {
            flex: 2;
            position: relative;
        }

        .search-box i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
        }

        .search-box input {
            width: 100%;
            padding: 0.8rem 1rem 0.8rem 40px;
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 25px;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .search-box input:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        /* Tips Grid */
        .tips-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .tip-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            overflow: hidden;
        }

        .tip-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(67, 97, 238, 0.2);
        }

        .tip-category {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.3rem 1rem;
            border-radius: 50px;
            font-size: 0.7rem;
            font-weight: 600;
            text-transform: uppercase;
            background: rgba(67, 97, 238, 0.1);
            color: var(--primary-color);
        }

        .tip-icon {
            width: 60px;
            height: 60px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            margin-bottom: 1rem;
            color: white;
        }

        .tip-title {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .tip-content {
            color: #666;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .tip-source {
            font-size: 0.8rem;
            color: #999;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        .tip-stats {
            display: flex;
            gap: 1rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(0, 0, 0, 0.05);
        }

        .tip-stat {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            color: #666;
            font-size: 0.9rem;
        }

        .tip-stat i {
            color: var(--primary-color);
        }

        .tip-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
        }

        .btn-tip {
            flex: 1;
            padding: 0.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.9rem;
            cursor: pointer;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.3rem;
        }

        .btn-like {
            background: rgba(233, 30, 99, 0.1);
            color: #e91e63;
        }

        .btn-like:hover {
            background: #e91e63;
            color: white;
        }

        .btn-save {
            background: rgba(33, 150, 243, 0.1);
            color: #2196f3;
        }

        .btn-save:hover {
            background: #2196f3;
            color: white;
        }

        .btn-share {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
        }

        .btn-share:hover {
            background: #4caf50;
            color: white;
        }

        /* Featured Tip */
        .featured-tip {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 20px;
            padding: 2rem;
            margin-bottom: 2rem;
            color: white;
            display: flex;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
        }

        .featured-icon {
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
        }

        .featured-content {
            flex: 1;
        }

        .featured-content h3 {
            font-size: 1.8rem;
            margin-bottom: 0.5rem;
        }

        .featured-content p {
            font-size: 1.1rem;
            opacity: 0.95;
            margin-bottom: 1rem;
        }

        .featured-badge {
            display: inline-block;
            padding: 0.3rem 1rem;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 50px;
            font-size: 0.8rem;
        }

        /* Newsletter */
        .newsletter-section {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            margin-top: 2rem;
        }

        .newsletter-title {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark-color);
        }

        .newsletter-form {
            display: flex;
            gap: 1rem;
            max-width: 500px;
            margin: 0 auto;
        }

        .newsletter-input {
            flex: 1;
            padding: 1rem;
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 1rem;
        }

        .newsletter-btn {
            padding: 1rem 2rem;
            border: none;
            border-radius: 10px;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .newsletter-btn:hover {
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
        }

        @media (max-width: 768px) {
            .filter-section {
                flex-direction: column;
            }
            
            .filter-group,
            .search-box {
                width: 100%;
            }
            
            .tips-grid {
                grid-template-columns: 1fr;
            }
            
            .featured-tip {
                flex-direction: column;
                text-align: center;
            }
            
            .newsletter-form {
                flex-direction: column;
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
                    <a href="health-tips.php" class="sidebar-menu-link active">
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
                    <i class="fas fa-heartbeat"></i>
                    Health Tips & Wellness
                </div>
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($student['full_name'] ?? $_SESSION['username']); ?></span>
                    <div class="user-avatar">
                        <?php echo strtoupper(substr($student['full_name'] ?? $_SESSION['username'], 0, 1)); ?>
                    </div>
                </div>
            </div>

            <!-- Hero Section -->
            <div class="hero-section">
                <div class="hero-content">
                    <h1><i class="fas fa-heartbeat"></i> Your Daily Health & Wellness Guide</h1>
                    <p>Discover practical tips and evidence-based advice to maintain a healthy lifestyle during your academic journey.</p>
                </div>
            </div>

            <!-- Featured Tip -->
            <div class="featured-tip">
                <div class="featured-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="featured-content">
                    <span class="featured-badge">Tip of the Day</span>
                    <h3>Stay Hydrated for Better Focus</h3>
                    <p>Drinking enough water can improve concentration, reduce headaches, and boost your energy levels during study sessions.</p>
                    <div style="display: flex; gap: 1rem;">
                        <span><i class="fas fa-check-circle"></i> 342 students found this helpful</span>
                        <span><i class="fas fa-clock"></i> Updated today</span>
                    </div>
                </div>
            </div>

            <!-- Filter Section -->
            <div class="filter-section">
                <div class="filter-group">
                    <i class="fas fa-filter"></i>
                    <select class="filter-select" id="categoryFilter">
                        <option value="all">All Categories</option>
                        <?php foreach($categories as $key => $label): ?>
                            <?php if($key != 'all'): ?>
                                <option value="<?php echo $key; ?>"><?php echo $label; ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="search-box">
                    <i class="fas fa-search"></i>
                    <input type="text" id="searchTips" placeholder="Search health tips...">
                </div>
            </div>

            <!-- Tips Grid -->
            <div class="tips-grid" id="tipsGrid">
                <?php foreach($health_tips as $index => $tip): ?>
                    <div class="tip-card" data-category="<?php echo $tip['category']; ?>" data-title="<?php echo strtolower($tip['title']); ?>" data-content="<?php echo strtolower($tip['content']); ?>">
                        <span class="tip-category"><?php echo ucfirst($tip['category']); ?></span>
                        <div class="tip-icon" style="background: linear-gradient(135deg, <?php echo $tip['color']; ?>, <?php echo $tip['color']; ?>dd);">
                            <i class="fas <?php echo $tip['icon']; ?>"></i>
                        </div>
                        <h3 class="tip-title"><?php echo $tip['title']; ?></h3>
                        <p class="tip-content"><?php echo $tip['content']; ?></p>
                        <div class="tip-source">
                            <i class="fas fa-source"></i> Source: <?php echo $tip['source']; ?>
                        </div>
                        <div class="tip-stats">
                            <span class="tip-stat"><i class="fas fa-heart"></i> <?php echo $tip['likes']; ?></span>
                            <span class="tip-stat"><i class="fas fa-bookmark"></i> <?php echo $tip['saves']; ?></span>
                        </div>
                        <div class="tip-actions">
                            <button class="btn-tip btn-like" onclick="likeTip(<?php echo $index; ?>)">
                                <i class="fas fa-heart"></i> Like
                            </button>
                            <button class="btn-tip btn-save" onclick="saveTip(<?php echo $index; ?>)">
                                <i class="fas fa-bookmark"></i> Save
                            </button>
                            <button class="btn-tip btn-share" onclick="shareTip('<?php echo $tip['title']; ?>')">
                                <i class="fas fa-share"></i> Share
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Newsletter Section -->
            <div class="newsletter-section">
                <h3 class="newsletter-title">Get Weekly Health Tips</h3>
                <p style="margin-bottom: 1.5rem; color: #666;">Subscribe to receive health tips directly in your inbox</p>
                <form class="newsletter-form" onsubmit="event.preventDefault(); alert('Thank you for subscribing!');">
                    <input type="email" class="newsletter-input" placeholder="Enter your email address" required>
                    <button type="submit" class="newsletter-btn">
                        <i class="fas fa-bell"></i> Subscribe
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script>
    // Filter and search functionality
    const categoryFilter = document.getElementById('categoryFilter');
    const searchInput = document.getElementById('searchTips');
    const tips = document.querySelectorAll('.tip-card');

    function filterTips() {
        const category = categoryFilter.value;
        const searchTerm = searchInput.value.toLowerCase();

        tips.forEach(tip => {
            const tipCategory = tip.dataset.category;
            const tipTitle = tip.dataset.title;
            const tipContent = tip.dataset.content;
            
            const matchesCategory = category === 'all' || tipCategory === category;
            const matchesSearch = searchTerm === '' || 
                                 tipTitle.includes(searchTerm) || 
                                 tipContent.includes(searchTerm);
            
            tip.style.display = matchesCategory && matchesSearch ? 'block' : 'none';
        });
    }

    categoryFilter.addEventListener('change', filterTips);
    searchInput.addEventListener('keyup', filterTips);

    // Interactive functions
    function likeTip(index) {
        const button = event.currentTarget;
        const icon = button.querySelector('i');
        const statSpan = button.closest('.tip-card').querySelector('.tip-stat:first-child');
        let count = parseInt(statSpan.textContent.match(/\d+/)[0]);
        
        if (icon.classList.contains('fas')) {
            // Unlike
            icon.classList.remove('fas');
            icon.classList.add('far');
            count--;
            button.style.background = 'rgba(233, 30, 99, 0.1)';
            button.style.color = '#e91e63';
        } else {
            // Like
            icon.classList.remove('far');
            icon.classList.add('fas');
            count++;
            button.style.background = '#e91e63';
            button.style.color = 'white';
        }
        
        statSpan.innerHTML = `<i class="fas fa-heart"></i> ${count}`;
    }

    function saveTip(index) {
        const button = event.currentTarget;
        const icon = button.querySelector('i');
        const statSpan = button.closest('.tip-card').querySelectorAll('.tip-stat')[1];
        let count = parseInt(statSpan.textContent.match(/\d+/)[0]);
        
        if (icon.classList.contains('fas')) {
            // Unsave
            icon.classList.remove('fas');
            icon.classList.add('far');
            count--;
            button.style.background = 'rgba(33, 150, 243, 0.1)';
            button.style.color = '#2196f3';
        } else {
            // Save
            icon.classList.remove('far');
            icon.classList.add('fas');
            count++;
            button.style.background = '#2196f3';
            button.style.color = 'white';
        }
        
        statSpan.innerHTML = `<i class="fas fa-bookmark"></i> ${count}`;
    }

    function shareTip(title) {
        if (navigator.share) {
            navigator.share({
                title: 'Health Tip: ' + title,
                text: 'Check out this health tip from School Clinic!',
                url: window.location.href,
            });
        } else {
            alert('Share this tip: ' + title);
        }
    }
    </script>
</body>
</html>