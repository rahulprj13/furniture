<?php   
        include './includes/header.php';
  
?>
<style>
   /* ===== About Section Styles ===== */

.about {
  padding: 80px 20px;
  background: linear-gradient(135deg, #f8f9fa, #e9f5ff);
  font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
}

.about h2 {
  text-align: center;
  font-size: 2.5rem;
  margin: 50px;
  color: #222;
  font-weight: 700;
  position: relative;
}

.about h2::after {
  content: "";
  display: block;
  width: 80px;
  height: 4px;
  background: #007bff;
  margin: 10px auto 0;
  border-radius: 2px;
}

.about p {
  text-align: center;
  max-width: 800px;
  margin: 0 auto 20px;
  line-height: 1.8;
  color: #444;
  font-size: 1.05rem;
}

.about-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 25px;
  margin-top: 50px;
}

.about-box {
  background: #fff;
  border-radius: 12px;
  padding: 30px;
  box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
}

.about-box:hover {
  transform: translateY(-6px);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.12);
}

.about-box h3 {
  font-size: 1.4rem;
  margin-bottom: 15px;
  color: #007bff;
  font-weight: 600;
}

.about-box p,
.about-box ul {
  color: #555;
  font-size: 1rem;
  line-height: 1.6;
}

.about-box ul {
  list-style: none;
  padding: 0;
}

.about-box ul li {
  margin: 8px 0;
  display: flex;
  align-items: center;
  font-weight: 500;
}

.about-box ul li::before {
  content: "✔️";
  margin-right: 10px;
  color: #28a745;
  font-size: 1.1rem;
}

</style>




  <!-- About Section -->
  <section class="about">
    <div class="container">
      <h2 class="section-title">About FurnitureHub</h2>
      <p>At <strong>FurnitureHub</strong>, we believe your home should reflect your personal style — beautifully and affordably. Established in 2020, we’ve grown from a small local shop into a trusted online destination for modern, high-quality furniture.</p>

      <p>We are passionate about craftsmanship, comfort, and customer satisfaction. Our curated selection of sofas, chairs, tables, and storage solutions are made from sustainable materials and designed to last.</p>

      <p>With secure online ordering, fast shipping, and outstanding customer service, we're here to make your furniture shopping experience simple and enjoyable.</p>

      <div class="about-grid">
        <div class="about-box">
          <h3>Our Mission</h3>
          <p>To provide stylish, comfortable, and affordable furniture that turns houses into homes.</p>
        </div>
        <div class="about-box">
          <h3>Why Choose Us</h3>
          <ul>
            <li>✔️ Quality Materials</li>
            <li>✔️ Fast & Reliable Delivery</li>
            <li>✔️ Excellent Support</li>
            <li>✔️ 100% Satisfaction Guarantee</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

<?php
    include './includes/footer.php';
?>
