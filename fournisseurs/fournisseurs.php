<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Désactiver la mise en cache de la page
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    // Rediriger vers index.php
    header("Location: ./../index.php");
    exit();
}

// Récupérer l'ID et le type d'utilisateur connecté
$user_id = $_SESSION['user_id'];
$user_type = $_SESSION['user_type'] ?? '';

// Connexion à la base de données
include_once '../database/connection.php';

// Inclure le gestionnaire de couleurs
require_once 'config/colors.php';

$message = '';

// Afficher les messages de succès après redirection
if (isset($_GET['success'])) {
    if ($_GET['success'] === 'edit') {
        $message = 'Fournisseur mis à jour avec succès!';
    } elseif ($_GET['success'] === 'add') {
        $message = 'Fournisseur ajouté avec succès!';
    }
}

// Traitement du formulaire d'ajout de fournisseur
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'add') {
        $nom = trim($_POST['nom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        $notes = trim($_POST['notes']);
        $delai_paiement = isset($_POST['delai_paiement']) && $_POST['delai_paiement'] !== '' ? intval($_POST['delai_paiement']) : null;
        $categories = isset($_POST['categories']) ? $_POST['categories'] : [];

        try {
            // Vérifier si le fournisseur existe déjà
            $checkQuery = "SELECT * FROM fournisseurs WHERE nom = :nom";
            $checkStmt = $pdo->prepare($checkQuery);
            $checkStmt->bindParam(':nom', $nom);
            $checkStmt->execute();

            if ($checkStmt->rowCount() > 0) {
                $message = "Un fournisseur avec ce nom existe déjà.";
            } else {
                // Commencer une transaction
                $pdo->beginTransaction();

                // Insérer le nouveau fournisseur
                $insertQuery = "INSERT INTO fournisseurs (nom, email, telephone, adresse, notes, delai_paiement, created_by)
                              VALUES (:nom, :email, :telephone, :adresse, :notes, :delai_paiement, :created_by)";
                $insertStmt = $pdo->prepare($insertQuery);
                $insertStmt->bindParam(':nom', $nom);
                $insertStmt->bindParam(':email', $email);
                $insertStmt->bindParam(':telephone', $telephone);
                $insertStmt->bindParam(':adresse', $adresse);
                $insertStmt->bindParam(':notes', $notes);
                $insertStmt->bindParam(':delai_paiement', $delai_paiement);
                $insertStmt->bindParam(':created_by', $user_id);
                $insertStmt->execute();

                $fournisseur_id = $pdo->lastInsertId();

                // Insérer les catégories
                if (!empty($categories)) {
                    $insertCatQuery = "INSERT INTO fournisseur_categories (fournisseur_id, categorie) VALUES (:fournisseur_id, :categorie)";
                    $insertCatStmt = $pdo->prepare($insertCatQuery);

                    foreach ($categories as $categorie) {
                        if (!empty($categorie)) {
                            $insertCatStmt->bindParam(':fournisseur_id', $fournisseur_id);
                            $insertCatStmt->bindParam(':categorie', $categorie);
                            $insertCatStmt->execute();
                        }
                    }
                }

                // Valider la transaction
                $pdo->commit();

                $message = "Fournisseur ajouté avec succès!";

                // Après le traitement...
                header("Location: fournisseurs.php?success=add&t=" . time());
                exit();
            }
        } catch (PDOException $e) {
            // Annuler la transaction en cas d'erreur
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "Erreur lors de l'ajout du fournisseur: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'edit') {
        $id = $_POST['id'];
        $nom = trim($_POST['nom']);
        $email = trim($_POST['email']);
        $telephone = trim($_POST['telephone']);
        $adresse = trim($_POST['adresse']);
        $notes = trim($_POST['notes']);
        $delai_paiement = isset($_POST['delai_paiement']) && $_POST['delai_paiement'] !== '' ? intval($_POST['delai_paiement']) : null;
        $categories = isset($_POST['categories']) ? $_POST['categories'] : [];

        try {
            // Vérifier si un autre fournisseur a déjà ce nom
            $checkQuery = "SELECT * FROM fournisseurs WHERE nom = :nom AND id != :id";
            $checkStmt = $pdo->prepare($checkQuery);
            $checkStmt->bindParam(':nom', $nom);
            $checkStmt->bindParam(':id', $id);
            $checkStmt->execute();

            if ($checkStmt->rowCount() > 0) {
                $message = "Un autre fournisseur avec ce nom existe déjà.";
            } else {
                // Commencer une transaction
                $pdo->beginTransaction();

                // Mettre à jour le fournisseur
                $updateQuery = "UPDATE fournisseurs SET
                         nom = :nom,
                         email = :email,
                         telephone = :telephone,
                         adresse = :adresse,
                         notes = :notes,
                         delai_paiement = :delai_paiement,
                         updated_at = CURRENT_TIMESTAMP
                         WHERE id = :id";
                $updateStmt = $pdo->prepare($updateQuery);
                $updateStmt->bindParam(':nom', $nom);
                $updateStmt->bindParam(':email', $email);
                $updateStmt->bindParam(':telephone', $telephone);
                $updateStmt->bindParam(':adresse', $adresse);
                $updateStmt->bindParam(':notes', $notes);
                $updateStmt->bindParam(':delai_paiement', $delai_paiement);
                $updateStmt->bindParam(':id', $id);
                $updateStmt->execute();

                // Supprimer toutes les catégories existantes pour ce fournisseur
                $deleteCatQuery = "DELETE FROM fournisseur_categories WHERE fournisseur_id = :id";
                $deleteCatStmt = $pdo->prepare($deleteCatQuery);
                $deleteCatStmt->bindParam(':id', $id);
                $deleteCatStmt->execute();

                // Traiter les nouvelles catégories
                if (!empty($categories)) {
                    foreach ($categories as $categorie) {
                        if (!empty($categorie)) {
                            // Vérifier si la catégorie existe dans categories_fournisseurs
                            $checkCatQuery = "SELECT id, couleur FROM categories_fournisseurs WHERE nom = :nom";
                            $checkCatStmt = $pdo->prepare($checkCatQuery);
                            $checkCatStmt->bindParam(':nom', $categorie);
                            $checkCatStmt->execute();
                            $existingCat = $checkCatStmt->fetch(PDO::FETCH_ASSOC);

                            if (!$existingCat) {
                                // Créer la catégorie avec une couleur intelligente
                                $smartColor = ColorManager::getSmartFallbackColor($categorie);
                                $createCatQuery = "INSERT INTO categories_fournisseurs (nom, couleur, description, active, created_by) 
                                             VALUES (:nom, :couleur, :description, 1, :created_by)";
                                $createCatStmt = $pdo->prepare($createCatQuery);
                                $createCatStmt->bindParam(':nom', $categorie);
                                $createCatStmt->bindParam(':couleur', $smartColor);
                                $createCatStmt->bindParam(':description', "Catégorie créée automatiquement");
                                $createCatStmt->bindParam(':created_by', $user_id);
                                $createCatStmt->execute();
                            } elseif (empty($existingCat['couleur']) || !ColorManager::colorExists($existingCat['couleur'])) {
                                // Mettre à jour la couleur si elle est manquante ou invalide
                                $smartColor = ColorManager::getSmartFallbackColor($categorie);
                                $updateCatQuery = "UPDATE categories_fournisseurs SET couleur = :couleur WHERE id = :id";
                                $updateCatStmt = $pdo->prepare($updateCatQuery);
                                $updateCatStmt->bindParam(':couleur', $smartColor);
                                $updateCatStmt->bindParam(':id', $existingCat['id']);
                                $updateCatStmt->execute();
                            }

                            // Insérer la relation fournisseur-catégorie
                            $insertCatQuery = "INSERT INTO fournisseur_categories (fournisseur_id, categorie) VALUES (:fournisseur_id, :categorie)";
                            $insertCatStmt = $pdo->prepare($insertCatQuery);
                            $insertCatStmt->bindParam(':fournisseur_id', $id);
                            $insertCatStmt->bindParam(':categorie', $categorie);
                            $insertCatStmt->execute();
                        }
                    }
                }

                // Valider la transaction
                $pdo->commit();

                $message = "Fournisseur mis à jour avec succès!";

                // Redirection pour éviter la resoumission
                header("Location: fournisseurs.php?success=edit&t=" . time());
                exit();
            }
        } catch (PDOException $e) {
            // Annuler la transaction en cas d'erreur
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "Erreur lors de la mise à jour du fournisseur: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'delete') {
        $id = $_POST['id'];

        try {
            // Vérifier si le fournisseur est lié à des commandes
            $checkQuery = "SELECT COUNT(*) as count FROM achats_materiaux WHERE fournisseur = 
                          (SELECT nom FROM fournisseurs WHERE id = :id)";
            $checkStmt = $pdo->prepare($checkQuery);
            $checkStmt->bindParam(':id', $id);
            $checkStmt->execute();
            $result = $checkStmt->fetch(PDO::FETCH_ASSOC);

            if ($result['count'] > 0) {
                $message = "Ce fournisseur ne peut pas être supprimé car il est associé à des commandes.";
            } else {
                // Commencer une transaction
                $pdo->beginTransaction();

                // Supprimer les catégories du fournisseur
                $deleteCatQuery = "DELETE FROM fournisseur_categories WHERE fournisseur_id = :id";
                $deleteCatStmt = $pdo->prepare($deleteCatQuery);
                $deleteCatStmt->bindParam(':id', $id);
                $deleteCatStmt->execute();

                // Supprimer le fournisseur
                $deleteQuery = "DELETE FROM fournisseurs WHERE id = :id";
                $deleteStmt = $pdo->prepare($deleteQuery);
                $deleteStmt->bindParam(':id', $id);
                $deleteStmt->execute();

                // Valider la transaction
                $pdo->commit();

                $message = "Fournisseur supprimé avec succès!";
            }
        } catch (PDOException $e) {
            // Annuler la transaction en cas d'erreur
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "Erreur lors de la suppression du fournisseur: " . $e->getMessage();
        }
    }
}

// Récupérer tous les fournisseurs
$fournisseurs = [];
try {
    $query = "SELECT * FROM fournisseurs ORDER BY nom ASC";
    $stmt = $pdo->query($query);
    $fournisseurs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les catégories pour chaque fournisseur
    foreach ($fournisseurs as &$fournisseur) {
        $categoryQuery = "SELECT categorie FROM fournisseur_categories WHERE fournisseur_id = :id";
        $categoryStmt = $pdo->prepare($categoryQuery);
        $categoryStmt->bindParam(':id', $fournisseur['id']);
        $categoryStmt->execute();
        $fournisseur['categories'] = $categoryStmt->fetchAll(PDO::FETCH_COLUMN);
    }
} catch (PDOException $e) {
    $message = "Erreur lors de la récupération des fournisseurs: " . $e->getMessage();
}

// Récupérer les statistiques par fournisseur
$fournisseursStats = [];
try {
    $statsQuery = "SELECT 
                    f.id,
                    f.nom,
                    COUNT(DISTINCT am.id) AS nombre_commandes, 
                    SUM(am.quantity * am.prix_unitaire) AS montant_total,
                    AVG(am.prix_unitaire) AS prix_moyen,
                    MAX(am.date_achat) AS dernier_achat,
                    GROUP_CONCAT(DISTINCT fc.categorie SEPARATOR ', ') as categories
                FROM 
                    fournisseurs f
                LEFT JOIN 
                    achats_materiaux am ON f.nom = am.fournisseur
                LEFT JOIN
                    fournisseur_categories fc ON f.id = fc.fournisseur_id
                GROUP BY 
                    f.id, f.nom
                ORDER BY 
                    nombre_commandes DESC";
    $statsStmt = $pdo->query($statsQuery);
    $fournisseursStats = $statsStmt->fetchAll(PDO::FETCH_ASSOC);
    // Ajouter les statistiques de retours pour chaque fournisseur
    foreach ($fournisseursStats as &$stat) {
        // Vérifier si la table supplier_returns existe
        $tableExists = false;
        $checkTableStmt = $pdo->prepare("SHOW TABLES LIKE 'supplier_returns'");
        $checkTableStmt->execute();
        $tableExists = $checkTableStmt->rowCount() > 0;

        $returnCount = 0;

        if ($tableExists) {
            // Si la table existe, compter les retours par supplier_id
            $returnQuery = "SELECT COUNT(*) as return_count FROM supplier_returns WHERE supplier_id = :supplier_id";
            $returnStmt = $pdo->prepare($returnQuery);
            $returnStmt->bindParam(':supplier_id', $stat['id']);
            $returnStmt->execute();
            $returnData = $returnStmt->fetch(PDO::FETCH_ASSOC);
            $returnCount = $returnData['return_count'];

            if ($returnCount == 0) {
                // Essayer par nom de fournisseur si aucun retour n'est trouvé par ID
                $returnQuery = "SELECT COUNT(*) as return_count FROM supplier_returns WHERE supplier_name = :supplier_name";
                $returnStmt = $pdo->prepare($returnQuery);
                $returnStmt->bindParam(':supplier_name', $stat['nom']);
                $returnStmt->execute();
                $returnData = $returnStmt->fetch(PDO::FETCH_ASSOC);
                $returnCount = $returnData['return_count'];
            }
        }

        // Si aucun retour n'est trouvé dans la table supplier_returns ou si la table n'existe pas,
        // rechercher dans la table stock_movement
        if ($returnCount == 0) {
            $returnQuery = "SELECT COUNT(*) as return_count FROM stock_movement 
                            WHERE movement_type = 'output' 
                            AND destination = :destination";
            $returnStmt = $pdo->prepare($returnQuery);
            $destination = "Retour fournisseur: " . $stat['nom'];
            $returnStmt->bindParam(':destination', $destination);
            $returnStmt->execute();
            $returnData = $returnStmt->fetch(PDO::FETCH_ASSOC);
            $returnCount = $returnData['return_count'];
        }

        // Ajouter le nombre de retours aux statistiques
        $stat['nombre_retours'] = $returnCount;
    }
} catch (PDOException $e) {
    // Si l'erreur est liée à la structure de la table, on continue sans statistiques
    $message .= " Erreur lors de la récupération des statistiques.";
}

// Récupérer les catégories de produits pour le filtre
$categories = [];
try {
    $catQuery = "SELECT DISTINCT categorie FROM fournisseur_categories ORDER BY categorie ASC";
    $catStmt = $pdo->query($catQuery);
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    // Erreur silencieuse
}

// Récupérer les derniers achats
$dernierAchats = [];
try {
    $achatsQuery = "SELECT
                    am.id,
                    am.designation,
                    am.quantity,
                    am.unit,
                    am.prix_unitaire,
                    am.fournisseur,
                    am.date_achat,
                    am.status,
                    COALESCE(ip.code_projet, CONCAT('SYS-', COALESCE(d.client, 'Système'))) AS code_projet,
                    COALESCE(ip.nom_client, COALESCE(d.client, 'Demande interne')) AS nom_client
                FROM
                    achats_materiaux am
                LEFT JOIN identification_projet ip ON am.expression_id = ip.idExpression
                LEFT JOIN demandeur d ON am.expression_id = d.idBesoin
                ORDER BY
                    am.date_achat DESC
                LIMIT 10";
    $achatsStmt = $pdo->query($achatsQuery);
    $dernierAchats = $achatsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Erreur silencieuse pour les derniers achats
}

// Récupérer les fournisseurs ayant des bons de commande en "Crédit fournisseur"
$creditSuppliers = [];
try {
    $creditQuery = "SELECT
                        po.fournisseur,
                        COUNT(*) AS nombre_bons,
                        SUM(po.montant_total) AS montant_total,
                        SUM(CASE WHEN po.payment_status = 'paid' THEN 1 ELSE 0 END) AS bons_payes,
                        SUM(CASE WHEN po.payment_status = 'partial' THEN 1 ELSE 0 END) AS bons_partiels,
                        SUM(CASE WHEN po.payment_status = 'unpaid' THEN 1 ELSE 0 END) AS bons_impayes
                    FROM purchase_orders po
                    LEFT JOIN payment_methods pm ON po.mode_paiement_id = pm.id
                    WHERE pm.label = 'Crédit fournisseur'
                    AND po.status <> 'rejected'
                    GROUP BY po.fournisseur
                    ORDER BY po.fournisseur ASC";
    $creditStmt = $pdo->query($creditQuery);
    $creditSuppliers = $creditStmt->fetchAll(PDO::FETCH_ASSOC);

    // Calcul des totaux pour le graphique et les statistiques globales
    $totalPaids = 0;
    $totalPartiels = 0;
    $totalImpayes = 0;
    foreach ($creditSuppliers as $cs) {
        $totalPaids += $cs['bons_payes'];
        $totalPartiels += $cs['bons_partiels'];
        $totalImpayes += $cs['bons_impayes'];
    }
} catch (PDOException $e) {
    // Erreur silencieuse
}

// Récupérer les catégories pour les sélecteurs
$categoriesForSelect = [];
try {
    $catSelectQuery = "SELECT nom, couleur, active FROM categories_fournisseurs WHERE active = 1 ORDER BY nom ASC";
    $catSelectStmt = $pdo->query($catSelectQuery);
    $categoriesForSelect = $catSelectStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Si la table n'existe pas encore, utiliser les catégories par défaut avec couleurs intelligentes
    $defaultCategories = [
        'Matériaux BTP',
        'Équipements',
        'Services',
        'Fournitures',
        'Électronique',
        'Transport',
        'Sécurité',
        'Maintenance'
    ];

    foreach ($defaultCategories as $cat) {
        $categoriesForSelect[] = [
            'nom' => $cat,
            'couleur' => ColorManager::getSmartFallbackColor($cat),
            'active' => 1
        ];
    }
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des Fournisseurs</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- DataTables CSS -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
    <link rel="stylesheet" type="text/css"
        href="https://cdn.datatables.net/responsive/2.2.9/css/responsive.dataTables.min.css">

    <link rel="stylesheet" href="../assets/css/fournisseurs/style.css">
</head>

<body class="bg-gray-100">
    <div class="wrapper flex flex-col min-h-screen">
        <?php
        if ($user_type === 'finance') {
            include_once '../components/navbar_finance.php';
        } else {
            include_once '../components/navbar_achat.php';
        }
        ?>

        <main class="flex-1 p-6">
            <div class="bg-white shadow-sm rounded-lg p-4 mb-4 flex flex-wrap justify-between items-center">
                <h1 class="text-xl font-semibold flex items-center space-x-2">
                    <span class="material-icons">storefront</span>
                    <span>Gestion des Fournisseurs</span>
                </h1>

                <div class="flex flex-wrap items-center my-2 space-x-4">
                    <!-- Bouton Rapport statistics PDF Global pdf -->
                    <button id="export-all-suppliers-report"
                        class="flex items-center bg-red-500 hover:bg-red-600 text-white py-2 px-4 rounded-md transition-colors duration-300">
                        <span class="material-icons mr-2">assignment</span>
                        Rapport PDF Global
                    </button>
                    <a href="categories/index.php"
                        class="flex items-center bg-purple-500 hover:bg-purple-600 text-white py-2 px-4 rounded-md transition-colors duration-300">
                        <span class="material-icons mr-2">category</span>
                        Gérer les catégories
                    </a>
                    <button id="add-supplier-btn"
                        class="flex items-center bg-blue-500 hover:bg-blue-600 text-white py-2 px-4 rounded-md transition-colors duration-300">
                        <span class="material-icons mr-2">add</span>
                        Ajouter un fournisseur
                    </button>
                </div>
            </div>

            <?php if (!empty($message)): ?>
                <div id="flash-message"
                    class="flash-message bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative mb-4">
                    <span class="block sm:inline"><?php echo $message; ?></span>
                    <span class="absolute top-0 bottom-0 right-0 px-4 py-3"
                        onclick="document.getElementById('flash-message').style.display='none';">
                        <span class="material-icons">close</span>
                    </span>
                </div>
            <?php endif; ?>

            <!-- Onglets -->
            <div class="mb-6">
                <div class="border-b border-gray-200">
                    <ul class="flex flex-wrap -mb-px">
                        <li class="mr-2">
                            <a href="#" id="tab-list"
                                class="inline-flex items-center py-2 px-4 text-blue-600 border-b-2 border-blue-500 active font-medium">
                                <span class="material-icons mr-2 text-sm">view_list</span>
                                Liste des fournisseurs
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="#" id="tab-stats"
                                class="inline-flex items-center py-2 px-4 text-gray-500 hover:text-gray-700 font-medium">
                                <span class="material-icons mr-2 text-sm">bar_chart</span>
                                Statistiques
                            </a>
                        </li>
                        <li class="mr-2">
                            <a href="#" id="tab-orders"
                                class="inline-flex items-center py-2 px-4 text-gray-500 hover:text-gray-700 font-medium">
                                <span class="material-icons mr-2 text-sm">receipt_long</span>
                                Derniers achats
                            </a>
                        </li>
                        <?php if ($user_type === 'finance' || $user_type === 'admin'): ?>
                            <li class="mr-2">
                                <a href="#" id="tab-credit"
                                    class="inline-flex items-center py-2 px-4 text-gray-500 hover:text-gray-700 font-medium">
                                    <span class="material-icons mr-2 text-sm">credit_score</span>
                                    Crédit fournisseur
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>


            <!-- Section Liste des fournisseurs -->
            <div id="section-list" class="bg-white shadow-sm rounded-lg p-6 mb-6">
                <div class="flex justify-between flex-wrap items-center mb-6">
                    <h2 class="text-lg font-semibold">Liste des fournisseurs</h2>
                    <div class="flex flex-wrap space-x-4">
                        <div class="relative">
                            <input type="text" id="supplier-search" placeholder="Rechercher un fournisseur"
                                class="pl-10 py-2 pr-4 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500">
                            <span class="absolute left-3 top-2 text-gray-400 material-icons">search</span>
                        </div>
                        <div class="relative">
                            <select id="category-filter"
                                class="pl-10 py-2 pr-4 border border-gray-300 rounded-md focus:outline-none">
                                <option value="">Toutes les catégories</option>
                                <?php foreach ($categories as $categorie): ?>
                                    <option value="<?php echo htmlspecialchars($categorie); ?>">
                                        <?php echo htmlspecialchars($categorie); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="absolute left-3 top-2 text-gray-400 material-icons">filter_list</span>
                        </div>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="suppliers-table" class="min-w-full">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Catégories</th>
                                <th>Email</th>
                                <th>Téléphone</th>
                                <th>Adresse</th>
                                <th>Délai paiement (j)</th>
                                <th>Notes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fournisseurs as $fournisseur): ?>
                                <tr data-fournisseur-id="<?php echo $fournisseur['id']; ?>">
                                    <td><?php echo htmlspecialchars($fournisseur['nom']); ?></td>
                                    <td>
                                        <?php if (!empty($fournisseur['categories'])): ?>
                                            <div class="category-badges">
                                                <?php foreach ($fournisseur['categories'] as $categorie): ?>
                                                    <span class="badge <?php echo getBadgeColor($categorie); ?>">
                                                        <?php echo htmlspecialchars($categorie); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo !empty($fournisseur['email']) ? htmlspecialchars($fournisseur['email']) : '<span class="text-gray-400">-</span>'; ?>
                                    </td>
                                    <td><?php echo !empty($fournisseur['telephone']) ? htmlspecialchars($fournisseur['telephone']) : '<span class="text-gray-400">-</span>'; ?>
                                    </td>
                                    <td><?php echo !empty($fournisseur['adresse']) ? htmlspecialchars($fournisseur['adresse']) : '<span class="text-gray-400">-</span>'; ?>
                                    </td>
                                    <td><?php echo isset($fournisseur['delai_paiement']) ? htmlspecialchars($fournisseur['delai_paiement']) : '<span class="text-gray-400">-</span>'; ?></td>
                                    <td>
                                        <?php if (!empty($fournisseur['notes'])): ?>
                                            <div class="tooltip">
                                                <span class="material-icons text-gray-500">note</span>
                                                <span
                                                    class="tooltiptext"><?php echo htmlspecialchars($fournisseur['notes']); ?></span>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <button type="button" class="edit-supplier text-blue-500 hover:text-blue-700 mx-1"
                                            data-id="<?php echo $fournisseur['id']; ?>">
                                            <span class="material-icons">edit</span>
                                        </button>
                                        <button type="button" class="delete-supplier text-red-500 hover:text-red-700 mx-1"
                                            data-id="<?php echo $fournisseur['id']; ?>">
                                            <span class="material-icons">delete</span>
                                        </button>
                                        <a href="supplier_details.php?id=<?php echo $fournisseur['id']; ?>"
                                            class="text-green-500 hover:text-green-700 mx-1" title="Voir les détails">
                                            <span class="material-icons">visibility</span>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section Statistiques -->
            <div id="section-stats" class="bg-white shadow-sm rounded-lg p-6 mb-6 hidden">
                <h2 class="text-lg font-semibold mb-6">Statistiques des fournisseurs</h2>

                <!-- Carte récapitulative -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
                    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-blue-500">
                        <div class="flex items-center">
                            <div class="rounded-full bg-blue-100 p-3">
                                <span class="material-icons text-blue-500">business</span>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Total fournisseurs</h3>
                                <p class="text-2xl font-bold text-gray-900"><?php echo count($fournisseurs); ?></p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-green-500">
                        <div class="flex items-center">
                            <div class="rounded-full bg-green-100 p-3">
                                <span class="material-icons text-green-500">shopping_cart</span>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Commandes</h3>
                                <p class="text-2xl font-bold text-gray-900">
                                    <?php
                                    $totalCommandes = 0;
                                    foreach ($fournisseursStats as $stat) {
                                        $totalCommandes += $stat['nombre_commandes'];
                                    }
                                    echo $totalCommandes;
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-lg shadow-sm p-6 border-l-4 border-purple-500">
                        <div class="flex items-center">
                            <div class="rounded-full bg-purple-100 p-3">
                                <span class="material-icons text-purple-500">payments</span>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Montant total</h3>
                                <p class="text-2xl font-bold text-gray-900">
                                    <?php
                                    $montantTotal = 0;
                                    foreach ($fournisseursStats as $stat) {
                                        $montantTotal += $stat['montant_total'];
                                    }
                                    echo number_format($montantTotal, 0, ',', ' ') . ' FCFA';
                                    ?>
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tableau des statistiques -->
                <div class="overflow-x-auto">
                    <table id="stats-table" class="min-w-full">
                        <thead>
                            <tr>
                                <th>Fournisseur</th>
                                <th>Catégories</th>
                                <th>Nombre de commandes</th>
                                <th>Montant total</th>
                                <th>Prix moyen</th>
                                <th>Retours</th>
                                <th>Dernier achat</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($fournisseursStats as $stat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($stat['nom']); ?></td>
                                    <td>
                                        <?php if (!empty($stat['categories'])): ?>
                                            <div class="category-badges">
                                                <?php
                                                $categoriesArray = explode(', ', $stat['categories']);
                                                foreach ($categoriesArray as $categorie): ?>
                                                    <span class="badge <?php echo getBadgeColor($categorie); ?>">
                                                        <?php echo htmlspecialchars($categorie); ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?php echo $stat['nombre_commandes']; ?></td>
                                    <td class="text-right">
                                        <?php echo !empty($stat['montant_total']) ? number_format($stat['montant_total'], 0, ',', ' ') . ' FCFA' : '0 FCFA'; ?>
                                    </td>
                                    <td class="text-right">
                                        <?php echo !empty($stat['prix_moyen']) ? number_format($stat['prix_moyen'], 0, ',', ' ') . ' FCFA' : '0 FCFA'; ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($stat['nombre_retours'] > 0): ?>
                                            <span class="badge badge-pink"><?php echo $stat['nombre_retours']; ?></span>
                                        <?php else: ?>
                                            <span class="text-gray-400">0</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo !empty($stat['dernier_achat']) ? date('d/m/Y', strtotime($stat['dernier_achat'])) : '-'; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section Derniers achats -->
            <div id="section-orders" class="bg-white shadow-sm rounded-lg p-6 mb-6 hidden">
                <h2 class="text-lg font-semibold mb-6">Derniers achats effectués</h2>

                <div class="overflow-x-auto">
                    <table id="recent-orders-table" class="min-w-full recent-orders-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Fournisseur</th>
                                <th>Projet</th>
                                <th>Quantité</th>
                                <th>Prix unitaire</th>
                                <th>Total</th>
                                <th>Date</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dernierAchats as $achat): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($achat['designation']); ?></td>
                                    <td><?php echo htmlspecialchars($achat['fournisseur']); ?></td>
                                    <td>
                                        <?php if (!empty($achat['code_projet']) && !empty($achat['nom_client'])): ?>
                                            <span
                                                class="font-medium"><?php echo htmlspecialchars($achat['code_projet']); ?></span>
                                            <span
                                                class="text-xs text-gray-500"><?php echo htmlspecialchars($achat['nom_client']); ?></span>
                                        <?php else: ?>
                                            <span class="text-gray-400">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $achat['quantity'] . ' ' . $achat['unit']; ?></td>
                                    <td class="text-right">
                                        <?php echo number_format($achat['prix_unitaire'], 0, ',', ' ') . ' FCFA'; ?>
                                    </td>
                                    <td class="text-right">
                                        <?php echo number_format($achat['quantity'] * $achat['prix_unitaire'], 0, ',', ' ') . ' FCFA'; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y', strtotime($achat['date_achat'])); ?></td>
                                    <td>
                                        <?php
                                        switch ($achat['status']) {
                                            case 'commandé':
                                                echo '<span class="badge badge-blue">Commandé</span>';
                                                break;
                                            case 'reçu':
                                                echo '<span class="badge badge-green">Reçu</span>';
                                                break;
                                            default:
                                                echo '<span class="badge badge-orange">En attente</span>';
                                        }
                                        ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (empty($dernierAchats)): ?>
                                <tr>
                                    <td colspan="8" class="text-center py-4 text-gray-500">Aucun achat récent trouvé</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Section Crédit fournisseur -->
            <div id="section-credit" class="hidden">
                <!-- Cartes de statistiques récapitulatives -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <!-- Total fournisseurs crédit -->
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6 border-l-4 border-blue-500 hover-lift">
                        <div class="flex items-center">
                            <div class="rounded-full bg-blue-100 p-3 mr-4">
                                <span class="material-icons text-blue-600 text-xl">credit_score</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-600 mb-1">Fournisseurs à crédit</h3>
                                <p class="text-2xl font-bold text-gray-900"><?php echo count($creditSuppliers); ?></p>
                                <p class="text-xs text-gray-500">Total actifs</p>
                            </div>
                        </div>
                    </div>

                    <!-- Total bons de commande -->
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6 border-l-4 border-green-500 hover-lift">
                        <div class="flex items-center">
                            <div class="rounded-full bg-green-100 p-3 mr-4">
                                <span class="material-icons text-green-600 text-xl">receipt_long</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-600 mb-1">Total des bons</h3>
                                <p class="text-2xl font-bold text-gray-900">
                                    <?php
                                    $totalBons = 0;
                                    foreach ($creditSuppliers as $cs) {
                                        $totalBons += $cs['nombre_bons'];
                                    }
                                    echo $totalBons;
                                    ?>
                                </p>
                                <p class="text-xs text-gray-500">Tous statuts</p>
                            </div>
                        </div>
                    </div>

                    <!-- Montant total engagé -->
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6 border-l-4 border-purple-500 hover-lift">
                        <div class="flex items-center">
                            <div class="rounded-full bg-purple-100 p-3 mr-4">
                                <span class="material-icons text-purple-600 text-xl">account_balance</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-600 mb-1">Montant engagé</h3>
                                <p class="text-xl font-bold text-gray-900">
                                    <?php
                                    $montantTotal = 0;
                                    foreach ($creditSuppliers as $cs) {
                                        $montantTotal += $cs['montant_total'];
                                    }
                                    echo number_format($montantTotal, 0, ',', ' ');
                                    ?> FCFA
                                </p>
                                <p class="text-xs text-gray-500">Crédit total</p>
                            </div>
                        </div>
                    </div>

                    <!-- Taux de règlement -->
                    <div class="stat-card bg-white rounded-xl shadow-sm p-6 border-l-4 border-orange-500 hover-lift">
                        <div class="flex items-center">
                            <div class="rounded-full bg-orange-100 p-3 mr-4">
                                <span class="material-icons text-orange-600 text-xl">trending_up</span>
                            </div>
                            <div>
                                <h3 class="text-sm font-medium text-gray-600 mb-1">Taux de règlement</h3>
                                <p class="text-2xl font-bold text-gray-900">
                                    <?php
                                    $totalPaids = 0;
                                    foreach ($creditSuppliers as $cs) {
                                        $totalPaids += $cs['bons_payes'];
                                    }
                                    $tauxReglement = $totalBons > 0 ? round(($totalPaids / $totalBons) * 100, 1) : 0;
                                    echo $tauxReglement;
                                    ?>%
                                </p>
                                <p class="text-xs text-gray-500">Bons réglés</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Titre et actions de la section principale -->
                <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
                    <div class="flex flex-wrap justify-between items-center mb-6">
                        <div class="flex items-center">
                            <div class="bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg p-2 mr-3">
                                <span class="material-icons text-white">business_center</span>
                            </div>
                            <div>
                                <h2 class="text-xl font-bold text-gray-900">Gestion du Crédit Fournisseur</h2>
                                <p class="text-sm text-gray-600">Suivi des bons de commande à crédit et des paiements</p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-3">
                            <button class="flex items-center bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg transition-all duration-300 shadow-sm">
                                <span class="material-icons mr-2 text-sm">file_download</span>
                                Excel
                            </button>
                            <button class="flex items-center bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded-lg transition-all duration-300 shadow-sm">
                                <span class="material-icons mr-2 text-sm">picture_as_pdf</span>
                                PDF
                            </button>
                            <button class="flex items-center bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg transition-all duration-300 shadow-sm">
                                <span class="material-icons mr-2 text-sm">assessment</span>
                                Rapport détaillé
                            </button>
                        </div>
                    </div>

                    <!-- Tableau amélioré -->
                    <?php if (empty($creditSuppliers)): ?>
                        <div class="text-center py-12">
                            <div class="mx-auto h-24 w-24 text-gray-300 mb-4 flex items-center justify-center">
                                <span class="material-icons" style="font-size: 96px;">credit_card_off</span>
                            </div>
                            <h3 class="text-lg font-medium text-gray-900 mb-2">Aucun crédit fournisseur</h3>
                            <p class="text-gray-500 mb-4">Aucun bon de commande à crédit n'a été trouvé.</p>
                            <button class="inline-flex items-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                                <span class="material-icons mr-2">add</span>
                                Créer un bon de commande
                            </button>
                        </div>
                    <?php else: ?>
                        <div class="overflow-x-auto">
                            <table id="credit-suppliers-table" class="min-w-full">
                                <thead>
                                    <tr class="bg-gradient-to-r from-gray-50 to-gray-100">
                                        <th class="px-6 py-4 text-left text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            <div class="flex items-center">
                                                <span class="material-icons mr-2 text-sm">business</span>
                                                Fournisseur
                                            </div>
                                        </th>
                                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            <div class="flex items-center justify-center">
                                                <span class="material-icons mr-2 text-sm">receipt</span>
                                                Bons totaux
                                            </div>
                                        </th>
                                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            <div class="flex items-center justify-center">
                                                <span class="material-icons mr-2 text-sm">check_circle</span>
                                                Payés
                                            </div>
                                        </th>
                                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            <div class="flex items-center justify-center">
                                                <span class="material-icons mr-2 text-sm">schedule</span>
                                                Partiels
                                            </div>
                                        </th>
                                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            <div class="flex items-center justify-center">
                                                <span class="material-icons mr-2 text-sm">error</span>
                                                Impayés
                                            </div>
                                        </th>
                                        <th class="px-6 py-4 text-right text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            <div class="flex items-center justify-end">
                                                <span class="material-icons mr-2 text-sm">payments</span>
                                                Montant total
                                            </div>
                                        </th>
                                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            Taux règlement
                                        </th>
                                        <th class="px-6 py-4 text-center text-xs font-semibold text-gray-600 uppercase tracking-wider">
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="bg-white divide-y divide-gray-200">
                                    <?php foreach ($creditSuppliers as $cs): ?>
                                        <tr class="hover:bg-gray-50 transition-colors duration-200">
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <div class="flex items-center">
                                                    <div class="flex-shrink-0 h-10 w-10">
                                                        <div class="h-10 w-10 rounded-full bg-gradient-to-br from-blue-400 to-blue-600 flex items-center justify-center">
                                                            <span class="text-white font-semibold text-sm">
                                                                <?php echo strtoupper(substr($cs['fournisseur'], 0, 2)); ?>
                                                            </span>
                                                        </div>
                                                    </div>
                                                    <div class="ml-4">
                                                        <div class="text-sm font-medium text-gray-900">
                                                            <?php echo htmlspecialchars($cs['fournisseur']); ?>
                                                        </div>
                                                        <div class="text-sm text-gray-500">
                                                            Crédit actif
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex flex-col items-center">
                                                    <span class="text-2xl font-bold text-gray-900"><?php echo $cs['nombre_bons']; ?></span>
                                                    <span class="text-xs text-gray-500">bons</span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex flex-col items-center">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-green-100 text-green-800">
                                                        <span class="material-icons mr-1 text-xs">check_circle</span>
                                                        <?php echo $cs['bons_payes']; ?>
                                                    </span>
                                                    <?php if ($cs['nombre_bons'] > 0): ?>
                                                        <span class="text-xs text-gray-500 mt-1">
                                                            <?php echo round(($cs['bons_payes'] / $cs['nombre_bons']) * 100, 1); ?>%
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex flex-col items-center">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-yellow-100 text-yellow-800">
                                                        <span class="material-icons mr-1 text-xs">schedule</span>
                                                        <?php echo $cs['bons_partiels']; ?>
                                                    </span>
                                                    <?php if ($cs['nombre_bons'] > 0): ?>
                                                        <span class="text-xs text-gray-500 mt-1">
                                                            <?php echo round(($cs['bons_partiels'] / $cs['nombre_bons']) * 100, 1); ?>%
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex flex-col items-center">
                                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 text-red-800">
                                                        <span class="material-icons mr-1 text-xs">error</span>
                                                        <?php echo $cs['bons_impayes']; ?>
                                                    </span>
                                                    <?php if ($cs['nombre_bons'] > 0): ?>
                                                        <span class="text-xs text-gray-500 mt-1">
                                                            <?php echo round(($cs['bons_impayes'] / $cs['nombre_bons']) * 100, 1); ?>%
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-right">
                                                <div class="text-lg font-bold text-gray-900">
                                                    <?php echo number_format($cs['montant_total'], 0, ',', ' '); ?>
                                                </div>
                                                <div class="text-sm text-gray-500">FCFA</div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <?php
                                                $tauxFournisseur = $cs['nombre_bons'] > 0 ? ($cs['bons_payes'] / $cs['nombre_bons']) * 100 : 0;
                                                $colorClass = $tauxFournisseur >= 80 ? 'text-green-600' : ($tauxFournisseur >= 50 ? 'text-yellow-600' : 'text-red-600');
                                                ?>
                                                <div class="flex flex-col items-center">
                                                    <div class="text-lg font-bold <?php echo $colorClass; ?>">
                                                        <?php echo round($tauxFournisseur, 1); ?>%
                                                    </div>
                                                    <div class="w-16 bg-gray-200 rounded-full h-2 mt-1">
                                                        <div class="<?php echo $tauxFournisseur >= 80 ? 'bg-green-500' : ($tauxFournisseur >= 50 ? 'bg-yellow-500' : 'bg-red-500'); ?> h-2 rounded-full transition-all duration-300"
                                                            style="width: <?php echo $tauxFournisseur; ?>%"></div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 whitespace-nowrap text-center">
                                                <div class="flex items-center justify-center space-x-2">
                                                    <a href="credit_supplier_orders.php?supplier=<?php echo urlencode($cs['fournisseur']); ?>"
                                                        class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200">
                                                        <span class="material-icons mr-1 text-sm">visibility</span>
                                                        Détails
                                                    </a>
                                                    <button class="inline-flex items-center px-3 py-2 border border-gray-300 text-sm leading-4 font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors duration-200"
                                                        title="Rapport fournisseur">
                                                        <span class="material-icons text-sm">assessment</span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Résumé en bas de tableau -->
                        <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="bg-gradient-to-r from-green-50 to-green-100 rounded-lg p-4 border border-green-200">
                                <div class="flex items-center">
                                    <span class="material-icons text-green-600 mr-2">trending_up</span>
                                    <div>
                                        <div class="text-sm text-green-600 font-medium">Meilleur taux de règlement</div>
                                        <div class="text-lg font-bold text-green-800">
                                            <?php
                                            $meilleurTaux = 0;
                                            $meilleurFournisseur = '';
                                            foreach ($creditSuppliers as $cs) {
                                                $taux = $cs['nombre_bons'] > 0 ? ($cs['bons_payes'] / $cs['nombre_bons']) * 100 : 0;
                                                if ($taux > $meilleurTaux) {
                                                    $meilleurTaux = $taux;
                                                    $meilleurFournisseur = $cs['fournisseur'];
                                                }
                                            }
                                            echo round($meilleurTaux, 1) . '% - ' . htmlspecialchars($meilleurFournisseur);
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gradient-to-r from-blue-50 to-blue-100 rounded-lg p-4 border border-blue-200">
                                <div class="flex items-center">
                                    <span class="material-icons text-blue-600 mr-2">account_balance_wallet</span>
                                    <div>
                                        <div class="text-sm text-blue-600 font-medium">Plus gros engagement</div>
                                        <div class="text-lg font-bold text-blue-800">
                                            <?php
                                            $plusGrosMontant = 0;
                                            $plusGrosFournisseur = '';
                                            foreach ($creditSuppliers as $cs) {
                                                if ($cs['montant_total'] > $plusGrosMontant) {
                                                    $plusGrosMontant = $cs['montant_total'];
                                                    $plusGrosFournisseur = $cs['fournisseur'];
                                                }
                                            }
                                            echo number_format($plusGrosMontant, 0, ',', ' ') . ' FCFA';
                                            ?>
                                        </div>
                                        <div class="text-xs text-blue-600"><?php echo htmlspecialchars($plusGrosFournisseur); ?></div>
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gradient-to-r from-orange-50 to-orange-100 rounded-lg p-4 border border-orange-200">
                                <div class="flex items-center">
                                    <span class="material-icons text-orange-600 mr-2">warning</span>
                                    <div>
                                        <div class="text-sm text-orange-600 font-medium">Bons en attente</div>
                                        <div class="text-lg font-bold text-orange-800">
                                            <?php echo $totalImpayes + $totalPartiels; ?> bons
                                        </div>
                                        <div class="text-xs text-orange-600">Nécessitent un suivi</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>

        <?php include_once '../components/footer.html'; ?>
    </div>

    <!-- Modal pour ajouter un fournisseur -->
    <div id="add-supplier-modal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 class="text-xl font-semibold mb-4">Ajouter un nouveau fournisseur</h2>
            <form id="add-supplier-form" method="POST" action="">
                <input type="hidden" name="action" value="add">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="nom" class="block text-sm font-medium text-gray-700 mb-1">Nom du fournisseur
                            *</label>
                        <input type="text" id="nom" name="nom"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                            required>
                    </div>
                    <div>
                        <label for="categories" class="block text-sm font-medium text-gray-700 mb-1">Catégories</label>
                        <select id="categories" name="categories[]"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                            multiple>
                            <?php foreach ($categoriesForSelect as $cat): ?>
                                <?php if ($cat['active'] == 1): ?>
                                    <option value="<?php echo htmlspecialchars($cat['nom']); ?>"
                                        class="<?php echo htmlspecialchars($cat['couleur']); ?>">
                                        <?php echo htmlspecialchars($cat['nom']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Maintenez la touche Ctrl (ou Cmd sur Mac) pour
                            sélectionner plusieurs catégories</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" id="email" name="email"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="telephone" class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                        <input type="tel" id="telephone" name="telephone"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="delai_paiement" class="block text-sm font-medium text-gray-700 mb-1">Délai paiement (jours)</label>
                        <input type="number" id="delai_paiement" name="delai_paiement" min="0"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                <div class="mb-4">
                    <label for="adresse" class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                    <input type="text" id="adresse" name="adresse"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label for="notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea id="notes" name="notes" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="button"
                        class="cancel-modal bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md mr-2">Annuler</button>
                    <button type="submit"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">Ajouter</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour modifier un fournisseur -->
    <div id="edit-supplier-modal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 class="text-xl font-semibold mb-4">Modifier le fournisseur</h2>
            <form id="edit-supplier-form" method="POST" action="">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" id="edit-id" name="id" value="">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label for="edit-nom" class="block text-sm font-medium text-gray-700 mb-1">Nom du fournisseur
                            *</label>
                        <input type="text" id="edit-nom" name="nom"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                            required>
                    </div>
                    <div>
                        <label for="edit-categories"
                            class="block text-sm font-medium text-gray-700 mb-1">Catégories</label>
                        <select id="edit-categories" name="categories[]"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"
                            multiple>
                            <?php foreach ($categoriesForSelect as $cat): ?>
                                <?php if ($cat['active'] == 1): ?>
                                    <option value="<?php echo htmlspecialchars($cat['nom']); ?>"
                                        class="<?php echo htmlspecialchars($cat['couleur']); ?>">
                                        <?php echo htmlspecialchars($cat['nom']); ?>
                                    </option>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-xs text-gray-500 mt-1">Maintenez la touche Ctrl (ou Cmd sur Mac) pour
                            sélectionner plusieurs catégories</p>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                    <div>
                        <label for="edit-email" class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                        <input type="email" id="edit-email" name="email"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="edit-telephone"
                            class="block text-sm font-medium text-gray-700 mb-1">Téléphone</label>
                        <input type="tel" id="edit-telephone" name="telephone"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                    <div>
                        <label for="edit-delai_paiement" class="block text-sm font-medium text-gray-700 mb-1">Délai paiement (jours)</label>
                        <input type="number" id="edit-delai_paiement" name="delai_paiement" min="0"
                            class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                    </div>
                </div>
                <div class="mb-4">
                    <label for="edit-adresse" class="block text-sm font-medium text-gray-700 mb-1">Adresse</label>
                    <input type="text" id="edit-adresse" name="adresse"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500">
                </div>
                <div class="mb-4">
                    <label for="edit-notes" class="block text-sm font-medium text-gray-700 mb-1">Notes</label>
                    <textarea id="edit-notes" name="notes" rows="3"
                        class="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-blue-500 focus:border-blue-500"></textarea>
                </div>
                <div class="flex justify-end">
                    <button type="button"
                        class="cancel-modal bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md mr-2">Annuler</button>
                    <button type="submit"
                        class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal pour supprimer un fournisseur -->
    <div id="delete-supplier-modal" class="modal">
        <div class="modal-content">
            <span class="close">&times;</span>
            <h2 class="text-xl font-semibold mb-4">Confirmer la suppression</h2>
            <p class="mb-4">Êtes-vous sûr de vouloir supprimer ce fournisseur? Cette action est irréversible.</p>
            <form id="delete-supplier-form" method="POST" action="">
                <input type="hidden" name="action" value="delete">
                <input type="hidden" id="delete-id" name="id" value="">
                <div class="flex justify-end">
                    <button type="button"
                        class="cancel-modal bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md mr-2">Annuler</button>
                    <button type="submit"
                        class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-md">Supprimer</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Scripts jQuery et DataTables -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
    <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/responsive/2.2.9/js/dataTables.responsive.min.js"></script>

    <script>
        const totalSuppliers = <?php echo count($fournisseurs); ?>;
        const payedCount = <?php echo $totalPaids ?? 0; ?>;
        const partialCount = <?php echo $totalPartiels ?? 0; ?>;
        const unpaidCount = <?php echo $totalImpayes ?? 0; ?>;
        window.totalSuppliers = totalSuppliers;
        window.payedCount = payedCount;
        window.partialCount = partialCount;
        window.unpaidCount = unpaidCount;
    </script>

    <script src="../assets/js/fournisseurs/app.js"></script>

    <?php

    // Fonction pour déterminer la couleur du badge en fonction de la catégorie
    function getBadgeColor($category)
    {
        global $pdo;

        // Utiliser le ColorManager pour une gestion centralisée
        return ColorManager::getCategoryColor($category, $pdo);
    }
    ?>
</body>

</html>