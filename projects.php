<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// جلب إعدادات الموقع
$settings = [
    'site_name' => 'مشاريع كلية الذكاء الاصطناعي',
    'contact_email' => 'info@ai.kfs.edu.eg'
];
try {
    $stmt = $pdo->query("SELECT * FROM site_settings LIMIT 1");
    if ($stmt->rowCount() > 0) {
        $settings = $stmt->fetch();
    }
} catch (PDOException $e) {
    // تجاهل الخطأ
}

// ------------------------------------------------------------------
// معالجة البحث والفلترة (Search & Filters)
// ------------------------------------------------------------------
$whereClause = "WHERE status = 'approved'";
$params = [];

// 1. فلتر البحث بالاسم
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';
if (!empty($search_query)) {
    $whereClause .= " AND title LIKE :search";
    $params['search'] = "%{$search_query}%";
}

// 2. فلتر نوع المشروع
$type_filter = isset($_GET['type']) ? $_GET['type'] : '';
if (in_array($type_filter, ['software', 'hardware', 'mixed'])) {
    $whereClause .= " AND project_type = :type";
    $params['type'] = $type_filter;
}

// 3. فلتر المشاريع الفائزة فقط
$winners_only = isset($_GET['winners_only']) ? 1 : 0;
if ($winners_only) {
    $whereClause .= " AND is_winner = 1";
}

