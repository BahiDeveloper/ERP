<?php
session_start();
header('Content-Type: application/json');

// Vérifications de sécurité
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'admin') {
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
    $appel_id = $_POST['appel_id'] ?? null;
    $motif_rejet = $_POST['motif_rejet'] ?? '';

    if (empty($action)) {
        throw new Exception('Action non spécifiée');
    }

    // Convertir element_ids en tableau si c'est une chaîne
    if (!is_array($element_ids)) {
        $element_ids = json_decode($element_ids, true) ?: [];
    }

    // Démarrer une transaction
    $pdo->beginTransaction();

    $current_user_id = $_SESSION['user_id'];
    $current_timestamp = date('Y-m-d H:i:s');
    $updated_count = 0;

    switch ($action) {
        case 'validate_effective_elements':
            // Validation effective d'éléments spécifiques
            if (empty($element_ids) || !is_array($element_ids)) {
                throw new Exception('Aucun élément sélectionné pour validation effective');
            }

            // Vérifier que tous les éléments sont dans le statut 'valide'
            $check_query = "SELECT COUNT(*) FROM appels_fonds_elements 
                           WHERE id IN (" . implode(',', array_fill(0, count($element_ids), '?')) . ") 
                           AND statut = 'valide'";
            $check_stmt = $pdo->prepare($check_query);
            $check_stmt->execute($element_ids);
            
            if ($check_stmt->fetchColumn() !== count($element_ids)) {
                throw new Exception('Certains éléments ne sont pas dans le statut validé par le service finance');
            }

            // Mettre à jour les éléments
            $stmt = $pdo->prepare("
                UPDATE appels_fonds_elements 
                SET statut = 'valide_effectif',
                    date_validation_effective = ?,
                    commentaire_validation_effective = ?,
                    validateur_effectif_id = ?
                WHERE id IN (" . implode(',', array_fill(0, count($element_ids), '?')) . ")");

            $params = array_merge(
                [$current_timestamp, $commentaire, $current_user_id],
                $element_ids
            );

            $stmt->execute($params);
            $updated_count = $stmt->rowCount();

            if ($updated_count !== count($element_ids)) {
                throw new Exception("Certains éléments n'ont pas pu être validés effectivement");
            }

            // Récupérer l'appel_id pour l'historique
            if (!$appel_id) {
                $appel_stmt = $pdo->prepare("SELECT appel_fonds_id FROM appels_fonds_elements WHERE id = ? LIMIT 1");
                $appel_stmt->execute([$element_ids[0]]);
                $appel_id = $appel_stmt->fetchColumn();
            }

            // Ajouter à l'historique
            addHistory($pdo, $appel_id, $current_user_id, 
                'validate_effective_elements', "Validation effective de $updated_count élément(s)");

            break;

        case 'validate_effective_all':
            // Validation effective de tous les éléments validés d'un appel
            if (empty($appel_id)) {
                throw new Exception('ID appel manquant');
            }

            $stmt = $pdo->prepare("
                UPDATE appels_fonds_elements 
                SET statut = 'valide_effectif',
                    date_validation_effective = ?,
                    commentaire_validation_effective = ?,
                    validateur_effectif_id = ?
                WHERE appel_fonds_id = ?
                AND statut = 'valide'");

            $stmt->execute([$current_timestamp, $commentaire, $current_user_id, $appel_id]);
            $updated_count = $stmt->rowCount();

            if ($updated_count === 0) {
                throw new Exception("Aucun élément validé trouvé pour validation effective");
            }

            addHistory($pdo, $appel_id, $current_user_id, 
                'validate_effective_all', "Validation effective complète de $updated_count élément(s)");

            break;

        case 'reject_effective_elements':
            // Rejet effectif d'éléments spécifiques
            if (empty($element_ids) || !is_array($element_ids)) {
                throw new Exception('Aucun élément sélectionné pour rejet effectif');
            }

            if (empty($motif_rejet)) {
                throw new Exception('Le motif de rejet est obligatoire');
            }

            // Vérifier que tous les éléments sont dans le statut 'valide'
            $check_query = "SELECT COUNT(*) FROM appels_fonds_elements 
                           WHERE id IN (" . implode(',', array_fill(0, count($element_ids), '?')) . ") 
                           AND statut = 'valide'";
            $check_stmt = $pdo->prepare($check_query);
            $check_stmt->execute($element_ids);
            
            if ($check_stmt->fetchColumn() !== count($element_ids)) {
                throw new Exception('Certains éléments ne sont pas dans le statut validé par le service finance');
            }

            // Mettre à jour les éléments
            $stmt = $pdo->prepare("
                UPDATE appels_fonds_elements 
                SET statut = 'rejet_effectif',
                    date_validation_effective = ?,
                    commentaire_validation_effective = ?,
                    validateur_effectif_id = ?
                WHERE id IN (" . implode(',', array_fill(0, count($element_ids), '?')) . ")");

            $comment_with_motif = "Motif: $motif_rejet" . ($commentaire ? " - Commentaire: $commentaire" : "");
            $params = array_merge(
                [$current_timestamp, $comment_with_motif, $current_user_id],
                $element_ids
            );

            $stmt->execute($params);
            $updated_count = $stmt->rowCount();

            if ($updated_count !== count($element_ids)) {
                throw new Exception("Certains éléments n'ont pas pu être rejetés effectivement");
            }

            // Récupérer l'appel_id pour l'historique
            if (!$appel_id) {
                $appel_stmt = $pdo->prepare("SELECT appel_fonds_id FROM appels_fonds_elements WHERE id = ? LIMIT 1");
                $appel_stmt->execute([$element_ids[0]]);
                $appel_id = $appel_stmt->fetchColumn();
            }

            addHistory($pdo, $appel_id, $current_user_id, 
                'reject_effective_elements', "Rejet effectif de $updated_count élément(s) - $motif_rejet");

            break;

        case 'reject_effective_all':
            // Rejet effectif de tous les éléments validés d'un appel
            if (empty($appel_id)) {
                throw new Exception('ID appel manquant');
            }

            if (empty($motif_rejet)) {
                throw new Exception('Le motif de rejet est obligatoire');
            }

            $comment_with_motif = "Motif: $motif_rejet" . ($commentaire ? " - Commentaire: $commentaire" : "");

            $stmt = $pdo->prepare("
                UPDATE appels_fonds_elements 
                SET statut = 'rejet_effectif',
                    date_validation_effective = ?,
                    commentaire_validation_effective = ?,
                    validateur_effectif_id = ?
                WHERE appel_fonds_id = ?
                AND statut = 'valide'");

            $stmt->execute([$current_timestamp, $comment_with_motif, $current_user_id, $appel_id]);
            $updated_count = $stmt->rowCount();

            if ($updated_count === 0) {
                throw new Exception("Aucun élément validé trouvé pour rejet effectif");
            }

            addHistory($pdo, $appel_id, $current_user_id, 
                'reject_effective_all', "Rejet effectif complet de $updated_count élément(s) - $motif_rejet");

            break;

        default:
            throw new Exception('Action non reconnue: ' . $action);
    }

    // Mettre à jour le statut de l'appel selon l'état de ses éléments
    updateAppelStatus($pdo, $appel_id);

    // Créer une notification pour le demandeur
    createNotificationForDemandeur($pdo, $appel_id, $action, $updated_count, $current_user_id);

    // Valider la transaction
    $pdo->commit();

    $action_type = strpos($action, 'validate') !== false ? 'validation' : 'rejet';
    echo json_encode([
        'success' => true,
        'message' => ucfirst($action_type) . " effective effectué(e) avec succès ($updated_count élément(s))",
        'updated_count' => $updated_count,
        'action_type' => $action_type
    ]);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erreur validation effective: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

/**
 * Met à jour le statut de l'appel en fonction de l'état de ses éléments
 */
function updateAppelStatus($pdo, $appel_id) {
    // Récupérer les statistiques des éléments de cet appel
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN statut = 'valide_effectif' THEN 1 ELSE 0 END) as valide_effectif,
            SUM(CASE WHEN statut = 'rejet_effectif' THEN 1 ELSE 0 END) as rejet_effectif,
            SUM(CASE WHEN statut = 'valide' THEN 1 ELSE 0 END) as valide,
            SUM(CASE WHEN statut = 'rejete' THEN 1 ELSE 0 END) as rejete,
            SUM(CASE WHEN statut = 'en_attente' THEN 1 ELSE 0 END) as en_attente
        FROM appels_fonds_elements
        WHERE appel_fonds_id = ?");
    
    $stmt->execute([$appel_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);

    // Déterminer le nouveau statut selon les règles métier
    $new_status = 'en_attente';
    
    if ($stats['total'] == 0) {
        $new_status = 'en_attente';
    }
    // TOUS les éléments sont validés effectivement
    elseif ($stats['valide_effectif'] == $stats['total']) {
        $new_status = 'valide_effectif';
    }
    // TOUS les éléments sont rejetés effectivement
    elseif ($stats['rejet_effectif'] == $stats['total']) {
        $new_status = 'rejet_effectif';
    }
    // Mix de statuts effectifs (validé effectif + rejeté effectif)
    elseif (($stats['valide_effectif'] + $stats['rejet_effectif']) > 0) {
        $new_status = 'partiellement_valide';
    }
    // Tous les éléments sont validés (première étape uniquement)
    elseif ($stats['valide'] == $stats['total']) {
        $new_status = 'valide';
    }
    // Tous les éléments sont rejetés (première étape uniquement)
    elseif ($stats['rejete'] == $stats['total']) {
        $new_status = 'rejete';
    }
    // Mix de validations/rejets première étape ou éléments en attente
    elseif (($stats['valide'] + $stats['rejete']) > 0) {
        $new_status = 'partiellement_valide';
    }

    // Mettre à jour le statut de l'appel
    $stmt = $pdo->prepare("
        UPDATE appels_fonds 
        SET statut = ?, statut_admin = ?, updated_at = NOW()
        WHERE id = ?");
    
    $stmt->execute([$new_status, $new_status, $appel_id]);
}

/**
 * Ajoute une entrée dans l'historique
 */
function addHistory($pdo, $appel_id, $user_id, $action, $description = '') {
    $stmt = $pdo->prepare("
        INSERT INTO appels_fonds_historique 
        (appel_fonds_id, user_id, action, description)
        VALUES (?, ?, ?, ?)");
    
    $stmt->execute([$appel_id, $user_id, $action, $description]);
}

/**
 * Créer une notification pour le demandeur
 */
function createNotificationForDemandeur($pdo, $appel_id, $action, $updated_count, $validator_id) {
    // Récupérer les informations de l'appel et du validateur
    $stmt = $pdo->prepare("
        SELECT af.user_id, af.code_appel, u.name as validator_name
        FROM appels_fonds af
        LEFT JOIN users_exp u ON u.id = ?
        WHERE af.id = ?");
    
    $stmt->execute([$validator_id, $appel_id]);
    $info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($info) {
        $validator_name = $info['validator_name'] ?? 'Direction Générale';
        $code_appel = $info['code_appel'];
        $demandeur_id = $info['user_id'];
        
        // Déterminer le message selon l'action
        $titre = '';
        $message = '';
        
        if (strpos($action, 'validate_effective') !== false) {
            $titre = 'Validation effective - DG';
            if (strpos($action, 'all') !== false) {
                $message = "Votre appel de fonds {$code_appel} a été validé effectivement en totalité par {$validator_name}";
            } else {
                $message = "{$updated_count} élément(s) de votre appel de fonds {$code_appel} ont été validés effectivement par {$validator_name}";
            }
        } elseif (strpos($action, 'reject_effective') !== false) {
            $titre = 'Rejet effectif - DG';
            if (strpos($action, 'all') !== false) {
                $message = "Votre appel de fonds {$code_appel} a été rejeté effectivement en totalité par {$validator_name}";
            } else {
                $message = "{$updated_count} élément(s) de votre appel de fonds {$code_appel} ont été rejetés effectivement par {$validator_name}";
            }
        }
        
        if ($message) {
            $notif_stmt = $pdo->prepare("
                INSERT INTO notifications_fonds 
                (user_id, appel_fonds_id, type_notification, titre, message) 
                VALUES (?, ?, 'validation_effective', ?, ?)");
            
            $notif_stmt->execute([$demandeur_id, $appel_id, $titre, $message]);
        }
    }
}
?>