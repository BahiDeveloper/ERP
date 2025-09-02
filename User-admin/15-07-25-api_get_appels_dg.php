<?php
// api_get_appels_dg.php - API modifiée pour récupérer les éléments rejetés
header('Content-Type: application/json');
session_start();

// Vérification des droits d'accès
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé - DG requis']);
    exit;
}

require_once '../database/connection.php';

try {
    $filter = $_GET['filter'] ?? 'a_valider';
    $current_user_id = $_SESSION['user_id'];
    
    // Construction de la requête selon le filtre
    $whereConditions = [];
    $params = [];
    
    switch ($filter) {
        case 'a_valider':
            // AF validées par Finance qui doivent aller chez DG
            $whereConditions[] = "af.statut_finance = 'valide'";
            $whereConditions[] = "af.statut_admin = 'en_attente'";
            break;
            
        case 'valides_dg':
            // AF validées effectivement par DG
            $whereConditions[] = "af.statut_admin = 'valide'";
            break;
            
        case 'rejetes_dg':
            // ✅ NOUVELLE LOGIQUE : Éléments rejetés par DG
            return getElementsRejetes($pdo, $current_user_id);
            
        case 'partiellement_valides':
            // AF partiellement validées par DG
            $whereConditions[] = "af.statut_admin = 'partiellement_valide'";
            break;
            
        case 'tous':
            // Tous les AF qui ont été traités par Finance
            $whereConditions[] = "af.statut_finance IN ('valide', 'partiellement_valide', 'rejete')";
            break;
    }
    
    $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Requête principale pour les autres filtres (inchangée)
    $query = "
        SELECT 
            af.id,
            af.code_appel,
            af.designation,
            af.justification,
            af.entite,
            af.departement,
            af.montant_total,
            af.statut,
            af.statut_finance,
            af.statut_admin,
            af.date_creation,
            af.date_validation,
            af.date_validation_admin,
            af.validé_par,
            af.validé_par_admin,
            af.user_id,
            u.name as demandeur_nom,
            vf.name as validateur_finance_nom,
            va.name as validateur_admin_nom,
            cat.nom as categorie_nom,
            
            -- Statistiques des éléments par statut Finance
            (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id) as nb_elements_total,
            (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide') as nb_elements_valides_finance,
            (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'rejete') as nb_elements_rejetes_finance,
            
            -- Statistiques des éléments par statut Admin/DG
            (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut = 'valide_effectif') as nb_elements_valides_dg,
            (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut = 'rejet_effectif') as nb_elements_rejetes_dg,
            
            -- Montants selon validation
            (SELECT COALESCE(SUM(afe.montant_total), 0) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide') as montant_valide_finance,
            (SELECT COALESCE(SUM(afe.montant_total), 0) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut = 'valide_effectif') as montant_valide_dg,
            
            -- Progression globale
            CASE 
                WHEN (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide') = 0 THEN 0
                ELSE ROUND(
                    (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut IN ('valide_effectif', 'rejet_effectif')) * 100.0 / 
                    (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide'), 0
                )
            END as progression,
            
            -- Nombre de modifications
            COALESCE((
                SELECT COUNT(*) 
                FROM appels_fonds_modifications afm 
                WHERE afm.appel_fonds_id = af.id
            ), 0) as nb_modifications
            
        FROM appels_fonds af
        LEFT JOIN users_exp u ON af.user_id = u.id
        LEFT JOIN users_exp vf ON af.validé_par = vf.id
        LEFT JOIN users_exp va ON af.validé_par_admin = va.id
        LEFT JOIN categorie_appels cat ON af.categorie_id = cat.id
        $whereClause
        ORDER BY 
            CASE 
                WHEN af.statut_admin = 'en_attente' THEN 1
                WHEN af.statut_admin = 'partiellement_valide' THEN 2
                ELSE 3
            END,
            af.date_creation DESC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $appels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Post-traitement pour calculer nb_modifications
    foreach ($appels as &$appel) {
        if (!isset($appel['nb_modifications']) || $appel['nb_modifications'] == 0) {
            try {
                $count_modif_query = "
                    SELECT COUNT(*) as total_modif
                    FROM appels_fonds_modifications afm 
                    WHERE afm.appel_fonds_id = ?
                ";
                $count_stmt = $pdo->prepare($count_modif_query);
                $count_stmt->execute([$appel['id']]);
                $count_result = $count_stmt->fetch(PDO::FETCH_ASSOC);
                $appel['nb_modifications'] = (int)$count_result['total_modif'];
            } catch (Exception $e) {
                $appel['nb_modifications'] = 0;
            }
        }
    }
    
    // Formatage des données
    foreach ($appels as &$appel) {
        $appel['montant_total'] = (float)$appel['montant_total'];
        $appel['montant_valide_finance'] = (float)$appel['montant_valide_finance'];
        $appel['montant_valide_dg'] = (float)$appel['montant_valide_dg'];
        $appel['progression'] = (float)$appel['progression'];
        $appel['nb_modifications'] = (int)$appel['nb_modifications'];
        $appel['date_creation_formatted'] = date('d/m/Y H:i', strtotime($appel['date_creation']));
        
        if ($appel['date_validation']) {
            $appel['date_validation_formatted'] = date('d/m/Y H:i', strtotime($appel['date_validation']));
        }
        if ($appel['date_validation_admin']) {
            $appel['date_validation_admin_formatted'] = date('d/m/Y H:i', strtotime($appel['date_validation_admin']));
        }
    }
    
    echo json_encode([
        'success' => true,
        'data' => $appels,
        'total' => count($appels),
        'filter_applied' => $filter,
        'timestamp' => date('Y-m-d H:i:s'),
        'user_context' => [
            'user_id' => $current_user_id,
            'user_type' => $_SESSION['user_type']
        ],
        'version' => 'elements_rejetes_v1'
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API get appels DG: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des appels: ' . $e->getMessage(),
        'debug_info' => [
            'filter' => $filter ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}

// ✅ NOUVELLE FONCTION : Récupérer les éléments rejetés
function getElementsRejetes($pdo, $current_user_id) {
    try {
        $query = "
            SELECT 
                af.code_appel,
                af.designation as appel_designation,
                af.entite,
                af.departement,
                af.date_creation as appel_date_creation,
                afe.id as element_id,
                afe.designation as element_designation,
                afe.unite,
                afe.quantite,
                afe.prix_unitaire,
                afe.montant_total,
                afe.statut as element_statut,
                afe.commentaire_validation_effective as motif_rejet,
                afe.date_validation_effective as date_rejet,
                afe.validateur_effectif_id,
                u_demandeur.name as demandeur_nom,
                u_validateur.name as validateur_nom
            FROM appels_fonds_elements afe
            INNER JOIN appels_fonds af ON afe.appel_fonds_id = af.id
            LEFT JOIN users_exp u_demandeur ON af.user_id = u_demandeur.id
            LEFT JOIN users_exp u_validateur ON afe.validateur_effectif_id = u_validateur.id
            WHERE afe.statut = 'rejet_effectif'
            ORDER BY afe.date_validation_effective DESC, af.code_appel ASC
        ";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute();
        $elements_rejetes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Formatage des données
        foreach ($elements_rejetes as &$element) {
            $element['quantite'] = (float)$element['quantite'];
            $element['prix_unitaire'] = (float)$element['prix_unitaire'];
            $element['montant_total'] = (float)$element['montant_total'];
            $element['date_rejet_formatted'] = $element['date_rejet'] ? 
                date('d/m/Y H:i', strtotime($element['date_rejet'])) : '';
            $element['appel_date_creation_formatted'] = date('d/m/Y H:i', strtotime($element['appel_date_creation']));
        }
        
        echo json_encode([
            'success' => true,
            'data' => $elements_rejetes,
            'total' => count($elements_rejetes),
            'filter_applied' => 'rejetes_dg',
            'data_type' => 'elements_rejetes', // ✅ Indicateur pour le frontend
            'timestamp' => date('Y-m-d H:i:s'),
            'user_context' => [
                'user_id' => $current_user_id,
                'user_type' => $_SESSION['user_type']
            ],
            'version' => 'elements_rejetes_v1'
        ]);
        
        return true;
        
    } catch (Exception $e) {
        error_log("Erreur lors de la récupération des éléments rejetés: " . $e->getMessage());
        
        echo json_encode([
            'success' => false,
            'message' => 'Erreur lors de la récupération des éléments rejetés: ' . $e->getMessage(),
            'debug_info' => [
                'user_id' => $current_user_id,
                'error_line' => $e->getLine(),
                'error_file' => basename($e->getFile())
            ]
        ]);
        
        return false;
    }
}
?>