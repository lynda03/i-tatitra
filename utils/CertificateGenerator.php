<?php

require_once __DIR__ . '/../vendor/autoload.php';

class CertificateGenerator
{
    private $certificatesDir;

    public function __construct()
    {
        $this->certificatesDir = __DIR__ . '/../storage/certificates/';

        // Créer le dossier s'il n'existe pas
        if (!file_exists($this->certificatesDir)) {
            mkdir($this->certificatesDir, 0755, true);
        }
    }

    /**
     * Génère un certificat PDF
     */
    public function generateCertificate($userInfo, $courseInfo)
    {
        // Créer une nouvelle instance TCPDF
        $pdf = new TCPDF('L', PDF_UNIT, 'A4', true, 'UTF-8', false);

        // Définir les informations du document
        $pdf->SetCreator('I-Tatitra');
        $pdf->SetAuthor('I-Tatitra');
        $pdf->SetTitle('Certificat de Réussite');
        $pdf->SetSubject('Certificat de Formation');

        // Supprimer en-tête et pied de page par défaut
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);

        // Définir les marges
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(FALSE, 0);

        // Ajouter une page
        $pdf->AddPage();

        $this->drawCertificate($pdf, $userInfo, $courseInfo);

        // Générer le nom de fichier unique
        $filename = 'certificate_' . $userInfo['id'] . '_' . $courseInfo['id'] . '_' . date('Y-m-d_H-i-s') . '.pdf';
        $filepath = $this->certificatesDir . $filename;

        // Sauvegarder le PDF
        $pdf->Output($filepath, 'F');

