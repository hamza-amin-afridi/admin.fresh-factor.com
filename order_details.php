<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$order_id) {
    header("Location: orders.php");
    exit();
}

if (isset($_POST['update_status'])) {
    $status = $_POST['status'] ?? 'pending';
    $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
    $stmt->execute([$status, $order_id]);
}

$order = $pdo->prepare("SELECT * FROM orders WHERE id = ?");
$order->execute([$order_id]);
$order = $order->fetch();
if (!$order) {
    header("Location: orders.php");
    exit();
}

// Get customer info
$customer = null;
if ($order['user_id']) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$order['user_id']]);
    $customer = $stmt->fetch();
}

// Get order items
$stmt = $pdo->prepare("
    SELECT oi.*, p.name AS product_name, p.image_url AS product_image
    FROM order_items oi
    LEFT JOIN products p ON oi.product_id = p.id
    WHERE oi.order_id = ?
    ORDER BY oi.id ASC
");
$stmt->execute([$order_id]);
$order_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details - Fresh-Factor Admin</title>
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
            <a href="orders.php" class="nav-link active"><i class="fas fa-shopping-cart mr-3 w-5"></i> Orders</a>
            <a href="customers.php" class="nav-link"><i class="fas fa-users mr-3 w-5"></i> Customers</a>
            <a href="image_manager.php" class="nav-link"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
            <a href="admins.php" class="nav-link"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-auto text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="mb-8">
            <a href="orders.php" class="text-[#1B5E20] hover:text-[#43A047] mb-4 inline-block">
                <i class="fas fa-arrow-left mr-2"></i> Back to Orders
            </a>
            <h1 class="text-3xl font-bold text-gray-800">Order Details #<?php echo $order['id']; ?></h1>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Order Info -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Order Information</h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm text-gray-600">Order ID</label>
                                <p class="font-medium">#<?php echo $order['id']; ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-600">Order Date</label>
                                <p class="font-medium"><?php echo date('M j, Y H:i', strtotime($order['created_at'])); ?></p>
                            </div>
                            <div>
                                <label class="text-sm text-gray-600">Total Amount</label>
                                <p class="font-bold text-lg">SAR <?php echo number_format($order['total_amount'], 2); ?></p>
                            </div>
                        </div>
                        
                        <div class="space-y-4">
                            <div>
                                <label class="text-sm text-gray-600">Order Status</label>
                                <form method="POST" class="mt-1">
                                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                                    <select name="status" onchange="this.form.submit()" class="px-3 py-1 rounded-full text-sm font-medium border-0 focus:ring-2 focus:ring-[#43A047] <?php echo getStatusClass($order['status'] ?? 'pending'); ?>">
                                        <option value="pending" <?php echo ($order['status'] ?? '') == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="processing" <?php echo ($order['status'] ?? '') == 'processing' ? 'selected' : ''; ?>>Processing</option>
                                        <option value="shipped" <?php echo ($order['status'] ?? '') == 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                                        <option value="delivered" <?php echo ($order['status'] ?? '') == 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                                        <option value="cancelled" <?php echo ($order['status'] ?? '') == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                    </select>
                                    <input type="hidden" name="update_status" value="1">
                                </form>
                            </div>
                            <div>
                                <label class="text-sm text-gray-600">Payment Status</label>
                                <p class="font-medium">Pending</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Order Items -->
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Order Items</h3>
                    <?php if (empty($order_items)): ?>
                        <div class="text-center py-8 text-gray-500">
                            <i class="fas fa-box text-4xl mb-4"></i>
                            <p>No items found for this order.</p>
                        </div>
                    <?php else: ?>
                        <div class="space-y-4">
                            <?php foreach ($order_items as $item): ?>
                                <div class="flex items-center justify-between border rounded-xl p-4">
                                    <div class="flex items-center gap-3">
                                        <?php $itemImg = !empty($item['product_image']) ? $item['product_image'] : 'assets/placeholder_product.png'; ?>
<<<<<<< HEAD
                                        <img src="<?php echo asset_url($itemImg); ?>" class="w-12 h-12 rounded-lg object-cover border" alt="">
=======
                                        <img src="https://hamza.fresh-factor.com/<?php echo htmlspecialchars($itemImg); ?>" class="w-12 h-12 rounded-lg object-cover border" alt="">
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                        <div>
                                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($item['product_name'] ?? ('Product #' . (int)($item['product_id'] ?? 0))); ?></p>
                                            <p class="text-sm text-gray-600">Qty: <?php echo (int)($item['quantity'] ?? 0); ?></p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-semibold text-gray-800">SAR <?php echo number_format((float)($item['price_at_purchase'] ?? 0), 2); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Customer Info -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-2xl shadow-sm p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-6">Customer Information</h3>
                    
                    <?php if ($customer): ?>
                        <div class="text-center mb-6">
<<<<<<< HEAD
                            <img src="<?php echo !empty($customer['profile_image']) ? asset_url($customer['profile_image']) : asset_url('assets/default_user.png'); ?>" 
=======
                            <img src="<?php echo !empty($customer['profile_image']) ? 'https://hamza.fresh-factor.com/' . htmlspecialchars($customer['profile_image']) : 'https://hamza.fresh-factor.com/assets/default_user.png'; ?>" 
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                 class="w-20 h-20 rounded-full object-cover mx-auto mb-4 border-4 border-green-100" alt="">
                            <h4 class="font-semibold text-gray-800"><?php echo htmlspecialchars($customer['full_name'] ?? 'Customer'); ?></h4>
                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($customer['email']); ?></p>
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
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4 text-gray-500">
                            <i class="fas fa-user text-3xl mb-2"></i>
                            <p>Guest Customer</p>
                        </div>
                        
                        <div class="space-y-3">
                            <?php if (!empty($order['customer_name'])): ?>
                            <div class="flex justify-between py-2 border-b">
                                <span class="text-gray-600">Name</span>
                                <span class="font-medium"><?php echo htmlspecialchars($order['customer_name']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($order['customer_email'])): ?>
                            <div class="flex justify-between py-2 border-b">
                                <span class="text-gray-600">Email</span>
                                <span class="font-medium"><?php echo htmlspecialchars($order['customer_email']); ?></span>
                            </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($order['customer_phone'])): ?>
                            <div class="flex justify-between py-2 border-b">
                                <span class="text-gray-600">Phone</span>
                                <span class="font-medium"><?php echo htmlspecialchars($order['customer_phone']); ?></span>
                            </div>
                            <?php endif; ?>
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
