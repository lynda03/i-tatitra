<?php
require_once 'config/constants.php';
require_once 'config/session.php';
require_once 'models/User.php';
require_once 'models/Cours.php';
require_once 'models/Gamification.php';
require_once 'utils/Security.php';

SessionManager::start();
SessionManager::requireAuth();

$userId = SessionManager::getUserId();
$coursModel = new Cours();
$gamification = new Gamification();

// Récupérer l'ID du cours
$courseId = isset($_GET['id']) ? intval($_GET['id']) : 0;
if (!$courseId) {
    header('Location: /I-Tatitra/dashboard.php');
    exit;
}

// Récupérer les informations du cours
$course = $coursModel->getById($courseId);
if (!$course) {
    $_SESSION['error'] = "Cours introuvable";
    header('Location: /I-Tatitra/dashboard.php');
    exit;
}

// Récupérer les chapitres et leçons
$chapters = $coursModel->getChapters($courseId);
$totalLessons = 0;
$completedLessons = 0;
$currentLessonId = isset($_GET['lesson']) ? intval($_GET['lesson']) : null;
$currentLesson = null;

// Structurer les données et calculer la progression
foreach ($chapters as &$chapter) {
    $chapter['lessons'] = $coursModel->getLessonsByChapter($chapter['id']);
    $totalLessons += count($chapter['lessons']);
    
    // Récupérer la progression de l'utilisateur pour ce chapitre
    $userProgress = $coursModel->getUserLessonProgress($userId, $chapter['id']);
    
    foreach ($chapter['lessons'] as &$lesson) {
        $lesson['completed'] = isset($userProgress[$lesson['id']]) && $userProgress[$lesson['id']]['completed'];
        if ($lesson['completed']) {
            $completedLessons++;
        }
        
        // Si pas de leçon courante, prendre la première non complétée
        if (!$currentLessonId && !$lesson['completed']) {
            $currentLessonId = $lesson['id'];
        }
        
        // Charger le contenu de la leçon courante
        if ($currentLessonId == $lesson['id']) {
            $currentLesson = $lesson;
            $currentLesson['chapter_title'] = $chapter['titre'];
            $currentLesson['chapter_id'] = $chapter['id'];
        }
    }
}

// Si pas de leçon courante, prendre la première
if (!$currentLesson && !empty($chapters[0]['lessons'])) {
    $currentLesson = $chapters[0]['lessons'][0];
    $currentLesson['chapter_title'] = $chapters[0]['titre'];
    $currentLesson['chapter_id'] = $chapters[0]['id'];
    $currentLessonId = $currentLesson['id'];
}

// Calculer la progression globale
$progressPercentage = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;

// Marquer la leçon comme vue
if ($currentLessonId) {
    $coursModel->markLessonAsViewed($userId, $currentLessonId);
}

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'complete_lesson') {
        $lessonId = intval($_POST['lesson_id']);
        $coursModel->markLessonAsCompleted($userId, $lessonId);
        
        // Attribuer des points
        $gamification->addPoints($userId, 10, 'lesson_completed', $lessonId);
        
        // Vérifier si le chapitre est complété
        $chapterId = intval($_POST['chapter_id']);
        if ($coursModel->isChapterCompleted($userId, $chapterId)) {
            $gamification->addPoints($userId, 50, 'chapter_completed', $chapterId);
        }
        
        // Vérifier si le cours est complété
        if ($coursModel->isCourseCompleted($userId, $courseId)) {
            $gamification->addPoints($userId, 200, 'course_completed', $courseId);
            $gamification->checkAndAwardBadge($userId, 'first_course');
        }
        
        // Rediriger vers la leçon suivante
        $nextLessonId = $_POST['next_lesson_id'] ?? null;
        if ($nextLessonId) {
            header("Location: /I-Tatitra/course-view.php?id=$courseId&lesson=$nextLessonId");
        } else {
            header("Location: /I-Tatitra/course-view.php?id=$courseId&completed=1");
        }
        exit;
    }
}

