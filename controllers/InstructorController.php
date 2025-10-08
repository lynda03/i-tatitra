<?php
class InstructorController {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Créer un nouveau cours
     */
    public function createCourse($data, $files = []) {
        try {
            // Validation des données
            if (empty($data['titre']) || empty($data['description'])) {
                return ['success' => false, 'message' => 'Le titre et la description sont obligatoires'];
            }

            $this->db->beginTransaction();

            // Gestion de l'upload d'image
            $imageUrl = null;
            if (isset($files['image']) && $files['image']['error'] === UPLOAD_ERR_OK) {
                $uploadResult = $this->uploadCourseImage($files['image']);
                if ($uploadResult['success']) {
                    $imageUrl = $uploadResult['url'];
                } else {
                    throw new Exception($uploadResult['message']);
                }
            }

            // Insérer le cours
            $sql = "INSERT INTO cours (titre, description, type_permis, niveau, duree_estimee, image_url, created_by, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $data['titre'],
                $data['description'],
                $data['type_permis'] ?? 'B',
                $data['niveau'] ?? 'debutant',
                $data['duree_estimee'] ?? 60,
                $imageUrl,
                $_SESSION['user_id']
            ]);

            $coursId = $this->db->lastInsertId();

            // Créer un chapitre par défaut
            $this->createDefaultChapter($coursId);

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Cours créé avec succès',
                'course_id' => $coursId
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur création cours: " . $e->getMessage());
            return ['success' => false, 'message' => 'Erreur lors de la création du cours'];
        }
    }

    /**
     * Créer une nouvelle leçon
     */
    public function createLesson($data, $files = []) {
        try {
            // Validation
            if (empty($data['titre']) || empty($data['chapitre_id'])) {
                return ['success' => false, 'message' => 'Le titre et le chapitre sont obligatoires'];
            }

            $this->db->beginTransaction();

            // Vérifier que l'instructeur peut modifier ce chapitre
            if (!$this->canEditChapter($data['chapitre_id'])) {
                throw new Exception('Vous n\'avez pas l\'autorisation de modifier ce chapitre');
            }

            // Gestion des fichiers uploadés
            $mediaFiles = [];
            if (!empty($files)) {
                foreach ($files as $fieldName => $file) {
                    if ($file['error'] === UPLOAD_ERR_OK) {
                        $uploadResult = $this->uploadLessonMedia($file, $fieldName);
                        if ($uploadResult['success']) {
                            $mediaFiles[$fieldName] = $uploadResult['url'];
                        }
                    }
                }
            }

            // Insérer la leçon
            $sql = "INSERT INTO lecons (chapitre_id, titre, contenu, type, duree_minutes, media_urls, ordre, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";

            // Déterminer l'ordre
            $ordre = $this->getNextLessonOrder($data['chapitre_id']);

            $stmt = $this->db->prepare($sql);
            $result = $stmt->execute([
                $data['chapitre_id'],
                $data['titre'],
                $data['contenu'] ?? '',
                $data['type'] ?? 'texte',
                $data['duree_minutes'] ?? 15,
                json_encode($mediaFiles),
                $ordre
            ]);

            $leconId = $this->db->lastInsertId();

            $this->db->commit();

            return [
                'success' => true,
                'message' => 'Leçon créée avec succès',
                'lesson_id' => $leconId
            ];

        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Erreur création leçon: " . $e->getMessage());
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Créer un chapitre par défaut pour un cours
     */
    private function createDefaultChapter($coursId) {
        $sql = "INSERT INTO chapitres (cours_id, titre, description, ordre, created_at)
                VALUES (?, 'Introduction', 'Chapitre d\'introduction', 1, NOW())";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$coursId]);
    }

    /**
     * Vérifier si l'instructeur peut modifier un chapitre
     */
    private function canEditChapter($chapitreId) {
        $sql = "SELECT c.created_by FROM cours c
                JOIN chapitres ch ON c.id = ch.cours_id
                WHERE ch.id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$chapitreId]);
        $result = $stmt->fetch();

        return $result && ($result['created_by'] == $_SESSION['user_id'] || $_SESSION['role'] === 'admin');
    }

    /**
     * Obtenir le prochain ordre pour une leçon
     */
    private function getNextLessonOrder($chapitreId) {
        $sql = "SELECT COALESCE(MAX(ordre), 0) + 1 as next_ordre FROM lecons WHERE chapitre_id = ?";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$chapitreId]);
        $result = $stmt->fetch();
        return $result['next_ordre'];
    }

    /**
     * Upload d'image pour un cours
     */
    private function uploadCourseImage($file) {
        $uploadDir = '../uploads/courses/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Validation du fichier
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $maxSize = 5 * 1024 * 1024; // 5MB

        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'message' => 'Type de fichier non autorisé'];
        }

        if ($file['size'] > $maxSize) {
            return ['success' => false, 'message' => 'Fichier trop volumineux (max 5MB)'];
        }

        // Générer nom unique
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('course_', true) . '.' . $extension;
        $filepath = $uploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return [
                'success' => true,
                'url' => 'uploads/courses/' . $filename
            ];
        }

        return ['success' => false, 'message' => 'Erreur lors de l\'upload'];
    }

    /**
     * Upload de média pour une leçon
     */
    private function uploadLessonMedia($file, $type) {
        $uploadDir = '../uploads/lessons/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Configuration par type
        $config = [
            'image' => [
                'types' => ['image/jpeg', 'image/png', 'image/gif', 'image/webp'],
                'maxSize' => 5 * 1024 * 1024, // 5MB
                'subdir' => 'images/'
            ],
            'video' => [
                'types' => ['video/mp4', 'video/webm', 'video/ogg'],
                'maxSize' => 100 * 1024 * 1024, // 100MB
                'subdir' => 'videos/'
            ],
            'document' => [
                'types' => ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'],
                'maxSize' => 10 * 1024 * 1024, // 10MB
                'subdir' => 'documents/'
            ]
        ];

        $currentConfig = $config[$type] ?? $config['document'];

        // Validation
        if (!in_array($file['type'], $currentConfig['types'])) {
            return ['success' => false, 'message' => 'Type de fichier non autorisé'];
        }

        if ($file['size'] > $currentConfig['maxSize']) {
            return ['success' => false, 'message' => 'Fichier trop volumineux'];
        }

        // Créer sous-dossier
        $subUploadDir = $uploadDir . $currentConfig['subdir'];
        if (!is_dir($subUploadDir)) {
            mkdir($subUploadDir, 0755, true);
        }

        // Upload
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid($type . '_', true) . '.' . $extension;
        $filepath = $subUploadDir . $filename;

        if (move_uploaded_file($file['tmp_name'], $filepath)) {
            return [
                'success' => true,
                'url' => 'uploads/lessons/' . $currentConfig['subdir'] . $filename
            ];
        }

        return ['success' => false, 'message' => 'Erreur lors de l\'upload'];
    }

    /**
     * Obtenir les cours d'un instructeur
     */
    public function getInstructorCourses($instructorId) {
        try {
            $sql = "SELECT c.*,
                           (SELECT COUNT(*) FROM chapitres WHERE cours_id = c.id) as chapitres_count,
                           (SELECT COUNT(*) FROM cours_inscriptions WHERE cours_id = c.id) as students_count
                    FROM cours c
                    WHERE c.created_by = ?
                    ORDER BY c.created_at DESC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([$instructorId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Erreur getCourses: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtenir les statistiques de l'instructeur
     */
    public function getInstructorStats($instructorId) {
        try {
            $stats = [];

            // Nombre de cours
            $sql = "SELECT COUNT(*) as count FROM cours WHERE created_by = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$instructorId]);
            $stats['courses_count'] = $stmt->fetch()['count'];

            // Nombre d'étudiants
            $sql = "SELECT COUNT(DISTINCT ci.user_id) as count
                    FROM cours_inscriptions ci
                    JOIN cours c ON ci.cours_id = c.id
                    WHERE c.created_by = ?";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$instructorId]);
            $stats['students_count'] = $stmt->fetch()['count'];

            // Messages non lus
            $sql = "SELECT COUNT(*) as count FROM messages
                    WHERE receiver_id = ? AND is_read = 0";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$instructorId]);
            $stats['unread_messages'] = $stmt->fetch()['count'];

            // Examens à corriger (si applicable)
            $stats['exams_to_grade'] = 0;

            return $stats;

        } catch (Exception $e) {
            error_log("Erreur getStats: " . $e->getMessage());
            return [
                'courses_count' => 0,
                'students_count' => 0,
                'unread_messages' => 0,
                'exams_to_grade' => 0
            ];
        }
    }
}
?>