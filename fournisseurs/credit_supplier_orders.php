<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

if (!isset($_SESSION['user_id'])) {
    header("Location: ./../index.php");
    exit();
}

if (!empty($_SESSION['user_type']) && !in_array($_SESSION['user_type'], ['finance', 'admin'])) {
    header("Location: ./../index.php");
    exit();
}

$user_type = $_SESSION['user_type'] ?? '';

if (!isset($_GET['supplier']) || empty($_GET['supplier'])) {
    header("Location: fournisseurs.php");
    exit();
}

$supplier = $_GET['supplier'];

include_once '../database/connection.php';
require_once '../vendor/autoload.php';

// === EN LIGNE====
/*$phpVersion = PHP_VERSION_ID;
if ($phpVersion < 80200) {
    require_once '../vendor/phpmailer/phpmailer/src/Exception.php';
    require_once '../vendor/phpmailer/phpmailer/src/PHPMailer.php';
    require_once '../vendor/phpmailer/phpmailer/src/SMTP.php';
} else {
    require_once '../vendor/autoload.php';
}*/

$mailConfig = require '../config/mail_config.php';

$creditOrders = [];
$stats = [
    'total_orders' => 0,
    'total_amount' => 0,
    'paid_orders' => 0,
    'unpaid_orders' => 0,
    'partial_orders' => 0,
    'paid_amount' => 0,
    'remaining_amount' => 0,
    'average_delay' => 0
];

try {
    $query = "SELECT
                po.id,
                po.order_number,
                po.file_path,
                po.generated_at,
                po.montant_total,
                pm.label AS payment_method,
                po.status,
                po.payment_status,
                (SELECT pr.file_path
                 FROM proformas pr
                 WHERE pr.bon_commande_id = po.id
                 ORDER BY pr.upload_date DESC
                 LIMIT 1) AS proforma_path,
                COALESCE(SUM(scpd.amount),0) AS amount_paid,
                si.first_invoice_at,
                f.delai_paiement,
                COALESCE(si.invoice_count, 0) AS invoice_count
              FROM purchase_orders po
              LEFT JOIN payment_methods pm ON po.mode_paiement_id = pm.id
              LEFT JOIN supplier_credit_payments scp ON scp.purchase_order_id = po.id
              LEFT JOIN supplier_credit_payment_details scpd ON scpd.payment_id = scp.id
              LEFT JOIN (
                    SELECT purchase_order_id, COUNT(*) AS invoice_count,
                           MIN(uploaded_at) AS first_invoice_at
                    FROM supplier_credit_payment_invoices
                    GROUP BY purchase_order_id
              ) si ON si.purchase_order_id = po.id
              LEFT JOIN fournisseurs f ON po.fournisseur = f.nom
              WHERE pm.label = 'Crédit fournisseur'
                AND po.fournisseur = :supplier
                AND po.status <> 'rejected'
              GROUP BY po.id, po.payment_status, si.invoice_count
              ORDER BY po.generated_at DESC";
    $stmt = $pdo->prepare($query);
    $stmt->bindParam(':supplier', $supplier);
    $stmt->execute();
    $creditOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Calculer les statistiques
    foreach ($creditOrders as $order) {
        $stats['total_orders']++;
        $stats['total_amount'] += $order['montant_total'];
        $stats['paid_amount'] += $order['amount_paid'];

        switch ($order['payment_status']) {
            case 'paid':
                $stats['paid_orders']++;
                break;
            case 'partial':
                $stats['partial_orders']++;
                break;
            default:
                $stats['unpaid_orders']++;
        }
    }

    $stats['remaining_amount'] = $stats['total_amount'] - $stats['paid_amount'];
} catch (PDOException $e) {
    $creditOrders = [];
}

// Récupérer les informations du fournisseur
$supplierInfo = null;
try {
    $supplierQuery = "SELECT * FROM fournisseurs WHERE nom = :nom";
    $supplierStmt = $pdo->prepare($supplierQuery);
    $supplierStmt->bindParam(':nom', $supplier);
    $supplierStmt->execute();
    $supplierInfo = $supplierStmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Erreur silencieuse
}

