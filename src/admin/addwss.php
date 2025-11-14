<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin' && $_SESSION['role'] !== 'superadmin') {
  header('Location: ../pages/Auth/login.php');
  exit();
}

// Handle Add WSS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_wss') {
  header('Content-Type: application/json');

  try {
    $area_id = intval($_POST['area_id']);
    $wss_code = trim($_POST['wss_code']);
    $wss_name = trim($_POST['wss_name']);

    // Validation
    if ($area_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Please select an area']);
      exit();
    }

    if (empty($wss_code)) {
      echo json_encode(['success' => false, 'message' => 'WSS code is required']);
      exit();
    }

    if (empty($wss_name)) {
      echo json_encode(['success' => false, 'message' => 'WSS name is required']);
      exit();
    }

    // Check if WSS code already exists
    $stmt = $conn->prepare("SELECT wss_id FROM water_supply_schemes WHERE wss_code = ?");
    $stmt->bind_param("s", $wss_code);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
      echo json_encode(['success' => false, 'message' => 'WSS code already exists']);
      exit();
    }

    // Insert new WSS
    $stmt = $conn->prepare("INSERT INTO water_supply_schemes (area_id, wss_code, wss_name, status) VALUES (?, ?, ?, 'active')");
    $stmt->bind_param("iss", $area_id, $wss_code, $wss_name);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Water Supply Scheme added successfully!']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to add WSS']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Handle Delete WSS
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_wss') {
  header('Content-Type: application/json');

  try {
    $wss_id = intval($_POST['wss_id']);

    if ($wss_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Invalid WSS ID']);
      exit();
    }

    // Delete WSS
    $stmt = $conn->prepare("DELETE FROM water_supply_schemes WHERE wss_id = ?");
    $stmt->bind_param("i", $wss_id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'Water Supply Scheme deleted successfully!']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to delete WSS']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Fetch all areas for dropdown (with region info)
$areas_query = "SELECT a.area_id, a.area_code, a.area_name, r.region_name 
                FROM areas a 
                INNER JOIN regions r ON a.region_id = r.region_id 
                WHERE a.status = 'active' 
                ORDER BY r.region_name, a.area_name";
$areas_result = $conn->query($areas_query);

// Fetch all WSS with area and region information
$wss_query = "SELECT w.*, a.area_name, a.area_code, r.region_name 
              FROM water_supply_schemes w 
              INNER JOIN areas a ON w.area_id = a.area_id 
              INNER JOIN regions r ON a.region_id = r.region_id 
              ORDER BY w.created_at DESC";
$wss_result = $conn->query($wss_query);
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
  <title>Add WSS - NWSDB Admin</title>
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
              <i class="fas fa-network-wired text-white text-xl"></i>
            </div>
            <div>
              <h1 class="text-3xl lg:text-4xl font-bold text-slate-900">
                Add Water Supply System
              </h1>
              <p class="text-slate-600 text-sm">
                Create and manage water supply systems (WSS)
              </p>
            </div>
          </div>
        </div>

        <!-- ============ FORM SECTION ============ -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
          <!-- Main Form Card -->
          <div
            class="lg:col-span-2 bg-white rounded-xl p-6 lg:p-8 shadow-lg border border-slate-100 hover:shadow-xl transition-all duration-300">
            <form id="addWSSForm" class="space-y-6">
              <!-- Area Selection Field -->
              <div>
                <label
                  for="area"
                  class="block text-sm font-semibold text-slate-900 mb-2">
                  <i class="fas fa-map text-purple-600 mr-2"></i>Area
                  <span class="text-red-500">*</span>
                </label>
                <select
                  id="area"
                  name="area"
                  required
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-300 bg-white text-slate-900">
                  <option value="">-- Select Area --</option>
                  <?php if ($areas_result && $areas_result->num_rows > 0): ?>
                    <?php while ($area = $areas_result->fetch_assoc()): ?>
                      <option value="<?php echo $area['area_id']; ?>">
                        <?php echo htmlspecialchars($area['area_code']) . ' - ' . htmlspecialchars($area['area_name']); ?>
                      </option>
                    <?php endwhile; ?>
                  <?php endif; ?>
                </select>
                <p class="text-xs text-slate-500 mt-2">
                  <i class="fas fa-info-circle mr-1"></i>Select the area for this WSS
                </p>
              </div>

              <!-- WSS Code Field -->
              <div>
                <label
                  for="wssCode"
                  class="block text-sm font-semibold text-slate-900 mb-2">
                  <i class="fas fa-barcode text-purple-600 mr-2"></i>WSS Code
                  <span class="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="wssCode"
                  name="wssCode"
                  required
                  maxlength="20"
                  autocomplete="off"
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-300 text-slate-900 uppercase"
                  placeholder="e.g., WSS01, WSS65" />
                <p class="text-xs text-slate-500 mt-2">
                  <i class="fas fa-info-circle mr-1"></i>Enter a unique code to identify the WSS
                </p>
              </div>

              <!-- WSS Name Field -->
              <div>
                <label
                  for="wssName"
                  class="block text-sm font-semibold text-slate-900 mb-2">
                  <i class="fas fa-network-wired text-purple-600 mr-2"></i>WSS Name
                  <span class="text-red-500">*</span>
                </label>
                <input
                  type="text"
                  id="wssName"
                  name="wssName"
                  required
                  maxlength="100"
                  autocomplete="off"
                  class="w-full px-4 py-3 border border-slate-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-purple-500 focus:border-transparent transition-all duration-300 text-slate-900"
                  placeholder="e.g., Ettampitiya WSS, Keppetipola WSS" />
                <p class="text-xs text-slate-500 mt-2">
                  <i class="fas fa-info-circle mr-1"></i>Enter the unique WSS name
                </p>
              </div>

              <!-- Form Buttons -->
              <div
                class="grid grid-cols-2 gap-4 pt-6 border-t border-slate-200">
                <button
                  type="submit"
                  class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-purple-600 to-purple-700 text-white font-semibold rounded-lg hover:from-purple-700 hover:to-purple-800 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                  <i class="fas fa-save mr-2"></i>Save WSS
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
                <p>Area selection is required</p>
              </div>
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                <p>WSS Code is required and must be unique</p>
              </div>
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                <p>WSS Name is required</p>
              </div>
              <div class="flex items-start gap-3">
                <i
                  class="fas fa-check-circle text-green-500 mt-0.5 flex-shrink-0"></i>
                <p>All WSS are created with 'Active' status</p>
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

        <!-- ============ WSS LIST SECTION ============ -->
        <div class="mt-12">
          <h2 class="text-2xl font-bold text-slate-900 mb-6">
            <i class="fas fa-list text-purple-600 mr-2"></i>All Water Supply
            Systems
          </h2>

          <!-- WSS List Container -->
          <div
            class="bg-white rounded-xl shadow-lg border border-slate-100 overflow-hidden hover:shadow-xl transition-all duration-300">
            <!-- Table Header (Desktop) -->
            <div
              class="hidden sm:grid grid-cols-5 gap-4 p-6 bg-gradient-to-r from-purple-50 to-slate-50 border-b border-slate-200">
              <div class="font-bold text-slate-900">
                <i class="fas fa-barcode text-purple-600 mr-2"></i>WSS Code
              </div>
              <div class="font-bold text-slate-900">
                <i class="fas fa-network-wired text-purple-600 mr-2"></i>WSS Name
              </div>
              <div class="font-bold text-slate-900">
                <i class="fas fa-map text-purple-600 mr-2"></i>Area
              </div>
              <div class="font-bold text-slate-900">
                <i class="fas fa-info-circle text-purple-600 mr-2"></i>Status
              </div>
              <div class="text-right font-bold text-slate-900">
                <i class="fas fa-cogs text-purple-600 mr-2"></i>Actions
              </div>
            </div>

            <!-- WSS List -->
            <div id="wssListContainer" class="divide-y divide-slate-100">
              <?php if ($wss_result && $wss_result->num_rows > 0): ?>
                <?php while ($wss = $wss_result->fetch_assoc()): ?>
                  <div class="p-4 sm:p-6 hover:bg-slate-50 transition-all duration-300">
                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-4 sm:items-center">
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          WSS Code
                        </p>
                        <p class="font-semibold text-slate-900 uppercase"><?php echo htmlspecialchars($wss['wss_code']); ?></p>
                      </div>
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          WSS Name
                        </p>
                        <p class="font-bold text-slate-900"><?php echo htmlspecialchars($wss['wss_name']); ?></p>
                      </div>
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          Area
                        </p>
                        <p class="font-semibold text-slate-900"><?php echo htmlspecialchars($wss['area_name']); ?></p>
                        <p class="text-xs text-slate-500"><?php echo htmlspecialchars($wss['region_name']); ?></p>
                      </div>
                      <div>
                        <p class="text-xs sm:hidden font-bold text-slate-500 uppercase mb-1">
                          Status
                        </p>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium 
                          <?php
                          if ($wss['status'] === 'active') echo 'bg-green-100 text-green-800';
                          elseif ($wss['status'] === 'maintenance') echo 'bg-yellow-100 text-yellow-800';
                          else echo 'bg-red-100 text-red-800';
                          ?>">
                          <i class="fas fa-circle mr-1" style="font-size: 6px;"></i>
                          <?php echo ucfirst($wss['status']); ?>
                        </span>
                      </div>
                      <div class="flex gap-2 sm:justify-end">
                        <button
                          onclick="deleteWSS(<?php echo $wss['wss_id']; ?>, '<?php echo htmlspecialchars($wss['wss_name'], ENT_QUOTES); ?>')"
                          class="flex items-center justify-center gap-2 px-3 py-2 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-300 transform hover:scale-105 shadow-md text-sm flex-1 sm:flex-none"
                          title="Delete WSS">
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
                    No water supply schemes have been added yet
                  </p>
                  <p class="text-slate-500 text-sm">
                    Create your first WSS using the form above
                  </p>
                </div>
              <?php endif; ?>
            </div>

            <!-- Summary Section -->
            <div class="p-6 border-t border-slate-100 bg-slate-50">
              <div class="text-sm text-slate-600">
                Total WSS:
                <span id="totalWSS" class="font-semibold text-slate-900">
                  <?php echo $wss_result ? $wss_result->num_rows : 0; ?>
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
      document.getElementById('addWSSForm').reset();
    }

    // ============ DELETE WSS ============
    function deleteWSS(wssId, wssName) {
      Swal.fire({
        title: 'Are you sure?',
        text: `Do you want to delete the WSS "${wssName}"? This action cannot be undone.`,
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
          formData.append('action', 'delete_wss');
          formData.append('wss_id', wssId);

          fetch('addwss.php', {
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
                text: 'An error occurred while deleting the WSS',
                confirmButtonColor: '#9333ea'
              });
              console.error('Error:', error);
            });
        }
      });
    }

    // ============ FORM SUBMISSION ============
    document.getElementById('addWSSForm')?.addEventListener('submit', function(e) {
      e.preventDefault();

      // Get form data
      const areaId = document.getElementById('area').value.trim();
      const wssCode = document.getElementById('wssCode').value.trim();
      const wssName = document.getElementById('wssName').value.trim();

      // Validation
      if (!areaId) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Please select an area',
          confirmButtonColor: '#9333ea'
        });
        return;
      }

      if (!wssCode) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'WSS code is required',
          confirmButtonColor: '#9333ea'
        });
        return;
      }

      if (!wssName) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'WSS name is required',
          confirmButtonColor: '#9333ea'
        });
        return;
      }

      // Show loading
      Swal.fire({
        title: 'Adding WSS...',
        text: 'Please wait',
        allowOutsideClick: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      // Prepare form data
      const formData = new FormData();
      formData.append('action', 'add_wss');
      formData.append('area_id', areaId);
      formData.append('wss_code', wssCode);
      formData.append('wss_name', wssName);

      // Send request
      fetch('addwss.php', {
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
              document.getElementById('addWSSForm').reset();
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
            text: 'An error occurred while adding the WSS',
            confirmButtonColor: '#9333ea'
          });
          console.error('Error:', error);
        });
    });
  </script>
</body>

</html>