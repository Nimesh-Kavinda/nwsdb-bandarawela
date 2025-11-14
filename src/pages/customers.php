<?php
require __DIR__ . '/../api/check_session.php';
include __DIR__ . '/../config/config.php';
check_session();

// Prevent browser back button cache
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// ============ FETCH CUSTOMERS WITH FILTERS ============
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$region_filter = isset($_GET['region']) ? trim($_GET['region']) : '';
$area_filter = isset($_GET['area']) ? trim($_GET['area']) : '';
$wss_filter = isset($_GET['wss']) ? trim($_GET['wss']) : '';

// Build query
$query = "SELECT 
    c.customer_id,
    c.account_number,
    c.customer_name,
    c.file_name,
    c.file_path,
    c.status,
    c.created_at,
    wss.wss_code,
    wss.wss_name,
    a.area_code,
    a.area_name,
    r.region_code,
    r.region_name,
    u.full_name as created_by
  FROM customers c
  JOIN water_supply_schemes wss ON c.wss_id = wss.wss_id
  JOIN areas a ON wss.area_id = a.area_id
  JOIN regions r ON a.region_id = r.region_id
  LEFT JOIN users u ON c.created_by = u.id
  WHERE 1=1";

$params = [];
$types = '';

if (!empty($search)) {
  $query .= " AND (c.account_number LIKE ? OR c.customer_name LIKE ?)";
  $search_param = "%$search%";
  $params[] = $search_param;
  $params[] = $search_param;
  $types .= 'ss';
}

if (!empty($wss_filter)) {
  $query .= " AND wss.wss_id = ?";
  $params[] = intval($wss_filter);
  $types .= 'i';
}

if (!empty($area_filter)) {
  $query .= " AND a.area_id = ?";
  $params[] = intval($area_filter);
  $types .= 'i';
}

if (!empty($region_filter)) {
  $query .= " AND r.region_id = ?";
  $params[] = intval($region_filter);
  $types .= 'i';
}

$query .= " ORDER BY c.created_at DESC";

$stmt = $conn->prepare($query);
if (!empty($params)) {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$customers_result = $stmt->get_result();

// Fetch all regions for filter
$regions_result = $conn->query("SELECT region_id, region_code, region_name FROM regions WHERE status = 'active' ORDER BY region_name");

// Fetch all areas for filter
$areas_result = $conn->query("SELECT area_id, region_id, area_code, area_name FROM areas WHERE status = 'active' ORDER BY area_name");

// Fetch all WSS for filter
$wss_result = $conn->query("SELECT wss_id, area_id, wss_code, wss_name FROM water_supply_schemes WHERE status = 'active' ORDER BY wss_name");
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
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
  <link
    rel="shortcut icon"
    href="../assets/images/favicon.png"
    type="image/x-icon" />
  <title>Customer List - NWSDB Bandarawela</title>
  <style>
    /* PDF Modal Styles */
    .pdf-modal {
      display: none;
      position: fixed;
      z-index: 9999;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0, 0, 0, 0.7);
      backdrop-filter: blur(8px);
      animation: fadeIn 0.3s ease-in-out;
    }

    .pdf-modal.active {
      display: flex;
      align-items: center;
      justify-content: center;
    }

    .pdf-modal-content {
      background-color: #fff;
      margin: auto;
      border-radius: 16px;
      width: 90%;
      max-width: 1000px;
      max-height: 90vh;
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
      animation: slideUp 0.3s ease-out;
      display: flex;
      flex-direction: column;
    }

    .pdf-modal-header {
      padding: 20px 24px;
      border-bottom: 1px solid #e2e8f0;
      display: flex;
      justify-content: space-between;
      align-items: center;
      background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
      border-radius: 16px 16px 0 0;
    }

    .pdf-modal-header h2 {
      margin: 0;
      color: #fff;
      font-size: 1.25rem;
      font-weight: 600;
    }

    .pdf-modal-body {
      padding: 0;
      overflow-y: auto;
      flex: 1;
      min-height: 400px;
    }

    .pdf-modal-body iframe {
      width: 100%;
      height: 75vh;
      border: none;
    }

    .close-modal {
      color: #fff;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
      background: rgba(255, 255, 255, 0.2);
      border: none;
      width: 36px;
      height: 36px;
      border-radius: 8px;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: all 0.3s ease;
    }

    .close-modal:hover,
    .close-modal:focus {
      background: rgba(255, 255, 255, 0.3);
      transform: rotate(90deg);
    }

    @keyframes fadeIn {
      from {
        opacity: 0;
      }

      to {
        opacity: 1;
      }
    }

    @keyframes slideUp {
      from {
        transform: translateY(50px);
        opacity: 0;
      }

      to {
        transform: translateY(0);
        opacity: 1;
      }
    }

    /* Loading spinner */
    .pdf-loading {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 400px;
      flex-direction: column;
    }

    .spinner {
      border: 4px solid #f3f4f6;
      border-top: 4px solid #3b82f6;
      border-radius: 50%;
      width: 50px;
      height: 50px;
      animation: spin 1s linear infinite;
    }

    @keyframes spin {
      0% {
        transform: rotate(0deg);
      }

      100% {
        transform: rotate(360deg);
      }
    }
  </style>
