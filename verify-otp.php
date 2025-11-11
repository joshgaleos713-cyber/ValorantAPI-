<?php
session_start();
require_once 'csrf.php';
include 'config.php';

if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$user_email = $_SESSION['email'];
$error_msg = '';
$success_msg = '';
$is_verified = false;

$otp_sent_key = 'last_otp_time_' . $user_email;
$can_resend_otp = true;

if (isset($_SESSION[$otp_sent_key])) {
    $time_passed = time() - $_SESSION[$otp_sent_key];
    $can_resend_otp = $time_passed > 60;
}

$attempts_key = 'otp_attempts_' . $user_email;
if (!isset($_SESSION[$attempts_key])) {
    $_SESSION[$attempts_key] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    CSRF::validatePost();

    if ($_SESSION[$attempts_key] >= 5) {
        $error_msg = "Too many failed attempts. Please wait 2 minutes before trying again.";
        if (!isset($_SESSION['otp_blocked_until'])) {
            $_SESSION['otp_blocked_until'] = time();
        }
        if (time() - $_SESSION['otp_blocked_until'] < 120) {
            goto PROCESS_END;
        } else {
            $_SESSION[$attempts_key] = 0;
            unset($_SESSION['otp_blocked_until']);
        }
    }

    if (isset($_POST['otp'])) {
        $entered_otp = $_POST['otp'];

        if (!preg_match('/^\d{6}$/', $entered_otp)) {
            $error_msg = "Please enter exactly 6 digits for the OTP.";
        } else {
            $check_stmt = $conn->prepare("SELECT otp_code, otp_expiry, is_verified FROM users WHERE email = ?");
            $check_stmt->bind_param("s", $user_email);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            $user_record = $check_result->fetch_assoc();

            if ($user_record) {
                if ($user_record['is_verified'] == 1) {
                    $success_msg = "Your email is already verified. You can proceed to login.";
                } elseif ($user_record['otp_code'] == $entered_otp) {
                    if (strtotime($user_record['otp_expiry']) > time()) {
                        $update_stmt = $conn->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expiry = NULL WHERE email = ?");
                        $update_stmt->bind_param("s", $user_email);
                        $update_stmt->execute();

                        unset($_SESSION[$attempts_key]);
                        $is_verified = true;
                    } else {
                        $error_msg = "This OTP has expired. Please request a new one.";
                    }
                } else {
                    $_SESSION[$attempts_key]++;
                    $error_msg = "The OTP you entered is incorrect. Please try again.";
                }
            } else {
                $error_msg = "We couldn't find your account. Please register again.";
            }
        }
    }

    if (isset($_POST['resend_otp'])) {
        if (!$can_resend_otp) {
            $wait_time = 60 - $time_passed;
            $error_msg = "Please wait {$wait_time} seconds before requesting another OTP.";
        } else {
            $new_otp_code = rand(100000, 999999);
            $new_expiry = date("Y-m-d H:i:s", strtotime("+5 minutes"));
            $resend_stmt = $conn->prepare("UPDATE users SET otp_code = ?, otp_expiry = ? WHERE email = ?");
            $resend_stmt->bind_param("sss", $new_otp_code, $new_expiry, $user_email);

            if ($resend_stmt->execute()) {
                $success_msg = "New verification code sent! Code: " . $new_otp_code . " (For testing — would be emailed)";
                $_SESSION[$otp_sent_key] = time();
            } else {
                $error_msg = "Failed to generate new OTP. Please try again later.";
            }
        }
    }
}

