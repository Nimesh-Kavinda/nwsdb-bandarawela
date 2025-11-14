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
  <link rel="stylesheet" href="../../assets/css/main.css" />
  <!-- SweetAlert2 CSS -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <title>Login - NWSDB Bandarawela</title>

  <style>
    /* Custom Login Styles */
    .login-container {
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

    .login-button {
      background: linear-gradient(90deg, #3b82f6, #1d4ed8);
      transition: all 0.3s ease;
    }

    .login-button:hover:not(:disabled) {
      background: linear-gradient(90deg, #1d4ed8, #1e40af);
      transform: translateY(-1px);
      box-shadow: 0 10px 25px rgba(59, 130, 246, 0.3);
    }

    .login-button:disabled {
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
  </style>
</head>

<body class="font-inter">
  <!-- Back Button -->
  <div class="absolute top-6 left-6 z-20">
    <a
      href="../../../index.php"
      class="inline-flex items-center px-4 py-2 bg-white/90 backdrop-blur-sm border border-gray-200 text-gray-700 rounded-full hover:bg-white hover:text-blue-600 transition-all duration-300 shadow-lg hover:shadow-xl group">
      <i
        class="fas fa-arrow-left mr-2 group-hover:-translate-x-1 transition-transform duration-300"></i>
      Back to Home
    </a>
  </div>

  <!-- Main Container -->
  <div class="login-container relative overflow-hidden">
    <!-- Animated Background Elements -->
    <div class="bg-decoration"></div>
    <div class="bg-decoration"></div>
    <div class="bg-decoration"></div>

    <div
      class="container mx-auto min-h-screen flex items-center justify-center px-4 py-8">
      <div class="w-full max-w-6xl">
        <div
          class="bg-white rounded-2xl shadow-2xl overflow-hidden min-h-[600px] grid grid-cols-1 lg:grid-cols-2">
          <!-- Left Side - Image -->
          <div
            class="relative bg-gradient-to-br from-blue-600 to-blue-800 p-8 flex items-center justify-center animate-fade-in-left">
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
              <div class="mb-8">
                <div
                  class="w-32 h-32 mx-auto bg-white/10 backdrop-blur-lg border border-white/20 rounded-full flex items-center justify-center mb-6 animate-pulse-slow">
                  <i class="fas fa-tint text-4xl text-white"></i>
                </div>
                <h2 class="text-2xl font-bold mb-2">NWSDB Bandarawela</h2>
                <p class="text-blue-100">Customer Management Portal</p>
              </div>

              <!-- Placeholder Image -->
              <div
                class="bg-white/10 backdrop-blur-md border border-white/20 rounded-2xl p-6 max-w-md mx-auto">
                <img
                  src="../../assets/images/logo/footer_logo.png"
                  alt="NWSDB Management System"
                  class="w-full h-64 object-cover rounded-lg shadow-lg"
                  onerror="this.parentElement.innerHTML='<div class=\'h-48 bg-white/20 rounded-lg flex items-center justify-center\'><i class=\'fas fa-image text-4xl text-white/60\'></i></div>'" />
                <div class="mt-4">
                  <h3 class="font-semibold text-lg">Secure Access</h3>
                  <p class="text-sm text-blue-100 mt-1">
                    Authorized personnel only. Your credentials are protected
                    with enterprise-level security.
                  </p>
                </div>
              </div>
            </div>
          </div>

          <!-- Right Side - Login Form -->
          <div
            class="p-8 lg:p-12 flex items-center justify-center animate-fade-in-up">
            <div class="w-full max-w-md">
              <!-- Header -->
              <div class="text-center mb-8">
                <h1 class="text-3xl font-bold text-gray-900 mb-2">
                  Welcome Back
                </h1>
                <p class="text-gray-600">
                  Sign in to access the Customer Details Upload System
                </p>
              </div>

              <!-- Login Form -->
              <form id="loginForm" class="space-y-6">
                <!-- Username Field -->
                <div class="space-y-2">
                  <label
                    for="username"
                    class="block text-sm font-medium text-gray-700">
                    <i class="fas fa-user mr-2 text-blue-500"></i>Username
                  </label>
                  <input
                    type="text"
                    id="username"
                    name="username"
                    autocomplete="off"
                    required
                    class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                    placeholder="Enter your username" />
                </div>

                <!-- Password Field -->
                <div class="space-y-2">
                  <label
                    for="password"
                    class="block text-sm font-medium text-gray-700">
                    <i class="fas fa-lock mr-2 text-blue-500"></i>Password
                  </label>
                  <div class="relative">
                    <input
                      type="password"
                      id="password"
                      name="password"
                      autocomplete="off"
                      required
                      class="form-input w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition-all duration-300"
                      placeholder="Enter your password" />
                    <button
                      type="button"
                      id="togglePassword"
                      class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-none">
                      <i id="passwordIcon" class="fas fa-eye"></i>
                    </button>
                  </div>
                </div>

                <!-- Login Button -->
                <button
                  type="submit"
                  id="loginButton"
                  class="login-button w-full py-3 px-4 text-white font-semibold rounded-lg shadow-lg hover:shadow-xl transition-all duration-300 flex items-center justify-center space-x-2">
                  <span id="loginText">Sign In</span>
                  <div id="loginSpinner" class="spinner hidden"></div>
                </button>

                <!-- Additional Info -->
                <div class="text-center mt-6">
                  <p class="text-sm text-gray-500">
                    Haven't registered yet?
                    <a
                      href="./register.php"
                      class="text-blue-600 hover:underline">Sign Up</a>
                  </p>
                </div>
              </form>

              <!-- Security Notice -->
              <div
                class="mt-8 p-4 bg-blue-50 border border-blue-200 rounded-lg">
                <div class="flex items-start space-x-3">
                  <i class="fas fa-shield-alt text-blue-500 mt-0.5"></i>
                  <div>
                    <h4 class="text-sm font-medium text-blue-800">
                      Security Notice
                    </h4>
                    <p class="text-sm text-blue-600 mt-1">
                      This is a secure system. All activities are logged and
                      monitored.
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
    const togglePassword = document.getElementById('togglePassword');
    const passwordInput = document.getElementById('password');
    const passwordIcon = document.getElementById('passwordIcon');

    togglePassword.addEventListener('click', function() {
      const type =
        passwordInput.getAttribute('type') === 'password' ?
        'text' :
        'password';
      passwordInput.setAttribute('type', type);

      if (type === 'password') {
        passwordIcon.className = 'fas fa-eye';
      } else {
        passwordIcon.className = 'fas fa-eye-slash';
      }
    });

    // Login form submission with AJAX
    const loginForm = document.getElementById('loginForm');
    const loginButton = document.getElementById('loginButton');
    const loginText = document.getElementById('loginText');
    const loginSpinner = document.getElementById('loginSpinner');

    loginForm.addEventListener('submit', function(e) {
      e.preventDefault();

      const username = document.getElementById('username').value.trim();
      const password = document.getElementById('password').value.trim();

      if (!username || !password) {
        Swal.fire({
          icon: 'warning',
          title: 'Missing Fields',
          text: 'Please enter both username and password',
          confirmButtonText: 'OK'
        });
        return;
      }

      // Show loading state
      loginButton.disabled = true;
      loginText.textContent = 'Signing In...';
      loginSpinner.classList.remove('hidden');

      // Send AJAX request to login.php API
      fetch('../../api/login.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
          },
          body: JSON.stringify({
            username: username,
            password: password
          })
        })
        .then(response => response.json())
        .then(result => {
          loginButton.disabled = false;
          loginText.textContent = 'Sign In';
          loginSpinner.classList.add('hidden');

          if (result.success) {
            Swal.fire({
              icon: 'success',
              title: 'Welcome ' + result.full_name + '!',
              text: 'Login successful. Redirecting to dashboard...',
              confirmButtonText: 'Continue',
              allowOutsideClick: false,
              allowEscapeKey: false
            }).then(() => {
              // Redirect to dashboard
              window.location.href = result.redirect;
            });
          } else {
            Swal.fire({
              icon: 'error',
              title: 'Login Failed',
              text: result.message || 'Invalid credentials. Please try again.',
              confirmButtonText: 'OK'
            });
          }
        })
        .catch(error => {
          loginButton.disabled = false;
          loginText.textContent = 'Sign In';
          loginSpinner.classList.add('hidden');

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

    // Form validation with real-time feedback
    const inputs = document.querySelectorAll('input[required]');
    inputs.forEach((input) => {
      input.addEventListener('blur', function() {
        if (this.value.trim() === '') {
          this.classList.add('border-red-300');
          this.classList.remove('border-gray-300');
        } else {
          this.classList.add('border-green-300');
          this.classList.remove('border-red-300', 'border-gray-300');
        }
      });

      input.addEventListener('focus', function() {
        this.classList.remove('border-red-300', 'border-green-300');
        this.classList.add('border-gray-300');
      });
    });
  </script>
</body>

</html>