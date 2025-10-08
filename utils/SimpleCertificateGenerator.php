<?php

/**
 * Générateur de certificats simple sans dépendances externes
 * Utilise les fonctions GD de PHP pour générer une image PNG
 */
class SimpleCertificateGenerator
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
     * Génère un certificat au format PNG
     */
    public function generateCertificate($userInfo, $courseInfo)
    {
        // Dimensions du certificat (A4 landscape)
        $width = 1169;  // 297mm at 100 DPI
        $height = 827;  // 210mm at 100 DPI

        // Créer l'image
        $image = imagecreatetruecolor($width, $height);

        // Couleurs
        $white = imagecolorallocate($image, 255, 255, 255);
        $indigo = imagecolorallocate($image, 79, 70, 229);
        $purple = imagecolorallocate($image, 168, 85, 247);
        $slate = imagecolorallocate($image, 51, 65, 85);
        $gray = imagecolorallocate($image, 156, 163, 175);
        $gold = imagecolorallocate($image, 255, 215, 0);

        // Fond blanc
        imagefill($image, 0, 0, $white);

        // Bordure principale
        $this->drawBorder($image, $width, $height, $indigo, $purple);

        // Titre principal
        $this->drawText($image, 'CERTIFICAT DE RÉUSSITE', 36, $indigo, $width / 2, 100, true);

        // Sous-titre
        $this->drawText($image, 'Attestation de formation professionnelle', 16, $slate, $width / 2, 150, true);

        // Ligne décorative
        $this->drawDecorativeLine($image, $width, 180, $indigo, $gold);

        // Corps du certificat
        $this->drawText($image, 'Ceci certifie que', 18, $slate, $width / 2, 220, true);
        $this->drawText($image, strtoupper($userInfo['name']), 32, $indigo, $width / 2, 270, true, true);
        $this->drawText($image, 'a complété avec succès le cours', 18, $slate, $width / 2, 320, true);
        $this->drawText($image, $courseInfo['title'], 22, $purple, $width / 2, 370, true, true);

        // Détails
        $date = date('d/m/Y');
        $certificateNumber = 'ITT-' . date('Y') . '-' . str_pad(rand(1000, 9999), 4, '0', STR_PAD_LEFT);

        $this->drawText($image, 'Délivré le : ' . $date, 14, $gray, 100, $height - 150);
        $this->drawText($image, 'Certificat N° : ' . $certificateNumber, 14, $gray, $width - 250, $height - 150);
        $this->drawText($image, 'Mention : Très Bien', 14, $gray, $width - 250, $height - 120);

        // Sceau et signature
        $this->drawSeal($image, 150, $height - 120, $indigo);
        $this->drawSignature($image, $width - 200, $height - 120, $slate);

        // Code de vérification
        $verificationCode = 'VER-' . strtoupper(substr(md5(uniqid()), 0, 8));
        $this->drawText($image, 'Code de vérification : ' . $verificationCode, 12, $gray, 50, $height - 50);

        // Sauvegarder l'image
        $filename = 'certificate_' . $userInfo['id'] . '_' . $courseInfo['id'] . '_' . date('Y-m-d_H-i-s') . '.png';
        $filepath = $this->certificatesDir . $filename;

        imagepng($image, $filepath, 9);
        imagedestroy($image);

        return $filepath;
    }

    private function drawBorder($image, $width, $height, $color1, $color2)
    {
        // Bordure extérieure
        imagesetthickness($image, 8);
        imagerectangle($image, 20, 20, $width - 20, $height - 20, $color1);

        // Bordure intérieure
        imagesetthickness($image, 4);
        imagerectangle($image, 40, 40, $width - 40, $height - 40, $color2);

        // Coins décoratifs
        $this->drawCornerDecorations($image, $width, $height, $color1);
    }

    private function drawCornerDecorations($image, $width, $height, $color)
    {
        $size = 30;

        // Coin supérieur gauche
        for ($i = 0; $i < 5; $i++) {
            imageline($image, 60 + $i * 6, 60, 60, 60 + $i * 6, $color);
        }

        // Coin supérieur droit
        for ($i = 0; $i < 5; $i++) {
            imageline($image, $width - 60 - $i * 6, 60, $width - 60, 60 + $i * 6, $color);
        }

        // Coin inférieur gauche
        for ($i = 0; $i < 5; $i++) {
            imageline($image, 60 + $i * 6, $height - 60, 60, $height - 60 - $i * 6, $color);
        }

        // Coin inférieur droit
        for ($i = 0; $i < 5; $i++) {
            imageline($image, $width - 60 - $i * 6, $height - 60, $width - 60, $height - 60 - $i * 6, $color);
        }
    }

    private function drawText($image, $text, $size, $color, $x, $y, $center = false, $bold = false)
    {
        // Utiliser une police TTF si disponible, sinon police par défaut
        $font = __DIR__ . '/fonts/arial.ttf';

        if (file_exists($font)) {
            // Calculer la position pour centrer le texte
            if ($center) {
                $bbox = imagettfbbox($size, 0, $font, $text);
                $x = $x - ($bbox[4] - $bbox[0]) / 2;
            }

            // Effet gras (dessiner le texte plusieurs fois avec un décalage)
            if ($bold) {
                imagettftext($image, $size, 0, $x - 1, $y, $color, $font, $text);
                imagettftext($image, $size, 0, $x + 1, $y, $color, $font, $text);
                imagettftext($image, $size, 0, $x, $y - 1, $color, $font, $text);
                imagettftext($image, $size, 0, $x, $y + 1, $color, $font, $text);
            }

            imagettftext($image, $size, 0, $x, $y, $color, $font, $text);
        } else {
            // Utiliser la police par défaut
            $fontsize = min(5, max(1, intval($size / 8)));

            if ($center) {
                $textwidth = strlen($text) * imagefontwidth($fontsize);
                $x = $x - $textwidth / 2;
            }

            imagestring($image, $fontsize, (int)$x, (int)($y - $size), $text, $color);
        }
    }

    private function drawDecorativeLine($image, $width, $y, $color1, $color2)
    {
        $centerX = $width / 2;

        // Ligne centrale
        imagesetthickness($image, 4);
        imageline($image, (int)($centerX - 150), (int)$y, (int)($centerX + 150), (int)$y, $color1);

        // Cercles décoratifs
        imagefilledellipse($image, (int)($centerX - 160), (int)$y, 10, 10, $color2);
        imagefilledellipse($image, (int)($centerX + 160), (int)$y, 10, 10, $color2);
        imagefilledellipse($image, (int)$centerX, (int)$y, 15, 15, $color1);
    }

    private function drawSeal($image, $x, $y, $color)
    {
        // Cercle du sceau
        imagesetthickness($image, 6);
        imagearc($image, $x, $y, 80, 80, 0, 360, $color);
        imagearc($image, $x, $y, 70, 70, 0, 360, $color);

        // Texte du sceau
        $this->drawText($image, 'ÉCOLE', 10, $color, $x, $y - 15, true, true);
        $this->drawText($image, 'AGRÉÉE', 10, $color, $x, $y, true, true);
        $this->drawText($image, 'I-TATITRA', 10, $color, $x, $y + 15, true, true);
        $this->drawText($image, date('Y'), 10, $color, $x, $y + 30, true, true);
    }

    private function drawSignature($image, $x, $y, $color)
    {
        // Ligne de signature
        imageline($image, $x - 50, $y, $x + 50, $y, $color);

        // Texte de signature
        $this->drawText($image, 'Directeur Pédagogique', 12, $color, $x, $y + 20, true);
        $this->drawText($image, 'Jean-Marie RAKOTO', 12, $color, $x, $y + 40, true, true);
    }

    /**
     * Génère une version HTML pour prévisualisation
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
                    background: white;
                }
                .certificate {
                    width: 297mm;
                    height: 210mm;
                    padding: 20mm;
                    box-sizing: border-box;
                    position: relative;
                    background: white;
                    border: 6px solid #4f46e5;
                }
                .inner-border {
                    border: 3px solid #a855f7;
                    height: calc(100% - 40px);
                    padding: 20px;
                    position: relative;
                }
                .header { text-align: center; margin-bottom: 30px; }
                .logo { font-size: 24px; color: #4f46e5; font-weight: bold; }
                .title { font-size: 42px; color: #4f46e5; font-weight: bold; margin: 20px 0; }
                .subtitle { font-size: 18px; color: #334155; margin-bottom: 20px; }
                .decoration {
                    text-align: center;
                    margin: 30px 0;
                    position: relative;
                }
                .decoration::before {
                    content: "";
                    position: absolute;
                    top: 50%;
                    left: 50%;
                    transform: translateX(-50%);
                    width: 300px;
                    height: 3px;
                    background: #4f46e5;
                }
                .decoration-dots {
                    background: white;
                    padding: 0 20px;
                    position: relative;
                    z-index: 1;
                }
                .dot {
                    display: inline-block;
                    width: 12px;
                    height: 12px;
                    border-radius: 50%;
                    background: #ffd700;
                    margin: 0 10px;
                }
                .main-text { text-align: center; margin: 40px 0; }
                .main-text p { font-size: 20px; color: #334155; margin: 10px 0; }
                .recipient { font-size: 36px; color: #4f46e5; font-weight: bold; margin: 20px 0; text-transform: uppercase; }
                .course { font-size: 26px; color: #a855f7; font-weight: bold; margin: 20px 0; }
                .details {
                    position: absolute;
                    bottom: 80px;
                    left: 0;
                    right: 0;
                    display: flex;
                    justify-content: space-between;
                    padding: 0 40px;
                    font-size: 16px;
                    color: #9ca3af;
                }
                .seal {
                    position: absolute;
                    bottom: 30px;
                    left: 100px;
                    width: 90px;
                    height: 90px;
                    border: 4px solid #4f46e5;
                    border-radius: 50%;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    font-size: 12px;
                    font-weight: bold;
                    color: #4f46e5;
                    text-align: center;
                }
                .signature {
                    position: absolute;
                    bottom: 30px;
                    right: 100px;
                    text-align: center;
                    font-size: 14px;
                    color: #334155;
                }
                .signature-line {
                    width: 150px;
                    height: 2px;
                    background: #334155;
                    margin-bottom: 10px;
                }
                .verification {
                    position: absolute;
                    bottom: 10px;
                    left: 20px;
                    font-size: 12px;
                    color: #9ca3af;
                }
            </style>
        </head>
        <body>
            <div class="certificate">
                <div class="inner-border">
                    <div class="header">
                        <div class="logo">I-Tatitra</div>
                        <div class="title">CERTIFICAT DE RÉUSSITE</div>
                        <div class="subtitle">Attestation de formation professionnelle</div>
                    </div>

                    <div class="decoration">
                        <div class="decoration-dots">
                            <span class="dot"></span>
                            <span class="dot"></span>
                            <span class="dot"></span>
                        </div>
                    </div>

                    <div class="main-text">
                        <p>Ceci certifie que</p>
                        <div class="recipient">' . htmlspecialchars($userInfo['name']) . '</div>
                        <p>a complété avec succès le cours</p>
                        <div class="course">' . htmlspecialchars($courseInfo['title']) . '</div>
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
                        <div>ÉCOLE</div>
                        <div>AGRÉÉE</div>
                        <div>I-TATITRA</div>
                        <div>' . date('Y') . '</div>
                    </div>

                    <div class="signature">
                        <div class="signature-line"></div>
                        <div>Directeur Pédagogique</div>
                        <div style="font-weight: bold;">Jean-Marie RAKOTO</div>
                    </div>

                    <div class="verification">
                        Code de vérification : ' . $verificationCode . '<br>
                        Vérifiez sur : https://i-tatitra.mg/verify/' . $verificationCode . '
                    </div>
                </div>
            </div>
        </body>
        </html>';

        return $html;
    }
}