<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';
require_once '../config/session.php';
require_once '../utils/Security.php';

// Vérifier l'authentification et le rôle instructeur
SessionManager::requireAuth();
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'instructor')) {
    header('Location: ../dashboard.php');
    exit();
}

$pageTitle = 'Rapport de Sécurité des Examens - I-Tatitra';
$showNavigation = true;

try {
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    // Récupérer les tentatives de triche
    $sql = "SELECT 
            es.*, 
            u.prenom, 
            u.nom, 
            u.email,
            e.titre as exam_titre
        FROM exam_security_logs es
        LEFT JOIN utilisateurs u ON es.user_id = u.id
        LEFT JOIN examens e ON es.exam_id = e.id
        WHERE es.instructor_id = ?
        ORDER BY es.created_at DESC
        LIMIT 100";
    
    try {
        $stmt = $db->query($sql, [$userId]);
        $securityLogs = $stmt->fetchAll();
    } catch (Exception $e) {
        $securityLogs = [];
    }
    
    // Statistiques de sécurité
    $stats = [
        'total_violations' => 0,
        'tab_switches' => 0,
        'copy_attempts' => 0,
        'suspicious_patterns' => 0
    ];
    
    foreach ($securityLogs as $log) {
        $stats['total_violations']++;
        if ($log['violation_type'] === 'tab_switch') $stats['tab_switches']++;
        if ($log['violation_type'] === 'copy_attempt') $stats['copy_attempts']++;
        if ($log['violation_type'] === 'suspicious_pattern') $stats['suspicious_patterns']++;
    }
    
} catch (Exception $e) {
    $securityLogs = [];
    error_log("Erreur rapport sécurité: " . $e->getMessage());
}

include '../views/layouts/header.php';
?>

<!-- Security Report Content -->
<div class="flex-1 bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Rapport de Sécurité</h1>
                    <p class="text-slate-600 mt-2">Surveillance de l'intégrité des examens</p>
                </div>
                <a href="../instructor-dashboard.php" class="btn-outline">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Retour
                </a>
            </div>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-exclamation-triangle text-red-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Violations totales</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['total_violations']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-window-restore text-amber-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Changements d'onglet</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['tab_switches']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-orange-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-copy text-orange-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Tentatives de copie</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['copy_attempts']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-user-secret text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Comportements suspects</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['suspicious_patterns']; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Logs de sécurité -->
        <div class="card">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-bold text-slate-900">Historique des violations</h2>
                <button onclick="exportLogs()" class="btn-outline">
                    <i class="fas fa-download mr-2"></i>
                    Exporter
                </button>
            </div>
            
            <?php if (empty($securityLogs)): ?>
            <div class="text-center py-12">
                <i class="fas fa-shield-alt text-green-500 text-6xl mb-4"></i>
                <h3 class="text-xl font-semibold text-slate-900 mb-2">Aucune violation détectée</h3>
                <p class="text-slate-600">Tous les examens se sont déroulés sans incident de sécurité</p>
            </div>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Date/Heure</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Étudiant</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Examen</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Type de violation</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Détails</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($securityLogs as $log): ?>
                        <tr class="border-b border-slate-100 hover:bg-slate-50">
                            <td class="py-3 px-4 text-sm text-slate-600">
                                <?php echo date('d/m/Y H:i', strtotime($log['created_at'])); ?>
                            </td>
                            <td class="py-3 px-4">
                                <div>
                                    <div class="font-medium text-slate-900">
                                        <?php echo Security::escapeOutput($log['prenom'] . ' ' . $log['nom']); ?>
                                    </div>
                                    <div class="text-sm text-slate-500">
                                        <?php echo Security::escapeOutput($log['email']); ?>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-900">
                                <?php echo Security::escapeOutput($log['exam_titre'] ?? 'N/A'); ?>
                            </td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-1 text-xs rounded-full <?php 
                                    echo $log['violation_type'] === 'tab_switch' ? 'bg-amber-100 text-amber-700' : 
                                        ($log['violation_type'] === 'copy_attempt' ? 'bg-orange-100 text-orange-700' : 
                                         'bg-red-100 text-red-700'); 
                                ?>">
                                    <?php 
                                    $types = [
                                        'tab_switch' => 'Changement d\'onglet',
                                        'copy_attempt' => 'Tentative de copie',
                                        'suspicious_pattern' => 'Comportement suspect'
                                    ];
                                    echo $types[$log['violation_type']] ?? $log['violation_type'];
                                    ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 text-sm text-slate-600">
                                <?php echo Security::escapeOutput($log['details'] ?? '-'); ?>
                            </td>
                            <td class="py-3 px-4">
                                <button onclick="viewDetails(<?php echo $log['id']; ?>)" 
                                        class="text-indigo-600 hover:text-indigo-700 text-sm">
                                    Détails
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function exportLogs() {
    alert('Export des logs de sécurité...');
    // TODO: Implémenter l'export CSV/PDF
}

function viewDetails(logId) {
    alert('Affichage des détails du log #' + logId);
    // TODO: Implémenter la vue détaillée
}
</script>

<?php include '../views/layouts/footer.php'; ?>