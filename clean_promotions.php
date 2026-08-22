<?php
require_once 'db.php';

echo "<h2>جاري تنظيف جدول الترفيعات والعلاوات وتصحيح الحقول...</h2>";

// 1. إضافة أعمدة الحماية في جدول promotions لمنع أخطاء PHP المستقبلية
$conn->query("ALTER TABLE promotions ADD COLUMN IF NOT EXISTS qualification VARCHAR(255) DEFAULT ''");
$conn->query("ALTER TABLE promotions ADD COLUMN IF NOT EXISTS social_status VARCHAR(100) DEFAULT ''");

// 2. تنظيف البيانات والمسارات في جدول الموظفين وجدول الترفيعات
$result = $conn->query("SELECT id, full_name, qualification, address FROM employees");
$updated_emp = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        
        $clean_name = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $row['full_name'] ?? '');
        $clean_name = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $clean_name);
        $clean_name = trim($clean_name);

        $clean_qual = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $row['qualification'] ?? '');
        $clean_qual = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $clean_qual);
        $clean_qual = trim($clean_qual);

        $clean_addr = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $row['address'] ?? '');
        $clean_addr = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $clean_addr);
        $clean_addr = trim($clean_addr);

        $stmt = $conn->prepare("UPDATE employees SET full_name = ?, qualification = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $clean_name, $clean_qual, $clean_addr, $id);
        $stmt->execute();
        $updated_emp++;
    }
    echo "<p style='color:green; font-weight:bold;'>تم تنظيف ($updated_emp) موظف من المسارات بنجاح!</p>";
}

echo "<br><a href='promotions.php' style='padding:10px 15px; background:#0288d1; color:#fff; text-decoration:none; border-radius:5px;'>العودة لنافذة الترفيعات والعلاوات</a>";
?>