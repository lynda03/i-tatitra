<?php
/**
 * Cache avancé pour les requêtes de base de données avec invalidation intelligente
 * Système de cache spécialisé pour I-Tatitra
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/CacheManager.php';

class DatabaseCache {
    private $cacheManager;
    private $db;
    private $defaultTTL;
    private $tableRelations;

    public function __construct($defaultTTL = 1800) {
        $this->cacheManager = new CacheManager(ROOT_PATH . '/cache/database', $defaultTTL);
        $this->db = Database::getInstance();
        $this->defaultTTL = $defaultTTL;
        $this->initializeTableRelations();
    }

    /**
     * Met en cache une requête SQL avec invalidation automatique par table
     */
    public function query($sql, $params = [], $ttl = null, $tags = []) {
        $key = 'query:' . hash('sha256', $sql . serialize($params));
        $ttl = $ttl ?? $this->defaultTTL;

        // Détecter automatiquement les tables impliquées
        $tables = $this->extractTablesFromQuery($sql);
        $allTags = array_merge($tags, array_map(function($table) {
            return 'table:' . $table;
        }, $tables));

        return $this->cacheManager->remember($key, function() use ($sql, $params) {
            $stmt = $this->db->query($sql, $params);
            return $stmt->fetchAll();
        }, $ttl, $allTags);
    }

    /**
     * Met en cache une requête avec un seul résultat
     */
    public function queryOne($sql, $params = [], $ttl = null, $tags = []) {
        $key = 'query_one:' . hash('sha256', $sql . serialize($params));
        $ttl = $ttl ?? $this->defaultTTL;

        $tables = $this->extractTablesFromQuery($sql);
        $allTags = array_merge($tags, array_map(function($table) {
            return 'table:' . $table;
        }, $tables));

        return $this->cacheManager->remember($key, function() use ($sql, $params) {
            $stmt = $this->db->query($sql, $params);
            return $stmt->fetch();
        }, $ttl, $allTags);
    }

    /**
     * Cache spécialisé pour les statistiques utilisateur
     */
    public function getUserStats($userId, $ttl = 300) {
        $key = "user_stats:$userId";

        return $this->cacheManager->remember($key, function() use ($userId) {
            $sql = "SELECT
                COUNT(DISTINCT pc.formation_id) as formations_inscrites,
                COUNT(DISTINCT CASE WHEN pc.progression = 100 THEN pc.lecon_id END) as lecons_completees,
                COUNT(DISTINCT l.id) as total_lecons,
                COALESCE(AVG(es.score), 0) as note_moyenne,
                COALESCE(SUM(pc.temps_passe), 0) as temps_total_minutes,
                ug.points,
                ug.niveau,
                COUNT(DISTINCT ub.badge_id) as badges_obtenus
            FROM users u
            LEFT JOIN progression_cours pc ON u.id = pc.user_id
            LEFT JOIN lecons l ON pc.lecon_id = l.id
            LEFT JOIN exam_sessions es ON u.id = es.user_id AND es.status = 'completed'
            LEFT JOIN user_gamification ug ON u.id = ug.user_id
            LEFT JOIN user_badges ub ON u.id = ub.user_id
            WHERE u.id = ?
            GROUP BY u.id, ug.points, ug.niveau";

            $stmt = $this->db->query($sql, [$userId]);
            return $stmt->fetch();
        }, $ttl, ['table:users', 'table:progression_cours', 'table:user_gamification']);
    }

    /**
     * Cache pour les formations avec statistiques
     */
    public function getFormationsWithStats($userId, $typePermis = 'B', $ttl = 600) {
        $key = "formations_stats:$userId:$typePermis";

        return $this->cacheManager->remember($key, function() use ($userId, $typePermis) {
            $sql = "SELECT
                f.*,
                COUNT(DISTINCT c.id) as total_chapitres,
                COUNT(DISTINCT l.id) as total_lecons,
                COUNT(DISTINCT CASE WHEN pc.progression = 100 THEN l.id END) as lecons_completees,
                COALESCE(AVG(pc.progression), 0) as progression_moyenne,
                COALESCE(SUM(pc.temps_passe), 0) as temps_total
            FROM formations f
            LEFT JOIN chapitres c ON f.id = c.formation_id AND c.actif = 1
            LEFT JOIN lecons l ON c.id = l.chapitre_id AND l.active = 1
            LEFT JOIN progression_cours pc ON l.id = pc.lecon_id AND pc.user_id = ?
            WHERE f.type_permis = ? AND f.active = 1
            GROUP BY f.id
            ORDER BY f.ordre, f.id";

            $stmt = $this->db->query($sql, [$userId, $typePermis]);
            return $stmt->fetchAll();
        }, $ttl, ['table:formations', 'table:chapitres', 'table:lecons', 'table:progression_cours']);
    }

    /**
     * Cache pour les cartes de révision dues
     */
    public function getDueRevisionCards($userId, $limit = 20, $ttl = 60) {
        $key = "revision_cards:$userId:$limit";

        return $this->cacheManager->remember($key, function() use ($userId, $limit) {
            $sql = "SELECT rc.*, l.titre as lesson_title, c.titre as chapter_title
                FROM revision_cards rc
                JOIN lecons l ON rc.lesson_id = l.id
                JOIN chapitres c ON l.chapitre_id = c.id
                WHERE rc.user_id = ?
                AND rc.next_review_date <= CURRENT_DATE
                ORDER BY rc.next_review_date ASC, rc.difficulty_level DESC
                LIMIT ?";

            $stmt = $this->db->query($sql, [$userId, $limit]);
            return $stmt->fetchAll();
        }, $ttl, ['table:revision_cards', 'table:lecons', 'table:chapitres']);
    }

    /**
     * Cache pour les statistiques d'examens
     */
    public function getExamStats($userId, $ttl = 300) {
        $key = "exam_stats:$userId";

        return $this->cacheManager->remember($key, function() use ($userId) {
            $sql = "SELECT
                COUNT(*) as examens_termines,
                AVG(score) as score_moyen,
                MAX(score) as meilleur_score,
                MIN(score) as pire_score,
                COUNT(CASE WHEN score >= 35 THEN 1 END) as examens_reussis,
                COUNT(CASE WHEN score < 35 THEN 1 END) as examens_echoues,
                ROUND((COUNT(CASE WHEN score >= 35 THEN 1 END) / COUNT(*)) * 100, 2) as taux_reussite,
                AVG(duree_minutes) as duree_moyenne,
                SUM(duree_minutes) as temps_total_examens
            FROM exam_sessions
            WHERE user_id = ? AND status = 'completed'";

            $stmt = $this->db->query($sql, [$userId]);
            return $stmt->fetch();
        }, $ttl, ['table:exam_sessions']);
    }

    /**
     * Cache pour les leaderboards
     */
    public function getLeaderboard($type = 'points', $limit = 10, $ttl = 300) {
        $key = "leaderboard:$type:$limit";

        return $this->cacheManager->remember($key, function() use ($type, $limit) {
            $orderBy = match($type) {
                'points' => 'ug.points DESC',
                'level' => 'ug.niveau DESC, ug.points DESC',
                'exams' => 'exam_count DESC, avg_score DESC',
                'time' => 'total_time DESC',
                default => 'ug.points DESC'
            };

            $sql = "SELECT
                u.id, u.prenom, u.nom, u.email,
                ug.points, ug.niveau,
                COUNT(DISTINCT ub.badge_id) as badges_count,
                COUNT(DISTINCT es.id) as exam_count,
                COALESCE(AVG(es.score), 0) as avg_score,
                COALESCE(SUM(pc.temps_passe), 0) as total_time
            FROM users u
            JOIN user_gamification ug ON u.id = ug.user_id
            LEFT JOIN user_badges ub ON u.id = ub.user_id
            LEFT JOIN exam_sessions es ON u.id = es.user_id AND es.status = 'completed'
            LEFT JOIN progression_cours pc ON u.id = pc.user_id
            WHERE u.actif = 1
            GROUP BY u.id, u.prenom, u.nom, u.email, ug.points, ug.niveau
            ORDER BY $orderBy
            LIMIT ?";

            $stmt = $this->db->query($sql, [$limit]);
            return $stmt->fetchAll();
        }, $ttl, ['table:users', 'table:user_gamification', 'table:user_badges', 'table:exam_sessions']);
    }

    /**
     * Invalide le cache pour une table donnée
     */
    public function invalidateTable($tableName) {
        $invalidated = $this->cacheManager->invalidateTag("table:$tableName");

        // Invalider aussi les tables liées
        if (isset($this->tableRelations[$tableName])) {
            foreach ($this->tableRelations[$tableName] as $relatedTable) {
                $invalidated += $this->cacheManager->invalidateTag("table:$relatedTable");
            }
        }

        return $invalidated;
    }

    /**
     * Invalide le cache d'un utilisateur spécifique
     */
    public function invalidateUser($userId) {
        $patterns = [
            "user_stats:$userId",
            "formations_stats:$userId:",
            "revision_cards:$userId:",
            "exam_stats:$userId"
        ];

        $invalidated = 0;
        foreach ($patterns as $pattern) {
            $invalidated += $this->cacheManager->invalidatePattern($pattern);
        }

        return $invalidated;
    }

    /**
     * Extrait les tables impliquées dans une requête SQL
     */
    private function extractTablesFromQuery($sql) {
        $tables = [];

        // Nettoyer le SQL
        $sql = strtolower($sql);
        $sql = preg_replace('/\s+/', ' ', $sql);

        // Extraire les tables FROM et JOIN
        if (preg_match_all('/(?:from|join)\s+(\w+)/', $sql, $matches)) {
            $tables = array_merge($tables, $matches[1]);
        }

        // Extraire les tables UPDATE et INSERT
        if (preg_match('/(?:update|insert\s+into)\s+(\w+)/', $sql, $matches)) {
            $tables[] = $matches[1];
        }

        return array_unique($tables);
    }

    /**
     * Initialise les relations entre tables pour l'invalidation en cascade
     */
    private function initializeTableRelations() {
        $this->tableRelations = [
            'users' => ['user_gamification', 'user_badges', 'progression_cours', 'exam_sessions'],
            'formations' => ['chapitres', 'lecons'],
            'chapitres' => ['lecons'],
            'lecons' => ['progression_cours', 'revision_cards'],
            'questions' => ['exam_sessions', 'user_responses'],
            'exam_sessions' => ['user_responses'],
            'subscription_plans' => ['subscriptions', 'payments'],
        ];
    }

    /**
     * Obtient des statistiques sur le cache de base de données
     */
    public function getStats() {
        return $this->cacheManager->getStats();
    }

    /**
     * Nettoie les entrées expirées
     */
    public function cleanup() {
        return $this->cacheManager->cleanup();
    }

    /**
     * Vide tout le cache de base de données
     */
    public function clear() {
        return $this->cacheManager->clear();
    }
}

// Instance globale du cache de base de données
$GLOBALS['dbCache'] = new DatabaseCache();

// Fonctions utilitaires pour le cache de base de données
function db_cache_query($sql, $params = [], $ttl = null, $tags = []) {
    return $GLOBALS['dbCache']->query($sql, $params, $ttl, $tags);
}

function db_cache_query_one($sql, $params = [], $ttl = null, $tags = []) {
    return $GLOBALS['dbCache']->queryOne($sql, $params, $ttl, $tags);
}

function db_cache_invalidate_table($tableName) {
    return $GLOBALS['dbCache']->invalidateTable($tableName);
}

function db_cache_invalidate_user($userId) {
    return $GLOBALS['dbCache']->invalidateUser($userId);
}

function db_cache_clear() {
    return $GLOBALS['dbCache']->clear();
}
?>