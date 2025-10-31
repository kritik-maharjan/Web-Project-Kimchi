
<?php
include 'dbCon.php';

if (isset($_SESSION['user_id'])) {
    $user_id = $_SESSION['user_id'];
} else {
    $user_id = '';
}

$page_sql = "SELECT name, image FROM pages LIMIT 1";
$page_result = $conn->query($page_sql);
$page_data = $page_result->fetch_assoc();
?>

<footer>
<link rel="stylesheet" href="style.css"/>
<style>
.header-wrapper, .footer-wrapper {
            max-width: 1300px;
            margin: 0 auto;
            padding: 0 30px;
        }
        .footer__container {
  display: flex;
  flex-wrap: wrap;
  justify-content: space-between;
  gap: 30px;
  padding: 40px 0;
}

.footer__col {
  flex: 1 1 250px;
  min-width: 200px;
}

.footer__logo {
  font-size: 20px;
  font-weight: bold;
  margin-bottom: 15px;
}

.footer__socials {
  list-style: none;
  display: flex;
  gap: 10px;
  padding: 0;
  margin: 10px 0;
}

.footer__socials li a {
  font-size: 1.5rem;
  color: #000; /* adjust to match your theme */
}

.footer__links {
  list-style: none;
  padding: 0;
  margin: 10px 0;
}

.footer__links li {
  margin-bottom: 8px;
}

.footer__links a {
  text-decoration: none;
  color: #333;
}

.footer__bar {
  text-align: center;
  padding: 20px;
  font-size: 0.9rem;
  background: #f0f0f0;
  margin-top: 20px;
}

.small-title {
  font-weight: bold;
  margin-top: 20px;
}

    </style>
  
     
      <div class="footer__bar">
        Copyright © 2025   <span><?php echo $page_data['name']; ?></span>. All rights reserved.
      </div>
    </footer>