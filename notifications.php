<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'models/Notification.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$notificationModel = new Notification();
$userId = SessionManager::getUserId();

// Gestion des actions
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'mark_read' && Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $notificationId = $_POST['notification_id'] ?? null;
        if ($notificationId) {
            $notificationModel->markAsRead($notificationId, $userId);
        }
    } elseif ($action === 'mark_all_read' && Security::verifyCSRFToken($_POST[CSRF_TOKEN_NAME] ?? '')) {
        $notificationModel->markAllAsRead($userId);
    }
}

// Récupérer les notifications
$notifications = $notificationModel->getUserNotifications($userId, 50);
$unreadCount = $notificationModel->getUnreadCount($userId);

$pageTitle = 'Notifications - I-Tatitra';
?>

<?php include 'views/layouts/header.php'; ?>

<main class="min-h-screen bg-slate-50 py-8">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <!-- En-tête -->
        <div class="mb-8">
            <div class="flex items-center justify-between mb-6">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900">Notifications</h1>
                    <p class="text-slate-600 mt-2">
                        <?php if ($unreadCount > 0): ?>
                        Vous avez <?php echo $unreadCount; ?> notification<?php echo $unreadCount > 1 ? 's' : ''; ?> non lue<?php echo $unreadCount > 1 ? 's' : ''; ?>
                        <?php else: ?>
                        Toutes vos notifications sont à jour
                        <?php endif; ?>
                    </p>
                </div>
                
                <div class="flex space-x-3">
                    <?php if ($unreadCount > 0): ?>
                    <form method="POST" action="?action=mark_all_read" class="inline">
                        <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                        <button type="submit" class="btn-secondary">
                            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                            </svg>
                            Tout marquer comme lu
                        </button>
                    </form>
                    <?php endif; ?>
                    
                    <a href="dashboard.php" class="btn-outline">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        Retour au tableau de bord
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Liste des notifications -->
        <?php if ($notifications): ?>
        <div class="space-y-4">
            <?php foreach ($notifications as $notification): ?>
            <div class="card <?php echo !$notification['lue'] ? 'border-l-4 border-l-indigo-500 bg-indigo-50' : ''; ?> hover:shadow-xl transition-all duration-200">
                <div class="flex items-start justify-between">
                    <div class="flex items-start space-x-4 flex-1">
                        <!-- Icône -->
                        <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0 <?php echo $notification['lue'] ? 'bg-slate-100' : 'bg-indigo-100'; ?>">
                            <?php
                            $iconColor = $notification['lue'] ? 'text-slate-600' : 'text-indigo-600';
                            switch ($notification['type']) {
                                case 'badge':
                                    echo '<svg class="w-5 h-5 ' . $iconColor . '" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>';
                                    break;
                                case 'exam':
                                    echo '<svg class="w-5 h-5 ' . $iconColor . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>';
                                    break;
                                case 'course':
                                    echo '<svg class="w-5 h-5 ' . $iconColor . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>';
                                    break;
                                default:
                                    echo '<svg class="w-5 h-5 ' . $iconColor . '" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>';
                            }
                            ?>
                        </div>
                        
                        <!-- Contenu -->
                        <div class="flex-1 min-w-0">
                            <h3 class="font-semibold text-slate-900 <?php echo !$notification['lue'] ? 'text-indigo-900' : ''; ?>">
                                <?php echo Security::escapeOutput($notification['titre']); ?>
                            </h3>
                            <?php if ($notification['message']): ?>
                            <p class="text-slate-600 mt-1 <?php echo !$notification['lue'] ? 'text-indigo-700' : ''; ?>">
                                <?php echo Security::escapeOutput($notification['message']); ?>
                            </p>
                            <?php endif; ?>
                            <div class="flex items-center space-x-4 mt-2 text-xs text-slate-500">
                                <span><?php echo date('d/m/Y à H:i', strtotime($notification['created_at'])); ?></span>
                                <?php if (!$notification['lue']): ?>
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                                    Nouveau
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Actions -->
                    <div class="flex items-center space-x-2 ml-4">
                        <?php if (!$notification['lue']): ?>
                        <form method="POST" action="?action=mark_read" class="inline">
                            <input type="hidden" name="<?php echo CSRF_TOKEN_NAME; ?>" value="<?php echo Security::generateCSRFToken(); ?>">
                            <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                            <button type="submit" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium">
                                Marquer comme lu
                            </button>
                        </form>
                        <?php endif; ?>
                        
                        <?php if (isset($notification['data']) && $notification['data']): ?>
                        <?php $data = json_decode($notification['data'], true); ?>
                        <?php if (isset($data['action_url'])): ?>
                        <a href="<?php echo Security::escapeOutput($data['action_url']); ?>" class="text-indigo-600 hover:text-indigo-700 text-sm font-medium">
                            Voir →
                        </a>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <div class="mt-8 flex justify-center">
            <nav class="flex items-center space-x-2">
                <button class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700 disabled:opacity-50" disabled>
                    Précédent
                </button>
                <span class="px-3 py-2 text-sm bg-indigo-500 text-white rounded-lg">1</span>
                <button class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">
                    2
                </button>
                <button class="px-3 py-2 text-sm text-slate-500 hover:text-slate-700">
                    Suivant
                </button>
            </nav>
        </div>
        
        <?php else: ?>
        <!-- État vide -->
        <div class="card text-center py-12">
            <svg class="w-16 h-16 text-slate-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-5-5V6a4 4 0 00-8 0v6l-5 5h5m10 0v1a3 3 0 01-6 0v-1m6 0H9"/>
            </svg>
            <h3 class="text-lg font-medium text-slate-900 mb-2">Aucune notification</h3>
            <p class="text-slate-600 mb-6">Vous n'avez pas encore de notifications</p>
            <a href="dashboard.php" class="btn-primary">
                Retour au tableau de bord
            </a>
        </div>
        <?php endif; ?>
    </div>
</main>

<?php include 'views/layouts/footer.php'; ?>