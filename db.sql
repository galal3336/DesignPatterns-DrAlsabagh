
-- --------------------------------------------------------
-- 1. جدول إعدادات الموقع العامة
-- --------------------------------------------------------
CREATE TABLE `site_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `site_name` varchar(255) NOT NULL DEFAULT 'مشاريع كلية الذكاء الاصطناعي - كفر الشيخ',
  `site_description` text,
  `logo_url` varchar(255) DEFAULT 'assets/img/default-logo.png',
  `primary_color` varchar(20) DEFAULT '#0d6efd',
  `secondary_color` varchar(20) DEFAULT '#6c757d',
  `contact_email` varchar(255) DEFAULT 'info@ai.kfs.edu.eg',
  `about_text` text,
  `facebook_link` varchar(255) DEFAULT NULL,
  `github_org_link` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدخال الإعدادات الافتراضية
INSERT INTO `site_settings` (`site_name`, `site_description`, `about_text`) VALUES
('منصة مشاريع ذكاء اصطناعي كفر الشيخ', 'المنصة الرسمية لعرض مشاريع تخرج وفصلية لطلاب كلية الذكاء الاصطناعي بجامعة كفر الشيخ.', 'نحن نسعى لتوثيق إبداعات طلابنا في مجالات تعلم الآلة، الروبوتات، والأنظمة المدمجة.');

-- --------------------------------------------------------
-- 2. جدول المديرين (لوحة التحكم)
-- --------------------------------------------------------
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL, -- يجب تشفير كلمة المرور باستخدام password_hash() في PHP
  `role` enum('super_admin','admin') DEFAULT 'admin',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- إدخال أدمن افتراضي (كلمة المرور هنا هي: 123456 ومشفرة بـ bcrypt)
INSERT INTO `admins` (`name`, `email`, `password_hash`, `role`) VALUES
('مدير النظام', 'admin@ai.kfs.edu.eg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'super_admin');

-- --------------------------------------------------------
-- 3. جدول المشاريع الرئيسي
-- --------------------------------------------------------
CREATE TABLE `projects` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `project_type` enum('hardware','software','mixed') NOT NULL, -- نوع المشروع
  `main_image` varchar(255) DEFAULT 'assets/img/projects/default.jpg',
  `github_link` varchar(255) DEFAULT NULL,
  `demo_link` varchar(255) DEFAULT NULL, -- رابط يوتيوب أو موقع حي للمشروع
  `team_name` varchar(150) DEFAULT NULL,
  `supervisor_name` varchar(150) DEFAULT NULL, -- اسم الدكتور أو المعيد
  `academic_year` varchar(20) DEFAULT NULL, -- مثال: 2023-2024
  
  -- بيانات الطالب مقدم الطلب
  `submitter_name` varchar(150) NOT NULL,
  `submitter_email` varchar(150) NOT NULL,
  `submitter_phone` varchar(20) DEFAULT NULL,
  
  -- مسابقات وجوائز (اختيارية)
  `is_winner` tinyint(1) DEFAULT 0, -- 1 إذا كان المشروع فائزاً في مسابقة، 0 بخلاف ذلك
  `competition_name` varchar(255) DEFAULT NULL, -- اسم المسابقة
  `competition_rank` varchar(100) DEFAULT NULL, -- المركز (مثل: المركز الأول)
  
  -- نظام المراجعة
  `status` enum('pending','approved','rejected') DEFAULT 'pending', -- افتراضياً يكون معلق حتى يقبله الأدمن
  `admin_notes` text DEFAULT NULL, -- ملاحظات الأدمن في حال الرفض
  
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. جدول معرض صور المشروع
-- --------------------------------------------------------
CREATE TABLE `project_images` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `image_url` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL, -- وصف قصير للصورة (اختياري)
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `fk_project_images` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. جدول التقنيات والقطع (Hardware & Software)
-- --------------------------------------------------------
CREATE TABLE `project_technologies` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `item_name` varchar(150) NOT NULL, -- اسم التقنية (Python, React) أو القطعة (Raspberry Pi, Arduino)
  `item_type` enum('software_tech','hardware_component') NOT NULL,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `fk_project_tech` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. جدول أعضاء فريق المشروع
-- --------------------------------------------------------
CREATE TABLE `team_members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `project_id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `role` varchar(100) DEFAULT NULL, -- مثلاً: قائد الفريق، مطور واجهات، مهندس إلكترونيات
  `photo_url` varchar(255) DEFAULT 'assets/img/members/default-avatar.png',
  `linkedin_link` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `project_id` (`project_id`),
  CONSTRAINT `fk_team_members` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================
-- إدخال بيانات تجريبية (Dummy Data) لغرض اختبار الموقع
-- ========================================================

-- مشروع 1 (سوفتوير) - تمت إضافة بيانات فوز كمثال
INSERT INTO `projects` (`id`, `title`, `description`, `project_type`, `github_link`, `team_name`, `supervisor_name`, `academic_year`, `submitter_name`, `submitter_email`, `status`, `is_winner`, `competition_name`, `competition_rank`) VALUES
(1, 'نظام التعرف على أمراض النباتات', 'تطبيق ويب يعتمد على الذكاء الاصطناعي لتحليل صور أوراق النباتات واكتشاف الأمراض باستخدام CNN.', 'software', 'https://github.com/kfs-ai/plant-disease', 'AI Visionaries', 'د. أحمد محمد', '2023-2024', 'محمود علي', 'mahmoud@example.com', 'approved', 1, 'هاكاثون الزراعة الذكية 2024', 'المركز الأول');

-- تقنيات مشروع 1
INSERT INTO `project_technologies` (`project_id`, `item_name`, `item_type`) VALUES
(1, 'Python', 'software_tech'),
(1, 'TensorFlow', 'software_tech'),
(1, 'Django', 'software_tech');

-- فريق مشروع 1
INSERT INTO `team_members` (`project_id`, `name`, `role`) VALUES
(1, 'محمود علي', 'Machine Learning Engineer'),
(1, 'سارة حسن', 'Backend Developer');

-- مشروع 2 (مدمج - هاردوير وسوفتوير) - قيد المراجعة
INSERT INTO `projects` (`id`, `title`, `description`, `project_type`, `team_name`, `supervisor_name`, `academic_year`, `submitter_name`, `submitter_email`, `status`) VALUES
(2, 'روبوت تتبع المسار وتجنب العوائق', 'روبوت ذكي باستخدام الأردوينو وكاميرا صغيرة تعتمد على معالجة الصور للملاحة المستقلة.', 'mixed', 'RoboKFS', 'م. مصطفى إبراهيم', '2023-2024', 'خالد عمر', 'khaled@example.com', 'pending');

-- تقنيات וقطع مشروع 2
INSERT INTO `project_technologies` (`project_id`, `item_name`, `item_type`) VALUES
(2, 'Arduino Mega', 'hardware_component'),
(2, 'Ultrasonic Sensor', 'hardware_component'),
(2, 'Raspberry Pi 4', 'hardware_component'),
(2, 'OpenCV', 'software_tech'),
(2, 'C++', 'software_tech');

-- فريق مشروع 2
INSERT INTO `team_members` (`project_id`, `name`, `role`) VALUES
(2, 'خالد عمر', 'Hardware Engineer'),
(2, 'يوسف سعيد', 'Computer Vision Developer');