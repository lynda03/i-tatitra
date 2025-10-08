<?php
session_start();
require_once 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$pdo = Database::getInstance()->getConnection();
$userId = $_SESSION['user_id'];
$message = $_SESSION['message'] ?? '';
$error = $_SESSION['error'] ?? '';
unset($_SESSION['message'], $_SESSION['error']);

// Récupérer les devoirs disponibles pour l'étudiant
$sql = "SELECT 
    a.*,
    l.titre as lesson_title,
    c.nom as course_name,
    u.nom as instructor_name,
    sub.id as submission_id,
    sub.status as submission_status,
    sub.score,
    sub.submitted_at,
    CASE 
        WHEN a.due_date < NOW() THEN 'overdue'
        WHEN DATEDIFF(a.due_date, NOW()) <= 3 THEN 'urgent'
        ELSE 'normal'
    END as urgency
FROM assignments a
INNER JOIN lecons l ON a.lesson_id = l.id
INNER JOIN cours c ON l.cours_id = c.id
INNER JOIN cours_inscriptions ci ON c.id = ci.cours_id AND ci.user_id = ?
INNER JOIN users u ON a.instructor_id = u.id
LEFT JOIN assignment_submissions sub ON a.id = sub.assignment_id AND sub.student_id = ?
WHERE a.is_published = 1
ORDER BY a.due_date ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute([$userId, $userId]);
$assignments = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Devoirs - I-Tatitra</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/header.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <!-- Messages -->
        <?php if ($message): ?>
            <div class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 mb-6">
                <p class="font-bold">Succès</p>
                <p><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6">
                <p class="font-bold">Erreur</p>
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>

        <!-- En-tête -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h1 class="text-3xl font-bold text-gray-800 mb-4">
                <i class="fas fa-tasks mr-3"></i>Mes Devoirs
            </h1>
            <p class="text-gray-600">Gérez vos devoirs et soumissions</p>
        </div>

        <!-- Statistiques -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
            <?php
            $stats = [
                'total' => count($assignments),
                'pending' => count(array_filter($assignments, fn($a) => !$a['submission_status'] || $a['submission_status'] == 'draft')),
                'submitted' => count(array_filter($assignments, fn($a) => in_array($a['submission_status'], ['submitted', 'grading', 'graded']))),
                'overdue' => count(array_filter($assignments, fn($a) => $a['urgency'] == 'overdue' && (!$a['submission_status'] || $a['submission_status'] == 'draft')))
            ];
            ?>
            
            <div class="bg-blue-500 text-white rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-blue-100">Total</p>
                        <p class="text-3xl font-bold"><?php echo $stats['total']; ?></p>
                    </div>
                    <i class="fas fa-clipboard-list text-4xl opacity-50"></i>
                </div>
            </div>

            <div class="bg-yellow-500 text-white rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100">En attente</p>
                        <p class="text-3xl font-bold"><?php echo $stats['pending']; ?></p>
                    </div>
                    <i class="fas fa-clock text-4xl opacity-50"></i>
                </div>
            </div>

            <div class="bg-green-500 text-white rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-green-100">Soumis</p>
                        <p class="text-3xl font-bold"><?php echo $stats['submitted']; ?></p>
                    </div>
                    <i class="fas fa-check-circle text-4xl opacity-50"></i>
                </div>
            </div>

            <div class="bg-red-500 text-white rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100">En retard</p>
                        <p class="text-3xl font-bold"><?php echo $stats['overdue']; ?></p>
                    </div>
                    <i class="fas fa-exclamation-triangle text-4xl opacity-50"></i>
                </div>
            </div>
        </div>

        <!-- Liste des devoirs -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6 border-b">
                <h2 class="text-xl font-semibold text-gray-800">
                    <i class="fas fa-list mr-2"></i>Liste des devoirs
                </h2>
            </div>

            <?php if (empty($assignments)): ?>
                <div class="p-12 text-center">
                    <i class="fas fa-clipboard-check text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-500">Aucun devoir disponible pour le moment</p>
                </div>
            <?php else: ?>
                <div class="divide-y">
                    <?php foreach ($assignments as $assignment): 
                        $dueDate = new DateTime($assignment['due_date']);
                        $now = new DateTime();
                        $daysLeft = $now->diff($dueDate)->days;
                        $isOverdue = $dueDate < $now;
                        
                        // Déterminer le statut et la couleur
                        $statusConfig = [
                            'draft' => ['label' => 'Brouillon', 'color' => 'gray', 'icon' => 'edit'],
                            'submitted' => ['label' => 'Soumis', 'color' => 'blue', 'icon' => 'paper-plane'],
                            'grading' => ['label' => 'En correction', 'color' => 'yellow', 'icon' => 'hourglass-half'],
                            'graded' => ['label' => 'Noté', 'color' => 'green', 'icon' => 'check-double'],
                            'returned' => ['label' => 'Retourné', 'color' => 'purple', 'icon' => 'undo'],
                            null => ['label' => 'Non commencé', 'color' => 'gray', 'icon' => 'circle']
                        ];
                        
                        $status = $statusConfig[$assignment['submission_status']] ?? $statusConfig[null];
                    ?>
                        <div class="p-6 hover:bg-gray-50 transition-colors">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <div class="flex items-start">
                                        <div class="flex-shrink-0 mr-4">
                                            <div class="w-12 h-12 bg-<?php echo $assignment['urgency'] == 'overdue' ? 'red' : ($assignment['urgency'] == 'urgent' ? 'yellow' : 'blue'); ?>-100 rounded-full flex items-center justify-center">
                                                <i class="fas fa-file-alt text-<?php echo $assignment['urgency'] == 'overdue' ? 'red' : ($assignment['urgency'] == 'urgent' ? 'yellow' : 'blue'); ?>-600"></i>
                                            </div>
                                        </div>
                                        
                                        <div class="flex-1">
                                            <h3 class="text-lg font-semibold text-gray-800 mb-1">
                                                <?php echo htmlspecialchars($assignment['title']); ?>
                                            </h3>
                                            
                                            <div class="flex items-center gap-4 text-sm text-gray-600 mb-2">
                                                <span>
                                                    <i class="fas fa-book mr-1"></i>
                                                    <?php echo htmlspecialchars($assignment['course_name']); ?>
                                                </span>
                                                <span>
                                                    <i class="fas fa-graduation-cap mr-1"></i>
                                                    <?php echo htmlspecialchars($assignment['lesson_title']); ?>
                                                </span>
                                                <span>
                                                    <i class="fas fa-user-tie mr-1"></i>
                                                    <?php echo htmlspecialchars($assignment['instructor_name']); ?>
                                                </span>
                                            </div>
                                            
                                            <?php if ($assignment['description']): ?>
                                                <p class="text-gray-600 mb-3">
                                                    <?php echo htmlspecialchars(substr($assignment['description'], 0, 150)); ?>...
                                                </p>
                                            <?php endif; ?>
                                            
                                            <div class="flex items-center gap-6">
                                                <!-- Date limite -->
                                                <div class="flex items-center">
                                                    <i class="fas fa-calendar-alt mr-2 text-<?php echo $isOverdue ? 'red' : 'gray'; ?>-500"></i>
                                                    <span class="text-sm <?php echo $isOverdue ? 'text-red-600 font-semibold' : 'text-gray-600'; ?>">
                                                        <?php if ($isOverdue): ?>
                                                            En retard de <?php echo $daysLeft; ?> jour(s)
                                                        <?php else: ?>
                                                            <?php echo $daysLeft == 0 ? "Aujourd'hui" : ($daysLeft == 1 ? "Demain" : "Dans $daysLeft jours"); ?>
                                                            (<?php echo $dueDate->format('d/m/Y H:i'); ?>)
                                                        <?php endif; ?>
                                                    </span>
                                                </div>
                                                
                                                <!-- Statut -->
                                                <div class="flex items-center">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-<?php echo $status['color']; ?>-100 text-<?php echo $status['color']; ?>-800">
                                                        <i class="fas fa-<?php echo $status['icon']; ?> mr-1"></i>
                                                        <?php echo $status['label']; ?>
                                                    </span>
                                                </div>
                                                
                                                <!-- Score -->
                                                <?php if ($assignment['score'] !== null): ?>
                                                    <div class="flex items-center">
                                                        <i class="fas fa-star mr-2 text-yellow-500"></i>
                                                        <span class="text-sm font-semibold">
                                                            <?php echo $assignment['score']; ?>/<?php echo $assignment['max_score']; ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Actions -->
                                <div class="flex items-center gap-2 ml-4">
                                    <?php if ($assignment['submission_status'] == 'graded'): ?>
                                        <a href="view-feedback.php?id=<?php echo $assignment['submission_id']; ?>" 
                                           class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 transition-colors">
                                            <i class="fas fa-comments mr-2"></i>Voir feedback
                                        </a>
                                    <?php elseif ($assignment['submission_status'] == 'submitted' || $assignment['submission_status'] == 'grading'): ?>
                                        <a href="view-submission.php?id=<?php echo $assignment['submission_id']; ?>" 
                                           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors">
                                            <i class="fas fa-eye mr-2"></i>Voir soumission
                                        </a>
                                    <?php elseif (!$isOverdue || $assignment['allow_late_submission']): ?>
                                        <a href="submit-assignment.php?id=<?php echo $assignment['id']; ?>" 
                                           class="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors">
                                            <i class="fas fa-upload mr-2"></i>
                                            <?php echo $assignment['submission_status'] == 'draft' ? 'Continuer' : 'Soumettre'; ?>
                                        </a>
                                    <?php endif; ?>
                                    
                                    <a href="assignment-details.php?id=<?php echo $assignment['id']; ?>" 
                                       class="px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition-colors">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
</body>
</html>
