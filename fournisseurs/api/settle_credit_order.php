<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Non autorisé']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Méthode invalide']);
    exit();
}

$orderId = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
$amount  = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;

if ($orderId <= 0 || $amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données manquantes']);
    exit();
}


if (!isset($_FILES['invoice_file']) || $_FILES['invoice_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => 'Document justificatif requis']);
    exit();
}

include_once '../../database/connection.php';

try {
    $stmt = $pdo->prepare("SELECT fournisseur, montant_total, status FROM purchase_orders WHERE id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        echo json_encode(['success' => false, 'message' => 'Bon de commande introuvable']);
        exit();
    }
    if ($order['status'] !== 'signed') {
        echo json_encode(['success' => false, 'message' => 'Bon de commande non signé']);
        exit();
    }

    $supplier = $order['fournisseur'];

    $year = date('Y');
    $month = date('m');

    // Upload document justificatif
    $justifDir = __DIR__ . '/../../uploads/invoices/' . $year . '/' . $month . '/';
    if (!is_dir($justifDir)) {
        mkdir($justifDir, 0777, true);
    }

    $originalName = $_FILES['invoice_file']['name'];
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $filename = 'invoice_' . uniqid() . '_' . time() . '.' . $ext;
    $targetPath = $justifDir . $filename;

    $allowed = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'gif'];
    if (!in_array(strtolower($ext), $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé']);
        exit();
    }

    if (!move_uploaded_file($_FILES['invoice_file']['tmp_name'], $targetPath)) {
        echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'upload']);
        exit();
    }

    $relativePath = 'uploads/invoices/' . $year . '/' . $month . '/' . $filename;

    // Enregistrer le règlement puis les détails associés
    $payStmt = $pdo->prepare("SELECT id FROM supplier_credit_payments WHERE purchase_order_id = ?");
    $payStmt->execute([$orderId]);
    $paymentId = $payStmt->fetchColumn();

    if (!$paymentId) {
        $insertStmt = $pdo->prepare("INSERT INTO supplier_credit_payments (purchase_order_id, user_id) VALUES (:order_id, :user_id)");
        $insertStmt->execute([
            ':order_id' => $orderId,
            ':user_id' => $_SESSION['user_id']
        ]);
        $paymentId = $pdo->lastInsertId();
    }
    
    // Récupérer la facture de paiement associée au bon de commande (si elle existe)
    $invoiceStmt = $pdo->prepare("SELECT id FROM supplier_credit_payment_invoices WHERE purchase_order_id = ? ORDER BY uploaded_at DESC LIMIT 1");
    $invoiceStmt->execute([$orderId]);
    $paymentInvoiceId = $invoiceStmt->fetchColumn();

    $detailStmt = $pdo->prepare("INSERT INTO supplier_credit_payment_details (payment_id, payment_invoices_id, amount, file_path) VALUES (:payment_id, :invoice_id, :amount, :file_path)");
    $detailStmt->execute([
        ':payment_id'  => $paymentId,
        ':invoice_id'  => $paymentInvoiceId ?: null,
        ':amount'      => $amount,
        ':file_path'   => '/' . $relativePath
    ]);

    // Mettre à jour le crédit fournisseur
    $upd = $pdo->prepare("UPDATE fournisseurs SET credit_fournisseur = GREATEST(COALESCE(credit_fournisseur,0) - :amount,0) WHERE nom = :supplier");
    $upd->execute([':amount' => $amount, ':supplier' => $supplier]);

    // Mettre à jour le statut de paiement du bon de commande
    $sumStmt = $pdo->prepare("SELECT COALESCE(SUM(scpd.amount),0) FROM supplier_credit_payments scp JOIN supplier_credit_payment_details scpd ON scpd.payment_id = scp.id WHERE scp.purchase_order_id = ?");
    $sumStmt->execute([$orderId]);
    $totalPaid = (float) $sumStmt->fetchColumn();
    $newStatus = 'unpaid';
    if ($totalPaid >= (float) $order['montant_total']) {
        $newStatus = 'paid';
    } elseif ($totalPaid > 0) {
        $newStatus = 'partial';
    }
    $statUpd = $pdo->prepare("UPDATE purchase_orders SET payment_status = :ps WHERE id = :id");
    $statUpd->execute([':ps' => $newStatus, ':id' => $orderId]);

    echo json_encode(['success' => true, 'message' => 'Règlement enregistré']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
