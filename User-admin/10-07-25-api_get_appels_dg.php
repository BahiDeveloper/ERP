<?php
// api_get_appels_dg.php - API corrigée pour récupérer les appels de fonds pour la DG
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
    
    // ✅ VERIFICATION ET CREATION DES COLONNES MANQUANTES
    try {
        $check_columns_query = "
            SELECT COLUMN_NAME 
            FROM INFORMATION_SCHEMA.COLUMNS 
            WHERE TABLE_SCHEMA = DATABASE() 
            AND TABLE_NAME = 'appels_fonds_elements' 
            AND COLUMN_NAME IN ('nb_modifications', 'date_derniere_modification', 'modifie_par')
        ";
        $existing_columns = $pdo->query($check_columns_query)->fetchAll(PDO::FETCH_COLUMN);

        // Ajouter les colonnes manquantes si nécessaire
        if (!in_array('nb_modifications', $existing_columns)) {
            $pdo->exec("ALTER TABLE appels_fonds_elements ADD COLUMN nb_modifications int(11) DEFAULT 0");
            error_log("Colonne nb_modifications ajoutée à appels_fonds_elements");
        }
        if (!in_array('date_derniere_modification', $existing_columns)) {
            $pdo->exec("ALTER TABLE appels_fonds_elements ADD COLUMN date_derniere_modification timestamp NULL DEFAULT NULL");
            error_log("Colonne date_derniere_modification ajoutée à appels_fonds_elements");
        }
        if (!in_array('modifie_par', $existing_columns)) {
            $pdo->exec("ALTER TABLE appels_fonds_elements ADD COLUMN modifie_par int(11) DEFAULT NULL");
            error_log("Colonne modifie_par ajoutée à appels_fonds_elements");
        }
    } catch (Exception $e) {
        error_log("Erreur lors de la vérification/création des colonnes: " . $e->getMessage());
        // Continue même en cas d'erreur de création de colonnes
    }
    
    // Construction de la requête selon le filtre - CORRECTION MAJEURE
    $whereConditions = [];
    $params = [];
    
    switch ($filter) {
        case 'a_valider':
            // ✅ CORRECTION : AF validées par Finance qui doivent aller chez DG
            $whereConditions[] = "af.statut_finance = 'valide'";
            $whereConditions[] = "af.statut_admin = 'en_attente'";
            break;
            
        case 'valides_dg':
            // AF validées effectivement par DG
            $whereConditions[] = "af.statut_admin = 'valide'";
            break;
            
        case 'rejetes_dg':
            // AF rejetées effectivement par DG
            $whereConditions[] = "af.statut_admin = 'rejete'";
            break;
            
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
    
    // ✅ REQUETE PRINCIPALE AVEC GESTION DES COLONNES POTENTIELLEMENT MANQUANTES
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
            
            -- Progression globale (% d'éléments traités par DG)
            CASE 
                WHEN (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide') = 0 THEN 0
                ELSE ROUND(
                    (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut IN ('valide_effectif', 'rejet_effectif')) * 100.0 / 
                    (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide'), 0
                )
            END as progression,
            
            -- ✅ NOMBRE DE MODIFICATIONS - VERSION ROBUSTE
            COALESCE((
                SELECT COUNT(*) 
                FROM appels_fonds_modifications afm 
                WHERE afm.appel_fonds_id = af.id
            ), 0) as nb_modifications_table,
            
            -- Tentative de récupération depuis la colonne nb_modifications (peut ne pas exister)
            COALESCE((
                SELECT SUM(
                    CASE 
                        WHEN COLUMN_EXISTS('appels_fonds_elements', 'nb_modifications') 
                        THEN COALESCE(afe.nb_modifications, 0)
                        ELSE 0
                    END
                ) 
                FROM appels_fonds_elements afe 
                WHERE afe.appel_fonds_id = af.id
            ), 0) as nb_modifications_elements
             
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
    
    // ✅ VERSION ALTERNATIVE SI LA REQUETE PRECEDENTE ECHOUE
    $simple_query = "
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
            
            -- Progression globale (% d'éléments traités par DG)
            CASE 
                WHEN (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide') = 0 THEN 0
                ELSE ROUND(
                    (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut IN ('valide_effectif', 'rejet_effectif')) * 100.0 / 
                    (SELECT COUNT(*) FROM appels_fonds_elements afe WHERE afe.appel_fonds_id = af.id AND afe.statut_finance = 'valide'), 0
                )
            END as progression,
            
            -- Nombre de modifications depuis la table des modifications uniquement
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
    
    // ✅ EXECUTION AVEC FALLBACK
    try {
        $stmt = $pdo->prepare($simple_query);
        $stmt->execute($params);
        $appels = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        error_log("Erreur requête principale: " . $e->getMessage());
        throw new Exception("Erreur lors de l'exécution de la requête: " . $e->getMessage());
    }
    
    // ✅ POST-TRAITEMENT : Calculer nb_modifications pour chaque appel
    foreach ($appels as &$appel) {
        // Si nb_modifications n'est pas défini ou est 0, essayer de le calculer
        if (!isset($appel['nb_modifications']) || $appel['nb_modifications'] == 0) {
            try {
                // Compter depuis la table appels_fonds_modifications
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
    
    // Formatage des données pour le frontend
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
        'version' => 'fixed_columns_v1'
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
?>