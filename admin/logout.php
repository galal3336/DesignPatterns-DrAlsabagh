<?php
// بدء الجلسة للوصول إلى المتغيرات الحالية
session_start();

// إفراغ جميع متغيرات الجلسة
$_SESSION = array();

// تدمير الكوكي الخاصة بالجلسة إذا كانت موجودة (لمزيد من الأمان)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// تدمير الجلسة بالكامل
session_destroy();

// إعادة التوجيه إلى صفحة تسجيل الدخول
header("Location: login.php");
exit;
?>