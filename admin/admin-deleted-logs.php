<?php
/**
 * WMSU ARL Hub: Admin Deleted Logs — Trash Management
 * View, restore, or permanently delete soft-deleted users and materials
 */
require_once '../config/auth.php';
checkAuth('admin');

$search = trim($_GET['search'] ?? '');
$activeTab = $_GET['tab'] ?? 'users';

try {
    // Conditions
    $userConditions = ["u.is_deleted = 1"];
    $userParams = [];
    $materialConditions = ["m.is_deleted = 1"];
    $materialParams = [];

    if ($search !== '') {
        $userConditions[] = "(u.full_name LIKE ? OR u.email LIKE ?)";
        $userParams[] = "%$search%";
        $userParams[] = "%$search%";

        $materialConditions[] = "(m.title LIKE ? OR m.description LIKE ?)";
        $materialParams[] = "%$search%";
        $materialParams[] = "%$search%";
    }

    $userWhere = implode(' AND ', $userConditions);
    $materialWhere = implode(' AND ', $materialConditions);

    // Fetch deleted users
    $stmtUsers = $pdo->prepare("
        SELECT u.*, 
               d.full_name as deleted_by_name,
               (SELECT COUNT(*) FROM materials WHERE contributor_id = u.id) as material_count
        FROM users u
        LEFT JOIN users d ON u.deleted_by = d.id
        WHERE $userWhere
        ORDER BY u.deleted_at DESC
    ");
    $stmtUsers->execute($userParams);
    $deletedUsers = $stmtUsers->fetchAll();

    // Fetch deleted materials
    $stmtMaterials = $pdo->prepare("
        SELECT m.*, 
               u.full_name as contributor_name,
               d.full_name as deleted_by_name
        FROM materials m
        LEFT JOIN users u ON m.contributor_id = u.id
        LEFT JOIN users d ON m.deleted_by = d.id
        WHERE $materialWhere
        ORDER BY m.deleted_at DESC
    ");
    $stmtMaterials->execute($materialParams);
    $deletedMaterials = $stmtMaterials->fetchAll();

} catch (PDOException $e) {
    $deletedUsers = [];
    $deletedMaterials = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Deleted Logs - WMSU ARL Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#B81C2E',
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F4F6; }
        h1,h2,h3 { font-family: 'Plus Jakarta Sans', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0,'wght' 400,'GRAD' 0,'opsz' 24; vertical-align: middle; }
    </style>
</head>
<body class="text-[#1A1A2E]">
<?php require_once '../includes/dashboard-nav.php'; ?>
<div class="flex min-h-[calc(100vh-64px)]">
    <?php require_once '../includes/sidebar.php'; ?>
    <main class="ml-[240px] flex-1 bg-[#F4F4F6] flex flex-col pt-16">
        <div class="p-8 flex-1">

            <!-- Feedback Messages -->
            <?php if (isset($_GET['success'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-green-50 text-green-700 border border-green-100 flex items-center gap-3">
                    <span class="material-symbols-outlined" style="font-variation-settings: 'FILL' 1;">check_circle</span>
                    <span class="text-sm font-bold"><?php echo htmlspecialchars(urldecode($_GET['success'])); ?></span>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 text-red-700 border border-red-100 flex items-center gap-3">
                    <span class="material-symbols-outlined">error</span>
                    <span class="text-sm font-bold"><?php echo htmlspecialchars(urldecode($_GET['error'])); ?></span>
                </div>
            <?php endif; ?>

            <!-- Page Header -->
            <div class="flex justify-between items-start mb-8">
                <div>
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-10 h-10 bg-amber-50 border border-amber-100 rounded-xl flex items-center justify-center">
                            <span class="material-symbols-outlined text-amber-600 text-[22px]">restore_from_trash</span>
                        </div>
                        <h1 class="text-[28px] font-bold text-[#1A1A2E]">Deleted Logs</h1>
                    </div>
                    <p class="text-[#4A4A5A] mt-1">Manage soft-deleted users and materials. Restore or permanently remove records.</p>
                </div>
                <div class="flex gap-3">
                    <div class="bg-amber-50 border border-amber-100 rounded-xl px-5 py-3 text-center">
                        <div class="text-xl font-bold text-amber-600"><?php echo count($deletedUsers); ?></div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-amber-500">Users</div>
                    </div>
                    <div class="bg-rose-50 border border-rose-100 rounded-xl px-5 py-3 text-center">
                        <div class="text-xl font-bold text-rose-600"><?php echo count($deletedMaterials); ?></div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-rose-500">Materials</div>
                    </div>
                </div>
            </div>

            <!-- Search Bar -->
            <form method="GET" class="flex gap-3 mb-6">
                <input type="hidden" name="tab" value="<?php echo htmlspecialchars($activeTab); ?>">
                <div class="relative flex-1 max-w-xs">
                    <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[#9CA3AF] text-[17px]">search</span>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                           placeholder="Search users or materials..."
                           class="w-full pl-9 pr-4 h-10 bg-white border border-[#E2E2E4] rounded-lg text-sm focus:outline-none focus:ring-1 focus:ring-[#B81C2E] focus:border-[#B81C2E]">
                </div>
                <button type="submit" class="h-10 px-4 bg-[#1A1A2E] text-white text-sm font-semibold rounded-lg hover:bg-black transition-colors">Search</button>
                <a href="?tab=<?php echo htmlspecialchars($activeTab); ?>" class="h-10 px-4 flex items-center gap-1 bg-white text-[#4A4A5A] text-sm font-medium rounded-lg border border-[#E2E2E4] hover:border-[#B81C2E] transition-colors">
                    <span class="material-symbols-outlined text-[15px]">restart_alt</span> Reset
                </a>
            </form>

            <!-- Tabs -->
            <div class="flex gap-2 mb-6">
                <a href="?tab=users"
                   class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors <?php echo $activeTab === 'users' ? 'bg-[#1A1A2E] text-white shadow-sm' : 'bg-white text-[#4A4A5A] border border-[#E2E2E4] hover:border-[#1A1A2E]'; ?>">
                    <span class="material-symbols-outlined text-[16px]">people</span>
                    Deleted Users
                    <span class="text-[10px] px-2 py-0.5 rounded-full <?php echo $activeTab === 'users' ? 'bg-white/15 text-white' : 'bg-[#F4F4F6] text-[#4A4A5A]'; ?>"><?php echo count($deletedUsers); ?></span>
                </a>
                <a href="?tab=materials"
                   class="flex items-center gap-2 px-5 py-2.5 rounded-xl text-sm font-semibold transition-colors <?php echo $activeTab === 'materials' ? 'bg-[#1A1A2E] text-white shadow-sm' : 'bg-white text-[#4A4A5A] border border-[#E2E2E4] hover:border-[#1A1A2E]'; ?>">
                    <span class="material-symbols-outlined text-[16px]">description</span>
                    Deleted Materials
                    <span class="text-[10px] px-2 py-0.5 rounded-full <?php echo $activeTab === 'materials' ? 'bg-white/15 text-white' : 'bg-[#F4F4F6] text-[#4A4A5A]'; ?>"><?php echo count($deletedMaterials); ?></span>
                </a>
            </div>

            <!-- Users Tab -->
            <?php if ($activeTab === 'users'): ?>
            <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden">
                <?php if (empty($deletedUsers)): ?>
                <div class="py-20 text-center">
                    <div class="w-16 h-16 bg-green-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <span class="material-symbols-outlined text-green-300 text-[32px]">check_circle</span>
                    </div>
                    <h3 class="text-lg font-bold text-[#1A1A2E] mb-2">No Deleted Users</h3>
                    <p class="text-[#4A4A5A] text-sm">All user accounts are currently active.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#F4F4F6] bg-[#F9F9FB]">
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">User</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Role</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Materials</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Deleted By</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Deleted At</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F6]">
                            <?php foreach ($deletedUsers as $u):
                                $avatarColors = ['admin' => 'bg-[#B81C2E]', 'faculty' => 'bg-emerald-600', 'student' => 'bg-indigo-500'];
                                $rolePills = ['admin' => 'bg-[#F9E8EA] text-[#B81C2E]', 'faculty' => 'bg-emerald-50 text-emerald-700', 'student' => 'bg-indigo-50 text-indigo-700'];
                                $roleColor = $avatarColors[$u['role']] ?? 'bg-gray-400';
                                $pillColor = $rolePills[$u['role']] ?? 'bg-gray-100 text-gray-600';
                            ?>
                            <tr class="hover:bg-[#FFFBF0] transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 <?php echo $roleColor; ?> rounded-xl flex items-center justify-center text-white font-bold text-sm flex-shrink-0 opacity-50">
                                            <?php echo strtoupper(substr($u['full_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-[#1A1A2E] line-through opacity-70"><?php echo htmlspecialchars($u['full_name']); ?></div>
                                            <div class="text-xs text-[#9CA3AF]"><?php echo htmlspecialchars($u['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="<?php echo $pillColor; ?> text-[10px] font-bold px-2.5 py-1 rounded-full uppercase opacity-60"><?php echo ucfirst($u['role']); ?></span>
                                </td>
                                <td class="px-6 py-4 font-semibold text-[#4A4A5A]"><?php echo $u['material_count']; ?></td>
                                <td class="px-6 py-4 text-xs text-[#4A4A5A]"><?php echo htmlspecialchars($u['deleted_by_name'] ?? 'System'); ?></td>
                                <td class="px-6 py-4 text-xs text-[#9CA3AF]"><?php echo $u['deleted_at'] ? date('M d, Y g:ia', strtotime($u['deleted_at'])) : '—'; ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <form method="POST" action="<?php echo BASE_URL; ?>actions/soft-delete-handler.php" class="inline">
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="type" value="user">
                                            <input type="hidden" name="target_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" data-confirm="restore"
                                                    data-confirm-title="Restore User"
                                                    data-confirm-message="Are you sure you want to restore <?php echo htmlspecialchars($u['full_name']); ?>? They will be able to access their account again."
                                                    class="flex items-center gap-1 bg-green-50 text-green-700 text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-green-100 transition-colors border border-green-100">
                                                <span class="material-symbols-outlined text-[13px]">restore</span> Restore
                                            </button>
                                        </form>
                                        <form method="POST" action="<?php echo BASE_URL; ?>actions/soft-delete-handler.php" class="inline">
                                            <input type="hidden" name="action" value="permanent_delete">
                                            <input type="hidden" name="type" value="user">
                                            <input type="hidden" name="target_id" value="<?php echo $u['id']; ?>">
                                            <button type="submit" data-confirm="permanentDelete"
                                                    data-confirm-title="Permanently Delete User"
                                                    data-confirm-message="This will permanently remove <?php echo htmlspecialchars($u['full_name']); ?> and ALL their data. This action CANNOT be undone."
                                                    class="flex items-center gap-1 bg-red-50 text-red-700 text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-red-100 transition-colors border border-red-100">
                                                <span class="material-symbols-outlined text-[13px]">delete_forever</span> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Materials Tab -->
            <?php if ($activeTab === 'materials'): ?>
            <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden">
                <?php if (empty($deletedMaterials)): ?>
                <div class="py-20 text-center">
                    <div class="w-16 h-16 bg-green-50 rounded-2xl flex items-center justify-center mx-auto mb-4">
                        <span class="material-symbols-outlined text-green-300 text-[32px]">check_circle</span>
                    </div>
                    <h3 class="text-lg font-bold text-[#1A1A2E] mb-2">No Deleted Materials</h3>
                    <p class="text-[#4A4A5A] text-sm">All materials are currently active in the library.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#F4F4F6] bg-[#F9F9FB]">
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Material</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Category</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Contributor</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Deleted By</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Deleted At</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F6]">
                            <?php foreach ($deletedMaterials as $m):
                                $ext = strtoupper(pathinfo($m['file_path'] ?? '', PATHINFO_EXTENSION)) ?: 'DOC';
                            ?>
                            <tr class="hover:bg-[#FFFBF0] transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="w-9 h-9 bg-[#F4F4F6] rounded-xl flex items-center justify-center text-[#9CA3AF] flex-shrink-0">
                                            <span class="material-symbols-outlined text-[18px]">description</span>
                                        </div>
                                        <div>
                                            <div class="font-semibold text-[#1A1A2E] line-through opacity-70"><?php echo htmlspecialchars($m['title']); ?></div>
                                            <div class="text-[10px] text-[#9CA3AF] font-medium"><?php echo $ext; ?> · <?php echo number_format($m['downloads_count'] ?? 0); ?> downloads</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-[#EEF2FF] text-[#4338CA] text-[10px] font-bold px-2.5 py-1 rounded-full uppercase opacity-60">
                                        <?php echo htmlspecialchars($m['category']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs font-medium text-[#4A4A5A]"><?php echo htmlspecialchars($m['contributor_name'] ?? 'Unknown'); ?></td>
                                <td class="px-6 py-4 text-xs text-[#4A4A5A]"><?php echo htmlspecialchars($m['deleted_by_name'] ?? 'System'); ?></td>
                                <td class="px-6 py-4 text-xs text-[#9CA3AF]"><?php echo $m['deleted_at'] ? date('M d, Y g:ia', strtotime($m['deleted_at'])) : '—'; ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <form method="POST" action="<?php echo BASE_URL; ?>actions/soft-delete-handler.php" class="inline">
                                            <input type="hidden" name="action" value="restore">
                                            <input type="hidden" name="type" value="material">
                                            <input type="hidden" name="target_id" value="<?php echo $m['id']; ?>">
                                            <button type="submit" data-confirm="restore"
                                                    data-confirm-title="Restore Material"
                                                    data-confirm-message="Are you sure you want to restore '<?php echo htmlspecialchars($m['title']); ?>'? It will be made active in the library again."
                                                    class="flex items-center gap-1 bg-green-50 text-green-700 text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-green-100 transition-colors border border-green-100">
                                                <span class="material-symbols-outlined text-[13px]">restore</span> Restore
                                            </button>
                                        </form>
                                        <form method="POST" action="<?php echo BASE_URL; ?>actions/soft-delete-handler.php" class="inline">
                                            <input type="hidden" name="action" value="permanent_delete">
                                            <input type="hidden" name="type" value="material">
                                            <input type="hidden" name="target_id" value="<?php echo $m['id']; ?>">
                                            <button type="submit" data-confirm="permanentDelete"
                                                    data-confirm-title="Permanently Delete Material"
                                                    data-confirm-message="This will permanently remove '<?php echo htmlspecialchars($m['title']); ?>' and all its files. This action CANNOT be undone."
                                                    class="flex items-center gap-1 bg-red-50 text-red-700 text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-red-100 transition-colors border border-red-100">
                                                <span class="material-symbols-outlined text-[13px]">delete_forever</span> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <!-- Info Banner -->
            <div class="mt-6 flex items-start gap-3 p-4 bg-[#F0F4FF] border border-blue-100 rounded-xl">
                <span class="material-symbols-outlined text-blue-500 text-[20px] flex-shrink-0 mt-0.5">info</span>
                <p class="text-xs text-blue-700 leading-relaxed">
                    <strong>How it works:</strong> When you delete a user or material, it is moved to this trash. 
                    Deleted users cannot log in until restored. You can <strong>Restore</strong> items to reactivate them, 
                    or <strong>Delete</strong> them to permanently remove all data. Permanent deletions cannot be undone.
                </p>
            </div>

        </div>
        <?php require_once '../includes/dashboard-footer.php'; ?>
    </main>
</div>
</body>
</html>
