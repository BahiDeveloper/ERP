<?php
// Configuration des erreurs pour le débogage
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Gestion de la session
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Initialisation des variables
$pdo = null;
$user = null;
$is_super_admin = false;

try {
    // Tentative de connexion à la base de données
    include_once '../database/connection.php';
    
    if (isset($_SESSION['user_id']) && isset($pdo)) {
        $userId = $_SESSION['user_id'];
        
        // Récupération des informations utilisateur
        $stmt = $pdo->prepare("SELECT name, profile_image, role, user_type FROM users_exp WHERE id = :user_id");
        $stmt->bindParam(':user_id', $userId);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Gestion du rôle
        if ($user && isset($user['role'])) {
            $_SESSION['user_role'] = $user['role'];
            $is_super_admin = $user['role'] === 'super_admin';
        }
    }
} catch (Exception $e) {
    // En cas d'erreur, log silencieux
    error_log("Erreur dans la navbar: " . $e->getMessage());
}

// Fallback pour l'utilisateur si la BD échoue
if (!$user) {
    $user = [
        'name' => isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Utilisateur',
        'role' => isset($_SESSION['user_role']) ? $_SESSION['user_role'] : 'user',
        'profile_image' => null
    ];
    $is_super_admin = isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'super_admin';
}

// Détermination de la page actuelle
$current_page = basename($_SERVER['PHP_SELF']);

// Logo
$logo_path = '';
$logo_paths = [
    "../public/logo.png",
    "../assets/images/logo.png"
];
foreach ($logo_paths as $path) {
    if (file_exists($path)) {
        $logo_path = $path;
        break;
    }
}

// Définition des éléments du menu
$menu_items = [
    'dashboard.php' => 'Dashboard',
    'expression_systeme.php' => 'Expression de besoin Système',
    'stock/index.php' => 'Gestion de stock',
    'profile.php' => 'Profile'
];

// Ajout des éléments de gestion si super admin
if ($is_super_admin) {
    $menu_items['gestion_utilisateurs.php'] = 'Gestion des utilisateurs';
    $menu_items['../admin/zones_management.php'] = 'Gestion des zones';
}
?>

<!-- Styles CSS explicites pour garantir l'affichage -->
<style>
    .navbar-container {
        background-color: #1f2937; /* bg-gray-800 */
        width: 100%;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1);
    }
    
    .navbar-content {
        display: flex;
        justify-content: space-between;
        align-items: center;
        height: 64px;
        padding: 0 1rem;
        margin: 0 auto;
    }
    
    .navbar-logo {
        height: 32px;
        width: auto;
    }
    
    .navbar-links {
        display: flex;
        gap: 0.5rem;
        margin-left: 1rem;
    }
    
    @media (max-width: 768px) {
        .navbar-links {
            display: none;
        }
    }
    
    .navbar-link {
        color: #d1d5db; /* text-gray-300 */
        padding: 0.5rem 0.75rem;
        border-radius: 0.375rem;
        font-size: 0.875rem;
        font-weight: 500;
        text-decoration: none;
    }
    
    .navbar-link:hover {
        background-color: #374151; /* hover:bg-gray-700 */
        color: white;
    }
    
    .navbar-link.active {
        background-color: #111827; /* bg-gray-900 */
        color: white;
    }
    
    .navbar-user {
        display: flex;
        align-items: center;
    }
    
    .navbar-admin-label {
        color: white;
        margin-right: 0.75rem;
        font-size: 0.875rem;
    }
    
    @media (max-width: 768px) {
        .navbar-admin-label {
            display: none;
        }
    }
    
    .navbar-avatar {
        height: 32px;
        width: 32px;
        border-radius: 50%;
        background-color: #4b5563; /* bg-gray-600 */
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
    }
    
    .navbar-dropdown {
        position: absolute;
        right: 0;
        margin-top: 0.5rem;
        width: 12rem;
        background-color: white;
        border-radius: 0.375rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        z-index: 10;
        display: none;
    }
    
    .navbar-dropdown-item {
        display: block;
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
        color: #4b5563; /* text-gray-700 */
        text-decoration: none;
    }
    
    .navbar-dropdown-item:hover {
        background-color: #f3f4f6; /* hover:bg-gray-100 */
    }
    
    .navbar-mobile-button {
        display: none;
        padding: 0.5rem;
        color: #9ca3af; /* text-gray-400 */
        background: none;
        border: none;
        cursor: pointer;
    }
    
    @media (max-width: 768px) {
        .navbar-mobile-button {
            display: block;
        }
    }
    
    .navbar-mobile-menu {
        display: none;
        padding: 0.5rem;
        background-color: #1f2937; /* bg-gray-800 */
    }
    
    .navbar-mobile-link {
        display: block;
        padding: 0.5rem 0.75rem;
        border-radius: 0.375rem;
        color: #d1d5db; /* text-gray-300 */
        font-size: 1rem;
        font-weight: 500;
        text-decoration: none;
        margin-bottom: 0.25rem;
    }
    
    .navbar-mobile-link:hover {
        background-color: #374151; /* hover:bg-gray-700 */
        color: white;
    }
    
    .navbar-mobile-link.active {
        background-color: #111827; /* bg-gray-900 */
        color: white;
    }
