<?php
session_start();
require_once '../config/config.php';

$certificate_id = $_GET['id'] ?? null;

if (!$certificate_id) {
    header('Location: /certificates.php');
    exit;
}

// Récupérer le certificat
$sql = "
    SELECT 
        c.*,
        u.nom, u.prenom, u.email,
        f.titre as course_title,
        f.description as course_description,
        ct.name as template_name
    FROM certificates c
    JOIN users u ON c.user_id = u.id
    LEFT JOIN formations f ON c.course_id = f.id
    LEFT JOIN certificate_templates ct ON c.template_id = ct.id
    WHERE c.id = ?
";

$stmt = $pdo->prepare($sql);
$stmt->execute([$certificate_id]);
$certificate = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$certificate) {
    header('Location: /certificates.php');
    exit;
}

// Vérifier si l'utilisateur peut voir le certificat
$can_view = false;
if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $certificate['user_id']) {
    $can_view = true;
} elseif ($certificate['is_public']) {
    $can_view = true;
}

if (!$can_view) {
    header('Location: /certificates.php');
    exit;
}

// Décodage des compétences
$skills = json_decode($certificate['skills'], true) ?? [];

// Vérifier si le certificat est expiré
$is_expired = false;
if ($certificate['expiry_date'] && strtotime($certificate['expiry_date']) < time()) {
    $is_expired = true;
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Certificat - <?php echo htmlspecialchars($certificate['certificate_number']); ?></title>
    <link rel="stylesheet" href="/assets/css/output.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            
            .certificate-container {
                width: 100%;
                height: 100vh;
                margin: 0;
                padding: 0;
            }
        }
        
        .certificate-container {
            background: white;
            position: relative;
            overflow: hidden;
            min-height: 600px;
            max-width: 1200px;
            margin: 2rem auto;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.1);
        }
        
        .certificate-border {
            position: absolute;
            inset: 20px;
            border: 4px solid;
            border-image: linear-gradient(45deg, #667eea, #764ba2, #f093fb, #f5576c) 1;
        }
        
        .certificate-watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 150px;
            opacity: 0.05;
            font-weight: bold;
            color: #667eea;
            pointer-events: none;
        }
        
        .certificate-seal {
            position: absolute;
            bottom: 60px;
            right: 60px;
            width: 150px;
            height: 150px;
            background: gold;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 10px 30px rgba(255, 215, 0, 0.3);
        }
        
        .certificate-seal::before {
            content: '';
            position: absolute;
            inset: 10px;
            border: 3px solid #fff;
            border-radius: 50%;
        }
        
        .certificate-content {
            position: relative;
            z-index: 1;
            padding: 60px;
            text-align: center;
        }
        
        .certificate-header {
            margin-bottom: 40px;
        }
        
        .certificate-logo {
            width: 120px;
            height: 120px;
            margin: 0 auto 20px;
        }
        
        .certificate-title {
            font-size: 48px;
            font-weight: bold;
            background: linear-gradient(45deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            margin-bottom: 10px;
        }
        
        .certificate-subtitle {
            font-size: 18px;
            color: #6b7280;
            margin-bottom: 40px;
        }
        
        .recipient-name {
            font-size: 36px;
            font-weight: bold;
            color: #1f2937;
            margin: 30px 0;
            position: relative;
        }
        
        .recipient-name::after {
            content: '';
            position: absolute;
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
            width: 200px;
            height: 2px;
            background: linear-gradient(90deg, transparent, #667eea, transparent);
        }
        
        .course-name {
            font-size: 28px;
            color: #374151;
            margin: 30px 0;
        }
        
        .certificate-details {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 30px;
            margin: 40px 0;
        }
        
        .detail-box {
            padding: 15px;
            background: #f9fafb;
            border-radius: 10px;
        }
        
        .detail-label {
            font-size: 12px;
            color: #9ca3af;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 18px;
            font-weight: 600;
            color: #1f2937;
        }
        
        .certificate-footer {
            margin-top: 60px;
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 40px;
        }
        
        .signature-block {
            text-align: center;
        }
        
        .signature-line {
            border-top: 2px solid #e5e7eb;
            margin-bottom: 10px;
        }
        
        .signature-name {
            font-weight: 600;
            color: #1f2937;
        }
        
        .signature-title {
            font-size: 14px;
            color: #6b7280;
        }
        
        .qr-code {
            position: absolute;
            bottom: 60px;
            left: 60px;
            width: 100px;
            height: 100px;
            background: white;
            padding: 10px;
            border: 1px solid #e5e7eb;
            border-radius: 10px;
        }
        
        .verification-band {
            position: absolute;
            top: 30px;
            right: -40px;
            background: #10b981;
            color: white;
            padding: 5px 50px;
            transform: rotate(45deg);
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }
        
        .expired-overlay {
            position: absolute;
            inset: 0;
            background: rgba(239, 68, 68, 0.1);
            pointer-events: none;
        }
        
        .expired-stamp {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-20deg);
            font-size: 60px;
            color: #ef4444;
            font-weight: bold;
            border: 6px solid #ef4444;
            padding: 10px 30px;
            opacity: 0.5;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php if (!isset($_GET['print'])): ?>
    <div class="no-print bg-white shadow-md">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="/certificates.php" class="text-indigo-600 hover:text-indigo-700">
                    <i class="fas fa-arrow-left mr-2"></i>Retour aux certificats
                </a>
                <div class="flex gap-4">
                    <button onclick="printCertificate()" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
                        <i class="fas fa-print mr-2"></i>Imprimer
                    </button>
                    <button onclick="downloadCertificate()" class="bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700">
                        <i class="fas fa-download mr-2"></i>Télécharger PDF
                    </button>
                    <button onclick="shareCertificate()" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
                        <i class="fas fa-share mr-2"></i>Partager
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <div class="certificate-container">
        <?php if ($certificate['is_revoked']): ?>
        <div class="expired-overlay"></div>
        <div class="expired-stamp">RÉVOQUÉ</div>
        <?php elseif ($is_expired): ?>
        <div class="expired-overlay"></div>
        <div class="expired-stamp">EXPIRÉ</div>
        <?php else: ?>
        <div class="verification-band">VÉRIFIÉ</div>
        <?php endif; ?>
        
        <div class="certificate-border"></div>
        <div class="certificate-watermark">I-TATITRA</div>
        
        <div class="certificate-content">
            <div class="certificate-header">
                <div class="certificate-logo">
                    <img src="/assets/images/logo.png" alt="I-Tatitra" class="w-full h-full object-contain">
                </div>
                <h1 class="certificate-title">Certificat de Réussite</h1>
                <p class="certificate-subtitle">Ce certificat atteste que</p>
            </div>
            
            <h2 class="recipient-name"><?php echo htmlspecialchars($certificate['recipient_name']); ?></h2>
            
            <p class="certificate-subtitle">a complété avec succès la formation</p>
            
            <h3 class="course-name"><?php echo htmlspecialchars($certificate['course_title'] ?? $certificate['title']); ?></h3>
            
            <div class="certificate-details">
                <div class="detail-box">
                    <div class="detail-label">Date d'émission</div>
                    <div class="detail-value"><?php echo date('d F Y', strtotime($certificate['issue_date'])); ?></div>
                </div>
                
                <?php if ($certificate['score']): ?>
                <div class="detail-box">
                    <div class="detail-label">Score obtenu</div>
                    <div class="detail-value"><?php echo round($certificate['score'], 1); ?>%</div>
                </div>
                <?php endif; ?>
                
                <?php if ($certificate['grade']): ?>
                <div class="detail-box">
                    <div class="detail-label">Grade</div>
                    <div class="detail-value"><?php echo htmlspecialchars($certificate['grade']); ?></div>
                </div>
                <?php endif; ?>
            </div>
            
            <?php if (!empty($skills)): ?>
            <div class="skills-section mt-8">
                <p class="text-sm text-gray-600 mb-2">Compétences acquises :</p>
                <div class="flex flex-wrap justify-center gap-2">
                    <?php foreach ($skills as $skill): ?>
                    <span class="bg-indigo-100 text-indigo-700 px-3 py-1 rounded-full text-sm">
                        <?php echo htmlspecialchars($skill); ?>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="certificate-footer">
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signature-name">Dr. Jean Rakoto</div>
                    <div class="signature-title">Directeur de Formation</div>
                </div>
                
                <div class="signature-block">
                    <div class="signature-line"></div>
                    <div class="signature-name">Prof. Marie Razafy</div>
                    <div class="signature-title">Responsable Pédagogique</div>
                </div>
            </div>
            
            <div class="mt-8 text-center">
                <p class="text-xs text-gray-500">
                    N° Certificat : <?php echo htmlspecialchars($certificate['certificate_number']); ?>
                </p>
                <p class="text-xs text-gray-500">
                    Code de vérification : <?php echo htmlspecialchars($certificate['verification_code']); ?>
                </p>
            </div>
        </div>
        
        <div class="certificate-seal">
            <i class="fas fa-award text-white text-5xl"></i>
        </div>
        
        <div class="qr-code">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?php echo urlencode('https://i-tatitra.mg/certificates/verify.php?code=' . $certificate['verification_code']); ?>" 
                 alt="QR Code" class="w-full h-full">
        </div>
    </div>

    <script>
        function printCertificate() {
            window.print();
        }
        
        function downloadCertificate() {
            window.location.href = '/api/certificates/download.php?id=<?php echo $certificate_id; ?>';
        }
        
        function shareCertificate() {
            const shareUrl = window.location.href;
            const shareText = 'Découvrez mon certificat obtenu sur I-Tatitra !';
            
            if (navigator.share) {
                navigator.share({
                    title: 'Mon Certificat I-Tatitra',
                    text: shareText,
                    url: shareUrl
                });
            } else {
                // Fallback: copier le lien
                navigator.clipboard.writeText(shareUrl).then(() => {
                    alert('Lien copié dans le presse-papier !');
                });
            }
        }
    </script>
</body>
</html>
