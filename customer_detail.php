<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$customer_id) {
    header("Location: customers.php");
    exit();
}

$customer = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$customer->execute([$customer_id]);
$customer = $customer->fetch();
if (!$customer) {
    header("Location: customers.php");
    exit();
}

$orders = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC");
$orders->execute([$customer_id]);
$orders = $orders->fetchAll();

// Calculate total spent
$total_spent = 0;
foreach ($orders as $order) {
    $total_spent += $order['total_amount'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Details - Fresh-Factor Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .sidebar { background-color: #1B5E20; color: white; height: 100vh; position: fixed; width: 260px; z-index: 40; transition: transform 0.3s; }
        .main-content { margin-left: 260px; padding: 2rem; transition: margin 0.3s; }
        .nav-link { display: flex; align-items: center; padding: 0.75rem 1.5rem; transition: all 0.3s; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); border-left-color: #43A047; }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <div id="adminSidebar" class="sidebar">
        <div class="p-6 text-center">
            <h1 class="text-2xl font-bold">Fresh-Factor</h1>
            <p class="text-xs text-green-300">ADMIN PANEL</p>
        </div>
        <nav class="mt-6 flex flex-col h-[calc(100%-100px)]">
            <a href="dashboard.php" class="nav-link"><i class="fas fa-home mr-3 w-5"></i> Dashboard</a>
            <a href="products.php" class="nav-link"><i class="fas fa-box mr-3 w-5"></i> Products</a>
            <a href="categories.php" class="nav-link"><i class="fas fa-list mr-3 w-5"></i> Categories</a>
            <a href="farms.php" class="nav-link"><i class="fas fa-tractor mr-3 w-5"></i> Farms</a>
            <a href="orders.php" class="nav-link"><i class="fas fa-shopping-cart mr-3 w-5"></i> Orders</a>
            <a href="customers.php" class="nav-link active"><i class="fas fa-users mr-3 w-5"></i> Customers</a>
            <a href="image_manager.php" class="nav-link"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
            <a href="admins.php" class="nav-link"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-auto text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="mb-8">
            <a href="customers.php" class="text-[#1B5E20] hover:text-[#43A047] mb-4 inline-block">
                <i class="fas fa-arrow-left mr-2"></i> Back to Customers
            </a>
            <h1 class="text-3xl font-bold text-gray-800">Customer Details</h1>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Customer Info -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <div class="text-center mb-6">
<<<<<<< HEAD
                        <img src="<?php echo !empty($customer['profile_image']) ? asset_url($customer['profile_image']) : asset_url('assets/default_user.png'); ?>" 
=======
                        <img src="<?php echo !empty($customer['profile_image']) ? 'https://hamza.fresh-factor.com/' . htmlspecialchars($customer['profile_image']) : 'https://hamza.fresh-factor.com/assets/default_user.png'; ?>" 
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                             class="w-24 h-24 rounded-full object-cover mx-auto mb-4 border-4 border-green-100" alt="">
                        <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($customer['full_name'] ?? 'Customer'); ?></h3>
                        <p class="text-gray-600"><?php echo htmlspecialchars($customer['email']); ?></p>
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex justify-between py-2 border-b">
                            <span class="text-gray-600">Customer ID</span>
                            <span class="font-medium">#<?php echo $customer['id']; ?></span>
                        </div>
                        
                        <?php if (!empty($customer['phone_number'])): ?>
                        <div class="flex justify-between py-2 border-b">
                            <span class="text-gray-600">Phone</span>
                            <span class="font-medium"><?php echo htmlspecialchars($customer['phone_number']); ?></span>
                        </div>
                        <?php endif; ?>
                        
                        <div class="flex justify-between py-2 border-b">
                            <span class="text-gray-600">Total Orders</span>
                            <span class="font-medium"><?php echo count($orders); ?></span>
                        </div>
                        
                        <div class="flex justify-between py-2 border-b">
                            <span class="text-gray-600">Total Spent</span>
                            <span class="font-medium">SAR <?php echo number_format($total_spent, 2); ?></span>
                        </div>
                        
                        <div class="flex justify-between py-2">
                            <span class="text-gray-600">Joined</span>
                            <span class="font-medium"><?php echo date('M j, Y', strtotime($customer['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Orders -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Order History</h3>
                    
                    <?php if (empty($orders)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-shopping-cart text-4xl mb-4"></i>
                            <p>No orders found</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($orders as $order): ?>
                                <div class="border rounded-xl p-4 hover:shadow-md transition">
                                    <div class="flex justify-between items-start mb-2">
                                        <div>
                                            <h4 class="font-semibold text-gray-800">Order #<?php echo $order['id']; ?></h4>
                                            <p class="text-sm text-gray-600"><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                                        </div>
                                        <div class="text-right">
                                            <p class="font-bold text-lg">SAR <?php echo number_format($order['total_amount'], 2); ?></p>
                                            <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo getStatusClass($order['status'] ?? 'pending'); ?>">
                                                <?php echo ucfirst($order['status'] ?? 'pending'); ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-center">
                                        <p class="text-sm text-gray-600">
                                            Status: <?php echo ucfirst($order['status'] ?? 'pending'); ?>
                                        </p>
                                        <a href="order_details.php?id=<?php echo $order['id']; ?>" class="text-blue-500 hover:text-blue-700 text-sm">
                                            View Details <i class="fas fa-arrow-right ml-1"></i>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <?php
    function getStatusClass($status) {
        switch($status) {
            case 'pending': return 'bg-yellow-100 text-yellow-700';
            case 'processing': return 'bg-blue-100 text-blue-700';
            case 'shipped': return 'bg-purple-100 text-purple-700';
            case 'delivered': return 'bg-green-100 text-green-700';
            case 'cancelled': return 'bg-red-100 text-red-700';
            default: return 'bg-gray-100 text-gray-700';
        }
    }
    ?>

    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8">
        <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a>
    </footer>
</body>
</html>
