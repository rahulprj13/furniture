<?php
include './config/database.php';

if (session_status() === PHP_SESSION_NONE) {
	session_start();
}

if (empty($_SESSION['logged_in']) || empty($_SESSION['user_id'])) {
	header('Location: login.php');
	exit;
}

$userId = (int)$_SESSION['user_id'];

function ensureOrderAddressColumns(mysqli $conn): void {
	// Ensure address-related columns exist on orders table
	$columns = [
		'address' => "ALTER TABLE orders ADD COLUMN address VARCHAR(255) NULL",
		'pincode' => "ALTER TABLE orders ADD COLUMN pincode VARCHAR(10) NULL",
		'mobile' => "ALTER TABLE orders ADD COLUMN mobile VARCHAR(20) NULL",
		'payment_method' => "ALTER TABLE orders ADD COLUMN payment_method ENUM('cod','prepaid') DEFAULT 'cod'",
		'product_image' => "ALTER TABLE orders ADD COLUMN product_image VARCHAR(255) NULL",
	];

	foreach ($columns as $column => $alterSql) {
		$checkSql = "SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = ?";
		if ($stmt = mysqli_prepare($conn, $checkSql)) {
			mysqli_stmt_bind_param($stmt, 's', $column);
			mysqli_stmt_execute($stmt);
			$res = mysqli_stmt_get_result($stmt);
			$exists = $res && mysqli_fetch_row($res);
			mysqli_stmt_close($stmt);
			if (!$exists) {
				@mysqli_query($conn, $alterSql);
			}
		}
	}
}

ensureOrderAddressColumns($conn);

$isCart = isset($_GET['mode']) && $_GET['mode'] === 'cart';
$productId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$quantity = isset($_GET['quantity']) ? max(1, (int)$_GET['quantity']) : 1;

$cartItems = [];
$product = null;
$error = '';
$successMessage = '';

