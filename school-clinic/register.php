<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

$auth = new Auth($conn);
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Get form data
    $student_id = trim($_POST['student_id']);
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Additional student fields
    $class = trim($_POST['class'] ?? '');
    $section = trim($_POST['section'] ?? '');
    $blood_group = $_POST['blood_group'] ?? '';
    $emergency_contact = trim($_POST['emergency_contact'] ?? '');
    $date_of_birth = $_POST['date_of_birth'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $address = trim($_POST['address'] ?? '');
    
    // Validation
    $errors = [];
    
    // Check if student ID already exists in users table
    $check_student = $conn->query("SELECT id FROM users WHERE student_id = '$student_id'");
    if ($check_student && $check_student->num_rows > 0) {
        $errors[] = "Student ID already exists! Please use a different ID.";
    }
    
    // Check if student ID already exists in students table (double check)
    $check_student2 = $conn->query("SELECT id FROM students WHERE student_id = '$student_id'");
    if ($check_student2 && $check_student2->num_rows > 0) {
        $errors[] = "Student ID already exists! Please use a different ID.";
    }
    
    // Check if email already exists
    $check_email = $conn->query("SELECT id FROM users WHERE email = '$email'");
    if ($check_email && $check_email->num_rows > 0) {
        $errors[] = "Email already exists! Please use a different email.";
    }
    
    // Validate password match
    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match!";
    }
    
    // Validate password length
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters long!";
    }
    
    // Validate email format
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format!";
    }
    
    // Validate student ID format (alphanumeric)
    if (!preg_match('/^[a-zA-Z0-9]+$/', $student_id)) {
        $errors[] = "Student ID must contain only letters and numbers";
    }
    
    // Validate phone number
    if (!preg_match('/^[0-9+\-\s]+$/', $emergency_contact)) {
        $errors[] = "Please enter a valid phone number";
    }
    
    // Validate required fields
    if (empty($class)) {
        $errors[] = "Class is required";
    }
    
    if (empty($section)) {
        $errors[] = "Section is required";
    }
    
    if (empty($date_of_birth)) {
        $errors[] = "Date of birth is required";
    }
    
    if (empty($gender)) {
        $errors[] = "Gender is required";
    }
    
    // If no errors, proceed with registration
    if (empty($errors)) {
        // Start transaction
        $conn->begin_transaction();
        
        try {
            // Hash the password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert into users table first
            $insert_user = "INSERT INTO users (student_id, username, email, password, role, created_at) 
                           VALUES (?, ?, ?, ?, 'student', NOW())";
            
            $stmt = $conn->prepare($insert_user);
            $stmt->bind_param("ssss", $student_id, $username, $email, $hashed_password);
            
            if (!$stmt->execute()) {
                throw new Exception("Error creating user account: " . $stmt->error);
            }
            
            $user_id = $stmt->insert_id;
            $stmt->close();
            
            // Insert into students table
            $insert_student = "INSERT INTO students (user_id, student_id, full_name, class, section, date_of_birth, gender, blood_group, emergency_contact, address) 
                              VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($insert_student);
            $stmt->bind_param(
                "isssssssss",
                $user_id,
                $student_id,
                $username,
                $class,
                $section,
                $date_of_birth,
                $gender,
                $blood_group,
                $emergency_contact,
                $address
            );
            
            if (!$stmt->execute()) {
                throw new Exception("Error saving student details: " . $stmt->error);
            }
            
            // Commit transaction
            $conn->commit();
            
            $success = "Registration successful! You can now login with your credentials.";
            
            // Clear POST data
            $_POST = array();
            
        } catch (Exception $e) {
            // Rollback transaction on error
            $conn->rollback();
            $errors[] = "Registration failed: " . $e->getMessage();
        }
    }
    
    // Set error message if any
    if (!empty($errors)) {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - School Clinic</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2rem;
            margin: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        .register-container {
            width: 100%;
            max-width: 700px;
            margin: 0 auto;
        }

        .card-3d {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 
                0 20px 40px rgba(0, 0, 0, 0.3),
                0 0 0 2px rgba(255, 255, 255, 0.1) inset,
                0 0 20px rgba(0, 0, 0, 0.2);
            transform: perspective(1000px) rotateX(0deg);
            transition: transform 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .card-3d:hover {
            transform: perspective(1000px) rotateX(2deg) translateY(-5px);
        }

        h2 {
            text-align: center;
            margin-bottom: 2rem;
            color: var(--primary-color);
            font-size: 2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }

        h2 i {
            font-size: 2rem;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .form-group {
            margin-bottom: 1.2rem;
            position: relative;
        }

        .form-group i {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--primary-color);
            font-size: 1rem;
            z-index: 1;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid rgba(0, 0, 0, 0.05);
            border-radius: 10px;
            font-size: 0.95rem;
            transition: all 0.3s ease;
            background: white;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(67, 97, 238, 0.1);
        }

        .form-control.error {
            border-color: #f44336;
        }

        select.form-control {
            appearance: none;
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 1rem center;
            background-size: 1em;
        }

        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            animation: slideIn 0.3s ease;
        }

        .alert-error {
            background: rgba(244, 67, 54, 0.1);
            color: #f44336;
            border-left: 5px solid #f44336;
        }

        .alert-success {
            background: rgba(76, 175, 80, 0.1);
            color: #4caf50;
            border-left: 5px solid #4caf50;
        }

        .btn-3d {
            width: 100%;
            padding: 14px;
            font-size: 1.1rem;
            margin-top: 1rem;
        }

        .login-link {
            text-align: center;
            margin-top: 1.5rem;
            color: #666;
        }

        .login-link a {
            color: var(--primary-color);
            text-decoration: none;
            font-weight: 600;
            transition: color 0.3s ease;
        }

        .login-link a:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        .password-strength {
            margin-top: 0.3rem;
            font-size: 0.8rem;
        }

        .strength-bar {
            height: 4px;
            background: #eee;
            border-radius: 2px;
            margin-top: 0.3rem;
            overflow: hidden;
        }

        .strength-fill {
            height: 100%;
            width: 0;
            transition: width 0.3s ease;
        }

        .strength-weak {
            background: #f44336;
        }

        .strength-medium {
            background: #ff9800;
        }

        .strength-strong {
            background: #4caf50;
        }

        .info-tooltip {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
            cursor: help;
            font-size: 0.9rem;
        }

        .info-tooltip:hover {
            color: var(--primary-color);
        }

        .required::after {
            content: '*';
            color: #f44336;
            margin-left: 3px;
        }

        .field-hint {
            font-size: 0.75rem;
            color: #666;
            margin-top: 0.2rem;
            margin-left: 45px;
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

        @media (max-width: 768px) {
            body {
                padding: 1rem;
            }
            
            .card-3d {
                padding: 1.5rem;
            }
            
            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="card-3d">
            <h2>
                <i class="fas fa-user-plus"></i> 
                Student Registration
            </h2>
            
            <?php if($error): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> 
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> 
                    <?php echo $success; ?>
                </div>
                <div style="text-align: center; margin-top: 1rem;">
                    <a href="login.php" class="btn-3d" style="width: auto; padding: 10px 30px;">
                        <i class="fas fa-sign-in-alt"></i> Proceed to Login
                    </a>
                </div>
            <?php else: ?>
            
            <form method="POST" action="" onsubmit="return validateForm()" id="registrationForm">
                <!-- Account Information Section -->
                <h3 style="margin-bottom: 1rem; color: var(--primary-color); font-size: 1.2rem;">
                    <i class="fas fa-lock"></i> Account Information
                </h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-id-card"></i>
                        <input type="text" class="form-control" name="student_id" id="student_id" placeholder="Student ID *" required 
                               value="<?php echo isset($_POST['student_id']) ? htmlspecialchars($_POST['student_id']) : ''; ?>"
                               onblur="checkStudentId()">
                        <span class="info-tooltip" title="Your school-issued ID number">
                            <i class="fas fa-question-circle"></i>
                        </span>
                        <div class="field-hint" id="student_id_hint"></div>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-user"></i>
                        <input type="text" class="form-control" name="username" id="username" placeholder="Full Name *" required
                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-envelope"></i>
                        <input type="email" class="form-control" name="email" id="email" placeholder="Email Address *" required
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                               onblur="checkEmail()">
                        <div class="field-hint" id="email_hint"></div>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-phone"></i>
                        <input type="text" class="form-control" name="emergency_contact" id="emergency_contact" placeholder="Emergency Contact *" required
                               value="<?php echo isset($_POST['emergency_contact']) ? htmlspecialchars($_POST['emergency_contact']) : ''; ?>">
                        <span class="info-tooltip" title="Parent/Guardian contact number">
                            <i class="fas fa-question-circle"></i>
                        </span>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" name="password" id="password" placeholder="Password *" required>
                        <div class="password-strength">
                            <div class="strength-bar">
                                <div class="strength-fill" id="strengthFill"></div>
                            </div>
                            <span id="strengthText" style="font-size: 0.75rem;"></span>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-lock"></i>
                        <input type="password" class="form-control" name="confirm_password" id="confirm_password" placeholder="Confirm Password *" required>
                        <span id="passwordMatch" style="font-size: 0.75rem; position: absolute; bottom: -18px; left: 45px;"></span>
                    </div>
                </div>

                <!-- Personal Information Section -->
                <h3 style="margin: 1.5rem 0 1rem; color: var(--primary-color); font-size: 1.2rem;">
                    <i class="fas fa-user-circle"></i> Personal Information
                </h3>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-graduation-cap"></i>
                        <input type="text" class="form-control" name="class" id="class" placeholder="Class (e.g., BSIT 2) *" required
                               value="<?php echo isset($_POST['class']) ? htmlspecialchars($_POST['class']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-layer-group"></i>
                        <input type="text" class="form-control" name="section" id="section" placeholder="Section (e.g., A) *" required
                               value="<?php echo isset($_POST['section']) ? htmlspecialchars($_POST['section']) : ''; ?>">
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-calendar"></i>
                        <input type="date" class="form-control" name="date_of_birth" id="date_of_birth" required
                               value="<?php echo isset($_POST['date_of_birth']) ? htmlspecialchars($_POST['date_of_birth']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-venus-mars"></i>
                        <select class="form-control" name="gender" id="gender" required>
                            <option value="">Select Gender *</option>
                            <option value="Male" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Male') ? 'selected' : ''; ?>>Male</option>
                            <option value="Female" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Female') ? 'selected' : ''; ?>>Female</option>
                            <option value="Other" <?php echo (isset($_POST['gender']) && $_POST['gender'] == 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <i class="fas fa-tint"></i>
                        <select class="form-control" name="blood_group" id="blood_group">
                            <option value="">Select Blood Group (Optional)</option>
                            <option value="A+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'A+') ? 'selected' : ''; ?>>A+</option>
                            <option value="A-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'A-') ? 'selected' : ''; ?>>A-</option>
                            <option value="B+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'B+') ? 'selected' : ''; ?>>B+</option>
                            <option value="B-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'B-') ? 'selected' : ''; ?>>B-</option>
                            <option value="O+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'O+') ? 'selected' : ''; ?>>O+</option>
                            <option value="O-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'O-') ? 'selected' : ''; ?>>O-</option>
                            <option value="AB+" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'AB+') ? 'selected' : ''; ?>>AB+</option>
                            <option value="AB-" <?php echo (isset($_POST['blood_group']) && $_POST['blood_group'] == 'AB-') ? 'selected' : ''; ?>>AB-</option>
                        </select>
                        <span class="info-tooltip" title="For medical purposes">
                            <i class="fas fa-question-circle"></i>
                        </span>
                    </div>
                    
                    <div class="form-group">
                        <i class="fas fa-map-marker-alt"></i>
                        <input type="text" class="form-control" name="address" id="address" placeholder="Home Address"
                               value="<?php echo isset($_POST['address']) ? htmlspecialchars($_POST['address']) : ''; ?>">
                    </div>
                </div>
                
                <div style="margin: 1rem 0; font-size: 0.85rem; color: #666;">
                    <i class="fas fa-info-circle"></i> 
                    Fields marked with * are required
                </div>
                
                <button type="submit" name="register" class="btn-3d" id="submitBtn">
                    <i class="fas fa-user-plus"></i> Register
                </button>
                
                <div class="login-link">
                    Already have an account? 
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                </div>
            </form>
            <?php endif; ?>
        </div>
    </div>

    <script>
    // Password strength checker
    const password = document.getElementById('password');
    const strengthFill = document.getElementById('strengthFill');
    const strengthText = document.getElementById('strengthText');
    
    if (password) {
        password.addEventListener('input', function() {
            const val = this.value;
            let strength = 0;
            
            if (val.length >= 8) strength += 25;
            if (val.match(/[a-z]+/)) strength += 25;
            if (val.match(/[A-Z]+/)) strength += 25;
            if (val.match(/[0-9]+/)) strength += 25;
            if (val.match(/[$@#&!]+/)) strength += 25;
            
            strength = Math.min(100, strength);
            strengthFill.style.width = strength + '%';
            
            if (strength < 25) {
                strengthFill.className = 'strength-fill strength-weak';
                strengthText.textContent = 'Weak';
                strengthText.style.color = '#f44336';
            } else if (strength < 50) {
                strengthFill.className = 'strength-fill strength-medium';
                strengthText.textContent = 'Medium';
                strengthText.style.color = '#ff9800';
            } else if (strength < 75) {
                strengthFill.className = 'strength-fill strength-strong';
                strengthText.textContent = 'Good';
                strengthText.style.color = '#4caf50';
            } else {
                strengthFill.className = 'strength-fill strength-strong';
                strengthText.textContent = 'Strong';
                strengthText.style.color = '#4caf50';
            }
        });
    }

    // Password match checker
    const confirmPassword = document.getElementById('confirm_password');
    const passwordMatch = document.getElementById('passwordMatch');
    
    function checkPasswordMatch() {
        if (password && confirmPassword) {
            if (password.value && confirmPassword.value) {
                if (password.value === confirmPassword.value) {
                    passwordMatch.innerHTML = '<i class="fas fa-check-circle" style="color: #4caf50;"></i> Passwords match';
                    passwordMatch.style.color = '#4caf50';
                } else {
                    passwordMatch.innerHTML = '<i class="fas fa-times-circle" style="color: #f44336;"></i> Passwords do not match';
                    passwordMatch.style.color = '#f44336';
                }
            } else {
                passwordMatch.innerHTML = '';
            }
        }
    }
    
    if (password && confirmPassword) {
        password.addEventListener('keyup', checkPasswordMatch);
        confirmPassword.addEventListener('keyup', checkPasswordMatch);
    }

    // Check if student ID exists (AJAX)
    function checkStudentId() {
        const studentId = document.getElementById('student_id').value;
        const hint = document.getElementById('student_id_hint');
        
        if (studentId.length > 0) {
            // You can implement AJAX check here if needed
            // For now, just validate format
            if (!/^[a-zA-Z0-9]+$/.test(studentId)) {
                hint.innerHTML = '<i class="fas fa-times-circle" style="color: #f44336;"></i> Only letters and numbers allowed';
                hint.style.color = '#f44336';
            } else {
                hint.innerHTML = '<i class="fas fa-check-circle" style="color: #4caf50;"></i> Valid format';
                hint.style.color = '#4caf50';
            }
        } else {
            hint.innerHTML = '';
        }
    }

    // Check if email exists (AJAX)
    function checkEmail() {
        const email = document.getElementById('email').value;
        const hint = document.getElementById('email_hint');
        
        if (email.length > 0) {
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
                hint.innerHTML = '<i class="fas fa-times-circle" style="color: #f44336;"></i> Invalid email format';
                hint.style.color = '#f44336';
            } else {
                hint.innerHTML = '<i class="fas fa-check-circle" style="color: #4caf50;"></i> Valid email format';
                hint.style.color = '#4caf50';
            }
        } else {
            hint.innerHTML = '';
        }
    }

    // Form validation
    function validateForm() {
        const studentId = document.getElementById('student_id').value;
        const phone = document.getElementById('emergency_contact').value;
        const email = document.getElementById('email').value;
        const password = document.getElementById('password').value;
        const confirm = document.getElementById('confirm_password').value;
        const className = document.getElementById('class').value;
        const section = document.getElementById('section').value;
        const dob = document.getElementById('date_of_birth').value;
        const gender = document.getElementById('gender').value;
        
        let errors = [];
        
        // Validate student ID (alphanumeric)
        if (!/^[a-zA-Z0-9]+$/.test(studentId)) {
            errors.push('Student ID must contain only letters and numbers');
        }
        
        // Validate phone number
        if (!/^[0-9+\-\s]+$/.test(phone)) {
            errors.push('Please enter a valid phone number');
        }
        
        // Validate email
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
            errors.push('Please enter a valid email address');
        }
        
        // Check password match
        if (password !== confirm) {
            errors.push('Passwords do not match!');
        }
        
        // Check password length
        if (password.length < 6) {
            errors.push('Password must be at least 6 characters long');
        }
        
        // Check required fields
        if (!className.trim()) {
            errors.push('Class is required');
        }
        
        if (!section.trim()) {
            errors.push('Section is required');
        }
        
        if (!dob) {
            errors.push('Date of birth is required');
        }
        
        if (!gender) {
            errors.push('Gender is required');
        }
        
        if (errors.length > 0) {
            alert('Please fix the following errors:\n\n• ' + errors.join('\n• '));
            return false;
        }
        
        // Disable submit button to prevent double submission
        document.getElementById('submitBtn').disabled = true;
        document.getElementById('submitBtn').innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
        
        return true;
    }

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        document.querySelectorAll('.alert').forEach(function(alert) {
            if (alert) {
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.style.display = 'none';
                }, 300);
            }
        });
    }, 5000);
    </script>
</body>
</html>