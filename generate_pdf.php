<?php
require_once 'db.php';
check_auth();

$emp = null;
$promo = null;

if (isset($_GET['emp_id'])) {
    $id = intval($_GET['emp_id']);
    $emp = $conn->query("SELECT * FROM employees WHERE id = $id")->fetch_assoc();
} elseif (isset($_GET['promo_id'])) {
    $id = intval($_GET['promo_id']);
    $promo = $conn->query("SELECT p.*, e.full_name, e.national_id FROM promotions p JOIN employees e ON p.employee_id = e.id WHERE p.id = $id")->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تقرير رسمي - بلدية العمارة</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <style>
        body { background: #fff; font-family: 'Segoe UI', Tahoma, sans-serif; }
        .report-box { border: 2px solid #000; padding: 30px; margin: 20px auto; max-width: 800px; }
        @media print { .no-print { display: none; } }
    </style>
</head>
<body onload="window.print()">

<div class="text-center my-3 no-print">
    <button onclick="window.print()" class="btn btn-primary">طباعة التقرير</button>
</div>

<div class="report-box">
    <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <div>
            <h5>جمهورية العراق</h5>
            <h5>وزارة الإعمار والإسكان والبلديات العامة</h5>
            <h6>مديرية بلدية العمارة</h6>
        </div>
        <div class="text-center">
            <h4 class="fw-bold">تقرير الخدمة والترفيعات الرسمية</h4>
            <small>التاريخ: <?= date('Y/m/d'); ?></small>
        </div>
    </div>

    <?php if ($emp): ?>
        <h5 class="text-center fw-bold mb-3">بطاقة تفاصيل الموظف</h5>
        <table class="table table-bordered text-end">
            <tr><th width="30%">الاسم الكامل:</th><td><?= htmlspecialchars($emp['full_name']); ?></td></tr>
            <tr><th>الشهادة:</th><td><?= htmlspecialchars($emp['qualification']); ?></td></tr>
            <tr><th>محل وتاريخ الولادة:</th><td><?= htmlspecialchars($emp['birth_place_date']); ?></td></tr>
            <tr><th>الحالة الاجتماعية:</th><td><?= htmlspecialchars($emp['social_status']); ?></td></tr>
            <tr><th>رقم الهاتف:</th><td><?= htmlspecialchars($emp['phone']); ?></td></tr>
            <tr><th>عنوان السكن:</th><td><?= htmlspecialchars($emp['address']); ?></td></tr>
            <tr><th>رقم البطاقة الوطنية:</th><td><?= htmlspecialchars($emp['national_id']); ?></td></tr>
            <tr><th>الراتب الاسمي الحالي:</th><td><?= number_format($emp['nominal_salary']); ?> دينار عراقي</td></tr>
        </table>
    <?php endif; ?>

    <?php if ($promo): ?>
        <h5 class="text-center fw-bold mb-3">قرار ترفيع وعلاوة موظف</h5>
        <table class="table table-bordered text-end">
            <tr><th width="30%">اسم الموظف:</th><td><?= htmlspecialchars($promo['full_name']); ?></td></tr>
            <tr><th>الدرجة الجديدة:</th><td>الدرجة <?= $promo['degree']; ?></td></tr>
            <tr><th>المرحلة الجديدة:</th><td>المرحلة <?= $promo['stage']; ?></td></tr>
            <tr><th>كتب الشكر والتقدير:</th><td><?= $promo['thanks_letters_count']; ?> كتاب</td></tr>
            <tr><th>الراتب بعد الترفيع:</th><td><?= number_format($promo['nominal_salary']); ?> دينار عراقي</td></tr>
            <tr><th>تاريخ استحقاق الترفيع:</th><td><?= $promo['last_promotion_date']; ?></td></tr>
        </table>
    <?php endif; ?>

    <div class="row mt-5 text-center">
        <div class="col-6">
            <p>منظم التقرير</p>
            <br>
            <p>التوقيع: ....................</p>
        </div>
        <div class="col-6">
            <p>مديرية بلدية العمارة / الموارد البشرية</p>
            <br>
            <p>التوقيع والختم الرسمي</p>
        </div>
    </div>
</div>

</body>
</html>