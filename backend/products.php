<?php
// Admin Products Management
session_start();

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

// Include database connection
include '../config/database.php';

$success = "";
$error = "";
// ✅ Reusable sanitize function
function sanitize_input(string $value): string {
    $value = trim($value);                     // remove extra spaces
    $value = strip_tags($value);               // remove HTML tags <...>
    $value = preg_replace("/[<>]/", "", $value);
    $value = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); // escape special chars
    return $value;
}


// Handle product operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // if (isset($_POST['add_product'])) {
    //     $name = trim($_POST['name']);
    //     $description = trim($_POST['description']);
    //     $price = (float)$_POST['price'];
    //     $image = $_FILES['image']['name'];
    //     $category = trim($_POST['category']);
        
    //     $stmt = mysqli_prepare($conn, "INSERT INTO products (name, description, price, image, category) VALUES (?, ?, ?, ?, ?)");
    //     mysqli_stmt_bind_param($stmt, "ssdss", $name, $description, $price, $image, $category);
        
    //     mysqli_stmt_execute($stmt);
    //     mysqli_stmt_close($stmt);
        
    //     header('Location: products.php?added=1');
    //     exit;
    // }

    if (isset($_POST['add_product'])) {
        $id = (int)$_POST['product_id'];
        $name = sanitize_input($_POST['name']);
        $description = sanitize_input($_POST['description']);
        $price = (float)$_POST['price'];
        $category = trim($_POST['category']);
    
        $image_path = ''; // path to save in DB


        if (!preg_match("/^[A-Za-z0-9()\- ]+$/", $name)) {
    $error = "Product name can only contain letters, numbers, spaces, parentheses (), and hyphens (-).";
}

        // Check if new image is uploaded

        if(!$error){
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageTmp = $_FILES['image']['tmp_name'];
                $originalName = basename($_FILES['image']['name']);
                $extension = pathinfo($originalName, PATHINFO_EXTENSION);
                $imageName = uniqid('img_') . '.' . $extension;
                // Save into assets directory (project-root/assets/images)
                $uploadPath = '../assets/images/' . $imageName;

                move_uploaded_file($imageTmp, $uploadPath);
                // Store path relative to project root for consistent usage across site
                $image_path = 'assets/images/' . $imageName;

            } 
            
            else {
                // No new image uploaded; fetch existing one
                $stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $existingImage);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);
        
                $image_path = $existingImage;
            }
        
            $stmt = mysqli_prepare($conn, "INSERT INTO products (name, description, price, image, category) VALUES (?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssdss", $name, $description, $price, $image_path, $category);
        
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        
            header('Location: products.php?added=1');
            exit;
        }
    }
    
   
    // update product
    if (isset($_POST['edit_product'])) {
        $id = (int)$_POST['product_id'];
        $name = sanitize_input($_POST['name']);
        $description = sanitize_input($_POST['description']);
        $price = (float)$_POST['price'];
        $category = trim($_POST['category']);
    
        $image_path = ''; // path to save in DB


        if (!preg_match("/^[A-Za-z0-9()\- ]+$/", $name)) {
    $error = "Product name can only contain letters, numbers, spaces, parentheses (), and hyphens (-).";
}

        // Check if new image is uploaded
        if(!$error){
            if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                $imageTmp = $_FILES['image']['tmp_name'];
                $originalName = basename($_FILES['image']['name']);
                $extension = pathinfo($originalName, PATHINFO_EXTENSION);
                $imageName = uniqid('img_') . '.' . $extension;
                // Save into assets directory (project-root/assets/images)
                $uploadPath = '../assets/images/' . $imageName;

                move_uploaded_file($imageTmp, $uploadPath);
                // Store path relative to project root for consistent usage across site
                $image_path = 'assets/images/' . $imageName;
            }
            
            
            
            else {
                // No new image uploaded; fetch existing one
                $stmt = mysqli_prepare($conn, "SELECT image FROM products WHERE product_id = ?");
                mysqli_stmt_bind_param($stmt, "i", $id);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_bind_result($stmt, $existingImage);
                mysqli_stmt_fetch($stmt);
                mysqli_stmt_close($stmt);
        
                $image_path = $existingImage;
            }
        
            $stmt = mysqli_prepare($conn, "UPDATE products SET name = ?, description = ?, price = ?, image = ?, category = ? WHERE product_id = ?");
            mysqli_stmt_bind_param($stmt, "ssdssi", $name, $description, $price, $image_path, $category, $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        
            header('Location: products.php?updated=1');
            exit;
        }
    }

    // delete product
    if (isset($_POST['delete_product'])) {
        $id = (int)$_POST['product_id'];
        
        $stmt = mysqli_prepare($conn, "DELETE FROM products WHERE product_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        
        header('Location: products.php?deleted=1');
        exit;
    }
}

