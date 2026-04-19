<?php
require_once '../includes/db_connect.php';
ensure_session_started();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// ─── Helper: resolve the upload root ───────────────────────────────────────
function upload_root(): string {
    // HEAD branch uses public_html; fall back to hamza.fresh-factor.com
    $primary = realpath(__DIR__ . '/../public_html');
    if ($primary !== false && is_dir($primary)) return rtrim($primary, '/\\');
    $fallback = realpath(__DIR__ . '/../hamza.fresh-factor.com');
    if ($fallback !== false && is_dir($fallback)) return rtrim($fallback, '/\\');
    // last resort: construct the path even if it doesn't exist yet
    return __DIR__ . '/../public_html';
}

// ─── Helper: generate a safe, unique filename ───────────────────────────────
function build_safe_name(string $originalName, string $dir): string {
    $ext  = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    $base = pathinfo($originalName, PATHINFO_FILENAME);
    $base = strtolower(trim($base));
    $base = preg_replace('/[^a-z0-9\-_]+/', '-', $base);
    $base = trim($base, '-');
    if ($base === '') $base = 'image';

    $candidate = $base . '.' . $ext;
    $counter   = 1;
    while (file_exists($dir . DIRECTORY_SEPARATOR . $candidate)) {
        $candidate = $base . '-' . $counter . '.' . $ext;
        $counter++;
    }
    return $candidate;
}

// ─── Helper: build the public URL for a relative asset path ────────────────
function img_url(string $relativePath): string {
    if ($relativePath === '') return '';
    if (preg_match('#^https?://#i', $relativePath)) return $relativePath;
    $relativePath = ltrim($relativePath, '/');

    // Prefer BASE_URL (HEAD branch) then fall back to hamza subdomain
    if (defined('BASE_URL') && BASE_URL !== '/' && BASE_URL !== '') {
        return rtrim(BASE_URL, '/') . '/' . $relativePath;
    }
    return 'https://hamza.fresh-factor.com/' . $relativePath;
}

// ─── Allowed image extensions ───────────────────────────────────────────────
const ALLOWED_EXT = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
const MAX_SIZE_MB  = 5;

// ─── Sub-directories that hold images; key = human label, value = subfolder ─
const IMAGE_DIRS = [
    'uploads'    => 'assets/uploads',
    'products'   => 'assets/products',
    'farms'      => 'assets/farms',
    'categories' => 'assets/categories',
];

$success_msgs = [];
$error_msgs   = [];
$images       = [];
$categories   = [];
$farms        = [];
$products     = [];

// ─── Handle: Delete single image ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image'])) {
    $rel = trim($_POST['image_path'] ?? '');
    if ($rel !== '') {
        $root    = upload_root();
        $absPath = $root . DIRECTORY_SEPARATOR . ltrim($rel, '/\\');
        // Basic security: must stay inside upload_root
        $realAbs  = realpath($absPath);
        $realRoot = realpath($root);
        if ($realAbs && $realRoot && str_starts_with($realAbs, $realRoot) && is_file($realAbs)) {
            if (unlink($realAbs)) {
                $success_msgs[] = "Image deleted: " . htmlspecialchars(basename($rel));
            } else {
                $error_msgs[] = "Could not delete: " . htmlspecialchars(basename($rel));
            }
        } else {
            $error_msgs[] = "Invalid file path.";
        }
    }
}