if ($isCart) {
	// Load cart items for logged-in user
	$stmt = mysqli_prepare($conn, "SELECT c.product_id, c.quantity, p.name, p.price, p.image FROM cart c JOIN products p ON p.product_id = c.product_id WHERE c.user_id = ?");
	if ($stmt) {
		mysqli_stmt_bind_param($stmt, 'i', $userId);
		mysqli_stmt_execute($stmt);
		$res = mysqli_stmt_get_result($stmt);
		while ($row = mysqli_fetch_assoc($res)) {
			$cartItems[] = [
				'id' => (int)$row['product_id'],
				'name' => $row['name'],
				'price' => (float)$row['price'],
				'image' => $row['image'],
				'qty' => (int)$row['quantity'],
			];
		}
		mysqli_stmt_close($stmt);
	}
	if (empty($cartItems)) {
		$error = 'Your cart is empty.';
	}
} else {
	if ($productId > 0) {
		$stmt = mysqli_prepare($conn, "SELECT product_id, name, price, image FROM products WHERE product_id = ?");
		if ($stmt) {
			mysqli_stmt_bind_param($stmt, 'i', $productId);
			mysqli_stmt_execute($stmt);
			$res = mysqli_stmt_get_result($stmt);
			$product = mysqli_fetch_assoc($res) ?: null;
			mysqli_stmt_close($stmt);
		}
		if (!$product) {
			$error = 'Product not found.';
		}
	} else {
		$error = 'Invalid request.';
	}
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
	$address = trim($_POST['address'] ?? '');
	$pincode = trim($_POST['pincode'] ?? '');
	$mobile = trim($_POST['mobile'] ?? '');
	$paymentMethod = 'cod'; // only COD for now
	$postedQuantitiesJson = $_POST['quantities_json'] ?? '';
	$postedQuantities = [];
	if ($postedQuantitiesJson !== '') {
		$decoded = json_decode($postedQuantitiesJson, true);
		if (is_array($decoded)) {
			$postedQuantities = $decoded;
		}
	}

	if ($address === '' || $pincode === '' || $mobile === '') {
		$error = 'Please fill in address, pincode, and mobile number.';
	} else {
		mysqli_autocommit($conn, false);
		$orderOk = true;

		try {
			if (isset($_POST['mode']) && $_POST['mode'] === 'cart') {
				// Re-load cart items server-side
				$stmt = mysqli_prepare($conn, "SELECT c.product_id, c.quantity, p.name, p.price, p.image FROM cart c JOIN products p ON p.product_id = c.product_id WHERE c.user_id = ?");
				if ($stmt) {
					mysqli_stmt_bind_param($stmt, 'i', $userId);
					mysqli_stmt_execute($stmt);
					$res = mysqli_stmt_get_result($stmt);
					while ($row = mysqli_fetch_assoc($res)) {
						$pid = (int)$row['product_id'];
						$pname = $row['name'];
						$price = (float)$row['price'];
						$image = $row['image'];
						$qty = isset($postedQuantities[$pid]) ? max(1, (int)$postedQuantities[$pid]) : (int)$row['quantity'];
						$total = $price * $qty;

						$insert = mysqli_prepare($conn, "INSERT INTO orders (user_id, product_id, product_name, product_price, product_image, quantity, total_amount, order_status, address, pincode, mobile, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, ?, ?)");
						if ($insert) {
							mysqli_stmt_bind_param($insert, 'iisisdissis', $userId, $pid, $pname, $price, $image, $qty, $total, $address, $pincode, $mobile, $paymentMethod);
							if (!mysqli_stmt_execute($insert)) { 
								$orderOk = false; 
								error_log("Order insert failed: " . mysqli_stmt_error($insert));
							}
							mysqli_stmt_close($insert);
						} else { 
							$orderOk = false; 
							error_log("Order prepare failed: " . mysqli_error($conn));
						}
					}
					mysqli_stmt_close($stmt);
				}

				if ($orderOk) {
					$clear = mysqli_prepare($conn, "DELETE FROM cart WHERE user_id = ?");
					if ($clear) {
						mysqli_stmt_bind_param($clear, 'i', $userId);
						mysqli_stmt_execute($clear);
						mysqli_stmt_close($clear);
					}
				}
			} else {
				$pid = (int)($_POST['product_id'] ?? 0);
				$qty = max(1, (int)($_POST['quantity'] ?? 1));
				if ($pid > 0) {
					$stmt = mysqli_prepare($conn, "SELECT name, price, image FROM products WHERE product_id = ?");
					if ($stmt) {
						mysqli_stmt_bind_param($stmt, 'i', $pid);
						mysqli_stmt_execute($stmt);
						$res = mysqli_stmt_get_result($stmt);
						$row = mysqli_fetch_assoc($res);
						mysqli_stmt_close($stmt);
						if ($row) {
							$pname = $row['name'];
							$price = (float)$row['price'];
							$image = $row['image'];
							$total = $price * $qty;
							$insert = mysqli_prepare($conn, "INSERT INTO orders (user_id, product_id, product_name, product_price, product_image, quantity, total_amount, order_status, address, pincode, mobile, payment_method) VALUES (?, ?, ?, ?, ?, ?, ?, 'confirmed', ?, ?, ?, ?)");
							if ($insert) {
								mysqli_stmt_bind_param($insert, 'iisisdissis', $userId, $pid, $pname, $price, $image, $qty, $total, $address, $pincode, $mobile, $paymentMethod);
								if (!mysqli_stmt_execute($insert)) { 
									$orderOk = false; 
									error_log("Single order insert failed: " . mysqli_stmt_error($insert));
								}
								mysqli_stmt_close($insert);
							} else { 
								$orderOk = false; 
								error_log("Single order prepare failed: " . mysqli_error($conn));
							}
						} else { $orderOk = false; }
					}
				} else { $orderOk = false; }
			}

			// if ($orderOk) {
			// 	mysqli_commit($conn);
			// 	//  remove redirect to orders.php
			// 	// header('Location: orders.php?success=1');
			// 	// exit;
			
			// 	// ✅ Instead, just set a flag
			// 	$successMessage = 'Your order has been placed successfully.';
			// } else {
			// 	mysqli_rollback($conn);
			// 	$error = 'Failed to place order. Please try again.';
			// }

			
			if ($orderOk) {
				mysqli_commit($conn);
				header('Location: orders.php?success=1');
				exit;
			} else {
				mysqli_rollback($conn);
				$error = 'Failed to place order. Please try again.';
			}
			
		} catch (Exception $e) {
			mysqli_rollback($conn);
			$error = 'An unexpected error occurred.';
		}

		mysqli_autocommit($conn, true);
	}
}

include './includes/header.php';

?>

