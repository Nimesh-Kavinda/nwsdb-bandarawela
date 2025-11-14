<?php
require __DIR__ . '/../api/check_session.php';
check_session();

require_once __DIR__ . '/../config/config.php';

// ============ FETCH USER DETAILS ============
$user_id = $_SESSION['user_id'];
$user_data = null;

try {
  $stmt = $conn->prepare("SELECT id, full_name, email, user_name, staff_id, nic, phone, role FROM users WHERE id = ?");
  $stmt->bind_param("i", $user_id);
  $stmt->execute();
  $result = $stmt->get_result();
  $user_data = $result->fetch_assoc();

  if (!$user_data) {
    session_destroy();
    header('Location: ../../index.php');
    exit();
  }
} catch (Exception $e) {
  error_log("Error fetching user data: " . $e->getMessage());
  session_destroy();
  header('Location: ../../index.php');
  exit();
}

// ============ HANDLE FORM SUBMISSION ============
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
  // Clear any output buffers
  while (ob_get_level()) {
    ob_end_clean();
  }

  header('Content-Type: application/json');

  try {
    $full_name = trim($_POST['full_name'] ?? '');
    $current_password = $_POST['current_password'] ?? '';
    $new_password = trim($_POST['new_password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');

    // Validation
    if (empty($full_name)) {
      echo json_encode(['success' => false, 'message' => 'Full name is required']);
      exit();
    }

    if (empty($current_password)) {
      echo json_encode(['success' => false, 'message' => 'Current password is required for verification']);
      exit();
    }

    // Verify current password
    $stmt = $conn->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();

    if (!$user || !password_verify($current_password, $user['password'])) {
      echo json_encode(['success' => false, 'message' => 'Current password is incorrect']);
      exit();
    }

    // If new password provided, validate it
    if (!empty($new_password)) {
      if (strlen($new_password) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long']);
        exit();
      }

      if ($new_password !== $confirm_password) {
        echo json_encode(['success' => false, 'message' => 'New passwords do not match']);
        exit();
      }

      // Update full name and password
      $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
      $stmt = $conn->prepare("UPDATE users SET full_name = ?, password = ? WHERE id = ?");
      $stmt->bind_param("ssi", $full_name, $hashed_password, $user_id);

      if (!$stmt->execute()) {
        throw new Exception("Failed to update profile and password");
      }

      // Update session
      $_SESSION['full_name'] = $full_name;

      echo json_encode(['success' => true, 'message' => 'Profile and password updated successfully']);
      exit();
    } else {
      // Update only full name
      $stmt = $conn->prepare("UPDATE users SET full_name = ? WHERE id = ?");
      $stmt->bind_param("si", $full_name, $user_id);

      if (!$stmt->execute()) {
        throw new Exception("Failed to update profile");
      }

      // Update session
      $_SESSION['full_name'] = $full_name;

      echo json_encode(['success' => true, 'message' => 'Profile updated successfully']);
      exit();
    }
  } catch (Exception $e) {
    error_log("Error updating user profile: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error occurred. Please try again later.']);
    exit();
  }
}

header("Cache-Control: no-cache, no-store, must-revalidate, max-age=0");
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
  <title>Settings - NWSDB Bandarawela</title>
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
              <i class="fas fa-cog text-blue-600 mr-3"></i>Settings
            </h1>
            <p class="text-gray-600 text-sm sm:text-base">
              Manage your account settings and personal information
            </p>
          </div>

          <!-- ============ USER DETAILS AND UPDATE SECTIONS ============ -->
          <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">
            <!-- User Details Card -->
            <div
              class="bg-white rounded-2xl p-6 sm:p-8 shadow-lg border border-gray-100">
              <h2 class="text-lg font-bold text-gray-900 mb-6">
                <i class="fas fa-user-circle text-blue-600 mr-2"></i>Your
                Profile
              </h2>

              <!-- User Details Section -->
              <div class="space-y-5">
                <!-- Full Name -->
                <div class="pb-5 border-b border-gray-200">
                  <p
                    class="text-xs font-semibold text-gray-500 uppercase mb-1">
                    Full Name
                  </p>
                  <p id="displayName" class="text-lg font-bold text-gray-900">
                    <?php echo htmlspecialchars($user_data['full_name'] ?? 'N/A'); ?>
                  </p>
                </div>

                <!-- Email -->
                <div class="pb-5 border-b border-gray-200">
                  <p
                    class="text-xs font-semibold text-gray-500 uppercase mb-1">
                    Email Address
                  </p>
                  <p id="displayEmail" class="text-base text-gray-700">
                    <?php echo htmlspecialchars($user_data['email'] ?? 'N/A'); ?>
                  </p>
                </div>

                <!-- Username -->
                <div class="pb-5 border-b border-gray-200">
                  <p
                    class="text-xs font-semibold text-gray-500 uppercase mb-1">
                    Username
                  </p>
                  <p id="displayUsername" class="text-base text-gray-700">
                    <?php echo htmlspecialchars($user_data['user_name'] ?? 'N/A'); ?>
                  </p>
                </div>

                <!-- Staff ID -->
                <div class="pb-5 border-b border-gray-200">
                  <p
                    class="text-xs font-semibold text-gray-500 uppercase mb-1">
                    Staff ID
                  </p>
                  <p id="displayStaffId" class="text-base text-gray-700">
                    <?php echo htmlspecialchars($user_data['staff_id'] ?? 'N/A'); ?>
                  </p>
                </div>

                <!-- NIC -->
                <div class="pb-5 border-b border-gray-200">
                  <p
                    class="text-xs font-semibold text-gray-500 uppercase mb-1">
                    National ID
                  </p>
                  <p id="displayNic" class="text-base text-gray-700">
                    <?php echo htmlspecialchars($user_data['nic'] ?? 'N/A'); ?>
                  </p>
                </div>

                <!-- Phone -->
                <div>
                  <p
                    class="text-xs font-semibold text-gray-500 uppercase mb-1">
                    Phone Number
                  </p>
                  <p id="displayPhone" class="text-base text-gray-700">
                    <?php echo htmlspecialchars($user_data['phone'] ?? 'N/A'); ?>
                  </p>
                </div>
              </div>
            </div>

            <!-- Update Settings Form -->
            <div
              class="lg:col-span-2 bg-white rounded-2xl p-6 sm:p-8 shadow-lg border border-gray-100">
              <h2 class="text-lg font-bold text-gray-900 mb-6">
                <i class="fas fa-edit text-blue-600 mr-2"></i>Update
                Information
              </h2>

              <!-- Update Form -->
              <form id="settingsForm" class="space-y-6">
                <!-- Full Name (Editable) -->
                <div>
                  <label
                    for="fullName"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-user text-blue-600 mr-2"></i>Full Name
                    <span class="text-red-500">*</span>
                  </label>
                  <input
                    type="text"
                    id="fullName"
                    name="fullName"
                    required
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                    placeholder="Enter your full name"
                    value="<?php echo htmlspecialchars($user_data['full_name'] ?? ''); ?>" />
                </div>

                <!-- Email (Read-only) -->
                <div>
                  <label
                    for="email"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-envelope text-blue-600 mr-2"></i>Email
                    Address
                  </label>
                  <input
                    type="email"
                    id="email"
                    name="email"
                    disabled
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-gray-100 text-gray-600 cursor-not-allowed"
                    placeholder="Email address"
                    value="<?php echo htmlspecialchars($user_data['email'] ?? ''); ?>" />
                  <p class="text-xs text-gray-500 mt-2">
                    Email cannot be changed
                  </p>
                </div>

                <!-- Username (Read-only) -->
                <div>
                  <label
                    for="username"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-at text-blue-600 mr-2"></i>Username
                  </label>
                  <input
                    type="text"
                    id="username"
                    name="username"
                    disabled
                    class="w-full px-4 py-3 border border-gray-300 rounded-xl bg-gray-100 text-gray-600 cursor-not-allowed"
                    placeholder="Username"
                    value="<?php echo htmlspecialchars($user_data['user_name'] ?? ''); ?>" />
                  <p class="text-xs text-gray-500 mt-2">
                    Username cannot be changed
                  </p>
                </div>

                <!-- Current Password -->
                <div>
                  <label
                    for="currentPassword"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-lock text-blue-600 mr-2"></i>Current
                    Password <span class="text-red-500">*</span>
                  </label>
                  <div class="relative">
                    <input
                      type="password"
                      id="currentPassword"
                      name="currentPassword"
                      required
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                      placeholder="Enter your current password" />
                    <button
                      type="button"
                      onclick="togglePasswordVisibility('currentPassword')"
                      class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 transition-colors duration-300">
                      <i class="fas fa-eye text-lg"></i>
                    </button>
                  </div>
                  <p class="text-xs text-gray-500 mt-2">
                    Required to verify your identity
                  </p>
                </div>

                <!-- New Password -->
                <div>
                  <label
                    for="newPassword"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-key text-blue-600 mr-2"></i>New Password
                    <span class="text-gray-400">(Optional)</span>
                  </label>
                  <div class="relative">
                    <input
                      type="password"
                      id="newPassword"
                      name="newPassword"
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                      placeholder="Enter new password (leave blank to keep current)" />
                    <button
                      type="button"
                      onclick="togglePasswordVisibility('newPassword')"
                      class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 transition-colors duration-300">
                      <i class="fas fa-eye text-lg"></i>
                    </button>
                  </div>
                  <p class="text-xs text-gray-500 mt-2">
                    Minimum 6 characters required
                  </p>
                </div>

                <!-- Confirm New Password -->
                <div>
                  <label
                    for="confirmPassword"
                    class="block text-sm font-semibold text-gray-900 mb-2">
                    <i class="fas fa-check-circle text-blue-600 mr-2"></i>Confirm New Password
                    <span class="text-gray-400">(Optional)</span>
                  </label>
                  <div class="relative">
                    <input
                      type="password"
                      id="confirmPassword"
                      name="confirmPassword"
                      class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                      placeholder="Confirm new password" />
                    <button
                      type="button"
                      onclick="togglePasswordVisibility('confirmPassword')"
                      class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 transition-colors duration-300">
                      <i class="fas fa-eye text-lg"></i>
                    </button>
                  </div>
                </div>

                <!-- Form Buttons -->
                <div class="grid grid-cols-2 gap-4 pt-6">
                  <button
                    type="submit"
                    class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-blue-600 to-blue-700 text-white font-semibold rounded-xl hover:from-blue-700 hover:to-blue-800 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                    <i class="fas fa-save mr-2"></i>Save Changes
                  </button>
                  <button
                    type="button"
                    onclick="resetForm()"
                    class="flex items-center justify-center px-6 py-3 bg-gradient-to-r from-gray-400 to-gray-500 text-white font-semibold rounded-xl hover:from-gray-500 hover:to-gray-600 transition-all duration-300 transform hover:scale-105 shadow-lg hover:shadow-xl">
                    <i class="fas fa-redo mr-2"></i>Cancel
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ JAVASCRIPT SECTION ============ -->
  <script>
    // Store original values
    const originalFullName = "<?php echo htmlspecialchars($user_data['full_name'] ?? ''); ?>";

    // ============ TOGGLE PASSWORD VISIBILITY ============
    function togglePasswordVisibility(fieldId) {
      const field = document.getElementById(fieldId);
      const button = event.target.closest('button');
      const icon = button.querySelector('i');

      if (field.type === 'password') {
        field.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
      } else {
        field.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
      }
    }

    // ============ RESET FORM ============
    function resetForm() {
      Swal.fire({
        title: 'Reset Form',
        text: 'Are you sure you want to cancel changes?',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#6b7280',
        cancelButtonColor: '#2563eb',
        confirmButtonText: 'Yes, Reset',
        cancelButtonText: 'Continue Editing'
      }).then((result) => {
        if (result.isConfirmed) {
          document.getElementById('settingsForm').reset();
          document.getElementById('fullName').value = originalFullName;
          document.getElementById('currentPassword').value = '';
          document.getElementById('newPassword').value = '';
          document.getElementById('confirmPassword').value = '';

          Swal.fire({
            icon: 'info',
            title: 'Form Reset',
            text: 'All changes have been discarded',
            timer: 2000,
            showConfirmButton: false
          });
        }
      });
    }

    // ============ FORM SUBMISSION HANDLER ============
    document.getElementById('settingsForm')?.addEventListener('submit', async function(e) {
      e.preventDefault();

      const fullName = document.getElementById('fullName').value.trim();
      const currentPassword = document.getElementById('currentPassword').value;
      const newPassword = document.getElementById('newPassword').value.trim();
      const confirmPassword = document.getElementById('confirmPassword').value.trim();

      // Client-side validation
      if (!fullName) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Full name is required',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      if (!currentPassword) {
        Swal.fire({
          icon: 'error',
          title: 'Validation Error',
          text: 'Current password is required for verification',
          confirmButtonColor: '#2563eb'
        });
        return;
      }

      // Validate new password if provided
      if (newPassword) {
        if (newPassword.length < 6) {
          Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'New password must be at least 6 characters long',
            confirmButtonColor: '#2563eb'
          });
          return;
        }

        if (newPassword !== confirmPassword) {
          Swal.fire({
            icon: 'error',
            title: 'Validation Error',
            text: 'New passwords do not match',
            confirmButtonColor: '#2563eb'
          });
          return;
        }
      }

      // Show loading
      Swal.fire({
        title: 'Updating Profile',
        html: 'Please wait while we update your information...',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
          Swal.showLoading();
        }
      });

      // Prepare form data
      const formData = new FormData();
      formData.append('action', 'update_profile');
      formData.append('full_name', fullName);
      formData.append('current_password', currentPassword);
      formData.append('new_password', newPassword);
      formData.append('confirm_password', confirmPassword);

      try {
        const response = await fetch('settings.php', {
          method: 'POST',
          body: formData
        });

        // Check if response is ok
        if (!response.ok) {
          throw new Error('Network response was not ok');
        }

        // Get response text first for debugging
        const responseText = await response.text();
        console.log('Response:', responseText);

        // Try to parse as JSON
        let data;
        try {
          data = JSON.parse(responseText);
        } catch (parseError) {
          console.error('JSON Parse Error:', parseError);
          console.error('Response Text:', responseText);
          throw new Error('Invalid JSON response from server');
        }

        if (data.success) {
          // Update display
          document.getElementById('displayName').textContent = fullName;

          // Clear password fields
          document.getElementById('currentPassword').value = '';
          document.getElementById('newPassword').value = '';
          document.getElementById('confirmPassword').value = '';

          Swal.fire({
            icon: 'success',
            title: 'Success!',
            text: data.message,
            confirmButtonColor: '#2563eb',
            timer: 3000
          });
        } else {
          Swal.fire({
            icon: 'error',
            title: 'Update Failed',
            text: data.message,
            confirmButtonColor: '#2563eb'
          });
        }
      } catch (error) {
        console.error('Error:', error);
        Swal.fire({
          icon: 'error',
          title: 'Error',
          text: 'An error occurred while updating your profile. Please try again.',
          confirmButtonColor: '#2563eb'
        });
      }
    });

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