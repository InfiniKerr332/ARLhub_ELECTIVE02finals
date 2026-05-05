<?php
/**
 * WMSU ARL Hub: Browse Resources
 * Clean, consistent design matching User Management
 */
if (!defined('BASE_URL')) {
    require_once dirname(__DIR__) . '/config/paths.php';
}
require_once '../config/auth.php';

$isLoggedIn = isset($_SESSION['user_id']);
$search     = trim($_GET['q'] ?? '');
$category   = $_GET['category'] ?? 'All';
$yearLevel  = $_GET['year_level'] ?? 'All';
$sort       = $_GET['sort'] ?? 'latest';

if (!$isLoggedIn) {
    require_once '../includes/header.php';
} else {
    $page_title = "Resources | WMSU ARL Hub";
}

$categories = [
    ['All', 'school'],
    ['Modules', 'auto_stories'],
    ['Handouts', 'description'],
    ['Past Exams', 'history_edu'],
    ['Research', 'science'],
    ['Thesis', 'account_balance'],
    ['Reviewer', 'quiz'],
    ['Textbook', 'menu_book'],
    ['Lecture Notes', 'edit_note']
];

$yearLevels = ['All', '1st Year', '2nd Year', '3rd Year', '4th Year'];

$hasActiveFilters = ($category !== 'All' || $yearLevel !== 'All' || $sort !== 'latest' || $search !== '');

