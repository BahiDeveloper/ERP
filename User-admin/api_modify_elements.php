<?php
// api_modify_elements.php - API pour modifier les éléments (DG et Finance)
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

    $current_user_id = $_SESSION['user_id'];
    $current_user_type = $_SESSION['user_type'];
    $current_timestamp = date('Y-m-d H:i:s');

    switch ($action) {
        case 'modify_element':
            // Démarrer une transaction pour les modifications
           if (!$pdo->inTransaction()) {
                $pdo->beginTransaction();
            }
 

            try {
                // Récupérer l'élément actuel avec toutes les informations
                $element_query = "
                    SELECT afe.*, af.code_appel, af.user_id as demandeur_id, af.designation as appel_designation
                    FROM appels_fonds_elements afe
                    INNER JOIN appels_fonds af ON afe.appel_fonds_id = af.id
                    WHERE afe.id = ?
                ";
                $stmt = $pdo->prepare($element_query);
                $stmt->execute([$element_id]);
                $element = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$element) {
                    throw new Exception('Élément non trouvé dans la base de données');
                }

                // Vérifier si l'élément peut être modifié selon les statuts réels
                $statuts_modifiables = ['en_attente', 'valide'];
                if (!in_array($element['statut'], $statuts_modifiables)) {
                    throw new Exception("Cet élément ne peut plus être modifié (statut: {$element['statut']})");
                }

                // Valeurs actuelles pour comparaison
                $ancienne_quantite = (float)$element['quantite'];
                $ancien_prix = (float)$element['prix_unitaire'];
                $ancien_montant = (float)$element['montant_total'];

                // Nouvelles valeurs (utiliser les anciennes si pas de changement)
                $quantite_finale = $nouvelle_quantite !== null ? (float)$nouvelle_quantite : $ancienne_quantite;
                $prix_finale = $nouveau_prix !== null ? (float)$nouveau_prix : $ancien_prix;
                $nouveau_montant = $quantite_finale * $prix_finale;

                // Validation des nouvelles valeurs
                if ($quantite_finale <= 0) {
                    throw new Exception('La quantité doit être supérieure à 0');
                }
                if ($prix_finale <= 0) {
                    throw new Exception('Le prix unitaire doit être supérieur à 0');
                }

                // Vérifier s'il y a vraiment des changements
                $modifications = [];
                $tolerance = 0.01; // Tolérance pour les comparaisons de décimaux
                
                if (abs($nouvelle_quantite - $ancienne_quantite) > $tolerance) {
                    $modifications[] = "Quantité: {$ancienne_quantite} → {$quantite_finale}";
                }
                if (abs($nouveau_prix - $ancien_prix) > $tolerance) {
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

                // Vérifier si la table appels_fonds_modifications existe, sinon la créer
                $check_table_query = "
                    CREATE TABLE IF NOT EXISTS `appels_fonds_modifications` (
                        `id` int(11) NOT NULL AUTO_INCREMENT,
                        `element_id` int(11) NOT NULL,
                        `appel_fonds_id` int(11) NOT NULL,
                        `modifie_par` int(11) NOT NULL,
                        `date_modification` timestamp NOT NULL DEFAULT current_timestamp(),
                        `quantite_avant` decimal(10,2) NOT NULL,
                        `prix_unitaire_avant` decimal(15,2) NOT NULL,
                        `montant_total_avant` decimal(15,2) NOT NULL,
                        `quantite_apres` decimal(10,2) NOT NULL,
                        `prix_unitaire_apres` decimal(15,2) NOT NULL,
                        `montant_total_apres` decimal(15,2) NOT NULL,
                        `motif_modification` varchar(255) NOT NULL,
                        `commentaire_modification` text DEFAULT NULL,
                        `type_modification` enum('quantite','prix','quantite_prix') NOT NULL,
                        `statut_element_avant` varchar(50) DEFAULT NULL,
                        PRIMARY KEY (`id`),
                        KEY `idx_element_id` (`element_id`),
                        KEY `idx_appel_fonds_id` (`appel_fonds_id`),
                        KEY `idx_modifie_par` (`modifie_par`)
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
                ";
                $pdo->exec($check_table_query);

                // Enregistrer dans la table appels_fonds_modifications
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

                // Vérifier si les colonnes de traçabilité existent dans appels_fonds_elements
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
                }
                if (!in_array('date_derniere_modification', $existing_columns)) {
                    $pdo->exec("ALTER TABLE appels_fonds_elements ADD COLUMN date_derniere_modification timestamp NULL DEFAULT NULL");
                }
                if (!in_array('modifie_par', $existing_columns)) {
                    $pdo->exec("ALTER TABLE appels_fonds_elements ADD COLUMN modifie_par int(11) DEFAULT NULL");
                }

                // Mettre à jour l'élément avec les nouvelles valeurs et la traçabilité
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

                // Ajouter à l'historique de l'appel
                $user_type_label = $current_user_type === 'finance' ? 'Finance' : 'DG';
                $description_modification = "Modification par {$user_type_label} (User {$current_user_id}) - " . 
                                          implode(', ', $modifications) . 
                                          ($motif ? " - Motif: {$motif}" : "") .
                                          ($commentaire ? " - Commentaire: {$commentaire}" : "");

                $hist_query = "
                    INSERT INTO appels_fonds_historique 
                    (appel_fonds_id, user_id, action, description) 
                    VALUES (?, ?, 'modification_element', ?)
                ";
                $stmt = $pdo->prepare($hist_query);
                $stmt->execute([$element['appel_fonds_id'], $current_user_id, $description_modification]);

                // Créer une notification pour le demandeur (vérifier si la table existe)
                try {
                    $check_notif_table = $pdo->query("SHOW TABLES LIKE 'notifications_fonds'")->fetch();
                    if ($check_notif_table) {
                        $notification_message = "Modifications apportées à votre appel {$element['code_appel']} : " . 
                                              implode(', ', $modifications) . 
                                              " par {$user_type_label}";

                        $notif_query = "
                            INSERT INTO notifications_fonds 
                            (user_id, appel_fonds_id, type_notification, titre, message) 
                            VALUES (?, ?, 'modification', 'Modification d\'éléments', ?)
                        ";
                        $stmt = $pdo->prepare($notif_query);
                        $stmt->execute([$element['demandeur_id'], $element['appel_fonds_id'], $notification_message]);
                    }
                } catch (PDOException $e) {
                    // Continuer même si la notification échoue
                    error_log("Erreur notification: " . $e->getMessage());
                }

                // Récupérer le nouveau nombre de modifications
                $count_modif_query = "SELECT COALESCE(nb_modifications, 0) as nb_modif FROM appels_fonds_elements WHERE id = ?";
                $stmt = $pdo->prepare($count_modif_query);
                $stmt->execute([$element_id]);
                $nb_modifications_final = $stmt->fetchColumn();

                // Valider la transaction
                if ($pdo->inTransaction()) {
                    $pdo->commit();
                }

                // Réponse pour le case modify_element
                echo json_encode([
                    'success' => true,
                    'message' => 'Modification effectuée avec succès',
                    'modifications' => $modifications,
                    'nouveau_montant' => $nouveau_montant,
                    'nb_modifications' => $nb_modifications_final,
                    'element_id' => $element_id,
                    'type_modification' => $type_modification,
                    'trace_info' => [
                        'modificateur' => $current_user_id,
                        'type_user' => $current_user_type,
                        'date' => $current_timestamp,
                        'motif' => $motif
                    ],
                    'data_source' => 'database_real'
                ]);
                return;

            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }

        // case 'get_modification_history':
        //     // PAS de transaction pour les lectures
            
        //     // Récupérer l'historique des modifications d'un élément
        //     $element_info_query = "
        //         SELECT 
        //             afe.nb_modifications, 
        //             afe.date_derniere_modification,
        //             u.name as dernier_modificateur,
        //             afe.modifie_par,
        //             afe.designation
        //         FROM appels_fonds_elements afe
        //         LEFT JOIN users_exp u ON afe.modifie_par = u.id
        //         WHERE afe.id = ?
        //     ";
        //     $stmt = $pdo->prepare($element_info_query);
        //     $stmt->execute([$element_id]);
        //     $element_info = $stmt->fetch(PDO::FETCH_ASSOC);

        //     if (!$element_info) {
        //         throw new Exception('Élément non trouvé');
        //     }

        //     // Récupérer l'historique détaillé depuis la table modifications
        //     $historique_query = "
        //         SELECT 
        //             afm.*,
        //             u.name as modificateur_nom,
        //             u.user_type as type_modificateur,
        //             DATE_FORMAT(afm.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatted
        //         FROM appels_fonds_modifications afm
        //         LEFT JOIN users_exp u ON afm.modifie_par = u.id
        //         WHERE afm.element_id = ?
        //         ORDER BY afm.date_modification DESC
        //     ";
        //     $stmt = $pdo->prepare($historique_query);
        //     $stmt->execute([$element_id]);
        //     $historique_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        //     echo json_encode([
        //         'success' => true,
        //         'element_info' => $element_info,
        //         'historique_modifications' => $historique_details,
        //         'nb_modifications' => (int)($element_info['nb_modifications'] ?? 0),
        //         'date_derniere_modification' => $element_info['date_derniere_modification'],
        //         'dernier_modificateur' => $element_info['dernier_modificateur']
        //     ]);
        //     return;
        case 'get_modification_history':
    // PAS de transaction pour les lectures
    
    try {
        // Récupérer l'information de l'élément
        $element_info_query = "
            SELECT 
                afe.id,
                afe.designation,
                afe.nb_modifications, 
                afe.date_derniere_modification,
                u.name as dernier_modificateur,
                afe.modifie_par,
                afe.quantite,
                afe.prix_unitaire,
                afe.montant_total,
                afe.statut,
                afe.statut_finance
            FROM appels_fonds_elements afe
            LEFT JOIN users_exp u ON afe.modifie_par = u.id
            WHERE afe.id = ?
        ";
        $stmt = $pdo->prepare($element_info_query);
        $stmt->execute([$element_id]);
        $element_info = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$element_info) {
            throw new Exception('Élément non trouvé dans la base de données');
        }

        // Récupérer l'historique détaillé depuis la table modifications
        $historique_query = "
            SELECT 
                afm.*,
                u.name as modificateur_nom,
                u.user_type as type_modificateur,
                DATE_FORMAT(afm.date_modification, '%d/%m/%Y à %H:%i') as date_modification_formatted,
                DATE_FORMAT(afm.date_modification, '%Y-%m-%d %H:%i:%s') as date_modification_iso
            FROM appels_fonds_modifications afm
            LEFT JOIN users_exp u ON afm.modifie_par = u.id
            WHERE afm.element_id = ?
            ORDER BY afm.date_modification DESC
        ";
        $stmt = $pdo->prepare($historique_query);
        $stmt->execute([$element_id]);
        $historique_details = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Ajouter des statistiques utiles
        $total_modifications = count($historique_details);
        $last_modification = $total_modifications > 0 ? $historique_details[0] : null;
        
        // Calculer l'impact total des modifications
        $montant_original = 0;
        $montant_final = (float)$element_info['montant_total'];
        
        if ($total_modifications > 0) {
            // Le montant original est celui de la première modification "avant"
            $premiere_modification = end($historique_details);
            $montant_original = (float)$premiere_modification['montant_total_avant'];
        }
        
        $impact_total = $montant_final - $montant_original;
        
        echo json_encode([
            'success' => true,
            'element_info' => $element_info,
            'historique_modifications' => $historique_details,
            'statistiques' => [
                'nb_modifications' => $total_modifications,
                'date_derniere_modification' => $element_info['date_derniere_modification'],
                'dernier_modificateur' => $element_info['dernier_modificateur'],
                'montant_original' => $montant_original,
                'montant_final' => $montant_final,
                'impact_total' => $impact_total,
                'impact_total_formate' => number_format($impact_total, 0, ',', ' ') . ' FCFA'
            ],
            'data_source' => 'database_real'
        ]);
        return;
        
    } catch (Exception $e) {
        error_log("Erreur get_modification_history: " . $e->getMessage());
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage(),
            'debug_info' => [
                'element_id' => $element_id,
                'error_line' => $e->getLine()
            ]
        ]);
        return;
    }
    
    break;






        case 'get_element_details':
            // PAS de transaction pour les lectures
            
            // Récupérer les détails complets d'un élément
            $details_query = "
                SELECT 
                    afe.*,
                    af.code_appel,
                    af.designation as appel_designation,
                    u_mod.name as modificateur_nom,
                    u_val.name as validateur_nom,
                    u_eff.name as validateur_effectif_nom,
                    COALESCE(afe.nb_modifications, 0) as nb_modifications
                FROM appels_fonds_elements afe
                INNER JOIN appels_fonds af ON afe.appel_fonds_id = af.id
                LEFT JOIN users_exp u_mod ON afe.modifie_par = u_mod.id
                LEFT JOIN users_exp u_val ON afe.validé_par = u_val.id
                LEFT JOIN users_exp u_eff ON afe.validateur_effectif_id = u_eff.id
                WHERE afe.id = ?
            ";
            $stmt = $pdo->prepare($details_query);
            $stmt->execute([$element_id]);
            $element_details = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$element_details) {
                throw new Exception('Élément non trouvé');
            }
            
            echo json_encode([
                'success' => true,
                'element' => $element_details,
                'data_source' => 'database_real'
            ]);
            return;

        default:
            throw new Exception('Action non reconnue: ' . $action);
    }

} catch (Exception $e) {
    // Annuler la transaction en cas d'erreur SEULEMENT s'il y en a une active
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log("Erreur modification élément: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'debug_info' => [
            'action' => $action ?? 'non défini',
            'element_id' => $element_id ?? 'non défini',
            'user_id' => $_SESSION['user_id'] ?? 'non défini',
            'user_type' => $_SESSION['user_type'] ?? 'non défini',
            'error_line' => $e->getLine(),
            'error_file' => basename($e->getFile())
        ]
    ]);
}
?>