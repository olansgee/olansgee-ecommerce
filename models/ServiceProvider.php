<?php
class ServiceProvider {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getProviderByUserId($user_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM service_providers WHERE user_id = ?");
            $stmt->execute([$user_id]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Table might not exist yet
            return false;
        }
    }
    
    public function getServicesCount($provider_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM services WHERE provider_id = ? AND status = 'active'");
            $stmt->execute([$provider_id]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    public function getPendingOrdersCount($provider_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM orders o 
                                       JOIN services s ON o.service_id = s.id 
                                       WHERE s.provider_id = ? AND o.status = 'pending'");
            $stmt->execute([$provider_id]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    public function getTotalRevenue($provider_id) {
        try {
            $stmt = $this->pdo->prepare("SELECT SUM(o.total_amount) FROM orders o 
                                       JOIN services s ON o.service_id = s.id 
                                       WHERE s.provider_id = ? AND o.status = 'completed'");
            $stmt->execute([$provider_id]);
            return $stmt->fetchColumn() ?: 0;
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    public function getRecentOrders($provider_id, $limit = 5) {
        try {
            $stmt = $this->pdo->prepare("SELECT o.*, s.title as service_name, u.first_name, u.last_name 
                                       FROM orders o 
                                       JOIN services s ON o.service_id = s.id 
                                       JOIN users u ON o.user_id = u.id 
                                       WHERE s.provider_id = ? 
                                       ORDER BY o.created_at DESC 
                                       LIMIT ?");
            $stmt->bindValue(1, $provider_id, PDO::PARAM_INT);
            $stmt->bindValue(2, $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    public function updateProviderProfile($provider_id, $data) {
        try {
            $stmt = $this->pdo->prepare("UPDATE service_providers 
                                       SET company_name = ?, description = ?, contact_email = ?, 
                                           phone_number = ?, address = ?, updated_at = NOW() 
                                       WHERE id = ?");
            return $stmt->execute([
                $data['company_name'],
                $data['description'],
                $data['contact_email'],
                $data['phone_number'],
                $data['address'],
                $provider_id
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }
    
    public function registerAsProvider($user_id, $data) {
        try {
            $stmt = $this->pdo->prepare("INSERT INTO service_providers 
                                       (user_id, company_name, description, contact_email, phone_number, address, created_at) 
                                       VALUES (?, ?, ?, ?, ?, ?, NOW())");
            return $stmt->execute([
                $user_id,
                $data['company_name'],
                $data['description'],
                $data['contact_email'],
                $data['phone_number'],
                $data['address']
            ]);
        } catch (PDOException $e) {
            return false;
        }
    }
}
?>