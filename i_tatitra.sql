-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : localhost
-- Généré le : ven. 19 sep. 2025 à 13:41
-- Version du serveur : 10.4.28-MariaDB
-- Version de PHP : 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `i_tatitra`
--

-- --------------------------------------------------------

--
-- Structure de la table `active_alerts`
--

CREATE TABLE `active_alerts` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `severity` enum('info','warning','critical') DEFAULT 'info',
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `acknowledged` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `id` int(11) UNSIGNED NOT NULL,
  `admin_id` int(11) NOT NULL,
  `action` varchar(100) NOT NULL,
  `target_type` varchar(50) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `assignments`
--

CREATE TABLE `assignments` (
  `id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `instructions` text DEFAULT NULL,
  `due_date` datetime NOT NULL,
  `max_score` int(11) DEFAULT 100,
  `pass_score` int(11) DEFAULT 60,
  `allow_late_submission` tinyint(1) DEFAULT 0,
  `late_penalty_percent` int(11) DEFAULT 10,
  `max_file_size` int(11) DEFAULT 10485760,
  `allowed_file_types` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allowed_file_types`)),
  `max_attempts` int(11) DEFAULT 1,
  `rubric` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`rubric`)),
  `is_published` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `assignments`
--

INSERT INTO `assignments` (`id`, `lesson_id`, `instructor_id`, `title`, `description`, `instructions`, `due_date`, `max_score`, `pass_score`, `allow_late_submission`, `late_penalty_percent`, `max_file_size`, `allowed_file_types`, `max_attempts`, `rubric`, `is_published`, `created_at`, `updated_at`) VALUES
(2, 4, 3, 'Exercice: Stationnement en créneau', 'Pratiquez le stationnement en créneau', 'Effectuez 3 stationnements en créneau parfaits et envoyez une vidéo', '2025-08-20 15:32:44', 100, 60, 0, 10, 10485760, NULL, 1, NULL, 1, '2025-08-13 15:32:44', '2025-08-13 15:32:44'),
(3, 4, 3, 'Quiz: Panneaux de signalisation', 'Testez vos connaissances sur les panneaux', 'Répondez aux 20 questions sur les panneaux routiers', '2025-08-16 15:32:44', 100, 60, 0, 10, 10485760, NULL, 1, NULL, 1, '2025-08-13 15:32:44', '2025-08-13 15:32:44'),
(4, 4, 3, 'Exercice: Stationnement en créneau', 'Pratiquez le stationnement en créneau', 'Effectuez 3 stationnements en créneau parfaits et envoyez une vidéo', '2025-08-20 15:33:38', 100, 60, 0, 10, 10485760, NULL, 1, NULL, 1, '2025-08-13 15:33:38', '2025-08-13 15:33:38'),
(5, 4, 3, 'Quiz: Panneaux de signalisation', 'Testez vos connaissances sur les panneaux', 'Répondez aux 20 questions sur les panneaux routiers', '2025-08-16 15:33:38', 100, 60, 0, 10, 10485760, NULL, 1, NULL, 1, '2025-08-13 15:33:38', '2025-08-13 15:33:38'),
(6, 4, 3, 'Projet: Analyse de trajet', 'Analysez un trajet complexe', 'Planifiez et analysez un trajet de 100km', '2025-08-27 15:33:38', 100, 60, 0, 10, 10485760, NULL, 1, NULL, 0, '2025-08-13 15:33:38', '2025-08-13 15:33:38');

-- --------------------------------------------------------

--
-- Structure de la table `assignment_reminders`
--

CREATE TABLE `assignment_reminders` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `reminder_date` datetime NOT NULL,
  `message` text DEFAULT NULL,
  `sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `assignment_rubric_scores`
--

CREATE TABLE `assignment_rubric_scores` (
  `id` int(11) NOT NULL,
  `submission_id` int(11) NOT NULL,
  `criterion_name` varchar(255) NOT NULL,
  `max_points` int(11) NOT NULL,
  `earned_points` decimal(5,2) NOT NULL,
  `comments` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `assignment_submissions`
--

CREATE TABLE `assignment_submissions` (
  `id` int(11) NOT NULL,
  `assignment_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `attempt_number` int(11) DEFAULT 1,
  `submission_text` text DEFAULT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_late` tinyint(1) DEFAULT 0,
  `score` decimal(5,2) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `graded_by` int(11) DEFAULT NULL,
  `graded_at` datetime DEFAULT NULL,
  `status` enum('draft','submitted','grading','graded','returned') DEFAULT 'draft',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `assignment_submissions`
--

INSERT INTO `assignment_submissions` (`id`, `assignment_id`, `student_id`, `attempt_number`, `submission_text`, `submitted_at`, `is_late`, `score`, `feedback`, `graded_by`, `graded_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 2, 4, 1, 'Voici ma soumission pour le devoir...', '2025-08-13 15:33:38', 0, 85.00, 'Excellent travail!', NULL, NULL, 'graded', '2025-08-13 15:33:38', '2025-08-13 15:33:38'),
(2, 3, 4, 1, 'Voici ma soumission pour le devoir...', '2025-08-13 15:33:38', 0, NULL, NULL, NULL, NULL, 'submitted', '2025-08-13 15:33:38', '2025-08-13 15:33:38'),
(3, 4, 4, 1, 'Voici ma soumission pour le devoir...', '2025-08-13 15:33:38', 0, NULL, NULL, NULL, NULL, 'submitted', '2025-08-13 15:33:38', '2025-08-13 15:33:38'),
(4, 5, 4, 1, 'Voici ma soumission pour le devoir...', '2025-08-13 15:33:38', 0, NULL, NULL, NULL, NULL, 'submitted', '2025-08-13 15:33:38', '2025-08-13 15:33:38');

-- --------------------------------------------------------

--
-- Structure de la table `backups`
--

