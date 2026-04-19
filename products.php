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
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    if ($stmt->execute([$_GET['delete']])) {
        $success = "Product deleted successfully!";
    }
}

// Handle Duplicate
if (isset($_GET['duplicate'])) {
    try {
        $duplicate_id = (int)$_GET['duplicate'];
        if ($duplicate_id <= 0) throw new Exception("Invalid product ID for duplication");
        
        // Check if is_kit column exists
        $stmt = $pdo->prepare("SHOW COLUMNS FROM products LIKE 'is_kit'");
        $stmt->execute();
        $has_is_kit = $stmt->rowCount() > 0;
        
        if ($has_is_kit) {
            $stmt = $pdo->prepare("INSERT INTO products (name, short_description, category_id, farm_id, price, description, image_url, stock_status, active_status, is_kit) 
                                   SELECT CONCAT(name, ' (Copy)'), short_description, category_id, farm_id, price, description, image_url, stock_status, active_status, is_kit 
                                   FROM products WHERE id = ?");
        } else {
            $stmt = $pdo->prepare("INSERT INTO products (name, short_description, category_id, farm_id, price, description, image_url, stock_status, active_status) 
                                   SELECT CONCAT(name, ' (Copy)'), short_description, category_id, farm_id, price, description, image_url, stock_status, active_status 
                                   FROM products WHERE id = ?");
        }
        
        if ($stmt->execute([$duplicate_id])) {
            $success = "Product duplicated successfully!";
        } else {
            throw new Exception("Failed to execute duplication query");
        }
    } catch (Exception $e) {
        $error = "Failed to duplicate product: " . $e->getMessage();
    }
}

// Get products with category and farm info
try {
    $products = $pdo->query("
        SELECT p.*, c.name as category_name, f.name as farm_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        LEFT JOIN farms f ON p.farm_id = f.id 
        ORDER BY p.id DESC
    ")->fetchAll();
    
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    $farms = $pdo->query("SELECT * FROM farms ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $products = [];
    $categories = [];
    $farms = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products - Fresh-Factor Admin</title>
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
            <a href="products.php" class="nav-link active"><i class="fas fa-box mr-3 w-5"></i> Products</a>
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
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Products</h1>
            <a href="product_edit.php" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg hover:bg-[#43A047] transition">
                <i class="fas fa-plus mr-2"></i> Add Product
            </a>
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
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Product</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Category</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Farm</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Price</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Stock</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Status</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($products as $product): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-4 px-6">
                                    <div class="flex items-center">
                                        <?php if (!empty($product['image_url'])): ?>
<<<<<<< HEAD
                                            <img src="<?php echo asset_url($product['image_url'] ?? ''); ?>" 
=======
                                            <img src="https://hamza.fresh-factor.com/<?php echo htmlspecialchars($product['image_url']); ?>" 
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                                 class="w-12 h-12 rounded-lg object-cover mr-4" alt="">
                                        <?php endif; ?>
                                        <div>
                                            <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($product['name']); ?></p>
                                            <p class="text-sm text-gray-600"><?php echo htmlspecialchars($product['short_description'] ?? ''); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo htmlspecialchars($product['category_name'] ?? 'Uncategorized'); ?>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo htmlspecialchars($product['farm_name'] ?? 'No Farm'); ?>
                                </td>
                                <td class="py-4 px-6 text-sm font-medium text-gray-800">
                                    SAR <?php echo number_format($product['price'] ?? 0, 2); ?>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo ($product['stock_status'] ?? '') == 'in_stock' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                                        <?php echo ucfirst($product['stock_status'] ?? 'unknown'); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo ($product['active_status'] ?? '') == 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'; ?>">
                                        <?php echo ucfirst($product['active_status'] ?? 'inactive'); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 space-x-2">
                                    <a href="product_edit.php?id=<?php echo $product['id']; ?>" class="text-blue-500 hover:text-blue-700" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <a href="?duplicate=<?php echo $product['id']; ?>" class="text-green-500 hover:text-green-700" title="Duplicate">
                                        <i class="fas fa-copy"></i>
                                    </a>
                                    <a href="?delete=<?php echo $product['id']; ?>" onclick="return confirm('Are you sure?')" class="text-red-500 hover:text-red-700" title="Delete">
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
