<?php
session_start();
require_once 'config.php';

// Handle AJAX request for user details and balance
if (isset($_GET['action']) && $_GET['action'] == 'getUserDetails') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['loggedIn' => false]);
        exit;
    }

    try {
        $pdo = new PDO("mysql:host={$host};dbname={$dbname}", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT id, email, phone, referral_code, balance FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode(['loggedIn' => true, 'user' => $user]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['loggedIn' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Handle investment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] == 'invest') {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'User not logged in.']);
        exit;
    }

    $plan = $_POST['plan'];
    $amount = (float)$_POST['amount'];

    try {
        $pdo = new PDO("mysql:host={$host};dbname={$dbname}", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        // Check if user has sufficient balance
        $stmt = $pdo->prepare("SELECT balance FROM users WHERE id = :user_id");
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user['balance'] < $amount) {
            echo json_encode(['success' => false, 'message' => 'Insufficient balance.']);
            exit;
        }

        // Deduct amount from user balance and create investment record
        $pdo->beginTransaction();

        $updateStmt = $pdo->prepare("UPDATE users SET balance = balance - :amount WHERE id = :user_id");
        $updateStmt->bindParam(':amount', $amount);
        $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
        $updateStmt->execute();

        $insertStmt = $pdo->prepare("INSERT INTO transactions (user_id, amount, type, description, created_at) VALUES (:user_id, :amount, 'investment', :description, NOW())");
        $insertStmt->bindParam(':user_id', $_SESSION['user_id']);
        $insertStmt->bindParam(':amount', $amount);
        $insertStmt->bindValue(':description', "Investment in {$plan} plan");
        $insertStmt->execute();

        $pdo->commit();

        echo json_encode(['success' => true]);
        exit;
    } catch (PDOException $e) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Investment failed.']);
        exit;
    }
}

// Handle logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    session_unset();
    session_destroy();
    header('Location: index.php');
    exit;
}

