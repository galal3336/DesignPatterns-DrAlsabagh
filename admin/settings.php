<?php
// تضمين ملف الاتصال وبدء الجلسة
require_once '../config.php';

// التحقق من تسجيل دخول المدير
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$message = '';
$msgType = '';

// التحقق من صلاحية المدير (اختياري: يمكنك جعل الإعدادات للمدير العام فقط)
$is_super_admin = ($_SESSION['admin_role'] === 'super_admin');

// ------------------------------------------------------------------
// معالجة تحديث الإعدادات
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$is_super_admin) {
        $message = "عذراً، التعديل على الإعدادات متاح للمدير العام فقط.";
        $msgType = "error";
    } else {
        $site_name = trim($_POST['site_name'] ?? '');
        $site_description = trim($_POST['site_description'] ?? '');
        $about_text = trim($_POST['about_text'] ?? '');
        $contact_email = trim($_POST['contact_email'] ?? '');
        $facebook_link = trim($_POST['facebook_link'] ?? '');
        $github_org_link = trim($_POST['github_org_link'] ?? '');
        
        // جلب اللوجو الحالي
        $logo_url = $_POST['current_logo'] ?? 'assets/img/default-logo.png';

        // معالجة رفع اللوجو الجديد
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
            $target_dir = "../uploads/settings/";
            if (!file_exists($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            
            $imageFileType = strtolower(pathinfo($_FILES["logo"]["name"], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png', 'svg', 'webp'];
            
            if (in_array($imageFileType, $allowed)) {
                $filename = 'logo_' . time() . '.' . $imageFileType;
                $target_file = $target_dir . $filename;
                
                if (move_uploaded_file($_FILES["logo"]["tmp_name"], $target_file)) {
                    // إزالة ../ لتخزين المسار الصحيح في قاعدة البيانات ليُقرأ من الواجهة الأمامية
                    $logo_url = "uploads/settings/" . $filename;
                }
            } else {
                $message = "صيغة اللوجو غير مدعومة.";
                $msgType = "error";
            }
        }

        if (empty($msgType)) { // إذا لم يكن هناك أخطاء في الرفع
            try {
                // تحديث الإعدادات (نفترض وجود صف واحد فقط id = 1)
                $sql = "UPDATE site_settings SET 
                        site_name = ?, site_description = ?, about_text = ?, 
                        contact_email = ?, facebook_link = ?, github_org_link = ?, 
                        logo_url = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$site_name, $site_description, $about_text, $contact_email, $facebook_link, $github_org_link, $logo_url]);
                
                $message = "تم حفظ إعدادات الموقع بنجاح.";
                $msgType = "success";
            } catch (PDOException $e) {
                $message = "حدث خطأ أثناء حفظ الإعدادات في قاعدة البيانات.";
                $msgType = "error";
            }
        }
    }
}

