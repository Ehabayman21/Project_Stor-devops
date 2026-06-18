<?php
include 'config.php';

$message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']); 
    $password = $_POST['password']; 
    $role = 'user'; 

    if (!empty($username) && !empty($password)) {
        
        $check_sql = "SELECT id FROM users WHERE username = ?";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $username);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        $check_stmt->close();

        if ($check_result->num_rows > 0) {
            $message = "<div class='alert alert-danger'>عفواً، اسم المستخدم **" . htmlspecialchars($username) . "** محجوز بالفعل. يرجى اختيار اسم آخر.</div>";
        } else {
            $sql = "INSERT INTO users (username, password, role) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            
            $stmt->bind_param("sss", $username, $password, $role);

            if ($stmt->execute()) {
                $message = "<div class='alert alert-success'>🎉 تم إنشاء الحساب بنجاح! يمكنك الآن <a href='login.php'>تسجيل الدخول</a>.</div>";
            } else {
                $message = "<div class='alert alert-danger'>خطأ غير متوقع في قاعدة البيانات. يرجى المحاولة لاحقاً.</div>";
            }
            $stmt->close();
        }
    } else {
        $message = "<div class='alert alert-warning'>يرجى ملء جميع الحقول.</div>";
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>إنشاء حساب - المتجر</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-info bg-opacity-10 d-flex justify-content-center align-items-center" style="min-height: 100vh;">
    <div class="card p-4 shadow-lg" style="width: 400px;">
        <h2 class="card-title text-center mb-4 text-info">إنشاء حساب جديد</h2>
        <?php echo $message; ?>
        
        <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
            <div class="mb-3">
                <label for="username" class="form-label">اسم المستخدم:</label>
                <input type="text" name="username" class="form-control" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">كلمة السر:</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-info w-100 mt-2 text-white">تسجيل</button>
        </form>
        <p class="mt-4 text-center">
            لديك حساب بالفعل؟ <a href="login.php" class="text-info">تسجيل الدخول</a>
        </p>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

            
