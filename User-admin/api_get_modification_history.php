<?php
// api_get_modification_history.php - API pour récupérer l'historique des modifications d'un élément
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
    $element_id = $_GET['element_id'] ?? '';
    
    if (empty($element_id)) {
        throw new Exception('ID de l\'élément manquant');
    }
    
    $current_user_id = $_SESSION['user_id'];
    
    // Vérifier que l'utilisateur a accès à cet élément
    $access_query = "
        SELECT af.user_id, af.code_appel, afe.designation
        FROM appels_fonds_elements afe
        JOIN appels_fonds af ON afe.appel_fonds_id = af.id
        WHERE afe.id = ?
    ";
    $access_stmt = $pdo->prepare($access_query);
    $access_stmt->execute([$element_id]);
    $access_info = $access_stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$access_info) {
        throw new Exception('Élément non trouvé');
    }
    
    // Vérifier les droits d'accès
    $user_type = $_SESSION['user_type'] ?? '';
    if ($user_type !== 'admin' && $user_type !== 'finance' && $access_info['user_id'] != $current_user_id) {
        throw new Exception('Accès non autorisé à cet élément');
    }
    
    // Récupérer l'historique des modifications depuis la vraie table
    $modifications_query = "
        SELECT 
            afm.*,
            u.name as modificateur_nom,
            u.email as modificateur_email,
            DATE_FORMAT(afm.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatted
        FROM appels_fonds_modifications afm
        LEFT JOIN users_exp u ON afm.modifie_par = u.id
        WHERE afm.element_id = ?
        ORDER BY afm.date_modification DESC
    ";
    
    $modifications_stmt = $pdo->prepare($modifications_query);
    $modifications_stmt->execute([$element_id]);
    $modifications = $modifications_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formatage des données pour le frontend
    foreach ($modifications as &$modification) {
        $modification['ancienne_quantite'] = (float)$modification['ancienne_quantite'];
        $modification['ancien_prix_unitaire'] = (float)$modification['ancien_prix_unitaire'];
        $modification['ancien_montant_total'] = (float)$modification['ancien_montant_total'];
        $modification['nouvelle_quantite'] = (float)$modification['nouvelle_quantite'];
        $modification['nouveau_prix_unitaire'] = (float)$modification['nouveau_prix_unitaire'];
        $modification['nouveau_montant_total'] = (float)$modification['nouveau_montant_total'];
        
        // Calculer la différence de montant
        $modification['difference_montant'] = $modification['nouveau_montant_total'] - $modification['ancien_montant_total'];
        $modification['difference_montant_formatted'] = number_format($modification['difference_montant'], 0, ',', ' ') . ' FCFA';
        
        // Indicateur de type de changement
        if ($modification['difference_montant'] > 0) {
            $modification['type_changement'] = 'augmentation';
        } elseif ($modification['difference_montant'] < 0) {
            $modification['type_changement'] = 'diminution';
        } else {
            $modification['type_changement'] = 'ajustement';
        }
    }
    
    // Statistiques de modification pour cet élément
    $stats_query = "
        SELECT 
            COUNT(*) as nb_total_modifications,
            MIN(afm.date_modification) as premiere_modification,
            MAX(afm.date_modification) as derniere_modification,
            COUNT(DISTINCT afm.modifie_par) as nb_modificateurs_differents,
            SUM(CASE WHEN afm.nouveau_montant_total > afm.ancien_montant_total THEN 1 ELSE 0 END) as nb_augmentations,
            SUM(CASE WHEN afm.nouveau_montant_total < afm.ancien_montant_total THEN 1 ELSE 0 END) as nb_diminutions
        FROM appels_fonds_modifications afm
        WHERE afm.element_id = ?
    ";
    
    $stats_stmt = $pdo->prepare($stats_query);
    $stats_stmt->execute([$element_id]);
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer l'état actuel de l'élément pour comparaison
    $current_state_query = "
        SELECT 
            afe.designation,
            afe.quantite,
            afe.prix_unitaire,
            afe.montant_total,
            afe.unite,
            afe.nb_modifications,
            afe.date_derniere_modification
        FROM appels_fonds_elements afe
        WHERE afe.id = ?
    ";
    
    $current_stmt = $pdo->prepare($current_state_query);
    $current_stmt->execute([$element_id]);
    $current_state = $current_stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'modifications' => $modifications,
        'stats' => [
            'nb_total_modifications' => (int)($stats['nb_total_modifications'] ?? 0),
            'premiere_modification' => $stats['premiere_modification'],
            'derniere_modification' => $stats['derniere_modification'],
            'nb_modificateurs_differents' => (int)($stats['nb_modificateurs_differents'] ?? 0),
            'nb_augmentations' => (int)($stats['nb_augmentations'] ?? 0),
            'nb_diminutions' => (int)($stats['nb_diminutions'] ?? 0)
        ],
        'element_info' => [
            'designation' => $access_info['designation'],
            'code_appel' => $access_info['code_appel'],
            'etat_actuel' => $current_state
        ],
        'user_context' => [
            'user_id' => $current_user_id,
            'user_type' => $user_type,
            'can_modify' => ($user_type === 'admin' || $access_info['user_id'] == $current_user_id)
        ],
        'timestamp' => date('Y-m-d H:i:s')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API historique modifications: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération de l\'historique: ' . $e->getMessage(),
        'debug_info' => [
            'element_id' => $element_id ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}
?>