<?php
session_start();
require_once 'csrf.php';
include 'config.php';

$show_sweet_alert = false;
$alert_type = '';
$alert_title = '';
$alert_text = '';
$alert_redirect = false;

// ✅ Only validate CSRF on POST requests
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  CSRF::validatePost();

  $email = trim($_POST['email']);
  $password = $_POST['password'];

  $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->bind_param("s", $email);
  $stmt->execute();
  $result = $stmt->get_result();

  if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
      if ($user['is_verified'] == 1) {
        // ✅ Email verified, allow login
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $show_sweet_alert = true;
        $alert_type = 'success';
        $alert_title = 'LOGIN SUCCESSFUL!';
        $alert_text = 'Welcome back to Valorant API!';
        $alert_redirect = 'index.php';
      } else {
        // 🚫 Not verified yet
        $_SESSION['email'] = $email;
        $show_sweet_alert = true;
        $alert_type = 'warning';
        $alert_title = 'EMAIL NOT VERIFIED';
        $alert_text = 'Please verify your email first. Redirecting to OTP verification.';
        $alert_redirect = 'verify-otp.php';
      }
    } else {
      $show_sweet_alert = true;
      $alert_type = 'error';
      $alert_title = 'INCORRECT PASSWORD';
      $alert_text = 'The password you entered is incorrect. Please try again.';
    }
  } else {
    $show_sweet_alert = true;
    $alert_type = 'error';
    $alert_title = 'ACCOUNT NOT FOUND';
    $alert_text = 'No account found with that email. Please register first.';
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <link rel="icon" type="image/png" href="https://valorant-api.com/assets/img/logo_transparent.png?v=1">
  <meta charset="UTF-8">
  <title>Login - Valorant API</title>
  <link href="https://fonts.cdnfonts.com/css/valorant" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { 
            valorant: '#ff4655', 
            'valorant-dark': '#0f1923', 
            'valorant-light': '#1a2735',
            'valorant-accent': '#ece8e1',
            'valorant-border': '#2a3a4d'
          },
          fontFamily: { 
            valorant: ['VALORANT', 'sans-serif'],
            montserrat: ['Montserrat', 'sans-serif']
          },
          animation: {
            'float': 'float 3s ease-in-out infinite',
            'glow': 'glow 2s ease-in-out infinite alternate',
            'slide-in': 'slideIn 0.5s ease-out'
          },
          keyframes: {
            float: {
              '0%, 100%': { transform: 'translateY(0)' },
              '50%': { transform: 'translateY(-5px)' }
            },
            glow: {
              '0%': { boxShadow: '0 0 5px rgba(255,70,85,0.5)' },
              '100%': { boxShadow: '0 0 20px rgba(255,70,85,0.8)' }
            },
            slideIn: {
              '0%': { transform: 'translateY(-10px)', opacity: '0' },
              '100%': { transform: 'translateY(0)', opacity: '1' }
            }
          }
        }
      }
    }
  </script>
  
  <style>
    body { 
      background: linear-gradient(135deg, #0f1923 0%, #1a2735 50%, #2a3a4d 100%); 
      font-family: 'Montserrat', sans-serif;
      min-height: 100vh;
    }
    
    .valorant-font {
      font-family: 'VALORANT', sans-serif;
    }
    
    .glass-effect {
      background: rgba(26, 39, 53, 0.85);
      backdrop-filter: blur(20px);
      border: 1px solid rgba(255, 70, 85, 0.2);
      box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #ff4655 0%, #ff5a67 100%);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px rgba(255, 70, 85, 0.4);
    }
    
    .input-field {
      background: linear-gradient(135deg, #1a2735 0%, #2a3a4d 100%);
      border: 2px solid #2a3a4d;
      transition: all 0.3s ease;
    }
    
    .input-field:focus {
      transform: scale(1.02);
      box-shadow: 0 0 20px rgba(255, 70, 85, 0.3);
      border-color: #ff4655;
    }
    
    .password-toggle {
      position: absolute;
      right: 15px;
      top: 50%;
      transform: translateY(-50%);
      background: none;
      border: none;
      color: #ff4655;
      cursor: pointer;
      padding: 5px;
      border-radius: 4px;
      transition: all 0.3s ease;
    }
    
    .password-toggle:hover {
      background: rgba(255, 70, 85, 0.1);
      transform: translateY(-50%) scale(1.1);
    }
    
    /* SweetAlert2 Custom Styling */
    .swal2-popup {
      border-radius: 1rem !important;
      border: 1px solid rgba(255, 70, 85, 0.2) !important;
    }
    
    .swal2-title {
      font-size: 1.5rem !important;
      letter-spacing: 0.05em;
    }
    
    .swal2-confirm {
      border-radius: 0.75rem !important;
      font-weight: 700 !important;
      padding: 0.75rem 2rem !important;
    }
    
    .close-btn {
      background: rgba(255, 70, 85, 0.1);
      border: 2px solid rgba(255, 70, 85, 0.3);
      transition: all 0.3s ease;
    }
    
    .close-btn:hover {
      background: rgba(255, 70, 85, 0.2);
      transform: scale(1.1);
    }
    
    .icon-glow {
      filter: drop-shadow(0 0 10px rgba(255, 70, 85, 0.5));
    }
    
    .pulse-glow {
      animation: glow 2s ease-in-out infinite alternate;
    }
    
    .floating {
      animation: float 3s ease-in-out infinite;
    }
  </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

  <!-- Enhanced Background -->
  <div class="fixed inset-0 bg-[url('https://valorant-api.com/assets/img/logo_transparent.png?v=1')] bg-center bg-contain bg-no-repeat opacity-5"></div>
  <div class="fixed inset-0 bg-gradient-to-br from-valorant-dark/60 via-transparent to-valorant-light/40"></div>
  
  <!-- Animated Background Elements -->
  <div class="fixed top-1/4 left-1/4 w-4 h-4 bg-valorant rounded-full opacity-20 floating"></div>
  <div class="fixed top-3/4 right-1/4 w-6 h-6 bg-valorant rounded-full opacity-30 floating" style="animation-delay: -1.5s;"></div>
  <div class="fixed bottom-1/3 left-1/3 w-3 h-3 bg-valorant rounded-full opacity-25 floating" style="animation-delay: -2.5s;"></div>

  <!-- Login Card -->
  <div class="relative z-10 glass-effect rounded-3xl p-8 w-full max-w-md animate-slide-in">
    
    <!-- Header Section with X Button -->
    <div class="text-center mb-8 relative">
      <!-- X Button -->
      <a href="index.php" 
         class="absolute -top-2 -right-2 w-10 h-10 rounded-full close-btn flex items-center justify-center text-valorant hover:text-white transition-all duration-300 group"
         title="Close">
        <i class="fas fa-times text-lg group-hover:rotate-90 transition-transform duration-300"></i>
      </a>
      
      <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
        <i class="fas fa-sign-in-alt text-valorant text-3xl icon-glow"></i>
      </div>
      <h1 class="text-3xl font-bold text-valorant mb-3 valorant-font tracking-wide">WELCOME BACK</h1>
      <p class="text-valorant-accent/80 text-sm">Sign in to your Valorant API account</p>
    </div>

    <form method="POST" class="space-y-6">
      <?= CSRF::inputField(); ?> <!-- ✅ CSRF token here -->

      <!-- Email -->
      <div class="space-y-2">
        <label class="block text-valorant-accent text-sm font-bold tracking-wide">Email Address</label>
        <input type="email" name="email" required
          class="w-full py-4 px-4 input-field rounded-xl text-valorant-accent focus:outline-none focus:ring-2 focus:ring-valorant/50"
          placeholder="Enter your email"
          value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
      </div>

      <!-- Password -->
      <div class="space-y-2 relative">
        <label class="block text-valorant-accent text-sm font-bold tracking-wide">Password</label>
        <div class="relative">
          <input type="password" name="password" id="password" required
            class="w-full py-4 px-4 pr-12 input-field rounded-xl text-valorant-accent focus:outline-none focus:ring-2 focus:ring-valorant/50"
            placeholder="Enter your password">
          <button type="button" class="password-toggle" onclick="togglePassword('password')">
            <i class="fas fa-eye-slash text-valorant"></i>
          </button>
        </div>
      </div>

      <button type="submit"
        class="w-full btn-primary text-white font-bold py-4 px-6 rounded-xl flex items-center justify-center gap-3 group">
        <i class="fas fa-sign-in-alt group-hover:scale-110 transition-transform duration-200"></i>
        <span class="group-hover:scale-105 transition-transform duration-200">SIGN IN</span>
      </button>
    </form>

    <div class="mt-8 pt-6 border-t border-valorant/20 text-center">
      <p class="text-valorant-accent/70 text-sm">
        Don't have an account?
        <a href="register.php" class="text-valorant font-semibold hover:underline transition-colors duration-200">
          Register here
        </a>
      </p>
    </div>
  </div>

  <script>
    function togglePassword(fieldId) {
      const passwordField = document.getElementById(fieldId);
      const toggleIcon = passwordField.nextElementSibling.querySelector('i');
      
      if (passwordField.type === 'password') {
        passwordField.type = 'text';
        toggleIcon.className = 'fas fa-eye text-valorant';
      } else {
        passwordField.type = 'password';
        toggleIcon.className = 'fas fa-eye-slash text-valorant';
      }
    }

    // Auto-focus email field
    document.addEventListener('DOMContentLoaded', function() {
      const emailField = document.querySelector('input[name="email"]');
      if (emailField && !emailField.value) {
        emailField.focus();
      }
    });

    // Show SweetAlert notifications
    document.addEventListener('DOMContentLoaded', function() {
      <?php if ($show_sweet_alert): ?>
        Swal.fire({
          title: '<?php echo $alert_title; ?>',
          text: '<?php echo $alert_text; ?>',
          icon: '<?php echo $alert_type; ?>',
          background: '#1a2735',
          color: '#ece8e1',
          confirmButtonColor: '#ff4655',
          confirmButtonText: '<?php 
            if ($alert_type === 'success') echo 'CONTINUE';
            elseif ($alert_type === 'warning') echo 'VERIFY NOW';
            else echo 'TRY AGAIN';
          ?>',
          customClass: {
            popup: 'glass-effect',
            title: 'valorant-font',
            confirmButton: 'btn-primary'
          },
          allowOutsideClick: false,
          allowEscapeKey: false
        }).then((result) => {
          <?php if ($alert_redirect): ?>
            if (result.isConfirmed) {
              window.location.href = '<?php echo $alert_redirect; ?>';
            }
          <?php endif; ?>
        });
      <?php endif; ?>
    });
  </script>
</body>
</html> 