CREATE TABLE `backups` (
  `id` int(11) UNSIGNED NOT NULL,
  `filename` varchar(255) NOT NULL,
  `file_size` bigint(20) DEFAULT NULL,
  `type` enum('manual','scheduled') DEFAULT 'manual',
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `badges`
--

CREATE TABLE `badges` (
  `id` int(11) NOT NULL,
  `key` varchar(50) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `icon` varchar(100) DEFAULT 'fas fa-medal',
  `rarity` enum('common','uncommon','rare','epic','legendary') DEFAULT 'common',
  `points` int(11) DEFAULT 10,
  `points_required` int(11) DEFAULT 0,
  `requirement` text DEFAULT NULL,
  `category` varchar(50) DEFAULT 'Général',
  `active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `badges`
--

INSERT INTO `badges` (`id`, `key`, `name`, `description`, `icon`, `rarity`, `points`, `points_required`, `requirement`, `category`, `active`, `created_at`) VALUES
(1, 'first_lesson', 'Premier Pas', 'Terminer votre première leçon', 'fas fa-play-circle', 'common', 10, 0, 'Terminez votre première leçon', 'Progression', 1, '2025-08-09 11:57:47'),
(2, 'first_exam', 'Première Épreuve', 'Passer votre premier examen', 'fas fa-clipboard-check', 'common', 10, 0, 'Passez votre premier examen', 'Examens', 1, '2025-08-09 11:57:47'),
(3, 'course_master', 'Maîtrise', 'Terminer une formation complète', 'fas fa-graduation-cap', 'uncommon', 50, 50, 'Complétez une formation entière', 'Formations', 1, '2025-08-09 11:57:47'),
(4, 'weekly_warrior', 'Guerrier Hebdomadaire', '7 jours consécutifs d\'apprentissage', 'fas fa-calendar-week', 'uncommon', 40, 40, 'Apprenez pendant 7 jours consécutifs', 'Assiduité', 1, '2025-08-09 11:57:47'),
(5, 'exam_ace', 'As des Examens', '90% de réussite sur 5 examens', 'fas fa-trophy', 'rare', 75, 100, 'Maintenez 90% de réussite sur 5 examens', 'Examens', 1, '2025-08-09 11:57:47'),
(6, 'knowledge_seeker', 'Chercheur de Savoir', 'Terminer 50 leçons', 'fas fa-microscope', 'rare', 80, 150, 'Terminez 50 leçons au total', 'Progression', 1, '2025-08-09 11:57:47'),
(7, 'perfectionist', 'Perfectionniste Ultime', '5 examens parfaits', 'fas fa-star', 'epic', 100, 200, 'Obtenez 100% à 5 examens', 'Examens', 1, '2025-08-09 11:57:47'),
(8, 'champion', 'Champion', 'Top 10 du classement', 'fas fa-crown', 'epic', 150, 300, 'Atteignez le top 10 du classement', 'Compétition', 1, '2025-08-09 11:57:47'),
(9, 'milestone_1000', 'Millénaire', 'Atteindre 1000 points', 'fas fa-gem', 'legendary', 200, 1000, 'Accumulez 1000 points', 'Points', 1, '2025-08-09 11:57:47'),
(10, 'master_all', 'Maître Absolu', 'Terminer toutes les formations', 'fas fa-infinity', 'legendary', 1000, 5000, 'Complétez toutes les formations disponibles', 'Formations', 1, '2025-08-09 11:57:47'),
(0, 'first_lesson', 'Premier pas', 'Terminer votre première leçon', 'fas fa-star', 'common', 10, 0, NULL, 'Général', 1, '2025-09-12 07:32:37'),
(0, 'first_chapter', 'Premier chapitre', 'Terminer votre premier chapitre', 'fas fa-book', 'common', 25, 0, NULL, 'Général', 1, '2025-09-12 07:32:37'),
(0, 'first_course', 'Première formation', 'Terminer votre première formation', 'fas fa-graduation-cap', 'common', 50, 0, NULL, 'Général', 1, '2025-09-12 07:32:37'),
(0, 'perfect_exam', 'Score parfait', 'Obtenir 100% à un examen', 'fas fa-shield-alt', 'common', 100, 0, NULL, 'Général', 1, '2025-09-12 07:32:37'),
(0, 'daily_streak_7', 'Série de 7 jours', '7 jours consécutifs d\'apprentissage', 'fas fa-fire', 'common', 50, 0, NULL, 'Général', 1, '2025-09-12 07:32:37'),
(0, 'night_owl', 'Oiseau de nuit', 'Étudier après 22h', 'fas fa-moon', 'common', 20, 0, NULL, 'Général', 1, '2025-09-12 07:32:37'),
(0, 'early_bird', 'Lève-tôt', 'Étudier avant 7h', 'fas fa-sun', 'common', 20, 0, NULL, 'Général', 1, '2025-09-12 07:32:37');

-- --------------------------------------------------------

--
-- Structure de la table `call_logs`
--

CREATE TABLE `call_logs` (
  `id` int(11) NOT NULL,
  `from_user_id` int(11) NOT NULL,
  `to_user_id` int(11) NOT NULL,
  `event_type` enum('call_initiated','call_answered','call_rejected','call_ended','call_missed') NOT NULL,
  `call_type` enum('audio','video') DEFAULT 'audio',
  `duration` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `call_logs`
--

INSERT INTO `call_logs` (`id`, `from_user_id`, `to_user_id`, `event_type`, `call_type`, `duration`, `created_at`) VALUES
(1, 2, 3, 'call_initiated', 'video', NULL, '2025-09-19 04:29:28'),
(2, 2, 3, 'call_ended', NULL, NULL, '2025-09-19 04:29:47'),
(3, 2, 1, 'call_initiated', 'video', NULL, '2025-09-19 07:59:53'),
(4, 3, 2, 'call_ended', NULL, NULL, '2025-09-19 08:02:53'),
(5, 1, 2, 'call_answered', NULL, NULL, '2025-09-19 08:50:45'),
(6, 1, 2, 'call_ended', NULL, NULL, '2025-09-19 08:50:49');

-- --------------------------------------------------------

--
-- Structure de la table `cards_due_today`
--

CREATE TABLE `cards_due_today` (
  `id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `lesson_id` int(11) DEFAULT NULL,
  `question` text DEFAULT NULL,
  `answer` text DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `difficulty_level` int(11) DEFAULT NULL,
  `interval_days` int(11) DEFAULT NULL,
  `repetitions` int(11) DEFAULT NULL,
  `ease_factor` decimal(3,2) DEFAULT NULL,
  `next_review_date` date DEFAULT NULL,
  `last_reviewed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `lesson_title` varchar(200) DEFAULT NULL,
  `chapter_title` varchar(200) DEFAULT NULL,
  `formation_title` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(11) NOT NULL,
  `certificate_number` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `template_id` int(11) DEFAULT NULL,
  `type` enum('course','achievement','completion') DEFAULT 'course',
  `title` varchar(500) NOT NULL,
  `description` text DEFAULT NULL,
  `recipient_name` varchar(255) NOT NULL,
  `issue_date` date NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `grade` varchar(10) DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `credits` int(11) DEFAULT NULL,
  `skills` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`skills`)),
  `verification_code` varchar(100) NOT NULL,
  `verification_url` varchar(500) DEFAULT NULL,
  `qr_code_url` varchar(500) DEFAULT NULL,
  `pdf_url` varchar(500) DEFAULT NULL,
  `blockchain_hash` varchar(255) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `is_public` tinyint(1) DEFAULT 1,
  `is_revoked` tinyint(1) DEFAULT 0,
  `revoked_reason` text DEFAULT NULL,
  `revoked_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `certificates`
--

INSERT INTO `certificates` (`id`, `certificate_number`, `user_id`, `course_id`, `template_id`, `type`, `title`, `description`, `recipient_name`, `issue_date`, `expiry_date`, `grade`, `score`, `credits`, `skills`, `verification_code`, `verification_url`, `qr_code_url`, `pdf_url`, `blockchain_hash`, `metadata`, `is_public`, `is_revoked`, `revoked_reason`, `revoked_at`, `created_at`, `updated_at`) VALUES
(1, 'ITT-2025-746907', 3, 1, NULL, 'course', 'Certificat de Réussite - Code de la route - Théorie complète', NULL, 'Marie Student', '2025-09-17', NULL, NULL, NULL, NULL, NULL, 'VER-0db2f49ac3d15b86', NULL, NULL, '/Applications/XAMPP/xamppfiles/htdocs/I-Tatitra/utils/../storage/certificates/certificate_3_1_2025-09-17_18-46-28.png', NULL, NULL, 1, 0, NULL, NULL, '2025-09-17 16:46:28', '2025-09-17 16:46:28'),
(2, 'ITT-2025-528721', 3, 2, NULL, 'course', 'Certificat de Réussite - Conduite défensive avancée', NULL, 'Marie Student', '2025-09-18', NULL, NULL, NULL, NULL, NULL, 'VER-168a2c62c20d9022', NULL, NULL, '/Applications/XAMPP/xamppfiles/htdocs/I-Tatitra/utils/../storage/certificates/certificate_3_2_2025-09-18_06-55-56.png', NULL, NULL, 1, 0, NULL, NULL, '2025-09-18 04:55:56', '2025-09-18 04:55:56');

-- --------------------------------------------------------

--
-- Structure de la table `certificate_criteria`
--

CREATE TABLE `certificate_criteria` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `min_score` decimal(5,2) DEFAULT 70.00,
  `min_completion_rate` decimal(5,2) DEFAULT 100.00,
  `required_quizzes` int(11) DEFAULT NULL,
  `required_assignments` int(11) DEFAULT NULL,
  `min_attendance_rate` decimal(5,2) DEFAULT NULL,
  `required_time_spent` int(11) DEFAULT NULL,
  `custom_criteria` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_criteria`)),
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `certificate_shares`
--

CREATE TABLE `certificate_shares` (
  `id` int(11) NOT NULL,
  `certificate_id` int(11) NOT NULL,
  `platform` enum('linkedin','facebook','twitter','email','link') NOT NULL,
  `share_url` varchar(500) DEFAULT NULL,
  `clicks` int(11) DEFAULT 0,
  `shared_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `certificate_templates`
--

CREATE TABLE `certificate_templates` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` enum('course','achievement','completion') DEFAULT 'course',
  `design_json` text DEFAULT NULL,
  `html_template` text DEFAULT NULL,
  `css_styles` text DEFAULT NULL,
  `background_image` varchar(255) DEFAULT NULL,
  `logo_image` varchar(255) DEFAULT NULL,
  `signature_image` varchar(255) DEFAULT NULL,
  `signature_name` varchar(255) DEFAULT NULL,
  `signature_title` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `certificate_templates`
--

INSERT INTO `certificate_templates` (`id`, `name`, `type`, `design_json`, `html_template`, `css_styles`, `background_image`, `logo_image`, `signature_image`, `signature_name`, `signature_title`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Modèle Standard I-Tatitra', 'course', '{\n    \"colors\": {\n        \"primary\": \"#667eea\",\n        \"secondary\": \"#764ba2\",\n        \"accent\": \"#f59e0b\",\n        \"text\": \"#1f2937\",\n        \"border\": \"#d1d5db\"\n    },\n    \"fonts\": {\n        \"title\": \"Playfair Display\",\n        \"body\": \"Inter\",\n        \"signature\": \"Dancing Script\"\n    },\n    \"layout\": {\n        \"orientation\": \"landscape\",\n        \"size\": \"A4\",\n        \"margin\": \"40px\"\n    }\n}', '<div class=\"certificate-container\">\n    <div class=\"certificate-border\">\n        <div class=\"certificate-header\">\n            <img src=\"{{logo}}\" alt=\"Logo\" class=\"certificate-logo\">\n            <h1 class=\"certificate-title\">Certificat de Réussite</h1>\n            <div class=\"certificate-decoration\"></div>\n        </div>\n        \n        <div class=\"certificate-body\">\n            <p class=\"certificate-text\">Ce certificat est décerné à</p>\n            <h2 class=\"recipient-name\">{{recipient_name}}</h2>\n            <p class=\"certificate-text\">pour avoir complété avec succès</p>\n            <h3 class=\"course-title\">{{course_title}}</h3>\n            <p class=\"certificate-details\">\n                avec un score de <strong>{{score}}%</strong>\n            </p>\n        </div>\n        \n        <div class=\"certificate-footer\">\n            <div class=\"certificate-date\">\n                <p>Date d\'émission</p>\n                <p class=\"date-value\">{{issue_date}}</p>\n            </div>\n            <div class=\"certificate-signature\">\n                <img src=\"{{signature}}\" alt=\"Signature\" class=\"signature-image\">\n                <p class=\"signature-name\">{{signature_name}}</p>\n                <p class=\"signature-title\">{{signature_title}}</p>\n            </div>\n            <div class=\"certificate-verification\">\n                <img src=\"{{qr_code}}\" alt=\"QR Code\" class=\"qr-code\">\n                <p class=\"verification-code\">{{verification_code}}</p>\n            </div>\n        </div>\n    </div>\n</div>', '.certificate-container {\n    width: 100%;\n    max-width: 1056px;\n    margin: 0 auto;\n    background: white;\n    position: relative;\n}\n\n.certificate-border {\n    border: 3px solid #667eea;\n    padding: 40px;\n    background: linear-gradient(45deg, #f9fafb 25%, transparent 25%, transparent 75%, #f9fafb 75%, #f9fafb),\n                linear-gradient(45deg, #f9fafb 25%, transparent 25%, transparent 75%, #f9fafb 75%, #f9fafb);\n    background-size: 30px 30px;\n    background-position: 0 0, 15px 15px;\n}\n\n.certificate-header {\n    text-align: center;\n    margin-bottom: 40px;\n}\n\n.certificate-logo {\n    height: 80px;\n    margin-bottom: 20px;\n}\n\n.certificate-title {\n    font-family: \"Playfair Display\", serif;\n    font-size: 48px;\n    color: #667eea;\n    margin: 20px 0;\n}\n\n.certificate-decoration {\n    width: 200px;\n    height: 3px;\n    background: linear-gradient(90deg, transparent, #f59e0b, transparent);\n    margin: 20px auto;\n}\n\n.certificate-body {\n    text-align: center;\n    margin: 40px 0;\n}\n\n.certificate-text {\n    font-family: \"Inter\", sans-serif;\n    font-size: 18px;\n    color: #6b7280;\n    margin: 10px 0;\n}\n\n.recipient-name {\n    font-family: \"Playfair Display\", serif;\n    font-size: 36px;\n    color: #1f2937;\n    margin: 20px 0;\n    border-bottom: 2px solid #f59e0b;\n    display: inline-block;\n    padding-bottom: 10px;\n}\n\n.course-title {\n    font-family: \"Inter\", sans-serif;\n    font-size: 24px;\n    color: #374151;\n    margin: 20px 0;\n}\n\n.certificate-details {\n    font-size: 16px;\n    color: #6b7280;\n    margin: 20px 0;\n}\n\n.certificate-footer {\n    display: flex;\n    justify-content: space-between;\n    align-items: flex-end;\n    margin-top: 60px;\n}\n\n.certificate-date,\n.certificate-signature,\n.certificate-verification {\n    text-align: center;\n}\n\n.date-value {\n    font-weight: 600;\n    color: #1f2937;\n    margin-top: 5px;\n}\n\n.signature-image {\n    height: 60px;\n    margin-bottom: 10px;\n}\n\n.signature-name {\n    font-family: \"Dancing Script\", cursive;\n    font-size: 20px;\n    color: #1f2937;\n    margin: 5px 0;\n}\n\n.signature-title {\n    font-size: 14px;\n    color: #6b7280;\n}\n\n.qr-code {\n    width: 80px;\n    height: 80px;\n    margin-bottom: 10px;\n}\n\n.verification-code {\n    font-family: monospace;\n    font-size: 12px;\n    color: #9ca3af;\n}', NULL, NULL, NULL, NULL, NULL, 1, '2025-08-15 13:14:25', '2025-08-15 13:14:25');

-- --------------------------------------------------------

--
-- Structure de la table `certificate_verifications`
--

CREATE TABLE `certificate_verifications` (
  `id` int(11) NOT NULL,
  `certificate_id` int(11) NOT NULL,
  `verification_code` varchar(100) NOT NULL,
  `verifier_ip` varchar(45) DEFAULT NULL,
  `verifier_user_agent` text DEFAULT NULL,
  `verifier_location` varchar(255) DEFAULT NULL,
  `verified_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `chapitres`
--

CREATE TABLE `chapitres` (
  `id` int(11) NOT NULL,
  `formation_id` int(11) NOT NULL,
  `titre` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `objectifs` text DEFAULT NULL,
  `ordre` int(11) DEFAULT 0,
  `duree_estimee` int(11) DEFAULT 60 COMMENT 'Durée en minutes',
  `points_requis` int(11) DEFAULT 0,
  `actif` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `chapitres`
--

INSERT INTO `chapitres` (`id`, `formation_id`, `titre`, `description`, `objectifs`, `ordre`, `duree_estimee`, `points_requis`, `actif`, `created_at`, `updated_at`) VALUES
(1, 1, 'La signalisation routière', 'Apprenez à reconnaître et comprendre tous les panneaux de signalisation', 'Identifier les différents types de panneaux;Comprendre leur signification;Appliquer les règles associées', 1, 120, 0, 1, '2025-08-08 07:48:13', '2025-08-08 07:48:13'),
(2, 1, 'Les règles de priorité', 'Maîtrisez les règles de priorité dans toutes les situations', 'Connaître les priorités à droite;Comprendre les ronds-points;Gérer les intersections', 2, 90, 0, 1, '2025-08-08 07:48:13', '2025-08-08 07:48:13'),
(3, 1, 'La conduite en conditions difficiles', 'Adaptez votre conduite aux conditions météorologiques et de circulation', 'Conduire sous la pluie;Gérer le brouillard;Adapter sa vitesse', 3, 75, 0, 1, '2025-08-08 07:48:13', '2025-08-08 07:48:13'),
(4, 1, 'Le code de la route', 'Ensemble des règles de circulation routière', 'Connaître les limitations de vitesse;Comprendre les distances de sécurité;Maîtriser les règles de dépassement', 4, 150, 0, 1, '2025-08-08 07:48:13', '2025-08-08 07:48:13'),
(5, 1, 'Les premiers secours', 'Gestes de premiers secours en cas d\'accident', 'Protéger, Alerter, Secourir;Positions de sécurité;Gestes d\'urgence', 5, 60, 0, 1, '2025-08-08 07:48:13', '2025-08-08 07:48:13'),
(0, 1, 'La signalisation', 'Apprentissage des panneaux et signalisation routière', NULL, 1, 60, 0, 1, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(0, 1, 'Les règles de priorité', 'Comprendre et appliquer les règles de priorité', NULL, 2, 60, 0, 1, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(0, 1, 'Le stationnement', 'Règles et techniques de stationnement', NULL, 3, 60, 0, 1, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(0, 2, 'Les panneaux de danger', 'Identification et compréhension des panneaux de danger', NULL, 1, 60, 0, 1, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(0, 2, 'Les panneaux d\'interdiction', 'Comprendre les panneaux d\'interdiction', NULL, 2, 60, 0, 1, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(6, 4, 'Introduction aux situations particulières', 'Découvrez les bases de la conduite en conditions difficiles', 'Comprendre les risques, identifier les situations dangereuses, adopter les bons réflexes', 1, 60, 0, 1, '2025-09-15 07:34:23', '2025-09-15 07:34:23'),
(7, 4, 'Conduite de nuit', 'Techniques et précautions pour conduire en sécurité la nuit', 'Adapter sa vitesse, utiliser correctement l\'éclairage, anticiper les dangers', 2, 60, 0, 1, '2025-09-15 07:34:23', '2025-09-15 07:34:23'),
(8, 4, 'Conduite par mauvais temps', 'Adapter sa conduite sous la pluie, le brouillard et la neige', 'Maîtriser les distances de sécurité, adapter sa vitesse, connaître les équipements', 3, 60, 0, 1, '2025-09-15 07:34:23', '2025-09-15 07:34:23'),
(9, 4, 'Situations d\'urgence', 'Réagir correctement face aux situations dangereuses', 'Éviter les accidents, gérer le stress, prendre les bonnes décisions', 4, 60, 0, 1, '2025-09-15 07:34:23', '2025-09-15 07:34:23'),
(10, 4, 'Conduite écologique', 'Adopter une conduite économique et respectueuse de l\'environnement', 'Réduire sa consommation, limiter les émissions, entretenir son véhicule', 5, 60, 0, 1, '2025-09-15 07:34:23', '2025-09-15 07:34:23'),
(11, 3, 'Installation au poste de conduite', 'Bien s\'installer pour conduire', NULL, 1, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(12, 3, 'Les manœuvres', 'Stationnement et manœuvres', NULL, 2, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(13, 3, 'Conduite en ville', 'Particularités de la conduite urbaine', NULL, 3, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(14, 3, 'Conduite sur autoroute', 'Règles spécifiques aux voies rapides', NULL, 4, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(15, 3, 'Éco-conduite', 'Conduire de manière économique', NULL, 5, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(16, 5, 'Nouveautés 2024', 'Les changements récents du code', NULL, 1, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(17, 5, 'Thème 1 : La circulation', 'Règles de circulation', NULL, 2, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(18, 5, 'Thème 2 : Le conducteur', 'Responsabilités du conducteur', NULL, 3, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(19, 5, 'Thème 3 : Les autres usagers', 'Partager la route', NULL, 4, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(20, 5, 'Thème 4 : L\'environnement', 'Conduite écologique', NULL, 5, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45'),
(21, 5, 'Examens blancs', 'S\'entraîner pour l\'examen', NULL, 6, 30, 0, 1, '2025-09-15 07:50:45', '2025-09-15 07:50:45');

-- --------------------------------------------------------

--
-- Structure de la table `chapitres_old`
--

CREATE TABLE `chapitres_old` (
  `id` int(11) NOT NULL,
  `cours_id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `contenu` longtext DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `ordre` int(11) DEFAULT 0,
  `duree_estimee` int(11) DEFAULT 15,
  `actif` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `chapitres_old`
--

INSERT INTO `chapitres_old` (`id`, `cours_id`, `titre`, `description`, `contenu`, `image_url`, `ordre`, `duree_estimee`, `actif`, `created_at`, `updated_at`) VALUES
(1, 1, 'Introduction au code de la route', 'Histoire et principe du code de la route français', '<h2>Histoire du code de la route</h2>\r\n<p>Le code de la route français trouve ses origines au début du XXe siècle avec l\'essor de l\'automobile. Les premières réglementations ont été mises en place pour organiser la circulation et assurer la sécurité de tous.</p>\r\n<h3>Principe de base</h3>\r\n<p>Le code de la route repose sur des principes fondamentaux :</p>\r\n<ul>\r\n<li>La prudence et la courtoisie</li>\r\n<li>Le respect des autres usagers</li>\r\n<li>La priorité à droite</li>\r\n<li>L\'adaptation à la situation</li>\r\n</ul>', NULL, 1, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(2, 1, 'Les usagers de la route', 'Identification des différents usagers et leurs droits', '<h2>Les différents usagers</h2>\r\n<p>La route est partagée entre de nombreux usagers :</p>\r\n<ul>\r\n<li><strong>Les automobilistes</strong> : voitures, motos, poids lourds</li>\r\n<li><strong>Les usagers vulnérables</strong> : piétons, cyclistes, trottinettes</li>\r\n<li><strong>Les transports en commun</strong> : bus, tramways</li>\r\n</ul>\r\n<h3>Droits et devoirs</h3>\r\n<p>Chaque usager a des droits mais aussi des devoirs envers les autres. La sécurité routière est l\'affaire de tous.</p>', NULL, 2, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(3, 1, 'Règles de priorité', 'Comprendre les règles de priorité essentielles', '<h2>La priorité à droite</h2>\r\n<p>Règle fondamentale : en l\'absence de signalisation, la priorité revient au véhicule venant de droite.</p>\r\n<h3>Exceptions importantes</h3>\r\n<ul>\r\n<li>Véhicules sortant d\'un parking ou d\'une propriété privée</li>\r\n<li>Véhicules en marche arrière</li>\r\n<li>Intersections avec signalisation</li>\r\n</ul>', NULL, 3, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(4, 2, 'Panneaux de danger', 'Reconnaître et interpréter les panneaux de danger', NULL, NULL, 1, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(5, 2, 'Panneaux d\'interdiction', 'Comprendre les interdictions et leurs exceptions', NULL, NULL, 2, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(6, 2, 'Panneaux d\'obligation', 'Signalisation obligatoire et directions', NULL, NULL, 3, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(7, 2, 'Signalisation horizontale', 'Marquage au sol et ses significations', NULL, NULL, 4, 15, 1, '2025-08-06 17:08:33', '2025-08-06 17:08:33');

-- --------------------------------------------------------

--
-- Structure de la table `conversation_read_status`
--

CREATE TABLE `conversation_read_status` (
  `user_id` int(11) NOT NULL,
  `conversation_user_id` int(11) NOT NULL,
  `last_read_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cours`
--

CREATE TABLE `cours` (
  `id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type_permis` enum('B','A','C','D','AM','BATEAU') NOT NULL,
  `niveau` enum('debutant','intermediaire','avance') DEFAULT 'debutant',
  `duree_estimee` int(11) DEFAULT 60,
  `image_url` varchar(500) DEFAULT NULL,
  `ordre` int(11) DEFAULT 0,
  `actif` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours`
--

INSERT INTO `cours` (`id`, `titre`, `description`, `type_permis`, `niveau`, `duree_estimee`, `image_url`, `ordre`, `actif`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Code de la route - Les bases', 'Apprentissage des règles fondamentales du code de la route', 'B', 'debutant', 120, NULL, 1, 1, NULL, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(2, 'Signalisation routière', 'Comprendre tous les panneaux et signaux routiers', 'B', 'debutant', 90, NULL, 2, 1, NULL, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(3, 'Conduite et sécurité', 'Techniques de conduite sécuritaire et préventive', 'B', 'intermediaire', 150, NULL, 3, 1, NULL, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(4, 'Situations particulières', 'Conduite en conditions difficiles et situations d\'urgence', 'B', 'avance', 100, NULL, 4, 1, NULL, '2025-08-06 17:08:33', '2025-08-06 17:08:33'),
(5, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'B', 'debutant', 20, NULL, 0, 1, NULL, '2025-08-11 11:56:04', '2025-08-11 11:56:04');

-- --------------------------------------------------------

--
-- Structure de la table `cours_certificats`
--

CREATE TABLE `cours_certificats` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cours_id` int(11) NOT NULL,
  `numero_certificat` varchar(50) DEFAULT NULL,
  `date_obtention` datetime DEFAULT current_timestamp(),
  `note_finale` int(11) DEFAULT NULL,
  `url_pdf` varchar(500) DEFAULT NULL,
  `validite_annees` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cours_chapitres`
--

CREATE TABLE `cours_chapitres` (
  `id` int(11) NOT NULL,
  `cours_id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `ordre` int(11) DEFAULT 1,
  `actif` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours_chapitres`
--

INSERT INTO `cours_chapitres` (`id`, `cours_id`, `titre`, `description`, `ordre`, `actif`, `created_at`, `updated_at`) VALUES
(1, 1, 'La signalisation routière', 'Apprenez tous les panneaux de signalisation et leur signification', 1, 1, '2025-08-10 06:31:41', '2025-08-10 06:31:41'),
(2, 1, 'Les règles de priorité', 'Maîtrisez les règles de priorité dans toutes les situations', 2, 1, '2025-08-10 06:31:41', '2025-08-10 06:31:41'),
(3, 1, 'La circulation', 'Règles de circulation, dépassement, stationnement', 3, 1, '2025-08-10 06:31:41', '2025-08-10 06:31:41'),
(4, 1, 'Conduite et sécurité', 'Techniques de conduite sécuritaire et éco-responsable', 4, 1, '2025-08-10 06:31:41', '2025-08-10 06:31:41'),
(5, 2, 'La signalisation routière', 'Apprenez tous les panneaux de signalisation et leur signification', 1, 1, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(6, 2, 'Les règles de priorité', 'Maîtrisez les règles de priorité dans toutes les situations', 2, 1, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(7, 2, 'La circulation', 'Règles de circulation, dépassement, stationnement', 3, 1, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(8, 2, 'Conduite et sécurité', 'Techniques de conduite sécuritaire et éco-responsable', 4, 1, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(9, 3, 'La signalisation routière', 'Apprenez tous les panneaux de signalisation et leur signification', 1, 1, '2025-08-11 11:38:22', '2025-08-11 11:38:22'),
(10, 3, 'Les règles de priorité', 'Maîtrisez les règles de priorité dans toutes les situations', 2, 1, '2025-08-11 11:38:22', '2025-08-11 11:38:22'),
(11, 3, 'La circulation', 'Règles de circulation, dépassement, stationnement', 3, 1, '2025-08-11 11:38:22', '2025-08-11 11:38:22'),
(12, 3, 'Conduite et sécurité', 'Techniques de conduite sécuritaire et éco-responsable', 4, 1, '2025-08-11 11:38:22', '2025-08-11 11:38:22'),
(13, 4, 'La signalisation routière', 'Apprenez tous les panneaux de signalisation et leur signification', 1, 1, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(14, 4, 'Les règles de priorité', 'Maîtrisez les règles de priorité dans toutes les situations', 2, 1, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(15, 4, 'La circulation', 'Règles de circulation, dépassement, stationnement', 3, 1, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(16, 4, 'Conduite et sécurité', 'Techniques de conduite sécuritaire et éco-responsable', 4, 1, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(18, 5, 'La signalisation routière', 'Apprenez tous les panneaux de signalisation et leur signification', 1, 1, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(19, 5, 'Les règles de priorité', 'Maîtrisez les règles de priorité dans toutes les situations', 2, 1, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(20, 5, 'La circulation', 'Règles de circulation, dépassement, stationnement', 3, 1, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(21, 5, 'Conduite et sécurité', 'Techniques de conduite sécuritaire et éco-responsable', 4, 1, '2025-08-11 11:56:05', '2025-08-11 11:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `cours_discussions`
--

CREATE TABLE `cours_discussions` (
  `id` int(11) NOT NULL,
  `cours_id` int(11) NOT NULL,
  `lecon_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `titre` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `est_resolu` tinyint(1) DEFAULT 0,
  `votes` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cours_evaluations`
--

CREATE TABLE `cours_evaluations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cours_id` int(11) NOT NULL,
  `note` int(11) DEFAULT NULL CHECK (`note` >= 1 and `note` <= 5),
  `commentaire` text DEFAULT NULL,
  `recommande` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cours_formations`
--

CREATE TABLE `cours_formations` (
  `id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `categorie` varchar(50) DEFAULT NULL,
  `niveau` enum('debutant','intermediaire','avance') DEFAULT 'debutant',
  `duree_heures` int(11) DEFAULT 0,
  `prix` decimal(10,2) DEFAULT 0.00,
  `image_url` varchar(500) DEFAULT NULL,
  `video_intro_url` varchar(500) DEFAULT NULL,
  `instructeur_id` int(11) DEFAULT NULL,
  `statut` enum('brouillon','publie','archive') DEFAULT 'brouillon',
  `langue` varchar(10) DEFAULT 'fr',
  `objectifs` text DEFAULT NULL,
  `prerequis` text DEFAULT NULL,
  `public_cible` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours_formations`
--

INSERT INTO `cours_formations` (`id`, `titre`, `description`, `categorie`, `niveau`, `duree_heures`, `prix`, `image_url`, `video_intro_url`, `instructeur_id`, `statut`, `langue`, `objectifs`, `prerequis`, `public_cible`, `created_at`, `updated_at`) VALUES
(1, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'conduite', 'debutant', 20, 49.99, NULL, NULL, 1, 'publie', 'fr', '- Maîtriser toutes les règles du code de la route\n- Comprendre la signalisation routière\n- Réussir l\'examen du premier coup\n- Adopter une conduite sécuritaire', 'Aucun prérequis nécessaire', 'Personnes préparant le permis de conduire', '2025-08-10 06:31:41', '2025-08-10 06:31:41'),
(2, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'conduite', 'debutant', 20, 49.99, NULL, NULL, 1, 'publie', 'fr', '- Maîtriser toutes les règles du code de la route\n- Comprendre la signalisation routière\n- Réussir l\'examen du premier coup\n- Adopter une conduite sécuritaire', 'Aucun prérequis nécessaire', 'Personnes préparant le permis de conduire', '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(3, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'conduite', 'debutant', 20, 49.99, NULL, NULL, 1, 'publie', 'fr', '- Maîtriser toutes les règles du code de la route\n- Comprendre la signalisation routière\n- Réussir l\'examen du premier coup\n- Adopter une conduite sécuritaire', 'Aucun prérequis nécessaire', 'Personnes préparant le permis de conduire', '2025-08-11 11:38:21', '2025-08-11 11:38:21'),
(4, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'conduite', 'debutant', 20, 49.99, NULL, NULL, 1, 'publie', 'fr', '- Maîtriser toutes les règles du code de la route\n- Comprendre la signalisation routière\n- Réussir l\'examen du premier coup\n- Adopter une conduite sécuritaire', 'Aucun prérequis nécessaire', 'Personnes préparant le permis de conduire', '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(5, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'conduite', 'debutant', 20, 49.99, NULL, NULL, 1, 'publie', 'fr', '- Maîtriser toutes les règles du code de la route\n- Comprendre la signalisation routière\n- Réussir l\'examen du premier coup\n- Adopter une conduite sécuritaire', 'Aucun prérequis nécessaire', 'Personnes préparant le permis de conduire', '2025-08-11 11:50:43', '2025-08-11 11:50:43'),
(6, 'Maîtrisez le Code de la Route 2024', 'Formation complète et interactive pour réussir votre examen du code de la route du premier coup. \n                         Cours théoriques, vidéos explicatives, quiz interactifs et examens blancs.', 'B', 'debutant', 20, 49.99, NULL, NULL, 1, 'publie', 'fr', '- Maîtriser toutes les règles du code de la route\n- Comprendre la signalisation routière\n- Réussir l\'examen du premier coup\n- Adopter une conduite sécuritaire', 'Aucun prérequis nécessaire', 'Personnes préparant le permis de conduire', '2025-08-11 11:56:04', '2025-08-11 11:56:04'),
(7, 'Formation Code de la Route - Niveau Débutant', 'Formation complète pour le code de la route', NULL, 'debutant', 0, 49.99, NULL, NULL, 2, 'publie', 'fr', NULL, NULL, NULL, '2025-09-14 13:49:51', '2025-09-14 13:49:51'),
(8, 'Formation Code de la Route - Niveau Intermédiaire', 'Formation complète pour le code de la route', NULL, 'intermediaire', 0, 79.99, NULL, NULL, 2, 'publie', 'fr', NULL, NULL, NULL, '2025-09-14 13:49:51', '2025-09-14 13:49:51'),
(9, 'Formation Code de la Route - Niveau Avancé', 'Formation complète pour le code de la route', NULL, 'avance', 0, 99.99, NULL, NULL, 2, 'publie', 'fr', NULL, NULL, NULL, '2025-09-14 13:49:51', '2025-09-14 13:49:51');

-- --------------------------------------------------------

--
-- Structure de la table `cours_inscriptions`
--

CREATE TABLE `cours_inscriptions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cours_id` int(11) NOT NULL,
  `date_inscription` datetime DEFAULT current_timestamp(),
  `date_fin` datetime DEFAULT NULL,
  `statut` enum('en_cours','complete','abandonne','suspendu') DEFAULT 'en_cours',
  `progression_pourcentage` int(11) DEFAULT 0,
  `certificat_genere` tinyint(1) DEFAULT 0,
  `certificat_url` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours_inscriptions`
--

INSERT INTO `cours_inscriptions` (`id`, `user_id`, `cours_id`, `date_inscription`, `date_fin`, `statut`, `progression_pourcentage`, `certificat_genere`, `certificat_url`, `created_at`, `updated_at`) VALUES
(1, 1, 4, '2025-08-11 11:46:57', NULL, 'en_cours', 0, 0, NULL, '2025-08-11 11:46:57', '2025-08-11 11:46:57'),
(2, 1, 5, '2025-08-11 11:56:05', NULL, 'en_cours', 0, 0, NULL, '2025-08-11 11:56:05', '2025-08-11 11:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `cours_lecons`
--

CREATE TABLE `cours_lecons` (
  `id` int(11) NOT NULL,
  `chapitre_id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `type_contenu` enum('video','texte','quiz','document','exercice') DEFAULT 'texte',
  `contenu` text DEFAULT NULL,
  `duree_minutes` int(11) DEFAULT 10,
  `ordre` int(11) DEFAULT 1,
  `est_gratuit` tinyint(1) DEFAULT 0,
  `points_completion` int(11) DEFAULT 10,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours_lecons`
--

INSERT INTO `cours_lecons` (`id`, `chapitre_id`, `titre`, `type_contenu`, `contenu`, `duree_minutes`, `ordre`, `est_gratuit`, `points_completion`, `created_at`, `updated_at`) VALUES
(1, 1, 'Les panneaux de danger', 'video', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 15, 0, 1, 10, '2025-08-10 06:31:41', '2025-08-10 06:31:41'),
(2, 5, 'Les panneaux de danger', 'video', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 15, 0, 1, 10, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(3, 5, 'Les panneaux d\'interdiction', 'texte', '<h4>Les panneaux d\'interdiction</h4>\n                         <p>Les panneaux d\'interdiction sont caractérisés par leur forme ronde, leur fond blanc et leur bordure rouge.</p>\n                         <ul>\n                         <li>Interdiction de tourner à droite</li>\n                         <li>Interdiction de dépasser</li>\n                         <li>Accès interdit</li>\n                         </ul>', 10, 0, 0, 10, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(4, 5, 'Quiz - Les panneaux', 'quiz', 'quiz_panneaux', 20, 0, 0, 20, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(5, 6, 'La priorité à droite', 'video', 'https://www.youtube.com/embed/abc123', 12, 0, 0, 10, '2025-08-10 06:32:08', '2025-08-10 06:32:08'),
(6, 6, 'Les ronds-points', 'texte', '<h4>Circulation dans les ronds-points</h4>\n                         <p>Dans un rond-point, la priorité est donnée aux véhicules déjà engagés dans l\'anneau.</p>\n                         <p>Règles importantes:</p>\n                         <ul>\n                         <li>Cédez le passage aux véhicules venant de gauche</li>\n                         <li>Signalez votre sortie avec le clignotant droit</li>\n                         <li>Ne changez pas de voie dans le rond-point</li>\n                         </ul>', 8, 0, 0, 10, '2025-08-10 06:32:09', '2025-08-10 06:32:09'),
(7, 6, 'Quiz - Les priorités', 'quiz', 'quiz_priorites', 15, 0, 0, 20, '2025-08-10 06:32:09', '2025-08-10 06:32:09'),
(8, 9, 'Les panneaux de danger', 'video', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 15, 0, 1, 10, '2025-08-11 11:38:22', '2025-08-11 11:38:22'),
(9, 9, 'Les panneaux d\'interdiction', 'texte', '<h4>Les panneaux d\'interdiction</h4>\n                         <p>Les panneaux d\'interdiction sont caractérisés par leur forme ronde, leur fond blanc et leur bordure rouge.</p>\n                         <ul>\n                         <li>Interdiction de tourner à droite</li>\n                         <li>Interdiction de dépasser</li>\n                         <li>Accès interdit</li>\n                         </ul>', 10, 0, 0, 10, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(10, 9, 'Quiz - Les panneaux', 'quiz', 'quiz_panneaux', 20, 0, 0, 20, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(11, 10, 'La priorité à droite', 'video', 'https://www.youtube.com/embed/abc123', 12, 0, 0, 10, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(12, 10, 'Les ronds-points', 'texte', '<h4>Circulation dans les ronds-points</h4>\n                         <p>Dans un rond-point, la priorité est donnée aux véhicules déjà engagés dans l\'anneau.</p>\n                         <p>Règles importantes:</p>\n                         <ul>\n                         <li>Cédez le passage aux véhicules venant de gauche</li>\n                         <li>Signalez votre sortie avec le clignotant droit</li>\n                         <li>Ne changez pas de voie dans le rond-point</li>\n                         </ul>', 8, 0, 0, 10, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(13, 10, 'Quiz - Les priorités', 'quiz', 'quiz_priorites', 15, 0, 0, 20, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(14, 13, 'Les panneaux de danger', 'video', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 15, 0, 1, 10, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(15, 13, 'Les panneaux d\'interdiction', 'texte', '<h4>Les panneaux d\'interdiction</h4>\n                         <p>Les panneaux d\'interdiction sont caractérisés par leur forme ronde, leur fond blanc et leur bordure rouge.</p>\n                         <ul>\n                         <li>Interdiction de tourner à droite</li>\n                         <li>Interdiction de dépasser</li>\n                         <li>Accès interdit</li>\n                         </ul>', 10, 0, 0, 10, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(16, 13, 'Quiz - Les panneaux', 'quiz', 'quiz_panneaux', 20, 0, 0, 20, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(17, 14, 'La priorité à droite', 'video', 'https://www.youtube.com/embed/abc123', 12, 0, 0, 10, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(18, 14, 'Les ronds-points', 'texte', '<h4>Circulation dans les ronds-points</h4>\n                         <p>Dans un rond-point, la priorité est donnée aux véhicules déjà engagés dans l\'anneau.</p>\n                         <p>Règles importantes:</p>\n                         <ul>\n                         <li>Cédez le passage aux véhicules venant de gauche</li>\n                         <li>Signalez votre sortie avec le clignotant droit</li>\n                         <li>Ne changez pas de voie dans le rond-point</li>\n                         </ul>', 8, 0, 0, 10, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(19, 14, 'Quiz - Les priorités', 'quiz', 'quiz_priorites', 15, 0, 0, 20, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(20, 18, 'Les panneaux de danger', 'video', 'https://www.youtube.com/embed/dQw4w9WgXcQ', 15, 0, 1, 10, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(21, 18, 'Les panneaux d\'interdiction', 'texte', '<h4>Les panneaux d\'interdiction</h4>\n                         <p>Les panneaux d\'interdiction sont caractérisés par leur forme ronde, leur fond blanc et leur bordure rouge.</p>\n                         <ul>\n                         <li>Interdiction de tourner à droite</li>\n                         <li>Interdiction de dépasser</li>\n                         <li>Accès interdit</li>\n                         </ul>', 10, 0, 0, 10, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(22, 18, 'Quiz - Les panneaux', 'quiz', 'quiz_panneaux', 20, 0, 0, 20, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(23, 19, 'La priorité à droite', 'video', 'https://www.youtube.com/embed/abc123', 12, 0, 0, 10, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(24, 19, 'Les ronds-points', 'texte', '<h4>Circulation dans les ronds-points</h4>\n                         <p>Dans un rond-point, la priorité est donnée aux véhicules déjà engagés dans l\'anneau.</p>\n                         <p>Règles importantes:</p>\n                         <ul>\n                         <li>Cédez le passage aux véhicules venant de gauche</li>\n                         <li>Signalez votre sortie avec le clignotant droit</li>\n                         <li>Ne changez pas de voie dans le rond-point</li>\n                         </ul>', 8, 0, 0, 10, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(25, 19, 'Quiz - Les priorités', 'quiz', 'quiz_priorites', 15, 0, 0, 20, '2025-08-11 11:56:05', '2025-08-11 11:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `cours_notes_utilisateur`
--

CREATE TABLE `cours_notes_utilisateur` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `lecon_id` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `est_prive` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cours_progres`
--

CREATE TABLE `cours_progres` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `chapitre_id` int(11) NOT NULL,
  `progression` int(11) DEFAULT 0,
  `temps_passe` int(11) DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `cours_progression`
--

CREATE TABLE `cours_progression` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `lecon_id` int(11) NOT NULL,
  `progression` int(11) DEFAULT 0,
  `temps_passe` int(11) DEFAULT 0,
  `statut` enum('non_commence','en_cours','complete') DEFAULT 'non_commence',
  `date_debut` datetime DEFAULT NULL,
  `date_fin` datetime DEFAULT NULL,
  `nb_visites` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours_progression`
--

INSERT INTO `cours_progression` (`id`, `user_id`, `lecon_id`, `progression`, `temps_passe`, `statut`, `date_debut`, `date_fin`, `nb_visites`, `created_at`, `updated_at`) VALUES
(1, 1, 20, 100, 0, 'complete', NULL, NULL, 0, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(2, 1, 21, 50, 0, 'en_cours', NULL, NULL, 0, '2025-08-11 11:56:05', '2025-08-11 11:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `cours_quiz_questions`
--

CREATE TABLE `cours_quiz_questions` (
  `id` int(11) NOT NULL,
  `lecon_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `type` enum('choix_unique','choix_multiple','vrai_faux','texte_court') DEFAULT 'choix_unique',
  `options` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`options`)),
  `reponse_correcte` text DEFAULT NULL,
  `explication` text DEFAULT NULL,
  `points` int(11) DEFAULT 1,
  `ordre` int(11) DEFAULT 1,
  `temps_limite_secondes` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `cours_quiz_questions`
--

INSERT INTO `cours_quiz_questions` (`id`, `lecon_id`, `question`, `type`, `options`, `reponse_correcte`, `explication`, `points`, `ordre`, `temps_limite_secondes`, `created_at`, `updated_at`) VALUES
(1, 10, 'Quelle est la forme des panneaux de danger ?', 'choix_unique', '[\"Ronde\",\"Triangulaire\",\"Carr\\u00e9e\",\"Octogonale\"]', '\"Triangulaire\"', 'Les panneaux de danger sont triangulaires avec une bordure rouge.', 2, 1, NULL, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(2, 10, 'Un panneau rond avec fond blanc et bordure rouge signifie :', 'choix_unique', '[\"Danger\",\"Interdiction\",\"Obligation\",\"Indication\"]', '\"Interdiction\"', 'Les panneaux d\'interdiction sont ronds avec fond blanc et bordure rouge.', 2, 1, NULL, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(3, 10, 'Le panneau STOP impose un arrêt complet.', 'vrai_faux', '[\"Vrai\",\"Faux\"]', '\"Vrai\"', 'Le panneau STOP impose un arrêt complet et le véhicule doit marquer l\'arrêt.', 1, 1, NULL, '2025-08-11 11:38:23', '2025-08-11 11:38:23'),
(4, 16, 'Quelle est la forme des panneaux de danger ?', 'choix_unique', '[\"Ronde\",\"Triangulaire\",\"Carr\\u00e9e\",\"Octogonale\"]', '\"Triangulaire\"', 'Les panneaux de danger sont triangulaires avec une bordure rouge.', 2, 1, NULL, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(5, 16, 'Un panneau rond avec fond blanc et bordure rouge signifie :', 'choix_unique', '[\"Danger\",\"Interdiction\",\"Obligation\",\"Indication\"]', '\"Interdiction\"', 'Les panneaux d\'interdiction sont ronds avec fond blanc et bordure rouge.', 2, 1, NULL, '2025-08-11 11:46:56', '2025-08-11 11:46:56'),
(6, 16, 'Le panneau STOP impose un arrêt complet.', 'vrai_faux', '[\"Vrai\",\"Faux\"]', '\"Vrai\"', 'Le panneau STOP impose un arrêt complet et le véhicule doit marquer l\'arrêt.', 1, 1, NULL, '2025-08-11 11:46:57', '2025-08-11 11:46:57'),
(7, 22, 'Quelle est la forme des panneaux de danger ?', 'choix_unique', '[\"Ronde\",\"Triangulaire\",\"Carr\\u00e9e\",\"Octogonale\"]', '\"Triangulaire\"', 'Les panneaux de danger sont triangulaires avec une bordure rouge.', 2, 1, NULL, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(8, 22, 'Un panneau rond avec fond blanc et bordure rouge signifie :', 'choix_unique', '[\"Danger\",\"Interdiction\",\"Obligation\",\"Indication\"]', '\"Interdiction\"', 'Les panneaux d\'interdiction sont ronds avec fond blanc et bordure rouge.', 2, 1, NULL, '2025-08-11 11:56:05', '2025-08-11 11:56:05'),
(9, 22, 'Le panneau STOP impose un arrêt complet.', 'vrai_faux', '[\"Vrai\",\"Faux\"]', '\"Vrai\"', 'Le panneau STOP impose un arrêt complet et le véhicule doit marquer l\'arrêt.', 1, 1, NULL, '2025-08-11 11:56:05', '2025-08-11 11:56:05');

-- --------------------------------------------------------

--
-- Structure de la table `examens`
--

CREATE TABLE `examens` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `difficulty` enum('facile','moyen','difficile') DEFAULT 'moyen',
  `time_limit` int(11) DEFAULT 60,
  `passing_score` int(11) DEFAULT 70,
  `max_attempts` int(11) DEFAULT 3,
  `created_by` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `examens`
--

INSERT INTO `examens` (`id`, `title`, `description`, `type`, `difficulty`, `time_limit`, `passing_score`, `max_attempts`, `created_by`, `is_active`, `created_at`) VALUES
(1, 'Examen Blanc Code', 'Test complet du code de la route', 'code', 'moyen', 30, 35, 3, 2, 1, '2025-09-12 07:32:37'),
(2, 'Quiz Signalisation', 'Test sur les panneaux', 'quiz', 'facile', 15, 80, 3, 2, 1, '2025-09-12 07:32:37'),
(3, 'Examen Priorités', 'Test sur les règles de priorité', 'priorites', 'difficile', 20, 75, 3, 5, 1, '2025-09-12 07:32:37');

-- --------------------------------------------------------

--
-- Structure de la table `exam_sessions`
--

CREATE TABLE `exam_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `score` int(11) DEFAULT NULL,
  `correct_answers` int(11) DEFAULT 0,
  `total_questions` int(11) DEFAULT 0,
  `passed` tinyint(1) DEFAULT 0,
  `status` enum('in_progress','completed','abandoned') DEFAULT 'in_progress'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `formations`
--

CREATE TABLE `formations` (
  `id` int(11) NOT NULL,
  `code` varchar(10) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `difficulty` enum('debutant','intermediaire','avance') DEFAULT 'debutant',
  `prix` decimal(10,2) DEFAULT 0.00,
  `status` enum('active','inactive','draft') DEFAULT 'active',
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `formations`
--

INSERT INTO `formations` (`id`, `code`, `nom`, `titre`, `description`, `type`, `difficulty`, `prix`, `status`, `image_url`, `created_at`, `updated_at`) VALUES
(1, 'PERM-B', 'Permis B - Voiture', 'Formation complète au permis B', 'Formation complète pour obtenir le permis de conduire catégorie B', 'permis', 'debutant', 0.00, 'active', NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(2, 'CODE-RT', 'Code de la route', 'Apprentissage du code de la route', 'Cours complet sur le code de la route français', 'code', 'debutant', 0.00, 'active', NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(3, 'SECU-RT', 'Sécurité routière', 'Sécurité et prévention routière', 'Formation sur la sécurité et la prévention des accidents', 'securite', 'intermediaire', 0.00, 'active', NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37');

-- --------------------------------------------------------

--
-- Structure de la table `javascript_errors`
--

CREATE TABLE `javascript_errors` (
  `id` int(11) NOT NULL,
  `error_message` text NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `line_number` int(11) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `url` varchar(255) DEFAULT NULL,
  `occurred_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `lecons`
--

CREATE TABLE `lecons` (
  `id` int(11) NOT NULL,
  `chapitre_id` int(11) NOT NULL,
  `titre` varchar(255) NOT NULL,
  `contenu` longtext DEFAULT NULL,
  `media_urls` text DEFAULT NULL,
  `type` enum('video','texte','quiz','exercice') DEFAULT 'texte',
  `duree_minutes` int(11) DEFAULT 0,
  `ordre` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `lecons`
--

INSERT INTO `lecons` (`id`, `chapitre_id`, `titre`, `contenu`, `media_urls`, `type`, `duree_minutes`, `ordre`, `created_at`) VALUES
(1, 1, 'Les panneaux de danger', 'Apprentissage des différents panneaux de danger...', NULL, 'texte', 30, 1, '2025-09-12 07:32:37'),
(2, 1, 'Les panneaux d\'obligation', 'Comprendre les panneaux d\'obligation...', NULL, 'texte', 25, 2, '2025-09-12 07:32:37'),
(3, 2, 'La priorité à droite', 'Règle fondamentale de la priorité à droite...', NULL, 'texte', 20, 1, '2025-09-12 07:32:37'),
(4, 2, 'Les ronds-points', 'Circulation dans les ronds-points...', NULL, 'video', 15, 2, '2025-09-12 07:32:37'),
(5, 6, 'Introduction au chapitre', '<h2>Introduction au chapitre</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Introduction aux situations particulières</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 1, '2025-09-15 07:34:23'),
(6, 6, 'Principes et règles de base', '<h2>Principes et règles de base</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Introduction aux situations particulières</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 15, 2, '2025-09-15 07:34:23'),
(7, 6, 'Cas pratiques et exemples', '<h2>Cas pratiques et exemples</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Introduction aux situations particulières</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 20, 3, '2025-09-15 07:34:23'),
(8, 6, 'Quiz et exercices', '<h2>Quiz et exercices</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Introduction aux situations particulières</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 4, '2025-09-15 07:34:23'),
(9, 7, 'Introduction au chapitre', '<h2>Introduction au chapitre</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite de nuit</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 1, '2025-09-15 07:34:23'),
(10, 7, 'Principes et règles de base', '<h2>Principes et règles de base</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite de nuit</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 15, 2, '2025-09-15 07:34:23'),
(11, 7, 'Cas pratiques et exemples', '<h2>Cas pratiques et exemples</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite de nuit</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 20, 3, '2025-09-15 07:34:23'),
(12, 7, 'Quiz et exercices', '<h2>Quiz et exercices</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite de nuit</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 4, '2025-09-15 07:34:23'),
(13, 8, 'Introduction au chapitre', '<h2>Introduction au chapitre</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite par mauvais temps</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 1, '2025-09-15 07:34:23'),
(14, 8, 'Principes et règles de base', '<h2>Principes et règles de base</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite par mauvais temps</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 15, 2, '2025-09-15 07:34:23'),
(15, 8, 'Cas pratiques et exemples', '<h2>Cas pratiques et exemples</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite par mauvais temps</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 20, 3, '2025-09-15 07:34:23'),
(16, 8, 'Quiz et exercices', '<h2>Quiz et exercices</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite par mauvais temps</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 4, '2025-09-15 07:34:23'),
(17, 9, 'Introduction au chapitre', '<h2>Introduction au chapitre</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Situations d\'urgence</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 1, '2025-09-15 07:34:23'),
(18, 9, 'Principes et règles de base', '<h2>Principes et règles de base</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Situations d\'urgence</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 15, 2, '2025-09-15 07:34:23'),
(19, 9, 'Cas pratiques et exemples', '<h2>Cas pratiques et exemples</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Situations d\'urgence</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 20, 3, '2025-09-15 07:34:23'),
(20, 9, 'Quiz et exercices', '<h2>Quiz et exercices</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Situations d\'urgence</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 4, '2025-09-15 07:34:23'),
(21, 10, 'Introduction au chapitre', '<h2>Introduction au chapitre</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite écologique</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 1, '2025-09-15 07:34:23'),
(22, 10, 'Principes et règles de base', '<h2>Principes et règles de base</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite écologique</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 15, 2, '2025-09-15 07:34:23'),
(23, 10, 'Cas pratiques et exemples', '<h2>Cas pratiques et exemples</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite écologique</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 20, 3, '2025-09-15 07:34:23'),
(24, 10, 'Quiz et exercices', '<h2>Quiz et exercices</h2>\n<p>Contenu détaillé de la leçon pour le chapitre: Conduite écologique</p>\n<ul>\n<li>Point important 1</li>\n<li>Point important 2</li>\n<li>Point important 3</li>\n</ul>', NULL, 'texte', 10, 4, '2025-09-15 07:34:23'),
(25, 11, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Installation au poste de conduite</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(26, 11, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Installation au poste de conduite</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(27, 11, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Installation au poste de conduite</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(28, 12, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Les manœuvres</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(29, 12, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Les manœuvres</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(30, 12, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Les manœuvres</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(31, 13, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Conduite en ville</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(32, 13, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Conduite en ville</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(33, 13, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Conduite en ville</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(34, 14, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Conduite sur autoroute</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(35, 14, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Conduite sur autoroute</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(36, 14, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Conduite sur autoroute</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(37, 15, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Éco-conduite</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(38, 15, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Éco-conduite</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(39, 15, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Éco-conduite</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(40, 16, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Nouveautés 2024</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(41, 16, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Nouveautés 2024</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(42, 16, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Nouveautés 2024</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(43, 17, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Thème 1 : La circulation</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(44, 17, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Thème 1 : La circulation</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(45, 17, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Thème 1 : La circulation</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(46, 18, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Thème 2 : Le conducteur</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(47, 18, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Thème 2 : Le conducteur</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(48, 18, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Thème 2 : Le conducteur</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(49, 19, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Thème 3 : Les autres usagers</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(50, 19, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Thème 3 : Les autres usagers</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(51, 19, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Thème 3 : Les autres usagers</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(52, 20, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Thème 4 : L\'environnement</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(53, 20, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Thème 4 : L\'environnement</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(54, 20, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Thème 4 : L\'environnement</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45'),
(55, 21, 'Introduction', '<h3>Introduction</h3><p>Contenu de la leçon pour Examens blancs</p>', NULL, 'texte', 10, 1, '2025-09-15 07:50:45'),
(56, 21, 'Concepts clés', '<h3>Concepts clés</h3><p>Contenu de la leçon pour Examens blancs</p>', NULL, 'texte', 15, 2, '2025-09-15 07:50:45'),
(57, 21, 'Exercices', '<h3>Exercices</h3><p>Contenu de la leçon pour Examens blancs</p>', NULL, 'texte', 10, 3, '2025-09-15 07:50:45');

-- --------------------------------------------------------

--
-- Structure de la table `meetings`
--

CREATE TABLE `meetings` (
  `id` int(11) NOT NULL,
  `instructor_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `meeting_id` varchar(100) NOT NULL,
  `scheduled_at` datetime DEFAULT NULL,
  `duration_minutes` int(11) DEFAULT 60,
  `max_participants` int(11) DEFAULT 50,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `message_type` enum('text','file','voice','image') DEFAULT 'text',
  `file_path` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `deleted_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `messages`
--

INSERT INTO `messages` (`id`, `sender_id`, `recipient_id`, `content`, `message_type`, `file_path`, `is_read`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 1, 2, 'Bonjour ! Comment allez-vous ?', 'text', NULL, 1, '2025-09-18 08:06:55', '2025-09-18 12:28:02', NULL),
(2, 2, 1, 'Bonjour ! Je vais bien merci, et vous ?', 'text', NULL, 1, '2025-09-18 08:06:55', '2025-09-18 13:24:56', NULL),
(3, 1, 2, 'Très bien également ! Avez-vous des questions sur le cours ?', 'text', NULL, 1, '2025-09-18 08:06:55', '2025-09-18 12:28:02', NULL),
(4, 2, 1, 'salut', 'text', NULL, 1, '2025-09-18 12:28:20', '2025-09-18 13:24:56', NULL),
(5, 2, 1, 'salut', 'text', NULL, 1, '2025-09-18 13:06:36', '2025-09-18 13:24:56', NULL),
(6, 2, 5, 'salut', 'text', NULL, 0, '2025-09-18 13:06:48', '2025-09-18 13:06:48', NULL),
(7, 2, 3, 'salut', 'text', NULL, 1, '2025-09-18 13:07:03', '2025-09-18 15:12:46', NULL),
(8, 1, 2, 'salut', 'text', NULL, 1, '2025-09-18 13:25:17', '2025-09-18 15:11:58', NULL),
(9, 1, 5, 'salut', 'text', NULL, 0, '2025-09-18 13:25:30', '2025-09-18 13:25:30', NULL),
(10, 1, 2, 'Message vocal', 'voice', 'uploads/messages/68cc174060f16_1758205760.webm', 1, '2025-09-18 14:29:20', '2025-09-18 15:11:58', NULL),
(11, 1, 3, 'salut', 'text', NULL, 1, '2025-09-18 14:40:14', '2025-09-18 15:12:46', NULL),
(12, 1, 5, 'Message vocal', 'voice', 'uploads/messages/68cc1f48b64ba_1758207816.webm', 0, '2025-09-18 15:03:36', '2025-09-18 15:03:36', NULL),
(19, 2, 1, 'Message vocal', 'voice', 'uploads/messages/68cd0d6d4c3ca_1758268781.webm', 1, '2025-09-19 07:59:41', '2025-09-19 08:50:52', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `page_metrics`
--

CREATE TABLE `page_metrics` (
  `id` int(11) NOT NULL,
  `page_url` varchar(255) NOT NULL,
  `load_time` float NOT NULL,
  `largest_contentful_paint` float DEFAULT NULL,
  `first_input_delay` float DEFAULT NULL,
  `cumulative_layout_shift` float DEFAULT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `page_metrics`
--

INSERT INTO `page_metrics` (`id`, `page_url`, `load_time`, `largest_contentful_paint`, `first_input_delay`, `cumulative_layout_shift`, `recorded_at`) VALUES
(1, '/I-Tatitra/messages.php', 1250.5, 1800.2, 80.5, 0.12, '2025-09-19 09:00:55'),
(2, '/I-Tatitra/dashboard.php', 980.3, 1200.8, 45.2, 0.08, '2025-09-19 09:00:55'),
(3, '/I-Tatitra/cours.php', 1580.7, 2100.4, 120.3, 0.15, '2025-09-19 09:00:55'),
(4, '/I-Tatitra/login.php', 650.1, 850.6, 35.1, 0.05, '2025-09-19 09:00:55'),
(5, '/I-Tatitra/admin/certificates-management.php', 2100.8, 2800.5, 150.8, 0.18, '2025-09-19 09:00:55');

-- --------------------------------------------------------

--
-- Structure de la table `performance_metrics`
--

CREATE TABLE `performance_metrics` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `name` varchar(100) NOT NULL,
  `value` float NOT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `progression_cours`
--

CREATE TABLE `progression_cours` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `lecon_id` int(11) NOT NULL,
  `progression` int(11) DEFAULT 0,
  `temps_passe` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `system_alerts`
--

CREATE TABLE `system_alerts` (
  `id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `severity` enum('info','warning','critical') DEFAULT 'info',
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `acknowledged` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `system_dashboard`
--

CREATE TABLE `system_dashboard` (
  `id` int(11) NOT NULL,
  `metric` varchar(50) NOT NULL,
  `value` varchar(100) NOT NULL,
  `unit` varchar(20) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `system_dashboard`
--

INSERT INTO `system_dashboard` (`id`, `metric`, `value`, `unit`, `updated_at`) VALUES
(1, 'health_score', '95.5', '%', '2025-09-19 09:00:47'),
(2, 'active_sessions', '12', 'count', '2025-09-19 09:00:47'),
(3, 'critical_alerts', '0', 'count', '2025-09-19 09:00:47'),
(4, 'avg_response_time', '250', 'ms', '2025-09-19 09:00:47');

-- --------------------------------------------------------

--
-- Structure de la table `test_results`
--

CREATE TABLE `test_results` (
  `id` int(11) NOT NULL,
  `test_run_id` int(11) NOT NULL,
  `test_name` varchar(255) NOT NULL,
  `status` enum('passed','failed') NOT NULL,
  `duration` float DEFAULT NULL,
  `error_message` text DEFAULT NULL,
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `test_runs`
--

CREATE TABLE `test_runs` (
  `id` int(11) NOT NULL,
  `suite_name` varchar(100) NOT NULL,
  `status` enum('running','passed','failed') DEFAULT 'running',
  `tests_passed` int(11) DEFAULT 0,
  `tests_failed` int(11) DEFAULT 0,
  `tests_total` int(11) DEFAULT 0,
  `duration` float DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_badges`
--

CREATE TABLE `user_badges` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `badge_type` varchar(50) NOT NULL,
  `earned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Structure de la table `user_gamification`
--

CREATE TABLE `user_gamification` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `points` int(11) DEFAULT 0,
  `level` int(11) DEFAULT 1,
  `badges_earned` int(11) DEFAULT 0,
  `streak_days` int(11) DEFAULT 0,
  `last_activity` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `user_gamification`
--

INSERT INTO `user_gamification` (`id`, `user_id`, `points`, `level`, `badges_earned`, `streak_days`, `last_activity`, `created_at`, `updated_at`) VALUES
(1, 1, 0, 1, 0, 0, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(2, 2, 0, 1, 0, 0, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(3, 3, 0, 1, 0, 0, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(4, 4, 0, 1, 0, 0, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(5, 5, 0, 1, 0, 0, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37');

-- --------------------------------------------------------

--
-- Structure de la table `utilisateurs`
--

CREATE TABLE `utilisateurs` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `prenom` varchar(100) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `type_permis` varchar(10) DEFAULT 'B',
  `role` enum('apprenant','instructeur','admin') DEFAULT 'apprenant',
  `actif` tinyint(1) DEFAULT 1,
  `derniere_connexion` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `utilisateurs`
--

INSERT INTO `utilisateurs` (`id`, `email`, `password`, `prenom`, `nom`, `telephone`, `date_naissance`, `type_permis`, `role`, `actif`, `derniere_connexion`, `created_at`, `updated_at`) VALUES
(1, 'admin@itatitra.mg', '$2y$10$wuSUOMdgoMxW8lNsxuPEXOXLNEITHRx3umCo9QHVBNKWY4FWlVKBi', 'Admin', 'System', NULL, NULL, 'B', 'admin', 1, '2025-09-19 14:12:59', '2025-09-12 07:32:37', '2025-09-19 14:12:59'),
(2, 'instructor@itatitra.mg', '$2y$10$YXlVwwR2D9m9HQA9pMKJ0eGsdEroa5DSDOmT.S6eX8cNnr.ekVcN6', 'Jean', 'Instructor', NULL, NULL, 'B', 'instructeur', 1, '2025-09-19 10:58:31', '2025-09-12 07:32:37', '2025-09-19 10:58:31'),
(3, 'student@itatitra.mg', '$2y$10$qzih5.0hLmefuxYakU1JNeYq/NBT4n80ds3H/PsZJ5b8FJa.9l/G6', 'Marie', 'Student', NULL, NULL, 'B', 'apprenant', 1, '2025-09-19 11:02:44', '2025-09-12 07:32:37', '2025-09-19 14:34:22'),
(4, 'john.doe@example.com', '$2y$10$E1kPqM5vx5vH.PvXKJQY9OqVqLnFRD9wz2wGXtXYZJQxKvnEWLkVu', 'John', 'Doe', NULL, NULL, 'B', 'apprenant', 1, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37'),
(5, 'alice.martin@example.com', '$2y$10$E1kPqM5vx5vH.PvXKJQY9OqVqLnFRD9wz2wGXtXYZJQxKvnEWLkVu', 'Alice', 'Martin', NULL, NULL, 'B', 'instructeur', 1, NULL, '2025-09-12 07:32:37', '2025-09-12 07:32:37');

-- --------------------------------------------------------

--
-- Structure de la table `webrtc_signals`
--

CREATE TABLE `webrtc_signals` (
  `id` int(11) NOT NULL,
  `from_user_id` int(11) NOT NULL,
  `target_user_id` int(11) NOT NULL,
  `signal_type` enum('call-offer','call-answer','call-reject','call-end','ice-candidate') NOT NULL,
  `signal_data` text DEFAULT NULL,
  `processed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `webrtc_signals`
--

INSERT INTO `webrtc_signals` (`id`, `from_user_id`, `target_user_id`, `signal_type`, `signal_data`, `processed`, `created_at`) VALUES
(1, 2, 3, 'call-offer', '{\"offer\":{\"type\":\"offer\",\"sdp\":\"v=0\\r\\no=mozilla...THIS_IS_SDPARTA-99.0 3170516579798879491 0 IN IP4 0.0.0.0\\r\\ns=-\\r\\nt=0 0\\r\\na=fingerprint:sha-256 60:AE:DD:B2:90:6A:35:15:C0:AA:01:0E:01:57:1A:C5:62:D7:88:5B:BD:76:5B:22:0F:9A:09:34:8F:C7:1E:FE\\r\\na=group:BUNDLE 0 1\\r\\na=ice-options:trickle\\r\\na=msid-semantic:WMS *\\r\\nm=audio 9 UDP\\/TLS\\/RTP\\/SAVPF 109 9 0 8 101\\r\\nc=IN IP4 0.0.0.0\\r\\na=sendrecv\\r\\na=extmap:1 urn:ietf:params:rtp-hdrext:ssrc-audio-level\\r\\na=extmap:2\\/recvonly urn:ietf:params:rtp-hdrext:csrc-audio-level\\r\\na=extmap:3 urn:ietf:params:rtp-hdrext:sdes:mid\\r\\na=extmap-allow-mixed\\r\\na=fmtp:109 maxplaybackrate=48000;stereo=1;useinbandfec=1\\r\\na=fmtp:101 0-15\\r\\na=ice-pwd:a086bc0481980b88d65ba2350233dd11\\r\\na=ice-ufrag:62ad5253\\r\\na=mid:0\\r\\na=msid:{bf9d06ae-a0a6-4539-8679-5b8c6c42ad0d} {855c53ec-f082-46b5-9ed5-f8a1a7ddd24e}\\r\\na=rtcp-mux\\r\\na=rtpmap:109 opus\\/48000\\/2\\r\\na=rtpmap:9 G722\\/8000\\/1\\r\\na=rtpmap:0 PCMU\\/8000\\r\\na=rtpmap:8 PCMA\\/8000\\r\\na=rtpmap:101 telephone-event\\/8000\\/1\\r\\na=setup:actpass\\r\\na=ssrc:3180660769 cname:{2a93ea09-f477-4632-828e-58b0aadd3629}\\r\\nm=video 9 UDP\\/TLS\\/RTP\\/SAVPF 120 124 121 125 126 127 97 98 105 106 103 104 99 100 123 122 119\\r\\nc=IN IP4 0.0.0.0\\r\\na=sendrecv\\r\\na=extmap:3 urn:ietf:params:rtp-hdrext:sdes:mid\\r\\na=extmap:4 http:\\/\\/www.webrtc.org\\/experiments\\/rtp-hdrext\\/abs-send-time\\r\\na=extmap:5 urn:ietf:params:rtp-hdrext:toffset\\r\\na=extmap:6\\/recvonly http:\\/\\/www.webrtc.org\\/experiments\\/rtp-hdrext\\/playout-delay\\r\\na=extmap:7 http:\\/\\/www.ietf.org\\/id\\/draft-holmer-rmcat-transport-wide-cc-extensions-01\\r\\na=extmap-allow-mixed\\r\\na=fmtp:126 profile-level-id=42e01f;level-asymmetry-allowed=1;packetization-mode=1\\r\\na=fmtp:97 profile-level-id=42e01f;level-asymmetry-allowed=1\\r\\na=fmtp:105 profile-level-id=42001f;level-asymmetry-allowed=1;packetization-mode=1\\r\\na=fmtp:103 profile-level-id=42001f;level-asymmetry-allowed=1\\r\\na=fmtp:120 max-fs=12288;max-fr=60\\r\\na=fmtp:124 apt=120\\r\\na=fmtp:121 max-fs=12288;max-fr=60\\r\\na=fmtp:125 apt=121\\r\\na=fmtp:127 apt=126\\r\\na=fmtp:98 apt=97\\r\\na=fmtp:106 apt=105\\r\\na=fmtp:104 apt=103\\r\\na=fmtp:100 apt=99\\r\\na=fmtp:119 apt=122\\r\\na=ice-pwd:a086bc0481980b88d65ba2350233dd11\\r\\na=ice-ufrag:62ad5253\\r\\na=mid:1\\r\\na=msid:{bf9d06ae-a0a6-4539-8679-5b8c6c42ad0d} {71fdc598-0687-4a66-8efd-9a29042bb295}\\r\\na=rtcp-fb:120 nack\\r\\na=rtcp-fb:120 nack pli\\r\\na=rtcp-fb:120 ccm fir\\r\\na=rtcp-fb:120 goog-remb\\r\\na=rtcp-fb:120 transport-cc\\r\\na=rtcp-fb:121 nack\\r\\na=rtcp-fb:121 nack pli\\r\\na=rtcp-fb:121 ccm fir\\r\\na=rtcp-fb:121 goog-remb\\r\\na=rtcp-fb:121 transport-cc\\r\\na=rtcp-fb:126 nack\\r\\na=rtcp-fb:126 nack pli\\r\\na=rtcp-fb:126 ccm fir\\r\\na=rtcp-fb:126 goog-remb\\r\\na=rtcp-fb:126 transport-cc\\r\\na=rtcp-fb:97 nack\\r\\na=rtcp-fb:97 nack pli\\r\\na=rtcp-fb:97 ccm fir\\r\\na=rtcp-fb:97 goog-remb\\r\\na=rtcp-fb:97 transport-cc\\r\\na=rtcp-fb:105 nack\\r\\na=rtcp-fb:105 nack pli\\r\\na=rtcp-fb:105 ccm fir\\r\\na=rtcp-fb:105 goog-remb\\r\\na=rtcp-fb:105 transport-cc\\r\\na=rtcp-fb:103 nack\\r\\na=rtcp-fb:103 nack pli\\r\\na=rtcp-fb:103 ccm fir\\r\\na=rtcp-fb:103 goog-remb\\r\\na=rtcp-fb:103 transport-cc\\r\\na=rtcp-fb:99 nack\\r\\na=rtcp-fb:99 nack pli\\r\\na=rtcp-fb:99 ccm fir\\r\\na=rtcp-fb:99 goog-remb\\r\\na=rtcp-fb:99 transport-cc\\r\\na=rtcp-fb:123 nack\\r\\na=rtcp-fb:123 nack pli\\r\\na=rtcp-fb:123 ccm fir\\r\\na=rtcp-fb:123 goog-remb\\r\\na=rtcp-fb:123 transport-cc\\r\\na=rtcp-fb:122 nack\\r\\na=rtcp-fb:122 nack pli\\r\\na=rtcp-fb:122 ccm fir\\r\\na=rtcp-fb:122 goog-remb\\r\\na=rtcp-fb:122 transport-cc\\r\\na=rtcp-mux\\r\\na=rtcp-rsize\\r\\na=rtpmap:120 VP8\\/90000\\r\\na=rtpmap:124 rtx\\/90000\\r\\na=rtpmap:121 VP9\\/90000\\r\\na=rtpmap:125 rtx\\/90000\\r\\na=rtpmap:126 H264\\/90000\\r\\na=rtpmap:127 rtx\\/90000\\r\\na=rtpmap:97 H264\\/90000\\r\\na=rtpmap:98 rtx\\/90000\\r\\na=rtpmap:105 H264\\/90000\\r\\na=rtpmap:106 rtx\\/90000\\r\\na=rtpmap:103 H264\\/90000\\r\\na=rtpmap:104 rtx\\/90000\\r\\na=rtpmap:99 AV1\\/90000\\r\\na=rtpmap:100 rtx\\/90000\\r\\na=rtpmap:123 ulpfec\\/90000\\r\\na=rtpmap:122 red\\/90000\\r\\na=rtpmap:119 rtx\\/90000\\r\\na=setup:actpass\\r\\na=ssrc:3221616135 cname:{2a93ea09-f477-4632-828e-58b0aadd3629}\\r\\na=ssrc:1489050568 cname:{2a93ea09-f477-4632-828e-58b0aadd3629}\\r\\na=ssrc-group:FID 3221616135 1489050568\\r\\n\"},\"callType\":\"video\",\"callerName\":\"Messages\"}', 1, '2025-09-19 04:29:28'),
(2, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 1 UDP 2122252543 fd22:616e:a3de:c000:1c79:742b:af82:d968 51461 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(3, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 1 UDP 2122187007 192.168.1.170 61298 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(4, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 1 TCP 2105524479 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(5, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 2 TCP 2105458942 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(6, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 2 UDP 2122252542 fd22:616e:a3de:c000:1c79:742b:af82:d968 50378 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(7, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 2 UDP 2122187006 192.168.1.170 60431 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(8, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 2 TCP 2105524478 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(9, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 1 TCP 2105458943 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(10, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 1 UDP 2122252543 fd22:616e:a3de:c000:1c79:742b:af82:d968 64542 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(11, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 1 UDP 2122187007 192.168.1.170 60180 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(12, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 1 TCP 2105524479 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(13, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 1 TCP 2105458943 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(14, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 2 UDP 2122252542 fd22:616e:a3de:c000:1c79:742b:af82:d968 64870 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(15, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 2 UDP 2122187006 192.168.1.170 59424 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(16, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 2 TCP 2105524478 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(17, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 2 TCP 2105458942 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(18, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:3 1 UDP 1685987327 41.74.209.125 61298 typ srflx raddr 192.168.1.170 rport 61298\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(19, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:3 2 UDP 1685987326 41.74.209.125 60431 typ srflx raddr 192.168.1.170 rport 60431\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(20, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:3 1 UDP 1685987327 41.74.209.125 60180 typ srflx raddr 192.168.1.170 rport 60180\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:28'),
(21, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:3 2 UDP 1685987326 41.74.209.125 59424 typ srflx raddr 192.168.1.170 rport 59424\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:29'),
(22, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:29'),
(23, 2, 3, 'ice-candidate', '{\"candidate\":{\"candidate\":\"\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"62ad5253\"}}', 1, '2025-09-19 04:29:29'),
(24, 2, 3, 'call-end', '{}', 1, '2025-09-19 04:29:47'),
(25, 2, 1, 'call-offer', '{\"offer\":{\"type\":\"offer\",\"sdp\":\"v=0\\r\\no=mozilla...THIS_IS_SDPARTA-99.0 255050748388626924 0 IN IP4 0.0.0.0\\r\\ns=-\\r\\nt=0 0\\r\\na=fingerprint:sha-256 C3:A6:E2:EB:24:D7:21:1E:A7:46:25:75:66:40:01:D0:BD:EF:38:6D:0D:3F:AA:ED:AE:2B:B5:A7:AE:6B:4B:44\\r\\na=group:BUNDLE 0 1\\r\\na=ice-options:trickle\\r\\na=msid-semantic:WMS *\\r\\nm=audio 9 UDP\\/TLS\\/RTP\\/SAVPF 109 9 0 8 101\\r\\nc=IN IP4 0.0.0.0\\r\\na=sendrecv\\r\\na=extmap:1 urn:ietf:params:rtp-hdrext:ssrc-audio-level\\r\\na=extmap:2\\/recvonly urn:ietf:params:rtp-hdrext:csrc-audio-level\\r\\na=extmap:3 urn:ietf:params:rtp-hdrext:sdes:mid\\r\\na=extmap-allow-mixed\\r\\na=fmtp:109 maxplaybackrate=48000;stereo=1;useinbandfec=1\\r\\na=fmtp:101 0-15\\r\\na=ice-pwd:7e36345d840dd42ba600260252ce1c22\\r\\na=ice-ufrag:2e61fbaa\\r\\na=mid:0\\r\\na=msid:{3651a212-e755-4ef4-8046-764fec37ce1f} {739b1297-c028-4e97-8fe1-8bd23dc34072}\\r\\na=rtcp-mux\\r\\na=rtpmap:109 opus\\/48000\\/2\\r\\na=rtpmap:9 G722\\/8000\\/1\\r\\na=rtpmap:0 PCMU\\/8000\\r\\na=rtpmap:8 PCMA\\/8000\\r\\na=rtpmap:101 telephone-event\\/8000\\/1\\r\\na=setup:actpass\\r\\na=ssrc:3633792879 cname:{c670993a-8fa6-4ab5-8c98-5cf4e49b85cf}\\r\\nm=video 9 UDP\\/TLS\\/RTP\\/SAVPF 120 124 121 125 126 127 97 98 105 106 103 104 99 100 123 122 119\\r\\nc=IN IP4 0.0.0.0\\r\\na=sendrecv\\r\\na=extmap:3 urn:ietf:params:rtp-hdrext:sdes:mid\\r\\na=extmap:4 http:\\/\\/www.webrtc.org\\/experiments\\/rtp-hdrext\\/abs-send-time\\r\\na=extmap:5 urn:ietf:params:rtp-hdrext:toffset\\r\\na=extmap:6\\/recvonly http:\\/\\/www.webrtc.org\\/experiments\\/rtp-hdrext\\/playout-delay\\r\\na=extmap:7 http:\\/\\/www.ietf.org\\/id\\/draft-holmer-rmcat-transport-wide-cc-extensions-01\\r\\na=extmap-allow-mixed\\r\\na=fmtp:126 profile-level-id=42e01f;level-asymmetry-allowed=1;packetization-mode=1\\r\\na=fmtp:97 profile-level-id=42e01f;level-asymmetry-allowed=1\\r\\na=fmtp:105 profile-level-id=42001f;level-asymmetry-allowed=1;packetization-mode=1\\r\\na=fmtp:103 profile-level-id=42001f;level-asymmetry-allowed=1\\r\\na=fmtp:120 max-fs=12288;max-fr=60\\r\\na=fmtp:124 apt=120\\r\\na=fmtp:121 max-fs=12288;max-fr=60\\r\\na=fmtp:125 apt=121\\r\\na=fmtp:127 apt=126\\r\\na=fmtp:98 apt=97\\r\\na=fmtp:106 apt=105\\r\\na=fmtp:104 apt=103\\r\\na=fmtp:100 apt=99\\r\\na=fmtp:119 apt=122\\r\\na=ice-pwd:7e36345d840dd42ba600260252ce1c22\\r\\na=ice-ufrag:2e61fbaa\\r\\na=mid:1\\r\\na=msid:{3651a212-e755-4ef4-8046-764fec37ce1f} {d9817e2d-f150-427c-8ff4-6af0eecf243f}\\r\\na=rtcp-fb:120 nack\\r\\na=rtcp-fb:120 nack pli\\r\\na=rtcp-fb:120 ccm fir\\r\\na=rtcp-fb:120 goog-remb\\r\\na=rtcp-fb:120 transport-cc\\r\\na=rtcp-fb:121 nack\\r\\na=rtcp-fb:121 nack pli\\r\\na=rtcp-fb:121 ccm fir\\r\\na=rtcp-fb:121 goog-remb\\r\\na=rtcp-fb:121 transport-cc\\r\\na=rtcp-fb:126 nack\\r\\na=rtcp-fb:126 nack pli\\r\\na=rtcp-fb:126 ccm fir\\r\\na=rtcp-fb:126 goog-remb\\r\\na=rtcp-fb:126 transport-cc\\r\\na=rtcp-fb:97 nack\\r\\na=rtcp-fb:97 nack pli\\r\\na=rtcp-fb:97 ccm fir\\r\\na=rtcp-fb:97 goog-remb\\r\\na=rtcp-fb:97 transport-cc\\r\\na=rtcp-fb:105 nack\\r\\na=rtcp-fb:105 nack pli\\r\\na=rtcp-fb:105 ccm fir\\r\\na=rtcp-fb:105 goog-remb\\r\\na=rtcp-fb:105 transport-cc\\r\\na=rtcp-fb:103 nack\\r\\na=rtcp-fb:103 nack pli\\r\\na=rtcp-fb:103 ccm fir\\r\\na=rtcp-fb:103 goog-remb\\r\\na=rtcp-fb:103 transport-cc\\r\\na=rtcp-fb:99 nack\\r\\na=rtcp-fb:99 nack pli\\r\\na=rtcp-fb:99 ccm fir\\r\\na=rtcp-fb:99 goog-remb\\r\\na=rtcp-fb:99 transport-cc\\r\\na=rtcp-fb:123 nack\\r\\na=rtcp-fb:123 nack pli\\r\\na=rtcp-fb:123 ccm fir\\r\\na=rtcp-fb:123 goog-remb\\r\\na=rtcp-fb:123 transport-cc\\r\\na=rtcp-fb:122 nack\\r\\na=rtcp-fb:122 nack pli\\r\\na=rtcp-fb:122 ccm fir\\r\\na=rtcp-fb:122 goog-remb\\r\\na=rtcp-fb:122 transport-cc\\r\\na=rtcp-mux\\r\\na=rtcp-rsize\\r\\na=rtpmap:120 VP8\\/90000\\r\\na=rtpmap:124 rtx\\/90000\\r\\na=rtpmap:121 VP9\\/90000\\r\\na=rtpmap:125 rtx\\/90000\\r\\na=rtpmap:126 H264\\/90000\\r\\na=rtpmap:127 rtx\\/90000\\r\\na=rtpmap:97 H264\\/90000\\r\\na=rtpmap:98 rtx\\/90000\\r\\na=rtpmap:105 H264\\/90000\\r\\na=rtpmap:106 rtx\\/90000\\r\\na=rtpmap:103 H264\\/90000\\r\\na=rtpmap:104 rtx\\/90000\\r\\na=rtpmap:99 AV1\\/90000\\r\\na=rtpmap:100 rtx\\/90000\\r\\na=rtpmap:123 ulpfec\\/90000\\r\\na=rtpmap:122 red\\/90000\\r\\na=rtpmap:119 rtx\\/90000\\r\\na=setup:actpass\\r\\na=ssrc:3372909528 cname:{c670993a-8fa6-4ab5-8c98-5cf4e49b85cf}\\r\\na=ssrc:3078080805 cname:{c670993a-8fa6-4ab5-8c98-5cf4e49b85cf}\\r\\na=ssrc-group:FID 3372909528 3078080805\\r\\n\"},\"callType\":\"video\",\"callerName\":\"Messages\"}', 1, '2025-09-19 07:59:53'),
(26, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 1 UDP 2122187007 192.168.1.170 51286 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(27, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 1 UDP 2122252543 fd22:616e:a3de:c000:1c79:742b:af82:d968 56365 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(28, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 1 TCP 2105458943 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(29, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 1 TCP 2105524479 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(30, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 2 UDP 2122187006 192.168.1.170 64966 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(31, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 2 UDP 2122252542 fd22:616e:a3de:c000:1c79:742b:af82:d968 59211 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(32, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 2 TCP 2105458942 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(33, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 2 TCP 2105524478 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(34, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 1 UDP 2122187007 192.168.1.170 54481 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(35, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 2 UDP 2122187006 192.168.1.170 55605 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(36, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 1 TCP 2105524479 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(37, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 1 TCP 2105458943 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(38, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 1 UDP 2122252543 fd22:616e:a3de:c000:1c79:742b:af82:d968 58401 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(39, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 2 TCP 2105458942 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(40, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 2 TCP 2105524478 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(41, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 2 UDP 2122252542 fd22:616e:a3de:c000:1c79:742b:af82:d968 54328 typ host\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(42, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:1 1 UDP 1685987327 41.74.209.210 51286 typ srflx raddr 192.168.1.170 rport 51286\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(43, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:1 2 UDP 1685987326 41.74.209.210 55605 typ srflx raddr 192.168.1.170 rport 55605\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(44, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:1 2 UDP 1685987326 41.74.209.210 64966 typ srflx raddr 192.168.1.170 rport 64966\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(45, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:1 1 UDP 1685987327 41.74.209.210 54481 typ srflx raddr 192.168.1.170 rport 54481\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:53'),
(46, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"\",\"sdpMLineIndex\":1,\"sdpMid\":\"1\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:57'),
(47, 2, 1, 'ice-candidate', '{\"candidate\":{\"candidate\":\"\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"2e61fbaa\"}}', 1, '2025-09-19 07:59:57'),
(48, 3, 2, 'call-end', '{}', 0, '2025-09-19 08:02:53'),
(49, 1, 2, 'call-answer', '{\"answer\":{\"type\":\"answer\",\"sdp\":\"v=0\\r\\no=mozilla...THIS_IS_SDPARTA-99.0 5745785343772020524 0 IN IP4 0.0.0.0\\r\\ns=-\\r\\nt=0 0\\r\\na=fingerprint:sha-256 05:E9:86:64:7F:56:56:78:B1:8D:12:73:CD:36:DC:E5:24:E1:5B:65:34:97:E7:31:AA:76:D0:54:77:5A:00:7E\\r\\na=group:BUNDLE 0 1\\r\\na=ice-options:trickle\\r\\na=msid-semantic:WMS *\\r\\nm=audio 9 UDP\\/TLS\\/RTP\\/SAVPF 109 9 0 8 101\\r\\nc=IN IP4 0.0.0.0\\r\\na=sendrecv\\r\\na=extmap:1 urn:ietf:params:rtp-hdrext:ssrc-audio-level\\r\\na=extmap:3 urn:ietf:params:rtp-hdrext:sdes:mid\\r\\na=extmap-allow-mixed\\r\\na=fmtp:109 maxplaybackrate=48000;stereo=1;useinbandfec=1\\r\\na=fmtp:101 0-15\\r\\na=ice-pwd:545c0f637970f8e2bff6776b59aea118\\r\\na=ice-ufrag:189b4fb3\\r\\na=mid:0\\r\\na=msid:{1678d41e-316a-471c-a5e5-a6e4605d17cf} {8fdf998c-4e20-4ed7-ba1c-5c8eddb7c607}\\r\\na=rtcp-mux\\r\\na=rtpmap:109 opus\\/48000\\/2\\r\\na=rtpmap:9 G722\\/8000\\/1\\r\\na=rtpmap:0 PCMU\\/8000\\r\\na=rtpmap:8 PCMA\\/8000\\r\\na=rtpmap:101 telephone-event\\/8000\\/1\\r\\na=setup:active\\r\\na=ssrc:873457909 cname:{05a5efd2-8b58-47b6-9472-c7b7bd4067f7}\\r\\nm=video 9 UDP\\/TLS\\/RTP\\/SAVPF 120 124 121 125 126 127 97 98 105 106 103 104 99 100 123 122 119\\r\\nc=IN IP4 0.0.0.0\\r\\na=sendrecv\\r\\na=extmap:3 urn:ietf:params:rtp-hdrext:sdes:mid\\r\\na=extmap:4 http:\\/\\/www.webrtc.org\\/experiments\\/rtp-hdrext\\/abs-send-time\\r\\na=extmap:5 urn:ietf:params:rtp-hdrext:toffset\\r\\na=extmap:7 http:\\/\\/www.ietf.org\\/id\\/draft-holmer-rmcat-transport-wide-cc-extensions-01\\r\\na=extmap-allow-mixed\\r\\na=fmtp:126 profile-level-id=42e01f;level-asymmetry-allowed=1;packetization-mode=1\\r\\na=fmtp:97 profile-level-id=42e01f;level-asymmetry-allowed=1\\r\\na=fmtp:105 profile-level-id=42001f;level-asymmetry-allowed=1;packetization-mode=1\\r\\na=fmtp:103 profile-level-id=42001f;level-asymmetry-allowed=1\\r\\na=fmtp:120 max-fs=12288;max-fr=60\\r\\na=fmtp:124 apt=120\\r\\na=fmtp:121 max-fs=12288;max-fr=60\\r\\na=fmtp:125 apt=121\\r\\na=fmtp:127 apt=126\\r\\na=fmtp:98 apt=97\\r\\na=fmtp:106 apt=105\\r\\na=fmtp:104 apt=103\\r\\na=fmtp:100 apt=99\\r\\na=fmtp:119 apt=122\\r\\na=ice-pwd:545c0f637970f8e2bff6776b59aea118\\r\\na=ice-ufrag:189b4fb3\\r\\na=mid:1\\r\\na=msid:{1678d41e-316a-471c-a5e5-a6e4605d17cf} {a164bf54-e921-40ec-9a91-0c10f37a49f6}\\r\\na=rtcp-fb:120 nack\\r\\na=rtcp-fb:120 nack pli\\r\\na=rtcp-fb:120 ccm fir\\r\\na=rtcp-fb:120 goog-remb\\r\\na=rtcp-fb:120 transport-cc\\r\\na=rtcp-fb:121 nack\\r\\na=rtcp-fb:121 nack pli\\r\\na=rtcp-fb:121 ccm fir\\r\\na=rtcp-fb:121 goog-remb\\r\\na=rtcp-fb:121 transport-cc\\r\\na=rtcp-fb:126 nack\\r\\na=rtcp-fb:126 nack pli\\r\\na=rtcp-fb:126 ccm fir\\r\\na=rtcp-fb:126 goog-remb\\r\\na=rtcp-fb:126 transport-cc\\r\\na=rtcp-fb:97 nack\\r\\na=rtcp-fb:97 nack pli\\r\\na=rtcp-fb:97 ccm fir\\r\\na=rtcp-fb:97 goog-remb\\r\\na=rtcp-fb:97 transport-cc\\r\\na=rtcp-fb:105 nack\\r\\na=rtcp-fb:105 nack pli\\r\\na=rtcp-fb:105 ccm fir\\r\\na=rtcp-fb:105 goog-remb\\r\\na=rtcp-fb:105 transport-cc\\r\\na=rtcp-fb:103 nack\\r\\na=rtcp-fb:103 nack pli\\r\\na=rtcp-fb:103 ccm fir\\r\\na=rtcp-fb:103 goog-remb\\r\\na=rtcp-fb:103 transport-cc\\r\\na=rtcp-fb:99 nack\\r\\na=rtcp-fb:99 nack pli\\r\\na=rtcp-fb:99 ccm fir\\r\\na=rtcp-fb:99 goog-remb\\r\\na=rtcp-fb:99 transport-cc\\r\\na=rtcp-fb:123 nack\\r\\na=rtcp-fb:123 nack pli\\r\\na=rtcp-fb:123 ccm fir\\r\\na=rtcp-fb:123 goog-remb\\r\\na=rtcp-fb:123 transport-cc\\r\\na=rtcp-fb:122 nack\\r\\na=rtcp-fb:122 nack pli\\r\\na=rtcp-fb:122 ccm fir\\r\\na=rtcp-fb:122 goog-remb\\r\\na=rtcp-fb:122 transport-cc\\r\\na=rtcp-mux\\r\\na=rtcp-rsize\\r\\na=rtpmap:120 VP8\\/90000\\r\\na=rtpmap:124 rtx\\/90000\\r\\na=rtpmap:121 VP9\\/90000\\r\\na=rtpmap:125 rtx\\/90000\\r\\na=rtpmap:126 H264\\/90000\\r\\na=rtpmap:127 rtx\\/90000\\r\\na=rtpmap:97 H264\\/90000\\r\\na=rtpmap:98 rtx\\/90000\\r\\na=rtpmap:105 H264\\/90000\\r\\na=rtpmap:106 rtx\\/90000\\r\\na=rtpmap:103 H264\\/90000\\r\\na=rtpmap:104 rtx\\/90000\\r\\na=rtpmap:99 AV1\\/90000\\r\\na=rtpmap:100 rtx\\/90000\\r\\na=rtpmap:123 ulpfec\\/90000\\r\\na=rtpmap:122 red\\/90000\\r\\na=rtpmap:119 rtx\\/90000\\r\\na=setup:active\\r\\na=ssrc:1721065657 cname:{05a5efd2-8b58-47b6-9472-c7b7bd4067f7}\\r\\na=ssrc:3827218398 cname:{05a5efd2-8b58-47b6-9472-c7b7bd4067f7}\\r\\na=ssrc-group:FID 1721065657 3827218398\\r\\n\"}}', 0, '2025-09-19 08:50:45'),
(50, 1, 2, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:2 1 UDP 2122187007 192.168.1.170 57853 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"189b4fb3\"}}', 0, '2025-09-19 08:50:45'),
(51, 1, 2, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:0 1 UDP 2122252543 fd22:616e:a3de:c000:1c79:742b:af82:d968 62690 typ host\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"189b4fb3\"}}', 0, '2025-09-19 08:50:45'),
(52, 1, 2, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:4 1 TCP 2105524479 fd22:616e:a3de:c000:1c79:742b:af82:d968 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"189b4fb3\"}}', 0, '2025-09-19 08:50:45'),
(53, 1, 2, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:5 1 TCP 2105458943 192.168.1.170 9 typ host tcptype active\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"189b4fb3\"}}', 0, '2025-09-19 08:50:45'),
(54, 1, 2, 'ice-candidate', '{\"candidate\":{\"candidate\":\"candidate:3 1 UDP 1685987327 41.74.209.210 57853 typ srflx raddr 192.168.1.170 rport 57853\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"189b4fb3\"}}', 0, '2025-09-19 08:50:45'),
(55, 1, 2, 'ice-candidate', '{\"candidate\":{\"candidate\":\"\",\"sdpMLineIndex\":0,\"sdpMid\":\"0\",\"usernameFragment\":\"189b4fb3\"}}', 0, '2025-09-19 08:50:45'),
(56, 1, 2, 'call-end', '{}', 0, '2025-09-19 08:50:49');

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `active_alerts`
--
ALTER TABLE `active_alerts`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `call_logs`
--
ALTER TABLE `call_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_users` (`from_user_id`,`to_user_id`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `to_user_id` (`to_user_id`);

--
-- Index pour la table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `examens`
--
ALTER TABLE `examens`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Index pour la table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Index pour la table `formations`
--
ALTER TABLE `formations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Index pour la table `javascript_errors`
--
ALTER TABLE `javascript_errors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_occurred_at` (`occurred_at`),
  ADD KEY `idx_error_message` (`error_message`(100));

--
-- Index pour la table `lecons`
--
ALTER TABLE `lecons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `chapitre_id` (`chapitre_id`);

--
-- Index pour la table `meetings`
--
ALTER TABLE `meetings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `meeting_id` (`meeting_id`);

--
-- Index pour la table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `recipient_id` (`recipient_id`);

--
-- Index pour la table `page_metrics`
--
ALTER TABLE `page_metrics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_page_url` (`page_url`),
  ADD KEY `idx_recorded_at` (`recorded_at`);

--
-- Index pour la table `performance_metrics`
--
ALTER TABLE `performance_metrics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type_name` (`type`,`name`),
  ADD KEY `idx_recorded_at` (`recorded_at`);

--
-- Index pour la table `progression_cours`
--
ALTER TABLE `progression_cours`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_lecon` (`user_id`,`lecon_id`),
  ADD KEY `lecon_id` (`lecon_id`);

--
-- Index pour la table `system_alerts`
--
ALTER TABLE `system_alerts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type` (`type`),
  ADD KEY `idx_severity` (`severity`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Index pour la table `system_dashboard`
--
ALTER TABLE `system_dashboard`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_metric` (`metric`);

--
-- Index pour la table `test_results`
--
ALTER TABLE `test_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `test_run_id` (`test_run_id`);

--
-- Index pour la table `test_runs`
--
ALTER TABLE `test_runs`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `user_badges`
--
ALTER TABLE `user_badges`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_badge` (`user_id`,`badge_type`),
  ADD KEY `badge_type` (`badge_type`);

--
-- Index pour la table `user_gamification`
--
ALTER TABLE `user_gamification`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `webrtc_signals`
--
ALTER TABLE `webrtc_signals`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_target_user` (`target_user_id`),
  ADD KEY `idx_processed` (`processed`),
  ADD KEY `from_user_id` (`from_user_id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `active_alerts`
--
ALTER TABLE `active_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `call_logs`
--
ALTER TABLE `call_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `examens`
--
ALTER TABLE `examens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `exam_sessions`
--
ALTER TABLE `exam_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `formations`
--
ALTER TABLE `formations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `javascript_errors`
--
ALTER TABLE `javascript_errors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `lecons`
--
ALTER TABLE `lecons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT pour la table `meetings`
--
ALTER TABLE `meetings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT pour la table `page_metrics`
--
ALTER TABLE `page_metrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `performance_metrics`
--
ALTER TABLE `performance_metrics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `progression_cours`
--
ALTER TABLE `progression_cours`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `system_alerts`
--
ALTER TABLE `system_alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `system_dashboard`
--
ALTER TABLE `system_dashboard`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `test_results`
--
ALTER TABLE `test_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `test_runs`
--
ALTER TABLE `test_runs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `user_badges`
--
ALTER TABLE `user_badges`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `user_gamification`
--
ALTER TABLE `user_gamification`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `webrtc_signals`
--
ALTER TABLE `webrtc_signals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `call_logs`
--
ALTER TABLE `call_logs`
  ADD CONSTRAINT `call_logs_ibfk_1` FOREIGN KEY (`from_user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `call_logs_ibfk_2` FOREIGN KEY (`to_user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`recipient_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `test_results`
--
ALTER TABLE `test_results`
  ADD CONSTRAINT `test_results_ibfk_1` FOREIGN KEY (`test_run_id`) REFERENCES `test_runs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `webrtc_signals`
--
ALTER TABLE `webrtc_signals`
  ADD CONSTRAINT `webrtc_signals_ibfk_1` FOREIGN KEY (`from_user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `webrtc_signals_ibfk_2` FOREIGN KEY (`target_user_id`) REFERENCES `utilisateurs` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
