<?php
// Get the current page name for active state
$current_page = isset($active_page) ? $active_page : basename($_SERVER['PHP_SELF']);

?>
<!-- ============ MOBILE OVERLAY ============ -->
<div
    id="mobileOverlay"
    class="fixed inset-0 bg-black bg-opacity-50 z-40 hidden lg:hidden"></div>

<!-- ============ SIDEBAR NAVIGATION (UNIQUE ADMIN DESIGN) ============ -->
<aside
    id="sidebar"
    class="fixed lg:relative inset-y-0 left-0 transform -translate-x-full lg:translate-x-0 transition-transform duration-300 ease-in-out z-50 lg:flex lg:flex-col lg:w-80 bg-gradient-to-b from-slate-700 via-slate-700 to-slate-800 shadow-2xl w-80">
    <!-- Logo Section - Sidebar Color Match -->
    <div
        class="bg-gradient-to-b from-slate-700 to-slate-800 p-6 border-b border-slate-600">
        <div class="flex items-center justify-center gap-4">
            <img
                src="../../src/assets/images/logo/footer_logo.png"
                alt="NWSDB footer logo"
                class="h-12 w-auto"
                onerror="this.style.display='none'" />
            <div class="flex flex-col justify-center">
                <p class="text-lg font-bold uppercase tracking-widest text-white">
                    NWSDB
                </p>
                <p class="text-xs text-slate-300 font-medium">Admin Dashboard</p>
            </div>
        </div>
    </div>

    <!-- Navigation Menu -->
    <nav class="px-3 py-6 space-y-2">
        <!-- Dashboard Section -->
        <div class="mb-4">
            <p
                class="text-xs font-bold text-slate-400 uppercase px-2 mb-2 tracking-wider">
                Main
            </p>
            <ul class="space-y-1">
                <li>
                    <a
                        href="admindashbord.php"
                        class="flex items-center px-4 py-3 <?php echo ($current_page == 'admindashbord.php') ? 'text-white bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-lg hover:shadow-blue-500/30' : 'text-slate-300 hover:text-white hover:bg-blue-600/30 rounded-lg'; ?> transition-all duration-300 group">
                        <i
                            class="fas fa-chart-line text-sm mr-3 <?php echo ($current_page == 'admindashbord.php') ? '' : 'text-blue-400'; ?> group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Dashboard</span>
                    </a>
                </li>
            </ul>
        </div>

        <!-- Management Section -->
        <div class="mb-4">
            <p
                class="text-xs font-bold text-slate-400 uppercase px-2 mb-2 tracking-wider">
                Management
            </p>
            <ul class="space-y-1">
                <li>
                    <a
                        href="addcustomer.php"
                        class="flex items-center px-4 py-<?php echo ($current_page == 'addcustomer.php') ? '3' : '2.5'; ?> <?php echo ($current_page == 'addcustomer.php') ? 'text-white bg-gradient-to-r from-cyan-500 to-cyan-600 rounded-lg shadow-lg hover:shadow-cyan-500/30' : 'text-slate-300 hover:text-white hover:bg-cyan-600/30 rounded-lg'; ?> transition-all duration-300 group">
                        <i
                            class="fas fa-user-plus text-sm mr-3 <?php echo ($current_page == 'addcustomer.php') ? '' : 'text-cyan-400'; ?> group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Add New Customer</span>
                    </a>
                </li>
                <li>
                    <a
                        href="managecustomers.php"
                        class="flex items-center px-4 py-<?php echo ($current_page == 'managecustomers.php') ? '3' : '2.5'; ?> <?php echo ($current_page == 'managecustomers.php') ? 'text-white bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg shadow-lg hover:shadow-blue-500/30' : 'text-slate-300 hover:text-white hover:bg-blue-600/30 rounded-lg'; ?> transition-all duration-300 group">
                        <i
                            class="fas fa-users text-sm mr-3 <?php echo ($current_page == 'managecustomers.php') ? '' : 'text-blue-400'; ?> group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Manage Customers</span>
                    </a>
                </li>
                <?php if ($_SESSION['role'] === 'superadmin'): ?>
                    <li>
                        <a
                            href="manageusers.php"
                            class="flex items-center px-4 py-<?php echo ($current_page == 'manageusers.php') ? '3' : '2.5'; ?> <?php echo ($current_page == 'manageusers.php') ? 'text-white bg-gradient-to-r from-green-500 to-green-600 rounded-lg shadow-lg hover:shadow-green-500/30' : 'text-slate-300 hover:text-white hover:bg-green-600/30 rounded-lg'; ?> transition-all duration-300 group">
                            <i
                                class="fas fa-user-shield text-sm mr-3 <?php echo ($current_page == 'manageusers.php') ? '' : 'text-green-400'; ?> group-hover:scale-110 transition-transform"></i>
                            <span class="font-medium text-sm">Manage Users</span>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
        </div>

        <!-- Configuration Section -->
        <div class="mb-4">
            <p
                class="text-xs font-bold text-slate-400 uppercase px-2 mb-2 tracking-wider">
                Configuration
            </p>
            <ul class="space-y-1">
                <li>
                    <a
                        href="addregion.php"
                        class="flex items-center px-4 py-<?php echo ($current_page == 'addregion.php') ? '3' : '2.5'; ?> <?php echo ($current_page == 'addregion.php') ? 'text-white bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg shadow-lg hover:shadow-purple-500/30' : 'text-slate-300 hover:text-white hover:bg-purple-600/30 rounded-lg'; ?> transition-all duration-300 group">
                        <i
                            class="fas fa-map-marker-alt text-sm mr-3 <?php echo ($current_page == 'addregion.php') ? '' : 'text-purple-400'; ?> group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Add Region</span>
                    </a>
                </li>
                <li>
                    <a
                        href="addarea.php"
                        class="flex items-center px-4 py-<?php echo ($current_page == 'addarea.php') ? '3' : '2.5'; ?> <?php echo ($current_page == 'addarea.php') ? 'text-white bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg shadow-lg hover:shadow-purple-500/30' : 'text-slate-300 hover:text-white hover:bg-purple-600/30 rounded-lg'; ?> transition-all duration-300 group">
                        <i
                            class="fas fa-map text-sm mr-3 <?php echo ($current_page == 'addarea.php') ? '' : 'text-purple-400'; ?> group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Add Area</span>
                    </a>
                </li>
                <li>
                    <a
                        href="addwss.php"
                        class="flex items-center px-4 py-<?php echo ($current_page == 'addwss.php') ? '3' : '2.5'; ?> <?php echo ($current_page == 'addwss.php') ? 'text-white bg-gradient-to-r from-purple-500 to-purple-600 rounded-lg shadow-lg hover:shadow-purple-500/30' : 'text-slate-300 hover:text-white hover:bg-purple-600/30 rounded-lg'; ?> transition-all duration-300 group">
                        <i
                            class="fas fa-network-wired text-sm mr-3 <?php echo ($current_page == 'addwss.php') ? '' : 'text-purple-400'; ?> group-hover:scale-110 transition-transform"></i>
                        <span class="font-medium text-sm">Add WSS</span>
                    </a>
                </li>
            </ul>
        </div>
    </nav>

    <!-- Logout Section -->
    <div class="px-3 py-4 border-t border-slate-600 mt-auto">
        <button
            onclick="handleLogout()"
            class="w-full flex items-center justify-center px-4 py-3 bg-gradient-to-r from-red-600 to-red-700 hover:from-red-700 hover:to-red-800 text-white rounded-lg font-semibold text-sm transition-all duration-300 shadow-lg hover:shadow-red-600/30 group">
            <i
                class="fas fa-sign-out-alt text-sm mr-2 group-hover:scale-110 transition-transform"></i>
            <span>Logout</span>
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

