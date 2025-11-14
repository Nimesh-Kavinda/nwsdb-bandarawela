<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in and is admin or superadmin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])) {
  header('Location: ../pages/Auth/login.php');
  exit();
}

// Get customer ID
$customer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($customer_id <= 0) {
  header('Location: managecustomers.php');
  exit();
}

// Handle Update Customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_customer') {
  header('Content-Type: application/json');

  try {
    $customer_id = intval($_POST['customer_id']);
    $wss_id = intval($_POST['wss_id']);
    $account_number = trim($_POST['account_number']);
    $customer_name = trim($_POST['customer_name'] ?? '');

    // Validation
    if ($wss_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Please select a WSS']);
      exit();
    }

    if (empty($account_number)) {
      echo json_encode(['success' => false, 'message' => 'Account number is required']);
      exit();
    }

    // Check if account number already exists (excluding current customer)
    $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE account_number = ? AND customer_id != ?");
    $stmt->bind_param("si", $account_number, $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Account number already exists']);
      exit();
    }

    // Get current file info
    $stmt = $conn->prepare("SELECT file_path, file_name, account_number FROM customers WHERE customer_id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $current_customer = $result->fetch_assoc();
    $old_file_path = $current_customer['file_path'];
    $old_account_number = $current_customer['account_number'];

    $new_file_path = $old_file_path;
    $new_file_name = $current_customer['file_name'];

    // Check if new file is uploaded
    if (isset($_FILES['pdfFile']) && $_FILES['pdfFile']['error'] === UPLOAD_ERR_OK) {
      $file = $_FILES['pdfFile'];
      $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

      // Validate file type
      if ($file_ext !== 'pdf') {
        echo json_encode(['success' => false, 'message' => 'Only PDF files are allowed']);
        exit();
      }

      // Validate file size (10MB)
      if ($file['size'] > 10 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'File size must be less than 10MB']);
        exit();
      }

      // Upload directory
      $upload_dir = '../../uploads/customer_documents/';
      if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
      }

      // New file name (replace slashes with underscores for file system safety)
      $safe_filename = str_replace('/', '_', $account_number);
      $new_file_name = $safe_filename . '.pdf';
      $new_file_path = $upload_dir . $new_file_name;

      // Move uploaded file
      if (!move_uploaded_file($file['tmp_name'], $new_file_path)) {
        echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
        exit();
      }

      // Delete old file if it exists and is different
      if (!empty($old_file_path) && file_exists($old_file_path) && $old_file_path !== $new_file_path) {
        unlink($old_file_path);
      }
    } else {
      // If account number changed, rename existing file
      if ($account_number !== $old_account_number && !empty($old_file_path) && file_exists($old_file_path)) {
        $upload_dir = '../../uploads/customer_documents/';
        // Replace slashes with underscores for file system safety
        $safe_filename = str_replace('/', '_', $account_number);
        $new_file_name = $safe_filename . '.pdf';
        $new_file_path = $upload_dir . $new_file_name;

        // Attempt to rename the file
        if (!rename($old_file_path, $new_file_path)) {
          echo json_encode(['success' => false, 'message' => 'Failed to rename document file. Account number may already exist. Please try with a different account number.']);
          exit();
        }
      }
    }

    // Update database
    $stmt = $conn->prepare("UPDATE customers SET wss_id = ?, account_number = ?, customer_name = ?, file_name = ?, file_path = ? WHERE customer_id = ?");
    $stmt->bind_param("issssi", $wss_id, $account_number, $customer_name, $new_file_name, $new_file_path, $customer_id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Customer updated successfully']);
    } else {
      // If database update fails and we renamed a file, try to rename it back
      if ($account_number !== $old_account_number && !empty($old_file_path) && file_exists($new_file_path)) {
        @rename($new_file_path, $old_file_path);
      }
      echo json_encode(['success' => false, 'message' => 'Failed to update customer']);
    }

    $stmt->close();
    exit();
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
    exit();
  }
}

