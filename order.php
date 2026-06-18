<?php
include 'config.php';

$message = '';
$product_id = $_POST['product_id'] ?? 0;

if ($_SERVER["REQUEST_METHOD"] == "POST" && $product_id > 0) {
    $quantity = (int)$_POST['quantity'];
    $client_name = $_POST['client_name'];
    $phone_number = $_POST['phone_number'];
    $address = $_POST['address'];
    $region = $_POST['region'];

    $stmt = $conn->prepare("SELECT stock FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $product_data = $result->fetch_assoc();
    $stmt->close();

    if ($product_data && $product_data['stock'] >= $quantity && $quantity > 0) {
        $sql = "INSERT INTO orders (product_id, quantity, client_name, phone_number, address, region) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iissss", $product_id, $quantity, $client_name, $phone_number, $address, $region);
        
        if ($stmt->execute()) {
            $conn->query("UPDATE products SET stock = stock - $quantity WHERE id = $product_id");
            
            $message = "<div class='alert alert-success text-center mt-5 p-5'>
                            <h2 class='alert-heading'>🎉 تم استلام طلبك بنجاح!</h2>
                            <p class='lead'>شكراً لك **{$client_name}**، سوف يتم التواصل معك على رقم **{$phone_number}** لتأكيد الطلب وشحنه إلى منطقة **{$region}** في أقرب وقت.</p>
                            <hr>
                            <a href='index.php' class='btn btn-success'>العودة للصفحة الرئيسية</a>
                        </div>";
        } else {
            $message = "<div class='alert alert-danger'>عفواً، حدث خطأ أثناء تسجيل الطلب. يرجى المحاولة لاحقاً.</div>";
        }
        $stmt->close();
    } else {
        $message = "<div class='alert alert-warning'>عفواً، الكمية المطلوبة غير متوفرة حالياً في المخزون، أو الكمية غير صحيحة.</div>";
    }
} else {
    header("location: index.php");
    exit;
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>تأكيد الطلب</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
    <div class="container d-flex justify-content-center align-items-center" style="min-height: 100vh;">
        <div class="card p-4 shadow-lg w-100" style="max-width: 800px;">
            <?php echo $message; ?>
        </div>
    </div>
</body>
</html>
