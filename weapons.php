<?php
session_start();
include 'config.php';

if (!isset($_SESSION['user_id'])) {
  header("Location: login.php");
  exit();
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT is_verified FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

if (!$user || !$user['is_verified']) {
  header("Location: verify-otp.php");
  exit();
}

$apiUrl = 'https://valorant-api.com/v1/weapons';
$weapons = [];
$error_message = null;
$categories = [];

try {
  $api_response = @file_get_contents($apiUrl);
  if ($api_response === false) throw new Exception('Could not connect to weapons API');
  
  $json_data = json_decode($api_response, true);
  if (!isset($json_data['data']) || !is_array($json_data['data'])) {
    throw new Exception('Invalid API response format');
  }
  
  $weapons = $json_data['data'];
  
  foreach ($weapons as $weapon) {
    if (!empty($weapon['shopData']['categoryText'])) {
      $cat = $weapon['shopData']['categoryText'];
      if (!in_array($cat, $categories)) {
        $categories[] = $cat;
      }
    }
  }
  sort($categories);
  
} catch (Exception $e) {
  $error_message = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Valorant Weapons | Valorant API</title>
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
    
    .weapon-card {
      transition: all 0.3s ease;
      background: linear-gradient(145deg, #1a2735 0%, #0f1923 100%);
      border: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .weapon-card:hover {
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
    
    .stats-bar {
      background: rgba(15, 25, 35, 0.7);
      backdrop-filter: blur(10px);
      border: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .damage-bar {
      background: linear-gradient(90deg, #ff4655, #ff7a85);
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
        <a href="weapons.php" class="text-valorant font-semibold border-b-2 border-valorant pb-1 flex items-center">
          <i class="fas fa-gun mr-1"></i> Weapons
        </a>
      </li>
      <li>
        <a href="maps.php" class="hover:text-valorant transition flex items-center">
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
        <a href="weapons.php" class="block py-2 text-valorant font-semibold flex items-center">
          <i class="fas fa-gun mr-3"></i> Weapons
        </a>
      </li>
      <li>
        <a href="maps.php" class="block py-2 hover:text-valorant transition flex items-center">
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
        VALORANT WEAPONS
      </h1>
      <p class="text-gray-400 text-lg max-w-2xl mx-auto">
        Explore all weapons with detailed statistics, damage profiles, and tactical information.
      </p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-4 mb-10 p-6 bg-valorant-light/50 rounded-xl border border-valorant/10 animate-slide-up">
      <div class="flex items-center gap-2">
        <i class="fas fa-filter text-valorant"></i>
        <label for="categoryFilter" class="text-lg font-semibold">Filter by Category:</label>
      </div>
      
      <select id="categoryFilter" class="filter-select text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-valorant transition">
        <option value="All">All Categories</option>
        <?php foreach ($categories as $category): ?>
          <option value="<?php echo htmlspecialchars($category); ?>">
            <?php echo htmlspecialchars($category); ?>
          </option>
        <?php endforeach; ?>
      </select>
      
      <div class="flex items-center gap-2 ml-4">
        <i class="fas fa-sort text-valorant"></i>
        <label for="sortWeapons" class="text-lg font-semibold">Sort by:</label>
      </div>
      
      <select id="sortWeapons" class="filter-select text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-valorant transition">
        <option value="name">Name (A-Z)</option>
        <option value="cost">Cost (Low to High)</option>
        <option value="cost-desc">Cost (High to Low)</option>
        <option value="fire-rate">Fire Rate</option>
      </select>
    </div>

    <div class="text-center mb-8">
      <p class="text-gray-400">
        Showing <span id="weaponCount" class="text-valorant font-bold"><?php echo count($weapons); ?></span> weapons
      </p>
    </div>

    <?php if ($error_message): ?>
      <div class="bg-valorant-light p-6 rounded-xl border border-red-500 text-center animate-fade-in">
        <i class="fas fa-exclamation-triangle text-red-400 text-4xl mb-4"></i>
        <h3 class="text-xl text-red-400 mb-2">Error Loading Weapons</h3>
        <p class="text-gray-300"><?= htmlspecialchars($error_message) ?></p>
      </div>
    <?php else: ?>
      <div id="weaponContainer" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
        <?php foreach ($weapons as $weapon): ?>
          <?php if (!empty($weapon['displayName'])): ?>
            <article 
              class="weapon-card rounded-xl p-5 cursor-pointer animate-slide-up"
              data-category="<?php echo htmlspecialchars($weapon['shopData']['categoryText'] ?? 'Unknown'); ?>"
              data-name="<?php echo htmlspecialchars($weapon['displayName']); ?>"
              data-cost="<?php echo htmlspecialchars($weapon['shopData']['cost'] ?? 0); ?>"
              data-fire-rate="<?php echo htmlspecialchars($weapon['weaponStats']['fireRate'] ?? 0); ?>"
              data-weapon='<?php echo htmlspecialchars(json_encode($weapon), ENT_QUOTES, "UTF-8"); ?>'
            >
              <div class="relative">
                <img 
                  loading="lazy" 
                  class="w-full h-48 object-contain rounded-lg mb-4"
                  src="<?= htmlspecialchars($weapon['displayIcon'] ?? $weapon['killStreamIcon'] ?? '') ?>"
                  alt="<?= htmlspecialchars($weapon['displayName'] ?? 'Weapon') ?>"
                >
                
                <?php if (!empty($weapon['shopData'])): ?>
                  <div class="absolute top-2 right-2 bg-valorant-dark/80 backdrop-blur-sm rounded-full px-3 py-1 border border-valorant/30">
                    <span class="text-valorant font-bold text-sm">
                      <?= htmlspecialchars($weapon['shopData']['cost'] ?? '—') ?> <i class="fas fa-coins text-yellow-400 ml-1"></i>
                    </span>
                  </div>
                <?php endif; ?>
              </div>
              
              <h3 class="text-xl font-bold text-center text-valorant mb-2">
                <?= htmlspecialchars($weapon['displayName']) ?>
              </h3>

              <?php if (!empty($weapon['shopData'])): ?>
                <p class="text-center text-gray-300 text-sm mb-4">
                  <?= htmlspecialchars($weapon['shopData']['categoryText'] ?? '—') ?>
                </p>
              <?php endif; ?>

              <?php if (!empty($weapon['weaponStats'])): ?>
                <div class="space-y-3 mb-4">
                  <div class="flex justify-between items-center text-xs">
                    <span class="text-gray-400">Fire Rate</span>
                    <span class="text-white font-semibold"><?= $weapon['weaponStats']['fireRate'] ?? '—' ?></span>
                  </div>
                  
                  <div class="flex justify-between items-center text-xs">
                    <span class="text-gray-400">Magazine</span>
                    <span class="text-white font-semibold"><?= $weapon['weaponStats']['magazineSize'] ?? '—' ?></span>
                  </div>
                  
                  <div class="flex justify-between items-center text-xs">
                    <span class="text-gray-400">Reload Time</span>
                    <span class="text-white font-semibold"><?= $weapon['weaponStats']['reloadTimeSeconds'] ?? '—' ?>s</span>
                  </div>
                </div>
              <?php endif; ?>
              
              <div class="mt-auto">
                <button class="view-details-btn bg-valorant/20 text-valorant hover:bg-valorant/30 border border-valorant/30 rounded-lg px-4 py-2 text-sm font-semibold transition flex items-center justify-center gap-2 w-full">
                  <i class="fas fa-chart-bar"></i> View Details
                </button>
              </div>
            </article>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <div id="noResults" class="hidden text-center py-12">
        <i class="fas fa-search text-5xl text-gray-500 mb-4"></i>
        <h3 class="text-2xl text-gray-400 mb-2">No Weapons Found</h3>
        <p class="text-gray-500">Try selecting a different category filter</p>
      </div>
    <?php endif; ?>
  </div>
</main>

<div id="weaponModal" class="hidden fixed inset-0 bg-black/80 flex justify-center items-center z-50 p-4">
  <div class="bg-valorant-light rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden relative animate-fade-in">
    <button id="closeModal" class="absolute top-4 right-4 text-valorant hover:scale-110 transition text-3xl font-bold z-10 bg-valorant-dark/80 rounded-full w-10 h-10 flex items-center justify-center">
      &times;
    </button>

    <div class="overflow-y-auto max-h-[90vh] p-6">
      <div class="flex flex-col lg:flex-row gap-8 mb-8">
        <div class="lg:w-2/5 flex flex-col items-center">
          <img id="weaponImage" src="" alt="Weapon" class="w-full max-w-xs object-contain rounded-lg border-2 border-valorant shadow-lg mb-6">
          
          <div class="w-full stats-bar rounded-lg p-4">
            <div class="flex justify-between items-center mb-4">
              <h2 id="weaponName" class="text-3xl font-valorant text-valorant"></h2>
              <div id="weaponCost" class="flex items-center gap-2 bg-valorant/20 px-3 py-1 rounded-full border border-valorant/30">
                <span class="text-sm font-semibold"></span>
                <i class="fas fa-coins text-yellow-400"></i>
              </div>
            </div>
            
            <div id="weaponCategory" class="text-center text-gray-300 mb-4 text-lg font-semibold"></div>
            
            <div class="grid grid-cols-2 gap-4 text-sm">
              <div class="text-center">
                <div class="text-valorant font-bold text-lg" id="fireRateStat">—</div>
                <div class="text-gray-400">Fire Rate</div>
              </div>
              <div class="text-center">
                <div class="text-valorant font-bold text-lg" id="magazineStat">—</div>
                <div class="text-gray-400">Magazine</div>
              </div>
              <div class="text-center">
                <div class="text-valorant font-bold text-lg" id="reloadStat">—</div>
                <div class="text-gray-400">Reload Time</div>
              </div>
              <div class="text-center">
                <div class="text-valorant font-bold text-lg" id="equipStat">—</div>
                <div class="text-gray-400">Equip Time</div>
              </div>
            </div>
          </div>
        </div>
        
        <div class="lg:w-3/5">
          <h3 class="text-2xl text-valorant font-valorant mb-6 flex items-center gap-2">
            <i class="fas fa-bullseye"></i> Damage Statistics
          </h3>
          
          <div id="damageStats" class="space-y-4 mb-8"></div>
          
          <h3 class="text-2xl text-valorant font-valorant mb-4 flex items-center gap-2">
            <i class="fas fa-info-circle"></i> Weapon Details
          </h3>
          
          <div id="weaponDetails" class="bg-valorant-dark/50 rounded-lg p-4 border border-valorant/20"></div>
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

  const categoryFilter = document.getElementById('categoryFilter');
  const sortWeapons = document.getElementById('sortWeapons');
  const weaponContainer = document.getElementById('weaponContainer');
  const weaponCount = document.getElementById('weaponCount');
  const noResults = document.getElementById('noResults');
  
  function updateWeaponDisplay() {
    const selectedCategory = categoryFilter.value;
    const sortBy = sortWeapons.value;
    const weaponCards = Array.from(document.querySelectorAll('.weapon-card'));
    
    let visibleWeapons = weaponCards.filter(card => {
      const category = card.getAttribute('data-category');
      const isVisible = selectedCategory === 'All' || category === selectedCategory;
      card.style.display = isVisible ? '' : 'none';
      return isVisible;
    });
    
    if (sortBy === 'name') {
      visibleWeapons.sort((a, b) => {
        const nameA = a.getAttribute('data-name').toLowerCase();
        const nameB = b.getAttribute('data-name').toLowerCase();
        return nameA.localeCompare(nameB);
      });
    } else if (sortBy === 'cost') {
      visibleWeapons.sort((a, b) => {
        const costA = parseInt(a.getAttribute('data-cost')) || 0;
        const costB = parseInt(b.getAttribute('data-cost')) || 0;
        return costA - costB;
      });
    } else if (sortBy === 'cost-desc') {
      visibleWeapons.sort((a, b) => {
        const costA = parseInt(a.getAttribute('data-cost')) || 0;
        const costB = parseInt(b.getAttribute('data-cost')) || 0;
        return costB - costA;
      });
    } else if (sortBy === 'fire-rate') {
      visibleWeapons.sort((a, b) => {
        const rateA = parseFloat(a.getAttribute('data-fire-rate')) || 0;
        const rateB = parseFloat(b.getAttribute('data-fire-rate')) || 0;
        return rateB - rateA;
      });
    }
    
    visibleWeapons.forEach(card => {
      weaponContainer.appendChild(card);
    });
    
    weaponCount.textContent = visibleWeapons.length;
    noResults.classList.toggle('hidden', visibleWeapons.length > 0);
  }
  
  categoryFilter.addEventListener('change', updateWeaponDisplay);
  sortWeapons.addEventListener('change', updateWeaponDisplay);

  const modal = document.getElementById('weaponModal');
  const closeModalBtn = document.getElementById('closeModal');
  
  const weaponName = document.getElementById('weaponName');
  const weaponImage = document.getElementById('weaponImage');
  const weaponCost = document.getElementById('weaponCost');
  const weaponCategory = document.getElementById('weaponCategory');
  const fireRateStat = document.getElementById('fireRateStat');
  const magazineStat = document.getElementById('magazineStat');
  const reloadStat = document.getElementById('reloadStat');
  const equipStat = document.getElementById('equipStat');
  const damageStats = document.getElementById('damageStats');
  const weaponDetails = document.getElementById('weaponDetails');

  document.querySelectorAll('.weapon-card, .view-details-btn').forEach(element => {
    element.addEventListener('click', function(e) {
      if (e.target.classList.contains('view-details-btn')) {
        e.stopPropagation();
      }
      
      const card = e.target.closest('.weapon-card');
      const data = JSON.parse(card.dataset.weapon);
      
      weaponName.textContent = data.displayName;
      weaponImage.src = data.displayIcon || data.killStreamIcon || '';
      weaponCategory.textContent = data.shopData?.categoryText || 'Unknown Category';
      
      const cost = data.shopData?.cost || 0;
      weaponCost.querySelector('span').textContent = cost;
      
      const stats = data.weaponStats || {};
      fireRateStat.textContent = stats.fireRate || '—';
      magazineStat.textContent = stats.magazineSize || '—';
      reloadStat.textContent = (stats.reloadTimeSeconds ? stats.reloadTimeSeconds + 's' : '—');
      equipStat.textContent = (stats.equipTimeSeconds ? stats.equipTimeSeconds + 's' : '—');
      
      if (stats.damageRanges && stats.damageRanges.length > 0) {
        damageStats.innerHTML = stats.damageRanges.map((range, index) => `
          <div class="bg-valorant-dark/50 rounded-lg p-4 border border-valorant/20">
            <h4 class="text-lg text-valorant font-semibold mb-3">Range ${index + 1}: ${range.rangeStartMeters} - ${range.rangeEndMeters} meters</h4>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 text-sm">
              ${range.headDamage ? `<div class="text-center">
                <div class="text-red-400 font-bold text-lg">${range.headDamage}</div>
                <div class="text-gray-400">Head</div>
              </div>` : ''}
              ${range.bodyDamage ? `<div class="text-center">
                <div class="text-orange-400 font-bold text-lg">${range.bodyDamage}</div>
                <div class="text-gray-400">Body</div>
              </div>` : ''}
              ${range.legDamage ? `<div class="text-center">
                <div class="text-yellow-400 font-bold text-lg">${range.legDamage}</div>
                <div class="text-gray-400">Leg</div>
              </div>` : ''}
            </div>
          </div>
        `).join('');
      } else {
        damageStats.innerHTML = '<p class="text-gray-400 text-center py-4">No damage statistics available</p>';
      }
      
      let detailsHTML = '<div class="space-y-3">';
      
      if (stats.firstBulletAccuracy) {
        detailsHTML += `<div class="flex justify-between">
          <span class="text-gray-300">First Bullet Accuracy:</span>
          <span class="text-white font-semibold">${stats.firstBulletAccuracy}</span>
        </div>`;
      }
      
      if (stats.wallPenetration) {
        detailsHTML += `<div class="flex justify-between">
          <span class="text-gray-300">Wall Penetration:</span>
          <span class="text-white font-semibold">${stats.wallPenetration}</span>
        </div>`;
      }
      
      if (stats.adsStats) {
        detailsHTML += `<div class="mt-4">
          <h5 class="text-valorant font-semibold mb-2">ADS Stats:</h5>
          <div class="space-y-2 text-sm">
            ${stats.adsStats.zoomMultiplier ? `<div class="flex justify-between">
              <span class="text-gray-300">Zoom Multiplier:</span>
              <span class="text-white">${stats.adsStats.zoomMultiplier}x</span>
            </div>` : ''}
            ${stats.adsStats.fireRate ? `<div class="flex justify-between">
              <span class="text-gray-300">Fire Rate:</span>
              <span class="text-white">${stats.adsStats.fireRate}</span>
            </div>` : ''}
          </div>
        </div>`;
      }
      
      detailsHTML += '</div>';
      weaponDetails.innerHTML = detailsHTML || '<p class="text-gray-400 text-center py-4">No additional details available</p>';
      
      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    });
  });

  function closeWeaponModal() {
    modal.classList.add('hidden');
    document.body.style.overflow = '';
  }
  
  closeModalBtn.addEventListener('click', closeWeaponModal);
  
  window.addEventListener('click', function(e) { 
    if (e.target === modal) closeWeaponModal(); 
  });
  
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
      closeWeaponModal();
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