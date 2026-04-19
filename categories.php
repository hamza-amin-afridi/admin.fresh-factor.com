<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";
$has_category_description = false;

function normalize_category_image_path($path) {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) return $path;
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#^\.{1,2}/#', '', $path);
    $path = preg_replace('#^hamza\.fresh-factor\.com/#i', '', $path);
    $pos = stripos($path, 'assets/');
    if ($pos !== false) {
        $path = substr($path, $pos);
    }
    return ltrim($path, '/');
}

function ensure_frontend_category_asset_exists($relativePath) {
    $relativePath = normalize_category_image_path($relativePath);
    if ($relativePath === '' || preg_match('#^https?://#i', $relativePath) || str_starts_with($relativePath, '//')) return;

<<<<<<< HEAD
    $frontendRoot = realpath(__DIR__ . '/../public_html');
    $frontendPath = rtrim($frontendRoot ? $frontendRoot : __DIR__ . '/../public_html', '/\\') . DIRECTORY_SEPARATOR . ltrim($relativePath, '/');
=======
    $frontendRoot = realpath(__DIR__ . '/../hamza.fresh-factor.com');
    if ($frontendRoot === false) return;

    $frontendPath = rtrim($frontendRoot, '/\\') . DIRECTORY_SEPARATOR . $relativePath;
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
    $adminPath = __DIR__ . '/../' . $relativePath;

    if (file_exists($frontendPath)) return;
    if (!file_exists($adminPath)) return;

    $dir = dirname($frontendPath);
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
    @copy($adminPath, $frontendPath);
}

