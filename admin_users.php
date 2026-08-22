<?php
require_once 'db.php';
check_auth();

// التحقق من صلاحية مدير النظام
if (($_SESSION['role'] ?? '') !== 'admin') {
    die("عذراً، ليس لديك صلاحية الوصول لصفحة إدارة المستخدمين.");
}

$message = '';
$error = '';

// دالة جلب عنوان IP المباشر
function get_current_ip() {
    if (!empty($_SERVER['HTTP_CLIENT_IP'])) return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    return $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
}

$current_ip = get_current_ip();

// 1. إضافة مستخدم جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_user') {
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $role      = $_POST['role'] ?? 'user';

    if (!empty($username) && !empty($password)) {
        $check = $conn->prepare("SELECT id FROM users WHERE username = ?");
        $check->bind_param("s", $username);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'اسم المستخدم موجود بالفعل!';
        } else {
            $hashed_pwd = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (full_name, username, password, role, is_active) VALUES (?, ?, ?, ?, 1)");
            $stmt->bind_param("ssss", $full_name, $username, $hashed_pwd, $role);
            if ($stmt->execute()) {
                $new_id = $conn->insert_id;
                log_activity($conn, $_SESSION['user_id'], "إنشاء حساب مستخدم جديد: $username (الاسم: $full_name)", $current_ip);
                $message = 'تم إضافة المستخدم بنجاح.';
            } else {
                $error = 'حدث خطأ أثناء إضافة المستخدم.';
            }
        }
    }
}