// Fetch customer data
$stmt = $conn->prepare("SELECT 
    c.*,
    wss.wss_id,
    wss.area_id,
    a.region_id
  FROM customers c
  JOIN water_supply_schemes wss ON c.wss_id = wss.wss_id
  JOIN areas a ON wss.area_id = a.area_id
  WHERE c.customer_id = ?");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
  header('Location: managecustomers.php');
  exit();
}

$customer = $result->fetch_assoc();

// Fetch regions
$regions_result = $conn->query("SELECT region_id, region_code, region_name FROM regions WHERE status = 'active' ORDER BY region_name");

// Fetch areas
$areas_result = $conn->query("SELECT area_id, region_id, area_code, area_name FROM areas WHERE status = 'active' ORDER BY area_name");
$areas_data = [];
while ($area = $areas_result->fetch_assoc()) {
  $areas_data[] = $area;
}

// Fetch WSS
$wss_result = $conn->query("SELECT wss_id, area_id, wss_code, wss_name FROM water_supply_schemes WHERE status = 'active' ORDER BY wss_name");
$wss_data = [];
while ($wss = $wss_result->fetch_assoc()) {
  $wss_data[] = $wss;
}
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
  <title>Update Customer - NWSDB Admin</title>
  <style>
    .uppercase-input {
      text-transform: uppercase;
    }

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
      background: linear-gradient(135deg, #f6aa29ff 0%, #f4982eff 100%);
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
      border-top: 4px solid #f59e0b;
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
          <span id="pdfModalTitle">Current Document Preview</span>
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
      <div class="p-6 lg:p-8 max-w-5xl mx-auto">
        <!-- ============ HEADER WITH BACK BUTTON ============ -->
        <div class="mb-8">
          <div class="flex items-center gap-4 mb-4">
            <button
              onclick="window.location.href='managecustomers.php'"
              class="w-10 h-10 bg-white rounded-lg flex items-center justify-center shadow-md hover:shadow-lg transition-all duration-300 border border-slate-200">
              <i class="fas fa-arrow-left text-slate-600"></i>
            </button>
            <div class="flex items-center gap-4">
              <div
                class="w-12 h-12 bg-gradient-to-br from-amber-400 to-amber-600 rounded-lg flex items-center justify-center shadow-lg">
                <i class="fas fa-edit text-white text-xl"></i>
              </div>
              <div>
                <h1 class="text-3xl lg:text-4xl font-bold text-slate-900">
                  Update Customer
                </h1>
                <p class="text-slate-600 text-sm">
                  Update customer information and documents
                </p>
              </div>
            </div>
          </div>
        </div>

        <!-- ============ UPDATE FORM ============ -->
        <div
          class="bg-white rounded-lg shadow-lg border border-slate-100 overflow-hidden hover:shadow-xl transition-all duration-300">
          <div class="p-6 border-b border-slate-100 bg-gradient-to-r from-amber-50 to-orange-50">
            <h2 class="text-lg font-bold text-slate-900">
              <i class="fas fa-user-edit text-amber-600 mr-2"></i>Customer Information
            </h2>
            <p class="text-sm text-slate-600 mt-1">Account Number: <strong><?php echo htmlspecialchars($customer['account_number']); ?></strong></p>
          </div>

          <form
            id="updateCustomerForm"
            class="p-6"
            enctype="multipart/form-data">
            <input type="hidden" name="action" value="update_customer">
            <input type="hidden" name="customer_id" value="<?php echo $customer_id; ?>">

            <div class="grid grid-cols-1 gap-6">
              <!-- Region Selection -->
              <div>
                <label
                  for="region"
                  class="block text-sm font-semibold text-slate-700 mb-2">
                  <i class="fas fa-map-marked-alt text-cyan-600 mr-1"></i>Region
                  <span class="text-red-500">*</span>
                </label>
                <select
                  id="region"
                  name="region"
                  required
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all duration-300 bg-white">
                  <option value="">-- Select Region --</option>
                  <?php
                  $regions_result->data_seek(0);
                  while ($region = $regions_result->fetch_assoc()):
                  ?>
                    <option value="<?php echo $region['region_id']; ?>"
                      <?php echo ($region['region_id'] == $customer['region_id']) ? 'selected' : ''; ?>>
                      <?php echo htmlspecialchars($region['region_code'] . ' - ' . $region['region_name']); ?>
                    </option>
                  <?php endwhile; ?>
                </select>
              </div>

              <!-- Area Selection -->
              <div>
                <label
                  for="area"
                  class="block text-sm font-semibold text-slate-700 mb-2">
                  <i class="fas fa-layer-group text-cyan-600 mr-1"></i>Area
                  <span class="text-red-500">*</span>
                </label>
                <select
                  id="area"
                  name="area"
                  required
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all duration-300 bg-white">
                  <option value="">-- Select Area --</option>
                </select>
              </div>

              <!-- WSS Selection -->
              <div>
                <label
                  for="wss"
                  class="block text-sm font-semibold text-slate-700 mb-2">
                  <i class="fas fa-tint text-cyan-600 mr-1"></i>Water Supply Scheme (WSS)
                  <span class="text-red-500">*</span>
                </label>
                <select
                  id="wss"
                  name="wss_id"
                  required
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all duration-300 bg-white">
                  <option value="">-- Select WSS --</option>
                  <p class="hiiden"></p>
                </select>
              </div>

              <!-- Account Number -->
              <div>
                <label
                  for="customerAccountNumber"
                  class="block text-sm font-semibold text-slate-700 mb-2">
                  <i class="fas fa-hashtag text-cyan-600 mr-1"></i>Customer Account Number
                  <span class="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="customerAccountNumber"
                  name="account_number"
                  value="<?php echo htmlspecialchars($customer['account_number']); ?>"
                  required
                  class="uppercase-input w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all duration-300"
                  placeholder="Enter customer account number" />
                <p class="text-xs text-slate-500 mt-1">
                  <i class="fas fa-info-circle mr-1"></i>PDF will be renamed to match this account number
                </p>
              </div>

              <!-- Customer Name (Optional) -->
              <div>
                <label
                  for="customerName"
                  class="block text-sm font-semibold text-slate-700 mb-2">
                  <i class="fas fa-user text-cyan-600 mr-1"></i>Customer Name
                  <span class="text-slate-400 text-xs">(Optional)</span>
                </label>
                <input
                  type="text"
                  id="customerName"
                  name="customer_name"
                  value="<?php echo htmlspecialchars($customer['customer_name'] ?? ''); ?>"
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all duration-300"
                  placeholder="Enter customer name (optional)" />
              </div>

              <!-- Current PDF Info -->
              <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <p class="text-sm font-semibold text-blue-900 mb-2">
                  <i class="fas fa-file-pdf text-red-500 mr-2"></i>Current Document
                </p>
                <p class="text-sm text-blue-800 mb-3">
                  <?php echo htmlspecialchars($customer['file_name']); ?>
                </p>
                <button
                  type="button"
                  onclick="viewCurrentPDF('<?php echo htmlspecialchars($customer['file_path']); ?>')"
                  class="px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 text-white text-sm font-semibold rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-300 transform hover:scale-105 shadow-md">
                  <i class="fas fa-eye mr-1"></i>View Current PDF
                </button>
              </div>

              <!-- Upload New PDF (Optional) -->
              <div>
                <label
                  for="pdfFile"
                  class="block text-sm font-semibold text-slate-700 mb-2">
                  <i class="fas fa-upload text-cyan-600 mr-1"></i>Upload New PDF Document
                  <span class="text-slate-400 text-xs">(Optional - Leave empty to keep current)</span>
                </label>
                <input
                  type="file"
                  id="pdfFile"
                  name="pdfFile"
                  accept=".pdf"
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-cyan-500 focus:border-transparent transition-all duration-300 bg-white file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-cyan-50 file:text-cyan-700 hover:file:bg-cyan-100" />
                <p class="text-xs text-slate-500 mt-1">
                  <i class="fas fa-info-circle mr-1"></i>Only PDF files, max 10MB
                </p>
              </div>

              <!-- Action Buttons -->
              <div class="flex gap-3 pt-4 border-t border-slate-100">
                <button
                  type="submit"
                  class="flex-1 px-6 py-3 bg-gradient-to-r from-amber-500 to-amber-600 text-white font-semibold rounded-lg hover:from-amber-600 hover:to-amber-700 transition-all duration-300 transform hover:scale-105 shadow-md">
                  <i class="fas fa-save mr-2"></i>Update Customer
                </button>
                <button
                  type="button"
                  onclick="window.location.href='managecustomers.php'"
                  class="px-6 py-3 bg-gradient-to-r from-slate-400 to-slate-500 text-white font-semibold rounded-lg hover:from-slate-500 hover:to-slate-600 transition-all duration-300 transform hover:scale-105 shadow-md">
                  <i class="fas fa-times mr-2"></i>Cancel
                </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>

  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

  <!-- ============ JAVASCRIPT SECTION ============ -->
  <script>
    // Data from PHP
    const areasData = <?php echo json_encode($areas_data); ?>;
    const wssData = <?php echo json_encode($wss_data); ?>;
    const currentAreaId = <?php echo $customer['area_id']; ?>;
    const currentWssId = <?php echo $customer['wss_id']; ?>;

    // ============ PDF PREVIEW MODAL FUNCTIONS ============
    function viewCurrentPDF(filePath) {
      if (!filePath) {
        Swal.fire({
          icon: 'error',
          title: 'No Document',
          text: 'No PDF document found',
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

    // ============ CASCADING DROPDOWNS ============
    const regionSelect = document.getElementById('region');
    const areaSelect = document.getElementById('area');
    const wssSelect = document.getElementById('wss');

    // Initialize dropdowns with current values
    function initializeDropdowns() {
      const selectedRegionId = regionSelect.value;

      if (selectedRegionId) {
        const filteredAreas = areasData.filter(area => area.region_id == selectedRegionId);
        filteredAreas.forEach(area => {
          const option = document.createElement('option');
          option.value = area.area_id;
          option.textContent = `${area.area_code} - ${area.area_name}`;
          if (area.area_id == currentAreaId) {
            option.selected = true;
          }
          areaSelect.appendChild(option);
        });

        if (currentAreaId) {
          const filteredWss = wssData.filter(wss => wss.area_id == currentAreaId);
          filteredWss.forEach(wss => {
            const option = document.createElement('option');
            option.value = wss.wss_id;
            option.textContent = `${wss.wss_code} - ${wss.wss_name}`;
            if (wss.wss_id == currentWssId) {
              option.selected = true;
            }
            wssSelect.appendChild(option);
          });
        }
      }
    }

    // Region change - populate areas
    regionSelect.addEventListener('change', function() {
      const selectedRegionId = this.value;

      // Reset area and wss
      areaSelect.innerHTML = '<option value="">-- Select Area --</option>';
      wssSelect.innerHTML = '<option value="">-- Select WSS --</option>';

      if (selectedRegionId) {
        const filteredAreas = areasData.filter(area => area.region_id == selectedRegionId);
        filteredAreas.forEach(area => {
          const option = document.createElement('option');
          option.value = area.area_id;
          option.textContent = `${area.area_code} - ${area.area_name}`;
          areaSelect.appendChild(option);
        });
      }
    });

    // Area change - populate WSS
    areaSelect.addEventListener('change', function() {
      const selectedAreaId = this.value;

      // Reset wss
      wssSelect.innerHTML = '<option value="">-- Select WSS --</option>';

      if (selectedAreaId) {
        const filteredWss = wssData.filter(wss => wss.area_id == selectedAreaId);
        filteredWss.forEach(wss => {
          const option = document.createElement('option');
          option.value = wss.wss_id;
          option.textContent = `${wss.wss_code} - ${wss.wss_name}`;
          wssSelect.appendChild(option);
        });
      }
    });

    // Initialize on page load
    initializeDropdowns();

    // ============ FORM SUBMISSION WITH PROGRESS BAR ============
    document.getElementById('updateCustomerForm')?.addEventListener('submit', function(e) {
      e.preventDefault();

      // Get form data
      const wssId = document.getElementById('wss').value.trim();
      const accountNumber = document.getElementById('customerAccountNumber').value.trim();
      const customerName = document.getElementById('customerName').value.trim();
      const pdfFile = document.getElementById('pdfFile').files[0];

      // Validation
      if (!wssId) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Please select a WSS',
          confirmButtonColor: '#0891b2'
        });
        return;
      }

      if (!accountNumber) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Account number is required',
          confirmButtonColor: '#0891b2'
        });
        return;
      }

      // Validate file if uploaded
      if (pdfFile) {
        if (pdfFile.type !== 'application/pdf') {
          Swal.fire({
            icon: 'error',
            title: 'Invalid File',
            text: 'Only PDF files are allowed',
            confirmButtonColor: '#0891b2'
          });
          return;
        }

        if (pdfFile.size > 10 * 1024 * 1024) {
          Swal.fire({
            icon: 'error',
            title: 'File Too Large',
            text: 'File size must be less than 10MB',
            confirmButtonColor: '#0891b2'
          });
          return;
        }
      }

      // Prepare form data
      const formData = new FormData(this);

      // Show progress dialog
      Swal.fire({
        title: 'Updating Customer',
        html: `
          <div class="mb-4">
            <p class="text-sm text-slate-600 mb-2">Saving customer information...</p>
            <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden">
              <div id="uploadProgress" class="bg-gradient-to-r from-amber-500 to-amber-600 h-4 rounded-full transition-all duration-300" style="width: 0%"></div>
            </div>
            <p id="progressText" class="text-xs text-slate-500 mt-2">0%</p>
          </div>
        `,
        allowOutsideClick: false,
        showConfirmButton: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      // Simulate progress for better UX
      let progress = 0;
      const progressBar = document.getElementById('uploadProgress');
      const progressText = document.getElementById('progressText');

      const progressInterval = setInterval(() => {
        if (progress < 90) {
          progress += Math.random() * 15;
          if (progress > 90) progress = 90;
          progressBar.style.width = progress + '%';
          progressText.textContent = Math.round(progress) + '%';
        }
      }, 200);

      // Send request
      const xhr = new XMLHttpRequest();

      xhr.upload.addEventListener('progress', function(e) {
        if (e.lengthComputable) {
          const percentComplete = (e.loaded / e.total) * 100;
          progressBar.style.width = percentComplete + '%';
          progressText.textContent = Math.round(percentComplete) + '%';
        }
      });

      xhr.addEventListener('load', function() {
        clearInterval(progressInterval);
        progressBar.style.width = '100%';
        progressText.textContent = '100%';

        try {
          const data = JSON.parse(xhr.responseText);

          if (data.success) {
            Swal.fire({
              icon: 'success',
              title: 'Success!',
              text: data.message,
              confirmButtonColor: '#0891b2'
            }).then(() => {
              window.location.href = 'managecustomers.php';
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error!',
              text: data.message,
              confirmButtonColor: '#0891b2'
            });
          }
        } catch (error) {
          Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'An error occurred while processing the response',
            confirmButtonColor: '#0891b2'
          });
          console.error('Error:', error);
        }
      });

      xhr.addEventListener('error', function() {
        clearInterval(progressInterval);
        Swal.fire({
          icon: 'error',
          title: 'Update Failed!',
          text: 'An error occurred while updating the customer',
          confirmButtonColor: '#0891b2'
        });
      });

      xhr.open('POST', 'updatecustomer.php?id=<?php echo $customer_id; ?>', true);
      xhr.send(formData);
    });
  </script>
</body>

</html>