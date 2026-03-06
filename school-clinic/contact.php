<?php
require_once 'includes/config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = $_POST['name'];
    $email = $_POST['email'];
    $message = $_POST['message'];
    
    // Here you would typically send an email or save to database
    $success = "Thank you for contacting us. We'll get back to you soon!";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Us - School Clinic</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="navbar-container">
            <a href="index.php" class="navbar-brand">
                <i class="fas fa-clinic-medical"></i>
                School Clinic
            </a>
            <ul class="navbar-nav">
                <li><a href="index.php" class="nav-link"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="index.php#features" class="nav-link"><i class="fas fa-star"></i> Features</a></li>
                <li><a href="contact.php" class="nav-link"><i class="fas fa-envelope"></i> Contact</a></li>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <li><a href="<?php echo $_SESSION['role'] == 'admin' ? 'admin/dashboard.php' : 'student/dashboard.php'; ?>" class="nav-link"><i class="fas fa-tachometer-alt"></i> Dashboard</a></li>
                    <li><a href="logout.php" class="nav-link"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
                <?php else: ?>
                    <li><a href="login.php" class="nav-link"><i class="fas fa-sign-in-alt"></i> Login</a></li>
                    <li><a href="register.php" class="nav-link"><i class="fas fa-user-plus"></i> Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <!-- Contact Section -->
    <section style="padding: 4rem 2rem; min-height: 80vh;">
        <div style="max-width: 800px; margin: 0 auto;">
            <div class="card-3d">
                <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">
                    <i class="fas fa-envelope"></i> Contact Us
                </h2>
                
                <?php if(isset($success)): ?>
                    <div style="background: rgba(76, 175, 80, 0.1); color: var(--success-color); padding: 1rem; border-radius: 10px; margin-bottom: 1rem; text-align: center;">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" name="name" placeholder="Your Name" required>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" class="form-control" name="email" placeholder="Your Email" required>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-comment"></i>
                        <textarea class="form-control" name="message" rows="5" placeholder="Your Message" style="padding-top: 15px; height: auto;" required></textarea>
                    </div>
                    
                    <button type="submit" class="btn-3d" style="width: 100%;">
                        <i class="fas fa-paper-plane"></i> Send Message
                    </button>
                </form>
                
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin-top: 3rem;">
                    <div style="text-align: center;">
                        <i class="fas fa-phone" style="font-size: 2rem; color: var(--primary-color);"></i>
                        <h4>Phone</h4>
                        <p>+1 234 567 890</p>
                    </div>
                    
                    <div style="text-align: center;">
                        <i class="fas fa-envelope" style="font-size: 2rem; color: var(--primary-color);"></i>
                        <h4>Email</h4>
                        <p>clinic@school.edu</p>
                    </div>
                    
                    <div style="text-align: center;">
                        <i class="fas fa-map-marker-alt" style="font-size: 2rem; color: var(--primary-color);"></i>
                        <h4>Location</h4>
                        <p>123 School Street, City</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2026 School Clinic Management System. All rights reserved.</p>
    </footer>
</body>
</html>