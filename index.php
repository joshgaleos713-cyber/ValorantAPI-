<?php
session_start();
require_once 'config.php';

$is_logged_in = false;
$verified = false;

if (isset($_SESSION['user_id'])) {
    $is_logged_in = true;
    $user_id = $_SESSION['user_id'];
    
    $check_verification = $conn->prepare("SELECT is_verified FROM users WHERE id = ?");
    $check_verification->bind_param("i", $user_id);
    $check_verification->execute();
    $result = $check_verification->get_result();
    
    if ($result->num_rows > 0) {
        $user_data = $result->fetch_assoc();
        $verified = $user_data['is_verified'] == 1;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Valorant API - Home</title>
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
            'slide-in': 'slideIn 0.5s ease-out',
            'fade-in': 'fadeIn 0.6s ease-in',
            'slide-up': 'slideUp 0.7s ease-out',
            'bounce': 'bounce 2s infinite',
            'pulse-slow': 'pulse 3s infinite',
            'shimmer': 'shimmer 2s infinite linear',
            'typing': 'typing 3.5s steps(40, end), blink-caret .75s step-end infinite'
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
            },
            fadeIn: {
              'from': { opacity: '0' },
              'to': { opacity: '1' }
            },
            slideUp: {
              'from': {
                transform: 'translateY(30px)',
                opacity: '0'
              },
              'to': {
                transform: 'translateY(0)',
                opacity: '1'
              }
            },
            bounce: {
              '0%, 20%, 50%, 80%, 100%': { transform: 'translateY(0)' },
              '40%': { transform: 'translateY(-8px)' },
              '60%': { transform: 'translateY(-4px)' }
            },
            shimmer: {
              '0%': { backgroundPosition: '-200px 0' },
              '100%': { backgroundPosition: 'calc(200px + 100%) 0' }
            },
            typing: {
              'from': { width: '0' },
              'to': { width: '100%' }
            },
            'blink-caret': {
              'from, to': { 'border-color': 'transparent' },
              '50%': { 'border-color': '#ff4655' }
            }
          }
        }
      }
    }
  </script>

  <style>
    @import url('https://fonts.googleapis.com/css2?family=Montserrat:wght@300;400;500;600;700&display=swap');
    
    body {
      font-family: 'Montserrat', sans-serif;
      background: linear-gradient(135deg, #0f1923 0%, #1a2735 50%, #2a3a4d 100%);
      min-height: 100vh;
      overflow-x: hidden;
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
    
    .hero-bg {
      background: linear-gradient(135deg, #0f1923 0%, #1a2735 50%, #2a3a4d 100%);
      position: relative;
    }
    
    .hero-bg::before {
      content: '';
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      bottom: 0;
      background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ff4655' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
      opacity: 0.3;
    }
    
    .feature-box {
      background: linear-gradient(135deg, #1a2735 0%, #2a3a4d 100%);
      border: 2px solid rgba(255, 70, 85, 0.15);
      transition: all 0.3s ease;
      border-radius: 16px;
      position: relative;
      overflow: hidden;
    }
    
    .feature-box::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 70, 85, 0.1), transparent);
      transition: left 0.7s;
    }
    
    .feature-box:hover::before {
      left: 100%;
    }
    
    .feature-box:hover {
      transform: translateY(-5px);
      border-color: rgba(255, 70, 85, 0.4);
      box-shadow: 0 20px 40px rgba(255, 70, 85, 0.2);
    }
    
    .nav-bar {
      background: rgba(15, 25, 35, 0.95);
      backdrop-filter: blur(20px);
      border-bottom: 1px solid rgba(255, 70, 85, 0.2);
      transition: all 0.3s ease;
    }
    
    .nav-bar.scrolled {
      background: rgba(15, 25, 35, 0.98);
      box-shadow: 0 5px 20px rgba(0, 0, 0, 0.3);
    }
    
    .stat-box {
      background: rgba(26, 39, 53, 0.7);
      border: 1px solid rgba(255, 70, 85, 0.1);
      border-radius: 12px;
      backdrop-filter: blur(10px);
      transition: all 0.3s ease;
    }
    
    .stat-box:hover {
      transform: translateY(-3px);
      box-shadow: 0 10px 20px rgba(255, 70, 85, 0.1);
    }
    
    .btn-primary {
      background: linear-gradient(135deg, #ff4655 0%, #ff5a67 100%);
      transition: all 0.3s ease;
      position: relative;
      overflow: hidden;
    }
    
    .btn-primary::before {
      content: '';
      position: absolute;
      top: 0;
      left: -100%;
      width: 100%;
      height: 100%;
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
      transition: left 0.5s;
    }
    
    .btn-primary:hover::before {
      left: 100%;
    }
    
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 15px 30px rgba(255, 70, 85, 0.4);
    }
    
    .btn-secondary {
      background: rgba(255, 70, 85, 0.1);
      border: 2px solid rgba(255, 70, 85, 0.3);
      transition: all 0.3s ease;
    }
    
    .btn-secondary:hover {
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
    
    .close-btn {
      background: rgba(255, 70, 85, 0.1);
      border: 2px solid rgba(255, 70, 85, 0.3);
      transition: all 0.3s ease;
    }
    
    .close-btn:hover {
      background: rgba(255, 70, 85, 0.2);
      transform: scale(1.1);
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
    
    .typing-animation {
      overflow: hidden;
      border-right: .15em solid #ff4655;
      white-space: nowrap;
      margin: 0 auto;
      animation: typing 3.5s steps(40, end), blink-caret .75s step-end infinite;
    }
    
    .particles-container {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      overflow: hidden;
      z-index: 0;
    }
    
    .particle {
      position: absolute;
      background: rgba(255, 70, 85, 0.3);
      border-radius: 50%;
      animation: float 6s infinite ease-in-out;
    }
    
    .scroll-progress {
      position: fixed;
      top: 0;
      left: 0;
      width: 0%;
      height: 3px;
      background: linear-gradient(90deg, #ff4655, #ff5a67);
      z-index: 100;
      transition: width 0.1s ease;
    }
    
    .loader {
      border: 3px solid rgba(255, 70, 85, 0.3);
      border-radius: 50%;
      border-top: 3px solid #ff4655;
      width: 30px;
      height: 30px;
      animation: spin 1s linear infinite;
    }
    
    @keyframes spin {
      0% { transform: rotate(0deg); }
      100% { transform: rotate(360deg); }
    }
    
    .interactive-card {
      transform-style: preserve-3d;
      transition: transform 0.5s ease;
    }
    
    .interactive-card:hover {
      transform: rotateY(5deg) rotateX(5deg);
    }
    
    .fade-in-element {
      opacity: 0;
      transform: translateY(20px);
      transition: opacity 0.6s ease, transform 0.6s ease;
    }
    
    .fade-in-element.visible {
      opacity: 1;
      transform: translateY(0);
    }
  </style>
</head>

<body class="text-valorant-accent overflow-x-hidden">

<div class="scroll-progress"></div>

<header class="nav-bar flex justify-between items-center px-4 md:px-8 py-4 fixed w-full z-50">
  <div class="flex items-center">
    <img src="https://valorant-api.com/assets/img/logo_transparent.png?v=1" 
         alt="VALORANT API" 
         class="w-8 h-8 mr-3 transition-transform hover:scale-110">
    <h1 class="text-xl md:text-2xl font-bold text-valorant valorant-font tracking-wide">
      VALORANT API
    </h1>
  </div>

  <nav class="hidden md:block">
    <ul class="flex items-center space-x-2">
      <li>
        <a href="index.php" class="px-4 py-2 hover:text-valorant transition rounded-lg flex items-center gap-2 relative overflow-hidden group">
          <i class="fas fa-home"></i>
          <span class="relative z-10">Home</span>
          <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-valorant transition-all duration-300 group-hover:w-full"></span>
        </a>
      </li>

      <?php if ($is_logged_in && $verified): ?>
      <li>
        <a href="agents.php" class="px-4 py-2 hover:text-valorant transition rounded-lg flex items-center gap-2 relative overflow-hidden group">
          <i class="fas fa-user"></i>
          <span class="relative z-10">Agents</span>
          <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-valorant transition-all duration-300 group-hover:w-full"></span>
        </a>
      </li>
      <li>
        <a href="weapons.php" class="px-4 py-2 hover:text-valorant transition rounded-lg flex items-center gap-2 relative overflow-hidden group">
          <i class="fas fa-gun"></i>
          <span class="relative z-10">Weapons</span>
          <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-valorant transition-all duration-300 group-hover:w-full"></span>
        </a>
      </li>
      <li>
        <a href="maps.php" class="px-4 py-2 hover:text-valorant transition rounded-lg flex items-center gap-2 relative overflow-hidden group">
          <i class="fas fa-map"></i>
          <span class="relative z-10">Maps</span>
          <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-valorant transition-all duration-300 group-hover:w-full"></span>
        </a>
      </li>
      <?php endif; ?>

      <li>
        <a href="#about" class="px-4 py-2 hover:text-valorant transition rounded-lg flex items-center gap-2 relative overflow-hidden group">
          <i class="fas fa-info-circle"></i>
          <span class="relative z-10">About</span>
          <span class="absolute bottom-0 left-0 w-0 h-0.5 bg-valorant transition-all duration-300 group-hover:w-full"></span>
        </a>
      </li>

      <?php if (!$is_logged_in): ?>
      <li>
        <a href="login.php" class="ml-4 btn-primary px-6 py-2 rounded-lg font-semibold flex items-center gap-2">
          <i class="fas fa-sign-in-alt"></i> Login
        </a>
      </li>
      <li>
        <a href="register.php" class="ml-2 btn-secondary px-6 py-2 rounded-lg font-semibold flex items-center gap-2">
          <i class="fas fa-user-plus"></i> Register
        </a>
      </li>
      <?php else: ?>
        <?php if (!$verified): ?>
        <li>
          <a href="verify-otp.php" class="ml-4 bg-yellow-500 text-black px-6 py-2 rounded-lg font-semibold hover:bg-yellow-400 transition flex items-center gap-2">
            <i class="fas fa-shield-alt"></i> Verify
          </a>
        </li>
        <?php endif; ?>
        <li>
          <a href="#" id="logoutBtn" class="ml-4 bg-gray-700 px-6 py-2 rounded-lg font-semibold hover:bg-gray-600 transition flex items-center gap-2">
            <i class="fas fa-sign-out-alt"></i> Logout
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>

  <button id="menuToggle" class="md:hidden text-xl w-10 h-10 rounded-lg btn-secondary flex items-center justify-center">
    <i class="fas fa-bars"></i>
  </button>
</header>

<div id="mobileNav" class="md:hidden fixed top-0 left-0 w-full h-full bg-valorant-dark z-40 transform -translate-y-full transition duration-300 glass-effect">
  <div class="flex justify-between items-center p-6 border-b border-valorant/30">
    <h2 class="text-xl font-bold text-valorant valorant-font">MENU</h2>
    <button id="closeMenu" class="w-10 h-10 rounded-full close-btn flex items-center justify-center text-valorant">
      <i class="fas fa-times text-lg"></i>
    </button>
  </div>
  
  <nav class="p-6">
    <ul class="space-y-4">
      <li>
        <a href="index.php" class="block py-4 px-4 hover:text-valorant border-b border-valorant/10 rounded-lg flex items-center gap-3 transition-all duration-300 hover:bg-valorant/10">
          <i class="fas fa-home w-5"></i> Home
        </a>
      </li>

      <?php if ($is_logged_in && $verified): ?>
      <li>
        <a href="agents.php" class="block py-4 px-4 hover:text-valorant border-b border-valorant/10 rounded-lg flex items-center gap-3 transition-all duration-300 hover:bg-valorant/10">
          <i class="fas fa-user w-5"></i> Agents
        </a>
      </li>
      <li>
        <a href="weapons.php" class="block py-4 px-4 hover:text-valorant border-b border-valorant/10 rounded-lg flex items-center gap-3 transition-all duration-300 hover:bg-valorant/10">
          <i class="fas fa-gun w-5"></i> Weapons
        </a>
      </li>
      <li>
        <a href="maps.php" class="block py-4 px-4 hover:text-valorant border-b border-valorant/10 rounded-lg flex items-center gap-3 transition-all duration-300 hover:bg-valorant/10">
          <i class="fas fa-map w-5"></i> Maps
        </a>
      </li>
      <?php endif; ?>

      <li>
        <a href="#about" class="block py-4 px-4 hover:text-valorant border-b border-valorant/10 rounded-lg flex items-center gap-3 transition-all duration-300 hover:bg-valorant/10">
          <i class="fas fa-info-circle w-5"></i> About
        </a>
      </li>

      <?php if (!$is_logged_in): ?>
      <li>
        <a href="login.php" class="block py-4 btn-primary rounded-lg text-center font-semibold mt-4">
          <i class="fas fa-sign-in-alt mr-2"></i> Login
        </a>
      </li>
      <li>
        <a href="register.php" class="block py-4 btn-secondary rounded-lg text-center font-semibold mt-3">
          <i class="fas fa-user-plus mr-2"></i> Register
        </a>
      </li>
      <?php else: ?>
        <?php if (!$verified): ?>
        <li>
          <a href="verify-otp.php" class="block py-4 bg-yellow-500 text-black rounded-lg text-center font-semibold mt-4">
            <i class="fas fa-shield-alt mr-2"></i> Verify Account
          </a>
        </li>
        <?php endif; ?>
        <li>
          <a href="#" id="mobileLogout" class="block py-4 bg-gray-700 rounded-lg text-center font-semibold mt-4">
            <i class="fas fa-sign-out-alt mr-2"></i> Logout
          </a>
        </li>
      <?php endif; ?>
    </ul>
  </nav>
</div>

<section class="hero-bg min-h-screen flex items-center justify-center px-4 relative overflow-hidden">
  <div class="fixed inset-0 bg-[url('https://valorant-api.com/assets/img/logo_transparent.png?v=1')] bg-center bg-contain bg-no-repeat opacity-5"></div>
  <div class="fixed inset-0 bg-gradient-to-br from-valorant-dark/60 via-transparent to-valorant-light/40"></div>
  
  <div class="particles-container" id="particles"></div>
  
  <div class="fixed top-1/4 left-1/4 w-4 h-4 bg-valorant rounded-full opacity-20 floating"></div>
  <div class="fixed top-3/4 right-1/4 w-6 h-6 bg-valorant rounded-full opacity-30 floating" style="animation-delay: -1.5s;"></div>
  <div class="fixed bottom-1/3 left-1/3 w-3 h-3 bg-valorant rounded-full opacity-25 floating" style="animation-delay: -2.5s;"></div>

  <div class="relative z-10 text-center max-w-3xl animate-fade-in">
    <div class="w-24 h-24 mx-auto mb-6 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
      <img src="https://valorant-api.com/assets/img/logo_transparent.png?v=1" alt="Valorant Logo" class="w-12 h-12">
    </div>
    
    <h1 class="text-4xl md:text-6xl font-bold mb-6 text-valorant valorant-font tracking-wide">
      VALORANT <span class="text-valorant-accent typing-animation">API</span>
    </h1>
    
    <p class="text-valorant-accent/80 text-lg md:text-xl mb-8 leading-relaxed">
      Access official Valorant game data - explore agents, weapons, maps and more through our easy-to-use API.
    </p>

    <div class="flex flex-col sm:flex-row justify-center gap-4">
      <?php if ($is_logged_in && $verified): ?>
        <a href="agents.php" class="btn-primary px-8 py-4 rounded-xl font-semibold hover:bg-red-600 transition inline-flex items-center justify-center gap-3 interactive-card">
          <i class="fas fa-play"></i> Browse Agents
        </a>
        <a href="#features" class="btn-secondary px-8 py-4 rounded-xl font-semibold transition inline-flex items-center justify-center gap-3 interactive-card">
          <i class="fas fa-arrow-down"></i> Learn More
        </a>
      <?php elseif ($is_logged_in && !$verified): ?>
        <a href="verify-otp.php" class="bg-yellow-500 text-black px-8 py-4 rounded-xl font-semibold hover:bg-yellow-400 transition inline-flex items-center justify-center gap-3 interactive-card">
          <i class="fas fa-shield-alt"></i> Verify Your Account
        </a>
      <?php else: ?>
        <a href="register.php" class="btn-primary px-8 py-4 rounded-xl font-semibold transition inline-flex items-center justify-center gap-3 interactive-card">
          <i class="fas fa-user-plus"></i> Get Started
        </a>
        <a href="#features" class="btn-secondary px-8 py-4 rounded-xl font-semibold transition inline-flex items-center justify-center gap-3 interactive-card">
          <i class="fas fa-info-circle"></i> Learn More
        </a>
      <?php endif; ?>
    </div>
  </div>
  
  <div class="absolute bottom-8 left-1/2 transform -translate-x-1/2 animate-bounce">
    <a href="#features" class="text-valorant text-2xl">
      <i class="fas fa-chevron-down"></i>
    </a>
  </div>
</section>

<section class="py-16 bg-valorant-dark/70">
  <div class="container mx-auto px-4">
    <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
      <div class="stat-box p-6 text-center fade-in-element">
        <div class="text-3xl md:text-4xl font-bold text-valorant mb-2" data-count="20">0</div>
        <div class="text-valorant-accent/70 text-sm">Agents</div>
      </div>
      <div class="stat-box p-6 text-center fade-in-element">
        <div class="text-3xl md:text-4xl font-bold text-valorant mb-2" data-count="30">0</div>
        <div class="text-valorant-accent/70 text-sm">Weapons</div>
      </div>
      <div class="stat-box p-6 text-center fade-in-element">
        <div class="text-3xl md:text-4xl font-bold text-valorant mb-2" data-count="10">0</div>
        <div class="text-valorant-accent/70 text-sm">Maps</div>
      </div>
      <div class="stat-box p-6 text-center fade-in-element">
        <div class="text-3xl md:text-4xl font-bold text-valorant mb-2">24/7</div>
        <div class="text-valorant-accent/70 text-sm">Available</div>
      </div>
    </div>
  </div>
</section>

<section id="features" class="py-20 bg-valorant-light">
  <div class="container mx-auto px-4">
    <div class="text-center mb-16 fade-in-element">
      <h2 class="text-4xl md:text-5xl font-bold text-valorant mb-6 valorant-font">API FEATURES</h2>
      <p class="text-valorant-accent/80 max-w-2xl mx-auto text-lg">Everything you need to build Valorant-related applications</p>
    </div>

    <div class="grid md:grid-cols-3 gap-8">
      <a href="agents.php" class="feature-box p-8 text-center fade-in-element interactive-card">
        <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
          <i class="fas fa-user text-valorant text-3xl icon-glow"></i>
        </div>
        <h3 class="text-2xl font-bold mb-4 text-valorant valorant-font">AGENTS</h3>
        <p class="text-valorant-accent/80 text-base mb-6">Detailed agent information including abilities, lore, and stats</p>
        <div class="text-valorant font-semibold text-base inline-flex items-center gap-2">
          VIEW AGENTS <i class="fas fa-arrow-right transition-transform group-hover:translate-x-1"></i>
        </div>
      </a>

      <a href="weapons.php" class="feature-box p-8 text-center fade-in-element interactive-card">
        <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
          <i class="fas fa-gun text-valorant text-3xl icon-glow"></i>
        </div>
        <h3 class="text-2xl font-bold mb-4 text-valorant valorant-font">WEAPONS</h3>
        <p class="text-valorant-accent/80 text-base mb-6">Weapon stats, damage values, and shop information</p>
        <div class="text-valorant font-semibold text-base inline-flex items-center gap-2">
          VIEW WEAPONS <i class="fas fa-arrow-right transition-transform group-hover:translate-x-1"></i>
        </div>
      </a>

      <a href="maps.php" class="feature-box p-8 text-center fade-in-element interactive-card">
        <div class="w-20 h-20 mx-auto mb-6 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30 pulse-glow">
          <i class="fas fa-map text-valorant text-3xl icon-glow"></i>
        </div>
        <h3 class="text-2xl font-bold mb-4 text-valorant valorant-font">MAPS</h3>
        <p class="text-valorant-accent/80 text-base mb-6">Map layouts, callouts, and tactical information</p>
        <div class="text-valorant font-semibold text-base inline-flex items-center gap-2">
          VIEW MAPS <i class="fas fa-arrow-right transition-transform group-hover:translate-x-1"></i>
        </div>
      </a>
    </div>
  </div>
</section>

<section id="about" class="py-20 bg-valorant-dark">
  <div class="container mx-auto px-4">
    <div class="md:flex items-center gap-12">
      <div class="md:w-1/2 mb-12 md:mb-0 fade-in-element">
        <h2 class="text-4xl md:text-5xl font-bold mb-8 text-valorant valorant-font">ABOUT THIS API</h2>
        <p class="text-valorant-accent/90 text-lg mb-6 leading-relaxed">
          This Valorant API provides access to comprehensive game data that's updated regularly. 
          Perfect for developers building stats trackers, fan sites, or any Valorant-related tools.
        </p>
        <p class="text-valorant-accent/90 text-lg mb-8 leading-relaxed">
          All data comes from official sources and is presented in an easy-to-use format for your applications.
        </p>
        
        <div class="flex flex-wrap gap-3">
          <span class="bg-valorant/20 text-valorant px-4 py-2 rounded-lg text-sm font-semibold transition-all hover:bg-valorant/30 hover:scale-105">REST API</span>
          <span class="bg-valorant/20 text-valorant px-4 py-2 rounded-lg text-sm font-semibold transition-all hover:bg-valorant/30 hover:scale-105">JSON FORMAT</span>
          <span class="bg-valorant/20 text-valorant px-4 py-2 rounded-lg text-sm font-semibold transition-all hover:bg-valorant/30 hover:scale-105">ALWAYS UPDATED</span>
        </div>
      </div>
      
      <div class="md:w-1/2 fade-in-element">
        <div class="glass-effect p-8 rounded-2xl border border-valorant/20 interactive-card">
          <h3 class="text-2xl font-bold mb-6 text-valorant valorant-font">GETTING STARTED</h3>
          <p class="text-valorant-accent/80 mb-6 text-base">Follow these steps to access the API:</p>
          
          <div class="space-y-4">
            <div class="flex items-start gap-4">
              <div class="bg-valorant rounded-xl w-8 h-8 flex items-center justify-center text-sm font-bold mt-1 flex-shrink-0">1</div>
              <div>
                <h4 class="font-semibold text-base text-valorant-accent">REGISTER ACCOUNT</h4>
                <p class="text-valorant-accent/70 text-sm">Sign up with your email</p>
              </div>
            </div>
            
            <div class="flex items-start gap-4">
              <div class="bg-valorant rounded-xl w-8 h-8 flex items-center justify-center text-sm font-bold mt-1 flex-shrink-0">2</div>
              <div>
                <h4 class="font-semibold text-base text-valorant-accent">VERIFY EMAIL</h4>
                <p class="text-valorant-accent/70 text-sm">Enter the code sent to your email</p>
              </div>
            </div>
            
            <div class="flex items-start gap-4">
              <div class="bg-valorant rounded-xl w-8 h-8 flex items-center justify-center text-sm font-bold mt-1 flex-shrink-0">3</div>
              <div>
                <h4 class="font-semibold text-base text-valorant-accent">START BUILDING</h4>
                <p class="text-valorant-accent/70 text-sm">Access all API endpoints</p>
              </div>
            </div>
          </div>
          
          <?php if (!$is_logged_in): ?>
            <a href="register.php" class="mt-8 block btn-primary py-4 rounded-xl text-center font-semibold text-lg interactive-card">
              SIGN UP NOW
            </a>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</section>

<footer class="bg-valorant-dark border-t border-valorant/20 py-12">
  <div class="container mx-auto px-4">
    <div class="md:flex justify-between items-center">
      <div class="mb-6 md:mb-0">
        <h2 class="text-2xl font-bold text-valorant mb-2 valorant-font">VALORANT API</h2>
        <p class="text-valorant-accent/70 text-base">Unofficial Valorant data API</p>
      </div>
      
      <div class="flex space-x-4">
        <a href="#" class="w-10 h-10 rounded-lg btn-secondary flex items-center justify-center text-valorant hover:text-white transition hover:scale-110">
          <i class="fab fa-github text-lg"></i>
        </a>
        <a href="#" class="w-10 h-10 rounded-lg btn-secondary flex items-center justify-center text-valorant hover:text-white transition hover:scale-110">
          <i class="fab fa-twitter text-lg"></i>
        </a>
        <a href="#" class="w-10 h-10 rounded-lg btn-secondary flex items-center justify-center text-valorant hover:text-white transition hover:scale-110">
          <i class="fab fa-discord text-lg"></i>
        </a>
      </div>
    </div>
    
    <div class="border-t border-valorant/20 mt-8 pt-8 text-center text-valorant-accent/50 text-sm">
      <p>Not affiliated with Riot Games. Valorant and Riot Games are trademarks of Riot Games, Inc.</p>
    </div>
  </div>
</footer>

<div id="logoutModal" class="hidden fixed inset-0 bg-black/60 flex items-center justify-center z-50 p-4">
  <div class="glass-effect p-8 rounded-2xl w-full max-w-md border border-valorant/20 animate-slide-in">
    <div class="text-center">
      <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-gradient-to-br from-valorant/20 to-valorant/5 flex items-center justify-center border border-valorant/30">
        <i class="fas fa-sign-out-alt text-valorant text-2xl icon-glow"></i>
      </div>
      <h3 class="text-2xl font-bold mb-3 text-valorant valorant-font">LOGOUT?</h3>
      <p class="text-valorant-accent/80 text-base mb-6">Are you sure you want to log out?</p>
      
      <div class="flex justify-center gap-4">
        <button id="cancelLogout" class="btn-secondary px-6 py-3 rounded-xl font-semibold transition">CANCEL</button>
        <button id="confirmLogout" class="btn-primary px-6 py-3 rounded-xl font-semibold transition">LOGOUT</button>
      </div>
    </div>
  </div>
</div>

<script>
  const menuToggle = document.getElementById('menuToggle');
  const closeMenu = document.getElementById('closeMenu');
  const mobileNav = document.getElementById('mobileNav');
  
  if (menuToggle) {
    menuToggle.addEventListener('click', function() {
      mobileNav.classList.remove('-translate-y-full');
    });
  }
  
  if (closeMenu) {
    closeMenu.addEventListener('click', function() {
      mobileNav.classList.add('-translate-y-full');
    });
  }
  
  const mobileLinks = mobileNav.querySelectorAll('a');
  mobileLinks.forEach(link => {
    link.addEventListener('click', function() {
      mobileNav.classList.add('-translate-y-full');
    });
  });

  const logoutBtn = document.getElementById('logoutBtn');
  const mobileLogout = document.getElementById('mobileLogout');
  
  function showLogoutModal() {
    Swal.fire({
      title: 'LOGOUT?',
      text: 'Are you sure you want to log out?',
      icon: 'question',
      background: '#1a2735',
      color: '#ece8e1',
      showCancelButton: true,
      confirmButtonColor: '#ff4655',
      cancelButtonColor: '#6b7280',
      confirmButtonText: 'YES, LOGOUT',
      cancelButtonText: 'CANCEL',
      customClass: {
        popup: 'glass-effect',
        title: 'valorant-font',
        confirmButton: 'btn-primary',
        cancelButton: 'btn-secondary'
      }
    }).then((result) => {
      if (result.isConfirmed) {
        window.location.href = 'logout.php';
      }
    });
  }
  
  if (logoutBtn) {
    logoutBtn.addEventListener('click', function(e) {
      e.preventDefault();
      showLogoutModal();
    });
  }
  
  if (mobileLogout) {
    mobileLogout.addEventListener('click', function(e) {
      e.preventDefault();
      showLogoutModal();
    });
  }

  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function(e) {
      e.preventDefault();
      const targetId = this.getAttribute('href');
      if (targetId !== '#') {
        const targetElement = document.querySelector(targetId);
        if (targetElement) {
          window.scrollTo({
            top: targetElement.offsetTop - 80,
            behavior: 'smooth'
          });
        }
      }
    });
  });

  window.addEventListener('scroll', function() {
    const header = document.querySelector('header');
    if (window.scrollY > 100) {
      header.classList.add('scrolled');
    } else {
      header.classList.remove('scrolled');
    }
  });

  window.addEventListener('scroll', function() {
    const winScroll = document.body.scrollTop || document.documentElement.scrollTop;
    const height = document.documentElement.scrollHeight - document.documentElement.clientHeight;
    const scrolled = (winScroll / height) * 100;
    document.querySelector('.scroll-progress').style.width = scrolled + '%';
  });

  function animateCounter(element) {
    const target = parseInt(element.getAttribute('data-count'));
    const duration = 2000;
    const step = target / (duration / 16);
    let current = 0;
    
    const timer = setInterval(() => {
      current += step;
      if (current >= target) {
        element.textContent = target;
        clearInterval(timer);
      } else {
        element.textContent = Math.floor(current);
      }
    }, 16);
  }

  const observerOptions = {
    threshold: 0.1,
    rootMargin: '0px 0px -50px 0px'
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
      if (entry.isIntersecting) {
        entry.target.classList.add('visible');
        
        const counters = entry.target.querySelectorAll('[data-count]');
        counters.forEach(counter => {
          animateCounter(counter);
        });
      }
    });
  }, observerOptions);

  document.querySelectorAll('.fade-in-element').forEach(el => {
    observer.observe(el);
  });

  function createParticles() {
    const container = document.getElementById('particles');
    const particleCount = 30;
    
    for (let i = 0; i < particleCount; i++) {
      const particle = document.createElement('div');
      particle.classList.add('particle');
      
      const size = Math.random() * 5 + 2;
      const posX = Math.random() * 100;
      const posY = Math.random() * 100;
      const delay = Math.random() * 5;
      const duration = Math.random() * 10 + 10;
      
      particle.style.width = `${size}px`;
      particle.style.height = `${size}px`;
      particle.style.left = `${posX}%`;
      particle.style.top = `${posY}%`;
      particle.style.animationDelay = `${delay}s`;
      particle.style.animationDuration = `${duration}s`;
      
      container.appendChild(particle);
    }
  }

  createParticles();

  document.querySelectorAll('.feature-box').forEach(box => {
    box.addEventListener('mouseenter', function() {
      this.classList.add('group');
    });
  });

  document.querySelectorAll('.interactive-card').forEach(card => {
    card.addEventListener('mousemove', function(e) {
      const rect = this.getBoundingClientRect();
      const x = e.clientX - rect.left;
      const y = e.clientY - rect.top;
      
      const centerX = rect.width / 2;
      const centerY = rect.height / 2;
      
      const angleY = (x - centerX) / 25;
      const angleX = (centerY - y) / 25;
      
      this.style.transform = `perspective(1000px) rotateX(${angleX}deg) rotateY(${angleY}deg) scale3d(1.02, 1.02, 1.02)`;
    });
    
    card.addEventListener('mouseleave', function() {
      this.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale3d(1, 1, 1)';
    });
  });
</script>
</body>
</html>