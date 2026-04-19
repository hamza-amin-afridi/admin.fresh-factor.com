<?php
require_once '../includes/db_connect.php';
<<<<<<< HEAD
ensure_session_started();
=======
session_start();
>>>>>>> c5406669a7175e61c3226e11c7ed0a5704aa0aa2

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

function normalize_asset_path($path) {
    $path = trim((string)$path);
    if ($path === '') return '';
    if (preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) return $path;
    $path = str_replace('\\', '/', $path);
    $path = preg_replace('#^\.{1,2}/#', '', $path);
    $pos = stripos($path, 'assets/');
    if ($pos !== false) {
        $path = substr($path, $pos);
    }
    return ltrim($path, '/');
}

function admin_asset_src($path, $placeholderRelative = 'assets/placeholder.png') {
    $path = normalize_asset_path($path);
    if ($path === '') {
        $path = normalize_asset_path($placeholderRelative);
    }
    if ($path === '' || preg_match('#^https?://#i', $path) || str_starts_with($path, '//')) {
        return $path;
    }
<<<<<<< HEAD
    return '../public_html/' . $path;
=======
<<<<<<< HEAD
    return 'https://hamza.fresh-factor.com/' . $path;
=======
    return '../hamza.fresh-factor.com/' . $path;
>>>>>>> c5406669a7175e61c3226e11c7ed0a5704aa0aa2
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
}

$farm_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$farm_id) {
    header("Location: farms.php");
    exit();
}

$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';

$farm = $pdo->prepare("SELECT * FROM farms WHERE id = ?");
$farm->execute([$farm_id]);
$farm = $farm->fetch();
if (!$farm) {
    header("Location: farms.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['assign_products']) && !empty($_POST['product_ids']) && is_array($_POST['product_ids'])) {
        $product_ids = array_values(array_filter(array_map('intval', $_POST['product_ids']), function ($v) {
            return $v > 0;
        }));
        if (!empty($product_ids)) {
            try {
                $stmt = $pdo->prepare("UPDATE products SET farm_id = ? WHERE id = ?");
                foreach ($product_ids as $pid) {
                    $stmt->execute([$farm_id, $pid]);
                }
                header('Location: farm_detail.php?id=' . $farm_id . '&success=' . urlencode('Products assigned to farm.'));
                exit();
            } catch (PDOException $e) {
                header('Location: farm_detail.php?id=' . $farm_id . '&error=' . urlencode('Failed to assign products.'));
                exit();
            }
        }
    }

    if (isset($_POST['assign_product']) && !empty($_POST['product_id'])) {
        $product_id = (int)$_POST['product_id'];
        try {
            $stmt = $pdo->prepare("UPDATE products SET farm_id = ? WHERE id = ?");
            $stmt->execute([$farm_id, $product_id]);
            header('Location: farm_detail.php?id=' . $farm_id . '&success=' . urlencode('Product assigned to farm.'));
            exit();
        } catch (PDOException $e) {
            header('Location: farm_detail.php?id=' . $farm_id . '&error=' . urlencode('Failed to assign product.'));
            exit();
        }
    }

    if (isset($_POST['remove_product']) && !empty($_POST['product_id'])) {
        $product_id = (int)$_POST['product_id'];
        try {
            $stmt = $pdo->prepare("UPDATE products SET farm_id = NULL WHERE id = ? AND farm_id = ?");
            $stmt->execute([$product_id, $farm_id]);
            header('Location: farm_detail.php?id=' . $farm_id . '&success=' . urlencode('Product removed from farm.'));
            exit();
        } catch (PDOException $e) {
            header('Location: farm_detail.php?id=' . $farm_id . '&error=' . urlencode('Failed to remove product.'));
            exit();
        }
    }

    if (isset($_POST['bulk_remove']) && !empty($_POST['selected_products']) && is_array($_POST['selected_products'])) {
        $selected = array_values(array_filter(array_map('intval', $_POST['selected_products']), function ($v) {
            return $v > 0;
        }));
        if (!empty($selected)) {
            try {
                $stmt = $pdo->prepare("UPDATE products SET farm_id = NULL WHERE id = ? AND farm_id = ?");
                foreach ($selected as $pid) {
                    $stmt->execute([$pid, $farm_id]);
                }
                header('Location: farm_detail.php?id=' . $farm_id . '&success=' . urlencode('Selected products removed from farm.'));
                exit();
            } catch (PDOException $e) {
                header('Location: farm_detail.php?id=' . $farm_id . '&error=' . urlencode('Failed to remove selected products.'));
                exit();
            }
        }
    }
}

