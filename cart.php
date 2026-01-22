<?php
// Process cart actions BEFORE any HTML output; include header AFTER processing
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include './config/database.php';

// Ensure cart session exists
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}


// ================== Handle Cart Actions ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action    = $_POST['action'] ?? '';
    $productId = (int)($_POST['product_id'] ?? 0);
    $productName = $_POST['product_name'] ?? '';
    $quantity  = isset($_POST['quantity']) ? max(1, min(10, (int)$_POST['quantity'])) : 1;

    if ($productId > 0) {
        if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
            // Logged-in user: update DB
            $uid = (int)$_SESSION['user_id'];

            if ($action === 'inc') {
                $stmt = mysqli_prepare($conn, "UPDATE cart SET quantity = LEAST(quantity + 1, 10) WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $uid, $productId);
            } elseif ($action === 'dec') {
                $stmt = mysqli_prepare($conn, "UPDATE cart 
                                               SET quantity = CASE WHEN quantity > 1 THEN quantity - 1 ELSE 1 END 
                                               WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $uid, $productId);
            } elseif ($action === 'update') {
                $stmt = mysqli_prepare($conn, "UPDATE cart SET quantity = LEAST(?, 10) WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "iii", $quantity, $uid, $productId);
            } elseif ($action === 'delete') {
                $stmt = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ? AND product_id = ?");
                mysqli_stmt_bind_param($stmt, "ii", $uid, $productId);
            }

            if (isset($stmt)) {
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        } else {
            // Guest user: update session cart
            foreach ($_SESSION['cart'] as $index => $item) {
                if ((int)$item['id'] === $productId) {
                    if ($action === 'inc') {
                        $_SESSION['cart'][$index]['qty'] = min(10, $item['qty'] + 1);
                    } elseif ($action === 'dec') {
                        $_SESSION['cart'][$index]['qty'] = max(1, $item['qty'] - 1);
                    } elseif ($action === 'update') {
                        $_SESSION['cart'][$index]['qty'] = max(1, min(10, $quantity));
                    } elseif ($action === 'delete') {
                        unset($_SESSION['cart'][$index]);
                    }
                    break;
                }
            }
            // Re-index array after deletion
            $_SESSION['cart'] = array_values($_SESSION['cart']);
        }
    }

    // Prepare flash message
    $messages = [
        'inc'    => 'Quantity increased.',
        'dec'    => 'Quantity decreased.',
        'update' => 'Quantity updated.',
        'delete' => 'Item removed from cart.',
    ];
    if (!empty($action) && isset($messages[$action])) {
        $_SESSION['flash'] = $messages[$action];
        $_SESSION['flash_type'] = $action === 'delete' ? 'error' : 'success';
    }

    // Redirect after POST to prevent resubmission
    header('Location: cart.php');
    exit;
}

// ================== Load Cart Items ==================
$cartItems = [];

if (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) {
    $uid = (int)$_SESSION['user_id'];
    // Get cart items with product details directly from cart table
    $stmt = mysqli_prepare($conn, "SELECT product_id, product_name, product_image, product_price, quantity
                                   FROM cart
                                   WHERE user_id = ?");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $uid);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($res)) {
            $cartItems[] = [
                'id'    => (int)$row['product_id'],
                'name'  => $row['product_name'],
                'price' => (float)$row['product_price'],
                'image' => $row['product_image'],
                'qty'   => (int)$row['quantity'],
            ];
        }
        mysqli_stmt_close($stmt);
    }
} else {
    $cartItems = $_SESSION['cart'];
}

$grandTotal = 0;
?> 

<?php include './includes/header.php'; ?>

