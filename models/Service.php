<?php
class Service {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function getServicesByProvider($provider_id) {
        $stmt = $this->pdo->prepare("SELECT * FROM services WHERE provider_id = ? ORDER BY created_at DESC");
        $stmt->execute([$provider_id]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public function getServiceById($service_id, $provider_id = null) {
        if ($provider_id) {
            $stmt = $this->pdo->prepare("SELECT * FROM services WHERE id = ? AND provider_id = ?");
            $stmt->execute([$service_id, $provider_id]);
        } else {
            $stmt = $this->pdo->prepare("SELECT * FROM services WHERE id = ?");
            $stmt->execute([$service_id]);
        }
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public function createService($data) {
        $stmt = $this->pdo->prepare("INSERT INTO services 
                                   (provider_id, title, description, price, category, status, created_at) 
                                   VALUES (?, ?, ?, ?, ?, 'active', NOW())");
        return $stmt->execute([
            $data['provider_id'],
            $data['title'],
            $data['description'],
            $data['price'],
            $data['category']
        ]);
    }
    
    public function updateService($service_id, $provider_id, $data) {
        $stmt = $this->pdo->prepare("UPDATE services 
                                   SET title = ?, description = ?, price = ?, category = ?, 
                                       status = ?, updated_at = NOW() 
                                   WHERE id = ? AND provider_id = ?");
        return $stmt->execute([
            $data['title'],
            $data['description'],
            $data['price'],
            $data['category'],
            $data['status'],
            $service_id,
            $provider_id
        ]);
    }
    
    public function deleteService($service_id, $provider_id) {
        $stmt = $this->pdo->prepare("DELETE FROM services WHERE id = ? AND provider_id = ?");
        return $stmt->execute([$service_id, $provider_id]);
    }
    
    public function getServicesByCategory($category, $limit = 10) {
        $stmt = $this->pdo->prepare("SELECT s.*, sp.company_name 
                                   FROM services s 
                                   JOIN service_providers sp ON s.provider_id = sp.id 
                                   WHERE s.category = ? AND s.status = 'active' 
                                   ORDER BY s.created_at DESC 
                                   LIMIT ?");
        $stmt->bindValue(1, $category, PDO::PARAM_STR);
        $stmt->bindValue(2, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>