try {
    $sql    = "SELECT m.*, u.full_name, COALESCE(AVG(r.rating),0) as avg_rating 
               FROM materials m 
               JOIN users u ON m.contributor_id = u.id 
               LEFT JOIN reviews r ON r.material_id = m.id 
               WHERE m.status = 'approved' AND m.is_deleted = 0";
    $params = [];
    
    if ($search) {
        $sql .= " AND (m.title LIKE ? OR m.description LIKE ? OR u.full_name LIKE ?)";
        $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
    }
    
    if ($category !== 'All') { 
        $sql .= " AND m.category = ?"; 
        $params[] = $category; 
    }

    if ($yearLevel !== 'All') { 
        $sql .= " AND m.year_level = ?"; 
        $params[] = $yearLevel; 
    }
    
    $sql .= " GROUP BY m.id ";
    switch ($sort) {
        case 'oldest':
            $sql .= " ORDER BY m.created_at ASC";
            break;
        case 'most_downloaded':
            $sql .= " ORDER BY m.downloads_count DESC";
            break;
        case 'highest_rated':
            $sql .= " ORDER BY avg_rating DESC, m.downloads_count DESC";
            break;
        default: // latest
            $sql .= " ORDER BY m.created_at DESC";
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $materials = $stmt->fetchAll();

    // Get category counts for tabs
    $totalCount = $pdo->query("SELECT COUNT(*) FROM materials WHERE status='approved' AND is_deleted = 0")->fetchColumn();
} catch (PDOException $e) { 
    $materials = []; 
    $totalCount = 0;
}

function getFileIcon($path) {
    $ext = strtolower(pathinfo($path ?? '', PATHINFO_EXTENSION));
    switch($ext) {
        case 'pdf': return 'description';
        case 'doc': case 'docx': return 'article';
        case 'ppt': case 'pptx': return 'slideshow';
        default: return 'insert_drive_file';
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Knowledge Repository - WMSU ARL Hub</title>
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
        h1, h2, h3 { font-family: 'Plus Jakarta Sans', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
    </style>
</head>
<body class="text-[#1A1A2E]">

<?php if ($isLoggedIn): ?>
    <?php require_once '../includes/dashboard-nav.php'; ?>
    <div class="flex min-h-[calc(100vh-64px)]">
        <?php require_once '../includes/sidebar.php'; ?>
        <main class="ml-[240px] flex-1 bg-[#F4F4F6] flex flex-col pt-16">
<?php else: ?>
    <main class="w-full max-w-[1280px] mx-auto px-8 flex-col pt-8">
<?php endif; ?>

        <div class="p-8 flex-1">

            <!-- ── Page Header ── -->
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h1 class="text-[28px] font-bold text-[#1A1A2E]">Browse Resources</h1>
                    <p class="text-[#4A4A5A] mt-1"><?php echo number_format($totalCount); ?> approved resources in the library.</p>
                </div>
            </div>

            <!-- ── Category Tabs ── -->
            <div class="flex flex-wrap gap-2 mb-6">
                <?php foreach ($categories as $cat):
                    $active = $category === $cat[0];
                ?>
                <a href="?category=<?php echo urlencode($cat[0]); ?>&year_level=<?php echo urlencode($yearLevel); ?>&sort=<?php echo $sort; ?>&q=<?php echo urlencode($search); ?>"
                   class="flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold transition-colors <?php echo $active ? 'bg-[#1A1A2E] text-white' : 'bg-white text-[#4A4A5A] border border-[#E2E2E4] hover:border-[#1A1A2E]'; ?>">
                    <span class="material-symbols-outlined text-[16px]"><?php echo $cat[1]; ?></span>
                    <?php echo $cat[0] === 'All' ? 'All' : $cat[0]; ?>
                </a>
                <?php endforeach; ?>
            </div>

            <!-- ── Search + Filters Row ── -->
            <form method="GET" class="flex flex-wrap items-center gap-3 mb-6">
                <input type="hidden" name="category" value="<?php echo htmlspecialchars($category); ?>">
                
                <div class="flex items-center gap-3 bg-white p-2 rounded-lg border border-[#E2E2E4] flex-1 max-w-3xl">
                    <!-- Search Bar -->
                    <div class="relative flex-1 min-w-[200px]">
                        <span class="material-symbols-outlined absolute left-2 top-1/2 -translate-y-1/2 text-[#9CA3AF] text-[17px]">search</span>
                        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>"
                               placeholder="Search titles, topics, authors..."
                               class="w-full pl-8 pr-2 h-8 border-none text-sm font-semibold focus:ring-0 text-[#1A1A2E]">
                    </div>
                    
                    <div class="w-px h-8 bg-[#E2E2E4]"></div>

                    <!-- Year Level -->
                    <div class="relative flex-shrink-0">
                        <select name="year_level" class="appearance-none !bg-none bg-transparent border-none text-[#1A1A2E] pl-2 pr-7 h-8 text-sm font-semibold cursor-pointer outline-none focus:ring-0">
                            <?php foreach ($yearLevels as $yl): ?>
                                <option value="<?php echo htmlspecialchars($yl); ?>" <?php echo $yearLevel === $yl ? 'selected' : ''; ?>>
                                    <?php echo ($yl === 'All' ? 'All Year Levels' : htmlspecialchars($yl)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <span class="material-symbols-outlined absolute right-1 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-[16px]">expand_more</span>
                    </div>

                    <div class="w-px h-8 bg-[#E2E2E4]"></div>

                    <!-- Sort -->
                    <div class="relative flex-shrink-0">
                        <select name="sort" class="appearance-none !bg-none bg-transparent border-none text-[#1A1A2E] pl-2 pr-7 h-8 text-sm font-semibold cursor-pointer outline-none focus:ring-0">
                            <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Latest First</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                            <option value="most_downloaded" <?php echo $sort === 'most_downloaded' ? 'selected' : ''; ?>>Most Downloaded</option>
                            <option value="highest_rated" <?php echo $sort === 'highest_rated' ? 'selected' : ''; ?>>Highest Rated</option>
                        </select>
                        <span class="material-symbols-outlined absolute right-1 top-1/2 -translate-y-1/2 text-gray-400 pointer-events-none text-[16px]">expand_more</span>
                    </div>
                </div>

                <!-- Filter Button -->
                <button type="submit" class="h-10 px-4 bg-[#1A1A2E] text-white text-sm font-semibold rounded-lg hover:bg-black transition-colors flex items-center gap-2">
                    <span class="material-symbols-outlined text-[17px]">filter_list</span> Filter
                </button>

                <!-- Reset Button (Always Visible) -->
                <a href="browse.php" class="h-10 px-4 flex items-center gap-1 bg-white text-[#4A4A5A] text-sm font-medium rounded-lg border border-[#E2E2E4] hover:border-[#B81C2E] hover:text-[#B81C2E] transition-colors <?php echo $hasActiveFilters ? 'ring-1 ring-[#B81C2E]/20' : ''; ?>">
                    <span class="material-symbols-outlined text-[15px]">restart_alt</span> Reset
                </a>
            </form>

            <!-- ── Active Filters Display ── -->
            <?php if ($hasActiveFilters): ?>
            <div class="mb-6 flex flex-wrap items-center gap-2">
                <span class="text-xs font-bold text-[#9CA3AF] uppercase tracking-wider">Active:</span>
                <?php if ($search): ?>
                <span class="inline-flex items-center gap-1.5 bg-blue-50 text-blue-700 text-xs font-bold px-3 py-1.5 rounded-full border border-blue-100">
                    <span class="material-symbols-outlined text-[14px]">search</span> "<?php echo htmlspecialchars($search); ?>"
                </span>
                <?php endif; ?>
                <?php if ($category !== 'All'): ?>
                <span class="inline-flex items-center gap-1.5 bg-red-50 text-[#B81C2E] text-xs font-bold px-3 py-1.5 rounded-full border border-red-100">
                    <?php echo htmlspecialchars($category); ?>
                </span>
                <?php endif; ?>
                <?php if ($yearLevel !== 'All'): ?>
                <span class="inline-flex items-center gap-1.5 bg-indigo-50 text-indigo-700 text-xs font-bold px-3 py-1.5 rounded-full border border-indigo-100">
                    <?php echo htmlspecialchars($yearLevel); ?>
                </span>
                <?php endif; ?>
                <?php if ($sort !== 'latest'): ?>
                <span class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-700 text-xs font-bold px-3 py-1.5 rounded-full border border-amber-100">
                    <?php echo ucwords(str_replace('_', ' ', $sort)); ?>
                </span>
                <?php endif; ?>
                <span class="text-xs font-semibold text-[#4A4A5A] ml-1">&mdash; <?php echo count($materials); ?> result<?php echo count($materials) !== 1 ? 's' : ''; ?></span>
            </div>
            <?php endif; ?>

            <!-- ── Resource Grid ── -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
                <?php if (count($materials) > 0): ?>
                    <?php foreach ($materials as $item): ?>
                        <a href="material-details.php?id=<?php echo $item['id']; ?>" class="block bg-white rounded-xl border border-black/[0.06] overflow-hidden transform transition-all duration-200 hover:-translate-y-0.5 hover:border-primary/20 hover:shadow-lg group">
                            <!-- Card Header -->
                            <div class="px-5 pt-5 pb-3">
                                <div class="flex justify-between items-start mb-3">
                                    <div class="flex flex-wrap gap-1.5">
                                        <span class="text-[10px] font-bold uppercase tracking-widest text-[#B81C2E] bg-[#F9E8EA] px-2 py-0.5 rounded"><?php echo htmlspecialchars($item['category']); ?></span>
                                        <?php if (!empty($item['year_level'])): ?>
                                        <span class="text-[10px] font-bold uppercase tracking-widest text-indigo-600 bg-indigo-50 px-2 py-0.5 rounded"><?php echo htmlspecialchars($item['year_level']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <span class="material-symbols-outlined text-gray-200 text-[20px] group-hover:text-[#B81C2E] transition-colors"><?php echo getFileIcon($item['file_path'] ?? ''); ?></span>
                                </div>

                                <h3 class="text-[14px] font-bold text-[#1A1A2E] leading-snug line-clamp-2 min-h-[40px] group-hover:text-[#B81C2E] transition-colors"><?php echo htmlspecialchars($item['title']); ?></h3>
                            </div>

                            <!-- Contributor -->
                            <div class="px-5 pb-4">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-7 h-7 rounded-lg bg-[#F4F4F6] flex items-center justify-center text-[11px] font-bold text-[#B81C2E]">
                                        <?php echo strtoupper(substr($item['full_name'], 0, 1)); ?>
                                    </div>
                                    <span class="text-xs text-[#4A4A5A]">
                                        By <span class="font-semibold text-[#1A1A2E]"><?php echo htmlspecialchars($item['full_name']); ?></span>
                                    </span>
                                </div>
                            </div>

                            <!-- Footer -->
                            <div class="px-5 py-3 border-t border-[#F4F4F6] bg-[#FAFAFA] flex justify-between items-center">
                                <div class="flex items-center gap-3">
                                    <div class="flex items-center gap-1 text-[#9CA3AF]">
                                        <span class="material-symbols-outlined text-[15px]">download</span>
                                        <span class="text-xs font-bold"><?php echo number_format($item['downloads_count']); ?></span>
                                    </div>
                                    <?php if ($item['avg_rating'] > 0): ?>
                                    <div class="flex items-center gap-1 text-amber-500">
                                        <span class="material-symbols-outlined text-[14px]" style="font-variation-settings:'FILL' 1;">star</span>
                                        <span class="text-xs font-bold"><?php echo number_format($item['avg_rating'], 1); ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <span class="flex items-center gap-1 text-[11px] font-semibold text-[#4A4A5A] group-hover:text-[#B81C2E] transition-colors">
                                    View <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                                </span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-span-full flex flex-col items-center justify-center py-20 bg-white rounded-xl border border-black/[0.06]">
                        <span class="material-symbols-outlined text-[48px] text-gray-200 block mb-3">find_in_page</span>
                        <h2 class="text-lg font-bold text-[#4A4A5A] mb-1">No Resources Found</h2>
                        <p class="text-sm text-[#9CA3AF] font-medium">Try adjusting your filters or search terms.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isLoggedIn): ?>
            <?php require_once '../includes/dashboard-footer.php'; ?>
        <?php endif; ?>

    </main>
<?php if ($isLoggedIn): ?>
    </div>
<?php else: ?>
    <?php include '../includes/footer.php'; ?>
<?php endif; ?>

</body>
</html>
