<?php
/**
 * WMSU ARL Hub: Dashboard Top Navbar v5 — Light Theme
 * Redesigned for better contrast against the dark sidebar
 * Working search form, notification link, profile dropdown
 */
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/paths.php';
}

$current_role  = $_SESSION['user_role'] ?? 'student';
$user_name     = $_SESSION['full_name'] ?? $_SESSION['user_name'] ?? 'Scholar';
$notifUrl = match($current_role) {
    'faculty' => BASE_URL . 'faculty/faculty-notifications.php',
    default   => BASE_URL . 'core/notifications.php',
};
?>

<style>
    .dashboard-top-nav {
        height: var(--header-height, 64px);
        width: calc(100% - var(--sidebar-width, 240px));
        background: #FFFFFF;
        border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        position: fixed;
        right: 0;
        top: 0;
        z-index: 800;
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 32px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }

    .nav-breadcrumb {
        display: flex;
        align-items: center;
        gap: 6px;
        font-size: 13px;
        font-weight: 600;
        color: #848494;
    }

    .nav-breadcrumb a {
        color: #848494;
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .nav-breadcrumb a:hover {
        color: #B81C2E;
    }

    .nav-breadcrumb .current {
        color: #1A1A28;
        font-weight: 700;
    }

    .search-interface {
        flex: 1;
        max-width: 420px;
        position: relative;
        transition: transform 0.3s ease;
    }

    .search-interface:focus-within {
        transform: translateX(4px);
    }

    .search-interface input {
        width: 100%;
        height: 40px;
        background: #F4F4F6;
        border: 1.5px solid transparent;
        border-radius: 10px;
        padding: 0 16px 0 40px;
        font-size: 13px;
        font-weight: 500;
        color: #1A1A28;
        outline: none;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        font-family: 'Inter', sans-serif;
    }
    
    .search-interface input::placeholder {
        color: #9CA3AF;
    }

    .search-icon {
        position: absolute;
        left: 12px;
        top: 50%;
        transform: translateY(-50%);
        font-size: 18px;
        color: #9CA3AF;
        pointer-events: none;
        transition: color 0.3s ease;
    }

    .search-interface input:focus {
        border-color: #B81C2E;
        background: white;
        box-shadow: 0 0 0 3px rgba(184, 28, 46, 0.08);
    }

    .search-interface input:focus + .search-icon {
        color: #B81C2E;
    }

    .user-profile-box {
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .nav-icon-btn {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: transparent;
        border: 1.5px solid transparent;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #4A4A5A;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        text-decoration: none;
    }

    .nav-icon-btn:hover {
        background: #F4F4F6;
        color: #1A1A28;
        border-color: rgba(0, 0, 0, 0.06);
    }

    .nav-icon-btn .material-symbols-outlined {
        font-size: 20px;
    }

    .notification-dot {
        position: absolute;
        top: 7px;
        right: 7px;
        width: 8px;
        height: 8px;
        background: #B81C2E;
        border-radius: 50%;
        border: 2px solid white;
        animation: notifPulse 2s ease infinite;
    }

    @keyframes notifPulse {
        0%, 100% { box-shadow: 0 0 0 0 rgba(184, 28, 46, 0.3); }
        50% { box-shadow: 0 0 0 4px rgba(184, 28, 46, 0); }
    }

    .nav-divider {
        width: 1px;
        height: 28px;
        background: rgba(0, 0, 0, 0.08);
        margin: 0 8px;
    }

    .profile-pill {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 4px 12px 4px 4px;
        background: transparent;
        border: 1.5px solid transparent;
        border-radius: 12px;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        text-decoration: none;
    }

    .profile-pill:hover {
        background: #F4F4F6;
        border-color: rgba(0, 0, 0, 0.06);
    }

    .profile-avatar {
        width: 32px;
        height: 32px;
        background: linear-gradient(135deg, #B81C2E, #8C1222);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 12px;
        font-weight: 800;
        flex-shrink: 0;
    }

    .user-info-text {
        display: flex;
        flex-direction: column;
        line-height: 1.2;
    }

    .user-info-text .name {
        font-size: 13px;
        font-weight: 700;
        color: #1A1A28;
        letter-spacing: -0.01em;
    }

    .user-info-text .role {
        font-size: 10px;
        font-weight: 700;
        color: #B81C2E;
        text-transform: uppercase;
        letter-spacing: 0.05em;
    }
</style>

<nav class="dashboard-top-nav">
    <form action="<?php echo BASE_URL; ?>core/browse.php" method="GET" class="search-interface">
        <input type="text" name="q" placeholder="Search materials, topics, authors..." value="<?php echo htmlspecialchars($_GET['q'] ?? ''); ?>">
        <span class="material-symbols-outlined search-icon">search</span>
    </form>

    <div class="user-profile-box">
        <a href="<?php echo BASE_URL; ?>core/upload.php" class="nav-icon-btn" title="Upload Material">
            <span class="material-symbols-outlined">add_circle</span>
        </a>
        <a href="<?php echo $notifUrl; ?>" class="nav-icon-btn" title="Notifications">
            <span class="material-symbols-outlined">notifications</span>
            <?php
            try {
                $unreadNavStmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
                $unreadNavStmt->execute([$_SESSION['user_id']]);
                if ($unreadNavStmt->fetchColumn() > 0):
            ?>
            <div class="notification-dot"></div>
            <?php endif; } catch (Exception $e) {} ?>
        </a>

        <div class="nav-divider"></div>

        <a href="<?php echo BASE_URL; ?>student/profile.php" class="profile-pill">
            <div class="profile-avatar">
                <?php echo strtoupper(substr($user_name, 0, 1)); ?>
            </div>
            <div class="user-info-text">
                <span class="name"><?php echo htmlspecialchars($user_name); ?></span>
                <span class="role"><?php echo ucfirst($current_role); ?></span>
            </div>
            <span class="material-symbols-outlined" style="font-size: 16px; color: #9CA3AF; margin-left: 2px;">expand_more</span>
        </a>
    </div>
</nav>
