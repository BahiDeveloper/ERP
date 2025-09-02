<?php
// api_get_stats_dg.php - API pour les statistiques du dashboard DG - Version compatible MySQL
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
    $current_user_id = $_SESSION['user_id'];
    
    // ✅ KPI 1: AF à valider par DG (validées Finance, en attente DG)
    // Compteur principal
    $a_valider_count_query = "
        SELECT 
            COUNT(*) as count,
            COALESCE(SUM(af.montant_total), 0) as montant
        FROM appels_fonds af
        WHERE af.statut_finance = 'valide' 
        AND af.statut_admin = 'en_attente'
    ";
    $stmt = $pdo->prepare($a_valider_count_query);
    $stmt->execute();
    $a_valider_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Exemples pour KPI 1
    $a_valider_exemples_query = "
        SELECT 
            af.code_appel as code,
            af.designation,
            af.montant_total as montant,
            u.name as demandeur
        FROM appels_fonds af
        LEFT JOIN users_exp u ON af.user_id = u.id
        WHERE af.statut_finance = 'valide' 
        AND af.statut_admin = 'en_attente'
        ORDER BY af.date_creation DESC
        LIMIT 5
    ";
    $stmt = $pdo->prepare($a_valider_exemples_query);
    $stmt->execute();
    $a_valider_exemples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ KPI 2: AF validées par DG (ce mois)
    // Compteur principal
    $valides_dg_count_query = "
        SELECT 
            COUNT(*) as count,
            COALESCE(SUM(af.montant_total), 0) as montant
        FROM appels_fonds af
        WHERE af.statut_admin = 'valide'
        AND MONTH(af.date_validation_admin) = MONTH(CURRENT_DATE())
        AND YEAR(af.date_validation_admin) = YEAR(CURRENT_DATE())
    ";
    $stmt = $pdo->prepare($valides_dg_count_query);
    $stmt->execute();
    $valides_dg_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Exemples pour KPI 2
    $valides_dg_exemples_query = "
        SELECT 
            af.code_appel as code,
            af.designation,
            af.montant_total as montant,
            af.date_validation_admin as date_validation
        FROM appels_fonds af
        WHERE af.statut_admin = 'valide'
        AND MONTH(af.date_validation_admin) = MONTH(CURRENT_DATE())
        AND YEAR(af.date_validation_admin) = YEAR(CURRENT_DATE())
        ORDER BY af.date_validation_admin DESC
        LIMIT 5
    ";
    $stmt = $pdo->prepare($valides_dg_exemples_query);
    $stmt->execute();
    $valides_dg_exemples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ KPI 3: AF rejetées par DG (ce mois)
    // Compteur principal
    // $rejetes_dg_count_query = "
    //     SELECT 
    //         COUNT(*) as count,
    //         COALESCE(SUM(af.montant_total), 0) as montant
    //     FROM appels_fonds af
    //     WHERE af.statut_admin = 'rejete'
    //     AND MONTH(af.date_validation_admin) = MONTH(CURRENT_DATE())
    //     AND YEAR(af.date_validation_admin) = YEAR(CURRENT_DATE())
    // ";

    $rejetes_dg_count_query = "
        SELECT 
            COUNT(*) as count,
            COALESCE(SUM(afe.montant_total), 0) as montant
        FROM appels_fonds_elements afe
        WHERE afe.statut = 'rejet_effectif'
    ";

    $stmt = $pdo->prepare($rejetes_dg_count_query);
    $stmt->execute();
    $rejetes_dg_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Exemples pour KPI 3
    $rejetes_dg_exemples_query = "
        SELECT 
            af.code_appel as code,
            af.designation,
            af.montant_total as montant,
            af.motif_rejet_admin as motif
        FROM appels_fonds af
        WHERE af.statut_admin = 'rejete'
        AND MONTH(af.date_validation_admin) = MONTH(CURRENT_DATE())
        AND YEAR(af.date_validation_admin) = YEAR(CURRENT_DATE())
        ORDER BY af.date_validation_admin DESC
        LIMIT 3
    ";
   

    $stmt = $pdo->prepare($rejetes_dg_exemples_query);
    $stmt->execute();
    $rejetes_dg_exemples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ KPI 4: AF partiellement validées
    // Compteur principal
    $partielles_count_query = "
        SELECT 
            COUNT(*) as count,
            COALESCE(SUM(af.montant_total), 0) as montant
        FROM appels_fonds af
        WHERE af.statut_admin = 'partiellement_valide'
    ";
    $stmt = $pdo->prepare($partielles_count_query);
    $stmt->execute();
    $partielles_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Exemples pour KPI 4 avec calcul de progression
    $partielles_exemples_query = "
        SELECT 
            af.code_appel as code,
            af.designation,
            af.montant_total as montant,
            (
                SELECT COUNT(*) 
                FROM appels_fonds_elements afe 
                WHERE afe.appel_fonds_id = af.id 
                AND afe.statut IN ('valide_effectif', 'rejet_effectif')
            ) as elements_traites,
            (
                SELECT COUNT(*) 
                FROM appels_fonds_elements afe 
                WHERE afe.appel_fonds_id = af.id 
                AND afe.statut_finance = 'valide'
            ) as elements_valides_finance
        FROM appels_fonds af
        WHERE af.statut_admin = 'partiellement_valide'
        ORDER BY af.date_creation DESC
        LIMIT 5
    ";
    $stmt = $pdo->prepare($partielles_exemples_query);
    $stmt->execute();
    $partielles_exemples = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer la progression pour chaque exemple
    foreach ($partielles_exemples as &$exemple) {
        if ($exemple['elements_valides_finance'] > 0) {
            $exemple['progression'] = round(
                ($exemple['elements_traites'] * 100.0) / $exemple['elements_valides_finance'], 
                0
            );
        } else {
            $exemple['progression'] = 0;
        }
        // Nettoyer les champs temporaires
        unset($exemple['elements_traites'], $exemple['elements_valides_finance']);
    }
    
    // ✅ Statistiques temporelles (derniers 6 mois)
    $tendances_query = "
        SELECT 
            DATE_FORMAT(af.date_validation_admin, '%Y-%m') as mois,
            COUNT(*) as nb_validees,
            COALESCE(SUM(af.montant_total), 0) as montant_valide
        FROM appels_fonds af
        WHERE af.statut_admin = 'valide'
        AND af.date_validation_admin >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(af.date_validation_admin, '%Y-%m')
        ORDER BY mois DESC
        LIMIT 6
    ";
    $stmt = $pdo->prepare($tendances_query);
    $stmt->execute();
    $tendances = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ Top demandeurs (utilisateurs avec le plus d'AF validées)
    $top_demandeurs_query = "
        SELECT 
            u.name as demandeur,
            COUNT(*) as nb_af_validees,
            COALESCE(SUM(af.montant_total), 0) as montant_total
        FROM appels_fonds af
        JOIN users_exp u ON af.user_id = u.id
        WHERE af.statut_admin = 'valide'
        AND af.date_validation_admin >= DATE_SUB(CURRENT_DATE(), INTERVAL 3 MONTH)
        GROUP BY u.id, u.name
        ORDER BY nb_af_validees DESC
        LIMIT 5
    ";
    $stmt = $pdo->prepare($top_demandeurs_query);
    $stmt->execute();
    $top_demandeurs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ Activité récente (dernières validations DG)
    $activite_query = "
        SELECT 
            af.code_appel,
            af.designation,
            af.montant_total,
            af.date_validation_admin,
            u.name as demandeur,
            'validation_dg' as type_action
        FROM appels_fonds af
        JOIN users_exp u ON af.user_id = u.id
        WHERE af.statut_admin = 'valide'
        AND af.date_validation_admin IS NOT NULL
        ORDER BY af.date_validation_admin DESC
        LIMIT 10
    ";
    $stmt = $pdo->prepare($activite_query);
    $stmt->execute();
    $activite_recente = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // ✅ Pourcentage de traitement global
    $efficacite_query = "
        SELECT 
            COUNT(*) as total_af_finance_validees,
            SUM(CASE WHEN af.statut_admin IN ('valide', 'rejete') THEN 1 ELSE 0 END) as af_traitees_dg,
            CASE 
                WHEN COUNT(*) > 0 THEN 
                    ROUND(SUM(CASE WHEN af.statut_admin IN ('valide', 'rejete') THEN 1 ELSE 0 END) * 100.0 / COUNT(*), 1)
                ELSE 0 
            END as taux_traitement
        FROM appels_fonds af
        WHERE af.statut_finance IN ('valide', 'partiellement_valide')
    ";
    $stmt = $pdo->prepare($efficacite_query);
    $stmt->execute();
    $efficacite = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // ✅ Formatage et validation des données
    $stats = [
        'a_valider' => [
            'count' => (int)($a_valider_stats['count'] ?? 0),
            'montant' => (float)($a_valider_stats['montant'] ?? 0),
            'exemples' => $a_valider_exemples ?: []
        ],
        'valides_dg' => [
            'count' => (int)($valides_dg_stats['count'] ?? 0),
            'montant' => (float)($valides_dg_stats['montant'] ?? 0),
            'exemples' => $valides_dg_exemples ?: []
        ],
        'rejetes_dg' => [
            'count' => (int)($rejetes_dg_stats['count'] ?? 0),
            'montant' => (float)($rejetes_dg_stats['montant'] ?? 0),
            'exemples' => $rejetes_dg_exemples ?: []
        ],
        'partiellement_valides' => [
            'count' => (int)($partielles_stats['count'] ?? 0),
            'montant' => (float)($partielles_stats['montant'] ?? 0),
            'exemples' => $partielles_exemples ?: []
        ],
        'tendances' => $tendances ?: [],
        'top_demandeurs' => $top_demandeurs ?: [],
        'activite_recente' => $activite_recente ?: [],
        'efficacite' => [
            'total_af_finance' => (int)($efficacite['total_af_finance_validees'] ?? 0),
            'af_traitees_dg' => (int)($efficacite['af_traitees_dg'] ?? 0),
            'taux_traitement' => (float)($efficacite['taux_traitement'] ?? 0)
        ]
    ];
    
    // Formatage des montants dans les exemples
    foreach (['a_valider', 'valides_dg', 'rejetes_dg', 'partiellement_valides'] as $category) {
        if (isset($stats[$category]['exemples'])) {
            foreach ($stats[$category]['exemples'] as &$exemple) {
                $exemple['montant'] = (float)($exemple['montant'] ?? 0);
            }
        }
    }
    
    // Formatage des tendances
    foreach ($stats['tendances'] as &$tendance) {
        $tendance['nb_validees'] = (int)$tendance['nb_validees'];
        $tendance['montant_valide'] = (float)$tendance['montant_valide'];
    }
    
    // Formatage des top demandeurs
    foreach ($stats['top_demandeurs'] as &$demandeur) {
        $demandeur['nb_af_validees'] = (int)$demandeur['nb_af_validees'];
        $demandeur['montant_total'] = (float)$demandeur['montant_total'];
    }
    
    // Formatage de l'activité récente
    foreach ($stats['activite_recente'] as &$activite) {
        $activite['montant_total'] = (float)$activite['montant_total'];
    }
    
    echo json_encode([
        'success' => true,
        'stats' => $stats,
        'generated_at' => date('Y-m-d H:i:s'),
        'user_context' => [
            'user_id' => $current_user_id,
            'user_type' => $_SESSION['user_type']
        ],
        'mysql_version_compatible' => true
    ]);
    
} catch (Exception $e) {
    error_log("Erreur API stats DG: " . $e->getMessage());
    
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la récupération des statistiques: ' . $e->getMessage(),
        'debug_info' => [
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile()),
            'mysql_version_issue' => 'JSON_ARRAYAGG non supporté - version corrigée appliquée'
        ]
    ]);
}
?>