<section class="products-page">
	<div class="container" style="max-width: 1000px; margin: 100px auto 40px;">
		<?php if ($error): ?>
			<div style="background: #f8d7da; color: #721c24; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
				<?= htmlspecialchars($error) ?>
			</div>
			<?php elseif ($successMessage): ?>
    <div style="background:rgba(253, 252, 250, 0.92); color:rgb(56, 131, 188); padding: 20px; border-radius: 8px; margin-bottom: 20px; text-align: center;">
        <h3 style="margin: 0 0 10px; color:rgb(25, 53, 23);">Your Order Confirmed!</h3>
        <p style="margin: 0; font-size: 16px;"><?= htmlspecialchars($successMessage) ?></p>
        <div style="margin-top: 20px;">
            <a href="products.php" style="background: orange; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-right: 10px;">Continue Shopping</a>
            <a href="orders.php" style="background:rgb(25, 124, 231); color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;">My Order</a>
        </div>
    </div>

		<?php else: ?>
			<div style="background: #fff; padding: 30px; border-radius: 12px; box-shadow: 0 6px 18px rgba(0,0,0,0.08);">
				<h2 class="section-title">Place Your Order</h2>

				<div style="display: flex; gap: 30px; flex-wrap: wrap;">
					<div style="flex: 1 1 380px;">
						<form method="post" style="display:block;" id="confirm-order-form">
							<input type="hidden" name="mode" value="<?= $isCart ? 'cart' : 'single' ?>" />
							<?php if (!$isCart && $product): ?>
								<input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>" />
								<input type="hidden" name="quantity" id="form-quantity" value="<?= (int)$quantity ?>" />
							<?php endif; ?>
							<?php if ($isCart): ?>
								<input type="hidden" name="quantities_json" id="quantities_json" value="" />
							<?php endif; ?>

							<div style="margin-bottom: 15px;">
								<label>Delivery Address</label>
								<textarea name="address" required rows="4" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;"></textarea>
							</div>
							<div style="display:flex; gap:15px; margin-bottom: 15px;">
								<div style="flex:1;">
									<label>Pincode</label>
									<input type="text" name="pincode" required pattern="\d{5,6}" title="Enter 6 digit pincode" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;" />
								</div>
								<div style="flex:1;">
									<label>Mobile</label>
									<input type="text" name="mobile" required pattern="\d{10}" title="Enter 10 digit mobile number" style="width:100%; padding:10px; border:1px solid #ddd; border-radius:6px;" />
								</div>
							</div>

							<div style="margin-bottom: 20px;">
								<label style="font-size: 1.2rem; font-weight: bold;">Payment Method</label>
								<div style="margin-top:8px;">
									<label style="display:inline-flex; align-items:center; gap:8px;">
										<input type="radio" name="payment" checked disabled /> Cash on Delivery (COD)
									</label>
								</div>
							</div>
							<div class="btn1" >
							<button type="submit" name="place_order" class="checkout-btn" style="background:orange; margin: 9px; padding:9px 15px; color: white; border: none; border-radius: 6px; font-size: 1.2rem; text-decoration: none; display: inline">Place Order</button>
							<a href="cart.php" class="checkout-btn" style="background: rgb(237, 69, 69); margin: 9px; padding:5px 15px; text-align: center; color: white; border-radius: 6px; font-size: 1.2rem; text-decoration: none; display: inlline;">
								Cancel
							</a>
							</div>
						</form>
					</div>


			<!-- order summary -->

					<div class="order-summary" style="flex: 1 1 380px;">
						<div style="background:#f8f9fa; padding:20px; border-radius:8px; ">
							<h4>Order Summary</h4>
							<?php if ($isCart): ?>
								<div class="order-items" style="display:grid; gap:12px;">
									<?php foreach ($cartItems as $it): $pid = (int)$it['id']; $price = (float)$it['price']; ?>
									<div class="order-item" style="display:flex; gap:12px; align-items:center; border:1px solid #e0e0e0; border-radius:8px; padding:10px;">
										<img src="<?= htmlspecialchars($it['image']) ?>" alt="" style="width:60px; height:auto; border-radius:6px;" />
										<div class="item-details" style="flex:1;">
											<div class="item-name">
												<?= htmlspecialchars($it['name']) ?>
											</div>
											<div class="item-price" style="color:#666;">Price: ₹<?= number_format($price, 2) ?></div>
										</div>
										<div class="qty-controls" style="display:flex; align-items:center; gap:8px;">
											<button type="button" class="qty-dec" data-pid="<?= $pid ?>" style="background:#dc3545; color:#fff; border:none; border-radius:50%; width:28px; height:28px;">-</button>
											<input type="number" class="qty-input" data-pid="<?= $pid ?>" data-price="<?= $price ?>" value="<?= (int)$it['qty'] ?>" min="1" max="10" style="width:60px; text-align:center; border:1px solid #ddd; border-radius:4px; padding:4px;" />
											<button type="button" class="qty-inc" data-pid="<?= $pid ?>" style="background:#28a745; color:#fff; border:none; border-radius:50%; width:28px; height:28px;">+</button>
										</div>
										<div style="width:120px; text-align:right; font-weight:600;">₹<span class="item-subtotal" data-pid="<?= $pid ?>"><?= number_format($price * (int)$it['qty'], 2) ?></span></div>
									</div>
									<?php endforeach; ?>
								</div>
								<hr style="margin:12px 0;" />
								<div class="item-subtotal" style="display:flex; justify-content:space-between; font-weight:bold;">
									<span>Grand Total:</span>
									<span>₹<span id="grand-total"></span></span>
								</div>
							<?php else: ?>
								<?php $singlePrice = $product ? (float)$product['price'] : 0; ?>
								<div style="display:flex; gap:12px; align-items:center;">
									<img src="<?= htmlspecialchars($product['image'] ?? '') ?>" alt="" style="width:90px; height:auto; border-radius:6px;" />
									<div style="flex:1;">
										<div><?= htmlspecialchars($product['name'] ?? '') ?></div>
										<div style="display:flex; align-items:center; gap:8px; margin-top:6px;">
											<button type="button" id="single-dec" style="background:#dc3545; color:#fff; border:none; border-radius:50%; width:28px; height:28px;">-</button>
											<input type="number" id="single-qty" value="<?= (int)$quantity ?>" min="1" max="10" style="width:60px; text-align:center; border:1px solid #ddd; border-radius:4px; padding:4px;" />
											<button type="button" id="single-inc" style="background:#28a745; color:#fff; border:none; border-radius:50%; width:28px; height:28px;">+</button>
										</div>
										<div style="margin-top:6px;">Price: ₹<?= number_format($singlePrice, 2) ?></div>
									</div>
								</div>
								<p style="margin-top:10px; font-weight:bold;">Total: ₹<span id="single-total"></span></p>
							<?php endif; ?>
						</div>
					</div>
				</div>
			</div>
		<?php endif; ?>
	</div>
