<?php
/**
 * Système de Monitoring pour I-Tatitra
 * Collecte et analyse des métriques de performance en temps réel
 */

class SystemMonitor {
    private $db;
    private $startTime;
    private $memoryStart;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->startTime = microtime(true);
        $this->memoryStart = memory_get_usage(true);
    }
    
    /**
     * Enregistrer une métrique de performance
     */
    public function recordMetric($type, $name, $value, $unit = '', $metadata = null) {
        try {
            $sql = "INSERT INTO performance_metrics (
                type, name, value, unit, metadata, recorded_at
            ) VALUES (?, ?, ?, ?, ?, NOW())";
            
            $this->db->query($sql, [
                $type,
                $name,
                $value,
                $unit,
                $metadata ? json_encode($metadata) : null
            ]);
        } catch (Exception $e) {
            error_log("Erreur enregistrement métrique: " . $e->getMessage());
        }
    }
    
    /**
     * Mesurer le temps d'exécution d'une fonction
     */
    public function measureExecutionTime($callback, $name, $metadata = null) {
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);
        
        try {
            $result = $callback();
            
            $executionTime = (microtime(true) - $startTime) * 1000; // en ms
            $memoryUsed = memory_get_usage(true) - $startMemory;
            
            $this->recordMetric('execution_time', $name, $executionTime, 'ms', array_merge([
                'memory_used' => $memoryUsed,
                'peak_memory' => memory_get_peak_usage(true)
            ], $metadata ?: []));
            
            return $result;
            
        } catch (Exception $e) {
            $executionTime = (microtime(true) - $startTime) * 1000;
            
            $this->recordMetric('execution_error', $name, $executionTime, 'ms', array_merge([
                'error' => $e->getMessage(),
                'memory_used' => memory_get_usage(true) - $startMemory
            ], $metadata ?: []));
            
            throw $e;
        }
    }
    
    /**
     * Surveiller les requêtes de base de données
     */
    public function monitorDatabaseQuery($sql, $params = [], $executionTime = null) {
        if ($executionTime === null) {
            return; // Pas de temps d'exécution fourni
        }
        
        $queryType = strtoupper(strtok(trim($sql), ' '));
        $complexity = $this->analyzeQueryComplexity($sql);
        
        $this->recordMetric('database_query', $queryType, $executionTime, 'ms', [
            'sql' => substr($sql, 0, 500), // Limiter la taille
            'params_count' => count($params),
            'complexity' => $complexity,
            'slow_query' => $executionTime > 1000 // > 1 seconde
        ]);
        
        // Alerter si requête lente
        if ($executionTime > 2000) { // > 2 secondes
            $this->recordAlert('slow_query', "Requête lente détectée: {$executionTime}ms", [
                'sql' => substr($sql, 0, 200),
                'execution_time' => $executionTime
            ]);
        }
    }
    
    /**
     * Analyser la complexité d'une requête SQL
     */
    private function analyzeQueryComplexity($sql) {
        $sql = strtolower($sql);
        $complexity = 'simple';
        
        // Compter les JOINs
        $joinCount = substr_count($sql, 'join');
        
        // Vérifier les sous-requêtes
        $subqueryCount = substr_count($sql, 'select') - 1;
        
        // Vérifier les fonctions d'agrégation
        $aggregateCount = 0;
        $aggregates = ['count(', 'sum(', 'avg(', 'max(', 'min(', 'group_concat('];
        foreach ($aggregates as $agg) {
            $aggregateCount += substr_count($sql, $agg);
        }
        
        if ($joinCount > 3 || $subqueryCount > 2 || $aggregateCount > 2) {
            $complexity = 'complex';
        } elseif ($joinCount > 1 || $subqueryCount > 0 || $aggregateCount > 0) {
            $complexity = 'medium';
        }
        
        return $complexity;
    }
    
    /**
     * Surveiller l'utilisation mémoire
     */
    public function monitorMemoryUsage($context = 'general') {
        $currentMemory = memory_get_usage(true);
        $peakMemory = memory_get_peak_usage(true);
        $memoryLimit = $this->getMemoryLimit();
        
        $memoryUsagePercent = ($currentMemory / $memoryLimit) * 100;
        
        $this->recordMetric('memory_usage', $context, $currentMemory, 'bytes', [
            'peak_memory' => $peakMemory,
            'memory_limit' => $memoryLimit,
            'usage_percent' => round($memoryUsagePercent, 2)
        ]);
        
        // Alerter si utilisation mémoire élevée
        if ($memoryUsagePercent > 80) {
            $this->recordAlert('high_memory_usage', 
                "Utilisation mémoire élevée: {$memoryUsagePercent}%", [
                'current_memory' => $currentMemory,
                'memory_limit' => $memoryLimit,
                'context' => $context
            ]);
        }
    }
    
    /**
     * Obtenir la limite de mémoire PHP
     */
    private function getMemoryLimit() {
        $memoryLimit = ini_get('memory_limit');
        
        if ($memoryLimit == -1) {
            return PHP_INT_MAX;
        }
        
        $unit = strtolower(substr($memoryLimit, -1));
        $value = intval($memoryLimit);
        
        switch ($unit) {
            case 'g': return $value * 1024 * 1024 * 1024;
            case 'm': return $value * 1024 * 1024;
            case 'k': return $value * 1024;
            default: return $value;
        }
    }
    
    /**
     * Surveiller les erreurs PHP
     */
    public function monitorError($errno, $errstr, $errfile, $errline) {
        $errorTypes = [
            E_ERROR => 'ERROR',
            E_WARNING => 'WARNING',
            E_PARSE => 'PARSE',
            E_NOTICE => 'NOTICE',
            E_CORE_ERROR => 'CORE_ERROR',
            E_CORE_WARNING => 'CORE_WARNING',
            E_COMPILE_ERROR => 'COMPILE_ERROR',
            E_COMPILE_WARNING => 'COMPILE_WARNING',
            E_USER_ERROR => 'USER_ERROR',
            E_USER_WARNING => 'USER_WARNING',
            E_USER_NOTICE => 'USER_NOTICE',
            E_STRICT => 'STRICT',
            E_RECOVERABLE_ERROR => 'RECOVERABLE_ERROR',
            E_DEPRECATED => 'DEPRECATED',
            E_USER_DEPRECATED => 'USER_DEPRECATED'
        ];
        
        $errorType = $errorTypes[$errno] ?? 'UNKNOWN';
        
        $this->recordMetric('php_error', $errorType, 1, 'count', [
            'message' => $errstr,
            'file' => basename($errfile),
            'line' => $errline,
            'full_path' => $errfile
        ]);
        
        // Enregistrer une alerte pour les erreurs critiques
        if (in_array($errno, [E_ERROR, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR])) {
            $this->recordAlert('php_error', "Erreur PHP critique: $errstr", [
                'type' => $errorType,
                'file' => $errfile,
                'line' => $errline
            ]);
        }
    }
    
    /**
     * Enregistrer une alerte système
     */
    public function recordAlert($type, $message, $metadata = null) {
        try {
            $sql = "INSERT INTO system_alerts (
                type, message, severity, metadata, created_at
            ) VALUES (?, ?, ?, ?, NOW())";
            
            // Déterminer la sévérité
            $severity = $this->determineSeverity($type);
            
            $this->db->query($sql, [
                $type,
                $message,
                $severity,
                $metadata ? json_encode($metadata) : null
            ]);
            
            // Envoyer notification si critique
            if ($severity === 'critical') {
                $this->sendCriticalAlert($type, $message, $metadata);
            }
            
        } catch (Exception $e) {
            error_log("Erreur enregistrement alerte: " . $e->getMessage());
        }
    }
    
    /**
     * Déterminer la sévérité d'une alerte
     */
    private function determineSeverity($type) {
        $criticalTypes = ['php_error', 'database_error', 'security_breach'];
        $warningTypes = ['slow_query', 'high_memory_usage', 'high_cpu_usage'];
        
        if (in_array($type, $criticalTypes)) {
            return 'critical';
        } elseif (in_array($type, $warningTypes)) {
            return 'warning';
        } else {
            return 'info';
        }
    }
    
    /**
     * Envoyer une alerte critique
     */
    private function sendCriticalAlert($type, $message, $metadata) {
        // Ici on pourrait envoyer un email, SMS, ou notification Slack
        // Pour l'instant, on log juste
        error_log("ALERTE CRITIQUE [$type]: $message");
    }
    
    /**
     * Collecter les métriques système
     */
    public function collectSystemMetrics() {
        // Utilisation CPU (approximative)
        $loadAvg = sys_getloadavg();
        if ($loadAvg !== false) {
            $this->recordMetric('system', 'cpu_load_1min', $loadAvg[0], 'load');
            $this->recordMetric('system', 'cpu_load_5min', $loadAvg[1], 'load');
            $this->recordMetric('system', 'cpu_load_15min', $loadAvg[2], 'load');
        }
        
        // Utilisation mémoire système
        $this->monitorMemoryUsage('system_collection');
        
        // Espace disque
        $diskFree = disk_free_space('.');
        $diskTotal = disk_total_space('.');
        if ($diskFree !== false && $diskTotal !== false) {
            $diskUsagePercent = (($diskTotal - $diskFree) / $diskTotal) * 100;
            
            $this->recordMetric('system', 'disk_usage', $diskUsagePercent, 'percent', [
                'free_space' => $diskFree,
                'total_space' => $diskTotal
            ]);
            
            if ($diskUsagePercent > 90) {
                $this->recordAlert('disk_space', 
                    "Espace disque faible: {$diskUsagePercent}%", [
                    'free_space' => $diskFree,
                    'total_space' => $diskTotal
                ]);
            }
        }
        
        // Nombre de connexions actives (approximatif)
        if (session_status() === PHP_SESSION_ACTIVE) {
            $this->recordMetric('system', 'active_sessions', 1, 'count');
        }
    }
    
    /**
     * Obtenir les statistiques de performance
     */
    public function getPerformanceStats($hours = 24) {
        $sql = "SELECT 
            type,
            name,
            COUNT(*) as count,
            AVG(value) as avg_value,
            MIN(value) as min_value,
            MAX(value) as max_value,
            STDDEV(value) as stddev_value
        FROM performance_metrics 
        WHERE recorded_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)
        GROUP BY type, name
        ORDER BY type, avg_value DESC";
        
        $stmt = $this->db->query($sql, [$hours]);
        return $stmt->fetchAll();
    }
    
    /**
     * Obtenir les alertes récentes
     */
    public function getRecentAlerts($hours = 24, $severity = null) {
        $sql = "SELECT * FROM system_alerts 
                WHERE created_at >= DATE_SUB(NOW(), INTERVAL ? HOUR)";
        $params = [$hours];
        
        if ($severity) {
            $sql .= " AND severity = ?";
            $params[] = $severity;
        }
        
        $sql .= " ORDER BY created_at DESC LIMIT 100";
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Nettoyer les anciennes métriques
     */
    public function cleanupOldMetrics($days = 30) {
        $sql = "DELETE FROM performance_metrics 
                WHERE recorded_at < DATE_SUB(NOW(), INTERVAL ? DAY)";
        $this->db->query($sql, [$days]);
        
        $sql = "DELETE FROM system_alerts 
                WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)
                AND severity != 'critical'";
        $this->db->query($sql, [$days]);
    }
    
    /**
     * Finaliser le monitoring de la requête actuelle
     */
    public function finalize() {
        $executionTime = (microtime(true) - $this->startTime) * 1000;
        $memoryUsed = memory_get_usage(true) - $this->memoryStart;
        
        $this->recordMetric('request', 'total_execution_time', $executionTime, 'ms', [
            'memory_used' => $memoryUsed,
            'peak_memory' => memory_get_peak_usage(true),
            'request_uri' => $_SERVER['REQUEST_URI'] ?? 'unknown',
            'request_method' => $_SERVER['REQUEST_METHOD'] ?? 'unknown'
        ]);
    }
}

/**
 * Classe singleton pour l'accès global au monitoring
 */
class MonitoringManager {
    private static $instance = null;
    private $monitor;
    
    private function __construct() {
        $this->monitor = new SystemMonitor();
        
        // Enregistrer le gestionnaire d'erreurs
        set_error_handler([$this->monitor, 'monitorError']);
        
        // Enregistrer le nettoyage à la fin du script
        register_shutdown_function([$this->monitor, 'finalize']);
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getMonitor() {
        return $this->monitor;
    }
}

// Fonctions utilitaires globales
function monitor_metric($type, $name, $value, $unit = '', $metadata = null) {
    $manager = MonitoringManager::getInstance();
    $manager->getMonitor()->recordMetric($type, $name, $value, $unit, $metadata);
}

function monitor_execution($callback, $name, $metadata = null) {
    $manager = MonitoringManager::getInstance();
    return $manager->getMonitor()->measureExecutionTime($callback, $name, $metadata);
}

function monitor_alert($type, $message, $metadata = null) {
    $manager = MonitoringManager::getInstance();
    $manager->getMonitor()->recordAlert($type, $message, $metadata);
}
?>
