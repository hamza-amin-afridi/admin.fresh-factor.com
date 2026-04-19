<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$success = "";
$error = "";
$log_content = "";

function ensure_settings_table(PDO $pdo) {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS settings (
            id INT AUTO_INCREMENT PRIMARY KEY,
            setting_key VARCHAR(191) NOT NULL UNIQUE,
            setting_value TEXT NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
}

function set_setting(PDO $pdo, $key, $value) {
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([$key, $value]);
}

function get_all_settings(PDO $pdo) {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $rows = $stmt->fetchAll();
    $result = [];
    foreach ($rows as $row) {
        $result[$row['setting_key']] = $row['setting_value'];
    }
    return $result;
}

function remove_files_in_dir($dir) {
    $removed = 0;
    if (!is_dir($dir)) return 0;
    $items = @scandir($dir);
    if (!is_array($items)) return 0;
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;
        $path = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $item;
        if (is_file($path) && @unlink($path)) {
            $removed++;
        }
    }
    return $removed;
}

try {
    ensure_settings_table($pdo);
} catch (Exception $e) {
    $error = "Database error: " . $e->getMessage();
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    try {
        $site_name = trim($_POST['site_name'] ?? '');
        $site_email = trim($_POST['site_email'] ?? '');
        $site_phone = trim($_POST['site_phone'] ?? '');
        $site_address = trim($_POST['site_address'] ?? '');
        $site_description = trim($_POST['site_description'] ?? '');
        
        if (empty($site_name)) {
            throw new Exception("Site name is required");
        }
        
<<<<<<< HEAD
        // Handle Site Logo Upload
        if (!empty($_FILES['site_logo_file']['name']) && $_FILES['site_logo_file']['error'] === UPLOAD_ERR_OK) {
            $frontendRoot = realpath(__DIR__ . '/../public_html');
            $target_dir = $frontendRoot 
                ? (__DIR__ . '/../public_html/assets/')
                : (rtrim($frontendRoot, '/\\') . '/assets/');
            
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['site_logo_file']['name'], PATHINFO_EXTENSION));
            // Basic extension check for images
            if (in_array($file_extension, ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'])) {
                $file_name = 'logo_' . time() . '.' . $file_extension;
                $target_path = $target_dir . $file_name;
                
                if (move_uploaded_file($_FILES['site_logo_file']['tmp_name'], $target_path)) {
                    set_setting($pdo, 'site_logo', 'assets/' . $file_name);
                } else {
                    throw new Exception("Failed to upload site logo");
                }
            } else {
                throw new Exception("Invalid logo image format");
            }
        }

=======
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
        set_setting($pdo, 'site_name', $site_name);
        set_setting($pdo, 'site_email', $site_email);
        set_setting($pdo, 'site_phone', $site_phone);
        set_setting($pdo, 'site_address', $site_address);
        set_setting($pdo, 'site_description', $site_description);
        $success = "Settings updated successfully!";
        
    } catch (Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['backup_database'])) {
    try {
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        $sql = "-- Fresh-Factor backup\n-- Generated: " . date('Y-m-d H:i:s') . "\n\n";
        foreach ($tables as $table) {
            $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
            $sql .= "DROP TABLE IF EXISTS `$table`;\n";
            $sql .= ($create['Create Table'] ?? '') . ";\n\n";
            $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($rows as $row) {
                $columns = array_map(function ($col) { return "`$col`"; }, array_keys($row));
                $values = array_map(function ($v) use ($pdo) { return $v === null ? 'NULL' : $pdo->quote((string)$v); }, array_values($row));
                $sql .= "INSERT INTO `$table` (" . implode(', ', $columns) . ") VALUES (" . implode(', ', $values) . ");\n";
            }
            $sql .= "\n";
        }
        header('Content-Type: application/sql');
        header('Content-Disposition: attachment; filename="fresh-factor-backup-' . date('Ymd-His') . '.sql"');
        echo $sql;
        exit();
    } catch (Exception $e) {
        $error = "Backup failed: " . $e->getMessage();
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['clear_cache'])) {
    $removed = 0;
    $removed += remove_files_in_dir(__DIR__ . '/../cache');
<<<<<<< HEAD
    $removed += remove_files_in_dir(__DIR__ . '/../public_html/cache');
    $removed += remove_files_in_dir(__DIR__ . '/../public_html/assets/cache');
=======
    $removed += remove_files_in_dir(__DIR__ . '/../hamza.fresh-factor.com/cache');
    $removed += remove_files_in_dir(__DIR__ . '/../hamza.fresh-factor.com/assets/cache');
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
    $success = "Cache cleared. Removed $removed file(s).";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['view_logs'])) {
    $logFile = ini_get('error_log');
    if (is_string($logFile) && $logFile !== '' && file_exists($logFile)) {
        $log_content = (string)file_get_contents($logFile);
        $lines = preg_split("/\r\n|\n|\r/", $log_content);
        $log_content = implode("\n", array_slice($lines, -200));
    } else {
        $log_content = "No readable PHP error log configured on server.";
    }
}

