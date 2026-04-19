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
    // Don't allow deleting yourself
    if ($_GET['delete'] != $_SESSION['admin_id']) {
        $stmt = $pdo->prepare("DELETE FROM admins WHERE id = ?");
        if ($stmt->execute([$_GET['delete']])) {
            $success = "Admin deleted successfully!";
        }
    } else {
        $error = "You cannot delete your own account";
    }
}

// Handle Add/Edit
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['save_admin'])) {
    try {
        $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
        $name = trim($_POST['name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? 'admin';
        
        if (empty($name) || empty($username) || empty($email)) {
            throw new Exception("All fields are required");
        }
        
        if ($id) {
            // Update existing admin
            $sql = "UPDATE admins SET name=?, username=?, email=?, role=? WHERE id=?";
            $params = [$name, $username, $email, $role, $id];
            
            if (!empty($password)) {
                $sql = "UPDATE admins SET name=?, username=?, email=?, password=?, role=? WHERE id=?";
                $params = [$name, $username, $email, password_hash($password, PASSWORD_DEFAULT), $role, $id];
            }
            
            $stmt = $pdo->prepare($sql);
            if (!$stmt->execute($params)) {
                throw new Exception("Failed to update admin");
            }
            $success = "Admin updated successfully!";
        } else {
            // Add new admin
            if (empty($password)) {
                throw new Exception("Password is required for new admin");
            }
            
            $stmt = $pdo->prepare("INSERT INTO admins (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
            if (!$stmt->execute([$name, $username, $email, password_hash($password, PASSWORD_DEFAULT), $role])) {
                throw new Exception("Failed to create admin");
            }
            $success = "Admin added successfully!";
        }
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Get admins
try {
    $admins = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll();
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
    $admins = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admins - Fresh-Factor Admin</title>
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
            <a href="customers.php" class="nav-link"><i class="fas fa-users mr-3 w-5"></i> Customers</a>
            <a href="image_manager.php" class="nav-link"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
            <a href="admins.php" class="nav-link active"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-auto text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Admin Users</h1>
            <button onclick="openModal()" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg hover:bg-[#43A047] transition">
                <i class="fas fa-plus mr-2"></i> Add Admin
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

        <div class="bg-white rounded-2xl shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left">
                    <thead class="bg-gray-50 border-b">
                        <tr>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Admin</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Username</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Email</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Role</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Created</th>
                            <th class="py-4 px-6 text-sm font-semibold text-gray-600">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($admins as $admin): ?>
                            <tr class="hover:bg-gray-50 transition">
                                <td class="py-4 px-6">
                                    <div class="flex items-center">
<<<<<<< HEAD
                                        <img src="<?php echo !empty($admin['image']) ? asset_url($admin['image']) : asset_url('assets/default_admin.png'); ?>" 
=======
                                        <img src="<?php echo !empty($admin['image']) ? 'https://hamza.fresh-factor.com/' . htmlspecialchars($admin['image']) : 'https://hamza.fresh-factor.com/assets/default_admin.png'; ?>" 
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                                             class="w-10 h-10 rounded-full object-cover mr-3" alt="">
                                        <div>
                                            <p class="font-medium text-gray-800"><?php echo htmlspecialchars($admin['name']); ?></p>
                                            <?php if ($admin['id'] == $_SESSION['admin_id']): ?>
                                                <span class="text-xs text-green-600 font-medium">You</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo htmlspecialchars($admin['username']); ?>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo htmlspecialchars($admin['email']); ?>
                                </td>
                                <td class="py-4 px-6">
                                    <span class="px-2 py-1 rounded-full text-xs font-medium <?php echo ($admin['role'] ?? '') == 'super_admin' ? 'bg-purple-100 text-purple-700' : 'bg-blue-100 text-blue-700'; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $admin['role'] ?? 'admin')); ?>
                                    </span>
                                </td>
                                <td class="py-4 px-6 text-sm text-gray-600">
                                    <?php echo date('M j, Y', strtotime($admin['created_at'])); ?>
                                </td>
                                <td class="py-4 px-6 space-x-2">
                                    <button onclick='editAdmin(<?php echo json_encode($admin); ?>)' class="text-blue-500 hover:text-blue-700" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <?php if ($admin['id'] != $_SESSION['admin_id']): ?>
                                        <a href="?delete=<?php echo $admin['id']; ?>" onclick="return confirm('Are you sure? This cannot be undone!')" class="text-red-500 hover:text-red-700" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal -->
    <div id="adminModal" class="fixed inset-0 bg-black bg-opacity-50 hidden flex items-center justify-center z-50">
        <div class="bg-white rounded-2xl w-full max-w-lg p-8">
            <div class="flex justify-between items-center mb-6">
                <h3 id="modalTitle" class="text-xl font-bold text-gray-800">Add New Admin</h3>
                <button onclick="closeModal()" class="text-gray-400 hover:text-gray-600"><i class="fas fa-times fa-lg"></i></button>
            </div>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="id" id="admin_id">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Full Name</label>
                    <input type="text" name="name" id="admin_name" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" id="admin_username" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                    <input type="email" name="email" id="admin_email" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="password" id="admin_password" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    <p class="text-xs text-gray-500 mt-1">Leave blank to keep current password</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Role</label>
                    <select name="role" id="admin_role" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                        <option value="admin">Admin</option>
                        <option value="super_admin">Super Admin</option>
                    </select>
                </div>
                <div class="flex justify-end space-x-4 mt-6">
                    <button type="button" onclick="closeModal()" class="px-6 py-2 border rounded-lg">Cancel</button>
                    <button type="submit" name="save_admin" class="px-6 py-2 bg-[#1B5E20] text-white rounded-lg">Save Admin</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const modal = document.getElementById('adminModal');
        function openModal() {
            document.getElementById('modalTitle').innerText = 'Add New Admin';
            document.getElementById('admin_id').value = '';
            document.getElementById('admin_name').value = '';
            document.getElementById('admin_username').value = '';
            document.getElementById('admin_email').value = '';
            document.getElementById('admin_password').value = '';
            document.getElementById('admin_role').value = 'admin';
            modal.classList.remove('hidden');
        }
        function closeModal() { modal.classList.add('hidden'); }
        function editAdmin(a) {
            document.getElementById('modalTitle').innerText = 'Edit Admin';
            document.getElementById('admin_id').value = a.id;
            document.getElementById('admin_name').value = a.name;
            document.getElementById('admin_username').value = a.username;
            document.getElementById('admin_email').value = a.email;
            document.getElementById('admin_password').value = '';
            document.getElementById('admin_role').value = a.role || 'admin';
            modal.classList.remove('hidden');
        }
    </script>
    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8">
        <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a>
    </footer>
</body>
</html>
