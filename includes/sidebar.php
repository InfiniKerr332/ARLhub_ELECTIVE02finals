<?php
/**
 * WMSU ARL Hub: Role-Aware Sidebar v5
 * Redesigned with better contrast, refined styling, and modal-based logout
 * Navigation links adapt based on user role
 */
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/paths.php';
}

$current_role  = $_SESSION['user_role'] ?? 'student';
$current_page  = basename($_SERVER['PHP_SELF']);

// Role-based URL mapping
$dashboardUrl = BASE_URL . $current_role . '/' . $current_role . '-dashboard.php';
$uploadsUrl   = match($current_role) {
    'faculty' => BASE_URL . 'faculty/faculty-uploads.php',
    default   => BASE_URL . 'student/my-uploads.php',
};
$profileUrl = BASE_URL . 'student/profile.php';
$historyUrl = BASE_URL . 'student/download-history.php';
$notifUrl   = match($current_role) {
    'faculty' => BASE_URL . 'faculty/faculty-notifications.php',
    default   => BASE_URL . 'core/notifications.php',
};
?>

<style>
    .institutional-sidebar {
        width: var(--sidebar-width, 240px);
        background: linear-gradient(180deg, #1A1A2E 0%, #151524 100%);
        border-right: 1px solid rgba(255, 255, 255, 0.04);
        height: 100vh;
        position: fixed;
        left: 0;
        top: 0;
        display: flex;
        flex-direction: column;
        z-index: 1000;
        transition: transform 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        overflow-y: auto;
        overflow-x: hidden;
    }

    /* Custom scrollbar */
    .institutional-sidebar::-webkit-scrollbar { width: 4px; }
    .institutional-sidebar::-webkit-scrollbar-track { background: transparent; }
    .institutional-sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }

    .sidebar-header {
        padding: 24px 20px 20px;
        border-bottom: 1px solid rgba(255, 255, 255, 0.06);
        margin-bottom: 8px;
    }

    .sidebar-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
    }

    .sidebar-brand-icon {
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }

    .sidebar-brand-text {
        color: white;
        font-size: 15px;
        font-weight: 800;
        letter-spacing: -0.02em;
    }

    .sidebar-institution {
        margin-top: 12px;
        padding: 8px 12px;
        background: rgba(184, 28, 46, 0.08);
        border: 1px solid rgba(184, 28, 46, 0.12);
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .sidebar-institution-dot {
        width: 6px;
        height: 6px;
        background: #B81C2E;
        border-radius: 50%;
        flex-shrink: 0;
    }

    .sidebar-institution-text {
        font-size: 11px;
        font-weight: 700;
        color: rgba(255, 255, 255, 0.7);
        letter-spacing: 0.02em;
    }

    .sidebar-section {
        padding: 0 12px;
        margin-bottom: 4px;
    }

    .sidebar-label {
        font-size: 10px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.14em;
        color: rgba(255, 255, 255, 0.25);
        margin-bottom: 6px;
        padding: 8px 12px 4px;
        display: block;
    }

    .sidebar-link {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 12px;
        color: rgba(255, 255, 255, 0.5);
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        border-radius: 8px;
        margin-bottom: 2px;
        position: relative;
    }

    .sidebar-link:hover {
        background: rgba(255, 255, 255, 0.08);
        color: #FFFFFF;
    }

    .sidebar-link.active {
        background: #B81C2E;
        color: #FFFFFF;
        box-shadow: 0 4px 12px rgba(184, 28, 46, 0.3);
    }

    .sidebar-link.active .material-symbols-outlined {
        color: #FFFFFF;
    }

    .sidebar-link .material-symbols-outlined {
        font-size: 20px;
        color: rgba(255, 255, 255, 0.4);
        transition: color 0.2s ease;
        flex-shrink: 0;
    }

    .sidebar-link:hover .material-symbols-outlined {
        color: rgba(255, 255, 255, 0.9);
    }

    .sidebar-badge {
        margin-left: auto;
        font-size: 10px;
        font-weight: 800;
        padding: 1px 6px;
        border-radius: 6px;
        background: rgba(184, 28, 46, 0.2);
        color: #F87171;
        line-height: 1.6;
    }

    .sidebar-footer {
        margin-top: auto;
        padding: 16px 12px 20px;
        border-top: 1px solid rgba(255, 255, 255, 0.06);
    }

    .sidebar-logout {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 9px 12px;
        color: rgba(255, 100, 100, 0.7);
        font-size: 13px;
        font-weight: 600;
        transition: all 0.2s ease;
        text-decoration: none;
        border-radius: 8px;
        cursor: pointer;
        border: none;
        background: none;
        width: 100%;
        text-align: left;
    }

    .sidebar-logout:hover {
        background: rgba(220, 38, 38, 0.1);
        color: #F87171;
    }

    .sidebar-logout .material-symbols-outlined {
        font-size: 20px;
    }
</style>

<aside class="institutional-sidebar">
    
    <!-- Header / Branding -->
    <div class="sidebar-header">
        <a href="<?php echo BASE_URL; ?>" class="sidebar-brand">
            <div class="sidebar-brand-icon">
                <img src="<?php echo BASE_URL; ?>images/arl-logo.svg" alt="WMSU ARL Hub" style="width:36px;height:36px;">
            </div>
            <span class="sidebar-brand-text">WMSU ARL Hub</span>
        </a>
        <div class="sidebar-institution">
            <div class="sidebar-institution-dot"></div>
            <span class="sidebar-institution-text">WMSU Zamboanga City</span>
        </div>
    </div>

    <!-- ── Main Menu ── -->
    <div class="sidebar-section" style="margin-top: 8px;">
        <span class="sidebar-label">Main Menu</span>
        <div class="sidebar-links">
            <a href="<?php echo $dashboardUrl; ?>" 
               class="sidebar-link <?php echo str_contains($current_page, 'dashboard') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">dashboard</span> Dashboard
            </a>
            
            <a href="<?php echo BASE_URL; ?>core/browse.php" 
               class="sidebar-link <?php echo $current_page == 'browse.php' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">library_books</span> Browse Materials
            </a>
            
            <?php if ($current_role === 'student' || $current_role === 'faculty'): ?>
                <a href="<?php echo $uploadsUrl; ?>" 
                   class="sidebar-link <?php echo in_array($current_page, ['my-uploads.php','faculty-uploads.php','upload.php']) ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">cloud_upload</span> My Uploads
                </a>
            <?php endif; ?>
            
            <?php if ($current_role === 'student'): ?>
                <a href="<?php echo $historyUrl; ?>" 
                   class="sidebar-link <?php echo $current_page == 'download-history.php' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">history</span> Download History
                </a>
            <?php endif; ?>
            
            <?php if ($current_role === 'student' || $current_role === 'faculty'): ?>
                <a href="<?php echo BASE_URL; ?>core/reports.php" 
                   class="sidebar-link <?php echo $current_page == 'reports.php' ? 'active' : ''; ?>">
                    <span class="material-symbols-outlined">summarize</span> Reports
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($current_role === 'admin'): ?>
    <!-- ── Administration ── -->
    <div class="sidebar-section">
        <span class="sidebar-label">Administration</span>
        <div class="sidebar-links">
            <a href="<?php echo BASE_URL; ?>admin/admin-users.php" 
               class="sidebar-link <?php echo str_contains($current_page, 'user') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">group</span> User Management
            </a>
            <a href="<?php echo BASE_URL; ?>admin/admin-moderation.php" 
               class="sidebar-link <?php echo str_contains($current_page, 'moderation') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">shield</span> Content Moderation
            </a>
            <a href="<?php echo BASE_URL; ?>admin/admin-deleted-logs.php" 
               class="sidebar-link <?php echo str_contains($current_page, 'deleted') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">restore_from_trash</span> Deleted Logs
            </a>
            <a href="<?php echo BASE_URL; ?>admin/admin-analytics.php" 
               class="sidebar-link <?php echo str_contains($current_page, 'analytic') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">analytics</span> System Analytics
            </a>
            <a href="<?php echo BASE_URL; ?>admin/admin-audit.php" 
               class="sidebar-link <?php echo str_contains($current_page, 'audit') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">receipt_long</span> System Logs
            </a>
            <a href="<?php echo BASE_URL; ?>admin/admin-reports.php" 
               class="sidebar-link <?php echo str_contains($current_page, 'report') ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">summarize</span> Reports
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- ── Account ── -->
    <div class="sidebar-section">
        <span class="sidebar-label">Account</span>
        <div class="sidebar-links">
            <a href="<?php echo $profileUrl; ?>" class="sidebar-link <?php echo $current_page == 'profile.php' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">person</span> My Profile
            </a>
            <?php
            $helpHref = ($_SESSION['user_role'] === 'admin') ? BASE_URL . 'admin/admin-help.php' : BASE_URL . 'core/help.php';
            $helpActive = ($current_page == 'admin-help.php' || $current_page == 'help.php') ? 'active' : '';
            ?>
            <a href="<?php echo $helpHref; ?>" class="sidebar-link <?php echo $helpActive; ?>">
                <span class="material-symbols-outlined">help</span> Help Center
            </a>
        </div>
    </div>

    <!-- ── Logout ── -->
    <div class="sidebar-footer">
        <a href="<?php echo BASE_URL; ?>auth/logout.php"
           class="sidebar-logout"
           data-confirm="logout"
           data-confirm-title="Sign Out"
           data-confirm-message="Are you sure you want to sign out of your account? You'll need to log in again to access your resources.">
            <span class="material-symbols-outlined">logout</span> Sign Out
        </a>
    </div>

</aside>

<!-- Load Global Modal System -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>css/style.css">
<script src="<?php echo BASE_URL; ?>js/modal.js?v=<?php echo time(); ?>"></script>