</section>



<?php include './includes/footer.php'; ?>

<script>
(function() {
	const form = document.getElementById('confirm-order-form');
	if (!form) return;
	const isCart = '<?= $isCart ? '1' : '0' ?>' === '1';

	function clampToRange(v) {
		v = parseInt(v || '1');
		if (v < 1) v = 1;
		if (v > 10) v = 10;
		return v;
	}

	function formatINR(n) { return Number(n).toFixed(2); }

	if (isCart) {
		const qtyInputs = Array.from(document.querySelectorAll('.qty-input'));
		const subtotals = {};
		const prices = {};
		qtyInputs.forEach(inp => {
			const pid = inp.getAttribute('data-pid');
			prices[pid] = parseFloat(inp.getAttribute('data-price')) || 0;
			subtotals[pid] = document.querySelector('.item-subtotal[data-pid="' + pid + '"]');
			const dec = document.querySelector('.qty-dec[data-pid="' + pid + '"]');
			const inc = document.querySelector('.qty-inc[data-pid="' + pid + '"]');
			function update() {
				inp.value = clampToRange(inp.value);
				const qty = parseInt(inp.value) || 1;
				const subtotal = prices[pid] * qty;
				if (subtotals[pid]) subtotals[pid].textContent = formatINR(subtotal);
				updateGrand();
			}
			if (dec) dec.addEventListener('click', function(){ inp.value = clampToRange((parseInt(inp.value)||1) - 1); update(); });
			if (inc) inc.addEventListener('click', function(){ inp.value = clampToRange((parseInt(inp.value)||1) + 1); update(); });
			inp.addEventListener('change', update);
			inp.addEventListener('input', update);
		});
		function updateGrand() {
			let total = 0;
			qtyInputs.forEach(inp => {
				const pid = inp.getAttribute('data-pid');
				const qty = parseInt(inp.value) || 1;
				total += qty * (prices[pid] || 0);
			});
			const gt = document.getElementById('grand-total');
			if (gt) gt.textContent = formatINR(total);
		}
		updateGrand();

		form.addEventListener('submit', function(){
			const map = {};
			qtyInputs.forEach(inp => { map[inp.getAttribute('data-pid')] = clampToRange(inp.value); });
			document.getElementById('quantities_json').value = JSON.stringify(map);
		});
	} else {
		const qtyInput = document.getElementById('single-qty');
		const totalSpan = document.getElementById('single-total');
		const hiddenQty = document.getElementById('form-quantity');
		const unitPrice = <?= isset($product['price']) ? (float)$product['price'] : 0 ?>;
		function recalc() {
			qtyInput.value = clampToRange(qtyInput.value);
			hiddenQty.value = qtyInput.value;
			const total = unitPrice * (parseInt(qtyInput.value)||1);
			totalSpan.textContent = formatINR(total);
		}
		document.getElementById('single-dec').addEventListener('click', function(){ qtyInput.value = clampToRange((parseInt(qtyInput.value)||1) - 1); recalc(); });
		document.getElementById('single-inc').addEventListener('click', function(){ qtyInput.value = clampToRange((parseInt(qtyInput.value)||1) + 1); recalc(); });
		qtyInput.addEventListener('change', recalc);
		qtyInput.addEventListener('input', recalc);
		recalc();
	}
})();
</script>


