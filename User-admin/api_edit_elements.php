<?php
session_start();
header('Content-Type: application/json');

// Vérifications de sécurité - accessible par Finance et DG
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_type'], ['finance', 'admin'])) {
    echo json_encode(['success' => false, 'message' => 'Accès non autorisé']);
    exit();
}

require_once '../database/connection.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Méthode non autorisée');
    }

    $action = $_POST['action'] ?? '';
    $element_id = $_POST['element_id'] ?? null;
    $nouvelle_quantite = $_POST['quantite'] ?? null;
    $nouveau_prix = $_POST['prix_unitaire'] ?? null;
    $motif = $_POST['motif'] ?? '';
    $commentaire = $_POST['commentaire'] ?? '';

    if (empty($action) || empty($element_id)) {
        throw new Exception('Paramètres manquants');
    }

    // Démarrer une transaction
    $pdo->beginTransaction();

    $current_user_id = $_SESSION['user_id'];
    $current_timestamp = date('Y-m-d H:i:s');

    switch ($action) {
        case 'modify_element':
            // Récupérer l'élément actuel avec les vraies données de dym_global1
            $stmt = $pdo->prepare("
                SELECT afe.*, af.code_appel, af.user_id as demandeur_id
                FROM appels_fonds_elements afe
                LEFT JOIN appels_fonds af ON afe.appel_fonds_id = af.id
                WHERE afe.id = ?
            ");
            $stmt->execute([$element_id]);
            $element = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$element) {
                throw new Exception('Élément non trouvé dans dym_global1');
            }

            // Vérifier si l'élément peut être modifié selon les statuts réels
            if (!in_array($element['statut'], ['en_attente', 'valide'])) {
                throw new Exception('Cet élément ne peut plus être modifié (statut: ' . $element['statut'] . ')');
            }

            // Valeurs actuelles pour comparaison (utiliser les vraies colonnes)
            $ancienne_quantite = $element['quantite'];
            $ancien_prix = $element['prix_unitaire'];
            $ancien_montant = $element['montant_total'];

            // Nouvelles valeurs (utiliser les anciennes si pas de changement)
            $quantite_finale = $nouvelle_quantite !== null ? floatval($nouvelle_quantite) : $ancienne_quantite;
            $prix_finale = $nouveau_prix !== null ? floatval($nouveau_prix) : $ancien_prix;
            $nouveau_montant = $quantite_finale * $prix_finale;

            // Vérifier s'il y a vraiment des changements
            $modifications = [];
            if ($nouvelle_quantite !== null && $nouvelle_quantite != $ancienne_quantite) {
                $modifications[] = "Quantité: {$ancienne_quantite} → {$quantite_finale}";
            }
            if ($nouveau_prix !== null && $nouveau_prix != $ancien_prix) {
                $modifications[] = "Prix unitaire: " . number_format($ancien_prix, 0, ',', ' ') . " → " . number_format($prix_finale, 0, ',', ' ') . " FCFA";
            }

            if (empty($modifications)) {
                throw new Exception('Aucune modification détectée');
            }

            // Déterminer le type de modification
            $type_modification = 'quantite_prix';
            if (count($modifications) == 1) {
                $type_modification = strpos($modifications[0], 'Quantité') !== false ? 'quantite' : 'prix';
            }

            // Enregistrer dans la table appels_fonds_modifications (ajoutée par le script)
            $insert_modif_query = "
                INSERT INTO appels_fonds_modifications (
                    element_id, appel_fonds_id, modifie_par,
                    quantite_avant, prix_unitaire_avant, montant_total_avant,
                    quantite_apres, prix_unitaire_apres, montant_total_apres,
                    motif_modification, commentaire_modification, type_modification,
                    statut_element_avant
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ";
            
            $stmt = $pdo->prepare($insert_modif_query);
            $stmt->execute([
                $element_id, 
                $element['appel_fonds_id'], 
                $current_user_id,
                $ancienne_quantite, 
                $ancien_prix, 
                $ancien_montant,
                $quantite_finale, 
                $prix_finale, 
                $nouveau_montant,
                $motif, 
                $commentaire, 
                $type_modification,
                $element['statut']
            ]);

            // Mettre à jour l'élément avec les nouvelles colonnes de traçabilité
            $update_query = "
                UPDATE appels_fonds_elements 
                SET 
                    quantite = ?, 
                    prix_unitaire = ?, 
                    montant_total = ?,
                    nb_modifications = COALESCE(nb_modifications, 0) + 1,
                    date_derniere_modification = ?,
                    modifie_par = ?,
                    updated_at = ?
                WHERE id = ?
            ";

            $stmt = $pdo->prepare($update_query);
            $stmt->execute([
                $quantite_finale, 
                $prix_finale, 
                $nouveau_montant,
                $current_timestamp,
                $current_user_id,
                $current_timestamp,
                $element_id
            ]);

            if ($stmt->rowCount() === 0) {
                throw new Exception('Échec de la modification dans appels_fonds_elements');
            }

            // Mettre à jour le montant total de l'appel de fonds
            $update_appel_query = "
                UPDATE appels_fonds 
                SET 
                    montant_total = (
                        SELECT SUM(montant_total) 
                        FROM appels_fonds_elements 
                        WHERE appel_fonds_id = ?
                    ),
                    updated_at = ?
                WHERE id = ?
            ";
            $stmt = $pdo->prepare($update_appel_query);
            $stmt->execute([$element['appel_fonds_id'], $current_timestamp, $element['appel_fonds_id']]);

            // Ajouter à l'historique de l'appel (table existante appels_fonds_historique)
            $user_type_label = $_SESSION['user_type'] === 'finance' ? 'Finance' : 'DG';
            $description_modification = "Modification par {$user_type_label} (User {$current_user_id}) - " . 
                                      implode(', ', $modifications) . 
                                      ($motif ? " - Motif: {$motif}" : "");

            $hist_query = "
                INSERT INTO appels_fonds_historique 
                (appel_fonds_id, user_id, action, description) 
                VALUES (?, ?, 'modification_element', ?)
            ";
            $stmt = $pdo->prepare($hist_query);
            $stmt->execute([$element['appel_fonds_id'], $current_user_id, $description_modification]);

            // Créer une notification pour le demandeur (table ajoutée par le script)
            $notification_message = "Modifications apportées à votre appel {$element['code_appel']} : " . 
                                  implode(', ', $modifications) . 
                                  " par {$user_type_label}";

            try {
                $notif_query = "
                    INSERT INTO notifications_fonds 
                    (user_id, appel_fonds_id, type_notification, titre, message) 
                    VALUES (?, ?, 'modification', 'Modification d\'éléments', ?)
                ";
                $stmt = $pdo->prepare($notif_query);
                $stmt->execute([$element['demandeur_id'], $element['appel_fonds_id'], $notification_message]);
            } catch (PDOException $e) {
                // Continuer même si la notification échoue
                error_log("Erreur notification: " . $e->getMessage());
            }

            break;

        case 'get_modification_history':
            // Récupérer l'historique des modifications d'un élément
            $stmt = $pdo->prepare("
                SELECT 
                    afe.nb_modifications, 
                    afe.date_derniere_modification,
                    u.name as dernier_modificateur,
                    afe.modifie_par
                FROM appels_fonds_elements afe
                LEFT JOIN users_exp u ON afe.modifie_par = u.id
                WHERE afe.id = ?
            ");
            $stmt->execute([$element_id]);
            $element_info = $stmt->fetch(PDO::FETCH_ASSOC);

            // Récupérer l'historique détaillé de la table modifications
            $stmt = $pdo->prepare("
                SELECT 
                    afm.*,
                    u.name as modificateur_nom,
                    DATE_FORMAT(afm.date_modification, '%d/%m/%Y à %H:%i') as date_formatted
                FROM appels_fonds_modifications afm
                LEFT JOIN users_exp u ON afm.modifie_par = u.id
                WHERE afm.element_id = ?
                ORDER BY afm.date_modification DESC
            ");
            $stmt->execute([$element_id]);
            $historique_details = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $pdo->commit();
            
            echo json_encode([
                'success' => true,
                'element_info' => $element_info,
                'historique_modifications' => $historique_details,
                'nb_modifications' => $element_info['nb_modifications'] ?? 0,
                'date_derniere_modification' => $element_info['date_derniere_modification'],
                'dernier_modificateur' => $element_info['dernier_modificateur']
            ]);
            return;

        case 'get_appel_real_data':
            // Récupérer les vraies données d'un appel avec tous les détails
            $code_appel = $_POST['code_appel'] ?? '';
            
            if (empty($code_appel)) {
                throw new Exception('Code appel manquant');
            }

            // Récupérer l'appel principal
            $stmt = $pdo->prepare("
                SELECT af.*, u.name as demandeur_nom, u.email as demandeur_email
                FROM appels_fonds af
                LEFT JOIN users_exp u ON af.user_id = u.id
                WHERE af.code_appel = ?
            ");
            $stmt->execute([$code_appel]);
            $appel = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$appel) {
                throw new Exception('Appel non trouvé dans dym_global1');
            }

            // Récupérer les éléments avec info de modifications
            $stmt = $pdo->prepare("
                SELECT 
                    afe.*,
                    COALESCE(afe.nb_modifications, 0) as nb_modifications,
                    afe.date_derniere_modification,
                    u_val.name as validateur_nom,
                    u_eff.name as validateur_effectif_nom,
                    u_mod.name as dernier_modificateur_nom
                FROM appels_fonds_elements afe
                LEFT JOIN users_exp u_val ON afe.validé_par = u_val.id
                LEFT JOIN users_exp u_eff ON afe.validateur_effectif_id = u_eff.id
                LEFT JOIN users_exp u_mod ON afe.modifie_par = u_mod.id
                WHERE afe.appel_fonds_id = ?
                ORDER BY afe.id ASC
            ");
            $stmt->execute([$appel['id']]);
            $elements = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Récupérer l'historique
            $stmt = $pdo->prepare("
                SELECT 
                    afh.*,
                    u.name as user_nom,
                    DATE_FORMAT(afh.created_at, '%d/%m/%Y à %H:%i') as created_at_formatted
                FROM appels_fonds_historique afh
                LEFT JOIN users_exp u ON afh.user_id = u.id
                WHERE afh.appel_fonds_id = ?
                ORDER BY afh.created_at DESC
            ");
            $stmt->execute([$appel['id']]);
            $historique = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $pdo->commit();

            echo json_encode([
                'success' => true,
                'appel' => $appel,
                'elements' => $elements,
                'historique' => $historique,
                'source' => 'dym_global1'
            ]);
            return;

        default:
            throw new Exception('Action non reconnue: ' . $action);
    }

    // Valider la transaction
    $pdo->commit();

    echo json_encode([
        'success' => true,
        'message' => 'Modification effectuée avec succès dans dym_global1',
        'modifications' => $modifications ?? [],
        'nouveau_montant' => $nouveau_montant ?? null,
        'nb_modifications' => ($element['nb_modifications'] ?? 0) + 1,
        'element_id' => $element_id,
        'type_modification' => $type_modification ?? null,
        'trace_info' => [
            'modificateur' => $current_user_id,
            'type_user' => $_SESSION['user_type'],
            'date' => $current_timestamp,
            'motif' => $motif
        ]
    ]);

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erreur modification élément dym_global1: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug_info' => [
            'action' => $action ?? 'non défini',
            'element_id' => $element_id ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'user_type' => $_SESSION['user_type'] ?? 'non défini'
        ]
    ]);
}
?>