// Get products with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get total count
$count_result = mysqli_query($conn, "SELECT COUNT(*) as total FROM products");
$total_products = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_products / $limit);

// Get products
$products_query = "SELECT * FROM products ORDER BY product_id DESC LIMIT $limit OFFSET $offset";
$products_result = mysqli_query($conn, $products_query);
$products = [];
while ($row = mysqli_fetch_assoc($products_result)) {
    $products[] = $row;
}
?>

<?php include './include/header.php'; ?>



    
    <div class="container">
        <div class="page-header">
            <div>
                <h2><i class="fas fa-box"></i> Products Management</h2>
                <p>Manage your product catalog</p>
            </div>
            <button class="add-product-btn" onclick="openModal('add')">
                <i class="fas fa-plus"></i> Add New Product
            </button>
        </div>
        

        <!-- message of product update, delete and add -->

        <!-- <?php if (isset($_GET['added']) && $_GET['added'] == '1'): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> Product added successfully!
                <button class="close-btn" onclick="closeModal()">&times;</button>

            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> Product updated successfully!
            </div>
        <?php endif; ?>
        
        <?php if (isset($_GET['deleted']) && $_GET['deleted'] == '1'): ?>
            <div class="success-message">
                <i class="fas fa-check-circle"></i> Product deleted successfully!
                
            </div>
        <?php endif; ?> -->

        <?php if (!empty($error)): ?>
            <div style="background:#f8d7da;color:#721c24;padding:10px;border-radius:5px;margin-bottom:20px;text-align:center;">
              <?php echo htmlspecialchars($error); ?>
            </div>
            <script>
              alert("<?= htmlspecialchars($error) ?>");
            </script>

        <?php elseif (isset($_GET['added']) && $_GET['added'] == '1'): ?>
            <script>
                alert("product added successfully!");
            </script>
        
        <?php elseif (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
            <script>
                alert("product updated successfully!");
            </script>
        
        <?php elseif (isset($_GET['deleted']) && $_GET['deleted'] == '1'): ?>
            <script>
                alert("product deleted successfully!");
            </script>
        <?php endif; ?>


        <!-- Products Grid -->
        
        <div class="products-grid">
            <?php if (empty($products)): ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #666;">
                    <i class="fas fa-box" style="font-size: 48px; margin-bottom: 15px; display: block;"></i>
                    No products found. Add your first product!
                </div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card">
                        <img src="../<?= htmlspecialchars($product['image']) ?>" 
                             alt="<?= htmlspecialchars($product['name']) ?>" 
                             class="product-image">
                        <div class="product-info">
                            <h3 class="product-name"><?= htmlspecialchars($product['name']) ?></h3>
                            <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                            <div class="product-price">₹<?= number_format($product['price'], 2) ?></div>
                            <div class="product-category"><?= htmlspecialchars($product['category']) ?></div>
                            <div class="product-actions">
                                <button class="edit-btn" onclick="editProduct(<?= htmlspecialchars(json_encode($product)) ?>)">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <button class="delete-btn" onclick="deleteProduct(<?= $product['product_id'] ?>, '<?= htmlspecialchars($product['name']) ?>')">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if ($total_pages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                    <a href="?page=<?= $page - 1 ?>"><i class="fas fa-chevron-left"></i> Previous</a>
                <?php endif; ?>
                
                <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                    <?php if ($i == $page): ?>
                        <span class="current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="?page=<?= $i ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
                
                <?php if ($page < $total_pages): ?>
                    <a href="?page=<?= $page + 1 ?>">Next <i class="fas fa-chevron-right"></i></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
    
    <!-- Add/Edit Product Modal -->
    <div id="productModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modalTitle">Add New Product</h3>
                <button class="close-btn" onclick="closeModal()">&times;</button>
            </div>
            
            <form id="productForm" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="product_id" id="productId">
                
                <div class="form-group">
                    <label for="name">Product Name</label>
                    <input type="text" id="name" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" required></textarea>
                </div>
                
                <div class="form-group">
                    <label for="price">Price (₹)</label>
                    <input type="number" id="price" name="price" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="image">Image</label>
                    <input type="file" id="image" name="image" required >
                </div>
                
                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" required>
                        <option value="">Select Category</option>
                        <option value="Sofas">Sofas</option>
                        <option value="Chairs">Chairs</option>
                        <option value="Tables">Tables</option>
                        <option value="Beds">Beds</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" name="add_product" class="btn btn-primary" id="submitBtn">Add Product</button>

                </div>
            </form>
        </div>
    </div>

    
    
    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Confirm Delete</h3>
                <button class="close-btn" onclick="closeDeleteModal()">&times;</button>
            </div>
            
            <p style="margin-bottom: 20px;">Are you sure you want to delete this product?</p>
            
            <form id="deleteForm" method="POST">
                <input type="hidden" name="product_id" id="deleteProductId">
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">Cancel</button>
                    <button type="submit" name="delete_product" class="btn btn-primary" style="background: #dc3545;">Delete Product</button>
                </div>
            </form>
        </div>
    </div>
    

    <script>
        function openModal(type) {
            document.getElementById('productModal').style.display = 'block';
            if (type === 'add') {
                document.getElementById('modalTitle').textContent = 'Add New Product';
                document.getElementById('submitBtn').textContent = 'Add Product';
                document.getElementById('submitBtn').name = 'add_product';
                document.getElementById('productForm').reset();
                document.getElementById('productId').value = '';
            }
        }
        
        function closeModal() {
            document.getElementById('productModal').style.display = 'none';
        }
        
       
        function editProduct(product) {
            document.getElementById('productModal').style.display = 'block';
            document.getElementById('modalTitle').textContent = 'Edit Product';
            document.getElementById('submitBtn').textContent = 'Update Product';
            document.getElementById('submitBtn').name = 'edit_product';

            document.getElementById('productForm').reset();

            document.getElementById('productId').value = product.product_id;
            document.getElementById('name').value = product.name;
            document.getElementById('description').value = product.description;
            document.getElementById('price').value = product.price;
            // document.getElementById('image').value = product.image;
            document.getElementById('category').value = product.category;

            // Optional: mark image input not required
            document.getElementById('image').required = false;
        }


        
        function deleteProduct(id, name) {
            document.getElementById('deleteModal').style.display = 'block';
            document.getElementById('deleteProductId').value = id;
        }
        
        function closeDeleteModal() {
            document.getElementById('deleteModal').style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.onclick = function(event) {
            const productModal = document.getElementById('productModal');
            const deleteModal = document.getElementById('deleteModal');
            
            if (event.target === productModal) {
                closeModal();
            }
            if (event.target === deleteModal) {
                closeDeleteModal();
            }
        }
    </script>

<?php include './include/footer.php'; ?>
<style>
        
        
       /* ====== GLOBAL ====== */

.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 20px;
}

/* ====== PAGE HEADER ====== */
.page-header {
  background: #fff;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  margin-bottom: 20px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  flex-wrap: wrap;
  gap: 15px;
}

.page-header h2 {
  color: #333;
  margin: 0;
}

.page-header p {
  color: #666;
  margin: 0;
}

.add-product-btn {
  background: #28a745;
  color: #fff;
  border: none;
  padding: 12px 20px;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: background-color 0.3s ease;
}

.add-product-btn:hover {
  background: #218838;
}

/* ====== PRODUCTS GRID ====== */
.products-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 20px;
  margin-bottom: 30px;
}

.product-card {
  background: #fff;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  overflow: hidden;
  transition: transform 0.3s ease;
}

.product-card:hover {
  transform: translateY(-5px);
}

.product-image {
  width: 100%;
  height: 200px;
  object-fit: cover;
}

.product-info {
  padding: 16px;
}

.product-name {
  font-size: 18px;
  font-weight: 600;
  color: #333;
  margin-bottom: 6px;
}

.product-description {
  color: #666;
  font-size: 14px;
  margin-bottom: 10px;
  line-height: 1.4;
}

.product-price {
  font-size: 18px;
  font-weight: 700;
  color: #28a745;
  margin-bottom: 8px;
}

.product-category {
  background: #e3f2fd;
  color: #1976d2;
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 12px;
  font-weight: 500;
  display: inline-block;
  margin-bottom: 12px;
}

.product-actions {
  display: flex;
  gap: 10px;
}

.edit-btn,
.delete-btn {
  flex: 1;
  padding: 8px 12px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 600;
  transition: background-color 0.3s ease;
}

.edit-btn {
  background: #007bff;
  color: #fff;
}

.edit-btn:hover {
  background: #0056b3;
}

.delete-btn {
  background: #dc3545;
  color: #fff;
}

.delete-btn:hover {
  background: #c82333;
}

/* ====== MODALS ====== */
.modal {
  display: none;
  position: fixed;
  z-index: 1000;
  left: 0;
  top: 0;
  width: 100%;
  height: auto;
  background: rgba(0, 0, 0, 0.5);
  overflow-y: auto;
}

.modal-content {
  background: #fff;
  margin: 5% auto;
  padding: 25px;
  border-radius: 12px;
  width: 90%;
  max-width: 500px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}

.close-btn {
  background: none;
  border: none;
  font-size: 24px;
  cursor: pointer;
  color: #666;
}

/* ====== FORM STYLES ====== */
.form-group {
  margin-bottom: 20px;
}

.form-group label {
  display: block;
  margin-bottom: 8px;
  color: #555;
  font-weight: 500;
}

.form-group input,
.form-group textarea,
.form-group select {
  width: 100%;
  padding: 12px;
  border: 2px solid #e1e5e9;
  border-radius: 8px;
  font-size: 14px;
  transition: border-color 0.3s ease;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
  outline: none;
  border-color: #667eea;
}

.form-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
}