// ─── Handle: Multi-file upload ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_images'])) {
    $upload_sub = $_POST['upload_folder'] ?? 'uploads';
    if (!array_key_exists($upload_sub, IMAGE_DIRS)) $upload_sub = 'uploads';
    $rel_dir    = IMAGE_DIRS[$upload_sub];              // e.g. assets/uploads
    $abs_dir    = upload_root() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel_dir);

    if (!is_dir($abs_dir)) {
        mkdir($abs_dir, 0755, true);
    }

    $files = $_FILES['image_files'] ?? [];
    // Normalise: PHP wraps multiple files in a specific structure
    $count = is_array($files['name'] ?? null) ? count($files['name']) : 0;

    if ($count === 0) {
        $error_msgs[] = "Please select at least one image to upload.";
    } else {
        $uploaded = 0;
        for ($i = 0; $i < $count; $i++) {
            $err  = $files['error'][$i]  ?? UPLOAD_ERR_NO_FILE;
            $name = $files['name'][$i]   ?? '';
            $tmp  = $files['tmp_name'][$i] ?? '';
            $size = $files['size'][$i]   ?? 0;

            if ($err !== UPLOAD_ERR_OK || $name === '') continue;

            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!in_array($ext, ALLOWED_EXT, true)) {
                $error_msgs[] = "Skipped &ldquo;{$name}&rdquo;: unsupported file type.";
                continue;
            }
            if ($size > MAX_SIZE_MB * 1024 * 1024) {
                $error_msgs[] = "Skipped &ldquo;{$name}&rdquo;: exceeds " . MAX_SIZE_MB . "MB limit.";
                continue;
            }
            if (!is_uploaded_file($tmp)) {
                $error_msgs[] = "Skipped &ldquo;{$name}&rdquo;: invalid upload.";
                continue;
            }

            $safe_name   = build_safe_name($name, $abs_dir);
            $target_path = $abs_dir . DIRECTORY_SEPARATOR . $safe_name;

            if (move_uploaded_file($tmp, $target_path)) {
                $uploaded++;
                $success_msgs[] = "Uploaded: " . htmlspecialchars($safe_name);
            } else {
                $error_msgs[] = "Failed to save &ldquo;{$name}&rdquo;.";
            }
        }
        if ($uploaded > 0) {
            array_unshift($success_msgs, "{$uploaded} image(s) uploaded successfully to <em>{$rel_dir}</em>.");
        }
    }
}

// ─── Handle: Assign image to entity ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_image'])) {
    try {
        $image_path  = trim($_POST['image_path']  ?? '');
        $entity_type = trim($_POST['entity_type'] ?? '');
        $entity_id   = (int)($_POST['entity_id']  ?? 0);

        if ($image_path === '' || $entity_id <= 0) {
            throw new Exception('Please select a valid image and target entity.');
        }

        $tableMap = [
            'farm'     => ['table' => 'farms',      'col' => 'image'],
            'category' => ['table' => 'categories', 'col' => 'image'],
            'product'  => ['table' => 'products',   'col' => 'image_url'],
        ];

        if (!isset($tableMap[$entity_type])) {
            throw new Exception('Invalid entity type selected.');
        }

        $t    = $tableMap[$entity_type];
        $stmt = $pdo->prepare("UPDATE {$t['table']} SET {$t['col']} = ? WHERE id = ?");
        $stmt->execute([$image_path, $entity_id]);
        $success_msgs[] = "Image assigned to " . ucfirst($entity_type) . " #{$entity_id} successfully!";
    } catch (Exception $e) {
        $error_msgs[] = "Error: " . $e->getMessage();
    }
}

// ─── Load DB records ─────────────────────────────────────────────────────────
try {
    $categories = $pdo->query("SELECT id, name, image FROM categories ORDER BY name ASC")->fetchAll();
    $farms      = $pdo->query("SELECT id, name, image FROM farms      ORDER BY name ASC")->fetchAll();
    $products   = $pdo->query("SELECT id, name, image_url FROM products ORDER BY name ASC")->fetchAll();
} catch (Exception $e) {
    $error_msgs[] = "Database error: " . $e->getMessage();
}

