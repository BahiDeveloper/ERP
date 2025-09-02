<?php
// api_get_elements_rejetes_appel.php - API pour récupérer les éléments rejetés par le DG d'un appel spécifique
session_start();
header('Content-Type: application/json');

// Vérification des droits d'accès
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé - DG requis']);
    exit();
}

require_once '../database/connection.php';

try {
    // Récupérer le code de l'appel
    $code_appel = $_GET['code'] ?? null;
    
    if (empty($code_appel)) {
        throw new Exception('Code appel manquant');
    }
    
    // Requête pour récupérer l'appel et ses éléments rejetés par le DG
    $query = "
        SELECT 
            -- Informations de l'appel
            af.id as appel_id,
            af.code_appel,
            af.designation as appel_designation,
            af.justification,
            af.montant_total,
            af.entite,
            af.departement,
            af.statut,
            af.statut_finance,
            af.statut_admin,
            af.date_creation,
            af.date_validation_admin,
            
            -- Informations du demandeur
            u.name as demandeur_nom,
            u.email as demandeur_email,
            
            -- Informations des éléments rejetés
            afe.id as element_id,
            afe.designation as element_designation,
            afe.quantite,
            afe.unite,
            afe.prix_unitaire,
            afe.montant_total as element_montant_total,
            afe.statut as element_statut,
            afe.statut_finance as element_statut_finance,
            afe.statut_admin as element_statut_admin,
            afe.commentaire_admin,
            afe.motif_rejet_admin,
            afe.date_validation_admin as element_date_rejet,
            afe.nb_modifications,
            
            -- Informations du validateur DG
            u_admin.name as validateur_dg_nom,
            
            -- Calculs
            (afe.quantite * afe.prix_unitaire) as montant_calcule
            
        FROM appels_fonds af
        JOIN appels_fonds_elements afe ON af.id = afe.appel_fonds_id
        LEFT JOIN users_exp u ON af.user_id = u.id
        LEFT JOIN users_exp u_admin ON afe.validé_par_admin = u_admin.id
        
        WHERE af.code_appel = ?
        AND afe.statut_admin = 'rejet_effectif'
        
        ORDER BY afe.date_validation_admin DESC, afe.id ASC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute([$code_appel]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($results)) {
        // Vérifier si l'appel existe
        $check_query = "SELECT id, code_appel, designation FROM appels_fonds WHERE code_appel = ?";
        $check_stmt = $pdo->prepare($check_query);
        $check_stmt->execute([$code_appel]);
        $appel_exists = $check_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$appel_exists) {
            throw new Exception('Appel de fonds non trouvé');
        } else {
            // L'appel existe mais n'a pas d'éléments rejetés par le DG
            echo json_encode([
                'success' => true,
                'message' => 'Aucun élément rejeté par le DG pour cet appel',
                'appel' => [
                    'code_appel' => $appel_exists['code_appel'],
                    'designation' => $appel_exists['designation']
                ],
                'elements_rejetes' => [],
                'statistiques' => [
                    'nb_elements_rejetes' => 0,
                    'montant_total_rejete' => 0
                ]
            ]);
            exit();
        }
    }
    
    // Extraire les informations de l'appel (même pour tous les éléments)
    $appel_info = [
        'id' => $results[0]['appel_id'],
        'code_appel' => $results[0]['code_appel'],
        'designation' => $results[0]['appel_designation'],
        'justification' => $results[0]['justification'],
        'montant_total' => $results[0]['montant_total'],
        'entite' => $results[0]['entite'],
        'departement' => $results[0]['departement'],
        'statut' => $results[0]['statut'],
        'statut_finance' => $results[0]['statut_finance'],
        'statut_admin' => $results[0]['statut_admin'],
        'date_creation' => $results[0]['date_creation'],
        'date_validation_admin' => $results[0]['date_validation_admin'],
        'demandeur_nom' => $results[0]['demandeur_nom'],
        'demandeur_email' => $results[0]['demandeur_email']
    ];
    
    // Extraire et formater les éléments rejetés
    $elements_rejetes = [];
    $montant_total_rejete = 0;
    
    foreach ($results as $row) {
        $element = [
            'id' => $row['element_id'],
            'designation' => $row['element_designation'],
            'quantite' => floatval($row['quantite']),
            'unite' => $row['unite'],
            'prix_unitaire' => floatval($row['prix_unitaire']),
            'montant_total' => floatval($row['element_montant_total']),
            'statut' => $row['element_statut'],
            'statut_finance' => $row['element_statut_finance'],
            'statut_admin' => $row['element_statut_admin'],
            'commentaire_admin' => $row['commentaire_admin'],
            'motif_rejet_admin' => $row['motif_rejet_admin'],
            'date_rejet' => $row['element_date_rejet'],
            'date_rejet_formatted' => $row['element_date_rejet'] ? 
                date('d/m/Y H:i', strtotime($row['element_date_rejet'])) : null,
            'nb_modifications' => intval($row['nb_modifications']),
            'validateur_dg_nom' => $row['validateur_dg_nom'],
            'montant_calcule' => floatval($row['montant_calcule'])
        ];
        
        $elements_rejetes[] = $element;
        $montant_total_rejete += $element['montant_total'];
    }
    
    // Calculer des statistiques
    $statistiques = [
        'nb_elements_rejetes' => count($elements_rejetes),
        'montant_total_rejete' => $montant_total_rejete,
        'pourcentage_montant_rejete' => $appel_info['montant_total'] > 0 ? 
            round(($montant_total_rejete / $appel_info['montant_total']) * 100, 2) : 0,
        'date_premier_rejet' => !empty($elements_rejetes) ? 
            min(array_column($elements_rejetes, 'date_rejet')) : null,
        'date_dernier_rejet' => !empty($elements_rejetes) ? 
            max(array_column($elements_rejetes, 'date_rejet')) : null
    ];
    
    // Récupérer les motifs de rejet les plus fréquents
    $motifs_count = [];
    foreach ($elements_rejetes as $element) {
        $motif = $element['motif_rejet_admin'] ?: 'Non spécifié';
        $motifs_count[$motif] = ($motifs_count[$motif] ?? 0) + 1;
    }
    arsort($motifs_count);
    $statistiques['motifs_frequents'] = array_slice($motifs_count, 0, 3, true);
    
    // Formater les dates de l'appel
    $appel_info['date_creation_formatted'] = date('d/m/Y H:i', strtotime($appel_info['date_creation']));
    $appel_info['date_validation_admin_formatted'] = $appel_info['date_validation_admin'] ? 
        date('d/m/Y H:i', strtotime($appel_info['date_validation_admin'])) : null;
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Éléments rejetés récupérés avec succès',
        'appel' => $appel_info,
        'elements_rejetes' => $elements_rejetes,
        'statistiques' => $statistiques,
        'data_type' => 'elements_rejetes_appel',
        'timestamp' => date('c')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API éléments rejetés appel: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des éléments rejetés: ' . $e->getMessage(),
        'debug_info' => [
            'code_appel' => $code_appel ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}
?>