<?php
require_once 'db.php';
check_auth();

// دالة تنظيف النصوص وحمايتها
function sanitize_data($text) {
    if (empty($text)) return '';
    $cleaned = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $text);
    $cleaned = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $cleaned);
    return trim($cleaned);
}

// 1. معالجة إضافة استحقاق الترفيع والعلاوة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_promotion') {
    $emp_id = intval($_POST['employee_id']);
    $qualification = sanitize_data($_POST['qualification'] ?? '');
    $social_status = sanitize_data($_POST['social_status'] ?? '');
    $nominal_salary = floatval($_POST['nominal_salary'] ?? 0);
    $degree = intval($_POST['degree'] ?? 1);
    $stage = intval($_POST['stage'] ?? 1);
    $last_promotion_date = !empty($_POST['last_promotion_date']) ? $_POST['last_promotion_date'] : date('Y-m-d');
    $thanks_count = intval($_POST['thanks_letters_count'] ?? 0);

    if ($emp_id > 0) {
        $stmt = $conn->prepare("INSERT INTO promotions (employee_id, qualification, social_status, nominal_salary, degree, stage, last_promotion_date, thanks_letters_count) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("issdiisi", $emp_id, $qualification, $social_status, $nominal_salary, $degree, $stage, $last_promotion_date, $thanks_count);
        $stmt->execute();

        // تحديث الراتب الاسمي بجدول الموظفين
        $update_emp = $conn->prepare("UPDATE employees SET nominal_salary = ? WHERE id = ?");
        $update_emp->bind_param("di", $nominal_salary, $emp_id);
        $update_emp->execute();

        $user_id = $_SESSION['user_id'] ?? 1;
        log_activity($conn, $user_id, "إضافة استحقاق علاوة/ترفيع للموظف رقم: $emp_id");
    }

    header("Location: promotions.php");
    exit();
}

// 2. معالجة تعديل سجل الترفيع والعلاوة
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_promotion') {
    $promo_id = intval($_POST['promo_id']);
    $emp_id = intval($_POST['employee_id']);
    $nominal_salary = floatval($_POST['nominal_salary'] ?? 0);
    $degree = intval($_POST['degree'] ?? 1);
    $stage = intval($_POST['stage'] ?? 1);
    $last_promotion_date = !empty($_POST['last_promotion_date']) ? $_POST['last_promotion_date'] : date('Y-m-d');
    $thanks_count = intval($_POST['thanks_letters_count'] ?? 0);

    if ($promo_id > 0) {
        $stmt = $conn->prepare("UPDATE promotions SET degree = ?, stage = ?, nominal_salary = ?, last_promotion_date = ?, thanks_letters_count = ? WHERE id = ?");
        $stmt->bind_param("iidsii", $degree, $stage, $nominal_salary, $last_promotion_date, $thanks_count, $promo_id);
        $stmt->execute();

        if ($emp_id > 0) {
            $update_emp = $conn->prepare("UPDATE employees SET nominal_salary = ? WHERE id = ?");
            $update_emp->bind_param("di", $nominal_salary, $emp_id);
            $update_emp->execute();
        }

        $user_id = $_SESSION['user_id'] ?? 1;
        log_activity($conn, $user_id, "تعديل سجل الترفيع/العلاوة رقم: $promo_id");
    }

    header("Location: promotions.php");
    exit();
}

// 3. معالجة حذف سجل
if (isset($_GET['delete'])) {
    $promo_id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM promotions WHERE id = ?");
    $stmt->bind_param("i", $promo_id);
    $stmt->execute();

    $user_id = $_SESSION['user_id'] ?? 1;
    log_activity($conn, $user_id, "حذف سجل الترفيع رقم: $promo_id");

    header("Location: promotions.php");
    exit();
}

