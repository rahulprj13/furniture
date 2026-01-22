<?php
// Start session and set up DB BEFORE any output; include header AFTER processing
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include './config/database.php';

// Fetch products dynamically from database
$products = [];
if (isset($conn)) {
    $query = "SELECT product_id, name, price, image, description, category FROM products ORDER BY created_at DESC";
    $result = mysqli_query($conn, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        while ($row = mysqli_fetch_assoc($result)) {
            $products[] = $row;
        }
    }
}

// Initialize guest cart
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Initialize user-specific cart
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && isset($_SESSION['user_id'])) {
    $__uid = (int)$_SESSION['user_id'];
    if (!isset($_SESSION['user_carts']) || !is_array($_SESSION['user_carts'])) {
        $_SESSION['user_carts'] = [];
    }
    if (!isset($_SESSION['user_carts'][$__uid]) || !is_array($_SESSION['user_carts'][$__uid])) {
        $_SESSION['user_carts'][$__uid] = [];
    }
}

// Handle Add to Cart / Buy Now (process before any HTML output)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (isset($_POST['add_to_cart']) || isset($_POST['buy_now']) || isset($_POST['ajax']))) {
    $productId = (int)($_POST['product_id'] ?? 0);
    $quantity = max(1, (int)($_POST['quantity'] ?? 1));

    if (isset($_POST['buy_now'])) {
        header('Location: buy_now.php?id=' . $productId);
        exit;
    }

    // Fetch selected product from DB
    $selected = null;
    if (isset($conn)) {
        $stmt = mysqli_prepare($conn, "SELECT product_id, name, price, image FROM products WHERE product_id = ?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $productId);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            if ($result && mysqli_num_rows($result) > 0) {
                $selected = mysqli_fetch_assoc($result);
            }
            mysqli_stmt_close($stmt);
        }
    }

    if ($selected) {
        if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] && isset($_SESSION['user_id'])) {
            $uid = (int)$_SESSION['user_id'];
            $productName = $selected['name'];
            $productImage = $selected['image'];
            $productPrice = $selected['price'];

            $check = mysqli_prepare($conn, "SELECT quantity FROM cart WHERE user_id = ? AND product_id = ?");
            if ($check) {
                mysqli_stmt_bind_param($check, "ii", $uid, $productId);
                mysqli_stmt_execute($check);
                mysqli_stmt_store_result($check);
                if (mysqli_stmt_num_rows($check) > 0) {
                    $upd = mysqli_prepare($conn, "UPDATE cart SET quantity = quantity + ? WHERE user_id = ? AND product_id = ?");
                    if ($upd) {
                        mysqli_stmt_bind_param($upd, "iii", $quantity, $uid, $productId);
                        mysqli_stmt_execute($upd);
                        mysqli_stmt_close($upd);
                    }
                } else {
                    $ins = mysqli_prepare($conn, "INSERT INTO cart (user_id, product_id, product_name, product_image, product_price, quantity) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($ins) {
                        mysqli_stmt_bind_param($ins, "iissdi", $uid, $productId, $productName, $productImage, $productPrice, $quantity);
                        mysqli_stmt_execute($ins);
                        mysqli_stmt_close($ins);
                    }
                }
                mysqli_stmt_close($check);
            }
        } else {
            // Guest cart
            $foundIndex = null;
            foreach ($_SESSION['cart'] as $index => $item) {
                if ((int)$item['id'] === $productId) {
                    $foundIndex = $index;
                    break;
                }
            }
            if ($foundIndex !== null) {
                $_SESSION['cart'][$foundIndex]['qty'] += $quantity;
            } else {
                $_SESSION['cart'][] = [
                    'id' => (int)$selected['product_id'],
                    'name' => $selected['name'],
                    'price' => $selected['price'],
                    'image' => $selected['image'],
                    'qty' => $quantity,
                ];
            }
        }

        // If AJAX request
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => true, 'message' => 'Item added to cart successfully']);
            exit;
        }

        $_SESSION['flash'] = "Item added to cart successfully!";
        $_SESSION['flash_type'] = 'success';
        session_write_close();
        header('Location: products.php');
        exit;
    } else {
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Product not found']);
            exit;
        }
    }
}
?>

