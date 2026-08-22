<?php
require_once 'db.php';

echo "<h2>جاري تنظيف بيانات الموظفين من المسارات الخاطئة...</h2>";

// جلب جميع الموظفين
$result = $conn->query("SELECT id, full_name, qualification, social_status, phone, address FROM employees");

$updated_count = 0;

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row['id'];
        
        // دالة تنظيف المسارات والنصوص الغريبة
        $clean_name = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $row['full_name']);
        $clean_name = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $clean_name);
        $clean_name = trim($clean_name);

        $clean_qual = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $row['qualification']);
        $clean_qual = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $clean_qual);
        $clean_qual = trim($clean_qual);

        $clean_addr = preg_replace('/[A-Za-z]:\\\\[^ ]*/u', '', $row['address']);
        $clean_addr = preg_replace('/[A-Za-z]:\/\/[^ ]*/u', '', $clean_addr);
        $clean_addr = trim($clean_addr);

        // تحديث السجل في قاعدة البيانات
        $stmt = $conn->prepare("UPDATE employees SET full_name = ?, qualification = ?, address = ? WHERE id = ?");
        $stmt->bind_param("sssi", $clean_name, $clean_qual, $clean_addr, $id);
        $stmt->execute();
        $updated_count++;
    }
    echo "<p style='color:green; font-weight:bold;'>تم تنظيف وتهذيب بيانات ($updated_count) موظف بنجاح!</p>";
} else {
    echo "<p>لا يوجد موظفون لتنظيف بياناتهم.</p>";
}

echo "<br><a href='employees.php'>العودة لصفحة الموظفين</a>";
?>