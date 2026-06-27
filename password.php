<?php

$host = "localhost";
$dbname = "hail_portal";
$username = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $username,
        $password
    );

    // كلمة المرور الجديدة
    $newPassword = "admin@123";

    // تشفير كلمة المرور
    $hashedPassword = password_hash($newPassword, PASSWORD_BCRYPT);

    // تحديث كلمة مرور الأدمن ذو المعرف 1
    $stmt = $pdo->prepare("
        UPDATE admins
        SET password = :password,
            updated_at = NOW()
        WHERE id = :id
    ");

    $stmt->execute([
        'password' => $hashedPassword,
        'id' => 1
    ]);

    echo "تم تحديث كلمة المرور بنجاح";

} catch (PDOException $e) {
    echo "خطأ: " . $e->getMessage();
}