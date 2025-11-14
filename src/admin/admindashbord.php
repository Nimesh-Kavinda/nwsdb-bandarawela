<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in and is admin or superadmin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])) {
  header('Location: ../pages/Auth/login.php');
  exit();
}

// ============ FETCH DASHBOARD STATISTICS ============

// Total Customers (Files)
$total_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers");
$total_customers = $total_customers_result->fetch_assoc()['total'];

// Customers added this month
$month_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$month_customers = $month_customers_result->fetch_assoc()['total'];

// Total System Users
$total_users_result = $conn->query("SELECT COUNT(*) as total FROM users");
$total_users = $total_users_result->fetch_assoc()['total'];

// Users added this week
$week_users_result = $conn->query("SELECT COUNT(*) as total FROM users WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
$week_users = $week_users_result->fetch_assoc()['total'];

// Customers added this week
$week_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
$week_customers = $week_customers_result->fetch_assoc()['total'];

// Recently Added Customers (Last 5)
$recent_customers_result = $conn->query("SELECT customer_id, account_number, customer_name, created_at FROM customers ORDER BY created_at DESC LIMIT 5");

// Recently Added Users (Last 5)
$recent_users_result = $conn->query("SELECT id, full_name, user_name, created_at FROM users ORDER BY created_at DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.tailwindcss.com"></script>
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet" />
  <link
    rel="shortcut icon"
    href="../assets/images/favicon.png"
    type="image/x-icon" />
  <title>Admin Dashboard - NWSDB Bandarawela</title>
</head>

<body
  class="font-inter bg-gradient-to-br from-slate-50 to-slate-200 min-h-screen">
  <!-- ============ MAIN LAYOUT CONTAINER ============ -->
  <div class="flex h-screen">
    <!-- ============ SIDEBAR NAVIGATION ============ -->
    <?php include '../components/adminsidenav.php'; ?>

    <!-- ============ MAIN CONTENT AREA ============ -->
    <main
      class="flex-1 overflow-y-auto bg-gradient-to-br from-slate-50 to-slate-100">
      <!-- Content Wrapper with Proper Spacing -->
      <div class="p-6 lg:p-8 max-w-7xl">
        <!-- ============ WELCOME & HEADER SECTION ============ -->
        <div class="mb-8">
          <div
            class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
              <div class="flex items-center gap-4">
                <div
                  class="w-14 h-14 bg-gradient-to-br from-yellow-400 to-orange-500 rounded-full flex items-center justify-center shadow-lg">
                  <i class="fas fa-crown text-white text-2xl"></i>
                </div>
                <div>
                  <h1 class="text-3xl lg:text-4xl font-bold text-slate-900">
                    Admin Dashboard
                  </h1>
                  <p class="text-slate-600 text-sm">
                    System Management & Monitoring Hub
                  </p>
                </div>
              </div>
            </div>
            <div
              class="flex items-center gap-2 px-4 py-2 bg-green-100 rounded-full shadow-md">
              <div
                class="w-2.5 h-2.5 bg-green-500 rounded-full animate-pulse"></div>
              <span class="text-xs font-semibold text-green-700">System Active</span>
            </div>
          </div>
        </div>

        <!-- ============ SYSTEM SUMMARY SECTION ============ -->
        <div class="mb-10">
          <h2 class="text-2xl font-bold text-slate-900 mb-6">
            <i class="fas fa-chart-pie text-orange-600 mr-3"></i>System
            Overview
          </h2>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <!-- Total Files Uploaded -->
            <div
              class="bg-gradient-to-br from-blue-50 to-blue-100 rounded-xl p-6 border border-blue-200 shadow-lg hover:shadow-xl transition-all duration-300">
              <div class="flex items-start justify-between mb-4">
                <div
                  class="w-12 h-12 bg-blue-600 rounded-lg flex items-center justify-center flex-shrink-0">
                  <i class="fas fa-file-alt text-white text-lg"></i>
                </div>
                <span
                  class="text-xs font-bold text-blue-700 bg-blue-200 px-3 py-1 rounded-full whitespace-nowrap">
                  +<?php echo $month_customers; ?> this month
                </span>
              </div>
              <p class="text-slate-700 text-sm font-semibold mb-1">
                Total Customers
              </p>
              <h3 id="totalFiles" class="text-3xl font-bold text-blue-900">
                <?php echo number_format($total_customers); ?>
              </h3>
            </div>

            <!-- Total System Users -->
            <div
              class="bg-gradient-to-br from-green-50 to-green-100 rounded-xl p-6 border border-green-200 shadow-lg hover:shadow-xl transition-all duration-300">
              <div class="flex items-start justify-between mb-4">
                <div
                  class="w-12 h-12 bg-green-600 rounded-lg flex items-center justify-center flex-shrink-0">
                  <i class="fas fa-users text-white text-lg"></i>
                </div>
                <span
                  class="text-xs font-bold text-green-700 bg-green-200 px-3 py-1 rounded-full whitespace-nowrap">
                  +<?php echo $week_users; ?> this week
                </span>
              </div>
              <p class="text-slate-700 text-sm font-semibold mb-1">
                Active Users
              </p>
              <h3 id="totalUsers" class="text-3xl font-bold text-green-900">
                <?php echo number_format($total_users); ?>
              </h3>
            </div>

            <!-- Files Uploaded This Week -->
            <div
              class="bg-gradient-to-br from-orange-50 to-orange-100 rounded-xl p-6 border border-orange-200 shadow-lg hover:shadow-xl transition-all duration-300">
              <div class="flex items-start justify-between mb-4">
                <div
                  class="w-12 h-12 bg-orange-600 rounded-lg flex items-center justify-center flex-shrink-0">
                  <i class="fas fa-calendar-alt text-white text-lg"></i>
                </div>
                <span
                  class="text-xs font-bold text-orange-700 bg-orange-200 px-3 py-1 rounded-full whitespace-nowrap">
                  This Week
                </span>
              </div>
              <p class="text-slate-700 text-sm font-semibold mb-1">
                New Customers
              </p>
              <h3 id="weeklyFiles" class="text-3xl font-bold text-orange-900">
                <?php echo number_format($week_customers); ?>
              </h3>
            </div>
          </div>
        </div>

        <!-- ============ TWO COLUMN LAYOUT FOR LISTS ============ -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
          <!-- ============ RECENTLY ADDED CUSTOMERS ============ -->
          <div
            class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300">
            <div class="px-6 py-4 border-b border-gray-200">
              <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">
                  <i class="fas fa-user-plus text-blue-600 mr-3"></i>Latest
                  Customers
                </h3>
              </div>
            </div>
            <div class="p-4 space-y-3">
              <?php if ($recent_customers_result->num_rows > 0): ?>
                <?php while ($customer = $recent_customers_result->fetch_assoc()): ?>
                  <div
                    class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-all duration-300 border border-gray-200">
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-semibold text-slate-900 truncate">
                        Account: <?php echo htmlspecialchars($customer['account_number']); ?>
                      </p>
                      <p class="text-xs text-slate-600">
                        <?php echo htmlspecialchars($customer['customer_name'] ?: 'N/A'); ?>
                      </p>
                    </div>
                    <span class="text-xs text-slate-500 whitespace-nowrap">
                      <?php echo date('M d', strtotime($customer['created_at'])); ?>
                    </span>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-8">
                  <i class="fas fa-inbox text-slate-300 text-4xl mb-3 block"></i>
                  <p class="text-slate-500 text-sm font-semibold mb-1">
                    No customers yet
                  </p>
                  <p class="text-slate-400 text-xs">
                    Add your first customer to get started
                  </p>
                </div>
              <?php endif; ?>
            </div>
            <div class="p-4 border-t border-gray-100 bg-gray-50">
              <a
                href="managecustomers.php"
                class="inline-block text-xs font-bold text-white bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2 rounded-lg hover:shadow-lg transition-all duration-300">
                View All Customers
              </a>
            </div>
          </div>

          <!-- ============ RECENTLY ADDED SYSTEM USERS ============ -->
          <div
            class="bg-white rounded-xl shadow-lg border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300">
            <div class="px-6 py-4 border-b border-gray-200">
              <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-slate-900">
                  <i class="fas fa-user-tie text-green-600 mr-3"></i>Latest
                  Users
                </h3>
              </div>
            </div>
            <div class="p-4 space-y-3">
              <?php if ($recent_users_result->num_rows > 0): ?>
                <?php while ($user = $recent_users_result->fetch_assoc()): ?>
                  <div
                    class="flex items-center gap-3 p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition-all duration-300 border border-gray-200">
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-semibold text-slate-900 truncate">
                        <?php echo htmlspecialchars($user['full_name']); ?>
                      </p>
                      <p class="text-xs text-slate-600">
                        @<?php echo htmlspecialchars($user['user_name']); ?>
                      </p>
                    </div>
                    <span class="text-xs text-slate-500 whitespace-nowrap">
                      <?php echo date('M d', strtotime($user['created_at'])); ?>
                    </span>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-8">
                  <i class="fas fa-user-slash text-slate-300 text-4xl mb-3 block"></i>
                  <p class="text-slate-500 text-sm font-semibold mb-1">
                    No users yet
                  </p>
                  <p class="text-slate-400 text-xs">
                    Add system users to manage the platform
                  </p>
                </div>
              <?php endif; ?>
            </div>
            <?php if ($_SESSION['role'] === 'superadmin'): ?>
              <div class="p-4 border-t border-gray-100 bg-gray-50">
                <a
                  href="manageusers.php"
                  class="inline-block text-xs font-bold text-white bg-gradient-to-r from-green-600 to-green-700 px-4 py-2 rounded-lg hover:shadow-lg transition-all duration-300">
                  View All Users
                </a>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>
</body>

</html>