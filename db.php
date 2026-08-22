<?php
// db.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = 'localhost';
$user = 'root';
$pass = '';
$dbname = 'baladiya_db';

// 1. الاتصال المباشر وإنشاء قاعدة البيانات إن لم تكن موجودة
$conn_init = new mysqli($host, $user, $pass);
if ($conn_init->connect_error) {
    die("فشل الاتصال بـ MySQL: " . $conn_init->connect_error);
}
$conn_init->query("CREATE DATABASE IF NOT EXISTS $dbname CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn_init->close();

// 2. الاتصال بقاعدة البيانات baladiya_db
$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}
$conn->set_charset("utf8mb4");

// 3. إضافة عمود ip_address لجدول user_logs تلقائياً في حال كانت قاعدة البيانات موجودة مسبقاً
@$conn->query("ALTER TABLE user_logs ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT ''");

// 4. إنشاء الجداول وتوليد البيانات لمرة واحدة فقط (عند عدم وجود جدول الموظفين)
$check_tables = $conn->query("SHOW TABLES LIKE 'employees'");
if ($check_tables->num_rows == 0) {
    
    // جدول المستخدمين
    $conn->query("CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        username VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role ENUM('admin', 'user') DEFAULT 'user',
        phone VARCHAR(50),
        is_active TINYINT(1) DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // جدول سجل النشاطات (يتضمن حقل ip_address)
    $conn->query("CREATE TABLE user_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        action TEXT NOT NULL,
        ip_address VARCHAR(45) DEFAULT '',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // جدول الموظفين
    $conn->query("CREATE TABLE employees (
        id INT AUTO_INCREMENT PRIMARY KEY,
        full_name VARCHAR(255) NOT NULL,
        qualification VARCHAR(100) NOT NULL,
        birth_place_date VARCHAR(150),
        social_status VARCHAR(50),
        phone VARCHAR(50),
        address VARCHAR(255),
        national_id VARCHAR(50) UNIQUE,
        nominal_salary DECIMAL(10, 2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )");

    // جدول الترفيعات والعلاوات
    $conn->query("CREATE TABLE promotions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        employee_id INT NOT NULL,
        qualification VARCHAR(100),
        social_status VARCHAR(50),
        nominal_salary DECIMAL(10, 2),
        degree INT NOT NULL,
        stage INT NOT NULL,
        last_promotion_date DATE,
        thanks_letters_count INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE
    )");

    // إضافة مدير النظام الافتراضي (admin / admin123)
    $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (full_name, username, password, role, phone, is_active) 
                  VALUES ('مدير النظام العام', 'admin', '$admin_pass', 'admin', '07700000000', 1)");

    // توليد 70 موظفاً لمديرية بلدية العمارة باستعلامات آمنة (Prepared Statements)
    $first_names = ['أحمد', 'محمد', 'علي', 'حسين', 'حسن', 'حيدر', 'مصطفى', 'عباس', 'عمر', 'زينب', 'فاطمة', 'مريم', 'زهراء', 'سارة'];
    $father_names = ['جاسم', 'كاظم', 'عبود', 'شلاش', 'مجيد', 'حميد', 'كريم', 'رحيم', 'فرجان', 'فاضل'];
    $family_names = ['الساعدي', 'المحمداوي', 'البهادلي', 'الفرطوسي', 'الكناني', 'المالكي', 'السوداني', 'العقيلي'];
    $qualifications = ['دبلوم فنون', 'بكالوريوس هندسة مدنية', 'بكالوريوس إدارة واقتصاد', 'إعدادية', 'ماجستير قانون', 'دبلوم مساحة'];
    $socials = ['أعزب', 'متزوج', 'متزوج ولي أطفال'];

    $stmt = $conn->prepare("INSERT INTO employees (full_name, qualification, birth_place_date, social_status, phone, address, national_id, nominal_salary) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

    for ($i = 1; $i <= 70; $i++) {
        $name = $first_names[array_rand($first_names)] . ' ' . $father_names[array_rand($father_names)] . ' ' . $family_names[array_rand($family_names)];
        $qual = $qualifications[array_rand($qualifications)];
        $b_date = 'العمارة - ' . rand(1975, 2000) . '/' . rand(1, 12) . '/' . rand(1, 28);
        $soc = $socials[array_rand($socials)];
        $phone = '077' . rand(10000000, 99999999);
        $addr = 'ميسان - حي المعلمين / محلة ' . rand(100, 500);
        $nat_id = '199' . rand(100000000, 999999999);
        $salary = rand(420, 1150) * 1000;

        $stmt->bind_param("sssssssd", $name, $qual, $b_date, $soc, $phone, $addr, $nat_id, $salary);
        $stmt->execute();
    }
}

// 5. دالة التحقق من تسجيل الدخول
function check_auth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

// 6. دالة تسجيل النشاطات والتغيرات المحدثة (تدعم عنوان IP تلقائياً أو عبر الممر)
function log_activity($conn, $user_id, $action, $ip_address = null) {
    if (!$ip_address) {
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip_address = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip_address = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        } else {
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        }
    }
    
    $stmt = $conn->prepare("INSERT INTO user_logs (user_id, action, ip_address) VALUES (?, ?, ?)");
    if ($stmt) {
        $stmt->bind_param("iss", $user_id, $action, $ip_address);
        $stmt->execute();
        $stmt->close();
    }
}
// دالة إضافة أو تحديث الموظف مع تسجيل الحركة
if (!function_exists('insert_or_update_employee')) {
    function insert_or_update_employee($conn, $data) {
        $stmt = $conn->prepare("INSERT INTO employees (emp_name, job_title, department, salary, hire_date) 
                                VALUES (?, ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE 
                                job_title = VALUES(job_title), department = VALUES(department), salary = VALUES(salary)");
        $stmt->bind_param("sssds", $data['emp_name'], $data['job_title'], $data['department'], $data['salary'], $data['hire_date']);
        
        if ($stmt->execute()) {
            if (isset($_SESSION['user_id'])) {
                log_activity($conn, $_SESSION['user_id'], "إضافة/تحديث موظف: " . $data['emp_name']);
            }
            return true;
        }
        return false;
    }
}
?>