// ─── Build a lookup: relative path → list of entities that use it ───────────
$image_usage = [];  // ['assets/farms/foo.jpg'] => [['type'=>'farm','id'=>1,'name'=>'Farm X'], ...]
foreach ($farms as $r) {
    $p = trim($r['image'] ?? '');
    if ($p !== '') $image_usage[$p][] = ['type' => 'farm', 'id' => $r['id'], 'name' => $r['name']];
}
foreach ($categories as $r) {
    $p = trim($r['image'] ?? '');
    if ($p !== '') $image_usage[$p][] = ['type' => 'category', 'id' => $r['id'], 'name' => $r['name']];
}
foreach ($products as $r) {
    $p = trim($r['image_url'] ?? '');
    if ($p !== '') $image_usage[$p][] = ['type' => 'product', 'id' => $r['id'], 'name' => $r['name']];
}

// ─── Scan ALL image directories ──────────────────────────────────────────────
$root = upload_root();
foreach (IMAGE_DIRS as $type_key => $rel_dir) {
    $abs_dir = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel_dir);
    if (!is_dir($abs_dir)) continue;

    $files = scandir($abs_dir);
    foreach ($files as $file) {
        if ($file === '.' || $file === '..') continue;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!in_array($ext, ALLOWED_EXT, true)) continue;
        if (!is_file($abs_dir . DIRECTORY_SEPARATOR . $file)) continue;

        $rel_path = $rel_dir . '/' . $file;   // e.g. assets/uploads/foo.jpg
        $full_abs = $abs_dir . DIRECTORY_SEPARATOR . $file;

        $images[] = [
            'name'     => $file,
            'path'     => $rel_path,
            'type'     => $type_key,
            'size'     => filesize($full_abs),
            'modified' => filemtime($full_abs),
            'url'      => img_url($rel_path),
            'usage'    => $image_usage[$rel_path] ?? [],
        ];
    }
}

