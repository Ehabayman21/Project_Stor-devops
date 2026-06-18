<?php
include 'config.php'; 
$is_logged_in = isset($_SESSION['loggedin']) && $_SESSION['loggedin'] === true;
$username = $is_logged_in ? $_SESSION['username'] : 'زائر';
?>

<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>متجر AirPods الإلكتروني 🎧</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <style>
        .product-img { max-height: 250px; object-fit: contain; padding: 15px; }
        .product-card { transition: transform 0.3s ease, box-shadow 0.3s ease; border: 1px solid #eee; }
        .product-card:hover { transform: translateY(-5px); box-shadow: 0 0.5rem 1rem rgba(0,0,0,.15) !important; }
        .section-title { position: relative; padding-bottom: 10px; margin-bottom: 30px; }
        .section-title::after { content: ''; position: absolute; bottom: 0; right: 50%; transform: translateX(50%); width: 80px; height: 3px; background-color: #0d6efd; border-radius: 5px; }
        
        .image-switcher {
            width: 100%;
            height: 620px; 
            background-size: cover;
            background-position: center;
            transition: background-image 1s ease-in-out;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            cursor: pointer;
        }
    </style>
</head>
<body>

    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold text-light" href="#">🎧 متجر AirPods</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link active" href="#">الرئيسية</a></li>
                    <li class="nav-item"><a class="nav-link" href="#products">المنتجات</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">تواصل معنا</a></li>
                </ul>
                <div class="d-flex">
                    <?php if ($is_logged_in): ?>
                        <span class="navbar-text me-3 text-white">مرحباً، **<?php echo htmlspecialchars($username); ?>**</span>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                             <a class="btn btn-danger me-2" href="admin_dashboard.php">لوحة المدير</a>
                        <?php endif; ?>
                        <a class="btn btn-outline-light" href="logout.php">خروج</a>
                    <?php else: ?>
                        <a class="btn btn-primary me-2" href="login.php">تسجيل الدخول</a>
                        <a class="btn btn-outline-primary" href="register.php">إنشاء حساب</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <header class="bg-light py-5 mb-5">
        <div class="container text-center">
            <h1 data-aos="fade-down" data-aos-duration="1000">اكتشف أحدث سماعات AirPods</h1>
            <p class="lead" data-aos="fade-up" data-aos-duration="1200">صوت لا يُضاهى، راحة لا مثيل لها.</p>
            
            <div id="imageSwitcher" class="image-switcher mx-auto mt-4" data-aos="zoom-in">
            </div>
            <small class="text-muted mt-2 d-block">اضغط على الصورة لتبديل الموديل</small>
        </div>
    </header>

    <main class="container">

        <section id="products" class="py-5">
            <h2 class="text-center section-title" data-aos="fade-up">كتالوج سماعاتنا</h2>
            <div class="row row-cols-1 row-cols-md-3 g-4">
                
                <?php
                // جلب المنتجات من قاعدة البيانات
                $sql_products = "SELECT * FROM products ORDER BY id ASC";
                $result_products = $conn->query($sql_products);
                $modals_html = ''; 

                if ($result_products->num_rows > 0) {
                    $delay = 100;
                    while($row = $result_products->fetch_assoc()) {
                        $product_id = $row["id"];
                        $product_name = htmlspecialchars($row["name"]);
                        $product_model = htmlspecialchars($row["model"]);
                        $product_price = number_format($row["price"], 2);
                        $product_stock = $row["stock"];

                        // تصميم بطاقة المنتج
                        echo '<div class="col" data-aos="fade-up" data-aos-delay="' . $delay . '">
                                <div class="card product-card h-100 shadow-sm">
                                    <img src="' . htmlspecialchars($row["image_url"]) . '" class="card-img-top product-img" alt="' . $product_name . '">
                                    <div class="card-body text-center">
                                        <h5 class="card-title text-dark fw-bold">' . $product_name . '</h5>
                                        <h6 class="card-subtitle mb-2 text-muted">' . $product_model . '</h6>
                                        <p class="card-text text-muted">' . htmlspecialchars(substr($row["description"], 0, 70)) . '...</p>
                                        <span class="fs-4 text-primary fw-bold">' . $product_price . ' ر.س</span>
                                        <p class="mt-1 text-'.($product_stock > 0 ? 'success' : 'danger').' fw-bold">'.($product_stock > 0 ? "متوفر: $product_stock قطعة" : "نفذت الكمية").'</p>
                                        
                                        <button type="button" class="btn btn-success w-100 mt-2" 
                                            data-bs-toggle="modal" 
                                            data-bs-target="#orderModal_'.$product_id.'"
                                            '.($product_stock <= 0 ? 'disabled' : '').'>
                                            <i class="bi bi-cart-plus me-2"></i> اطلب الآن
                                        </button>
                                    </div>
                                </div>
                              </div>';
                        
                        // بناء كود النماذج المنبثقة (Modals) (إمكانية الشراء)
                        $modals_html .= '
                        <div class="modal fade" id="orderModal_'.$product_id.'" tabindex="-1" aria-labelledby="orderModalLabel_'.$product_id.'" aria-hidden="true" dir="rtl">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <div class="modal-header bg-success text-white">
                                        <h5 class="modal-title" id="orderModalLabel_'.$product_id.'">طلب شراء: '.$product_name.'</h5>
                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                    </div>
                                    <form method="POST" action="order.php">
                                        <div class="modal-body">
                                            <input type="hidden" name="product_id" value="'.$product_id.'">
                                            <div class="mb-3">
                                                <label class="form-label">الكمية المطلوبة</label>
                                                <input type="number" name="quantity" class="form-control" min="1" max="'. $product_stock .'" value="1" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">الاسم بالكامل</label>
                                                <input type="text" name="client_name" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">رقم الهاتف</label>
                                                <input type="tel" name="phone_number" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">المنطقة (المدينة/الحي)</label>
                                                <input type="text" name="region" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">العنوان التفصيلي</label>
                                                <textarea name="address" class="form-control" rows="2" required></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">إلغاء</button>
                                            <button type="submit" class="btn btn-success">إرسال الطلب</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>';

                        $delay += 100;
                    }
                } else {
                    echo '<div class="col-12"><p class="text-center">لا توجد منتجات AirPods لعرضها حالياً.</p></div>';
                }
                $conn->close();
                ?>

            </div>
        </section>

        <hr class="my-5">

        <section id="contact" class="py-5 bg-light rounded-3" data-aos="fade-up">
            <h2 class="text-center section-title mb-5">تواصل معنا</h2>
            <div class="row text-center">
                <div class="col-md-6 mb-4">
                    <i class="bi bi-envelope-fill text-primary fs-2"></i>
                    <h5 class="mt-2">البريد الإلكتروني</h5>
                    <p>info@airpods-store.com</p>
                </div>
                <div class="col-md-6 mb-4">
                    <i class="bi bi-phone-fill text-primary fs-2"></i>
                    <h5 class="mt-2">رقم الهاتف</h5>
                    <p>+966 50 XXXX XXX</p>
                </div>
            </div>
            
            <h4 class="text-center mt-4 mb-3">تابعنا على منصات التواصل:</h4>
            <div class="d-flex justify-content-center" data-aos="zoom-in" data-aos-delay="200">
                <a href="https://www.facebook.com/YourPage" target="_blank" class="text-decoration-none mx-3">
                    <i class="bi bi-facebook fs-1 text-primary"></i>
                </a>
                <a href="https://www.instagram.com/YourHandle" target="_blank" class="text-decoration-none mx-3">
                    <i class="bi bi-instagram fs-1 text-danger"></i>
                </a>
                <a href="https://www.twitter.com/YourHandle" target="_blank" class="text-decoration-none mx-3">
                    <i class="bi bi-twitter fs-1 text-info"></i>
                </a>
            </div>
        </section>

    </main>

    <footer class="bg-dark text-white mt-5 pt-4 pb-2">
        <div class="container text-center">
            <p>&copy; <?php echo date('Y'); ?> متجر AirPods. جميع الحقوق محفوظة.</p>
        </div>
    </footer>

    <?php echo $modals_html; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script>
        AOS.init({ duration: 1000, once: true });

        const imageSwitcher = document.getElementById('imageSwitcher');
        const images = [
            'img/header_image_1.jpg.jpg',   
            'img/airpods_pro11.jpg.jpg',      
            'img/airpods_max11.jpg.jpg'       
        ];
        let currentIndex = 0;

        function updateImage() {
            imageSwitcher.style.backgroundImage = `url('${images[currentIndex]}')`;
        }

        function switchImage() {
            currentIndex = (currentIndex + 1) % images.length;
            updateImage();
        }

        updateImage();
        
        imageSwitcher.addEventListener('click', switchImage);

    </script>
</body>
</html>
