<?php
/**
 * WMSU ARL Hub: User Help Center
 * Guides and FAQs for Students and Faculty
 */
require_once '../config/auth.php';
checkAuth(); // All authenticated users

$role = $_SESSION['user_role'] ?? 'student';

$helpTopics = [
    [
        'id' => 'getting-started',
        'icon' => 'rocket_launch',
        'color' => '#6366F1',
        'bg' => '#EEF2FF',
        'title' => 'Getting Started',
        'desc' => 'Overview of the WMSU ARL Hub and basic navigation.',
        'faqs' => [
            [
                'q' => 'What is the WMSU ARL Hub?',
                'a' => 'The WMSU Academic Resource Library (ARL) Hub is a centralized platform for discovering, sharing, and reviewing academic materials such as research papers, study modules, handouts, and previous exams.'
            ],
            [
                'q' => 'How do I find materials?',
                'a' => 'Click "Browse Materials" in the sidebar. You can use the search bar to find specific topics, or use the filters on the side to narrow down by category (e.g., Thesis, Modules) or Year Level.'
            ],
            [
                'q' => 'How do I update my profile?',
                'a' => 'Go to "My Profile" from the sidebar. You can update your display name, bio, and change your password. Note that your WMSU email cannot be changed once registered.'
            ],
        ]
    ],
    [
        'id' => 'uploading',
        'icon' => 'cloud_upload',
        'color' => '#10B981',
        'bg' => '#ECFDF5',
        'title' => 'Uploading Materials',
        'desc' => 'How to share your work with the WMSU community.',
        'faqs' => [
            [
                'q' => 'How do I upload a document?',
                'a' => 'Click "Upload Material" in the sidebar. Fill in the required title, category, and description. You can drag and drop your files into the upload zone or click to browse. Supported formats include PDF, DOCX, PPTX, and images. The maximum total file size is 40MB.'
            ],
            [
                'q' => 'What happens after I upload?',
                'a' => ($role === 'faculty') 
                    ? 'As a faculty member, your uploads are considered "Official" and bypass standard student moderation, though they are still logged for system accountability.'
                    : 'Your material enters a "Pending" status. Our moderators will review it to ensure it meets academic guidelines. Once approved, you will receive a notification and it will be visible to everyone.'
            ],
            [
                'q' => 'Can I upload multiple files at once?',
                'a' => 'Yes! The upload interface supports multiple files. You can click to select multiple files, or iteratively drag and drop more files into the drop zone before publishing.'
            ],
            [
                'q' => 'Why was my material rejected?',
                'a' => 'Materials may be rejected if they contain inappropriate content, violate copyright, have corrupted files, or do not belong in an academic repository. You will receive a notification detailing the rejection.'
            ],
        ]
    ],
    [
        'id' => 'reviews',
        'icon' => 'rate_review',
        'color' => '#F59E0B',
        'bg' => '#FFFBEB',
        'title' => 'Reviews & Feedback',
        'desc' => 'Interacting with published materials.',
        'faqs' => [
            [
                'q' => 'How do I review a material?',
                'a' => 'Open any published material and scroll to the "Reviews & Discussion" section. Select a star rating (1-5) and write your feedback. Note that you can only submit one review per material, but you can edit it later.'
            ],
            [
                'q' => 'How do I edit my existing review?',
                'a' => 'If you have already reviewed a material, the review form will display your current rating and comment. Simply change the rating or text and click "Update Review" to save your changes.'
            ],
            [
                'q' => 'What if a material has incorrect or plagiarized information?',
                'a' => 'You can report it. On the material\'s detail page, click the red "Report" button (flag icon). Provide a reason for the report. Administrators will review the material and take appropriate action.'
            ],
        ]
    ],
    [
        'id' => 'account',
        'icon' => 'manage_accounts',
        'color' => '#B81C2E',
        'bg' => '#FEF2F2',
        'title' => 'Account & Security',
        'desc' => 'Managing your login credentials and personal data.',
        'faqs' => [
            [
                'q' => 'I forgot my password, what do I do?',
                'a' => 'On the login page, click "Forgot Password". Enter your WMSU email address, and the system will send a 6-digit verification code. Enter this code to securely reset your password.'
            ],
            [
                'q' => 'Can I change my registered email?',
                'a' => 'No, the ARL Hub strictly requires your @wmsu.edu.ph email for authentication and accountability. If you lose access to your email, contact the WMSU IT Services helpdesk.'
            ],
            [
                'q' => 'What does it mean if my account is banned?',
                'a' => 'Administrators may ban accounts that repeatedly violate community guidelines (e.g., spamming, uploading inappropriate content). If you believe this is a mistake, contact IT support.'
            ],
        ]
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Help Center - WMSU ARL Hub</title>
    <meta name="description" content="Help Center for WMSU ARL Hub — find guides, FAQs, and troubleshooting resources.">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>tailwind.config = { theme: { extend: { colors: { primary: '#B81C2E' } } } }</script>
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F4F6; }
        h1, h2, h3, h4, .headline { font-family: 'Plus Jakarta Sans', sans-serif; }
        .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; vertical-align: middle; }
        .faq-answer { max-height: 0; overflow: hidden; transition: max-height 0.35s cubic-bezier(0.4, 0, 0.2, 1), padding 0.2s; }
        .faq-answer.open { max-height: 400px; }
        .faq-icon { transition: transform 0.3s ease; flex-shrink: 0; }
        .faq-item.open .faq-icon { transform: rotate(45deg); }
        .faq-item.open > button { color: #B81C2E; }
        .topic-card { transition: box-shadow 0.2s, transform 0.2s; }
        .topic-card:hover { box-shadow: 0 12px 32px rgba(0, 0, 0, 0.08); transform: translateY(-2px); }
        .cat-btn.active { background: #FEF2F2; color: #B81C2E; border-color: #FECACA; font-weight: 700; }
        mark { background: #FFF3CD; color: inherit; border-radius: 2px; }
        html { scroll-behavior: smooth; }
    </style>
</head>
<body class="text-[#1A1A2E]">

    <?php require_once '../includes/dashboard-nav.php'; ?>
    
    <div class="flex">
        <?php require_once '../includes/sidebar.php'; ?>

        <main class="flex-1 ml-[240px] pt-16 min-h-screen bg-[#F4F4F6]">
            <div class="max-w-[1000px] mx-auto px-8 py-8">

                <!-- ── Hero Header ── -->
                <div class="bg-[#B81C2E] rounded-2xl px-10 py-10 mb-8 flex flex-col md:flex-row items-center justify-between gap-8 relative overflow-hidden">
                    <div class="relative z-10">
                        <div class="flex items-center gap-2 mb-3">
                            <span class="material-symbols-outlined text-white/80 text-[22px]">help</span>
                            <span class="text-white/80 text-sm font-semibold uppercase tracking-wider">Help Center</span>
                        </div>
                        <h1 class="headline text-[30px] font-bold text-white leading-tight">How can we help you?</h1>
                        <p class="text-white/80 mt-2 text-sm max-w-md">Search guides, FAQs, and troubleshooting resources for the WMSU ARL Hub.</p>
                    </div>
                    <!-- Search -->
                    <div class="relative w-full max-w-sm z-10 flex-shrink-0">
                        <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-[#848494] text-[20px]">search</span>
                        <input type="text" id="helpSearch" placeholder="Search topics, questions..."
                            class="w-full pl-12 pr-4 py-3.5 bg-white border border-transparent rounded-xl text-sm font-medium focus:outline-none focus:ring-2 focus:ring-[#B81C2E] transition-all shadow-lg"
                            autocomplete="off">
                        <div id="searchEmpty" class="hidden absolute left-0 top-full mt-2 bg-white rounded-xl border border-black/10 px-5 py-4 w-full shadow-xl z-50">
                            <p class="text-sm text-[#848494]">No results found. Try a different keyword.</p>
                        </div>
                    </div>
                    <!-- Background deco -->
                    <span class="material-symbols-outlined text-[200px] text-white/[0.05] absolute -right-8 -bottom-10 select-none">support_agent</span>
                </div>

                <!-- ── Category Nav Pills ── -->
                <div class="flex flex-wrap gap-2 mb-8" id="catNav">
                    <button onclick="filterCat('all')" data-cat="all" class="cat-btn active px-4 py-2 rounded-xl text-sm font-semibold border border-black/10 bg-white text-[#1A1A2E] transition-all">All Topics</button>
                    <?php foreach ($helpTopics as $t): ?>
                        <button onclick="filterCat('<?php echo $t['id']; ?>')" data-cat="<?php echo $t['id']; ?>" class="cat-btn px-4 py-2 rounded-xl text-sm font-semibold border border-black/10 bg-white text-[#4A4A5A] hover:border-[#B81C2E] hover:text-[#B81C2E] transition-all">
                            <?php echo htmlspecialchars($t['title']); ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- ── Topics Grid ── -->
                <div id="topicsGrid" class="space-y-5 mb-12">
                    <?php foreach ($helpTopics as $t): ?>
                        <div class="topic-card bg-white rounded-2xl border border-black/[0.06]" data-category="<?php echo $t['id']; ?>" id="section-<?php echo $t['id']; ?>">
                            <div class="flex items-center gap-5 px-8 py-6 border-b border-black/[0.05]">
                                <div class="w-12 h-12 rounded-xl flex items-center justify-center flex-shrink-0" style="background:<?php echo $t['bg']; ?>">
                                    <span class="material-symbols-outlined text-[22px]" style="color:<?php echo $t['color']; ?>"><?php echo $t['icon']; ?></span>
                                </div>
                                <div class="flex-1">
                                    <h2 class="headline text-[17px] font-bold text-[#1A1A2E]"><?php echo htmlspecialchars($t['title']); ?></h2>
                                    <p class="text-[12px] text-[#848494] mt-0.5"><?php echo htmlspecialchars($t['desc']); ?></p>
                                </div>
                                <span class="text-[11px] font-bold text-[#848494] bg-[#F4F4F6] px-3 py-1 rounded-full"><?php echo count($t['faqs']); ?> articles</span>
                            </div>
                            <div class="divide-y divide-black/[0.04]" id="faqs-<?php echo $t['id']; ?>">
                                <?php foreach ($t['faqs'] as $fi => $faq): $faqId = $t['id'] . '-' . $fi; ?>
                                    <div class="faq-item px-8" data-question="<?php echo strtolower(htmlspecialchars($faq['q'] . ' ' . $faq['a'])); ?>">
                                        <button onclick="toggleFaq('<?php echo $faqId; ?>')" class="w-full flex items-center justify-between gap-4 py-4 text-left text-[14px] font-semibold text-[#1A1A2E] hover:text-[#B81C2E] transition-colors">
                                            <span class="faq-q-text"><?php echo htmlspecialchars($faq['q']); ?></span>
                                            <span class="material-symbols-outlined faq-icon text-[#C7C7D1] text-[20px]">add</span>
                                        </button>
                                        <div id="faq-<?php echo $faqId; ?>" class="faq-answer pb-0">
                                            <p class="text-[13px] text-[#4A4A5A] leading-relaxed pb-5 faq-a-text"><?php echo htmlspecialchars($faq['a']); ?></p>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div id="noResults" class="hidden bg-white rounded-2xl border border-black/[0.06] p-16 text-center">
                        <span class="material-symbols-outlined text-[56px] text-[#D1D1D9] block mb-4">search_off</span>
                        <h3 class="headline text-lg font-bold text-[#1A1A2E] mb-2">No results found</h3>
                        <p class="text-[#848494] text-sm">Try a different search term, or browse all topics above.</p>
                    </div>
                </div>

                <!-- ── Still Need Help Banner ── -->
                <div class="bg-white rounded-2xl border border-black/[0.06] p-8 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div>
                        <h3 class="headline text-[18px] font-bold text-[#1A1A2E] mb-1">Still need help?</h3>
                        <p class="text-[#4A4A5A] text-sm">Our support team is available to assist you with any technical issues.</p>
                    </div>
                    <a href="mailto:itsupport@wmsu.edu.ph" class="flex-shrink-0 bg-[#F4F4F6] text-[#1A1A2E] px-6 py-3 rounded-xl font-bold text-sm hover:bg-[#E2E2E4] transition-colors inline-flex items-center gap-2 border border-black/[0.05]">
                        <span class="material-symbols-outlined text-[18px]">mail</span> Contact Support
                    </a>
                </div>

            </div>
            <?php require_once '../includes/dashboard-footer.php'; ?>
        </main>
    </div>

    <script>
        function toggleFaq(id) {
            const answer = document.getElementById('faq-' + id);
            const faqItem = answer.closest('.faq-item');
            const allFaqs = faqItem.closest('.divide-y').querySelectorAll('.faq-item');
            allFaqs.forEach(item => {
                if (item !== faqItem) {
                    item.classList.remove('open');
                    item.querySelector('.faq-answer').classList.remove('open');
                }
            });
            faqItem.classList.toggle('open');
            answer.classList.toggle('open');
        }

        function filterCat(cat) {
            document.querySelectorAll('.cat-btn').forEach(btn => btn.classList.toggle('active', btn.dataset.cat === cat));
            document.querySelectorAll('[data-category]').forEach(card => {
                if (cat === 'all' || card.dataset.category === cat) {
                    card.style.display = '';
                    card.style.opacity = '0';
                    card.style.transform = 'translateY(8px)';
                    setTimeout(() => {
                        card.style.transition = 'opacity 0.25s, transform 0.25s';
                        card.style.opacity = '1';
                        card.style.transform = 'translateY(0)';
                    }, 10);
                } else {
                    card.style.display = 'none';
                }
            });
            if (cat !== 'all') {
                const target = document.getElementById('section-' + cat);
                if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        const searchInput = document.getElementById('helpSearch');
        searchInput.addEventListener('input', function () {
            const query = this.value.trim().toLowerCase();
            const cards = document.querySelectorAll('[data-category]');
            let anyVisible = false;

            document.querySelectorAll('.cat-btn').forEach(btn => btn.classList.remove('active'));
            document.querySelector('.cat-btn[data-cat="all"]').classList.add('active');

            cards.forEach(card => {
                if (!query) {
                    card.style.display = '';
                    const faqItems = card.querySelectorAll('.faq-item');
                    faqItems.forEach(fi => fi.style.display = '');
                    restoreText(card);
                    anyVisible = true;
                    return;
                }

                const faqItems = card.querySelectorAll('.faq-item');
                let cardHasMatch = false;

                faqItems.forEach(item => {
                    const question = item.querySelector('.faq-q-text');
                    const answer = item.querySelector('.faq-a-text');
                    const qText = question.textContent.toLowerCase();
                    const aText = answer.textContent.toLowerCase();

                    if (qText.includes(query) || aText.includes(query)) {
                        item.style.display = '';
                        cardHasMatch = true;
                        anyVisible = true;
                        const faqId = item.querySelector('.faq-answer').id.replace('faq-', '');
                        item.classList.add('open');
                        item.querySelector('.faq-answer').classList.add('open');
                        highlightText(question, query);
                        highlightText(answer, query);
                    } else {
                        item.style.display = 'none';
                        item.classList.remove('open');
                        item.querySelector('.faq-answer').classList.remove('open');
                    }
                });

                card.style.display = cardHasMatch ? '' : 'none';
            });
            document.getElementById('noResults').style.display = anyVisible ? 'none' : '';
        });

        function highlightText(el, query) {
            const orig = el.dataset.orig || el.textContent;
            el.dataset.orig = orig;
            if (!query) { el.innerHTML = orig; return; }
            const escaped = query.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
            el.innerHTML = orig.replace(new RegExp(`(${escaped})`, 'gi'), '<mark>$1</mark>');
        }

        function restoreText(card) {
            card.querySelectorAll('.faq-q-text[data-orig], .faq-a-text[data-orig]').forEach(el => {
                el.innerHTML = el.dataset.orig;
            });
        }

        searchInput.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                searchInput.value = '';
                searchInput.dispatchEvent(new Event('input'));
            }
        });
    </script>
</body>
</html>
