<?php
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



      // Fetch feedback from database
      
?>

<?php include './includes/header.php'; ?>

<!-- Hero Section -->
<section class="hero">
  <div class="container">
    <div class="hero-content">
      <h2>Discover Stylish Furniture for Every Space</h2>
      <p>Modern, Comfortable & Affordable Collections</p>
      <a href="products.php" class="btn1">Shop Now</a>
    </div>
  </div>
</section>


<!-- Services Section -->
<section class="services">
  <div class="container">
    <h2 class="section-title">🛠 Our Services 🛠</h2>
    <div class="services-grid">

      <!-- Service 1 -->
      <div class="service-card">
      <i class="fa-solid fa-truck-fast"></i><h3>Free & Fast Delivery</h3>
        <p>We offer free and fast delivery for all furniture orders across India.</p>
      </div>

      <!-- Service 2 -->
      <div class="service-card">
      <i class="fa-solid fa-wrench"></i><h3>Easy Assembly</h3>
        <p>Our furniture is designed for hassle-free installation with simple instructions.</p>
      </div>

      <!-- Service 3 -->
      <div class="service-card">
      <i class="fa-solid fa-triangle-exclamation"></i><h3>Warranty Support</h3>
        <p>Enjoy peace of mind with up to 5 years of warranty on selected products.</p>
      </div>

      <!-- Service 4 -->
      <div class="service-card">
      <i class="fa-solid fa-headset"></i><h3>24/7 Support</h3>
        <p>Our customer support team is available round-the-clock to assist you.</p>
      </div>

    </div>
  </div>
</section>


<!-- Featured Products Section -->
<section class="products">
  <div class="container">
    <h2 class="section-title">✨ Featured Furniture ✨</h2>
    <div class="product-grid">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $product): ?>
                <div class="product-card fade-in">
                    <img src="<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    <div class="card-body">
                        <h3><?php echo htmlspecialchars($product['name']); ?></h3>
                        <p><?php echo htmlspecialchars($product['description']); ?></p>
                        <p style="color: #667eea; font-weight: 500;"><?php echo htmlspecialchars($product['category']); ?></p>
                        <!-- <p class="price">&#8377;<?php echo number_format($product['price'], 0); ?></p> -->
                        
                        <div style="display:flex; gap:8px; justify-content:center;">
                            <a href="product_detail.php?id=<?php echo (int)$product['product_id']; ?>" class="btn">View</a>
                        </div>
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






<!-- Furniture Details Section -->
<section class="details">
  <div class="container">
    <h2 class="section-title">Furniture Details</h2>
    <div class="details-grid">

      <!-- Detail Card 1 -->
      <div class="detail-card">
        <img src="https://images.unsplash.com/photo-1586023492125-27b2c045efd7?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Modern Sofa">
        <h3>Modern Sofa</h3>
        <p>
          This modern sofa combines comfort with a sleek design. Upholstered in premium fabric, it is perfect for your living room.
        </p>
        <ul>
          <li>✔ Premium Fabric</li>
          <li>✔ Available in 3 Colors</li>
          <li>✔ 2-Year Warranty</li>
        </ul>
      </div>

      <!-- Detail Card 2 -->
      <div class="detail-card">
        <img src="https://images.unsplash.com/photo-1506439773649-6e0eb8cfb237?ixlib=rb-4.0.3&auto=format&fit=crop&w=500&q=80" alt="Wooden Dining Table">
        <h3>Wooden Dining Table</h3>
        <p>
          A sturdy wooden dining table that fits up to 6 people. Ideal for family dinners and gatherings.
        </p>
        <ul>
          <li>✔ Solid Teak Wood</li>
          <li>✔ Water Resistant</li>
          <li>✔ 5-Year Durability</li>
        </ul>
      </div>

    </div>
  </div>
</section>


<!-- Customer Reviews Section -->
<section class="testimonials">
  <div class="container">
    <h2 class="section-title">⭐ Customer Reviews ⭐</h2>

    <!-- Swiper Container -->
    <div class="swiper mySwiper">
      <div class="swiper-wrapper">

        <?php
        // Fetch feedback from database
        if (isset($conn)) {
            $sql = "SELECT name, message FROM feedback ORDER BY created_at DESC LIMIT 10";
            $result = mysqli_query($conn, $sql);

            if ($result && mysqli_num_rows($result) > 0) {
                while ($row = mysqli_fetch_assoc($result)) {
                    $name   = htmlspecialchars($row['name']);
                    $review = htmlspecialchars($row['message']);
                    ?>
                    
                    <!-- Single Slide -->
                    <div class="swiper-slide">
                      <div class="testimonial-card">
                        <p class="review-text"><?php echo $review; ?></p>
                        <a href="#" class="toggle-btn">See more...</a>
                        <h4>- <?php echo $name; ?></h4>
                      </div>
                    </div>

                    <?php
                }
            } else {
                echo '<div class="swiper-slide"><div class="testimonial-card"><p>No customer reviews yet.</p></div></div>';
            }
        }
        ?>
        
      </div>

      <!-- Swiper Navigation -->
      <div class="swiper-button-next"></div>
      <div class="swiper-button-prev"></div>
      <div class="swiper-pagination"></div>
    </div>
  </div>
