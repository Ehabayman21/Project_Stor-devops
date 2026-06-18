<?php
session_start(); 
include 'config.php';

if (!isset($_SESSION['loggedin']) || $_SESSION['role'] != 'admin') {
    header("location: login.php");
    exit;
}

$message = '';
$action = $_GET['action'] ?? 'view_products'; 
$current_admin_id = $_SESSION['id'] ?? 0; 

if ($action == 'update_order_status' && isset($_GET['id']) && isset($_GET['status'])) {
    $order_id = $_GET['id'];
    $new_status = $_GET['status'];
    
    $valid_statuses = ['جديد', 'قيد التنفيذ', 'تم الشحن', 'ملغي'];
    if (in_array($new_status, $valid_statuses)) {
        $sql = "UPDATE orders SET status = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("si", $new_status, $order_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>تم تحديث حالة الطلب #{$order_id} بنجاح.</div>";
        } else {
            $message = "<div class='alert alert-danger'>خطأ في تحديث حالة الطلب.</div>";
        }
        $stmt->close();
    }
    $action = 'view_orders';
}



if ($action == 'add_product' && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['add_product_submit'])) {
    $name = $_POST['name'];
    $model = $_POST['model'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $image_url = $_POST['image_url'];
    $description = $_POST['description'];

    $sql = "INSERT INTO products (name, model, price, stock, image_url, description) VALUES (?, ?, ?, ?, ?, ?)";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdiss", $name, $model, $price, $stock, $image_url, $description);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>تم إضافة المنتج بنجاح.</div>";
    } else {
        $message = "<div class='alert alert-danger'>خطأ في إضافة المنتج: " . $conn->error . "</div>";
    }
    $stmt->close();
    $action = 'view_products'; 
}

// ===================================
// منطق معالجة نموذج التعديل (POST)
// ===================================
if ($action == 'edit_product' && $_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['edit_product_submit'])) {
    $id = $_POST['product_id'];
    $name = $_POST['name'];
    $model = $_POST['model'];
    $price = $_POST['price'];
    $stock = $_POST['stock'];
    $image_url = $_POST['image_url'];
    $description = $_POST['description'];

    $sql = "UPDATE products SET name=?, model=?, price=?, stock=?, image_url=?, description=? WHERE id=?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ssdissi", $name, $model, $price, $stock, $image_url, $description, $id);

    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>تم تعديل المنتج بنجاح.</div>";
    } else {
        $message = "<div class='alert alert-danger'>خطأ في تعديل المنتج: " . $conn->error . "</div>";
    }
    $stmt->close();
    $action = 'view_products'; // العودة لعرض المنتجات
}


// ===================================
// منطق حذف منتج
// ===================================
if ($action == 'delete' && isset($_GET['id'])) {
    $product_id = $_GET['id'];
    $sql = "DELETE FROM products WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $product_id);
    if ($stmt->execute()) {
        $message = "<div class='alert alert-success'>تم حذف المنتج بنجاح.</div>";
    } else {
        $message = "<div class='alert alert-danger'>خطأ في حذف المنتج.</div>";
    }
    $stmt->close();
    $action = 'view_products';
}


if ($action == 'delete_user' && isset($_GET['id'])) {
    $user_id = $_GET['id'];
    
    if ($user_id == $current_admin_id) {
        $message = "<div class='alert alert-danger'>لا يمكن حذف حساب المدير الحالي!</div>";
    } else {
        $sql = "DELETE FROM users WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "<div class='alert alert-success'>تم حذف المستخدم بنجاح.</div>";
        } else {
            $message = "<div class='alert alert-danger'>خطأ في حذف المستخدم.</div>";
        }
        $stmt->close();
    }
    $action = 'view_users';
}



$products = [];
if ($action == 'view_products' || ($action == 'edit_product' && !isset($_POST['edit_product_submit']))) {
    $result = $conn->query("SELECT * FROM products");
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    // إذا كان الإجراء تعديل، نحتاج بيانات منتج واحد فقط
    if ($action == 'edit_product' && isset($_GET['id'])) {
        $edit_id = $_GET['id'];
        $product_to_edit = array_filter($products, function($p) use ($edit_id) {
            return $p['id'] == $edit_id;
        });
        $product_to_edit = reset($product_to_edit); // الحصول على أول عنصر مطابق
        if (!$product_to_edit) {
             // إذا لم يتم العثور على المنتج، العودة إلى عرض المنتجات
            header("location: ?action=view_products");
            exit;
        }
    }
}

$orders = [];
if ($action == 'view_orders') {
    // جلب المنطقة (region) التي أضفناها في كود SQL الأخير
    $sql = "SELECT o.*, p.name AS product_name, p.model FROM orders o JOIN products p ON o.product_id = p.id ORDER BY order_date DESC";
    $result = $conn->query($sql);
    while ($row = $result->fetch_assoc()) {
        $orders[] = $row;
    }
}

