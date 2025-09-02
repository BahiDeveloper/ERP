<?php
// api_validate_effective.php - API corrigée pour la validation effective par la DG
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
    // Vérifier que la méthode est POST
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    // Récupérer les données de la requête
    $action = $_POST['action'] ?? '';
    $element_ids = $_POST['element_ids'] ?? [];
    $commentaire = $_POST['commentaire'] ?? '';
    $code_appel = $_POST['code_appel'] ?? null;
    $motif_rejet = $_POST['motif_rejet'] ?? '';

    if (empty($action)) {
        throw new Exception('Action non spécifiée');
    }

    // Convertir element_ids en tableau si c'est une chaîne JSON
    if (is_string($element_ids)) {
        $element_ids = json_decode($element_ids, true) ?: [];
    }

    // Démarrer une transaction
    $pdo->beginTransaction();

    $current_user_id = $_SESSION['user_id'];
    $current_timestamp = date('Y-m-d H:i:s');
    $updated_count = 0;
    $affected_appel_id = null;

    // Récupérer le nom de l'utilisateur actuel
    $user_query = "SELECT name FROM users_exp WHERE id = ?";
    $user_stmt = $pdo->prepare($user_query);
    $user_stmt->execute([$current_user_id]);
    $current_user_name = $user_stmt->fetchColumn();

    switch ($action) {
        case 'validate_effective_elements':
            // ✅ Validation effective d'éléments spécifiques
            if (empty($element_ids) || !is_array($element_ids)) {
                throw new Exception('Aucun élément sélectionné pour validation effective');
            }

            // Vérifier que tous les éléments sont dans le statut 'valide' (validés par Finance)
            $placeholders = str_repeat('?,', count($element_ids) - 1) . '?';
            $check_query = "
                SELECT id, appel_fonds_id, designation, statut_finance, statut 
                FROM appels_fonds_elements 
                WHERE id IN ($placeholders)
            ";
            $check_stmt = $pdo->prepare($check_query);
            $check_stmt->execute($element_ids);
            $elements_check = $check_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($elements_check) !== count($element_ids)) {
                throw new Exception('Certains éléments sont introuvables');
            }
            
            $elements_non_valides = array_filter($elements_check, function($elem) {
                return $elem['statut_finance'] !== 'valide';
            });
            
            if (!empty($elements_non_valides)) {
                $designations = array_map(function($elem) { return $elem['designation']; }, $elements_non_valides);
                throw new Exception('Ces éléments ne sont pas validés par Finance: ' . implode(', ', $designations));
            }
            
            // ✅ CORRECTION: Mettre à jour le statut effectif (statut) et non statut_admin
            $update_query = "
                UPDATE appels_fonds_elements 
                SET statut = 'valide_effectif',
                    statut_admin = 'valide_effectif',
                    validé_par_admin = ?,
                    date_validation_admin = NOW(),
                    commentaire_admin = ?
                WHERE id IN ($placeholders) AND statut_finance = 'valide'
            ";
            
            $params = array_merge([$current_user_id, $commentaire], $element_ids);
            $stmt = $pdo->prepare($update_query);
            $stmt->execute($params);
            $updated_count = $stmt->rowCount();
            
            if ($updated_count === 0) {
                throw new Exception('Aucun élément n\'a pu être validé effectivement');
            }
            
            // Récupérer l'ID de l'appel
            $affected_appel_id = $elements_check[0]['appel_fonds_id'];
            
            break;
            
        case 'reject_effective_elements':
            // ✅ Rejet effectif d'éléments spécifiques
            if (empty($element_ids) || !is_array($element_ids)) {
                throw new Exception('Aucun élément sélectionné pour rejet effectif');
            }
            
            if (empty($motif_rejet)) {
                throw new Exception('Le motif de rejet est obligatoire');
            }

            // Vérifier que tous les éléments sont éligibles au rejet
            $placeholders = str_repeat('?,', count($element_ids) - 1) . '?';
            $check_query = "
                SELECT id, appel_fonds_id, designation, statut_finance, statut 
                FROM appels_fonds_elements 
                WHERE id IN ($placeholders)
            ";
            $check_stmt = $pdo->prepare($check_query);
            $check_stmt->execute($element_ids);
            $elements_check = $check_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($elements_check) !== count($element_ids)) {
                throw new Exception('Certains éléments sont introuvables');
            }
            
            // ✅ CORRECTION: Mettre à jour le statut effectif (statut) pour rejet
            $update_query = "
                UPDATE appels_fonds_elements 
                SET statut = 'rejet_effectif',
                    statut_admin = 'rejet_effectif',
                    validé_par_admin = ?,
                    date_validation_admin = NOW(),
                    commentaire_admin = ?,
                    motif_rejet_admin = ?
                WHERE id IN ($placeholders)
            ";
            
            $params = array_merge([$current_user_id, $commentaire, $motif_rejet], $element_ids);
            $stmt = $pdo->prepare($update_query);
            $stmt->execute($params);
            $updated_count = $stmt->rowCount();
            
            if ($updated_count === 0) {
                throw new Exception('Aucun élément n\'a pu être rejeté effectivement');
            }
            
            // Récupérer l'ID de l'appel
            $affected_appel_id = $elements_check[0]['appel_fonds_id'];
            
            break;
            
        case 'validate_effective_all':
            // ✅ Validation effective de tous les éléments validés par Finance d'un appel
            if (empty($code_appel)) {
                throw new Exception('Code appel manquant pour validation effective complète');
            }
            
            // Récupérer l'ID de l'appel
            $appel_query = "SELECT id FROM appels_fonds WHERE code_appel = ?";
            $appel_stmt = $pdo->prepare($appel_query);
            $appel_stmt->execute([$code_appel]);
            $affected_appel_id = $appel_stmt->fetchColumn();
            
            if (!$affected_appel_id) {
                throw new Exception('Appel de fonds non trouvé');
            }
            
            // Valider effectivement tous les éléments validés par Finance
            $update_query = "
                UPDATE appels_fonds_elements 
                SET statut = 'valide_effectif',
                    statut_admin = 'valide_effectif',
                    validé_par_admin = ?,
                    date_validation_admin = NOW(),
                    commentaire_admin = ?
                WHERE appel_fonds_id = ? 
                AND statut_finance = 'valide' 
                AND statut NOT IN ('valide_effectif', 'rejet_effectif')
            ";
            
            $stmt = $pdo->prepare($update_query);
            $stmt->execute([$current_user_id, $commentaire, $affected_appel_id]);
            $updated_count = $stmt->rowCount();
            
            if ($updated_count === 0) {
                throw new Exception('Aucun élément éligible à la validation effective');
            }
            
            // gnapi.mouhamed@dym.ci = 

            break;
            
        case 'reject_effective_all':
            // ✅ Rejet effectif de tous les éléments d'un appel
            if (empty($code_appel)) {
                throw new Exception('Code appel manquant pour rejet effectif complet');
            }
            
            if (empty($motif_rejet)) {
                throw new Exception('Le motif de rejet est obligatoire');
            }
            
            // Récupérer l'ID de l'appel
            $appel_query = "SELECT id FROM appels_fonds WHERE code_appel = ?";
            $appel_stmt = $pdo->prepare($appel_query);
            $appel_stmt->execute([$code_appel]);
            $affected_appel_id = $appel_stmt->fetchColumn();
            
            if (!$affected_appel_id) {
                throw new Exception('Appel de fonds non trouvé');
            }
            
            // Rejeter effectivement tous les éléments éligibles
            $update_query = "
                UPDATE appels_fonds_elements 
                SET statut = 'rejet_effectif',
                    statut_admin = 'rejet_effectif', 
                    validé_par_admin = ?,
                    date_validation_admin = NOW(),
                    commentaire_admin = ?,
                    motif_rejet_admin = ?
                WHERE appel_fonds_id = ? 
                AND statut NOT IN ('valide_effectif', 'rejet_effectif')
            ";
            
            $stmt = $pdo->prepare($update_query);
            $stmt->execute([$current_user_id, $commentaire, $motif_rejet, $affected_appel_id]);
            $updated_count = $stmt->rowCount();
            
            if ($updated_count === 0) {
                throw new Exception('Aucun élément éligible au rejet effectif');
            }
            
            break;
            
        default:
            throw new Exception('Action non reconnue: ' . $action);
    }

    // ✅ CORRECTION MAJEURE: Mettre à jour le statut Admin de l'appel selon les éléments
    if ($affected_appel_id) {
        updateGlobalStatusAdmin($pdo, $affected_appel_id);
    }

    // Ajouter à l'historique
    $hist_query = "
        INSERT INTO appels_fonds_historique 
        (appel_fonds_id, user_id, action, description) 
        VALUES (?, ?, ?, ?)
    ";
    $hist_stmt = $pdo->prepare($hist_query);
    
    $hist_description = "DG ({$current_user_name}) a ";
    if (strpos($action, 'validate') !== false) {
        $hist_description .= 'validé effectivement';
    } else {
        $hist_description .= 'rejeté effectivement';
    }
    
    if (strpos($action, '_all') !== false) {
        $hist_description .= " l'appel {$code_appel}";
    } else {
        $hist_description .= " {$updated_count} élément(s)";
    }
    
    $hist_stmt->execute([$affected_appel_id, $current_user_id, $action, $hist_description]);

    $pdo->commit();

    // Récupérer les statuts finaux pour le debug
    $final_query = "SELECT statut_finance, statut_admin, statut FROM appels_fonds WHERE id = ?";
    $final_stmt = $pdo->prepare($final_query);
    $final_stmt->execute([$affected_appel_id]);
    $final_statuts = $final_stmt->fetch(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'message' => "Action DG effectuée avec succès: {$updated_count} élément(s) traité(s)",
        'action' => $action,
        'elements_updated' => $updated_count,
        'statut_finance' => $final_statuts['statut_finance'],
        'statut_admin' => $final_statuts['statut_admin'], 
        'statut_global' => $final_statuts['statut'],
        'debug' => [
            'appel_id' => $affected_appel_id,
            'code_appel' => $code_appel,
            'user_dg' => $current_user_id,
            'timestamp' => $current_timestamp
        ]
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erreur validation effective DG: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de l\'action DG: ' . $e->getMessage(),
        'debug_info' => [
            'action' => $action ?? 'non défini',
            'code_appel' => $code_appel ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}

/**
 * ✅ FONCTION SPÉCIFIQUE : Calculer le statut Admin après action DG
 */
function updateGlobalStatusAdmin($pdo, $appel_id) {
    try {
        // Récupérer les statuts des éléments traités par DG
        $status_query = "
            SELECT 
                COUNT(*) as total_elements,
                SUM(CASE WHEN statut_finance = 'valide' THEN 1 ELSE 0 END) as elements_valides_finance,
                SUM(CASE WHEN statut = 'valide_effectif' THEN 1 ELSE 0 END) as elements_valides_dg,
                SUM(CASE WHEN statut = 'rejet_effectif' THEN 1 ELSE 0 END) as elements_rejetes_dg
            FROM appels_fonds_elements 
            WHERE appel_fonds_id = ?
        ";
        
        $status_stmt = $pdo->prepare($status_query);
        $status_stmt->execute([$appel_id]);
        $stats = $status_stmt->fetch(PDO::FETCH_ASSOC);
        
        // ✅ LOGIQUE CORRECTE pour statut_admin
        $nouveau_statut_admin = 'en_attente';
        
        if ($stats['elements_valides_finance'] == 0) {
            // Aucun élément validé par Finance
            $nouveau_statut_admin = 'en_attente';
        } elseif ($stats['elements_valides_dg'] > 0 && $stats['elements_rejetes_dg'] > 0) {
            // Mix de validations et rejets DG
            $nouveau_statut_admin = 'partiellement_valide';
        } elseif ($stats['elements_valides_dg'] == $stats['elements_valides_finance']) {
            // Tous les éléments validés Finance sont validés DG
            $nouveau_statut_admin = 'valide';
        } elseif ($stats['elements_rejetes_dg'] > 0) {
            // Certains éléments rejetés par DG
            if (($stats['elements_valides_dg'] + $stats['elements_rejetes_dg']) == $stats['elements_valides_finance']) {
                // Tous les éléments Finance ont été traités
                $nouveau_statut_admin = $stats['elements_valides_dg'] > 0 ? 'partiellement_valide' : 'rejete';
            } else {
                $nouveau_statut_admin = 'partiellement_valide';
            }
        } elseif ($stats['elements_valides_dg'] > 0) {
            // Certains éléments validés DG, d'autres en attente
            $nouveau_statut_admin = 'partiellement_valide';
        }
        
        // Mettre à jour le statut Admin de l'appel
        $update_appel_query = "
            UPDATE appels_fonds 
            SET statut_admin = ?, 
                validé_par_admin = ?,
                date_validation_admin = NOW()
            WHERE id = ?
        ";
        $stmt = $pdo->prepare($update_appel_query);
        $stmt->execute([$nouveau_statut_admin, $_SESSION['user_id'], $appel_id]);
        
        // ✅ Calculer le statut global final
        updateGlobalStatusFinal($pdo, $appel_id);
        
        error_log("Statut Admin mis à jour pour appel $appel_id: $nouveau_statut_admin (DG traité: {$stats['elements_valides_dg']} validés, {$stats['elements_rejetes_dg']} rejetés)");
        
    } catch (Exception $e) {
        error_log("Erreur mise à jour statut Admin: " . $e->getMessage());
    }
}

/**
 * ✅ FONCTION : Calculer le statut global final selon Finance + Admin
 */
function updateGlobalStatusFinal($pdo, $appel_id) {
    try {
        // Récupérer les statuts actuels
        $query = "SELECT statut_finance, statut_admin FROM appels_fonds WHERE id = ?";
        $stmt = $pdo->prepare($query);
        $stmt->execute([$appel_id]);
        $statuts = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$statuts) {
            error_log("Appel non trouvé pour le calcul du statut global final: $appel_id");
            return;
        }
        
        $statut_finance = $statuts['statut_finance'];
        $statut_admin = $statuts['statut_admin'];
        
        // ✅ LOGIQUE FINALE : Statut global selon Finance + Admin
        $statut_global = 'en_attente';
        
        if ($statut_finance === 'rejete' || $statut_admin === 'rejete') {
            // Si Finance OU Admin rejette → Appel rejeté définitivement
            $statut_global = 'rejete';
        } elseif ($statut_finance === 'valide' && $statut_admin === 'valide') {
            // Si Finance ET Admin valident → Appel validé définitivement  
            $statut_global = 'valide';
        } elseif ($statut_finance === 'valide' && $statut_admin === 'partiellement_valide') {
            // Finance valide, Admin partiel → Partiellement validé
            $statut_global = 'partiellement_valide';
        } elseif ($statut_finance === 'partiellement_valide') {
            // Finance partiel → Dépend de Admin
            if ($statut_admin === 'valide') {
                $statut_global = 'partiellement_valide';
            } elseif ($statut_admin === 'partiellement_valide') {
                $statut_global = 'partiellement_valide';
            } else {
                $statut_global = 'partiellement_valide';
            }
        } elseif ($statut_finance === 'valide' && $statut_admin === 'en_attente') {
            // Finance valide, Admin en attente → En attente DG
            $statut_global = 'partiellement_valide';
        }
        // Sinon reste 'en_attente'
        
        // Mettre à jour le statut global
        $update_query = "UPDATE appels_fonds SET statut = ? WHERE id = ?";
        $stmt = $pdo->prepare($update_query);
        $result = $stmt->execute([$statut_global, $appel_id]);
        
        error_log("Statut global final mis à jour pour appel $appel_id: Finance=$statut_finance, Admin=$statut_admin → Global=$statut_global");
        
    } catch (Exception $e) {
        error_log("Erreur mise à jour statut global final: " . $e->getMessage());
    }
}
?>