</section>  


<script>

document.addEventListener("DOMContentLoaded", function () {
  document.querySelectorAll(".testimonial-card").forEach(card => {
    const reviewText = card.querySelector(".review-text");
    const toggleBtn = card.querySelector(".toggle-btn");

    // Only show "See more" if text exceeds 3 lines
    const lineHeight = parseFloat(getComputedStyle(reviewText).lineHeight);
    const maxHeight = lineHeight * 3;
    if (reviewText.scrollHeight <= maxHeight) {
      toggleBtn.style.display = "none";
    }

    toggleBtn.addEventListener("click", function (e) {
      e.preventDefault();
      reviewText.classList.toggle("expanded");
      toggleBtn.textContent = reviewText.classList.contains("expanded") ? "See less..." : "See more...";
    });
  });
});


  var swiper = new Swiper(".mySwiper", {
    loop: true,
    autoplay: {
      delay: 5000,
      disableOnInteraction: false,
    },
    slidesPerView: 1,
    spaceBetween: 20,
    pagination: {
      el: ".swiper-pagination",
      clickable: true,
    },
    navigation: {
      nextEl: ".swiper-button-next",
      prevEl: ".swiper-button-prev",
    },
    breakpoints: {
      768: { slidesPerView: 2 }, // 2 slides on tablets
      1024: { slidesPerView: 3 } // 3 slides on desktop
    }
  });
</script>

<style>
  /* Index Page Internal CSS */
  .hero {
    height: 100vh;
    background: linear-gradient(135deg, rgba(52, 152, 219, 0.8) 0%, rgba(155, 89, 182, 0.8) 100%), 
                url('https://images.unsplash.com/photo-1586023492125-27b2c045efd7?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') center/cover;
    display: flex;
    align-items: center;
    justify-content: center;
    text-align: center;
    color: white;
    margin-top: 70px;
  }

  .hero-content h2 {
    font-size: 3.5rem;
    font-weight: bold;
    margin-bottom: 20px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
  }

  .hero-content p {
    font-size: 1.3rem;
    margin-bottom: 30px;
    opacity: 0.9;
  }

  .btn1 {
    display: inline-block;
    padding: 15px 30px;
    background: #e74c3c;
    color: white;
    text-decoration: none;
    border-radius: 25px;
    font-weight: 600;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
  }

  .btn1:hover {
    background: #c0392b;
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
  }

  .btn {
    display: inline-block;
    padding: 8px 35px;
    background:rgb(38, 145, 211);
    color: white;
    text-decoration: none;
    border-radius: 10px;
    font-weight: 600;
    font-size: 1.1rem;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
  }

  .btn:hover {
    background:rgb(13, 142, 222);
    transform: translateY(-3px);
    box-shadow: 0 5px 15px rgba(231, 76, 60, 0.4);
  }

  section {
    padding: 80px 0;
  }

  .section-title {
    text-align: center;
    font-size: 2.5rem;
    font-weight: bold;
    margin-bottom: 50px;
    color: #2c3e50;
    position: relative;
  }

  .section-title::after {
    content: '';
    position: absolute;
    bottom: -10px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 4px;
    background: #3498db;
    border-radius: 2px;
  }


  .services {
  background: #f9fafb;
  padding: 60px 20px;
}

.services-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
  gap: 30px;
  margin-top: 40px;
}
.service-card i{
  color:rgb(31, 142, 233);
  font-size: 2rem;
}
.service-card {
  background: #fff;
  border-radius: 12px;
  padding: 25px;
  text-align: center;
  box-shadow: 0 4px 15px rgba(0,0,0,0.08);
  transition: transform 0.3s ease, box-shadow 0.3s ease;
}

.service-card img {
  width: 70px;
  height: 70px;
  margin-bottom: 15px;
}

.service-card h3 {
  color: #333;
  font-size: 1.3rem;
  margin-bottom: 10px;
}

