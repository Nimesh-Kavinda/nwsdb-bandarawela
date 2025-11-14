<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in and is admin or superadmin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])) {
  header('Location: ../pages/Auth/login.php');
  exit();
}

// ============ HANDLE DELETE CUSTOMER ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_customer') {
  header('Content-Type: application/json');

  try {
    $customer_id = intval($_POST['customer_id']);

    // Get customer file info before deleting
    $stmt = $conn->prepare("SELECT file_path FROM customers WHERE customer_id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 0) {
      echo json_encode(['success' => false, 'message' => 'Customer not found']);
      exit();
    }

    $customer = $result->fetch_assoc();
    $file_path = $customer['file_path'];

    // Delete from database
    $stmt = $conn->prepare("DELETE FROM customers WHERE customer_id = ?");
    $stmt->bind_param("i", $customer_id);

    if ($stmt->execute()) {
      // Delete file if exists
      if (!empty($file_path) && file_exists($file_path)) {
        unlink($file_path);
      }

      echo json_encode(['success' => true, 'message' => 'Customer deleted successfully']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to delete customer']);
    }

    $stmt->close();
    exit();
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit();
  }
}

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
  <link
    rel="shortcut icon"
    href="../assets/images/favicon.png"
    type="image/x-icon" />
  <!-- SweetAlert2 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <title>Manage Customers - NWSDB Admin</title>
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
      background: linear-gradient(135deg, #3853c9ff 0%, #8a799aff 100%);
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
      border-top: 4px solid #667eea;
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
  class="font-inter bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen">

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
          <p class="text-slate-600 mt-4">Loading PDF...</p>
        </div>
      </div>
    </div>
  </div>

  <!-- ============ MAIN LAYOUT CONTAINER ============ -->
  <div class="flex h-screen">
    <?php include '../components/adminsidenav.php'; ?>

    <!-- ============ MAIN CONTENT AREA ============ -->
    <main
      class="flex-1 overflow-y-auto bg-gradient-to-br from-slate-50 to-slate-100">
      <!-- Content Wrapper with Proper Spacing -->
      <div class="p-6 lg:p-8 max-w-7xl">
        <!-- ============ PAGE HEADER ============ -->
        <div class="mb-8">
          <div class="flex items-center gap-4">
            <div
              class="w-12 h-12 bg-gradient-to-br from-blue-400 to-blue-600 rounded-lg flex items-center justify-center shadow-lg">
              <i class="fas fa-users text-white text-xl"></i>
            </div>
            <div>
              <h1 class="text-3xl lg:text-4xl font-bold text-slate-900">
                Manage Customers
              </h1>
              <p class="text-slate-600 text-sm">
                View, search, and manage all customer records
              </p>
            </div>
          </div>
        </div>

        <!-- ============ FILTER SECTION ============ -->
        <div class="space-y-4 mb-8">
          <!-- Search Section -->
          <div
            class="bg-white rounded-lg p-4 shadow-md border border-slate-100 hover:shadow-lg transition-all duration-300">
            <h3 class="text-sm font-bold text-slate-900 mb-3">
              <i class="fas fa-search text-blue-600 mr-2"></i>Search
            </h3>
            <div class="flex gap-2">
              <input
                type="text"
                id="searchAccount"
                name="search"
                value="<?php echo htmlspecialchars($search); ?>"
                placeholder="Search by account number or customer name..."
                class="flex-1 px-4 py-2.5 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm" />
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
            class="bg-white rounded-lg p-4 shadow-md border border-slate-100 hover:shadow-lg transition-all duration-300">
            <h3 class="text-sm font-bold text-slate-900 mb-3">
              <i class="fas fa-filter text-blue-600 mr-2"></i>Filters
            </h3>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
              <!-- Filter by Region -->
              <div>
                <label
                  for="filterRegion"
                  class="block text-xs font-semibold text-slate-700 mb-1.5">
                  Region
                </label>
                <select
                  id="filterRegion"
                  name="region"
                  class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white text-sm"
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
                  class="block text-xs font-semibold text-slate-700 mb-1.5">
                  Area
                </label>
                <select
                  id="filterArea"
                  name="area"
                  class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white text-sm"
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
                  class="block text-xs font-semibold text-slate-700 mb-1.5">
                  WSS
                </label>
                <select
                  id="filterWSS"
                  name="wss"
                  class="w-full px-3 py-2 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white text-sm"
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

            <div class="mt-3 flex justify-end">
              <button
                type="button"
                onclick="resetFilters()"
                class="px-4 py-2 bg-gradient-to-r from-slate-400 to-slate-500 text-white text-sm font-semibold rounded-lg hover:from-slate-500 hover:to-slate-600 transition-all duration-300 transform hover:scale-105 shadow-md">
                <i class="fas fa-redo mr-1.5"></i>Reset
              </button>
            </div>
          </div>
        </div>

        <!-- ============ CUSTOMER LIST SECTION ============ -->
        <div
          class="bg-white rounded-lg shadow-lg border border-slate-100 overflow-hidden hover:shadow-xl transition-all duration-300">
          <div class="p-6 border-b border-slate-100">
            <h2 class="text-lg font-bold text-slate-900">
              <i class="fas fa-list text-blue-600 mr-2"></i>Customer Records
            </h2>
          </div>

          <!-- Customer List Container -->
          <div id="customerListContainer" class="divide-y divide-slate-100">
            <?php if ($customers_result->num_rows > 0): ?>
              <?php while ($customer = $customers_result->fetch_assoc()): ?>
                <div
                  class="p-4 sm:p-6 hover:bg-slate-50 transition-all duration-300 border-b border-slate-100">
                  <div
                    class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <!-- Customer Info -->
                    <div class="flex-1">
                      <div class="mb-3">
                        <h3 class="text-base sm:text-lg font-bold text-slate-900">
                          <?php echo htmlspecialchars($customer['account_number']); ?>
                        </h3>
                        <p class="text-xs sm:text-sm text-slate-600">
                          <?php echo htmlspecialchars($customer['customer_name'] ?: 'N/A'); ?>
                        </p>
                      </div>

                      <!-- Details Grid -->
                      <div
                        class="grid grid-cols-2 sm:grid-cols-5 gap-3 mt-3 text-xs">
                        <div>
                          <span class="text-slate-500">Region:</span>
                          <p class="font-semibold text-slate-900">
                            <?php echo htmlspecialchars($customer['region_code']); ?>
                          </p>
                        </div>
                        <div>
                          <span class="text-slate-500">Area:</span>
                          <p class="font-semibold text-slate-900">
                            <?php echo htmlspecialchars($customer['area_code']); ?>
                          </p>
                        </div>
                        <div>
                          <span class="text-slate-500">WSS:</span>
                          <p class="font-semibold text-slate-900">
                            <?php echo htmlspecialchars($customer['wss_code']); ?>
                          </p>
                        </div>
                        <div>
                          <span class="text-slate-500">Created By:</span>
                          <p class="font-semibold text-slate-900">
                            <?php echo htmlspecialchars($customer['created_by'] ?: 'Unknown'); ?>
                          </p>
                        </div>
                        <div>
                          <span class="text-slate-500">Date:</span>
                          <p class="font-semibold text-slate-900">
                            <?php echo date('d/m/Y', strtotime($customer['created_at'])); ?>
                          </p>
                        </div>
                      </div>
                    </div>

                    <!-- Action Buttons -->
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
                      <button
                        onclick="editCustomer(<?php echo $customer['customer_id']; ?>)"
                        class="flex items-center justify-center gap-2 px-3 py-2 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-semibold rounded-lg hover:from-amber-600 hover:to-amber-700 transition-all duration-300 transform hover:scale-105 shadow-md text-xs sm:text-sm"
                        title="Update Customer">
                        <i class="fas fa-edit"></i>
                        <span class="hidden sm:inline">Update</span>
                      </button>
                      <button
                        onclick="deleteCustomer(<?php echo $customer['customer_id']; ?>, '<?php echo htmlspecialchars($customer['account_number']); ?>')"
                        class="flex items-center justify-center gap-2 px-3 py-2 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-300 transform hover:scale-105 shadow-md text-xs sm:text-sm"
                        title="Delete Customer">
                        <i class="fas fa-trash"></i>
                        <span class="hidden sm:inline">Delete</span>
                      </button>
                    </div>
                  </div>
                </div>
              <?php endwhile; ?>
            <?php else: ?>
              <!-- Empty State -->
              <div class="text-center py-12">
                <i class="fas fa-inbox text-slate-400 text-5xl mb-4 block"></i>
                <p class="text-slate-600 text-lg font-semibold mb-2">
                  No customers added yet
                </p>
                <p class="text-slate-500 text-sm">
                  <?php if (!empty($search) || !empty($region_filter) || !empty($area_filter) || !empty($wss_filter)): ?>
                    No customers found matching your filters. Try adjusting your search criteria.
                  <?php else: ?>
                    Start by adding your first customer from the Add Customer page.
                  <?php endif; ?>
                </p>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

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
      window.location.href = 'managecustomers.php';
    }

    // ============ VIEW PDF IN MODAL ============
    function viewPDF(customerId, filePath) {
      if (!filePath) {
        Swal.fire({
          icon: 'error',
          title: 'No Document',
          text: 'No PDF document found for this customer',
          confirmButtonColor: '#0891b2'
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
          <p class="text-slate-600 mt-4">Loading PDF...</p>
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
            <p class="text-slate-600 mt-4">Loading PDF...</p>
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
          confirmButtonColor: '#0891b2'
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

    // ============ EDIT/UPDATE CUSTOMER ============
    function editCustomer(customerId) {
      window.location.href = `updatecustomer.php?id=${customerId}`;
    }

    // ============ DELETE CUSTOMER ============
    function deleteCustomer(customerId, accountNumber) {
      Swal.fire({
        title: 'Delete Customer?',
        html: `
          <p class="text-slate-700 mb-2">Are you sure you want to delete customer:</p>
          <p class="font-bold text-lg text-slate-900">${accountNumber}</p>
          <p class="text-sm text-red-600 mt-3">
            <i class="fas fa-exclamation-triangle mr-1"></i>
            This will permanently delete the customer record and associated PDF document.
          </p>
        `,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: '<i class="fas fa-trash mr-2"></i>Yes, Delete',
        cancelButtonText: 'Cancel',
        reverseButtons: true
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading
          Swal.fire({
            title: 'Deleting...',
            text: 'Please wait while we delete the customer',
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });

          // Send delete request
          const formData = new FormData();
          formData.append('action', 'delete_customer');
          formData.append('customer_id', customerId);

          fetch('managecustomers.php', {
              method: 'POST',
              body: formData
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                Swal.fire({
                  icon: 'success',
                  title: 'Deleted!',
                  text: data.message,
                  confirmButtonColor: '#0891b2'
                }).then(() => {
                  window.location.reload();
                });
              } else {
                Swal.fire({
                  icon: 'error',
                  title: 'Error!',
                  text: data.message,
                  confirmButtonColor: '#0891b2'
                });
              }
            })
            .catch(error => {
              Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'An error occurred while deleting the customer',
                confirmButtonColor: '#0891b2'
              });
              console.error('Error:', error);
            });
        }
      });
    }
  </script>
</body>

</html>