<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          animation: {
            'fade-in': 'fadeIn 1s ease-in-out',
            'fade-in-up': 'fadeInUp 1s ease-in-out',
            'fade-in-left': 'fadeInLeft 1s ease-in-out',
            'slide-up': 'slideUp 0.8s ease-out',
            'pulse-slow': 'pulse 3s cubic-bezier(0.4, 0, 0.6, 1) infinite',
            'spin-slow': 'spin 1s linear infinite',
          },
          keyframes: {
            fadeIn: {
              '0%': {
                opacity: '0'
              },
              '100%': {
                opacity: '1'
              },
            },
            fadeInUp: {
              '0%': {
                opacity: '0',
                transform: 'translateY(30px)'
              },
              '100%': {
                opacity: '1',
                transform: 'translateY(0)'
              },
            },
            fadeInLeft: {
              '0%': {
                opacity: '0',
                transform: 'translateX(-30px)'
              },
              '100%': {
                opacity: '1',
                transform: 'translateX(0)'
              },
            },
            slideUp: {
              '0%': {
                opacity: '0',
                transform: 'translateY(50px)'
              },
              '100%': {
                opacity: '1',
                transform: 'translateY(0)'
              },
            },
          },
        },
      },
    };
  </script>
  <link
    rel="stylesheet"
    href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" />
  <link
    href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap"
    rel="stylesheet" />
  <link
    rel="shortcut icon"
    href="../../assets/images/favicon.png"
    type="image/x-icon" />
  <!-- SweetAlert2 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <title>Register - NWSDB Bandarawela</title>

  <style>
    /* Custom Register Styles */
    .register-container {
      background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
      min-height: 100vh;
    }

    .form-input {
      transition: all 0.3s ease;
    }

    .form-input:focus {
      box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
      border-color: #3b82f6;
    }

    .form-input.error {
      border-color: #ef4444;
      box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.1);
    }

    .form-input.success {
      border-color: #10b981;
      box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
    }

    .register-button {
      background: linear-gradient(90deg, #3b82f6, #1d4ed8);
      transition: all 0.3s ease;
    }

    .register-button:hover:not(:disabled) {
      background: linear-gradient(90deg, #1d4ed8, #1e40af);
      transform: translateY(-1px);
      box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
    }

    .register-button:disabled {
      opacity: 0.7;
      cursor: not-allowed;
      transform: none;
    }

    /* Animated background elements */
    .bg-decoration {
      position: absolute;
      border-radius: 50%;
      opacity: 0.1;
      animation: float 6s ease-in-out infinite;
    }

    @keyframes float {

      0%,
      100% {
        transform: translateY(0px) rotate(0deg);
      }

      50% {
        transform: translateY(-20px) rotate(180deg);
      }
    }

    .bg-decoration:nth-child(1) {
      top: 10%;
      left: 10%;
      width: 80px;
      height: 80px;
      background: #3b82f6;
      animation-delay: 0s;
    }

    .bg-decoration:nth-child(2) {
      top: 60%;
      right: 10%;
      width: 60px;
      height: 60px;
      background: #60a5fa;
      animation-delay: 2s;
    }

    .bg-decoration:nth-child(3) {
      bottom: 20%;
      left: 20%;
      width: 40px;
      height: 40px;
      background: #93c5fd;
      animation-delay: 4s;
    }

    /* Loading spinner */
    .spinner {
      width: 20px;
      height: 20px;
      border: 2px solid transparent;
      border-top: 2px solid currentColor;
      border-radius: 50%;
      animation: spin 1s linear infinite;
    }

    /* Error message styles */
    .error-message {
      font-size: 0.75rem;
      color: #ef4444;
      margin-top: 0.25rem;
      display: none;
    }

    .error-message.show {
      display: block;
    }

    /* Success message styles */
    .success-message {
      font-size: 0.75rem;
      color: #10b981;
      margin-top: 0.25rem;
      display: none;
    }

    .success-message.show {
      display: block;
    }

    /* Custom scrollbar for mobile */
    .form-container {
      max-height: calc(100vh - 2rem);
      overflow-y: auto;
    }

    .form-container::-webkit-scrollbar {
      width: 4px;
    }

    .form-container::-webkit-scrollbar-track {
      background: #f1f5f9;
      border-radius: 2px;
    }

    .form-container::-webkit-scrollbar-thumb {
      background: #cbd5e1;
      border-radius: 2px;
    }

    .form-container::-webkit-scrollbar-thumb:hover {
      background: #94a3b8;
    }
  </style>
</head>

<body class="font-inter">
  <!-- Back Button -->
  <div class="absolute top-4 left-4 z-20">
    <a
      href="../../../index.php"
      class="inline-flex items-center px-3 py-2 sm:px-4 sm:py-2 bg-white/90 backdrop-blur-sm border border-gray-200 text-gray-700 rounded-full hover:bg-white hover:text-blue-600 transition-all duration-300 shadow-lg hover:shadow-xl group text-sm sm:text-base">
      <i
        class="fas fa-arrow-left mr-1 sm:mr-2 group-hover:-translate-x-1 transition-transform duration-300"></i>
      <span class="hidden sm:inline">Back to Home</span>
      <span class="sm:hidden">Back</span>
    </a>
  </div>

  <!-- Main Container -->
  <div class="register-container relative overflow-hidden">
    <!-- Animated Background Elements -->
    <div class="bg-decoration"></div>
    <div class="bg-decoration"></div>
    <div class="bg-decoration"></div>

    <div
      class="container mx-auto min-h-screen flex items-center justify-center px-2 sm:px-4 py-4 sm:py-8">
      <div class="w-full max-w-7xl">
        <div
          class="bg-white rounded-2xl shadow-2xl overflow-hidden min-h-[700px] grid grid-cols-1 lg:grid-cols-5">
          <!-- Left Side - Image (2 columns on large screens) -->
          <div
            class="lg:col-span-2 relative bg-gradient-to-br from-blue-600 to-blue-800 p-4 sm:p-8 flex items-center justify-center animate-fade-in-left">
            <!-- Background Pattern -->
            <div class="absolute inset-0 opacity-10">
              <div
                class="absolute top-10 left-10 w-4 h-4 bg-white rounded-full animate-pulse"></div>
              <div
                class="absolute top-20 right-20 w-3 h-3 bg-white rounded-full animate-bounce"></div>
              <div
                class="absolute bottom-20 left-20 w-2 h-2 bg-white rounded-full animate-ping"></div>
              <div
                class="absolute bottom-10 right-10 w-5 h-5 bg-white rounded-full animate-pulse-slow"></div>
            </div>

            <div class="relative z-10 text-center text-white">
              <!-- Logo Area -->
              <div class="mb-6 sm:mb-8">
                <div
                  class="w-24 h-24 sm:w-32 sm:h-32 mx-auto bg-white/10 backdrop-blur-lg border border-white/20 rounded-full flex items-center justify-center mb-4 sm:mb-6 animate-pulse-slow">
                  <i
                    class="fas fa-user-plus text-2xl sm:text-4xl text-white"></i>
                </div>
                <h2 class="text-xl sm:text-2xl font-bold mb-2">
                  Join NWSDB Team
                </h2>
                <p class="text-blue-100 text-sm sm:text-base">
                  Create Your Account
                </p>
              </div>

              <!-- Placeholder Image -->
              <div
                class="bg-white/10 backdrop-blur-lg border border-white/20 rounded-2xl p-4 sm:p-6 max-w-sm mx-auto">
                <img
                  src="../../assets/images/logo/footer_logo.png"
                  alt="Team Registration"
                  class="w-full h-32 sm:h-48 object-cover rounded-lg shadow-lg"
                  onerror="this.parentElement.innerHTML='<div class=\'h-32 sm:h-48 bg-white/20 rounded-lg flex items-center justify-center\'><i class=\'fas fa-users text-2xl sm:text-4xl text-white/60\'></i></div>'" />
                <div class="mt-4">
                  <h3 class="font-semibold text-base sm:text-lg">
                    Secure Registration
                  </h3>
                  <p class="text-xs sm:text-sm text-blue-100 mt-1">
                    Join our team with enterprise-level security and data
                    protection.
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Side - Registration Form (3 columns on large screens) -->
          <div
            class="lg:col-span-3 p-4 sm:p-6 lg:p-8 xl:p-12 form-container animate-fade-in-up">
            <div class="w-full max-w-4xl mx-auto">
              <!-- Header -->
              <div class="text-center mb-6 sm:mb-8">
                <h1 class="text-2xl sm:text-3xl font-bold text-gray-900 mb-2">
                  Create Account
                </h1>
                <p class="text-gray-600 text-sm sm:text-base">
                  Join the Customer Details Upload System
                </p>
              </div>

              <!-- Registration Form -->
              <form id="registerForm" class="space-y-4 sm:space-y-6">
                <!-- Row 1: Full Name & Email -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="space-y-2">
                    <label
                      for="fullName"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-user mr-2 text-blue-500"></i>Full Name
                      <span class="text-red-500">*</span>
                    </label>
                    <input
                      type="text"
                      id="fullName"
                      name="fullName"
                      autocomplete="off"
                      required
                      class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base"
                      placeholder="Enter your full name" />
                    <div class="error-message" id="fullNameError"></div>
                  </div>

                  <div class="space-y-2">
                    <label
                      for="email"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-envelope mr-2 text-blue-500"></i>Email
                      Address <span class="text-red-500">*</span>
                    </label>
                    <input
                      type="email"
                      id="email"
                      name="email"
                      autocomplete="off"
                      required
                      class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base"
                      placeholder="Enter your email address" />
                    <div class="error-message" id="emailError"></div>
                  </div>
                </div>

                <!-- Row 2: Username & Staff ID -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="space-y-2">
                    <label
                      for="username"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-at mr-2 text-blue-500"></i>Username
                      <span class="text-red-500">*</span>
                    </label>
                    <input
                      type="text"
                      id="username"
                      name="username"
                      autocomplete="off"
                      required
                      class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base"
                      placeholder="Choose a unique username" />
                    <div class="error-message" id="usernameError"></div>
                  </div>

                  <div class="space-y-2">
                    <label
                      for="staffId"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-id-badge mr-2 text-blue-500"></i>Staff
                      ID <span class="text-gray-400">(Optional)</span>
                    </label>
                    <input
                      type="text"
                      id="staffId"
                      name="staffId"
                      autocomplete="off"
                      class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base"
                      placeholder="Enter your staff ID" />
                    <div class="error-message" id="staffIdError"></div>
                  </div>
                </div>

                <!-- Row 3: NIC & Phone Number -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="space-y-2">
                    <label
                      for="nicNumber"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-id-card mr-2 text-blue-500"></i>NIC
                      Number <span class="text-red-500">*</span>
                    </label>
                    <input
                      type="text"
                      id="nicNumber"
                      name="nicNumber"
                      autocomplete="off"
                      required
                      class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base"
                      placeholder="Enter your NIC number"
                      maxlength="12" />
                    <div class="error-message" id="nicNumberError"></div>
                  </div>

                  <div class="space-y-2">
                    <label
                      for="phoneNumber"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-phone mr-2 text-blue-500"></i>Phone
                      Number <span class="text-red-500">*</span>
                    </label>
                    <input
                      type="tel"
                      id="phoneNumber"
                      name="phoneNumber"
                      autocomplete="off"
                      required
                      class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base"
                      placeholder="Enter your phone number" />
                    <div class="error-message" id="phoneNumberError"></div>
                  </div>
                </div>

                <!-- Row 4: Password & Confirm Password -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                  <div class="space-y-2">
                    <label
                      for="password"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-lock mr-2 text-blue-500"></i>Password
                      <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                      <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="off"
                        required
                        class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base pr-10"
                        placeholder="Create a strong password" />
                      <button
                        type="button"
                        id="togglePassword"
                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none">
                        <i id="passwordIcon" class="fas fa-eye text-sm"></i>
                      </button>
                    </div>
                    <div class="error-message" id="passwordError"></div>
                    <div class="text-xs text-gray-500 mt-1">
                      Must be at least 8 characters with uppercase, lowercase,
                      and number
                    </div>
                  </div>

                  <div class="space-y-2">
                    <label
                      for="confirmPassword"
                      class="block text-sm font-medium text-gray-700">
                      <i class="fas fa-lock mr-2 text-blue-500"></i>Confirm
                      Password <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                      <input
                        type="password"
                        id="confirmPassword"
                        name="confirmPassword"
                        autocomplete="off"
                        required
                        class="form-input w-full px-3 py-2 sm:px-4 sm:py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300 text-sm sm:text-base pr-10"
                        placeholder="Confirm your password" />
                      <button
                        type="button"
                        id="toggleConfirmPassword"
                        class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none">
                        <i
                          id="confirmPasswordIcon"
                          class="fas fa-eye text-sm"></i>
                      </button>
                    </div>
                    <div
                      class="error-message"
                      id="confirmPasswordError"></div>
                  </div>
                </div>

                <!-- Terms and Conditions -->
                <div class="space-y-4">
                  <div class="flex items-start space-x-3">
                    <input
                      type="checkbox"
                      id="agreeTerms"
                      name="agreeTerms"
                      required
                      class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500" />
                    <label for="agreeTerms" class="text-sm text-gray-600">
                      I agree to the
                      <a href="#" class="text-blue-600 hover:underline">Terms and Conditions</a>
                      and
                      <a href="#" class="text-blue-600 hover:underline">Privacy Policy</a>
                      of NWSDB
                    </label>
                  </div>
                </div>

                <!-- Register Button -->
                <button
                  type="submit"
                  id="registerButton"
                  class="register-button w-full py-3 px-4 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center space-x-2 text-sm sm:text-base">
                  <span id="registerText">Create Account</span>
                  <div id="registerSpinner" class="spinner hidden"></div>
                </button>

                <!-- Additional Info -->
                <div class="text-center mt-6">
                  <p class="text-sm text-gray-500">
                    Already have an account?
                    <a
                      href="../../../src/pages/Auth/login.php"
                      class="text-blue-600 hover:underline font-medium">Sign in here</a>
                  </p>
                </div>
              </form>

              <!-- Security Notice -->
              <div
                class="mt-6 sm:mt-8 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="flex items-start space-x-3">
                  <i class="fas fa-shield-alt text-blue-500 mt-0.5"></i>
                  <div>
                    <h4 class="text-sm font-medium text-blue-800">
                      Data Protection
                    </h4>
                    <p class="text-xs sm:text-sm text-blue-600 mt-1">
                      Your personal information is encrypted and stored
                      securely according to NWSDB data protection policies.
                    </p>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

  <!-- SweetAlert2 JS -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
  <script>
    // Password toggle functionality
    function setupPasswordToggle(toggleId, inputId, iconId) {
      const toggle = document.getElementById(toggleId);
      const input = document.getElementById(inputId);
      const icon = document.getElementById(iconId);

      toggle.addEventListener('click', function() {
        const type =
          input.getAttribute('type') === 'password' ? 'text' : 'password';
        input.setAttribute('type', type);
        icon.className =
          type === 'password' ?
          'fas fa-eye text-sm' :
          'fas fa-eye-slash text-sm';
      });
    }

    setupPasswordToggle('togglePassword', 'password', 'passwordIcon');
    setupPasswordToggle(
      'toggleConfirmPassword',
      'confirmPassword',
      'confirmPasswordIcon'
    );

    // Clear any error states when user starts typing
    function clearErrorOnInput(fieldId) {
      const field = document.getElementById(fieldId);
      field.addEventListener('input', function() {
        this.classList.remove('error');
        this.classList.remove('success');
        const errorElement = document.getElementById(fieldId + 'Error');
        if (errorElement) {
          errorElement.classList.remove('show');
        }
      });
    }

    // Setup clear on input for all fields
    ['fullName', 'email', 'username', 'nicNumber', 'phoneNumber', 'password', 'confirmPassword'].forEach(clearErrorOnInput);

    // Form submission
    const registerForm = document.getElementById('registerForm');
    const registerButton = document.getElementById('registerButton');
    const registerText = document.getElementById('registerText');
    const registerSpinner = document.getElementById('registerSpinner');

    registerForm.addEventListener('submit', function(e) {
      e.preventDefault();

      // Get form data
      const formData = new FormData(this);
      const data = Object.fromEntries(formData);

      // Basic client-side checks before sending to backend
      const requiredFields = [
        'fullName',
        'email',
        'username',
        'nicNumber',
        'phoneNumber',
        'password',
        'confirmPassword',
      ];

      let hasEmptyFields = false;
      requiredFields.forEach((field) => {
        if (!data[field] || data[field].trim() === '') {
          hasEmptyFields = true;
        }
      });

      if (hasEmptyFields) {
        Swal.fire({
          icon: 'warning',
          title: 'Required Fields',
          text: 'Please fill in all required fields',
          confirmButtonText: 'OK'
        });
        return;
      }

      // Check password match
      if (data.password !== data.confirmPassword) {
        Swal.fire({
          icon: 'error',
          title: 'Password Mismatch',
          text: 'Passwords do not match. Please try again.',
          confirmButtonText: 'OK'
        });
        return;
      }

      // Check terms agreement
      if (!document.getElementById('agreeTerms').checked) {
        Swal.fire({
          icon: 'warning',
          title: 'Terms Required',
          text: 'Please agree to the Terms and Conditions',
          confirmButtonText: 'OK'
        });
        return;
      }

      // Show loading state
      registerButton.disabled = true;
      registerText.textContent = 'Creating Account...';
      registerSpinner.classList.remove('hidden');

      // Prepare data for API
      const registrationData = {
        full_name: data.fullName,
        email: data.email,
        username: data.username,
        nic: data.nicNumber,
        phone: data.phoneNumber,
        password: data.password,
        staff_id: data.staffId || null
      };

      // Send AJAX request to register.php API
      fetch('../../api/register.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify(registrationData)
        })
        .then(response => response.json())
        .then(result => {
          registerButton.disabled = false;
          registerText.textContent = 'Create Account';
          registerSpinner.classList.add('hidden');

          if (result.success) {
            Swal.fire({
              icon: 'success',
              title: 'Registration Successful!',
              text: 'Welcome ' + result.username + '! You are now logged in. Redirecting to dashboard...',
              confirmButtonText: 'Continue',
              allowOutsideClick: false,
              allowEscapeKey: false
            }).then(() => {
              // Redirect to dashboard using the redirect URL from API response
              window.location.href = result.redirect || '../dashbord.php';
            });
          } else {
            // Display backend validation errors
            let errorMessage = result.message || 'Registration failed. Please try again.';

            // If there are specific field errors from backend
            if (result.errors) {
              const errorList = Object.values(result.errors).join('\n');
              errorMessage = errorList;
            }

            Swal.fire({
              icon: 'error',
              title: 'Registration Failed',
              text: errorMessage,
              confirmButtonText: 'OK'
            });
          }
        })
        .catch(error => {
          registerButton.disabled = false;
          registerText.textContent = 'Create Account';
          registerSpinner.classList.add('hidden');

          console.error('Error:', error);
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'An error occurred while processing your request. Please try again.',
            confirmButtonText: 'OK'
          });
        });
    });

    // Add entrance animations on load
    window.addEventListener('load', () => {
      document.body.classList.add('loaded');
    });

    // Mobile responsive adjustments
    function adjustForMobile() {
      if (window.innerWidth < 640) {
        // Additional mobile-specific adjustments can be added here
        document.body.classList.add('mobile-view');
      } else {
        document.body.classList.remove('mobile-view');
      }
    }

    window.addEventListener('resize', adjustForMobile);
    adjustForMobile();
  </script>
</body>

</html>