try {
    $stmt = $pdo->query("SHOW COLUMNS FROM categories");
    foreach ($stmt->fetchAll() as $column) {
        if (($column['Field'] ?? '') === 'description') {
            $has_category_description = true;
            break;
        }
    }
} catch (Exception $e) {
    $has_category_description = false;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
    if ($stmt->execute([$_GET['delete']])) {
        $success = "Category deleted successfully!";
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_category'])) {
    try {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $image = '';
        
        if (empty($name)) {
            throw new Exception("Category name is required");
        }
        
        if ($id) {
            $stmt = $pdo->prepare("SELECT image FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $image = normalize_category_image_path((string)($stmt->fetchColumn() ?: ''));
<<<<<<< HEAD
            $old_image = $image;
        }

        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $frontendRoot = realpath(__DIR__ . '/../public_html');
            $target_dir = $frontendRoot 
                ? ($frontendRoot . '/assets/categories/')
                : (__DIR__ . '/../public_html/assets/categories/');
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            $new_filename = uniqid('cat_') . '.' . $file_ext;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
                $image = 'assets/categories/' . $new_filename;
                
                // Delete old image
                if (!empty($old_image)) {
                    $old_path = rtrim($frontendRoot ? $frontendRoot : __DIR__ . '/../public_html', '/\\') . DIRECTORY_SEPARATOR . ltrim($old_image, '/');
                    if (file_exists($old_path) && is_file($old_path)) {
                        @unlink($old_path);
                    }
                }
            }
=======
        }

        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $frontendRoot = realpath(__DIR__ . '/../hamza.fresh-factor.com');
            $target_dir = $frontendRoot === false
                ? (__DIR__ . '/../hamza.fresh-factor.com/assets/categories/')
                : (rtrim($frontendRoot, '/\\') . '/assets/categories/');
            
            if (!is_dir($target_dir)) {
                if (!mkdir($target_dir, 0755, true)) {
                    throw new Exception("Failed to create upload directory");
                }
            }
            
            $file_name = time() . '_' . basename($_FILES['image_file']['name']);
            $target_path = $target_dir . $file_name;
            
            if (!move_uploaded_file($_FILES['image_file']['tmp_name'], $target_path)) {
                throw new Exception("Failed to upload image file");
            }
            $image = "assets/categories/" . $file_name;
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
        }

        $image = normalize_category_image_path($image);
        ensure_frontend_category_asset_exists($image);

        if ($id) {
            if ($has_category_description) {
                $stmt = $pdo->prepare("UPDATE categories SET name=?, description=?, status=?, image=? WHERE id=?");
                $params = [$name, $description, $status, $image, $id];
            } else {
                $stmt = $pdo->prepare("UPDATE categories SET name=?, status=?, image=? WHERE id=?");
                $params = [$name, $status, $image, $id];
            }
            if (!$stmt->execute($params)) {
                throw new Exception("Failed to update category");
            }
            $success = "Category updated successfully!";
        } else {
            if ($has_category_description) {
                $stmt = $pdo->prepare("INSERT INTO categories (name, description, status, image) VALUES (?, ?, ?, ?)");
                $params = [$name, $description, $status, $image];
            } else {
                $stmt = $pdo->prepare("INSERT INTO categories (name, status, image) VALUES (?, ?, ?)");
                $params = [$name, $status, $image];
            }
            if (!$stmt->execute($params)) {
                throw new Exception("Failed to create category");
            }
            $success = "Category added successfully!";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

try {
    $categories = $pdo->query("SELECT c.*, (SELECT COUNT(*) FROM products WHERE category_id = c.id) as product_count FROM categories c ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $categories = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Category Management - Fresh Grow</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .sidebar { background-color: #1B5E20; color: white; height: 100vh; position: fixed; width: 260px; z-index: 40; transition: transform 0.3s; }
        .main-content { margin-left: 260px; padding: 2rem; transition: margin 0.3s; }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
        .nav-link { display: flex; align-items: center; padding: 0.75rem 1.5rem; transition: all 0.3s; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); border-left-color: #43A047; }
        .card { background: white; border-radius: 1rem; padding: 1.5rem; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .btn { padding: 0.75rem 1.5rem; border-radius: 0.5rem; font-weight: 500; transition: all 0.3s; }
        .btn-primary { background: #1B5E20; color: white; }
        .btn-primary:hover { background: #43A047; }
    </style>
</head>
<body>
    <div id="adminSidebar" class="sidebar">
        <div class="p-6 text-center">
            <h1 class="text-2xl font-bold">Fresh-Factor</h1>
            <p class="text-xs text-green-300">ADMIN PANEL</p>
        </div>
        <nav class="mt-6 flex flex-col h-[calc(100%-100px)]">
            <a href="dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-home mr-3 w-5"></i> Dashboard</a>
            <a href="products.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'products.php' ? 'active' : ''; ?>"><i class="fas fa-box mr-3 w-5"></i> Products</a>
            <a href="categories.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'categories.php' ? 'active' : ''; ?>"><i class="fas fa-list mr-3 w-5"></i> Categories</a>
            <a href="farms.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'farms.php' ? 'active' : ''; ?>"><i class="fas fa-tractor mr-3 w-5"></i> Farms</a>
            <a href="orders.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart mr-3 w-5"></i> Orders</a>
            <a href="customers.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'customers.php' ? 'active' : ''; ?>"><i class="fas fa-users mr-3 w-5"></i> Customers</a>
            <a href="image_manager.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'image_manager.php' ? 'active' : ''; ?>"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
            <a href="admins.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'admins.php' ? 'active' : ''; ?>"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'settings.php' ? 'active' : ''; ?>"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-auto text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="flex justify-between items-center mb-8 flex-wrap gap-4">
            <div class="flex items-center gap-4">
                <button type="button" class="md:hidden text-gray-600 hover:text-[#1B5E20]" onclick="document.getElementById('adminSidebar').classList.add('open'); document.getElementById('sidebarOverlay').classList.remove('hidden');" aria-label="Menu"><i class="fas fa-bars text-xl"></i></button>
                <h2 class="text-2xl font-semibold text-gray-800">Category Management</h2>
            </div>
            <button onclick="openModal()" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg hover:bg-[#43A047] transition flex items-center shadow-lg">
                <i class="fas fa-plus mr-2"></i> Add Category
            </button>
        </header>

        <?php if ($success): ?>
            <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-xl flex items-center">
                <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl flex items-center">
                <i class="fas fa-exclamation-circle mr-2"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b">
                    <tr>
                        <th class="py-4 px-6 text-sm font-semibold text-gray-600">Category</th>
                        <th class="py-4 px-6 text-sm font-semibold text-gray-600">Products</th>
                        <th class="py-4 px-6 text-sm font-semibold text-gray-600">Status</th>
                        <th class="py-4 px-6 text-sm font-semibold text-gray-600">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($categories as $c): ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="py-4 px-6">
                            <div class="flex items-center">
                                <?php
                                    $cat_img = !empty($c['image']) ? $c['image'] : 'assets/placeholder_cat.svg';
                                    $cat_img = normalize_category_image_path($cat_img);
                                    ensure_frontend_category_asset_exists($cat_img);
                                    $cat_img_src = (preg_match('#^https?://#i', $cat_img) || str_starts_with($cat_img, '//'))
                                        ? $cat_img
<<<<<<< HEAD
                                        : asset_url($cat_img);
=======
                                        : ('https://hamza.fresh-factor.com/' . $cat_img);
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                ?>
                                <img src="<?php echo htmlspecialchars($cat_img_src); ?>" class="w-12 h-12 rounded-lg object-cover mr-4 border" alt="">
                                <div>
                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($c['name']); ?></p>
                                </div>
                            </div>
                        </td>
                        <td class="py-4 px-6 text-sm text-gray-600">
                            <?php echo $c['product_count']; ?> Products
                            <a href="products.php?category=<?php echo $c['id']; ?>" class="ml-2 text-[#43A047] hover:underline">View all</a>
                        </td>
                        <td class="py-4 px-6">
                            <span class="px-2 py-1 rounded-full text-[10px] font-bold uppercase <?php echo $c['status'] == 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'; ?>">
                                <?php echo $c['status']; ?>
                            </span>
                        </td>
                        <td class="py-4 px-6 space-x-2">
                            <a href="products.php?category=<?php echo $c['id']; ?>" class="text-[#1B5E20] hover:text-[#43A047]" title="View products"><i class="fas fa-box"></i></a>
                            <button onclick='editCategory(<?php echo json_encode($c); ?>)' class="text-blue-500 hover:text-blue-700"><i class="fas fa-edit"></i></button>
                            <a href="?delete=<?php echo $c['id']; ?>" onclick="return confirm('Are you sure? This will delete all products in this category!')" class="text-red-500 hover:text-red-700"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal -->
    <div id="categoryModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl w-full max-w-lg p-8">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalTitle" class="text-xl font-bold text-gray-800">Add New Category</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times fa-lg"></i></button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="id" id="cat_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Category Name</label>
                    <input type="text" name="name" id="cat_name" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" id="cat_desc" rows="3" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" id="cat_status" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Upload Image</label>
                    <input type="file" name="image_file" class="w-full px-4 py-2 border rounded-xl">
                </div>
                <div class="flex justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeModal()" class="px-6 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" name="save_category" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg">Save Category</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('categoryModal');
        function openModal() {
            document.getElementById('modalTitle').innerText = 'Add New Category';
            document.getElementById('cat_id').value = '';
            document.getElementById('cat_name').value = '';
            document.getElementById('cat_desc').value = '';
            modal.classList.remove('hidden');
        }
        function closeModal() { modal.classList.add('hidden'); }
        function editCategory(c) {
            document.getElementById('modalTitle').innerText = 'Edit Category';
            document.getElementById('cat_id').value = c.id;
            document.getElementById('cat_name').value = c.name;
            document.getElementById('cat_desc').value = c.description;
            document.getElementById('cat_status').value = c.status;
            modal.classList.remove('hidden');
        }
    </script>
    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8"><a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a></footer>
</body>
</html>
