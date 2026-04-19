<?php
/**
 * Fresh-Factor — One-Time Setup Wizard
 * ─────────────────────────────────────
 * Run this file ONCE after uploading the project.
 * It will:
 *   1. Let you set your database credentials
 *   2. Test the connection
 *   3. Set your admin username & password securely
 *   4. Write config files (no hardcoded passwords)
 *   5. Delete itself when done
 *
 * HOW TO USE:
 *   Upload everything to your server, then visit:
<<<<<<< HEAD
 *   https://fresh-factor.com/setup.php
=======
 *   https://hamza.fresh-factor.com/setup.php
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
 *   (or http://localhost/fresh-factor/setup.php locally)
 *
 * SECURITY: This file deletes itself after setup is complete.
 * If you need to re-run setup, just re-upload this file.
 */

// ── Safety: block access if already set up ───────────────────────────────────
$config_local  = __DIR__ . '/includes/config.local.php';
$config_prod   = __DIR__ . '/includes/config.production.php';
$lock_file     = __DIR__ . '/includes/.setup_done';

if (file_exists($lock_file)) {
    die(render_done_page("Setup already completed. This wizard has been locked. If you need to re-run setup, delete <code>includes/.setup_done</code> and re-upload <code>setup.php</code>."));
}

session_start();

$step    = (int)($_POST['step'] ?? $_GET['step'] ?? 1);
$error   = '';
$success = '';

// ── STEP 2: Test DB connection ────────────────────────────────────────────────
if ($step === 2 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = trim($_POST['db_host'] ?? 'localhost');
    $db_name = trim($_POST['db_name'] ?? '');
    $db_user = trim($_POST['db_user'] ?? '');
    $db_pass = $_POST['db_pass'] ?? '';

    if (!$db_name || !$db_user) {
        $error = 'Database name and username are required.';
        $step  = 1;
    } else {
        try {
            $pdo = new PDO(
                "mysql:host=$db_host;dbname=$db_name;charset=utf8",
                $db_user,
                $db_pass
            );
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            // Save to session for next step
            $_SESSION['setup_db'] = compact('db_host', 'db_name', 'db_user', 'db_pass');
            $success = 'Database connection successful!';
            $step    = 3;
        } catch (PDOException $e) {
            $error = 'Connection failed: ' . htmlspecialchars($e->getMessage());
            $step  = 1;
        }
    }
}

