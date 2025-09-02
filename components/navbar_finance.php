<?php
// S'assurer que la session est démarrée
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Récupérer le nom d'utilisateur depuis la session pour l'afficher dans le menu
$user_name = isset($_SESSION['user_name']) ? $_SESSION['user_name'] : 'Utilisateur';
$user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : '';

// Récupérer la photo de profil si elle existe
$profile_image = 'default-profile.png'; // Image par défaut

if (!empty($user_id)) {
    try {
        // Inclusion sécurisée du fichier de connexion
        $connection_file = __DIR__ . '/../database/connection.php';
        if (file_exists($connection_file)) {
            include_once $connection_file;

            // Vérifier que $pdo est bien défini
            if (isset($pdo) && $pdo instanceof PDO) {
                $stmt = $pdo->prepare("SELECT profile_image FROM users_exp WHERE id = :id");
                $stmt->bindParam(':id', $user_id);
                $stmt->execute();
                $result = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($result && !empty($result['profile_image'])) {
                    $profile_image = $result['profile_image'];
                }
            }
        }
    } catch (Exception $e) {
        error_log("Erreur navbar_finance: " . $e->getMessage());
        // Garder l'image par défaut en cas d'erreur
    }
}

// Obtenir le chemin complet relatif pour identifier la page active
$current_path = $_SERVER['PHP_SELF'];
$current_page = basename($_SERVER['PHP_SELF']);

// Fonction pour vérifier si un lien est actif
function isActiveLink($link_path, $current_path)
{
    // Normaliser les chemins pour la comparaison
    $link_path = str_replace('\\', '/', $link_path);
    $current_path = str_replace('\\', '/', $current_path);

    // Vérifier si le chemin correspond
    return strpos($current_path, $link_path) !== false;
}

// Configuration du base_url - VERSION CORRIGÉE
$base_url = ''; // Valeur par défaut

// Essayer de charger la configuration personnalisée
$config_file = __DIR__ . '/config.php';
if (file_exists($config_file)) {
    require_once $config_file;
    if (defined('PROJECT_ROOT') && !empty(PROJECT_ROOT)) {
        $base_url = PROJECT_ROOT;
    }
} else {
    // Le fallback est déjà défini ci-dessus
    error_log("Fichier config.php non trouvé, utilisation du fallback: " . $base_url);
}

// Récupération des données utilisateur pour l'affichage
$user = [
    'name' => $user_name,
    'profile_image' => $profile_image
];
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Service Finance - Navigation</title>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
   <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <style>
        /* Configuration Tailwind pour dark mode */
        .navbar-mobile-menu {
            transform: translateX(-100%);
            transition: transform 0.3s ease-in-out;
        }

        .navbar-mobile-menu.open {
            transform: translateX(0);
        }

        /* Responsiveness améliorée */
        @media (max-width: 768px) {
            .navbar-links {
                display: none;
            }

            .navbar-mobile-toggle {
                display: block;
            }
        }

        @media (min-width: 769px) {
            .navbar-links {
                display: flex;
            }

            .navbar-mobile-toggle {
                display: none;
            }

            .navbar-mobile-menu {
                display: none;
            }
        }
    </style>
</head>