$pageTitle = $course['titre'] . ' - I-Tatitra';
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Security::escapeOutput($pageTitle); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="icon" type="image/jpeg" href="assets/images/logo.jpg">
    <style>
        .lesson-sidebar {
            height: calc(100vh - 4rem);
            overflow-y: auto;
        }
        .lesson-content {
            height: calc(100vh - 4rem);
            overflow-y: auto;
        }
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
        }
        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        .completed-check {
            @apply bg-green-500 text-white;
        }
        .current-lesson {
            @apply bg-indigo-50 border-l-4 border-indigo-600;
        }
        .lesson-item:hover {
            @apply bg-gray-50;
        }
        /* Animation de progression */
        @keyframes progress-fill {
            from { width: 0; }
            to { width: var(--progress); }
        }
        .progress-animated {
            animation: progress-fill 1s ease-out;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php include 'views/layouts/header.php'; ?>
    
    <div class="flex">
        <!-- Sidebar avec la liste des chapitres et leçons -->
        <aside class="w-80 bg-white shadow-lg lesson-sidebar">
            <!-- En-tête du cours -->
            <div class="p-4 border-b">
                <h2 class="font-bold text-lg text-gray-900"><?php echo Security::escapeOutput($course['titre']); ?></h2>
                <div class="mt-2">
                    <div class="flex justify-between text-sm text-gray-600 mb-1">
                        <span>Progression</span>
                        <span><?php echo $progressPercentage; ?>%</span>
                    </div>
                    <div class="w-full bg-gray-200 rounded-full h-2">
                        <div class="bg-indigo-600 h-2 rounded-full progress-animated" 
                             style="--progress: <?php echo $progressPercentage; ?>%; width: <?php echo $progressPercentage; ?>%"></div>
                    </div>
                </div>
            </div>
            
            <!-- Liste des chapitres et leçons -->
            <div class="p-4">
                <?php foreach ($chapters as $chapterIndex => $chapter): ?>
                <div class="mb-4">
                    <div class="flex items-center justify-between mb-2">
                        <h3 class="font-semibold text-gray-800">
                            Chapitre <?php echo $chapterIndex + 1; ?>
                        </h3>
                        <?php 
                        $chapterCompleted = array_filter($chapter['lessons'], function($l) { return $l['completed']; });
                        $chapterProgress = count($chapter['lessons']) > 0 ? count($chapterCompleted) / count($chapter['lessons']) * 100 : 0;
                        ?>
                        <span class="text-xs text-gray-500">
                            <?php echo count($chapterCompleted); ?>/<?php echo count($chapter['lessons']); ?>
                        </span>
                    </div>
                    <p class="text-sm text-gray-600 mb-3"><?php echo Security::escapeOutput($chapter['titre']); ?></p>
                    
                    <div class="space-y-1">
                        <?php foreach ($chapter['lessons'] as $lessonIndex => $lesson): ?>
                        <a href="/I-Tatitra/course-view.php?id=<?php echo $courseId; ?>&lesson=<?php echo $lesson['id']; ?>"
                           class="lesson-item flex items-center p-2 rounded-lg transition <?php echo $currentLessonId == $lesson['id'] ? 'current-lesson' : ''; ?>">
                            <div class="w-6 h-6 rounded-full border-2 mr-3 flex items-center justify-center
                                        <?php echo $lesson['completed'] ? 'completed-check border-green-500' : 'border-gray-300'; ?>">
                                <?php if ($lesson['completed']): ?>
                                <i class="fas fa-check text-xs"></i>
                                <?php else: ?>
                                <span class="text-xs text-gray-500"><?php echo $lessonIndex + 1; ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="flex-1">
                                <p class="text-sm <?php echo $currentLessonId == $lesson['id'] ? 'font-semibold' : ''; ?>">
                                    <?php echo Security::escapeOutput($lesson['titre']); ?>
                                </p>
                                <p class="text-xs text-gray-500">
                                    <i class="fas fa-clock"></i> <?php echo $lesson['duree_minutes']; ?> min
                                </p>
                            </div>
                            <?php if ($lesson['type_contenu'] == 'video'): ?>
                            <i class="fas fa-play-circle text-gray-400"></i>
                            <?php elseif ($lesson['type_contenu'] == 'quiz'): ?>
                            <i class="fas fa-question-circle text-gray-400"></i>
                            <?php elseif ($lesson['type_contenu'] == 'document'): ?>
                            <i class="fas fa-file-pdf text-gray-400"></i>
                            <?php else: ?>
                            <i class="fas fa-book-open text-gray-400"></i>
                            <?php endif; ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </aside>
        
        <!-- Contenu principal de la leçon -->
        <main class="flex-1 lesson-content">
            <?php if (isset($_GET['completed']) && $_GET['completed'] == 1): ?>
            <!-- Message de félicitations pour cours complété -->
            <div class="flex items-center justify-center h-full">
                <div class="text-center max-w-md">
                    <div class="mb-6">
                        <div class="w-32 h-32 bg-green-100 rounded-full flex items-center justify-center mx-auto">
                            <i class="fas fa-trophy text-6xl text-green-500"></i>
                        </div>
                    </div>
                    <h2 class="text-3xl font-bold text-gray-900 mb-4">Félicitations !</h2>
                    <p class="text-lg text-gray-600 mb-6">
                        Vous avez terminé le cours<br>
                        <strong><?php echo Security::escapeOutput($course['titre']); ?></strong>
                    </p>
                    <div class="bg-yellow-50 border border-yellow-200 rounded-lg p-4 mb-6">
                        <p class="text-yellow-800">
                            <i class="fas fa-star"></i>
                            Vous avez gagné <strong>200 points</strong> !
                        </p>
                    </div>
                    <div class="space-y-3">
                        <a href="/I-Tatitra/dashboard.php" class="block w-full bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition">
                            <i class="fas fa-home mr-2"></i>
                            Retour au tableau de bord
                        </a>
                        <a href="/I-Tatitra/courses.php" class="block w-full bg-gray-200 text-gray-800 px-6 py-3 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-graduation-cap mr-2"></i>
                            Explorer d'autres cours
                        </a>
                    </div>
                </div>
            </div>
            
            <?php elseif ($currentLesson): ?>
            <!-- Contenu de la leçon -->
            <div class="bg-white shadow-sm">
                <!-- En-tête de la leçon -->
                <div class="border-b px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-600 mb-1">
                                <?php echo Security::escapeOutput($currentLesson['chapter_title']); ?>
                            </p>
                            <h1 class="text-2xl font-bold text-gray-900">
                                <?php echo Security::escapeOutput($currentLesson['titre']); ?>
                            </h1>
                        </div>
                        <div class="flex items-center space-x-4">
                            <span class="text-sm text-gray-600">
                                <i class="fas fa-clock mr-1"></i>
                                <?php echo $currentLesson['duree_minutes']; ?> minutes
                            </span>
                            <?php if ($currentLesson['completed']): ?>
                            <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">
                                <i class="fas fa-check mr-1"></i>
                                Complétée
                            </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <!-- Contenu de la leçon -->
                <div class="p-8">
                    <?php if ($currentLesson['type_contenu'] == 'video'): ?>
                        <!-- Contenu vidéo -->
                        <?php if (strpos($currentLesson['contenu'], 'youtube.com') !== false || strpos($currentLesson['contenu'], 'youtu.be') !== false): ?>
                            <!-- YouTube embed -->
                            <?php 
                            $videoId = '';
                            if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([^&\n]+)/', $currentLesson['contenu'], $matches)) {
                                $videoId = $matches[1];
                            }
                            ?>
                            <div class="video-container mb-6">
                                <iframe src="https://www.youtube.com/embed/<?php echo $videoId; ?>" 
                                        frameborder="0" 
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                        allowfullscreen></iframe>
                            </div>
                        <?php else: ?>
                            <!-- Vidéo locale ou autre source -->
                            <video controls class="w-full rounded-lg mb-6">
                                <source src="<?php echo Security::escapeOutput($currentLesson['contenu']); ?>" type="video/mp4">
                                Votre navigateur ne supporte pas la lecture de vidéos.
                            </video>
                        <?php endif; ?>
                        
                    <?php elseif ($currentLesson['type_contenu'] == 'document'): ?>
                        <!-- Document PDF ou autre -->
                        <div class="bg-gray-50 rounded-lg p-6 mb-6">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center">
                                    <i class="fas fa-file-pdf text-red-500 text-3xl mr-4"></i>
                                    <div>
                                        <p class="font-semibold">Document disponible</p>
                                        <p class="text-sm text-gray-600">Cliquez pour télécharger ou visualiser</p>
                                    </div>
                                </div>
                                <a href="<?php echo Security::escapeOutput($currentLesson['contenu']); ?>" 
                                   target="_blank"
                                   class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                                    <i class="fas fa-download mr-2"></i>
                                    Télécharger
                                </a>
                            </div>
                        </div>
                        
                    <?php elseif ($currentLesson['type_contenu'] == 'quiz'): ?>
                        <!-- Quiz interactif -->
                        <div class="bg-indigo-50 rounded-lg p-6 mb-6">
                            <div class="flex items-center mb-4">
                                <i class="fas fa-question-circle text-indigo-600 text-2xl mr-3"></i>
                                <h3 class="text-lg font-semibold">Quiz d'évaluation</h3>
                            </div>
                            <p class="text-gray-700 mb-4">Testez vos connaissances sur ce chapitre</p>
                            <button onclick="startQuiz()" class="bg-indigo-600 text-white px-6 py-3 rounded-lg hover:bg-indigo-700 transition">
                                <i class="fas fa-play mr-2"></i>
                                Commencer le quiz
                            </button>
                        </div>
                        
                    <?php else: ?>
                        <!-- Contenu texte -->
                        <div class="prose max-w-none">
                            <?php echo nl2br(Security::escapeOutput($currentLesson['contenu'])); ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Notes personnelles -->
                    <div class="mt-8 border-t pt-8">
                        <h3 class="text-lg font-semibold mb-4">
                            <i class="fas fa-sticky-note text-yellow-500 mr-2"></i>
                            Notes personnelles
                        </h3>
                        <textarea id="lesson-notes" 
                                  class="w-full p-3 border rounded-lg resize-none" 
                                  rows="4"
                                  placeholder="Prenez des notes sur cette leçon..."><?php echo Security::escapeOutput($currentLesson['user_notes'] ?? ''); ?></textarea>
                        <button onclick="saveNotes()" 
                                class="mt-2 bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition text-sm">
                            <i class="fas fa-save mr-1"></i>
                            Sauvegarder les notes
                        </button>
                    </div>
                </div>
                
                <!-- Barre de navigation en bas -->
                <div class="border-t px-6 py-4">
                    <div class="flex items-center justify-between">
                        <!-- Bouton précédent -->
                        <?php
                        $previousLesson = null;
                        $found = false;
                        foreach ($chapters as $chapter) {
                            foreach ($chapter['lessons'] as $lesson) {
                                if ($found) break 2;
                                if ($lesson['id'] == $currentLessonId) {
                                    $found = true;
                                    break;
                                }
                                $previousLesson = $lesson;
                            }
                        }
                        ?>
                        
                        <?php if ($previousLesson): ?>
                        <a href="/I-Tatitra/course-view.php?id=<?php echo $courseId; ?>&lesson=<?php echo $previousLesson['id']; ?>"
                           class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg hover:bg-gray-300 transition">
                            <i class="fas fa-chevron-left mr-2"></i>
                            Leçon précédente
                        </a>
                        <?php else: ?>
                        <div></div>
                        <?php endif; ?>
                        
                        <!-- Bouton marquer comme complété / suivant -->
                        <?php
                        $nextLesson = null;
                        $foundCurrent = false;
                        foreach ($chapters as $chapter) {
                            foreach ($chapter['lessons'] as $lesson) {
                                if ($foundCurrent) {
                                    $nextLesson = $lesson;
                                    break 2;
                                }
                                if ($lesson['id'] == $currentLessonId) {
                                    $foundCurrent = true;
                                }
                            }
                        }
                        ?>
                        
                        <?php if (!$currentLesson['completed']): ?>
                        <form method="POST" class="inline">
                            <input type="hidden" name="action" value="complete_lesson">
                            <input type="hidden" name="lesson_id" value="<?php echo $currentLessonId; ?>">
                            <input type="hidden" name="chapter_id" value="<?php echo $currentLesson['chapter_id']; ?>">
                            <?php if ($nextLesson): ?>
                            <input type="hidden" name="next_lesson_id" value="<?php echo $nextLesson['id']; ?>">
                            <button type="submit" class="bg-indigo-600 text-white px-6 py-2 rounded-lg hover:bg-indigo-700 transition">
                                Marquer comme complétée et continuer
                                <i class="fas fa-chevron-right ml-2"></i>
                            </button>
                            <?php else: ?>
                            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition">
                                <i class="fas fa-check mr-2"></i>
                                Terminer le cours
                            </button>
                            <?php endif; ?>
                        </form>
                        <?php elseif ($nextLesson): ?>
                        <a href="/I-Tatitra/course-view.php?id=<?php echo $courseId; ?>&lesson=<?php echo $nextLesson['id']; ?>"
                           class="bg-indigo-600 text-white px-4 py-2 rounded-lg hover:bg-indigo-700 transition">
                            Leçon suivante
                            <i class="fas fa-chevron-right ml-2"></i>
                        </a>
                        <?php else: ?>
                        <a href="/I-Tatitra/course-view.php?id=<?php echo $courseId; ?>&completed=1"
                           class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700 transition">
                            <i class="fas fa-trophy mr-2"></i>
                            Voir le résumé
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <?php else: ?>
            <!-- Aucune leçon sélectionnée -->
            <div class="flex items-center justify-center h-full">
                <div class="text-center">
                    <i class="fas fa-book-open text-6xl text-gray-300 mb-4"></i>
                    <p class="text-gray-600">Sélectionnez une leçon pour commencer</p>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>
    
    <script>
        // Sauvegarder les notes
        function saveNotes() {
            const notes = document.getElementById('lesson-notes').value;
            const lessonId = <?php echo $currentLessonId ?? 0; ?>;
            
            fetch('/I-Tatitra/api/lessons/save-notes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    lesson_id: lessonId,
                    notes: notes
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Afficher un message de succès
                    showNotification('Notes sauvegardées');
                }
            });
        }
        
        // Démarrer un quiz
        function startQuiz() {
            window.location.href = `/I-Tatitra/quiz.php?lesson_id=<?php echo $currentLessonId; ?>`;
        }
        
        // Notification temporaire
        function showNotification(message) {
            const notification = document.createElement('div');
            notification.className = 'fixed bottom-4 right-4 bg-green-500 text-white px-4 py-2 rounded-lg shadow-lg z-50';
            notification.textContent = message;
            document.body.appendChild(notification);
            
            setTimeout(() => {
                notification.remove();
            }, 3000);
        }
        
        // Raccourcis clavier
        document.addEventListener('keydown', function(e) {
            // Espace pour play/pause vidéo
            if (e.code === 'Space' && e.target.tagName !== 'TEXTAREA') {
                e.preventDefault();
                const video = document.querySelector('video');
                if (video) {
                    if (video.paused) {
                        video.play();
                    } else {
                        video.pause();
                    }
                }
            }
            
            // Flèche gauche pour leçon précédente
            if (e.code === 'ArrowLeft' && e.ctrlKey) {
                const prevButton = document.querySelector('a[href*="lesson="]');
                if (prevButton && prevButton.textContent.includes('précédente')) {
                    prevButton.click();
                }
            }
            
            // Flèche droite pour leçon suivante
            if (e.code === 'ArrowRight' && e.ctrlKey) {
                const nextButton = document.querySelector('button[type="submit"]');
                if (nextButton) {
                    nextButton.click();
                }
            }
        });
    </script>
</body>
</html>
