<?php
require __DIR__ . '/../api/check_session.php';
include __DIR__ . '/../config/config.php';
check_session();

// Handle Add Customer
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_customer') {
  // Clear any output buffers
  if (ob_get_level()) {
    ob_end_clean();
  }

  header('Content-Type: application/json');

  try {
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

    // Check if account number already exists
    $stmt = $conn->prepare("SELECT customer_id FROM customers WHERE account_number = ?");
    $stmt->bind_param("s", $account_number);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Account number already exists']);
      exit();
    }

    // Handle file upload
    if (!isset($_FILES['pdfFile']) || $_FILES['pdfFile']['error'] !== UPLOAD_ERR_OK) {
      echo json_encode(['success' => false, 'message' => 'PDF file is required']);
      exit();
    }

    $file = $_FILES['pdfFile'];
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    // Validate file type
    if ($file_ext !== 'pdf') {
      echo json_encode(['success' => false, 'message' => 'Only PDF files are allowed']);
      exit();
    }

    // Validate file size (100MB max)
    if ($file['size'] > 100 * 1024 * 1024) {
      echo json_encode(['success' => false, 'message' => 'File size must be less than 100MB']);
      exit();
    }

    // Create uploads directory if it doesn't exist
    $upload_dir = '../../uploads/customer_documents/';
    if (!file_exists($upload_dir)) {
      mkdir($upload_dir, 0755, true);
    }

    // Rename file with account number (replace slashes with underscores for file system safety)
    $safe_filename = str_replace('/', '_', $account_number);
    $new_filename = $safe_filename . '.pdf';
    $file_path = $upload_dir . $new_filename;

    // Move uploaded file
    if (!move_uploaded_file($file['tmp_name'], $file_path)) {
      echo json_encode(['success' => false, 'message' => 'Failed to upload file']);
      exit();
    }

    // Insert customer into database
    $stmt = $conn->prepare("INSERT INTO customers (account_number, wss_id, customer_name, file_name, file_path, created_by, status) VALUES (?, ?, ?, ?, ?, ?, 'active')");
    $stmt->bind_param("sisssi", $account_number, $wss_id, $customer_name, $new_filename, $file_path, $_SESSION['user_id']);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Customer added successfully!', 'filename' => $new_filename]);
    } else {
      // Delete uploaded file if database insert fails
      if (file_exists($file_path)) {
        unlink($file_path);
      }
      echo json_encode(['success' => false, 'message' => 'Failed to add customer: ' . $stmt->error]);
    }
  } catch (Exception $e) {
    // Delete uploaded file if error occurs
    if (isset($file_path) && file_exists($file_path)) {
      unlink($file_path);
    }
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Get current user for display
$user = get_current_user();

// Prevent browser back button cache (only for normal page loads)
header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
header("Pragma: no-cache");
header("Expires: 0");

// Fetch all regions for dropdown
$regions_query = "SELECT DISTINCT r.region_id, r.region_code, r.region_name 
                  FROM regions r 
                  WHERE r.status = 'active' 
                  ORDER BY r.region_name";
$regions_result = $conn->query($regions_query);

// Fetch all areas with region info
$areas_query = "SELECT a.area_id, a.area_code, a.area_name, a.region_id, r.region_name 
                FROM areas a 
                INNER JOIN regions r ON a.region_id = r.region_id 
                WHERE a.status = 'active' 
                ORDER BY r.region_name, a.area_name";
$areas_result = $conn->query($areas_query);

// Fetch all WSS with area and region info
$wss_query = "SELECT w.wss_id, w.wss_code, w.wss_name, a.area_id, a.area_name, r.region_id, r.region_name 
              FROM water_supply_schemes w 
              INNER JOIN areas a ON w.area_id = a.area_id 
              INNER JOIN regions r ON a.region_id = r.region_id 
              WHERE w.status = 'active' 
              ORDER BY r.region_name, a.area_name, w.wss_name";
$wss_result = $conn->query($wss_query);

// Convert results to arrays for JavaScript
$areas_data = [];
if ($areas_result) {
  while ($row = $areas_result->fetch_assoc()) {
    $areas_data[] = $row;
  }
}

$wss_data = [];
if ($wss_result) {
  while ($row = $wss_result->fetch_assoc()) {
    $wss_data[] = $row;
  }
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
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" />
  <link
    rel="icon"
    href="../../src/assets/images/logo/logo.png"
    type="image/png" />
  <title>Upload New Customer - NWSDB Bandarawela</title>
</head>

<body
  class="font-inter bg-gradient-to-br from-slate-50 to-slate-200 min-h-screen">
  <!-- ============ SWEETALERT2 SCRIPT ============ -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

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
              <i class="fas fa-cloud-upload-alt text-blue-600 mr-3"></i>Upload
              New Customer
            </h1>
            <p class="text-gray-600 text-sm sm:text-base">
              Add new customer details to the system
            </p>
          </div>

          <!-- ============ UPLOAD FORM SECTION ============ -->
          <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
            <!-- Main Form Card -->
            <div
              class="lg:col-span-2 bg-white rounded-2xl p-6 sm:p-8 shadow-lg border border-gray-100">
              <form id="uploadForm" class="space-y-6" enctype="multipart/form-data">
                <!-- Customer Region (Required) -->
                <div>
                  <label
                    for="region"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-map-marker-alt text-blue-600 mr-2"></i>Region <span class="text-red-500">*</span>
                  </label>
                  <select
                    id="region"
                    name="region"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white">
                    <option value="">-- Select Region --</option>
                    <?php if ($regions_result && $regions_result->num_rows > 0): ?>
                      <?php
                      $regions_result->data_seek(0); // Reset pointer
                      while ($region = $regions_result->fetch_assoc()):
                      ?>
                        <option value="<?php echo $region['region_id']; ?>">
                          <?php echo htmlspecialchars($region['region_code']) . ' - ' . htmlspecialchars($region['region_name']); ?>
                        </option>
                      <?php endwhile; ?>
                    <?php endif; ?>
                  </select>
                </div>

                <!-- Area (Required) -->
                <div>
                  <label
                    for="area"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-map text-blue-600 mr-2"></i>Area
                    <span class="text-red-500">*</span>
                  </label>
                  <select
                    id="area"
                    name="area"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white">
                    <option value="">-- Select Area --</option>
                  </select>
                </div>

                <!-- WSS Selection (Required) -->
                <div>
                  <label
                    for="wss"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-network-wired text-blue-600 mr-2"></i>WSS
                    <span class="text-red-500">*</span>
                  </label>
                  <select
                    id="wss"
                    name="wss"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 bg-white">
                    <option value="">-- Select WSS --</option>
                  </select>
                </div>

                <!-- Customer ID (Required) -->
                <div>
                  <label
                    for="customerId"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-id-card text-blue-600 mr-2"></i>Customer
                    Account Number <span class="text-red-500">*</span>
                  </label>
                  <input
                    type="text"
                    id="customerId"
                    name="customerId"
                    required
                    maxlength="100"
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                    placeholder="Enter customer account number" />
                  <p class="text-xs text-gray-500 mt-2">
                    <i class="fas fa-info-circle mr-1"></i>PDF file will be renamed with this account number
                  </p>
                </div>

                <!-- Customer Name (Optional) -->
                <div>
                  <label
                    for="customerName"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-user text-blue-600 mr-2"></i>Customer
                    Name <span class="text-gray-400">(Optional)</span>
                  </label>
                  <input
                    type="text"
                    id="customerName"
                    name="customerName"
                    maxlength="100"
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                    placeholder="Enter customer name" />
                </div>

                <!-- PDF File Upload (Required) -->
                <div>
                  <label
                    for="pdfFile"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-file-pdf text-blue-600 mr-2"></i>PDF File
                    <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <input
                      type="file"
                      id="pdfFile"
                      name="pdfFile"
                      accept=".pdf"
                      required
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-blue-50 file:text-blue-600 hover:file:bg-blue-100" />
                  </div>
                  <p class="text-xs text-gray-500 mt-2">
                    <i class="fas fa-info-circle mr-1"></i>PDF only, Max 100MB. File will be renamed with account number.
                  </p>
                </div>

                <!-- Form Buttons -->
                <div class="grid grid-cols-2 gap-4 pt-6 border-t border-gray-200">
                  <button
                    type="submit"
                    class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                    <i class="fas fa-save mr-2"></i>Save Customer
                  </button>
                  <button
                    type="button"
                    onclick="clearForm()"
                    class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-gray-400 to-gray-500 text-white font-semibold rounded-xl hover:from-gray-500 hover:to-gray-600 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                    <i class="fas fa-redo mr-2"></i>Clear Form
                  </button>
                </div>
              </form>
            </div>

            <!-- Info Card -->
            <div
              class="bg-white rounded-2xl p-6 shadow-lg border border-gray-100 h-fit">
              <h3 class="text-lg font-bold text-gray-900 mb-4">
                <i class="fas fa-lightbulb text-yellow-500 mr-2"></i>Instructions
              </h3>
              <div class="space-y-4 text-sm text-gray-600">
                <div class="flex items-start gap-3">
                  <i
                    class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                  <p>Select Region, Area, and WSS in order</p>
                </div>
                <div class="flex items-start gap-3">
                  <i
                    class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                  <p>Account number is required and must be unique</p>
                </div>
                <div class="flex items-start gap-3">
                  <i
                    class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                  <p>Customer name is optional</p>
                </div>
                <div class="flex items-start gap-3">
                  <i
                    class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                  <p>Upload PDF file (max 10MB)</p>
                </div>
                <div class="flex items-start gap-3">
                  <i
                    class="fas fa-info-circle text-blue-500 mt-0.5 flex-shrink-0"></i>
                  <p>PDF will be renamed with account number automatically</p>
                </div>
              </div>

              <!-- Support Section -->
              <div class="mt-6 pt-6 border-t border-gray-200">
                <p class="text-xs text-gray-500 mb-3 font-semibold">
                  <i class="fas fa-headset mr-2"></i>Need help?
                </p>
                <p class="text-xs text-gray-600">
                  Contact your administrator for support
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ JAVASCRIPT SECTION ============ -->
  <script>
    // Data from PHP
    const areasData = <?php echo json_encode($areas_data); ?>;
    const wssData = <?php echo json_encode($wss_data); ?>;

    // ============ CASCADING DROPDOWNS ============
    const regionSelect = document.getElementById('region');
    const areaSelect = document.getElementById('area');
    const wssSelect = document.getElementById('wss');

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

    // ============ FORM CLEAR FUNCTION ============
    function clearForm() {
      document.getElementById('uploadForm').reset();
      areaSelect.innerHTML = '<option value="">-- Select Area --</option>';
      wssSelect.innerHTML = '<option value="">-- Select WSS --</option>';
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

    // ============ EVENT LISTENERS ============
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

    // ============ FORM SUBMISSION WITH PROGRESS BAR ============
    document.getElementById('uploadForm')?.addEventListener('submit', function(e) {
      e.preventDefault();

      // Get form data
      const wssId = document.getElementById('wss').value.trim();
      const accountNumber = document.getElementById('customerId').value.trim();
      const customerName = document.getElementById('customerName').value.trim();
      const pdfFile = document.getElementById('pdfFile').files[0];

      // Validation
      if (!wssId) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Please select a WSS',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      if (!accountNumber) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Account number is required',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      if (!pdfFile) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'PDF file is required',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      // Validate file type
      if (pdfFile.type !== 'application/pdf') {
        Swal.fire({
          icon: 'error',
          title: 'Invalid File',
          text: 'Only PDF files are allowed',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      // Validate file size (100MB)
      if (pdfFile.size > 100 * 1024 * 1024) {
        Swal.fire({
          icon: 'error',
          title: 'File Too Large',
          text: 'File size must be less than 100MB',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      // Prepare form data
      const formData = new FormData();
      formData.append('action', 'add_customer');
      formData.append('wss_id', wssId);
      formData.append('account_number', accountNumber);
      formData.append('customer_name', customerName);
      formData.append('pdfFile', pdfFile);

      // Show progress dialog
      Swal.fire({
        title: 'Uploading Customer Data',
        html: `
          <div class="mb-4">
            <p class="text-sm text-gray-600 mb-2">Uploading PDF and saving customer...</p>
            <div class="w-full bg-gray-200 rounded-full h-4 overflow-hidden">
              <div id="uploadProgress" class="bg-gradient-to-r from-blue-500 to-blue-600 h-4 rounded-full transition-all duration-300" style="width: 0%"></div>
            </div>
            <p id="progressText" class="text-xs text-gray-500 mt-2">0%</p>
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

      // Send request with XMLHttpRequest for upload progress tracking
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

        // Log the response for debugging
        console.log('Response Status:', xhr.status);
        console.log('Response Text:', xhr.responseText);

        try {
          const data = JSON.parse(xhr.responseText);

          if (data.success) {
            Swal.fire({
              icon: 'success',
              title: 'Success!',
              html: `
                <p class="text-gray-700">${data.message}</p>
                <p class="text-sm text-gray-500 mt-2">
                  <i class="fas fa-file-pdf text-red-500 mr-1"></i>
                  PDF saved as: <strong>${data.filename}</strong>
                </p>
              `,
              confirmButtonColor: '#2563eb'
            }).then(() => {
              document.getElementById('uploadForm').reset();
              areaSelect.innerHTML = '<option value="">-- Select Area --</option>';
              wssSelect.innerHTML = '<option value="">-- Select WSS --</option>';
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error!',
              text: data.message,
              confirmButtonColor: '#2563eb'
            });
          }
        } catch (error) {
          Swal.fire({
            icon: 'error',
            title: 'Error!',
            html: `
              <p class="text-gray-700">An error occurred while processing the response</p>
              <p class="text-sm text-gray-500 mt-2">Response: ${xhr.responseText.substring(0, 200)}</p>
            `,
            confirmButtonColor: '#2563eb'
          });
          console.error('Parse Error:', error);
          console.error('Response Text:', xhr.responseText);
        }
      });

      xhr.addEventListener('error', function() {
        clearInterval(progressInterval);
        Swal.fire({
          icon: 'error',
          title: 'Upload Failed!',
          text: 'An error occurred while uploading the file',
          confirmButtonColor: '#2563eb'
        });
      });

      xhr.open('POST', 'upload.php', true);
      xhr.send(formData);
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