</head>

<body
  class="font-inter bg-gradient-to-br from-slate-50 to-slate-200 min-h-screen">
  <!-- ============ SWEETALERT2 SCRIPT ============ -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

  <!-- ============ PDF PREVIEW MODAL ============ -->
  <div id="pdfModal" class="pdf-modal">
    <div class="pdf-modal-content">
      <div class="pdf-modal-header">
        <h2>
          <i class="fas fa-file-pdf mr-2"></i>
          <span id="pdfModalTitle">Customer Document Preview</span>
        </h2>
        <button class="close-modal" onclick="closePDFModal()">
          <i class="fas fa-times"></i>
        </button>
      </div>
      <div class="pdf-modal-body" id="pdfModalBody">
        <div class="pdf-loading">
          <div class="spinner"></div>
          <p class="text-gray-600 mt-4">Loading PDF...</p>
        </div>
      </div>
    </div>
  </div>

  <!-- ============ MAIN LAYOUT CONTAINER ============ -->
  <div class="flex h-screen">
    <!-- ============ INCLUDE SIDENAV COMPONENT ============ -->
    <?php include __DIR__ . '/../components/sidenav.php'; ?>

    <!-- ============ MAIN CONTENT AREA ============ -->
    <main class="flex-1 overflow-hidden">
      <div class="h-full overflow-y-auto">
        <div class="p-4 sm:p-6 lg:p-8">
          <!-- ============ PAGE HEADER SECTION ============ -->
          <div class="mb-8">
            <h1 class="text-3xl sm:text-4xl font-bold text-gray-900 mb-2">
              <i class="fas fa-users text-blue-600 mr-3"></i>Customer List
            </h1>
            <p class="text-gray-600 text-sm sm:text-base">
              View and manage all customer details
            </p>
          </div>

          <!-- ============ FILTER SECTION ============ -->
          <div class="space-y-4 mb-8">
            <!-- Search Section -->
            <div
              class="bg-white rounded-xl p-4 shadow-md border border-gray-100 hover:shadow-lg transition-all duration-300">
              <h3 class="text-sm font-bold text-gray-900 mb-3">
                <i class="fas fa-search text-blue-600 mr-2"></i>Search
              </h3>
              <div class="flex gap-2">
                <input
                  type="text"
                  id="searchAccount"
                  name="search"
                  value="<?php echo htmlspecialchars($search); ?>"
                  placeholder="Search by account number or customer name..."
                  class="flex-1 px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm" />
                <button
                  type="button"
                  onclick="searchCustomers()"
                  class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-lg hover:from-blue-700 hover:to-blue-800 transition-all duration-300 transform hover:scale-105 shadow-md text-sm whitespace-nowrap">
                  <i class="fas fa-search mr-1.5"></i>Search
                </button>
              </div>
            </div>

            <!-- Filter Section -->
            <div
              class="bg-white rounded-xl p-4 shadow-md border border-gray-100 hover:shadow-lg transition-all duration-300">
              <h3 class="text-sm font-bold text-gray-900 mb-3">
                <i class="fas fa-filter text-blue-600 mr-2"></i>Filters
              </h3>

              <div
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                <!-- Filter by Region -->
                <div>
                  <label
                    for="filterRegion"
                    class="block text-xs font-semibold text-gray-700 mb-1.5">
                    Region
                  </label>
                  <select
                    id="filterRegion"
                    name="region"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white text-sm"
                    onchange="applyFilters()">
                    <option value="">All Regions</option>
                    <?php while ($region = $regions_result->fetch_assoc()): ?>
                      <option value="<?php echo $region['region_id']; ?>"
                        <?php echo ($region_filter == $region['region_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($region['region_code'] . ' - ' . $region['region_name']); ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <!-- Filter by Area -->
                <div>
                  <label
                    for="filterArea"
                    class="block text-xs font-semibold text-gray-700 mb-1.5">
                    Area
                  </label>
                  <select
                    id="filterArea"
                    name="area"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white text-sm"
                    onchange="applyFilters()">
                    <option value="">All Areas</option>
                    <?php
                    $areas_result->data_seek(0);
                    while ($area = $areas_result->fetch_assoc()):
                    ?>
                      <option value="<?php echo $area['area_id']; ?>"
                        data-region="<?php echo $area['region_id']; ?>"
                        <?php echo ($area_filter == $area['area_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($area['area_code'] . ' - ' . $area['area_name']); ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                </div>

                <!-- Filter by WSS -->
                <div>
                  <label
                    for="filterWSS"
                    class="block text-xs font-semibold text-gray-700 mb-1.5">
                    WSS
                  </label>
                  <select
                    id="filterWSS"
                    name="wss"
                    class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white text-sm"
                    onchange="applyFilters()">
                    <option value="">All WSS</option>
                    <?php
                    $wss_result->data_seek(0);
                    while ($wss = $wss_result->fetch_assoc()):
                    ?>
                      <option value="<?php echo $wss['wss_id']; ?>"
                        data-area="<?php echo $wss['area_id']; ?>"
                        <?php echo ($wss_filter == $wss['wss_id']) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($wss['wss_code'] . ' - ' . $wss['wss_name']); ?>
                      </option>
                    <?php endwhile; ?>
                  </select>
                </div>
              </div>

              <!-- Reset Filter Button -->
              <div class="mt-3 flex justify-end">
                <button
                  type="button"
                  onclick="resetFilters()"
                  class="px-4 py-2 bg-gradient-to-r from-gray-400 to-gray-500 text-white text-sm font-semibold rounded-lg hover:from-gray-500 hover:to-gray-600 transition-all duration-300 transform hover:scale-105 shadow-md">
                  <i class="fas fa-redo mr-1.5"></i>Reset
                </button>
              </div>
            </div>
          </div>

          <!-- ============ CUSTOMER LIST SECTION ============ -->
          <div
            class="bg-white rounded-2xl shadow-lg border border-gray-100 overflow-hidden hover:shadow-xl transition-all duration-300">
            <div class="p-6 border-b border-gray-100">
              <h2 class="text-lg font-bold text-gray-900">
                <i class="fas fa-list text-blue-600 mr-2"></i>Customer Records
              </h2>
            </div>

            <!-- Customer List Container -->
            <div id="customerListContainer" class="divide-y divide-gray-100">
              <?php if ($customers_result->num_rows > 0): ?>
                <?php while ($customer = $customers_result->fetch_assoc()): ?>
                  <div
                    class="p-4 sm:p-6 hover:bg-gray-50 transition-all duration-300 border-b border-gray-100">
                    <div
                      class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                      <!-- Customer Info -->
                      <div class="flex-1">
                        <div class="mb-3">
                          <h3 class="text-base sm:text-lg font-bold text-gray-900">
                            <?php echo htmlspecialchars($customer['account_number']); ?>
                          </h3>
                          <p class="text-xs sm:text-sm text-gray-600">
                            <?php echo htmlspecialchars($customer['customer_name'] ?: 'N/A'); ?>
                          </p>
                        </div>

                        <!-- Details Grid -->
                        <div
                          class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-3 text-xs">
                          <div>
                            <span class="text-gray-500">Region:</span>
                            <p class="font-semibold text-gray-900">
                              <?php echo htmlspecialchars($customer['region_code']); ?>
                            </p>
                          </div>
                          <div>
                            <span class="text-gray-500">Area:</span>
                            <p class="font-semibold text-gray-900">
                              <?php echo htmlspecialchars($customer['area_code']); ?>
                            </p>
                          </div>
                          <div>
                            <span class="text-gray-500">WSS:</span>
                            <p class="font-semibold text-gray-900">
                              <?php echo htmlspecialchars($customer['wss_code']); ?>
                            </p>
                          </div>
                          <div>
                            <span class="text-gray-500">Created By:</span>
                            <p class="font-semibold text-gray-900">
                              <?php echo htmlspecialchars($customer['created_by'] ?: 'Unknown'); ?>
                            </p>
                          </div>
                          <div>
                            <span class="text-gray-500">Date:</span>
                            <p class="font-semibold text-gray-900">
                              <?php echo date('d/m/Y', strtotime($customer['created_at'])); ?>
                            </p>
                          </div>
                        </div>
                      </div>

                      <!-- Action Buttons (View and Download only) -->
                      <div
                        class="flex gap-2 sm:gap-3 flex-wrap sm:flex-nowrap flex-shrink-0 justify-end">
                        <button
                          onclick="viewPDF(<?php echo $customer['customer_id']; ?>, '<?php echo htmlspecialchars($customer['file_path']); ?>')"
                          class="flex items-center justify-center gap-2 px-3 py-2 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-300 transform hover:scale-105 shadow-md text-xs sm:text-sm"
                          title="View PDF">
                          <i class="fas fa-eye"></i>
                          <span class="hidden sm:inline">View</span>
                        </button>
                        <button
                          onclick="downloadPDF('<?php echo htmlspecialchars($customer['file_path']); ?>', '<?php echo htmlspecialchars($customer['account_number']); ?>')"
                          class="flex items-center justify-center gap-2 px-3 py-2 bg-gradient-to-r from-green-500 to-green-600 text-white font-semibold rounded-lg hover:from-green-600 hover:to-green-700 transition-all duration-300 transform hover:scale-105 shadow-md text-xs sm:text-sm"
                          title="Download PDF">
                          <i class="fas fa-download"></i>
                          <span class="hidden sm:inline">Download</span>
                        </button>
                      </div>
                    </div>
                  </div>
                <?php endwhile; ?>
              <?php else: ?>
                <!-- Empty State -->
                <div class="text-center py-12">
                  <i class="fas fa-inbox text-gray-400 text-5xl mb-4 block"></i>
                  <p class="text-gray-600 text-lg font-semibold mb-2">
                    No customers found
                  </p>
                  <p class="text-gray-500 text-sm">
                    <?php if (!empty($search) || !empty($region_filter) || !empty($area_filter) || !empty($wss_filter)): ?>
                      No customers found matching your filters. Try adjusting your search criteria.
                    <?php else: ?>
                      No customer records available yet.
                    <?php endif; ?>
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
    // ============ SEARCH CUSTOMERS ============
    function searchCustomers() {
      const searchValue = document.getElementById('searchAccount').value;
      const currentUrl = new URL(window.location.href);

      if (searchValue.trim()) {
        currentUrl.searchParams.set('search', searchValue);
      } else {
        currentUrl.searchParams.delete('search');
      }

      window.location.href = currentUrl.toString();
    }

    // Allow search on Enter key
    document.getElementById('searchAccount')?.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        searchCustomers();
      }
    });

    // ============ APPLY FILTERS ============
    function applyFilters() {
      const region = document.getElementById('filterRegion').value;
      const area = document.getElementById('filterArea').value;
      const wss = document.getElementById('filterWSS').value;
      const search = document.getElementById('searchAccount').value;

      const currentUrl = new URL(window.location.href);

      // Set or remove filter parameters
      if (region) currentUrl.searchParams.set('region', region);
      else currentUrl.searchParams.delete('region');

      if (area) currentUrl.searchParams.set('area', area);
      else currentUrl.searchParams.delete('area');

      if (wss) currentUrl.searchParams.set('wss', wss);
      else currentUrl.searchParams.delete('wss');

      if (search) currentUrl.searchParams.set('search', search);
      else currentUrl.searchParams.delete('search');

      window.location.href = currentUrl.toString();
    }

    // ============ RESET FILTERS ============
    function resetFilters() {
      window.location.href = 'customers.php';
    }

    // ============ VIEW PDF IN MODAL ============
    function viewPDF(customerId, filePath) {
      if (!filePath) {
        Swal.fire({
          icon: 'error',
          title: 'No Document',
          text: 'No PDF document found for this customer',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      // Add timestamp to prevent browser caching
      const timestamp = new Date().getTime();
      const pdfUrl = filePath + '?t=' + timestamp;

      // Open modal
      const modal = document.getElementById('pdfModal');
      const modalBody = document.getElementById('pdfModalBody');

      // Show loading state
      modalBody.innerHTML = `
        <div class="pdf-loading">
          <div class="spinner"></div>
          <p class="text-gray-600 mt-4">Loading PDF...</p>
        </div>
      `;

      modal.classList.add('active');
      document.body.style.overflow = 'hidden'; // Prevent background scrolling

      // Load PDF in iframe
      setTimeout(() => {
        modalBody.innerHTML = `<iframe src="${pdfUrl}" frameborder="0"></iframe>`;
      }, 300);
    }

    // ============ CLOSE PDF MODAL ============
    function closePDFModal() {
      const modal = document.getElementById('pdfModal');
      modal.classList.remove('active');
      document.body.style.overflow = 'auto'; // Restore scrolling

      // Clear iframe to stop PDF loading
      setTimeout(() => {
        document.getElementById('pdfModalBody').innerHTML = `
          <div class="pdf-loading">
            <div class="spinner"></div>
            <p class="text-gray-600 mt-4">Loading PDF...</p>
          </div>
        `;
      }, 300);
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
      const modal = document.getElementById('pdfModal');
      if (event.target === modal) {
        closePDFModal();
      }
    }

    // Close modal with ESC key
    document.addEventListener('keydown', function(event) {
      if (event.key === 'Escape') {
        const modal = document.getElementById('pdfModal');
        if (modal.classList.contains('active')) {
          closePDFModal();
        }
      }
    });

    // ============ DOWNLOAD PDF ============
    function downloadPDF(filePath, accountNumber) {
      if (!filePath) {
        Swal.fire({
          icon: 'error',
          title: 'No Document',
          text: 'No PDF document found for this customer',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      // Create temporary link and trigger download
      const link = document.createElement('a');
      link.href = filePath;
      link.download = accountNumber + '.pdf';
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      Swal.fire({
        icon: 'success',
        title: 'Download Started',
        text: 'PDF is being downloaded as ' + accountNumber + '.pdf',
        timer: 2000,
        showConfirmButton: false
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
    document
      .getElementById('mobileMenuToggle')
      ?.addEventListener('click', toggleMobileMenu);
    document
      .getElementById('mobileOverlay')
      ?.addEventListener('click', toggleMobileMenu);

    document.querySelectorAll('#sidebar a').forEach((link) => {
      link.addEventListener('click', function() {
        if (window.innerWidth < 1024) {
          toggleMobileMenu();
        }
      });
    });

    // ============ LOGOUT HANDLER ============
    function handleLogout() {
      Swal.fire({
        title: 'Logout',
        text: 'Are you sure you want to logout?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, Logout',
        cancelButtonText: 'Cancel',
        allowOutsideClick: false,
        allowEscapeKey: false
      }).then((result) => {
        if (result.isConfirmed) {
          fetch('../../src/api/logout.php', {
              method: 'POST'
            })
            .then(() => {
              window.location.href = '../../index.php';
            })
            .catch(() => {
              window.location.href = '../../index.php';
            });
        }
      });
    }

    // ============ BROWSER BACK BUTTON PREVENTION ============
    history.pushState(null, null, location.href);
    window.onpopstate = function() {
      history.pushState(null, null, location.href);
      Swal.fire({
        title: 'Access Denied',
        text: 'You cannot navigate back. Please use the logout button to exit.',
        icon: 'warning',
        confirmButtonColor: '#2563eb',
        allowOutsideClick: false,
        allowEscapeKey: false
      });
    };
  </script>
</body>

</html>