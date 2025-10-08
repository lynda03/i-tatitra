<?php
session_start();
require_once '../config/constants.php';
require_once '../config/database.php';

// Vérifier si l'utilisateur est connecté, sinon simuler une connexion pour le développement
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
    $_SESSION['user_name'] = 'Jean Instructeur';
    $_SESSION['role'] = 'instructeur';
}

$userId = $_SESSION['user_id'];

// Fonction helper pour échapper les sorties HTML
function escapeOutput($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}
$pageTitle = 'Tableau de Bord Analytique - I-Tatitra';
$showNavigation = true;

$db = Database::getInstance();

// Période sélectionnée (par défaut: 30 derniers jours)
$period = isset($_GET['period']) ? $_GET['period'] : '30';
$startDate = date('Y-m-d', strtotime("-{$period} days"));
$endDate = date('Y-m-d');

// Statistiques générales
try {
    // Nombre total de cours
    // Note: La table cours n'a pas de colonne instructeur_id, on utilise une approche différente
    $sql = "SELECT COUNT(DISTINCT cf.id) as total FROM cours_formations cf WHERE cf.instructeur_id = ?";
    $stmt = $db->query($sql, [$userId]);
    $totalCourses = $stmt->fetch()['total'];
    
    // Nombre total d'étudiants
    $sql = "SELECT COUNT(DISTINCT ic.user_id) as total 
            FROM cours_inscriptions ic 
            JOIN cours_formations cf ON ic.cours_id = cf.id 
            WHERE cf.instructeur_id = ?";
    $stmt = $db->query($sql, [$userId]);
    $totalStudents = $stmt->fetch()['total'];
    
    // Nombre total de leçons  
    $sql = "SELECT COUNT(l.id) as total 
            FROM lecons l 
            JOIN chapitres ch ON l.chapitre_id = ch.id
            JOIN cours_formations cf ON ch.formation_id = cf.id 
            WHERE cf.instructeur_id = ?";
    $stmt = $db->query($sql, [$userId]);
    $totalLessons = $stmt->fetch()['total'];
    
    // Taux de complétion moyen
    $sql = "SELECT AVG(p.pourcentage) as avg_progress 
            FROM progression_cours p 
            JOIN cours_formations cf ON p.formation_id = cf.id 
            WHERE cf.instructeur_id = ?";
    $stmt = $db->query($sql, [$userId]);
    $avgCompletion = round($stmt->fetch()['avg_progress'] ?? 0, 1);
    
    // Statistiques par cours
    $sql = "SELECT 
            cf.id,
            cf.titre,
            cf.niveau,
            COUNT(DISTINCT ic.user_id) as students_count,
            AVG(p.pourcentage) as avg_progress,
            COUNT(DISTINCT l.id) as lessons_count,
            AVG(er.score) as avg_grade
            FROM cours_formations cf
            LEFT JOIN cours_inscriptions ic ON cf.id = ic.cours_id
            LEFT JOIN progression_cours p ON cf.id = p.formation_id
            LEFT JOIN chapitres ch ON ch.formation_id = cf.id
            LEFT JOIN lecons l ON l.chapitre_id = ch.id
            LEFT JOIN examens_resultats er ON er.user_id = ic.user_id
            WHERE cf.instructeur_id = ?
            GROUP BY cf.id
            ORDER BY students_count DESC";
    $stmt = $db->query($sql, [$userId]);
    $coursesStats = $stmt->fetchAll();
    
    // Activité récente (inscriptions sur la période)
    $sql = "SELECT DATE(ic.created_at) as date, COUNT(*) as count
            FROM cours_inscriptions ic
            JOIN cours_formations cf ON ic.cours_id = cf.id
            WHERE cf.instructeur_id = ? 
            AND ic.created_at >= ?
            GROUP BY DATE(ic.created_at)
            ORDER BY date";
    $stmt = $db->query($sql, [$userId, $startDate]);
    $enrollmentActivity = $stmt->fetchAll();
    
    // Top étudiants performants
    $sql = "SELECT 
            u.id,
            u.prenom,
            u.nom,
            AVG(p.pourcentage) as avg_progress,
            AVG(er.score) as avg_grade,
            COUNT(DISTINCT ic.cours_id) as courses_count
            FROM utilisateurs u
            JOIN cours_inscriptions ic ON u.id = ic.user_id
            JOIN cours_formations cf ON ic.cours_id = cf.id
            LEFT JOIN progression_cours p ON u.id = p.user_id AND p.formation_id = cf.id
            LEFT JOIN examens_resultats er ON er.user_id = u.id
            WHERE cf.instructeur_id = ?
            GROUP BY u.id
            HAVING avg_progress > 0 OR avg_grade > 0
            ORDER BY avg_progress DESC, avg_grade DESC
            LIMIT 10";
    $stmt = $db->query($sql, [$userId]);
    $topStudents = $stmt->fetchAll();
    
    // Taux de réussite par niveau
    $sql = "SELECT 
            cf.niveau,
            COUNT(DISTINCT ic.user_id) as total_students,
            COUNT(DISTINCT CASE WHEN p.pourcentage >= 100 THEN ic.user_id END) as completed_students
            FROM cours_formations cf
            JOIN cours_inscriptions ic ON cf.id = ic.cours_id
            LEFT JOIN progression_cours p ON cf.id = p.formation_id AND ic.user_id = p.user_id
            WHERE cf.instructeur_id = ?
            GROUP BY cf.niveau";
    $stmt = $db->query($sql, [$userId]);
    $levelStats = $stmt->fetchAll();
    
} catch (Exception $e) {
    error_log("Erreur analytics: " . $e->getMessage());
    // Valeurs par défaut
    $totalCourses = 0;
    $totalStudents = 0;
    $totalLessons = 0;
    $avgCompletion = 0;
    $coursesStats = [];
    $enrollmentActivity = [];
    $topStudents = [];
    $levelStats = [];
}

