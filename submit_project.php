<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once 'config.php';

// جلب إعدادات الموقع
$settings = ['site_name' => 'مشاريع كلية الذكاء الاصطناعي'];
try {
    $stmt = $pdo->query("SELECT * FROM site_settings LIMIT 1");
    if ($stmt->rowCount() > 0) { $settings = $stmt->fetch(); }
} catch (PDOException $e) {}

$message = '';
$msgType = '';

// دالة مساعدة لرفع الصور
function uploadImage($file_array, $target_dir, $default_image = '') {
    if (isset($file_array) && $file_array['error'] == 0) {
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", basename($file_array["name"]));
        $target_file = $target_dir . $filename;
        $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));
        
        // التحقق من نوع الملف
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($imageFileType, $allowed)) {
            if (move_uploaded_file($file_array["tmp_name"], $target_file)) {
                return $target_file;
            }
        }
    }
    return $default_image; // العودة للصورة الافتراضية في حال الفشل أو عدم الرفع
}

// معالجة الفورم عند الإرسال
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // بدء المعاملة (Transaction) لضمان إدخال كل البيانات أو التراجع عنها كلها في حال الخطأ
        $pdo->beginTransaction();

        // 1. البيانات الأساسية للمشروع
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $project_type = $_POST['project_type'];
        $github_link = trim($_POST['github_link']);
        $demo_link = trim($_POST['demo_link']);
        $team_name = trim($_POST['team_name']);
        $supervisor_name = trim($_POST['supervisor_name']);
        $academic_year = trim($_POST['academic_year']);
        $submitter_name = trim($_POST['submitter_name']);
        $submitter_email = trim($_POST['submitter_email']);
        $submitter_phone = trim($_POST['submitter_phone']);
        
        // المسابقات
        $is_winner = isset($_POST['is_winner']) ? 1 : 0;
        $competition_name = trim($_POST['competition_name'] ?? '');
        $competition_rank = trim($_POST['competition_rank'] ?? '');

        // رفع الصورة الرئيسية
        $main_image = uploadImage($_FILES['main_image'], 'uploads/projects/', 'assets/img/projects/default.jpg');

        // إدخال المشروع في جدول projects (الحالة الافتراضية pending)
        $sql_project = "INSERT INTO projects 
            (title, description, project_type, main_image, github_link, demo_link, team_name, supervisor_name, academic_year, submitter_name, submitter_email, submitter_phone, is_winner, competition_name, competition_rank, status) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        
        $stmt = $pdo->prepare($sql_project);
        $stmt->execute([$title, $description, $project_type, $main_image, $github_link, $demo_link, $team_name, $supervisor_name, $academic_year, $submitter_name, $submitter_email, $submitter_phone, $is_winner, $competition_name, $competition_rank]);
        
        $project_id = $pdo->lastInsertId();

        // 2. إدخال التقنيات والقطع
        if (!empty($_POST['tech_name'])) {
            $sql_tech = "INSERT INTO project_technologies (project_id, item_name, item_type) VALUES (?, ?, ?)";
            $stmt_tech = $pdo->prepare($sql_tech);
            foreach ($_POST['tech_name'] as $index => $tech_name) {
                $tech_name = trim($tech_name);
                $tech_type = $_POST['tech_type'][$index];
                if (!empty($tech_name)) {
                    $stmt_tech->execute([$project_id, $tech_name, $tech_type]);
                }
            }
        }

        // 3. إدخال أعضاء الفريق
        if (!empty($_POST['member_name'])) {
            $sql_member = "INSERT INTO team_members (project_id, name, role, photo_url, linkedin_link) VALUES (?, ?, ?, ?, ?)";
            $stmt_member = $pdo->prepare($sql_member);
            
            foreach ($_POST['member_name'] as $index => $member_name) {
                $member_name = trim($member_name);
                if (!empty($member_name)) {
                    $role = trim($_POST['member_role'][$index] ?? '');
                    $linkedin = trim($_POST['member_linkedin'][$index] ?? '');
                    
                    // معالجة صورة العضو
                    $member_photo = 'assets/img/members/default-avatar.png'; // الصورة الافتراضية
                    if (isset($_FILES['member_photo']['name'][$index]) && $_FILES['member_photo']['error'][$index] == 0) {
                        $file_array = [
                            'name' => $_FILES['member_photo']['name'][$index],
                            'type' => $_FILES['member_photo']['type'][$index],
                            'tmp_name' => $_FILES['member_photo']['tmp_name'][$index],
                            'error' => $_FILES['member_photo']['error'][$index],
                            'size' => $_FILES['member_photo']['size'][$index]
                        ];
                        $member_photo = uploadImage($file_array, 'uploads/members/', 'assets/img/members/default-avatar.png');
                    }
                    
                    $stmt_member->execute([$project_id, $member_name, $role, $member_photo, $linkedin]);
                }
            }
        }

        // 4. رفع معرض الصور
        if (isset($_FILES['gallery_images']) && !empty($_FILES['gallery_images']['name'][0])) {
            $sql_gallery = "INSERT INTO project_images (project_id, image_url) VALUES (?, ?)";
            $stmt_gallery = $pdo->prepare($sql_gallery);
            
            $count = count($_FILES['gallery_images']['name']);
            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['gallery_images']['error'][$i] == 0) {
                    $file_array = [
                        'name' => $_FILES['gallery_images']['name'][$i],
                        'type' => $_FILES['gallery_images']['type'][$i],
                        'tmp_name' => $_FILES['gallery_images']['tmp_name'][$i],
                        'error' => $_FILES['gallery_images']['error'][$i],
                        'size' => $_FILES['gallery_images']['size'][$i]
                    ];
                    $gallery_img_url = uploadImage($file_array, 'uploads/gallery/');
                    if ($gallery_img_url) {
                        $stmt_gallery->execute([$project_id, $gallery_img_url]);
                    }
                }
            }
        }

        // إتمام المعاملة بنجاح
        $pdo->commit();
        $message = "تم استلام مشروعك بنجاح! وهو الآن قيد المراجعة من قبل الإدارة وسوف يظهر في المعرض قريباً.";
        $msgType = "success";

    } catch (Exception $e) {
        $pdo->rollBack();
        $message = "حدث خطأ أثناء رفع المشروع، يرجى المحاولة مرة أخرى أو التأكد من إدخال البيانات بشكل صحيح.";
        $msgType = "error";
    }
}
?>
<!DOCTYPE html>
<html lang="<?= $lang ?>" dir="<?= $t['dir'] ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $t['nav_submit'] ?> - <?= htmlspecialchars($settings['site_name']) ?></title>
    
    <!-- خطوط جوجل -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@300;400;500;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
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
        .form-input {
            width: 100%;
            background-color: #0f172a;
            border: 1px solid #334155;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem;
            color: #f1f5f9;
            transition: all 0.3s;
        }
        .form-input:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.2);
        }
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-size: 0.875rem;
            font-weight: 500;
            color: #cbd5e1;
        }
        input[type="file"]::file-selector-button {
            background-color: #334155;
            color: #f1f5f9;
            padding: 0.5rem 1.25rem;
            border-radius: 9999px;
            border: none;
            margin-inline-end: 1rem;
            cursor: pointer;
            transition: all 0.3s;
            font-weight: 700;
            font-family: inherit;
        }
        input[type="file"]::file-selector-button:hover {
            background-color: #0ea5e9;
        }
        .rtl input[type="file"]::file-selector-button {
            margin-left: 1rem;
            margin-right: 0;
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

    <!-- Page Header -->
    <div class="pt-32 pb-10 bg-transparent border-b border-slate-800 text-center">
        <h1 class="text-3xl md:text-4xl font-black text-white mb-3"><?= $t['submit_title'] ?></h1>
        <p class="text-slate-400 max-w-2xl mx-auto px-4"><?= $t['submit_subtitle'] ?></p>
    </div>

    <!-- Main Form Section -->
    <main class="flex-grow py-10 px-4 sm:px-6 lg:px-8 max-w-5xl mx-auto w-full">
        
        <?php if ($message): ?>
            <div class="mb-8 p-4 rounded-lg border <?= $msgType == 'success' ? 'bg-green-900/50 border-green-500 text-green-200' : 'bg-red-900/50 border-red-500 text-red-200' ?> flex items-center gap-3">
                <i class="fa-solid <?= $msgType == 'success' ? 'fa-circle-check text-green-400' : 'fa-circle-exclamation text-red-400' ?> text-xl"></i>
                <p class="font-medium"><?= $message ?></p>
            </div>
        <?php endif; ?>

        <form action="" method="POST" enctype="multipart/form-data" class="space-y-8">
            
            <!-- 1. بيانات مقدم الطلب -->
            <div class="bg-slate-800 p-6 md:p-8 rounded-2xl border border-slate-700 shadow-xl">
                <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2 border-b border-slate-700 pb-3">
                    <i class="fa-solid fa-user-shield text-brand-500"></i> <?= $t['submit_personal_info'] ?>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="form-label"><?= $t['submit_student_name'] ?> <span class="text-red-500">*</span></label>
                        <input type="text" name="submitter_name" required class="form-input" placeholder="...">
                    </div>
                    <div>
                        <label class="form-label"><?= $t['submit_email'] ?> <span class="text-red-500">*</span></label>
                        <input type="email" name="submitter_email" required class="form-input" placeholder="example@ai.kfs.edu.eg">
                    </div>
                    <div>
                        <label class="form-label"><?= $t['submit_phone'] ?></label>
                        <input type="text" name="submitter_phone" class="form-input" placeholder="01xxxxxxxxx">
                    </div>
                </div>
            </div>

            <!-- 2. تفاصيل المشروع الأساسية -->
            <div class="bg-slate-800 p-6 md:p-8 rounded-2xl border border-slate-700 shadow-xl">
                <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2 border-b border-slate-700 pb-3">
                    <i class="fa-solid fa-file-lines text-brand-500"></i> <?= $t['submit_project_info'] ?>
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="form-label"><?= $t['submit_project_title'] ?> <span class="text-red-500">*</span></label>
                        <input type="text" name="title" required class="form-input" placeholder="...">
                    </div>
                    <div>
                        <label class="form-label"><?= $t['submit_project_type'] ?> <span class="text-red-500">*</span></label>
                        <select name="project_type" required class="form-input">
                            <option value="software"><?= $t['projects_type_software'] ?></option>
                            <option value="hardware"><?= $t['projects_type_hardware'] ?></option>
                            <option value="mixed"><?= $t['projects_type_mixed'] ?></option>
                        </select>
                    </div>
                </div>
                
                <div class="mb-6">
                    <label class="form-label"><?= $t['submit_project_desc'] ?> <span class="text-red-500">*</span></label>
                    <textarea name="description" required rows="5" class="form-input" placeholder="..."></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="form-label"><?= $t['submit_team_name'] ?></label>
                        <input type="text" name="team_name" class="form-input" placeholder="...">
                    </div>
                    <div>
                        <label class="form-label"><?= $t['submit_academic_year'] ?></label>
                        <input type="text" name="academic_year" class="form-input" placeholder="مثال: 2023-2024">
                    </div>
                    <div>
                        <label class="form-label">الدكتور / المعيد المشرف</label>
                        <input type="text" name="supervisor_name" class="form-input" placeholder="اسم المشرف على المشروع">
                    </div>
                </div>
            </div>

            <!-- 3. الصور والروابط -->
            <div class="bg-slate-800 p-6 md:p-8 rounded-2xl border border-slate-700 shadow-xl">
                <h2 class="text-xl font-bold text-white mb-6 flex items-center gap-2 border-b border-slate-700 pb-3">
                    <i class="fa-solid fa-link text-brand-500"></i> الميديا والروابط
                </h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <label class="form-label"><?= $t['submit_main_image'] ?> <span class="text-red-500">*</span></label>
                        <input type="file" name="main_image" accept="image/*" required class="form-input !p-1">
                    </div>
                    <div>
                        <label class="form-label">معرض الصور (اختياري - يمكنك تحديد أكثر من صورة)</label>
                        <input type="file" name="gallery_images[]" accept="image/*" multiple class="form-input !p-1">
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="form-label"><?= $t['submit_github'] ?></label>
                        <input type="url" name="github_link" class="form-input" placeholder="https://github.com/...">
                    </div>
                    <div>
                        <label class="form-label"><?= $t['submit_demo'] ?></label>
                        <input type="url" name="demo_link" class="form-input" placeholder="https://...">
                    </div>
                </div>
            </div>

            <!-- 4. التقنيات والقطع -->
            <div class="bg-slate-800 p-6 md:p-8 rounded-2xl border border-slate-700 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-700 pb-3 mb-6">
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-microchip text-brand-500"></i> التقنيات والقطع المستخدمة
                    </h2>
                    <button type="button" onclick="addTech()" class="bg-brand-500 hover:bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm transition flex items-center gap-1">
                        <i class="fa-solid fa-plus"></i> إضافة
                    </button>
                </div>
                <div id="tech-container" class="space-y-4">
                    <!-- سطر تقنية افتراضي -->
                    <div class="flex flex-col sm:flex-row gap-3 items-end tech-row">
                        <div class="flex-1 w-full">
                            <label class="form-label text-xs">اسم التقنية/القطعة</label>
                            <input type="text" name="tech_name[]" class="form-input" placeholder="Python, Arduino, React...">
                        </div>
                        <div class="w-full sm:w-1/3">
                            <label class="form-label text-xs">النوع</label>
                            <select name="tech_type[]" class="form-input">
                                <option value="software_tech">برمجيات (Software)</option>
                                <option value="hardware_component">قطع عتاد (Hardware)</option>
                            </select>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="w-full sm:w-auto bg-red-500/10 hover:bg-red-500/20 text-red-500 p-3 rounded-lg border border-red-500/20 transition h-[46px] flex items-center justify-center tooltip" title="حذف">
                            <i class="fa-solid fa-trash"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- 5. أعضاء الفريق -->
            <div class="bg-slate-800 p-6 md:p-8 rounded-2xl border border-slate-700 shadow-xl">
                <div class="flex items-center justify-between border-b border-slate-700 pb-3 mb-6">
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        <i class="fa-solid fa-users text-brand-500"></i> أعضاء الفريق
                    </h2>
                    <button type="button" onclick="addMember()" class="bg-brand-500 hover:bg-brand-600 text-white px-4 py-1.5 rounded-lg text-sm transition flex items-center gap-1">
                        <i class="fa-solid fa-plus"></i> إضافة عضو
                    </button>
                </div>
                <div id="members-container" class="space-y-4">
                    <!-- سطر عضو افتراضي -->
                    <div class="bg-slate-900/60 p-5 rounded-2xl border border-slate-700/50 space-y-4 text-right">
                        <!-- صف أول: الاسم + الدور (عرض كامل) -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="form-label text-xs">اسم العضو</label>
                                <input type="text" name="member_name[]" class="form-input" placeholder="الاسم">
                            </div>
                            <div>
                                <label class="form-label text-xs">الدور (Role)</label>
                                <input type="text" name="member_role[]" class="form-input" placeholder="قائد، مطور...">
                            </div>
                        </div>
                        <!-- صف ثانٍ: لينكدإن + صورة + زر الحذف -->
                        <div class="flex gap-4 items-end">
                            <div class="flex-1">
                                <label class="form-label text-xs">رابط لينكدإن</label>
                                <input type="url" name="member_linkedin[]" class="form-input" placeholder="https://linkedin.com/...">
                            </div>
                            <div class="flex-1">
                                <label class="form-label text-xs">صورة العضو</label>
                                <input type="file" name="member_photo[]" accept="image/*" class="form-input !p-1 text-xs">
                            </div>
                            <div class="flex-shrink-0 self-end">
                                <button type="button" onclick="this.parentElement.parentElement.parentElement.remove()" class="bg-red-500/10 hover:bg-red-500/20 text-red-500 p-3 rounded-xl border border-red-500/20 transition flex items-center justify-center" title="حذف العضو">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. المسابقات والجوائز (اختياري) -->
            <div class="bg-slate-800 p-6 md:p-8 rounded-2xl border border-slate-700 shadow-xl">
                <div class="flex items-center gap-3 mb-4">
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" name="is_winner" id="is_winner" class="sr-only peer" onchange="toggleCompetitionFields()">
                        <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-5 rtl:peer-checked:after:-translate-x-5 peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:start-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-500"></div>
                    </label>
                    <h2 class="text-xl font-bold text-white flex items-center gap-2">
                        هل فاز المشروع في مسابقة؟
                    </h2>
                </div>
                
                <div id="competition_fields" class="grid grid-cols-1 md:grid-cols-2 gap-6 hidden mt-4 border-t border-slate-700 pt-4">
                    <div>
                        <label class="form-label">اسم المسابقة</label>
                        <input type="text" name="competition_name" class="form-input" placeholder="مثال: هاكاثون الابتكار">
                    </div>
                    <div>
                        <label class="form-label">المركز الحاصل عليه</label>
                        <input type="text" name="competition_rank" class="form-input" placeholder="مثال: المركز الأول">
                    </div>
                </div>
            </div>

            <div class="text-center pt-6">
                <button type="submit" class="bg-gradient-to-r from-brand-500 to-brand-accent text-white px-12 py-4 rounded-full font-black text-xl shadow-lg transition-all transform hover:-translate-y-1 w-full md:w-auto">
                    <i class="fa-solid fa-cloud-arrow-up ml-2 rtl:rotate-180"></i> <?= $t['submit_btn'] ?>
                </button>
                <p class="text-slate-500 mt-4 text-sm"><i class="fa-solid fa-info-circle"></i> سيتم مراجعة المشروع من قبل المشرفين قبل نشره على الموقع.</p>
            </div>
        </form>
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

    <!-- قوالب الجافاسكريبت للإضافة الديناميكية -->
    <template id="tech-template">
        <div class="flex flex-col sm:flex-row gap-3 items-end tech-row mt-3">
            <div class="flex-1 w-full">
                <label class="form-label text-xs">اسم التقنية/القطعة</label>
                <input type="text" name="tech_name[]" class="form-input" placeholder="Python, Arduino...">
            </div>
            <div class="w-full sm:w-1/3">
                <label class="form-label text-xs">النوع</label>
                <select name="tech_type[]" class="form-input">
                    <option value="software_tech">برمجيات (Software)</option>
                    <option value="hardware_component">قطع عتاد (Hardware)</option>
                </select>
            </div>
            <button type="button" onclick="this.parentElement.remove()" class="w-full sm:w-auto bg-red-500/10 hover:bg-red-500/20 text-red-500 p-3 rounded-lg border border-red-500/20 transition h-[46px] flex items-center justify-center">
                <i class="fa-solid fa-trash"></i>
            </button>
        </div>
    </template>

    <template id="member-template">
        <div class="bg-slate-900/60 p-5 rounded-2xl border border-slate-700/50 space-y-4 text-right mt-3">
            <!-- صف أول: الاسم + الدور (عرض كامل) -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="form-label text-xs">اسم العضو</label>
                    <input type="text" name="member_name[]" class="form-input" placeholder="الاسم">
                </div>
                <div>
                    <label class="form-label text-xs">الدور (Role)</label>
                    <input type="text" name="member_role[]" class="form-input" placeholder="قائد، مطور...">
                </div>
            </div>
            <!-- صف ثانٍ: لينكدإن + صورة + زر الحذف -->
            <div class="flex gap-4 items-end">
                <div class="flex-1">
                    <label class="form-label text-xs">رابط لينكدإن</label>
                    <input type="url" name="member_linkedin[]" class="form-input" placeholder="https://linkedin.com/...">
                </div>
                <div class="flex-1">
                    <label class="form-label text-xs">صورة العضو</label>
                    <input type="file" name="member_photo[]" accept="image/*" class="form-input !p-1 text-xs">
                </div>
                <div class="flex-shrink-0 self-end">
                    <button type="button" onclick="this.parentElement.parentElement.parentElement.remove()" class="bg-red-500/10 hover:bg-red-500/20 text-red-500 p-3 rounded-xl border border-red-500/20 transition flex items-center justify-center" title="حذف العضو">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </div>
            </div>
        </div>
    </template>

    <script>
        // إظهار/إخفاء حقول المسابقة
        function toggleCompetitionFields() {
            const isWinner = document.getElementById('is_winner').checked;
            const fields = document.getElementById('competition_fields');
            if (isWinner) {
                fields.classList.remove('hidden');
            } else {
                fields.classList.add('hidden');
            }
        }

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

        // إضافة حقل تقنية جديد
        function addTech() {
            const container = document.getElementById('tech-container');
            const template = document.getElementById('tech-template');
            const clone = template.content.cloneNode(true);
            container.appendChild(clone);
        }

        // إضافة حقل عضو جديد
        function addMember() {
            const container = document.getElementById('members-container');
            const template = document.getElementById('member-template');
            const clone = template.content.cloneNode(true);
            container.appendChild(clone);
        }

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