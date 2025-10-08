<?php

class UserPreferences {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance();
    }

    /**
     * Obtenir une préférence utilisateur
     */
    public function getPreference($userId, $key, $defaultValue = null) {
        try {
            $sql = "SELECT preference_value FROM user_preferences WHERE user_id = ? AND preference_key = ?";
            $stmt = $this->db->query($sql, [$userId, $key]);
            $result = $stmt->fetch();

            if ($result) {
                // Essayer de décoder le JSON, sinon retourner la valeur brute
                $decoded = json_decode($result['preference_value'], true);
                return $decoded !== null ? $decoded : $result['preference_value'];
            }

            return $defaultValue;
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération de la préférence: " . $e->getMessage());
            return $defaultValue;
        }
    }

    /**
     * Définir une préférence utilisateur
     */
    public function setPreference($userId, $key, $value) {
        try {
            // Encoder la valeur en JSON si c'est un array ou un objet
            $encodedValue = is_array($value) || is_object($value) ? json_encode($value) : $value;

            $sql = "INSERT INTO user_preferences (user_id, preference_key, preference_value)
                    VALUES (?, ?, ?)
                    ON DUPLICATE KEY UPDATE preference_value = VALUES(preference_value)";

            return $this->db->query($sql, [$userId, $key, $encodedValue]);
        } catch (Exception $e) {
            error_log("Erreur lors de la sauvegarde de la préférence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtenir toutes les préférences d'un utilisateur
     */
    public function getAllPreferences($userId) {
        try {
            $sql = "SELECT preference_key, preference_value FROM user_preferences WHERE user_id = ?";
            $stmt = $this->db->query($sql, [$userId]);
            $results = $stmt->fetchAll();

            $preferences = [];
            foreach ($results as $row) {
                $decoded = json_decode($row['preference_value'], true);
                $preferences[$row['preference_key']] = $decoded !== null ? $decoded : $row['preference_value'];
            }

            return $preferences;
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des préférences: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Définir plusieurs préférences en une fois
     */
    public function setMultiplePreferences($userId, $preferences) {
        try {
            $this->db->beginTransaction();

            foreach ($preferences as $key => $value) {
                $this->setPreference($userId, $key, $value);
            }

            $this->db->commit();
            return true;
        } catch (Exception $e) {
            $this->db->rollBack();
            error_log("Erreur lors de la sauvegarde des préférences: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprimer une préférence
     */
    public function deletePreference($userId, $key) {
        try {
            $sql = "DELETE FROM user_preferences WHERE user_id = ? AND preference_key = ?";
            return $this->db->query($sql, [$userId, $key]);
        } catch (Exception $e) {
            error_log("Erreur lors de la suppression de la préférence: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Supprimer toutes les préférences d'un utilisateur
     */
    public function deleteAllPreferences($userId) {
        try {
            $sql = "DELETE FROM user_preferences WHERE user_id = ?";
            return $this->db->query($sql, [$userId]);
        } catch (Exception $e) {
            error_log("Erreur lors de la suppression des préférences: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Obtenir les statistiques d'utilisation d'un utilisateur
     */
    public function getUserStats($userId) {
        try {
            // Temps d'étude total (simulé pour l'instant)
            $totalStudyTime = $this->getPreference($userId, 'total_study_time', 0);

            // Jours d'activité
            $sql = "SELECT COUNT(DISTINCT DATE(derniere_connexion)) as active_days
                    FROM utilisateurs
                    WHERE id = ? AND derniere_connexion >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            $stmt = $this->db->query($sql, [$userId]);
            $activeDays = $stmt->fetch()['active_days'] ?? 0;

            // Taux de réussite (basé sur les quiz)
            $sql = "SELECT
                        COUNT(*) as total_attempts,
                        SUM(CASE WHEN score >= 70 THEN 1 ELSE 0 END) as successful_attempts
                    FROM quiz_attempts
                    WHERE user_id = ?";
            $stmt = $this->db->query($sql, [$userId]);
            $quizStats = $stmt->fetch();

            $successRate = 0;
            if ($quizStats && $quizStats['total_attempts'] > 0) {
                $successRate = round(($quizStats['successful_attempts'] / $quizStats['total_attempts']) * 100);
            }

            return [
                'total_study_time' => $totalStudyTime,
                'active_days' => $activeDays,
                'success_rate' => $successRate,
                'total_quiz_attempts' => $quizStats['total_attempts'] ?? 0
            ];
        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return [
                'total_study_time' => 0,
                'active_days' => 0,
                'success_rate' => 0,
                'total_quiz_attempts' => 0
            ];
        }
    }
}