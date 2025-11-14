<?php
// Session check and user data
if (!function_exists('check_session')) {
    require_once __DIR__ . '/../api/check_session.php';
}

// Only check session if not already checked in the main page
if (!isset($_SESSION['user_id'])) {
    check_session();
}

$user = get_current_user();

// Fallback for user data
if (empty($user) || !isset($user['full_name'])) {
    $user = [
        'user_id' => $_SESSION['user_id'] ?? 0,
        'full_name' => $_SESSION['full_name'] ?? 'User',
        'username' => $_SESSION['username'] ?? 'user',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? 'user'
    ];
}

// Get current page filename to set active link
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>

<!-- ============ MOBILE OVERLAY ============ -->
<div
    id="mobileOverlay"
    class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden"></div>

<!-- ============ SIDEBAR NAVIGATION ============ -->
<aside
    id="sidebar"
    class="fixed lg:relative inset-y-0 left-0 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out z-50 lg:flex lg:flex-col lg:w-80 bg-gradient-to-b from-blue-600 via-blue-700 to-blue-800 shadow-2xl w-80">
    <!-- Logo Section -->
    <div class="bg-white p-6 border-b border-gray-200 mb-4">
        <div class="flex items-center justify-center">
            <img
                src="<?php echo (strpos(__FILE__, 'components') !== false) ? '../../src/assets/images/logo/logo.png' : '../assets/images/logo/logo.png'; ?>"
                alt="NWSDB logo"
                class="h-14 w-auto"
                onerror="this.style.display='none'" />
        </div>
    </div>

    <!-- User Profile Section -->
    <div
        class="p-3 py-5 mx-3 bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl">
        <div class="flex items-center">
            <div
                class="w-9 h-9 bg-white rounded-full flex items-center justify-center mr-3">
                <i class="fas fa-user text-blue-600 text-sm"></i>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-white text-xs font-semibold truncate" title="<?php echo htmlspecialchars($user['full_name']); ?>">
                    <?php echo htmlspecialchars($user['full_name']); ?>
                </h3>
                <p class="text-blue-200 text-xs">
                    <?php echo htmlspecialchars(ucfirst($user['role'])); ?> Member
                </p>
            </div>
            <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="px-3 py-4">
        <ul class="space-y-1">
            <li>
                <a
                    href="dashbord.php"
                    class="flex items-center px-3 py-5 text-white <?php echo ($current_page === 'dashbord') ? 'bg-white/10 rounded-lg border border-white/20 shadow-lg' : 'text-blue-200 hover:text-white hover:bg-white/10 rounded-lg'; ?> transition-all duration-300">
                    <i class="fas fa-home text-sm mr-3"></i>
                    <span class="font-medium text-sm">Dashboard</span>
                </a>
            </li>
            <li>
                <a
                    href="upload.php"
                    class="flex items-center px-3 py-5 text-blue-200 hover:text-white hover:bg-white/10 rounded-lg transition-all duration-300 <?php echo ($current_page === 'upload') ? 'bg-white/10 text-white' : ''; ?>">
                    <i class="fas fa-cloud-upload-alt text-sm mr-3"></i>
                    <span class="font-medium text-sm">Upload New Customer</span>
                </a>
            </li>
            <li>
                <a
                    href="customers.php"
                    class="flex items-center px-3 py-5 text-blue-200 hover:text-white hover:bg-white/10 rounded-lg transition-all duration-300 <?php echo ($current_page === 'customers') ? 'bg-white/10 text-white' : ''; ?>">
                    <i class="fas fa-users text-sm mr-3"></i>
                    <span class="font-medium text-sm">Customer List</span>
                </a>
            </li>
            <li>
                <a
                    href="settings.php"
                    class="flex items-center px-3 py-5 text-blue-200 hover:text-white hover:bg-white/10 rounded-lg transition-all duration-300 <?php echo ($current_page === 'settings') ? 'bg-white/10 text-white' : ''; ?>">
                    <i class="fas fa-cog text-sm mr-3"></i>
                    <span class="font-medium text-sm">Settings</span>
                </a>
            </li>
        </ul>
    </nav>

    <!-- Logout Section -->
    <div class="mt-auto p-3">
        <button
            onclick="handleLogout()"
            class="w-full flex items-center px-3 py-5 bg-red-500/30 hover:bg-red-500/50 border border-red-400/30 text-red-200 hover:text-red-100 rounded-lg transition-all duration-300">
            <i class="fas fa-sign-out-alt text-sm mr-3"></i>
            <span class="font-medium text-sm">Logout</span>
        </button>
    </div>
</aside>

<!-- ============ MOBILE NAVIGATION TOGGLE ============ -->
<div class="lg:hidden fixed top-4 left-4 z-50">
    <button
        id="mobileMenuToggle"
        class="bg-blue-600 hover:bg-blue-700 text-white p-3 rounded-xl shadow-lg transition-all duration-300 hover:scale-105">
        <i class="fas fa-bars text-lg"></i>
    </button>
</div>