<?php
// Use this file ONCE to generate a password hash, then DELETE it.
// Visit: http://localhost/your-project/hash.php
// Copy the output and insert it into your database.

$password = "admin123"; // Change this to your desired password
echo password_hash($password, PASSWORD_DEFAULT);
?>