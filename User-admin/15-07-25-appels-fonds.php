<?php
// appels-fonds-dg.php - Interface Directeur Général avec Dashboard KPI - Version Responsive Complète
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes, maximum-scale=2.0">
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
        /* ===== CSS RESPONSIVE OPTIMISÉ POUR INTERFACE DG ===== */

        /* Variables CSS pour une meilleure maintenance */
        :root {
            --primary-blue: #3b82f6;
            --primary-green: #10b981;
            --primary-orange: #f59e0b;
            --primary-red: #ef4444;
            --gray-50: #f8fafc;
            --gray-100: #f1f5f9;
            --gray-600: #64748b;
            --gray-800: #1e293b;
            --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            --border-radius: 8px;
            --border-radius-lg: 12px;
            --transition: all 0.2s ease;
        }

        /* Reset et base */
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            color: #334155;
            overflow-x: hidden;
        }

        /* ===== CONTENEUR PRINCIPAL ===== */
        .main-container {
            background-color: var(--gray-50);
            min-height: 100vh;
            width: 100%;
            max-width: 100vw;
        }

        /* ===== HEADER RESPONSIVE ===== */
        .header-container {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: var(--shadow-md);
            position: sticky;
            top: 0;
            z-index: 40;
            transition: transform 0.3s ease;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            max-width: 100%;
            margin: 0 auto;
            gap: 1rem;
        }

        .header-title {
            color: white;
            font-size: 1.5rem;
            font-weight: 600;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .user-info {
            color: rgba(255, 255, 255, 0.9);
            font-size: 0.875rem;
            text-align: right;
            min-width: 0;
            flex-shrink: 1;
        }

        /* ===== NAVIGATION RESPONSIVE ===== */
        .nav-container {
            background-color: white;
            border-radius: var(--border-radius-lg);
            margin: 1rem;
            box-shadow: var(--shadow-md);
            overflow: hidden;
        }

        .nav-content {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            padding: 1rem;
            justify-content: center;
            align-items: center;
        }

        .filter-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1rem;
            background-color: var(--gray-100);
            color: var(--gray-600);
            border: none;
            border-radius: var(--border-radius);
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: var(--transition);
            text-decoration: none;
            flex: 1 1 auto;
            justify-content: center;
            min-width: 120px;
            white-space: nowrap;
            min-height: 44px;
        }

        .filter-btn:hover {
            background-color: #e2e8f0;
            color: #475569;
            transform: translateY(-1px);
        }

        .filter-btn.active {
            background-color: var(--primary-blue);
            color: white;
            box-shadow: 0 4px 8px rgba(59, 130, 246, 0.3);
        }

        /* ===== CARTES STATISTIQUES RESPONSIVE ===== */
        .stats-container {
            display: grid;
            gap: 1.5rem;
            margin: 1rem;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            max-width: 100%;
        }

        .stats-card,
        .stats-card-mobile {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: var(--border-radius-lg);
            padding: 1.5rem;
            box-shadow: var(--shadow-md);
            border: 1px solid rgba(255, 255, 255, 0.2);
            transition: all 0.3s ease;
            cursor: pointer;
            width: 100%;
            min-height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .stats-card:hover,
        .stats-card-mobile:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-lg);
        }

        /* ===== TABLEAU RESPONSIVE AMÉLIORÉ ===== */
        .table-container {
            background-color: white;
            border-radius: var(--border-radius-lg);
            margin: 1rem;
            box-shadow: var(--shadow-md);
            overflow: hidden;
            width: calc(100% - 2rem);
            max-width: calc(100vw - 2rem);
        }

        .table-header {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 1.5rem;
            border-bottom: 1px solid #e2e8f0;
        }

        .table-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--gray-800);
            margin: 0;
        }

        /* Conteneur du tableau avec scroll horizontal */
        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            overflow-y: visible;
            -webkit-overflow-scrolling: touch;
            position: relative;
        }

        /* Table de base */
        #appels-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.875rem;
            background-color: white;
            min-width: 800px;
        }

        #appels-table th,
        #appels-table td {
            padding: 0.75rem 0.5rem;
            text-align: left;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            word-wrap: break-word;
            max-width: 200px;
        }

        #appels-table th {
            background-color: var(--gray-50);
            font-weight: 600;
            color: var(--gray-800);
            position: sticky;
            top: 0;
            z-index: 10;
            white-space: nowrap;
        }

        #appels-table tbody tr {
            transition: var(--transition);
        }

        #appels-table tbody tr:hover {
            background-color: rgba(59, 130, 246, 0.05);
        }

        /* Colonnes spécifiques */
        #appels-table .code-column {
            min-width: 120px;
            font-family: 'Monaco', 'Consolas', monospace;
            font-size: 0.75rem;
        }

        #appels-table .details-column {
            min-width: 250px;
            max-width: 300px;
        }

        #appels-table .amount-column {
            min-width: 120px;
            text-align: right;
        }

        #appels-table .status-column {
            min-width: 100px;
            text-align: center;
        }

        #appels-table .actions-column {
            min-width: 150px;
            text-align: center;
            white-space: nowrap;
        }

        /* ===== LISTE MOBILE OPTIMISÉE ===== */
        #mobile-appels-list {
            padding: 1rem;
            max-width: 100%;
        }

        .mobile-appel-card {
            background: white;
            border-radius: var(--border-radius);
            box-shadow: var(--shadow-sm);
            border: 1px solid #e2e8f0;
            overflow: hidden;
            margin-bottom: 1rem;
            transition: var(--transition);
        }

        .mobile-appel-card:hover {
            box-shadow: var(--shadow-md);
            transform: translateY(-1px);
        }

        .mobile-appel-header {
            padding: 1rem;
            cursor: pointer;
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        }

        .mobile-appel-content {
            padding: 0 1rem 1rem 1rem;
        }

        /* ===== STATUS BADGES ===== */
        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.25rem 0.5rem;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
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

        /* ===== BOUTONS RESPONSIVE ===== */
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
            transition: var(--transition);
            text-decoration: none;
            white-space: nowrap;
            min-height: 36px;
            justify-content: center;
        }

        .btn-primary {
            background-color: var(--primary-blue);
            color: white;
        }

        .btn-primary:hover {
            background-color: #2563eb;
            transform: translateY(-1px);
        }

        .btn-success {
            background-color: var(--primary-green);
            color: white;
        }

        .btn-success:hover {
            background-color: #059669;
            transform: translateY(-1px);
        }

        .btn-warning {
            background-color: var(--primary-orange);
            color: white;
        }

        .btn-warning:hover {
            background-color: #d97706;
            transform: translateY(-1px);
        }

        .btn-danger {
            background-color: var(--primary-red);
            color: white;
        }

        .btn-danger:hover {
            background-color: #dc2626;
            transform: translateY(-1px);
        }

        .validate-btn {
            background: linear-gradient(135deg, var(--primary-blue) 0%, var(--primary-green) 100%);
            color: white;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: var(--border-radius);
            font-weight: 600;
            font-size: 1.1rem;
            cursor: pointer;
            transition: var(--transition);
        }

        .validate-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        /* ===== PROGRESS BAR ===== */
        .progress-bar {
            width: 100%;
            height: 6px;
            background-color: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, var(--primary-blue) 0%, var(--primary-green) 100%);
            transition: width 0.3s ease;
        }

        /* ===== UTILITAIRES RESPONSIVE ===== */
        .responsive-hide-mobile {
            display: block;
        }

        .responsive-show-mobile {
            display: none;
        }

        .text-truncate {
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* ===== SCROLL INDICATOR ===== */
        .scroll-indicator {
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            background: rgba(59, 130, 246, 0.9);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 12px 12px 0 0;
            font-size: 0.75rem;
            z-index: 10;
            transition: opacity 0.3s ease;
            pointer-events: none;
            animation: pulse 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { opacity: 0.8; }
            50% { opacity: 1; }
        }

        /* ===== LOADING SKELETON ===== */
        .loading-skeleton {
            background: linear-gradient(90deg, #f0f0f0 25%, transparent 37%, #f0f0f0 63%);
            background-size: 400% 100%;
            animation: loading 1.4s ease infinite;
        }

        @keyframes loading {
            0% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }

        /* ===== BREAKPOINTS RESPONSIVE ===== */

        /* Très petits écrans (< 480px) */
        @media (max-width: 479px) {
            .main-container {
                padding: 0;
            }
            
            .header-content {
                flex-direction: column;
                gap: 0.5rem;
                padding: 0.75rem 0.5rem;
            }
            
            .header-title {
                font-size: 1rem;
                text-align: center;
            }
            
            .user-info {
                font-size: 0.75rem;
                text-align: center;
            }
            
            .nav-container,
            .table-container {
                margin: 0.5rem;
                border-radius: var(--border-radius);
            }
            
            .nav-content {
                flex-direction: column;
                gap: 0.5rem;
                padding: 0.75rem;
            }
            
            .filter-btn {
                width: 100%;
                min-width: auto;
                padding: 0.5rem;
                font-size: 0.75rem;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 0.75rem;
                margin: 0.5rem;
            }
            
            .stats-card,
            .stats-card-mobile {
                padding: 1rem;
                min-height: 100px;
            }
            
            .table-header {
                padding: 1rem 0.75rem;
            }
            
            .table-title {
                font-size: 1rem;
            }
            
            .btn {
                padding: 0.375rem 0.75rem;
                font-size: 0.75rem;
                min-height: 32px;
            }
            
            .validate-btn {
                padding: 0.5rem 1rem;
                font-size: 0.9rem;
            }
            
            .responsive-hide-mobile {
                display: none !important;
            }
            
            .responsive-show-mobile {
                display: block !important;
            }
        }

        /* Mobiles (480px - 767px) */
        @media (min-width: 480px) and (max-width: 767px) {
            .header-content {
                padding: 1rem 0.75rem;
            }
            
            .header-title {
                font-size: 1.125rem;
            }
            
            .nav-content {
                flex-direction: column;
                gap: 0.5rem;
                padding: 1rem 0.75rem;
            }
            
            .filter-btn {
                width: 100%;
                min-width: auto;
                justify-content: center;
            }
            
            .stats-container {
                grid-template-columns: 1fr;
                gap: 1rem;
                margin: 0.75rem;
            }
            
            .table-container {
                margin: 0.75rem;
            }
            
            .responsive-hide-mobile {
                display: none !important;
            }
            
            .responsive-show-mobile {
                display: block !important;
            }
        }

        /* Tablettes portrait (768px - 1023px) */
        @media (min-width: 768px) and (max-width: 1023px) {
            .header-content {
                padding: 1rem;
            }
            
            .nav-content {
                flex-wrap: wrap;
                justify-content: center;
            }
            
            .filter-btn {
                flex: 0 1 auto;
                min-width: 140px;
            }
            
            .stats-container {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            
            #appels-table {
                min-width: 700px;
            }
            
            #appels-table th,
            #appels-table td {
                padding: 0.5rem 0.375rem;
                font-size: 0.8rem;
            }
        }

        /* Tablettes paysage (1024px - 1199px) */
        @media (min-width: 1024px) and (max-width: 1199px) {
            .stats-container {
                grid-template-columns: repeat(3, 1fr);
                gap: 1.25rem;
            }
            
            .nav-content {
                justify-content: flex-start;
            }
            
            .filter-btn {
                flex: 0 1 auto;
                min-width: 140px;
            }
            
            #appels-table {
                min-width: 900px;
            }
        }

        /* Desktop (1200px - 1599px) */
        @media (min-width: 1200px) and (max-width: 1599px) {
            .main-container {
                max-width: 1400px;
                margin: 0 auto;
            }
            
            .stats-container {
                grid-template-columns: repeat(4, 1fr);
                gap: 1.5rem;
            }
            
            .nav-content {
                justify-content: flex-start;
            }
            
            .filter-btn {
                flex: 0 1 auto;
            }
            
            #appels-table {
                min-width: 1000px;
            }
        }

        /* Grands écrans (≥ 1600px) */
        @media (min-width: 1600px) {
            .main-container {
                max-width: 1600px;
                margin: 0 auto;
            }
            
            .stats-container {
                grid-template-columns: repeat(4, 1fr);
                gap: 2rem;
                max-width: 1400px;
                margin: 1.5rem auto;
            }
            
            .table-container {
                max-width: 1400px;
                margin: 1.5rem auto;
            }
            
            .nav-container {
                max-width: 1400px;
                margin: 1.5rem auto;
            }
        }

        /* ===== OPTIMISATIONS POUR APPAREILS TACTILES ===== */
        @media (hover: none) and (pointer: coarse) {
            .btn,
            .filter-btn,
            .stats-card,
            .stats-card-mobile {
                -webkit-tap-highlight-color: transparent;
                touch-action: manipulation;
                min-height: 44px;
                min-width: 44px;
            }
            
            .btn:active,
            .filter-btn:active {
                transform: scale(0.98);
            }
            
            .stats-card:active,
            .stats-card-mobile:active {
                transform: scale(0.98);
            }
        }

        /* ===== AMÉLIORATIONS D'ACCESSIBILITÉ ===== */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
            }
        }

        /* ===== SCROLL CUSTOM ===== */
        .table-wrapper::-webkit-scrollbar {
            height: 8px;
        }

        .table-wrapper::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 4px;
        }

        .table-wrapper::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }

        .table-wrapper::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* ===== CLASSES UTILITAIRES ===== */
        .w-full { width: 100%; }
        .h-full { height: 100%; }
        .flex { display: flex; }
        .flex-col { flex-direction: column; }
        .items-center { align-items: center; }
        .justify-center { justify-content: center; }
        .justify-between { justify-content: space-between; }
        .gap-1 { gap: 0.25rem; }
        .gap-2 { gap: 0.5rem; }
        .gap-3 { gap: 0.75rem; }
        .gap-4 { gap: 1rem; }
        .p-2 { padding: 0.5rem; }
        .p-3 { padding: 0.75rem; }
        .p-4 { padding: 1rem; }
        .m-2 { margin: 0.5rem; }
        .m-3 { margin: 0.75rem; }
        .m-4 { margin: 1rem; }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .font-medium { font-weight: 500; }
        .rounded { border-radius: var(--border-radius); }
        .rounded-lg { border-radius: var(--border-radius-lg); }
        .shadow-sm { box-shadow: var(--shadow-sm); }
        .shadow-md { box-shadow: var(--shadow-md); }
        .shadow-lg { box-shadow: var(--shadow-lg); }
    </style>
