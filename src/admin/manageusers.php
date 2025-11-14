<?php
session_start();
require_once '../config/config.php';

// Check if user is logged in and is admin or superadmin
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'superadmin'])) {
  header('Location: ../pages/Auth/login.php');
  exit();
}

// Handle Delete User
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_user') {
  header('Content-Type: application/json');

  try {
    $user_id = intval($_POST['user_id']);

    if ($user_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
      exit();
    }

    // Prevent deleting yourself
    if ($user_id == $_SESSION['user_id']) {
      echo json_encode(['success' => false, 'message' => 'You cannot delete your own account']);
      exit();
    }

    // Get user role before deletion
    $stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result()->fetch_assoc();

    if (!$result) {
      echo json_encode(['success' => false, 'message' => 'User not found']);
      exit();
    }

    // Prevent regular admin from deleting superadmin
    if ($result['role'] === 'superadmin' && $_SESSION['role'] !== 'superadmin') {
      echo json_encode(['success' => false, 'message' => 'You cannot delete a superadmin']);
      exit();
    }

    // Delete user
    $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
      echo json_encode(['success' => true, 'message' => 'User deleted successfully!']);
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to delete user']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Handle Make Admin
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'make_admin') {
  header('Content-Type: application/json');

  try {
    $user_id = intval($_POST['user_id']);

    if ($user_id <= 0) {
      echo json_encode(['success' => false, 'message' => 'Invalid user ID']);
      exit();
    }

    // Update user role to admin
    $stmt = $conn->prepare("UPDATE users SET role = 'admin' WHERE id = ? AND role = 'user'");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
      if ($stmt->affected_rows > 0) {
        echo json_encode(['success' => true, 'message' => 'User promoted to admin successfully!']);
      } else {
        echo json_encode(['success' => false, 'message' => 'User is already an admin or not found']);
      }
    } else {
      echo json_encode(['success' => false, 'message' => 'Failed to update user role']);
    }
  } catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
  }
  exit();
}

// Fetch all users
$users_query = "SELECT id, full_name, email, user_name, staff_id, nic, phone, role, created_at 
                FROM users 
                ORDER BY 
                    CASE role 
                        WHEN 'superadmin' THEN 1 
                        WHEN 'admin' THEN 2 
                        WHEN 'user' THEN 3 
                    END,
                    created_at DESC";
