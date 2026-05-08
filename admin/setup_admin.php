<?php
// تضمين ملف الاتصال بقاعدة البيانات
require_once '../config.php';

$message = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    if (empty($name) || empty($email) || empty($password)) {
        $message = 'يرجى تعبئة جميع الحقول.';
        $msgType = 'error';
    } else {
        // تشفير كلمة المرور باستخدام الخوارزمية القياسية الآمنة
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        try {
            // إدخال المدير الجديد في قاعدة البيانات
            $stmt = $pdo->prepare("INSERT INTO admins (name, email, password_hash, role) VALUES (?, ?, ?, ?)");
            $stmt->execute([$name, $email, $hashed_password, $role]);
            
            $message = "تم إنشاء حساب المدير بنجاح! يرجى حذف هذا الملف (setup_admin.php) فوراً من السيرفر لدواعي أمنية.";
            $msgType = 'success';
        } catch (PDOException $e) {
            // الكود 23000 يعني أن البريد الإلكتروني موجود مسبقاً (Unique Constraint)
            if ($e->getCode() == 23000) { 
                $message = 'هذا البريد الإلكتروني مسجل بالفعل كمدير.';
            } else {
                $message = 'حدث خطأ أثناء إنشاء الحساب، يرجى المحاولة لاحقاً.';
            }
            $msgType = 'error';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب مدير - (صفحة مؤقتة)</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Tajawal', sans-serif; background-color: #0f172a; color: #f1f5f9; }
        .form-input { width: 100%; background-color: #1e293b; border: 1px solid #334155; border-radius: 0.5rem; padding: 0.75rem 1rem; color: #fff; }
        .form-input:focus { outline: none; border-color: #0ea5e9; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen px-4">

    <div class="bg-slate-800 p-8 rounded-2xl w-full max-w-md shadow-2xl border border-slate-700">
        <h2 class="text-2xl font-bold mb-4 text-center text-white">إضافة مدير جديد</h2>
        
        <div class="bg-yellow-500/10 border border-yellow-500/50 text-yellow-500 p-4 rounded-lg mb-6 text-sm leading-relaxed">
            <i class="font-bold">تحذير أمني هام:</i> هذه صفحة مؤقتة لإنشاء حسابات الإدارة. <strong>يجب حذف ملف <code>setup_admin.php</code></strong> بعد الانتهاء من استخدامه لضمان عدم اختراق لوحة التحكم.
        </div>

        <?php if ($message): ?>
            <div class="mb-6 p-3 rounded-lg border <?= $msgType == 'success' ? 'bg-green-500/10 border-green-500/50 text-green-400' : 'bg-red-500/10 border-red-500/50 text-red-400' ?>">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-4">
            <div>
                <label class="block text-sm text-slate-400 mb-1">اسم المدير</label>
                <input type="text" name="name" required class="form-input" placeholder="الاسم الكامل">
            </div>
            
            <div>
                <label class="block text-sm text-slate-400 mb-1">البريد الإلكتروني</label>
                <input type="email" name="email" required class="form-input" placeholder="admin@ai.kfs.edu.eg" dir="ltr">
            </div>
            
            <div>
                <label class="block text-sm text-slate-400 mb-1">كلمة المرور</label>
                <input type="password" name="password" required class="form-input" placeholder="••••••••" dir="ltr">
            </div>
            
            <div>
                <label class="block text-sm text-slate-400 mb-1">الصلاحية</label>
                <select name="role" class="form-input">
                    <option value="super_admin">مدير عام (Super Admin)</option>
                    <option value="admin">مشرف (Admin)</option>
                </select>
            </div>
            
            <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-300 mt-2">
                إنشاء الحساب
            </button>
            
            <div class="text-center mt-4">
                <a href="login.php" class="text-sm text-slate-400 hover:text-white transition">الذهاب لصفحة تسجيل الدخول</a>
            </div>
        </form>
    </div>

</body>
</html>