<?php include './includes/header.php'; ?>

<?php
// Flash message bar
if (!empty($_SESSION['flash'])): ?>
  <div class="flash-bar <?php echo !empty($_SESSION['flash_type']) ? htmlspecialchars($_SESSION['flash_type']) : 'info'; ?>">
    <?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
  </div>
  <style>
    .flash-bar{position:fixed;top:80px;left:50%;transform:translateX(-50%);background:#3498db;color:#fff;padding:12px 18px;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,.15);z-index:1200;opacity:0;animation:flashIn .4s ease forwards}
    .flash-bar.success{background:orange}
    .flash-bar.error{background:#e74c3c}
    @keyframes flashIn{to{opacity:1}}
  </style>
  <script>
    setTimeout(function(){
      var el=document.querySelector('.flash-bar');
      if(el){el.style.transition='opacity .4s';el.style.opacity='0';setTimeout(function(){el.remove();},400)}
    },3000);
  </script>
<?php endif; ?>

<!-- Success Modal -->
<div id="flash-modal" class="modal-overlay" style="display:none" aria-hidden="true">
    <div class="modal">
        <div class="modal-header">
            <h4>Success</h4>
            <button class="modal-close" aria-label="Close">&times;</button>
        </div>
        <div class="modal-body">
            <p id="flash-message">
                <?php
                if (!empty($_SESSION['flash'])) {
                    echo htmlspecialchars($_SESSION['flash']);
                    unset($_SESSION['flash']);
                }
                ?>
            </p>
        </div>
    </div>
</div>

<!-- Product Section -->
<section class="products-page">
    <div class="container">
        <h2 class="section-title" style="margin: 90px 0 60px 0;">Products</h2>
        <div class="product-grid">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card fade-in">
                        <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                        <div class="card-body">
                            <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                            <p><?php echo htmlspecialchars($product['description']) ?></p>
                            <p style="color: #667eea; font-weight: 500;"><?php echo htmlspecialchars($product['category']) ?></p>
                            
                            <p class="price">&#8377;<?php echo number_format($product['price'], 0); ?></p>
                            <form method="post" action="products.php" class="add-to-cart-form" style="display:flex; gap:8px;">
                                <input type="hidden" name="product_id" value="<?php echo (int)$product['product_id']; ?>">
                                <input type="hidden" name="quantity" value="1">
                                <button type="submit" name="add_to_cart">Add to Cart</button>
                                <a href="confirm_order.php?id=<?php echo (int)$product['product_id']; ?>" class="checkout-btn" style="background: linear-gradient(135deg,rgb(224, 168, 38) 0%,rgb(221, 184, 61) 100%); padding:12px 40px; text-decoration:none; display:inline-block; color: white; border-radius: 8px; font-weight: 600; transition: all 0.3s ease;">Buy Now</a>
                            </form>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center" style="grid-column: 1 / -1; padding: 60px 20px;">
                    <h3 style="color: #6b7280; font-size: 1.5rem;">No products available at the moment.</h3>
                    <p style="color: #9ca3af; margin-top: 10px;">Please check back later for new arrivals!</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const modal = document.getElementById("flash-modal");
    const message = document.getElementById("flash-message").textContent.trim();
    if (message !== "") {
        modal.style.display = "flex";
    }

    document.querySelector(".modal-close").addEventListener("click", function () {
        modal.style.display = "none";
    });

    modal.addEventListener("click", function (e) {
        if (e.target === modal) modal.style.display = "none";
    });
});
</script>

<?php include './includes/footer.php'; ?>

<!-- <style>
    .products-page {
      background: white;
    }
</style> -->
