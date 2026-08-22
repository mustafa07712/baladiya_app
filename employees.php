<?php
require_once 'db.php';
check_auth();

// دالة تنظيف النصوص وحمايتها من المسارات
function sanitize_data($text) {
    if (empty($text)) return '';
    $cleaned = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $text);
    $cleaned = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $cleaned);
    return trim($cleaned);
}

// 1. معالجة إضافة موظف جديد
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_employee') {
    $full_name = sanitize_data($_POST['full_name'] ?? '');
    $job_title = sanitize_data($_POST['job_title'] ?? '');
    $qualification = sanitize_data($_POST['qualification'] ?? '');
    $birth_info = sanitize_data($_POST['birth_info'] ?? '');
    $social_status = sanitize_data($_POST['social_status'] ?? '');
    $phone_number = sanitize_data($_POST['phone_number'] ?? '');
    $address = sanitize_data($_POST['address'] ?? '');
    $national_id = sanitize_data($_POST['national_id'] ?? '');
    $nominal_salary = floatval($_POST['nominal_salary'] ?? 0);

    if (!empty($full_name)) {
        $stmt = $conn->prepare("INSERT INTO employees (full_name, job_title, qualification, birth_info, social_status, phone_number, address, national_id, nominal_salary) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssssssd", $full_name, $job_title, $qualification, $birth_info, $social_status, $phone_number, $address, $national_id, $nominal_salary);
        $stmt->execute();

        $user_id = $_SESSION['user_id'] ?? 1;
        log_activity($conn, $user_id, "إضافة موظف جديد: $full_name");
    }

    header("Location: employees.php");
    exit();
}

// 2. معالجة تعديل موظف
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_employee') {
    $emp_id = intval($_POST['employee_id']);
    $full_name = sanitize_data($_POST['full_name'] ?? '');
    $job_title = sanitize_data($_POST['job_title'] ?? '');
    $qualification = sanitize_data($_POST['qualification'] ?? '');
    $birth_info = sanitize_data($_POST['birth_info'] ?? '');
    $social_status = sanitize_data($_POST['social_status'] ?? '');
    $phone_number = sanitize_data($_POST['phone_number'] ?? '');
    $address = sanitize_data($_POST['address'] ?? '');
    $national_id = sanitize_data($_POST['national_id'] ?? '');
    $nominal_salary = floatval($_POST['nominal_salary'] ?? 0);

    if ($emp_id > 0 && !empty($full_name)) {
        $stmt = $conn->prepare("UPDATE employees SET full_name = ?, job_title = ?, qualification = ?, birth_info = ?, social_status = ?, phone_number = ?, address = ?, national_id = ?, nominal_salary = ? WHERE id = ?");
        $stmt->bind_param("ssssssssdi", $full_name, $job_title, $qualification, $birth_info, $social_status, $phone_number, $address, $national_id, $nominal_salary, $emp_id);
        $stmt->execute();

        $user_id = $_SESSION['user_id'] ?? 1;
        log_activity($conn, $user_id, "تعديل بيانات الموظف رقم: $emp_id");
    }

    header("Location: employees.php");
    exit();
}

// 3. معالجة حذف موظف
if (isset($_GET['delete'])) {
    $emp_id = intval($_GET['delete']);
    if ($emp_id > 0) {
        $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");
        $stmt->bind_param("i", $emp_id);
        $stmt->execute();

        $user_id = $_SESSION['user_id'] ?? 1;
        log_activity($conn, $user_id, "حذف الموظف رقم: $emp_id");
    }

    header("Location: employees.php");
    exit();
}