$users_result = $conn->query($users_query);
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
  <title>Manage System Users - NWSDB Admin</title>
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
      <div class="p-6 lg:p-8 max-w-7xl">
        <!-- ============ PAGE HEADER ============ -->
        <div class="mb-8">
          <div class="flex items-center gap-4">
            <div
              class="w-12 h-12 bg-gradient-to-br from-green-400 to-green-600 rounded-lg flex items-center justify-center shadow-lg">
              <i class="fas fa-user-shield text-white text-xl"></i>
            </div>
            <div>
              <h1 class="text-3xl lg:text-4xl font-bold text-slate-900">
                Manage System Users
              </h1>
              <p class="text-slate-600 text-sm">
                View and manage all system user accounts
              </p>
            </div>
          </div>
        </div>

        <!-- ============ USERS LIST SECTION ============ -->
        <div
          class="bg-white rounded-lg shadow-lg border border-slate-100 overflow-hidden hover:shadow-xl transition-all duration-300">
          <div
            class="p-6 border-b border-slate-100 bg-gradient-to-r from-slate-50 to-white">
            <h2 class="text-lg font-bold text-slate-900">
              <i class="fas fa-list text-green-600 mr-2"></i>System Users
            </h2>
          </div>

          <!-- Users List Container -->
          <div id="usersListContainer" class="divide-y divide-slate-100">
            <?php if ($users_result && $users_result->num_rows > 0): ?>
              <?php while ($user = $users_result->fetch_assoc()): ?>
                <div class="p-4 sm:p-6 hover:bg-slate-50 transition-all duration-300">
                  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <!-- User Main Info -->
                    <div class="flex-1 min-w-0">
                      <div class="flex items-center gap-2 mb-2">
                        <h3 class="text-base font-bold text-slate-900 truncate">
                          <?php echo htmlspecialchars($user['full_name']); ?>
                        </h3>
                        <?php if ($user['role'] === 'superadmin'): ?>
                          <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-purple-100 text-purple-800">
                            <i class="fas fa-shield-alt mr-1"></i>Super Admin
                          </span>
                        <?php elseif ($user['role'] === 'admin'): ?>
                          <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-blue-100 text-blue-800">
                            <i class="fas fa-crown mr-1"></i>Admin
                          </span>
                        <?php else: ?>
                          <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold bg-green-100 text-green-800">
                            <i class="fas fa-user mr-1"></i>User
                          </span>
                        <?php endif; ?>
                      </div>
                      <p class="text-sm text-slate-600">
                        <i class="fas fa-envelope mr-1"></i><?php echo htmlspecialchars($user['email']); ?>
                      </p>
                      <p class="text-sm text-slate-600">
                        <i class="fas fa-user mr-1"></i>username: <?php echo htmlspecialchars($user['user_name']); ?>
                      </p>
                    </div>

                    <!-- User Details Column 1 -->
                    <div class="space-y-2">
                      <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">
                          Staff ID
                        </p>
                        <p class="text-sm font-medium text-slate-900">
                          <?php echo $user['staff_id'] ? htmlspecialchars($user['staff_id']) : 'N/A'; ?>
                        </p>
                      </div>
                      <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">
                          NIC
                        </p>
                        <p class="text-sm font-medium text-slate-900">
                          <?php echo htmlspecialchars($user['nic']); ?>
                        </p>
                      </div>
                    </div>

                    <!-- User Details Column 2 -->
                    <div class="space-y-2">
                      <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">
                          Phone
                        </p>
                        <p class="text-sm font-medium text-slate-900">
                          <?php echo htmlspecialchars($user['phone']); ?>
                        </p>
                      </div>
                      <div>
                        <p class="text-xs font-semibold text-slate-500 uppercase">
                          Registered Date
                        </p>
                        <p class="text-sm font-medium text-slate-900">
                          <?php echo date('d/m/Y', strtotime($user['created_at'])); ?>
                        </p>
                      </div>
                    </div>
                  </div>

                  <!-- Action Buttons -->
                  <div class="mt-4 flex gap-2 justify-end flex-wrap">
                    <?php if ($user['role'] === 'superadmin'): ?>
                      <!-- No action buttons for superadmin -->
                      <span class="text-sm text-slate-500 italic">
                        <i class="fas fa-lock mr-1"></i>Super Admin - Protected Account
                      </span>
                    <?php elseif ($user['role'] === 'admin'): ?>
                      <!-- Only Delete button for admin -->
                      <button
                        class="flex items-center justify-center gap-2 px-4 py-2 bg-blue-500 text-white font-semibold rounded-lg cursor-default shadow-md text-sm"
                        title="Admin User">
                        <i class="fas fa-crown"></i>
                        <span>Admin</span>
                      </button>
                      <button
                        onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['user_name'], ENT_QUOTES); ?>')"
                        class="flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-300 transform hover:scale-105 shadow-md text-sm"
                        title="Delete User">
                        <i class="fas fa-trash"></i>
                        <span>Delete</span>
                      </button>
                    <?php else: ?>
                      <!-- Make Admin and Delete buttons for regular users -->
                      <button
                        onclick="makeUserAdmin(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['user_name'], ENT_QUOTES); ?>')"
                        class="flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-blue-600 text-white font-semibold rounded-lg hover:from-blue-600 hover:to-blue-700 transition-all duration-300 transform hover:scale-105 shadow-md text-sm"
                        title="Make User Admin">
                        <i class="fas fa-crown"></i>
                        <span>Make Admin</span>
                      </button>
                      <button
                        onclick="deleteUser(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['user_name'], ENT_QUOTES); ?>')"
                        class="flex items-center justify-center gap-2 px-4 py-2 bg-gradient-to-r from-red-500 to-red-600 text-white font-semibold rounded-lg hover:from-red-600 hover:to-red-700 transition-all duration-300 transform hover:scale-105 shadow-md text-sm"
                        title="Delete User">
                        <i class="fas fa-trash"></i>
                        <span>Delete</span>
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              <?php endwhile; ?>
            <?php else: ?>
              <!-- Empty State -->
              <div class="text-center py-12">
                <i class="fas fa-inbox text-slate-400 text-5xl mb-4 block"></i>
                <p class="text-slate-600 text-lg font-semibold mb-2">
                  No system users found
                </p>
                <p class="text-slate-500 text-sm">
                  There are no registered users in the system
                </p>
              </div>
            <?php endif; ?>
          </div>

          <!-- Summary Section -->
          <div class="p-6 border-t border-slate-100 bg-slate-50">
            <div class="text-sm text-slate-600">
              Total System Users:
              <span id="totalUsers" class="font-semibold text-slate-900">
                <?php echo $users_result ? $users_result->num_rows : 0; ?>
              </span>
            </div>
          </div>
        </div>
      </div>
    </main>
  </div>

  <!-- ============ JAVASCRIPT SECTION ============ -->
  <script>
    // ============ DELETE USER ============
    function deleteUser(userId, username) {
      Swal.fire({
        title: 'Are you sure?',
        text: `Do you want to delete user "${username}"? This action cannot be undone.`,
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
          formData.append('action', 'delete_user');
          formData.append('user_id', userId);

          fetch('manageusers.php', {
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
                  confirmButtonColor: '#10b981'
                }).then(() => {
                  window.location.reload();
                });
              } else {
                Swal.fire({
                  icon: 'error',
                  title: 'Error!',
                  text: data.message,
                  confirmButtonColor: '#10b981'
                });
              }
            })
            .catch(error => {
              Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'An error occurred while deleting the user',
                confirmButtonColor: '#10b981'
              });
              console.error('Error:', error);
            });
        }
      });
    }

    // ============ MAKE USER ADMIN ============
    function makeUserAdmin(userId, username) {
      Swal.fire({
        title: 'Promote to Admin?',
        text: `Are you sure you want to grant admin privileges to "${username}"?`,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#3b82f6',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Yes, make admin!',
        cancelButtonText: 'Cancel'
      }).then((result) => {
        if (result.isConfirmed) {
          // Show loading
          Swal.fire({
            title: 'Processing...',
            text: 'Please wait',
            allowOutsideClick: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });

          // Send make admin request
          const formData = new FormData();
          formData.append('action', 'make_admin');
          formData.append('user_id', userId);

          fetch('manageusers.php', {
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
                  confirmButtonColor: '#10b981'
                }).then(() => {
                  window.location.reload();
                });
              } else {
                Swal.fire({
                  icon: 'error',
                  title: 'Error!',
                  text: data.message,
                  confirmButtonColor: '#10b981'
                });
              }
            })
            .catch(error => {
              Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: 'An error occurred while updating user role',
                confirmButtonColor: '#10b981'
              });
              console.error('Error:', error);
            });
        }
      });
    }
  </script>
</body>

</html>