// Préparer les données pour les graphiques
$chartLabels = [];
$chartData = [];
foreach ($enrollmentActivity as $activity) {
    $chartLabels[] = date('d/m', strtotime($activity['date']));
    $chartData[] = $activity['count'];
}

include '../views/layouts/header.php';
?>

<style>
    .stat-card {
        transition: transform 0.2s, box-shadow 0.2s;
    }
    .stat-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 25px rgba(0,0,0,0.1);
    }
    .progress-ring {
        transform: rotate(-90deg);
    }
</style>

<main class="bg-gradient-to-b from-purple-50 to-white">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- En-tête -->
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between">
                <div>
                    <h1 class="text-3xl font-bold text-gray-900">Tableau de Bord Analytique</h1>
                    <p class="text-gray-600 mt-2">Analysez les performances de vos cours et étudiants</p>
                </div>
                
                <!-- Sélecteur de période -->
                <div class="mt-4 md:mt-0">
                    <select onchange="changePeriod(this.value)" class="px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500">
                        <option value="7" <?php echo $period == '7' ? 'selected' : ''; ?>>7 derniers jours</option>
                        <option value="30" <?php echo $period == '30' ? 'selected' : ''; ?>>30 derniers jours</option>
                        <option value="90" <?php echo $period == '90' ? 'selected' : ''; ?>>3 derniers mois</option>
                        <option value="365" <?php echo $period == '365' ? 'selected' : ''; ?>>Cette année</option>
                    </select>
                </div>
            </div>
        </div>
        
        <!-- Cartes de statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-6">
            <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Cours</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo $totalCourses; ?></p>
                        <p class="text-xs text-green-600 mt-2">
                            <i class="fas fa-arrow-up mr-1"></i>Actifs
                        </p>
                    </div>
                    <div class="p-4 bg-purple-100 rounded-full">
                        <i class="fas fa-book text-2xl text-purple-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Étudiants</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo $totalStudents; ?></p>
                        <p class="text-xs text-blue-600 mt-2">
                            <i class="fas fa-users mr-1"></i>Inscrits
                        </p>
                    </div>
                    <div class="p-4 bg-blue-100 rounded-full">
                        <i class="fas fa-user-graduate text-2xl text-blue-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Total Leçons</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo $totalLessons; ?></p>
                        <p class="text-xs text-yellow-600 mt-2">
                            <i class="fas fa-chalkboard-teacher mr-1"></i>Créées
                        </p>
                    </div>
                    <div class="p-4 bg-yellow-100 rounded-full">
                        <i class="fas fa-video text-2xl text-yellow-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card bg-white rounded-xl shadow-sm p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-sm text-gray-600">Taux Complétion</p>
                        <p class="text-3xl font-bold text-gray-900 mt-2"><?php echo $avgCompletion; ?>%</p>
                        <p class="text-xs text-green-600 mt-2">
                            <i class="fas fa-chart-line mr-1"></i>Moyenne
                        </p>
                    </div>
                    <div class="relative w-16 h-16">
                        <svg class="w-16 h-16">
                            <circle cx="32" cy="32" r="28" stroke="#e5e7eb" stroke-width="4" fill="none"></circle>
                            <circle cx="32" cy="32" r="28" stroke="#10b981" stroke-width="4" fill="none"
                                    stroke-dasharray="<?php echo 176 * $avgCompletion / 100; ?> 176"
                                    class="progress-ring"></circle>
                        </svg>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Graphiques et tableaux -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Graphique d'activité -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Nouvelles Inscriptions</h2>
                <canvas id="enrollmentChart" height="200"></canvas>
            </div>
            
            <!-- Répartition par niveau -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h2 class="text-lg font-semibold text-gray-900 mb-4">Taux de Réussite par Niveau</h2>
                <canvas id="levelChart" height="200"></canvas>
            </div>
        </div>
        
        <!-- Tableau des cours -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden mb-6">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Performance des Cours</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Cours</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Niveau</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Étudiants</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Leçons</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Progression Moy.</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Note Moy.</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($coursesStats as $course): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-medium text-gray-900">
                                    <?php echo escapeOutput($course['titre']); ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php 
                                    echo $course['niveau'] === 'debutant' ? 'bg-green-100 text-green-800' : 
                                        ($course['niveau'] === 'intermediaire' ? 'bg-yellow-100 text-yellow-800' : 
                                        'bg-red-100 text-red-800'); 
                                    ?>">
                                    <?php echo ucfirst($course['niveau']); ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">
                                <?php echo $course['students_count'] ?? 0; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">
                                <?php echo $course['lessons_count'] ?? 0; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <div class="flex items-center justify-center">
                                    <div class="w-20 bg-gray-200 rounded-full h-2 mr-2">
                                        <div class="bg-blue-600 h-2 rounded-full" style="width: <?php echo round($course['avg_progress'] ?? 0); ?>%"></div>
                                    </div>
                                    <span class="text-sm text-gray-600"><?php echo round($course['avg_progress'] ?? 0); ?>%</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                <?php if ($course['avg_grade']): ?>
                                    <span class="font-medium <?php echo $course['avg_grade'] >= 10 ? 'text-green-600' : 'text-red-600'; ?>">
                                        <?php echo round($course['avg_grade'], 1); ?>/20
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-400">N/A</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm">
                                <a href="manage-students.php?course_id=<?php echo $course['id']; ?>" 
                                   class="text-indigo-600 hover:text-indigo-900">
                                    <i class="fas fa-eye"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        
        <!-- Top étudiants -->
        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-gray-200">
                <h2 class="text-lg font-semibold text-gray-900">Top 10 Étudiants Performants</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Rang</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Étudiant</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Cours Suivis</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Progression Moy.</th>
                            <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Note Moy.</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php foreach ($topStudents as $index => $student): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($index < 3): ?>
                                    <span class="inline-flex items-center justify-center w-8 h-8 rounded-full 
                                        <?php 
                                        echo $index === 0 ? 'bg-yellow-100 text-yellow-800' : 
                                            ($index === 1 ? 'bg-gray-100 text-gray-800' : 
                                            'bg-orange-100 text-orange-800'); 
                                        ?>">
                                        <?php echo $index + 1; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-gray-600"><?php echo $index + 1; ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="flex-shrink-0 h-10 w-10">
                                        <div class="h-10 w-10 rounded-full bg-gradient-to-r from-purple-400 to-pink-600 flex items-center justify-center">
                                            <span class="text-white font-medium text-sm">
                                                <?php echo strtoupper(substr($student['prenom'], 0, 1) . substr($student['nom'], 0, 1)); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="ml-4">
                                        <div class="text-sm font-medium text-gray-900">
                                            <?php echo escapeOutput($student['prenom'] . ' ' . $student['nom']); ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center text-sm text-gray-500">
                                <?php echo $student['courses_count']; ?>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <span class="text-sm font-medium text-green-600">
                                    <?php echo round($student['avg_progress'] ?? 0, 1); ?>%
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                <?php if ($student['avg_grade']): ?>
                                    <span class="text-sm font-medium <?php echo $student['avg_grade'] >= 10 ? 'text-green-600' : 'text-orange-600'; ?>">
                                        <?php echo round($student['avg_grade'], 1); ?>/20
                                    </span>
                                <?php else: ?>
                                    <span class="text-sm text-gray-400">N/A</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
