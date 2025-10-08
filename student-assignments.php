<?php
require_once 'config/constants.php';
require_once 'config/database.php';
require_once 'config/session.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();

// Récupérer les devoirs depuis la base de données
$db = Database::getInstance();
try {
    $sql = "SELECT a.*, COUNT(asub.id) as submissions_count
            FROM assignments a
            LEFT JOIN assignment_submissions asub ON a.id = asub.assignment_id AND asub.user_id = ?
            WHERE a.status = 'published'
            GROUP BY a.id
            ORDER BY a.due_date ASC";
    $stmt = $db->query($sql, [$userId]);
    $assignments = $stmt->fetchAll();
} catch (Exception $e) {
    $assignments = [];
    error_log("Erreur récupération devoirs: " . $e->getMessage());
}

$pageTitle = 'Mes devoirs - I-Tatitra';
$showNavigation = true;
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">

        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Mes devoirs</h1>
                    <p class="text-slate-600 mt-2">Suivez vos devoirs et soumissions</p>
                </div>
            </div>

            <!-- Statistiques rapides -->
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-primary-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Total devoirs</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo count($assignments); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-secondary-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-secondary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">Terminés</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo count(array_filter($assignments, fn($a) => $a['submissions_count'] > 0)); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-accent-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-accent-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">En attente</p>
                            <p class="text-2xl font-bold text-slate-900"><?php echo count(array_filter($assignments, fn($a) => $a['submissions_count'] == 0)); ?></p>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="flex items-center">
                        <div class="w-12 h-12 bg-red-100 rounded-xl flex items-center justify-center">
                            <svg class="w-6 h-6 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z"/>
                            </svg>
                        </div>
                        <div class="ml-4">
                            <p class="text-sm text-slate-600">En retard</p>
                            <p class="text-2xl font-bold text-slate-900">0</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Liste des devoirs -->
        <div class="space-y-6">
            <?php if (!empty($assignments)): ?>
                <?php foreach ($assignments as $assignment): ?>
                <div class="card hover:shadow-xl transition-all duration-300">
                    <div class="flex items-start justify-between">
                        <div class="flex-1">
                            <div class="flex items-center space-x-3 mb-2">
                                <h3 class="text-xl font-semibold text-slate-900">
                                    <?php echo Security::escapeOutput($assignment['title']); ?>
                                </h3>
                                <?php if ($assignment['submissions_count'] > 0): ?>
                                <span class="badge badge-success">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                    </svg>
                                    Soumis
                                </span>
                                <?php else: ?>
                                <span class="badge badge-warning">
                                    <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    En attente
                                </span>
                                <?php endif; ?>
                            </div>

                            <p class="text-slate-600 mb-4">
                                <?php echo Security::escapeOutput($assignment['description']); ?>
                            </p>

                            <div class="flex items-center space-x-6 text-sm text-slate-500">
                                <span class="flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    Créé le <?php echo date('d/m/Y', strtotime($assignment['created_at'])); ?>
                                </span>
                                <span class="flex items-center">
                                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    À rendre le <?php echo date('d/m/Y', strtotime($assignment['due_date'])); ?>
                                </span>
                            </div>
                        </div>

                        <div class="ml-6 flex space-x-3">
                            <?php if ($assignment['submissions_count'] > 0): ?>
                            <a href="#" class="btn-outline">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                </svg>
                                Voir soumission
                            </a>
                            <?php else: ?>
                            <a href="#" class="btn-primary">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                                </svg>
                                Commencer
                            </a>
                            <?php endif; ?>

                            <a href="#" class="btn-outline">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                </svg>
                                Détails
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="card text-center py-12">
                    <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    <h3 class="text-xl font-semibold text-slate-700 mb-2">Aucun devoir disponible</h3>
                    <p class="text-slate-500">Vous n'avez actuellement aucun devoir à effectuer.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>
