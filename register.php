<?php
session_start();
require_once 'csrf.php';
include 'config.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

date_default_timezone_set('Asia/Manila');

$show_alert = false;
$alert_style = '';
$alert_heading = '';
$alert_message = '';
$redirect_url = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validatePost();

    $user_email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $user_password = $_POST['password'];
    $confirm_pass = $_POST['confirm_password'];

    if (!filter_var($user_email, FILTER_VALIDATE_EMAIL)) {
        $show_alert = true;
        $alert_style = 'error';
        $alert_heading = 'INVALID EMAIL';
        $alert_message = 'Please provide a valid email address.';
        goto FINISH;
    }

    if ($user_password !== $confirm_pass) {
        $show_alert = true;
        $alert_style = 'error';
        $alert_heading = 'PASSWORDS DO NOT MATCH';
        $alert_message = 'Please make sure both passwords are identical.';
        goto FINISH;
    }

    if (strlen($user_password) < 6) {
        $show_alert = true;
        $alert_style = 'error';
        $alert_heading = 'PASSWORD TOO SHORT';
        $alert_message = 'Your password should be at least 6 characters long.';
        goto FINISH;
    }

    $verification_code = rand(100000, 999999);
    $code_expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));
    $hashed_password = password_hash($user_password, PASSWORD_DEFAULT);

    $email_check = $conn->prepare("SELECT * FROM users WHERE email = ?");
    $email_check->bind_param("s", $user_email);
    $email_check->execute();
    $check_result = $email_check->get_result();

    if ($check_result->num_rows > 0) {
        $show_alert = true;
        $alert_style = 'warning';
        $alert_heading = 'EMAIL ALREADY EXISTS';
        $alert_message = 'This email is already registered. Please sign in instead.';
        $redirect_url = 'login.php';
        goto FINISH;
    }

    $insert_user = $conn->prepare("INSERT INTO users (email, password, otp_code, otp_expiry, is_verified) VALUES (?, ?, ?, ?, 0)");
    $insert_user->bind_param("ssss", $user_email, $hashed_password, $verification_code, $code_expiry);

    if ($insert_user->execute()) {
        $email_client = new PHPMailer(true);
        try {
            $email_client->isSMTP();
            $email_client->Host = 'smtp.gmail.com';
            $email_client->SMTPAuth = true;
            $email_client->Username = 'joshgaleos713@gmail.com';
            $email_client->Password = 'gvfp fqus bpdo zpyz';
            $email_client->SMTPSecure = 'tls';
            $email_client->Port = 587;

            $email_client->setFrom('joshgaleos713@gmail.com', 'Valorant API');
            $email_client->addAddress($user_email);
            $email_client->isHTML(true);
            $email_client->Subject = 'Your Verification Code for Valorant API';
            $email_client->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background: linear-gradient(135deg, #0f1923 0%, #1a2735 100%); color: #ece8e1; padding: 30px; border-radius: 15px; border: 2px solid #ff4655;'>
                    <div style='text-align: center; margin-bottom: 30px;'>
                        <h1 style='color: #ff4655; font-family: VALORANT, sans-serif; font-size: 32px; margin: 0;'>VALORANT API</h1>
                        <p style='color: #ece8e1; opacity: 0.8; margin: 10px 0 0 0;'>Account Verification</p>
                    </div>
                    
                    <div style='background: rgba(255, 70, 85, 0.1); padding: 25px; border-radius: 10px; border: 1px solid rgba(255, 70, 85, 0.3); text-align: center; margin: 20px 0;'>
                        <h2 style='color: #ece8e1; margin-bottom: 20px;'>Your Verification Code</h2>
                        <div style='font-size: 42px; font-weight: bold; color: #ff4655; letter-spacing: 8px; background: rgba(26, 39, 53, 0.8); padding: 15px; border-radius: 8px; border: 2px solid rgba(255, 70, 85, 0.3);'>
                            $verification_code
                        </div>
                        <p style='color: #ece8e1; opacity: 0.8; margin-top: 15px; font-size: 14px;'>
                            This code will expire in 5 minutes.
                        </p>
                    </div>
                    
                    <div style='text-align: center; margin-top: 30px; padding-top: 20px; border-top: 1px solid rgba(255, 70, 85, 0.2);'>
                        <p style='color: #ece8e1; opacity: 0.7; font-size: 12px;'>
                            If you didn't request this code, please ignore this email.
                        </p>
                    </div>
                </div>
            ";

            if ($email_client->send()) {
                $_SESSION['email'] = $user_email;
                $show_alert = true;
                $alert_style = 'success';
                $alert_heading = 'ACCOUNT CREATED SUCCESSFULLY!';
                $alert_message = 'Please check your email for the verification code.';
                $redirect_url = 'verify-otp.php';
            } else {
                throw new Exception('Failed to send email');
            }
        } catch (Exception $e) {
            $show_alert = true;
            $alert_style = 'error';
            $alert_heading = 'EMAIL SENDING FAILED';
            $alert_message = 'We encountered an issue sending the verification email. Please try again.';
        }
    } else {
        $show_alert = true;
        $alert_style = 'error';
        $alert_heading = 'REGISTRATION ERROR';
        $alert_message = 'There was a problem creating your account. Please try again.';
    }
}

