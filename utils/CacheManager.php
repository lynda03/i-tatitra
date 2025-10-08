<?php
/**
 * Gestionnaire de cache pour I-Tatitra
 * Système de cache en fichiers avec compression et expiration
 */
class CacheManager {
    private $cacheDir;
    private $defaultTTL;
    private $compressionEnabled;
    
    public function __construct($cacheDir = null, $defaultTTL = 3600) {
        $this->cacheDir = $cacheDir ?: ROOT_PATH . '/cache';
        $this->defaultTTL = $defaultTTL;
        $this->compressionEnabled = function_exists('gzcompress');
        
        $this->ensureCacheDirectory();
    }
    
    /**
     * Stocke une valeur dans le cache
     */
    public function set($key, $value, $ttl = null) {
        $ttl = $ttl ?? $this->defaultTTL;
        $filename = $this->getFilename($key);
        
        $data = [
            'value' => $value,
            'expires' => time() + $ttl,
            'created' => time(),
            'compressed' => false
        ];
        
        $serialized = serialize($data);
        
        // Compression si disponible et si les données sont assez grandes
        if ($this->compressionEnabled && strlen($serialized) > 1024) {
            $serialized = gzcompress($serialized, 6);
            $data['compressed'] = true;
        }
        
        $success = file_put_contents($filename, $serialized, LOCK_EX) !== false;
        
        if ($success) {
            // Définir les permissions appropriées
            chmod($filename, 0644);
        }
        
        return $success;
    }
    
    /**
     * Récupère une valeur du cache
     */
    public function get($key, $default = null) {
        $filename = $this->getFilename($key);
        
        if (!file_exists($filename)) {
            return $default;
        }
        
        $content = file_get_contents($filename);
        if ($content === false) {
            return $default;
        }
        
        // Tenter de décompresser si nécessaire
        $decompressed = @gzuncompress($content);
        if ($decompressed !== false) {
            $content = $decompressed;
        }
        
        $data = @unserialize($content);
        if ($data === false) {
            // Fichier corrompu, le supprimer
            @unlink($filename);
            return $default;
        }
        
        // Vérifier l'expiration
        if (time() > $data['expires']) {
            @unlink($filename);
            return $default;
        }
        
        return $data['value'];
    }
    
    /**
     * Vérifie si une clé existe dans le cache
     */
    public function has($key) {
        return $this->get($key, '__CACHE_MISS__') !== '__CACHE_MISS__';
    }
    
    /**
     * Supprime une entrée du cache
     */
    public function delete($key) {
        $filename = $this->getFilename($key);
        return @unlink($filename);
    }
    
    /**
     * Vide tout le cache
     */
    public function clear() {
        $files = glob($this->cacheDir . '/*.cache');
        $deleted = 0;
        
        foreach ($files as $file) {
            if (@unlink($file)) {
                $deleted++;
            }
        }
        
        return $deleted;
    }
    
