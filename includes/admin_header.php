<?php
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($admin_page_title ?? 'Admin'); ?> - Fresh-Factor Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .admin-sidebar { background-color: #1B5E20; color: white; height: 100vh; position: fixed; width: 260px; z-index: 40; transition: transform 0.3s, margin 0.3s; }
        .admin-main { margin-left: 260px; padding: 1.5rem; transition: margin 0.3s; min-height: 100vh; }
        .nav-link { display: flex; align-items: center; padding: 0.75rem 1.5rem; transition: all 0.3s; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); border-left-color: #43A047; }
        .card { background: white; border-radius: 1rem; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
        @media (max-width: 768px) {
            .admin-sidebar { transform: translateX(-100%); width: 280px; }
            .admin-sidebar.open { transform: translateX(0); }
            .admin-main { margin-left: 0; padding: 1rem; }
            .sidebar-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5); z-index: 30; }
            .sidebar-overlay.open { display: block; }
        }
        .dev-credit { animation: glow 2s ease-in-out infinite alternate; }
        @keyframes glow { from { text-shadow: 0 0 5px rgba(67,160,71,0.5); } to { text-shadow: 0 0 12px rgba(67,160,71,0.9); } }
    </style>
</head>
<body>
    <div id="sidebarOverlay" class="sidebar-overlay" onclick="document.getElementById('adminSidebar').classList.remove('open')"></div>
    <aside id="adminSidebar" class="admin-sidebar flex flex-col">
        <div class="p-6 text-center border-b border-white/10">
            <h1 class="text-2xl font-bold">Fresh-Factor</h1>
            <p class="text-xs text-green-300">ADMIN PANEL</p>
        </div>
        <nav class="mt-6 flex-1 overflow-y-auto">
            <a href="dashboard.php" class="nav-link <?php echo $current_page == 'dashboard.php' ? 'active' : ''; ?>"><i class="fas fa-home mr-3 w-5"></i> Dashboard</a>
            <a href="products.php" class="nav-link <?php echo $current_page == 'products.php' ? 'active' : ''; ?>"><i class="fas fa-box mr-3 w-5"></i> Products</a>
            <a href="categories.php" class="nav-link <?php echo $current_page == 'categories.php' ? 'active' : ''; ?>"><i class="fas fa-list mr-3 w-5"></i> Categories</a>
            <a href="farms.php" class="nav-link <?php echo $current_page == 'farms.php' ? 'active' : ''; ?>"><i class="fas fa-tractor mr-3 w-5"></i> Farms</a>
            <a href="orders.php" class="nav-link <?php echo $current_page == 'orders.php' ? 'active' : ''; ?>"><i class="fas fa-shopping-cart mr-3 w-5"></i> Orders</a>
            <a href="customers.php" class="nav-link <?php echo $current_page == 'customers.php' ? 'active' : ''; ?>"><i class="fas fa-users mr-3 w-5"></i> Customers</a>
            <a href="image_manager.php" class="nav-link <?php echo $current_page == 'image_manager.php' ? 'active' : ''; ?>"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
            <a href="admins.php" class="nav-link <?php echo $current_page == 'admins.php' ? 'active' : ''; ?>"><i class="fas fa-user-shield mr-3 w-5"></i> Admins</a>
            <a href="settings.php" class="nav-link <?php echo $current_page == 'settings.php' ? 'active' : ''; ?>"><i class="fas fa-cog mr-3 w-5"></i> Settings</a>
            <a href="logout.php" class="nav-link mt-4 text-red-300 hover:bg-red-500/20"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
        </nav>
    </aside>
    <div class="admin-main">
        <header class="flex flex-wrap justify-between items-center gap-4 mb-6 pb-4 border-b border-gray-200 bg-white rounded-xl px-4 py-3 shadow-sm">
            <button type="button" class="md:hidden text-gray-600 hover:text-[#1B5E20]" onclick="document.getElementById('adminSidebar').classList.toggle('open'); document.getElementById('sidebarOverlay').classList.toggle('open');" aria-label="Menu">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <h2 class="text-xl md:text-2xl font-semibold text-gray-800"><?php echo htmlspecialchars($admin_page_title ?? 'Dashboard'); ?></h2>
            <div class="flex items-center space-x-3">
                <span class="text-gray-600 text-sm"><strong><?php echo htmlspecialchars($_SESSION['admin_username'] ?? 'Admin'); ?></strong></span>
<<<<<<< HEAD
<img src="<?php echo asset_url(!empty($_SESSION['admin_image']) ? $_SESSION['admin_image'] : 'assets/default_admin.png'); ?>" class="w-10 h-10 rounded-full border-2 border-green-500 object-cover" alt="Admin">
=======
<img src="https://hamza.fresh-factor.com/<?php echo htmlspecialchars(!empty($_SESSION['admin_image']) ? $_SESSION['admin_image'] : 'assets/default_admin.png'); ?>" class="w-10 h-10 rounded-full border-2 border-green-500 object-cover" alt="Admin">
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
            </div>
        </header>
