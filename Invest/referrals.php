<?php
session_start();
require_once "config.php"; // Include your database configuration

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

// Fetch user data
$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT name, referral_code FROM users WHERE id = :user_id");
$stmt->execute([':user_id' => $user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: login.html");
    exit();
}

// Fetch referrals data
$stmt = $conn->prepare("
    SELECT
        u.name,
        u.email,
        CONCAT(u.phone_country_code, u.phone) AS phone,
        r.status,
        r.created_at AS date,
        r.earnings
    FROM referrals r
    JOIN users u ON r.referred_user_id = u.id
    WHERE r.user_id = :user_id
    ORDER BY r.created_at DESC
");
$stmt->execute([':user_id' => $user_id]);
$referrals = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate statistics
$total_referrals = count($referrals);
$active_referrals = count(array_filter($referrals, fn($r) => $r['status'] === 'Active'));
$conversion_rate = $total_referrals > 0 ? round(($active_referrals / $total_referrals) * 100) : 0;
$total_earnings = array_sum(array_column($referrals, 'earnings'));

// Generate referral link
$referral_link = "https://yourdomain.com/register?ref=" . $user['referral_code'];

// Return data as JSON for AJAX requests
if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');
    echo json_encode([
        'user' => [
            'name' => $user['name'],
            'initial' => strtoupper(substr($user['name'], 0, 1)),
            'referral_link' => $referral_link
        ],
        'referrals' => $referrals,
        'stats' => [
            'total_referrals' => $total_referrals,
            'conversion_rate' => $conversion_rate,
            'total_earnings' => $total_earnings
        ]
    ]);
    exit();
}
?>