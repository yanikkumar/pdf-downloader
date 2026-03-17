<?php
// ================================================
// CSV PDF Downloader - Backend Configuration
// ================================================

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');

// Start session for unique user folders
session_start();

// Generate unique download folder per user session
$sessionId = session_id();
$downloadDir = 'downloads_' . $sessionId . '/';

if (!is_dir($downloadDir)) {
    mkdir($downloadDir, 0755, true);
}

/**
 * Clean up all old download directories (older than 1 hour)
 */
function cleanupOldDownloads()
{
    $baseDir = dirname(__FILE__);
    if (is_dir($baseDir)) {
        foreach (scandir($baseDir) as $item) {
            if (preg_match('/^downloads_[a-z0-9]+$/i', $item)) {
                $fullPath = $baseDir . '/' . $item;
                if (is_dir($fullPath)) {
                    $dirTime = filemtime($fullPath);
                    if (time() - $dirTime > 3600) { // 1 hour
                        @array_walk(scandir($fullPath), function ($file) use ($fullPath) {
                            $path = $fullPath . '/' . $file;
                            if (is_file($path)) {
                                @unlink($path);
                            }
                        });
                        @rmdir($fullPath);
                    }
                }
            }
        }
    }
}

cleanupOldDownloads();

/**
 * Generate clean filename from PDF URL
 * Uses link folder name + PDF filename
 */
function generateFilename($url)
{
    $parts = explode('/', rtrim($url, '/'));
    $linkPart = $parts[count($parts) - 2] ?? 'unknown';
    $pdfName = end($parts);

    // Clean link name (keep spaces replaced with _)
    $linkPart = preg_replace('/\s+/', '_', trim($linkPart));
    $linkPart = preg_replace('/[^a-zA-Z0-9_.-]/', '', $linkPart);

    $pdfName = preg_replace('/[^a-zA-Z0-9_.-]/', '', $pdfName);

    return $linkPart . '_' . $pdfName;
}

