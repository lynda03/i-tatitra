<?php
/**
 * Optimiseur de performances pour I-Tatitra
 * Gestion de la compression, minification et optimisations diverses
 */
require_once 'CacheManager.php';

class PerformanceOptimizer {
    private $cache;
    private $config;
    
    public function __construct() {
        $this->cache = new CacheManager(ROOT_PATH . '/cache/performance', 86400); // 24h
        $this->config = [
            'enable_gzip' => true,
            'enable_minification' => true,
            'enable_image_optimization' => true,
            'enable_database_optimization' => true,
            'enable_static_caching' => true
        ];
    }
    
    /**
     * Initialise les optimisations de performance
     */
    public function init() {
        // Compression GZIP
        if ($this->config['enable_gzip']) {
            $this->enableGzipCompression();
        }
        
        // Headers de cache
        $this->setOptimalHeaders();
        
        // Optimisation des requêtes
        if ($this->config['enable_database_optimization']) {
            $this->optimizeDatabaseQueries();
        }
        
        // Préchargement des ressources critiques
        $this->preloadCriticalResources();
    }
    
    /**
     * Active la compression GZIP
     */
    private function enableGzipCompression() {
        if (!headers_sent() && !ob_get_level()) {
            if (isset($_SERVER['HTTP_ACCEPT_ENCODING']) && 
                strpos($_SERVER['HTTP_ACCEPT_ENCODING'], 'gzip') !== false) {
                ob_start('ob_gzhandler');
            }
        }
    }
    
