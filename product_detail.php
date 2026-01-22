<?php
include './includes/header.php';
include './config/database.php';

$product = null;
$error = '';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id > 0) {
  $stmt = mysqli_prepare($conn, "SELECT product_id, name, description, price, image, category FROM products WHERE product_id = ?");
  if ($stmt) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $product = mysqli_fetch_assoc($res) ?: null;
    mysqli_stmt_close($stmt);
  } else {
    $error = 'Failed to load product.';
  }
} else {
  $error = 'Invalid product.';
}
?>

<section class="products-page">
  <div class="container" style="max-width: 1000px; margin: 100px auto 40px;">
    <?php if ($error): ?>
      <p style="text-align:center;color:#c0392b;"><?= htmlspecialchars($error) ?></p>
    <?php elseif ($product): ?>
      <div style="display:flex; gap:30px; flex-wrap:wrap; align-items:flex-start; background:#fff; padding:20px; border-radius:12px; box-shadow:0 6px 18px rgba(0,0,0,0.08);">
        <div style="flex: 0 0 360px; max-width: 100%;">
          <img src="<?= htmlspecialchars($product['image']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="width:100%; height:auto; border-radius:10px;"/>
        </div>
        <div style="flex: 1 1 300px;">
          <h2 style="margin:0 0 10px;"><?= htmlspecialchars($product['name']) ?></h2>
          <p style="margin:0 0 10px; font-weight:600;">Category: <?= htmlspecialchars($product['category'] ?? 'General') ?></p>
          <p style="margin:0 0 15px; font-size:20px;">&#8377;<?= number_format((float)$product['price'], 2) ?></p>
          <p style="line-height:1.6; color:#555;">
            <?= htmlspecialchars($product['description'] ?: 'No description available.') ?>
          </p>

          <form method="post" action="products.php" style="margin-top:20px;">
            <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>"/>
            <input type="hidden" name="quantity" value="1"/>
            
            <!-- Add to Cart -->
            <button type="submit" name="add_to_cart" class="checkout-btn" style="background: #2ba0c0; padding: 8px 20px; font-size: 1.2rem; border:none; border-radius:6px; color:#fff; cursor:pointer;">
              Add to Cart
            </button>
            
            <!-- Buy Now (direct checkout with product_id) -->
            <a href="confirm_order.php?id=<?= (int)$product['product_id'] ?>" 
               class="checkout-btn" 
               style="background:orange; padding:4px 20px; color: white; font-size: 1.2rem; border-radius: 6px; text-decoration:none; display:inline-block; border-radius:6px; color:#fff;">
              Buy Now
            </a>
            <a href="cart.php" class="checkout-btn" style="background:rgb(237, 69, 69); padding:4px 20px; color: white; font-size: 1.2rem; border-radius: 6px; text-decoration: none; display: inline-block;">
								Cancel
							</a>
          </form>
        </div>
      </div>
    <?php else: ?>
      <p style="text-align:center;">Product not found.</p>
    <?php endif; ?>
  </div>
</section>

<?php include './includes/footer.php'; ?>
