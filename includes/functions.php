<?php
require_once 'config.php';
// Add PHPMailer autoload if using Composer
if (file_exists('../vendor/autoload.php')) {
    require_once '../vendor/autoload.php';
}

class Functions {
    private $conn;
    private $table_users = 'users';
    private $table_products = 'products';
    private $table_services = 'services';
    private $table_orders = 'orders';
    private $table_order_items = 'order_items';
    private $table_service_requests = 'service_requests';

    public function __construct($db) {
        $this->conn = $db;
    }

  
    // Format currency
    public function formatCurrency($amount) {
        return CURRENCY . number_format($amount, 2);
    }

    // Upload file with validation
    public function uploadFile($file, $type = 'product') {
        $target_dir = '';
        $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
        $max_size = 5 * 1024 * 1024; // 5MB

        switch($type) {
            case 'product':
                $target_dir = UPLOAD_PRODUCT;
                break;
            case 'service':
                $target_dir = UPLOAD_SERVICE;
                break;
            case 'profile':
                $target_dir = UPLOAD_PROFILE;
                break;
            default:
                return ['success' => false, 'message' => 'Invalid file type'];
        }

        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_name = time() . '_' . basename($file['name']);
        $target_file = $target_dir . $file_name;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

        // Check if image file is actual image
        $check = getimagesize($file['tmp_name']);
        if($check === false) {
            return ['success' => false, 'message' => 'File is not an image'];
        }

        // Check file size
        if ($file['size'] > $max_size) {
            return ['success' => false, 'message' => 'File is too large'];
        }

        // Allow certain file formats
        if(!in_array($imageFileType, $allowed_types)) {
            return ['success' => false, 'message' => 'Only JPG, JPEG, PNG & GIF files are allowed'];
        }

        // Upload file
        if (move_uploaded_file($file['tmp_name'], $target_file)) {
            return ['success' => true, 'file_name' => $file_name];
        } else {
            return ['success' => false, 'message' => 'Error uploading file'];
        }
    }

    // Generate random string
    public function generateRandomString($length = 10) {
        $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $charactersLength = strlen($characters);
        $randomString = '';
        for ($i = 0; $i < $length; $i++) {
            $randomString .= $characters[rand(0, $charactersLength - 1)];
        }
        return $randomString;
    }

    // // Send email
    // public function sendEmail($to, $subject, $message) {
    //     $headers = "From: " . FROM_EMAIL . "\r\n";
    //     $headers .= "Reply-To: " . FROM_EMAIL . "\r\n";
    //     $headers .= "MIME-Version: 1.0\r\n";
    //     $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    //     return mail($to, $subject, $message, $headers);
    // }

    // Get user role name
    public function getUserRole($role_id) {
        switch($role_id) {
            case 1: return 'Admin';
            case 2: return 'Cashier';
            case 3: return 'User';
            case 4: return 'Service Provider';
            default: return 'Unknown';
        }
    }

      // Send email using PHPMailer
      public function sendEmail($to, $toName, $subject, $message, $isHTML = true) {
        if (!USE_PHPMailer) {
            // Fallback to basic mail() function
            $headers = "From: " . FROM_NAME . " <" . FROM_EMAIL . ">\r\n";
            $headers .= "Reply-To: " . FROM_EMAIL . "\r\n";
            $headers .= "MIME-Version: 1.0\r\n";
            $headers .= "Content-Type: " . ($isHTML ? "text/html" : "text/plain") . "; charset=UTF-8\r\n";
            
            return mail($to, $subject, $message, $headers);
        }
        
        try {
            $mailer = new EmailService();
            return $mailer->sendActivationEmail($to, $toName, $subject, $message, $isHTML);
        } catch (Exception $e) {
            error_log("Email sending error: " . $e->getMessage());
            return false;
        }
    }

    // Send activation email
    public function sendActivationEmail($email, $name, $activationCode) {
        $mailer = new EmailService();
        return $mailer->sendActivationEmail($email, $name, $activationCode);
    }
}
?>