.service-card p {
  color: #666;
  font-size: 0.95rem;
  line-height: 1.5;
}

.service-card:hover {
  transform: translateY(-8px);
  box-shadow: 0 8px 20px rgba(0,0,0,0.12);
}

  .products {
    background: white;
  }

  .product-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 30px;
    margin-top: 50px;
  }

  .product-card {
    background: white;
    border-radius: 15px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
  }

  .product-card:hover {
    transform: translateY(-10px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
  }

  .product-card img {
    width: 100%;
    height: 250px;
    object-fit: cover;
  }

  .card-body {
    padding: 25px;
  }

  .product-card h3 {
    font-size: 1.3rem;
    font-weight: 600;
    margin-bottom: 10px;
    color: #2c3e50;
  }

  .price {
    font-size: 1.5rem;
    font-weight: bold;
    color: #e74c3c;
    margin-bottom: 20px;
  }

  .product-card button {
    width: 100%;
    padding: 12px;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 8px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  .product-card button:hover {
    background: #2980b9;
    transform: translateY(-2px);
  }

  .details {
    background: #f8f9fa;
  }

  .details-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
    gap: 40px;
    margin-top: 50px;
  }

  .detail-card {
    background: white;
    padding: 30px;
    border-radius: 15px;
    text-align: center;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
    transition: all 0.3s ease;
  }

  .detail-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
  }

  .detail-card img {
    width: 100%;
    height: 250px;
    object-fit: cover;
    border-radius: 10px;
    margin-bottom: 20px;
  }

  .detail-card h3 {
    font-size: 1.5rem;
    font-weight: 600;
    margin-bottom: 15px;
    color: #2c3e50;
  }

  .detail-card p {
    color: #666;
    margin-bottom: 20px;
    line-height: 1.6;
  }

  .detail-card ul {
    list-style: none;
    margin-bottom: 20px;
  }

  .detail-card ul li {
    padding: 5px 0;
    color: #2c3e50;
    font-weight: 500;
  }

  .detail-card .price {
    font-size: 1.8rem;
    font-weight: bold;
    color: #e74c3c;
    margin-bottom: 20px;
  }


  .testimonial-card {
  background: #fff;
  padding: 20px;
  border-radius: 12px;
  box-shadow: 0 4px 8px rgba(0,0,0,0.1);
  position: relative;
  text-align: center;
  min-height: 200px;
}

.review-text {
  display: -webkit-box;
  -webkit-line-clamp: 3;       /* show only 3 lines */
  -webkit-box-orient: vertical;
  overflow: hidden;
  text-overflow: ellipsis;
  transition: all 0.3s ease;
  margin-bottom: 10px;
}

.review-text.expanded {
  -webkit-line-clamp: unset;
  overflow: visible;
}

.toggle-btn {
  display: inline-block;
  color: #007bff;
  font-weight: 500;
  cursor: pointer;
  text-decoration: none;
  transition: color 0.3s ease;
}

.toggle-btn:hover {
  color: #0056b3;
}


  /* .contact {
    background: #f8f9fa;
  }

  .contact-form {
    max-width: 600px;
    margin: 0 auto;
    background: white;
    padding: 40px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
  }

  .contact-form input,
  .contact-form textarea {
    width: 100%;
    padding: 15px 20px;
    margin-bottom: 20px;
    border: 2px solid #ecf0f1;
    border-radius: 8px;
    font-size: 1rem;
    transition: all 0.3s ease;
  }

  .contact-form input:focus,
  .contact-form textarea:focus {
    outline: none;
    border-color: #3498db;
    box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.1);
  }

  .contact-form button {
    width: 100%;
    padding: 15px;
    background: #3498db;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 1.1rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.3s ease;
  }

  .contact-form button:hover {
    background: #2980b9;
    transform: translateY(-2px);
  } */

  @media (max-width: 768px) {
    .hero-content h2 {
      font-size: 2.5rem;
    }
    
    .hero-content p {
      font-size: 1.1rem;
    }
    
    .section-title {
      font-size: 2rem;
    }
    
    .product-grid {
      grid-template-columns: 1fr;
    }
    
    .details-grid {
      grid-template-columns: 1fr;
    }
    
    .testimonial-grid {
      grid-template-columns: 1fr;
    }
    
    .contact-form {
      padding: 30px 20px;
    }
  }

  @media (max-width: 480px) {
    .hero-content h2 {
      font-size: 2rem;
    }
    
    .section-title {
      font-size: 1.8rem;
    }
    
    .btn {
      padding: 12px 24px;
      font-size: 1rem;
    }
  }
</style>

<?php include './includes/footer.php'; ?>