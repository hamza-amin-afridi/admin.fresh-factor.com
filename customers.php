<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    if ($stmt->execute([$_GET['delete']])) {
        $success = "Customer deleted successfully!";
    }
}

// Get customers
try {
    $customers = $pdo->query("
        SELECT u.*, 
               COUNT(o.id) as order_count,
               SUM(o.total_amount) as total_spent
        FROM users u 
        LEFT JOIN orders o ON u.id = o.user_id 
        GROUP BY u.id 
        ORDER BY u.created_at DESC
    ")->fetchAll();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $customers = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customers - Fresh-Factor Admin</title>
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
            <h1 class="text-3xl font-bold text-gray-800">Customers</h1>
            <p class="text-gray-600">Manage customer accounts</p>
        </header>

        <?php if ($success): ?>
            <div class="mb-6 p-4 bg-green-100 text-green-700 rounded-xl">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-100 text-red-700 rounded-xl">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Customer</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Contact</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Orders</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Total Spent</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Joined</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($customers as $customer): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-4 px-6">
                                    <div class="flex items-center">
<<<<<<< HEAD
                                        <img src="<?php echo !empty($customer['profile_image']) ? asset_url($customer['profile_image']) : asset_url('assets/default_user.png'); ?>" 
=======
                                        <img src="<?php echo !empty($customer['profile_image']) ? 'https://hamza.fresh-factor.com/' . htmlspecialchars($customer['profile_image']) : 'https://hamza.fresh-factor.com/assets/default_user.png'; ?>" 
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                             class="w-10 h-10 rounded-full object-cover mr-3" alt="">
                                        <div>
                                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($customer['full_name']); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($customer['email']); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php if (!empty($customer['phone_number'])): ?>
                                        <?php echo htmlspecialchars($customer['phone_number']); ?>
                                    <?php else: ?>
                                        <span class="text-gray-400">No phone</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo $customer['order_count'] ?? 0; ?> orders
                                </td>
                                <td class="py-4 px-6 text-sm font-medium text-gray-800">
                                    SAR <?php echo number_format($customer['total_spent'] ?? 0, 2); ?>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo date('M j, Y', strtotime($customer['created_at'])); ?>
                                </td>
                                <td class="py-4 px-6 space-x-2">
                                    <a href="customer_detail.php?id=<?php echo $customer['id']; ?>" class="text-blue-500 hover:text-blue-700" title="View Details">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="?delete=<?php echo $customer['id']; ?>" onclick="return confirm('Are you sure? This will delete all customer data!')" class="text-red-500 hover:text-red-700" title="Delete">
                                        <i class="fas fa-trash"></i>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8">
        <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a>
    </footer>
</body>
</html>
