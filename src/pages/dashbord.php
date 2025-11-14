<?php
// Check if user is logged in
require __DIR__ . '/../api/check_session.php';
include __DIR__ . '/../config/config.php';
check_session();
$user = get_current_user();

// Prevent browser back button cache
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// If user data is empty, get it from session directly
if (empty($user) || !isset($user['full_name'])) {
  $user = [
    'user_id' => $_SESSION['user_id'] ?? 0,
    'full_name' => $_SESSION['full_name'] ?? 'User',
    'username' => $_SESSION['username'] ?? 'user',
    'email' => $_SESSION['email'] ?? '',
    'role' => $_SESSION['role'] ?? 'user'
  ];
}

// ============ FETCH DASHBOARD STATISTICS ============

// Total Customers (Files) - Count of customer documents
$total_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers");
$total_customers = $total_customers_result->fetch_assoc()['total'];

// Customers added this week
$week_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE YEARWEEK(created_at, 1) = YEARWEEK(CURDATE(), 1)");
$week_customers = $week_customers_result->fetch_assoc()['total'];

// Customers added today
$today_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE DATE(created_at) = CURDATE()");
$today_customers = $today_customers_result->fetch_assoc()['total'];

// Recently Added Customers (Last 10)
$recent_customers_result = $conn->query("SELECT customer_id, account_number, customer_name, created_at FROM customers ORDER BY created_at DESC LIMIT 10");

// Weekly upload data for chart (last 7 days)
$weekly_data = [];
for ($i = 6; $i >= 0; $i--) {
  $date = date('Y-m-d', strtotime("-$i days"));
  $count_result = $conn->query("SELECT COUNT(*) as count FROM customers WHERE DATE(created_at) = '$date'");
  $weekly_data[] = $count_result->fetch_assoc()['count'];
}

