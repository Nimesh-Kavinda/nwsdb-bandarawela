<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin') {
  header('Location: ../pages/Auth/login.php');
  exit();
}

// Handle Add Region
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_region') {
  header('Content-Type: application/json');

  try {
    $region_name = trim($_POST['region_name']);
    $region_code = trim($_POST['region_code']);

    // Validation
    if (empty($region_name)) {
      echo json_encode(['success' => false, 'message' => 'Region name is required']);
      exit();
    }

    if (empty($region_code)) {
      echo json_encode(['success' => false, 'message' => 'Region code is required']);
      exit();
    }

    // Check if region code already exists
    $stmt = $conn->prepare("SELECT region_id FROM regions WHERE region_code = ?");
    $stmt->bind_param("s", $region_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Region code already exists']);
      exit();
    }

    // Check if region name already exists
    $stmt = $conn->prepare("SELECT region_id FROM regions WHERE region_name = ?");
    $stmt->bind_param("s", $region_name);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'Region name already exists']);
      exit();
    }

    // Insert new region
    $stmt = $conn->prepare("INSERT INTO regions (region_code, region_name, status) VALUES (?, ?, 'active')");
    $stmt->bind_param("ss", $region_code, $region_name);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Region added successfully!']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to add region']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Handle Delete Region
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_region') {
  header('Content-Type: application/json');

  try {
    $region_id = intval($_POST['region_id']);

    if ($region_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Invalid region ID']);
      exit();
    }

    // Check if region has associated areas
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM areas WHERE region_id = ?");
    $stmt->bind_param("i", $region_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if ($result['count'] > 0) {
      echo json_encode(['success' => false, 'message' => 'Cannot delete region with associated areas']);
      exit();
    }

    // Delete region
    $stmt = $conn->prepare("DELETE FROM regions WHERE region_id = ?");
    $stmt->bind_param("i", $region_id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Region deleted successfully!']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to delete region']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Fetch all regions
$regions_query = "SELECT * FROM regions ORDER BY created_at DESC";
$regions_result = $conn->query($regions_query);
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
  <!-- SweetAlert2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <link
    rel="shortcut icon"
    href="../assets/images/favicon.png"
    type="image/x-icon" />
  <title>Add Region - NWSDB Admin</title>
</head>

<body
  class="font-inter bg-gradient-to-br from-slate-50 to-slate-100 min-h-screen">
  <!-- ============ MAIN LAYOUT CONTAINER ============ -->
  <div class="flex h-screen">
    <?php include '../components/adminsidenav.php'; ?>

    <!-- ============ MAIN CONTENT AREA ============ -->
    <main
      class="flex-1 overflow-y-auto bg-gradient-to-br from-slate-50 to-slate-100">
      <!-- Content Wrapper with Proper Spacing -->
      <div class="p-6 lg:p-8 max-w-6xl">
        <!-- ============ PAGE HEADER ============ -->
        <div class="mb-8">
          <div class="flex items-center gap-4">
            <div
              class="w-12 h-12 bg-gradient-to-br from-purple-400 to-purple-600 rounded-lg flex items-center justify-center shadow-lg">
              <i class="fas fa-map-marker-alt text-white text-xl"></i>
            </div>
            <div>
              <h1 class="text-3xl lg:text-4xl font-bold text-slate-900">
                Add Region
              </h1>
              <p class="text-slate-600 text-sm">
                Create and manage water supply regions
              </p>
            </div>
          </div>
        </div>

        <!-- ============ FORM SECTION ============ -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Form Card -->
          <div
            class="lg:col-span-2 bg-white rounded-xl p-6 lg:p-8 shadow-lg border border-slate-100 hover:shadow-xl transition-all duration-300">
            <form id="addRegionForm" class="space-y-6">
              <!-- Region Code Field -->
              <div>
                <label
                  for="regionCode"
                  class="block text-sm font-semibold text-slate-900 mb-2">
                  <i class="fas fa-barcode text-purple-600 mr-2"></i>Region Code
                  <span class="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="regionCode"
                  name="regionCode"
                  required
                  maxlength="20"
                  autocomplete="off"
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-300 text-slate-900 uppercase"
                  placeholder="e.g., R01, R41" />
                <p class="text-xs text-slate-500 mt-2">
                  <i class="fas fa-info-circle mr-1"></i>Enter a unique code to identify the region
                </p>
              </div>

              <!-- Region Name Field -->
              <div>
                <label
                  for="regionName"
                  class="block text-sm font-semibold text-slate-900 mb-2">
                  <i class="fas fa-map-marker-alt text-purple-600 mr-2"></i>Region Name
                  <span class="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="regionName"
                  name="regionName"
                  required
                  maxlength="100"
                  autocomplete="off"
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-300 text-slate-900"
                  placeholder="e.g., Bandarawela, Colombo, Kandy" />
                <p class="text-xs text-slate-500 mt-2">
                  <i class="fas fa-info-circle mr-1"></i>Enter the unique region name
                </p>
              </div>

              <!-- Form Buttons -->
              <div
                class="grid grid-cols-2 gap-4 pt-6 border-t border-slate-200">
                <button
                  type="submit"
                  class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-purple-600 to-purple-700 text-white font-semibold rounded-lg hover:from-purple-700 hover:to-purple-800 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                  <i class="fas fa-save mr-2"></i>Save Region
                </button>
                <button
                  type="button"
                  onclick="clearForm()"
                  class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-slate-400 to-slate-500 text-white font-semibold rounded-lg hover:from-slate-500 hover:to-slate-600 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                  <i class="fas fa-redo mr-2"></i>Clear Form
                </button>
              </div>
            </form>
          </div>

          <!-- Info Card -->
          <div
            class="bg-white rounded-xl p-6 shadow-lg border border-slate-100 h-fit hover:shadow-xl transition-all duration-300">
            <h3 class="text-lg font-bold text-slate-900 mb-4">
              <i class="fas fa-lightbulb text-amber-500 mr-2"></i>Instructions
            </h3>
            <div class="space-y-4 text-sm text-slate-600">
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                <p>Region Code is required and must be unique</p>
              </div>
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                <p>Region Name is required and must be unique</p>
              </div>
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                <p>All regions are created with 'Active' status</p>
              </div>
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-exclamation-triangle text-amber-500 mt-0.5 flex-shrink-0"></i>
                <p>Cannot delete regions with associated areas</p>
              </div>
            </div>

            <!-- Support Section -->
            <div class="mt-6 pt-6 border-t border-slate-200">
              <p class="text-xs text-slate-500 mb-2 font-semibold">
                <i class="fas fa-headset mr-2"></i>Need help?
              </p>
              <p class="text-xs text-slate-600">
                Contact your administrator for support
              </p>
            </div>
          </div>
        </div>

        <!-- ============ REGIONS LIST SECTION ============ -->
        <div class="mt-12">
          <h2 class="text-2xl font-bold text-slate-900 mb-6">
            <i class="fas fa-list text-purple-600 mr-2"></i>All Regions
          </h2>

          <!-- Regions List Container -->
          <div
            class="bg-white rounded-xl shadow-lg border border-slate-100 overflow-hidden hover:shadow-xl transition-all duration-300">
            <!-- Table Header (Desktop) -->
            <div
              class="hidden sm:grid grid-cols-4 gap-4 p-6 bg-gradient-to-r from-purple-50 to-slate-50 border-b border-slate-200">
              <div class="font-bold text-slate-900">
                <i class="fas fa-barcode text-purple-600 mr-2"></i>Region Code
              </div>
              <div class="font-bold text-slate-900">
                <i class="fas fa-map-marker-alt text-purple-600 mr-2"></i>Region Name
              </div>
              <div class="font-bold text-slate-900">
                <i class="fas fa-info-circle text-purple-600 mr-2"></i>Status
              </div>
              <div class="text-right font-bold text-slate-900">
                <i class="fas fa-cogs text-purple-600 mr-2"></i>Actions
              </div>
            </div>

            <!-- Regions List -->
            <div id="regionsListContainer" class="divide-y divide-slate-100">
              <?php if ($regions_result && $regions_result->num_rows > 0): ?>
                <?php while ($region = $regions_result->fetch_assoc()): ?>
                  <div class="p-4 sm:p-6 hover:bg-slate-50 transition-all duration-300">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-4 sm:items-center">
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          Region Code
                        </p>
                        <p class="font-semibold text-slate-900 uppercase"><?php echo htmlspecialchars($region['region_code']); ?></p>
                      </div>
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          Region Name
                        </p>
                        <p class="font-bold text-slate-900"><?php echo htmlspecialchars($region['region_name']); ?></p>
                      </div>
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          Status
                        </p>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium <?php echo $region['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                          <i class="fas fa-circle mr-1" style="font-size: 6px;"></i>
                          <?php echo ucfirst($region['status']); ?>
                        </span>
                      </div>
                      <div class="flex gap-2 sm:justify-end">
                        <button
                          onclick="deleteRegion(<?php echo $region['region_id']; ?>, '<?php echo htmlspecialchars($region['region_name'], ENT_QUOTES); ?>')"
                          class="flex items-center justify-center gap-2 px-3 py-2 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-300 transform hover:scale-105 shadow-md text-sm flex-1 sm:flex-none"
                          title="Delete Region">
                          <i class="fas fa-trash"></i>
                          <span>Delete</span>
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
                    No regions have been added yet
                  </p>
                  <p class="text-slate-500 text-sm">
                    Create your first region using the form above
                  </p>
                </div>
              <?php endif; ?>
            </div>

            <!-- Summary Section -->
            <div class="p-6 border-t border-slate-100 bg-slate-50">
              <div class="text-sm text-slate-600">
                Total Regions:
                <span id="totalRegions" class="font-semibold text-slate-900">
                  <?php echo $regions_result ? $regions_result->num_rows : 0; ?>
                </span>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ JAVASCRIPT SECTION ============ -->
  <script>
    // ============ CLEAR FORM FUNCTION ============
    function clearForm() {
      document.getElementById('addRegionForm').reset();
    }

    // ============ DELETE REGION ============
    function deleteRegion(regionId, regionName) {
      Swal.fire({
        title: 'Are you sure?',
        text: `Do you want to delete the region "${regionName}"? This action cannot be undone.`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading
          Swal.fire({
            title: 'Deleting...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });

          // Send delete request
          const formData = new FormData();
          formData.append('action', 'delete_region');
          formData.append('region_id', regionId);

          fetch('addregion.php', {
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
                  confirmButtonColor: '#9333ea'
                }).then(() => {
                  // Reload page to show updated list
                  window.location.reload();
                });
              } else {
                Swal.fire({
                  icon: 'error',
                  title: 'Error!',
                  text: data.message,
                  confirmButtonColor: '#9333ea'
                });
              }
            })
            .catch(error => {
              Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'An error occurred while deleting the region',
                confirmButtonColor: '#9333ea'
              });
              console.error('Error:', error);
            });
        }
      });
    }

    // ============ FORM SUBMISSION ============
    document.getElementById('addRegionForm')?.addEventListener('submit', function(e) {
      e.preventDefault();

      // Get form data
      const regionCode = document.getElementById('regionCode').value.trim();
      const regionName = document.getElementById('regionName').value.trim();

      // Validation
      if (!regionCode) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Region code is required',
          confirmButtonColor: '#9333ea'
        });
        return;
      }

      if (!regionName) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Region name is required',
          confirmButtonColor: '#9333ea'
        });
        return;
      }

      // Show loading
      Swal.fire({
        title: 'Adding Region...',
        text: 'Please wait',
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      // Prepare form data
      const formData = new FormData();
      formData.append('action', 'add_region');
      formData.append('region_code', regionCode);
      formData.append('region_name', regionName);

      // Send request
      fetch('addregion.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            Swal.fire({
              icon: 'success',
              title: 'Success!',
              text: data.message,
              confirmButtonColor: '#9333ea'
            }).then(() => {
              // Clear form and reload page
              document.getElementById('addRegionForm').reset();
              window.location.reload();
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Error!',
              text: data.message,
              confirmButtonColor: '#9333ea'
            });
          }
        })
        .catch(error => {
          Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: 'An error occurred while adding the region',
            confirmButtonColor: '#9333ea'
          });
          console.error('Error:', error);
        });
    });
  </script>
</body>

</html>