.btn {
  padding: 12px 20px;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: background-color 0.3s ease;
}

.btn-primary {
  background: #007bff;
  color: #fff;
}

.btn-primary:hover {
  background: #0056b3;
}

.btn-secondary {
  background: #6c757d;
  color: #fff;
}

.btn-secondary:hover {
  background: #545b62;
}

/* ====== PAGINATION ====== */
.pagination {
  display: flex;
  justify-content: center;
  flex-wrap: wrap;
  gap: 10px;
  margin-top: 20px;
}

.pagination a,
.pagination span {
  padding: 8px 12px;
  border: 1px solid #ddd;
  border-radius: 6px;
  text-decoration: none;
  color: #333;
  transition: all 0.3s ease;
}

.pagination a:hover {
  background: #007bff;
  color: #fff;
  border-color: #007bff;
}

.pagination .current {
  background: #007bff;
  color: #fff;
  border-color: #007bff;
}

/* ====== RESPONSIVE DESIGN ====== */

/* Tablets */
@media (max-width: 992px) {
  .page-header {
    flex-direction: column;
    align-items: flex-start;
  }

  .add-product-btn {
    width: 100%;
  }

  .product-card {
    margin: 0 auto;
  }

  .modal-content {
    width: 95%;
    margin-top: 10%;
  }
}

/* Mobile */
@media (max-width: 600px) {
  .products-grid {
    grid-template-columns: 1fr;
  }

  .product-image {
    height: 180px;
  }

  .page-header {
    text-align: center;
  }

  .page-header h2 {
    font-size: 20px;
  }

  .add-product-btn {
    width: 100%;
    padding: 14px;
    font-size: 15px;
  }

  .product-info {
    padding: 14px;
  }

  .product-name {
    font-size: 16px;
  }

  .product-price {
    font-size: 16px;
  }

  .form-actions {
    flex-direction: column;
  }

  .btn {
    width: 100%;
  }
}

    </style>