// Calculate percentage change for this month
$last_month_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE MONTH(created_at) = MONTH(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH)) AND YEAR(created_at) = YEAR(DATE_SUB(CURRENT_DATE(), INTERVAL 1 MONTH))");
$last_month_customers = $last_month_result->fetch_assoc()['total'];
$month_customers_result = $conn->query("SELECT COUNT(*) as total FROM customers WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
$month_customers = $month_customers_result->fetch_assoc()['total'];

$percentage_change = 0;
if ($last_month_customers > 0) {
  $percentage_change = round((($month_customers - $last_month_customers) / $last_month_customers) * 100);
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
  <!-- SweetAlert2 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <title>Dashboard - NWSDB Bandarawela</title>
</head>

<body
  class="font-inter bg-gradient-to-br from-slate-50 to-slate-200 min-h-screen">
  <!-- ============ MAIN LAYOUT CONTAINER ============ -->
  <div class="flex h-screen">
    <?php include __DIR__ . '/../components/sidenav.php'; ?>

    <!-- ============ MAIN CONTENT AREA ============ -->
    <main class="flex-1 overflow-hidden">
      <div class="h-full overflow-y-auto">
        <div class="p-4 sm:p-6 lg:p-8">
          <!-- ============ WELCOME BANNER SECTION ============ -->
          <div class="relative rounded-2xl overflow-hidden mb-8 shadow-2xl">
            <!-- Banner Image -->
            <img
              src="../assets/images/backgrounds/dashbord-banner.jpg"
              alt="Welcome Banner"
              class="w-full h-32 sm:h-40 md:h-48 lg:h-56 object-cover"
              onerror="this.src='https://via.placeholder.com/2000x400/3b82f6/ffffff?text=Welcome+to+NWSDB+Dashboard'" />

            <!-- Overlay Gradient -->
            <div
              class="absolute inset-0 bg-gradient-to-r from-blue-900/70 via-blue-800/50 to-transparent"></div>

            <!-- Welcome Text Content -->
            <div class="absolute inset-0 flex items-center">
              <div class="px-6 sm:px-8 lg:px-12">
                <h1
                  class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-bold text-white mb-2 drop-shadow-lg">
                  Welcome to NWSDB Dashboard
                </h1>
                <p
                  class="text-sm sm:text-base md:text-lg text-white/90 drop-shadow-md">
                  Customer Details Upload System - Bandarawela Branch
                </p>
              </div>
            </div>
          </div>

          <!-- ============ STATISTICS CARDS SECTION ============ -->
          <div
            class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-6 mb-8">
            <!-- Total Files Uploaded Card -->
            <div
              class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
              <div class="flex items-center justify-between mb-4">
                <div
                  class="w-12 h-12 bg-gradient-to-r from-blue-500 to-blue-600 rounded-xl flex items-center justify-center">
                  <i class="fas fa-file-upload text-white text-lg"></i>
                </div>
                <span
                  class="text-<?php echo $percentage_change >= 0 ? 'green' : 'red'; ?>-500 text-sm font-medium bg-<?php echo $percentage_change >= 0 ? 'green' : 'red'; ?>-50 px-2 py-1 rounded-full">
                  <?php echo $percentage_change >= 0 ? '+' : ''; ?><?php echo $percentage_change; ?>%
                </span>
              </div>
              <h3
                id="totalFilesCount"
                class="text-2xl sm:text-3xl font-bold text-gray-900 mb-1">
                <?php echo number_format($total_customers); ?>
              </h3>
              <p class="text-gray-600 text-sm font-medium">
                Total Files Uploaded
              </p>
            </div>

            <!-- This Week's Uploads -->
            <div
              class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
              <div class="flex items-center justify-between mb-4">
                <div
                  class="w-12 h-12 bg-gradient-to-r from-green-500 to-green-600 rounded-xl flex items-center justify-center">
                  <i class="fas fa-calendar-week text-white text-lg"></i>
                </div>
                <span
                  class="text-green-500 text-sm font-medium bg-green-50 px-2 py-1 rounded-full">This Week</span>
              </div>
              <h3
                id="weeklyFilesCount"
                class="text-2xl sm:text-3xl font-bold text-gray-900 mb-1">
                <?php echo number_format($week_customers); ?>
              </h3>
              <p class="text-gray-600 text-sm font-medium">Files This Week</p>
            </div>

            <!-- Today's Uploads -->
            <div
              class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
              <div class="flex items-center justify-between mb-4">
                <div
                  class="w-12 h-12 bg-gradient-to-r from-purple-500 to-purple-600 rounded-xl flex items-center justify-center">
                  <i class="fas fa-calendar-day text-white text-lg"></i>
                </div>
                <span
                  class="text-blue-500 text-sm font-medium bg-blue-50 px-2 py-1 rounded-full">Today</span>
              </div>
              <h3
                id="todayFilesCount"
                class="text-2xl sm:text-3xl font-bold text-gray-900 mb-1">
                <?php echo number_format($today_customers); ?>
              </h3>
              <p class="text-gray-600 text-sm font-medium">Files Today</p>
            </div>
          </div>

          <!-- ============ RECENT CUSTOMERS SECTION ============ -->
          <div
            class="mt-8 bg-white rounded-2xl p-6 shadow-lg border border-gray-100">
            <div class="flex items-center justify-between mb-6">
              <h3 class="text-xl font-bold text-gray-900">
                Recent Customers
              </h3>
              <a
                href="customers.php"
                class="text-blue-600 hover:text-blue-800 text-sm font-semibold transition-colors duration-300 flex items-center">
                View All
                <i class="fas fa-arrow-right ml-2"></i>
              </a>
            </div>

            <!-- Customer List -->
            <div class="space-y-3 max-h-96 overflow-y-auto" id="recentCustomersList">
              <?php if ($recent_customers_result->num_rows > 0): ?>
                <?php
                $customer_count = 0;
                while ($customer = $recent_customers_result->fetch_assoc()):
                  $customer_count++;
                  // Calculate time ago
                  $created_time = strtotime($customer['created_at']);
                  $now = time();
                  $diff = $now - $created_time;

                  if ($diff < 3600) {
                    $time_ago = floor($diff / 60) . ' minutes ago';
                  } elseif ($diff < 86400) {
                    $hours = floor($diff / 3600);
                    $time_ago = $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
                  } elseif ($diff < 604800) {
                    $days = floor($diff / 86400);
                    $time_ago = $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
                  } else {
                    $time_ago = date('M d, Y', $created_time);
                  }
                ?>
                  <!-- Customer Item <?php echo $customer_count; ?> -->
                  <div
                    class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-xl transition-all duration-300">
                    <div class="flex-1 min-w-0">
                      <h4 class="text-sm font-semibold text-gray-900">
                        <?php echo htmlspecialchars($customer['account_number']); ?>
                      </h4>
                      <p class="text-xs text-gray-500 truncate">
                        <?php echo htmlspecialchars($customer['customer_name'] ?: 'N/A'); ?>
                      </p>
                    </div>
                    <span class="text-xs text-gray-400 ml-4 flex-shrink-0"><?php echo $time_ago; ?></span>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-12">
                  <i class="fas fa-inbox text-gray-300 text-5xl mb-4"></i>
                  <p class="text-gray-500 text-base font-semibold mb-2">
                    No Customers Yet
                  </p>
                  <p class="text-gray-400 text-sm">
                    Customer records will appear here once they are added to the system.
                  </p>
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ JAVASCRIPT SECTION ============ -->
  <script>
    // ============ DATABASE FUNCTIONS ============

    // Function to fetch data from database
    async function fetchDashboardData() {
      try {
        const response = await fetch('../api/dashboard_stats.php');
        if (!response.ok) {
          throw new Error('Failed to fetch dashboard data');
        }
        const result = await response.json();

        if (result.success) {
          return result.data;
        } else {
          console.error('Error from API:', result.error);
          return null;
        }
      } catch (error) {
        console.error('Error fetching dashboard data:', error);
        return null;
      }
    }

    // Function to update statistics cards
    function updateStatistics(data) {
      if (!data) return;

      // Update counts with animation
      animateValue('totalFilesCount', parseInt(document.getElementById('totalFilesCount').textContent.replace(/,/g, '')), data.totalFiles, 1000);
      animateValue('weeklyFilesCount', parseInt(document.getElementById('weeklyFilesCount').textContent.replace(/,/g, '')), data.weeklyFiles, 1000);
      animateValue('todayFilesCount', parseInt(document.getElementById('todayFilesCount').textContent.replace(/,/g, '')), data.todayFiles, 1000);
    }

    // Function to animate number changes
    function animateValue(id, start, end, duration) {
      const element = document.getElementById(id);
      if (!element) return;

      const range = end - start;
      const increment = range / (duration / 16); // 60fps
      let current = start;

      const timer = setInterval(() => {
        current += increment;
        if ((increment > 0 && current >= end) || (increment < 0 && current <= end)) {
          current = end;
          clearInterval(timer);
        }
        element.textContent = Math.floor(current).toLocaleString();
      }, 16);
    }

    // Function to update recent customers list
    function updateRecentCustomers(customers) {
      const listContainer = document.getElementById('recentCustomersList');
      if (!listContainer || !customers || customers.length === 0) return;

      let html = '';
      customers.forEach((customer, index) => {
        html += `
          <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-xl transition-all duration-300">
            <div class="flex-1 min-w-0">
              <h4 class="text-sm font-semibold text-gray-900">
                ${escapeHtml(customer.account_number)}
              </h4>
              <p class="text-xs text-gray-500 truncate">
                ${escapeHtml(customer.name)}
              </p>
            </div>
            <span class="text-xs text-gray-400 ml-4 flex-shrink-0">${escapeHtml(customer.time_ago)}</span>
          </div>
        `;
      });

      listContainer.innerHTML = html;
    }

    // Helper function to escape HTML
    function escapeHtml(text) {
      const div = document.createElement('div');
      div.textContent = text;
      return div.innerHTML;
    }

    // ============ CHART INITIALIZATION ============

    let weeklyChart = null;

    function initializeChart(weeklyData = <?php echo json_encode($weekly_data); ?>, weeklyLabels = null) {
      const canvas = document.getElementById('weeklyChart');
      if (!canvas) return; // Chart canvas doesn't exist on this page

      const ctx = canvas.getContext('2d');

      // Destroy existing chart if it exists
      if (weeklyChart) {
        weeklyChart.destroy();
      }

      // Use default labels if not provided
      if (!weeklyLabels) {
        weeklyLabels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
      }

      weeklyChart = new Chart(ctx, {
        type: 'line',
        data: {
          labels: weeklyLabels,
          datasets: [{
            label: 'Files Uploaded',
            data: weeklyData,
            borderColor: '#3b82f6',
            backgroundColor: 'rgba(59, 130, 246, 0.1)',
            borderWidth: 3,
            fill: true,
            tension: 0.4,
            pointBackgroundColor: '#3b82f6',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 2,
            pointRadius: 6,
            pointHoverRadius: 8,
            pointHoverBackgroundColor: '#1d4ed8',
            pointHoverBorderColor: '#ffffff',
          }],
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              display: false,
            },
            tooltip: {
              backgroundColor: 'rgba(0, 0, 0, 0.8)',
              titleColor: 'white',
              bodyColor: 'white',
              borderColor: '#3b82f6',
              borderWidth: 1,
              cornerRadius: 8,
              displayColors: false,
              callbacks: {
                label: function(context) {
                  return `Files: ${context.parsed.y}`;
                },
              },
            },
          },
          scales: {
            y: {
              beginAtZero: true,
              grid: {
                color: 'rgba(0, 0, 0, 0.05)',
                drawBorder: false,
              },
              ticks: {
                color: '#6b7280',
                font: {
                  size: 12,
                },
                padding: 10,
                callback: function(value) {
                  return value + ' files';
                },
              },
              border: {
                display: false,
              },
            },
            x: {
              grid: {
                display: false,
                drawBorder: false,
              },
              ticks: {
                color: '#6b7280',
                font: {
                  size: 12,
                },
                padding: 10,
              },
              border: {
                display: false,
              },
            },
          },
          interaction: {
            intersect: false,
            mode: 'index',
          },
          elements: {
            point: {
              hoverBackgroundColor: '#1d4ed8',
            },
          },
        },
      });
    }

    // ============ EVENT HANDLERS ============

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
          fetch('../../src/api/logout.php', {
              method: 'POST'
            })
            .then(() => {
              // Logout successful, redirect to index
              window.location.href = '../../index.php';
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
        // Close menu
        sidebar.classList.remove('translate-x-0');
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('hidden');
        document.body.style.overflow = '';
      } else {
        // Open menu
        sidebar.classList.remove('-translate-x-full');
        sidebar.classList.add('translate-x-0');
        overlay.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
      }
    }

    // Add click event to mobile menu toggle button
    document
      .getElementById('mobileMenuToggle')
      ?.addEventListener('click', toggleMobileMenu);

    // Add click event to overlay to close menu
    document
      .getElementById('mobileOverlay')
      ?.addEventListener('click', toggleMobileMenu);

    // Close mobile menu when clicking on navigation links
    document.querySelectorAll('#sidebar a').forEach((link) => {
      link.addEventListener('click', function() {
        if (window.innerWidth < 1024) {
          toggleMobileMenu();
        }
      });
    });

    // Function to refresh dashboard data (with real-time updates)
    async function refreshDashboard() {
      const data = await fetchDashboardData();
      if (data) {
        updateStatistics(data);
        updateRecentCustomers(data.recentCustomers);
        initializeChart(data.weeklyData, data.weeklyLabels);

        // Show notification for new uploads (optional)
        const currentTotal = parseInt(document.getElementById('totalFilesCount').textContent.replace(/,/g, ''));
        if (currentTotal < data.totalFiles && currentTotal > 0) {
          showNotification('New customer files uploaded!', 'info');
        }
      }
    }

    // Function to show notifications
    function showNotification(message, type = 'info') {
      const Toast = Swal.mixin({
        toast: true,
        position: 'top-end',
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        didOpen: (toast) => {
          toast.addEventListener('mouseenter', Swal.stopTimer);
          toast.addEventListener('mouseleave', Swal.resumeTimer);
        }
      });

      Toast.fire({
        icon: type,
        title: message
      });
    }

    // ============ INITIALIZATION ============

    // Initialize dashboard when page loads
    document.addEventListener('DOMContentLoaded', async function() {
      // Initialize chart if canvas exists
      initializeChart();

      // Set up periodic refresh (every 30 seconds for real-time updates)
      setInterval(refreshDashboard, 30000);

      // Initialize real-time clock
      updateDateTime();
      setInterval(updateDateTime, 1000);
    });

    // Update date and time display
    function updateDateTime() {
      const now = new Date();
      const options = {
        weekday: 'long',
        year: 'numeric',
        month: 'long',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
      };

      const dateTimeElements = document.querySelectorAll('.current-datetime');
      dateTimeElements.forEach((element) => {
        element.textContent = now.toLocaleDateString('en-US', options);
      });
    }

    // ============ RESPONSIVE HANDLERS ============

    // Handle window resize
    window.addEventListener('resize', function() {
      if (weeklyChart) {
        weeklyChart.resize();
      }
    });

    // ============ PREVENT BROWSER BACK BUTTON ============
    // Push a new history state to prevent back navigation
    (function() {
      history.pushState(null, null, location.href);
      window.addEventListener('popstate', function(event) {
        history.pushState(null, null, location.href);
        Swal.fire({
          icon: 'warning',
          title: 'Access Denied',
          text: 'You cannot go back. Please use the logout button.',
          confirmButtonText: 'OK'
        });
      });
    })();
  </script>
  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
</body>

</html>