<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Get dashboard stats
try {
    $total_orders = $pdo->query("SELECT COUNT(*) as count FROM orders")->fetch()['count'];
    $total_products = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch()['count'];
    $total_categories = $pdo->query("SELECT COUNT(*) as count FROM categories")->fetch()['count'];
    $total_customers = $pdo->query("SELECT COUNT(*) as count FROM users")->fetch()['count'];
    
    $recent_orders = $pdo->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 5")->fetchAll();
    $low_stock = $pdo->query("SELECT * FROM products WHERE stock_status = 'out_of_stock' LIMIT 5")->fetchAll();
} catch (Exception $e) {
    $error = "Error loading dashboard data: " . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Fresh-Factor Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .sidebar { background-color: #1B5E20; color: white; height: 100vh; position: fixed; width: 260px; z-index: 40; transition: transform 0.3s; }
        .main-content { margin-left: 260px; padding: 2rem; transition: margin 0.3s; }
        .stat-card { background: white; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); transition: transform 0.3s; }
        .stat-card:hover { transform: translateY(-5px); }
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
            <a href="dashboard.php" class="nav-link active"><i class="fas fa-home mr-3 w-5"></i> Dashboard</a>
            <a href="products.php" class="nav-link"><i class="fas fa-box mr-3 w-5"></i> Products</a>
            <a href="categories.php" class="nav-link"><i class="fas fa-list mr-3 w-5"></i> Categories</a>
            <a href="farms.php" class="nav-link"><i class="fas fa-tractor mr-3 w-5"></i> Farms</a>
            <a href="orders.php" class="nav-link"><i class="fas fa-shopping-cart mr-3 w-5"></i> Orders</a>
            <a href="customers.php" class="nav-link"><i class="fas fa-users mr-3 w-5"></i> Customers</a>
            <a href="image_manager.php" class="nav-link"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
            <a href="admins.php" class="nav-link"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-auto text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Dashboard</h1>
            <p class="text-gray-600">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_name'] ?? 'Admin'); ?>!</p>
        </header>

        <?php if (isset($error)): ?>
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-xl">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Total Orders</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $total_orders ?? 0; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-shopping-cart text-blue-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Products</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $total_products ?? 0; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-box text-green-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Categories</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $total_categories ?? 0; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-list text-purple-600"></i>
                    </div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-gray-600 text-sm">Customers</p>
                        <p class="text-2xl font-bold text-gray-800"><?php echo $total_customers ?? 0; ?></p>
                    </div>
                    <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center">
                        <i class="fas fa-users text-orange-600"></i>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Recent Orders -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Recent Orders</h3>
                <?php if (!empty($recent_orders)): ?>
                    <div class="space-y-3">
                        <?php foreach ($recent_orders as $order): ?>
                            <div class="flex items-center justify-between p-3 bg-gray-50 rounded-lg">
                                <div>
                                    <p class="font-medium">Order #<?php echo $order['id']; ?></p>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($order['customer_name'] ?? 'Guest'); ?></p>
                                </div>
                                <div class="text-right">
                                    <p class="font-medium">SAR <?php echo number_format($order['total_amount'] ?? 0, 2); ?></p>
                                    <p class="text-xs text-gray-600"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-500">No orders yet</p>
                <?php endif; ?>
            </div>

            <!-- Low Stock Alert -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Low Stock Alert</h3>
                <?php if (!empty($low_stock)): ?>
                    <div class="space-y-3">
                        <?php foreach ($low_stock as $product): ?>
                            <div class="flex items-center justify-between p-3 bg-red-50 rounded-lg">
                                <div>
                                    <p class="font-medium"><?php echo htmlspecialchars($product['name']); ?></p>
                                    <p class="text-sm text-gray-600">Out of Stock</p>
                                </div>
                                <a href="products.php?edit=<?php echo $product['id']; ?>" class="text-red-600 hover:text-red-800">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="text-green-600">All products in stock</p>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        function toggleSidebar() {
            document.getElementById('adminSidebar').classList.toggle('open');
        }
    </script>
    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8"><a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a></footer>
</body>
</html>