        return $filepath;
    }

    private function drawCertificate($pdf, $userInfo, $courseInfo)
    {
        $pageWidth = 297; // A4 Landscape width in mm
        $pageHeight = 210; // A4 Landscape height in mm

        // Fond dégradé
        $this->drawBackground($pdf, $pageWidth, $pageHeight);

        // Bordure décorative
        $this->drawBorder($pdf, $pageWidth, $pageHeight);

        // Logo
        $this->drawLogo($pdf);

        // Titre principal
        $pdf->SetFont('helvetica', 'B', 28);
        $pdf->SetTextColor(41, 55, 108); // Indigo foncé
        $pdf->SetXY(0, 25);
        $pdf->Cell($pageWidth, 15, 'CERTIFICAT DE RÉUSSITE', 0, 1, 'C');

        // Sous-titre
        $pdf->SetFont('helvetica', '', 14);
        $pdf->SetTextColor(100, 116, 139); // Slate
        $pdf->SetXY(0, 45);
        $pdf->Cell($pageWidth, 8, 'Attestation de formation professionnelle', 0, 1, 'C');

        // Ligne décorative
        $this->drawDecorativeLine($pdf, $pageWidth);

        // Texte principal
        $pdf->SetFont('helvetica', '', 16);
        $pdf->SetTextColor(51, 65, 85); // Slate-700
        $pdf->SetXY(0, 70);
        $pdf->Cell($pageWidth, 10, 'Ceci certifie que', 0, 1, 'C');

        // Nom du destinataire
        $pdf->SetFont('helvetica', 'B', 24);
        $pdf->SetTextColor(79, 70, 229); // Indigo-600
        $pdf->SetXY(0, 85);
        $pdf->Cell($pageWidth, 12, strtoupper($userInfo['name']), 0, 1, 'C');

        // Texte de certification
        $pdf->SetFont('helvetica', '', 16);
        $pdf->SetTextColor(51, 65, 85);
        $pdf->SetXY(0, 105);
        $pdf->Cell($pageWidth, 8, 'a complété avec succès le cours', 0, 1, 'C');

        // Nom du cours
        $pdf->SetFont('helvetica', 'B', 18);
        $pdf->SetTextColor(79, 70, 229);
        $pdf->SetXY(20, 120);
        $pdf->Cell($pageWidth - 40, 10, $courseInfo['title'], 0, 1, 'C');

        // Date et informations
        $this->drawCertificateDetails($pdf, $userInfo, $courseInfo, $pageWidth, $pageHeight);

        // Sceau et signature
        $this->drawSealAndSignature($pdf, $pageWidth, $pageHeight);

        // Code de vérification
        $this->drawVerificationCode($pdf, $pageWidth, $pageHeight);
    }

    private function drawBackground($pdf, $width, $height)
    {
        // Fond blanc
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect(0, 0, $width, $height, 'F');

        // Motifs décoratifs subtils (coins)
        $pdf->SetDrawColor(79, 70, 229, 20); // Indigo semi-transparent
        $pdf->SetLineWidth(0.5);

        // Coin supérieur gauche
        for ($i = 0; $i < 5; $i++) {
            $pdf->Line(10 + $i * 3, 10, 10, 10 + $i * 3);
        }

        // Coin supérieur droit
        for ($i = 0; $i < 5; $i++) {
            $pdf->Line($width - 10 - $i * 3, 10, $width - 10, 10 + $i * 3);
        }

        // Coin inférieur gauche
        for ($i = 0; $i < 5; $i++) {
            $pdf->Line(10 + $i * 3, $height - 10, 10, $height - 10 - $i * 3);
        }

        // Coin inférieur droit
        for ($i = 0; $i < 5; $i++) {
            $pdf->Line($width - 10 - $i * 3, $height - 10, $width - 10, $height - 10 - $i * 3);
        }
    }

    private function drawBorder($pdf, $width, $height)
    {
        // Bordure principale
        $pdf->SetDrawColor(79, 70, 229); // Indigo
        $pdf->SetLineWidth(2);
        $pdf->Rect(15, 15, $width - 30, $height - 30, 'D');

        // Bordure intérieure
        $pdf->SetDrawColor(168, 85, 247); // Purple-500
        $pdf->SetLineWidth(1);
        $pdf->Rect(20, 20, $width - 40, $height - 40, 'D');
    }

    private function drawLogo($pdf)
    {
        // Logo texte stylisé (remplacer par une vraie image si disponible)
        $pdf->SetFont('helvetica', 'B', 20);
        $pdf->SetTextColor(79, 70, 229);
        $pdf->SetXY(30, 30);
        $pdf->Cell(50, 10, 'I-Tatitra', 0, 0, 'L');

        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(30, 40);
        $pdf->Cell(50, 5, 'École de conduite', 0, 0, 'L');
    }

    private function drawDecorativeLine($pdf, $width)
    {
        $centerX = $width / 2;
        $y = 55;

        // Ligne centrale
        $pdf->SetDrawColor(79, 70, 229);
        $pdf->SetLineWidth(2);
        $pdf->Line($centerX - 40, $y, $centerX + 40, $y);

        // Éléments décoratifs
        $pdf->SetFillColor(79, 70, 229);
        $pdf->Circle($centerX - 45, $y, 2, 0, 360, 'F');
        $pdf->Circle($centerX + 45, $y, 2, 0, 360, 'F');
        $pdf->Circle($centerX, $y, 3, 0, 360, 'F');
    }

    private function drawCertificateDetails($pdf, $userInfo, $courseInfo, $width, $height)
    {
        $y = 140;

        // Date
        $pdf->SetFont('helvetica', '', 12);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY(50, $y);
        $pdf->Cell(80, 8, 'Délivré le : ' . date('d/m/Y'), 0, 0, 'L');

        // Numéro de certificat
        $certificateNumber = 'ITT-' . date('Y') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $pdf->SetXY($width - 130, $y);
        $pdf->Cell(80, 8, 'Certificat N° : ' . $certificateNumber, 0, 0, 'R');

        // Validité
        $pdf->SetXY(50, $y + 10);
        $pdf->Cell(80, 8, 'Valide à vie', 0, 0, 'L');

        // Mention
        $pdf->SetXY($width - 130, $y + 10);
        $pdf->Cell(80, 8, 'Mention : Très Bien', 0, 0, 'R');
    }

    private function drawSealAndSignature($pdf, $width, $height)
    {
        $y = $height - 60;

        // Sceau officiel (cercle avec texte)
        $pdf->SetDrawColor(79, 70, 229);
        $pdf->SetLineWidth(3);
        $sealX = 80;
        $sealY = $y - 10;
        $pdf->Circle($sealX, $sealY, 20, 0, 360, 'D');

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->SetTextColor(79, 70, 229);
        $pdf->SetXY($sealX - 15, $sealY - 8);
        $pdf->Cell(30, 4, 'ÉCOLE AGRÉÉE', 0, 1, 'C');
        $pdf->SetXY($sealX - 15, $sealY - 4);
        $pdf->Cell(30, 4, 'I-TATITRA', 0, 1, 'C');
        $pdf->SetXY($sealX - 15, $sealY + 0);
        $pdf->Cell(30, 4, date('Y'), 0, 1, 'C');
        $pdf->SetXY($sealX - 15, $sealY + 4);
        $pdf->Cell(30, 4, 'MADAGASCAR', 0, 1, 'C');

        // Zone de signature
        $sigX = $width - 120;
        $pdf->SetDrawColor(100, 116, 139);
        $pdf->SetLineWidth(1);
        $pdf->Line($sigX, $y + 10, $sigX + 80, $y + 10);

        $pdf->SetFont('helvetica', '', 10);
        $pdf->SetTextColor(100, 116, 139);
        $pdf->SetXY($sigX, $y + 15);
        $pdf->Cell(80, 5, 'Directeur Pédagogique', 0, 0, 'C');
        $pdf->SetXY($sigX, $y + 22);
        $pdf->Cell(80, 5, 'Jean-Marie RAKOTO', 0, 0, 'C');
    }

    private function drawVerificationCode($pdf, $width, $height)
    {
        $code = 'VER-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $url = 'https://i-tatitra.mg/verify/' . $code;

        $pdf->SetFont('helvetica', '', 8);
        $pdf->SetTextColor(156, 163, 175);
        $pdf->SetXY(20, $height - 25);
        $pdf->Cell(100, 5, 'Code de vérification : ' . $code, 0, 0, 'L');
        $pdf->SetXY(20, $height - 20);
        $pdf->Cell(150, 5, 'Vérifiez ce certificat sur : ' . $url, 0, 0, 'L');

        // QR Code (simulé par un carré avec du texte)
        $qrX = $width - 50;
        $qrY = $height - 40;
        $pdf->SetFillColor(0, 0, 0);
        $pdf->Rect($qrX, $qrY, 25, 25, 'F');

        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->SetXY($qrX, $qrY + 10);
        $pdf->Cell(25, 5, 'QR CODE', 0, 0, 'C');
    }

    /**
     * Génère un certificat simple en HTML/CSS pour prévisualisation
     */
    public function generateCertificatePreview($userInfo, $courseInfo)
    {
        $certificateNumber = 'ITT-' . date('Y') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);
        $verificationCode = 'VER-' . strtoupper(substr(md5(uniqid()), 0, 8));

        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>Certificat de Réussite</title>
            <style>
                @page { size: A4 landscape; margin: 0; }
                body {
                    font-family: Arial, sans-serif;
                    margin: 0;
                    padding: 0;
                    background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
                }
                .certificate {
                    width: 297mm;
                    height: 210mm;
                    padding: 20mm;
                    box-sizing: border-box;
                    position: relative;
                    background: white;
                    border: 3px solid #4f46e5;
                }
                .header { text-align: center; margin-bottom: 30px; }
                .logo { font-size: 24px; color: #4f46e5; font-weight: bold; }
                .title { font-size: 36px; color: #1e293b; font-weight: bold; margin: 20px 0; }
                .subtitle { font-size: 16px; color: #64748b; }
                .recipient { font-size: 28px; color: #4f46e5; font-weight: bold; margin: 20px 0; }
                .course { font-size: 20px; color: #1e293b; font-weight: bold; }
                .details { display: flex; justify-content: space-between; margin-top: 40px; }
                .seal { position: absolute; bottom: 40px; left: 60px; }
                .signature { position: absolute; bottom: 40px; right: 60px; text-align: center; }
                .verification { position: absolute; bottom: 20px; left: 20px; font-size: 10px; color: #9ca3af; }
                .decoration { text-align: center; margin: 20px 0; }
                .line { display: inline-block; width: 100px; height: 2px; background: #4f46e5; margin: 0 10px; }
                .dot { display: inline-block; width: 8px; height: 8px; border-radius: 50%; background: #4f46e5; }
            </style>
        </head>
        <body>
            <div class="certificate">
                <div class="header">
                    <div class="logo">I-Tatitra</div>
                    <div class="title">CERTIFICAT DE RÉUSSITE</div>
                    <div class="subtitle">Attestation de formation professionnelle</div>
                </div>

                <div class="decoration">
                    <span class="dot"></span>
                    <span class="line"></span>
                    <span class="dot"></span>
                    <span class="line"></span>
                    <span class="dot"></span>
                </div>

                <div style="text-align: center; margin: 40px 0;">
                    <p>Ceci certifie que</p>
                    <div class="recipient">' . strtoupper($userInfo['name']) . '</div>
                    <p>a complété avec succès le cours</p>
                    <div class="course">' . $courseInfo['title'] . '</div>
                </div>

                <div class="details">
                    <div>
                        <strong>Délivré le :</strong> ' . date('d/m/Y') . '<br>
                        <strong>Validité :</strong> À vie
                    </div>
                    <div>
                        <strong>Certificat N° :</strong> ' . $certificateNumber . '<br>
                        <strong>Mention :</strong> Très Bien
                    </div>
                </div>

                <div class="seal">
                    <div style="border: 3px solid #4f46e5; border-radius: 50%; width: 80px; height: 80px; display: flex; align-items: center; justify-content: center; text-align: center; font-size: 10px; font-weight: bold; color: #4f46e5;">
                        ÉCOLE<br>AGRÉÉE<br>I-TATITRA<br>' . date('Y') . '
                    </div>
                </div>

                <div class="signature">
                    <div style="border-bottom: 1px solid #64748b; width: 120px; margin-bottom: 5px;"></div>
                    <div style="font-size: 12px;">Directeur Pédagogique</div>
                    <div style="font-size: 12px; font-weight: bold;">Jean-Marie RAKOTO</div>
                </div>

                <div class="verification">
                    Code de vérification : ' . $verificationCode . '<br>
                    Vérifiez ce certificat sur : https://i-tatitra.mg/verify/' . $verificationCode . '
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }
}