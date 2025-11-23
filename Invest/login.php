<?php
session_start();
require_once "config.php"; // PDO connection
header('Content-Type: application/json');

$response = ['success'=>false, 'message'=>'Invalid request'];

if($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $password = $_POST['password'] ?? '';

    if($email){
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=:email LIMIT 1");
        $stmt->execute([':email'=>$email]);
    } elseif($phone) {
        $stmt = $conn->prepare("SELECT * FROM users WHERE CONCAT(phone_country_code, phone) = :phone LIMIT 1");
        $stmt->execute([':phone'=>$phone]);
    } else {
        echo json_encode($response);
        exit;
    }

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if($user && password_verify($password, $user['password'])){
        $_SESSION['user_id'] = $user['id'];
        $response['success'] = true;
        $response['message'] = "Login successful!";
    } else {
        $response['message'] = "Invalid credentials!";
    }
}

echo json_encode($response);
