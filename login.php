<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';

// إذا كان المستخدم مسجلاً لدخوله بالفعل، يتم توجيهه مباشرة للرئيسية
if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// دالة لجلب عنوان الـ IP المباشر والحقيقي للمستخدم
function get_client_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
        return $_SERVER['HTTP_CLIENT_IP'];
    } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        // في حال استخدام خادم وكيل (Proxy)، نأخذ أول عنوان IP في القائمة
        $ips = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
        return trim($ips[0]);
    }
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (!empty($username) && !empty($password)) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            if ($user['is_active'] == 0) {
                $error = 'هذا الحساب محظور حالياً! يرجى مراجعة مدير النظام.';
            } elseif (password_verify($password, $user['password'])) {
                $_SESSION['user_id']   = $user['id'];
                $_SESSION['full_name'] = $user['full_name'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['role']      = $user['role'];

                // جلب عنوان الـ IP الحقيقي
                $user_ip = get_client_ip();

                // تسجيل النشاط مع عنوان الـ IP
                if (function_exists('log_activity')) {
                    log_activity($conn, $user['id'], "تسجيل دخول ناجح إلى النظام", $user_ip);
                }

                header("Location: index.php");
                exit();
            } else {
                $error = 'كلمة المرور غير صحيحة!';
            }
        } else {
            $error = 'اسم المستخدم غير موجود!';
        }
        $stmt->close();
    } else {
        $error = 'يرجى إدخال اسم المستخدم وكلمة المرور!';
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - مديرية بلدية العمارة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { 
            background-color: #f0f4f8; 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
        }
        .login-card { 
            max-width: 420px; 
            border: none; 
            border-radius: 14px; 
            box-shadow: 0 10px 30px rgba(0,0,0,0.08); 
        }
        .bg-sky { 
            background-color: #0284c7; 
            color: #ffffff; 
        }
        .btn-sky { 
            background-color: #0284c7; 
            color: #ffffff; 
            border: none; 
            transition: all 0.2s ease-in-out;
        }
        .btn-sky:hover { 
            background-color: #0369a1; 
            color: #ffffff; 
        }
        .form-control:focus {
            border-color: #38bdf8;
            box-shadow: 0 0 0 0.25rem rgba(56, 189, 248, 0.25);
        }
    </style>
</head>
<body class="d-flex align-items-center min-vh-100 py-4">
<div class="container">
    <div class="card login-card mx-auto overflow-hidden">
        <div class="p-4 text-center bg-sky">
            <i class="fa-solid fa-building-user display-4 mb-2"></i>
            <h5 class="fw-bold mb-1">مديرية بلدية العمارة</h5>
            <small class="opacity-75">برنامج الترفيعات والعلاوات</small>
        </div>
        <div class="card-body p-4">
            <?php if ($error): ?>
                <div class="alert alert-danger py-2 fs-6 text-center" role="alert">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i> <?= htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="mb-3">
                    <label class="form-label text-secondary fw-semibold">اسم المستخدم</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-user"></i></span>
                        <input type="text" name="username" class="form-control bg-light" required placeholder="أدخل اسم المستخدم" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="form-label text-secondary fw-semibold">كلمة المرور</label>
                    <div class="input-group">
                        <span class="input-group-text bg-light text-secondary"><i class="fa-solid fa-lock"></i></span>
                        <input type="password" name="password" class="form-control bg-light" required placeholder="••••••••">
                    </div>
                </div>
                <button type="submit" class="btn btn-sky w-100 py-2 fw-bold rounded-2">
                    <i class="fa-solid fa-right-to-bracket me-1"></i> دخول للنظام
                </button>
            </form>
        </div>
    </div>
</div>
</body>
</html>