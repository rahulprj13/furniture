<!-- Footer -->
<footer>
  <div class="container">
    <div class="footer-container">
      
      <!-- About -->
      <div class="footer-col">
        <h4>FurnitureHub</h4>
        <p>Making your home stylish and comfortable with premium furniture. Quality you can trust, designs you'll love.</p>
      </div>

      <!-- Quick Links -->
      <div class="footer-col">
        <h4>Quick Links</h4>
        <ul>
          <li><a href="index.php">Home</a></li>
          <li><a href="products.php">Products</a></li>
          <li><a href="about.php">About Us</a></li>
          <li><a href="contact.php">Contact</a></li>
        </ul>
      </div>

      <!-- Support -->
      <div class="footer-col">
        <h4>Customer Support</h4>
        <ul>
          <li><a href="#">FAQ</a></li>
          <li><a href="#">Shipping & Returns</a></li>
          <li><a href="#">Privacy Policy</a></li>
          <li><a href="#">Terms & Conditions</a></li>
        </ul>
      </div>

      <!-- Social -->
      <div class="footer-col">
        <h4>Follow Us</h4>
        <div class="social-links">
          <a href="#"><i class="fa-brands fa-facebook-f"></i></a>
          <a href="#"><i class="fa-brands fa-twitter"></i></a>
          <a href="#"><i class="fa-brands fa-instagram"></i></a>
          <a href="#"><i class="fa-brands fa-linkedin-in"></i></a>
        </div>
      </div>

    </div>

    <div class="footer-bottom">
      <p>&copy; 2025 <span>FurnitureHub</span>. All rights reserved.</p>
    </div>
  </div>
</footer>

<style>
  /* Footer Internal CSS */
  footer {
    background: #2c3e50;
    color: white;
    padding: 40px 0;
    text-align: center;
    margin-top: 40px;
  }

  .footer-container {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 30px;
    margin-bottom: 30px;
  }

  .footer-col h4 {
    color: #3498db;
    margin-bottom: 15px;
    font-weight: 600;
  }

  .footer-col p {
    color: #bdc3c7;
    line-height: 1.6;
  }

  .footer-col ul {
    list-style: none;
  }

  .footer-col ul li {
    margin-bottom: 8px;
  }

  .footer-col ul li a {
    color: #bdc3c7;
    text-decoration: none;
    transition: color 0.3s ease;
  }

  .footer-col ul li a:hover {
    color: #3498db;
  }

  .social-links {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 15px;
  }

  .social-links a {
    display: inline-block;
    width: 40px;
    height: 40px;
    background: #34495e;
    color: white;
    text-align: center;
    line-height: 40px;
    border-radius: 50%;
    transition: all 0.3s ease;
  }

  .social-links a:hover {
    background: #3498db;
    transform: translateY(-3px);
  }

  .footer-bottom {
    border-top: 1px solid #34495e;
    padding-top: 20px;
    color: #bdc3c7;
  }

  .footer-bottom span {
    color: #3498db;
  }

  @media (max-width: 600px) {
    .footer-container {
      grid-template-columns: 1fr;
      text-align: center;
    }
    .social-links {
      margin-top: 10px;
    }
  }
</style>

<script src="./assets/js/script.js"></script>
</body>
</html>