<?php
// API de validation des codes promo
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';

// Headers pour l'API
header('Content-Type: application/json');

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non authentifié']);
    exit;
}

// Récupérer les données POST
$input = json_decode(file_get_contents('php://input'), true);

// Valider les données requises
if (!isset($input['coupon_code']) || !isset($input['plan_id']) || 
    !isset($input['billing_type']) || !isset($input['original_price'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit;
}

$user_id = $_SESSION['user_id'];
$coupon_code = trim($input['coupon_code']);
$plan_id = intval($input['plan_id']);
$billing_type = $input['billing_type'];
$original_price = floatval($input['original_price']);

try {
    $db = Database::getInstance();
    
    // Rechercher le coupon
    $stmt = $db->query("
        SELECT * FROM discount_coupons 
        WHERE code = ? 
        AND is_active = 1 
        AND (valid_from IS NULL OR valid_from <= NOW())
        AND (valid_until IS NULL OR valid_until >= NOW())
        AND (max_uses IS NULL OR used_count < max_uses)
    ", [$coupon_code]);
    $coupon = $stmt->fetch();
    
    if (!$coupon) {
        echo json_encode([
            'success' => false,
            'message' => 'Code promo invalide ou expiré'
        ]);
        exit;
    }
    
    // Vérifier si l'utilisateur a déjà utilisé ce coupon
    $stmt = $db->query("
        SELECT COUNT(*) as count 
        FROM coupon_usage 
        WHERE coupon_id = ? AND user_id = ?
    ", [$coupon['id'], $user_id]);
    $usage = $stmt->fetch();
    
    if ($usage['count'] > 0) {
        echo json_encode([
            'success' => false,
            'message' => 'Vous avez déjà utilisé ce code promo'
        ]);
        exit;
    }
    
    // Vérifier si le coupon est applicable au plan sélectionné
    if ($coupon['applicable_plans']) {
        $applicable_plans = json_decode($coupon['applicable_plans'], true);
        if (!in_array($plan_id, $applicable_plans)) {
            echo json_encode([
                'success' => false,
                'message' => 'Ce code promo n\'est pas valable pour ce plan'
            ]);
            exit;
        }
    }
    
    // Vérifier le montant minimum
    if ($coupon['min_amount'] && $original_price < $coupon['min_amount']) {
        echo json_encode([
            'success' => false,
            'message' => 'Le montant minimum pour ce code promo est de ' . 
                        number_format($coupon['min_amount'], 2, ',', ' ') . '€'
        ]);
        exit;
    }
    
    // Calculer la réduction
    if ($coupon['type'] === 'percentage') {
        $discount = $original_price * ($coupon['value'] / 100);
        $discount_text = '-' . $coupon['value'] . '%';
    } else {
        $discount = min($coupon['value'], $original_price);
        $discount_text = '-' . number_format($discount, 2, ',', ' ') . '€';
    }
    
    $final_price = max(0, $original_price - $discount);
    
    // Retourner le succès
    echo json_encode([
        'success' => true,
        'message' => 'Code promo appliqué : ' . $discount_text,
        'coupon' => [
            'id' => $coupon['id'],
            'code' => $coupon['code'],
            'type' => $coupon['type'],
            'value' => $coupon['value']
        ],
        'discount' => $discount,
        'final_price' => $final_price
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la validation du code promo'
    ]);
}
?>
