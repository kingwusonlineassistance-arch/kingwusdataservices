<?php
session_start();
require_once "config.php"; // PDO connection

if ($_SERVER['REQUEST_METHOD'] === "POST") {
    // Trim inputs
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);
    $referral = trim($_POST['referral_code']);
    $phone_local = trim($_POST['phone_local']);
    $phone_cc = trim($_POST['phone_cc']);
    $telegram_local = trim($_POST['telegram_local']);
    $telegram_cc = trim($_POST['telegram_cc']);

    // Validate required fields
    if (!$email || !$password || !$phone_local || !$phone_cc || !$telegram_local || !$telegram_cc) {
        echo "<script>alert('All required fields must be filled'); window.history.back();</script>";
        exit;
    }

    // Password hashing
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Generate user referral code
    $user_ref_code = strval(rand(100000, 999999));
    $referral_link = "http://localhost/invest/register.html?ref=" . $user_ref_code;

    // Check if email or phone exists
    $stmt = $conn->prepare("
        SELECT id FROM users
        WHERE email = :email
        OR (phone = :phone AND phone_country_code = :phone_cc)
    ");
    $stmt->execute([
        ':email' => $email,
        ':phone' => $phone_local,
        ':phone_cc' => $phone_cc
    ]);

    if ($stmt->rowCount() > 0) {
        echo "<script>alert('Email or phone already exists'); window.history.back();</script>";
        exit;
    }

    // Insert user
    $stmt = $conn->prepare("
        INSERT INTO users
        (email, phone, phone_country_code, telegram_phone, telegram_country_code, password, referral_code, referral_link)
        VALUES (:email, :phone, :phone_cc, :telegram, :telegram_cc, :password, :referral_code, :referral_link)
    ");
    $stmt->execute([
        ':email' => $email,
        ':phone' => $phone_local,
        ':phone_cc' => $phone_cc,
        ':telegram' => $telegram_local,
        ':telegram_cc' => $telegram_cc,
        ':password' => $password_hash,
        ':referral_code' => $user_ref_code,
        ':referral_link' => $referral_link
    ]);

    $user_id = $conn->lastInsertId();

    // Save referral if exists
    if (!empty($referral)) {
        $stmt = $conn->prepare("SELECT id FROM users WHERE referral_code = :ref LIMIT 1");
        $stmt->execute([':ref' => $referral]);
        $referrer = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($referrer) {
            $referrer_id = $referrer['id'];
            $stmt = $conn->prepare("
                INSERT INTO referrals
                (user_id, referred_user_id, referral_code)
                VALUES (:referrer_id, :user_id, :ref_code)
            ");
            $stmt->execute([
                ':referrer_id' => $referrer_id,
                ':user_id' => $user_id,
                ':ref_code' => $referral
            ]);
        }
    }

    // Redirect to login with success message
    echo "<script>alert('Registration successful!'); window.location.href='login.html';</script>";
}
?>