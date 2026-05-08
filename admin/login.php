<?php
// تضمين ملف الاتصال بقاعدة البيانات (والذي يقوم ببدء الجلسة بشكل آمن)
require_once '../config.php';

// إذا كان المدير مسجل دخوله بالفعل، نوجهه إلى لوحة التحكم
if (isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

// معالجة طلب تسجيل الدخول
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'يرجى إدخال البريد الإلكتروني وكلمة المرور.';
    } else {
        try {
            // البحث عن المدير بالبريد الإلكتروني
            $stmt = $pdo->prepare("SELECT * FROM admins WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $admin = $stmt->fetch();

            // التحقق من وجود المدير ومطابقة كلمة المرور المشفرة
            // ملاحظة: كلمة المرور الافتراضية في قاعدة البيانات التي أنشأناها هي 'password'
            if ($admin && password_verify($password, $admin['password_hash'])) {
                
                // إعادة توليد معرف الجلسة للحماية من هجمات (Session Fixation)
                session_regenerate_id(true);
                
                // حفظ بيانات المدير في الجلسة
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_name'] = $admin['name'];
                $_SESSION['admin_role'] = $admin['role'];
                
                // التوجيه إلى الصفحة الرئيسية للوحة التحكم
                header("Location: index.php");
                exit;
            } else {
                $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
            }
        } catch (PDOException $e) {
            $error = 'حدث خطأ في النظام، يرجى المحاولة لاحقاً.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول للإدارة - كلية الذكاء الاصطناعي</title>
    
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
                            500: '#0ea5e9',
                            dark: '#0f172a',
                            accent: '#8b5cf6'
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .glass-panel {
            background: rgba(30, 41, 59, 0.7);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.05);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }
        body {
            background-color: #0f172a;
        }
        .form-input {
            width: 100%;
            background-color: rgba(15, 23, 42, 0.6);
            border: 1px solid #334155;
            border-radius: 0.5rem;
            padding: 0.75rem 1rem 0.75rem 2.5rem; /* مسافة للأيقونة */
            color: #f1f5f9;
            transition: all 0.3s;
        }
        .form-input:focus {
            outline: none;
            border-color: #0ea5e9;
            box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.2);
        }
        /* تعديل شكل الـ Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #0f172a; }
        ::-webkit-scrollbar-thumb { background: #0ea5e9; border-radius: 10px; }
    </style>
</head>
<body class="text-slate-200 font-sans min-h-screen flex items-center justify-center relative overflow-hidden px-4">

    <!-- Canvas for AI Background Animation -->
    <canvas id="ai-canvas" class="fixed inset-0 z-[-1] pointer-events-none opacity-60"></canvas>

    <!-- أشكال خلفية جمالية -->
    <div class="absolute top-0 right-0 w-96 h-96 rounded-full bg-brand-500 opacity-10 blur-3xl pointer-events-none transform translate-x-1/2 -translate-y-1/2"></div>
    <div class="absolute bottom-0 left-0 w-80 h-80 rounded-full bg-brand-accent opacity-10 blur-3xl pointer-events-none transform -translate-x-1/2 translate-y-1/2"></div>

    <!-- زر العودة للموقع -->
    <a href="../index.php" class="absolute top-6 right-6 text-slate-400 hover:text-white flex items-center gap-2 transition bg-slate-800/50 px-4 py-2 rounded-full border border-slate-700">
        <i class="fa-solid fa-arrow-right"></i> العودة للموقع
    </a>

    <!-- كارت تسجيل الدخول -->
    <div class="glass-panel w-full max-w-md rounded-2xl p-8 relative z-10">
        
        <div class="text-center mb-8">
            <div class="w-16 h-16 mx-auto rounded-full bg-gradient-to-tr from-brand-500 to-brand-accent flex items-center justify-center text-white text-3xl shadow-lg mb-4">
                <i class="fa-solid fa-user-shield"></i>
            </div>
            <h1 class="text-2xl font-bold text-white mb-2">تسجيل الدخول</h1>
            <p class="text-slate-400 text-sm">لوحة تحكم مشاريع كلية الذكاء الاصطناعي</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500/10 border border-red-500/50 text-red-400 px-4 py-3 rounded-lg mb-6 flex items-center gap-3 text-sm">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <p><?= htmlspecialchars($error) ?></p>
            </div>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-6">
            
            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">البريد الإلكتروني</label>
                <div class="relative">
                    <input type="email" name="email" required class="form-input" placeholder="admin@ai.kfs.edu.eg" dir="ltr" autofocus>
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-500">
                        <i class="fa-solid fa-envelope"></i>
                    </div>
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-slate-300 mb-2">كلمة المرور</label>
                <div class="relative">
                    <input type="password" name="password" required class="form-input" placeholder="••••••••" dir="ltr">
                    <div class="absolute inset-y-0 right-0 pr-3 flex items-center pointer-events-none text-slate-500">
                        <i class="fa-solid fa-lock"></i>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full bg-brand-500 hover:bg-brand-600 text-white font-bold py-3 px-4 rounded-lg transition duration-300 shadow-lg hover:shadow-brand-500/50 flex items-center justify-center gap-2">
                دخول <i class="fa-solid fa-arrow-left-to-bracket mt-1"></i>
            </button>
            
        </form>
        
        <div class="mt-8 pt-6 border-t border-slate-700/50 text-center text-xs text-slate-500">
            <p><i class="fa-solid fa-shield-halved text-brand-500"></i> نظام الإدارة محمي بصلاحيات الدخول.</p>
        </div>
    </div>
    <script>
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