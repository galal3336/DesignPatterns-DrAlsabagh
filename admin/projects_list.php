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

// ------------------------------------------------------------------
// معالجة الإجراءات (قبول، رفض، حذف)
// ------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['project_id'])) {
    $action = $_POST['action'];
    $project_id = (int)$_POST['project_id'];

    try {
        if ($action === 'approve') {
            $stmt = $pdo->prepare("UPDATE projects SET status = 'approved' WHERE id = ?");
            $stmt->execute([$project_id]);
            $message = "تمت الموافقة على المشروع بنجاح.";
            $msgType = "success";
        } elseif ($action === 'reject') {
            $notes = trim($_POST['admin_notes'] ?? '');
            $stmt = $pdo->prepare("UPDATE projects SET status = 'rejected', admin_notes = ? WHERE id = ?");
            $stmt->execute([$notes, $project_id]);
            $message = "تم رفض المشروع وإضافة الملاحظات.";
            $msgType = "success";
        } elseif ($action === 'delete') {
            $stmt = $pdo->prepare("DELETE FROM projects WHERE id = ?");
            $stmt->execute([$project_id]);
            $message = "تم حذف المشروع نهائياً.";
            $msgType = "success";
        }
    } catch (PDOException $e) {
        $message = "حدث خطأ أثناء تنفيذ الإجراء.";
        $msgType = "error";
    }
}

// ------------------------------------------------------------------
// معالجة البحث والفلترة
// ------------------------------------------------------------------
$status_filter = $_GET['status'] ?? 'all';
$search_query = trim($_GET['search'] ?? '');

$whereClauses = [];
$params = [];

if ($status_filter !== 'all' && in_array($status_filter, ['pending', 'approved', 'rejected'])) {
    $whereClauses[] = "status = ?";
    $params[] = $status_filter;
}

