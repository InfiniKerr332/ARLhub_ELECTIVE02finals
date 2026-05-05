<?php
/**
 * WMSU ARL Hub: Admin Reports — Exportable System Reports
 */
require_once '../config/auth.php';
checkAuth('admin');

try {
    // Summary stats
    $totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    $totalMaterials = $pdo->query("SELECT COUNT(*) FROM materials WHERE status='approved' AND is_deleted=0")->fetchColumn();
    $totalDownloads = $pdo->query("SELECT COUNT(*) FROM downloads")->fetchColumn();
    $totalReviews = $pdo->query("SELECT COUNT(*) FROM reviews")->fetchColumn();
    $totalReports = $pdo->query("SELECT COUNT(*) FROM reports")->fetchColumn();
    $pendingCount = $pdo->query("SELECT COUNT(*) FROM materials WHERE status='pending'")->fetchColumn();

    // Materials by category
    $catData = $pdo->query("SELECT category, COUNT(*) as cnt FROM materials WHERE status='approved' AND is_deleted=0 GROUP BY category ORDER BY cnt DESC")->fetchAll();

    // Top 10 downloaded materials
    $topMaterials = $pdo->query("SELECT m.title, m.category, m.downloads_count, m.created_at, u.full_name 
        FROM materials m LEFT JOIN users u ON m.contributor_id = u.id 
        WHERE m.status='approved' AND m.is_deleted=0 
        ORDER BY m.downloads_count DESC LIMIT 10")->fetchAll();

    // Recent downloads (last 30 days)
    $recentDownloads = $pdo->query("SELECT d.downloaded_at, m.title, u.full_name 
        FROM downloads d 
        JOIN materials m ON d.material_id = m.id 
        JOIN users u ON d.user_id = u.id 
        ORDER BY d.downloaded_at DESC LIMIT 20")->fetchAll();

    // Users by role
    $roleData = $pdo->query("SELECT role, COUNT(*) as cnt FROM users GROUP BY role ORDER BY cnt DESC")->fetchAll();

    // Monthly uploads (last 6 months)
    $monthlyUploads = $pdo->query("SELECT DATE_FORMAT(created_at, '%Y-%m') as month, COUNT(*) as cnt 
        FROM materials WHERE status='approved' AND is_deleted=0 
        GROUP BY month ORDER BY month DESC LIMIT 6")->fetchAll();

} catch (PDOException $e) {
    $totalUsers=0; $totalMaterials=0; $totalDownloads=0; $totalReviews=0; $totalReports=0; $pendingCount=0;
    $catData=[]; $topMaterials=[]; $recentDownloads=[]; $roleData=[]; $monthlyUploads=[];
}
$generatedAt = date('F d, Y \a\t h:i A');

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
    <title>Reports - WMSU ARL Hub</title>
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
                    <h1 class="text-[28px] font-bold text-[#1A1A2E]">System Reports</h1>
                    <p class="text-[#4A4A5A] mt-1">Generated on <?php echo $generatedAt; ?></p>
                </div>
                <!-- Single Export Button with Dropdown -->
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
                    ['Total Users', $totalUsers, 'group', 'bg-blue-50 text-blue-600'],
                    ['Materials', $totalMaterials, 'library_books', 'bg-emerald-50 text-emerald-600'],
                    ['Downloads', $totalDownloads, 'download', 'bg-purple-50 text-purple-600'],
                    ['Reviews', $totalReviews, 'star', 'bg-amber-50 text-amber-600'],
                    ['Reports', $totalReports, 'flag', 'bg-red-50 text-red-600'],
                    ['Pending', $pendingCount, 'pending_actions', 'bg-orange-50 text-orange-600'],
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

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 mb-8">
                <!-- Materials by Category -->
                <div class="bg-white rounded-xl border border-black/[0.06] p-6">
                    <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide mb-4">Materials by Category</h3>
                    <div class="space-y-3">
                        <?php foreach ($catData as $cat): 
                            $pct = $totalMaterials > 0 ? round(($cat['cnt'] / $totalMaterials) * 100) : 0;
                        ?>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-semibold text-[#1A1A2E]"><?php echo htmlspecialchars($cat['category']); ?></span>
                                <span class="font-bold text-[#4A4A5A]"><?php echo $cat['cnt']; ?> (<?php echo $pct; ?>%)</span>
                            </div>
                            <div class="w-full bg-[#F4F4F6] rounded-full h-2">
                                <div class="bg-primary h-2 rounded-full transition-all" style="width:<?php echo $pct; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Users by Role -->
                <div class="bg-white rounded-xl border border-black/[0.06] p-6">
                    <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide mb-4">Users by Role</h3>
                    <div class="space-y-3">
                        <?php 
                        $roleColors = ['admin'=>'bg-red-500','faculty'=>'bg-blue-500','student'=>'bg-emerald-500'];
                        foreach ($roleData as $rd): 
                            $pct = $totalUsers > 0 ? round(($rd['cnt'] / $totalUsers) * 100) : 0;
                            $barColor = $roleColors[$rd['role']] ?? 'bg-gray-400';
                        ?>
                        <div>
                            <div class="flex justify-between text-xs mb-1">
                                <span class="font-semibold text-[#1A1A2E] capitalize"><?php echo $rd['role']; ?></span>
                                <span class="font-bold text-[#4A4A5A]"><?php echo $rd['cnt']; ?> (<?php echo $pct; ?>%)</span>
                            </div>
                            <div class="w-full bg-[#F4F4F6] rounded-full h-2">
                                <div class="<?php echo $barColor; ?> h-2 rounded-full" style="width:<?php echo $pct; ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Monthly Uploads -->
                    <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide mb-4 mt-8 pt-6 border-t border-[#F4F4F6]">Monthly Uploads (Last 6 Months)</h3>
                    <div class="space-y-2">
                        <?php foreach (array_reverse($monthlyUploads) as $mu): ?>
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[#4A4A5A]"><?php echo date('F Y', strtotime($mu['month'].'-01')); ?></span>
                            <span class="font-bold text-[#1A1A2E] bg-[#F4F4F6] px-2.5 py-1 rounded-lg"><?php echo $mu['cnt']; ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Top Downloaded Materials -->
            <div class="bg-white rounded-xl border border-black/[0.06] overflow-hidden mb-8">
                <div class="px-6 py-4 border-b border-[#F4F4F6]">
                    <h3 class="text-sm font-bold text-[#1A1A2E] uppercase tracking-wide">Top 10 Most Downloaded Materials</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm" id="topMaterialsTable">
                        <thead>
                            <tr class="bg-[#F9F9FB]">
                                <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">#</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Title</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Contributor</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Category</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Downloads</th>
                                <th class="text-left px-6 py-3 text-[10px] font-bold uppercase tracking-wider text-[#4A4A5A]">Published</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#F4F4F6]">
                            <?php foreach ($topMaterials as $i => $tm): ?>
                            <tr class="hover:bg-[#F9F9FB]">
                                <td class="px-6 py-3 font-bold text-[#9CA3AF]"><?php echo $i+1; ?></td>
                                <td class="px-6 py-3 font-semibold text-[#1A1A2E]"><?php echo htmlspecialchars($tm['title']); ?></td>
                                <td class="px-6 py-3 text-[#4A4A5A]"><?php echo htmlspecialchars($tm['full_name']); ?></td>
                                <td class="px-6 py-3"><span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-[#EEF2FF] text-[#4338CA] uppercase"><?php echo htmlspecialchars($tm['category']); ?></span></td>
                                <td class="px-6 py-3 font-bold text-primary"><?php echo number_format($tm['downloads_count']); ?></td>
                                <td class="px-6 py-3 text-[#4A4A5A] text-xs"><?php echo date('M d, Y', strtotime($tm['created_at'])); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
        <?php require_once '../includes/dashboard-footer.php'; ?>
    </main>
</div>

<!-- ── Report Preview Modal ── -->
<div id="previewModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
    <div class="bg-white rounded-2xl w-full max-w-3xl max-h-[90vh] flex flex-col shadow-2xl overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-[#F4F4F6] shrink-0">
            <div class="flex items-center gap-3">
                <span id="previewIcon" class="w-10 h-10 rounded-xl flex items-center justify-center"></span>
                <div>
                    <h3 class="text-sm font-bold text-[#1A1A2E]">Report Preview</h3>
                    <p id="previewFormatLabel" class="text-[10px] text-[#9CA3AF] font-semibold uppercase tracking-wider"></p>
                </div>
            </div>
            <button onclick="document.getElementById('previewModal').classList.add('hidden')" class="w-8 h-8 rounded-lg hover:bg-[#F4F4F6] flex items-center justify-center transition-colors">
                <span class="material-symbols-outlined text-[#9CA3AF] text-[20px]">close</span>
            </button>
        </div>
        <!-- Preview Content (scrollable) -->
        <div id="previewContent" class="flex-1 overflow-y-auto p-6" style="max-height:65vh;"></div>
        <!-- Modal Footer -->
        <div class="flex items-center justify-between px-6 py-4 border-t border-[#F4F4F6] bg-[#F9F9FB] shrink-0">
            <p class="text-[11px] text-[#9CA3AF]">This is a preview of your exported report.</p>
            <div class="flex gap-3">
                <button onclick="document.getElementById('previewModal').classList.add('hidden')" class="h-10 px-5 text-sm font-semibold text-[#4A4A5A] bg-white border border-[#E2E2E4] rounded-xl hover:bg-[#F4F4F6] transition-colors">Cancel</button>
                <button id="confirmDownloadBtn" class="h-10 px-6 text-sm font-bold text-white bg-[#1A1A2E] rounded-xl hover:bg-black transition-colors flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px]">download</span> Download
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
    title: 'WMSU ARL Hub — System Report',
    generated: '<?php echo $generatedAt; ?>',
    logoBase64: '<?php echo $logoBase64; ?>',
    summary: {
        'Total Users': '<?php echo number_format($totalUsers); ?>',
        'Approved Materials': '<?php echo number_format($totalMaterials); ?>',
        'Total Downloads': '<?php echo number_format($totalDownloads); ?>',
        'Total Reviews': '<?php echo number_format($totalReviews); ?>',
        'Total Reports': '<?php echo number_format($totalReports); ?>',
        'Pending Materials': '<?php echo number_format($pendingCount); ?>'
    },
    categories: <?php echo json_encode(array_map(fn($c) => [$c['category'], $c['cnt']], $catData)); ?>,
    topMaterials: <?php echo json_encode(array_map(fn($t,$i) => [$i+1, $t['title'], $t['full_name'], $t['category'], number_format($t['downloads_count']), date('M d, Y', strtotime($t['created_at']))], $topMaterials, array_keys($topMaterials))); ?>,
    roles: <?php echo json_encode(array_map(fn($r) => [ucfirst($r['role']), $r['cnt']], $roleData)); ?>,
    monthlyUploads: <?php echo json_encode(array_map(fn($m) => [date('F Y', strtotime($m['month'].'-01')), $m['cnt']], $monthlyUploads)); ?>
};

// ── Show Preview ──
function showPreview(format) {
    document.getElementById('exportDropdown').classList.add('hidden');
    const modal = document.getElementById('previewModal');
    const content = document.getElementById('previewContent');
    const icon = document.getElementById('previewIcon');
    const label = document.getElementById('previewFormatLabel');
    const btn = document.getElementById('confirmDownloadBtn');

    const formats = {
        pdf:  { label:'PDF Document', icon:'picture_as_pdf', color:'bg-red-50 text-red-600', fn: exportPDF },
        csv:  { label:'CSV Spreadsheet', icon:'table_chart', color:'bg-green-50 text-green-600', fn: exportCSV },
        docx: { label:'DOCX Document', icon:'description', color:'bg-blue-50 text-blue-600', fn: exportDOCX }
    };
    const f = formats[format];
    icon.className = 'w-10 h-10 rounded-xl flex items-center justify-center ' + f.color;
    icon.innerHTML = '<span class="material-symbols-outlined text-[20px]">' + f.icon + '</span>';
    label.textContent = f.label;

    // Build preview HTML
    let html = '<div style="font-family:Inter,sans-serif;">';
    // Branded header
    html += '<div style="background:#B81C2E;color:white;padding:20px 28px;border-radius:12px;margin-bottom:24px;display:flex;align-items:center;gap:20px;">';
    if (reportData.logoBase64) html += '<img src="' + reportData.logoBase64 + '" style="width:60px;height:60px;border-radius:50%;border:2px solid white;background:white;object-fit:cover;">';
    html += '<div>';
    html += '<div style="font-size:20px;font-weight:800;font-family:Plus Jakarta Sans,sans-serif;">WMSU ARL Hub</div>';
    html += '<div style="font-size:12px;opacity:0.9;margin-top:2px;">System Report</div>';
    html += '<div style="font-size:11px;opacity:0.75;margin-top:4px;">Generated: ' + reportData.generated + '</div>';
    html += '<div style="font-size:10px;opacity:0.6;margin-top:2px;">Western Mindanao State University — Academic Resource Library</div>';
    html += '</div></div>';

    // Summary table
    html += '<div style="font-size:13px;font-weight:700;color:#1A1A2E;margin-bottom:8px;">Summary Overview</div>';
    html += '<table style="width:100%;border-collapse:collapse;margin-bottom:20px;font-size:12px;">';
    html += '<tr><th style="background:#1A1A2E;color:white;padding:8px 12px;text-align:left;font-size:10px;text-transform:uppercase;">Metric</th><th style="background:#1A1A2E;color:white;padding:8px 12px;text-align:left;font-size:10px;text-transform:uppercase;">Value</th></tr>';
    Object.entries(reportData.summary).forEach(([k,v]) => {
        html += '<tr><td style="padding:8px 12px;border:1px solid #eee;">' + k + '</td><td style="padding:8px 12px;border:1px solid #eee;font-weight:600;">' + v + '</td></tr>';
    });
    html += '</table>';

    // Categories
    html += '<div style="font-size:13px;font-weight:700;color:#1A1A2E;margin-bottom:8px;">Materials by Category</div>';
    html += '<table style="width:100%;border-collapse:collapse;margin-bottom:20px;font-size:12px;">';
    html += '<tr><th style="background:#1A1A2E;color:white;padding:8px 12px;text-align:left;font-size:10px;">CATEGORY</th><th style="background:#1A1A2E;color:white;padding:8px 12px;text-align:left;font-size:10px;">COUNT</th></tr>';
    reportData.categories.forEach(r => {
        html += '<tr><td style="padding:8px 12px;border:1px solid #eee;">' + r[0] + '</td><td style="padding:8px 12px;border:1px solid #eee;">' + r[1] + '</td></tr>';
    });
    html += '</table>';

    // Top Materials
    html += '<div style="font-size:13px;font-weight:700;color:#1A1A2E;margin-bottom:8px;">Top 10 Most Downloaded Materials</div>';
    html += '<table style="width:100%;border-collapse:collapse;margin-bottom:20px;font-size:11px;">';
    html += '<tr><th style="background:#1A1A2E;color:white;padding:6px 8px;font-size:9px;">#</th><th style="background:#1A1A2E;color:white;padding:6px 8px;font-size:9px;">TITLE</th><th style="background:#1A1A2E;color:white;padding:6px 8px;font-size:9px;">CONTRIBUTOR</th><th style="background:#1A1A2E;color:white;padding:6px 8px;font-size:9px;">CATEGORY</th><th style="background:#1A1A2E;color:white;padding:6px 8px;font-size:9px;">DOWNLOADS</th><th style="background:#1A1A2E;color:white;padding:6px 8px;font-size:9px;">PUBLISHED</th></tr>';
    reportData.topMaterials.forEach(r => {
        html += '<tr>' + r.map(c => '<td style="padding:6px 8px;border:1px solid #eee;">' + c + '</td>').join('') + '</tr>';
    });
    html += '</table>';

    // Footer
    html += '<div style="text-align:center;color:#999;font-size:10px;padding-top:16px;border-top:1px solid #eee;margin-top:16px;">WMSU ARL Hub — Confidential System Report</div>';
    html += '</div>';

    content.innerHTML = html;
    btn.onclick = () => { f.fn(); modal.classList.add('hidden'); };
    modal.classList.remove('hidden');
}

// ── PDF Export ──
function exportPDF() {
    try {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('p', 'mm', 'a4');
        const pageW = doc.internal.pageSize.getWidth();
        let y = 15;
        doc.setFillColor(184, 28, 46); doc.rect(0, 0, pageW, 35, 'F');
        doc.setTextColor(255,255,255); 
        if (reportData.logoBase64) {
            const base64Data = reportData.logoBase64.includes(',') ? reportData.logoBase64.split(',')[1] : reportData.logoBase64;
            doc.addImage(base64Data, 'JPEG', 14, 7, 20, 20);
            doc.setFontSize(18); doc.setFont(undefined, 'bold');
            doc.text('WMSU ARL Hub', 40, 14); doc.setFontSize(10); doc.setFont(undefined, 'normal');
            doc.text('System Report', 40, 21); doc.setFontSize(8);
            doc.text('Generated: ' + reportData.generated, 40, 27);
            doc.text('Western Mindanao State University — Academic Resource Library', pageW - 14, 27, {align:'right'}); 
        } else {
            doc.setFontSize(18); doc.setFont(undefined, 'bold');
            doc.text('WMSU ARL Hub', 14, 14); doc.setFontSize(10); doc.setFont(undefined, 'normal');
            doc.text('System Report', 14, 21); doc.setFontSize(8);
            doc.text('Generated: ' + reportData.generated, 14, 27);
            doc.text('Western Mindanao State University — Academic Resource Library', pageW - 14, 27, {align:'right'}); 
        }
        y = 44;
        doc.setTextColor(26,26,46); doc.setFontSize(12); doc.setFont(undefined, 'bold');
        doc.text('Summary Overview', 14, y); y += 8;
        doc.autoTable({ startY: y, head: [['Metric','Value']], body: Object.entries(reportData.summary), theme: 'grid', headStyles: { fillColor: [26,26,46], fontSize: 8 }, styles: { fontSize: 9 }, margin: {left:14, right:14} });
        y = doc.lastAutoTable.finalY + 12;
        
        if (reportData.categories && reportData.categories.length > 0) {
            doc.setFontSize(12); doc.setFont(undefined, 'bold'); doc.text('Materials by Category', 14, y); y += 8;
            doc.autoTable({ startY: y, head: [['Category','Count']], body: reportData.categories, theme: 'grid', headStyles: { fillColor: [26,26,46], fontSize: 8 }, styles: { fontSize: 9 }, margin: {left:14, right:14} });
            y = doc.lastAutoTable.finalY + 12;
        }
        
        if (reportData.topMaterials && reportData.topMaterials.length > 0) {
            if (y > 220) { doc.addPage(); y = 15; }
            doc.setFontSize(12); doc.setFont(undefined, 'bold'); doc.text('Top 10 Most Downloaded Materials', 14, y); y += 8;
            doc.autoTable({ startY: y, head: [['#','Title','Contributor','Category','Downloads','Published']], body: reportData.topMaterials, theme: 'grid', headStyles: { fillColor: [26,26,46], fontSize: 7 }, styles: { fontSize: 7 }, margin: {left:14, right:14}, columnStyles: {1:{cellWidth:50}} });
        }
        
        const tp = doc.internal.getNumberOfPages();
        for (let i = 1; i <= tp; i++) { doc.setPage(i); doc.setFontSize(7); doc.setTextColor(150); doc.text('WMSU ARL Hub — Confidential System Report — Page ' + i + ' of ' + tp, pageW/2, doc.internal.pageSize.getHeight() - 8, {align:'center'}); }
        doc.save('WMSU_ARL_System_Report_' + new Date().toISOString().slice(0,10) + '.pdf');
    } catch (e) {
        console.error("PDF Generation Error: ", e);
        alert("Failed to generate PDF. Check console for details.");
    }
}

// ── CSV Export ──
function exportCSV() {
    let csv = 'WMSU ARL Hub - System Report\nGenerated: ' + reportData.generated + '\n\nSUMMARY\nMetric,Value\n';
    Object.entries(reportData.summary).forEach(([k,v]) => csv += `"${k}","${v}"\n`);
    csv += '\nMATERIALS BY CATEGORY\nCategory,Count\n';
    reportData.categories.forEach(r => csv += `"${r[0]}","${r[1]}"\n`);
    csv += '\nTOP 10 DOWNLOADED MATERIALS\n#,Title,Contributor,Category,Downloads,Published\n';
    reportData.topMaterials.forEach(r => csv += r.map(c => `"${c}"`).join(',') + '\n');
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'WMSU_ARL_System_Report_' + new Date().toISOString().slice(0,10) + '.csv'; a.click();
}

// ── DOCX Export ──
function exportDOCX() {
    let html = `<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="utf-8"><style>body{font-family:Calibri,sans-serif;color:#1A1A2E;padding:20px;}.header{background:#B81C2E;color:white;padding:20px 30px;margin:-20px -20px 30px -20px;display:flex;align-items:center;gap:20px;}.header h1{margin:0;font-size:22px;}.header p{margin:4px 0 0;font-size:11px;opacity:0.9;}table{border-collapse:collapse;width:100%;margin:10px 0 25px;}th,td{border:1px solid #ddd;padding:8px;text-align:left;font-size:11px;}th{background:#1A1A2E;color:white;font-size:10px;text-transform:uppercase;}h2{color:#1A1A2E;font-size:14px;border-bottom:2px solid #B81C2E;padding-bottom:5px;margin-top:25px;}.footer{margin-top:40px;padding-top:15px;border-top:1px solid #ddd;font-size:9px;color:#999;text-align:center;}</style></head><body><div class="header">`;
    if (reportData.logoBase64) html += `<img src="${reportData.logoBase64}" width="50" height="50" style="border-radius:50%;border:2px solid white;">`;
    html += `<div><h1>WMSU ARL Hub</h1><p>System Report — ${reportData.generated}</p><p>Western Mindanao State University — Academic Resource Library</p></div></div><h2>Summary Overview</h2><table><tr><th>Metric</th><th>Value</th></tr>`;
    Object.entries(reportData.summary).forEach(([k,v]) => html += `<tr><td>${k}</td><td><strong>${v}</strong></td></tr>`);
    html += `</table><h2>Materials by Category</h2><table><tr><th>Category</th><th>Count</th></tr>`;
    reportData.categories.forEach(r => html += `<tr><td>${r[0]}</td><td>${r[1]}</td></tr>`);
    html += `</table><h2>Top 10 Most Downloaded Materials</h2><table><tr><th>#</th><th>Title</th><th>Contributor</th><th>Category</th><th>Downloads</th><th>Published</th></tr>`;
    reportData.topMaterials.forEach(r => html += `<tr>${r.map(c=>`<td>${c}</td>`).join('')}</tr>`);
    html += `</table><div class="footer">WMSU ARL Hub — Confidential System Report</div></body></html>`;
    const blob = new Blob(['\ufeff'+html], {type:'application/msword'});
    const a = document.createElement('a'); a.href = URL.createObjectURL(blob);
    a.download = 'WMSU_ARL_System_Report_' + new Date().toISOString().slice(0,10) + '.doc'; a.click();
}
</script>
</body>
</html>

