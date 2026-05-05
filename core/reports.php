<?php
/**
 * WMSU ARL Hub: User Reports — Personal Activity Reports (Students & Faculty)
 */
require_once '../config/auth.php';
checkAuth();

$userId = $_SESSION['user_id'];
$userRole = $_SESSION['user_role'];

try {
    // Personal stats
    $myUploads = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE contributor_id = ? AND is_deleted = 0");
    $myUploads->execute([$userId]); $myUploadsCount = $myUploads->fetchColumn();

    $myApproved = $pdo->prepare("SELECT COUNT(*) FROM materials WHERE contributor_id = ? AND status='approved' AND is_deleted = 0");
    $myApproved->execute([$userId]); $myApprovedCount = $myApproved->fetchColumn();

    $myDownloads = $pdo->prepare("SELECT COUNT(*) FROM downloads WHERE user_id = ?");
    $myDownloads->execute([$userId]); $myDownloadsCount = $myDownloads->fetchColumn();

    $myReviews = $pdo->prepare("SELECT COUNT(*) FROM reviews WHERE user_id = ?");
    $myReviews->execute([$userId]); $myReviewsCount = $myReviews->fetchColumn();

    // Total views/downloads on my materials
    $impactStmt = $pdo->prepare("SELECT COALESCE(SUM(views_count),0) as total_views, COALESCE(SUM(downloads_count),0) as total_dl FROM materials WHERE contributor_id = ? AND is_deleted = 0");
    $impactStmt->execute([$userId]); $impact = $impactStmt->fetch();

    // My uploaded materials list
    $myMaterialsList = $pdo->prepare("SELECT title, category, status, downloads_count, views_count, created_at FROM materials WHERE contributor_id = ? AND is_deleted = 0 ORDER BY created_at DESC");
    $myMaterialsList->execute([$userId]); $myMaterials = $myMaterialsList->fetchAll();

    // My download history
    $dlHistory = $pdo->prepare("SELECT d.downloaded_at, m.title, m.category FROM downloads d JOIN materials m ON d.material_id = m.id WHERE d.user_id = ? ORDER BY d.downloaded_at DESC LIMIT 20");
    $dlHistory->execute([$userId]); $downloadHistory = $dlHistory->fetchAll();

    // My reviews
    $revHistory = $pdo->prepare("SELECT rv.rating, rv.comment, rv.created_at, m.title FROM reviews rv JOIN materials m ON rv.material_id = m.id WHERE rv.user_id = ? ORDER BY rv.created_at DESC LIMIT 10");
    $revHistory->execute([$userId]); $reviewHistory = $revHistory->fetchAll();

    $userName = $_SESSION['full_name'] ?? 'User';
} catch (PDOException $e) {
    $myUploadsCount=0; $myApprovedCount=0; $myDownloadsCount=0; $myReviewsCount=0;
    $impact=['total_views'=>0,'total_dl'=>0]; $myMaterials=[]; $downloadHistory=[]; $reviewHistory=[];
    $userName='User';
}
$generatedAt = date('F d, Y \a\t h:i A');
$statusPills = ['approved'=>'bg-emerald-50 text-emerald-700','pending'=>'bg-amber-50 text-amber-700','rejected'=>'bg-red-50 text-red-700'];