if (!empty($search_query)) {
    $whereClauses[] = "(title LIKE ? OR submitter_name LIKE ? OR team_name LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$whereSql = "";
if (!empty($whereClauses)) {
    $whereSql = "WHERE " . implode(" AND ", $whereClauses);
}

// جلب المشاريع بناءً على الفلاتر
try {
    $stmt = $pdo->prepare("SELECT * FROM projects $whereSql ORDER BY created_at DESC");
    $stmt->execute($params);
    $projects = $stmt->fetchAll();
} catch (PDOException $e) {
    $projects = [];
}

?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المشاريع - لوحة التحكم</title>
    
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
        .modal { display: none; }
        .modal.active { display: flex; }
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
                <a href="projects_list.php" class="flex items-center gap-3 px-4 py-3 bg-brand-500/10 text-brand-500 rounded-lg transition border border-brand-500/20 font-bold">
                    <i class="fa-solid fa-list-check"></i> كل المشاريع
                </a>
                <a href="settings.php" class="flex items-center gap-3 px-4 py-3 text-slate-400 hover:bg-slate-800 hover:text-white rounded-lg transition">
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
                <h1 class="text-xl font-bold text-white">إدارة كل المشاريع</h1>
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

            <!-- فلتر البحث (Filters Section) -->
            <div class="bg-brand-sidebar p-5 rounded-2xl border border-slate-800 shadow-sm mb-6">
                <form action="" method="GET" class="flex flex-col md:flex-row gap-4 items-end">
                    
                    <div class="flex-1 w-full">
                        <label class="block text-xs text-slate-400 mb-2">ابحث عن مشروع أو طالب</label>
                        <div class="relative">
                            <input type="text" name="search" value="<?= htmlspecialchars($search_query) ?>" placeholder="الاسم، التقنية، الفريق..." class="w-full bg-slate-900 border border-slate-700 rounded-lg py-2.5 px-4 text-sm text-white focus:outline-none focus:border-brand-500 transition">
                            <i class="fa-solid fa-search absolute left-3 top-3 text-slate-500"></i>
                        </div>
                    </div>
                    
                    <div class="w-full md:w-48">
                        <label class="block text-xs text-slate-400 mb-2">حالة المشروع</label>
                        <select name="status" class="w-full bg-slate-900 border border-slate-700 rounded-lg py-2.5 px-3 text-sm text-white focus:outline-none focus:border-brand-500 transition">
                            <option value="all" <?= $status_filter == 'all' ? 'selected' : '' ?>>الكل</option>
                            <option value="pending" <?= $status_filter == 'pending' ? 'selected' : '' ?>>قيد المراجعة</option>
                            <option value="approved" <?= $status_filter == 'approved' ? 'selected' : '' ?>>مقبول</option>
                            <option value="rejected" <?= $status_filter == 'rejected' ? 'selected' : '' ?>>مرفوض</option>
                        </select>
                    </div>
                    
                    <div class="w-full md:w-auto flex gap-2">
                        <button type="submit" class="bg-brand-500 hover:bg-brand-600 text-white px-6 py-2.5 rounded-lg text-sm font-bold transition flex-1 md:flex-none text-center">
                            تصفية <i class="fa-solid fa-filter mr-1"></i>
                        </button>
                        <?php if(!empty($_GET)): ?>
                            <a href="projects_list.php" class="bg-slate-700 hover:bg-slate-600 text-white px-4 py-2.5 rounded-lg transition flex items-center justify-center tooltip" title="إلغاء الفلاتر">
                                <i class="fa-solid fa-rotate-right"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                    
                </form>
            </div>

            <!-- جدول المشاريع -->
            <div class="bg-brand-sidebar rounded-2xl border border-slate-800 shadow-xl overflow-hidden">
                <div class="p-5 border-b border-slate-800 flex justify-between items-center">
                    <h2 class="text-lg font-bold text-white">إجمالي المشاريع <span class="text-brand-500">(<?= count($projects) ?>)</span></h2>
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse" dir="rtl">
                        <thead>
                            <tr class="bg-slate-800/50 text-slate-400 text-sm border-b border-slate-800">
                                <th class="p-4 font-medium text-right w-1/4">المشروع</th>
                                <th class="p-4 font-medium text-right">المرسل</th>
                                <th class="p-4 font-medium text-center">الحالة</th>
                                <th class="p-4 font-medium text-right">التاريخ</th>
                                <th class="p-4 font-medium text-center">الإجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="text-sm divide-y divide-slate-800">
                            <?php if (empty($projects)): ?>
                                <tr>
                                    <td colspan="5" class="p-8 text-center text-slate-500">
                                        <i class="fa-solid fa-folder-open text-4xl mb-3 text-slate-700"></i>
                                        <p>لا توجد مشاريع تتطابق مع بحثك.</p>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($projects as $proj): ?>
                                    <tr class="hover:bg-slate-800/30 transition">
                                        
                                        <!-- بيانات المشروع -->
                                        <td class="p-4">
                                            <div class="flex items-center gap-3">
                                                <img src="../<?= htmlspecialchars($proj['main_image']) ?>" alt="صورة" class="w-12 h-12 rounded-lg object-cover border border-slate-700" onerror="this.src='https://images.unsplash.com/photo-1555949963-aa79dcee981c?q=80&w=100';">
                                                <div>
                                                    <div class="font-bold text-white line-clamp-1" title="<?= htmlspecialchars($proj['title']) ?>"><?= htmlspecialchars($proj['title']) ?></div>
                                                    <div class="flex gap-1 mt-1">
                                                        <?php if($proj['project_type'] == 'software'): ?>
                                                            <span class="text-blue-400 text-[10px] bg-blue-500/10 px-1.5 py-0.5 rounded"><i class="fa-solid fa-code"></i> سوفتوير</span>
                                                        <?php elseif($proj['project_type'] == 'hardware'): ?>
                                                            <span class="text-green-400 text-[10px] bg-green-500/10 px-1.5 py-0.5 rounded"><i class="fa-solid fa-microchip"></i> هاردوير</span>
                                                        <?php else: ?>
                                                            <span class="text-purple-400 text-[10px] bg-purple-500/10 px-1.5 py-0.5 rounded"><i class="fa-solid fa-layer-group"></i> مدمج</span>
                                                        <?php endif; ?>
                                                        
                                                        <?php if($proj['is_winner']): ?>
                                                            <span class="text-yellow-500 text-[10px] bg-yellow-500/10 px-1.5 py-0.5 rounded"><i class="fa-solid fa-trophy"></i> فائز</span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        
                                        <!-- بيانات المرسل -->
                                        <td class="p-4">
                                            <div class="text-slate-300 font-medium"><?= htmlspecialchars($proj['submitter_name']) ?></div>
                                            <div class="text-xs text-slate-500 truncate w-40" dir="ltr" title="<?= htmlspecialchars($proj['submitter_email']) ?>"><?= htmlspecialchars($proj['submitter_email']) ?></div>
                                        </td>
                                        
                                        <!-- الحالة -->
                                        <td class="p-4 text-center">
                                            <?php if ($proj['status'] === 'approved'): ?>
                                                <span class="inline-flex items-center gap-1 bg-green-500/10 text-green-500 px-3 py-1 rounded-full text-xs font-bold border border-green-500/20">
                                                    <i class="fa-solid fa-check-circle"></i> مقبول
                                                </span>
                                            <?php elseif ($proj['status'] === 'rejected'): ?>
                                                <span class="inline-flex items-center gap-1 bg-red-500/10 text-red-500 px-3 py-1 rounded-full text-xs font-bold border border-red-500/20" title="<?= htmlspecialchars($proj['admin_notes']) ?>">
                                                    <i class="fa-solid fa-times-circle"></i> مرفوض
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 bg-yellow-500/10 text-yellow-500 px-3 py-1 rounded-full text-xs font-bold border border-yellow-500/20">
                                                    <i class="fa-solid fa-clock"></i> قيد المراجعة
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        
                                        <!-- التاريخ -->
                                        <td class="p-4 text-slate-400 text-xs">
                                            <?= date('Y-m-d', strtotime($proj['created_at'])) ?>
                                            <br>
                                            <span class="text-slate-500"><?= date('H:i', strtotime($proj['created_at'])) ?></span>
                                        </td>
                                        
                                        <!-- الإجراءات -->
                                        <td class="p-4 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                
                                                <a href="../project.php?id=<?= $proj['id'] ?>" target="_blank" class="w-8 h-8 rounded-lg bg-slate-700 text-slate-300 flex items-center justify-center hover:bg-brand-500 hover:text-white transition tooltip" title="عرض في الموقع">
                                                    <i class="fa-solid fa-eye"></i>
                                                </a>
                                                
                                                <?php if ($proj['status'] !== 'approved'): ?>
                                                <form action="" method="POST" class="inline-block" onsubmit="return confirm('تأكيد الموافقة؟');">
                                                    <input type="hidden" name="action" value="approve">
                                                    <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                                                    <button type="submit" class="w-8 h-8 rounded-lg bg-green-500/10 text-green-500 flex items-center justify-center hover:bg-green-500 hover:text-white transition tooltip" title="موافقة">
                                                        <i class="fa-solid fa-check"></i>
                                                    </button>
                                                </form>
                                                <?php endif; ?>

                                                <?php if ($proj['status'] !== 'rejected'): ?>
                                                <button onclick="openRejectModal(<?= $proj['id'] ?>, '<?= htmlspecialchars(addslashes($proj['title'])) ?>')" class="w-8 h-8 rounded-lg bg-orange-500/10 text-orange-500 flex items-center justify-center hover:bg-orange-500 hover:text-white transition tooltip" title="رفض الطلب">
                                                    <i class="fa-solid fa-ban"></i>
                                                </button>
                                                <?php endif; ?>

                                                <form action="" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من الحذف النهائي؟ سيتم حذف جميع الصور والبيانات المرتبطة.');">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="project_id" value="<?= $proj['id'] ?>">
                                                    <button type="submit" class="w-8 h-8 rounded-lg bg-red-500/10 text-red-500 flex items-center justify-center hover:bg-red-500 hover:text-white transition tooltip" title="حذف نهائي">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <!-- نافذة منبثقة (Modal) لرفض المشروع -->
    <div id="rejectModal" class="modal fixed inset-0 z-50 bg-slate-900/80 backdrop-blur-sm items-center justify-center px-4">
        <div class="bg-brand-sidebar border border-slate-800 rounded-2xl shadow-2xl w-full max-w-md p-6 transform transition-all scale-95 opacity-0" id="rejectModalContent">
            <div class="flex items-center justify-between mb-5">
                <h3 class="text-xl font-bold text-white flex items-center gap-2">
                    <i class="fa-solid fa-ban text-orange-500"></i> رفض وإخفاء المشروع
                </h3>
                <button onclick="closeRejectModal()" class="text-slate-500 hover:text-white"><i class="fa-solid fa-xmark text-xl"></i></button>
            </div>
            
            <p class="text-slate-400 text-sm mb-4">أنت على وشك رفض مشروع: <strong id="modalProjectName" class="text-white"></strong></p>
            
            <form action="" method="POST">
                <input type="hidden" name="action" value="reject">
                <input type="hidden" name="project_id" id="modalProjectId" value="">
                
                <div class="mb-5">
                    <label class="block text-sm font-medium text-slate-300 mb-2">سبب الرفض</label>
                    <textarea name="admin_notes" required rows="4" class="w-full bg-slate-900 border border-slate-700 rounded-lg p-3 text-white placeholder-slate-600 focus:outline-none focus:border-orange-500" placeholder="اكتب سبب الرفض ليتمكن الطالب من معرفة المشكلة..."></textarea>
                </div>
                
                <div class="flex items-center gap-3">
                    <button type="submit" class="flex-1 bg-orange-500 hover:bg-orange-600 text-white py-2.5 rounded-lg font-bold transition">
                        تأكيد الرفض
                    </button>
                    <button type="button" onclick="closeRejectModal()" class="flex-1 bg-slate-800 hover:bg-slate-700 text-white py-2.5 rounded-lg font-bold transition">
                        إلغاء
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- جافاسكريبت للتحكم في النافذة المنبثقة -->
    <script>
        const modal = document.getElementById('rejectModal');
        const modalContent = document.getElementById('rejectModalContent');

        function openRejectModal(id, title) {
            document.getElementById('modalProjectId').value = id;
            document.getElementById('modalProjectName').textContent = title;
            modal.classList.add('active');
            setTimeout(() => {
                modalContent.classList.remove('scale-95', 'opacity-0');
                modalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closeRejectModal() {
            modalContent.classList.remove('scale-100', 'opacity-100');
            modalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                modal.classList.remove('active');
            }, 200);
        }

        window.onclick = function(event) {
            if (event.target == modal) {
                closeRejectModal();
            }
        }
    </script>
</body>
</html>