// Sort newest first
usort($images, fn($a, $b) => $b['modified'] - $a['modified']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Image Manager - Fresh-Factor Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f8f9fa; }
        .sidebar { background-color: #1B5E20; color: white; height: 100vh; position: fixed; width: 260px; z-index: 40; transition: transform 0.3s; overflow-y: auto; }
        .main-content { margin-left: 260px; padding: 2rem; transition: margin 0.3s; }
        .nav-link { display: flex; align-items: center; padding: 0.75rem 1.5rem; transition: all 0.3s; border-left: 4px solid transparent; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.1); border-left-color: #43A047; }
        @media (max-width: 768px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.open { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }

        /* Drop zone */
        #dropZone { border: 2px dashed #43A047; transition: background 0.2s, border-color 0.2s; cursor: pointer; }
        #dropZone.drag-over { background: #f0fff0; border-color: #1B5E20; }

        /* Image grid */
        .img-card { transition: box-shadow 0.2s, transform 0.2s; }
        .img-card:hover { box-shadow: 0 8px 25px rgba(0,0,0,0.15); transform: translateY(-2px); }

        /* Lightbox */
        #lightbox { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.85); z-index: 1000; align-items: center; justify-content: center; }
        #lightbox.active { display: flex; }
        #lightboxImg { max-width: 90vw; max-height: 85vh; border-radius: 8px; box-shadow: 0 0 40px rgba(0,0,0,0.6); }

        /* Type badge colours */
        .badge-uploads    { background:#dbeafe; color:#1d4ed8; }
        .badge-products   { background:#dcfce7; color:#15803d; }
        .badge-farms      { background:#fef9c3; color:#854d0e; }
        .badge-categories { background:#fce7f3; color:#9d174d; }

        /* Usage pill */
        .usage-farm     { background:#fef3c7; color:#92400e; }
        .usage-category { background:#ede9fe; color:#5b21b6; }
        .usage-product  { background:#dcfce7; color:#166534; }

        /* Scrollbar */
        ::-webkit-scrollbar { width:6px; }
        ::-webkit-scrollbar-thumb { background:#43A047; border-radius:3px; }
    </style>
</head>
<body>

<!-- Sidebar -->
<div id="adminSidebar" class="sidebar">
    <div class="p-6 text-center">
        <h1 class="text-2xl font-bold">Fresh-Factor</h1>
        <p class="text-xs text-green-300">ADMIN PANEL</p>
    </div>
    <nav class="mt-2 flex flex-col">
        <a href="dashboard.php"    class="nav-link"><i class="fas fa-home          mr-3 w-5"></i> Dashboard</a>
        <a href="products.php"     class="nav-link"><i class="fas fa-box           mr-3 w-5"></i> Products</a>
        <a href="categories.php"   class="nav-link"><i class="fas fa-list          mr-3 w-5"></i> Categories</a>
        <a href="farms.php"        class="nav-link"><i class="fas fa-tractor       mr-3 w-5"></i> Farms</a>
        <a href="orders.php"       class="nav-link"><i class="fas fa-shopping-cart mr-3 w-5"></i> Orders</a>
        <a href="customers.php"    class="nav-link"><i class="fas fa-users         mr-3 w-5"></i> Customers</a>
        <a href="image_manager.php" class="nav-link active"><i class="fas fa-images mr-3 w-5"></i> Image Manager</a>
        <a href="admins.php"       class="nav-link"><i class="fas fa-user-shield   mr-3 w-5"></i> Admins</a>
        <a href="settings.php"     class="nav-link"><i class="fas fa-cog           mr-3 w-5"></i> Settings</a>
        <a href="logout.php"       class="nav-link mt-4 text-red-300"><i class="fas fa-sign-out-alt mr-3 w-5"></i> Logout</a>
    </nav>
</div>

<!-- Main Content -->
<div class="main-content">
    <!-- Header -->
    <header class="flex items-center justify-between mb-8 flex-wrap gap-4">
        <div class="flex items-center gap-3">
            <button class="md:hidden text-gray-600 hover:text-[#1B5E20]"
                    onclick="document.getElementById('adminSidebar').classList.toggle('open')">
                <i class="fas fa-bars text-xl"></i>
            </button>
            <div>
                <h1 class="text-3xl font-bold text-gray-800">Image Manager</h1>
                <p class="text-gray-500 text-sm">All site images — upload, preview, assign & delete</p>
            </div>
        </div>
        <div class="flex items-center gap-3">
            <span class="px-4 py-1.5 bg-green-100 text-green-700 rounded-full text-sm font-medium">
                <i class="fas fa-images mr-1"></i>
                <?php echo count($images); ?> images total
            </span>
        </div>
    </header>

    <!-- Flash messages -->
    <?php if ($success_msgs): ?>
        <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-800 rounded-xl space-y-1">
            <?php foreach ($success_msgs as $m): ?>
                <p><i class="fas fa-check-circle mr-2"></i><?php echo $m; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
    <?php if ($error_msgs): ?>
        <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-800 rounded-xl space-y-1">
            <?php foreach ($error_msgs as $m): ?>
                <p><i class="fas fa-exclamation-circle mr-2"></i><?php echo $m; ?></p>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- ── UPLOAD PANEL ─────────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-5">
            <i class="fas fa-cloud-upload-alt text-[#43A047] mr-2"></i>
            Upload Images
        </h3>
        <form method="POST" enctype="multipart/form-data" id="uploadForm">
            <!-- Drop zone -->
            <div id="dropZone"
                 class="rounded-xl p-10 text-center mb-4"
                 onclick="document.getElementById('imageFilesInput').click()">
                <i class="fas fa-images text-5xl text-green-300 mb-3"></i>
                <p class="text-gray-500 font-medium">Drag &amp; drop images here, or <span class="text-[#1B5E20] font-semibold underline cursor-pointer">browse</span></p>
                <p class="text-xs text-gray-400 mt-1">JPG · PNG · WebP · GIF · SVG &nbsp;|&nbsp; Max <?php echo MAX_SIZE_MB; ?>MB each &nbsp;|&nbsp; Multiple files allowed</p>
                <input type="file" id="imageFilesInput" name="image_files[]"
                       accept="image/*" multiple class="hidden"
                       onchange="showFilePreview(this.files)">
            </div>

            <!-- File preview list -->
            <div id="filePreviewList" class="flex flex-wrap gap-3 mb-4 hidden"></div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Upload Folder</label>
                    <select name="upload_folder" class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047] text-sm">
                        <?php foreach (IMAGE_DIRS as $key => $dir): ?>
                            <option value="<?php echo $key; ?>"><?php echo ucfirst($key); ?> (<?php echo $dir; ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" name="upload_images"
                        class="px-6 py-3 bg-[#1B5E20] text-white rounded-xl hover:bg-[#43A047] transition font-medium flex items-center justify-center gap-2">
                    <i class="fas fa-upload"></i> Upload Selected Images
                </button>
            </div>
        </form>
    </div>

    <!-- ── ASSIGN IMAGE PANEL ────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
        <h3 class="text-lg font-semibold text-gray-800 mb-5">
            <i class="fas fa-link text-[#43A047] mr-2"></i>
            Assign Image to Entity
        </h3>
        <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
            <input type="hidden" name="assign_image" value="1">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Image</label>
                <select name="image_path" id="assignImagePath"
                        class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047] text-sm">
                    <option value="">— Select image —</option>
                    <?php foreach ($images as $img): ?>
                        <option value="<?php echo htmlspecialchars($img['path']); ?>">
                            <?php echo htmlspecialchars($img['name']); ?> (<?php echo htmlspecialchars($img['type']); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Type</label>
                <select name="entity_type" id="entityType" onchange="populateEntities()"
                        class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047] text-sm">
                    <option value="farm">Farm</option>
                    <option value="category">Category</option>
                    <option value="product">Product</option>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Target</label>
                <select name="entity_id" id="entityId"
                        class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047] text-sm"></select>
            </div>
            <button type="submit"
                    class="px-6 py-2.5 bg-[#1B5E20] text-white rounded-xl hover:bg-[#43A047] transition font-medium flex items-center justify-center gap-2">
                <i class="fas fa-link"></i> Assign
            </button>
        </form>
    </div>

    <!-- ── FILTER BAR ────────────────────────────────────────────────────── -->
    <div class="bg-white rounded-2xl shadow-sm p-4 mb-6 flex flex-wrap gap-3 items-center">
        <div class="relative flex-1 min-w-[200px]">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="text" id="searchInput" placeholder="Search by filename…"
                   oninput="filterImages()"
                   class="w-full pl-9 pr-4 py-2 border rounded-xl text-sm focus:ring-2 focus:ring-[#43A047]">
        </div>
        <div class="flex flex-wrap gap-2">
            <button onclick="filterByType('all')"     class="filter-btn active-filter px-4 py-1.5 rounded-full text-sm font-medium border">All</button>
            <?php foreach (IMAGE_DIRS as $key => $dir): ?>
                <button onclick="filterByType('<?php echo $key; ?>')"
                        class="filter-btn px-4 py-1.5 rounded-full text-sm font-medium border capitalize"><?php echo ucfirst($key); ?></button>
            <?php endforeach; ?>
            <button onclick="filterByType('used')"   class="filter-btn px-4 py-1.5 rounded-full text-sm font-medium border">In Use</button>
            <button onclick="filterByType('unused')" class="filter-btn px-4 py-1.5 rounded-full text-sm font-medium border">Unused</button>
        </div>
        <div class="flex items-center gap-2 ml-auto text-sm text-gray-500">
            <span id="visibleCount"><?php echo count($images); ?></span> shown
        </div>
    </div>

    <!-- ── IMAGE GRID ─────────────────────────────────────────────────────── -->
    <div id="imageGrid" class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-5">
        <?php if (empty($images)): ?>
            <div class="col-span-full text-center py-16 text-gray-400">
                <i class="fas fa-images text-6xl mb-4 block opacity-30"></i>
                <p class="text-xl font-semibold mb-1">No images found</p>
                <p class="text-sm">Upload your first image using the panel above.</p>
            </div>
        <?php else: ?>
            <?php foreach ($images as $img): ?>
                <?php
                    $usageHtml = '';
                    foreach ($img['usage'] as $u) {
                        $cls = 'usage-' . htmlspecialchars($u['type']);
                        $usageHtml .= '<span class="' . $cls . ' text-[10px] font-semibold px-1.5 py-0.5 rounded-full">'
                            . ucfirst($u['type']) . ': ' . htmlspecialchars(mb_strimwidth($u['name'], 0, 18, '…'))
                            . '</span>';
                    }
                ?>
                <div class="img-card border rounded-xl overflow-hidden bg-white group relative"
                     data-type="<?php echo htmlspecialchars($img['type']); ?>"
                     data-name="<?php echo strtolower(htmlspecialchars($img['name'])); ?>"
                     data-used="<?php echo empty($img['usage']) ? '0' : '1'; ?>">

                    <!-- Image thumbnail (click to open lightbox) -->
                    <div class="aspect-square bg-gray-100 relative overflow-hidden cursor-zoom-in"
                         onclick="openLightbox('<?php echo htmlspecialchars($img['url'], ENT_QUOTES); ?>','<?php echo htmlspecialchars($img['name'], ENT_QUOTES); ?>')">
                        <img src="<?php echo htmlspecialchars($img['url']); ?>"
                             loading="lazy"
                             onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'120\' height=\'120\'%3E%3Crect width=\'120\' height=\'120\' fill=\'%23eee\'/%3E%3Ctext x=\'50%25\' y=\'50%25\' font-size=\'12\' text-anchor=\'middle\' dy=\'.3em\' fill=\'%23aaa\'%3ENo preview%3C/text%3E%3C/svg%3E'"
                             class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                             alt="<?php echo htmlspecialchars($img['name']); ?>">

                        <!-- Type badge -->
                        <span class="absolute top-2 left-2 badge-<?php echo htmlspecialchars($img['type']); ?> text-[10px] font-bold px-2 py-0.5 rounded-full capitalize">
                            <?php echo htmlspecialchars($img['type']); ?>
                        </span>

                        <!-- Hover overlay -->
                        <div class="absolute inset-0 bg-black bg-opacity-0 group-hover:bg-opacity-40 transition flex items-center justify-center gap-2 opacity-0 group-hover:opacity-100">
                            <button type="button"
                                    onclick="event.stopPropagation(); copyPath('<?php echo htmlspecialchars($img['path'], ENT_QUOTES); ?>')"
                                    title="Copy path"
                                    class="bg-white text-gray-700 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition">
                                <i class="fas fa-copy text-xs"></i>
                            </button>
                            <a href="<?php echo htmlspecialchars($img['url']); ?>" target="_blank"
                               onclick="event.stopPropagation()"
                               title="Open in new tab"
                               class="bg-white text-gray-700 w-8 h-8 rounded-full flex items-center justify-center hover:bg-gray-100 transition">
                                <i class="fas fa-external-link-alt text-xs"></i>
                            </a>
                        </div>
                    </div>

                    <!-- Card body -->
                    <div class="p-3">
                        <p class="text-xs font-semibold text-gray-800 truncate mb-1"
                           title="<?php echo htmlspecialchars($img['name']); ?>">
                            <?php echo htmlspecialchars($img['name']); ?>
                        </p>
                        <p class="text-[10px] text-gray-400 mb-2">
                            <?php echo number_format($img['size'] / 1024, 1); ?> KB &nbsp;·&nbsp;
                            <?php echo date('d M Y', $img['modified']); ?>
                        </p>

                        <!-- Usage badges -->
                        <?php if (!empty($img['usage'])): ?>
                            <div class="flex flex-wrap gap-1 mb-2"><?php echo $usageHtml; ?></div>
                        <?php else: ?>
                            <span class="text-[10px] text-gray-400 italic">Not assigned</span>
                        <?php endif; ?>

                        <!-- Actions -->
                        <div class="flex items-center justify-between mt-2 pt-2 border-t">
                            <button type="button"
                                    onclick="copyPath('<?php echo htmlspecialchars($img['path'], ENT_QUOTES); ?>')"
                                    class="text-[#1B5E20] hover:text-[#43A047] text-xs flex items-center gap-1">
                                <i class="fas fa-copy"></i> Copy
                            </button>
                            <form method="POST" class="inline"
                                  onsubmit="return confirm('Delete <?php echo htmlspecialchars(addslashes($img['name'])); ?>? This cannot be undone.')">
                                <input type="hidden" name="image_path" value="<?php echo htmlspecialchars($img['path']); ?>">
                                <button type="submit" name="delete_image"
                                        class="text-red-400 hover:text-red-600 text-xs flex items-center gap-1">
                                    <i class="fas fa-trash"></i> Delete
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- No results placeholder (hidden by default) -->
    <div id="noResults" class="hidden text-center py-16 text-gray-400">
        <i class="fas fa-search text-5xl mb-3 block opacity-30"></i>
        <p class="text-lg font-semibold">No images match your filter</p>
    </div>
</div>

<!-- ── LIGHTBOX ──────────────────────────────────────────────────────────── -->
<div id="lightbox" onclick="closeLightbox()">
    <div class="relative" onclick="event.stopPropagation()">
        <img id="lightboxImg" src="" alt="">
        <p id="lightboxCaption" class="text-center text-white text-sm mt-3"></p>
        <button onclick="closeLightbox()"
                class="absolute -top-4 -right-4 bg-white text-gray-700 w-8 h-8 rounded-full flex items-center justify-center shadow hover:bg-red-100">
            <i class="fas fa-times"></i>
        </button>
    </div>
</div>

<!-- ── TOAST ─────────────────────────────────────────────────────────────── -->
<div id="toast" class="fixed bottom-5 right-5 z-[2000] opacity-0 transition-opacity duration-300 pointer-events-none">
    <div class="bg-[#1B5E20] text-white px-5 py-3 rounded-xl shadow-lg flex items-center gap-3">
        <i class="fas fa-check-circle"></i>
        <span id="toastMsg">Copied!</span>
    </div>
</div>

<footer class="text-center py-5 text-sm text-gray-500 border-t mt-10 ml-[260px]">
    <a href="https://wa.me/923011203538?text=Hey%20Hamza%20Amin%20!%20I%20need%20a%20quotation%20for%20website%20development%20"
       target="_blank" rel="noopener"
       class="text-[#1B5E20] font-semibold hover:text-[#43A047]"
       style="text-shadow:0 0 8px rgba(67,160,71,0.4);">
        Developed by Hamza Amin Afridi
    </a>
</footer>

<script>
/* ── Entity data injected from PHP ── */
const entityData = {
    farm:     <?php echo json_encode($farms,      JSON_UNESCAPED_UNICODE); ?>,
    category: <?php echo json_encode($categories, JSON_UNESCAPED_UNICODE); ?>,
    product:  <?php echo json_encode($products,   JSON_UNESCAPED_UNICODE); ?>
};

/* ── Populate entity dropdown ── */
function populateEntities() {
    const type   = document.getElementById('entityType').value;
    const sel    = document.getElementById('entityId');
    const items  = entityData[type] || [];
    sel.innerHTML = '';
    if (items.length === 0) {
        sel.innerHTML = '<option value="">No entries</option>';
        return;
    }
    for (const item of items) {
        const o = document.createElement('option');
        o.value       = item.id;
        o.textContent = item.name;
        sel.appendChild(o);
    }
}
populateEntities();

/* ── Copy path to clipboard ── */
function copyPath(path) {
    navigator.clipboard.writeText(path).then(() => showToast('Path copied: ' + path));
}

/* ── Toast helper ── */
function showToast(msg) {
    const t = document.getElementById('toast');
    document.getElementById('toastMsg').textContent = msg;
    t.classList.remove('opacity-0');
    t.classList.add('opacity-100');
    setTimeout(() => { t.classList.remove('opacity-100'); t.classList.add('opacity-0'); }, 3000);
}

/* ── Lightbox ── */
function openLightbox(url, name) {
    document.getElementById('lightboxImg').src          = url;
    document.getElementById('lightboxCaption').textContent = name;
    document.getElementById('lightbox').classList.add('active');
}
function closeLightbox() {
    document.getElementById('lightbox').classList.remove('active');
    document.getElementById('lightboxImg').src = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') closeLightbox(); });

/* ── Drag-and-drop upload ── */
const dropZone = document.getElementById('dropZone');
dropZone.addEventListener('dragover',  e => { e.preventDefault(); dropZone.classList.add('drag-over'); });
dropZone.addEventListener('dragleave', ()=> dropZone.classList.remove('drag-over'));
dropZone.addEventListener('drop', e => {
    e.preventDefault();
    dropZone.classList.remove('drag-over');
    const input = document.getElementById('imageFilesInput');
    // Create a DataTransfer to merge dragged files into the input
    const dt = new DataTransfer();
    for (const f of e.dataTransfer.files) dt.items.add(f);
    input.files = dt.files;
    showFilePreview(input.files);
});

/* ── Preview selected files ── */
function showFilePreview(files) {
    const container = document.getElementById('filePreviewList');
    container.innerHTML = '';
    if (!files || files.length === 0) { container.classList.add('hidden'); return; }
    container.classList.remove('hidden');
    Array.from(files).forEach(file => {
        const reader = new FileReader();
        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-20 h-20 rounded-lg overflow-hidden border shadow-sm bg-gray-100 flex-shrink-0';
        const img = document.createElement('img');
        img.className = 'w-full h-full object-cover';
        img.alt = file.name;
        reader.onload = e => img.src = e.target.result;
        reader.readAsDataURL(file);
        const label = document.createElement('div');
        label.className = 'absolute bottom-0 left-0 right-0 bg-black bg-opacity-50 text-white text-[9px] px-1 py-0.5 truncate';
        label.textContent = file.name;
        wrapper.appendChild(img);
        wrapper.appendChild(label);
        container.appendChild(wrapper);
    });
}

/* ── Filter helpers ── */
let currentType = 'all';

function filterByType(type) {
    currentType = type;
    // Update button styles
    document.querySelectorAll('.filter-btn').forEach(btn => {
        const isActive = btn.getAttribute('onclick') && btn.getAttribute('onclick').includes(`'${type}'`);
        btn.classList.toggle('active-filter', isActive);
        btn.classList.toggle('bg-[#1B5E20]', isActive);
        btn.classList.toggle('text-white', isActive);
        btn.classList.toggle('border-[#1B5E20]', isActive);
    });
    applyFilters();
}

function filterImages() { applyFilters(); }

function applyFilters() {
    const query   = document.getElementById('searchInput').value.toLowerCase();
    const cards   = document.querySelectorAll('#imageGrid .img-card');
    let visible   = 0;

    cards.forEach(card => {
        const name  = card.dataset.name  || '';
        const type  = card.dataset.type  || '';
        const used  = card.dataset.used  || '0';

        const matchSearch = query === '' || name.includes(query);
        let   matchType   = true;

        if (currentType === 'all')    matchType = true;
        else if (currentType === 'used')   matchType = used === '1';
        else if (currentType === 'unused') matchType = used === '0';
        else                          matchType = type === currentType;

        const show = matchSearch && matchType;
        card.style.display = show ? '' : 'none';
        if (show) visible++;
    });

    document.getElementById('visibleCount').textContent = visible;
    document.getElementById('noResults').classList.toggle('hidden', visible > 0);
}

/* ── Initialise active filter style ── */
document.querySelectorAll('.filter-btn').forEach(btn => {
    if (btn.textContent.trim() === 'All') {
        btn.classList.add('active-filter', 'bg-[#1B5E20]', 'text-white', 'border-[#1B5E20]');
    }
});
</script>
</body>
</html>