// 4. جلب الموظفين مع البحث
$search = trim($_GET['search'] ?? '');
if ($search !== '') {
    $stmt = $conn->prepare("SELECT * FROM employees WHERE full_name LIKE ? OR national_id LIKE ? OR phone_number LIKE ? ORDER BY id DESC");
    $param = "%$search%";
    $stmt->bind_param("sss", $param, $param, $param);
    $stmt->execute();
    $employees = $stmt->get_result();
} else {
    $employees = $conn->query("SELECT * FROM employees ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>سجل الموظفين العام - مديرية بلدية العمارة</title>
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
            min-width: 1100px !important;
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

        /* ===== قواعد الطباعة الموحدة والمضمونة المحاذاة لليمين ===== */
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

            /* طباعة بطاقة الموظف الفردية */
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

            /* طباعة سجل الموظفين العام */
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

    <!-- هيدر طباعة سجل الموظفين العام -->
    <div class="print-header-all">
        <div class="print-date-box">
            تاريخ الطباعة: <span class="print-current-date"></span>
        </div>
        <h3 class="fw-bold mb-1">جمهورية العراق - وزارة الإعمار والإسكان والبلديات العامة</h3>
        <h4 class="fw-bold mb-1">مديرية بلدية العمارة - قسم الشؤون الإدارية والمالية</h4>
        <h5 class="fw-bold mb-3">سجل ملاك الموظفين العام</h5>
        <hr class="border-2 opacity-100 mb-3">
    </div>

    <!-- شريط العنوان والروابط -->
    <div class="card border-0 shadow-sm mb-4 no-print">
        <div class="card-body p-3 header-bg rounded d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="m-0 fw-bold text-dark">
                <i class="fa-solid fa-users text-info me-2"></i> سجل الموظفين العام
            </h4>
            <div class="d-flex gap-2 flex-wrap">
                <a href="index.php" class="btn btn-outline-secondary"><i class="fa-solid fa-house me-1"></i> الرئيسية</a>
                <a href="promotions.php" class="btn btn-outline-info"><i class="fa-solid fa-award me-1"></i> سجل الترفيعات والعلاوات</a>
                <button onclick="printAllRecords()" class="btn btn-outline-dark"><i class="fa-solid fa-print me-1"></i> طباعة السجل العام</button>
                <button class="btn btn-sky" data-bs-toggle="modal" data-bs-target="#addEmpModal"><i class="fa-solid fa-user-plus me-1"></i> إضافة موظف جديد</button>
            </div>
        </div>
    </div>

    <!-- شريط البحث -->
    <form class="row g-2 mb-3 no-print" method="GET" action="employees.php">
        <div class="col-md-5 col-lg-4">
            <div class="input-group">
                <input type="text" name="search" value="<?= htmlspecialchars($search); ?>" class="form-control" placeholder="ابحث باسم الموظف، الهاتف، أو الهوية...">
                <button type="submit" class="btn btn-sky"><i class="fa-solid fa-magnifying-glass me-1"></i> بحث</button>
                <?php if ($search !== ''): ?>
                    <a href="employees.php" class="btn btn-outline-secondary"><i class="fa-solid fa-xmark"></i> إلغاء</a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- جدول عرض الموظفين -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="custom-table-wrapper">
                <table class="table table-hover align-middle text-center mb-0">
                    <thead class="table-dark">
                        <tr>
                            <th>#</th>
                            <th>الاسم الكامل</th>
                            <th>العنوان الوظيفي</th>
                            <th>الشهادة</th>
                            <th>الحالة الاجتماعية</th>
                            <th>رقم الهاتف</th>
                            <th>عنوان السكن</th>
                            <th>الرقم الوطني</th>
                            <th>الراتب الاسمي</th>
                            <th class="no-print">الإجراءات والطباعة</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($employees && $employees->num_rows > 0): ?>
                            <?php while ($e = $employees->fetch_assoc()): ?>
                            <?php 
                                $emp_name = sanitize_data($e['full_name'] ?? '');
                                $job_title = sanitize_data($e['job_title'] ?? 'غير مدخل');
                                $qual = sanitize_data($e['qualification'] ?? 'غير محدد');
                                $birth = sanitize_data($e['birth_info'] ?? 'غير مدخل');
                                $soc = sanitize_data($e['social_status'] ?? 'غير محدد');
                                $phone = sanitize_data($e['phone_number'] ?? 'غير مدخل');
                                $address = sanitize_data($e['address'] ?? 'غير مدخل');
                                $nid = sanitize_data($e['national_id'] ?? 'غير مدخل');
                                $salary = floatval($e['nominal_salary'] ?? 0);
                            ?>
                            <tr>
                                <td><?= $e['id']; ?></td>
                                <td class="text-start"><strong><?= htmlspecialchars($emp_name); ?></strong></td>
                                <td><?= htmlspecialchars($job_title); ?></td>
                                <td><?= htmlspecialchars($qual); ?></td>
                                <td><?= htmlspecialchars($soc); ?></td>
                                <td><?= htmlspecialchars($phone); ?></td>
                                <td><?= htmlspecialchars($address); ?></td>
                                <td><?= htmlspecialchars($nid); ?></td>
                                <td class="fw-bold text-success"><?= number_format($salary); ?> د.ع</td>
                                <td class="no-print">
                                    <button type="button" 
                                            class="btn btn-sm btn-outline-dark me-1 print-single-btn"
                                            data-name="<?= htmlspecialchars($emp_name); ?>"
                                            data-title="<?= htmlspecialchars($job_title); ?>"
                                            data-qual="<?= htmlspecialchars($qual); ?>"
                                            data-birth="<?= htmlspecialchars($birth); ?>"
                                            data-soc="<?= htmlspecialchars($soc); ?>"
                                            data-phone="<?= htmlspecialchars($phone); ?>"
                                            data-address="<?= htmlspecialchars($address); ?>"
                                            data-nid="<?= htmlspecialchars($nid); ?>"
                                            data-salary="<?= number_format($salary); ?>">
                                        <i class="fa-solid fa-print"></i> طباعة
                                    </button>

                                    <button type="button" 
                                            class="btn btn-sm btn-outline-primary me-1 edit-emp-btn"
                                            data-id="<?= $e['id']; ?>"
                                            data-name="<?= htmlspecialchars($emp_name); ?>"
                                            data-title="<?= htmlspecialchars($job_title); ?>"
                                            data-qual="<?= htmlspecialchars($qual); ?>"
                                            data-birth="<?= htmlspecialchars($birth); ?>"
                                            data-soc="<?= htmlspecialchars($soc); ?>"
                                            data-phone="<?= htmlspecialchars($phone); ?>"
                                            data-address="<?= htmlspecialchars($address); ?>"
                                            data-nid="<?= htmlspecialchars($nid); ?>"
                                            data-salary="<?= $salary; ?>"
                                            data-bs-toggle="modal" 
                                            data-bs-target="#editEmpModal">
                                        <i class="fa-solid fa-pen-to-square"></i> تعديل
                                    </button>

                                    <a href="employees.php?delete=<?= $e['id']; ?>" onclick="return confirm('هل أنت تأكد من حذف هذا الموظف؟')" class="btn btn-sm btn-outline-danger"><i class="fa-solid fa-trash"></i> حذف</a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="text-muted py-4">لا يوجد موظفون مطابقون للبحث.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal طباعة بطاقة تفاصيل الموظف (بنفس ترتيب وهيكلية الترفيعات) -->
<div class="modal fade no-print" id="printSingleModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-print me-2"></i> معاينة طباعة بطاقة تفاصيل الموظف</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body p-4" id="singlePrintArea" style="direction: rtl; text-align: right;">
        <div class="print-date-box text-start mb-2">
            تاريخ الطباعة: <span class="print-current-date"></span>
        </div>
        <div class="text-center mb-4">
            <h4 class="fw-bold mb-1">جمهورية العراق - وزارة الإعمار والإسكان والبلديات العامة</h4>
            <h5 class="fw-bold mb-1">مديرية بلدية العمارة - قسم الشؤون الإدارية والمالية</h5>
            <h6 class="fw-bold text-decoration-underline mt-3">بطاقة تفاصيل الموظف / تقرير الخدمة</h6>
        </div>

        <table class="table print-table align-middle text-start my-3" style="direction: rtl; width: 100%;">
            <tbody>
                <tr>
                    <th class="bg-light text-start">الاسم الكامل:</th>
                    <td id="p_emp_name" class="fw-bold text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">العنوان الوظيفي:</th>
                    <td id="p_emp_title" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الشهادة / المؤهل:</th>
                    <td id="p_emp_qual" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">محل وتاريخ الولادة:</th>
                    <td id="p_emp_birth" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الحالة الاجتماعية:</th>
                    <td id="p_emp_soc" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">رقم الهاتف:</th>
                    <td id="p_emp_phone" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">عنوان السكن:</th>
                    <td id="p_emp_address" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">رقم البطاقة الوطنية / الهوية:</th>
                    <td id="p_emp_nid" class="text-start"></td>
                </tr>
                <tr>
                    <th class="bg-light text-start">الراتب الاسمي الحالي:</th>
                    <td id="p_emp_salary" class="fw-bold text-success text-start"></td>
                </tr>
            </tbody>
        </table>

        <div class="row mt-5 text-center">
            <div class="col-6">
                <p class="fw-bold mb-5">منظم التقرير</p>
                <p>التوقيع: .....................</p>
            </div>
            <div class="col-6">
                <p class="fw-bold mb-5">مديرية بلدية العمارة / الموارد البشرية</p>
                <p>التوقيع والختم الرسمي: .....................</p>
            </div>
        </div>
      </div>

      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="button" onclick="triggerSinglePrint()" class="btn btn-dark px-4"><i class="fa-solid fa-print me-1"></i> طباعة البطاقة</button>
      </div>
    </div>
  </div>
</div>

<!-- Modal إضافة موظف -->
<div class="modal fade no-print" id="addEmpModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="employees.php" class="modal-content border-0 shadow">
      <input type="hidden" name="action" value="add_employee">

      <div class="modal-header bg-info text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i> إضافة موظف جديد</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body row g-3 p-4">
        <div class="col-md-6">
            <label class="form-label fw-bold">الاسم الكامل</label>
            <input type="text" name="full_name" class="form-control" placeholder="اسم الموظف الثلاثي أو الرباعي" required>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-bold">العنوان الوظيفي</label>
            <input type="text" name="job_title" class="form-control" placeholder="مثال: موظف، مهندس، ملاحظ">
        </div>

        <div class="col-md-6">
            <label class="form-label">الشهادة / المؤهل</label>
            <input type="text" name="qualification" class="form-control" placeholder="مثال: بكالوريوس، ماجستير، إعدادية">
        </div>

        <div class="col-md-6">
            <label class="form-label">محل وتاريخ الولادة</label>
            <input type="text" name="birth_info" class="form-control" placeholder="مثال: ميسان 1990/01/01">
        </div>

        <div class="col-md-6">
            <label class="form-label">الحالة الاجتماعية</label>
            <select name="social_status" class="form-select">
                <option value="أعزب">أعزب</option>
                <option value="متزوج">متزوج</option>
                <option value="مطلق">مطلق</option>
                <option value="أرمل">أرمل</option>
            </select>
        </div>

        <div class="col-md-6">
            <label class="form-label">رقم الهاتف</label>
            <input type="text" name="phone_number" class="form-control" placeholder="077XXXXXXXX">
        </div>

        <div class="col-md-6">
            <label class="form-label">عنوان السكن</label>
            <input type="text" name="address" class="form-control" placeholder="مثال: العمارة - حي المعلمين">
        </div>

        <div class="col-md-6">
            <label class="form-label">رقم البطاقة الوطنية / الهوية</label>
            <input type="text" name="national_id" class="form-control" placeholder="رقم الهوية الوطنية">
        </div>

        <div class="col-md-12">
            <label class="form-label fw-bold text-success">الراتب الاسمي الحالي (د.ع)</label>
            <input type="number" step="1000" name="nominal_salary" class="form-control" value="0" required>
        </div>
      </div>

      <div class="modal-footer bg-light">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
        <button type="submit" class="btn btn-sky px-4">حفظ الموظف</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal تعديل موظف -->
<div class="modal fade no-print" id="editEmpModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <form method="POST" action="employees.php" class="modal-content border-0 shadow">
      <input type="hidden" name="action" value="edit_employee">
      <input type="hidden" name="employee_id" id="edit_emp_id" required>

      <div class="modal-header bg-primary text-white">
        <h5 class="modal-title fw-bold"><i class="fa-solid fa-pen-to-square me-2"></i> تعديل بيانات الموظف</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="إغلاق"></button>
      </div>

      <div class="modal-body row g-3 p-4">
        <div class="col-md-6">
            <label class="form-label fw-bold">الاسم الكامل</label>
            <input type="text" name="full_name" id="edit_full_name" class="form-control" required>
        </div>

        <div class="col-md-6">
            <label class="form-label fw-bold">العنوان الوظيفي</label>
            <input type="text" name="job_title" id="edit_job_title" class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">الشهادة / المؤهل</label>
            <input type="text" name="qualification" id="edit_qualification" class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">محل وتاريخ الولادة</label>
            <input type="text" name="birth_info" id="edit_birth_info" class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">الحالة الاجتماعية</label>
            <input type="text" name="social_status" id="edit_social_status" class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">رقم الهاتف</label>
            <input type="text" name="phone_number" id="edit_phone_number" class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">عنوان السكن</label>
            <input type="text" name="address" id="edit_address" class="form-control">
        </div>

        <div class="col-md-6">
            <label class="form-label">رقم البطاقة الوطنية / الهوية</label>
            <input type="text" name="national_id" id="edit_national_id" class="form-control">
        </div>

        <div class="col-md-12">
            <label class="form-label fw-bold text-success">الراتب الاسمي الحالي (د.ع)</label>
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

// معاينة الطباعة الفردية
const printSingleModalObj = new bootstrap.Modal(document.getElementById('printSingleModal'));
document.querySelectorAll('.print-single-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('p_emp_name').innerText = this.dataset.name;
        document.getElementById('p_emp_title').innerText = this.dataset.title;
        document.getElementById('p_emp_qual').innerText = this.dataset.qual;
        document.getElementById('p_emp_birth').innerText = this.dataset.birth;
        document.getElementById('p_emp_soc').innerText = this.dataset.soc;
        document.getElementById('p_emp_phone').innerText = this.dataset.phone;
        document.getElementById('p_emp_address').innerText = this.dataset.address;
        document.getElementById('p_emp_nid').innerText = this.dataset.nid;
        document.getElementById('p_emp_salary').innerText = this.dataset.salary + ' د.ع';
        
        printSingleModalObj.show();
    });
});

// تعبئة بيانات التعديل
document.querySelectorAll('.edit-emp-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.getElementById('edit_emp_id').value = this.dataset.id;
        document.getElementById('edit_full_name').value = this.dataset.name;
        document.getElementById('edit_job_title').value = this.dataset.title;
        document.getElementById('edit_qualification').value = this.dataset.qual;
        document.getElementById('edit_birth_info').value = this.dataset.birth;
        document.getElementById('edit_social_status').value = this.dataset.soc;
        document.getElementById('edit_phone_number').value = this.dataset.phone;
        document.getElementById('edit_address').value = this.dataset.address;
        document.getElementById('edit_national_id').value = this.dataset.nid;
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