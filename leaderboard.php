<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();

// Récupérer le classement depuis la base de données
$db = Database::getInstance();
try {
    $sql = "SELECT u.id, u.prenom, u.nom, u.email,
                   ug.level, ug.points, ug.daily_streak,
                   COUNT(es.id) as total_exams,
                   AVG(es.score) as avg_score
            FROM utilisateurs u
            LEFT JOIN user_gamification ug ON u.id = ug.user_id
            LEFT JOIN exam_sessions es ON u.id = es.user_id AND es.status = 'completed'
            WHERE u.actif = 1
            GROUP BY u.id, u.prenom, u.nom, u.email, ug.level, ug.points, ug.daily_streak
            ORDER BY ug.points DESC, ug.level DESC
            LIMIT 50";
    $stmt = $db->query($sql);
    $leaderboard = $stmt->fetchAll();
} catch (Exception $e) {
    $leaderboard = [];
    error_log("Erreur récupération classement: " . $e->getMessage());
}

// Trouver la position de l'utilisateur actuel
$userRank = null;
foreach ($leaderboard as $index => $user) {
    if ($user['id'] == $userId) {
        $userRank = $index + 1;
        break;
    }
}

$pageTitle = 'Classement - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Classement</h1>
                    <p class="text-slate-600 mt-2">Comparez vos performances avec les autres apprenants</p>
                </div>

                <?php if ($userRank): ?>
                <div class="text-center">
                    <div class="text-sm text-slate-600">Votre rang</div>
                    <div class="text-2xl font-bold text-primary-600">#<?php echo $userRank; ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Top 3 -->
        <?php if (count($leaderboard) >= 3): ?>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-12">
            <!-- 2ème place -->
            <div class="order-2 md:order-1 card text-center pt-8">
                <div class="relative">
                    <div class="w-20 h-20 bg-slate-400 rounded-full mx-auto mb-4 flex items-center justify-center text-white text-2xl font-bold">
                        <?php echo strtoupper(substr($leaderboard[1]['prenom'], 0, 1) . substr($leaderboard[1]['nom'], 0, 1)); ?>
                    </div>
                    <div class="absolute -top-2 -right-2 w-8 h-8 bg-slate-400 rounded-full flex items-center justify-center text-white font-bold">2</div>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-1">
                    <?php echo Security::escapeOutput($leaderboard[1]['prenom'] . ' ' . $leaderboard[1]['nom']); ?>
                </h3>
                <div class="text-slate-600 text-sm mb-3">Niveau <?php echo $leaderboard[1]['level'] ?? 1; ?></div>
                <div class="text-2xl font-bold text-slate-600 mb-2"><?php echo number_format($leaderboard[1]['points'] ?? 0); ?> pts</div>
                <div class="text-xs text-slate-500">
                    <?php echo $leaderboard[1]['total_exams'] ?? 0; ?> examens •
                    <?php echo round($leaderboard[1]['avg_score'] ?? 0, 1); ?>/40 moy.
                </div>
            </div>

            <!-- 1ère place -->
            <div class="order-1 md:order-2 card text-center pt-6 transform scale-105 border-2 border-yellow-300 bg-gradient-to-b from-yellow-50 to-white">
                <div class="relative">
                    <div class="w-24 h-24 bg-yellow-500 rounded-full mx-auto mb-4 flex items-center justify-center text-white text-3xl font-bold shadow-lg">
                        <?php echo strtoupper(substr($leaderboard[0]['prenom'], 0, 1) . substr($leaderboard[0]['nom'], 0, 1)); ?>
                    </div>
                    <div class="absolute -top-3 -right-3 w-10 h-10 bg-yellow-500 rounded-full flex items-center justify-center text-white font-bold text-lg shadow-lg">1</div>
                    <div class="absolute -top-8 left-1/2 transform -translate-x-1/2">
                        <svg class="w-8 h-8 text-yellow-500" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
                        </svg>
                    </div>
                </div>
                <h3 class="text-xl font-bold text-slate-900 mb-1">
                    <?php echo Security::escapeOutput($leaderboard[0]['prenom'] . ' ' . $leaderboard[0]['nom']); ?>
                </h3>
                <div class="text-yellow-600 font-medium mb-3">Champion • Niveau <?php echo $leaderboard[0]['level'] ?? 1; ?></div>
                <div class="text-3xl font-bold text-yellow-600 mb-2"><?php echo number_format($leaderboard[0]['points'] ?? 0); ?> pts</div>
                <div class="text-sm text-slate-600">
                    <?php echo $leaderboard[0]['total_exams'] ?? 0; ?> examens •
                    <?php echo round($leaderboard[0]['avg_score'] ?? 0, 1); ?>/40 moy.
                </div>
            </div>

            <!-- 3ème place -->
            <div class="order-3 card text-center pt-8">
                <div class="relative">
                    <div class="w-20 h-20 bg-orange-500 rounded-full mx-auto mb-4 flex items-center justify-center text-white text-2xl font-bold">
                        <?php echo strtoupper(substr($leaderboard[2]['prenom'], 0, 1) . substr($leaderboard[2]['nom'], 0, 1)); ?>
                    </div>
                    <div class="absolute -top-2 -right-2 w-8 h-8 bg-orange-500 rounded-full flex items-center justify-center text-white font-bold">3</div>
                </div>
                <h3 class="text-lg font-semibold text-slate-900 mb-1">
                    <?php echo Security::escapeOutput($leaderboard[2]['prenom'] . ' ' . $leaderboard[2]['nom']); ?>
                </h3>
                <div class="text-slate-600 text-sm mb-3">Niveau <?php echo $leaderboard[2]['level'] ?? 1; ?></div>
                <div class="text-2xl font-bold text-orange-500 mb-2"><?php echo number_format($leaderboard[2]['points'] ?? 0); ?> pts</div>
                <div class="text-xs text-slate-500">
                    <?php echo $leaderboard[2]['total_exams'] ?? 0; ?> examens •
                    <?php echo round($leaderboard[2]['avg_score'] ?? 0, 1); ?>/40 moy.
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Classement complet -->
        <div class="card">
            <div class="px-6 py-4 border-b border-slate-200">
                <h2 class="text-xl font-semibold text-slate-900">Classement général</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Rang</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Apprenant</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Niveau</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Points</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Séquence</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Examens</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-slate-500 uppercase tracking-wider">Moyenne</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-slate-200">
                        <?php foreach ($leaderboard as $index => $user): ?>
                        <tr class="hover:bg-slate-50 <?php echo $user['id'] == $userId ? 'bg-primary-50 border-primary-200' : ''; ?>">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <?php if ($index < 3): ?>
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white font-bold text-sm
                                        <?php echo $index == 0 ? 'bg-yellow-500' : ($index == 1 ? 'bg-slate-400' : 'bg-orange-500'); ?>">
                                        <?php echo $index + 1; ?>
                                    </div>
                                    <?php else: ?>
                                    <div class="text-slate-600 font-medium"><?php echo $index + 1; ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <div class="w-10 h-10 bg-primary-500 rounded-full flex items-center justify-center text-white font-medium text-sm mr-4">
                                        <?php echo strtoupper(substr($user['prenom'], 0, 1) . substr($user['nom'], 0, 1)); ?>
                                    </div>
                                    <div>
                                        <div class="text-sm font-medium text-slate-900">
                                            <?php echo Security::escapeOutput($user['prenom'] . ' ' . $user['nom']); ?>
                                            <?php if ($user['id'] == $userId): ?>
                                            <span class="ml-2 text-xs bg-primary-100 text-primary-800 px-2 py-1 rounded-full">Vous</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-secondary-100 text-secondary-800">
                                    Niveau <?php echo $user['level'] ?? 1; ?>
                                </span>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm font-bold text-slate-900"><?php echo number_format($user['points'] ?? 0); ?> pts</div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-slate-600">
                                    <?php echo $user['daily_streak'] ?? 0; ?> jour<?php echo ($user['daily_streak'] ?? 0) > 1 ? 's' : ''; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-slate-600"><?php echo $user['total_exams'] ?? 0; ?></div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="text-sm text-slate-600"><?php echo round($user['avg_score'] ?? 0, 1); ?>/40</div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>