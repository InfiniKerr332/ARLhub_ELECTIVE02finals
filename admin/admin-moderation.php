<?php
/**
 * WMSU ARL Hub: Admin Content Moderation — Tabbed: Pending + Flagged Reports
 */
require_once '../config/auth.php';
checkAuth('admin');

try {
    // Pending materials
    $pending  = $pdo->query("SELECT m.*, u.full_name, u.role as contributor_role FROM materials m LEFT JOIN users u ON m.contributor_id = u.id WHERE m.status = 'pending' ORDER BY m.created_at ASC")->fetchAll();
    $approved = $pdo->query("SELECT COUNT(*) FROM materials WHERE status='approved'")->fetchColumn();
    $rejected = $pdo->query("SELECT COUNT(*) FROM materials WHERE status='rejected'")->fetchColumn();

    // Flagged reports — group by material, get counts
    $flaggedSql = "SELECT m.id, m.title, m.category, m.status, m.created_at as material_date,
                          u.full_name as contributor_name,
                          COUNT(r.id) as report_count,
                          MAX(r.created_at) as latest_report,
                          GROUP_CONCAT(DISTINCT r.reason SEPARATOR '||') as reasons
                   FROM reports r
                   JOIN materials m ON r.material_id = m.id
                   LEFT JOIN users u ON m.contributor_id = u.id
                   WHERE m.is_deleted = 0
                   GROUP BY m.id
                   ORDER BY report_count DESC, latest_report DESC";
    $flaggedMaterials = $pdo->query($flaggedSql)->fetchAll();
    $totalReports = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();

    // Report reason breakdown
    $reasonBreakdown = $pdo->query("SELECT reason, COUNT(*) as cnt FROM reports GROUP BY reason ORDER BY cnt DESC")->fetchAll();
} catch (PDOException $e) { $pending=[]; $approved=0; $rejected=0; $flaggedMaterials=[]; $totalReports=0; $reasonBreakdown=[]; }

