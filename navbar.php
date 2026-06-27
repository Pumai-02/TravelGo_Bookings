<?php
// Load user profile image for navbar
if (isset($_SESSION['user_id'])) {
    $nav_user = $conn->query("SELECT profile_image FROM users WHERE id=" . $_SESSION['user_id'])->fetch_assoc();
    $nav_pic = !empty($nav_user['profile_image']) 
                ? "uploads/" . $nav_user['profile_image'] 
                : "assets/default_user.png";
} else {
    $nav_pic = "assets/default_user.png";
}
?>
