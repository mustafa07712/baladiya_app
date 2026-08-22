<?php
require_once 'db.php';
check_auth();

// إحصائيات سريعة
$emp_count = $conn->query("SELECT COUNT(*) as count FROM employees")->fetch_assoc()['count'];
$promo_count = $conn->query("SELECT COUNT(*) as count FROM promotions")->fetch_assoc()['count'];
$users_count = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>الرئيسية - بلدية العمارة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f8fafc; font-family: 'Segoe UI', sans-serif; }
        .navbar-custom { background-color: #0284c7; }
        .card-menu { border: none; border-radius: 10px; transition: transform 0.2s, box-shadow 0.2s; text-decoration: none; color: inherit; }
        .card-menu:hover { transform: translateY(-3px); box-shadow: 0 8px 20px rgba(0,0,0,0.08); color: inherit; }
        .icon-box { width: 60px; height: 60px; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 24px; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark navbar-custom shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fa-solid fa-building-columns me-2"></i> مديرية بلدية العمارة
        </a>
        <div class="d-flex align-items-center">
            <span class="text-white me-3"><i class="fa-solid fa-circle-user"></i> أهلاً بك، <strong><?= htmlspecialchars($_SESSION['full_name']); ?></strong></span>
            <a href="logout.php" class="btn btn-outline-light btn-sm"><i class="fa-solid fa-arrow-right-from-bracket"></i> خروج</a>
        </div>
    </div>
</nav>

<div class="container my-5">
    <div class="p-4 bg-white rounded-3 shadow-sm mb-4 border-start border-4 border-info">
        <h4 class="text-secondary fw-bold">أهلاً وسهلاً بك في نظام الترفيعات والعلاوات الإلكتروني</h4>
        <p class="text-muted mb-0">يمكنك إدارة الموظفين، تنفيذ الترفيعات والعلاوات طبقاً لقانون الخدمة المدنية العراقي، وإدارة المستخدمين والتقارير من المنافذ التالية:</p>
    </div>

    <div class="row g-4">
        <!-- نافذة الموظفين -->
        <div class="col-md-4">
            <a href="employees.php" class="card card-menu p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center">
                    <div class="icon-box bg-info bg-opacity-10 text-info me-3">
                        <i class="fa-solid fa-address-book"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">الموظفين العامة</h5>
                        <small class="text-muted"><?= $emp_count; ?> موظف مسجل</small>
                    </div>
                </div>
            </a>
        </div>

        <!-- نافذة الترفيعات والعلاوات -->
        <div class="col-md-4">
            <a href="promotions.php" class="card card-menu p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center">
                    <div class="icon-box bg-success bg-opacity-10 text-success me-3">
                        <i class="fa-solid fa-award"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">الترفيعات والعلاوات</h5>
                        <small class="text-muted"><?= $promo_count; ?> حركة ترفيع وعلاوة</small>
                    </div>
                </div>
            </a>
        </div>

        <!-- نافذة مدير النظام -->
        <?php if ($_SESSION['role'] === 'admin'): ?>
        <div class="col-md-4">
            <a href="admin_users.php" class="card card-menu p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center">
                    <div class="icon-box bg-warning bg-opacity-10 text-warning me-3">
                        <i class="fa-solid fa-user-shield"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">إدارة المستخدمين والسجلات</h5>
                        <small class="text-muted"><?= $users_count; ?> مستخدمين مسجلين</small>
                    </div>
                </div>
            </a>
        </div>
        <?php endif; ?>

        <!-- تغيير كلمة المرور -->
        <div class="col-md-4">
            <a href="change_password.php" class="card card-menu p-3 shadow-sm bg-white">
                <div class="d-flex align-items-center">
                    <div class="icon-box bg-secondary bg-opacity-10 text-secondary me-3">
                        <i class="fa-solid fa-key"></i>
                    </div>
                    <div>
                        <h5 class="fw-bold mb-1">تغيير كلمة المرور</h5>
                        <small class="text-muted">تحديث الحساب الشخصي</small>
                    </div>
                </div>
            </a>
        </div>
    </div>
</div>

</body>
</html>