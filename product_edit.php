<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";
$product = null;

// Handle Save
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_product'])) {
    try {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $short_description = trim($_POST['short_description'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $category_id = (int)($_POST['category_id'] ?? 0);
        $farm_id = (int)($_POST['farm_id'] ?? 0);
        $price = (float)($_POST['price'] ?? 0);
        $stock_status = $_POST['stock_status'] ?? 'in_stock';
        $active_status = $_POST['active_status'] ?? 'active';
        $image_url = '';
        
        if (empty($name)) {
            throw new Exception("Product name is required");
        }
        
        if ($price <= 0) {
            throw new Exception("Price must be greater than 0");
        }
        
        if ($id) {
            // Get current image
            $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $product = $stmt->fetch();
            $image_url = $product['image_url'] ?? '';
<<<<<<< HEAD
            $old_image_url = $image_url;
=======
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
        }

        // Handle image upload
        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
<<<<<<< HEAD
            $target_dir = __DIR__ . '/../public_html/assets/products/';
=======
            $target_dir = __DIR__ . '/../hamza.fresh-factor.com/assets/products/';
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            $file_name = time() . '_' . basename($_FILES['image_file']['name']);
            $target_path = $target_dir . $file_name;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
                $image_url = "assets/products/" . $file_name;
<<<<<<< HEAD
                
                // Delete old image if it exists
                if (!empty($old_image_url)) {
                    $old_path = __DIR__ . '/../public_html/' . ltrim($old_image_url, '/');
                    if (file_exists($old_path) && is_file($old_path)) {
                        unlink($old_path);
                    }
                }
=======
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
            } else {
                throw new Exception("Failed to upload image");
            }
        }

        if ($id) {
            // Update product
            $stmt = $pdo->prepare("UPDATE products SET name=?, short_description=?, description=?, category_id=?, farm_id=?, price=?, stock_status=?, active_status=?, image_url=? WHERE id=?");
            $stmt->execute([$name, $short_description, $description, $category_id, $farm_id, $price, $stock_status, $active_status, $image_url, $id]);
            $success = "Product updated successfully!";
        } else {
            // Add new product
            $stmt = $pdo->prepare("INSERT INTO products (name, short_description, description, category_id, farm_id, price, stock_status, active_status, image_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$name, $short_description, $description, $category_id, $farm_id, $price, $stock_status, $active_status, $image_url]);
            $success = "Product added successfully!";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get product for editing
if (isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $product = $stmt->fetch();
}

// Get categories and farms
try {
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    $farms = $pdo->query("SELECT * FROM farms ORDER BY name")->fetchAll();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $categories = [];
    $farms = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $product ? 'Edit' : 'Add'; ?> Product - Fresh-Factor Admin</title>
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
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800"><?php echo $product ? 'Edit Product' : 'Add New Product'; ?></h1>
            <a href="products.php" class="text-[#1B5E20] hover:text-[#43A047]">
                <i class="fas fa-arrow-left mr-2"></i> Back to Products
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

        <div class="bg-white rounded-2xl shadow-sm p-8">
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="id" value="<?php echo $product['id'] ?? ''; ?>">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Product Name *</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" required
                               class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Price (SAR) *</label>
                        <input type="number" name="price" value="<?php echo htmlspecialchars($product['price'] ?? ''); ?>" step="0.01" min="0" required
                               class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Short Description</label>
                    <input type="text" name="short_description" value="<?php echo htmlspecialchars($product['short_description'] ?? ''); ?>"
                           class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Full Description</label>
                    <textarea name="description" rows="4" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]"><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Category</label>
                        <select name="category_id" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo ($product['category_id'] ?? '') == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Farm</label>
                        <select name="farm_id" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                            <option value="">Select Farm</option>
                            <?php foreach ($farms as $farm): ?>
                                <option value="<?php echo $farm['id']; ?>" <?php echo ($product['farm_id'] ?? '') == $farm['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($farm['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Stock Status</label>
                        <select name="stock_status" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                            <option value="in_stock" <?php echo ($product['stock_status'] ?? '') == 'in_stock' ? 'selected' : ''; ?>>In Stock</option>
                            <option value="out_of_stock" <?php echo ($product['stock_status'] ?? '') == 'out_of_stock' ? 'selected' : ''; ?>>Out of Stock</option>
                            <option value="low_stock" <?php echo ($product['stock_status'] ?? '') == 'low_stock' ? 'selected' : ''; ?>>Low Stock</option>
                        </select>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                        <select name="active_status" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                            <option value="active" <?php echo ($product['active_status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?php echo ($product['active_status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Product Image</label>
                    <?php if (!empty($product['image_url'])): ?>
                        <div class="mb-4">
<<<<<<< HEAD
                            <img src="<?php echo ASSETS_BASE; ?>/<?php echo htmlspecialchars(str_replace('assets/', '', $product['image_url'])); ?>" 
=======
                            <img src="https://hamza.fresh-factor.com/<?php echo htmlspecialchars($product['image_url']); ?>" 
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                 class="w-32 h-32 object-cover rounded-lg border" alt="Current image">
                        </div>
                    <?php endif; ?>
                    <input type="file" name="image_file" accept="image/*" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>

                <div class="flex justify-end space-x-4">
                    <a href="products.php" class="px-6 py-2 border rounded-lg">Cancel</a>
                    <button type="submit" name="save_product" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg hover:bg-[#43A047] transition">
                        <?php echo $product ? 'Update Product' : 'Add Product'; ?>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8">
        <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a>
    </footer>
</body>
</html>
