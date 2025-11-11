<?php
session_start();
include 'config.php';

if (!isset($_SESSION['email'])) {
  header("Location: login.php");
  exit();
}

$stmt = $conn->prepare("SELECT is_verified FROM users WHERE email = ?");
$stmt->bind_param("s", $_SESSION['email']);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || !$user['is_verified']) {
  header("Location: verify-otp.php");
  exit();
}

$apiUrl = "https://valorant-api.com/v1/maps";
$error_message = null;
$maps_data = [];
$game_modes = [];

try {
  $api_response = @file_get_contents($apiUrl);
  if ($api_response === false) throw new Exception("Could not fetch maps data");
  
  $json_data = json_decode($api_response, true);
  if (!isset($json_data['data']) || !is_array($json_data['data'])) {
    throw new Exception("Invalid maps data received");
  }
  
  $maps_data = $json_data['data'];
  
  foreach ($maps_data as $map) {
    if (!empty($map['gameMode'])) {
      $mode = $map['gameMode'];
      if (!in_array($mode, $game_modes)) {
        $game_modes[] = $mode;
      }
    }
  }
  sort($game_modes);
  
} catch (Exception $e) {
  $error_message = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Valorant Maps | Valorant API</title>
  <link rel="icon" type="image/png" href="https://valorant-api.com/assets/img/logo_transparent.png?v=1">
  
  <link href="https://fonts.cdnfonts.com/css/valorant" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <script src="https://cdn.tailwindcss.com"></script>
  
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: { 
            valorant: '#ff4655',
            'valorant-dark': '#0f1923',
            'valorant-light': '#1a2735'
          },
          fontFamily: { 
            valorant: ['VALORANT', 'sans-serif'] 
          },
          animation: {
            'fade-in': 'fadeIn 0.5s ease-in-out',
            'slide-up': 'slideUp 0.7s ease-out',
            'pulse-slow': 'pulse 3s infinite',
          },
          keyframes: {
            fadeIn: {
              '0%': { opacity: '0' },
              '100%': { opacity: '1' },
            },
            slideUp: {
              '0%': { transform: 'translateY(20px)', opacity: '0' },
              '100%': { transform: 'translateY(0)', opacity: '1' },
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
    }
    
    .gradient-bg {
      background: linear-gradient(135deg, #0f1923 0%, #1a2735 50%, #2a3a4d 100%);
    }
    
    .hero-pattern {
      background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23ff4655' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    
    .map-card {
      transition: all 0.3s ease;
      background: linear-gradient(145deg, #1a2735 0%, #0f1923 100%);
      border: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .map-card:hover {
      transform: translateY(-8px);
      box-shadow: 0 10px 25px rgba(255, 70, 85, 0.15);
      border-color: rgba(255, 70, 85, 0.3);
    }
    
    .navbar {
      backdrop-filter: blur(10px);
      background: rgba(15, 25, 35, 0.9);
      border-bottom: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .filter-select {
      background: rgba(15, 25, 35, 0.7);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 70, 85, 0.2);
    }
    
    .mobile-menu {
      transition: all 0.3s ease;
    }
    
    .map-stats {
      background: rgba(15, 25, 35, 0.7);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .tactical-info {
      background: rgba(15, 25, 35, 0.5);
      border-left: 3px solid #ff4655;
    }
  </style>
</head>

<body class="gradient-bg text-white min-h-screen">

<header class="navbar flex justify-between items-center px-6 md:px-12 py-4 fixed w-full z-50 shadow-lg">
  <div class="flex items-center">
    <img src="https://valorant-api.com/assets/img/logo_transparent.png?v=1" 
         alt="VALORANT API" 
         class="w-8 h-8 md:w-10 md:h-10 mr-3">
    <h1 class="logo text-2xl md:text-3xl font-bold tracking-wider text-valorant" style="font-family: 'VALORANT', sans-serif;">
      VALORANT API
    </h1>
  </div>

  <nav class="hidden md:block">
    <ul class="flex items-center space-x-6 text-sm md:text-base">
      <li>
        <a href="index.php" class="hover:text-valorant transition flex items-center">
          <i class="fas fa-home mr-1"></i> Home
        </a>
      </li>
      <li>
        <a href="agents.php" class="hover:text-valorant transition flex items-center">
          <i class="fas fa-user mr-1"></i> Agents
        </a>
      </li>
      <li>
        <a href="weapons.php" class="hover:text-valorant transition flex items-center">
          <i class="fas fa-gun mr-1"></i> Weapons
        </a>
      </li>
      <li>
        <a href="maps.php" class="text-valorant font-semibold border-b-2 border-valorant pb-1 flex items-center">
          <i class="fas fa-map mr-1"></i> Maps
        </a>
      </li>
      <li>
        <a href="#" id="logoutBtn" class="auth-btn bg-gray-700 px-4 py-2 rounded-md hover:bg-gray-600 transition font-semibold flex items-center">
          <i class="fas fa-sign-out-alt mr-1"></i> Logout
        </a>
      </li>
    </ul>
  </nav>

  <button id="mobileMenuBtn" class="md:hidden text-2xl">
    <i class="fas fa-bars"></i>
  </button>
</header>

<div id="mobileMenu" class="mobile-menu md:hidden fixed top-0 left-0 w-full h-full bg-valorant-dark z-40 transform -translate-y-full transition-transform duration-300">
  <div class="flex justify-between items-center p-6 border-b border-valorant/20">
    <h2 class="text-xl font-bold text-valorant" style="font-family: 'VALORANT', sans-serif;">MENU</h2>
    <button id="closeMobileMenu" class="text-2xl">
      <i class="fas fa-times"></i>
    </button>
  </div>
  
  <nav class="p-6">
    <ul class="space-y-6 text-lg">
      <li>
        <a href="index.php" class="block py-2 hover:text-valorant transition flex items-center">
          <i class="fas fa-home mr-3"></i> Home
        </a>
      </li>
      <li>
        <a href="agents.php" class="block py-2 hover:text-valorant transition flex items-center">
          <i class="fas fa-user mr-3"></i> Agents
        </a>
      </li>
      <li>
        <a href="weapons.php" class="block py-2 hover:text-valorant transition flex items-center">
          <i class="fas fa-gun mr-3"></i> Weapons
        </a>
      </li>
      <li>
        <a href="maps.php" class="block py-2 text-valorant font-semibold flex items-center">
          <i class="fas fa-map mr-3"></i> Maps
        </a>
      </li>
      <li>
        <a href="#" id="mobileLogoutBtn" class="block py-2 bg-gray-700 px-4 rounded-md text-center mt-4 flex items-center justify-center">
          <i class="fas fa-sign-out-alt mr-2"></i> Logout
        </a>
      </li>
    </ul>
  </nav>
</div>

<main class="pt-24 pb-16 px-6 hero-pattern">
  <div class="container mx-auto max-w-7xl">
    
    <div class="text-center mb-12 animate-fade-in">
      <h1 class="text-4xl md:text-5xl font-extrabold tracking-wide text-valorant mb-4" style="font-family: 'VALORANT', sans-serif;">
        VALORANT MAPS
      </h1>
      <p class="text-gray-400 text-lg max-w-2xl mx-auto">
        Explore all Valorant maps with tactical information, callouts, and strategic insights.
      </p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-4 mb-10 p-6 bg-valorant-light/50 rounded-xl border border-valorant/10 animate-slide-up">
      <div class="flex items-center gap-2">
        <i class="fas fa-filter text-valorant"></i>
        <label for="modeFilter" class="text-lg font-semibold">Filter by Game Mode:</label>
      </div>
      
      <select id="modeFilter" class="filter-select text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-valorant transition">
        <option value="All">All Modes</option>
        <?php foreach ($game_modes as $mode): ?>
          <option value="<?php echo htmlspecialchars($mode); ?>">
            <?php echo htmlspecialchars($mode); ?>
          </option>
        <?php endforeach; ?>
      </select>
      
      <div class="flex items-center gap-2 ml-4">
        <i class="fas fa-sort text-valorant"></i>
        <label for="sortMaps" class="text-lg font-semibold">Sort by:</label>
      </div>
      
      <select id="sortMaps" class="filter-select text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-valorant transition">
        <option value="name">Name (A-Z)</option>
        <option value="tactical">Tactical Importance</option>
      </select>
    </div>

    <div class="text-center mb-8">
      <p class="text-gray-400">
        Showing <span id="mapCount" class="text-valorant font-bold"><?php echo count($maps_data); ?></span> maps
      </p>
    </div>

    <?php if ($error_message): ?>
      <div class="bg-valorant-light p-6 rounded-xl border border-red-500 text-center animate-fade-in">
        <i class="fas fa-exclamation-triangle text-red-400 text-4xl mb-4"></i>
        <h3 class="text-xl text-red-400 mb-2">Error Loading Maps</h3>
        <p class="text-gray-300"><?= htmlspecialchars($error_message) ?></p>
      </div>
    <?php else: ?>
      <div id="mapContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php foreach ($maps_data as $map): ?>
          <article 
            class="map-card rounded-xl overflow-hidden cursor-pointer animate-slide-up"
            data-mode="<?= htmlspecialchars($map['gameMode'] ?? 'All') ?>"
            data-name="<?= htmlspecialchars($map['displayName'] ?? 'Unknown') ?>"
            data-tactical="<?= !empty($map['tacticalDescription']) ? 'high' : 'medium' ?>"
            data-map='<?php echo htmlspecialchars(json_encode($map), ENT_QUOTES, "UTF-8"); ?>'
          >
            <div class="relative">
              <?php if (!empty($map['splash'])): ?>
                <img 
                  src="<?= htmlspecialchars($map['splash']) ?>" 
                  alt="<?= htmlspecialchars($map['displayName']) ?>" 
                  class="w-full h-48 object-cover transition-transform duration-500"
                  loading="lazy"
                >
              <?php else: ?>
                <div class="w-full h-48 bg-valorant-dark flex items-center justify-center">
                  <i class="fas fa-map text-valorant text-4xl"></i>
                </div>
              <?php endif; ?>
              
              <div class="absolute top-3 right-3 bg-valorant-dark/80 backdrop-blur-sm rounded-full px-3 py-1 border border-valorant/30">
                <span class="text-valorant text-sm font-semibold">
                  <?= htmlspecialchars($map['gameMode'] ?? 'Unknown') ?>
                </span>
              </div>
            </div>
            
            <div class="p-5">
              <h3 class="text-xl font-bold mb-3 text-valorant tracking-wide flex items-center gap-2">
                <i class="fas fa-map-marker-alt"></i>
                <?= htmlspecialchars($map['displayName'] ?? 'Unknown') ?>
              </h3>
              
              <?php if (!empty($map['coordinates'])): ?>
                <p class="text-gray-400 text-sm mb-3 flex items-center gap-2">
                  <i class="fas fa-globe"></i>
                  <strong>Coordinates:</strong> <?= htmlspecialchars($map['coordinates']) ?>
                </p>
              <?php endif; ?>
              
              <?php if (!empty($map['narrativeDescription'])): ?>
                <p class="text-gray-300 text-sm leading-relaxed mb-4 line-clamp-3">
                  <?= htmlspecialchars($map['narrativeDescription']) ?>
                </p>
              <?php endif; ?>
              
              <div class="mt-auto">
                <button class="view-details-btn bg-valorant/20 text-valorant hover:bg-valorant/30 border border-valorant/30 rounded-lg px-4 py-2 text-sm font-semibold transition flex items-center justify-center gap-2 w-full">
                  <i class="fas fa-expand"></i> View Map Details
                </button>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>

      <div id="noResults" class="hidden text-center py-12">
        <i class="fas fa-search text-5xl text-gray-500 mb-4"></i>
        <h3 class="text-2xl text-gray-400 mb-2">No Maps Found</h3>
        <p class="text-gray-500">Try selecting a different game mode filter</p>
      </div>
    <?php endif; ?>
  </div>
</main>

<div id="mapModal" class="hidden fixed inset-0 bg-black/80 flex justify-center items-center z-50 p-4">
  <div class="bg-valorant-light rounded-2xl shadow-2xl max-w-5xl w-full max-h-[90vh] overflow-hidden relative animate-fade-in">
    <button id="closeModal" class="absolute top-4 right-4 text-valorant hover:scale-110 transition text-3xl font-bold z-10 bg-valorant-dark/80 rounded-full w-10 h-10 flex items-center justify-center">
      &times;
    </button>

    <div class="overflow-y-auto max-h-[90vh]">
      <div class="relative">
        <img id="mapSplash" src="" alt="Map" class="w-full h-64 object-cover">
        <div class="absolute inset-0 bg-gradient-to-t from-valorant-dark to-transparent"></div>
        <div class="absolute bottom-4 left-6">
          <h2 id="mapName" class="text-4xl font-valorant text-white mb-2"></h2>
          <div class="flex items-center gap-4 text-white">
            <span id="mapMode" class="bg-valorant/80 px-3 py-1 rounded-full text-sm font-semibold"></span>
            <span id="mapCoordinates" class="text-sm opacity-90"></span>
          </div>
        </div>
      </div>

      <div class="p-6">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
          <div class="lg:col-span-1 map-stats rounded-xl p-5">
            <h3 class="text-xl text-valorant font-semibold mb-4 flex items-center gap-2">
              <i class="fas fa-chart-bar"></i> Map Overview
            </h3>
            
            <div class="space-y-4">
              <div>
                <h4 class="text-gray-400 text-sm mb-1">Game Mode</h4>
                <p id="mapGameMode" class="text-white font-semibold"></p>
              </div>
              
              <div>
                <h4 class="text-gray-400 text-sm mb-1">Coordinates</h4>
                <p id="mapCoords" class="text-white font-semibold"></p>
              </div>
              
              <div>
                <h4 class="text-gray-400 text-sm mb-1">Map Type</h4>
                <p id="mapType" class="text-white font-semibold">Standard</p>
              </div>
            </div>
          </div>

          <div class="lg:col-span-2">
            <h3 class="text-xl text-valorant font-semibold mb-4 flex items-center gap-2">
              <i class="fas fa-scroll"></i> Narrative Description
            </h3>
            <p id="mapDescription" class="text-gray-300 leading-relaxed"></p>
          </div>
        </div>

        <div id="tacticalSection" class="hidden">
          <h3 class="text-xl text-valorant font-semibold mb-4 flex items-center gap-2">
            <i class="fas fa-chess-board"></i> Tactical Information
          </h3>
          <div class="tactical-info rounded-lg p-4 mb-6">
            <p id="tacticalDescription" class="text-gray-300 leading-relaxed"></p>
          </div>
        </div>

        <div>
          <h3 class="text-xl text-valorant font-semibold mb-4 flex items-center gap-2">
            <i class="fas fa-bullhorn"></i> Key Locations & Callouts
          </h3>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="bg-valorant-dark/50 rounded-lg p-4 border border-valorant/20">
              <h4 class="text-valorant font-semibold mb-2">Attack Strategy</h4>
              <ul class="text-gray-300 text-sm space-y-1">
                <li>• Control mid for map pressure</li>
                <li>• Use smokes for site entry</li>
                <li>• Coordinate with teammates</li>
              </ul>
            </div>
            <div class="bg-valorant-dark/50 rounded-lg p-4 border border-valorant/20">
              <h4 class="text-valorant font-semibold mb-2">Defense Strategy</h4>
              <ul class="text-gray-300 text-sm space-y-1">
                <li>• Hold key choke points</li>
                <li>• Use utility for information</li>
                <li>• Rotate efficiently when needed</li>
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="logoutModal" class="hidden fixed inset-0 bg-black/70 flex justify-center items-center z-50">
  <div class="bg-valorant-light p-8 rounded-xl shadow-2xl w-80 text-center border border-valorant animate-fade-in">
    <div class="w-16 h-16 mx-auto mb-4 rounded-full bg-valorant/10 flex items-center justify-center">
      <i class="fas fa-sign-out-alt text-valorant text-2xl"></i>
    </div>
    <h2 class="text-2xl font-bold mb-4 text-valorant" style="font-family: 'VALORANT', sans-serif;">Confirm Logout</h2>
    <p class="text-gray-300 mb-6">Are you sure you want to log out?</p>
    <div class="flex justify-center gap-4">
      <button id="cancelLogout" class="px-6 py-2 bg-gray-600 rounded-lg hover:bg-gray-500 transition font-semibold">Cancel</button>
      <button id="confirmLogout" class="px-6 py-2 bg-valorant rounded-lg hover:bg-red-600 transition font-semibold">Logout</button>
    </div>
  </div>
</div>

<script>
  const mobileMenuBtn = document.getElementById('mobileMenuBtn');
  const closeMobileMenu = document.getElementById('closeMobileMenu');
  const mobileMenu = document.getElementById('mobileMenu');
  
  if (mobileMenuBtn) {
    mobileMenuBtn.addEventListener('click', function() {
      mobileMenu.classList.remove('-translate-y-full');
    });
  }
  
  if (closeMobileMenu) {
    closeMobileMenu.addEventListener('click', function() {
      mobileMenu.classList.add('-translate-y-full');
    });
  }
  
  const mobileLinks = mobileMenu.querySelectorAll('a');
  mobileLinks.forEach(link => {
    link.addEventListener('click', function() {
      mobileMenu.classList.add('-translate-y-full');
    });
  });

  const modeFilter = document.getElementById('modeFilter');
  const sortMaps = document.getElementById('sortMaps');
  const mapContainer = document.getElementById('mapContainer');
  const mapCount = document.getElementById('mapCount');
  const noResults = document.getElementById('noResults');
  
  function updateMapDisplay() {
    const selectedMode = modeFilter.value;
    const sortBy = sortMaps.value;
    const mapCards = Array.from(document.querySelectorAll('.map-card'));
    
    let visibleMaps = mapCards.filter(card => {
      const mode = card.getAttribute('data-mode');
      const isVisible = selectedMode === 'All' || mode === selectedMode;
      card.style.display = isVisible ? '' : 'none';
      return isVisible;
    });
    
    if (sortBy === 'name') {
      visibleMaps.sort((a, b) => {
        const nameA = a.getAttribute('data-name').toLowerCase();
        const nameB = b.getAttribute('data-name').toLowerCase();
        return nameA.localeCompare(nameB);
      });
    } else if (sortBy === 'tactical') {
      visibleMaps.sort((a, b) => {
        const tacticalA = a.getAttribute('data-tactical');
        const tacticalB = b.getAttribute('data-tactical');
        return tacticalB.localeCompare(tacticalA);
      });
    }
    
    visibleMaps.forEach(card => {
      mapContainer.appendChild(card);
    });
    
    mapCount.textContent = visibleMaps.length;
    noResults.classList.toggle('hidden', visibleMaps.length > 0);
  }
  
  modeFilter.addEventListener('change', updateMapDisplay);
  sortMaps.addEventListener('change', updateMapDisplay);

  const modal = document.getElementById('mapModal');
  const closeModalBtn = document.getElementById('closeModal');
  
  const mapName = document.getElementById('mapName');
  const mapSplash = document.getElementById('mapSplash');
  const mapMode = document.getElementById('mapMode');
  const mapCoordinates = document.getElementById('mapCoordinates');
  const mapGameMode = document.getElementById('mapGameMode');
  const mapCoords = document.getElementById('mapCoords');
  const mapDescription = document.getElementById('mapDescription');
  const tacticalSection = document.getElementById('tacticalSection');
  const tacticalDescription = document.getElementById('tacticalDescription');

  document.querySelectorAll('.map-card, .view-details-btn').forEach(element => {
    element.addEventListener('click', function(e) {
      if (e.target.classList.contains('view-details-btn')) {
        e.stopPropagation();
      }
      
      const card = e.target.closest('.map-card');
      const data = JSON.parse(card.dataset.map);
      
      mapName.textContent = data.displayName || 'Unknown Map';
      mapSplash.src = data.splash || '';
      mapMode.textContent = data.gameMode || 'Unknown Mode';
      mapCoordinates.textContent = data.coordinates || '';
      mapGameMode.textContent = data.gameMode || 'Unknown';
      mapCoords.textContent = data.coordinates || 'Not specified';
      mapDescription.textContent = data.narrativeDescription || 'No description available.';
      
      if (data.tacticalDescription) {
        tacticalDescription.textContent = data.tacticalDescription;
        tacticalSection.classList.remove('hidden');
      } else {
        tacticalSection.classList.add('hidden');
      }
      
      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    });
  });

  function closeMapModal() {
    modal.classList.add('hidden');
    document.body.style.overflow = '';
  }
  
  closeModalBtn.addEventListener('click', closeMapModal);
  
  window.addEventListener('click', function(e) { 
    if (e.target === modal) closeMapModal(); 
  });
  
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
      closeMapModal();
    }
  });

  const logoutBtn = document.getElementById('logoutBtn');
  const mobileLogoutBtn = document.getElementById('mobileLogoutBtn');
  const logoutModal = document.getElementById('logoutModal');
  const cancelLogout = document.getElementById('cancelLogout');
  const confirmLogout = document.getElementById('confirmLogout');

  function showLogoutModal() {
    logoutModal.classList.remove('hidden');
    mobileMenu.classList.add('-translate-y-full');
  }

  if (logoutBtn) {
    logoutBtn.addEventListener('click', function(e) {
      e.preventDefault();
      showLogoutModal();
    });
  }

  if (mobileLogoutBtn) {
    mobileLogoutBtn.addEventListener('click', function(e) {
      e.preventDefault();
      showLogoutModal();
    });
  }

  cancelLogout.addEventListener('click', function() {
    logoutModal.classList.add('hidden');
  });

  confirmLogout.addEventListener('click', function() {
    window.location.href = 'logout.php';
  });

  window.addEventListener('click', function(e) {
    if (e.target === logoutModal) logoutModal.classList.add('hidden');
  });

  window.addEventListener('scroll', function() {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 50) {
      navbar.classList.add('shadow-lg', 'bg-valorant-dark');
    } else {
      navbar.classList.remove('shadow-lg', 'bg-valorant-dark');
    }
  });
</script>
</body>
</html>