// ── STEP 3 → 4: Save everything ──────────────────────────────────────────────
if ($step === 4 && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_SESSION['setup_db'])) {
        $error = 'Session expired. Please start over.';
        $step  = 1;
    } else {
        $admin_user  = trim($_POST['admin_user'] ?? '');
        $admin_pass  = $_POST['admin_pass'] ?? '';
        $admin_pass2 = $_POST['admin_pass2'] ?? '';
        $is_local    = ($_POST['env'] ?? '') === 'local';

        if (strlen($admin_user) < 3) {
            $error = 'Admin username must be at least 3 characters.';
            $step  = 3;
        } elseif (strlen($admin_pass) < 8) {
            $error = 'Admin password must be at least 8 characters.';
            $step  = 3;
        } elseif ($admin_pass !== $admin_pass2) {
            $error = 'Passwords do not match.';
            $step  = 3;
        } else {
            $db = $_SESSION['setup_db'];

            // ── Write config file ─────────────────────────────────────────
            $config_content = write_config($db, $is_local);
            $config_path    = $is_local ? $config_local : $config_prod;

            if (!is_dir(dirname($config_path))) {
                mkdir(dirname($config_path), 0755, true);
            }

            if (file_put_contents($config_path, $config_content) === false) {
                $error = "Could not write to <code>$config_path</code>. Please check folder permissions (chmod 755 the includes/ folder).";
                $step  = 3;
            } else {
                // ── Update or insert admin in DB ──────────────────────────
                try {
                    $pdo = new PDO(
                        "mysql:host={$db['db_host']};dbname={$db['db_name']};charset=utf8",
                        $db['db_user'],
                        $db['db_pass']
                    );
                    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

                    $hashed = password_hash($admin_pass, PASSWORD_DEFAULT);

                    // Check if an admin with this username exists
                    $stmt = $pdo->prepare("SELECT id FROM admins WHERE username = ?");
                    $stmt->execute([$admin_user]);
                    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($existing) {
                        // Update existing admin's password
                        $stmt = $pdo->prepare("UPDATE admins SET password = ? WHERE username = ?");
                        $stmt->execute([$hashed, $admin_user]);
                        $admin_action = "updated";
                    } else {
                        // Insert new admin
                        $stmt = $pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)");
                        $stmt->execute([$admin_user, $hashed]);
                        $admin_action = "created";
                    }

                    // ── Also strip the backdoor from settings.php ─────────
                    patch_settings_backdoor();

                    // ── Also remove hardcoded passwords from config files ─
                    clean_config_passwords();

                    // ── Write lock file & delete self ─────────────────────
                    file_put_contents($lock_file, date('Y-m-d H:i:s'));
                    @unlink(__FILE__); // self-delete

                    session_destroy();

                    echo render_done_page("
                        <p>✅ Config file written to <code>" . htmlspecialchars(basename($config_path)) . "</code></p>
                        <p>✅ Admin account <strong>" . htmlspecialchars($admin_user) . "</strong> $admin_action successfully</p>
                        <p>✅ Backdoor password removed from <code>settings.php</code></p>
                        <p>✅ Hardcoded passwords cleaned from config files</p>
                        <p>✅ <code>setup.php</code> deleted for security</p>
                        <hr style='margin:1.5rem 0;border:none;border-top:1px solid #e5e7eb'>
                        <p style='font-size:15px;color:#374151'>You can now log in at your admin panel:</p>
<<<<<<< HEAD
                        <a href='https://admin.fresh-factor.com/login.php' style='display:inline-block;margin-top:.5rem;padding:.6rem 1.4rem;background:#1B5E20;color:#fff;border-radius:8px;text-decoration:none;font-weight:600'>Go to Admin Login →</a>
=======
                        <a href='admin.fresh-factor.com/login.php' style='display:inline-block;margin-top:.5rem;padding:.6rem 1.4rem;background:#1B5E20;color:#fff;border-radius:8px;text-decoration:none;font-weight:600'>Go to Admin Login →</a>
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
                    ");
                    exit();

                } catch (PDOException $e) {
                    $error = 'Could not update admin: ' . htmlspecialchars($e->getMessage());
                    $step  = 3;
                }
            }
        }
    }
}

// ─────────────────────────────────────────────────────────────────────────────
//  HELPER: Write config file content
// ─────────────────────────────────────────────────────────────────────────────
function write_config(array $db, bool $is_local): string {
    $host  = addslashes($db['db_host']);
    $name  = addslashes($db['db_name']);
    $user  = addslashes($db['db_user']);
    $pass  = addslashes($db['db_pass']);
    $date  = date('Y-m-d H:i:s');

    if ($is_local) {
        return "<?php\n"
            . "// Local development config — generated by setup.php on $date\n"
            . "// DO NOT commit this file to version control\n"
            . "define('DB_HOST', '$host');\n"
            . "define('DB_NAME', '$name');\n"
            . "define('DB_USER', '$user');\n"
            . "define('DB_PASS', '$pass');\n";
    }

    return "<?php\n"
        . "/**\n"
        . " * Production configuration — generated by setup.php on $date\n"
        . " * DO NOT upload to version control / GitHub\n"
        . " */\n"
        . "define('DB_HOST', '$host');\n"
        . "define('DB_NAME', '$name');\n"
        . "define('DB_USER', '$user');\n"
        . "define('DB_PASS', '$pass');\n"
        . "\n"
        . "// Security settings for production\n"
        . "ini_set('session.cookie_httponly', 1);\n"
        . "ini_set('session.cookie_secure', 1);\n"
        . "ini_set('session.use_only_cookies', 1);\n";
}

// ─────────────────────────────────────────────────────────────────────────────
//  HELPER: Remove the hardcoded backdoor from settings.php
// ─────────────────────────────────────────────────────────────────────────────
function patch_settings_backdoor(): void {
    $path = __DIR__ . '/admin.fresh-factor.com/settings.php';
    if (!file_exists($path)) return;

    $content = file_get_contents($path);

    // Replace the backdoor condition with the correct one
    $content = preg_replace(
        "/\\\$admin\s*&&\s*\(\s*\\\$current_password\s*===\s*'[^']+'\s*\|\|\s*password_verify\(\s*\\\$current_password\s*,\s*\\\$admin\['password'\]\s*\)\s*\)/",
        "\$admin && password_verify(\$current_password, \$admin['password'])",
        $content
    );

    file_put_contents($path, $content);
}

