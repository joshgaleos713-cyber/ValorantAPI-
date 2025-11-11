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

$apiUrl = "https://valorant-api.com/v1/agents";
$response = @file_get_contents($apiUrl);
if (!$response) {
  die("<h2 class='text-center text-red-500 mt-10'>⚠️ Failed to fetch agents from Valorant API.</h2>");
}

$data = json_decode($response, true);
$agents = array_filter($data['data'], function($agent) {
  return $agent['isPlayableCharacter'];
});

$roles = [];
foreach ($agents as $agent) {
  if (isset($agent['role']['displayName'])) {
    $roles[$agent['role']['displayName']] = $agent['role']['displayName'];
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Valorant Agents | Valorant API</title>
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
    
    .agent-card {
      transition: all 0.3s ease;
      background: linear-gradient(145deg, #1a2735 0%, #0f1923 100%);
      border: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .agent-card:hover {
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
    
    .ability-card {
      transition: all 0.3s ease;
      background: rgba(15, 25, 35, 0.7);
      border: 1px solid rgba(255, 70, 85, 0.1);
    }
    
    .ability-card:hover {
      transform: translateY(-5px);
      border-color: rgba(255, 70, 85, 0.3);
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
        <a href="agents.php" class="text-valorant font-semibold border-b-2 border-valorant pb-1 flex items-center">
          <i class="fas fa-user mr-1"></i> Agents
        </a>
      </li>
      <li>
        <a href="weapons.php" class="hover:text-valorant transition flex items-center">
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
        <a href="agents.php" class="block py-2 text-valorant font-semibold flex items-center">
          <i class="fas fa-user mr-3"></i> Agents
        </a>
      </li>
      <li>
        <a href="weapons.php" class="block py-2 hover:text-valorant transition flex items-center">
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
        VALORANT AGENTS
      </h1>
      <p class="text-gray-400 text-lg max-w-2xl mx-auto">
        Explore all playable agents with detailed information about their abilities, roles, and lore.
      </p>
    </div>

    <div class="flex flex-wrap items-center justify-center gap-4 mb-10 p-6 bg-valorant-light/50 rounded-xl border border-valorant/10 animate-slide-up">
      <div class="flex items-center gap-2">
        <i class="fas fa-filter text-valorant"></i>
        <label for="roleFilter" class="text-lg font-semibold">Filter by Role:</label>
      </div>
      
      <select id="roleFilter" class="filter-select text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-valorant transition">
        <option value="All">All Roles</option>
        <?php foreach ($roles as $role): ?>
          <option value="<?php echo htmlspecialchars($role); ?>">
            <?php echo htmlspecialchars($role); ?>
          </option>
        <?php endforeach; ?>
      </select>
      
      <div class="flex items-center gap-2 ml-4">
        <i class="fas fa-sort text-valorant"></i>
        <label for="sortAgents" class="text-lg font-semibold">Sort by:</label>
      </div>
      
      <select id="sortAgents" class="filter-select text-white rounded-lg px-4 py-2 focus:outline-none focus:ring-2 focus:ring-valorant transition">
        <option value="name">Name (A-Z)</option>
        <option value="role">Role</option>
      </select>
    </div>

    <div class="text-center mb-8">
      <p class="text-gray-400">
        Showing <span id="agentCount" class="text-valorant font-bold"><?php echo count($agents); ?></span> agents
      </p>
    </div>

    <div id="agentContainer" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
      <?php foreach ($agents as $agent): ?>
        <article 
          class="agent-card rounded-xl p-5 cursor-pointer animate-slide-up"
          data-role="<?php echo htmlspecialchars($agent['role']['displayName'] ?? 'Unknown'); ?>"
          data-name="<?php echo htmlspecialchars($agent['displayName']); ?>"
          data-agent='<?php echo htmlspecialchars(json_encode($agent), ENT_QUOTES, "UTF-8"); ?>'
        >
          <div class="relative">
            <img 
              src="<?php echo htmlspecialchars($agent['displayIcon']); ?>" 
              alt="<?php echo htmlspecialchars($agent['displayName']); ?>" 
              class="w-full h-64 object-contain rounded-lg mb-4"
              loading="lazy"
            >
            <?php if (!empty($agent['role'])): ?>
              <div class="absolute top-2 right-2 bg-valorant-dark/80 backdrop-blur-sm rounded-full p-2 border border-valorant/30">
                <img 
                  src="<?php echo htmlspecialchars($agent['role']['displayIcon']); ?>" 
                  alt="Role Icon" 
                  class="w-6 h-6"
                  title="<?php echo htmlspecialchars($agent['role']['displayName']); ?>"
                >
              </div>
            <?php endif; ?>
          </div>
          
          <h2 class="text-xl font-bold text-center text-valorant mb-2">
            <?php echo htmlspecialchars($agent['displayName']); ?>
          </h2>

          <?php if (!empty($agent['role'])): ?>
            <p class="text-center text-gray-300 text-sm">
              <?php echo htmlspecialchars($agent['role']['displayName']); ?>
            </p>
          <?php endif; ?>
          
          <div class="mt-4 text-center">
            <button class="view-details-btn bg-valorant/20 text-valorant hover:bg-valorant/30 border border-valorant/30 rounded-lg px-4 py-2 text-sm font-semibold transition flex items-center justify-center gap-2 w-full">
              <i class="fas fa-eye"></i> View Details
            </button>
          </div>
        </article>
      <?php endforeach; ?>
    </div>

    <div id="noResults" class="hidden text-center py-12">
      <i class="fas fa-search text-5xl text-gray-500 mb-4"></i>
      <h3 class="text-2xl text-gray-400 mb-2">No Agents Found</h3>
      <p class="text-gray-500">Try selecting a different role filter</p>
    </div>
  </div>
</main>

<div id="agentModal" class="hidden fixed inset-0 bg-black/80 flex justify-center items-center z-50 p-4">
  <div class="bg-valorant-light rounded-2xl shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden relative animate-fade-in">
    <button id="closeModal" class="absolute top-4 right-4 text-valorant hover:scale-110 transition text-3xl font-bold z-10 bg-valorant-dark/80 rounded-full w-10 h-10 flex items-center justify-center">
      &times;
    </button>

    <div class="overflow-y-auto max-h-[90vh] p-6">
      <div class="flex flex-col lg:flex-row gap-8 mb-8">
        <div class="lg:w-2/5 flex flex-col items-center">
          <img id="agentPortrait" src="" alt="Agent" class="w-full max-w-xs object-contain rounded-lg border-2 border-valorant shadow-lg">
          
          <div class="mt-6 w-full">
            <div class="flex justify-between items-center mb-4">
              <h2 id="agentName" class="text-3xl font-valorant text-valorant"></h2>
              <div id="agentRoleBadge" class="flex items-center gap-2 bg-valorant/20 px-3 py-1 rounded-full border border-valorant/30">
                <img id="agentRoleIcon" src="" alt="Role Icon" class="w-5 h-5">
                <span id="agentRole" class="text-sm font-semibold"></span>
              </div>
            </div>
            
            <div class="bg-valorant-dark/50 rounded-lg p-4 border border-valorant/20">
              <h3 class="text-lg text-valorant font-semibold mb-2 flex items-center gap-2">
                <i class="fas fa-book"></i> Lore
              </h3>
              <p id="agentLore" class="text-gray-300 text-sm leading-relaxed"></p>
            </div>
          </div>
        </div>
        
        <div class="lg:w-3/5">
          <h3 class="text-2xl text-valorant font-valorant mb-6 flex items-center gap-2">
            <i class="fas fa-bolt"></i> Abilities
          </h3>
          
          <div id="abilitiesList" class="space-y-4"></div>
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

  const roleFilter = document.getElementById('roleFilter');
  const sortAgents = document.getElementById('sortAgents');
  const agentContainer = document.getElementById('agentContainer');
  const agentCount = document.getElementById('agentCount');
  const noResults = document.getElementById('noResults');
  
  function updateAgentDisplay() {
    const selectedRole = roleFilter.value;
    const sortBy = sortAgents.value;
    const agentCards = Array.from(document.querySelectorAll('.agent-card'));
    
    let visibleAgents = agentCards.filter(card => {
      const role = card.getAttribute('data-role');
      const isVisible = selectedRole === 'All' || role === selectedRole;
      card.style.display = isVisible ? '' : 'none';
      return isVisible;
    });
    
    if (sortBy === 'name') {
      visibleAgents.sort((a, b) => {
        const nameA = a.getAttribute('data-name').toLowerCase();
        const nameB = b.getAttribute('data-name').toLowerCase();
        return nameA.localeCompare(nameB);
      });
    } else if (sortBy === 'role') {
      visibleAgents.sort((a, b) => {
        const roleA = a.getAttribute('data-role').toLowerCase();
        const roleB = b.getAttribute('data-role').toLowerCase();
        return roleA.localeCompare(roleB);
      });
    }
    
    visibleAgents.forEach(card => {
      agentContainer.appendChild(card);
    });
    
    agentCount.textContent = visibleAgents.length;
    noResults.classList.toggle('hidden', visibleAgents.length > 0);
  }
  
  roleFilter.addEventListener('change', updateAgentDisplay);
  sortAgents.addEventListener('change', updateAgentDisplay);

  const modal = document.getElementById('agentModal');
  const closeModalBtn = document.getElementById('closeModal');
  
  const agentName = document.getElementById('agentName');
  const agentRole = document.getElementById('agentRole');
  const agentRoleIcon = document.getElementById('agentRoleIcon');
  const agentRoleBadge = document.getElementById('agentRoleBadge');
  const agentLore = document.getElementById('agentLore');
  const agentPortrait = document.getElementById('agentPortrait');
  const abilitiesList = document.getElementById('abilitiesList');

  document.querySelectorAll('.agent-card, .view-details-btn').forEach(element => {
    element.addEventListener('click', function(e) {
      if (e.target.classList.contains('view-details-btn')) {
        e.stopPropagation();
      }
      
      const card = e.target.closest('.agent-card');
      const data = JSON.parse(card.dataset.agent);
      
      agentName.textContent = data.displayName;
      agentRole.textContent = data.role?.displayName || 'Unknown';
      agentLore.textContent = data.description || 'No lore available.';
      agentPortrait.src = data.fullPortrait || data.displayIcon;
      
      if (data.role?.displayIcon) {
        agentRoleIcon.src = data.role.displayIcon;
        agentRoleBadge.classList.remove('hidden');
      } else {
        agentRoleBadge.classList.add('hidden');
      }
      
      abilitiesList.innerHTML = data.abilities.map(ability => `
        <div class="ability-card rounded-lg p-4 transition">
          <div class="flex items-start gap-4">
            <div class="flex-shrink-0">
              <img src="${ability.displayIcon || ''}" alt="${ability.displayName}" class="w-12 h-12 object-contain ${!ability.displayIcon ? 'hidden' : ''}">
            </div>
            <div class="flex-1">
              <div class="flex items-center gap-2 mb-2">
                <h4 class="text-lg text-valorant font-semibold">${ability.displayName}</h4>
                <span class="text-xs bg-valorant/20 text-valorant px-2 py-1 rounded">${ability.slot || ''}</span>
              </div>
              <p class="text-gray-300 text-sm leading-relaxed">${ability.description || 'No description available.'}</p>
            </div>
          </div>
        </div>
      `).join('');
      
      modal.classList.remove('hidden');
      document.body.style.overflow = 'hidden';
    });
  });

  function closeAgentModal() {
    modal.classList.add('hidden');
    document.body.style.overflow = '';
  }
  
  closeModalBtn.addEventListener('click', closeAgentModal);
  
  window.addEventListener('click', function(e) { 
    if (e.target === modal) closeAgentModal(); 
  });
  
  document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape' && !modal.classList.contains('hidden')) {
      closeAgentModal();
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