$users = [];
if ($action == 'view_users') {
    $result = $conn->query("SELECT id, username, role FROM users");
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>لوحة تحكم المدير 👑</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .sidebar { min-height: 100vh; }
        .product-img-thumb { max-width: 50px; height: auto; }
        .status-badge { cursor: pointer; }
    </style>
</head>
<body>
    <div class="d-flex">
        <div class="d-flex flex-column flex-shrink-0 p-3 text-white bg-dark sidebar" style="width: 280px;">
            <a href="#" class="d-flex align-items-center mb-3 mb-md-0 me-md-auto text-white text-decoration-none">
                <span class="fs-4">لوحة المدير</span>
            </a>
            <hr>
            <ul class="nav nav-pills flex-column mb-auto">
                <li class="nav-item">
                    <a href="?action=view_products" class="nav-link text-white <?php echo in_array($action, ['view_products', 'edit_product']) ? 'active bg-danger' : ''; ?>">
                        <i class="bi bi-box-seam me-2"></i> إدارة المنتجات
                    </a>
                </li>
                <li>
                    <a href="?action=add_product" class="nav-link text-white <?php echo $action == 'add_product' ? 'active bg-danger' : ''; ?>">
                        <i class="bi bi-plus-circle me-2"></i> إضافة منتج
                    </a>
                </li>
                <li>
                    <a href="?action=view_orders" class="nav-link text-white <?php echo $action == 'view_orders' ? 'active bg-danger' : ''; ?>">
                        <i class="bi bi-cart-check me-2"></i> عرض الطلبات
                    </a>
                </li>
                <li>
                    <a href="?action=view_users" class="nav-link text-white <?php echo $action == 'view_users' ? 'active bg-danger' : ''; ?>">
                        <i class="bi bi-people me-2"></i> عرض المستخدمين
                    </a>
                </li>
            </ul>
            <hr>
            <a href="logout.php" class="btn btn-outline-danger">
                <i class="bi bi-box-arrow-left me-2"></i> تسجيل الخروج
            </a>
            <a href="index.php" class="btn btn-outline-light mt-2">
                <i class="bi bi-shop me-2"></i> العودة للمتجر
            </a>
        </div>

        <div class="container-fluid p-4">
            <h1 class="mb-4 text-danger">مرحباً يا مدير! (<?php echo $_SESSION['username']; ?>)</h1>
            <?php echo $message; ?>

            <?php if ($action == 'view_products'): ?>
                <h3 class="mb-3">قائمة المنتجات (AirPods)</h3>
                <table class="table table-striped table-hover">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>صورة</th>
                            <th>الاسم/الموديل</th>
                            <th>السعر</th>
                            <th>الكمية المتاحة</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo $p['id']; ?></td>
                            <td><img src="/<?php echo htmlspecialchars($p['image_url']); ?>" class="product-img-thumb rounded" onerror="this.onerror=null; this.src='https://via.placeholder.com/50'"></td>
                            <td><?php echo htmlspecialchars($p['name']) . ' (' . htmlspecialchars($p['model']) . ')'; ?></td>
                            <td><?php echo number_format($p['price'], 2) . ' ر.س'; ?></td>
                            <td><?php echo $p['stock']; ?></td>
                            <td>
                                <a href="?action=edit_product&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-info text-white"><i class="bi bi-pencil"></i> تعديل</a>
                                <a href="?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف هذا المنتج؟')"><i class="bi bi-trash"></i> حذف</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>

            <?php if ($action == 'add_product'): ?>
                <h3 class="mb-3">إضافة منتج AirPods جديد</h3>
                <div class="card p-4 shadow-sm">
                    <form method="POST" action="?action=add_product">
                        <input type="hidden" name="add_product_submit" value="1">
                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label class="form-label">اسم المنتج</label>
                                <input type="text" name="name" class="form-control" value="سماعات AirPods" required>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label class="form-label">الموديل (مثال: Pro 2)</label>
                                <input type="text" name="model" class="form-control" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="mb-3 col-md-4">
                                <label class="form-label">السعر (ر.س)</label>
                                <input type="number" name="price" step="0.01" class="form-control" required>
                            </div>
                            <div class="mb-3 col-md-4">
                                <label class="form-label">الكمية المتوفرة (Stock)</label>
                                <input type="number" name="stock" class="form-control" required>
                            </div>
                            <div class="mb-3 col-md-4">
                                <label class="form-label">رابط الصورة (URL)</label>
                                <input type="text" name="image_url" class="form-control" placeholder="مثال: img/airpods_new.jpg" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الوصف التفصيلي</label>
                            <textarea name="description" class="form-control" rows="3" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-danger btn-lg"><i class="bi bi-plus-circle me-2"></i> إضافة المنتج</button>
                    </form>
                </div>
            <?php endif; ?>

            <?php if ($action == 'edit_product' && isset($product_to_edit)): ?>
                <h3 class="mb-3">تعديل المنتج: <?php echo htmlspecialchars($product_to_edit['name']); ?></h3>
                <div class="card p-4 shadow-sm">
                    <form method="POST" action="?action=edit_product">
                        <input type="hidden" name="product_id" value="<?php echo $product_to_edit['id']; ?>">
                        <input type="hidden" name="edit_product_submit" value="1">
                        
                        <div class="mb-3 text-center">
                             <img src="/<?php echo htmlspecialchars($product_to_edit['image_url']); ?>" class="product-img-thumb rounded border p-1" style="max-width: 100px;">
                             <p class="text-muted mt-2">الصورة الحالية</p>
                        </div>
                        
                        <div class="row">
                            <div class="mb-3 col-md-6">
                                <label class="form-label">اسم المنتج</label>
                                <input type="text" name="name" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['name']); ?>" required>
                            </div>
                            <div class="mb-3 col-md-6">
                                <label class="form-label">الموديل</label>
                                <input type="text" name="model" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['model']); ?>" required>
                            </div>
                        </div>
                        <div class="row">
                            <div class="mb-3 col-md-4">
                                <label class="form-label">السعر (ر.س)</label>
                                <input type="number" name="price" step="0.01" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['price']); ?>" required>
                            </div>
                            <div class="mb-3 col-md-4">
                                <label class="form-label">الكمية المتوفرة (Stock)</label>
                                <input type="number" name="stock" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['stock']); ?>" required>
                            </div>
                            <div class="mb-3 col-md-4">
                                <label class="form-label">رابط الصورة (URL)</label>
                                <input type="text" name="image_url" class="form-control" value="<?php echo htmlspecialchars($product_to_edit['image_url']); ?>" required>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">الوصف التفصيلي</label>
                            <textarea name="description" class="form-control" rows="3" required><?php echo htmlspecialchars($product_to_edit['description']); ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-info btn-lg text-white"><i class="bi bi-save"></i> حفظ التعديلات</button>
                    </form>
                </div>
            <?php endif; ?>


            <?php if ($action == 'view_orders'): ?>
                <h3 class="mb-3">الطلبات الجديدة</h3>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>المنتج</th>
                                <th>الكمية</th>
                                <th>الاسم</th>
                                <th>الهاتف</th>
                                <th>العنوان</th>
                                <th>التاريخ</th>
                                <th>الحالة (تعديل)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><?php echo $o['id']; ?></td>
                                <td><?php echo htmlspecialchars($o['product_name']) . ' (' . htmlspecialchars($o['model']) . ')'; ?></td>
                                <td><?php echo $o['quantity']; ?></td>
                                <td><?php echo htmlspecialchars($o['client_name']); ?></td>
                                <td><?php echo htmlspecialchars($o['phone_number']); ?></td>
                                <td><?php echo htmlspecialchars($o['address']) . ' (' . htmlspecialchars($o['region']) . ')'; ?></td>
                                <td><?php echo date('Y-m-d H:i', strtotime($o['order_date'])); ?></td>
                                <td>
                                    <div class="dropdown">
                                        <?php 
                                            $status_class = match($o['status']) {
                                                'قيد التنفيذ' => 'bg-warning text-dark',
                                                'تم الشحن' => 'bg-success',
                                                'ملغي' => 'bg-danger',
                                                default => 'bg-primary',
                                            };
                                        ?>
                                        <button class="btn btn-sm <?php echo $status_class; ?> dropdown-toggle status-badge" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <?php echo $o['status']; ?>
                                        </button>
                                        <ul class="dropdown-menu" dir="rtl">
                                            <li><a class="dropdown-item" href="?action=update_order_status&id=<?php echo $o['id']; ?>&status=جديد">جديد</a></li>
                                            <li><a class="dropdown-item" href="?action=update_order_status&id=<?php echo $o['id']; ?>&status=قيد التنفيذ">قيد التنفيذ</a></li>
                                            <li><a class="dropdown-item" href="?action=update_order_status&id=<?php echo $o['id']; ?>&status=تم الشحن">تم الشحن</a></li>
                                            <li><a class="dropdown-item" href="?action=update_order_status&id=<?php echo $o['id']; ?>&status=ملغي">ملغي</a></li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php if (empty($orders)): ?>
                    <div class="alert alert-info text-center">لا توجد طلبات جديدة حالياً.</div>
                <?php endif; ?>
            <?php endif; ?>
            
            <?php if ($action == 'view_users'): ?>
                <h3 class="mb-3">قائمة المستخدمين المسجلين</h3>
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>اسم المستخدم</th>
                            <th>الدور</th>
                            <th>الإجراء</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                        <tr>
                            <td><?php echo $u['id']; ?></td>
                            <td><?php echo htmlspecialchars($u['username']); ?></td>
                            <td><span class="badge <?php echo $u['role'] == 'admin' ? 'bg-danger' : 'bg-secondary'; ?>"><?php echo $u['role']; ?></span></td>
                            <td>
                                <?php if ($u['id'] != $_SESSION['id']): // منع حذف المدير الحالي ?>
                                    <a href="?action=delete_user&id=<?php echo $u['id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('هل أنت متأكد من حذف المستخدم <?php echo htmlspecialchars($u['username']); ?>؟')"><i class="bi bi-person-x"></i> حذف</a>
                                <?php else: ?>
                                    <span class="badge bg-warning">أنت هنا</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