$logoPath = '../images/wmsulogo.jpg';
$logoBase64 = '';
if (file_exists($logoPath)) {
    $logoData = file_get_contents($logoPath);
    $logoBase64 = 'data:image/jpeg;base64,' . base64_encode($logoData);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Reports - WMSU ARL Hub</title>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>tailwind.config={theme:{extend:{colors:{primary:'#B81C2E'}}}}</script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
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

            <!-- Page Header -->
            <div class="flex justify-between items-start mb-8">
                <div>
                    <h1 class="text-[28px] font-bold text-[#1A1A2E]">My Activity Report</h1>
                    <p class="text-[#4A4A5A] mt-1"><?php echo htmlspecialchars($userName); ?> · Generated on <?php echo $generatedAt; ?></p>
                </div>
                <div class="relative" id="exportWrapper">
                    <button onclick="document.getElementById('exportDropdown').classList.toggle('hidden')"
                            class="h-11 px-5 bg-[#1A1A2E] text-white text-sm font-semibold rounded-xl hover:bg-black transition-colors flex items-center gap-2 shadow-lg shadow-black/10">
                        <span class="material-symbols-outlined text-[18px]">download</span> Export Report
                        <span class="material-symbols-outlined text-[16px]">expand_more</span>
                    </button>
                    <div id="exportDropdown" class="hidden absolute right-0 top-full mt-2 w-52 bg-white rounded-xl border border-black/[0.06] shadow-xl z-50 overflow-hidden">
                        <button onclick="showPreview('pdf')" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-[#1A1A2E] hover:bg-[#F9F9FB] transition-colors">
                            <span class="w-8 h-8 bg-red-50 rounded-lg flex items-center justify-center"><span class="material-symbols-outlined text-red-600 text-[16px]">picture_as_pdf</span></span> PDF Document
                        </button>
                        <button onclick="showPreview('csv')" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-[#1A1A2E] hover:bg-[#F9F9FB] transition-colors border-t border-[#F4F4F6]">
                            <span class="w-8 h-8 bg-green-50 rounded-lg flex items-center justify-center"><span class="material-symbols-outlined text-green-600 text-[16px]">table_chart</span></span> CSV Spreadsheet
                        </button>
                        <button onclick="showPreview('docx')" class="w-full flex items-center gap-3 px-4 py-3 text-sm font-semibold text-[#1A1A2E] hover:bg-[#F9F9FB] transition-colors border-t border-[#F4F4F6]">
                            <span class="w-8 h-8 bg-blue-50 rounded-lg flex items-center justify-center"><span class="material-symbols-outlined text-blue-600 text-[16px]">description</span></span> DOCX Document
                        </button>
                    </div>
                </div>
            </div>

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4 mb-8">
                <?php
                $cards = [
                    ['My Uploads', $myUploadsCount, 'cloud_upload', 'bg-blue-50 text-blue-600'],
                    ['Approved', $myApprovedCount, 'check_circle', 'bg-emerald-50 text-emerald-600'],
                    ['My Downloads', $myDownloadsCount, 'download', 'bg-purple-50 text-purple-600'],
                    ['My Reviews', $myReviewsCount, 'star', 'bg-amber-50 text-amber-600'],
                    ['Total Views', $impact['total_views'], 'visibility', 'bg-cyan-50 text-cyan-600'],
                    ['Impact DLs', $impact['total_dl'], 'trending_up', 'bg-pink-50 text-pink-600'],
                ];
                foreach ($cards as $c): ?>
                <div class="bg-white rounded-xl border border-black/[0.06] p-5">
                    <div class="flex items-center gap-3 mb-2">
                        <div class="w-9 h-9 rounded-xl flex items-center justify-center <?php echo $c[3]; ?>">
                            <span class="material-symbols-outlined text-[18px]"><?php echo $c[2]; ?></span>
                        </div>
                    </div>
                    <div class="text-2xl font-bold text-[#1A1A2E]"><?php echo number_format($c[1]); ?></div>
                    <div class="text-[10px] font-bold text-[#9CA3AF] uppercase tracking-wider mt-0.5"><?php echo $c[0]; ?></div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- My Uploads Table -->
            <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden mb-8">
                <div class="px-6 py-4 border-b border-[#F4F4F6]">
                    <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide">My Uploaded Materials</h3>
                </div>
                <?php if (empty($myMaterials)): ?>
                <div class="py-12 text-center text-[#9CA3AF]">
                    <span class="material-symbols-outlined text-[40px] mb-2 block">cloud_off</span>
                    <p class="text-sm font-semibold">No uploads yet.</p>
                </div>
                <?php else: ?>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead><tr class="bg-[#F9F9FB]">
                            <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Title</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Category</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Status</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Downloads</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Views</th>
                            <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Uploaded</th>
                        </tr></thead>
                        <tbody class="divide-y divide-[#F4F4F6]">
                            <?php foreach ($myMaterials as $mm): ?>
                            <tr class="hover:bg-[#F9F9FB]">
                                <td class="px-6 py-3 font-semibold text-[#1A1A2E]"><?php echo htmlspecialchars($mm['title']); ?></td>
                                <td class="px-6 py-3"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#EEF2FF] text-[#4338CA] uppercase"><?php echo htmlspecialchars($mm['category']); ?></span></td>
                                <td class="px-6 py-3"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full uppercase <?php echo $statusPills[$mm['status']] ?? 'bg-gray-100 text-gray-600'; ?>"><?php echo $mm['status']; ?></span></td>
                                <td class="px-6 py-3 font-bold text-primary"><?php echo number_format($mm['downloads_count']); ?></td>
                                <td class="px-6 py-3 text-[#4A4A5A]"><?php echo number_format($mm['views_count']); ?></td>
                                <td class="px-6 py-3 text-xs text-[#4A4A5A]"><?php echo date('M d, Y', strtotime($mm['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                <!-- Download History -->
                <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden">
                    <div class="px-6 py-4 border-b border-[#F4F4F6]">
                        <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide">Recent Downloads</h3>
                    </div>
                    <?php if (empty($downloadHistory)): ?>
                    <div class="py-10 text-center text-[#9CA3AF]"><p class="text-sm font-semibold">No downloads yet.</p></div>
                    <?php else: ?>
                    <div class="divide-y divide-[#F4F4F6]">
                        <?php foreach ($downloadHistory as $dh): ?>
                        <div class="px-6 py-3 flex justify-between items-center">
                            <div>
                                <div class="text-xs font-semibold text-[#1A1A2E]"><?php echo htmlspecialchars($dh['title']); ?></div>
                                <div class="text-[10px] text-[#9CA3AF] uppercase font-bold"><?php echo $dh['category']; ?></div>
                            </div>
                            <div class="text-[10px] text-[#9CA3AF] font-medium"><?php echo date('M d, Y', strtotime($dh['downloaded_at'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Review History -->
                <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden">
                    <div class="px-6 py-4 border-b border-[#F4F4F6]">
                        <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide">My Reviews</h3>
                    </div>
                    <?php if (empty($reviewHistory)): ?>
                    <div class="py-10 text-center text-[#9CA3AF]"><p class="text-sm font-semibold">No reviews yet.</p></div>
                    <?php else: ?>
                    <div class="divide-y divide-[#F4F4F6]">
                        <?php foreach ($reviewHistory as $rh): ?>
                        <div class="px-6 py-3">
                            <div class="flex justify-between items-start mb-1">
                                <div class="text-xs font-semibold text-[#1A1A2E]"><?php echo htmlspecialchars($rh['title']); ?></div>
                                <div class="text-amber-500 text-xs">
                                    <?php for($s=0;$s<5;$s++) echo $s < $rh['rating'] ? '★' : '☆'; ?>
                                </div>
                            </div>
                            <?php if ($rh['comment']): ?>
                            <p class="text-[11px] text-[#4A4A5A] leading-relaxed"><?php echo htmlspecialchars(mb_strimwidth($rh['comment'],0,100,'...')); ?></p>
                            <?php endif; ?>
                            <div class="text-[10px] text-[#9CA3AF] mt-1"><?php echo date('M d, Y', strtotime($rh['created_at'])); ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
        <?php require_once '../includes/dashboard-footer.php'; ?>
    </main>
</div>

<!-- Preview Modal -->
<div id="previewModal" class="fixed inset-0 z-[100] hidden">
    <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" onclick="closePreview()"></div>
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-4xl bg-[#F4F4F6] rounded-2xl shadow-2xl flex flex-col max-h-[90vh] overflow-hidden">
        <!-- Modal Header -->
        <div class="bg-white px-6 py-4 border-b border-[#E5E7EB] flex justify-between items-center z-10 shrink-0">
            <div class="flex items-center gap-3">
                <div id="previewIcon" class="w-10 h-10 rounded-xl flex items-center justify-center">
                    <span class="material-symbols-outlined text-[20px]">description</span>
                </div>
                <div>
                    <h2 id="previewTitle" class="text-lg font-bold text-[#1A1A2E]">Report Preview</h2>
                    <p id="previewFormat" class="text-xs font-semibold uppercase tracking-wider text-[#9CA3AF]">Format: PDF</p>
                </div>
            </div>
            <button onclick="closePreview()" class="w-10 h-10 rounded-full hover:bg-[#F9F9FB] flex items-center justify-center text-[#9CA3AF] hover:text-[#1A1A2E] transition-colors">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
        
        <!-- Modal Content (Preview Window) -->
        <div class="flex-1 overflow-y-auto p-6 bg-[#F4F4F6]">
            <!-- A4-like container for PDF/DOCX preview, or full width for CSV -->
            <div id="previewContainer" class="mx-auto bg-white shadow-md rounded border border-gray-200 overflow-hidden relative">
                <!-- Preview content injected via JS -->
            </div>
        </div>

        <!-- Modal Footer -->
        <div class="bg-white px-6 py-4 border-t border-[#E5E7EB] flex justify-between items-center shrink-0">
            <p class="text-xs text-[#9CA3AF] font-medium">This is a structural preview. Final formatting may vary slightly upon download.</p>
            <div class="flex gap-3">
                <button onclick="closePreview()" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-[#4A4A5A] hover:bg-[#F9F9FB] transition-colors border border-transparent hover:border-[#E5E7EB]">Cancel</button>
                <button id="confirmExportBtn" onclick="confirmExport()" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-[#B81C2E] hover:bg-[#9A1726] shadow-lg shadow-red-500/20 transition-all flex items-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">download</span> Download File
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('click', e => {
    const w = document.getElementById('exportWrapper');
    if (w && !w.contains(e.target)) document.getElementById('exportDropdown')?.classList.add('hidden');
});

const reportData = {
    title: 'WMSU ARL Hub — My Activity Report',
    user: '<?php echo addslashes($userName); ?>',
    role: '<?php echo ucfirst($userRole); ?>',
    generated: '<?php echo $generatedAt; ?>',
    logoBase64: '<?php echo $logoBase64; ?>',
    summary: {
        'My Uploads': '<?php echo $myUploadsCount; ?>',
        'Approved': '<?php echo $myApprovedCount; ?>',
        'My Downloads': '<?php echo $myDownloadsCount; ?>',
        'My Reviews': '<?php echo $myReviewsCount; ?>',
        'Total Views on My Materials': '<?php echo number_format($impact['total_views']); ?>',
        'Total Downloads on My Materials': '<?php echo number_format($impact['total_dl']); ?>'
    },
    uploads: <?php echo json_encode(array_map(fn($m) => [$m['title'], $m['category'], $m['status'], number_format($m['downloads_count']), number_format($m['views_count']), date('M d, Y', strtotime($m['created_at']))], $myMaterials)); ?>,
    downloads: <?php echo json_encode(array_map(fn($d) => [$d['title'], $d['category'], date('M d, Y', strtotime($d['downloaded_at']))], $downloadHistory)); ?>,
    reviews: <?php echo json_encode(array_map(fn($r) => [$r['title'], $r['rating'].'/5', mb_strimwidth($r['comment'] ?? '',0,80,'...'), date('M d, Y', strtotime($r['created_at']))], $reviewHistory)); ?>
};

let currentExportFormat = '';

function showPreview(format) {
    document.getElementById('exportDropdown').classList.add('hidden');
    currentExportFormat = format;
    const modal = document.getElementById('previewModal');
    const container = document.getElementById('previewContainer');
    const icon = document.getElementById('previewIcon');
    const formatText = document.getElementById('previewFormat');
    
    // Reset container styling
    container.className = 'mx-auto bg-white shadow-md rounded border border-gray-200 overflow-hidden relative';
    
    let html = '';
    
    if (format === 'pdf' || format === 'docx') {
        icon.className = `w-10 h-10 rounded-xl flex items-center justify-center ${format === 'pdf' ? 'bg-red-50 text-red-600' : 'bg-blue-50 text-blue-600'}`;
        icon.innerHTML = `<span class="material-symbols-outlined text-[20px]">${format === 'pdf' ? 'picture_as_pdf' : 'description'}</span>`;
        formatText.textContent = `Format: ${format.toUpperCase()}`;
        
        container.style.width = '210mm';
        container.style.minHeight = '297mm';
        container.style.padding = '0';
        
        // Brand Header
        var logoHtml = reportData.logoBase64 ? '<img src="' + reportData.logoBase64 + '" style="width: 60px; height: 60px; border-radius: 50%; border: 2px solid white; background: white; object-fit: cover;">' : '';
        html += '<div style="background-color: #B81C2E; padding: 30px; color: white; display: flex; align-items: center; gap: 20px;">';
        html += logoHtml;
        html += '<div>';
        html += '<h1 style="margin:0; font-size: 24px; font-weight: bold; font-family: sans-serif;">WMSU ARL Hub</h1>';
        html += '<p style="margin:5px 0 0 0; font-size: 14px; opacity: 0.9;">My Activity Report</p>';
        html += '<p style="margin:5px 0 0 0; font-size: 11px; opacity: 0.8;">' + reportData.user + ' (' + reportData.role + ') &middot; Generated: ' + reportData.generated + '</p>';
        html += '</div></div>';
        html += '<div style="padding: 30px; font-family: sans-serif; color: #1A1A2E;">';
        
        // Summary
        html += `<h2 style="font-size: 16px; border-bottom: 2px solid #F4F4F6; padding-bottom: 8px; margin-top: 0;">Summary</h2>`;
        html += `<table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 12px;">`;
        html += `<thead><tr style="background: #1A1A2E; color: white;"><th style="padding: 10px; text-align: left;">Metric</th><th style="padding: 10px; text-align: right;">Value</th></tr></thead><tbody>`;
        Object.entries(reportData.summary).forEach(([k,v]) => {
            html += `<tr style="border-bottom: 1px solid #F4F4F6;"><td style="padding: 10px;">${k}</td><td style="padding: 10px; text-align: right; font-weight: bold;">${v}</td></tr>`;
        });
        html += `</tbody></table>`;
        
        // Uploads
        if (reportData.uploads.length) {
            html += `<h2 style="font-size: 16px; border-bottom: 2px solid #F4F4F6; padding-bottom: 8px;">My Uploaded Materials</h2>`;
            html += `<table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 11px;">`;
            html += `<thead><tr style="background: #1A1A2E; color: white;">`;
            ['Title','Category','Status','Downloads','Views','Uploaded'].forEach(h => html += `<th style="padding: 8px; text-align: left;">${h}</th>`);
            html += `</tr></thead><tbody>`;
            reportData.uploads.forEach(r => {
                html += `<tr style="border-bottom: 1px solid #F4F4F6;">${r.map(c => `<td style="padding: 8px;">${c}</td>`).join('')}</tr>`;
            });
            html += `</tbody></table>`;
        }

        // Downloads
        if (reportData.downloads.length) {
            html += `<h2 style="font-size: 16px; border-bottom: 2px solid #F4F4F6; padding-bottom: 8px;">Recent Downloads</h2>`;
            html += `<table style="width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 11px;">`;
            html += `<thead><tr style="background: #1A1A2E; color: white;">`;
            ['Title','Category','Date'].forEach(h => html += `<th style="padding: 8px; text-align: left;">${h}</th>`);
            html += `</tr></thead><tbody>`;
            reportData.downloads.forEach(r => {
                html += `<tr style="border-bottom: 1px solid #F4F4F6;">${r.map(c => `<td style="padding: 8px;">${c}</td>`).join('')}</tr>`;
            });
            html += `</tbody></table>`;
        }
        
        html += `</div>`;
        
    } else if (format === 'csv') {
        icon.className = `w-10 h-10 rounded-xl flex items-center justify-center bg-green-50 text-green-600`;
        icon.innerHTML = `<span class="material-symbols-outlined text-[20px]">table_chart</span>`;
        formatText.textContent = `Format: CSV`;
        
        container.style.width = '100%';
        container.style.minHeight = 'auto';
        container.style.padding = '0';
        
        // Generate pseudo-CSV visual representation (like an Excel grid)
        html += `<div class="overflow-x-auto"><table class="w-full text-[11px] font-mono border-collapse" style="min-width: 600px;">`;
        
        const trClass = "border-b border-[#E5E7EB] hover:bg-[#F9F9FB]";
        const thClass = "border-r border-[#E5E7EB] px-3 py-2 bg-[#F4F4F6] text-[#9CA3AF] font-normal text-left whitespace-nowrap";
        const tdClass = "border-r border-[#E5E7EB] px-3 py-2 text-[#1A1A2E] whitespace-nowrap";
        
        // Headers
        html += `<tr><th class="${thClass} w-8 bg-[#E5E7EB]"></th><th class="${thClass}">A</th><th class="${thClass}">B</th><th class="${thClass}">C</th><th class="${thClass}">D</th><th class="${thClass}">E</th><th class="${thClass}">F</th></tr>`;
        
        let rowNum = 1;
        const addRow = (cells) => {
            html += `<tr class="${trClass}"><td class="${thClass} w-8 bg-[#F4F4F6] text-center">${rowNum++}</td>`;
            for(let i=0; i<6; i++) html += `<td class="${tdClass}">${cells[i] !== undefined ? cells[i] : ''}</td>`;
            html += `</tr>`;
        };
        
        addRow(['WMSU ARL Hub - My Activity Report']);
        addRow(['User:', reportData.user]);
        addRow(['Generated:', reportData.generated]);
        addRow([]);
        
        addRow(['SUMMARY']);
        addRow(['Metric', 'Value']);
        Object.entries(reportData.summary).forEach(([k,v]) => addRow([k, v]));
        addRow([]);
        
        if (reportData.uploads.length) {
            addRow(['MY UPLOADED MATERIALS']);
            addRow(['Title','Category','Status','Downloads','Views','Uploaded']);
            reportData.uploads.forEach(r => addRow(r));
            addRow([]);
        }

        if (reportData.downloads.length) {
            addRow(['RECENT DOWNLOADS']);
            addRow(['Title','Category','Date']);
            reportData.downloads.forEach(r => addRow(r));
        }
        
        html += `</table></div>`;
    }
    
    container.innerHTML = html;
    modal.classList.remove('hidden');
}

function closePreview() {
    document.getElementById('previewModal').classList.add('hidden');
}

function confirmExport() {
    if (currentExportFormat === 'pdf') exportPDF();
    else if (currentExportFormat === 'csv') exportCSV();
    else if (currentExportFormat === 'docx') exportDOCX();
    closePreview();
}

function exportPDF() {
    try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');
        const pageW = doc.internal.pageSize.getWidth();
        let y = 15;

        doc.setFillColor(184, 28, 46);
        doc.rect(0, 0, pageW, 35, 'F');
        doc.setTextColor(255,255,255);
        if (reportData.logoBase64) {
            const base64Data = reportData.logoBase64.includes(',') ? reportData.logoBase64.split(',')[1] : reportData.logoBase64;
            doc.addImage(base64Data, 'JPEG', 14, 7, 20, 20);
            doc.setFontSize(18); doc.setFont(undefined, 'bold');
            doc.text('WMSU ARL Hub', 40, 14);
            doc.setFontSize(10); doc.setFont(undefined, 'normal');
            doc.text('My Activity Report', 40, 21);
            doc.setFontSize(8);
            doc.text(reportData.user + ' (' + reportData.role + ')', 40, 27);
            doc.text('Generated: ' + reportData.generated, 40, 32);
        } else {
            doc.setFontSize(18); doc.setFont(undefined, 'bold');
            doc.text('WMSU ARL Hub', 14, 14);
            doc.setFontSize(10); doc.setFont(undefined, 'normal');
            doc.text('My Activity Report', 14, 21);
            doc.setFontSize(8);
            doc.text(reportData.user + ' (' + reportData.role + ')', 14, 27);
            doc.text('Generated: ' + reportData.generated, 14, 32);
        }
        y = 44;

        doc.setTextColor(26,26,46);
        doc.setFontSize(12); doc.setFont(undefined, 'bold');
        doc.text('Summary', 14, y); y += 8;
        doc.autoTable({ startY: y, head: [['Metric','Value']], body: Object.entries(reportData.summary), theme: 'grid',
            headStyles: { fillColor: [26,26,46], fontSize: 8 }, styles: { fontSize: 9 }, margin: {left:14, right:14} });
        y = doc.lastAutoTable.finalY + 12;

        if (reportData.uploads && reportData.uploads.length > 0) {
            doc.setFontSize(12); doc.setFont(undefined, 'bold');
            doc.text('My Uploaded Materials', 14, y); y += 8;
            doc.autoTable({ startY: y, head: [['Title','Category','Status','Downloads','Views','Uploaded']], body: reportData.uploads, theme: 'grid',
                headStyles: { fillColor: [26,26,46], fontSize: 7 }, styles: { fontSize: 8 }, margin: {left:14, right:14} });
            y = doc.lastAutoTable.finalY + 12;
        }

        if (reportData.downloads && reportData.downloads.length > 0) {
            if (y > 230) { doc.addPage(); y = 15; }
            doc.setFontSize(12); doc.setFont(undefined, 'bold');
            doc.text('Recent Downloads', 14, y); y += 8;
            doc.autoTable({ startY: y, head: [['Title','Category','Date']], body: reportData.downloads, theme: 'grid',
                headStyles: { fillColor: [26,26,46], fontSize: 8 }, styles: { fontSize: 9 }, margin: {left:14, right:14} });
        }

        const totalPages = doc.internal.getNumberOfPages();
        for (let i = 1; i <= totalPages; i++) {
            doc.setPage(i);
            doc.setFontSize(7); doc.setTextColor(150);
            doc.text('WMSU ARL Hub — Personal Activity Report — Page ' + i + ' of ' + totalPages, pageW/2, doc.internal.pageSize.getHeight() - 8, {align:'center'});
        }
        doc.save('WMSU_ARL_My_Report_' + new Date().toISOString().slice(0,10) + '.pdf');
    } catch (e) {
        console.error("PDF Generation Error: ", e);
        alert("Failed to generate PDF. Check console for details.");
    }
}

function exportCSV() {
    let csv = 'WMSU ARL Hub - My Activity Report\nUser: ' + reportData.user + '\nGenerated: ' + reportData.generated + '\n\n';
    csv += 'SUMMARY\nMetric,Value\n';
    Object.entries(reportData.summary).forEach(([k,v]) => csv += `"${k}","${v}"\n`);
    if (reportData.uploads.length) {
        csv += '\nMY UPLOADED MATERIALS\nTitle,Category,Status,Downloads,Views,Uploaded\n';
        reportData.uploads.forEach(r => csv += r.map(c => `"${c}"`).join(',') + '\n');
    }
    if (reportData.downloads.length) {
        csv += '\nRECENT DOWNLOADS\nTitle,Category,Date\n';
        reportData.downloads.forEach(r => csv += r.map(c => `"${c}"`).join(',') + '\n');
    }
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'WMSU_ARL_My_Report_' + new Date().toISOString().slice(0,10) + '.csv'; a.click();
}

function exportDOCX() {
    var docLogoHtml = reportData.logoBase64 ? '<img src="' + reportData.logoBase64 + '" width="50" height="50" style="border-radius:50%;border:2px solid white;">' : '';
    let html = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">';
    html += '<head><meta charset="utf-8"><style>';
    html += 'body{font-family:Calibri,sans-serif;color:#1A1A2E;padding:20px;}';
    html += '.header{background:#B81C2E;color:white;padding:20px 30px;margin:-20px -20px 30px -20px;display:flex;align-items:center;gap:20px;}';
    html += '.header h1{margin:0;font-size:22px;} .header p{margin:4px 0 0;font-size:11px;opacity:0.9;}';
    html += 'table{border-collapse:collapse;width:100%;margin:10px 0 25px;} th,td{border:1px solid #ddd;padding:8px;text-align:left;font-size:11px;}';
    html += 'th{background:#1A1A2E;color:white;font-size:10px;text-transform:uppercase;}';
    html += 'h2{color:#1A1A2E;font-size:14px;border-bottom:2px solid #B81C2E;padding-bottom:5px;margin-top:25px;}';
    html += '.footer{margin-top:40px;padding-top:15px;border-top:1px solid #ddd;font-size:9px;color:#999;text-align:center;}';
    html += '</style></head><body>';
    html += '<div class="header">' + docLogoHtml + '<div>';
    html += '<h1>WMSU ARL Hub</h1>';
    html += '<p>My Activity Report &mdash; ' + reportData.user + ' (' + reportData.role + ')</p>';
    html += '<p>Generated: ' + reportData.generated + '</p>';
    html += '</div></div>';
    html += '<h2>Summary</h2><table><tr><th>Metric</th><th>Value</th></tr>';
    Object.entries(reportData.summary).forEach(([k,v]) => html += `<tr><td>${k}</td><td><strong>${v}</strong></td></tr>`);
    html += `</table>`;
    if (reportData.uploads.length) {
        html += `<h2>My Uploaded Materials</h2><table><tr><th>Title</th><th>Category</th><th>Status</th><th>Downloads</th><th>Views</th><th>Uploaded</th></tr>`;
        reportData.uploads.forEach(r => html += `<tr>${r.map(c=>`<td>${c}</td>`).join('')}</tr>`);
        html += `</table>`;
    }
    if (reportData.downloads.length) {
        html += `<h2>Recent Downloads</h2><table><tr><th>Title</th><th>Category</th><th>Date</th></tr>`;
        reportData.downloads.forEach(r => html += `<tr>${r.map(c=>`<td>${c}</td>`).join('')}</tr>`);
        html += `</table>`;
    }
    html += `<div class="footer">WMSU ARL Hub — Personal Activity Report</div></body></html>`;
    const blob = new Blob(['\ufeff'+html], {type:'application/msword'});
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'WMSU_ARL_My_Report_' + new Date().toISOString().slice(0,10) + '.doc'; a.click();
}
</script>
</body>
</html>
