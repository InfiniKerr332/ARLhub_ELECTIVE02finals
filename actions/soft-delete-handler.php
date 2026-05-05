<?php
/**
 * WMSU ARL Hub: Soft Delete / Restore / Permanent Delete Handler
 * Handles soft-deleting, restoring, and permanently deleting users and materials
 */
require_once '../config/auth.php';
checkAuth('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: ../admin/admin-deleted-logs.php");
    exit();
}

$action   = $_POST['action'] ?? '';
$type     = $_POST['type'] ?? '';      // 'user' or 'material'
$targetId = (int)($_POST['target_id'] ?? 0);
$adminId  = $_SESSION['user_id'];

if ($targetId <= 0 || !in_array($type, ['user', 'material'])) {
    header("Location: ../admin/admin-deleted-logs.php?error=invalid");
    exit();
}

$table = $type === 'user' ? 'users' : 'materials';
$returnPage = $_POST['return_to'] ?? '../admin/admin-deleted-logs.php';

try {
    switch ($action) {
        case 'soft_delete':
            $stmt = $pdo->prepare("UPDATE $table SET is_deleted = 1, deleted_at = NOW(), deleted_by = ? WHERE id = ?");
            $stmt->execute([$adminId, $targetId]);
            
            // Get name/title for audit
            if ($type === 'user') {
                $nameStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
                $nameStmt->execute([$targetId]);
                $itemName = $nameStmt->fetchColumn();
            } else {
                $nameStmt = $pdo->prepare("SELECT title FROM materials WHERE id = ?");
                $nameStmt->execute([$targetId]);
                $itemName = $nameStmt->fetchColumn();
            }
            
            logAudit($pdo, $adminId, 'SOFT_DELETE', "Moved $type to trash: $itemName (ID: $targetId)");
            
            // Notify the user if it's a user deletion
            if ($type === 'user' && $targetId != $adminId) {
                $notifStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, 'system', ?)");
                $notifStmt->execute([
                    $targetId,
                    "Account Suspended",
                    "Your account has been suspended by an administrator. Please contact the admin for more information.",
                    "auth/login.php"
                ]);
            }
            
            $msg = urlencode(ucfirst($type) . " moved to trash successfully.");
            header("Location: $returnPage" . (str_contains($returnPage, '?') ? '&' : '?') . "success=$msg");
            break;
            
        case 'restore':
            $stmt = $pdo->prepare("UPDATE $table SET is_deleted = 0, deleted_at = NULL, deleted_by = NULL WHERE id = ?");
            $stmt->execute([$targetId]);
            
            if ($type === 'user') {
                $nameStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
                $nameStmt->execute([$targetId]);
                $itemName = $nameStmt->fetchColumn();
            } else {
                $nameStmt = $pdo->prepare("SELECT title FROM materials WHERE id = ?");
                $nameStmt->execute([$targetId]);
                $itemName = $nameStmt->fetchColumn();
            }
            
            logAudit($pdo, $adminId, 'RESTORE', "Restored $type from trash: $itemName (ID: $targetId)");
            
            // Notify the user if restored
            if ($type === 'user') {
                $notifStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, 'system', ?)");
                $notifStmt->execute([
                    $targetId,
                    "Account Restored",
                    "Your account has been restored by an administrator. You can now log in again.",
                    "auth/login.php"
                ]);
            }
            
            $msg = urlencode(ucfirst($type) . " restored successfully.");
            header("Location: ../admin/admin-deleted-logs.php?success=$msg");
            break;
            
        case 'permanent_delete':
            if ($type === 'user') {
                $nameStmt = $pdo->prepare("SELECT full_name FROM users WHERE id = ?");
                $nameStmt->execute([$targetId]);
                $itemName = $nameStmt->fetchColumn();
                
                // Delete user permanently (cascades will handle related data)
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND is_deleted = 1");
                $stmt->execute([$targetId]);
            } else {
                $nameStmt = $pdo->prepare("SELECT title, file_path FROM materials WHERE id = ?");
                $nameStmt->execute([$targetId]);
                $material = $nameStmt->fetch();
                $itemName = $material['title'] ?? 'Unknown';
                
                // Delete files
                if (!empty($material['file_path'])) {
                    $filePath = dirname(__DIR__) . '/' . $material['file_path'];
                    if (file_exists($filePath)) unlink($filePath);
                }
                
                // Delete additional files
                $filesStmt = $pdo->prepare("SELECT file_path FROM material_files WHERE material_id = ?");
                $filesStmt->execute([$targetId]);
                while ($file = $filesStmt->fetch()) {
                    $filePath = dirname(__DIR__) . '/' . $file['file_path'];
                    if (file_exists($filePath)) unlink($filePath);
                }
                
                $stmt = $pdo->prepare("DELETE FROM materials WHERE id = ? AND is_deleted = 1");
                $stmt->execute([$targetId]);
            }
            
            logAudit($pdo, $adminId, 'PERMANENT_DELETE', "Permanently deleted $type: $itemName (ID: $targetId)");
            
            $msg = urlencode(ucfirst($type) . " permanently deleted.");
            header("Location: ../admin/admin-deleted-logs.php?success=$msg");
            break;
            
        default:
            header("Location: ../admin/admin-deleted-logs.php?error=invalid_action");
            break;
    }
    exit();
} catch (PDOException $e) {
    $error = urlencode("Database error: " . $e->getMessage());
    header("Location: ../admin/admin-deleted-logs.php?error=$error");
    exit();
}
?>