</style>

<!-- Barre de navigation avec styles CSS explicites -->
<div class="navbar-container">
    <div class="navbar-content">
        <!-- Logo -->
        <div>
            <?php if ($logo_path): ?>
                <img class="navbar-logo" src="<?php echo htmlspecialchars($logo_path); ?>" alt="Logo DYM">
            <?php else: ?>
                <span style="color: white; font-weight: bold; font-size: 1.25rem;">DYM</span>
            <?php endif; ?>
        </div>
        
        <!-- Liens de navigation -->
        <div class="navbar-links">
            <?php foreach ($menu_items as $href => $label): 
                $is_active = ($current_page == basename($href));
            ?>
                <a href="<?php echo htmlspecialchars($href); ?>" 
                   class="navbar-link <?php echo $is_active ? 'active' : ''; ?>"
                   <?php echo ($href == 'stock/index.php') ? 'target="_blank"' : ''; ?>>
                    <?php echo htmlspecialchars($label); ?>
                </a>
            <?php endforeach; ?>
        </div>
        
        <!-- Section utilisateur -->
        <div class="navbar-user">
            <?php if ($is_super_admin): ?>
                <span class="navbar-admin-label">Super Admin</span>
            <?php endif; ?>
            
            <!-- Bouton menu mobile -->
            <button class="navbar-mobile-button" id="mobile-menu-toggle">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="3" y1="12" x2="21" y2="12"></line>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <line x1="3" y1="18" x2="21" y2="18"></line>
                </svg>
            </button>
            
            <!-- Avatar et menu utilisateur -->
            <div style="position: relative; margin-left: 0.75rem;">
                <button id="user-menu-button" style="background: none; border: none; cursor: pointer;">
                    <?php if ($user && isset($user['profile_image']) && $user['profile_image'] && file_exists("../uploads/" . $user['profile_image'])): ?>
                        <img class="navbar-avatar" src="<?php echo htmlspecialchars("../uploads/" . $user['profile_image']); ?>" alt="Photo de profil">
                    <?php else: ?>
                        <div class="navbar-avatar">
                            <?php echo isset($user['name']) ? strtoupper(substr($user['name'], 0, 1)) : 'U'; ?>
                        </div>
                    <?php endif; ?>
                </button>
                
                <!-- Menu déroulant -->
                <div id="user-menu-dropdown" class="navbar-dropdown">
                    <a href="profile.php" class="navbar-dropdown-item">Profil</a>
                    <a href="../logout.php" class="navbar-dropdown-item">Déconnexion</a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Menu mobile -->
    <div id="mobile-menu" class="navbar-mobile-menu">
        <?php foreach ($menu_items as $href => $label): 
            $is_active = ($current_page == basename($href));
        ?>
            <a href="<?php echo htmlspecialchars($href); ?>" 
               class="navbar-mobile-link <?php echo $is_active ? 'active' : ''; ?>"
               <?php echo ($href == 'stock/index.php') ? 'target="_blank"' : ''; ?>>
                <?php echo htmlspecialchars($label); ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion du menu utilisateur
    const userMenuButton = document.getElementById('user-menu-button');
    const userMenuDropdown = document.getElementById('user-menu-dropdown');
    
    if (userMenuButton && userMenuDropdown) {
        userMenuButton.addEventListener('click', function(e) {
            e.stopPropagation();
            userMenuDropdown.style.display = userMenuDropdown.style.display === 'block' ? 'none' : 'block';
        });
        
        // Fermeture du menu en cliquant ailleurs
        document.addEventListener('click', function(e) {
            if (!userMenuButton.contains(e.target) && !userMenuDropdown.contains(e.target)) {
                userMenuDropdown.style.display = 'none';
            }
        });
    }
    
    // Gestion du menu mobile
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const mobileMenu = document.getElementById('mobile-menu');
    
    if (mobileMenuToggle && mobileMenu) {
        mobileMenuToggle.addEventListener('click', function() {
            mobileMenu.style.display = mobileMenu.style.display === 'block' ? 'none' : 'block';
        });
        
        // Fermeture en cliquant sur un lien
        const mobileLinks = mobileMenu.querySelectorAll('a');
        mobileLinks.forEach(function(link) {
            if (!link.getAttribute('target')) {
                link.addEventListener('click', function() {
                    mobileMenu.style.display = 'none';
                });
            }
        });
    }
    
    // Gestion du redimensionnement
    window.addEventListener('resize', function() {
        if (window.innerWidth > 768 && mobileMenu) {
            mobileMenu.style.display = 'none';
        }
    });
});
</script>