    /**
     * Nettoie les entrées expirées
     */
    public function cleanup() {
        $files = glob($this->cacheDir . '/*.cache');
        $cleaned = 0;
        
        foreach ($files as $file) {
            $content = @file_get_contents($file);
            if ($content === false) continue;
            
            // Tenter de décompresser
            $decompressed = @gzuncompress($content);
            if ($decompressed !== false) {
                $content = $decompressed;
            }
            
            $data = @unserialize($content);
            if ($data === false || time() > $data['expires']) {
                if (@unlink($file)) {
                    $cleaned++;
                }
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Obtient des statistiques sur le cache
     */
    public function getStats() {
        $files = glob($this->cacheDir . '/*.cache');
        $totalSize = 0;
        $totalFiles = count($files);
        $expiredFiles = 0;
        $compressedFiles = 0;
        
        foreach ($files as $file) {
            $size = filesize($file);
            $totalSize += $size;
            
            $content = @file_get_contents($file);
            if ($content === false) continue;
            
            // Vérifier si compressé
            $decompressed = @gzuncompress($content);
            if ($decompressed !== false) {
                $compressedFiles++;
                $content = $decompressed;
            }
            
            $data = @unserialize($content);
            if ($data !== false && time() > $data['expires']) {
                $expiredFiles++;
            }
        }
        
        return [
            'total_files' => $totalFiles,
            'total_size' => $totalSize,
            'total_size_formatted' => $this->formatBytes($totalSize),
            'expired_files' => $expiredFiles,
            'compressed_files' => $compressedFiles,
            'cache_directory' => $this->cacheDir,
            'compression_enabled' => $this->compressionEnabled
        ];
    }
    
    /**
     * Cache avec callback (pattern cache-aside)
     */
    public function remember($key, $callback, $ttl = null) {
        $value = $this->get($key);
        
        if ($value === null) {
            $value = $callback();
            $this->set($key, $value, $ttl);
        }
        
        return $value;
    }
    
    /**
     * Cache avec tags pour invalidation groupée
     */
    public function setWithTags($key, $value, $tags = [], $ttl = null) {
        // Stocker la valeur principale
        $this->set($key, $value, $ttl);
        
        // Stocker les associations de tags
        foreach ($tags as $tag) {
            $tagKey = "tag:$tag";
            $taggedKeys = $this->get($tagKey, []);
            
            if (!in_array($key, $taggedKeys)) {
                $taggedKeys[] = $key;
                $this->set($tagKey, $taggedKeys, $ttl);
            }
        }
        
        return true;
    }
    
    /**
     * Invalide toutes les entrées avec un tag donné
     */
    public function invalidateTag($tag) {
        $tagKey = "tag:$tag";
        $taggedKeys = $this->get($tagKey, []);
        
        $deleted = 0;
        foreach ($taggedKeys as $key) {
            if ($this->delete($key)) {
                $deleted++;
            }
        }
        
        // Supprimer le tag lui-même
        $this->delete($tagKey);
        
        return $deleted;
    }
    
    /**
     * Génère le nom de fichier pour une clé
     */
    private function getFilename($key) {
        $hash = hash('sha256', $key);
        return $this->cacheDir . '/' . $hash . '.cache';
    }
    
    /**
     * S'assure que le répertoire de cache existe
     */
    private function ensureCacheDirectory() {
        if (!is_dir($this->cacheDir)) {
            mkdir($this->cacheDir, 0755, true);
        }
        
        // Créer un fichier .htaccess pour sécuriser le répertoire
        $htaccessFile = $this->cacheDir . '/.htaccess';
        if (!file_exists($htaccessFile)) {
            file_put_contents($htaccessFile, "Deny from all\n");
        }
    }
    
    /**
     * Formate les octets en format lisible
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}

/**
 * Gestionnaire de cache spécialisé pour les requêtes de base de données
 */
class DatabaseCache extends CacheManager {
    private $db;
    
    public function __construct($db = null) {
        parent::__construct(ROOT_PATH . '/cache/database', 1800); // 30 minutes par défaut
        $this->db = $db ?: Database::getInstance();
    }
    
    /**
     * Cache une requête SQL
     */
    public function query($sql, $params = [], $ttl = null) {
        $key = 'sql:' . hash('sha256', $sql . serialize($params));
        
        return $this->remember($key, function() use ($sql, $params) {
            $stmt = $this->db->query($sql, $params);
            return $stmt->fetchAll();
        }, $ttl);
    }
    
    /**
     * Cache une requête avec un seul résultat
     */
    public function queryOne($sql, $params = [], $ttl = null) {
        $key = 'sql_one:' . hash('sha256', $sql . serialize($params));
        
        return $this->remember($key, function() use ($sql, $params) {
            $stmt = $this->db->query($sql, $params);
            return $stmt->fetch();
        }, $ttl);
    }
    
    /**
     * Invalide le cache pour une table donnée
     */
    public function invalidateTable($tableName) {
        return $this->invalidateTag("table:$tableName");
    }
}

/**
 * Gestionnaire de cache pour les vues/templates
 */
class ViewCache extends CacheManager {
    public function __construct() {
        parent::__construct(ROOT_PATH . '/cache/views', 3600); // 1 heure par défaut
    }
    
    /**
     * Cache le rendu d'une vue
     */
    public function renderView($viewFile, $variables = [], $ttl = null) {
        $key = 'view:' . hash('sha256', $viewFile . serialize($variables));
        
        return $this->remember($key, function() use ($viewFile, $variables) {
            ob_start();
            extract($variables);
            include $viewFile;
            return ob_get_clean();
        }, $ttl);
    }
}

// Instance globale du cache
$GLOBALS['cache'] = new CacheManager();
$GLOBALS['dbCache'] = new DatabaseCache();
$GLOBALS['viewCache'] = new ViewCache();

// Fonctions utilitaires globales
function cache_get($key, $default = null) {
    return $GLOBALS['cache']->get($key, $default);
}

function cache_set($key, $value, $ttl = null) {
    return $GLOBALS['cache']->set($key, $value, $ttl);
}

function cache_remember($key, $callback, $ttl = null) {
    return $GLOBALS['cache']->remember($key, $callback, $ttl);
}

function cache_forget($key) {
    return $GLOBALS['cache']->delete($key);
}

function cache_flush() {
    return $GLOBALS['cache']->clear();
}
?>
