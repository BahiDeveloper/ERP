<?php
// api_get_element_details.php - API pour récupérer les détails d'un élément
header('Content-Type: application/json');
session_start();

// Vérification de la connexion utilisateur
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé - Connexion requise']);
    exit;
}

require_once '../database/connection.php';

try {
    $element_id = $_GET['id'] ?? '';
    
    if (empty($element_id)) {
        throw new Exception('ID de l\'élément manquant');
    }
    
    $current_user_id = $_SESSION['user_id'];
    $user_type = $_SESSION['user_type'] ?? '';
    
    // Récupérer les détails de l'élément avec les informations de l'appel associé
    $element_query = "
        SELECT 
            afe.*,
            af.code_appel,
            af.user_id as appel_user_id,
            af.statut as appel_statut,
            af.statut_finance as appel_statut_finance,
            af.statut_admin as appel_statut_admin,
            af.entite,
            af.departement,
            demandeur.name as demandeur_nom,
            validateur_finance.name as validateur_finance_nom,
            validateur_admin.name as validateur_admin_nom,
            modificateur.name as modificateur_nom,
            cat.nom as categorie_nom
        FROM appels_fonds_elements afe
        JOIN appels_fonds af ON afe.appel_fonds_id = af.id
        LEFT JOIN users_exp demandeur ON af.user_id = demandeur.id
        LEFT JOIN users_exp validateur_finance ON afe.validé_par = validateur_finance.id
        LEFT JOIN users_exp validateur_admin ON afe.validé_par_admin = validateur_admin.id
        LEFT JOIN users_exp modificateur ON afe.modifie_par = modificateur.id
        LEFT JOIN categorie_appels cat ON af.categorie_id = cat.id
        WHERE afe.id = ?
    ";
    
    $element_stmt = $pdo->prepare($element_query);
    $element_stmt->execute([$element_id]);
    $element = $element_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$element) {
        throw new Exception('Élément non trouvé');
    }
    
    // Vérifier les droits d'accès
    $can_view = false;
    $can_modify = false;
    
    if ($user_type === 'admin') {
        // DG peut tout voir et modifier
        $can_view = true;
        $can_modify = ($element['appel_statut_admin'] === 'en_attente' || 
                      $element['appel_statut_admin'] === 'partiellement_valide');
    } elseif ($user_type === 'finance') {
        // Finance peut voir tous les AF et modifier si pas encore validé par Finance
        $can_view = true;
        $can_modify = ($element['statut_finance'] === 'en_attente');
    } elseif ($element['appel_user_id'] == $current_user_id) {
        // Demandeur peut voir ses AF et modifier si pas encore validé
        $can_view = true;
        $can_modify = ($element['appel_statut'] === 'en_attente' || 
                      $element['appel_statut'] === 'rejete') &&
                      $element['statut_finance'] === 'en_attente';
    }
    
    if (!$can_view) {
        throw new Exception('Accès non autorisé à cet élément');
    }
    
    // Récupérer l'historique des modifications récentes
    $recent_modifications_query = "
        SELECT 
            afm.*,
            u.name as modificateur_nom,
            DATE_FORMAT(afm.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatted
        FROM appels_fonds_modifications afm
        LEFT JOIN users_exp u ON afm.modifie_par = u.id
        WHERE afm.element_id = ?
        ORDER BY afm.date_modification DESC
        LIMIT 5
    ";
    
    $recent_stmt = $pdo->prepare($recent_modifications_query);
    $recent_stmt->execute([$element_id]);
    $recent_modifications = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatage des données pour le frontend
    $element['quantite'] = (float)$element['quantite'];
    $element['quantite_initiale'] = (float)$element['quantite_initiale'];
    $element['prix_unitaire'] = (float)$element['prix_unitaire'];
    $element['prix_unitaire_initiale'] = (float)$element['prix_unitaire_initiale'];
    $element['montant_total'] = (float)$element['montant_total'];
    $element['montant_total_initial'] = (float)$element['montant_total_initial'];
    $element['nb_modifications'] = (int)$element['nb_modifications'];
    
    // Calculs dérivés
    $element['changement_quantite'] = $element['quantite'] - $element['quantite_initiale'];
    $element['changement_prix'] = $element['prix_unitaire'] - $element['prix_unitaire_initiale'];
    $element['changement_montant'] = $element['montant_total'] - $element['montant_total_initial'];
    
    // Déterminer le statut effectif de l'élément pour affichage
    $element['statut_effectif'] = $element['statut']; // C'est le statut final (DG)
    
    // Informations sur les dates
    if ($element['date_validation']) {
        $element['date_validation_formatted'] = date('d/m/Y H:i', strtotime($element['date_validation']));
    }
    if ($element['date_validation_admin']) {
        $element['date_validation_admin_formatted'] = date('d/m/Y H:i', strtotime($element['date_validation_admin']));
    }
    if ($element['date_validation_effective']) {
        $element['date_validation_effective_formatted'] = date('d/m/Y H:i', strtotime($element['date_validation_effective']));
    }
    if ($element['date_derniere_modification']) {
        $element['date_derniere_modification_formatted'] = date('d/m/Y H:i', strtotime($element['date_derniere_modification']));
    }
    
    echo json_encode([
        'success' => true,
        'element' => $element,
        'recent_modifications' => $recent_modifications,
        'permissions' => [
            'can_view' => $can_view,
            'can_modify' => $can_modify,
            'can_validate_finance' => ($user_type === 'finance' && $element['statut_finance'] === 'en_attente'),
            'can_validate_admin' => ($user_type === 'admin' && $element['statut_finance'] === 'valide' && 
                                   $element['statut'] !== 'valide_effectif' && $element['statut'] !== 'rejet_effectif')
        ],
        'user_context' => [
            'user_id' => $current_user_id,
            'user_type' => $user_type,
            'is_owner' => ($element['appel_user_id'] == $current_user_id)
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API détails élément: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des détails: ' . $e->getMessage(),
        'debug_info' => [
            'element_id' => $element_id ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}
?>