<?php
session_start();
require_once '../../config/database.php';

// Vérifier l'authentification admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

try {
    $db = new Database();
    $pdo = $db->getConnection();
    
    // Paramètres de filtrage
    $search = $_GET['search'] ?? '';
    $status = $_GET['status'] ?? '';
    $course_id = $_GET['course_id'] ?? '';
    $format = $_GET['export'] ?? 'csv';
    
    // Construction de la requête
    $where = [];
    $params = [];
    
    if ($search) {
        $where[] = "(u.username LIKE :search OR c.certificate_code LIKE :search2)";
        $params[':search'] = "%$search%";
        $params[':search2'] = "%$search%";
    }
    
    if ($status) {
        if ($status === 'expired') {
            $where[] = "c.status = 'valid' AND c.expires_at IS NOT NULL AND c.expires_at <= NOW()";
        } else {
            $where[] = "c.status = :status";
            $params[':status'] = $status;
        }
    }
    
    if ($course_id) {
        $where[] = "c.course_id = :course_id";
        $params[':course_id'] = $course_id;
    }
    
    $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
    
    // Récupérer les données
    $query = "SELECT 
                c.certificate_code,
                u.username,
                u.email,
                co.title as course_title,
                c.issued_at,
                c.expires_at,
                CASE 
                    WHEN c.status = 'revoked' THEN 'Révoqué'
                    WHEN c.expires_at IS NOT NULL AND c.expires_at <= NOW() THEN 'Expiré'
                    ELSE 'Valide'
                END as status,
                c.revoked_at,
                c.revoked_reason
              FROM certificates c 
              JOIN users u ON c.user_id = u.id 
              JOIN courses co ON c.course_id = co.id 
              $whereClause
              ORDER BY c.issued_at DESC";
    
    $stmt = $pdo->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    $certificates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if ($format === 'csv') {
        // Export CSV
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="certificats_' . date('Y-m-d') . '.csv"');
        
        // BOM pour Excel UTF-8
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        // En-têtes
        fputcsv($output, [
            'Code Certificat',
            'Utilisateur',
            'Email',
            'Cours',
            'Date Émission',
            'Date Expiration',
            'Statut',
            'Date Révocation',
            'Raison Révocation'
        ], ';');
        
        // Données
        foreach ($certificates as $cert) {
            fputcsv($output, [
                $cert['certificate_code'],
                $cert['username'],
                $cert['email'],
                $cert['course_title'],
                $cert['issued_at'],
                $cert['expires_at'] ?? 'N/A',
                $cert['status'],
                $cert['revoked_at'] ?? '',
                $cert['revoked_reason'] ?? ''
            ], ';');
        }
        
        fclose($output);
        
    } elseif ($format === 'json') {
        // Export JSON
        header('Content-Type: application/json; charset=UTF-8');
        header('Content-Disposition: attachment; filename="certificats_' . date('Y-m-d') . '.json"');
        
        echo json_encode($certificates, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
    } elseif ($format === 'pdf') {
        // Pour le PDF, on pourrait utiliser une librairie comme TCPDF ou FPDF
        // Pour l'instant, on retourne une erreur
        http_response_code(501);
        echo json_encode(['error' => 'Export PDF non encore implémenté']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur: ' . $e->getMessage()]);
}
?>