// 2. تعديل بيانات وصلاحيات وحالة المستخدم
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_user') {
    $edit_id   = intval($_POST['user_id']);
    $full_name = trim($_POST['full_name'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $role      = $_POST['role'] ?? 'user';
    $is_active = intval($_POST['is_active']);
    $new_pass  = trim($_POST['password'] ?? '');

    if ($edit_id > 0) {
        if (!empty($new_pass)) {
            $hashed_pass = password_hash($new_pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, role = ?, is_active = ?, password = ? WHERE id = ?");
            $stmt->bind_param("sssisi", $full_name, $username, $role, $is_active, $hashed_pass, $edit_id);
            $pass_log = " وتغيير كلمة المرور";
        } else {
            $stmt = $conn->prepare("UPDATE users SET full_name = ?, username = ?, role = ?, is_active = ? WHERE id = ?");
            $stmt->bind_param("sssii", $full_name, $username, $role, $is_active, $edit_id);
            $pass_log = "";
        }

        if ($stmt->execute()) {
            $status_str = ($is_active == 1) ? 'تفعيل' : 'تجميد/حظر';
            log_activity($conn, $_SESSION['user_id'], "تعديل بيانات المستخدم ($username) - الحالة: $status_str $pass_log", $current_ip);
            $message = 'تم حفظ جميع التعديلات بنجاح.';
        } else {
            $error = 'حدث خطأ أثناء تعديل البيانات.';
        }
    }
}

// 3. حذف مستخدم
if (isset($_GET['delete'])) {
    $del_id = intval($_GET['delete']);
    if ($del_id === intval($_SESSION['user_id'])) {
        $error = 'لا يمكنك حذف حسابك الذي تقوم باستخدامه حالياً!';
    } else {
        $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt->bind_param("i", $del_id);
        if ($stmt->execute()) {
            log_activity($conn, $_SESSION['user_id'], "حذف حساب المستخدم رقم: $del_id", $current_ip);
            header("Location: admin_users.php?msg=deleted");
            exit();
        }
    }
}

// جلب المستخدمين
$users = $conn->query("
    SELECT u.*, 
           (SELECT ip_address FROM user_logs WHERE user_id = u.id AND ip_address != '' ORDER BY id DESC LIMIT 1) as last_ip,
           (SELECT created_at FROM user_logs WHERE user_id = u.id ORDER BY id DESC LIMIT 1) as last_login
    FROM users u 
    ORDER BY u.id DESC");

// جلب سجل جميع الأنشطة والتغييرات كاملة
$logs = $conn->query("
    SELECT l.*, u.full_name, u.username, u.role 
    FROM user_logs l 
    LEFT JOIN users u ON l.user_id = u.id 
    ORDER BY l.id DESC 
    LIMIT 300");
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إدارة المستخدمين والسجلات - بلدية العمارة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background-color: #f4f7f9; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .bg-sky { background-color: #0284c7; color: #fff; }
        .btn-sky { background-color: #0284c7; color: #fff; }
        .btn-sky:hover { background-color: #0369a1; color: #fff; }
        .card { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .nav-tabs .nav-link { font-weight: 600; color: #4b5563; }
        .nav-tabs .nav-link.active { color: #0284c7; border-bottom: 3px solid #0284c7; }
        @media print {
            .no-print { display: none !important; }
            body { background: #fff; }
            .card { box-shadow: none; border: 1px solid #ccc; }
        }
    </style>
</head>
<body>

<div class="container py-4">

    <!-- شريط العناوين والأزرار -->
    <div class="d-flex justify-content-between align-items-center mb-4 no-print flex-wrap gap-2">
        <div>
            <h4 class="fw-bold text-dark m-0"><i class="fa-solid fa-users-gear text-primary me-2"></i>إدارة الحسابات ورصد السجلات والتغييرات</h4>
            <small class="text-muted">مراقبة حركة الدخول، الخروج، التعديلات وطباعة إيصالات العمليات</small>
        </div>
        <div>
            <button class="btn btn-sky me-1" data-bs-toggle="modal" data-bs-target="#addUserModal">
                <i class="fa-solid fa-user-plus me-1"></i> إضافة مستخدم جديد
            </button>
            <a href="index.php" class="btn btn-dark"><i class="fa-solid fa-house me-1"></i> الرئيسية</a>
        </div>
    </div>

    <!-- التنبيهات -->
    <?php if (isset($_GET['msg']) && $_GET['msg'] === 'deleted'): ?>
        <div class="alert alert-success alert-dismissible fade show no-print">تم حذف المستخدم بنجاح.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($message): ?>
        <div class="alert alert-success alert-dismissible fade show no-print"><i class="fa-solid fa-check-circle me-1"></i> <?= htmlspecialchars($message); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show no-print"><i class="fa-solid fa-exclamation-triangle me-1"></i> <?= htmlspecialchars($error); ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
    <?php endif; ?>

    <!-- تبويبات الصفحة -->
    <ul class="nav nav-tabs mb-3 no-print" id="userTabs" role="tablist">
        <li class="nav-item">
            <button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users-panel" type="button"><i class="fa-solid fa-users me-2"></i>حسابات المستخدمين</button>
        </li>
        <li class="nav-item">
            <button class="nav-link" id="logs-tab" data-bs-toggle="tab" data-bs-target="#logs-panel" type="button"><i class="fa-solid fa-clock-rotate-left me-2"></i>سجل التغييرات والنشاطات الشامل</button>
        </li>
    </ul>

    <div class="tab-content" id="userTabsContent">
        
        <!-- التبويب الأول: المستخدمون -->
        <div class="tab-pane fade show active" id="users-panel">
            <div class="card overflow-hidden">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle text-center mb-0">
                            <thead class="table-dark">
                                <tr>
                                    <th>#</th>
                                    <th>الاسم الكامل</th>
                                    <th>اسم المستخدم</th>
                                    <th>الدور</th>
                                    <th>عنوان IP الأخير</th>
                                    <th>آخر دخول</th>
                                    <th>الحالة</th>
                                    <th class="no-print">الإجراءات</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($users && $users->num_rows > 0): $c=1; while ($u = $users->fetch_assoc()): ?>
                                <tr>
                                    <td><?= $c++; ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($u['full_name']); ?></td>
                                    <td><code><?= htmlspecialchars($u['username']); ?></code></td>
                                    <td><?= $u['role'] === 'admin' ? '<span class="badge bg-danger">مدير نظام</span>' : '<span class="badge bg-secondary">مستخدم</span>'; ?></td>
                                    <td><span class="badge bg-light text-primary border"><i class="fa-solid fa-network-wired me-1"></i><?= htmlspecialchars($u['last_ip'] ?: '127.0.0.1'); ?></span></td>
                                    <td><small class="text-muted"><?= $u['last_login'] ? date('Y-m-d H:i', strtotime($u['last_login'])) : '-'; ?></small></td>
                                    <td><?= $u['is_active'] == 1 ? '<span class="badge bg-success">مفعل</span>' : '<span class="badge bg-danger">محظور</span>'; ?></td>
                                    <td class="no-print">
                                        <button class="btn btn-sm btn-outline-primary edit-btn" data-id="<?= $u['id']; ?>" data-fullname="<?= htmlspecialchars($u['full_name']); ?>" data-username="<?= htmlspecialchars($u['username']); ?>" data-role="<?= $u['role']; ?>" data-active="<?= $u['is_active']; ?>" data-bs-toggle="modal" data-bs-target="#editUserModal">
                                            <i class="fa-solid fa-user-pen"></i> تعديل
                                        </button>
                                        <?php if (intval($u['id']) !== intval($_SESSION['user_id'])): ?>
                                            <a href="admin_users.php?delete=<?= $u['id']; ?>" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟')" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-user-xmark"></i> حذف</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- التبويب الثاني: سجل الأنشطة والتغيرات الشامل -->
        <div class="tab-pane fade" id="logs-panel">
            <div class="card overflow-hidden">
                <div class="card-header bg-white d-flex justify-content-between align-items-center py-3">
                    <h6 class="fw-bold m-0 text-secondary"><i class="fa-solid fa-list-check me-2"></i>جميع الحركات، التعديلات وسجلات الدخول/الخروج</h6>
                    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-print me-1"></i> طباعة السجل الكامل</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover align-middle text-center mb-0">
                            <thead class="table-secondary">
                                <tr>
                                    <th>رقم الحركة</th>
                                    <th>المستخدم</th>
                                    <th>الصفة</th>
                                    <th>التغيير / الإجراء المتخذ</th>
                                    <th>عنوان IP</th>
                                    <th>التاريخ والوقت</th>
                                    <th class="no-print">طباعة التقرير</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($logs && $logs->num_rows > 0): while ($log = $logs->fetch_assoc()): ?>
                                <tr>
                                    <td>#<?= $log['id']; ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($log['full_name'] ?: 'مستخدم محذوف'); ?> <small class="text-muted">(<?= htmlspecialchars($log['username'] ?: '-'); ?>)</small></td>
                                    <td><span class="badge bg-info text-dark"><?= $log['role'] ?? 'غير محدد'; ?></span></td>
                                    <td class="text-start px-3">
                                        <?php 
                                            $act = htmlspecialchars($log['action']);
                                            if (str_contains($act, 'دخول')) echo '<span class="text-success fw-bold"><i class="fa-solid fa-right-to-bracket me-1"></i> '.$act.'</span>';
                                            elseif (str_contains($act, 'خروج')) echo '<span class="text-warning fw-bold"><i class="fa-solid fa-right-from-bracket me-1"></i> '.$act.'</span>';
                                            elseif (str_contains($act, 'حذف')) echo '<span class="text-danger fw-bold"><i class="fa-solid fa-trash me-1"></i> '.$act.'</span>';
                                            else echo '<span class="text-dark"><i class="fa-solid fa-pen-to-square me-1"></i> '.$act.'</span>';
                                        ?>
                                    </td>
                                    <td><code><?= htmlspecialchars($log['ip_address'] ?: '127.0.0.1'); ?></code></td>
                                    <td><small><?= date('Y-m-d | h:i A', strtotime($log['created_at'])); ?></small></td>
                                    <td class="no-print">
                                        <button onclick="printSingleChange('<?= $log['id']; ?>', '<?= htmlspecialchars($log['full_name']); ?>', '<?= htmlspecialchars($log['username']); ?>', '<?= htmlspecialchars(addslashes($log['action'])); ?>', '<?= htmlspecialchars($log['ip_address'] ?: '127.0.0.1'); ?>', '<?= date('Y-m-d H:i:s', strtotime($log['created_at'])); ?>')" class="btn btn-sm btn-outline-dark">
                                            <i class="fa-solid fa-file-contract me-1"></i> طباعة التقرير
                                        </button>
                                    </td>
                                </tr>
                                <?php endwhile; else: ?>
                                <tr><td colspan="7" class="text-muted py-4">لا توجد حركات أو تغييرات مسجلة حتى الآن.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<!-- Modal إضافة مستخدم -->
<div class="modal fade" id="addUserModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="" class="modal-content border-0 shadow">
      <input type="hidden" name="action" value="add_user">
      <div class="modal-header bg-sky text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i> إضافة مستخدم جديد</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4 row g-3">
        <div class="col-12"><label class="form-label fw-bold">الاسم الكامل</label><input type="text" name="full_name" class="form-control" required placeholder="مثال: علي حسين"></div>
        <div class="col-12"><label class="form-label fw-bold">اسم المستخدم</label><input type="text" name="username" class="form-control" required placeholder="مثال: ali2026"></div>
        <div class="col-12"><label class="form-label fw-bold">كلمة المرور</label><input type="password" name="password" class="form-control" required placeholder="••••••••"></div>
        <div class="col-12">
            <label class="form-label fw-bold">الدور والصلاحية</label>
            <select name="role" class="form-select">
                <option value="user">مستخدم عادي</option>
                <option value="admin">مدير نظام</option>
            </select>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn btn-sky px-4">حفظ المستخدم</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal تعديل مستخدم -->
<div class="modal fade" id="editUserModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <form method="POST" action="" class="modal-content border-0 shadow">
      <input type="hidden" name="action" value="edit_user">
      <input type="hidden" name="user_id" id="edit_user_id">
      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen me-2"></i> تعديل بيانات الحساب</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body p-4 row g-3">
        <div class="col-12"><label class="form-label fw-bold">الاسم الكامل</label><input type="text" name="full_name" id="edit_fullname" class="form-control" required></div>
        <div class="col-12"><label class="form-label fw-bold">اسم المستخدم</label><input type="text" name="username" id="edit_username" class="form-control" required></div>
        <div class="col-12"><label class="form-label fw-bold">كلمة المرور الجديدة (اختياري)</label><input type="password" name="password" class="form-control" placeholder="أتركها فارغة إذا لم ترد التغيير"></div>
        <div class="col-md-6">
            <label class="form-label fw-bold">الصلاحية</label>
            <select name="role" id="edit_role" class="form-select">
                <option value="user">مستخدم عادي</option>
                <option value="admin">مدير نظام</option>
            </select>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-bold">حالة الحساب</label>
            <select name="is_active" id="edit_active" class="form-select">
                <option value="1">مفعل (نشط)</option>
                <option value="0">محظور (تجميد)</option>
            </select>
        </div>
      </div>
      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn btn-primary px-4">حفظ التغييرات</button>
      </div>
    </form>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// تعبئة البيانات في نافذة التعديل
document.querySelectorAll('.edit-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('edit_user_id').value = this.dataset.id;
        document.getElementById('edit_fullname').value = this.dataset.fullname;
        document.getElementById('edit_username').value = this.dataset.username;
        document.getElementById('edit_role').value = this.dataset.role;
        document.getElementById('edit_active').value = this.dataset.active;
    });
});

// دالة طباعة تقرير فردي مخصص لتغيير/إجراء معيين
function printSingleChange(logId, fullName, username, action, ip, time) {
    const printWin = window.open('', '_blank');
    printWin.document.write(`
        <html lang="ar" dir="rtl">
        <head>
            <title>تقرير حركــة رقم #${logId}</title>
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
            <style>
                body { font-family: 'Segoe UI', Tahoma, sans-serif; padding: 40px; background: #fff; }
                .report-box { border: 2px solid #000; padding: 25px; border-radius: 8px; }
                .header-title { border-bottom: 2px dashed #000; padding-bottom: 15px; margin-bottom: 25px; }
            </style>
        </head>
        <body>
            <div class="report-box">
                <div class="text-center header-title">
                    <h3 class="fw-bold mb-1">جمهورية العراق - وزارة الإعمار والإسكان والبلديات</h3>
                    <h4 class="fw-bold mb-2">مديرية بلدية العمارة</h4>
                    <h5>تقرير تدقيق حركة مستخدم (سجل رقم #${logId})</h5>
                </div>

                <table class="table table-bordered my-4 align-middle fs-5">
                    <tr><th class="bg-light" style="width:30%;">اسم الموظف / المستخدم</th><td><strong>${fullName}</strong> (${username})</td></tr>
                    <tr><th class="bg-light">نوع التغيير / الإجراء</th><td class="text-primary"><strong>${action}</strong></td></tr>
                    <tr><th class="bg-light">عنوان الـ IP المستخدم</th><td><code>${ip}</code></td></tr>
                    <tr><th class="bg-light">تاريخ ووقت التنفيذ</th><td>${time}</td></tr>
                </table>

                <div class="row mt-5 text-center">
                    <div class="col-6">
                        <p class="fw-bold">توقيع مسئول النظام والشبكات</p>
                        <p class="mt-4">________________________</p>
                    </div>
                    <div class="col-6">
                        <p class="fw-bold">ختم التدقيق والرقابة الداخلية</p>
                        <p class="mt-4">________________________</p>
                    </div>
                </div>
            </div>
            <script>window.onload = function() { window.print(); window.close(); }<\/script>
        </body>
        </html>
    `);
    printWin.document.close();
}
</script>
</body>
</html>