<!-- SweetAlert2 JS -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<script>
    // ============ LOGOUT FUNCTION ============
    function handleLogout() {
        Swal.fire({
            title: 'Logout Confirmation',
            text: 'Are you sure you want to logout?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Logout',
            cancelButtonText: 'Cancel',
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3b82f6'
        }).then((result) => {
            if (result.isConfirmed) {
                // Call logout API
                fetch('../api/logout.php', {
                        method: 'POST'
                    })
                    .then(() => {
                        Swal.fire({
                            icon: 'success',
                            title: 'Logged Out',
                            text: 'You have been successfully logged out.',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            // Redirect to landing page
                            window.location.href = '../../index.php';
                        });
                    })
                    .catch(error => {
                        console.error('Logout error:', error);
                        // Redirect even if there's an error
                        window.location.href = '../../index.php';
                    });
            }
        });
    }

    // ============ MOBILE MENU TOGGLE ============
    function toggleMobileMenu() {
        const sidebar = document.getElementById('sidebar');
        const overlay = document.getElementById('mobileOverlay');
        const isOpen = sidebar.classList.contains('translate-x-0');

        if (isOpen) {
            sidebar.classList.remove('translate-x-0');
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
            document.body.style.overflow = '';
        } else {
            sidebar.classList.remove('-translate-x-full');
            sidebar.classList.add('translate-x-0');
            overlay.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    // ============ EVENT LISTENERS ============
    document.getElementById('mobileMenuToggle')?.addEventListener('click', toggleMobileMenu);
    document.getElementById('mobileOverlay')?.addEventListener('click', toggleMobileMenu);

    document.querySelectorAll('#sidebar a').forEach((link) => {
        link.addEventListener('click', function() {
            if (window.innerWidth < 1024) {
                toggleMobileMenu();
            }
        });
    });
</script>