<?php
session_start();
require_once '../../config/database.php';
require_once '../../vendor/autoload.php'; // Pour les librairies d'export

// Vérifier l'authentification
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

// Récupérer les paramètres
$format = $_GET['format'] ?? 'excel'; // excel, pdf, csv
$type = $_GET['type'] ?? 'dashboard'; // dashboard, detailed, custom
$dateRange = $_GET['range'] ?? '30'; // 7, 30, 90, 365, custom
$startDate = $_GET['start'] ?? date('Y-m-d', strtotime("-{$dateRange} days"));
$endDate = $_GET['end'] ?? date('Y-m-d');

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['role'] ?? 'student';

try {
    $pdo = getDBConnection();
    
    // Récupérer les données selon le type
    $data = [];
    
    switch ($type) {
        case 'dashboard':
            $data = getDashboardData($pdo, $userId, $userRole, $startDate, $endDate);
            break;
            
        case 'detailed':
            $data = getDetailedReport($pdo, $userId, $userRole, $startDate, $endDate);
            break;
            
        case 'custom':
            $data = getCustomReport($pdo, $userId, $userRole, $_GET['params'] ?? []);
            break;
    }
    
    // Exporter selon le format
    switch ($format) {
        case 'excel':
            exportToExcel($data, $type);
            break;
            
        case 'pdf':
            exportToPDF($data, $type);
            break;
            
        case 'csv':
            exportToCSV($data, $type);
            break;
            
        default:
            http_response_code(400);
            echo json_encode(['error' => 'Format non supporté']);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur serveur', 'message' => $e->getMessage()]);
}

/**
 * Récupérer les données du dashboard
 */
function getDashboardData($pdo, $userId, $userRole, $startDate, $endDate) {
    $data = [
        'metadata' => [
            'generated_at' => date('Y-m-d H:i:s'),
            'period' => "$startDate à $endDate",
            'user_role' => $userRole
        ]
    ];
    
    if ($userRole === 'student') {
        // KPIs étudiants
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT course_id) as courses_enrolled,
                AVG(progress_percentage) as avg_progress,
                SUM(TIMESTAMPDIFF(MINUTE, started_at, completed_at)) / 60 as total_hours
            FROM user_progress 
            WHERE user_id = ? AND started_at BETWEEN ? AND ?
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['kpis'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Détails par cours
        $stmt = $pdo->prepare("
            SELECT 
                c.title as course_name,
                up.progress_percentage,
                COUNT(DISTINCT up.lesson_id) as lessons_completed,
                MAX(up.completed_at) as last_activity
            FROM user_progress up
            JOIN courses c ON up.course_id = c.id
            WHERE up.user_id = ? AND up.started_at BETWEEN ? AND ?
            GROUP BY c.id, c.title, up.progress_percentage
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['courses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Scores quiz
        $stmt = $pdo->prepare("
            SELECT 
                q.title as quiz_name,
                qa.score,
                qa.attempted_at,
                qa.time_spent
            FROM quiz_attempts qa
            JOIN quizzes q ON qa.quiz_id = q.id
            WHERE qa.user_id = ? AND qa.attempted_at BETWEEN ? AND ?
            ORDER BY qa.attempted_at DESC
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['quizzes'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($userRole === 'instructor') {
        // KPIs instructeur
        $stmt = $pdo->prepare("
            SELECT 
                COUNT(DISTINCT up.user_id) as total_students,
                COUNT(DISTINCT c.id) as total_courses,
                AVG(qa.score) as avg_quiz_score
            FROM courses c
            LEFT JOIN user_progress up ON c.id = up.course_id
            LEFT JOIN quiz_attempts qa ON c.id = qa.course_id
            WHERE c.instructor_id = ? AND up.started_at BETWEEN ? AND ?
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['kpis'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Performance par cours
        $stmt = $pdo->prepare("
            SELECT 
                c.title as course_name,
                COUNT(DISTINCT up.user_id) as enrolled_students,
                AVG(up.progress_percentage) as avg_progress,
                AVG(qa.score) as avg_score
            FROM courses c
            LEFT JOIN user_progress up ON c.id = up.course_id
            LEFT JOIN quiz_attempts qa ON c.id = qa.course_id
            WHERE c.instructor_id = ? AND up.started_at BETWEEN ? AND ?
            GROUP BY c.id, c.title
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['courses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } else { // admin
        // KPIs plateforme
        $stmt = $pdo->prepare("
            SELECT 
                (SELECT COUNT(*) FROM utilisateurs WHERE created_at BETWEEN ? AND ?) as new_users,
                (SELECT COUNT(DISTINCT user_id) FROM user_progress WHERE started_at BETWEEN ? AND ?) as active_users,
                (SELECT SUM(amount) FROM payments WHERE payment_date BETWEEN ? AND ? AND status = 'completed') as revenue,
                (SELECT COUNT(*) FROM courses WHERE created_at BETWEEN ? AND ?) as new_courses
        ");
        $stmt->execute([
            $startDate, $endDate,
            $startDate, $endDate,
            $startDate, $endDate,
            $startDate, $endDate
        ]);
        $data['kpis'] = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Top cours
        $stmt = $pdo->prepare("
            SELECT 
                c.title as course_name,
                c.instructor_id,
                COUNT(DISTINCT up.user_id) as students,
                AVG(up.progress_percentage) as avg_progress,
                SUM(p.amount) as revenue
            FROM courses c
            LEFT JOIN user_progress up ON c.id = up.course_id
            LEFT JOIN payments p ON c.id = p.course_id
            WHERE up.started_at BETWEEN ? AND ?
            GROUP BY c.id, c.title, c.instructor_id
            ORDER BY students DESC
            LIMIT 20
        ");
        $stmt->execute([$startDate, $endDate]);
        $data['top_courses'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    return $data;
}

/**
 * Récupérer un rapport détaillé
 */
function getDetailedReport($pdo, $userId, $userRole, $startDate, $endDate) {
    $data = getDashboardData($pdo, $userId, $userRole, $startDate, $endDate);
    
    // Ajouter des données supplémentaires
    if ($userRole === 'student') {
        // Historique d'apprentissage jour par jour
        $stmt = $pdo->prepare("
            SELECT 
                DATE(started_at) as date,
                COUNT(DISTINCT lesson_id) as lessons,
                SUM(TIMESTAMPDIFF(MINUTE, started_at, completed_at)) as minutes
            FROM user_progress
            WHERE user_id = ? AND started_at BETWEEN ? AND ?
            GROUP BY DATE(started_at)
            ORDER BY date ASC
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['daily_activity'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
    } elseif ($userRole === 'instructor') {
        // Liste des étudiants
        $stmt = $pdo->prepare("
            SELECT 
                u.name,
                u.email,
                AVG(up.progress_percentage) as avg_progress,
                COUNT(DISTINCT up.course_id) as courses_enrolled,
                MAX(up.completed_at) as last_activity
            FROM utilisateurs u
            JOIN user_progress up ON u.id = up.user_id
            JOIN courses c ON up.course_id = c.id
            WHERE c.instructor_id = ? AND up.started_at BETWEEN ? AND ?
            GROUP BY u.id, u.name, u.email
        ");
        $stmt->execute([$userId, $startDate, $endDate]);
        $data['students'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    return $data;
}

/**
 * Récupérer un rapport personnalisé
 */
function getCustomReport($pdo, $userId, $userRole, $params) {
    // Implémenter selon les besoins
    return [];
}

/**
 * Exporter vers Excel
 */
function exportToExcel($data, $type) {
    // Utiliser PhpSpreadsheet (nécessite installation via Composer)
    // composer require phpoffice/phpspreadsheet
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="rapport_' . $type . '_' . date('Y-m-d') . '.xlsx"');
    
    // Créer le fichier Excel
    $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    
    // Métadonnées
    $sheet->setCellValue('A1', 'Rapport ' . ucfirst($type));
    $sheet->setCellValue('A2', 'Généré le: ' . $data['metadata']['generated_at']);
    $sheet->setCellValue('A3', 'Période: ' . $data['metadata']['period']);
    
    // KPIs
    if (isset($data['kpis'])) {
        $row = 5;
        $sheet->setCellValue('A' . $row, 'INDICATEURS CLÉS');
        $row++;
        
        foreach ($data['kpis'] as $key => $value) {
            $sheet->setCellValue('A' . $row, ucwords(str_replace('_', ' ', $key)));
            $sheet->setCellValue('B' . $row, $value);
            $row++;
        }
    }
    
    // Cours
    if (isset($data['courses'])) {
        $row += 2;
        $sheet->setCellValue('A' . $row, 'DÉTAILS PAR COURS');
        $row++;
        
        // En-têtes
        $headers = array_keys($data['courses'][0]);
        $col = 'A';
        foreach ($headers as $header) {
            $sheet->setCellValue($col . $row, ucwords(str_replace('_', ' ', $header)));
            $col++;
        }
        $row++;
        
        // Données
        foreach ($data['courses'] as $course) {
            $col = 'A';
            foreach ($course as $value) {
                $sheet->setCellValue($col . $row, $value);
                $col++;
            }
            $row++;
        }
    }
    
    // Style
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A5')->getFont()->setBold(true);
    
    // Auto-ajuster les colonnes
    foreach (range('A', 'Z') as $col) {
        $sheet->getColumnDimension($col)->setAutoSize(true);
    }
    
    $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
    $writer->save('php://output');
    exit;
}

/**
 * Exporter vers PDF
 */
function exportToPDF($data, $type) {
    // Utiliser TCPDF ou DomPDF
    // composer require tecnickcom/tcpdf
    
    require_once '../../vendor/tecnickcom/tcpdf/tcpdf.php';
    
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Métadonnées
    $pdf->SetCreator('I-Tatitra');
    $pdf->SetAuthor('I-Tatitra Analytics');
    $pdf->SetTitle('Rapport ' . ucfirst($type));
    
    // Configuration
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    $pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);
    
    // Ajouter une page
    $pdf->AddPage();
    
    // Titre
    $pdf->SetFont('helvetica', 'B', 20);
    $pdf->Cell(0, 10, 'Rapport ' . ucfirst($type), 0, 1, 'C');
    
    // Métadonnées
    $pdf->SetFont('helvetica', '', 10);
    $pdf->Cell(0, 5, 'Généré le: ' . $data['metadata']['generated_at'], 0, 1);
    $pdf->Cell(0, 5, 'Période: ' . $data['metadata']['period'], 0, 1);
    $pdf->Ln(10);
    
    // KPIs
    if (isset($data['kpis'])) {
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'INDICATEURS CLÉS', 0, 1);
        
        $pdf->SetFont('helvetica', '', 11);
        foreach ($data['kpis'] as $key => $value) {
            $label = ucwords(str_replace('_', ' ', $key));
            $pdf->Cell(80, 6, $label . ':', 0, 0);
            $pdf->Cell(0, 6, $value, 0, 1);
        }
        $pdf->Ln(10);
    }
    
    // Tableau des cours
    if (isset($data['courses'])) {
        $pdf->SetFont('helvetica', 'B', 14);
        $pdf->Cell(0, 8, 'DÉTAILS PAR COURS', 0, 1);
        
        // En-têtes du tableau
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->SetFillColor(240, 240, 240);
        
        $headers = array_keys($data['courses'][0]);
        $width = 190 / count($headers);
        
        foreach ($headers as $header) {
            $pdf->Cell($width, 7, ucwords(str_replace('_', ' ', $header)), 1, 0, 'C', true);
        }
        $pdf->Ln();
        
        // Données du tableau
        $pdf->SetFont('helvetica', '', 9);
        foreach ($data['courses'] as $course) {
            foreach ($course as $value) {
                $pdf->Cell($width, 6, $value, 1, 0, 'C');
            }
            $pdf->Ln();
        }
    }
    
    // Output
    $pdf->Output('rapport_' . $type . '_' . date('Y-m-d') . '.pdf', 'D');
    exit;
}

/**
 * Exporter vers CSV
 */
function exportToCSV($data, $type) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="rapport_' . $type . '_' . date('Y-m-d') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Métadonnées
    fputcsv($output, ['Rapport ' . ucfirst($type)]);
    fputcsv($output, ['Généré le', $data['metadata']['generated_at']]);
    fputcsv($output, ['Période', $data['metadata']['period']]);
    fputcsv($output, []); // Ligne vide
    
    // KPIs
    if (isset($data['kpis'])) {
        fputcsv($output, ['INDICATEURS CLÉS']);
        foreach ($data['kpis'] as $key => $value) {
            fputcsv($output, [ucwords(str_replace('_', ' ', $key)), $value]);
        }
        fputcsv($output, []); // Ligne vide
    }
    
    // Cours
    if (isset($data['courses']) && !empty($data['courses'])) {
        fputcsv($output, ['DÉTAILS PAR COURS']);
        
        // En-têtes
        $headers = array_map(function($h) {
            return ucwords(str_replace('_', ' ', $h));
        }, array_keys($data['courses'][0]));
        fputcsv($output, $headers);
        
        // Données
        foreach ($data['courses'] as $course) {
            fputcsv($output, array_values($course));
        }
    }
    
    fclose($output);
    exit;
}

?>
