<?php
require '../../config/Database.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = $_POST['email'];
    $code = $_POST['code'];
    $new_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    $db = (new Database())->connect();

    $stmt = $db->prepare("SELECT id FROM users WHERE email=?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$user) die("❌ Email not found");

    $stmt = $db->prepare("SELECT * FROM verification_codes WHERE user_id=? AND code=? AND expires_at > CURRENT_TIMESTAMP ORDER BY created_at DESC LIMIT 1");
    $stmt->execute([$user['id'], $code]);
    if ($stmt->rowCount() == 0) die("❌ Code invalid or expired");

    $stmt = $db->prepare("UPDATE users SET password=? WHERE id=?");
    $stmt->execute([$new_password, $user['id']]);

    $stmt = $db->prepare("DELETE FROM verification_codes WHERE user_id=?");
    $stmt->execute([$user['id']]);

    echo "✅ Password updated successfully!";
}
?>

<form method="POST">
    Email: <input type="email" name="email" required><br>
    Verification Code: <input type="text" name="code" required><br>
    New Password: <input type="password" name="password" required><br>
    <button type="submit">Reset Password</button>
</form>
