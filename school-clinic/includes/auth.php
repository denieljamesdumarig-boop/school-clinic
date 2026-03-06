<?php
require_once 'config.php';

class Auth {
    private $conn;
    
    public function __construct($db) {
        $this->conn = $db;
    }
    
    public function login($email, $password) {
        $email = mysqli_real_escape_string($this->conn, $email);
        
        $query = "SELECT * FROM users WHERE email = '$email'";
        $result = $this->conn->query($query);
        
        if ($result->num_rows == 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['student_id'] = $user['student_id'];
                $_SESSION['login_time'] = time();
                
                // Update last login time (you'd need to add this column to users table)
                // $this->conn->query("UPDATE users SET last_login = NOW() WHERE id = {$user['id']}");
                
                return true;
            }
        }
        return false;
    }
    
    public function register($student_id, $username, $email, $password, $role = 'student') {
        // Validate email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }
        
        // Check if email already exists
        $check_email = $this->conn->query("SELECT id FROM users WHERE email = '$email'");
        if ($check_email->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already exists'];
        }
        
        // Check if student ID already exists
        $check_student = $this->conn->query("SELECT id FROM users WHERE student_id = '$student_id'");
        if ($check_student->num_rows > 0) {
            return ['success' => false, 'message' => 'Student ID already exists'];
        }
        
        // Validate password strength
        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $student_id = mysqli_real_escape_string($this->conn, $student_id);
        $username = mysqli_real_escape_string($this->conn, $username);
        $email = mysqli_real_escape_string($this->conn, $email);
        $role = mysqli_real_escape_string($this->conn, $role);
        
        $query = "INSERT INTO users (student_id, username, email, password, role, created_at) 
                  VALUES ('$student_id', '$username', '$email', '$hashed_password', '$role', NOW())";
        
        if ($this->conn->query($query)) {
            $user_id = $this->conn->insert_id;
            
            // If student, create student profile
            if ($role == 'student') {
                $this->conn->query("INSERT INTO students (user_id, student_id, full_name) VALUES ($user_id, '$student_id', '$username')");
            }
            
            return ['success' => true, 'message' => 'Registration successful'];
        } else {
            return ['success' => false, 'message' => 'Registration failed: ' . $this->conn->error];
        }
    }
    
    public function isLoggedIn() {
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        
        // Check session timeout (30 minutes)
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time'] > 1800)) {
            $this->logout();
            return false;
        }
        
        return true;
    }
    
    public function logout() {
        $_SESSION = array();
        
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        
        session_destroy();
        return true;
    }
    
    public function redirect($url) {
        header("Location: $url");
        exit();
    }
    
    public function requireLogin() {
        if (!$this->isLoggedIn()) {
            $this->redirect('../login.php');
        }
    }
    
    public function requireRole($role) {
        $this->requireLogin();
        if ($_SESSION['role'] != $role) {
            $this->redirect('../index.php');
        }
    }
    
    public function getUserData($user_id = null) {
        if (!$user_id) {
            $user_id = $_SESSION['user_id'];
        }
        
        $query = "SELECT * FROM users WHERE id = $user_id";
        $result = $this->conn->query($query);
        
        if ($result->num_rows == 1) {
            return $result->fetch_assoc();
        }
        
        return null;
    }
    
    public function changePassword($user_id, $old_password, $new_password) {
        // Verify old password
        $query = "SELECT password FROM users WHERE id = $user_id";
        $result = $this->conn->query($query);
        $user = $result->fetch_assoc();
        
        if (!password_verify($old_password, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }
        
        // Validate new password
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'New password must be at least 6 characters'];
        }
        
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $update = $this->conn->query("UPDATE users SET password = '$hashed_password' WHERE id = $user_id");
        
        if ($update) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        } else {
            return ['success' => false, 'message' => 'Error changing password'];
        }
    }
}
?>