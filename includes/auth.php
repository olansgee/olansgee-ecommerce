<?php
require_once 'database.php';
require_once 'functions.php';

class Auth {
    private $conn;
    private $functions;

    public function __construct() {
        $database = new database();
        $this->conn = $database->getConnection();
        $this->functions = new Functions($this->conn);
    }

    // Generate random string for activation code
    private function generateRandomString($length = 32) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    // User registration
    public function register($name, $email, $password, $phone, $address, $role = 3) {
        // Check if user already exists
        $query = "SELECT id FROM users WHERE email = :email";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if($stmt->rowCount() > 0) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        // Hash password
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $activation_code = $this->generateRandomString(32);
        $status = ($role == 3) ? 0 : 1; // Users need activation, cashiers are active by admin

        $query = "INSERT INTO users (name, email, password, phone, address, role, activation_code, status, created_at) 
                  VALUES (:name, :email, :password, :phone, :address, :role, :activation_code, :status, NOW())";

        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':phone', $phone);
        $stmt->bindParam(':address', $address);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':activation_code', $activation_code);
        $stmt->bindParam(':status', $status);

        if($stmt->execute()) {
            if($role == 3) {
                // Send activation email
                $this->sendActivationEmail($email, $name, $activation_code);
            }
            return ['success' => true, 'message' => 'Registration successful. ' . 
                    (($role == 3) ? 'Please check your email to activate your account.' : 'Your account is pending admin approval.')];
        }

        return ['success' => false, 'message' => 'Registration failed'];
    }

    // Send activation email
    private function sendActivationEmail($email, $name, $activation_code) {
        try {
            // Try using PHPMailer if available
            if (file_exists('includes/phpmailer.php')) {
                require_once 'phpmailer.php';
                $mailer = new EmailService();
                $emailSent = $mailer->sendActivationEmail($email, $name, $activation_code);
                
                if ($emailSent) {
                    return true;
                }
            }
            
            // Fallback to basic email
            $activation_link = SITE_URL . "/activate.php?code=" . $activation_code . "&email=" . urlencode($email);
            $subject = "Activate Your Account";
            $message = "Hello " . $name . ",\n\n";
            $message .= "Please click the following link to activate your account:\n";
            $message .= $activation_link . "\n\n";
            $message .= "Thank you!";
            
            $headers = "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
            $headers .= "Reply-To: " . FROM_EMAIL . "\r\n";
            
            return mail($email, $subject, $message, $headers);
            
        } catch (Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            return false;
        }
    }

    // User login
    public function login($email, $password) {
        $query = "SELECT * FROM users WHERE email = :email AND (status = 1 OR role != 3)";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->execute();

        if($stmt->rowCount() == 1) {
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Check if user account is active (or if it's a cashier/admin who doesn't need activation)
            $needs_activation = ($user['role'] == 3 && $user['status'] == 0);
            
            if($needs_activation) {
                return ['success' => false, 'message' => 'Please activate your account before logging in.'];
            }
            
            if(password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];
                
                return ['success' => true, 'role' => $user['role']];
            }
        }
        
        return ['success' => false, 'message' => 'Invalid email or password'];
    }

    // Activate user account
    public function activateAccount($email, $code) {
        $query = "UPDATE users SET status = 1, activation_code = NULL 
                  WHERE email = :email AND activation_code = :code AND status = 0";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':code', $code);
        
        if($stmt->execute() && $stmt->rowCount() > 0) {
            return true;
        }
        return false;
    }

    // Check if user is logged in
    public function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    // Check user role
    public function checkRole($required_role) {
        if(!$this->isLoggedIn()) return false;
        return $_SESSION['user_role'] == $required_role;
    }

    // Redirect based on role
    public function redirectBasedOnRole() {
        if($this->isLoggedIn()) {
            switch($_SESSION['user_role']) {
                case 1: // Admin
                    header('Location: admin/dashboard.php');
                    break;
                case 2: // Cashier
                    header('Location: cashier/dashboard.php');
                    break;
                case 3: // User
                    header('Location: user/dashboard.php');
                    break;
                case 4: // Service Provider
                    header('Location: service/dashboard.php');
                    break;
                default:
                    header('Location: index.php');
                    break;
            }
            exit;
        }
    }

    // Get current user info
    public function getCurrentUser() {
        if(!$this->isLoggedIn()) return null;
        
        $query = "SELECT * FROM users WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $_SESSION['user_id']);
        $stmt->execute();
        
        if($stmt->rowCount() == 1) {
            return $stmt->fetch(PDO::FETCH_ASSOC);
        }
        
        return null;
    }

    // Logout
    public function logout() {
        session_destroy();
        header('Location: login.php');
        exit;
    }
}
?>