<style>
	.section{
		/* text-align: center; */
		/* font-size: 1.4rem; */
		bor
		font-weight: 600;
		margin-bottom: 50px;
		color: #2c3e50;
		/* text-shadow: 0 7px 10px rgba(73, 38, 38, 0.5); */
	}
	h4 {
		text-align: center;
		font-size: 1.4rem;
		font-weight: bold;
		margin-bottom: 50px;
		color: #2c3e50;
		text-shadow: 0 7px 10px rgba(73, 38, 38, 0.5);
	}

.btn1{
	display:flex; 
	justify-content: center; 
	align-item: center; 

}
.checkout-btn{
	transition: all 0.3s ease;

}
.checkout-btn:hover {
  opacity: 0.85;
  transform: translateY(-1px);
}

	/* ===== Order Summary UI Design ===== */
.order-summary {
  background: #ffffff;
  padding: 25px;
  border-radius: 16px;
  box-shadow: 0 8px 20px rgba(0, 0, 0, 0.08);
}

.order-summary h4 {
  text-align: center;
  font-size: 1.5rem;
  font-weight: 700;
  margin-bottom: 20px;
  color: #1f2937;
  text-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
}

/* Product items container */
.order-items {
  display: flex;
  flex-direction: column;
  gap: 15px;
}

/* Each item card */
.order-item {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #f9fafb;
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.order-item:hover {
  transform: scale(1.01);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
}

.order-item img {
  width: 65px;
  height: 65px;
  border-radius: 10px;
  object-fit: cover;
}

.order-item .item-details {
  flex: 1;
}

.order-item .item-name {
  font-size: 1rem;
  font-weight: 600;
  color: #374151;
}

.order-item .item-price {
  font-size: 0.9rem;
  color: #6b7280;
  margin-top: 4px;
}

/* Quantity controls */
.order-item .qty-controls {
  display: flex;
  align-items: center;
  gap: 8px;
}

.order-item .qty-btn {
  background: #2563eb;
  border: none;
  border-radius: 50%;
  color: #fff;
  width: 28px;
  height: 28px;
  font-weight: 700;
  cursor: pointer;
  transition: background 0.3s ease;
}

.order-item .qty-btn:hover {
  background: #1d4ed8;
}

.order-item .qty-input {
  width: 50px;
  text-align: center;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  padding: 5px;
  font-size: 0.9rem;
}

/* Subtotal per item */
.order-item .item-subtotal {
  min-width: 100px;
  text-align: right;
  font-weight: 600;
  color: #111827;
}

/* Grand total row */
.order-total {
  margin-top: 18px;
  padding-top: 12px;
  border-top: 2px solid #e5e7eb;
  display: flex;
  justify-content: space-between;
  font-size: 1.1rem;
  font-weight: 700;
  color: #10b981;
}


	</style>