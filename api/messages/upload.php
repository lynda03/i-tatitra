<?php
session_start();
header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Non authentifié']);
    exit;
}

// Configuration
$maxFileSize = 10 * 1024 * 1024; // 10MB
$allowedTypes = [
    'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
    'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt'],
    'video' => ['mp4', 'avi', 'mov', 'wmv'],
    'audio' => ['mp3', 'wav', 'ogg', 'm4a']
];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Method not allowed');
    }
    
    if (!isset($_FILES['file'])) {
        throw new Exception('Aucun fichier reçu');
    }
    
    $file = $_FILES['file'];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Erreur lors de l\'upload: ' . $file['error']);
    }
    
    // Check file size
    if ($file['size'] > $maxFileSize) {
        throw new Exception('Le fichier est trop volumineux (max 10MB)');
    }
    
    // Get file extension
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    
    // Determine file type
    $fileType = 'file';
    foreach ($allowedTypes as $type => $extensions) {
        if (in_array($extension, $extensions)) {
            $fileType = $type;
            break;
        }
    }
    
    // Check if extension is allowed
    $allAllowedExtensions = array_merge(...array_values($allowedTypes));
    if (!in_array($extension, $allAllowedExtensions)) {
        throw new Exception('Type de fichier non autorisé');
    }
    
    // Create upload directory structure
    $baseDir = '../../uploads/messages';
    $yearMonth = date('Y/m');
    $uploadDir = $baseDir . '/' . $yearMonth;
    
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Generate unique filename
    $uniqueName = uniqid($_SESSION['user_id'] . '_') . '.' . $extension;
    $uploadPath = $uploadDir . '/' . $uniqueName;
    $relativePath = 'uploads/messages/' . $yearMonth . '/' . $uniqueName;
    
    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
        throw new Exception('Impossible de sauvegarder le fichier');
    }
    
    // Get file info for thumbnail generation (if image)
    $thumbnailPath = null;
    if ($fileType === 'image') {
        // Create thumbnail
        $thumbnailName = 'thumb_' . $uniqueName;
        $thumbnailFullPath = $uploadDir . '/' . $thumbnailName;
        
        try {
            $image = null;
            switch ($extension) {
                case 'jpg':
                case 'jpeg':
                    $image = imagecreatefromjpeg($uploadPath);
                    break;
                case 'png':
                    $image = imagecreatefrompng($uploadPath);
                    break;
                case 'gif':
                    $image = imagecreatefromgif($uploadPath);
                    break;
                case 'webp':
                    $image = imagecreatefromwebp($uploadPath);
                    break;
            }
            
            if ($image) {
                $width = imagesx($image);
                $height = imagesy($image);
                
                // Calculate thumbnail dimensions (max 200px)
                $maxDim = 200;
                if ($width > $height) {
                    $newWidth = $maxDim;
                    $newHeight = floor($height * ($maxDim / $width));
                } else {
                    $newHeight = $maxDim;
                    $newWidth = floor($width * ($maxDim / $height));
                }
                
                // Create thumbnail
                $thumb = imagecreatetruecolor($newWidth, $newHeight);
                
                // Preserve transparency for PNG and GIF
                if ($extension === 'png' || $extension === 'gif') {
                    imagecolortransparent($thumb, imagecolorallocatealpha($thumb, 0, 0, 0, 127));
                    imagealphablending($thumb, false);
                    imagesavealpha($thumb, true);
                }
                
                imagecopyresampled($thumb, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                
                // Save thumbnail
                switch ($extension) {
                    case 'jpg':
                    case 'jpeg':
                        imagejpeg($thumb, $thumbnailFullPath, 80);
                        break;
                    case 'png':
                        imagepng($thumb, $thumbnailFullPath);
                        break;
                    case 'gif':
                        imagegif($thumb, $thumbnailFullPath);
                        break;
                    case 'webp':
                        imagewebp($thumb, $thumbnailFullPath, 80);
                        break;
                }
                
                imagedestroy($image);
                imagedestroy($thumb);
                
                $thumbnailPath = 'uploads/messages/' . $yearMonth . '/' . $thumbnailName;
            }
        } catch (Exception $e) {
            // Thumbnail generation failed, continue without it
        }
    }
    
    // Return success response
    echo json_encode([
        'success' => true,
        'file' => [
            'name' => $file['name'],
            'size' => $file['size'],
            'type' => $fileType,
            'extension' => $extension,
            'path' => $relativePath,
            'thumbnail' => $thumbnailPath,
            'url' => '/' . $relativePath
        ]
    ]);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => $e->getMessage()
    ]);
}