</head>

<body>
    <div class="main-container">
        <!-- ===== NAVBAR ADMIN ===== -->
        <?php include_once '../components/navbar_admin.php'; ?>
        
        <!-- ===== HEADER RESPONSIVE ===== -->
        <div class="header-container">
            <div class="header-content">
                <button class="validate-btn">Interface Directeur Général</button>
                
                <div class="user-info responsive-hide-mobile">
                    <div class="font-medium"><?= htmlspecialchars($user_info['name'] ?? 'DG') ?></div>
                    <div class="text-xs"><?= htmlspecialchars($user_info['email'] ?? '') ?></div>
                    <div class="text-xs text-blue-200">Validation Effective AF</div>
                </div>
            </div>
        </div>

        <!-- ===== NAVIGATION AVEC FILTRES RESPONSIVE ===== -->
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
                
                <button class="btn btn-primary" id="refresh-data">
                    <span class="material-icons text-sm">refresh</span>
                    <span class="responsive-hide-mobile">Actualiser</span>
                </button>
            </div>
        </nav>

        <!-- ===== DASHBOARD KPI RESPONSIVE ===== -->
        <section class="stats-container" id="stats-container">
            <!-- Skeleton loader pendant le chargement -->
            <div class="stats-card loading-skeleton">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
            <div class="stats-card loading-skeleton">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
            <div class="stats-card loading-skeleton responsive-hide-mobile">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
            <div class="stats-card loading-skeleton responsive-hide-mobile">
                <div class="h-4 bg-gray-200 rounded w-3/4 mb-2"></div>
                <div class="h-8 bg-gray-200 rounded w-1/2 mb-2"></div>
                <div class="h-3 bg-gray-200 rounded w-full"></div>
            </div>
        </section>

        <!-- ===== TABLEAU RESPONSIVE / LISTE MOBILE ===== -->
        <section class="table-container">
            <div class="table-header">
                <h2 class="table-title">Appels de Fonds - Validation Effective</h2>
                <p class="text-sm text-gray-600 mt-1">
                    Gestion des validations effectives des appels de fonds validés par Finance
                </p>
            </div>
            
            <div class="p-6">
                <!-- Tableau pour desktop/tablette avec wrapper responsive -->
                <div class="table-wrapper responsive-hide-mobile">
                    <table id="appels-table" class="display responsive nowrap w-full">    
                        <thead>
                            <!-- En-têtes par défaut -->
                            <tr>
                                <th class="code-column">Code AF</th>
                                <th class="details-column">Détails</th>
                                <th class="amount-column">Montants</th>
                                <th class="status-column">Statut Finance</th>
                                <th class="status-column">Statut DG</th>
                                <th class="status-column">Progression</th>
                                <th class="actions-column">Actions</th>
                            </tr>

                            <!-- En-têtes pour éléments rejetés -->
                            <!-- <tr id="rejected-headers" style="display: none;">
                                <th class="code-column">Code AF</th>
                                <th class="details-column">Désignation (élément)</th>
                                <th class="amount-column">Montant rejeté</th>
                                <th class="details-column">Motif de rejet</th>
                                <th class="actions-column">Actions</th>
                            </tr> -->
                        </thead>
                        <tbody>
                            <!-- Les données seront chargées dynamiquement -->
                        </tbody>
                    </table>
                </div>
                
                <!-- Liste mobile optimisée -->
                <div id="mobile-appels-list" class="responsive-show-mobile">
                    <div class="text-center text-gray-500 py-8">
                        <div class="animate-spin inline-block w-6 h-6 border-2 border-blue-500 border-t-transparent rounded-full"></div>
                        <p class="mt-2 text-sm">Chargement des appels...</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- ===== CONTENEUR MODAL RESPONSIVE ===== -->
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
    
    <!-- Manager Interface DG - Version responsive complète -->
    <script src="js/dg_interface_manager.js"></script>

    <script>
        // ===== SCRIPTS SPÉCIFIQUES PAGE RESPONSIVE =====
        
        document.addEventListener('DOMContentLoaded', function() {
            // Configuration responsive avancée
            const responsiveManager = {
                init() {
                    this.detectDevice();
                    this.setupResponsiveHandlers();
                    this.optimizeForDevice();
                    this.setupPerformanceMonitoring();
                },
                
                detectDevice() {
                    this.isMobile = window.innerWidth <= 768;
                    this.isTablet = window.innerWidth <= 1024 && window.innerWidth > 768;
                    this.isTouch = 'ontouchstart' in window;
                    this.isLowBandwidth = navigator.connection?.effectiveType === '2g' || navigator.connection?.effectiveType === 'slow-2g';
                    
                    console.log('📱 Appareil détecté:', {
                        mobile: this.isMobile,
                        tablet: this.isTablet,
                        touch: this.isTouch,
                        lowBandwidth: this.isLowBandwidth
                    });
                },
                
                setupResponsiveHandlers() {
                    let resizeTimeout;
                    window.addEventListener('resize', () => {
                        clearTimeout(resizeTimeout);
                        resizeTimeout = setTimeout(() => {
                            this.detectDevice();
                            this.optimizeForDevice();
                            this.handleTableResize();
                        }, 250);
                    });
                    
                    // Gestion orientation
                    window.addEventListener('orientationchange', () => {
                        setTimeout(() => {
                            this.detectDevice();
                            this.optimizeForDevice();
                        }, 100);
                    });
                },
                
                optimizeForDevice() {
                    const body = document.body;
                    
                    // Classes CSS conditionnelles
                    body.classList.toggle('mobile-device', this.isMobile);
                    body.classList.toggle('tablet-device', this.isTablet);
                    body.classList.toggle('touch-device', this.isTouch);
                    body.classList.toggle('low-bandwidth', this.isLowBandwidth);
                    
                    // Optimisations spécifiques
                    if (this.isMobile) {
                        this.optimizeForMobile();
                    }
                    
                    if (this.isTouch) {
                        this.enhanceTouchExperience();
                    }
                    
                    if (this.isLowBandwidth) {
                        this.enableLowBandwidthMode();
                    }
                },
                
                optimizeForMobile() {
                    // Header intelligent
                    this.setupIntelligentHeader();
                    
                    // Optimiser les zones tactiles
                    document.querySelectorAll('.btn, .filter-btn').forEach(btn => {
                        btn.style.minHeight = '44px';
                        btn.style.minWidth = '44px';
                    });
                    
                    // Réduire les animations sur mobile
                    if (window.innerWidth < 480) {
                        document.documentElement.style.setProperty('--transition', 'all 0.1s ease');
                    }
                },
                
                setupIntelligentHeader() {
                    const header = document.querySelector('.header-container');
                    if (!header || !this.isMobile) return;
                    
                    let lastScrollY = window.scrollY;
                    let ticking = false;
                    
                    const updateHeader = () => {
                        const scrollY = window.scrollY;
                        
                        if (scrollY > lastScrollY && scrollY > 100) {
                            header.style.transform = 'translateY(-100%)';
                        } else {
                            header.style.transform = 'translateY(0)';
                        }
                        
                        lastScrollY = scrollY;
                        ticking = false;
                    };
                    
                    window.addEventListener('scroll', () => {
                        if (!ticking) {
                            requestAnimationFrame(updateHeader);
                            ticking = true;
                        }
                    }, { passive: true });
                },
                
                enhanceTouchExperience() {
                    // Feedback tactile amélioré
                    document.addEventListener('touchstart', (e) => {
                        const target = e.target.closest('.btn, .filter-btn, .stats-card');
                        if (target && !target.classList.contains('no-touch-feedback')) {
                            target.style.transform = 'scale(0.98)';
                            target.style.transition = 'transform 0.1s ease';
                        }
                    }, { passive: true });
                    
                    document.addEventListener('touchend', (e) => {
                        const target = e.target.closest('.btn, .filter-btn, .stats-card');
                        if (target) {
                            setTimeout(() => {
                                target.style.transform = '';
                                target.style.transition = 'all 0.2s ease';
                            }, 100);
                        }
                    }, { passive: true });
                    
                    // Désactiver le zoom sur double tap
                    let lastTouchEnd = 0;
                    document.addEventListener('touchend', (e) => {
                        const now = Date.now();
                        if (now - lastTouchEnd <= 300) {
                            e.preventDefault();
                        }
                        lastTouchEnd = now;
                    });
                },
                
                enableLowBandwidthMode() {
                    console.warn('🐌 Mode connexion lente activé');
                    
                    // Désactiver les animations
                    document.documentElement.style.setProperty('--transition', 'none');
                    
                    // Réduire la fréquence de refresh
                    if (window.dgManager) {
                        window.dgManager.autoRefreshInterval = 120000; // 2 minutes
                    }
                },
                
                handleTableResize() {
                    if (window.dgManager && window.dgManager.dataTable) {
                        window.dgManager.dataTable.columns.adjust();
                        window.dgManager.dataTable.responsive.recalc();
                    }
                },
                
                setupPerformanceMonitoring() {
                    // Surveiller les performances
                    if ('PerformanceObserver' in window) {
                        const observer = new PerformanceObserver((list) => {
                            for (const entry of list.getEntries()) {
                                if (entry.entryType === 'largest-contentful-paint' && entry.startTime > 4000) {
                                    console.warn('⚠️ LCP lent détecté:', entry.startTime, 'ms');
                                }
                            }
                        });
                        observer.observe({ entryTypes: ['largest-contentful-paint'] });
                    }
                }
            };
            
            // Initialiser le gestionnaire responsive
            responsiveManager.init();
            
            // Exposer globalement pour le debugging
            window.responsiveManager = responsiveManager;
            
            console.log('✨ Interface DG responsive complètement initialisée');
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
                    allowOutsideClick: false,
                    width: window.innerWidth <= 768 ? '90%' : 'auto'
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