PROCESS_END:
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify OTP - Valorant API</title>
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
    
    .otp-input {
      letter-spacing: 0.5em;
      background: linear-gradient(135deg, #1a2735 0%, #2a3a4d 100%);
      border: 2px solid #2a3a4d;
      transition: all 0.3s ease;
      font-weight: 700;
    }
    
    .otp-input:focus {
      transform: scale(1.02);
      box-shadow: 0 0 30px rgba(255, 70, 85, 0.4);
      border-color: #ff4655;
      background: linear-gradient(135deg, #2a3a4d 0%, #3a4a5d 100%);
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
    
    .btn-primary:active {
      transform: translateY(0);
    }
    
    .btn-secondary {
      background: rgba(255, 70, 85, 0.1);
      border: 2px solid rgba(255, 70, 85, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-secondary:hover:not(:disabled) {
      background: rgba(255, 70, 85, 0.2);
      transform: translateY(-1px);
      box-shadow: 0 5px 15px rgba(255, 70, 85, 0.2);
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
    
    .swal2-timer-progress-bar {
      background: rgba(255, 70, 85, 0.7) !important;
    }
  </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4">
  <div class="fixed inset-0 bg-[url('https://valorant-api.com/assets/img/logo_transparent.png?v=1')] bg-center bg-contain bg-no-repeat opacity-5"></div>
  <div class="fixed inset-0 bg-gradient-to-br from-valorant-dark/60 via-transparent to-valorant-light/40"></div>
  
  <div class="fixed top-1/4 left-1/4 w-4 h-4 bg-valorant rounded-full opacity-20 floating"></div>
  <div class="fixed top-3/4 right-1/4 w-6 h-6 bg-valorant rounded-full opacity-30 floating" style="animation-delay: -1.5s;"></div>
  <div class="fixed bottom-1/3 left-1/3 w-3 h-3 bg-valorant rounded-full opacity-25 floating" style="animation-delay: -2.5s;"></div>

  <div class="relative z-10 glass-effect rounded-3xl p-8 w-full max-w-md animate-slide-in">
    
    <div class="text-center mb-8">
      <div class="w-20 h-20 mx-auto mb-4 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
        <i class="fas fa-shield-alt text-valorant text-3xl icon-glow"></i>
      </div>
      <h1 class="text-3xl font-bold text-valorant mb-3 valorant-font tracking-wide">EMAIL VERIFICATION</h1>
      <div class="space-y-2">
        <p class="text-valorant-accent/80 text-sm">Enter the 6-digit verification code sent to</p>
        <div class="inline-flex items-center gap-2 bg-valorant-dark/60 rounded-full px-4 py-2 border border-valorant/20">
          <i class="fas fa-envelope text-valorant text-sm"></i>
          <span class="text-valorant-accent text-sm font-semibold"><?php echo htmlspecialchars($user_email); ?></span>
        </div>
      </div>
    </div>

    <?php if ($error_msg): ?>
      <div class="bg-red-500/20 border border-red-500/50 rounded-xl p-4 mb-6 animate-slide-in">
        <div class="flex items-center gap-3">
          <div class="flex-shrink-0 w-5 h-5 rounded-full bg-red-500/20 flex items-center justify-center">
            <i class="fas fa-exclamation text-red-400 text-xs"></i>
          </div>
          <p class="text-red-400 text-sm font-semibold"><?php echo $error_msg; ?></p>
        </div>
      </div>
    <?php endif; ?>

    <?php if ($success_msg && !$is_verified): ?>
      <div class="bg-green-500/20 border border-green-500/50 rounded-xl p-4 mb-6 animate-slide-in">
        <div class="flex items-center gap-3">
          <div class="flex-shrink-0 w-5 h-5 rounded-full bg-green-500/20 flex items-center justify-center">
            <i class="fas fa-check text-green-400 text-xs"></i>
          </div>
          <p class="text-green-400 text-sm font-semibold"><?php echo $success_msg; ?></p>
        </div>
      </div>
    <?php endif; ?>

    <?php if (!$is_verified): ?>
    <form method="POST" class="space-y-6">
      <?php echo CSRF::inputField(); ?>
      
      <div class="space-y-4">
        <label class="block text-valorant-accent text-sm font-bold text-center tracking-wider uppercase">
          Verification Code
        </label>
        <input 
          type="text" 
          name="otp" 
          maxlength="6" 
          required
          placeholder="000000"
          class="w-full py-5 px-4 otp-input rounded-xl text-valorant-accent text-center text-2xl font-bold focus:outline-none focus:ring-2 focus:ring-valorant/50"
          oninput="this.value = this.value.replace(/[^0-9]/g, '')"
          autocomplete="one-time-code"
        >
        <p class="text-valorant-accent/60 text-xs text-center">
          Enter the 6-digit code sent to your email address
        </p>
      </div>

      <button 
        type="submit" 
        class="w-full btn-primary text-white font-bold py-4 px-6 rounded-xl flex items-center justify-center gap-3 group"
      >
        <i class="fas fa-shield-check group-hover:scale-110 transition-transform duration-200"></i>
        <span class="group-hover:scale-105 transition-transform duration-200">VERIFY ACCOUNT</span>
      </button>
    </form>

    <div class="mt-8 pt-6 border-t border-valorant/20">
      <form method="POST" class="text-center space-y-4">
        <?php echo CSRF::inputField(); ?>
        <p class="text-valorant-accent/70 text-sm">Didn't receive the code?</p>
        <button 
          type="submit" 
          name="resend_otp" 
          id="resendBtn"
          class="w-full btn-secondary text-valorant font-semibold py-3 px-4 rounded-xl flex items-center justify-center gap-2 transition-all duration-300 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
          <?php echo !$can_resend_otp ? 'disabled' : ''; ?>
        >
          <i class="fas fa-redo-alt <?php echo $can_resend_otp ? 'group-hover:rotate-180 transition-transform duration-300' : ''; ?>"></i>
          <span id="resendText">Resend OTP</span>
          <span id="countdown" class="<?php echo $can_resend_otp ? 'hidden' : ''; ?> font-mono">
            (<?php echo isset($time_passed) ? 60 - $time_passed : 0 ?>s)
          </span>
        </button>
      </form>
    </div>

    <div class="mt-6 text-center">
      <a 
        href="logout.php" 
        class="inline-flex items-center gap-2 text-valorant-accent/60 hover:text-valorant-accent text-sm transition-colors duration-200 group"
      >
        <i class="fas fa-sign-out-alt group-hover:translate-x-1 transition-transform duration-200"></i>
        <span>Use different account</span>
      </a>
    </div>
    <?php endif; ?>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
      const resendButton = document.getElementById('resendBtn');
      const countdownElement = document.getElementById('countdown');
      let remainingTime = <?php echo $can_resend_otp ? 0 : (60 - $time_passed); ?>;
      
      const otpField = document.querySelector('input[name="otp"]');
      if (otpField) {
        otpField.focus();
      }
      
      if (remainingTime > 0) {
        startCooldownTimer();
      }
      
      function startCooldownTimer() {
        if (resendButton) {
          resendButton.disabled = true;
          const countdownInterval = setInterval(() => {
            if (remainingTime <= 0) {
              clearInterval(countdownInterval);
              resendButton.disabled = false;
              countdownElement.classList.add('hidden');
              resendButton.querySelector('.fa-redo-alt').classList.add('group-hover:rotate-180');
            } else {
              countdownElement.textContent = ` (${remainingTime}s)`;
              remainingTime--;
            }
          }, 1000);
        }
      }
      
      if (otpField) {
        otpField.addEventListener('input', function() {
          if (this.value.length === 6) {
            this.form.submit();
          }
        });
        
        otpField.addEventListener('input', function() {
          if (this.value.length > 0) {
            this.classList.add('animate-pulse');
            setTimeout(() => {
              this.classList.remove('animate-pulse');
            }, 200);
          }
        });
      }
      
      const urlParams = new URLSearchParams(window.location.search);
      if (urlParams.has('registered')) {
        Swal.fire({
          title: 'ACCOUNT CREATED!',
          text: 'Your account has been successfully registered. Please verify your email to continue.',
          icon: 'success',
          background: '#1a2735',
          color: '#ece8e1',
          confirmButtonColor: '#ff4655',
          confirmButtonText: 'VERIFY NOW',
          customClass: {
            popup: 'glass-effect',
            title: 'valorant-font',
            confirmButton: 'btn-primary'
          }
        });
      }
      
      <?php if ($is_verified): ?>
        Swal.fire({
          title: 'VERIFICATION SUCCESSFUL!',
          text: 'Your email has been verified successfully! Welcome to the Valorant API.',
          icon: 'success',
          background: '#1a2735',
          color: '#ece8e1',
          confirmButtonColor: '#ff4655',
          confirmButtonText: 'CONTINUE TO DASHBOARD',
          customClass: {
            popup: 'glass-effect',
            title: 'valorant-font',
            confirmButton: 'btn-primary'
          },
          allowOutsideClick: false,
          allowEscapeKey: false
        }).then((result) => {
          if (result.isConfirmed) {
            window.location.href = 'index.php';
          }
        });
      <?php endif; ?>
      
      <?php if (isset($_POST['resend_otp']) && $success_msg && !$is_verified): ?>
        Swal.fire({
          title: 'OTP RESENT!',
          text: 'A new verification code has been sent to your email.',
          icon: 'info',
          background: '#1a2735',
          color: '#ece8e1',
          confirmButtonColor: '#ff4655',
          confirmButtonText: 'GOT IT',
          customClass: {
            popup: 'glass-effect',
            title: 'valorant-font',
            confirmButton: 'btn-primary'
          },
          timer: 3000,
          timerProgressBar: true
        });
      <?php endif; ?>
    });
  </script>
</body>
</html> 