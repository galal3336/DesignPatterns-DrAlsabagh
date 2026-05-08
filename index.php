<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// 1. جلب إعدادات الموقع
$settings = [
    'site_name' => 'مشاريع كلية الذكاء الاصطناعي',
    'site_description' => 'منصة لعرض إبداعات طلاب كفر الشيخ',
    'about_text' => 'نحن نسعى لتوثيق إبداعات طلابنا.'
];
try {
    $stmt = $pdo->query("SELECT * FROM site_settings LIMIT 1");
    if ($stmt->rowCount() > 0) {
        $settings = $stmt->fetch();
    }
} catch (PDOException $e) {
    // تجاهل الخطأ مؤقتاً في حال عدم إعداد القاعدة بعد
}

// 2. تم نقل إدارة اللغات إلى includes/lang.php ويتم تضمينها عبر config.php

// 3. جلب أبرز المشاريع
$featured_projects = [];
try {
    $stmt = $pdo->query("SELECT * FROM projects WHERE status = 'approved' ORDER BY is_winner DESC, created_at DESC LIMIT 6");
    $featured_projects = $stmt->fetchAll();
} catch (PDOException $e) {
    // تجاهل الخطأ
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $t['dir'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($settings['site_name']) ?></title>
    <meta name="description" content="<?= htmlspecialchars($settings['site_description']) ?>">
    
    <!-- خطوط جوجل (Tajawal) مناسبة جداً للتصاميم العصرية -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    
    <!-- مكتبة Tailwind CSS للتصميم -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- مكتبة الأيقونات FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- مكتبة AOS للأنميشن عند التمرير -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">

    <!-- إعدادات Tailwind المخصصة -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Tajawal', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            900: '#0c4a6e',
                            dark: '#0f172a',
                            accent: '#8b5cf6'
                        }
                    }
                }
            }
        }
    </script>

    <style>

        /* تأثير الزجاج (Glassmorphism) */
        .glass {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        /* تعديل شكل الـ Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #0ea5e9; border-radius: 10px; }</style>
</head>
<body class="bg-brand-dark text-slate-200 font-sans overflow-x-hidden">

    <!-- Navbar -->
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
                        <a href="index.php" class="text-white hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_home'] ?></a>
                        <a href="#about" class="text-slate-300 hover:text-brand-500 px-3 py-2 rounded-md text-sm font-medium transition"><?= $t['nav_about'] ?></a>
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

    <!-- Hero Section -->
    <section id="hero" class="relative pt-40 pb-32 lg:pt-56 lg:pb-48 overflow-hidden min-h-[90vh] flex items-center justify-center bg-transparent">
        <!-- طبقة تدرج لوني خفيفة -->
        <div class="absolute inset-0 bg-gradient-to-b from-brand-dark/80 via-transparent to-brand-dark/80 z-0"></div>
        
        <!-- Canvas for AI Background Animation -->
        <canvas id="ai-canvas" class="fixed inset-0 z-[-1] pointer-events-none opacity-60"></canvas>

        <!-- أشكال خلفية جمالية -->
        <div class="absolute top-0 right-0 -mr-20 -mt-20 w-96 h-96 rounded-full bg-brand-500 opacity-10 blur-3xl z-0 pointer-events-none"></div>
        <div class="absolute bottom-0 left-0 -ml-20 -mb-20 w-80 h-80 rounded-full bg-brand-accent opacity-10 blur-3xl z-0 pointer-events-none"></div>

        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10 w-full">
            <div class="text-center" data-aos="fade-up" data-aos-duration="1000">
                <div class="inline-block px-4 py-1.5 rounded-full border border-brand-500/30 bg-brand-500/20 text-brand-500 font-medium text-sm mb-6 backdrop-blur-sm">
                    <?= $t['hero_future'] ?>
                </div>
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-black text-white mb-10 leading-tight drop-shadow-lg">
                    <?= $t['hero_title'] ?>
                </h1>
                <p class="mt-6 max-w-2xl text-lg md:text-2xl text-slate-300 mx-auto mb-10 leading-relaxed drop-shadow-md font-medium">
                    <?= $t['hero_discover'] ?>
                </p>
                <div class="flex flex-col sm:flex-row justify-center gap-4 mt-8">
                    <a href="projects.php" class="bg-brand-500 hover:bg-brand-700 text-white px-8 py-3.5 rounded-2xl font-bold text-lg transition-all shadow-md">
                        <?= $t['hero_browse'] ?> <i class="fa-solid fa-arrow-right ml-2 rtl:rotate-180"></i>
                    </a>
                    <a href="submit_project.php" class="glass text-white px-8 py-3.5 rounded-2xl font-bold text-lg hover:bg-brand-accent hover:border-brand-accent transition-all shadow-md">
                        <?= $t['hero_submit'] ?>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <!-- Stats Section (Full Width Style) -->
    <section class="py-16 relative bg-[#020617] border-y border-white/5 overflow-hidden">
        <!-- Background Decorative Glow -->
        <div class="absolute -top-24 -left-24 w-64 h-64 bg-brand-500/10 blur-[80px] rounded-full"></div>
        <div class="absolute -bottom-24 -right-24 w-64 h-64 bg-brand-accent/10 blur-[80px] rounded-full"></div>
        
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-8 md:gap-12 relative z-10 text-center md:text-right">
                    <!-- Software Stats -->
                    <div class="flex flex-col items-center group/stat" data-aos="fade-up" data-aos-delay="0">
                        <div class="w-16 h-16 rounded-full bg-brand-500/10 flex items-center justify-center mb-4 border border-brand-500/20 shadow-[0_0_15px_rgba(14,165,233,0.1)] group-hover/stat:shadow-brand-500/30 transition-all duration-500">
                            <i class="fa-solid fa-laptop-code text-2xl text-brand-500"></i>
                        </div>
                        <div class="text-3xl md:text-4xl font-black text-brand-500 mb-2">+50</div>
                        <div class="text-slate-400 text-sm font-medium uppercase tracking-wide"><?= $t['stats_software'] ?></div>
                    </div>

                    <!-- Hardware Stats -->
                    <div class="flex flex-col items-center group/stat" data-aos="fade-up" data-aos-delay="100">
                        <div class="w-16 h-16 rounded-full bg-brand-accent/10 flex items-center justify-center mb-4 border border-brand-accent/20 shadow-[0_0_15px_rgba(139,92,246,0.1)] group-hover/stat:shadow-brand-accent/30 transition-all duration-500">
                            <i class="fa-solid fa-robot text-2xl text-brand-accent"></i>
                        </div>
                        <div class="text-3xl md:text-4xl font-black text-brand-accent mb-2">+30</div>
                        <div class="text-slate-400 text-sm font-medium uppercase tracking-wide"><?= $t['stats_hardware'] ?></div>
                    </div>

                    <!-- Awards Stats -->
                    <div class="flex flex-col items-center group/stat" data-aos="fade-up" data-aos-delay="200">
                        <div class="w-16 h-16 rounded-full bg-brand-500/10 flex items-center justify-center mb-4 border border-brand-500/20 shadow-[0_0_15px_rgba(14,165,233,0.1)] group-hover/stat:shadow-brand-500/30 transition-all duration-500">
                            <i class="fa-solid fa-medal text-2xl text-brand-500"></i>
                        </div>
                        <div class="text-3xl md:text-4xl font-black text-brand-500 mb-2">15</div>
                        <div class="text-slate-400 text-sm font-medium uppercase tracking-wide"><?= $t['stats_awards'] ?></div>
                    </div>

                    <!-- Students Stats -->
                    <div class="flex flex-col items-center group/stat" data-aos="fade-up" data-aos-delay="300">
                        <div class="w-16 h-16 rounded-full bg-brand-accent/10 flex items-center justify-center mb-4 border border-brand-accent/20 shadow-[0_0_15px_rgba(139,92,246,0.1)] group-hover/stat:shadow-brand-accent/30 transition-all duration-500">
                            <i class="fa-solid fa-user-astronaut text-2xl text-brand-accent"></i>
                        </div>
                        <div class="text-3xl md:text-4xl font-black text-brand-accent mb-2">+200</div>
                        <div class="text-slate-400 text-sm font-medium uppercase tracking-wide"><?= $t['stats_students'] ?></div>
                    </div>
                </div>
            </div>
    </section>


    <!-- About Faculty Section -->
    <section id="about" class="py-20 relative bg-brand-dark">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-16 items-center">
                
                <!-- كلمة العميد -->
                <div data-aos="fade-left" class="relative group">
                    <div class="absolute inset-0 bg-gradient-to-r from-brand-500 to-brand-accent rounded-3xl transform rotate-3 group-hover:rotate-6 transition duration-300 opacity-70"></div>
                    <div class="relative bg-slate-800 rounded-3xl p-8 border border-slate-700 shadow-xl">
                        <div class="flex items-center gap-6 mb-6">
                            <!-- صورة افتراضية للعميد (يمكن استبدال الرابط) -->
                            <img src="assets/main/drtamer.jpg" alt="عميد الكلية" class="w-24 h-24 rounded-full border-4 border-slate-700 object-cover">
                            <div>
                                <h3 class="text-2xl font-bold text-white"><?= $t['about_dean_name'] ?></h3>
                                <p class="text-brand-400"><?= $t['about_dean_title'] ?></p>
                            </div>
                        </div>
                        <p class="text-slate-300 italic leading-relaxed text-lg">
                            <?= $t['about_dean_quote'] ?>
                        </p>
                        <i class="fa-solid fa-quote-left absolute top-6 left-6 text-6xl text-slate-700 opacity-30"></i>
                    </div>
                </div>

                <!-- رؤية ورسالة الكلية -->
                <div data-aos="fade-right">
                    <h2 class="text-3xl md:text-4xl font-bold mb-6 text-white"><?= $t['about_title'] ?></h2>
                    <p class="text-slate-400 text-lg mb-8 leading-relaxed">
                        <?= $t['about_description'] ?>
                    </p>
                    
                    <div class="space-y-6">
                        <div class="flex gap-4">
                            <div class="w-12 h-12 rounded-xl bg-brand-500/20 text-brand-500 flex items-center justify-center text-2xl flex-shrink-0">
                                <i class="fa-solid fa-eye"></i>
                            </div>
                            <div>
                                <h4 class="text-xl font-bold text-white mb-2"><?= $t['about_vision_title'] ?></h4>
                                <p class="text-slate-400"><?= $t['about_vision_text'] ?></p>
                            </div>
                        </div>
                        <div class="flex gap-4">
                            <div class="w-12 h-12 rounded-xl bg-brand-accent/20 text-brand-accent flex items-center justify-center text-2xl flex-shrink-0">
                                <i class="fa-solid fa-bullseye"></i>
                            </div>
                            <div>
                                <h4 class="text-xl font-bold text-white mb-2"><?= $t['about_mission_title'] ?></h4>
                                <p class="text-slate-400"><?= $t['about_mission_text'] ?></p>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <!-- Academic Supervision Section -->
    <section class="py-20 relative bg-slate-950 border-y border-white/5">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-4xl font-black text-white mb-4"><?= $t['supervision_title'] ?></h2>
                <p class="text-slate-400 max-w-2xl mx-auto"><?= $t['supervision_subtitle'] ?></p>
            </div>

            <div class="flex flex-wrap justify-center gap-12">
                <!-- Supervisor 1 -->
                <div class="w-full md:w-80" data-aos="fade-up" data-aos-delay="100">
                    <div class="glass p-6 rounded-3xl border border-white/10 text-center group hover:border-brand-500/50 transition-all duration-500 shadow-xl">
                        <div class="relative w-32 h-32 mx-auto mb-6">
                            <div class="absolute inset-0 bg-brand-500 rounded-full blur-lg opacity-20 group-hover:opacity-40 transition-all"></div>
                            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="<?= $t['supervisor_1_name'] ?>" class="relative w-full h-full rounded-full object-cover border-4 border-slate-700">
                        </div>
                        <h3 class="text-xl font-bold text-white mb-1"><?= $t['supervisor_1_name'] ?></h3>
                        <p class="text-brand-400 text-sm mb-4 font-medium uppercase tracking-wide"><?= $t['supervisor_1_title'] ?></p>
                        <div class="flex justify-center gap-3">
                            <a href="#" class="w-8 h-8 rounded-lg bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-brand-500 hover:text-white transition">
                                <i class="fa-brands fa-linkedin-in text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Supervisor 2 -->
                <div class="w-full md:w-80" data-aos="fade-up" data-aos-delay="200">
                    <div class="glass p-6 rounded-3xl border border-white/10 text-center group hover:border-brand-accent/50 transition-all duration-500 shadow-xl">
                        <div class="relative w-32 h-32 mx-auto mb-6">
                            <div class="absolute inset-0 bg-brand-accent rounded-full blur-lg opacity-20 group-hover:opacity-40 transition-all"></div>
                            <img src="https://cdn-icons-png.flaticon.com/512/3135/3135715.png" alt="<?= $t['supervisor_2_name'] ?>" class="relative w-full h-full rounded-full object-cover border-4 border-slate-700">
                        </div>
                        <h3 class="text-xl font-bold text-white mb-1"><?= $t['supervisor_2_name'] ?></h3>
                        <p class="text-brand-accent text-sm mb-4 font-medium uppercase tracking-wide"><?= $t['supervisor_2_title'] ?></p>
                        <div class="flex justify-center gap-3">
                            <a href="#" class="w-8 h-8 rounded-lg bg-slate-800 flex items-center justify-center text-slate-400 hover:bg-brand-accent hover:text-white transition">
                                <i class="fa-brands fa-linkedin-in text-sm"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Featured Projects Section -->
    <section id="projects" class="py-20 bg-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center mb-16" data-aos="fade-up">
                <h2 class="text-3xl md:text-5xl font-bold text-white mb-4"><?= $t['projects_featured_title'] ?></h2>
                <p class="text-slate-400 text-lg max-w-2xl mx-auto"><?= $t['projects_featured_subtitle'] ?></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                <?php if (empty($featured_projects)): ?>
                    <div class="col-span-full text-center py-10">
                        <i class="fa-solid fa-folder-open text-6xl text-slate-700 mb-4"></i>
                        <h3 class="text-2xl text-slate-400"><?= $t['projects_none'] ?></h3>
                        <p class="text-slate-500 mt-2"><?= $t['projects_first_step'] ?></p>
                    </div>
                <?php else: ?>
                    <?php foreach ($featured_projects as $index => $project): ?>
                        <!-- كارت المشروع -->
                        <div class="bg-slate-800 rounded-2xl overflow-hidden border border-slate-700 hover:border-brand-500/50 transition-all duration-300 transform hover:-translate-y-2 hover:shadow-2xl hover:shadow-brand-500/20 relative group" data-aos="fade-up" data-aos-delay="<?= $index * 100 ?>">
                            
                            <!-- شارة الفوز إن وجد -->
                            <?php if ($project['is_winner']): ?>
                            <div class="absolute top-4 right-4 z-10 bg-gradient-to-r from-yellow-400 to-yellow-600 text-white text-xs font-bold px-3 py-1 rounded-full shadow-lg flex items-center gap-1">
                                <i class="fa-solid fa-trophy"></i>
                                <?= htmlspecialchars($project['competition_rank'] ?: $t['projects_winner']) ?>
                            </div>
                            <?php endif; ?>

                            <!-- نوع المشروع -->
                            <div class="absolute top-4 left-4 z-10 glass text-white text-xs font-bold px-2 py-1 rounded-md flex items-center gap-1">
                                <?php if($project['project_type'] == 'software'): ?>
                                    <i class="fa-solid fa-code text-blue-400"></i> <?= $t['projects_type_software'] ?>
                                <?php elseif($project['project_type'] == 'hardware'): ?>
                                    <i class="fa-solid fa-microchip text-green-400"></i> <?= $t['projects_type_hardware'] ?>
                                <?php else: ?>
                                    <i class="fa-solid fa-layer-group text-purple-400"></i> <?= $t['projects_type_mixed'] ?>
                                <?php endif; ?>
                            </div>

                            <div class="relative h-56 overflow-hidden">
                                <!-- استخدام صورة المشروع أو صورة افتراضية -->
                                <img src="<?= htmlspecialchars($project['main_image']) ?>" alt="<?= htmlspecialchars($project['title']) ?>" class="w-full h-full object-cover transition duration-500 group-hover:scale-110" onerror="this.src='https://images.unsplash.com/photo-1555949963-aa79dcee981c?q=80&w=800&auto=format&fit=crop';">
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-900 to-transparent opacity-80"></div>
                            </div>
                            
                            <div class="p-6">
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
                                    <a href="project.php?id=<?= $project['id'] ?>" class="text-brand-500 hover:text-brand-400 text-sm font-medium flex items-center gap-1">
                                        <?= $t['projects_details'] ?> <i class="fa-solid fa-chevron-left text-xs rtl:rotate-180"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <?php if (!empty($featured_projects)): ?>
            <div class="text-center mt-12" data-aos="fade-up">
                <a href="projects.php" class="inline-block border border-slate-600 hover:border-brand-500 text-slate-300 hover:text-brand-500 px-8 py-3 rounded-full font-medium transition-all">
                    <?= $t['projects_view_all'] ?>
                </a>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Call To Action (CTA) Section -->
    <section class="py-20 relative overflow-hidden">
        <div class="absolute inset-0 bg-brand-900"></div>
        <div class="absolute inset-0 bg-[url('https://www.transparenttextures.com/patterns/cubes.png')] opacity-10"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full h-full max-w-4xl bg-gradient-to-r from-brand-500 to-brand-accent blur-[100px] opacity-30 rounded-full"></div>
        
        <div class="relative max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center" data-aos="zoom-in">
            <h2 class="text-3xl md:text-4xl font-black text-white mb-6"><?= $t['cta_title'] ?></h2>
            <p class="text-lg text-brand-100 mb-10 max-w-2xl mx-auto opacity-90 leading-relaxed">
                <?= $t['cta_description'] ?>
            </p>
            <a href="submit_project.php" class="inline-flex items-center gap-3 bg-white text-brand-900 px-10 py-4 rounded-full font-black text-lg hover:scale-105 transition-transform duration-300 shadow-2xl">
                <i class="fa-solid fa-cloud-arrow-up text-brand-500 text-2xl"></i>
                <?= $t['cta_button'] ?>
            </a>
        </div>
    </section>

    <!-- Footer -->
    <footer class="glass pt-16 pb-8 border-t border-slate-800">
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
                        <li><a href="admin/login.php" class="hover:text-brand-500 transition inline-flex items-center gap-2"><i class="fa-solid fa-angle-left text-xs rtl:rotate-180 w-3 flex-shrink-0"></i> لوحة التحكم</a></li>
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

    <!-- سكربت مكتبة الأنميشن AOS -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        // تفعيل الأنميشن
        AOS.init({
            once: true, // الأنميشن يعمل مرة واحدة عند التمرير
            offset: 50, // بدء الأنميشن قبل الوصول للعنصر بـ 50 بكسل
        });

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
        const heroSection = document.getElementById('hero');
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
            for (let i = 0; i < particleCount; i++) {
                particles.push(new Particle());
            }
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