// Fetch investment packages from the database
if (isset($_GET['action']) && $_GET['action'] == 'getPackages') {
    try {
        $pdo = new PDO("mysql:host={$host};dbname={$dbname}", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT name, amount, daily_income, monthly_income, annual_income FROM packages");
        $stmt->execute();
        $packages = $stmt->fetchAll(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'packages' => $packages]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}

// Fetch details for a specific package
if (isset($_GET['action']) && $_GET['action'] == 'getPackageDetails' && isset($_GET['plan'])) {
    $plan = $_GET['plan'];
    try {
        $pdo = new PDO("mysql:host={$host};dbname={$dbname}", $username, $password);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $pdo->prepare("SELECT name, amount, daily_income, monthly_income, annual_income FROM packages WHERE name = :name");
        $stmt->bindParam(':name', $plan);
        $stmt->execute();
        $package = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode(['success' => true, 'package' => $package]);
        exit;
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Investment Platform - Grow Your Wealth in GHS</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2ecc71;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
            --danger-color: #e74c3c;
            --warning-color: #f39c12;
            --success-color: #27ae60;
            --gradient-start: #3a7bd5;
            --gradient-end: #00d2ff;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        /* Header */
        header {
            background: linear-gradient(135deg, var(--gradient-start), var(--gradient-end));
            color: white;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            border-radius: 0 0 20px 20px;
        }
        /* Action Buttons Card */
        .action-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 1rem;
            margin: 1rem;
        }
        .action-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            justify-content: center;
        }
        .action-buttons a {
            flex: 1 1 calc(50% - 0.5rem);
            text-decoration: none;
            color: white;
            font-weight: bold;
            padding: 0.75rem;
            border-radius: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .action-buttons a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }
        .btn-deposit { background-color: var(--success-color); }
        .btn-withdraw { background-color: var(--danger-color); }
        .btn-mine { background-color: var(--warning-color); color: black; }
        .btn-history { background-color: var(--primary-color); }
        .btn-reward { background-color: #9b59b6; }
        .btn-login { background-color: var(--primary-color); }
        .btn-register { background-color: var(--secondary-color); }
        /* Hero Section */
        .hero {
            background: linear-gradient(rgba(0, 0, 0, 0.7), rgba(0, 0, 0, 0.7)), url('https://source.unsplash.com/random/1600x900/?investment');
            background-size: cover;
            color: white;
            text-align: center;
            padding: 4rem 1rem;
            border-radius: 0 0 20px 20px;
        }
        /* Balance Section */
        .balance-section {
            text-align: center;
            padding: 1rem;
            background-color: var(--light-color);
            margin: 1rem auto;
            border-radius: 10px;
            max-width: 300px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            animation: fadeIn 1s ease-in-out;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* Investment Plans */
        .plans-section {
            padding: 2rem;
        }
        .plan-card {
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s, box-shadow 0.3s;
            border-top: 4px solid var(--primary-color);
        }
        .plan-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.2);
        }
        .plan-card h3 {
            color: var(--dark-color);
            margin-bottom: 1rem;
        }
        .plan-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--success-color);
            margin-bottom: 0.5rem;
        }
        .plan-income {
            color: var(--primary-color);
            margin-bottom: 1rem;
        }
        .invest-btn {
            background-color: var(--success-color);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            width: 100%;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        .invest-btn:hover {
            background-color: #218838;
        }
        /* Modal */
        .modal-content {
            border-radius: 10px;
            box-shadow: 0 4px 16px rgba(0, 0, 0, 0.2);
        }
        /* Footer */
        footer {
            background-color: var(--dark-color);
            color: white;
            text-align: center;
            padding: 1rem;
            margin-top: 2rem;
        }
        /* Profile Dropdown */
        .profile-dropdown {
            position: relative;
            display: inline-block;
        }
        .profile-dropdown-content {
            display: none;
            position: absolute;
            background-color: #f9f9f9;
            min-width: 200px;
            box-shadow: 0px 8px 16px 0px rgba(0,0,0,0.2);
            z-index: 1;
            right: 0;
            border-radius: 8px;
            padding: 1rem;
        }
        .profile-dropdown:hover .profile-dropdown-content {
            display: block;
        }
    </style>
</head>
<body>
    <!-- Header -->
    <header>
        <h1><i class="fas fa-chart-line"></i> Investment Platform</h1>
        <p>Grow Your Wealth in GHS</p>
        <div id="profileSection" class="mt-3">
            <!-- Profile section will be dynamically inserted here -->
        </div>
    </header>
    <!-- Action Buttons Card -->
    <div class="action-card">
        <div class="action-buttons">
            <a href="deposit.html" class="btn btn-deposit"><i class="fas fa-money-bill-wave"></i> Deposit</a>
            <a href="withdraw.html" class="btn btn-withdraw"><i class="fas fa-hand-holding-usd"></i> Withdraw</a>
            <a href="mine.html" class="btn btn-mine"><i class="fas fa-coins"></i> Mine</a>
            <a href="history.html" class="btn btn-history"><i class="fas fa-history"></i> History</a>
            <a href="reward.html" class="btn btn-reward"><i class="fas fa-gift"></i> Reward</a>
        </div>
    </div>
    <!-- Hero Section -->
    <section class="hero">
        <h2>Start Investing in GHS</h2>
        <p>Convert to USDT (BEP20) and grow your wealth with our flexible plans.</p>
        <a href="#plans" class="btn btn-warning btn-lg"><i class="fas fa-eye"></i> View Plans</a>
    </section>
    <!-- Balance Section -->
    <div class="balance-section">
        <h3>Your Balance: <span id="userBalance">0 GHS</span></h3>
    </div>
    <!-- Investment Plans -->
    <section class="plans-section" id="plans">
        <h2 class="text-center mb-4"><i class="fas fa-box-open"></i> Investment Plans (GHS)</h2>
        <div class="container">
            <div class="row" id="packagesContainer">
                <!-- Packages will be dynamically inserted here -->
            </div>
        </div>
    </section>
    <!-- Invest Modal -->
    <div class="modal fade" id="investModal" tabindex="-1" aria-labelledby="investModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="investModalLabel">Investment Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p><strong>Plan:</strong> <span id="modalPlan"></span></p>
                    <p><strong>Amount:</strong> <span id="modalAmount"></span> GHS</p>
                    <p><strong>Daily Income:</strong> <span id="modalDaily"></span> GHS</p>
                    <p><strong>Monthly Income:</strong> <span id="modalMonthly"></span> GHS</p>
                    <p><strong>Annual Income:</strong> <span id="modalAnnual"></span> GHS</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="button" class="btn btn-success" id="confirmInvest">Invest Now</button>
                </div>
            </div>
        </div>
    </div>
    <!-- Footer -->
    <footer>
        <p>&copy; 2025 Investment Platform. All rights reserved.</p>
    </footer>
    <!-- Bootstrap JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Fetch user details and balance on page load
        document.addEventListener('DOMContentLoaded', function() {
            fetch('index.php?action=getUserDetails')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('User details:', data);
                    if (data.loggedIn) {
                        const profileSection = document.getElementById('profileSection');
                        profileSection.innerHTML = `
                            <div class="profile-dropdown">
                                <button class="bg-white text-gray-800 font-bold py-2 px-4 rounded-lg inline-flex items-center">
                                    <i class="fas fa-user-circle text-2xl mr-2"></i>
                                    <span>${data.user.email || data.user.phone}</span>
                                </button>
                                <div class="profile-dropdown-content">
                                    <p><strong>Name:</strong> ${data.user.email || data.user.phone}</p>
                                    <p><strong>Referral Code:</strong> ${data.user.referral_code}</p>
                                    <p><strong>Balance:</strong> ${data.user.balance} GHS</p>
                                    <a href="index.php?action=logout" class="text-red-500 hover:text-red-700">Logout</a>
                                </div>
                            </div>
                        `;
                        document.getElementById('userBalance').textContent = `${data.user.balance} GHS`;
                    } else {
                        const actionButtons = document.querySelector('.action-buttons');
                        actionButtons.innerHTML += `
                            <a href="login.html" class="btn btn-login"><i class="fas fa-sign-in-alt"></i> Login</a>
                            <a href="register.html" class="btn btn-register"><i class="fas fa-user-plus"></i> Register</a>
                        `;
                    }
                })
                .catch(error => console.error('Error fetching user details:', error));

            // Fetch packages
            fetch('index.php?action=getPackages')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Packages:', data);
                    if (data.success) {
                        const container = document.getElementById('packagesContainer');
                        data.packages.forEach(pkg => {
                            container.innerHTML += `
                                <div class="col-md-6 col-lg-4">
                                    <div class="plan-card">
                                        <h3><i class="fas fa-crown"></i> ${pkg.name}</h3>
                                        <div class="plan-price">${pkg.amount} GHS</div>
                                        <div class="plan-income">Daily: ${pkg.daily_income} GHS | Monthly: ${pkg.monthly_income} GHS | Annual: ${pkg.annual_income} GHS</div>
                                        <button class="invest-btn" data-bs-toggle="modal" data-bs-target="#investModal" data-plan="${pkg.name}" data-amount="${pkg.amount}">Invest</button>
                                    </div>
                                </div>
                            `;
                        });
                    }
                })
                .catch(error => console.error('Error fetching packages:', error));
        });

        // Modal Logic
        const investModal = document.getElementById('investModal');
        investModal.addEventListener('show.bs.modal', (event) => {
            const button = event.relatedTarget;
            const plan = button.getAttribute('data-plan');
            const amount = button.getAttribute('data-amount');
            const modalPlan = investModal.querySelector('#modalPlan');
            const modalAmount = investModal.querySelector('#modalAmount');
            const modalDaily = investModal.querySelector('#modalDaily');
            const modalMonthly = investModal.querySelector('#modalMonthly');
            const modalAnnual = investModal.querySelector('#modalAnnual');

            // Set modal content
            modalPlan.textContent = plan;
            modalAmount.textContent = amount;

            // Fetch package details from the database
            fetch(`index.php?action=getPackageDetails&plan=${plan}`)
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    console.log('Package details:', data);
                    if (data.success) {
                        modalDaily.textContent = data.package.daily_income;
                        modalMonthly.textContent = data.package.monthly_income;
                        modalAnnual.textContent = data.package.annual_income;
                    }
                })
                .catch(error => console.error('Error fetching package details:', error));
        });

        // Confirm Invest
        document.getElementById('confirmInvest').addEventListener('click', () => {
            const plan = document.getElementById('modalPlan').textContent;
            const amount = parseInt(document.getElementById('modalAmount').textContent);
            fetch('index.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=invest&plan=${plan}&amount=${amount}`
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert(`Successfully invested in ${plan} plan! Redirecting to packs page...`);
                    window.location.href = `packs.html?plan=${plan}&amount=${amount}`;
                } else {
                    alert(data.message || 'Investment failed!');
                }
            })
            .catch(error => console.error('Error during investment:', error));
        });
    </script>
</body>
</html>