// ------------------------------------------------------------------
// جلب الإعدادات الحالية
// ------------------------------------------------------------------
try {
    $stmt = $pdo->query("SELECT * FROM site_settings LIMIT 1");
    $settings = $stmt->fetch();
    if (!$settings) {
        // في حال كانت القاعدة فارغة تماماً
        $settings = [
            'site_name' => '', 'site_description' => '', 'about_text' => '',
            'contact_email' => '', 'facebook_link' => '', 'github_org_link' => '',
            'logo_url' => 'assets/img/default-logo.png'
        ];
    }
} catch (PDOException $e) {
    die("خطأ في جلب الإعدادات.");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إعدادات الموقع - لوحة التحكم</title>
    
    <!-- خطوط جوجل -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Tajawal', 'sans-serif'] },
                    colors: {
                        brand: {
                            500: '#0ea5e9', dark: '#0f172a', sidebar: '#1e293b', accent: '#8b5cf6'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #0ea5e9; }
        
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
    </style>
</head>
<body class="bg-brand-dark text-slate-200 font-sans min-h-screen flex">

    <!-- شريط جانبي (Sidebar) -->
    <aside class="w-64 bg-brand-sidebar border-l border-slate-800 flex-shrink-0 hidden md:flex flex-col sticky top-0 h-screen">
        <div class="p-6 border-b border-slate-800 flex items-center gap-3">
            <img src="../assets/main/kfs.png" alt="KFS" class="w-10 h-10 object-contain">
            <div>
                <h2 class="text-lg font-bold text-white leading-tight">FCAI Admin</h2>
                <span class="text-xs text-slate-400">لوحة تحكم المشاريع</span>
            </div>
        </div>
        
        <div class="p-6">
            <div class="text-xs font-bold text-slate-500 mb-4 uppercase tracking-wider">القائمة الرئيسية</div>
            <nav class="space-y-2">
                <a href="index.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg transition">
                    <i class="fa-solid fa-house"></i> الرئيسية
                </a>
                <a href="projects_list.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg transition">
                    <i class="fa-solid fa-list-check"></i> كل المشاريع
                </a>
                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 bg-brand-500/10 text-brand-500 rounded-lg transition border border-brand-500/20 font-bold">
                    <i class="fa-solid fa-gear"></i> إعدادات الموقع
                </a>
            </nav>
        </div>

        <div class="mt-auto p-6 border-t border-slate-800">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-full bg-slate-700 flex items-center justify-center text-slate-300">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <div>
                    <div class="text-sm font-bold text-white"><?= htmlspecialchars($_SESSION['admin_name']) ?></div>
                    <div class="text-xs text-slate-400"><?= $_SESSION['admin_role'] === 'super_admin' ? 'مدير عام' : 'مشرف' ?></div>
                </div>
            </div>
            <a href="logout.php" class="flex items-center justify-center gap-2 w-full px-4 py-2 bg-red-500/10 text-red-500 hover:bg-red-500 hover:text-white rounded-lg transition text-sm font-bold">
                <i class="fa-solid fa-arrow-right-from-bracket"></i> تسجيل الخروج
            </a>
        </div>
    </aside>

    <!-- المحتوى الرئيسي -->
    <main class="flex-1 flex flex-col min-h-screen overflow-hidden">
        
        <!-- Header -->
        <header class="h-20 bg-brand-sidebar border-b border-slate-800 flex items-center justify-between px-6 sticky top-0 z-10">
            <div class="flex items-center gap-4">
                <button class="md:hidden text-slate-400 hover:text-white text-xl">
                    <i class="fa-solid fa-bars"></i>
                </button>
                <h1 class="text-xl font-bold text-white">إعدادات الموقع</h1>
            </div>
        </header>

        <div class="p-6 md:p-8 flex-1 overflow-y-auto">
            
            <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-lg border <?= $msgType == 'success' ? 'bg-green-900/30 border-green-500 text-green-300' : 'bg-red-900/30 border-red-500 text-red-300' ?> flex items-center justify-between shadow-lg">
                    <div class="flex items-center gap-3">
                        <i class="fa-solid <?= $msgType == 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?> text-xl"></i>
                        <p class="font-medium"><?= $message ?></p>
                    </div>
                    <button onclick="this.parentElement.style.display='none'" class="text-slate-400 hover:text-white"><i class="fa-solid fa-xmark"></i></button>
                </div>
            <?php endif; ?>

            <?php if (!$is_super_admin): ?>
                <div class="bg-yellow-500/10 border border-yellow-500 text-yellow-500 p-4 rounded-lg mb-6 flex items-center gap-3">
                    <i class="fa-solid fa-triangle-exclamation text-xl"></i>
                    <div>
                        <h4 class="font-bold">صلاحيات محدودة</h4>
                        <p class="text-sm">أنت مسجل كـ "مشرف". لا يمكنك تعديل إعدادات الموقع، هذه الصلاحية مقتصرة على المدير العام (Super Admin).</p>
                    </div>
                </div>
            <?php endif; ?>

            <form action="" method="POST" enctype="multipart/form-data" class="max-w-4xl space-y-8 pb-10">
                <input type="hidden" name="current_logo" value="<?= htmlspecialchars($settings['logo_url']) ?>">

                <!-- قسم الهوية والمعلومات الأساسية -->
                <div class="bg-brand-sidebar p-6 rounded-2xl border border-slate-800 shadow-xl">
                    <h2 class="text-lg font-bold text-white mb-6 border-b border-slate-800 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-pen-to-square text-brand-500"></i> المعلومات الأساسية
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <div>
                            <label class="form-label">اسم الموقع</label>
                            <input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name']) ?>" class="form-input" required <?= !$is_super_admin ? 'disabled' : '' ?>>
                        </div>
                        <div>
                            <label class="form-label">الشعار (اللوجو)</label>
                            <div class="flex items-center gap-4">
                                <img src="../<?= htmlspecialchars($settings['logo_url']) ?>" alt="Logo" class="w-12 h-12 rounded bg-slate-900 border border-slate-700 object-contain p-1" onerror="this.src='https://via.placeholder.com/150?text=Logo';">
                                <input type="file" name="logo" accept="image/*" class="form-input text-sm p-1.5" <?= !$is_super_admin ? 'disabled' : '' ?>>
                            </div>
                        </div>
                    </div>

                    <div class="mb-6">
                        <label class="form-label">وصف الموقع (يستخدم في محركات البحث SEO)</label>
                        <input type="text" name="site_description" value="<?= htmlspecialchars($settings['site_description']) ?>" class="form-input" <?= !$is_super_admin ? 'disabled' : '' ?>>
                    </div>

                    <div>
                        <label class="form-label">نص "عن الكلية" (يظهر في الصفحة الرئيسية)</label>
                        <textarea name="about_text" rows="4" class="form-input" <?= !$is_super_admin ? 'disabled' : '' ?>><?= htmlspecialchars($settings['about_text']) ?></textarea>
                    </div>
                </div>

                <!-- قسم التواصل والروابط -->
                <div class="bg-brand-sidebar p-6 rounded-2xl border border-slate-800 shadow-xl">
                    <h2 class="text-lg font-bold text-white mb-6 border-b border-slate-800 pb-3 flex items-center gap-2">
                        <i class="fa-solid fa-link text-brand-500"></i> الروابط وطرق التواصل
                    </h2>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="form-label">البريد الإلكتروني للتواصل</label>
                            <input type="email" name="contact_email" value="<?= htmlspecialchars($settings['contact_email']) ?>" class="form-input" dir="ltr" <?= !$is_super_admin ? 'disabled' : '' ?>>
                        </div>
                        
                        <div>
                            <label class="form-label">رابط صفحة الكلية (فيسبوك)</label>
                            <input type="url" name="facebook_link" value="<?= htmlspecialchars($settings['facebook_link']) ?>" class="form-input" dir="ltr" placeholder="https://facebook.com/..." <?= !$is_super_admin ? 'disabled' : '' ?>>
                        </div>
                        
                        <div class="md:col-span-2">
                            <label class="form-label">رابط مستودع الكلية (GitHub) - إن وجد</label>
                            <input type="url" name="github_org_link" value="<?= htmlspecialchars($settings['github_org_link']) ?>" class="form-input" dir="ltr" placeholder="https://github.com/..." <?= !$is_super_admin ? 'disabled' : '' ?>>
                        </div>
                    </div>
                </div>

                <?php if ($is_super_admin): ?>
                <div class="flex items-center gap-4">
                    <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-8 py-3 rounded-lg font-bold transition shadow-lg hover:shadow-brand-500/50 flex items-center gap-2">
                        <i class="fa-solid fa-save"></i> حفظ التعديلات
                    </button>
                    <a href="index.php" class="text-slate-400 hover:text-white transition">إلغاء</a>
                </div>
                <?php endif; ?>

            </form>

        </div>
    </main>

</body>
</html>