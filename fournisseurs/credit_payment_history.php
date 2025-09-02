<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header("Location: ./../index.php");
    exit();
}

if (!empty($_SESSION['user_type']) && $_SESSION['user_type'] !== 'finance') {
    header("Location: ./../index.php");
    exit();
}

if (!isset($_GET['order_id']) || empty($_GET['order_id'])) {
    header("Location: fournisseurs.php");
    exit();
}

$orderId = intval($_GET['order_id']);

include_once '../database/connection.php';

// Récupérer les informations du bon de commande
$orderInfo = null;
try {
    $stmt = $pdo->prepare("SELECT po.order_number, po.fournisseur, po.montant_total, po.generated_at, po.payment_status, pm.label as payment_method
                           FROM purchase_orders po
                           LEFT JOIN payment_methods pm ON po.mode_paiement_id = pm.id
                           WHERE po.id = ?");
    $stmt->execute([$orderId]);
    $orderInfo = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$orderInfo) {
        header("Location: fournisseurs.php");
        exit();
    }
} catch (Exception $e) {
    $orderInfo = null;
}

// Récupérer les paiements
$payments = [];
$totalPaid = 0;
try {
    $payStmt = $pdo->prepare("SELECT scpd.amount,
                                     scpd.file_path AS justificatif_path,
                                     scpd.notes,
                                     scpi.file_path AS invoice_path,
                                     scp.created_at,
                                     u.name AS user_name
                              FROM supplier_credit_payments scp
                              LEFT JOIN supplier_credit_payment_details scpd ON scpd.payment_id = scp.id
                              LEFT JOIN supplier_credit_payment_invoices scpi ON scpi.id = scpd.payment_invoices_id
                              LEFT JOIN users_exp u ON scp.user_id = u.id
                              WHERE scp.purchase_order_id = ?
                              ORDER BY scp.created_at DESC");
    $payStmt->execute([$orderId]);
    $payments = $payStmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($payments as $payment) {
        $totalPaid += $payment['amount'];
    }
} catch (Exception $e) {
    $payments = [];
}

// Calculer les statistiques
$remainingAmount = $orderInfo['montant_total'] - $totalPaid;
$paymentProgress = $orderInfo['montant_total'] > 0 ? ($totalPaid / $orderInfo['montant_total']) * 100 : 0;
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historique paiements - <?php echo htmlspecialchars($orderInfo['order_number']); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">

    <style>
        /* Animations et transitions */
        .fade-in {
            animation: fadeIn 0.6s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .slide-in-right {
            animation: slideInRight 0.5s ease-out;
        }

        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(50px);
            }

            to {
                opacity: 1;
                transform: translateX(0);
            }
        }

        .hover-lift {
            transition: all 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 40px -10px rgba(0, 0, 0, 0.2);
        }

        /* Header gradient */
        .header-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            position: relative;
            overflow: hidden;
        }

        .header-gradient::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg, rgba(255, 255, 255, 0.1) 0%, transparent 50%, rgba(255, 255, 255, 0.1) 100%);
            pointer-events: none;
        }

        /* Cards avec effets */
        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            border-radius: 16px;
            padding: 24px;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: var(--accent-color);
            transition: width 0.3s ease;
        }

        .stat-card:hover::before {
            width: 8px;
        }

        .stat-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 15px 45px -10px rgba(0, 0, 0, 0.15);
            border-color: var(--accent-color);
        }

        .stat-icon {
            width: 56px;
            height: 56px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--icon-bg);
            color: var(--icon-color);
            margin-bottom: 16px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        /* Progress bars */
        .progress-bar {
            height: 8px;
            background: linear-gradient(90deg, #e5e7eb, #f3f4f6);
            border-radius: 12px;
            overflow: hidden;
            margin-top: 12px;
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .progress-fill {
            height: 100%;
            border-radius: 12px;
            transition: width 1.2s cubic-bezier(0.4, 0, 0.2, 1);
            background: linear-gradient(90deg, var(--progress-start), var(--progress-end));
            position: relative;
        }

        .progress-fill::after {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            animation: progressShine 2s ease-in-out infinite;
        }

        @keyframes progressShine {
            0% {
                transform: translateX(-100%);
            }

            50% {
                transform: translateX(100%);
            }

            100% {
                transform: translateX(100%);
            }
        }

        /* Badges améliorés */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
            font-weight: 600;
            line-height: 1;
            color: #fff;
            white-space: nowrap;
            border-radius: 50px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        .badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.6s;
        }

        .badge:hover::before {
            left: 100%;
        }

        .badge-success {
            background: linear-gradient(135deg, #10b981, #047857);
        }

        .badge-warning {
            background: linear-gradient(135deg, #f59e0b, #d97706);
        }

        .badge-info {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        }

        /* Breadcrumb amélioré */
        .breadcrumb {
            display: flex;
            align-items: center;
            margin-bottom: 24px;
            padding: 16px 20px;
            background: linear-gradient(135deg, #ffffff, #f8fafc);
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            color: #64748b;
            text-decoration: none;
            transition: all 0.3s ease;
            padding: 8px 12px;
            border-radius: 8px;
        }

        .breadcrumb-item:hover {
            color: #3b82f6;
            background-color: #f1f5f9;
            transform: translateX(-2px);
        }

        .breadcrumb-separator {
            margin: 0 8px;
            color: #cbd5e1;
            transition: color 0.3s ease;
        }

        /* DataTables amélioré */
        table.dataTable {
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.1);
            border: none;
        }

        table.dataTable thead th {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border: none;
            padding: 20px 16px;
            font-weight: 700;
            color: #374151;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        table.dataTable tbody td {
            padding: 18px 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
            transition: background-color 0.3s ease;
        }

        table.dataTable tbody tr:hover {
            background: linear-gradient(135deg, #fefefe, #f8fafc);
            transform: scale(1.01);
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }

        /* Action buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            border-radius: 12px;
            transition: all 0.3s ease;
            margin: 0 4px;
            border: 2px solid transparent;
        }

        .action-btn:hover {
            transform: translateY(-3px) scale(1.1);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
            border-color: rgba(255, 255, 255, 0.3);
        }

        /* Buttons améliorés */
        .btn-modern {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 0.875rem;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
            position: relative;
            overflow: hidden;
        }

        .btn-modern::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.2), transparent);
            transition: left 0.6s;
        }

        .btn-modern:hover::before {
            left: 100%;
        }

        .btn-modern:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 70, 229, 0.4);
            background: linear-gradient(135deg, #3730a3, #6d28d9);
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6b7280, #4b5563);
            box-shadow: 0 4px 15px rgba(107, 114, 128, 0.3);
        }

        .btn-secondary:hover {
            background: linear-gradient(135deg, #4b5563, #374151);
        }

        /* Empty state */
        .empty-state {
            text-align: center;
            padding: 64px 32px;
            background: linear-gradient(135deg, #fefefe, #f8fafc);
            border-radius: 16px;
            border: 2px dashed #e2e8f0;
        }

        .empty-state-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 24px;
            background: linear-gradient(135deg, #f3f4f6, #e5e7eb);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stat-card {
                padding: 16px;
            }

            .breadcrumb {
                padding: 12px 16px;
            }

            .header-gradient {
                padding: 24px 16px;
            }
        }

        /* Animation pour les éléments qui apparaissent */
        .animate-on-scroll {
            opacity: 0;
            transform: translateY(30px);
            transition: all 0.6s ease;
        }

        .animate-on-scroll.visible {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
</head>

<body class="bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">
    <div class="wrapper flex flex-col min-h-screen">
        <?php include_once '../components/navbar_finance.php'; ?>

        <main class="flex-1 p-6">
            <!-- Breadcrumb -->
            <div class="breadcrumb fade-in">
                <a href="fournisseurs.php" class="breadcrumb-item">
                    <span class="material-icons mr-2">storefront</span>
                    Fournisseurs
                </a>
                <span class="breadcrumb-separator">›</span>
                <a href="credit_supplier_orders.php?supplier=<?php echo urlencode($orderInfo['fournisseur']); ?>" class="breadcrumb-item">
                    <span class="material-icons mr-2">credit_score</span>
                    Crédit <?php echo htmlspecialchars($orderInfo['fournisseur']); ?>
                </a>
                <span class="breadcrumb-separator">›</span>
                <span class="breadcrumb-item text-gray-900 font-semibold">
                    <span class="material-icons mr-2">history</span>
                    Historique paiements
                </span>
            </div>

            <!-- Header Section -->
            <div class="header-gradient shadow-xl rounded-2xl p-8 mb-8 fade-in">
                <div class="flex flex-wrap justify-between items-start">
                    <div class="flex items-center space-x-4 mb-4 md:mb-0">
                        <div class="bg-white bg-opacity-20 p-4 rounded-xl backdrop-blur-sm">
                            <span class="material-icons text-4xl">payment</span>
                        </div>
                        <div>
                            <h1 class="text-3xl font-bold mb-2">Historique des Paiements</h1>
                            <p class="text-xl opacity-90 mb-2">Bon N° <?php echo htmlspecialchars($orderInfo['order_number']); ?></p>
                            <div class="flex items-center space-x-4 text-sm opacity-80">
                                <span class="flex items-center">
                                    <span class="material-icons text-sm mr-1">business</span>
                                    <?php echo htmlspecialchars($orderInfo['fournisseur']); ?>
                                </span>
                                <span class="flex items-center">
                                    <span class="material-icons text-sm mr-1">calendar_today</span>
                                    <?php echo date('d/m/Y', strtotime($orderInfo['generated_at'])); ?>
                                </span>
                                <span class="flex items-center">
                                    <span class="material-icons text-sm mr-1">payment</span>
                                    <?php echo htmlspecialchars($orderInfo['payment_method'] ?? 'Non spécifié'); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="credit_supplier_orders.php?supplier=<?php echo urlencode($orderInfo['fournisseur']); ?>"
                            class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-6 py-3 rounded-xl transition-all duration-300 flex items-center backdrop-blur-sm">
                            <span class="material-icons mr-2">arrow_back</span>
                            Retour
                        </a>
                        <button id="export-payments" class="btn-modern flex items-center">
                            <span class="material-icons mr-2">file_download</span>
                            Exporter PDF
                        </button>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Montant Total -->
                <div class="stat-card hover-lift slide-in-right animate-on-scroll"
                    style="--accent-color: #3b82f6; --icon-bg: #dbeafe; --icon-color: #3b82f6; animation-delay: 0.1s;">
                    <div class="stat-icon">
                        <span class="material-icons">account_balance_wallet</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-2">Montant Total du Bon</h3>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($orderInfo['montant_total'], 0, ',', ' '); ?> FCFA</p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 100%; --progress-start: #3b82f6; --progress-end: #1d4ed8;"></div>
                    </div>
                </div>

                <!-- Montant Payé -->
                <div class="stat-card hover-lift slide-in-right animate-on-scroll"
                    style="--accent-color: #10b981; --icon-bg: #d1fae5; --icon-color: #10b981; animation-delay: 0.2s;">
                    <div class="stat-icon">
                        <span class="material-icons">payments</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-2">Montant Réglé</h3>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($totalPaid, 0, ',', ' '); ?> FCFA</p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $paymentProgress; ?>%; --progress-start: #10b981; --progress-end: #047857;"></div>
                    </div>
                </div>

                <!-- Montant Restant -->
                <div class="stat-card hover-lift slide-in-right animate-on-scroll"
                    style="--accent-color: #ef4444; --icon-bg: #fee2e2; --icon-color: #ef4444; animation-delay: 0.3s;">
                    <div class="stat-icon">
                        <span class="material-icons">schedule</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-2">Reste à Régler</h3>
                    <p class="text-2xl font-bold text-gray-900"><?php echo number_format($remainingAmount, 0, ',', ' '); ?> FCFA</p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $orderInfo['montant_total'] > 0 ? ($remainingAmount / $orderInfo['montant_total']) * 100 : 0; ?>%; --progress-start: #ef4444; --progress-end: #dc2626;"></div>
                    </div>
                </div>

                <!-- Nombre de Paiements -->
                <div class="stat-card hover-lift slide-in-right animate-on-scroll"
                    style="--accent-color: #8b5cf6; --icon-bg: #ede9fe; --icon-color: #8b5cf6; animation-delay: 0.4s;">
                    <div class="stat-icon">
                        <span class="material-icons">receipt</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-2">Nombre de Paiements</h3>
                    <p class="text-2xl font-bold text-gray-900"><?php echo count($payments); ?></p>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo count($payments) > 0 ? 100 : 0; ?>%; --progress-start: #8b5cf6; --progress-end: #7c3aed;"></div>
                    </div>
                </div>
            </div>

            <!-- Statut de Paiement -->
            <div class="bg-white shadow-lg rounded-2xl p-6 mb-8 fade-in animate-on-scroll">
                <div class="flex items-center justify-between">
                    <div class="flex items-center space-x-4">
                        <div class="flex items-center justify-center w-12 h-12 rounded-full bg-blue-100">
                            <span class="material-icons text-blue-600">info</span>
                        </div>
                        <div>
                            <h3 class="text-lg font-semibold text-gray-900">Statut du Paiement</h3>
                            <p class="text-gray-600">Progression actuelle du règlement</p>
                        </div>
                    </div>
                    <div class="text-right">
                        <?php
                        switch ($orderInfo['payment_status']) {
                            case 'paid':
                                echo '<span class="badge badge-success">
                                        <span class="material-icons text-sm mr-1">check_circle</span>
                                        Entièrement Payé
                                      </span>';
                                break;
                            case 'partial':
                                echo '<span class="badge badge-warning">
                                        <span class="material-icons text-sm mr-1">schedule</span>
                                        Partiellement Payé
                                      </span>';
                                break;
                            default:
                                echo '<span class="badge badge-info">
                                        <span class="material-icons text-sm mr-1">schedule</span>
                                        Non Payé
                                      </span>';
                        }
                        ?>
                        <div class="text-sm text-gray-500 mt-1"><?php echo round($paymentProgress, 1); ?>% réglé</div>
                    </div>
                </div>
                <div class="mt-4">
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: <?php echo $paymentProgress; ?>%; --progress-start: #3b82f6; --progress-end: #1d4ed8;"></div>
                    </div>
                </div>
            </div>

            <!-- Tableau des Paiements -->
            <div class="bg-white shadow-lg rounded-2xl p-6 fade-in animate-on-scroll">
                <div class="flex flex-wrap justify-between items-center mb-6">
                    <h2 class="text-xl font-semibold text-gray-900 flex items-center">
                        <span class="material-icons mr-3 text-blue-600">list</span>
                        Historique Détaillé des Paiements
                    </h2>
                    <div class="flex gap-3">
                        <button class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-all duration-300 flex items-center" onclick="$('#payments-table').DataTable().button('.buttons-excel').trigger();">
                            <span class="material-icons mr-2">file_download</span>
                            Excel
                        </button>
                        <button class="btn-modern flex items-center" onclick="$('#payments-table').DataTable().button('.buttons-pdf').trigger();">
                            <span class="material-icons mr-2">picture_as_pdf</span>
                            PDF
                        </button>
                    </div>
                </div>

                <?php if (empty($payments)): ?>
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <span class="material-icons text-4xl text-gray-400">receipt_long</span>
                        </div>
                        <h3 class="text-xl font-semibold text-gray-900 mb-2">Aucun paiement enregistré</h3>
                        <p class="text-gray-600 mb-6">Il n'y a encore aucun paiement pour ce bon de commande.</p>
                        <a href="credit_supplier_orders.php?supplier=<?php echo urlencode($orderInfo['fournisseur']); ?>"
                            class="btn-modern inline-flex items-center">
                            <span class="material-icons mr-2">arrow_back</span>
                            Retour aux bons de commande
                        </a>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table id="payments-table" class="min-w-full">
                            <thead>
                                <tr>
                                    <th>Date & Heure</th>
                                    <th>Montant</th>
                                    <th>Facture</th>
                                    <th>Document justificatif</th>
                                    <th>Notes</th>
                                    <th>Utilisateur</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($payments as $payment): ?>
                                    <tr>
                                        <td>
                                            <div class="flex flex-col">
                                                <span class="font-semibold text-gray-900"><?php echo date('d/m/Y', strtotime($payment['created_at'])); ?></span>
                                                <span class="text-sm text-gray-500"><?php echo date('H:i', strtotime($payment['created_at'])); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex items-center">
                                                <span class="material-icons text-green-600 mr-2">payments</span>
                                                <span class="font-bold text-green-600"><?php echo number_format($payment['amount'], 0, ',', ' ') . ' FCFA'; ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($payment['invoice_path'])): ?>
                                                <a href="../<?php echo ltrim($payment['invoice_path'], '/'); ?>" target="_blank"
                                                    class="action-btn bg-blue-100 text-blue-600 hover:bg-blue-600 hover:text-white"
                                                    title="Voir la facture">
                                                    <span class="material-icons">description</span>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-sm">Aucune facture</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($payment['justificatif_path'])): ?>
                                                <a href="../<?php echo ltrim($payment['justificatif_path'], '/'); ?>" target="_blank"
                                                    class="action-btn bg-green-100 text-green-600 hover:bg-green-600 hover:text-white"
                                                    title="Voir le document justificatif">
                                                    <span class="material-icons">receipt</span>
                                                </a>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-sm">Aucun document</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <?php if (!empty($payment['notes'])): ?>
                                                <span class="text-sm text-gray-600"><?php echo htmlspecialchars($payment['notes']); ?></span>
                                            <?php else: ?>
                                                <span class="text-gray-400 text-sm">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div class="flex items-center">
                                                <div class="w-8 h-8 bg-blue-100 rounded-full flex items-center justify-center mr-2">
                                                    <span class="material-icons text-blue-600 text-sm">person</span>
                                                </div>
                                                <span class="font-medium text-gray-900"><?php echo htmlspecialchars($payment['user_name'] ?? 'Inconnu'); ?></span>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="flex items-center space-x-2">
                                                <?php if (!empty($payment['invoice_path'])): ?>
                                                    <a href="../<?php echo ltrim($payment['invoice_path'], '/'); ?>" target="_blank"
                                                        class="action-btn bg-blue-100 text-blue-600 hover:bg-blue-600 hover:text-white"
                                                        title="Voir la facture">
                                                        <span class="material-icons">visibility</span>
                                                    </a>
                                                <?php endif; ?>
                                                <?php if (!empty($payment['justificatif_path'])): ?>
                                                    <a href="../<?php echo ltrim($payment['justificatif_path'], '/'); ?>" download
                                                        class="action-btn bg-green-100 text-green-600 hover:bg-green-600 hover:text-white"
                                                        title="Télécharger le justificatif">
                                                        <span class="material-icons">download</span>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </main>

        <?php include_once '../components/footer.html'; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.2/js/dataTables.buttons.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.1.3/jszip.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/pdfmake.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.1.53/vfs_fonts.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.html5.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/buttons/2.2.2/js/buttons.print.min.js"></script>

    <script>
        $(document).ready(function() {
            // Initialize DataTable with modern styling
            $('#payments-table').DataTable({
                responsive: true,
                language: {
                    url: "https://cdn.datatables.net/plug-ins/1.11.5/i18n/fr-FR.json"
                },
                order: [
                    [0, 'desc']
                ], // Order by date
                pageLength: 10,
                dom: 'Bfrtip',
                buttons: [{
                        extend: 'excel',
                        text: 'Excel',
                        className: 'hidden',
                        filename: 'Paiements_<?php echo $orderInfo['order_number']; ?>_' + new Date().toISOString().slice(0, 10)
                    },
                    {
                        extend: 'pdf',
                        text: 'PDF',
                        className: 'hidden',
                        filename: 'Paiements_<?php echo $orderInfo['order_number']; ?>_' + new Date().toISOString().slice(0, 10),
                        orientation: 'landscape'
                    }
                ],
                columnDefs: [{
                        orderable: false,
                        targets: 6
                    } // Actions column not orderable
                ]
            });

            // Animation au scroll
            const observerOptions = {
                threshold: 0.1,
                rootMargin: '0px 0px -50px 0px'
            };

            const observer = new IntersectionObserver(function(entries) {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                    }
                });
            }, observerOptions);

            document.querySelectorAll('.animate-on-scroll').forEach(el => {
                observer.observe(el);
            });

            // Animer les barres de progression
            setTimeout(() => {
                $('.progress-fill').each(function() {
                    const width = $(this).css('width');
                    $(this).css('width', '0').animate({
                        width: width
                    }, 1500, 'easeInOutCubic');
                });
            }, 800);

            // Export functionality
            $('#export-payments').on('click', function() {
                const orderNumber = '<?php echo addslashes($orderInfo['order_number']); ?>';

                Swal.fire({
                    title: 'Exporter l\'historique',
                    text: `Générer un rapport PDF pour le bon ${orderNumber} ?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3B82F6',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Générer le PDF',
                    cancelButtonText: 'Annuler',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        // Trigger PDF export from DataTable
                        $('#payments-table').DataTable().button('.buttons-pdf').trigger();
                    }
                });
            });

            // Hover effects pour les cartes
            $('.stat-card').on('mouseenter', function() {
                $(this).find('.stat-icon').css('transform', 'scale(1.1) rotate(5deg)');
            }).on('mouseleave', function() {
                $(this).find('.stat-icon').css('transform', 'scale(1) rotate(0deg)');
            });

            // Smooth scrolling
            $('html').css('scroll-behavior', 'smooth');

            // Tooltip pour les actions
            $('[title]').each(function() {
                $(this).tooltip({
                    position: {
                        my: "center bottom-20",
                        at: "center top"
                    },
                    show: {
                        duration: 200
                    },
                    hide: {
                        duration: 200
                    }
                });
            });
        });

        // Easing function pour les animations
        $.extend($.easing, {
            easeInOutCubic: function(x, t, b, c, d) {
                if ((t /= d / 2) < 1) return c / 2 * t * t * t + b;
                return c / 2 * ((t -= 2) * t * t + 2) + b;
            }
        });
    </script>
</body>

</html>