<?php
/**
 * WMSU ARL Hub: Secure Download Handler
 * Single file → direct download. 2+ files → ZIP bundle.
 */
require_once '../config/auth.php';
checkAuth();

$id = (int)($_GET['id'] ?? 0);
$fileId = (int)($_GET['file_id'] ?? 0);
$userId = $_SESSION['user_id'];

try {
    $originalFileName = null;

    if ($fileId > 0) {
        // ── Single specific file download ──
        $stmt = $pdo->prepare("SELECT mf.*, m.status, m.title FROM material_files mf JOIN materials m ON mf.material_id = m.id WHERE mf.id = ?");
        $stmt->execute([$fileId]);
        $fileData = $stmt->fetch();
        
        if (!$fileData || $fileData['status'] === 'rejected') {
            header("Location: ../core/browse.php?error=notfound");
            exit();
        }
        $dbPath = $fileData['file_path'];
        $materialId = $fileData['material_id'];
        $materialTitle = $fileData['title'];
        $originalFileName = $fileData['file_name'] ?? basename($dbPath);
    } else {
        // ── Material-level download (all files) ──
        $stmt = $pdo->prepare("SELECT * FROM materials WHERE id = ?");
        $stmt->execute([$id]);
        $material = $stmt->fetch();

        if (!$material || $material['status'] === 'rejected') {
            header("Location: ../core/browse.php?error=notfound");
            exit();
        }
        $materialId = $id;
        $materialTitle = $material['title'];
        $dbPath = $material['file_path'];
        
        // Fetch all files associated with this material
        $stmtF = $pdo->prepare("SELECT * FROM material_files WHERE material_id = ?");
        $stmtF->execute([$materialId]);
        $allFiles = $stmtF->fetchAll();
        
        // Legacy fallback if material_files is empty
        if (empty($allFiles) && !empty($material['file_path'])) {
            $allFiles[] = [
                'file_path' => $material['file_path'],
                'file_name' => basename($material['file_path'])
            ];
        }
        
        // If 2+ files, bundle into a ZIP
        if (count($allFiles) >= 2) {
            $zip = new ZipArchive();
            $zipFileName = tempnam(sys_get_temp_dir(), "arl_");
            
            if ($zip->open($zipFileName, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
                foreach ($allFiles as $f) {
                    $filePath = '../' . $f['file_path'];
                    if (file_exists($filePath)) {
                        $zip->addFile($filePath, $f['file_name'] ?? basename($f['file_path']));
                    }
                }
                $zip->close();
                
                // Record Download
                $stmt = $pdo->prepare("INSERT INTO downloads (user_id, material_id) VALUES (?, ?)");
                $stmt->execute([$userId, $materialId]);
                $pdo->prepare("UPDATE materials SET downloads_count = downloads_count + 1 WHERE id = ?")->execute([$materialId]);
                logAudit($pdo, $userId, "DOWNLOAD", "Downloaded ZIP archive of resource: " . $materialTitle);
                
                // Serve ZIP
                $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', $materialTitle);
                header('Content-Type: application/zip');
                header('Content-Disposition: attachment; filename="' . $safeName . '_files.zip"');
                header('Content-Length: ' . filesize($zipFileName));
                header("Pragma: no-cache");
                header("Expires: 0");
                readfile($zipFileName);
                unlink($zipFileName);
                exit();
            }
        } else if (count($allFiles) === 1) {
            $dbPath = $allFiles[0]['file_path'];
            $originalFileName = $allFiles[0]['file_name'] ?? basename($dbPath);
        } else {
            $originalFileName = basename($dbPath);
        }
    }

    // ── Single file download ──
    $fullPath = '../' . $dbPath;
    if (!file_exists($fullPath)) {
        header("Location: ../core/browse.php?error=notfound");
        exit();
    }

    // Record Download
    $stmt = $pdo->prepare("INSERT INTO downloads (user_id, material_id) VALUES (?, ?)");
    $stmt->execute([$userId, $materialId]);
    $pdo->prepare("UPDATE materials SET downloads_count = downloads_count + 1 WHERE id = ?")->execute([$materialId]);

    if (!isset($materialTitle)) {
        $stmtM = $pdo->prepare("SELECT title FROM materials WHERE id = ?");
        $stmtM->execute([$materialId]);
        $materialTitle = $stmtM->fetchColumn();
    }
    logAudit($pdo, $userId, "DOWNLOAD", "Downloaded resource: " . $materialTitle . " (File: " . basename($dbPath) . ")");

    // Serve File
    $fileName = $originalFileName ?? basename($fullPath);
    // Sanitize the filename to prevent header injection or browser confusion
    $fileName = str_replace(['"', "'", "\n", "\r"], '', $fileName);
    $fileSize = filesize($fullPath);
    $mimeType = mime_content_type($fullPath);

    header("Content-Type: " . $mimeType);
    header("Content-Disposition: attachment; filename=\"" . $fileName . "\"");
    header("Content-Length: " . $fileSize);
    header("Pragma: no-cache");
    header("Expires: 0");

    readfile($fullPath);
    exit();

} catch (PDOException $e) {
    header("Location: ../core/browse.php?error=db");
    exit();
}
?>