// جلب المشاريع بناءً على الفلاتر
$projects = [];
try {
    $sql = "SELECT * FROM projects $whereClause ORDER BY is_winner DESC, created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $projects = $stmt->fetchAll();
} catch (PDOException $e) {
    // تجاهل الخطأ مؤقتاً
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $t['dir'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['nav_projects'] ?> - <?= htmlspecialchars($settings['site_name']) ?></title>
    
    <!-- خطوط جوجل -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- AOS Animation -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- إعدادات Tailwind -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Tajawal', 'sans-serif'] },
                    colors: {
                        brand: {
                            50: '#f0f9ff', 100: '#e0f2fe', 500: '#0ea5e9',
                            600: '#0284c7', 900: '#0c4a6e', dark: '#0f172a', accent: '#8b5cf6'
                        }
                    }
                }
            }
        }
    </script>

    <style>
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        /* تعديل شكل الـ Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #0ea5e9; border-radius: 10px; }
    </style>
</head>
<body class="bg-brand-dark text-slate-200 font-sans min-h-screen flex flex-col">

    <!-- Canvas for AI Background Animation -->
    <canvas id="ai-canvas" class="fixed inset-0 z-[-1] pointer-events-none opacity-60"></canvas>

    <!-- Navbar (نفس الموجود في الرئيسية) -->
    <nav class="fixed w-full z-50 glass transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <div class="flex-shrink-0 flex items-center gap-3">
                    <!-- لوجو الكلية -->
                    <img src="assets/main/kfs.png" alt="KFS" class="w-10 h-10 object-contain">
                    <span class="font-bold text-xl md:text-2xl text-white tracking-wide">FCAI <span class="text-brand-500">KFS</span></span>
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-4 space-x-reverse">
                        <a href="index.php" class="text-slate-300 hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_home'] ?></a>
                        <a href="index.php#about" class="text-slate-300 hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_about'] ?></a>
                        <a href="projects.php" class="text-white hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_projects'] ?></a>
                    </div>
                </div>
                <div class="flex items-center gap-4">
                    <!-- Language Switcher -->
                    <div class="relative group">
                        <button class="flex items-center gap-2 glass text-white px-4 py-2 rounded-xl text-sm font-bold hover:bg-white/10 transition-all border border-white/10">
                            <i class="fa-solid fa-globe text-brand-500"></i>
                            <span><?= $t['lang_name'] ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] opacity-50"></i>
                        </button>
                        <div class="absolute left-0 mt-2 w-32 glass rounded-xl overflow-hidden opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all z-[60] border border-white/10 shadow-2xl">
                            <a href="?lang=ar" class="block px-4 py-2 text-sm text-white hover:bg-brand-500 transition-colors">العربية</a>
                            <a href="?lang=en" class="block px-4 py-2 text-sm text-white hover:bg-brand-500 transition-colors">English</a>
                            <a href="?lang=de" class="block px-4 py-2 text-sm text-white hover:bg-brand-500 transition-colors">Deutsch</a>
                        </div>
                    </div>
                    <!-- زر إضافة مشروع -->
                    <a href="submit_project.php" class="bg-gradient-to-r from-brand-500 to-brand-accent text-white px-5 py-2.5 rounded-xl text-sm font-bold shadow-lg hover:shadow-brand-500/50 transition-all transform hover:-translate-y-1 inline-flex items-center gap-2">
                        <i class="fa-solid fa-plus"></i> <?= $t['nav_submit'] ?>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Page Header -->
    <header class="pt-32 pb-16 relative overflow-hidden bg-transparent">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center" data-aos="fade-up">
            <h1 class="text-4xl md:text-5xl font-black text-white mb-4"><?= $t['search_title'] ?></h1>
            <p class="text-slate-400 text-lg max-w-2xl mx-auto"><?= $t['search_subtitle'] ?></p>
        </div>
    </header>

    <!-- Main Content -->
    <main class="flex-grow py-12 relative">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            
            <!-- Filters Section -->
            <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 mb-10 shadow-lg" data-aos="fade-up" data-aos-delay="100">
                <form action="projects.php" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                    
                    <!-- مربع البحث -->
                    <div class="flex-1 w-full">
                        <label for="search" class="block text-sm font-medium text-slate-400 mb-2"><?= $t['search_label'] ?></label>
                        <div class="relative">
                            <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none">
                                <i class="fa-solid fa-search text-slate-500"></i>
                            </div>
                            <input type="text" name="search" id="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="<?= $t['search_placeholder'] ?>" class="block w-full pr-10 bg-slate-900 border border-slate-700 rounded-lg py-2.5 text-white placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition">
                        </div>
                    </div>

                    <!-- نوع المشروع -->
                    <div class="w-full md:w-48">
                        <label for="type" class="block text-sm font-medium text-slate-400 mb-2"><?= $t['search_type'] ?></label>
                        <select name="type" id="type" class="block w-full bg-slate-900 border border-slate-700 rounded-lg py-2.5 px-3 text-white focus:outline-none focus:ring-2 focus:ring-brand-500 focus:border-transparent transition appearance-none">
                            <option value=""><?= $t['search_all'] ?></option>
                            <option value="software" <?= $type_filter == 'software' ? 'selected' : '' ?>><?= $t['projects_type_software'] ?></option>
                            <option value="hardware" <?= $type_filter == 'hardware' ? 'selected' : '' ?>><?= $t['projects_type_hardware'] ?></option>
                            <option value="mixed" <?= $type_filter == 'mixed' ? 'selected' : '' ?>><?= $t['projects_type_mixed'] ?></option>
                        </select>
                    </div>

                    <!-- المشاريع الفائزة فقط -->
                    <div class="w-full md:w-auto flex items-center h-[42px] px-2">
                        <label class="flex items-center gap-2 cursor-pointer text-slate-300 hover:text-white transition">
                            <input type="checkbox" name="winners_only" value="1" <?= $winners_only ? 'checked' : '' ?> class="w-5 h-5 rounded border-slate-700 bg-slate-900 text-brand-500 focus:ring-brand-500 focus:ring-offset-slate-800">
                            <span><?= $t['search_winners'] ?></span>
                        </label>
                    </div>

                    <!-- زر البحث -->
                    <div class="w-full md:w-auto">
                        <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white px-6 py-2.5 rounded-lg font-bold transition shadow-lg hover:shadow-brand-500/50 flex items-center justify-center gap-2">
                            <?= $t['search_filter_btn'] ?> <i class="fa-solid fa-filter"></i>
                        </button>
                    </div>
                    
                    <!-- زر إعادة الضبط -->
                    <?php if (!empty($_GET)): ?>
                    <div class="w-full md:w-auto">
                        <a href="projects.php" class="w-full flex items-center justify-center bg-slate-700 hover:bg-slate-600 text-white px-4 py-2.5 rounded-lg font-medium transition tooltip" title="إلغاء الفلاتر">
                            <i class="fa-solid fa-rotate-right"></i>
                        </a>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Projects Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($projects)): ?>
                    <div class="col-span-full bg-slate-800/50 rounded-2xl border border-slate-700/50 p-12 text-center" data-aos="fade-in">
                        <i class="fa-solid fa-box-open text-6xl text-slate-600 mb-4"></i>
                        <h3 class="text-2xl text-slate-300 font-bold mb-2"><?= $t['search_no_results'] ?></h3>
                        <p class="text-slate-500"><?= $t['search_no_results_desc'] ?></p>
                        <a href="projects.php" class="inline-block mt-6 text-brand-500 hover:text-brand-400 font-bold underline"><?= $t['projects_view_all'] ?></a>
                    </div>
                <?php else: ?>
                    <?php foreach ($projects as $index => $project): ?>
                        <!-- كارت المشروع (متطابق مع الرئيسية) -->
                        <div class="bg-slate-800 rounded-2xl overflow-hidden border border-slate-700 hover:border-brand-500/50 transition-all duration-300 transform hover:-translate-y-2 hover:shadow-2xl hover:shadow-brand-500/20 relative group" data-aos="fade-up" data-aos-delay="<?= ($index % 3) * 100 ?>">
                            
                            <?php if ($project['is_winner']): ?>
                            <div class="absolute top-4 right-4 z-10 bg-gradient-to-r from-yellow-400 to-yellow-600 text-white text-xs font-bold px-3 py-1 rounded-full shadow-lg flex items-center gap-1">
                                <i class="fa-solid fa-trophy"></i>
                                <?= htmlspecialchars($project['competition_rank'] ?: $t['projects_winner']) ?>
                            </div>
                            <?php endif; ?>

                            <div class="absolute top-4 left-4 z-10 bg-slate-900/80 backdrop-blur-sm border border-slate-700 text-white text-xs font-bold px-2 py-1 rounded-md flex items-center gap-1">
                                <?php if($project['project_type'] == 'software'): ?>
                                    <i class="fa-solid fa-code text-blue-400"></i> <?= $t['projects_type_software'] ?>
                                <?php elseif($project['project_type'] == 'hardware'): ?>
                                    <i class="fa-solid fa-microchip text-green-400"></i> <?= $t['projects_type_hardware'] ?>
                                <?php else: ?>
                                    <i class="fa-solid fa-layer-group text-purple-400"></i> <?= $t['projects_type_mixed'] ?>
                                <?php endif; ?>
                            </div>

                            <div class="relative h-56 overflow-hidden">
                                <img src="<?= htmlspecialchars($project['main_image']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" onerror="this.src='https://images.unsplash.com/photo-1555949963-aa79dcee981c?q=80&w=800&auto=format&fit=crop';">
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-slate-900/40 to-transparent opacity-90"></div>
                            </div>
                            
                            <div class="p-6 relative -mt-6">
                                <h3 class="text-xl font-bold text-white mb-3 line-clamp-1 hover:text-brand-400 transition">
                                    <a href="project.php?id=<?= $project['id'] ?>"><?= htmlspecialchars($project['title']) ?></a>
                                </h3>
                                <p class="text-slate-400 text-sm mb-4 line-clamp-3 leading-relaxed">
                                    <?= htmlspecialchars($project['description']) ?>
                                </p>
                                
                                <div class="flex items-center justify-between border-t border-slate-700 pt-4 mt-4">
                                    <div class="flex items-center gap-2 text-sm text-slate-300">
                                        <div class="w-8 h-8 rounded-full bg-slate-700 flex items-center justify-center">
                                            <i class="fa-solid fa-user-graduate text-xs"></i>
                                        </div>
                                        <span class="truncate w-24" title="<?= htmlspecialchars($project['team_name'] ?: $project['submitter_name']) ?>">
                                            <?= htmlspecialchars($project['team_name'] ?: $project['submitter_name']) ?>
                                        </span>
                                    </div>
                                    <a href="project.php?id=<?= $project['id'] ?>" class="text-brand-500 hover:text-brand-400 text-sm font-medium flex items-center gap-1 bg-brand-500/10 px-3 py-1.5 rounded-full transition hover:bg-brand-500/20">
                                        <?= $t['projects_details'] ?> <i class="fa-solid fa-chevron-left text-xs rtl:rotate-180"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- إحصائية بسيطة -->
            <?php if (!empty($projects)): ?>
            <div class="text-center mt-12 text-slate-500 text-sm">
                <?= $t['search_found_count'] ?> <span class="font-bold text-brand-500"><?= count($projects) ?></span> <?= $t['search_projects_unit'] ?>.
            </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Footer -->
    <footer class="glass pt-16 pb-8 border-t border-slate-800 mt-auto relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-12">
                <div>
                    <div class="flex items-center gap-3 mb-4">
                        <img src="assets/main/kfs.png" alt="KFS" class="w-8 h-8 object-contain inline-block">
                        <span class="font-bold text-xl text-white">FCAI KFS</span>
                    </div>
                    <p class="text-slate-400 text-sm leading-relaxed mb-6">
                        <?= $t['footer_desc'] ?>
                    </p>
                    <div class="flex gap-4">
                        <a href="<?= htmlspecialchars($settings['facebook_link'] ?? '#') ?>" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-slate-600 hover:text-white transition"><i class="fa-brands fa-facebook-f"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-slate-600 hover:text-white transition"><i class="fa-brands fa-instagram"></i></a>
                        <a href="#" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-slate-600 hover:text-white transition"><i class="fa-brands fa-linkedin-in"></i></a>
                        <a href="<?= htmlspecialchars($settings['github_org_link'] ?? '#') ?>" class="w-10 h-10 rounded-full bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-slate-600 hover:text-white transition"><i class="fa-brands fa-github"></i></a>
                    </div>
                </div>
                
                <div class="text-center">
                    <h4 class="text-white font-bold mb-4"><?= $t['footer_links'] ?></h4>
                    <ul class="space-y-2 text-slate-400 text-sm inline-flex flex-col items-start">
                        <li><a href="index.php" class="hover:text-brand-500 transition inline-flex items-center gap-2"><i class="fa-solid fa-angle-left text-xs rtl:rotate-180 w-3 flex-shrink-0"></i> <?= $t['nav_home'] ?></a></li>
                        <li><a href="projects.php" class="hover:text-brand-500 transition inline-flex items-center gap-2"><i class="fa-solid fa-angle-left text-xs rtl:rotate-180 w-3 flex-shrink-0"></i> <?= $t['nav_projects'] ?></a></li>
                        <li><a href="submit_project.php" class="hover:text-brand-500 transition inline-flex items-center gap-2"><i class="fa-solid fa-angle-left text-xs rtl:rotate-180 w-3 flex-shrink-0"></i> <?= $t['nav_submit'] ?></a></li>
                    </ul>
                </div>

                <div class="text-right">
                    <h4 class="text-white font-bold mb-4"><?= $t['footer_contact'] ?></h4>
                    <ul class="space-y-4 text-slate-400 text-sm">
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-location-dot text-sky-400 mt-1 flex-shrink-0"></i>
                            <span class="leading-relaxed">
                                جامعة كفر الشيخ، طريق سخا،<br>مبنى كلية الذكاء الاصطناعي
                            </span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i class="fa-solid fa-envelope text-sky-400 flex-shrink-0"></i>
                            <span><?= htmlspecialchars($settings['contact_email'] ?? 'info@ai.kfs.edu.eg') ?></span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-slate-800 pt-8 text-center text-slate-500 text-xs">
                &copy; <?= date('Y') ?> <?= htmlspecialchars($settings['site_name']) ?>. <?= $t['footer_rights'] ?>
            </div>
        </div>
    </footer>

    <!-- سكربتات -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ once: true, offset: 50 });

        // تأثير تغيير خلفية الـ Navbar عند التمرير
        window.addEventListener('scroll', () => {
            const nav = document.getElementById('navbar');
            if (window.scrollY > 20) {
                nav.classList.add('bg-brand-dark');
                nav.classList.add('shadow-lg');
                nav.classList.remove('glass');
            } else {
                nav.classList.remove('bg-brand-dark');
                nav.classList.remove('shadow-lg');
                nav.classList.add('glass');
            }
        });

        // --- AI Background Canvas Animation ---
        const canvas = document.getElementById('ai-canvas');
        const ctx = canvas.getContext('2d');
        let particles = [];
        const particleCount = 80;
        const connectionDistance = 180;

        function resize() {
            canvas.width = window.innerWidth;
            canvas.height = window.innerHeight;
        }

        window.addEventListener('resize', resize);
        resize();

        class Particle {
            constructor() {
                this.x = Math.random() * canvas.width;
                this.y = Math.random() * canvas.height;
                this.vx = (Math.random() - 0.5) * 0.8;
                this.vy = (Math.random() - 0.5) * 0.8;
                this.radius = Math.random() * 2 + 1.5;
            }
            update() {
                this.x += this.vx;
                this.y += this.vy;
                if (this.x < 0 || this.x > canvas.width) this.vx *= -1;
                if (this.y < 0 || this.y > canvas.height) this.vy *= -1;
            }
            draw() {
                ctx.beginPath();
                ctx.arc(this.x, this.y, this.radius, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(139, 92, 246, 0.7)';
                ctx.fill();
            }
        }

        function init() {
            particles = [];
            for (let i = 0; i < particleCount; i++) particles.push(new Particle());
        }

        function animate() {
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            for (let i = 0; i < particles.length; i++) {
                particles[i].update();
                particles[i].draw();
                for (let j = i + 1; j < particles.length; j++) {
                    const dx = particles[i].x - particles[j].x;
                    const dy = particles[i].y - particles[j].y;
                    const distance = Math.sqrt(dx * dx + dy * dy);
                    if (distance < connectionDistance) {
                        ctx.beginPath();
                        ctx.strokeStyle = `rgba(14, 165, 233, ${(1 - distance / connectionDistance) * 0.8})`;
                        ctx.lineWidth = 1;
                        ctx.moveTo(particles[i].x, particles[i].y);
                        ctx.lineTo(particles[j].x, particles[j].y);
                        ctx.stroke();
                    }
                }
            }
            requestAnimationFrame(animate);
        }
        init();
        animate();
    </script>
</body>
</html>