<?php if (!empty($_SESSION['flash'])): ?>
  <div class="flash-bar <?php echo !empty($_SESSION['flash_type']) ? htmlspecialchars($_SESSION['flash_type']) : 'info'; ?>">
    <?php echo htmlspecialchars($_SESSION['flash']); unset($_SESSION['flash'], $_SESSION['flash_type']); ?>
  </div>
  <style>
    .flash-bar{position:fixed;top:80px;left:50%;transform:translateX(-50%);background:#3498db;color:#fff;padding:12px 18px;border-radius:8px;box-shadow:0 6px 20px rgba(0,0,0,.15);z-index:1200;opacity:0;animation:flashIn .4s ease forwards}
    .flash-bar.success{background:#10b981}
    .flash-bar.error{background:#e74c3c}
    @keyframes flashIn{to{opacity:1}}
  </style>
  <script>
    setTimeout(function(){
      var el=document.querySelector('.flash-bar');
      if(el){el.style.transition='opacity .4s';el.style.opacity='0';setTimeout(function(){el.remove();},400)}
    },2500);
  </script>
<?php endif; ?>

<!-- ================== Cart Section ================== -->
<section class="cart">
  <div class="container">
    <h2 class="section-title">Your Shopping Cart</h2>

    <table class="cart-table">
      <thead>
        <tr>
          <th>Image</th>
          <th>Product</th>
          <th>Price</th>
          <th>Quantity</th>
          <th>Subtotal</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($cartItems)): ?>
          <tr>
            <td colspan="6">Your cart is empty.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($cartItems as $item): 
            $qty = $item['qty'];
            $subtotal = $item['price'] * $qty;
            $grandTotal += $subtotal;
          ?>
            <tr>
              <td>
                <a href="product_detail.php?id=<?= (int)$item['id'] ?>">
                  <img src="<?= htmlspecialchars($item['image']) ?>" 
                       alt="<?= htmlspecialchars($item['name']) ?>" 
                       style="width:70px; height:auto; border-radius:6px;"/>
                </a>
              </td>
              <td>
                <a href="product_detail.php?id=<?= (int)$item['id'] ?>" style="text-decoration:none; color:inherit;">
                  <?= htmlspecialchars($item['name']) ?>
                </a>
              </td>
              <td>&#8377;<?= number_format($item['price'], 2) ?></td>
              <td>
                <div style="display:flex; gap:6px; align-items:center; justify-content:center;">
                  <!-- Decrease -->
                  <form method="post" action="cart.php" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                    <input type="hidden" name="action" value="dec">
                    <button class="checkout-btn" style="padding:6px 10px; background-color:#7f8c8d;" title="Decrease">
                      <i class="fa-solid fa-minus"></i>
                    </button>
                  </form>
                  <!-- Update -->
                  <form method="post" action="cart.php" style="display:inline-flex; align-items:center; gap:6px;">
                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                    <input type="number" name="quantity" value="<?= $item['qty'] ?>" min="1" max="10" class="qty-input" style="width:70px;">
                    <input type="hidden" name="action" value="update">
                    <button class="checkout-btn" style="padding:6px 10px; background-color:#27ae60;" title="Update">
                      <i class="fa-solid fa-rotate"></i>
                    </button>
                  </form>
                  <!-- Increase -->
                  <form method="post" action="cart.php" style="display:inline;">
                    <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                    <input type="hidden" name="action" value="inc">
                    <button class="checkout-btn" style="padding:6px 10px; background-color:#7f8c8d;" title="Increase">
                      <i class="fa-solid fa-plus"></i>
                    </button>
                  </form>
                </div>
              </td>
              <td>&#8377;<?= number_format($subtotal, 2) ?></td>
              <td>
                <!-- Delete -->
                <form method="post" action="cart.php" style="display:inline;">
                  <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
                  <input type="hidden" name="action" value="delete">
                  <button class="checkout-btn" style="padding:6px 10px; background-color:#e74c3c;" title="Remove">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>

    <div class="cart-summary">
      <h3>Total: &#8377;<?= number_format($grandTotal, 2) ?></h3>
      <a href="products.php" class="checkout-btn" style="background-color:#3498db; text-decoration:none; display:inline-block;">Continue Shopping</a>
      <a href="confirm_order.php?mode=cart" class="checkout-btn" style="background-color:orange; text-decoration:none; display:inline-block;">Buy Now</a>
    </div>
  </div>
</section>

<?php include './includes/footer.php'; ?>




<style>

.cart{
  background:white;
}
/* ================== CART PAGE STYLES ================== */
.cart {
  background: #fff;
  padding: 60px 20px;
  min-height: 80vh;
}

.cart h2 {
  margin:70px;
  text-align: center;
  font-size: 2.5rem;
  color: #e67e22;
  margin-bottom: 30px;
}

/* Cart Table */
.cart-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 30px;
  box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.cart-table th {
  background: #f8f9fa;
  padding: 14px;
  text-align: center;
  font-weight: 600;
  color: #333;
  border-bottom: 2px solid #ddd;
}

.cart-table td {
  padding: 14px;
  text-align: center;
  border-bottom: 1px solid #eee;
  vertical-align: middle;
  font-size: 0.95rem;
}

/* Empty Cart */
.cart-table td[colspan="6"] {
  text-align: center;
  padding: 40px;
  font-size: 1.1rem;
  color: #666;
}

/* Quantity input */
.qty-input {
  width: 60px;
  padding: 6px;
  text-align: center;
  border: 1px solid #ccc;
  border-radius: 6px;
  font-size: 0.9rem;
}

/* Buttons */
.checkout-btn {
  border: none;
  padding: 8px 14px;
  border-radius: 6px;
  cursor: pointer;
  font-size: 0.9rem;
  color: #fff;
  transition: all 0.3s ease;
}

.checkout-btn i {
  pointer-events: none;
}

.checkout-btn:hover {
  opacity: 0.85;
  transform: translateY(-2px);
}

/* Summary Section */
.cart-summary {
  text-align: center;
  padding: 20px;
  border-top: 2px solid #eee;
  background: #fafafa;
  border-radius: 8px;
}

.cart-summary h3 {
  margin-bottom: 20px;
  font-size: 1.5rem;
  color: #333;
}

.cart-summary a {
  margin: 0 10px;
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 1rem;
  transition: all 0.3s ease;
}

.cart-summary a:hover {
  opacity: 0.9;
  transform: translateY(-2px);
}

/* Responsive */
@media (max-width: 768px) {
  .cart-table thead {
    display: none;
  }
  .cart-table tr {
    display: block;
    margin-bottom: 20px;
    border: 1px solid #eee;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  }
  .cart-table td {
    display: flex;
    justify-content: space-between;
    padding: 12px;
    border: none;
    border-bottom: 1px solid #f0f0f0;
  }
  .cart-table td:last-child {
    border-bottom: none;
  }
  .cart-table td::before {
    content: attr(data-label);
    font-weight: 600;
    color: #555;
  }
}


</style>