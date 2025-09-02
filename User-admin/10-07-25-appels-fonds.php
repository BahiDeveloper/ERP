<?php
// appels-fonds-dg.php - Interface Directeur Général avec Dashboard KPI - Version Responsive
session_start();

// Vérification des droits d'accès
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    header('Location: ../auth/login.php');
    exit;
}

require_once '../database/connection.php';

// Récupération des informations utilisateur
$user_id = $_SESSION['user_id'];
$user_query = "SELECT name, email FROM users_exp WHERE id = ?";
$user_stmt = $pdo->prepare($user_query);
$user_stmt->execute([$user_id]);
$user_info = $user_stmt->fetch(PDO::FETCH_ASSOC);

$page_title = "Interface Directeur Général - Validation Effective";
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
    <title><?= $page_title ?> | DYM Fonds</title>
    
    <!-- Préchargement des polices critiques -->
    <link rel="preload" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" as="style">
    <link rel="preload" href="https://fonts.googleapis.com/icon?family=Material+Icons" as="style">
    
    <!-- CSS Framework et Icônes -->
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">
    
    <!-- SweetAlert2 -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.css">

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #334155;
        }

        .main-container {
            background-color: #f8fafc;
            min-height: 100vh;
        }

        /* ===== STYLES DE BASE ===== */
        
        .header-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            max-width: 7xl;
            margin: 0 auto;
        }

        .header-title {
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
        }

        .user-info {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.875rem;
            text-align: right;
        }

        .nav-container {
            background-color: white;
            border-radius: 12px;
            margin: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .nav-content {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 1rem;
        }

        .filter-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background-color: #f1f5f9;
            color: #64748b;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            flex: 1;
            justify-content: center;
            min-width: 140px;
        }

        .filter-btn:hover {
            background-color: #e2e8f0;
            color: #475569;
            transform: translateY(-1px);
        }

        .filter-btn.active {
            background-color: #3b82f6;
            color: white;
            box-shadow: 0 4px 8px rgba(59, 130, 246, 0.3);
        }

        .stats-container {
            display: grid;
            gap: 1.5rem;
            margin: 1rem;
            grid-template-columns: repeat(4, 1fr);
        }

        .stats-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 12px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .stats-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 25px -5px rgba(0, 0, 0, 0.1);
        }

        .table-container {
            background-color: white;
            border-radius: 12px;
            margin: 1rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .table-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #1e293b;
        }

        /* Status badges */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
        }

        .status-en_attente {
            background-color: #fef3c7;
            color: #d97706;
        }

        .status-valide {
            background-color: #d1fae5;
            color: #059669;
        }

        .status-valide_effectif {
            background-color: #dcfce7;
            color: #16a34a;
        }

        .status-partiellement_valide {
            background-color: #dbeafe;
            color: #2563eb;
        }

        .status-rejete,
        .status-rejet_effectif {
            background-color: #fecaca;
            color: #dc2626;
        }

        /* Boutons */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-primary {
            background-color: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background-color: #2563eb;
            transform: translateY(-1px);
        }

        .btn-success {
            background-color: #10b981;
            color: white;
        }

        .btn-success:hover {
            background-color: #059669;
            transform: translateY(-1px);
        }

        .btn-warning {
            background-color: #f59e0b;
            color: white;
        }

        .btn-warning:hover {
            background-color: #d97706;
            transform: translateY(-1px);
        }

        .btn-danger {
            background-color: #ef4444;
            color: white;
        }

        .btn-danger:hover {
            background-color: #dc2626;
            transform: translateY(-1px);
        }

        /* Progress bar */
        .progress-bar {
            width: 100%;
            height: 6px;
            background-color: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #3b82f6 0%, #10b981 100%);
            transition: width 0.3s ease;
        }

        /* Menu mobile hamburger */
        .mobile-menu-button {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Responsive utilities */
        .responsive-hide-mobile {
            display: block;
        }

        .responsive-show-mobile {
            display: none;
        }
    </style>
    
    <!-- CSS Responsive personnalisé -->
    <style>
        /* Inclure ici le CSS responsive de l'artefact précédent */
        /* OU créer un fichier séparé dg-responsive.css */
        
        /* Mobile styles intégrés */
        @media (max-width: 767px) {
            .mobile-menu-button {
                display: block;
            }
            
            .header-content {
                flex-direction: column;
                gap: 0.5rem;
                padding: 0.75rem;
            }
            
            .header-title {
                font-size: 1.125rem;
                text-align: center;
            }
            
            .nav-content {
                flex-direction: column;
                gap: 0.5rem;
                padding: 0.75rem;
            }
            
            .filter-btn {
                padding: 0.5rem 0.75rem;
                font-size: 0.75rem;
                min-width: auto;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 0.75rem;
                margin: 0.5rem;
            }
            
            .stats-card {
                padding: 1rem;
            }
            
            .table-container {
                margin: 0.5rem;
            }
            
            .table-header {
                padding: 1rem;
            }
            
            .table-title {
                font-size: 1rem;
            }
            
            .btn {
                padding: 0.375rem 0.75rem;
                font-size: 0.75rem;
            }
            
            .responsive-hide-mobile {
                display: none;
            }
            
            .responsive-show-mobile {
                display: block;
            }
        }
        
        @media (min-width: 768px) and (max-width: 1023px) {
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
        }
    </style>
</head>

<body>
    <div class="main-container">
        <!-- ===== NAVBAR ADMIN ===== -->
        <?php include_once '../components/navbar_admin.php'; ?>
        
        <!-- ===== HEADER SIMPLE ===== -->
        <div class="bg-white shadow-sm rounded-lg mx-4 mt-4 mb-4 p-4 flex justify-between items-center">
            <button class="validate-btn">Interface Directeur Général</button>
            
            <div class="responsive-hide-mobile text-right text-sm text-gray-600">
                <div class="font-medium"><?= htmlspecialchars($user_info['name'] ?? 'DG') ?></div>
                <div class="text-xs"><?= htmlspecialchars($user_info['email'] ?? '') ?></div>
                <div class="text-xs text-blue-600">Validation Effective AF</div>
            </div>
        </div>

        <!-- ===== NAVIGATION AVEC FILTRES ===== -->
        <nav class="nav-container">
            <div class="nav-content">
                <button class="filter-btn active" data-filter="a_valider">
                    <span class="material-icons text-sm">pending_actions</span>
                    <span>À valider DG</span>
                </button>
                
                <button class="filter-btn" data-filter="valides_dg">
                    <span class="material-icons text-sm">verified</span>
                    <span>Validés DG</span>
                </button>
                
                <button class="filter-btn" data-filter="partiellement_valides">
                    <span class="material-icons text-sm">autorenew</span>
                    <span>En cours</span>
                </button>
                
                <button class="filter-btn" data-filter="rejetes_dg">
                    <span class="material-icons text-sm">cancel</span>
                    <span>Rejetés DG</span>
                </button>
                
                <button class="filter-btn" data-filter="tous">
                    <span class="material-icons text-sm">list</span>
                    <span>Tous</span>
                </button>
                
                <button class="btn btn-primary ml-auto" id="refresh-data">
                    <span class="material-icons text-sm">refresh</span>
                    <span class="responsive-hide-mobile">Actualiser</span>
                </button>
            </div>
        </nav>

        <!-- ===== DASHBOARD KPI RESPONSIVE ===== -->
        <section class="stats-container" id="stats-container">
            <!-- Skeleton loader pendant le chargement -->
            <div class="stats-card animate-pulse">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
            <div class="stats-card animate-pulse">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
            <div class="stats-card animate-pulse responsive-hide-mobile">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
            <div class="stats-card animate-pulse responsive-hide-mobile">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
        </section>

        <!-- ===== TABLEAU DES APPELS DE FONDS / LISTE MOBILE ===== -->
        <section class="table-container">
            <div class="table-header">
                <h2 class="table-title">Appels de Fonds - Validation Effective</h2>
                <p class="text-sm text-gray-600 mt-1">
                    Gestion des validations effectives des appels de fonds validés par Finance
                </p>
            </div>
            
            <div class="p-6">
                <!-- Tableau pour desktop/tablette -->
                <table id="appels-table" class="display responsive nowrap w-full responsive-hide-mobile">
                    <thead>
                        <tr>
                            <th>Code AF</th>
                            <th>Détails</th>
                            <th>Montants</th>
                            <th class="responsive-hide-mobile">Statut Finance</th>
                            <th class="responsive-hide-mobile">Statut DG</th>
                            <th class="responsive-hide-mobile">Progression</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- Les données seront chargées dynamiquement -->
                    </tbody>
                </table>
                
                <!-- Liste mobile -->
                <div id="mobile-appels-list" class="responsive-show-mobile space-y-3">
                    <!-- Skeleton loader pendant le chargement -->
                    <div class="text-center text-gray-500 py-8">
                        <div class="animate-spin inline-block w-6 h-6 border-2 border-blue-500 border-t-transparent rounded-full"></div>
                        <p class="mt-2 text-sm">Chargement des appels...</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== CONTENEUR MODAL ===== -->
        <div id="modal-container" class="hidden"></div>
    </div>

    <!-- ===== SCRIPTS ===== -->
    
    <!-- jQuery et DataTables -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
    
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.7.32/dist/sweetalert2.min.js"></script>
    
    <!-- Variables globales pour JavaScript -->
    <script>
        window.currentUserId = <?= json_encode($user_id) ?>;
        window.currentUserName = <?= json_encode($user_info['name'] ?? 'DG') ?>;
        window.currentUserType = 'admin';
    </script>
    
    <!-- Manager Interface DG - utiliser le nouveau fichier JavaScript corrigé -->
    <script src="js/dg_interface_manager.js">
        // Le code JavaScript sera chargé depuis l'artefact dg_interface_manager_fixed
        // Ou inclure directement le contenu du fichier JavaScript corrigé
    </script>

    <script>
        // ===== SCRIPTS SPÉCIFIQUES PAGE =====
        
        document.addEventListener('DOMContentLoaded', function() {
            // Configuration responsive
            const adjustForDevice = () => {
                const isMobile = window.innerWidth <= 768;
                const isTablet = window.innerWidth <= 1024;
                
                // Ajuster la navigation
                const navContent = document.querySelector('.nav-content');
                if (navContent && isMobile) {
                    navContent.style.flexDirection = 'column';
                } else if (navContent) {
                    navContent.style.flexDirection = 'row';
                }
                
                // Ajuster les SweetAlert
                if (window.Swal) {
                    Swal.mixin({
                        customClass: {
                            popup: isMobile ? 'swal2-mobile' : ''
                        }
                    });
                }
            };
            
            // Gestion du menu mobile
            const mobileMenuButton = document.getElementById('mobile-menu-button');
            const mobileMenu = document.getElementById('mobile-menu');
            
            if (mobileMenuButton && mobileMenu) {
                mobileMenuButton.addEventListener('click', function() {
                    mobileMenu.classList.toggle('hidden');
                });
                
                // Fermer le menu au clic en dehors
                document.addEventListener('click', function(e) {
                    if (!mobileMenuButton.contains(e.target) && !mobileMenu.contains(e.target)) {
                        mobileMenu.classList.add('hidden');
                    }
                });
            }
            
            // Optimisations pour le tactile
            if ('ontouchstart' in window) {
                document.body.classList.add('touch-device');
                
                // Améliorer l'expérience tactile
                const interactiveElements = document.querySelectorAll('.btn, .filter-btn, .stats-card');
                interactiveElements.forEach(element => {
                    element.style.webkitTapHighlightColor = 'transparent';
                    element.style.touchAction = 'manipulation';
                });
            }
            
            // Gestion des événements resize
            let resizeTimeout;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimeout);
                resizeTimeout = setTimeout(adjustForDevice, 250);
            });
            
            // Gestion de l'orientation
            window.addEventListener('orientationchange', function() {
                setTimeout(adjustForDevice, 100);
            });
            
            // Configuration initiale
            adjustForDevice();
            
            // Performance monitoring
            if ('connection' in navigator) {
                const connection = navigator.connection;
                if (connection.effectiveType === 'slow-2g' || connection.effectiveType === '2g') {
                    console.warn('Connexion lente détectée - Mode optimisé');
                    document.body.classList.add('slow-connection');
                }
            }
            
            console.log('🚀 Interface DG responsive initialisée');
        });
        
        // ===== GESTION DES ERREURS GLOBALES =====
        
        window.addEventListener('error', function(e) {
            console.error('Erreur JavaScript:', e.error);
            
            if (window.Swal) {
                Swal.fire({
                    icon: 'error',
                    title: 'Erreur système',
                    text: 'Une erreur s\'est produite. Veuillez actualiser la page.',
                    showConfirmButton: true,
                    confirmButtonText: 'Actualiser',
                    allowOutsideClick: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.reload();
                    }
                });
            }
        });
        
        // Gestion des promesses rejetées
        window.addEventListener('unhandledrejection', function(event) {
            console.error('Promesse rejetée:', event.reason);
            event.preventDefault();
        });
    </script>
</body>
</html>