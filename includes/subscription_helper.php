<?php
/**
 * Helper pour la gestion des abonnements et accès premium
 */

class SubscriptionHelper {
    
    /**
     * Vérifier si l'utilisateur a un abonnement actif
     */
    public static function hasActiveSubscription($user_id, $conn) {
        try {
            $stmt = $conn->prepare("
                SELECT us.*, sp.slug 
                FROM user_subscriptions us
                JOIN subscription_plans sp ON us.plan_id = sp.id
                WHERE us.user_id = ? 
                AND us.status = 'active'
                AND us.current_period_end > NOW()
            ");
            $stmt->execute([$user_id]);
            $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($subscription) {
                // Stocker les infos en session pour éviter des requêtes répétées
                $_SESSION['user_subscription'] = $subscription['status'];
                $_SESSION['user_subscription_plan'] = $subscription['slug'];
                $_SESSION['user_subscription_end'] = $subscription['current_period_end'];
                return true;
            }
            
            // Pas d'abonnement actif, utilisateur en plan gratuit
            $_SESSION['user_subscription'] = 'free';
            $_SESSION['user_subscription_plan'] = 'free';
            return false;
            
        } catch (Exception $e) {
            error_log("Erreur lors de la vérification de l'abonnement : " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtenir le plan actuel de l'utilisateur
     */
    public static function getCurrentPlan($user_id, $conn) {
        try {
            $stmt = $conn->prepare("
                SELECT sp.* 
                FROM user_subscriptions us
                JOIN subscription_plans sp ON us.plan_id = sp.id
                WHERE us.user_id = ? 
                AND us.status = 'active'
                AND us.current_period_end > NOW()
            ");
            $stmt->execute([$user_id]);
            $plan = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($plan) {
                return $plan;
            }
            
            // Retourner le plan gratuit par défaut
            $stmt = $conn->prepare("SELECT * FROM subscription_plans WHERE slug = 'free'");
            $stmt->execute();
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération du plan : " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Vérifier si une fonctionnalité est accessible avec le plan actuel
     */
    public static function hasFeatureAccess($feature, $user_id, $conn) {
        $plan = self::getCurrentPlan($user_id, $conn);
        
        if (!$plan) {
            return false;
        }
        
        // Définir les accès par plan
        $feature_access = [
            'free' => [
                'basic_courses' => true,
                'basic_exams' => true,
                'basic_revision' => true,
                'certificates_view' => true,
                'max_courses' => 5,
                'max_exams_per_month' => 3,
                'max_revision_cards' => 20
            ],
            'basic' => [
                'basic_courses' => true,
                'premium_courses' => true,
                'basic_exams' => true,
                'premium_exams' => true,
                'basic_revision' => true,
                'advanced_revision' => true,
                'certificates_view' => true,
                'certificates_download' => true,
                'max_courses' => 20,
                'max_exams_per_month' => 10,
                'max_revision_cards' => 100,
                'priority_support' => true
            ],
            'premium' => [
                'basic_courses' => true,
                'premium_courses' => true,
                'expert_courses' => true,
                'basic_exams' => true,
                'premium_exams' => true,
                'advanced_exams' => true,
                'basic_revision' => true,
                'advanced_revision' => true,
                'ai_revision' => true,
                'certificates_view' => true,
                'certificates_download' => true,
                'certificates_custom' => true,
                'max_courses' => 'unlimited',
                'max_exams_per_month' => 'unlimited',
                'max_revision_cards' => 'unlimited',
                'priority_support' => true,
                'ai_tutoring' => true,
                'offline_access' => true
            ],
            'enterprise' => [
                'all_features' => true,
                'team_management' => true,
                'custom_branding' => true,
                'api_access' => true,
                'dedicated_support' => true,
                'sla_guarantee' => true
            ]
        ];
        
        $plan_slug = $plan['slug'] ?? 'free';
        
        // Pour le plan enterprise, tout est autorisé
        if ($plan_slug === 'enterprise' || (isset($feature_access[$plan_slug]['all_features']) && $feature_access[$plan_slug]['all_features'])) {
            return true;
        }
        
        // Vérifier l'accès à la fonctionnalité spécifique
        return isset($feature_access[$plan_slug][$feature]) && $feature_access[$plan_slug][$feature];
    }
    
    /**
     * Obtenir les limites du plan actuel
     */
    public static function getPlanLimits($user_id, $conn) {
        $plan = self::getCurrentPlan($user_id, $conn);
        
        if (!$plan) {
            return [
                'max_courses' => 5,
                'max_exams_per_month' => 3,
                'max_revision_cards' => 20
            ];
        }
        
        $limits = [
            'free' => [
                'max_courses' => 5,
                'max_exams_per_month' => 3,
                'max_revision_cards' => 20,
                'max_storage_mb' => 100
            ],
            'basic' => [
                'max_courses' => 20,
                'max_exams_per_month' => 10,
                'max_revision_cards' => 100,
                'max_storage_mb' => 500
            ],
            'premium' => [
                'max_courses' => -1, // Illimité
                'max_exams_per_month' => -1,
                'max_revision_cards' => -1,
                'max_storage_mb' => 5000
            ],
            'enterprise' => [
                'max_courses' => -1,
                'max_exams_per_month' => -1,
                'max_revision_cards' => -1,
                'max_storage_mb' => -1
            ]
        ];
        
        return $limits[$plan['slug']] ?? $limits['free'];
    }
    
    /**
     * Vérifier si l'utilisateur a atteint une limite
     */
    public static function hasReachedLimit($limit_type, $current_count, $user_id, $conn) {
        $limits = self::getPlanLimits($user_id, $conn);
        
        if (!isset($limits[$limit_type])) {
            return false;
        }
        
        $limit = $limits[$limit_type];
        
        // -1 signifie illimité
        if ($limit === -1) {
            return false;
        }
        
        return $current_count >= $limit;
    }
    
    /**
     * Obtenir le nombre de jours restants dans l'abonnement
     */
    public static function getDaysRemaining($user_id, $conn) {
        if (!self::hasActiveSubscription($user_id, $conn)) {
            return 0;
        }
        
        if (isset($_SESSION['user_subscription_end'])) {
            $end_date = new DateTime($_SESSION['user_subscription_end']);
            $now = new DateTime();
            $interval = $now->diff($end_date);
            
            if ($end_date > $now) {
                return $interval->days;
            }
        }
        
        return 0;
    }
    
    /**
     * Afficher un message pour inciter à l'upgrade
     */
    public static function showUpgradePrompt($feature_name = '', $custom_message = '') {
        $message = $custom_message ?: "Cette fonctionnalité nécessite un abonnement premium.";
        
        return '
        <div class="bg-gradient-to-r from-indigo-50 to-purple-50 border border-indigo-200 rounded-lg p-6 text-center">
            <i class="fas fa-crown text-4xl text-indigo-600 mb-3"></i>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">' . ($feature_name ? htmlspecialchars($feature_name) . ' - ' : '') . 'Fonctionnalité Premium</h3>
            <p class="text-gray-600 mb-4">' . htmlspecialchars($message) . '</p>
            <a href="' . BASE_URL . '/pricing.php" class="inline-flex items-center px-6 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-lg font-medium hover:from-indigo-700 hover:to-purple-700 transition">
                <i class="fas fa-rocket mr-2"></i>
                Voir les plans premium
            </a>
        </div>';
    }
    
    /**
     * Récupérer l'utilisation actuelle d'une fonctionnalité
     */
    public static function getUsage($user_id, $feature, $conn) {
        switch ($feature) {
            case 'courses':
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM user_progress WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                return $result['count'] ?? 0;
                
            case 'exams':
                $stmt = $conn->prepare("SELECT COUNT(DISTINCT exam_id) as count FROM exam_sessions WHERE user_id = ? AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
                $stmt->execute([$user_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                return $result['count'] ?? 0;
                
            case 'revision_cards':
                $stmt = $conn->prepare("SELECT COUNT(*) as count FROM revision_cards WHERE user_id = ?");
                $stmt->execute([$user_id]);
                $result = $stmt->fetch(PDO::FETCH_ASSOC);
                return $result['count'] ?? 0;
                
            default:
                return 0;
        }
    }
    
    /**
     * Afficher un badge de plan
     */
    public static function getPlanBadge($plan_slug) {
        $badges = [
            'free' => '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600">
                        <i class="fas fa-gift mr-1"></i>Gratuit
                      </span>',
            'basic' => '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-blue-100 text-blue-600">
                        <i class="fas fa-user mr-1"></i>Basic
                      </span>',
            'premium' => '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gradient-to-r from-indigo-100 to-purple-100 text-indigo-600">
                          <i class="fas fa-star mr-1"></i>Premium
                        </span>',
            'enterprise' => '<span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-gradient-to-r from-purple-100 to-pink-100 text-purple-600">
                             <i class="fas fa-building mr-1"></i>Enterprise
                           </span>'
        ];
        
        return $badges[$plan_slug] ?? $badges['free'];
    }
    
    /**
     * Vérifier et mettre à jour le statut de l'abonnement
     */
    public static function checkAndUpdateSubscriptionStatus($user_id, $conn) {
        try {
            // Vérifier les abonnements expirés
            $stmt = $conn->prepare("
                UPDATE user_subscriptions 
                SET status = 'expired' 
                WHERE user_id = ? 
                AND status = 'active' 
                AND current_period_end < NOW()
            ");
            $stmt->execute([$user_id]);
            
            // Rafraîchir les informations en session
            self::hasActiveSubscription($user_id, $conn);
            
        } catch (Exception $e) {
            error_log("Erreur lors de la mise à jour du statut de l'abonnement : " . $e->getMessage());
        }
    }
}
?>
