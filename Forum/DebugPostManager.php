<?php
require_once 'config.php';
require_once 'Database.php';
require_once 'Auth.php';

class DebugPostManager {
    private $db;
    private $auth;
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->auth = new Auth();
    }
    
    public function createPost($userId, $title, $content, $linkUrl = null, $flairType = null, $flairValue = null, $mediaFiles = [], $flairTrainNo = null, $flairLocoNo = null, $flairStationCode = null) {
        try {
            $this->db->beginTransaction();
            
            echo "<div style='background: #f0f0f0; padding: 10px; margin: 10px 0; border-left: 4px solid #007cba;'>";
            echo "<h4>🔍 DEBUG: Creating Post</h4>";
            echo "User ID: $userId<br>";
            echo "Title: $title<br>";
            echo "Media files count: " . count($mediaFiles) . "<br>";
            echo "</div>";
            
            // Create post
            $postId = $this->db->insert('forum_posts', [
                'user_id' => $userId,
                'title' => htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
                'content' => $this->sanitizeContent($content),
                'link_url' => $linkUrl,
                'flair_type' => $flairType,
                'flair_display' => null,
                'flair_trainno' => $flairTrainNo,
                'flair_locono' => $flairLocoNo,
                'flair_stationcode' => $flairStationCode ? strtoupper($flairStationCode) : null,
                'hot_rank' => 0
            ]);
            
            echo "<div style='background: #e8f5e8; padding: 10px; margin: 10px 0; border-left: 4px solid #28a745;'>";
            echo "<h4>✅ Post Created Successfully</h4>";
            echo "Post ID: $postId<br>";
            echo "</div>";
            
            // Handle media uploads
            if (!empty($mediaFiles)) {
                echo "<div style='background: #fff3cd; padding: 10px; margin: 10px 0; border-left: 4px solid #ffc107;'>";
                echo "<h4>📁 Processing Media Files</h4>";
                $this->handleMediaUploads($postId, $mediaFiles);
                echo "</div>";
            } else {
                echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-left: 4px solid #dc3545;'>";
                echo "<h4>❌ No Media Files to Process</h4>";
                echo "</div>";
            }
            
            $this->db->commit();
            
            return ['success' => true, 'post_id' => $postId];
            
        } catch (Exception $e) {
            $this->db->rollback();
            echo "<div style='background: #f8d7da; padding: 10px; margin: 10px 0; border-left: 4px solid #dc3545;'>";
            echo "<h4>💥 Exception in createPost</h4>";
            echo "Error: " . $e->getMessage() . "<br>";
            echo "Stack trace: <pre>" . $e->getTraceAsString() . "</pre>";
            echo "</div>";
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    private function handleMediaUploads($postId, $mediaFiles) {
        echo "<h5>🔍 handleMediaUploads START</h5>";
        echo "Post ID: $postId<br>";
        echo "Media files count: " . count($mediaFiles) . "<br>";
        
        $uploadDir = UPLOAD_DIR . '/' . date('Y') . '/' . date('m') . '/post/' . $postId;
        echo "Upload directory: $uploadDir<br>";
        
        if (!is_dir($uploadDir)) {
            echo "Creating upload directory...<br>";
            $created = mkdir($uploadDir, 0755, true);
            echo "Directory created: " . ($created ? 'Success' : 'Failed') . "<br>";
            if (!$created) {
                echo "<strong>⚠️ Failed to create upload directory!</strong><br>";
                return;
            }
        } else {
            echo "Upload directory already exists<br>";
        }
        
        $sortOrder = 0;
        foreach ($mediaFiles as $i => $file) {
            echo "<h6>Processing file $i: " . $file['name'] . "</h6>";
            echo "File error code: " . $file['error'] . "<br>";
            
            if ($file['error'] === UPLOAD_ERR_OK) {
                echo "File has no upload error, processing...<br>";
                $fileInfo = $this->processMediaFile($file, $uploadDir);
                echo "processMediaFile returned: " . ($fileInfo ? 'Success' : 'NULL/Failed') . "<br>";
                
                if ($fileInfo) {
                    echo "Inserting media record to database...<br>";
                    echo "File path: " . $fileInfo['path'] . "<br>";
                    
                    try {
                        $insertId = $this->db->insert('forum_media', [
                            'post_id' => $postId,
                            'original_name' => $file['name'],
                            'file_path' => $fileInfo['path'],
                            'file_size' => $file['size'],
                            'mime_type' => $file['type'],
                            'sort_order' => $sortOrder++
                        ]);
                        echo "<strong>✅ Database insert successful, ID: $insertId</strong><br>";
                    } catch (Exception $e) {
                        echo "<strong>❌ Database insert failed: " . $e->getMessage() . "</strong><br>";
                    }
                } else {
                    echo "<strong>❌ processMediaFile returned NULL - file processing failed</strong><br>";
                }
            } else {
                echo "<strong>❌ File has upload error: " . $file['error'] . "</strong><br>";
            }
        }
        echo "<h5>🔍 handleMediaUploads END</h5>";
    }
    
    private function processMediaFile($file, $uploadDir) {
        echo "<h6>🔍 processMediaFile START</h6>";
        echo "File name: " . $file['name'] . "<br>";
        echo "File type: " . $file['type'] . "<br>";
        echo "File size: " . $file['size'] . "<br>";
        echo "Upload dir: " . $uploadDir . "<br>";
        
        // Validate file type
        echo "Allowed MIME types: " . implode(', ', ALLOWED_MIME_TYPES) . "<br>";
        if (!in_array($file['type'], ALLOWED_MIME_TYPES)) {
            echo "<strong>❌ Invalid file type: " . $file['type'] . "</strong><br>";
            return null;
        }
        echo "✅ File type validation passed<br>";
        
        // Validate file size
        echo "Max file size: " . MAX_FILE_SIZE . "<br>";
        if ($file['size'] > MAX_FILE_SIZE) {
            echo "<strong>❌ File too large: " . $file['size'] . " bytes</strong><br>";
            return null;
        }
        echo "✅ File size validation passed<br>";
        
        // Check if GD extension is loaded
        if (!extension_loaded('gd')) {
            echo "<strong>❌ GD extension not loaded</strong><br>";
            return null;
        }
        echo "✅ GD extension check passed<br>";
        
        // Generate filename
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = hash('sha256', $file['name'] . time()) . '.webp';
        $filepath = $uploadDir . '/' . $filename;
        echo "Generated filename: $filename<br>";
        echo "Full filepath: $filepath<br>";
        
        // Convert to WebP
        echo "Creating image resource from: " . $file['tmp_name'] . "<br>";
        $image = null;
        switch ($file['type']) {
            case 'image/jpeg':
            case 'image/jpg':
                echo "Processing as JPEG...<br>";
                $image = @imagecreatefromjpeg($file['tmp_name']);
                break;
            case 'image/png':
                echo "Processing as PNG...<br>";
                $image = @imagecreatefrompng($file['tmp_name']);
                break;
            case 'image/webp':
                echo "Processing as WebP...<br>";
                $image = @imagecreatefromwebp($file['tmp_name']);
                break;
        }
        
        if ($image) {
            echo "✅ Image resource created successfully<br>";
            $width = imagesx($image);
            $height = imagesy($image);
            echo "Image dimensions: {$width}x{$height}<br>";
            
            // Resize if too large
            if ($width > 1920) {
                echo "Resizing image (too wide)...<br>";
                $newWidth = 1920;
                $newHeight = ($height * $newWidth) / $width;
                $resized = imagecreatetruecolor($newWidth, $newHeight);
                imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
                imagedestroy($image);
                $image = $resized;
                $width = $newWidth;
                $height = $newHeight;
                echo "Resized to: {$width}x{$height}<br>";
            }
            
            echo "Saving WebP to: $filepath<br>";
            if (imagewebp($image, $filepath, 85)) {
                echo "✅ WebP saved successfully<br>";
                imagedestroy($image);
                
                $relativePath = 'uploads/' . date('Y') . '/' . date('m') . '/post/' . basename(dirname($filepath)) . '/' . $filename;
                echo "Relative path: $relativePath<br>";
                
                echo "<h6>✅ processMediaFile SUCCESS</h6>";
                return [
                    'filename' => $filename,
                    'path' => $relativePath,
                    'width' => $width,
                    'height' => $height
                ];
            } else {
                echo "<strong>❌ Failed to save WebP image</strong><br>";
            }
            imagedestroy($image);
        } else {
            echo "<strong>❌ Failed to create image resource</strong><br>";
        }
        
        echo "<h6>❌ processMediaFile FAILED</h6>";
        return null;
    }
    
    private function sanitizeContent($content) {
        return htmlspecialchars($content, ENT_QUOTES, 'UTF-8');
    }
}
?>