// 4. جلب البيانات مع البحث
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $conn->prepare("SELECT 
                                p.id AS promo_id,
                                p.employee_id,
                                p.degree,
                                p.stage,
                                p.nominal_salary AS promo_salary,
                                p.last_promotion_date,
                                p.thanks_letters_count,
                                p.qualification AS promo_qual,
                                p.social_status AS promo_soc,
                                e.full_name AS employee_name,
                                e.national_id,
                                e.job_title,
                                e.qualification AS emp_qual,
                                e.social_status AS emp_soc
                            FROM promotions p 
                            JOIN employees e ON p.employee_id = e.id 
                            WHERE e.full_name LIKE ? OR e.national_id LIKE ? 
                            ORDER BY p.id DESC");
    $param = "%$search%";
    $stmt->bind_param("ss", $param, $param);
    $stmt->execute();
    $promotions = $stmt->get_result();
} else {
    $sql = "SELECT 
                p.id AS promo_id,
                p.employee_id,
                p.degree,
                p.stage,
                p.nominal_salary AS promo_salary,
                p.last_promotion_date,
                p.thanks_letters_count,
                p.qualification AS promo_qual,
                p.social_status AS promo_soc,
                e.full_name AS employee_name,
                e.national_id,
                e.job_title,
                e.qualification AS emp_qual,
                e.social_status AS emp_soc
            FROM promotions p 
            JOIN employees e ON p.employee_id = e.id 
            ORDER BY p.id DESC";
    $promotions = $conn->query($sql);
}

