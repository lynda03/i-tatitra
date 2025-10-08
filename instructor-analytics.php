<?php
session_start();
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Vérifier le rôle instructeur
if (!isset($_SESSION['role']) || ($_SESSION['role'] !== 'instructeur' && $_SESSION['role'] !== 'instructor')) {
    header('Location: dashboard.php');
    exit();
}

$pageTitle = 'Statistiques - I-Tatitra';
$showNavigation = true;

try {
    $db = Database::getInstance();
    $userId = $_SESSION['user_id'];
    
    // Statistiques générales
    $sql = "SELECT 
            (SELECT COUNT(*) FROM cours WHERE instructeur_id = ?) as total_cours,
            (SELECT COUNT(DISTINCT ci.user_id) FROM cours_inscriptions ci 
             JOIN cours c ON ci.cours_id = c.id WHERE c.instructeur_id = ?) as total_etudiants,
            (SELECT COUNT(*) FROM examens WHERE instructeur_id = ?) as total_examens,
            (SELECT AVG(note) FROM examens_resultats er 
             JOIN examens e ON er.exam_id = e.id WHERE e.instructeur_id = ?) as moyenne_notes";
    
    $stmt = $db->query($sql, [$userId, $userId, $userId, $userId]);
    $stats = $stmt->fetch();
    
    // Évolution des inscriptions
    $sql = "SELECT 
            DATE_FORMAT(ci.created_at, '%Y-%m') as mois,
            COUNT(DISTINCT ci.user_id) as nb_inscriptions
        FROM cours_inscriptions ci
        JOIN cours c ON ci.cours_id = c.id
        WHERE c.instructeur_id = ?
        AND ci.created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(ci.created_at, '%Y-%m')
        ORDER BY mois";
    
    $stmt = $db->query($sql, [$userId]);
    $evolutionInscriptions = $stmt->fetchAll();
    
    // Cours les plus populaires
    $sql = "SELECT 
            c.titre,
            COUNT(ci.user_id) as nb_etudiants,
            AVG(ci.progress) as progression_moyenne
        FROM cours c
        LEFT JOIN cours_inscriptions ci ON c.id = ci.cours_id
        WHERE c.instructeur_id = ?
        GROUP BY c.id
        ORDER BY nb_etudiants DESC
        LIMIT 5";
    
    $stmt = $db->query($sql, [$userId]);
    $coursPopulaires = $stmt->fetchAll();
    
} catch (Exception $e) {
    $stats = [
        'total_cours' => 0,
        'total_etudiants' => 0,
        'total_examens' => 0,
        'moyenne_notes' => 0
    ];
    $evolutionInscriptions = [];
    $coursPopulaires = [];
    error_log("Erreur analytics: " . $e->getMessage());
}

include 'views/layouts/header.php';
?>

<main class="bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Statistiques</h1>
                    <p class="text-slate-600 mt-2">Analysez les performances de vos cours</p>
                </div>
                <div class="flex gap-2">
                    <button class="btn-outline">7 jours</button>
                    <button class="btn-primary">30 jours</button>
                    <button class="btn-outline">3 mois</button>
                </div>
            </div>
        </div>

        <!-- Statistiques générales -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-indigo-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-book text-indigo-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Cours créés</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['total_cours']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-emerald-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-users text-emerald-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Étudiants totaux</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['total_etudiants']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-amber-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-clipboard-check text-amber-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Examens créés</p>
                        <p class="text-2xl font-bold text-slate-900"><?php echo $stats['total_examens']; ?></p>
                    </div>
                </div>
            </div>
            
            <div class="card">
                <div class="flex items-center">
                    <div class="w-12 h-12 bg-purple-100 rounded-xl flex items-center justify-center">
                        <i class="fas fa-chart-line text-purple-600 text-xl"></i>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-slate-600">Note moyenne</p>
                        <p class="text-2xl font-bold text-slate-900">
                            <?php echo number_format($stats['moyenne_notes'] ?? 0, 1); ?>/20
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Graphique d'évolution -->
            <div class="card">
                <h2 class="text-xl font-bold text-slate-900 mb-6">Évolution des inscriptions</h2>
                <div class="h-64 flex items-center justify-center bg-slate-50 rounded-lg">
                    <p class="text-slate-500">Graphique d'évolution (à implémenter avec Chart.js)</p>
                </div>
            </div>
            
            <!-- Cours populaires -->
            <div class="card">
                <h2 class="text-xl font-bold text-slate-900 mb-6">Cours les plus populaires</h2>
                <?php if (empty($coursPopulaires)): ?>
                <p class="text-slate-500 text-center py-8">Aucune donnée disponible</p>
                <?php else: ?>
                <div class="space-y-4">
                    <?php foreach ($coursPopulaires as $cours): ?>
                    <div class="flex items-center justify-between">
                        <div class="flex-1">
                            <h3 class="font-medium text-slate-900">
                                <?php echo Security::escapeOutput($cours['titre']); ?>
                            </h3>
                            <p class="text-sm text-slate-500">
                                <?php echo $cours['nb_etudiants']; ?> étudiants
                            </p>
                        </div>
                        <div class="w-32">
                            <div class="flex items-center">
                                <div class="flex-1 bg-slate-200 rounded-full h-2">
                                    <div class="bg-indigo-600 h-2 rounded-full" 
                                         style="width: <?php echo $cours['progression_moyenne'] ?? 0; ?>%"></div>
                                </div>
                                <span class="ml-2 text-sm text-slate-600">
                                    <?php echo round($cours['progression_moyenne'] ?? 0); ?>%
                                </span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tableau de performances -->
        <div class="card mt-8">
            <h2 class="text-xl font-bold text-slate-900 mb-6">Performance par cours</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="border-b border-slate-200">
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Cours</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Étudiants</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Progression moy.</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Taux de complétion</th>
                            <th class="text-left py-3 px-4 font-medium text-slate-900">Note moyenne</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($coursPopulaires)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-8 text-slate-500">
                                Aucune donnée disponible
                            </td>
                        </tr>
                        <?php else: ?>
                            <?php foreach ($coursPopulaires as $cours): ?>
                            <tr class="border-b border-slate-100 hover:bg-slate-50">
                                <td class="py-3 px-4 font-medium text-slate-900">
                                    <?php echo Security::escapeOutput($cours['titre']); ?>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    <?php echo $cours['nb_etudiants']; ?>
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center">
                                        <div class="w-24 bg-slate-200 rounded-full h-2">
                                            <div class="bg-emerald-500 h-2 rounded-full" 
                                                 style="width: <?php echo $cours['progression_moyenne'] ?? 0; ?>%"></div>
                                        </div>
                                        <span class="ml-2 text-sm text-slate-600">
                                            <?php echo round($cours['progression_moyenne'] ?? 0); ?>%
                                        </span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    -
                                </td>
                                <td class="py-3 px-4 text-slate-600">
                                    -
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>