// ─────────────────────────────────────────────────────────────────────────────
//  HELPER: Remove hardcoded passwords from config.php files
// ─────────────────────────────────────────────────────────────────────────────
function clean_config_passwords(): void {
    $files = [
        __DIR__ . '/includes/config.php',
<<<<<<< HEAD
        __DIR__ . '/public_html/includes/config.php',
=======
        __DIR__ . '/hamza.fresh-factor.com/includes/config.php',
>>>>>>> e40cdd2b03d3bddcd34152a80bcf846d45ec29ee
    ];

    foreach ($files as $path) {
        if (!file_exists($path)) continue;
        $content = file_get_contents($path);

        // Replace hardcoded DB_PASS default with empty string
        $content = preg_replace(
            "/(define\('DB_PASS',\s*)'[^']*'(\s*\);)/",
            "$1''$2",
            $content
        );
        // Also handle the comment variant
        $content = preg_replace(
            "/(define\('DB_PASS',\s*)'[^']*'(\s*\);.*?\/\/[^\n]*)/",
            "$1''$2",
            $content
        );

        file_put_contents($path, $content);
    }
}

// ─────────────────────────────────────────────────────────────────────────────
//  HELPER: Render final done page
// ─────────────────────────────────────────────────────────────────────────────
function render_done_page(string $body): string {
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Setup Complete - Fresh-Factor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">
    <style>body{font-family:'Poppins',sans-serif;background:#F9FBE7}</style>
</head>
<body class="flex items-center justify-center min-h-screen p-6">
    <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl p-10 text-center">
        <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg class="w-8 h-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </div>
        <h1 class="text-2xl font-bold text-[#1B5E20] mb-2">Setup Complete!</h1>
        <div class="text-left text-sm text-gray-600 space-y-2 mt-4">$body</div>
    </div>
</body>
</html>
HTML;
}

// ─────────────────────────────────────────────────────────────────────────────
//  HTML RENDERING
// ─────────────────────────────────────────────────────────────────────────────
$db_saved = $_SESSION['setup_db'] ?? [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fresh-Factor Setup Wizard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { font-family: 'Poppins', sans-serif; background: #F9FBE7; }
        .step-dot { width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 14px; flex-shrink: 0; }
        .step-done  { background: #1B5E20; color: white; }
        .step-active{ background: #43A047; color: white; box-shadow: 0 0 0 4px #c8e6c9; }
        .step-future{ background: #e5e7eb; color: #9ca3af; }
        .step-line  { flex: 1; height: 2px; background: #e5e7eb; margin: 0 8px; margin-top: -18px; }
        .step-line.done { background: #1B5E20; }
        input:focus { outline: none; border-color: #43A047; box-shadow: 0 0 0 3px rgba(67,160,71,0.15); }
        .toggle { cursor: pointer; }
        .eye-btn { background: none; border: none; cursor: pointer; color: #9ca3af; padding: 0 10px; }
        .eye-btn:hover { color: #374151; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-xl">

    <!-- Header -->
    <div class="text-center mb-8">
        <h1 class="text-3xl font-bold text-[#1B5E20]">🌿 Fresh-Factor</h1>
        <p class="text-gray-500 text-sm mt-1">One-time Setup Wizard</p>
    </div>

    <!-- Step indicators -->
    <div class="flex items-center mb-8 px-2">
        <div class="flex flex-col items-center">
            <div class="step-dot <?php echo $step > 1 ? 'step-done' : ($step === 1 ? 'step-active' : 'step-future'); ?>">
                <?php echo $step > 1 ? '<i class="fas fa-check text-xs"></i>' : '1'; ?>
            </div>
            <span class="text-xs mt-1 text-gray-500">Database</span>
        </div>
        <div class="step-line <?php echo $step > 1 ? 'done' : ''; ?>" style="margin-top:-8px"></div>
        <div class="flex flex-col items-center">
            <div class="step-dot <?php echo $step > 3 ? 'step-done' : ($step === 3 ? 'step-active' : 'step-future'); ?>">
                <?php echo $step > 3 ? '<i class="fas fa-check text-xs"></i>' : '2'; ?>
            </div>
            <span class="text-xs mt-1 text-gray-500">Admin</span>
        </div>
        <div class="step-line <?php echo $step > 3 ? 'done' : ''; ?>" style="margin-top:-8px"></div>
        <div class="flex flex-col items-center">
            <div class="step-dot <?php echo $step === 4 ? 'step-active' : 'step-future'; ?>">3</div>
            <span class="text-xs mt-1 text-gray-500">Done</span>
        </div>
    </div>

    <!-- Card -->
    <div class="bg-white rounded-2xl shadow-lg p-8">

        <?php if ($error): ?>
            <div class="mb-6 p-4 bg-red-50 border border-red-200 text-red-700 rounded-xl flex items-start gap-3 text-sm">
                <i class="fas fa-exclamation-circle mt-0.5 flex-shrink-0"></i>
                <span><?php echo $error; ?></span>
            </div>
        <?php endif; ?>

        <?php if ($success && $step === 3): ?>
            <div class="mb-6 p-4 bg-green-50 border border-green-200 text-green-700 rounded-xl flex items-center gap-3 text-sm">
                <i class="fas fa-check-circle flex-shrink-0"></i>
                <span><?php echo $success; ?></span>
            </div>
        <?php endif; ?>

        <!-- ══ STEP 1 & 2: Database ══════════════════════════════════════════ -->
        <?php if ($step === 1): ?>

            <h2 class="text-xl font-bold text-gray-800 mb-1">Step 1 — Database Connection</h2>
            <p class="text-sm text-gray-500 mb-6">Enter the same credentials you set up in your hosting panel (cPanel → MySQL Databases).</p>

            <form method="POST" class="space-y-5">
                <input type="hidden" name="step" value="2">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Database Host</label>
                    <input type="text" name="db_host" value="localhost"
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm"
                           placeholder="localhost">
                    <p class="text-xs text-gray-400 mt-1">Usually <code>localhost</code> on cPanel / XAMPP</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Database Name <span class="text-red-500">*</span></label>
                    <input type="text" name="db_name" value="freshfac_HamzaDb" required
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm"
                           placeholder="e.g. freshfac_HamzaDb">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Database Username <span class="text-red-500">*</span></label>
                    <input type="text" name="db_user" value="freshfac_HamzaUser" required
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm"
                           placeholder="e.g. freshfac_HamzaUser">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Database Password</label>
                    <div class="flex border border-gray-200 rounded-xl overflow-hidden">
                        <input type="password" name="db_pass" id="db_pass"
                               class="flex-1 px-4 py-3 text-sm border-none outline-none"
                               placeholder="Your database password">
                        <button type="button" class="eye-btn" onclick="toggleVis('db_pass',this)">
                            <i class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Environment</label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="flex items-center gap-3 p-3 border-2 border-[#1B5E20] bg-green-50 rounded-xl cursor-pointer">
                            <input type="radio" name="env" value="production" checked class="text-[#1B5E20]">
                            <div>
                                <p class="text-sm font-semibold text-[#1B5E20]">Live Server</p>
                                <p class="text-xs text-gray-500">cPanel / hosting</p>
                            </div>
                        </label>
                        <label class="flex items-center gap-3 p-3 border border-gray-200 rounded-xl cursor-pointer" id="local-label">
                            <input type="radio" name="env" value="local" class="text-[#1B5E20]" onchange="toggleEnvLabel()">
                            <div>
                                <p class="text-sm font-semibold text-gray-700">Local (XAMPP)</p>
                                <p class="text-xs text-gray-500">Development</p>
                            </div>
                        </label>
                    </div>
                </div>

                <button type="submit"
                        class="w-full py-3 bg-[#1B5E20] text-white font-semibold rounded-xl hover:bg-[#43A047] transition shadow-md">
                    Test Connection & Continue →
                </button>
            </form>

        <!-- ══ STEP 3: Admin credentials ══════════════════════════════════════ -->
        <?php elseif ($step === 3): ?>

            <h2 class="text-xl font-bold text-gray-800 mb-1">Step 2 — Set Admin Credentials</h2>
            <p class="text-sm text-gray-500 mb-6">Set the username and password you will use to log into the admin panel. Password must be at least 8 characters.</p>

            <form method="POST" class="space-y-5">
                <input type="hidden" name="step" value="4">
                <input type="hidden" name="env" value="<?php echo htmlspecialchars($_POST['env'] ?? 'production'); ?>">

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Admin Username <span class="text-red-500">*</span></label>
                    <input type="text" name="admin_user" required autocomplete="username"
                           class="w-full px-4 py-3 border border-gray-200 rounded-xl text-sm"
                           placeholder="e.g. hamza_admin" minlength="3">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Admin Password <span class="text-red-500">*</span></label>
                    <div class="flex border border-gray-200 rounded-xl overflow-hidden">
                        <input type="password" name="admin_pass" id="admin_pass" required autocomplete="new-password"
                               class="flex-1 px-4 py-3 text-sm border-none outline-none"
                               placeholder="At least 8 characters" minlength="8"
                               oninput="checkStrength(this.value)">
                        <button type="button" class="eye-btn" onclick="toggleVis('admin_pass',this)">
                            <i class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                    <!-- Strength bar -->
                    <div class="mt-2 h-1.5 bg-gray-100 rounded-full overflow-hidden">
                        <div id="strength-bar" class="h-full rounded-full transition-all duration-300" style="width:0%;background:#e5e7eb"></div>
                    </div>
                    <p id="strength-label" class="text-xs text-gray-400 mt-1">Enter a password</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Confirm Password <span class="text-red-500">*</span></label>
                    <div class="flex border border-gray-200 rounded-xl overflow-hidden">
                        <input type="password" name="admin_pass2" id="admin_pass2" required autocomplete="new-password"
                               class="flex-1 px-4 py-3 text-sm border-none outline-none"
                               placeholder="Repeat password" minlength="8"
                               oninput="checkMatch()">
                        <button type="button" class="eye-btn" onclick="toggleVis('admin_pass2',this)">
                            <i class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                    <p id="match-label" class="text-xs mt-1 text-gray-400"></p>
                </div>

                <div class="p-4 bg-blue-50 border border-blue-200 rounded-xl text-sm text-blue-700 flex items-start gap-3">
                    <i class="fas fa-info-circle mt-0.5 flex-shrink-0"></i>
                    <span>If the username already exists in the database, the password will be updated. Otherwise a new admin account will be created.</span>
                </div>

                <button type="submit" id="submit-btn"
                        class="w-full py-3 bg-[#1B5E20] text-white font-semibold rounded-xl hover:bg-[#43A047] transition shadow-md">
                    Save & Finish Setup →
                </button>
            </form>

        <?php endif; ?>
    </div>

    <p class="text-center text-xs text-gray-400 mt-6">
        <i class="fas fa-lock mr-1"></i>
        This file deletes itself after setup is complete.
    </p>
</div>

<script>
// Show/hide password
function toggleVis(id, btn) {
    var input = document.getElementById(id);
    var icon  = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
}

// Password strength meter
function checkStrength(val) {
    var bar   = document.getElementById('strength-bar');
    var label = document.getElementById('strength-label');
    var score = 0;
    if (val.length >= 8)  score++;
    if (val.length >= 12) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    var colors = ['#ef4444','#f97316','#eab308','#22c55e','#16a34a'];
    var labels = ['Very weak','Weak','Fair','Strong','Very strong'];
    var widths = ['20%','40%','60%','80%','100%'];

    if (val.length === 0) {
        bar.style.width = '0%';
        bar.style.background = '#e5e7eb';
        label.textContent = 'Enter a password';
        label.style.color = '#9ca3af';
    } else {
        var idx = Math.min(score - 1, 4);
        if (idx < 0) idx = 0;
        bar.style.width  = widths[idx];
        bar.style.background = colors[idx];
        label.textContent = labels[idx];
        label.style.color = colors[idx];
    }
    checkMatch();
}

// Password match check
function checkMatch() {
    var p1 = document.getElementById('admin_pass').value;
    var p2 = document.getElementById('admin_pass2').value;
    var ml = document.getElementById('match-label');
    if (p2.length === 0) { ml.textContent = ''; return; }
    if (p1 === p2) {
        ml.textContent = '✓ Passwords match';
        ml.style.color = '#16a34a';
    } else {
        ml.textContent = '✗ Passwords do not match';
        ml.style.color = '#ef4444';
    }
}

// Highlight selected env card
document.querySelectorAll('input[name="env"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        document.querySelectorAll('input[name="env"]').forEach(function(r) {
            var card = r.closest('label');
            card.classList.remove('border-[#1B5E20]', 'bg-green-50');
            card.classList.add('border-gray-200');
        });
        var active = document.querySelector('input[name="env"]:checked').closest('label');
        active.classList.remove('border-gray-200');
        active.classList.add('border-[#1B5E20]', 'bg-green-50');
    });
});
</script>
</body>
</html>