// Products in this farm
$products = $pdo->prepare("SELECT p.*, c.name as category_name FROM products p JOIN categories c ON p.category_id = c.id WHERE p.farm_id = ? ORDER BY p.name");
$products->execute([$farm_id]);
$products = $products->fetchAll();

// Products available to assign (not already in this farm)
$available_products = $pdo->prepare("SELECT id, name FROM products WHERE (farm_id IS NULL OR farm_id <> ?) ORDER BY name");
$available_products->execute([$farm_id]);
$available_products = $available_products->fetchAll();

$admin_page_title = 'Farm: ' . htmlspecialchars($farm['name']);
include 'includes/admin_header.php';
?>

<div class="mb-6 flex flex-wrap gap-4 items-center">
    <a href="farms.php" class="text-gray-500 hover:text-[#1B5E20]"><i class="fas fa-arrow-left mr-2"></i> Back to Farms</a>
    <a href="products.php?farm_id=<?php echo $farm_id; ?>&open_modal=1" class="px-4 py-2 bg-[#1B5E20] text-white rounded-lg hover:bg-[#43A047] text-sm font-semibold"><i class="fas fa-plus mr-2"></i> Add product to this farm</a>
</div>

<?php if (!empty($success)): ?>
    <div class="mb-4 p-4 bg-green-100 text-green-700 rounded-xl flex items-center">
        <i class="fas fa-check-circle mr-2"></i> <?php echo htmlspecialchars($success); ?>
    </div>
<?php endif; ?>

<?php if (!empty($error)): ?>
    <div class="mb-4 p-4 bg-red-100 text-red-700 rounded-xl flex items-center">
        <i class="fas fa-exclamation-triangle mr-2"></i> <?php echo htmlspecialchars($error); ?>
    </div>
<?php endif; ?>