// Initialisation des graphiques une seule fois
(function() {
    // Éviter les réinitialisations multiples
    if (window.chartsInitialized) {
        return;
    }
    
    // Attendre que le DOM soit chargé
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCharts);
    } else {
        initCharts();
    }
    
    function initCharts() {
        // Vérifier si Chart.js est chargé
        if (typeof Chart === 'undefined') {
            console.error('Chart.js not loaded');
            return;
        }
        
        // Vérifier si les éléments existent
        const enrollmentCanvas = document.getElementById('enrollmentChart');
        const levelCanvas = document.getElementById('levelChart');
        
        if (!enrollmentCanvas || !levelCanvas) {
            console.error('Canvas elements not found');
            return;
        }
        
        // Détruire les graphiques existants s'ils existent
        Chart.helpers.each(Chart.instances, function(instance) {
            if (instance.canvas === enrollmentCanvas || instance.canvas === levelCanvas) {
                instance.destroy();
            }
        });
    
        // Données pour le graphique des inscriptions
        const chartLabels = <?php echo !empty($chartLabels) ? json_encode($chartLabels) : '[]'; ?>;
        const chartData = <?php echo !empty($chartData) ? json_encode($chartData) : '[]'; ?>;
    
        // Graphique des inscriptions
        if (enrollmentCanvas) {
            try {
                // Si pas de données, afficher un message
                if (chartLabels.length === 0) {
                    const ctx = enrollmentCanvas.getContext('2d');
                    ctx.font = '16px Arial';
                    ctx.fillStyle = '#666';
                    ctx.textAlign = 'center';
                    ctx.fillText('Aucune donnée disponible', enrollmentCanvas.width / 2, enrollmentCanvas.height / 2);
                } else {
                    const enrollmentChart = new Chart(enrollmentCanvas.getContext('2d'), {
                type: 'line',
                data: {
                    labels: chartLabels,
                    datasets: [{
                        label: 'Nouvelles inscriptions',
                        data: chartData,
                        borderColor: 'rgb(147, 51, 234)',
                        backgroundColor: 'rgba(147, 51, 234, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
                    });
                }
            } catch(e) {
                console.error('Error creating enrollment chart:', e);
            }
        }
    
        // Données pour le graphique des niveaux
        const levelData = {
            labels: [],
            completed: [],
            total: []
        };
        
        <?php if (!empty($levelStats)): ?>
            <?php foreach ($levelStats as $level): ?>
                <?php if (isset($level['niveau']) && !empty($level['niveau'])): ?>
                    levelData.labels.push('<?php echo addslashes(ucfirst($level['niveau'])); ?>');
                    levelData.completed.push(<?php echo isset($level['completed_students']) ? intval($level['completed_students']) : 0; ?>);
                    levelData.total.push(<?php echo isset($level['total_students']) ? intval($level['total_students']) : 0; ?>);
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
    
        // Graphique des niveaux
        if (levelCanvas) {
            try {
                // Si pas de données, afficher un message
                if (levelData.labels.length === 0) {
                    const ctx = levelCanvas.getContext('2d');
                    ctx.font = '16px Arial';
                    ctx.fillStyle = '#666';
                    ctx.textAlign = 'center';
                    ctx.fillText('Aucune donnée disponible', levelCanvas.width / 2, levelCanvas.height / 2);
                } else {
                    const levelChart = new Chart(levelCanvas.getContext('2d'), {
                type: 'bar',
                data: {
                    labels: levelData.labels,
                    datasets: [
                        {
                            label: 'Complété',
                            data: levelData.completed,
                            backgroundColor: 'rgba(16, 185, 129, 0.8)'
                        },
                        {
                            label: 'Total',
                            data: levelData.total,
                            backgroundColor: 'rgba(229, 231, 235, 0.8)'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: true
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1
                            }
                        }
                    }
                }
                    });
                }
            } catch(e) {
                console.error('Error creating level chart:', e);
            }
        }
    }
})();

// Fonction pour changer la période
function changePeriod(value) {
    window.location.href = 'analytics.php?period=' + value;
}

// Empêcher les boucles infinies
window.chartsInitialized = true;
</script>

<?php include '../views/layouts/footer.php'; ?>