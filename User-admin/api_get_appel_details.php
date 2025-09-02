<?php
// api_get_appel_details_conditional.php - API pour récupérer détails avec boutons conditionnels
header('Content-Type: application/json');
session_start();

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit;
}

require_once '../database/connection.php';

try {
    $code_appel = $_GET['code'] ?? '';
    $user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'];
    
    if (empty($code_appel)) {
        throw new Exception('Code appel manquant');
    }
    
    // ✅ VERIFICATION ET CREATION DES COLONNES MANQUANTES AVANT TOUT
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
    
    // 1. Récupérer l'appel principal
    $appel_query = "
        SELECT 
            af.*,
            u.name as demandeur_nom,
            u.email as demandeur_email,
            u.user_type as demandeur_type,
            vf.name as validateur_finance_nom,
            va.name as validateur_admin_nom,
            cat.nom as categorie_nom,
            cat.description as categorie_description
        FROM appels_fonds af
        LEFT JOIN users_exp u ON af.user_id = u.id
        LEFT JOIN users_exp vf ON af.validé_par = vf.id
        LEFT JOIN users_exp va ON af.validé_par_admin = va.id
        LEFT JOIN categorie_appels cat ON af.categorie_id = cat.id
        WHERE af.code_appel = ?
    ";
    
    $stmt = $pdo->prepare($appel_query);
    $stmt->execute([$code_appel]);
    $appel = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$appel) {
        throw new Exception('Appel de fonds non trouvé');
    }
    
    // 2. ✅ RECUPERER LES ELEMENTS AVEC GESTION ROBUSTE DES MODIFICATIONS
    $elements_query = "
        SELECT 
            afe.*,
            afe.commentaire_admin,
            u_val_finance.name as validateur_finance_nom,
            u_val_admin.name as validateur_admin_nom,
            u_eff.name as validateur_effectif_nom,
            u_modif.name as modificateur_nom,
            
            -- Comptage depuis la table des modifications (toujours disponible)
            (SELECT COUNT(*) FROM appels_fonds_modifications afm 
             WHERE afm.element_id = afe.id) as nb_modifications_table,
            
            -- Dernière modification depuis la table des modifications
            (SELECT MAX(afm.date_modification) FROM appels_fonds_modifications afm 
             WHERE afm.element_id = afe.id) as date_derniere_modification_table,
             
            -- Informations de la dernière modification
            (SELECT afm.motif_modification FROM appels_fonds_modifications afm 
             WHERE afm.element_id = afe.id 
             ORDER BY afm.date_modification DESC LIMIT 1) as dernier_motif_modification
             
        FROM appels_fonds_elements afe
        LEFT JOIN users_exp u_val_finance ON afe.validé_par = u_val_finance.id
        LEFT JOIN users_exp u_val_admin ON afe.validé_par_admin = u_val_admin.id
        LEFT JOIN users_exp u_eff ON afe.validateur_effectif_id = u_eff.id
        LEFT JOIN users_exp u_modif ON afe.modifie_par = u_modif.id
        WHERE afe.appel_fonds_id = ?
        ORDER BY afe.id ASC
    ";
    
    $stmt = $pdo->prepare($elements_query);
    $stmt->execute([$appel['id']]);
    $elements = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 3. Calculer totaux financiers selon les niveaux
    $totaux = [
        'montant_total' => (float)$appel['montant_total'],
        'montant_valide_finance' => 0,
        'montant_valide_dg' => 0,
        'montant_rejete_finance' => 0,
        'montant_rejete_dg' => 0,
        'nb_elements_total' => count($elements),
        'nb_elements_finance_attente' => 0,
        'nb_elements_finance_valide' => 0,
        'nb_elements_finance_rejete' => 0,
        'nb_elements_dg_attente' => 0,
        'nb_elements_dg_valide' => 0,
        'nb_elements_dg_rejete' => 0,
        'nb_elements_modifies' => 0
    ];
    
    foreach ($elements as &$element) {
        // Conversion des types
        $element['quantite'] = (float)$element['quantite'];
        $element['prix_unitaire'] = (float)$element['prix_unitaire'];
        $element['montant_total'] = (float)$element['montant_total'];
        
        // ✅ GESTION ROBUSTE DU NOMBRE DE MODIFICATIONS
        // Prioriser la table des modifications, puis la colonne (si elle existe)
        $nb_modif_table = (int)($element['nb_modifications_table'] ?? 0);
        $nb_modif_colonne = 0;
        
        // Essayer de récupérer depuis la colonne nb_modifications si elle existe
        if (isset($element['nb_modifications'])) {
            $nb_modif_colonne = (int)$element['nb_modifications'];
        }
        
        // Utiliser le maximum des deux sources
        $element['nb_modifications'] = max($nb_modif_table, $nb_modif_colonne);
        
        // ✅ GESTION DE LA DATE DE DERNIERE MODIFICATION
        $date_modif_effective = null;
        
        // Prioriser la table des modifications
        if (!empty($element['date_derniere_modification_table'])) {
            $date_modif_effective = $element['date_derniere_modification_table'];
        } elseif (!empty($element['date_derniere_modification'])) {
            $date_modif_effective = $element['date_derniere_modification'];
        }
        
        $element['date_derniere_modification_effective'] = $date_modif_effective;
        
        // ✅ Comptage par niveau FINANCE
        switch ($element['statut_finance']) {
            case 'en_attente':
                $totaux['nb_elements_finance_attente']++;
                break;
            case 'valide':
                $totaux['nb_elements_finance_valide']++;
                $totaux['montant_valide_finance'] += $element['montant_total'];
                break;
            case 'rejete':
                $totaux['nb_elements_finance_rejete']++;
                $totaux['montant_rejete_finance'] += $element['montant_total'];
                break;
        }
        
        // ✅ Comptage par niveau DG (seulement si validé Finance)
        if ($element['statut_finance'] === 'valide') {
            switch ($element['statut_admin']) {
                case 'en_attente':
                    $totaux['nb_elements_dg_attente']++;
                    break;
                case 'valide_effectif':
                    $totaux['nb_elements_dg_valide']++;
                    $totaux['montant_valide_dg'] += $element['montant_total'];
                    break;
                case 'rejet_effectif':
                    $totaux['nb_elements_dg_rejete']++;
                    $totaux['montant_rejete_dg'] += $element['montant_total'];
                    break;
            }
        }
        
        if ($element['nb_modifications'] > 0) {
            $totaux['nb_elements_modifies']++;
        }
        
        // ✅ LOGIQUE DES BOUTONS SELON L'UTILISATEUR ET STATUTS
        $element['buttons'] = determineElementButtons($element, $user_type, $user_id, $appel['user_id']);
        
        // Formatage des dates
        if ($element['date_validation']) {
            $element['date_validation_formatted'] = date('d/m/Y H:i', strtotime($element['date_validation']));
        }
        if ($element['date_validation_effective']) {
            $element['date_validation_effective_formatted'] = date('d/m/Y H:i', strtotime($element['date_validation_effective']));
        }
        if ($date_modif_effective) {
            $element['date_modification_formatted'] = date('d/m/Y H:i', strtotime($date_modif_effective));
        }
    }
    
    // 4. Récupérer justificatifs
    $justificatifs_query = "
        SELECT * FROM appels_fonds_justificatifs 
        WHERE appel_fonds_id = ? 
        ORDER BY uploaded_at DESC
    ";
    $stmt = $pdo->prepare($justificatifs_query);
    $stmt->execute([$appel['id']]);
    $justificatifs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 5. Récupérer historique
    $historique_query = "
        SELECT 
            afh.*,
            u.name as user_nom,
            u.user_type,
            DATE_FORMAT(afh.created_at, '%d/%m/%Y à %H:%i') as created_at_formatted
        FROM appels_fonds_historique afh
        LEFT JOIN users_exp u ON afh.user_id = u.id
        WHERE afh.appel_fonds_id = ?
        ORDER BY afh.created_at DESC
        LIMIT 20
    ";
    $stmt = $pdo->prepare($historique_query);
    $stmt->execute([$appel['id']]);
    $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 6. ✅ Déterminer les autorisations de l'utilisateur connecté
    $context = [
        'current_user_id' => $user_id,
        'current_user_type' => $user_type,
        'is_demandeur' => $user_id == $appel['user_id'],
        'is_finance' => $user_type === 'finance',
        'is_dg' => $user_type === 'admin',
        
        // Permissions spécifiques
        'can_edit' => canUserEdit($appel, $user_type, $user_id),
        'can_validate_finance' => $user_type === 'finance',
        'can_validate_dg' => $user_type === 'admin',
        
        // Statuts de l'appel
        'appel_status' => $appel['statut'],
        'appel_status_finance' => $appel['statut_finance'],
        'appel_status_admin' => $appel['statut_admin'],
        
        // Boutons d'actions globales
        'show_finance_buttons' => shouldShowFinanceButtons($appel, $user_type),
        'show_dg_buttons' => shouldShowDGButtons($appel, $user_type),
        'show_edit_buttons' => shouldShowEditButtons($appel, $user_type, $user_id)
    ];
    
    // 7. Formatage final
    $appel['montant_total'] = (float)$appel['montant_total'];
    $appel['date_creation_formatted'] = date('d/m/Y H:i', strtotime($appel['date_creation']));
    if ($appel['date_validation']) {
        $appel['date_validation_formatted'] = date('d/m/Y H:i', strtotime($appel['date_validation']));
    }
    if ($appel['date_validation_admin']) {
        $appel['date_validation_admin_formatted'] = date('d/m/Y H:i', strtotime($appel['date_validation_admin']));
    }
    
    echo json_encode([
        'success' => true,
        'appel' => $appel,
        'elements' => $elements,
        'totaux' => $totaux,
        'justificatifs' => $justificatifs,
        'historique' => $historique,
        'context' => $context,
        'logic_version' => 'conditional_buttons_v1_fixed',
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API détails conditionnels: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug_info' => [
            'code_appel' => $code_appel ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'user_type' => $_SESSION['user_type'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}

/**
 * ✅ Détermine quels boutons afficher pour un élément selon l'utilisateur
 */
function determineElementButtons($element, $user_type, $user_id, $appel_user_id) {
    $buttons = [
        'can_edit' => false,
        'can_validate_finance' => false,
        'can_reject_finance' => false,
        'can_validate_dg' => false,
        'can_reject_dg' => false,
        'can_view_history' => false
    ];
    
    // Historique visible pour tous si modifications
    if ($element['nb_modifications'] > 0) {
        $buttons['can_view_history'] = true;
    }
    
    // ✅ FINANCE : peut valider/rejeter seulement si statut_finance = 'en_attente'
    if ($user_type === 'finance' && $element['statut_finance'] === 'en_attente') {
        $buttons['can_validate_finance'] = true;
        $buttons['can_reject_finance'] = true;
        $buttons['can_edit'] = true; // Finance peut modifier en attente
    }
    
    // ✅ DG : peut valider/rejeter seulement si statut_finance = 'valide' ET statut_admin = 'en_attente'
    if ($user_type === 'admin' && 
        $element['statut_finance'] === 'valide' && 
        $element['statut_admin'] === 'en_attente') {
        $buttons['can_validate_dg'] = true;
        $buttons['can_reject_dg'] = true;
        $buttons['can_edit'] = true; // DG peut modifier éléments validés Finance
    }
    
    // ✅ DEMANDEUR : peut seulement voir (pas de boutons d'action)
    if ($user_id == $appel_user_id) {
        // Le demandeur ne peut que consulter
        $buttons['can_view_history'] = $element['nb_modifications'] > 0;
    }
    
    return $buttons;
}

/**
 * ✅ Détermine si l'utilisateur peut éditer l'appel
 */
function canUserEdit($appel, $user_type, $user_id) {
    // Demandeur peut éditer seulement si en_attente complet
    if ($user_id == $appel['user_id']) {
        return $appel['statut'] === 'en_attente';
    }
    
    // Finance et DG peuvent toujours éditer (avec restrictions sur éléments)
    return in_array($user_type, ['finance', 'admin']);
}

/**
 * ✅ Détermine si afficher boutons Finance globaux
 */
function shouldShowFinanceButtons($appel, $user_type) {
    if ($user_type !== 'finance') return false;
    
    // Afficher si au moins un élément en attente Finance
    return $appel['statut_finance'] === 'en_attente' || $appel['statut_finance'] === 'partiellement_valide';
}

/**
 * ✅ Détermine si afficher boutons DG globaux
 */
function shouldShowDGButtons($appel, $user_type) {
    if ($user_type !== 'admin') return false;
    
    // Afficher si Finance a validé des éléments
    return $appel['statut_finance'] === 'valide' || $appel['statut_finance'] === 'partiellement_valide';
}

/**
 * ✅ Détermine si afficher boutons d'édition
 */
function shouldShowEditButtons($appel, $user_type, $user_id) {
    // Demandeur peut éditer si complètement en attente
    if ($user_id == $appel['user_id']) {
        return $appel['statut'] === 'en_attente';
    }
    
    // Finance et DG peuvent toujours voir boutons d'édition
    return in_array($user_type, ['finance', 'admin']);
}
?>