$settings = [
    'site_name' => 'Fresh-Factor',
    'site_email' => 'info@fresh-factor.com',
    'site_phone' => '+966 50 123 4567',
    'site_address' => 'Riyadh, Saudi Arabia',
    'site_description' => 'Premium organic farm products delivered fresh to your door'
];
try {
    $dbSettings = get_all_settings($pdo);
    $settings = array_merge($settings, $dbSettings);
} catch (Exception $e) {
    if ($error === '') {
        $error = "Settings load error: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Fresh-Factor Admin</title>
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
            <a href="admins.php" class="nav-link"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link active"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-auto text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </div>

    <div class="main-content">
        <header class="mb-8">
            <h1 class="text-3xl font-bold text-gray-800">Settings</h1>
            <p class="text-gray-600">Configure your website settings</p>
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

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- General Settings -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-6">General Settings</h3>
<<<<<<< HEAD
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <input type="hidden" name="update_settings" value="1">
                    
                    <div class="mb-4">
                        <label class="block text-sm font-medium text-gray-700 mb-2">Site Logo</label>
                        <?php if (!empty($settings['site_logo'])): ?>
                            <div class="mb-4">
                                <img src="<?php echo ASSETS_BASE; ?>/<?php echo htmlspecialchars($settings['site_logo']); ?>" 
                                     class="h-16 object-contain rounded border bg-gray-50" alt="Site Logo">
                            </div>
                        <?php endif; ?>
                        <input type="file" name="site_logo_file" accept="image/*" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    </div>

=======
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="update_settings" value="1">
                    
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Site Name</label>
                        <input type="text" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required
                               class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Site Email</label>
                        <input type="email" name="site_email" value="<?php echo htmlspecialchars($settings['site_email']); ?>"
                               class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Site Phone</label>
                        <input type="tel" name="site_phone" value="<?php echo htmlspecialchars($settings['site_phone']); ?>"
                               class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Site Address</label>
                        <textarea name="site_address" rows="2" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]"><?php echo htmlspecialchars($settings['site_address']); ?></textarea>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Site Description</label>
                        <textarea name="site_description" rows="3" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]"><?php echo htmlspecialchars($settings['site_description']); ?></textarea>
                    </div>
                    
                    <button type="submit" class="w-full py-3 bg-[#1B5E20] text-white rounded-xl hover:bg-[#43A047] transition font-medium">
                        Save Settings
                    </button>
                </form>
            </div>

            <!-- System Info -->
            <div class="bg-white rounded-2xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-6">System Information</h3>
                <div class="space-y-4">
                    <div class="flex justify-between py-3 border-b">
                        <span class="text-gray-600">PHP Version</span>
                        <span class="font-medium"><?php echo phpversion(); ?></span>
                    </div>
                    <div class="flex justify-between py-3 border-b">
                        <span class="text-gray-600">Server Software</span>
                        <span class="font-medium"><?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?></span>
                    </div>
                    <div class="flex justify-between py-3 border-b">
                        <span class="text-gray-600">Database</span>
                        <span class="font-medium">MySQL</span>
                    </div>
                    <div class="flex justify-between py-3 border-b">
                        <span class="text-gray-600">Admin Panel Version</span>
                        <span class="font-medium">1.0.0</span>
                    </div>
                    <div class="flex justify-between py-3">
                        <span class="text-gray-600">Last Updated</span>
                        <span class="font-medium"><?php echo date('M j, Y'); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Maintenance -->
        <div class="bg-white rounded-2xl shadow-sm p-6 mt-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-6">Maintenance</h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <form method="POST">
                    <input type="hidden" name="backup_database" value="1">
                    <button type="submit" class="w-full py-3 px-4 bg-blue-50 text-blue-700 rounded-xl hover:bg-blue-100 transition">
                    <i class="fas fa-download mr-2"></i> Backup Database
                    </button>
                </form>
                <form method="POST">
                    <input type="hidden" name="clear_cache" value="1">
                    <button type="submit" class="w-full py-3 px-4 bg-green-50 text-green-700 rounded-xl hover:bg-green-100 transition">
                    <i class="fas fa-broom mr-2"></i> Clear Cache
                    </button>
                </form>
                <form method="POST">
                    <input type="hidden" name="view_logs" value="1">
                    <button type="submit" class="w-full py-3 px-4 bg-orange-50 text-orange-700 rounded-xl hover:bg-orange-100 transition">
                    <i class="fas fa-chart-bar mr-2"></i> View Logs
                    </button>
                </form>
            </div>
            <?php if ($log_content !== ""): ?>
                <div class="mt-6">
                    <h4 class="font-semibold text-gray-800 mb-2">Recent Log Output</h4>
                    <pre class="bg-gray-900 text-green-200 text-xs rounded-xl p-4 overflow-auto max-h-96"><?php echo htmlspecialchars($log_content); ?></pre>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <footer class="text-center py-4 text-sm text-gray-500 border-t mt-8">
        <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20" target="_blank" rel="noopener" class="text-[#1B5E20] font-semibold hover:text-[#43A047]" style="text-shadow:0 0 8px rgba(67,160,71,0.4);">Developed by Hamza Amin Afridi</a>
    </footer>
</body>
</html>