/**
 * Handle AJAX requests
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    $action = $_POST['action'] ?? '';

    // ================== UPLOAD CSV ==================
    if ($action === 'upload_csv' && isset($_FILES['csv'])) {
        $file = $_FILES['csv'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            echo json_encode(['success' => false, 'error' => 'Upload error: ' . $file['error']]);
            exit;
        }

        $content = file_get_contents($file['tmp_name']);
        $lines = preg_split('/\r\n|\r|\n/', $content);

        $links = [];

        foreach ($lines as $line) {
            $line = rtrim($line, " \t,");
            $line = trim($line);
            if (empty($line))
                continue;

            $parts = explode(',', $line, 2);
            foreach ($parts as $part) {
                $url = trim($part);
                $url = rtrim($url, ',');

                // Very lenient check: starts with http/https + contains .pdf
                if (
                    (str_starts_with($url, 'http://') || str_starts_with($url, 'https://'))
                    && stripos($url, '.pdf') !== false
                    && strlen($url) > 20
                ) {
                    $links[] = [
                        'url' => $url,
                        'filename' => generateFilename($url)
                    ];
                }
            }
        }

        // remove exact duplicates if any
        $seen = [];
        $unique = [];
        foreach ($links as $entry) {
            if (!isset($seen[$entry['url']])) {
                $seen[$entry['url']] = true;
                $unique[] = $entry;
            }
        }

        echo json_encode([
            'success' => true,
            'total' => count($unique),
            'links' => $unique
        ]);
        exit;
    }

    // ================== DOWNLOAD FILE ==================
    if ($action === 'download_file' && !empty($_POST['url'])) {
        $url = trim($_POST['url']);
        $filename = generateFilename($url);
        $savePath = $downloadDir . $filename;

        $content = false;
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_TIMEOUT => 40,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);
            $content = curl_exec($ch);
            curl_close($ch);
        }
        if ($content === false) {
            $content = @file_get_contents($url);
        }

        if ($content !== false && file_put_contents($savePath, $content) !== false) {
            echo json_encode(['success' => true, 'filename' => $filename]);
        } else {
            echo json_encode(['success' => false, 'filename' => $filename, 'error' => 'Download failed']);
        }
        exit;
    }

    // ================== LIST FILES ==================
    if ($action === 'list_files') {
        $files = [];
        if (is_dir($downloadDir)) {
            foreach (scandir($downloadDir) as $item) {
                if ($item !== '.' && $item !== '..' && strtolower(pathinfo($item, PATHINFO_EXTENSION)) === 'pdf') {
                    $files[] = [
                        'name' => $item,
                        'size' => round(filesize($downloadDir . $item) / 1024, 1) . ' KB',
                        'url' => $downloadDir . $item
                    ];
                }
            }
        }
        echo json_encode(['success' => true, 'files' => $files]);
        exit;
    }

    // ================== DOWNLOAD ZIP ==================
    if ($action === 'download_zip') {
        if (!extension_loaded('zip')) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'ZIP extension not available']);
            exit;
        }

        // Get absolute paths
        $baseDir = dirname(__FILE__);
        $downloadDirAbs = $baseDir . DIRECTORY_SEPARATOR . $downloadDir;

        // Try different temp locations
        $tempDir = sys_get_temp_dir();
        if (!is_writable($tempDir)) {
            $tempDir = $downloadDirAbs;
        }

        // Ensure temp directory is writable
        if (!is_writable($tempDir)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Server temp directory not writable']);
            exit;
        }

        $zipFile = 'pdfs_' . date('Y-m-d_H-i-s') . '_' . uniqid() . '.zip';
        $zipPath = $tempDir . DIRECTORY_SEPARATOR . $zipFile;

        try {
            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new Exception('Failed to create ZIP file');
            }

            $pdfCount = 0;
            $pdfFiles = [];

            // Collect all PDF files first
            if (is_dir($downloadDirAbs)) {
                foreach (scandir($downloadDirAbs) as $item) {
                    if ($item !== '.' && $item !== '..' && strtolower(pathinfo($item, PATHINFO_EXTENSION)) === 'pdf') {
                        $filePath = $downloadDirAbs . DIRECTORY_SEPARATOR . $item;
                        if (file_exists($filePath) && is_readable($filePath)) {
                            $pdfFiles[] = ['path' => $filePath, 'name' => $item];
                        }
                    }
                }
            }

            // Add files to ZIP
            foreach ($pdfFiles as $file) {
                if (!$zip->addFile($file['path'], $file['name'])) {
                    // Log error but continue
                    error_log('Failed to add file to ZIP: ' . $file['path']);
                } else {
                    $pdfCount++;
                }
            }

            $zip->close();

            if ($pdfCount === 0) {
                @unlink($zipPath);
                http_response_code(400);
                echo json_encode(['success' => false, 'error' => 'No PDF files to download']);
                exit;
            }

            // Verify ZIP was created successfully
            if (!file_exists($zipPath) || filesize($zipPath) === 0) {
                http_response_code(500);
                echo json_encode(['success' => false, 'error' => 'Failed to generate ZIP file']);
                exit;
            }

            // Send ZIP file for download
            header('Content-Type: application/zip', true);
            header('Content-Disposition: attachment; filename="' . $zipFile . '"', true);
            header('Content-Length: ' . filesize($zipPath), true);
            header('Cache-Control: no-cache, no-store, must-revalidate', true);
            header('Pragma: no-cache', true);
            header('Expires: 0', true);

            // Output file in chunks to avoid memory issues
            $handle = fopen($zipPath, 'rb');
            if ($handle) {
                $chunked = false;
                while (!feof($handle)) {
                    $chunk = fread($handle, 1024 * 8);
                    if ($chunk === false) {
                        break;
                    }
                    echo $chunk;
                    $chunked = true;
                    flush();

                    // Check connection status
                    if (connection_status() !== 0) {
                        break;
                    }
                }
                fclose($handle);

                // Only delete if successfully sent
                if ($chunked) {
                    @unlink($zipPath);
                }
            } else {
                throw new Exception('Could not open ZIP file for reading');
            }

        } catch (Exception $e) {
            http_response_code(500);
            if (file_exists($zipPath)) {
                @unlink($zipPath);
            }
            echo json_encode(['success' => false, 'error' => 'ZIP creation failed: ' . $e->getMessage()]);
        }
        exit;
    }

    // ================== DELETE ALL FILES ==================
    if ($action === 'delete_all_files') {
        if (is_dir($downloadDir)) {
            foreach (scandir($downloadDir) as $item) {
                if ($item !== '.' && $item !== '..') {
                    $filePath = $downloadDir . $item;
                    if (is_file($filePath)) {
                        unlink($filePath);
                    }
                }
            }
        }
        echo json_encode(['success' => true, 'message' => 'All files deleted']);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Invalid action']);
    exit;
}
?>