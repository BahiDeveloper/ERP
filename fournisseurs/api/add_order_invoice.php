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
if ($orderId <= 0) {
    echo json_encode(['success' => false, 'message' => "ID de commande manquant"]);
    exit();
}

if (!isset($_FILES['invoice_file']) || $_FILES['invoice_file']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['success' => false, 'message' => "Fichier de facture requis"]);
    exit();
}

include_once '../../database/connection.php';

try {
    $stmt = $pdo->prepare('SELECT fournisseur FROM purchase_orders WHERE id = ?');
    $stmt->execute([$orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        echo json_encode(['success' => false, 'message' => "Bon de commande introuvable"]);
        exit();
    }

    // Vérifier le délai de paiement du fournisseur
    $delayStmt = $pdo->prepare('SELECT delai_paiement FROM fournisseurs WHERE nom = ?');
    $delayStmt->execute([$order['fournisseur']]);
    $supplier = $delayStmt->fetch(PDO::FETCH_ASSOC);
    if (!$supplier || $supplier['delai_paiement'] === null) {
        echo json_encode(['success' => false, 'message' => "Délai de paiement manquant pour ce fournisseur"]);
        exit();
    }

    $year = date('Y');
    $month = date('m');
    $dir = __DIR__ . '/../../uploads/order_invoices/' . $year . '/' . $month . '/';
    if (!is_dir($dir)) {
        mkdir($dir, 0777, true);
    }

    $originalName = $_FILES['invoice_file']['name'];
    $ext = pathinfo($originalName, PATHINFO_EXTENSION);
    $filename = 'order_invoice_' . uniqid() . '_' . time() . '.' . $ext;
    $target = $dir . $filename;

    $allowed = ['pdf','doc','docx','xls','xlsx','jpg','jpeg','png','gif'];
    if (!in_array(strtolower($ext), $allowed)) {
        echo json_encode(['success' => false, 'message' => 'Type de fichier non autorisé']);
        exit();
    }
    if (!move_uploaded_file($_FILES['invoice_file']['tmp_name'], $target)) {
        echo json_encode(['success' => false, 'message' => "Erreur lors de l'upload"]);
        exit();
    }

    $relative = 'uploads/order_invoices/' . $year . '/' . $month . '/' . $filename;

    $inv = $pdo->prepare('INSERT INTO invoices (file_path, original_filename, file_type, file_size, upload_date, upload_user_id, supplier, notes) VALUES (:path, :orig, :type, :size, NOW(), :user, :supplier, :notes)');
    $inv->execute([
        ':path' => '/' . $relative,
        ':orig' => $originalName,
        ':type' => mime_content_type($target),
        ':size' => filesize($target),
        ':user' => $_SESSION['user_id'],
        ':supplier' => $order['fournisseur'],
        ':notes' => 'Facture commande #' . $orderId
    ]);
    $invoiceId = $pdo->lastInsertId();

    // Enregistrer aussi l\'association avec le bon de commande
    $link = $pdo->prepare('INSERT INTO supplier_credit_payment_invoices (purchase_order_id, file_path, original_filename, file_type, file_size) VALUES (:order_id, :path, :orig, :type, :size)');
    $link->execute([
        ':order_id' => $orderId,
        ':path' => '/' . $relative,
        ':orig' => $originalName,
        ':type' => mime_content_type($target),
        ':size' => filesize($target)
    ]);

    echo json_encode(['success' => true, 'invoice_id' => $invoiceId]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
