<?php
require_once 'db.php';
check_auth();

$msg = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old_pass = $_POST['old_password'];
    $new_pass = $_POST['new_password'];

    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();

    if (password_verify($old_pass, $user['password'])) {
        $hashed = password_hash($new_pass, PASSWORD_DEFAULT);
        $update = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
        $update->bind_param("si", $hashed, $_SESSION['user_id']);
        $update->execute();

        log_activity($conn, $_SESSION['user_id'], "تغيير كلمة المرور بنجاح");
        $msg = "تم تغيير كلمة المرور بنجاح!";
    } else {
        $error = "كلمة المرور القديمة غير صحيحة!";
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تغيير كلمة المرور - بلدية العمارة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-light">

<div class="container my-5" style="max-width: 500px;">
    <div class="card shadow-sm border-0">
        <div class="card-header bg-secondary text-white py-3">
            <h5 class="mb-0 fw-bold"><i class="fa-solid fa-key me-2"></i> تغيير كلمة المرور</h5>
        </div>
        <div class="card-body p-4">
            <?php if ($msg): ?><div class="alert alert-success"><?= $msg; ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $error; ?></div><?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">كلمة المرور القديمة</label>
                    <input type="password" name="old_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">كلمة المرور الجديدة</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="index.php" class="btn btn-outline-secondary">رجوع</a>
                    <button type="submit" class="btn btn-primary px-4">حفظ التغييرات</button>
                </div>
            </form>
        </div>
    </div>
</div>

</body>
</html>