<div class="mb-6 bg-white rounded-2xl shadow-sm border p-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="font-semibold text-gray-800">Assign existing products</div>
        <div class="text-xs text-gray-500">Tip: hold Ctrl (Windows) to select multiple</div>
    </div>
    <form method="POST" class="mt-3 grid grid-cols-1 md:grid-cols-3 gap-3 items-start">
        <div class="md:col-span-2">
            <select name="product_ids[]" multiple size="6" required class="w-full px-4 py-2 border rounded-xl focus:ring-2 focus:ring-[#43A047]">
                <?php foreach ($available_products as $ap): ?>
                    <option value="<?php echo (int)$ap['id']; ?>"><?php echo htmlspecialchars($ap['name']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex md:flex-col gap-2">
            <button type="submit" name="assign_products" class="px-4 py-2 bg-[#1B5E20] text-white rounded-xl hover:bg-[#43A047] text-sm font-semibold">Assign Selected</button>
            <a href="products.php?farm_id=<?php echo $farm_id; ?>&open_modal=1" class="px-4 py-2 bg-gray-100 text-gray-700 rounded-xl hover:bg-gray-200 text-sm font-semibold text-center">Create New Product</a>
        </div>
    </form>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
    <div class="lg:col-span-1">
        <div class="card overflow-hidden">
            <img src="<?php echo htmlspecialchars(admin_asset_src($farm['image'] ?? '', 'assets/placeholder_farm.png')); ?>" class="w-full h-48 object-cover" alt="">
            <div class="p-6">
                <h3 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($farm['name']); ?></h3>
                <span class="inline-block mt-2 px-2 py-1 rounded-full text-xs font-bold uppercase <?php echo $farm['status'] == 'active' ? 'bg-green-100 text-green-700' : 'bg-gray-200 text-gray-600'; ?>"><?php echo $farm['status']; ?></span>
                <p class="text-sm text-gray-600 mt-4"><?php echo nl2br(htmlspecialchars($farm['description'] ?? '')); ?></p>
                <p class="text-sm text-gray-500 mt-4">Max products: <?php echo $farm['max_products']; ?></p>
            </div>
        </div>
    </div>
    <div class="lg:col-span-2">
        <div class="card overflow-hidden">
            <div class="p-6 border-b bg-gray-50">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h3 class="font-bold text-gray-800">Products in this farm (<?php echo count($products); ?>)</h3>
                    <?php if (!empty($products)): ?>
                        <div class="flex items-center gap-3">
                            <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer select-none">
                                <input type="checkbox" id="selectAllProducts" class="w-4 h-4 rounded border-gray-300 text-[#1B5E20] focus:ring-[#43A047]">
                                <i class="fas fa-check-square text-[#43A047]"></i>
                                <span>Select all</span>
                            </label>
                            <button type="submit" form="bulkRemoveForm" name="bulk_remove" class="px-3 py-2 bg-red-50 text-red-700 rounded-lg hover:bg-red-100 text-sm font-semibold" onclick="return confirm('Remove selected products from this farm?');"><i class="fas fa-trash-alt mr-1"></i>Remove selected</button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php if (empty($products)): ?>
                <p class="p-6 text-gray-500">No products assigned yet. Use the selector above to assign existing products, or <a href="products.php?farm_id=<?php echo $farm_id; ?>&open_modal=1" class="text-[#43A047] hover:underline">create a new product</a>.</p>
            <?php else: ?>
                <div class="overflow-x-auto">
                    <form method="POST" id="bulkRemoveForm">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="text-xs font-bold text-gray-500 uppercase border-b">
                                    <th class="py-3 px-4 w-10"></th>
                                    <th class="py-3 px-6">Product</th>
                                    <th class="py-3 px-6">Category</th>
                                    <th class="py-3 px-6">Price</th>
                                    <th class="py-3 px-6">Stock</th>
                                    <th class="py-3 px-6">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <?php foreach ($products as $p): ?>
                                <tr class="hover:bg-gray-50">
                                    <td class="py-4 px-4">
                                        <input type="checkbox" name="selected_products[]" value="<?php echo (int)$p['id']; ?>" class="product-checkbox w-4 h-4 rounded border-gray-300 text-[#1B5E20] focus:ring-[#43A047]">
                                    </td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center">
                                            <img src="<?php echo htmlspecialchars(admin_asset_src($p['image_url'] ?? '', 'assets/placeholder.png')); ?>" class="w-10 h-10 rounded-lg object-cover mr-3" alt="">
                                            <span class="font-medium text-gray-800"><?php echo htmlspecialchars($p['name']); ?></span>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-gray-600"><?php echo htmlspecialchars($p['category_name']); ?></td>
                                    <td class="py-4 px-6 font-semibold text-[#1B5E20]"><?php echo $p['price']; ?> SAR</td>
                                    <td class="py-4 px-6"><span class="px-2 py-1 rounded-full text-xs font-bold <?php echo $p['stock_status'] == 'in_stock' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>"><?php echo $p['stock_status']; ?></span></td>
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3">
                                            <a href="products.php?edit=<?php echo $p['id']; ?>" class="text-[#43A047] hover:underline text-sm">Edit</a>
                                            <form method="POST" onsubmit="return confirm('Remove this product from the farm?');" class="inline">
                                                <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                                <button type="submit" name="remove_product" class="text-red-600 hover:underline text-sm">Remove</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
    (function () {
        const selectAll = document.getElementById('selectAllProducts');
        if (!selectAll) return;
        const checkboxes = document.querySelectorAll('.product-checkbox');
        selectAll.addEventListener('change', function () {
            checkboxes.forEach(cb => { cb.checked = selectAll.checked; });
        });
    })();
</script>

<?php include 'includes/admin_footer.php'; ?>
