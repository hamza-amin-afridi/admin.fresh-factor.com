<?php
require_once __DIR__ . '/../includes/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = defined('DB_HOST') ? DB_HOST : '';
$dbName = defined('DB_NAME') ? DB_NAME : '';
$dbUser = defined('DB_USER') ? DB_USER : '';
$dbPass = defined('DB_PASS') ? DB_PASS : '';

$result = [
    'connected' => false,
    'error' => '',
    'server_version' => '',
    'current_database' => '',
    'tables' => []
];

$requiredTables = ['admins', 'users', 'products', 'categories', 'farms', 'orders', 'order_items'];

try {
    $dsn = "mysql:host={$host};dbname={$dbName};charset=utf8";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    $result['connected'] = true;
    $result['server_version'] = (string)$pdo->query("SELECT VERSION()")->fetchColumn();
    $result['current_database'] = (string)$pdo->query("SELECT DATABASE()")->fetchColumn();

    foreach ($requiredTables as $table) {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute([$table]);
        $result['tables'][$table] = (bool)$stmt->fetchColumn();
    }
} catch (Exception $e) {
    $result['error'] = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DB Health Check</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 p-6">
    <div class="max-w-4xl mx-auto bg-white rounded-xl shadow p-6">
        <h1 class="text-2xl font-bold text-gray-800 mb-2">Database Health Check</h1>
        <p class="text-sm text-gray-600 mb-6">Use this page to diagnose database connection and schema issues.</p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
            <div class="p-4 rounded-lg border">
                <p class="text-xs text-gray-500 uppercase">DB Host</p>
                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($host); ?></p>
            </div>
            <div class="p-4 rounded-lg border">
                <p class="text-xs text-gray-500 uppercase">DB Name</p>
                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($dbName); ?></p>
            </div>
            <div class="p-4 rounded-lg border">
                <p class="text-xs text-gray-500 uppercase">DB User</p>
                <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($dbUser); ?></p>
            </div>
            <div class="p-4 rounded-lg border">
                <p class="text-xs text-gray-500 uppercase">Connection Status</p>
                <p class="font-semibold <?php echo $result['connected'] ? 'text-green-700' : 'text-red-700'; ?>">
                    <?php echo $result['connected'] ? 'CONNECTED' : 'FAILED'; ?>
                </p>
            </div>
        </div>

        <?php if ($result['connected']): ?>
            <div class="mb-6 p-4 rounded-lg bg-green-50 border border-green-200">
                <p class="text-green-800 font-medium">Connection successful.</p>
                <p class="text-sm text-green-700 mt-1">MySQL Version: <?php echo htmlspecialchars($result['server_version']); ?></p>
                <p class="text-sm text-green-700">Current Database: <?php echo htmlspecialchars($result['current_database']); ?></p>
            </div>

            <h2 class="text-lg font-semibold text-gray-800 mb-3">Required Tables</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <?php foreach ($result['tables'] as $table => $exists): ?>
                    <div class="p-3 rounded-lg border flex items-center justify-between">
                        <span class="font-medium text-gray-800"><?php echo htmlspecialchars($table); ?></span>
                        <span class="text-sm font-semibold <?php echo $exists ? 'text-green-700' : 'text-red-700'; ?>">
                            <?php echo $exists ? 'OK' : 'MISSING'; ?>
                        </span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="p-4 rounded-lg bg-red-50 border border-red-200">
                <p class="text-red-800 font-medium">Connection failed.</p>
                <p class="text-sm text-red-700 mt-1 break-all"><?php echo htmlspecialchars($result['error']); ?></p>
                <p class="text-sm text-red-700 mt-3">
                    Check cPanel MySQL settings: database name, database user, password, and user privileges on this database.
                </p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