// 5. جلب قائمة الموظفين
$employees_list = $conn->query("SELECT * FROM employees ORDER BY full_name ASC");
$all_employees = [];
if ($employees_list) {
    while ($row = $employees_list->fetch_assoc()) {
        $row['full_name'] = sanitize_data($row['full_name']);
        $row['qualification'] = sanitize_data($row['qualification'] ?? '');
        $row['social_status'] = sanitize_data($row['social_status'] ?? '');
        $all_employees[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>نافذة الترفيعات والعلاوات - مديرية بلدية العمارة</title>
    <!-- Bootstrap RTL -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --sky-blue: #0288d1;
            --sky-blue-light: #e0f7fa;
            --sky-blue-hover: #0277bd;
        }

        body {
            background-color: #f4f7f9;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            direction: rtl;
            text-align: right;
        }

        .header-bg {
            background-color: var(--sky-blue-light);
            border-bottom: 2px solid #b2ebf2;
        }

        .custom-table-wrapper {
            width: 100%;
            overflow-x: auto !important;
            border: 1px solid #e0e0e0;
            border-radius: 0.5rem;
            background-color: #ffffff;
        }

        .custom-table-wrapper table {
            min-width: 1250px !important;
            margin-bottom: 0;
        }

        .custom-table-wrapper th, 
        .custom-table-wrapper td {
            white-space: nowrap !important;
            vertical-align: middle;
            padding: 0.75rem 0.8rem;
        }

        .btn-sky {
            background-color: var(--sky-blue);
            color: #ffffff;
            border: none;
        }

        .btn-sky:hover {
            background-color: var(--sky-blue-hover);
            color: #ffffff;
        }

        .print-header-all {
            display: none;
        }

        /* ===== قواعد الشاشة والطباعة المضمونة للمحاذاة لليمين ===== */
        .print-table th, 
        .print-table td {
            text-align: right !important;
            direction: rtl !important;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 10mm;
            }

            html, body {
                direction: rtl !important;
                text-align: right !important;
                background: #fff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            body * {
                visibility: hidden;
            }

            .no-print {
                display: none !important;
            }

            /* طباعة الاستمارة الفردية */
            body.printing-single #singlePrintArea, 
            body.printing-single #singlePrintArea * {
                visibility: visible !important;
            }

            body.printing-single #singlePrintArea {
                position: absolute !important;
                top: 0 !important;
                right: 0 !important;
                left: 0 !important;
                width: 100% !important;
                direction: rtl !important;
                text-align: right !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            body.printing-single table.print-table {
                width: 100% !important;
                direction: rtl !important;
                border-collapse: collapse !important;
                margin-top: 15px !important;
            }

            body.printing-single table.print-table th, 
            body.printing-single table.print-table td {
                text-align: right !important;
                direction: rtl !important;
                border: 1px solid #000 !important;
                padding: 10px 12px !important;
                font-size: 11pt !important;
            }

            body.printing-single table.print-table th {
                background-color: #f8f9fa !important;
                width: 35% !important;
            }

            body.printing-single table.print-table td {
                width: 65% !important;
            }

            /* طباعة السجل العام */
            body.printing-all .print-header-all,
            body.printing-all .print-header-all *,
            body.printing-all .custom-table-wrapper,
            body.printing-all .custom-table-wrapper * {
                visibility: visible !important;
            }

            body.printing-all .print-header-all {
                display: block !important;
                position: absolute !important;
                top: 0 !important;
                right: 0 !important;
                width: 100% !important;
                direction: rtl !important;
                text-align: center !important;
            }

            body.printing-all .custom-table-wrapper {
                position: absolute !important;
                top: 130px !important;
                right: 0 !important;
                width: 100% !important;
                border: none !important;
            }

            body.printing-all table {
                width: 100% !important;
                min-width: 100% !important;
                border: 1px solid #000 !important;
                direction: rtl !important;
            }

            body.printing-all th, 
            body.printing-all td {
                border: 1px solid #000 !important;
                font-size: 9pt !important;
                color: #000 !important;
                text-align: center !important;
                padding: 5px !important;
            }

            .print-date-box {
                display: block !important;
                font-size: 10pt !important;
                font-weight: bold !important;
                text-align: right !important;
                direction: rtl !important;
                margin-bottom: 10px !important;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid px-4 my-4">

    <!-- هيدر طباعة السجل الكامل -->
    <div class="print-header-all">
        <div class="print-date-box">
            تاريخ الطباعة: <span class="print-current-date"></span>
        </div>
        <h3 class="fw-bold mb-1">جمهورية العراق - وزارة الإعمار والإسكان والبلديات العامة</h3>
        <h4 class="fw-bold mb-1">مديرية بلدية العمارة - قسم الشؤون الإدارية والمالية</h4>
        <h5 class="fw-bold mb-3">سجل استحقاق الترفيعات والعلاوات السنوية العام</h5>
        <hr class="border-2 opacity-100 mb-3">
    </div>

    <!-- شريط العنوان والروابط -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body p-3 header-bg rounded d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="m-0 fw-bold text-dark">
                <i class="fa-solid fa-award text-info me-2"></i> سجل الترفيعات والعلاوات السنوية
            </h4>
            <div class="d-flex gap-2 flex-wrap">
                <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-house me-1"></i> الرئيسية</a>
                <a href="employees.php" class="btn btn-outline-primary"><i class="fa-solid fa-users me-1"></i> سجل الموظفين</a>
                <button onclick="printAllRecords()" class="btn btn-outline-dark"><i class="fa-solid fa-print me-1"></i> طباعة السجل العام</button>
                <button class="btn btn-sky" data-bs-toggle="modal" data-bs-target="#addPromoModal"><i class="fa-solid fa-plus me-1"></i> إضافة ترفيع / علاوة</button>
            </div>
        </div>
    </div>

    <!-- شريط البحث -->
    <form class="row g-2 mb-3 no-print" method="GET" action="promotions.php">
        <div class="col-md-5 col-lg-4">
            <div class="input-group">
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" class="form-control" placeholder="ابحث باسم الموظف أو رقم الهوية...">
                <button type="submit" class="btn btn-sky"><i class="fa-solid fa-magnifying-glass me-1"></i> بحث</button>
                <?php if ($search !== ''): ?>
                    <a href="promotions.php" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> إلغاء</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- جدول عرض العلاوات والترفيعات -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="custom-table-wrapper">
                <table class="table table-hover align-middle text-center mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>اسم الموظف</th>
                            <th>الشهادة</th>
                            <th>الحالة الاجتماعية</th>
                            <th>الدرجة</th>
                            <th>المرحلة</th>
                            <th>الراتب الاسمي</th>
                            <th>تاريخ الاستحقاق</th>
                            <th>كتب الشكر</th>
                            <th class="no-print">الإجراءات والطباعة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($promotions && $promotions->num_rows > 0): ?>
                            <?php while ($p = $promotions->fetch_assoc()): ?>
                            <?php 
                                $emp_name = sanitize_data($p['employee_name'] ?? '');
                                $job_title = sanitize_data($p['job_title'] ?? 'موظف');
                                $national_id = sanitize_data($p['national_id'] ?? 'غير مدخل');
                                $qual_raw = !empty($p['emp_qual']) ? $p['emp_qual'] : ($p['promo_qual'] ?? '');
                                $qual = sanitize_data($qual_raw ?: 'غير محدد');
                                $soc_raw = !empty($p['emp_soc']) ? $p['emp_soc'] : ($p['promo_soc'] ?? '');
                                $soc = sanitize_data($soc_raw ?: 'غير محدد');
                                $degree = $p['degree'] ?? 1;
                                $stage = $p['stage'] ?? 1;
                                $salary = $p['promo_salary'] ?? 0;
                                $date = !empty($p['last_promotion_date']) ? $p['last_promotion_date'] : 'غير محدد';
                                $thanks = $p['thanks_letters_count'] ?? 0;
                            ?>
                            <tr>
                                <td><?= $p['promo_id']; ?></td>
                                <td class="text-start"><strong><?= htmlspecialchars($emp_name); ?></strong></td>
                                <td><?= htmlspecialchars($qual); ?></td>
                                <td><?= htmlspecialchars($soc); ?></td>
                                <td><span class="badge bg-info text-dark">الدرجة <?= $degree; ?></span></td>
                                <td><span class="badge bg-secondary">المرحلة <?= $stage; ?></span></td>
                                <td class="fw-bold text-success"><?= number_format($salary); ?> د.ع</td>
                                <td><?= htmlspecialchars($date); ?></td>
                                <td><span class="badge bg-warning text-dark"><?= $thanks; ?> كتاب</span></td>
                                <td class="no-print">
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-dark me-1 print-single-btn"
                                            data-name="<?= htmlspecialchars($emp_name); ?>"
                                            data-title="<?= htmlspecialchars($job_title); ?>"
                                            data-nid="<?= htmlspecialchars($national_id); ?>"
                                            data-qual="<?= htmlspecialchars($qual); ?>"
                                            data-soc="<?= htmlspecialchars($soc); ?>"
                                            data-degree="<?= $degree; ?>"
                                            data-stage="<?= $stage; ?>"
                                            data-salary="<?= number_format($salary); ?>"
                                            data-date="<?= htmlspecialchars($date); ?>"
                                            data-thanks="<?= $thanks; ?>">
                                        <i class="fa-solid fa-print"></i> طباعة
                                    </button>

                                    <button type="button" 
                                            class="btn btn-sm btn-outline-primary me-1 edit-promo-btn"
                                            data-id="<?= $p['promo_id']; ?>"
                                            data-empid="<?= $p['employee_id'] ?? ''; ?>"
                                            data-empname="<?= htmlspecialchars($emp_name); ?>"
                                            data-qual="<?= htmlspecialchars($qual); ?>"
                                            data-soc="<?= htmlspecialchars($soc); ?>"
                                            data-degree="<?= $degree; ?>"
                                            data-stage="<?= $stage; ?>"
                                            data-salary="<?= $salary; ?>"
                                            data-date="<?= htmlspecialchars($date); ?>"
                                            data-thanks="<?= $thanks; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editPromoModal">
                                        <i class="fa-solid fa-pen-to-square"></i> تعديل
                                    </button>

                                    <a href="promotions.php?delete=<?= $p['promo_id']; ?>" onclick="return confirm('هل أنت تأكد من حذف هذا السجل؟')" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i> حذف</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-muted py-4">لا توجد سجلات علاوات أو ترفيعات مطابقة للبحث.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal طباعة موظف محدد -->
<div class="modal fade no-print" id="printSingleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-print me-2"></i> معاينة طباعة استمارة ترفيع الموظف</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body p-4" id="singlePrintArea" style="direction: rtl; text-align: right;">
        <div class="print-date-box text-start mb-2">
            تاريخ الطباعة: <span class="print-current-date"></span>
        </div>
        <div class="text-center mb-4">
            <h4 class="fw-bold mb-1">جمهورية العراق - وزارة الإعمار والإسكان والبلديات العامة</h4>
            <h5 class="fw-bold mb-1">مديرية بلدية العمارة - قسم الشؤون الإدارية والمالية</h5>
            <h6 class="fw-bold text-decoration-underline mt-3">استمارة استحقاق ترفيع / علاوة سنوية</h6>
        </div>

        <table class="table print-table align-middle text-start my-3" style="direction: rtl; width: 100%;">
            <tbody>
                <tr>
                    <th class="bg-light text-start">اسم الموظف الكامل:</th>
                    <td id="p_emp_name" class="fw-bold text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">العنوان الوظيفي:</th>
                    <td id="p_emp_title" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الرقم الوطني / الهوية:</th>
                    <td id="p_emp_nid" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الشهادة / المؤهل:</th>
                    <td id="p_emp_qual" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الحالة الاجتماعية:</th>
                    <td id="p_emp_soc" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الدرجة والمرحلة المستحقة:</th>
                    <td class="text-start"><span id="p_emp_degree" class="fw-bold"></span> - <span id="p_emp_stage" class="fw-bold"></span></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الراتب الاسمي الجديد:</th>
                    <td id="p_emp_salary" class="fw-bold text-success text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">تاريخ الاستحقاق:</th>
                    <td id="p_emp_date" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">كتب الشكر المكتسبة:</th>
                    <td id="p_emp_thanks" class="text-start"></td>
                </tr>
            </tbody>
        </table>

        <div class="row mt-5 text-center">
            <div class="col-6">
                <p class="fw-bold mb-5">منظم الاستمارة</p>
                <p>التوقيع: .....................</p>
            </div>
            <div class="col-6">
                <p class="fw-bold mb-5">مصادقة مدير البلدية</p>
                <p>التوقيع: .....................</p>
            </div>
        </div>
      </div>

      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="button" onclick="triggerSinglePrint()" class="btn btn-dark px-4"><i class="fa-solid fa-print me-1"></i> طباعة الاستمارة</button>
      </div>
    </div>
  </div>
</div>

<!-- Modals إضافة وتعديل الترفيع -->
<div class="modal fade no-print" id="addPromoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="promotions.php" class="modal-content border-0 shadow">
      <input type="hidden" name="action" value="add_promotion">
      <input type="hidden" name="employee_id" id="selected_emp_id" required>

      <div class="modal-header bg-info text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-calculator me-2"></i> إضافة درجة ومرحلة جديدة لموظف</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body row g-3 p-4">
        <div class="col-md-12 position-relative">
            <label class="form-label font-weight-bold text-primary">اكتب اسم الموظف للبحث السريع</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="fa-solid fa-magnifying-glass text-muted"></i></span>
                <input type="text" id="emp_search_input" class="form-control" placeholder="ابدأ بكتابة اسم الموظف هنا..." autocomplete="off" required>
            </div>
            <ul id="emp_suggestions" class="list-group position-absolute w-100 shadow-lg mt-1" style="z-index: 1055; max-height: 200px; overflow-y: auto; display: none;"></ul>
        </div>

        <div class="col-md-6">
            <label class="form-label">الشهادة</label>
            <input type="text" name="qualification" id="emp_qual" class="form-control" readonly>
        </div>
        
        <div class="col-md-6">
            <label class="form-label">الحالة الاجتماعية</label>
            <input type="text" name="social_status" id="emp_soc" class="form-control" readonly>
        </div>

        <div class="col-md-4">
            <label class="form-label">الدرجة الوظيفية</label>
            <input type="number" name="degree" min="1" max="10" class="form-control" required placeholder="مثال: 5">
        </div>

        <div class="col-md-4">
            <label class="form-label">المرحلة</label>
            <input type="number" name="stage" min="1" max="11" class="form-control" required placeholder="مثال: 2">
        </div>

        <div class="col-md-4">
            <label class="form-label">عدد كتب الشكر</label>
            <input type="number" name="thanks_letters_count" min="0" value="0" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">تاريخ استحقاق الترفيع / العلاوة</label>
            <input type="date" name="last_promotion_date" value="<?= date('Y-m-d'); ?>" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">الراتب الاسمي الجديد (د.ع)</label>
            <input type="number" step="1000" name="nominal_salary" id="emp_salary" class="form-control" required>
        </div>
      </div>

      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn btn-sky px-4">حفظ البيانات</button>
      </div>
    </form>
  </div>
</div>

<div class="modal fade no-print" id="editPromoModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="promotions.php" class="modal-content border-0 shadow">
      <input type="hidden" name="action" value="edit_promotion">
      <input type="hidden" name="promo_id" id="edit_promo_id" required>
      <input type="hidden" name="employee_id" id="edit_employee_id" required>

      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i> تعديل بيانات الترفيع / العلاوة</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body row g-3 p-4">
        <div class="col-md-12">
            <label class="form-label fw-bold">اسم الموظف</label>
            <input type="text" id="edit_emp_name" class="form-control bg-light" readonly>
        </div>

        <div class="col-md-6">
            <label class="form-label">الشهادة</label>
            <input type="text" id="edit_emp_qual" class="form-control bg-light" readonly>
        </div>
        
        <div class="col-md-6">
            <label class="form-label">الحالة الاجتماعية</label>
            <input type="text" id="edit_emp_soc" class="form-control bg-light" readonly>
        </div>

        <div class="col-md-4">
            <label class="form-label">الدرجة الوظيفية</label>
            <input type="number" name="degree" id="edit_degree" min="1" max="10" class="form-control" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">المرحلة</label>
            <input type="number" name="stage" id="edit_stage" min="1" max="11" class="form-control" required>
        </div>

        <div class="col-md-4">
            <label class="form-label">عدد كتب الشكر</label>
            <input type="number" name="thanks_letters_count" id="edit_thanks_letters_count" min="0" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">تاريخ استحقاق الترفيع / العلاوة</label>
            <input type="date" name="last_promotion_date" id="edit_last_promotion_date" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label class="form-label">الراتب الاسمي (د.ع)</label>
            <input type="number" step="1000" name="nominal_salary" id="edit_nominal_salary" class="form-control" required>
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
function setCurrentPrintDate() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    
    const formattedDate = `${year}-${month}-${day} ${hours}:${minutes}`;
    
    document.querySelectorAll('.print-current-date').forEach(el => {
        el.textContent = formattedDate;
    });
}

document.addEventListener('DOMContentLoaded', setCurrentPrintDate);

const employeesData = <?= json_encode($all_employees, JSON_UNESCAPED_UNICODE); ?>;
const searchInput = document.getElementById('emp_search_input');
const suggestionsList = document.getElementById('emp_suggestions');
const selectedEmpId = document.getElementById('selected_emp_id');
const empQual = document.getElementById('emp_qual');
const empSoc = document.getElementById('emp_soc');
const empSalary = document.getElementById('emp_salary');

if (searchInput) {
    searchInput.addEventListener('input', function() {
        const query = this.value.trim().toLowerCase();
        suggestionsList.innerHTML = '';
        if (query.length === 0) {
            suggestionsList.style.display = 'none';
            return;
        }

        const filtered = employeesData.filter(emp => emp.full_name.toLowerCase().includes(query));

        if (filtered.length > 0) {
            filtered.forEach(emp => {
                const li = document.createElement('li');
                li.className = 'list-group-item list-group-item-action d-flex justify-content-between align-items-center';
                li.style.cursor = 'pointer';
                li.innerHTML = `<div><strong>${emp.full_name}</strong></div><small class="text-muted">${emp.qualification || ''}</small>`;
                
                li.addEventListener('click', function() {
                    searchInput.value = emp.full_name;
                    selectedEmpId.value = emp.id;
                    empQual.value = emp.qualification || '';
                    empSoc.value = emp.social_status || '';
                    empSalary.value = emp.nominal_salary || '';
                    suggestionsList.style.display = 'none';
                });

                suggestionsList.appendChild(li);
            });
            suggestionsList.style.display = 'block';
        } else {
            suggestionsList.innerHTML = '<li class="list-group-item text-muted">لا يوجد موظف بهذا الاسم</li>';
            suggestionsList.style.display = 'block';
        }
    });

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !suggestionsList.contains(e.target)) {
            suggestionsList.style.display = 'none';
        }
    });
}