<body>

    <!-- NAVBAR PRINCIPALE -->
    <nav class="bg-gray-800 shadow-lg relative z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">

                <!-- LOGO & BURGER MENU -->
                <div class="flex items-center">
                    <!-- Burger Menu (Mobile) -->
                    <button id="mobile-menu-toggle" class="navbar-mobile-toggle text-gray-300 hover:text-white p-2 rounded-md lg:hidden">
                        <span class="material-icons">menu</span>
                    </button>

                    <!-- Logo -->
                    <div class="flex-shrink-0 ml-2 lg:ml-0">
                        <a href="<?= $base_url ?>/User-Finance/dashboard.php">
                            <img class="h-8 w-auto" src="<?= $base_url ?>/public/logo.png" alt="DYM Logo">
                        </a>
                    </div>
                </div>

                <!-- NAVIGATION DESKTOP -->
                <div class="navbar-links hidden lg:flex items-center space-x-1">
                    <a href="<?= $base_url ?>/User-Finance/dashboard.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo ($current_page == 'dashboard.php' && strpos($current_path, 'User-Finance') !== false) ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">dashboard</span>
                        <span class="hidden xl:inline">Dashboard</span>
                    </a>

                    <a href="<?= $base_url ?>/User-Finance/views/expressions/index.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo isActiveLink('/User-Finance/views/expressions/', $current_path) ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">assignment</span>
                        <span class="hidden xl:inline">Expressions</span>
                    </a>

                    <a href="<?= $base_url ?>/User-Finance/views/besoins/index.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo isActiveLink('/User-Finance/views/besoins/', $current_path) ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">list_alt</span>
                        <span class="hidden xl:inline">Besoins</span>
                    </a>

                    <a href="<?= $base_url ?>/User-Finance/consulter_stock.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo ($current_page == 'consulter_stock.php' && strpos($current_path, 'User-Finance') !== false) ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">inventory</span>
                        <span class="hidden xl:inline">Stocks</span>
                    </a>

                    <a href="<?= $base_url ?>/User-Finance/statistics/index.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo (strpos($_SERVER['REQUEST_URI'], '/statistics/') !== false) ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">bar_chart</span>
                        <span class="hidden xl:inline">Stats</span>
                    </a>

                    <a href="<?= $base_url ?>/fournisseurs/fournisseurs.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo ($current_page == 'fournisseurs.php' || $current_page == 'supplier_details.php') ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">people_alt</span>
                        <span class="hidden xl:inline">Fournisseurs</span>
                    </a>

                    <a href="<?= $base_url ?>/User-Finance/fonds/dashboards.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo (strpos($_SERVER['REQUEST_URI'], '/fonds/') !== false) ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">account_balance_wallet</span>
                        <span class="hidden xl:inline">Appel de fonds</span>
                    </a>

                    <a href="<?= $base_url ?>/User-Finance/profile.php"
                        class="flex items-center px-3 py-2 rounded-md text-sm font-medium transition-colors duration-200 <?php echo ($current_page == 'profile.php') ? 'bg-gray-900 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                        <span class="material-icons text-sm mr-2">person</span>
                        <span class="hidden xl:inline">Profil</span>
                    </a>
                </div>

                <!-- ACTIONS DROITE -->
                <div class="flex items-center space-x-4">
                    <!-- PROFIL -->
                    <div class="relative">
                        <button id="profile-btn" class="flex items-center space-x-2 p-1 rounded-full hover:bg-gray-700 transition-colors duration-200">
                            <img class="h-8 w-8 rounded-full object-cover border-2 border-gray-600"
                                src="<?= $base_url ?>/uploads/<?php echo htmlspecialchars($profile_image); ?>"
                                alt="Photo de profil">
                            <span class="hidden sm:block text-gray-300 text-sm">
                                <?php echo htmlspecialchars($user_name); ?>
                            </span>
                            <span class="material-icons text-gray-300 text-sm">expand_more</span>
                        </button>

                        <!-- Dropdown Profil -->
                        <div id="profile-dropdown" class="hidden absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl border border-gray-200 overflow-hidden z-50">
                            <div class="py-1">
                                <a href="<?= $base_url ?>/User-Finance/profile.php"
                                    class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 transition-colors duration-200">
                                    <span class="material-icons text-sm mr-2 align-middle">person</span>
                                    Mon Profil
                                </a>
                                <div class="border-t border-gray-100"></div>
                                <a href="<?= $base_url ?>/logout.php"
                                    class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50 transition-colors duration-200">
                                    <span class="material-icons text-sm mr-2 align-middle">logout</span>
                                    Déconnexion
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </nav>

    <!-- MENU MOBILE -->
    <div id="mobile-menu" class="navbar-mobile-menu fixed inset-y-0 left-0 w-64 bg-gray-900 shadow-lg z-40 lg:hidden">
        <div class="flex flex-col h-full">
            <!-- Header Mobile -->
            <div class="flex items-center justify-between p-4 border-b border-gray-700">
                <img class="h-8 w-auto" src="<?= $base_url ?>/public/logo.png" alt="DYM Logo">
                <button id="mobile-menu-close" class="text-gray-300 hover:text-white">
                    <span class="material-icons">close</span>
                </button>
            </div>

            <!-- Navigation Mobile -->
            <div class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
                <a href="<?= $base_url ?>/User-Finance/dashboard.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo ($current_page == 'dashboard.php' && strpos($current_path, 'User-Finance') !== false) ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">dashboard</span>
                    Dashboard
                </a>

                <a href="<?= $base_url ?>/User-Finance/views/expressions/index.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo isActiveLink('/User-Finance/views/expressions/', $current_path) ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">assignment</span>
                    Expression de besoin
                </a>

                <a href="<?= $base_url ?>/User-Finance/views/besoins/index.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo isActiveLink('/User-Finance/views/besoins/', $current_path) ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">list_alt</span>
                    Tous les besoins système
                </a>

                <a href="<?= $base_url ?>/User-Finance/consulter_stock.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo ($current_page == 'consulter_stock.php' && strpos($current_path, 'User-Finance') !== false) ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">inventory</span>
                    Niveau des stocks
                </a>

                <a href="<?= $base_url ?>/User-Finance/statistics/index.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo (strpos($_SERVER['REQUEST_URI'], '/statistics/') !== false) ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">bar_chart</span>
                    Statistiques des achats
                </a>

                <a href="<?= $base_url ?>/fournisseurs/fournisseurs.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo ($current_page == 'fournisseurs.php' || $current_page == 'supplier_details.php') ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">people_alt</span>
                    Fournisseurs
                </a>

                <a href="<?= $base_url ?>/User-Finance/fonds/dashboards.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo (strpos($_SERVER['REQUEST_URI'], '/fonds/') !== false) ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">account_balance_wallet</span>
                    Appel de fonds
                </a>

                <a href="<?= $base_url ?>/User-Finance/profile.php"
                    class="flex items-center px-3 py-2 rounded-md text-base font-medium transition-colors duration-200 <?php echo ($current_page == 'profile.php') ? 'bg-gray-800 text-white' : 'text-gray-300 hover:bg-gray-700 hover:text-white'; ?>">
                    <span class="material-icons text-lg mr-3">person</span>
                    Profil
                </a>
            </div>

            <!-- Profile Mobile -->
            <div class="border-t border-gray-700 p-4">
                <div class="flex items-center space-x-3 mb-3">
                    <img class="h-10 w-10 rounded-full object-cover"
                        src="<?= $base_url ?>/uploads/<?php echo htmlspecialchars($profile_image); ?>"
                        alt="Photo de profil">
                    <div class="flex-1">
                        <p class="text-white text-sm font-medium">
                            <?php echo htmlspecialchars($user_name); ?>
                        </p>
                        <p class="text-gray-400 text-xs">Service Finance</p>
                    </div>
                </div>

                <a href="<?= $base_url ?>/logout.php"
                    class="flex items-center justify-center w-full px-3 py-2 bg-red-600 hover:bg-red-700 text-white rounded-md text-sm font-medium transition-colors duration-200">
                    <span class="material-icons text-sm mr-2">logout</span>
                    Déconnexion
                </a>
            </div>
        </div>
    </div>

    <!-- Overlay pour mobile -->
    <div id="mobile-overlay" class="hidden fixed inset-0 bg-black bg-opacity-50 z-30 lg:hidden"></div>

    <!-- SCRIPTS -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Éléments principaux
            const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
            const mobileMenuClose = document.getElementById('mobile-menu-close');
            const mobileMenu = document.getElementById('mobile-menu');
            const mobileOverlay = document.getElementById('mobile-overlay');
            const profileBtn = document.getElementById('profile-btn');
            const profileDropdown = document.getElementById('profile-dropdown');

            // === MENU MOBILE ===
            function openMobileMenu() {
                mobileMenu.classList.add('open');
                mobileOverlay.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }

            function closeMobileMenu() {
                mobileMenu.classList.remove('open');
                mobileOverlay.classList.add('hidden');
                document.body.style.overflow = '';
            }

            function toggleMobileMenu() {
                if (mobileMenu.classList.contains('open')) {
                    closeMobileMenu();
                } else {
                    openMobileMenu();
                }
            }

            if (mobileMenuToggle) {
                mobileMenuToggle.addEventListener('click', toggleMobileMenu);
            }

            if (mobileMenuClose) {
                mobileMenuClose.addEventListener('click', closeMobileMenu);
            }

            if (mobileOverlay) {
                mobileOverlay.addEventListener('click', closeMobileMenu);
            }

            // === PROFIL ===
            if (profileBtn && profileDropdown) {
                profileBtn.addEventListener('click', function(e) {
                    e.stopPropagation();
                    profileDropdown.classList.toggle('hidden');
                });
            }

            // === FERMETURE GLOBALE ===
            document.addEventListener('click', function(event) {
                // Fermer le dropdown profil si clic à l'extérieur
                if (profileDropdown && !profileBtn.contains(event.target) && !profileDropdown.contains(event.target)) {
                    profileDropdown.classList.add('hidden');
                }
            });

            // === GESTION RESPONSIVE ===
            function handleResize() {
                if (window.innerWidth >= 1024) {
                    // Desktop : fermer le menu mobile
                    closeMobileMenu();
                }
            }

            window.addEventListener('resize', handleResize);

            // === KEYBOARD NAVIGATION ===
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    // Fermer tous les dropdowns et menus
                    if (profileDropdown) profileDropdown.classList.add('hidden');
                    closeMobileMenu();
                }
            });
        });
    </script>

</body>

</html>