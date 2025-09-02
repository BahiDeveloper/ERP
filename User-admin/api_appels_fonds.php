<?php
session_start();
header('Content-Type: application/json');

// Vérifications de sécurité
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

require_once '../database/connection.php';

try {
    $code_appel = $_GET['code'] ?? '';
    $filter = $_GET['filter'] ?? 'all';
    
    if (empty($code_appel)) {
        throw new Exception('Code d\'appel manquant');
    }
    
    // Récupérer les informations de l'appel
    $appel_query = "SELECT af.*, 
                           u.name as demandeur_nom, 
                           u.email as demandeur_email,
                           vf.name as validateur_nom,
                           vef.name as validateur_effectif_nom,
                           DATE_FORMAT(af.date_creation, '%d/%m/%Y à %H:%i') as date_creation_formatted,
                           DATE_FORMAT(af.date_validation, '%d/%m/%Y à %H:%i') as date_validation_formatted
                    FROM appels_fonds af
                    LEFT JOIN users_exp u ON af.user_id = u.id
                    LEFT JOIN users_exp vf ON af.validé_par = vf.id
                    LEFT JOIN users_exp vef ON af.validateur_effectif_id = vef.id
                    WHERE af.code_appel = ?";
    
    $stmt = $pdo->prepare($appel_query);
    $stmt->execute([$code_appel]);
    $appel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appel) {
        throw new Exception('Appel de fonds non trouvé');
    }
    
    // Récupérer les éléments selon le filtre
    $elements_query = "SELECT afe.*, 
                              CASE 
                                  WHEN afe.statut = 'en_attente' THEN 'En attente'
                                  WHEN afe.statut = 'valide' THEN 'Validé (Finance)'
                                  WHEN afe.statut = 'valide_effectif' THEN 'Validé effectivement'
                                  WHEN afe.statut = 'rejete' THEN 'Rejeté'
                                  WHEN afe.statut = 'rejet_effectif' THEN 'Rejeté effectivement'
                                  ELSE afe.statut
                              END as statut_libelle,
                              ve.name as validateur_nom,
                              vef.name as validateur_effectif_nom,
                              DATE_FORMAT(afe.date_validation, '%d/%m/%Y à %H:%i') as date_validation_formatted,
                              DATE_FORMAT(afe.date_validation_effective, '%d/%m/%Y à %H:%i') as date_validation_effective_formatted
                       FROM appels_fonds_elements afe
                       LEFT JOIN users_exp ve ON afe.validé_par = ve.id
                       LEFT JOIN users_exp vef ON afe.validateur_effectif_id = vef.id
                       WHERE afe.appel_fonds_id = ?";
    
    $params = [$appel['id']];
    
    // Appliquer le filtre si spécifié
    switch ($filter) {
        case 'valide':
            $elements_query .= " AND afe.statut = 'valide'";
            break;
        case 'valide_effectif':
            $elements_query .= " AND afe.statut = 'valide_effectif'";
            break;
        case 'en_attente':
            $elements_query .= " AND afe.statut = 'en_attente'";
            break;
        case 'rejete':
            $elements_query .= " AND afe.statut IN ('rejete', 'rejet_effectif')";
            break;
        case 'rejet_effectif':
            $elements_query .= " AND afe.statut = 'rejet_effectif'";
            break;
    }
    
    $elements_query .= " ORDER BY afe.id ASC";
    
    $stmt = $pdo->prepare($elements_query);
    $stmt->execute($params);
    $elements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer les justificatifs
    $justificatifs_query = "SELECT * FROM appels_fonds_justificatifs 
                           WHERE appel_fonds_id = ? 
                           ORDER BY uploaded_at DESC";
    
    $stmt = $pdo->prepare($justificatifs_query);
    $stmt->execute([$appel['id']]);
    $justificatifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Récupérer l'historique
    $historique_query = "SELECT h.*, u.name as user_nom,
                                DATE_FORMAT(h.created_at, '%d/%m/%Y à %H:%i') as created_at_formatted
                        FROM appels_fonds_historique h
                        LEFT JOIN users_exp u ON h.user_id = u.id
                        WHERE h.appel_fonds_id = ?
                        ORDER BY h.created_at DESC";
    
    $stmt = $pdo->prepare($historique_query);
    $stmt->execute([$appel['id']]);
    $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer les totaux selon le filtre
    $totaux_query = "SELECT 
                        COUNT(*) as nb_elements,
                        COALESCE(SUM(montant_total), 0) as montant_total,
                        COALESCE(SUM(CASE WHEN statut = 'valide' THEN montant_total ELSE 0 END), 0) as montant_valide,
                        COALESCE(SUM(CASE WHEN statut = 'valide_effectif' THEN montant_total ELSE 0 END), 0) as montant_valide_effectif,
                        COALESCE(SUM(CASE WHEN statut = 'rejete' THEN montant_total ELSE 0 END), 0) as montant_rejete,
                        COALESCE(SUM(CASE WHEN statut = 'rejet_effectif' THEN montant_total ELSE 0 END), 0) as montant_rejete_effectif,
                        COALESCE(SUM(CASE WHEN statut = 'en_attente' THEN montant_total ELSE 0 END), 0) as montant_attente
                     FROM appels_fonds_elements 
                     WHERE appel_fonds_id = ?";
    
    $stmt = $pdo->prepare($totaux_query);
    $stmt->execute([$appel['id']]);
    $totaux = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Calculer les progressions
    $totaux['progression_finance'] = $totaux['montant_total'] > 0 ? 
        (($totaux['montant_valide'] + $totaux['montant_valide_effectif'] + $totaux['montant_rejete'] + $totaux['montant_rejete_effectif']) / $totaux['montant_total']) * 100 : 0;
    
    $totaux['progression_effective'] = $totaux['montant_total'] > 0 ? 
        (($totaux['montant_valide_effectif'] + $totaux['montant_rejete_effectif']) / $totaux['montant_total']) * 100 : 0;
    
    echo json_encode([
        'success' => true,
        'appel' => $appel,
        'elements' => $elements,
        'justificatifs' => $justificatifs,
        'historique' => $historique,
        'totaux' => $totaux,
        'filter_applied' => $filter
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API appels fonds DG: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>