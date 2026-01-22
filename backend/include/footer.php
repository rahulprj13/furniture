<style> 


.container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .quick-actions {
            max-width: 1200px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 30px;
        }
        
        .action-btn {
            background: white;
            border: 2px solid #e9ecef;
            padding: 20px;
            border-radius: 12px;
            text-decoration: none;
            color: #333;
            text-align: center;
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .action-btn:hover {
            border-color: #667eea;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        
        .action-btn i {
            font-size: 32px;
            color: #667eea;
            margin-bottom: 10px;
        }
        
        .action-btn h4 {
            font-size: 16px;
            margin-bottom: 5px;
        }
        
        .action-btn p {
            color: #666;
            font-size: 14px;
        }

</style>




    <div class="container">
        <div class="quick-actions">
            <a href="orders.php" class="action-btn">
                <i class="fas fa-shopping-cart"></i>
                <h4>Manage Orders</h4>
                <p>View and update order status</p>
            </a>
            
            <a href="products.php" class="action-btn">
                <i class="fas fa-box"></i>
                <h4>Manage Products</h4>
                <p>Add, edit, or remove products</p>
            </a>
            
            <a href="users.php" class="action-btn">
                <i class="fas fa-users"></i>
                <h4>Manage Users</h4>
                <p>View and manage user accounts</p>
            </a>
            
            <a href="feedback.php" class="action-btn">
                <i class="fas fa-chart-bar"></i>
                <h4>Reports</h4>
                <p>Generate sales and analytics reports</p>
            </a>
        </div>
    </div>
</body>
</html>