$activeTab = $_GET['tab'] ?? 'pending';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Content Moderation - WMSU ARL Hub</title>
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
            <?php if (isset($_GET['msg'])): ?>
                <div class="mb-6 p-4 rounded-xl <?php echo $_GET['msg'] === 'approved' ? 'bg-green-50 text-green-700 border border-green-100' : 'bg-amber-50 text-amber-700 border border-amber-100'; ?> flex items-center gap-3">
                    <span class="material-symbols-outlined"><?php echo $_GET['msg'] === 'approved' ? 'check_circle' : 'info'; ?></span>
                    <span class="text-sm font-bold">Successfully <?php echo htmlspecialchars($_GET['msg']); ?>.</span>
                </div>
            <?php endif; ?>

            <?php if (isset($_GET['error'])): ?>
                <div class="mb-6 p-4 rounded-xl bg-red-50 text-red-700 border border-red-100 flex items-center gap-3">
                    <span class="material-symbols-outlined">error</span>
                    <span class="text-sm font-bold">Error: <?php echo htmlspecialchars($_GET['error'] === 'notfound' ? 'Material not found.' : $_GET['error']); ?></span>
                </div>
            <?php endif; ?>
            
            <!-- Page Header -->
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h1 class="text-[28px] font-bold text-[#1A1A2E]">Content Moderation</h1>
                    <p class="text-[#4A4A5A] mt-1">Review submissions and manage flagged concerns from the WMSU community.</p>
                </div>
                <div class="flex gap-3">
                    <div class="bg-amber-50 border border-amber-100 rounded-xl px-5 py-3 text-center">
                        <div class="text-xl font-bold text-amber-600"><?php echo count($pending); ?></div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-amber-500">Pending</div>
                    </div>
                    <div class="bg-green-50 border border-green-100 rounded-xl px-5 py-3 text-center">
                        <div class="text-xl font-bold text-green-600"><?php echo $approved; ?></div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-green-500">Approved</div>
                    </div>
                    <div class="bg-red-50 border border-red-100 rounded-xl px-5 py-3 text-center">
                        <div class="text-xl font-bold text-red-600"><?php echo $totalReports; ?></div>
                        <div class="text-[10px] font-semibold uppercase tracking-wide text-red-500">Reports</div>
                    </div>
                </div>
            </div>

            <!-- ── Tab Navigation ── -->
            <div class="flex items-center gap-1 mb-6 border-b border-[#E2E2E4]">
                <a href="?tab=pending"
                   class="relative px-5 py-3 text-sm font-semibold transition-colors <?php echo $activeTab === 'pending' ? 'text-[#1A1A2E]' : 'text-[#9CA3AF] hover:text-[#4A4A5A]'; ?>">
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">pending_actions</span>
                        Pending Approval
                        <?php if (count($pending) > 0): ?>
                        <span class="bg-amber-100 text-amber-700 text-[10px] font-bold px-2 py-0.5 rounded-full"><?php echo count($pending); ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if ($activeTab === 'pending'): ?>
                    <div class="absolute bottom-0 left-0 right-0 h-[2px] bg-[#1A1A2E] rounded-t-full"></div>
                    <?php endif; ?>
                </a>
                <a href="?tab=flagged"
                   class="relative px-5 py-3 text-sm font-semibold transition-colors <?php echo $activeTab === 'flagged' ? 'text-[#1A1A2E]' : 'text-[#9CA3AF] hover:text-[#4A4A5A]'; ?>">
                    <span class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-[18px]">flag</span>
                        Flagged Reports
                        <?php if (count($flaggedMaterials) > 0): ?>
                        <span class="bg-red-100 text-red-700 text-[10px] font-bold px-2 py-0.5 rounded-full"><?php echo count($flaggedMaterials); ?></span>
                        <?php endif; ?>
                    </span>
                    <?php if ($activeTab === 'flagged'): ?>
                    <div class="absolute bottom-0 left-0 right-0 h-[2px] bg-[#1A1A2E] rounded-t-full"></div>
                    <?php endif; ?>
                </a>
            </div>


            <?php if ($activeTab === 'pending'): ?>
            <!-- ══════════════════════════════════════════════════ -->
            <!-- ══  TAB 1: PENDING APPROVAL                    ══ -->
            <!-- ══════════════════════════════════════════════════ -->
            <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden">
                <?php if (empty($pending)): ?>
                <div class="py-20 text-center">
                    <span class="material-symbols-outlined text-[56px] text-green-200 block mb-4">shield</span>
                    <h3 class="text-lg font-bold text-[#1A1A2E] mb-2">Queue is Clear!</h3>
                    <p class="text-[#4A4A5A] text-sm">All submitted materials have been processed.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#F4F4F6] bg-[#F9F9FB]">
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Resource Title</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Contributor</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Category</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Submitted</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F6]">
                            <?php foreach ($pending as $item): ?>
                            <tr class="hover:bg-[#F9F9FB] transition-colors">
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-[#1A1A2E] leading-snug"><?php echo htmlspecialchars($item['title']); ?></div>
                                    <div class="text-xs text-[#9CA3AF] mt-0.5"><?php echo strtoupper(pathinfo($item['file_path'], PATHINFO_EXTENSION)); ?> file</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 bg-[#F9E8EA] rounded-lg flex items-center justify-center text-[#B81C2E] font-bold text-xs flex-shrink-0">
                                            <?php echo strtoupper(substr($item['full_name'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <div class="font-medium text-[#1A1A2E] text-xs"><?php echo htmlspecialchars($item['full_name']); ?></div>
                                            <div class="text-[10px] text-[#9CA3AF] capitalize"><?php echo $item['contributor_role']; ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="bg-[#EEF2FF] text-[#4338CA] text-[10px] font-bold px-2.5 py-1 rounded-full uppercase">
                                        <?php echo htmlspecialchars($item['category']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs text-[#4A4A5A] font-medium">
                                    <?php echo date('M d, Y', strtotime($item['created_at'])); ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <a href="<?php echo BASE_URL; ?>core/material-details.php?id=<?php echo $item['id']; ?>"
                                           class="flex items-center gap-1 bg-[#F4F4F6] text-[#4A4A5A] text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-[#E9E9EF] transition-colors">
                                            <span class="material-symbols-outlined text-[13px]">visibility</span> View
                                        </a>
                                        <form action="<?php echo BASE_URL; ?>actions/moderate-handler.php" method="POST" class="inline">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                            <input type="hidden" name="action" value="approve">
                                            <button type="submit"
                                                    data-confirm="approve"
                                                    data-confirm-title="Approve Material"
                                                    data-confirm-message="Are you sure you want to approve '<?php echo htmlspecialchars($item['title']); ?>'? It will be published and visible to all users."
                                                    class="flex items-center gap-1 bg-green-50 text-green-700 text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-green-100 transition-colors border border-green-100">
                                                <span class="material-symbols-outlined text-[13px]">check_circle</span> Approve
                                            </button>
                                        </form>
                                        <form action="<?php echo BASE_URL; ?>actions/moderate-handler.php" method="POST" class="inline">
                                            <input type="hidden" name="id" value="<?php echo $item['id']; ?>">
                                            <input type="hidden" name="action" value="reject">
                                            <button type="submit"
                                                    data-confirm="reject"
                                                    data-confirm-title="Reject Material"
                                                    data-confirm-message="Are you sure you want to reject '<?php echo htmlspecialchars($item['title']); ?>'? The contributor will be notified."
                                                    class="flex items-center gap-1 bg-red-50 text-red-700 text-xs font-semibold px-3 py-1.5 rounded-lg hover:bg-red-100 transition-colors border border-red-100">
                                                <span class="material-symbols-outlined text-[13px]">cancel</span> Reject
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

            <?php else: ?>
            <!-- ══════════════════════════════════════════════════ -->
            <!-- ══  TAB 2: FLAGGED REPORTS                     ══ -->
            <!-- ══════════════════════════════════════════════════ -->

            <!-- Reason Breakdown Pills -->
            <?php if (!empty($reasonBreakdown)): ?>
            <div class="mb-6 bg-white rounded-xl border border-black/[0.06] p-5">
                <div class="flex items-center gap-3 mb-4">
                    <span class="material-symbols-outlined text-[#B81C2E] text-[20px]">bar_chart</span>
                    <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide">Report Reasons Overview</h3>
                </div>
                <div class="flex flex-wrap gap-2">
                    <?php 
                    $reasonColors = [
                        'Plagiarism' => 'bg-red-50 text-red-700 border-red-100',
                        'Inappropriate Content' => 'bg-orange-50 text-orange-700 border-orange-100',
                        'Copyright Violation' => 'bg-purple-50 text-purple-700 border-purple-100',
                        'Inaccurate Information' => 'bg-amber-50 text-amber-700 border-amber-100',
                        'Other' => 'bg-gray-100 text-gray-600 border-gray-200',
                    ];
                    foreach ($reasonBreakdown as $rb): 
                        $reasonKey = $rb['reason'];
                        // Match known reason categories
                        $colorClass = 'bg-gray-100 text-gray-600 border-gray-200';
                        foreach ($reasonColors as $key => $cls) {
                            if (stripos($reasonKey, $key) !== false) {
                                $colorClass = $cls;
                                break;
                            }
                        }
                    ?>
                    <span class="inline-flex items-center gap-1.5 text-xs font-bold px-3 py-1.5 rounded-full border <?php echo $colorClass; ?>">
                        <span class="material-symbols-outlined text-[12px]">flag</span>
                        <?php echo htmlspecialchars($reasonKey); ?>
                        <span class="bg-white/60 px-1.5 py-0.5 rounded-full text-[10px]"><?php echo $rb['cnt']; ?></span>
                    </span>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Flagged Materials Table -->
            <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden">
                <?php if (empty($flaggedMaterials)): ?>
                <div class="py-20 text-center">
                    <span class="material-symbols-outlined text-[56px] text-green-200 block mb-4">verified_user</span>
                    <h3 class="text-lg font-bold text-[#1A1A2E] mb-2">No Flagged Reports</h3>
                    <p class="text-[#4A4A5A] text-sm">No materials have been reported by the community. Everything looks good!</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-[#F4F4F6] bg-[#F9F9FB]">
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Material</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Contributor</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Reports</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Reasons</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Status</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Last Report</th>
                                <th class="text-left px-6 py-4 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F6]">
                            <?php foreach ($flaggedMaterials as $fm): ?>
                            <?php
                                $statusPill = [
                                    'approved' => 'bg-emerald-50 text-emerald-700',
                                    'pending' => 'bg-amber-50 text-amber-700',
                                    'rejected' => 'bg-red-50 text-red-700',
                                ];
                                $pillClass = $statusPill[$fm['status']] ?? 'bg-gray-100 text-gray-600';
                                $reasons = array_unique(explode('||', $fm['reasons'] ?? ''));
                                $severityClass = $fm['report_count'] >= 5 ? 'text-red-600 bg-red-50' : ($fm['report_count'] >= 3 ? 'text-amber-600 bg-amber-50' : 'text-[#4A4A5A] bg-[#F4F4F6]');
                            ?>
                            <tr class="hover:bg-[#F9F9FB] transition-colors">
                                <!-- Material Title -->
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-[#1A1A2E] leading-snug max-w-[220px] truncate" title="<?php echo htmlspecialchars($fm['title']); ?>"><?php echo htmlspecialchars($fm['title']); ?></div>
                                    <div class="text-[10px] text-[#9CA3AF] mt-0.5 font-medium uppercase"><?php echo htmlspecialchars($fm['category']); ?></div>
                                </td>
                                <!-- Contributor -->
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 bg-[#F9E8EA] rounded-lg flex items-center justify-center text-[#B81C2E] font-bold text-xs flex-shrink-0">
                                            <?php echo strtoupper(substr($fm['contributor_name'] ?? '?', 0, 1)); ?>
                                        </div>
                                        <span class="font-medium text-[#1A1A2E] text-xs"><?php echo htmlspecialchars($fm['contributor_name'] ?? 'Unknown'); ?></span>
                                    </div>
                                </td>
                                <!-- Report Count -->
                                <td class="px-6 py-4">
                                    <span class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-full <?php echo $severityClass; ?>">
                                        <span class="material-symbols-outlined text-[12px]">flag</span>
                                        <?php echo $fm['report_count']; ?> report<?php echo $fm['report_count'] !== 1 ? 's' : ''; ?>
                                    </span>
                                </td>
                                <!-- Reasons -->
                                <td class="px-6 py-4">
                                    <div class="flex flex-wrap gap-1 max-w-[200px]">
                                        <?php foreach (array_slice($reasons, 0, 2) as $reason): ?>
                                        <?php
                                            $rColorClass = 'bg-gray-100 text-gray-600';
                                            foreach ($reasonColors as $key => $cls) {
                                                if (stripos($reason, $key) !== false) {
                                                    $rColorClass = str_replace(' border-', '', $cls);
                                                    break;
                                                }
                                            }
                                        ?>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full <?php echo $rColorClass; ?> truncate max-w-[120px]" title="<?php echo htmlspecialchars($reason); ?>">
                                            <?php echo htmlspecialchars($reason); ?>
                                        </span>
                                        <?php endforeach; ?>
                                        <?php if (count($reasons) > 2): ?>
                                        <span class="text-[9px] font-bold px-2 py-0.5 rounded-full bg-[#F4F4F6] text-[#4A4A5A]">+<?php echo count($reasons) - 2; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <!-- Status -->
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-bold px-2.5 py-1 rounded-full uppercase <?php echo $pillClass; ?>">
                                        <?php echo $fm['status']; ?>
                                    </span>
                                </td>
                                <!-- Last Report Date -->
                                <td class="px-6 py-4 text-xs text-[#4A4A5A] font-medium whitespace-nowrap">
                                    <?php echo date('M d, Y', strtotime($fm['latest_report'])); ?>
                                </td>
                                <!-- Action -->
                                <td class="px-6 py-4">
                                    <a href="admin-flagged-detail.php?id=<?php echo $fm['id']; ?>"
                                       class="inline-flex items-center gap-1.5 bg-[#1A1A2E] text-white text-xs font-semibold px-4 py-2 rounded-lg hover:bg-black transition-colors">
                                        <span class="material-symbols-outlined text-[13px]">gavel</span> Review
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

        </div>
        <?php require_once '../includes/dashboard-footer.php'; ?>
    </main>
</div>
</body>
</html>
