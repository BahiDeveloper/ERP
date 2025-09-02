<?php
// api_get_appels_avec_rejets_dg.php - API pour lister les appels contenant des éléments rejetés par le DG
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
    // Requête pour récupérer tous les appels ayant des éléments rejetés par le DG
    $query = "
        SELECT 
            -- Informations de l'appel
            af.id as appel_id,
            af.code_appel,
            af.designation,
            af.justification,
            af.entite,
            af.departement,
            af.statut,
            af.statut_finance,
            af.statut_admin,
            af.date_creation,
            af.date_validation_admin,
            af.montant_total as montant_total_appel,
            
            -- Informations du demandeur
            u.name as demandeur_nom,
            u.email as demandeur_email,
            
            -- Statistiques des rejets pour cet appel
            COUNT(afe.id) as nb_elements_rejetes,
            SUM(afe.montant_total) as montant_total_rejete,
            MAX(afe.date_validation_admin) as date_dernier_rejet,
            
            -- Motif de rejet le plus récent (ou le plus fréquent)
            (
                SELECT motif_rejet_admin 
                FROM appels_fonds_elements 
                WHERE appel_fonds_id = af.id 
                AND statut_admin = 'rejet_effectif' 
                AND motif_rejet_admin IS NOT NULL
                ORDER BY date_validation_admin DESC 
                LIMIT 1
            ) as motif_rejet_principal,
            
            -- Nombre total d'éléments de l'appel
            (
                SELECT COUNT(*) 
                FROM appels_fonds_elements 
                WHERE appel_fonds_id = af.id
            ) as nb_elements_total,
            
            -- Nombre de modifications total
            COALESCE(SUM(afe.nb_modifications), 0) as nb_modifications_total,
            
            -- Validateur DG le plus récent
            u_admin.name as validateur_dg_nom
            
        FROM appels_fonds af
        JOIN appels_fonds_elements afe ON af.id = afe.appel_fonds_id
        LEFT JOIN users_exp u ON af.user_id = u.id
        LEFT JOIN users_exp u_admin ON afe.validé_par_admin = u_admin.id
        
        WHERE afe.statut_admin = 'rejet_effectif'
        
        GROUP BY af.id, af.code_appel, af.designation, af.justification, af.entite, 
                 af.departement, af.statut, af.statut_finance, af.statut_admin,
                 af.date_creation, af.date_validation_admin, af.montant_total,
                 u.name, u.email, u_admin.name
        
        ORDER BY MAX(afe.date_validation_admin) DESC, af.code_appel ASC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Formater les données pour l'interface
    $appels_avec_rejets = [];
    $stats_globales = [
        'total_appels_avec_rejets' => 0,
        'total_elements_rejetes' => 0,
        'montant_total_rejete' => 0
    ];
    
    foreach ($results as $row) {
        $appel = [
            'id' => intval($row['appel_id']),
            'code_appel' => $row['code_appel'],
            'designation' => $row['designation'],
            'justification' => $row['justification'],
            'entite' => $row['entite'],
            'departement' => $row['departement'],
            'statut' => $row['statut'],
            'statut_finance' => $row['statut_finance'],
            'statut_admin' => $row['statut_admin'],
            'montant_total_appel' => floatval($row['montant_total_appel']),
            
            // Informations demandeur
            'demandeur_nom' => $row['demandeur_nom'],
            'demandeur_email' => $row['demandeur_email'],
            
            // Statistiques rejets
            'nb_elements_rejetes' => intval($row['nb_elements_rejetes']),
            'nb_elements_total' => intval($row['nb_elements_total']),
            'montant_total_rejete' => floatval($row['montant_total_rejete']),
            'motif_rejet_admin' => $row['motif_rejet_principal'],
            'nb_modifications' => intval($row['nb_modifications_total']),
            
            // Dates formatées
            'date_creation' => $row['date_creation'],
            'date_creation_formatted' => date('d/m/Y H:i', strtotime($row['date_creation'])),
            'date_dernier_rejet' => $row['date_dernier_rejet'],
            'date_dernier_rejet_formatted' => $row['date_dernier_rejet'] ? 
                date('d/m/Y H:i', strtotime($row['date_dernier_rejet'])) : null,
            
            // Validateur
            'validateur_dg_nom' => $row['validateur_dg_nom'],
            
            // Calculs supplémentaires
            'pourcentage_rejete' => $row['montant_total_appel'] > 0 ? 
                round(($row['montant_total_rejete'] / $row['montant_total_appel']) * 100, 2) : 0
        ];
        
        $appels_avec_rejets[] = $appel;
        
        // Mise à jour des statistiques globales
        $stats_globales['total_elements_rejetes'] += $appel['nb_elements_rejetes'];
        $stats_globales['montant_total_rejete'] += $appel['montant_total_rejete'];
    }
    
    $stats_globales['total_appels_avec_rejets'] = count($appels_avec_rejets);
    
    // Calculer des statistiques additionnelles
    if (!empty($appels_avec_rejets)) {
        $stats_globales['montant_moyen_rejete_par_appel'] = 
            $stats_globales['montant_total_rejete'] / $stats_globales['total_appels_avec_rejets'];
            
        $stats_globales['elements_moyen_rejetes_par_appel'] = 
            $stats_globales['total_elements_rejetes'] / $stats_globales['total_appels_avec_rejets'];
    } else {
        $stats_globales['montant_moyen_rejete_par_appel'] = 0;
        $stats_globales['elements_moyen_rejetes_par_appel'] = 0;
    }
    
    // Motifs de rejet les plus fréquents
    $motifs_frequents = [];
    foreach ($appels_avec_rejets as $appel) {
        if ($appel['motif_rejet_admin']) {
            $motif = $appel['motif_rejet_admin'];
            $motifs_frequents[$motif] = ($motifs_frequents[$motif] ?? 0) + 1;
        }
    }
    arsort($motifs_frequents);
    $stats_globales['motifs_frequents'] = array_slice($motifs_frequents, 0, 5, true);
    
    // Réponse de succès
    echo json_encode([
        'success' => true,
        'message' => 'Appels avec rejets DG récupérés avec succès',
        'data' => $appels_avec_rejets,
        'data_type' => 'appels_avec_rejets_dg',
        'statistiques' => $stats_globales,
        'total_count' => count($appels_avec_rejets),
        'timestamp' => date('c')
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API appels avec rejets DG: " . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des appels avec rejets DG: ' . $e->getMessage(),
        'debug_info' => [
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}
?>