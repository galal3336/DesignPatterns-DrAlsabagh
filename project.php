<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// 1. التحقق من وجود رقم المشروع في الرابط
$project_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($project_id <= 0) {
    // توجيه المستخدم لصفحة المشاريع إذا لم يكن هناك ID صحيح
    header("Location: projects.php");
    exit;
}

// 2. جلب بيانات المشروع (الذي حالته 'approved' فقط)
try {
    $stmt = $pdo->prepare("SELECT * FROM projects WHERE id = ? AND status = 'approved' LIMIT 1");
    $stmt->execute([$project_id]);
    $project = $stmt->fetch();

    if (!$project) {
        // المشروع غير موجود أو غير معتمد بعد
        echo "<div style='text-align:center; padding: 50px; font-family: sans-serif; background: #0f172a; color: #fff; height: 100vh;'>";
        echo "<h1 style='color: #ef4444; font-size: 3rem;'>404</h1>";
        echo "<h2>" . htmlspecialchars($t['project_not_found']) . "</h2>";
        echo "<a href='projects.php' style='color: #0ea5e9; text-decoration: none; margin-top: 20px; display: inline-block;'>" . htmlspecialchars($t['project_back']) . "</a>";
        echo "</div>";
        exit;
    }

    // 3. جلب معرض الصور
    $stmt_images = $pdo->prepare("SELECT * FROM project_images WHERE project_id = ?");
    $stmt_images->execute([$project_id]);
    $gallery_images = $stmt_images->fetchAll();

    // 4. جلب التقنيات والقطع المستخدمة وفرزها
    $stmt_tech = $pdo->prepare("SELECT * FROM project_technologies WHERE project_id = ?");
    $stmt_tech->execute([$project_id]);
    $all_techs = $stmt_tech->fetchAll();
    
    $software_techs = [];
    $hardware_components = [];
    foreach ($all_techs as $tech) {
        if ($tech['item_type'] == 'software_tech') {
            $software_techs[] = $tech;
        } else {
            $hardware_components[] = $tech;
        }
    }

    // 5. جلب أعضاء الفريق
    $stmt_team = $pdo->prepare("SELECT * FROM team_members WHERE project_id = ?");
    $stmt_team->execute([$project_id]);
    $team_members = $stmt_team->fetchAll();

    // جلب إعدادات الموقع للفوتر والناف بار
    $stmt_settings = $pdo->query("SELECT * FROM site_settings LIMIT 1");
    $settings = $stmt_settings->fetch() ?: ['site_name' => 'FCAI Projects', 'contact_email' => 'info@ai.kfs.edu.eg'];

} catch (PDOException $e) {
    die("حدث خطأ أثناء جلب البيانات.");
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $t['dir'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($project['title']) ?> - <?= htmlspecialchars($settings['site_name']) ?></title>
    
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
        /* كود لعمل تأثير الزوم للصور (مؤقتاً بالـ CSS) */
        .img-zoom:hover { transform: scale(1.05); }
        /* تعديل شكل الـ Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #0ea5e9; border-radius: 10px; }
    </style>
</head>
<body class="bg-brand-dark text-slate-200 font-sans overflow-x-hidden min-h-screen flex flex-col">

    <!-- Canvas for AI Background Animation -->
    <canvas id="ai-canvas" class="fixed inset-0 z-[-1] pointer-events-none opacity-60"></canvas>

    <!-- Navbar -->
    <nav class="fixed w-full z-50 glass transition-all duration-300" id="navbar">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                <div class="flex-shrink-0 flex items-center gap-3">
                    <img src="assets/main/kfs.png" alt="KFS" class="w-10 h-10 object-contain">
                    <span class="font-bold text-xl md:text-2xl text-white tracking-wide">FCAI <span class="text-brand-500">KFS</span></span>
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-4 space-x-reverse">
                        <a href="index.php" class="text-slate-300 hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_home'] ?></a>
                        <a href="index.php#about" class="text-slate-300 hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_about'] ?></a>
                        <a href="projects.php" class="text-slate-300 hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_projects'] ?></a>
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

    <!-- Project Header (Hero) -->
    <div class="relative pt-32 pb-20 overflow-hidden">
        <!-- الصورة الخلفية المشوشة -->
        <div class="absolute inset-0 z-0">
            <img src="<?= htmlspecialchars($project['main_image']) ?>" alt="Background" class="w-full h-full object-cover opacity-20 blur-sm" onerror="this.src='https://images.unsplash.com/photo-1620712943543-bcc4688e7485?auto=format&fit=crop&q=80';">
            <div class="absolute inset-0 bg-gradient-to-t from-brand-dark via-brand-dark/80 to-transparent"></div>
        </div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10" data-aos="fade-up">
            <a href="projects.php" class="inline-flex items-center text-brand-500 hover:text-brand-400 mb-6 transition">
                <i class="fa-solid fa-arrow-right ml-2 rtl:rotate-180"></i> <?= $t['project_back'] ?>
            </a>
            
            <div class="flex flex-wrap gap-3 mb-4">
                <!-- شارة نوع المشروع -->
                <span class="bg-slate-800 border border-slate-700 text-white text-sm font-bold px-3 py-1.5 rounded-lg flex items-center gap-2">
                    <?php if($project['project_type'] == 'software'): ?>
                        <i class="fa-solid fa-code text-blue-400"></i> <?= $t['project_type_software_long'] ?>
                    <?php elseif($project['project_type'] == 'hardware'): ?>
                        <i class="fa-solid fa-microchip text-green-400"></i> <?= $t['project_type_hardware_long'] ?>
                    <?php else: ?>
                        <i class="fa-solid fa-layer-group text-purple-400"></i> <?= $t['project_type_mixed_long'] ?>
                    <?php endif; ?>
                </span>
                
                <!-- شارة الفوز إن وجدت -->
                <?php if ($project['is_winner']): ?>
                <span class="bg-gradient-to-r from-yellow-400 to-yellow-600 text-white text-sm font-bold px-3 py-1.5 rounded-lg shadow-lg flex items-center gap-2">
                    <i class="fa-solid fa-trophy"></i>
                    <?= htmlspecialchars($project['competition_rank'] ?: $t['projects_winner']) ?> 
                    <?= $project['competition_name'] ? '- ' . htmlspecialchars($project['competition_name']) : '' ?>
                </span>
                <?php endif; ?>

                <!-- شارة العام الدراسي -->
                <?php if ($project['academic_year']): ?>
                <span class="bg-slate-800 border border-slate-700 text-slate-300 text-sm font-bold px-3 py-1.5 rounded-lg flex items-center gap-2">
                    <i class="fa-solid fa-calendar-alt text-brand-500"></i> <?= htmlspecialchars($project['academic_year']) ?>
                </span>
                <?php endif; ?>
            </div>

            <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-white mb-6 leading-tight drop-shadow-md">
                <?= htmlspecialchars($project['title']) ?>
            </h1>
            
            <div class="flex flex-wrap items-center gap-6 text-slate-300">
                <div class="flex items-center gap-2">
                    <div class="w-10 h-10 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center">
                        <i class="fa-solid fa-users text-brand-500"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500"><?= $t['project_team_label'] ?></div>
                        <div class="font-bold text-white"><?= htmlspecialchars($project['team_name'] ?: $project['submitter_name']) ?></div>
                    </div>
                </div>
                
                <?php if ($project['supervisor_name']): ?>
                <div class="flex items-center gap-2">
                    <div class="w-10 h-10 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center">
                        <i class="fa-solid fa-chalkboard-user text-brand-accent"></i>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500"><?= $t['project_supervisor_label'] ?></div>
                        <div class="font-bold text-white"><?= htmlspecialchars($project['supervisor_name']) ?></div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="flex-grow pb-20">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
                
                <!-- القسم الأيمن (تفاصيل المشروع والصور) -->
                <div class="lg:col-span-2 space-y-10">
                    
                    <!-- الصورة الأساسية -->
                    <div class="rounded-2xl overflow-hidden border border-slate-700 shadow-2xl relative" data-aos="fade-up">
                        <img src="<?= htmlspecialchars($project['main_image']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" class="w-full object-cover img-zoom transition duration-500" onerror="this.src='https://images.unsplash.com/photo-1555949963-aa79dcee981c?q=80&w=1200&auto=format&fit=crop';">
                    </div>

                    <!-- وصف المشروع -->
                    <div class="bg-slate-800/50 p-8 rounded-2xl border border-slate-700" data-aos="fade-up">
                        <h3 class="text-2xl font-bold text-white mb-4 border-b border-slate-700 pb-2"><?= $t['project_about'] ?></h3>
                        <div class="text-slate-300 leading-relaxed space-y-4 whitespace-pre-line">
                            <?= htmlspecialchars($project['description']) ?>
                        </div>
                    </div>

                    <!-- معرض الصور -->
                    <?php if (!empty($gallery_images)): ?>
                    <div data-aos="fade-up">
                        <h3 class="text-2xl font-bold text-white mb-6 border-b border-slate-700 pb-2"><?= $t['project_gallery'] ?></h3>
                        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
                            <?php foreach ($gallery_images as $img): ?>
                                <div class="rounded-xl overflow-hidden border border-slate-700 h-32 md:h-48 group cursor-pointer relative">
                                    <img src="<?= htmlspecialchars($img['image_url']) ?>" alt="<?= htmlspecialchars($img['caption'] ?: 'صورة المشروع') ?>" class="w-full h-full object-cover transition duration-300 group-hover:scale-110">
                                    <?php if ($img['caption']): ?>
                                    <div class="absolute bottom-0 inset-x-0 bg-slate-900/80 p-2 text-center text-xs text-slate-300 opacity-0 group-hover:opacity-100 transition duration-300">
                                        <?= htmlspecialchars($img['caption']) ?>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- القسم الأيسر (الروابط، التقنيات، فريق العمل) -->
                <div class="space-y-8">
                    
                    <!-- الروابط -->
                    <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-lg" data-aos="fade-left" data-aos-delay="100">
                        <h4 class="text-lg font-bold text-white mb-4"><?= $t['project_links'] ?></h4>
                        <div class="space-y-3">
                            <?php if ($project['github_link']): ?>
                                <a href="<?= htmlspecialchars($project['github_link']) ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-2 w-full bg-slate-900 hover:bg-slate-700 text-white border border-slate-600 py-3 rounded-lg transition font-medium">
                                    <i class="fa-brands fa-github text-xl"></i> <?= $t['project_github'] ?>
                                </a>
                            <?php endif; ?>

                            <?php if ($project['demo_link']): ?>
                                <a href="<?= htmlspecialchars($project['demo_link']) ?>" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center gap-2 w-full bg-brand-500 hover:bg-brand-600 text-white py-3 rounded-lg transition font-medium shadow-lg hover:shadow-brand-500/50">
                                    <i class="fa-solid fa-play"></i> <?= $t['project_demo'] ?>
                                </a>
                            <?php endif; ?>

                            <?php if (!$project['github_link'] && !$project['demo_link']): ?>
                                <p class="text-slate-500 text-sm text-center"><?= $t['project_no_links'] ?></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- التقنيات المستخدمة -->
                    <?php if (!empty($all_techs)): ?>
                    <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-lg" data-aos="fade-left" data-aos-delay="200">
                        <h4 class="text-lg font-bold text-white mb-4"><?= $t['project_tech'] ?></h4>
                        
                        <?php if (!empty($software_techs)): ?>
                            <div class="mb-4">
                                <h5 class="text-sm text-slate-400 mb-2 font-bold"><i class="fa-solid fa-code text-blue-400 ml-1"></i> <?= $t['project_software_label'] ?></h5>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($software_techs as $tech): ?>
                                        <span class="bg-slate-900 border border-slate-600 text-slate-300 px-3 py-1 rounded-md text-sm">
                                            <?= htmlspecialchars($tech['item_name']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($hardware_components)): ?>
                            <div>
                                <h5 class="text-sm text-slate-400 mb-2 font-bold"><i class="fa-solid fa-microchip text-green-400 ml-1"></i> <?= $t['project_hardware_label'] ?></h5>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($hardware_components as $tech): ?>
                                        <span class="bg-slate-900 border border-slate-600 text-slate-300 px-3 py-1 rounded-md text-sm">
                                            <?= htmlspecialchars($tech['item_name']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <!-- فريق العمل -->
                    <?php if (!empty($team_members)): ?>
                    <div class="bg-slate-800 p-6 rounded-2xl border border-slate-700 shadow-lg" data-aos="fade-left" data-aos-delay="300">
                        <h4 class="text-lg font-bold text-white mb-4"><?= $t['project_team_members'] ?></h4>
                        <div class="space-y-4">
                            <?php foreach ($team_members as $member): ?>
                                <div class="flex items-center gap-4 bg-slate-900/50 p-3 rounded-xl border border-slate-700/50 hover:border-brand-500/50 transition">
                                    <img src="<?= htmlspecialchars($member['photo_url']) ?>" alt="<?= htmlspecialchars($member['name']) ?>" class="w-12 h-12 rounded-full object-cover border border-slate-600" onerror="this.src='https://cdn-icons-png.flaticon.com/512/149/149071.png';">
                                    <div class="flex-1">
                                        <h5 class="text-white font-bold text-sm"><?= htmlspecialchars($member['name']) ?></h5>
                                        <?php if ($member['role']): ?>
                                            <p class="text-slate-400 text-xs"><?= htmlspecialchars($member['role']) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($member['linkedin_link']): ?>
                                        <a href="<?= htmlspecialchars($member['linkedin_link']) ?>" target="_blank" class="text-slate-500 hover:text-blue-500 transition">
                                            <i class="fa-brands fa-linkedin text-xl"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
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
                    <ul class="space-y-3 text-slate-400 text-sm">
                        <li class="flex items-start gap-3 justify-end">
                            <span><?= $t['footer_address'] ?></span>
                            <i class="fa-solid fa-location-dot mt-1 text-brand-500"></i>
                        </li>
                        <li class="flex items-center gap-3 justify-end">
                            <span><?= htmlspecialchars($settings['contact_email'] ?? 'info@ai.kfs.edu.eg') ?></span>
                            <i class="fa-solid fa-envelope text-brand-500"></i>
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