FINISH:
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Register - Valorant API</title>
  <link rel="icon" type="image/png" href="https://valorant-api.com/assets/img/logo_transparent.png?v=1">
  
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
  </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4 relative overflow-hidden">
  <div class="fixed inset-0 bg-[url('https://valorant-api.com/assets/img/logo_transparent.png?v=1')] bg-center bg-contain bg-no-repeat opacity-5"></div>
  <div class="fixed inset-0 bg-gradient-to-br from-valorant-dark/60 via-transparent to-valorant-light/40"></div>
  
  <div class="fixed top-1/4 left-1/4 w-4 h-4 bg-valorant rounded-full opacity-20 floating"></div>
  <div class="fixed top-3/4 right-1/4 w-6 h-6 bg-valorant rounded-full opacity-30 floating" style="animation-delay: -1.5s;"></div>
  <div class="fixed bottom-1/3 left-1/3 w-3 h-3 bg-valorant rounded-full opacity-25 floating" style="animation-delay: -2.5s;"></div>

  <div class="relative z-10 glass-effect rounded-3xl p-8 w-full max-w-md animate-slide-in">
    
    <div class="text-center mb-8 relative">
      <a href="index.php" 
         class="absolute -top-2 -right-2 w-10 h-10 rounded-full close-btn flex items-center justify-center text-valorant hover:text-white transition-all duration-300 group"
         title="Close">
        <i class="fas fa-times text-lg group-hover:rotate-90 transition-transform duration-300"></i>
      </a>
      
      <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
        <i class="fas fa-user-plus text-valorant text-3xl icon-glow"></i>
      </div>
      <h1 class="text-3xl font-bold text-valorant mb-3 valorant-font tracking-wide">CREATE ACCOUNT</h1>
      <p class="text-valorant-accent/80 text-sm">Join the Valorant API community</p>
    </div>

    <form method="POST" class="space-y-6" onsubmit="return validateRegistration()">
      <?= CSRF::inputField(); ?>

      <div class="space-y-2">
        <label class="block text-valorant-accent text-sm font-bold tracking-wide">Email Address</label>
        <input type="email" name="email" id="email" required
          class="w-full py-4 px-4 input-field rounded-xl text-valorant-accent focus:outline-none focus:ring-2 focus:ring-valorant/50"
          placeholder="Enter your email">
      </div>

      <div class="space-y-2 relative">
        <label class="block text-valorant-accent text-sm font-bold tracking-wide">Password</label>
        <div class="relative">
          <input type="password" name="password" id="password" required
            class="w-full py-4 px-4 pr-12 input-field rounded-xl text-valorant-accent focus:outline-none focus:ring-2 focus:ring-valorant/50"
            placeholder="Create a password"
            onkeyup="checkPasswordStrength(this.value)">
          <button type="button" class="password-toggle" onclick="togglePasswordVisibility('password')">
            <i class="fas fa-eye-slash text-valorant"></i>
          </button>
        </div>
        <p id="strengthText" class="text-sm mt-1"></p>
      </div>

      <div class="space-y-2 relative">
        <label class="block text-valorant-accent text-sm font-bold tracking-wide">Confirm Password</label>
        <div class="relative">
          <input type="password" name="confirm_password" id="confirm_password" required
            class="w-full py-4 px-4 pr-12 input-field rounded-xl text-valorant-accent focus:outline-none focus:ring-2 focus:ring-valorant/50"
            placeholder="Confirm your password"
            onkeyup="checkPasswordMatch()">
          <button type="button" class="password-toggle" onclick="togglePasswordVisibility('confirm_password')">
            <i class="fas fa-eye-slash text-valorant"></i>
          </button>
        </div>
        <p id="matchText" class="text-sm mt-1"></p>
      </div>

      <button type="submit"
        class="w-full btn-primary text-white font-bold py-4 px-6 rounded-xl flex items-center justify-center gap-3 group">
        <i class="fas fa-user-plus group-hover:scale-110 transition-transform duration-200"></i>
        <span class="group-hover:scale-105 transition-transform duration-200">CREATE ACCOUNT</span>
      </button>
    </form>

    <div class="mt-8 pt-6 border-t border-valorant/20 text-center">
      <p class="text-valorant-accent/70 text-sm">
        Already have an account?
        <a href="login.php" class="text-valorant font-semibold hover:underline transition-colors duration-200">
          Login here
        </a>
      </p>
    </div>
  </div>

  <script>
    function togglePasswordVisibility(fieldId) {
      const field = document.getElementById(fieldId);
      const icon = field.nextElementSibling.querySelector('i');
      
      if (field.type === 'password') {
        field.type = 'text';
        icon.className = 'fas fa-eye text-valorant';
      } else {
        field.type = 'password';
        icon.className = 'fas fa-eye-slash text-valorant';
      }
    }

    function checkPasswordStrength(passwordValue) {
      const strengthDisplay = document.getElementById('strengthText');
      let score = 0;

      if (passwordValue.length >= 6) score++;
      if (passwordValue.match(/[A-Z]/)) score++;
      if (passwordValue.match(/[0-9]/)) score++;
      if (passwordValue.match(/[^a-zA-Z0-9]/)) score++;

      let message = '';
      let textColor = '';

      switch (score) {
        case 0:
        case 1:
          message = 'Weak password ';
          textColor = 'text-red-400';
          break;
        case 2:
          message = 'Medium password ';
          textColor = 'text-yellow-400';
          break;
        case 3:
        case 4:
          message = 'Strong password ';
          textColor = 'text-green-400';
          break;
      }

      strengthDisplay.textContent = message;
      strengthDisplay.className = 'text-sm mt-1 font-medium ' + textColor;
    }

    function checkPasswordMatch() {
      const firstPassword = document.getElementById('password').value;
      const secondPassword = document.getElementById('confirm_password').value;
      const matchDisplay = document.getElementById('matchText');

      if (secondPassword === '') {
        matchDisplay.textContent = '';
        return;
      }

      if (firstPassword === secondPassword) {
        matchDisplay.textContent = 'Passwords match ✅';
        matchDisplay.className = 'text-sm mt-1 font-medium text-green-400';
      } else {
        matchDisplay.textContent = 'Passwords do not match ❌';
        matchDisplay.className = 'text-sm mt-1 font-medium text-red-400';  
      }
    }

    function validateRegistration() {
      const firstPassword = document.getElementById('password').value;
      const secondPassword = document.getElementById('confirm_password').value;
      if (firstPassword !== secondPassword) {
        Swal.fire({
          title: 'PASSWORD MISMATCH',
          text: 'Please make sure your passwords match.',
          icon: 'error',
          background: '#1a2735',
          color: '#ece8e1',
          confirmButtonColor: '#ff4655',
          confirmButtonText: 'TRY AGAIN',
          customClass: {
            popup: 'glass-effect',
            title: 'valorant-font',
            confirmButton: 'btn-primary'
          }
        });
        return false;
      }
      return true;
    }

    document.addEventListener('DOMContentLoaded', function() {
      <?php if ($show_alert): ?>
        Swal.fire({
          title: '<?php echo $alert_heading; ?>',
          text: '<?php echo $alert_message; ?>',
          icon: '<?php echo $alert_style; ?>',
          background: '#1a2735',
          color: '#ece8e1',
          confirmButtonColor: '#ff4655',
          confirmButtonText: '<?php echo $alert_style === 'success' ? 'CONTINUE' : 'UNDERSTOOD'; ?>',
          customClass: {
            popup: 'glass-effect',
            title: 'valorant-font',
            confirmButton: 'btn-primary'
          },
          allowOutsideClick: false,
          allowEscapeKey: false
        }).then((result) => {
          <?php if ($redirect_url): ?>
            if (result.isConfirmed) {
              window.location.href = '<?php echo $redirect_url; ?>';
            }
          <?php endif; ?>
        });
      <?php endif; ?>
    });
  </script>
</body>
</html>