// معاينة الطباعة الفردية
const printSingleModalObj = new bootstrap.Modal(document.getElementById('printSingleModal'));
document.querySelectorAll('.print-single-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('p_emp_name').innerText = this.dataset.name;
        document.getElementById('p_emp_title').innerText = this.dataset.title;
        document.getElementById('p_emp_nid').innerText = this.dataset.nid;
        document.getElementById('p_emp_qual').innerText = this.dataset.qual;
        document.getElementById('p_emp_soc').innerText = this.dataset.soc;
        document.getElementById('p_emp_degree').innerText = 'الدرجة ' + this.dataset.degree;
        document.getElementById('p_emp_stage').innerText = 'المرحلة ' + this.dataset.stage;
        document.getElementById('p_emp_salary').innerText = this.dataset.salary + ' د.ع';
        document.getElementById('p_emp_date').innerText = this.dataset.date;
        document.getElementById('p_emp_thanks').innerText = this.dataset.thanks + ' كتاب شكر';
        
        printSingleModalObj.show();
    });
});

// تعبئة بيانات التعديل
document.querySelectorAll('.edit-promo-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('edit_promo_id').value = this.dataset.id;
        document.getElementById('edit_employee_id').value = this.dataset.empid;
        document.getElementById('edit_emp_name').value = this.dataset.empname;
        document.getElementById('edit_emp_qual').value = this.dataset.qual;
        document.getElementById('edit_emp_soc').value = this.dataset.soc;
        document.getElementById('edit_degree').value = this.dataset.degree;
        document.getElementById('edit_stage').value = this.dataset.stage;
        document.getElementById('edit_thanks_letters_count').value = this.dataset.thanks;
        document.getElementById('edit_last_promotion_date').value = this.dataset.date;
        document.getElementById('edit_nominal_salary').value = this.dataset.salary;
    });
});

// دوال الطباعة
function triggerSinglePrint() {
    setCurrentPrintDate();
    document.body.classList.remove('printing-all');
    document.body.classList.add('printing-single');
    setTimeout(() => {
        window.print();
        document.body.classList.remove('printing-single');
    }, 150);
}

function printAllRecords() {
    setCurrentPrintDate();
    document.body.classList.remove('printing-single');
    document.body.classList.add('printing-all');
    setTimeout(() => {
        window.print();
        document.body.classList.remove('printing-all');
    }, 150);
}
</script>

</body>
</html>