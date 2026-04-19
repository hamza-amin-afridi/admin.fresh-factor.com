<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";
$has_farm_location = false;
$has_farm_contact = false;

function normalize_farm_image_path($path) {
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

function ensure_frontend_farm_asset_exists($relativePath) {
    $relativePath = normalize_farm_image_path($relativePath);
    if ($relativePath === '' || preg_match('#^https?://#i', $relativePath) || str_starts_with($relativePath, '//')) return;

<<<<<<< HEAD
    $frontendRoot = realpath(__DIR__ . '/../public_html');
=======
    $frontendRoot = realpath(__DIR__ . '/../hamza.fresh-factor.com');
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
    if ($frontendRoot === false) return;

    $frontendPath = rtrim($frontendRoot, '/\\') . DIRECTORY_SEPARATOR . $relativePath;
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
    $stmt = $pdo->query("SHOW COLUMNS FROM farms");
    foreach ($stmt->fetchAll() as $column) {
        $field = $column['Field'] ?? '';
        if ($field === 'location') $has_farm_location = true;
        if ($field === 'contact') $has_farm_contact = true;
    }
} catch (Exception $e) {
    $has_farm_location = false;
    $has_farm_contact = false;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM farms WHERE id = ?");
    if ($stmt->execute([$_GET['delete']])) {
        $success = "Farm deleted successfully!";
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_farm'])) {
    try {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $contact = trim($_POST['contact'] ?? '');
        $status = $_POST['status'] ?? 'active';
        $image = '';
        
        if (empty($name)) {
            throw new Exception("Farm name is required");
        }
        
        if ($id) {
            $stmt = $pdo->prepare("SELECT image FROM farms WHERE id = ?");
            $stmt->execute([$id]);
            $image = normalize_farm_image_path((string)($stmt->fetchColumn() ?: ''));
<<<<<<< HEAD
            $old_image = $image;
        }

        if (!empty($_FILES['image_file']['name']) && $_FILES['image_file']['error'] === UPLOAD_ERR_OK) {
            $frontendRoot = realpath(__DIR__ . '/../public_html');
            $target_dir = $frontendRoot 
                ? (__DIR__ . '/../public_html/assets/farms/')
                : (rtrim($frontendRoot, '/\\') . '/assets/farms/');
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            $file_ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
            $new_filename = uniqid('farm_') . '.' . $file_ext;
            $target_file = $target_dir . $new_filename;
            
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target_file)) {
                $image = 'assets/farms/' . $new_filename;
                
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
                ? (__DIR__ . '/../hamza.fresh-factor.com/assets/farms/')
                : (rtrim($frontendRoot, '/\\') . '/assets/farms/');
            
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
            $image = "assets/farms/" . $file_name;
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
        }

        $image = normalize_farm_image_path($image);
        ensure_frontend_farm_asset_exists($image);

        if ($id) {
            $setParts = ['name=?', 'description=?', 'status=?', 'image=?'];
            $params = [$name, $description, $status, $image];
            if ($has_farm_location) {
                $setParts[] = 'location=?';
                $params[] = $location;
            }
            if ($has_farm_contact) {
                $setParts[] = 'contact=?';
                $params[] = $contact;
            }
            $params[] = $id;
            $stmt = $pdo->prepare("UPDATE farms SET " . implode(', ', $setParts) . " WHERE id=?");
            if (!$stmt->execute($params)) {
                throw new Exception("Failed to update farm");
            }
            $success = "Farm updated successfully!";
        } else {
            $columns = ['name', 'description', 'status', 'image'];
            $values = [$name, $description, $status, $image];
            if ($has_farm_location) {
                $columns[] = 'location';
                $values[] = $location;
            }
            if ($has_farm_contact) {
                $columns[] = 'contact';
                $values[] = $contact;
            }
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $pdo->prepare("INSERT INTO farms (" . implode(', ', $columns) . ") VALUES ($placeholders)");
            if (!$stmt->execute($values)) {
                throw new Exception("Failed to create farm");
            }
            $success = "Farm added successfully!";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

try {
    $farms = $pdo->query("SELECT * FROM farms ORDER BY id DESC")->fetchAll();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $farms = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Farm Management - Fresh-Factor Admin</title>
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
            <a href="farms.php" class="nav-link active"><i class="fas fa-tractor mr-3 w-5"></i> Farms</a>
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
            <h1 class="text-3xl font-bold text-gray-800">Farm Management</h1>
            <button onclick="openModal()" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg hover:bg-[#43A047] transition">
                <i class="fas fa-plus mr-2"></i> Add Farm
            </button>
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

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($farms as $f): ?>
                <div class="bg-white rounded-2xl shadow-sm overflow-hidden hover:shadow-lg transition">
                    <?php
                        $farm_img = !empty($f['image']) ? $f['image'] : 'assets/placeholder_farm.png';
                        $farm_img = normalize_farm_image_path($farm_img);
                        ensure_frontend_farm_asset_exists($farm_img);
                        $farm_img_src = (preg_match('#^https?://#i', $farm_img) || str_starts_with($farm_img, '//'))
                            ? $farm_img
<<<<<<< HEAD
                            : ('https://fresh-factor.com/' . $farm_img);
=======
                            : ('https://hamza.fresh-factor.com/' . $farm_img);
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                    ?>
                    <img src="<?php echo htmlspecialchars($farm_img_src); ?>" class="w-full h-48 object-cover" alt="<?php echo htmlspecialchars($f['name']); ?>">
                    <div class="p-6">
                        <div class="flex justify-between items-start mb-2">
                            <h3 class="text-lg font-bold text-gray-800"><?php echo htmlspecialchars($f['name']); ?></h3>
                            <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo ($f['status'] ?? '') == 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'; ?>">
                                <?php echo ucfirst($f['status'] ?? 'inactive'); ?>
                            </span>
                        </div>
                        <p class="text-gray-600 text-sm mb-3"><?php echo htmlspecialchars($f['description'] ?? ''); ?></p>
                        <div class="space-y-1 text-sm text-gray-500 mb-4">
                            <?php if (!empty($f['location'])): ?>
                                <p><i class="fas fa-map-marker-alt mr-2"></i><?php echo htmlspecialchars($f['location']); ?></p>
                            <?php endif; ?>
                            <?php if (!empty($f['contact'])): ?>
                                <p><i class="fas fa-phone mr-2"></i><?php echo htmlspecialchars($f['contact']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="flex justify-between">
                            <button onclick='editFarm(<?php echo json_encode($f); ?>)' class="text-blue-500 hover:text-blue-700">
                                <i class="fas fa-edit mr-1"></i> Edit
                            </button>
                            <a href="?delete=<?php echo $f['id']; ?>" onclick="return confirm('Are you sure?')" class="text-red-500 hover:text-red-700">
                                <i class="fas fa-trash mr-1"></i> Delete
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Modal -->
    <div id="farmModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl w-full max-w-lg p-8">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalTitle" class="text-xl font-bold text-gray-800">Add New Farm</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times fa-lg"></i></button>
            </div>
            <form method="POST" enctype="multipart/form-data" class="space-y-4">
                <input type="hidden" name="id" id="farm_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Farm Name</label>
                    <input type="text" name="name" id="farm_name" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Description</label>
                    <textarea name="description" id="farm_desc" rows="3" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]"></textarea>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Location</label>
                    <input type="text" name="location" id="farm_location" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Contact</label>
                    <input type="text" name="contact" id="farm_contact" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select name="status" id="farm_status" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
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
                    <button type="submit" name="save_farm" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg">Save Farm</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('farmModal');
        function openModal() {
            document.getElementById('modalTitle').innerText = 'Add New Farm';
            document.getElementById('farm_id').value = '';
            document.getElementById('farm_name').value = '';
            document.getElementById('farm_desc').value = '';
            document.getElementById('farm_location').value = '';
            document.getElementById('farm_contact').value = '';
            document.getElementById('farm_status').value = 'active';
            modal.classList.remove('hidden');
        }
        function closeModal() { modal.classList.add('hidden'); }
        function editFarm(f) {
            document.getElementById('modalTitle').innerText = 'Edit Farm';
            document.getElementById('farm_id').value = f.id;
            document.getElementById('farm_name').value = f.name;
            document.getElementById('farm_desc').value = f.description || '';
            document.getElementById('farm_location').value = f.location || '';
            document.getElementById('farm_contact').value = f.contact || '';
            document.getElementById('farm_status').value = f.status || 'active';
            modal.classList.remove('hidden');
        }
    </script>
    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8">
        <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a>
    </footer>
</body>
</html>