    /**
     * Définit les headers optimaux pour le cache
     */
    private function setOptimalHeaders() {
        if (headers_sent()) return;
        
        $currentFile = $_SERVER['REQUEST_URI'];
        
        // Headers pour les assets statiques
        if (preg_match('/\.(css|js|png|jpg|jpeg|gif|ico|svg|woff|woff2|ttf)$/i', $currentFile)) {
            header('Cache-Control: public, max-age=31536000'); // 1 an
            header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 31536000) . ' GMT');
        }
        // Headers pour les pages dynamiques
        else {
            header('Cache-Control: public, max-age=300'); // 5 minutes
            header('Expires: ' . gmdate('D, d M Y H:i:s', time() + 300) . ' GMT');
        }
        
        // Headers de sécurité et performance
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
    
    /**
     * Minifie le CSS
     */
    public function minifyCSS($css) {
        if (!$this->config['enable_minification']) {
            return $css;
        }
        
        $cacheKey = 'minified_css_' . md5($css);
        
        return $this->cache->remember($cacheKey, function() use ($css) {
            // Supprimer les commentaires
            $css = preg_replace('!/\*[^*]*\*+([^/][^*]*\*+)*/!', '', $css);
            
            // Supprimer les espaces inutiles
            $css = str_replace(["\r\n", "\r", "\n", "\t"], '', $css);
            $css = preg_replace('/\s+/', ' ', $css);
            $css = preg_replace('/\s*([{}:;,>+~])\s*/', '$1', $css);
            
            // Supprimer les points-virgules avant les accolades fermantes
            $css = str_replace(';}', '}', $css);
            
            return trim($css);
        });
    }
    
    /**
     * Minifie le JavaScript
     */
    public function minifyJS($js) {
        if (!$this->config['enable_minification']) {
            return $js;
        }
        
        $cacheKey = 'minified_js_' . md5($js);
        
        return $this->cache->remember($cacheKey, function() use ($js) {
            // Supprimer les commentaires sur une ligne
            $js = preg_replace('/\/\/.*$/m', '', $js);
            
            // Supprimer les commentaires multi-lignes
            $js = preg_replace('/\/\*[\s\S]*?\*\//', '', $js);
            
            // Supprimer les espaces inutiles
            $js = preg_replace('/\s+/', ' ', $js);
            $js = preg_replace('/\s*([{}:;,=()[\]<>!&|+-])\s*/', '$1', $js);
            
            return trim($js);
        });
    }
    
    /**
     * Optimise une image
     */
    public function optimizeImage($imagePath, $quality = 85) {
        if (!$this->config['enable_image_optimization'] || !file_exists($imagePath)) {
            return false;
        }
        
        $cacheKey = 'optimized_image_' . md5($imagePath . filemtime($imagePath));
        $cachedPath = $this->cache->get($cacheKey);
        
        if ($cachedPath && file_exists($cachedPath)) {
            return $cachedPath;
        }
        
        $imageInfo = getimagesize($imagePath);
        if (!$imageInfo) return false;
        
        $optimizedPath = ROOT_PATH . '/cache/images/' . basename($imagePath);
        
        // Créer le répertoire si nécessaire
        $dir = dirname($optimizedPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        
        switch ($imageInfo[2]) {
            case IMAGETYPE_JPEG:
                $image = imagecreatefromjpeg($imagePath);
                imagejpeg($image, $optimizedPath, $quality);
                break;
                
            case IMAGETYPE_PNG:
                $image = imagecreatefrompng($imagePath);
                imagepng($image, $optimizedPath, 9 - round($quality / 10));
                break;
                
            case IMAGETYPE_GIF:
                $image = imagecreatefromgif($imagePath);
                imagegif($image, $optimizedPath);
                break;
                
            default:
                return false;
        }
        
        if (isset($image)) {
            imagedestroy($image);
        }
        
        if (file_exists($optimizedPath)) {
            $this->cache->set($cacheKey, $optimizedPath);
            return $optimizedPath;
        }
        
        return false;
    }
    
    /**
     * Combine et minifie plusieurs fichiers CSS
     */
    public function combineCSSFiles($files, $outputPath = null) {
        $cacheKey = 'combined_css_' . md5(serialize($files));
        
        return $this->cache->remember($cacheKey, function() use ($files, $outputPath) {
            $combined = '';
            
            foreach ($files as $file) {
                if (file_exists($file)) {
                    $css = file_get_contents($file);
                    $combined .= $this->minifyCSS($css) . "\n";
                }
            }
            
            if ($outputPath) {
                file_put_contents($outputPath, $combined);
            }
            
            return $combined;
        });
    }
    
    /**
     * Combine et minifie plusieurs fichiers JavaScript
     */
    public function combineJSFiles($files, $outputPath = null) {
        $cacheKey = 'combined_js_' . md5(serialize($files));
        
        return $this->cache->remember($cacheKey, function() use ($files, $outputPath) {
            $combined = '';
            
            foreach ($files as $file) {
                if (file_exists($file)) {
                    $js = file_get_contents($file);
                    $combined .= $this->minifyJS($js) . ";\n";
                }
            }
            
            if ($outputPath) {
                file_put_contents($outputPath, $combined);
            }
            
            return $combined;
        });
    }
    
    /**
     * Optimise les requêtes de base de données
     */
    private function optimizeDatabaseQueries() {
        // Activer le cache de requêtes MySQL si possible
        try {
            $db = Database::getInstance();
            $db->query("SET SESSION query_cache_type = ON");
        } catch (Exception $e) {
            // Ignorer si non supporté
        }
    }
    
    /**
     * Précharge les ressources critiques
     */
    private function preloadCriticalResources() {
        if (headers_sent()) return;
        
        $criticalResources = [
            '/I-Tatitra/assets/css/style.css' => 'style',
            '/I-Tatitra/assets/js/app.js' => 'script',
            '/I-Tatitra/assets/images/logo.jpg' => 'image'
        ];
        
        foreach ($criticalResources as $resource => $type) {
            header("Link: <$resource>; rel=preload; as=$type", false);
        }
    }
    
    /**
     * Génère un manifest de cache pour PWA
     */
    public function generateCacheManifest() {
        $cacheKey = 'cache_manifest';
        
        return $this->cache->remember($cacheKey, function() {
            $staticFiles = [];
            
            // Scanner les fichiers CSS
            $cssFiles = glob(ROOT_PATH . '/assets/css/*.css');
            foreach ($cssFiles as $file) {
                $staticFiles[] = str_replace(ROOT_PATH, '', $file);
            }
            
            // Scanner les fichiers JS
            $jsFiles = glob(ROOT_PATH . '/assets/js/*.js');
            foreach ($jsFiles as $file) {
                $staticFiles[] = str_replace(ROOT_PATH, '', $file);
            }
            
            // Scanner les images
            $imageFiles = glob(ROOT_PATH . '/assets/images/*');
            foreach ($imageFiles as $file) {
                if (is_file($file)) {
                    $staticFiles[] = str_replace(ROOT_PATH, '', $file);
                }
            }
            
            return [
                'version' => time(),
                'files' => $staticFiles
            ];
        }, 3600);
    }
    
    /**
     * Optimise les images en lot
     */
    public function batchOptimizeImages($directory, $quality = 85) {
        $optimized = 0;
        $imageExtensions = ['jpg', 'jpeg', 'png', 'gif'];
        
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory)
        );
        
        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $extension = strtolower($file->getExtension());
                if (in_array($extension, $imageExtensions)) {
                    if ($this->optimizeImage($file->getPathname(), $quality)) {
                        $optimized++;
                    }
                }
            }
        }
        
        return $optimized;
    }
    
    /**
     * Nettoie les caches expirés
     */
    public function cleanupExpiredCache() {
        $cleaned = 0;
        
        // Nettoyer le cache principal
        $cleaned += $this->cache->cleanup();
        
        // Nettoyer les images optimisées anciennes (plus de 7 jours)
        $imagesCacheDir = ROOT_PATH . '/cache/images';
        if (is_dir($imagesCacheDir)) {
            $files = glob($imagesCacheDir . '/*');
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < time() - 604800) { // 7 jours
                    if (unlink($file)) {
                        $cleaned++;
                    }
                }
            }
        }
        
        return $cleaned;
    }
    
    /**
     * Génère un rapport de performance
     */
    public function getPerformanceReport() {
        $report = [
            'cache_stats' => $this->cache->getStats(),
            'php_memory_usage' => memory_get_usage(true),
            'php_memory_peak' => memory_get_peak_usage(true),
            'php_memory_limit' => ini_get('memory_limit'),
            'opcache_enabled' => function_exists('opcache_get_status'),
            'gzip_enabled' => $this->config['enable_gzip'],
            'minification_enabled' => $this->config['enable_minification']
        ];
        
        // Statistiques OPcache si disponible
        if ($report['opcache_enabled']) {
            $opcacheStatus = opcache_get_status();
            $report['opcache_stats'] = [
                'enabled' => $opcacheStatus['opcache_enabled'],
                'hit_rate' => $opcacheStatus['opcache_statistics']['opcache_hit_rate'] ?? 0,
                'memory_usage' => $opcacheStatus['memory_usage'] ?? []
            ];
        }
        
        return $report;
    }
    
    /**
     * Mesure le temps d'exécution d'une fonction
     */
    public function benchmark($callback, $iterations = 1) {
        $startTime = microtime(true);
        $startMemory = memory_get_usage();
        
        for ($i = 0; $i < $iterations; $i++) {
            $result = $callback();
        }
        
        $endTime = microtime(true);
        $endMemory = memory_get_usage();
        
        return [
            'result' => $result,
            'execution_time' => ($endTime - $startTime) / $iterations,
            'memory_used' => $endMemory - $startMemory,
            'iterations' => $iterations
        ];
    }
}

// Instance globale
$GLOBALS['performanceOptimizer'] = new PerformanceOptimizer();

// Fonctions utilitaires
function optimize_css($css) {
    return $GLOBALS['performanceOptimizer']->minifyCSS($css);
}

function optimize_js($js) {
    return $GLOBALS['performanceOptimizer']->minifyJS($js);
}

function optimize_image($path, $quality = 85) {
    return $GLOBALS['performanceOptimizer']->optimizeImage($path, $quality);
}

function get_performance_report() {
    return $GLOBALS['performanceOptimizer']->getPerformanceReport();
}
?>
