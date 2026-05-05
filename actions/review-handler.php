<?php
/**
 * WMSU ARL Hub: Review Submission Handler
 * Supports: create, update (upsert), edit, and delete actions.
 */
require_once '../config/auth.php';
checkAuth();

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_SESSION['user_id'])) {
    $action = $_POST['action'] ?? 'submit';
    $materialId = (int)($_POST['material_id'] ?? 0);
    $userId = $_SESSION['user_id'];

    if ($materialId > 0) {
        try {
            // ── DELETE ──
            if ($action === 'delete') {
                $reviewId = (int)($_POST['review_id'] ?? 0);
                if ($reviewId > 0) {
                    // Only allow deleting own review
                    $stmt = $pdo->prepare("DELETE FROM reviews WHERE id = ? AND user_id = ?");
                    $stmt->execute([$reviewId, $userId]);
                    logAudit($pdo, $userId, "REVIEW_DELETE", "Deleted review ID: $reviewId for material ID: $materialId");
                    header("Location: ../core/material-details.php?id=" . $materialId . "&success=review_deleted");
                    exit();
                }
            }

            // ── EDIT (from modal) ──
            if ($action === 'edit') {
                $reviewId = (int)($_POST['review_id'] ?? 0);
                $rating = (int)($_POST['rating'] ?? 5);
                $comment = trim($_POST['comment'] ?? '');
                if ($reviewId > 0 && !empty($comment)) {
                    // Only allow editing own review
                    $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ? AND user_id = ?");
                    $stmt->execute([$rating, $comment, $reviewId, $userId]);
                    logAudit($pdo, $userId, "REVIEW_UPDATE", "Edited review ID: $reviewId for material ID: $materialId");
                    header("Location: ../core/material-details.php?id=" . $materialId . "&success=review_updated");
                    exit();
                }
            }

            // ── SUBMIT / UPSERT (from inline form) ──
            $rating = (int)($_POST['rating'] ?? 5);
            $comment = trim($_POST['comment'] ?? '');

            // Check if a review already exists from this user for this material
            $checkStmt = $pdo->prepare("SELECT id FROM reviews WHERE material_id = ? AND user_id = ?");
            $checkStmt->execute([$materialId, $userId]);
            $existingReview = $checkStmt->fetch();

            if ($existingReview) {
                // Update existing review
                $stmt = $pdo->prepare("UPDATE reviews SET rating = ?, comment = ? WHERE id = ?");
                $stmt->execute([$rating, $comment, $existingReview['id']]);

                // Log Audit
                logAudit($pdo, $userId, "REVIEW_UPDATE", "Updated a review for material ID: " . $materialId);

                header("Location: ../core/material-details.php?id=" . $materialId . "&success=review_updated");
                exit();
            } else {
                // Insert new review
                $stmt = $pdo->prepare("INSERT INTO reviews (material_id, user_id, rating, comment) VALUES (?, ?, ?, ?)");
                $stmt->execute([$materialId, $userId, $rating, $comment]);

                // Get material info for notification
                $infoStmt = $pdo->prepare("SELECT contributor_id, title FROM materials WHERE id = ?");
                $infoStmt->execute([$materialId]);
                $material = $infoStmt->fetch();

                if ($material && $material['contributor_id'] != $userId) {
                    $notifStmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type, link) VALUES (?, ?, ?, 'new_review', ?)");
                    $notifStmt->execute([
                        $material['contributor_id'],
                        "New Review Received",
                        "Someone shared their professional insight on '{$material['title']}'.",
                        "core/material-details.php?id=$materialId"
                    ]);
                }

                // Log Audit
                logAudit($pdo, $userId, "REVIEW", "Added a review for material ID: " . $materialId);

                header("Location: ../core/material-details.php?id=" . $materialId . "&success=review_added");
                exit();
            }
        } catch (PDOException $e) {
            header("Location: ../core/material-details.php?id=" . $materialId . "&error=review_failed");
            exit();
        }
    }
}

header("Location: ../core/browse.php");
exit();
?>
