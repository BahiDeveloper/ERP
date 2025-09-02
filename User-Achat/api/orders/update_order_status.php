<?php
session_start();

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Utilisateur non connecté']);
    exit();
}

require_once '../../../database/connection.php';

try {
    $updatedCount = 0;
    $processedItems = [];

    // ---------- Expressions standard ----------
    $exprQuery = "
        SELECT
            ed.id AS material_id,
            am.id AS achat_id,
            ed.designation,
            (
                SELECT po.order_number
                FROM purchase_orders po
                WHERE po.status = 'signed'
                  AND LOWER(TRIM(po.fournisseur)) = LOWER(TRIM(COALESCE(am.fournisseur, f.nom)))
                  AND (
                        (po.expression_id = ed.idExpression AND po.is_multi_project = 0)
                        OR (po.is_multi_project = 1 AND JSON_CONTAINS(po.related_expressions, JSON_QUOTE(ed.idExpression)))
                      )
                  AND po.generated_at >= am.date_achat
                ORDER BY po.generated_at DESC
                LIMIT 1
            ) AS order_number
        FROM expression_dym ed
        JOIN achats_materiaux am ON BINARY am.expression_id = BINARY ed.idExpression
           AND LOWER(TRIM(am.designation)) = LOWER(TRIM(ed.designation))
           AND am.status = 'commandé'
        LEFT JOIN fournisseurs f ON am.fournisseur_id = f.id
        WHERE ed.valide_achat = 'valide_en_cours'
          AND EXISTS (
                SELECT 1 FROM purchase_orders po
                WHERE po.status = 'signed'
                  AND LOWER(TRIM(po.fournisseur)) = LOWER(TRIM(COALESCE(am.fournisseur, f.nom)))
                  AND (
                        (po.expression_id = ed.idExpression AND po.is_multi_project = 0)
                        OR (po.is_multi_project = 1 AND JSON_CONTAINS(po.related_expressions, JSON_QUOTE(ed.idExpression)))
                      )
                  AND po.generated_at >= am.date_achat
          )";

    $stmt = $pdo->prepare($exprQuery);
    $stmt->execute();
    $expressions = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($expressions as $exp) {
        $upd = $pdo->prepare("UPDATE expression_dym SET valide_achat = 'validé' WHERE id = :id AND valide_achat = 'valide_en_cours'");
        $upd->execute([':id' => $exp['material_id']]);
        if ($upd->rowCount() > 0) {
            $updatedCount++;
            $processedItems[] = [
                'type' => 'expression',
                'id' => $exp['material_id'],
                'achat_id' => $exp['achat_id'],
                'designation' => $exp['designation'],
                'bon_commande' => $exp['order_number']
            ];
        }
    }

    // ---------- Besoins système ----------
    $besoinQuery = "
        SELECT
            b.id AS material_id,
            am.id AS achat_id,
            b.designation_article AS designation,
            (
                SELECT po.order_number
                FROM purchase_orders po
                WHERE po.status = 'signed'
                  AND LOWER(TRIM(po.fournisseur)) = LOWER(TRIM(COALESCE(am.fournisseur, f2.nom)))
                  AND (
                        (po.expression_id = b.idBesoin AND po.is_multi_project = 0)
                        OR (po.is_multi_project = 1 AND JSON_CONTAINS(po.related_expressions, JSON_QUOTE(b.idBesoin)))
                      )
                  AND po.generated_at >= am.date_achat
                ORDER BY po.generated_at DESC
                LIMIT 1
            ) AS order_number
        FROM besoins b
        JOIN achats_materiaux am ON BINARY am.expression_id = BINARY b.idBesoin
           AND LOWER(TRIM(am.designation)) = LOWER(TRIM(b.designation_article))
           AND am.status = 'commandé'
        LEFT JOIN fournisseurs f2 ON am.fournisseur_id = f2.id
        WHERE b.achat_status = 'valide_en_cours'
          AND EXISTS (
                SELECT 1 FROM purchase_orders po
                WHERE po.status = 'signed'
                  AND LOWER(TRIM(po.fournisseur)) = LOWER(TRIM(COALESCE(am.fournisseur, f2.nom)))
                  AND (
                        (po.expression_id = b.idBesoin AND po.is_multi_project = 0)
                        OR (po.is_multi_project = 1 AND JSON_CONTAINS(po.related_expressions, JSON_QUOTE(b.idBesoin)))
                      )
                  AND po.generated_at >= am.date_achat
          )";

    $stmt = $pdo->prepare($besoinQuery);
    $stmt->execute();
    $besoins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($besoins as $b) {
        $upd = $pdo->prepare("UPDATE besoins SET achat_status = 'validé' WHERE id = :id AND achat_status = 'valide_en_cours'");
        $upd->execute([':id' => $b['material_id']]);
        if ($upd->rowCount() > 0) {
            $updatedCount++;
            $processedItems[] = [
                'type' => 'besoin',
                'id' => $b['material_id'],
                'achat_id' => $b['achat_id'],
                'designation' => $b['designation'],
                'bon_commande' => $b['order_number']
            ];
        }
    }

    $message = $updatedCount > 0 ? 'Statuts mis à jour avec succès' : 'Aucun statut à mettre à jour';

    header('Content-Type: application/json');
    echo json_encode([
        'success' => true,
        'message' => $message,
        'updated_count' => $updatedCount,
        'processed_items' => $processedItems
    ]);
} catch (Exception $e) {
    header('Content-Type: application/json');
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la mise à jour: ' . $e->getMessage()
    ]);
}
