<?php
// fetch name and image from pages table
include 'dbCon.php';
$page_sql = "SELECT name, image FROM pages LIMIT 1";
$page_result = $conn->query($page_sql);
$page_data = $page_result->fetch_assoc();
mysqli_close($conn);
?>
<footer style="background-color: #f8f8f8; padding: 50px 0 20px; margin-top: 50px;">
    <div style="max-width: 1200px; margin: 0 auto; padding: 0 20px;">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 30px; margin-bottom: 40px;">
            <div>
                <h3 style="font-size: 18px; margin-bottom: 20px; color: #333;"><?php echo htmlspecialchars($page_data['name'] ?? 'Kimchikart'); ?></h3>
                <p style="color: #666; line-height: 1.6;">Authentic Korean food delivered to your doorstep. Experience the taste of Korea with our premium selection.</p>
            </div>
            
            <div>
                <h3 style="font-size: 18px; margin-bottom: 20px; color: #333;">Quick Links</h3>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <li style="margin-bottom: 10px;"><a href="index.php" style="color: #666; text-decoration: none; transition: color 0.3s;">Home</a></li>
                    <li style="margin-bottom: 10px;"><a href="menu.php" style="color: #666; text-decoration: none; transition: color 0.3s;">Menu</a></li>
                    <li style="margin-bottom: 10px;"><a href="contact.php" style="color: #666; text-decoration: none; transition: color 0.3s;">Contact</a></li>
                    <li style="margin-bottom: 10px;"><a href="index.php" style="color: #666; text-decoration: none; transition: color 0.3s;">About Us</a></li>
                </ul>
            </div>
            
            <div>
                <h3 style="font-size: 18px; margin-bottom: 20px; color: #333;">Contact Us</h3>
                <ul style="list-style: none; padding: 0; margin: 0;">
                    <li style="margin-bottom: 10px; color: #666;"><i class="ri-map-pin-line" style="margin-right: 10px;"></i> Nayabazar, Kathmandu, Nepal</li>
                    <li style="margin-bottom: 10px; color: #666;"><i class="ri-mail-line" style="margin-right: 10px;"></i> info@kimchikart.com</li>
                    <li style="margin-bottom: 10px; color: #666;"><i class="ri-phone-line" style="margin-right: 10px;"></i> 9876543210</li>
                </ul>
            </div>
            
           
        </div>
        
        <div style="border-top: 1px solid #e1e1e1; padding-top: 20px; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center;">
            <p style="color: #666; margin: 0;">&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($page_data['name'] ?? 'Kimchikart'); ?>. All rights reserved.</p>
            <div style="display: flex; gap: 15px;">
                <a href="#" style="color: #666; font-size: 20px;"><i class="ri-facebook-fill"></i></a>
                <a href="#" style="color: #666; font-size: 20px;"><i class="ri-instagram-line"></i></a>
                <a href="#" style="color: #666; font-size: 20px;"><i class="ri-twitter-fill"></i></a>
            </div>
        </div>
    </div>
</footer>