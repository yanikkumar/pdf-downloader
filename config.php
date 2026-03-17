<?php
// ================================================
// CSV PDF Downloader - Backend Configuration
// ================================================

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('upload_max_filesize', '20M');
ini_set('post_max_size', '20M');

$downloadDir = 'downloads/';

if (!is_dir($downloadDir)) {
    mkdir($downloadDir, 0755, true);
}

/**
 * Generate clean filename from PDF URL
 * Uses candidate folder name + PDF filename
 */
function generateFilename($url)
{
    $parts = explode('/', rtrim($url, '/'));
    $candidatePart = $parts[count($parts) - 2] ?? 'unknown';
    $pdfName = end($parts);

    // Clean candidate name (keep spaces replaced with _)
    $candidatePart = preg_replace('/\s+/', '_', trim($candidatePart));
    $candidatePart = preg_replace('/[^a-zA-Z0-9_.-]/', '', $candidatePart);

    $pdfName = preg_replace('/[^a-zA-Z0-9_.-]/', '', $pdfName);

    return $candidatePart . '_' . $pdfName;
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
            echo json_encode(['success' => false, 'error' => 'ZIP extension not available']);
            exit;
        }

        $zipFile = 'pdfs_' . date('Y-m-d_H-i-s') . '.zip';
        $zipPath = sys_get_temp_dir() . '/' . $zipFile;

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            echo json_encode(['success' => false, 'error' => 'Failed to create ZIP']);
            exit;
        }

        $pdfCount = 0;
        if (is_dir($downloadDir)) {
            foreach (scandir($downloadDir) as $item) {
                if ($item !== '.' && $item !== '..' && strtolower(pathinfo($item, PATHINFO_EXTENSION)) === 'pdf') {
                    $filePath = $downloadDir . $item;
                    $zip->addFile($filePath, $item);
                    $pdfCount++;
                }
            }
        }

        $zip->close();

        if ($pdfCount === 0) {
            unlink($zipPath);
            echo json_encode(['success' => false, 'error' => 'No PDF files to download']);
            exit;
        }

        // Send ZIP file for download
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $zipFile . '"');
        header('Content-Length: ' . filesize($zipPath));
        readfile($zipPath);
        unlink($zipPath);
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