// Notifications par email pour les paiements en retard
if (!empty($creditOrders)) {
    $today = new DateTime();
    foreach ($creditOrders as $order) {
        if (!empty($order['first_invoice_at']) && !empty($order['delai_paiement']) && $order['payment_status'] !== 'paid') {
            try {
                $first = new DateTime($order['first_invoice_at']);
                $due = (clone $first)->modify('+' . intval($order['delai_paiement']) . ' days');
                if ($today > $due) {
                    $remaining = $order['montant_total'] - ($order['amount_paid'] ?? 0);
                    if ($remaining > 0 && class_exists(PHPMailer::class)) {
                        
                        // Créer le template HTML
                        $templatePath = __DIR__ . '/../templates/email_templates/payment_delay_template.html';
                        $emailTemplate = file_get_contents($templatePath);
                        
                        // Remplacer les placeholders
                        $emailTemplate = str_replace([
                            '{{ORDER_NUMBER}}',
                            '{{SUPPLIER_NAME}}',
                            '{{TOTAL_AMOUNT}}',
                            '{{PAID_AMOUNT}}',
                            '{{REMAINING_AMOUNT}}',
                            '{{DUE_DATE}}'
                        ], [
                            htmlspecialchars($order['order_number']),
                            htmlspecialchars($supplier),
                            number_format($order['montant_total'], 0, ',', ' '),
                            number_format($order['amount_paid'] ?? 0, 0, ',', ' '),
                            number_format($remaining, 0, ',', ' '),
                            $due->format('d/m/Y')
                        ], $emailTemplate);
                        
                        $mailer = new PHPMailer(true);
                        try {
                            // Configuration SMTP
                            $mailer->isSMTP();
                            $mailer->Host = $mailConfig['host'];
                            $mailer->SMTPAuth = true;
                            $mailer->Username = $mailConfig['username'];
                            $mailer->Password = $mailConfig['password'];
                            $mailer->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                            $mailer->Port = $mailConfig['port'];

                            // Paramètres d'envoi pour éviter le spam
                            $mailer->CharSet = 'UTF-8';
                            $mailer->setFrom($mailConfig['from_email'], $mailConfig['from_name']);
                            $mailer->Sender = $mailConfig['from_email'];
                            $mailer->addReplyTo($mailConfig['from_email'], $mailConfig['from_name']);
                            $mailer->addCustomHeader('X-Mailer', 'PHPMailer');

                            foreach ($mailConfig['recipients'] as $recipient) {
                                $mailer->addAddress($recipient);
                            }
                            if (!empty($supplierInfo['email'])) {
                                $mailer->addCC($supplierInfo['email']);
                            }

                            $mailer->isHTML(true); // Activer le HTML
                            $mailer->Subject = 'Retard de paiement - Commande ' . $order['order_number'];
                            $mailer->Body = $emailTemplate;
                            
                            // Version texte pour les clients qui ne supportent pas HTML
                            $mailer->AltBody = "Retard de paiement détecté\n\n" .
                                "Commande: " . $order['order_number'] . "\n" .
                                "Fournisseur: " . $supplier . "\n" .
                                "Montant total: " . number_format($order['montant_total'], 0, ',', ' ') . " FCFA\n" .
                                "Montant réglé: " . number_format($order['amount_paid'] ?? 0, 0, ',', ' ') . " FCFA\n" .
                                "Reste à régler: " . number_format($remaining, 0, ',', ' ') . " FCFA\n" .
                                "Date d'échéance: " . $due->format('d/m/Y') . "\n\n" .
                                "Cordialement,\nL'équipe Finance";

                            $mailer->send();
                        } catch (Exception $e) {
                            error_log('Email error: ' . $e->getMessage());
                        }
                    }
                }
            } catch (Exception $e) {
                // ignore errors for individual orders
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crédit Fournisseur - <?php echo htmlspecialchars($supplier); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/buttons/2.2.2/css/buttons.dataTables.min.css">

    <style>
        /* Animations et transitions */
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .hover-lift {
            transition: all 0.3s ease;
        }

        .hover-lift:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px -8px rgba(0, 0, 0, 0.3);
        }

        /* Modal styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(5px);
        }

        .modal-content {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            margin: 5% auto;
            padding: 30px;
            border: none;
            width: 90%;
            max-width: 600px;
            border-radius: 16px;
            box-shadow: 0 20px 60px -10px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .modal-content::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #3b82f6, #8b5cf6, #06b6d4);
        }

        .close-modal {
            color: #64748b;
            float: right;
            font-size: 24px;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            padding: 5px;
            border-radius: 50%;
        }

        .close-modal:hover {
            color: #ef4444;
            background-color: #fef2f2;
            transform: rotate(90deg);
        }

        /* Badges avec animations */
        .badge {
            display: inline-flex;
            align-items: center;
            padding: 0.4rem 0.8rem;
            font-size: 0.75rem;
            font-weight: 600;
            line-height: 1;
            color: #fff;
            white-space: nowrap;
            border-radius: 50px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .badge::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .badge:hover::before {
            left: 100%;
        }

        .badge-blue {
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
        }

        .badge-green {
            background: linear-gradient(135deg, #10b981, #047857);
        }

        .badge-yellow {
            background: linear-gradient(135deg, #f59e0b, #ff8800ff);
            color: #ffffffff;
        }

        .badge-red {
            background: linear-gradient(135deg, #ef4444, #dc2626);
        }

        .badge-purple {
            background: linear-gradient(135deg, #8b5cf6, #7c3aed);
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
            transform: translateY(-5px);
            box-shadow: 0 12px 40px -10px rgba(0, 0, 0, 0.15);
            border-color: var(--accent-color);
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: var(--icon-bg);
            color: var(--icon-color);
            margin-bottom: 16px;
        }

        /* Progress bars */
        .progress-bar {
            height: 6px;
            background-color: #e5e7eb;
            border-radius: 3px;
            overflow: hidden;
            margin-top: 8px;
        }

        .progress-fill {
            height: 100%;
            border-radius: 3px;
            transition: width 1s ease-in-out;
        }

        /* DataTables improvements */
        table.dataTable {
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        table.dataTable thead th {
            background: linear-gradient(135deg, #f1f5f9, #e2e8f0);
            border: none;
            padding: 16px;
            font-weight: 600;
            color: #475569;
            position: relative;
        }

        table.dataTable tbody td {
            padding: 16px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: middle;
        }

        table.dataTable tbody tr:hover {
            background: linear-gradient(135deg, #f8fafc, #f1f5f9);
        }

        /* Action buttons */
        .action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            transition: all 0.3s ease;
            margin: 0 2px;
        }

        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
        }

        /* Breadcrumb */
        .breadcrumb {
            display: flex;
            align-items: center;
            space-x: 2;
            margin-bottom: 24px;
        }

        .breadcrumb-item {
            display: flex;
            align-items: center;
            color: #64748b;
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .breadcrumb-item:hover {
            color: #3b82f6;
        }

        .breadcrumb-separator {
            margin: 0 8px;
            color: #cbd5e1;
        }

        /* Responsive improvements */
        @media (max-width: 768px) {
            .stat-card {
                padding: 16px;
            }

            .modal-content {
                margin: 10% auto;
                padding: 20px;
            }
        }

        /* Header gradient */
        .header-gradient {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        /* Quick action buttons */
        .quick-action {
            background: linear-gradient(135deg, #4f46e5, #7c3aed);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(79, 70, 229, 0.3);
        }

        .quick-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(79, 70, 229, 0.4);
            background: linear-gradient(135deg, #3730a3, #6d28d9);
        }

        /* Chart container */
        .chart-container {
            background: white;
            border-radius: 16px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            margin-bottom: 24px;
        }
    </style>

</head>

<body class="bg-gradient-to-br from-gray-50 to-blue-50 min-h-screen">
    <div class="wrapper flex flex-col min-h-screen">

        <?php
        if ($user_type === 'finance') {
            include_once '../components/navbar_finance.php';
        } else {
            include_once '../components/navbar_achat.php';
        }
        ?>

        <main class="flex-1 p-6">
            <!-- Breadcrumb -->
            <div class="breadcrumb fade-in">
                <a href="fournisseurs.php" class="breadcrumb-item">
                    <span class="material-icons mr-1">storefront</span>
                    Fournisseurs
                </a>
                <span class="breadcrumb-separator">›</span>
                <span class="breadcrumb-item text-gray-900 font-medium">
                    Crédit <?php echo htmlspecialchars($supplier); ?>
                </span>
            </div>

            <!-- Header Section -->
            <div class="header-gradient shadow-lg rounded-2xl p-6 mb-6 fade-in">
                <div class="flex flex-wrap justify-between items-center">
                    <div class="flex items-center space-x-4">
                        <div class="bg-white bg-opacity-20 p-3 rounded-xl">
                            <span class="material-icons text-3xl">credit_score</span>
                        </div>
                        <div>
                            <h1 class="text-2xl font-bold mb-1">Crédit Fournisseur</h1>
                            <p class="text-lg opacity-90"><?php echo htmlspecialchars($supplier); ?></p>
                            <?php if ($supplierInfo && !empty($supplierInfo['email'])): ?>
                                <p class="text-sm opacity-75 flex items-center mt-1">
                                    <span class="material-icons text-sm mr-1">email</span>
                                    <?php echo htmlspecialchars($supplierInfo['email']); ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-3 mt-4 md:mt-0">
                        <a href="fournisseurs.php" class="bg-white bg-opacity-20 hover:bg-opacity-30 text-white px-4 py-2 rounded-xl transition-all duration-300 flex items-center">
                            <span class="material-icons mr-2">arrow_back</span>
                            Retour
                        </a>
                        <button id="export-report" class="quick-action flex items-center">
                            <span class="material-icons mr-2">assessment</span>
                            Rapport PDF
                        </button>
                        <?php if ($supplierInfo): ?>
                            <a href="supplier_details.php?id=<?php echo $supplierInfo['id']; ?>" class="flex items-center bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded-xl transition-all duration-300">
                                <span class="material-icons mr-2">info</span>
                                Détails
                            </a>
                            <button id="edit-supplier-btn" data-id="<?php echo $supplierInfo['id']; ?>" class="flex items-center bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-xl transition-all duration-300">
                                <span class="material-icons mr-2">edit</span>
                                Modifier
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                <!-- Total Orders -->
                <div class="stat-card hover-lift fade-in" style="--accent-color: #3b82f6; --icon-bg: #dbeafe; --icon-color: #3b82f6;">
                    <div class="stat-icon">
                        <span class="material-icons">receipt_long</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-1">Total des bons</h3>
                    <p class="text-2xl font-bold text-gray-900"><?php echo $stats['total_orders']; ?></p>
                    <div class="progress-bar">
                        <div class="progress-fill bg-blue-500" style="width: 100%"></div>
                    </div>
                </div>

                <!-- Total Amount -->
                <div class="stat-card hover-lift fade-in" style="--accent-color: #10b981; --icon-bg: #d1fae5; --icon-color: #10b981;">
                    <div class="stat-icon">
                        <span class="material-icons">payments</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-1">Montant total</h3>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($stats['total_amount'], 0, ',', ' '); ?> FCFA</p>
                    <div class="progress-bar">
                        <div class="progress-fill bg-green-500" style="width: <?php echo $stats['total_amount'] > 0 ? 100 : 0; ?>%"></div>
                    </div>
                </div>

                <!-- Paid Amount -->
                <div class="stat-card hover-lift fade-in" style="--accent-color: #8b5cf6; --icon-bg: #ede9fe; --icon-color: #8b5cf6;">
                    <div class="stat-icon">
                        <span class="material-icons">account_balance_wallet</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-1">Montant réglé</h3>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($stats['paid_amount'], 0, ',', ' '); ?> FCFA</p>
                    <div class="progress-bar">
                        <div class="progress-fill bg-purple-500" style="width: <?php echo $stats['total_amount'] > 0 ? ($stats['paid_amount'] / $stats['total_amount']) * 100 : 0; ?>%"></div>
                    </div>
                </div>

                <!-- Remaining Amount -->
                <div class="stat-card hover-lift fade-in" style="--accent-color: #ef4444; --icon-bg: #fee2e2; --icon-color: #ef4444;">
                    <div class="stat-icon">
                        <span class="material-icons">schedule</span>
                    </div>
                    <h3 class="text-sm font-medium text-gray-600 mb-1">Reste à régler</h3>
                    <p class="text-xl font-bold text-gray-900"><?php echo number_format($stats['remaining_amount'], 0, ',', ' '); ?> FCFA</p>
                    <div class="progress-bar">
                        <div class="progress-fill bg-red-500" style="width: <?php echo $stats['total_amount'] > 0 ? ($stats['remaining_amount'] / $stats['total_amount']) * 100 : 0; ?>%"></div>
                    </div>
                </div>
            </div>

            <!-- Payment Status Overview -->
            <?php if ($stats['total_orders'] > 0): ?>
                <!-- <div class="chart-container fade-in">
                <div class="flex justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-gray-900">Répartition des paiements</h2>
                    <div class="flex space-x-4 text-sm">
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-green-500 rounded-full mr-2"></div>
                            <span>Payés (<?php echo $stats['paid_orders']; ?>)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-yellow-500 rounded-full mr-2"></div>
                            <span>Partiels (<?php echo $stats['partial_orders']; ?>)</span>
                        </div>
                        <div class="flex items-center">
                            <div class="w-3 h-3 bg-red-500 rounded-full mr-2"></div>
                            <span>Impayés (<?php echo $stats['unpaid_orders']; ?>)</span>
                        </div>
                    </div>
                </div>
                <div style="height: 200px; position: relative;">
                    <canvas id="paymentChart"></canvas>
                </div>
            </div> -->
            <?php endif; ?>

            <!-- Orders Table -->
            <div class="bg-white shadow-lg rounded-2xl p-6 fade-in">
                <div class="flex flex-wrap justify-between items-center mb-6">
                    <h2 class="text-lg font-semibold text-gray-900 flex items-center">
                        <span class="material-icons mr-2 text-blue-600">list_alt</span>
                        Historique des bons de commande
                    </h2>
                    <div class="flex flex-wrap gap-2">
                        <button class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-all duration-300 flex items-center">
                            <span class="material-icons mr-1 text-sm">file_download</span>
                            Excel
                        </button>
                        <button class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-all duration-300 flex items-center">
                            <span class="material-icons mr-1 text-sm">picture_as_pdf</span>
                            PDF
                        </button>
                    </div>
                </div>

                <?php if (empty($creditOrders)): ?>
                    <div class="text-center py-12">
                        <div class="mx-auto h-24 w-24 text-gray-300 mb-4">
                            <span class="material-icons" style="font-size: 96px;">credit_score</span>
                        </div>
                        <h3 class="text-lg font-medium text-gray-900 mb-2">Aucun bon de commande</h3>
                        <p class="text-gray-500">Aucun bon de commande à crédit trouvé pour ce fournisseur.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table id="credit-orders-table" class="min-w-full">
                            <thead>
                                <tr>
                                    <th>N° Bon</th>
                                    <th>Montant dû</th>
                                    <th>Déjà réglé</th>
                                    <th>Reste à régler</th>
                                    <th>Date</th>
                                    <th>Délai restant</th>
                                    <th>Statut</th>
                                    <th>Statut paiement</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($creditOrders as $order): ?>
                                    <tr class="hover:bg-gray-50">
                                        <td class="font-medium text-blue-600"><?php echo htmlspecialchars($order['order_number']); ?></td>
                                        <td class="text-right font-semibold"><?php echo number_format($order['montant_total'], 0, ',', ' ') . ' FCFA'; ?></td>
                                        <td class="text-right text-green-600 font-medium"><?php echo number_format($order['amount_paid'] ?? 0, 0, ',', ' ') . ' FCFA'; ?></td>
                                        <?php $remaining = $order['montant_total'] - ($order['amount_paid'] ?? 0); ?>
                                        <td class="text-right <?php echo $remaining > 0 ? 'text-red-600 font-semibold' : 'text-green-600'; ?>"><?php echo number_format($remaining, 0, ',', ' ') . ' FCFA'; ?></td>
                                        <td><?php echo date('d/m/Y', strtotime($order['generated_at'])); ?></td>
                                        <td>
                                            <?php
                                            if (!empty($order['first_invoice_at']) && !empty($order['delai_paiement'])) {
                                                try {
                                                    $first = new DateTime($order['first_invoice_at']);
                                                    $due = clone $first;
                                                    $due->modify('+' . intval($order['delai_paiement']) . ' days');
                                                    $today = new DateTime();
                                                    $diffDays = (int)$today->diff($due)->format('%r%a');
                                                    $badgeClass = 'badge badge-green flex items-center';
                                                    $icon = 'check';
                                                    $text = $diffDays . ' j';
                                                    if ($diffDays < 0) {
                                                        $badgeClass = 'badge badge-red flex items-center';
                                                        $icon = 'warning';
                                                        $text = 'Retard (' . abs($diffDays) . ' j)';
                                                    } elseif ($diffDays <= 7) {
                                                        $badgeClass = 'badge badge-yellow flex items-center';
                                                        $icon = 'schedule';
                                                        $text = $diffDays . ' j';
                                                    }
                                                    echo '<span class="delay-cell ' . $badgeClass . '" data-due="' . $due->format('Y-m-d') . '"><span class="material-icons text-xs mr-1">' . $icon . '</span>' . $text . '</span>';
                                                } catch (Exception $e) {
                                                    echo '<span class="text-gray-400">-</span>';
                                                }
                                            } else {
                                                echo '<span class="text-gray-400">-</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php
                                            switch ($order['status']) {
                                                case 'signed':
                                                    echo '<span class="badge badge-green flex items-center"><span class="material-icons text-xs mr-1">verified</span>Validé</span>';
                                                    break;
                                                case 'rejected':
                                                    echo '<span class="badge badge-red flex items-center"><span class="material-icons text-xs mr-1">cancel</span>Rejeté</span>';
                                                    break;
                                                default:
                                                    echo '<span class="badge badge-blue flex items-center"><span class="material-icons text-xs mr-1">pending</span>En attente</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <?php
                                            switch ($order['payment_status']) {
                                                case 'paid':
                                                    echo '<span class="badge badge-green flex items-center"><span class="material-icons text-xs mr-1">paid</span>Payé</span>';
                                                    break;
                                                case 'partial':
                                                    echo '<span class="badge badge-yellow flex items-center"><span class="material-icons text-xs mr-1">payment</span>Partiel</span>';
                                                    break;
                                                default:
                                                    echo '<span class="badge badge-red flex items-center"><span class="material-icons text-xs mr-1">money_off</span>Non payé</span>';
                                            }
                                            ?>
                                        </td>
                                        <td>
                                            <div class="flex items-center space-x-1">
                                                <?php
                                                $downloadScript = $order['status'] === 'signed' ? 'download_validated_bon_commande.php' : 'download_bon_commande.php';
                                                ?>
                                                <a href="../User-Achat/gestion-bon-commande/api/<?php echo $downloadScript; ?>?id=<?php echo $order['id']; ?>&preview=1" target="_blank" class="action-btn bg-blue-100 text-blue-600 hover:bg-blue-600 hover:text-white" title="Voir le PDF">
                                                    <span class="material-icons text-sm">visibility</span>
                                                </a>
                                                <a href="../User-Achat/gestion-bon-commande/api/<?php echo $downloadScript; ?>?id=<?php echo $order['id']; ?>" class="action-btn bg-green-100 text-green-600 hover:bg-green-600 hover:text-white" title="Télécharger">
                                                    <span class="material-icons text-sm">download</span>
                                                </a>
                                                <?php if (!empty($order['proforma_path'])): ?>
                                                    <?php $proformaPath = strpos($order['proforma_path'], 'uploads/proformas/') === 0 ? $order['proforma_path'] : 'uploads/proformas/' . ltrim($order['proforma_path'], '/'); ?>
                                                    <a href="../<?php echo $proformaPath; ?>" target="_blank" class="action-btn bg-indigo-100 text-indigo-600 hover:bg-indigo-600 hover:text-white" title="Pro-forma">
                                                        <span class="material-icons text-sm">description</span>
                                                    </a>
                                                <?php endif; ?>

                                                <a href="credit_payment_history.php?order_id=<?php echo $order['id']; ?>" class="action-btn bg-yellow-100 text-yellow-600 hover:bg-yellow-600 hover:text-white" title="Historique des paiements">
                                                    <span class="material-icons text-sm">history</span>
                                                </a>

                                                <!-- Bouton d'ajout de facture -->
                                                <?php if (empty($order['invoice_count'])): ?>
                                                    <button type="button" class="add-invoice-btn inline-flex items-center px-3 py-2 border border-teal-300 text-sm leading-4 font-medium rounded-lg text-teal-700 bg-teal-50 hover:bg-teal-100 hover:border-teal-400 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-teal-500 transition-all duration-200 shadow-sm hover:shadow-md"
                                                        data-order-id="<?php echo $order['id']; ?>"
                                                        data-order-number="<?php echo htmlspecialchars($order['order_number']); ?>"
                                                        title="Ajouter une facture">
                                                        <span class="material-icons mr-1 text-sm">upload_file</span>
                                                        <span class="hidden sm:inline">Facture</span>
                                                    </button>
                                                <?php endif; ?>

                                                <?php if ($remaining > 0 && $order['status'] === 'signed' && !empty($order['invoice_count'])): ?>
                                                    <button type="button"
                                                        class="settle-credit-btn inline-flex items-center px-3 py-2 border border-purple-300 text-sm leading-4 font-medium rounded-lg text-purple-700 bg-purple-50 hover:bg-purple-100 hover:border-purple-400 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-purple-500 transition-all duration-200 shadow-sm hover:shadow-md group"
                                                        data-order-id="<?php echo $order['id']; ?>"
                                                        data-remaining="<?php echo $remaining; ?>"
                                                        data-order-number="<?php echo htmlspecialchars($order['order_number']); ?>"
                                                        title="Régler le crédit">
                                                        <span class="material-icons mr-1 text-sm group-hover:scale-110 transition-transform duration-200">payments</span>
                                                        <span class="hidden sm:inline">Régler</span>
                                                    </button>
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

    <!-- Modal règlement crédit -->
    <div id="settle-credit-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal">&times;</span>
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-green-100 rounded-full mb-4">
                    <span class="material-icons text-green-600 text-2xl">payments</span>
                </div>
                <h2 class="text-2xl font-bold text-gray-900 mb-2">Régler le crédit</h2>
                <p class="text-gray-600">Bon de commande: <span id="modal-order-number" class="font-semibold text-blue-600"></span></p>
            </div>

            <form id="settle-credit-form" enctype="multipart/form-data" class="space-y-6">
                <input type="hidden" name="order_id" id="modal-order-id">

                <div class="bg-gray-50 p-4 rounded-lg border border-gray-200">
                    <label class="block text-sm font-semibold text-gray-700 mb-2">
                        <span class="material-icons text-sm mr-1">account_balance_wallet</span>
                        Montant à régler
                    </label>
                    <div class="flex items-center space-x-2 mb-2">
                        <span class="text-sm text-gray-500">Reste:</span>
                        <span id="modal-remaining" class="font-semibold text-red-600"></span>
                    </div>
                    <input type="number" step="0.01" min="0" name="amount" id="modal-amount"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300"
                        placeholder="Montant en FCFA" required>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-gray-700 mb-2" for="modal-justif-file">
                        <span class="material-icons text-sm mr-1">attach_file</span>
                        Document justificatif <span class="text-red-500">*</span>
                    </label>
                    <input type="file" name="invoice_file" id="modal-justif-file"
                        accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx"
                        class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-300"
                        required>
                    <p class="text-xs text-gray-500 mt-1">Formats acceptés: PDF, JPG, PNG, DOC, DOCX, XLS, XLSX</p>
                </div>

                <div class="flex gap-4 pt-4">
                    <button type="button" class="cancel-settle-modal flex-1 bg-gray-500 hover:bg-gray-600 text-white py-3 px-6 rounded-lg font-medium transition-all duration-300">
                        Annuler
                    </button>
                    <button type="submit" class="flex-1 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-700 hover:to-purple-700 text-white py-3 px-6 rounded-lg font-medium transition-all duration-300 flex items-center justify-center">
                        <span class="material-icons mr-2">check</span>
                        Valider le paiement
                    </button>
                </div>
            </form>
        </div>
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
            const supplierDelay = <?php echo isset($supplierInfo['delai_paiement']) && $supplierInfo['delai_paiement'] !== null ? intval($supplierInfo['delai_paiement']) : 'null'; ?>;
            // Initialize DataTable with improved styling
            const table = $('#credit-orders-table').DataTable({
                responsive: true,
                language: {
                    url: "../assets/i18n/fr-FR.json"
                },
                order: [
                    [4, 'desc']
                ], // Order by date
                pageLength: 10,
                dom: '<"flex flex-wrap justify-between items-center mb-4"<"flex items-center"l><"flex items-center"f>>rtip',
                columnDefs: [{
                        orderable: false,
                        targets: 8
                    } // Actions column not orderable
                ]
            });

                        function updateDelayCells() {
                const now = new Date();
                $('.delay-cell').each(function() {
                    const dueStr = $(this).data('due');
                    if (!dueStr) {
                        $(this).text('-').removeClass().addClass('delay-cell text-gray-400');
                        return;
                    }
                    const dueDate = new Date(dueStr + 'T00:00:00');
                    const diffDays = Math.floor((dueDate - now) / (1000 * 60 * 60 * 24));
                    let badgeClass = 'badge badge-green';
                    let icon = 'check';
                    let text = diffDays + ' j';
                    if (diffDays < 0) {
                        badgeClass = 'badge badge-red';
                        icon = 'warning';
                        text = 'Retard (' + Math.abs(diffDays) + ' j)';
                    } else if (diffDays <= 7) {
                        badgeClass = 'badge badge-yellow';
                        icon = 'schedule';
                        text = diffDays + ' j';
                    }
                    $(this).attr('class', 'delay-cell ' + badgeClass + ' flex items-center')
                           .html('<span class="material-icons text-xs mr-1">' + icon + '</span>' + text);
                });
            }

            updateDelayCells();
            setInterval(updateDelayCells, 3600000); // Update every hour

            // Initialize payment chart if we have data
            <?php if ($stats['total_orders'] > 0): ?>
                const chartCanvas = document.getElementById('paymentChart');
                if (chartCanvas) {
                    const ctx = chartCanvas.getContext('2d');
                    new Chart(ctx, {
                        type: 'doughnut',
                        data: {
                            labels: ['Payés', 'Partiels', 'Impayés'],
                            datasets: [{
                                data: [<?php echo $stats['paid_orders']; ?>, <?php echo $stats['partial_orders']; ?>, <?php echo $stats['unpaid_orders']; ?>],
                                backgroundColor: [
                                    '#10B981',
                                    '#F59E0B',
                                    '#EF4444'
                                ],
                                borderWidth: 3,
                                borderColor: '#ffffff',
                                hoverOffset: 8
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: {
                                    display: false
                                },
                                tooltip: {
                                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                                    titleColor: 'white',
                                    bodyColor: 'white',
                                    borderColor: 'rgba(255, 255, 255, 0.1)',
                                    borderWidth: 1,
                                    cornerRadius: 8,
                                    displayColors: true,
                                    callbacks: {
                                        label: function(context) {
                                            const total = <?php echo $stats['total_orders']; ?>;
                                            const percentage = Math.round((context.parsed / total) * 100);
                                            return `${context.label}: ${context.parsed} (${percentage}%)`;
                                        }
                                    }
                                }
                            },
                            cutout: '65%',
                            animation: {
                                animateRotate: true,
                                duration: 1000
                            }
                        }
                    });
                }
            <?php endif; ?>

            // Modal handling with improved animations
            // Use event delegation to handle dynamically created buttons
            $(document).on('click', '.settle-credit-btn', function() {
                const orderId = $(this).data('order-id');
                const remaining = $(this).data('remaining');
                const orderNumber = $(this).data('order-number');

                $('#modal-order-id').val(orderId);
                $('#modal-order-number').text(orderNumber);
                $('#modal-remaining').text(Number(remaining).toLocaleString('fr-FR') + ' FCFA');
                $('#modal-amount').attr('max', remaining).val(remaining);

                $('#settle-credit-modal').fadeIn(300);
            });

           // Upload invoice for an order with improved modal
            $(document).on('click', '.add-invoice-btn', function() {
                if (supplierDelay === null) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Délai de paiement manquant',
                        text: "Veuillez renseigner le délai de paiement du fournisseur avant d'ajouter une facture."
                    });
                    return;
                }

                const orderId = $(this).data('order-id');

                Swal.fire({
                    title: 'Ajouter une facture',
                    html: `
                        <div class="space-y-2 text-left">
                            <input type="file" id="swal-order-invoice" class="swal2-file w-full"
                                   accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.gif" />
                            <p class="text-sm text-gray-500">Formats acceptés : PDF, DOC, XLS, JPG, PNG, GIF</p>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'Ajouter',
                                        cancelButtonText: 'Annuler',
                    confirmButtonColor: '#10B981',
                    cancelButtonColor: '#6B7280',
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    preConfirm: () => {
                        const fileInput = document.getElementById('swal-order-invoice');
                        if (!fileInput || fileInput.files.length === 0) {
                            Swal.showValidationMessage('Veuillez sélectionner un fichier');
                            return false;
                        }

                        const formData = new FormData();
                        formData.append('invoice_file', fileInput.files[0]);
                        formData.append('order_id', orderId);

                        return $.ajax({
                            url: 'api/add_order_invoice.php',
                            type: 'POST',
                            data: formData,
                            contentType: false,
                            processData: false,
                            dataType: 'json'
                        }).then(resp => {
                            if (!resp.success) {
                                throw new Error(resp.message || 'Erreur lors de l\'upload');
                            }
                            return resp;
                        }).catch(err => {
                            Swal.showValidationMessage(err.message);
                        });
                    }
                }).then(result => {
                    if (result.isConfirmed && result.value && result.value.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Succès',
                            text: 'Facture ajoutée',
                            timer: 1500,
                            showConfirmButton: false
                        }).then(() => {
                            location.reload();
                        });
                    }
                });
            });

            // Close modal
            $('.close-modal, .cancel-settle-modal').on('click', function() {
                $('#settle-credit-modal').fadeOut(300);
            });

            // Close modal on outside click
            $(window).on('click', function(e) {
                if ($(e.target).is('#settle-credit-modal')) {
                    $('#settle-credit-modal').fadeOut(300);
                }
            });

            // Form submission with loading state
            $('#settle-credit-form').on('submit', function(e) {
                e.preventDefault();

                if (!this.checkValidity()) {
                    this.reportValidity();
                    return;
                }

                const submitBtn = $(this).find('button[type="submit"]');
                const originalText = submitBtn.html();

                // Show loading state
                submitBtn.html('<span class="material-icons mr-2 animate-spin">refresh</span>Traitement...')
                    .prop('disabled', true);

                const formData = new FormData(this);

                $.ajax({
                    url: 'api/settle_credit_order.php',
                    type: 'POST',
                    data: formData,
                    contentType: false,
                    processData: false,
                    dataType: 'json',
                    success: function(resp) {
                        if (resp.success) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Succès !',
                                text: resp.message,
                                confirmButtonColor: '#10B981',
                                timer: 2000,
                                showConfirmButton: false
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Erreur',
                                text: resp.message || 'Erreur lors du règlement',
                                confirmButtonColor: '#EF4444'
                            });
                        }
                    },
                    error: function() {
                        Swal.fire({
                            icon: 'error',
                            title: 'Erreur serveur',
                            text: 'Une erreur inattendue s\'est produite',
                            confirmButtonColor: '#EF4444'
                        });
                    },
                    complete: function() {
                        // Restore button state
                        submitBtn.html(originalText).prop('disabled', false);
                    }
                });
            });

            // Export report functionality
            $('#export-report').on('click', function() {
                const supplier = '<?php echo addslashes($supplier); ?>';

                Swal.fire({
                    title: 'Générer le rapport',
                    text: `Créer un rapport PDF détaillé pour ${supplier} ?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#3B82F6',
                    cancelButtonColor: '#6B7280',
                    confirmButtonText: 'Générer',
                    cancelButtonText: 'Annuler',
                    showLoaderOnConfirm: true,
                    preConfirm: () => {
                        // Generate report URL
                        const reportUrl = `../reports/supplier_credit_report.php?supplier=${encodeURIComponent(supplier)}`;
                        window.open(reportUrl, '_blank');
                    }
                });
            });

            // Redirect to supplier edit page
            $('#edit-supplier-btn').on('click', function() {
                const id = $(this).data('id');
                window.location.href = 'fournisseurs.php?edit=' + id;
            });

            // Add smooth scrolling for better UX
            $('html').css('scroll-behavior', 'smooth');

            // Animate progress bars on load
            setTimeout(() => {
                $('.progress-fill').each(function() {
                    const width = $(this).css('width');
                    $(this).css('width', '0').animate({
                        width: width
                    }, 1000);
                });
            }, 500);
        });
    </script>
</body>

</html>