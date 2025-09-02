-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Hôte : 127.0.0.1
-- Généré le : sam. 26 juil. 2025 à 16:50
-- Version du serveur : 10.4.32-MariaDB
-- Version de PHP : 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : ``
--

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `achats_materiaux`
--

CREATE TABLE `achats_materiaux` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `expression_id` varchar(255) NOT NULL,
  `designation` varchar(255) NOT NULL,
  `quantity` float NOT NULL,
  `original_quantity` float DEFAULT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `prix_unitaire` decimal(10,2) DEFAULT NULL,
  `fournisseur` varchar(255) DEFAULT NULL,
  `fournisseur_id` int(11) DEFAULT NULL COMMENT 'ID du fournisseur (référence à fournisseurs.id)',
  `date_achat` timestamp NULL DEFAULT current_timestamp(),
  `status` varchar(50) DEFAULT 'en_attente',
  `is_partial` tinyint(1) DEFAULT 0,
  `mode_paiement_id` int(11) NOT NULL COMMENT 'ID du mode de paiement utilisé (référence payment_methods.id)	',
  `bon_commande_id` int(11) NOT NULL COMMENT 'ID du bon de commande',
  `proforma_id` int(11) NOT NULL COMMENT 'ID du pro-forma associé',
  `user_achat` int(11) NOT NULL,
  `date_reception` timestamp NULL DEFAULT NULL,
  `canceled_at` timestamp NULL DEFAULT NULL COMMENT 'Date d''annulation',
  `canceled_by` int(11) DEFAULT NULL COMMENT 'ID utilisateur ayant annulé',
  `cancel_reason` varchar(255) DEFAULT NULL COMMENT 'Raison de l''annulation',
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `achats_materiaux`
--

INSERT INTO `achats_materiaux` (`id`, `parent_id`, `expression_id`, `designation`, `quantity`, `original_quantity`, `unit`, `prix_unitaire`, `fournisseur`, `fournisseur_id`, `date_achat`, `status`, `is_partial`, `mode_paiement_id`, `bon_commande_id`, `proforma_id`, `user_achat`, `date_reception`, `canceled_at`, `canceled_by`, `cancel_reason`, `notes`, `created_at`, `updated_at`) VALUES
(420, NULL, '00255-1750950537692', 'Colle tangit', 1, 1, 'Pièce', 7500.00, 'CHEZ BEN', NULL, '2025-07-14 10:05:18', 'commandé', 0, 1, 255, 0, 77, NULL, NULL, NULL, NULL, NULL, '2025-07-14 10:05:18', '2025-07-14 10:05:18'),
(421, NULL, '00236-1750342471357', 'Diluant Special 7', 90, 1, 'litre ', 2065.00, 'DROCOLOR', NULL, '2025-07-14 11:04:17', 'commandé', 0, 3, 256, 0, 31, NULL, NULL, NULL, NULL, NULL, '2025-07-14 11:04:17', '2025-07-14 11:04:18'),
(422, NULL, '00279-1752490177177', 'Peinture Mat Gris Ral 7032', 100, 100, 'Kg ', 2500.00, 'DROCOLOR', NULL, '2025-07-14 11:05:23', 'commandé', 0, 3, 257, 0, 31, NULL, NULL, NULL, NULL, NULL, '2025-07-14 11:05:23', '2025-07-14 11:05:23'),
(423, NULL, '00254-1750875519278', 'Diluant Special 7', 20, 20, 'litre ', 2055.00, 'ARAGA MOUSSA', NULL, '2025-07-14 11:07:30', 'commandé', 0, 1, 258, 0, 31, NULL, NULL, NULL, NULL, NULL, '2025-07-14 11:07:30', '2025-07-14 11:07:30'),
(424, NULL, '00142-EXP_B-20250715', 'Autolac Marron Mat', 2, 4, 'Pièce', 9000.00, 'EL BETHEL GROUP', NULL, '2025-07-15 09:23:53', 'commandé', 1, 1, 259, 0, 77, NULL, NULL, NULL, NULL, NULL, '2025-07-15 09:23:53', '2025-07-15 09:23:53'),
(425, NULL, '00142-EXP_B-20250715', 'Autolac Marron Mat', 2, 2, 'Pièce', 9000.00, 'EL BETHEL GROUP', NULL, '2025-07-15 09:24:41', 'en_attente', 1, 1, 260, 0, 0, NULL, NULL, NULL, NULL, NULL, '2025-07-15 09:24:41', '2025-07-15 09:24:42'),
(426, NULL, '00141-EXP_B-20250711', 'Scotch a papier', 2, 20, 'Rouleau', 1000.00, 'DMD', NULL, '2025-07-15 09:53:00', 'commandé', 1, 1, 261, 0, 77, NULL, NULL, NULL, NULL, NULL, '2025-07-15 09:53:00', '2025-07-15 09:53:00'),
(427, NULL, '00144-EXP_B-20250715', 'Boîte Pharmacie Dym Angré', 2.4, 10, 'ex', 3000.00, 'ALADJI OUSSENI', 33, '2025-07-15 16:42:48', 'commandé', 1, 7, 262, 69, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-15 16:42:48', '2025-07-15 16:42:54'),
(428, NULL, '00280-1752507024094', 'Peinture Marron Utralac- E25-32', 2, 2, 'Kg', 9000.00, 'ARENA MACHINE DE SABLEUSE', 62, '2025-07-15 21:51:55', 'commandé', 0, 7, 263, 70, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-15 21:51:55', '2025-07-15 21:52:04'),
(429, NULL, '00144-EXP_B-20250715', 'Boîte Pharmacie Dym Bingerville', 10, 10, 'ex', 3000.00, 'ARENA MACHINE DE SABLEUSE', 62, '2025-07-15 21:51:55', 'commandé', 0, 7, 263, 71, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-15 21:51:55', '2025-07-15 21:52:04'),
(430, NULL, '00144-EXP_B-20250715', 'Disque à Tronçonneuse 355x2.8X25.4mm', 7.75, 180, 'unité', 2625.00, 'ALADJI OUSSENI', 33, '2025-07-26 14:31:47', 'commandé', 1, 7, 264, 72, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-26 14:31:47', '2025-07-26 14:31:56'),
(431, NULL, '00143-EXP_B-20250715', 'Buse plasma une couche 2.0 mm', 3, 10, '', 1500.00, 'ALADJI OUSSENI', 33, '2025-07-26 14:31:48', 'commandé', 1, 7, 264, 73, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-26 14:31:48', '2025-07-26 14:31:56'),
(432, NULL, '00276-1752146293135', 'Disque à Poncer ø100x16', 1.5, 5, 'Pièce', 850.00, 'ALADJI OUSSENI', 33, '2025-07-26 14:31:48', 'commandé', 1, 7, 264, 74, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-26 14:31:48', '2025-07-26 14:31:56'),
(433, NULL, '00273-1751974567406', 'Connecteur de Mandrin Conique B16', 2, 2, 'Pièce', 3000.00, 'ALADJI OUSSENI', 33, '2025-07-26 14:31:48', 'commandé', 0, 7, 264, 75, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-26 14:31:48', '2025-07-26 14:31:56'),
(434, NULL, '00276-1752146293135', 'Disque à Poncer ø100x16', 0.5, 5, 'Pièce', 700.00, 'ARENA MACHINE DE SABLEUSE', NULL, '2025-07-26 14:38:48', 'commandé', 1, 7, 265, 76, 74, NULL, NULL, NULL, NULL, NULL, '2025-07-26 14:38:48', '2025-07-26 14:38:59');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `besoins`
--

CREATE TABLE `besoins` (
  `id` int(11) NOT NULL,
  `idBesoin` varchar(50) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `user_emet` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `user_stock` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `user_achat` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `designation_article` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `caracteristique` text CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `fournisseur` varchar(255) DEFAULT NULL,
  `qt_demande` float NOT NULL,
  `qt_stock` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `quantity_dispatch_stock` float DEFAULT NULL,
  `qt_acheter` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `initial_qt_acheter` float DEFAULT NULL,
  `qt_restante` float DEFAULT NULL,
  `quantity_reserved` float DEFAULT 0,
  `stock_status` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `achat_status` varchar(225) CHARACTER SET utf8 COLLATE utf8_general_ci DEFAULT NULL,
  `valide_finance` enum('pas validé','validé') DEFAULT 'pas validé',
  `product_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `besoins`
--

INSERT INTO `besoins` (`id`, `idBesoin`, `user_emet`, `user_stock`, `user_achat`, `designation_article`, `caracteristique`, `type`, `fournisseur`, `qt_demande`, `qt_stock`, `quantity_dispatch_stock`, `qt_acheter`, `initial_qt_acheter`, `qt_restante`, `quantity_reserved`, `stock_status`, `achat_status`, `valide_finance`, `product_id`, `created_at`, `updated_at`) VALUES
(410, '00141-EXP_B-20250711', '56', NULL, '77', 'Scotch a papier', 'Rouleau', 'ACCESSOIRE', NULL, 20, '0', NULL, '2', 20, 18, 20, 'pas validé', 'en_cours', 'pas validé', 837, '2025-07-11 16:17:46', '2025-07-15 09:53:00'),
(411, '00141-EXP_B-20250711', '56', NULL, NULL, 'Peladol Extra', 'kg', 'ACCESSOIRE', NULL, 20, '0', NULL, '20', NULL, NULL, 20, 'pas validé', 'pas validé', 'pas validé', 2553, '2025-07-11 16:17:46', '2025-07-11 16:17:46'),
(412, '00141-EXP_B-20250711', '56', NULL, NULL, 'Dacryoserum solution pour lavage ophtalmique 20 unidoses', 'G', 'DIVERS', NULL, 5, '2', NULL, '3', NULL, NULL, 5, NULL, 'pas validé', 'pas validé', 2610, '2025-07-11 16:17:46', '2025-07-11 16:17:46'),
(413, '00141-EXP_B-20250711', '56', NULL, NULL, 'Savon Liquide Super Clean L', 'unité', 'DIVERS', NULL, 10, '0', NULL, '10', NULL, NULL, 10, 'pas validé', 'pas validé', 'pas validé', 1802, '2025-07-11 16:17:46', '2025-07-11 16:17:46'),
(414, '00141-EXP_B-20250711', '56', NULL, NULL, 'Barret de Domino 3,5', 'mm', 'ELECTRICITE', NULL, 10, '0', NULL, '10', NULL, NULL, 10, 'pas validé', 'pas validé', 'pas validé', 1944, '2025-07-11 16:17:46', '2025-07-11 16:17:46'),
(415, '00141-EXP_B-20250711', '56', NULL, NULL, 'Bouchon D\'oreille', 'unité', 'ACCESSOIRE', NULL, 40, '0', NULL, '40', NULL, NULL, 40, 'pas validé', 'pas validé', 'pas validé', 1912, '2025-07-11 16:17:46', '2025-07-11 16:17:46'),
(416, '00142-EXP_B-20250715', '77', NULL, '77', 'Autolac Marron Mat', 'Pièce', 'REVETEMENT DE PEINTURE ET DE PROTECTION', NULL, 4, '0', NULL, '4', 4, 0, 4, 'pas validé', 'valide_en_cours', 'pas validé', 1593, '2025-07-15 09:23:09', '2025-07-15 09:24:41'),
(417, '00143-EXP_B-20250715', '56', NULL, '74', 'Buse plasma une couche 2.0 mm', '', '', NULL, 10, '0', NULL, '3', 10, 7, 10, 'pas validé', 'en_cours', 'pas validé', 1238, '2025-07-15 09:51:12', '2025-07-26 14:31:48'),
(418, '00144-EXP_B-20250715', '56', NULL, '74', 'Boîte Pharmacie Dym Angré', 'ex', 'ACCESSOIRE', NULL, 10, '0', NULL, '2.4', 10, 7.6, 10, 'pas validé', 'en_cours', 'pas validé', 2675, '2025-07-15 10:15:28', '2025-07-15 16:42:48'),
(419, '00144-EXP_B-20250715', '56', NULL, '74', 'Boîte Pharmacie Dym Bingerville', 'ex', 'ACCESSOIRE', NULL, 10, '0', NULL, '10', 10, 0, 10, 'pas validé', 'validé', 'pas validé', 2674, '2025-07-15 10:15:28', '2025-07-15 21:54:13'),
(420, '00144-EXP_B-20250715', '56', NULL, '74', 'Disque à Tronçonneuse 355x2.8X25.4mm', 'unité', 'OUTILS ET ACCESSOIRES DE SOUDURE', NULL, 180, '0', NULL, '7.75', 180, 172.25, 180, 'pas validé', 'en_cours', 'pas validé', 1818, '2025-07-15 10:15:28', '2025-07-26 14:31:48');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `canceled_orders_log`
--

CREATE TABLE `canceled_orders_log` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL DEFAULT 0 COMMENT 'ID de la commande annulée (0 si pas de commande)',
  `project_id` varchar(255) NOT NULL COMMENT 'ID du projet associé',
  `designation` varchar(255) NOT NULL COMMENT 'Nom du produit commandé',
  `canceled_by` int(11) NOT NULL COMMENT 'ID utilisateur ayant annulé la commande',
  `cancel_reason` varchar(255) NOT NULL COMMENT 'Raison de l''annulation',
  `original_status` varchar(50) NOT NULL COMMENT 'Statut de la commande avant annulation',
  `is_partial` tinyint(1) DEFAULT 0 COMMENT 'Indique si c''était une commande partielle',
  `canceled_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Date d''annulation'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `canceled_orders_log`
--

INSERT INTO `canceled_orders_log` (`id`, `order_id`, `project_id`, `designation`, `canceled_by`, `cancel_reason`, `original_status`, `is_partial`, `canceled_at`) VALUES
(285, 0, '00274-1751999078220', 'Peinture Mat Gris Ral 7032', 30, 'le RAL n\' est pas correct, le bon ral est le 7004', 'pas validé', 0, '2025-07-09 09:45:05'),
(286, 0, '00255-1750950537692', 'Electrode  Ordinaire 2,5 x 300 mm', 77, 'Disponible en stock', 'pas validé', 0, '2025-07-10 11:31:53'),
(287, 0, '00246-1750849932182', 'Electrode  Ordinaire 2,5 x 300 mm', 77, 'Disponible en stock', 'pas validé', 0, '2025-07-10 11:31:53'),
(288, 390, '00136-EXP_B-20250710', 'Serrure encastre simple', 77, 'DOUBLON', 'valide_en_cours', 0, '2025-07-10 12:13:25'),
(289, 0, '00263-1751552251313', 'Peinture Noire', 77, 'DOUBLON', 'pas validé', 0, '2025-07-10 16:11:22'),
(290, 0, '00140-EXP_B-20250711', 'Polyane', 77, 'DOUBLON', 'pas validé', 0, '2025-07-11 14:33:00');

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `libelle` varchar(255) NOT NULL,
  `code` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `libelle`, `code`, `created_at`, `updated_at`) VALUES
(15, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'REPP', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(16, 'ELECTRICITE', 'ELEC', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(17, 'REVETEMENT DE PROTECTION DE SOL', 'REPS', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(18, 'ACCESSOIRE', 'ACC', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(19, 'MATERIELS FERREUX', 'MAFE', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(20, 'DIVERS', 'DIV', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(21, 'EQUIPEMENT DE PROTECTION INDIVIDUEL', 'EDPI', '2024-10-22 11:25:52', '2025-04-01 16:38:07'),
(22, 'OUTILS ET ACCESSOIRES DE SOUDURE', 'OACS', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(23, 'MATERIELS DE PLOMBERIE', 'PLOM', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(24, 'BOULONS, VIS ET ECROUS', 'BOVE', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(25, 'OUTILS DE MEULAGE, DE DECOUPE ET PRAISSAGE', 'OMDP', '2024-11-21 12:32:03', '2025-04-01 16:38:07'),
(26, 'OUTILLAGES ET OUTILS MECANIQUE', 'MATO', '2024-11-21 12:32:03', '2025-05-02 09:11:18');

-- --------------------------------------------------------

--
-- Structure de la table `categories_fournisseurs`
--

CREATE TABLE `categories_fournisseurs` (
  `id` int(11) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `couleur` varchar(50) DEFAULT 'badge-blue',
  `icon_path` varchar(255) DEFAULT NULL COMMENT 'Chemin vers le fichier icône uploadé',
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `categories_fournisseurs`
--

INSERT INTO `categories_fournisseurs` (`id`, `nom`, `description`, `couleur`, `icon_path`, `active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'Matériaux ferreux', '', 'badge-blue', 'uploads/icons/icon_Mat__riaux_ferreux_1753196231.png', 1, NULL, '2025-04-01 16:09:44', '2025-07-22 14:57:11'),
(2, 'Matériaux non ferreux', NULL, 'badge-green', NULL, 1, NULL, '2025-04-01 16:09:44', '2025-04-01 16:09:44'),
(3, 'Électrique', NULL, 'badge-purple', NULL, 1, NULL, '2025-04-01 16:09:44', '2025-04-01 16:09:44'),
(5, 'Outillage', '', 'badge-red', 'build', 1, NULL, '2025-04-01 16:09:44', '2025-04-08 11:46:21'),
(6, 'Quincaillerie', NULL, 'badge-blue', NULL, 1, NULL, '2025-04-01 16:09:44', '2025-04-01 16:09:44'),
(7, 'Peinture', '', 'badge-purple', 'brush', 1, NULL, '2025-04-01 16:09:44', '2025-04-08 11:47:25'),
(8, 'Divers', 'lroem', 'badge-orange', 'uploads/icons/icon_Divers_1753195851.png', 1, NULL, '2025-04-01 16:09:44', '2025-07-22 14:50:51'),
(10, 'Pombérie', '', 'badge-orange', 'plumbing', 1, 75, '2025-04-08 11:57:38', '2025-04-08 11:57:38'),
(11, 'Hebergeur', '', 'badge-cyan', 'uploads/icons/icon_Hebergeur_1753195933.svg', 1, 39, '2025-05-30 15:55:43', '2025-07-22 14:52:13');

-- --------------------------------------------------------

--
-- Structure de la table `demandeur`
--

CREATE TABLE `demandeur` (
  `id` int(11) NOT NULL,
  `idBesoin` varchar(225) NOT NULL,
  `service_demandeur` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL,
  `nom_prenoms` varchar(255) CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL DEFAULT 'DYM FONCTIONNEMENT',
  `client` varchar(255) NOT NULL,
  `date_demande` date NOT NULL,
  `motif_demande` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `demandeur`
--

INSERT INTO `demandeur` (`id`, `idBesoin`, `service_demandeur`, `nom_prenoms`, `client`, `date_demande`, `motif_demande`, `created_at`, `updated_at`) VALUES
(156, '00139-EXP_B-20250711', 'BUREAU D\'ETUDE', 'alexandre Bitah', 'DYM FONCTIONNEMENT', '2025-07-11', 'remplacement roulement scie à ruban', '2025-07-11 10:23:27', '2025-07-11 10:23:27'),
(157, '00140-EXP_B-20250711', 'SERVICE ACHAT', 'Abdoul Sidibe', 'DYM FONCTIONNEMENT', '2025-07-11', 'DYM FONCTIONNEMENT', '2025-07-11 14:32:12', '2025-07-11 14:32:12'),
(158, '00141-EXP_B-20250711', 'SERVICE STOCK', 'Kone Sie Mohamed', 'DYM FONCTIONNEMENT', '2025-07-11', 'La liste des besoins à prendre en compte pour la semaine de lundi.\nSavon liquide pour nettoyer les différents types de toilettes.\nNB: Il est primordial de prendre en compte l\'importance de renforcer la boîte à pharmacie.', '2025-07-11 16:17:46', '2025-07-11 16:17:46'),
(159, '00142-EXP_B-20250715', 'SERVICE ACHAT', 'Abdoul Sidibe', 'DYM FONCTIONNEMENT', '2025-07-15', 'Mr sidibe', '2025-07-15 09:23:09', '2025-07-15 09:23:09'),
(160, '00143-EXP_B-20250715', 'SERVICE STOCK', 'Kone Sie Mohamed', 'DYM FONCTIONNEMENT', '2025-07-15', 'pour le projet  P177-06-25-V1-M - INFAS', '2025-07-15 09:51:12', '2025-07-15 09:51:12'),
(161, '00144-EXP_B-20250715', 'SERVICE STOCK', 'Kone Sie Mohamed', 'DYM FONCTIONNEMENT', '2025-07-15', 'Il est important de prendre en considération les besoins.', '2025-07-15 10:15:27', '2025-07-15 10:15:27');

-- --------------------------------------------------------

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `dispatch_details`
--

CREATE TABLE `dispatch_details` (
  `id` int(11) NOT NULL,
  `movement_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `allocated` float NOT NULL,
  `remaining` float DEFAULT NULL,
  `fournisseur` varchar(255) DEFAULT NULL,
  `status` varchar(50) NOT NULL,
  `project` varchar(100) DEFAULT NULL,
  `client` varchar(100) DEFAULT NULL,
  `dispatch_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `dispatch_details`
--

INSERT INTO `dispatch_details` (`id`, `movement_id`, `order_id`, `product_id`, `allocated`, `remaining`, `fournisseur`, `status`, `project`, `client`, `dispatch_date`, `notes`, `created_at`, `updated_at`) VALUES
(216, 3290, 6543, 1862, 1, 0, 'DMD', 'completed', 'P171-06-25-V2-M', 'COULIBALY SIDI', '2025-07-09 18:25:28', 'Dispatching automatique pour commande partielle: Electrode Basique Geka 3,2 mm (Source: expression_dym)', '2025-07-09 18:25:28', '2025-07-09 18:25:28'),
(217, 3307, 6370, 865, 105, 105, 'CHEZ BEN', 'partial', '2408143', 'DYM BINGERVILLE', '2025-07-10 17:13:45', 'Dispatching automatique pour commande partielle: Vis auto foreuse 6.3 x 7 (Source: expression_dym)', '2025-07-10 17:13:45', '2025-07-10 17:13:45'),
(218, 3311, 6435, 758, 2, 2, 'DJIBRIL ', 'partial', 'P018-02-25-V0/M', 'Mme COULIBALY', '2025-07-10 17:31:06', 'Dispatching automatique pour commande partielle: Papier kaki (Source: expression_dym)', '2025-07-10 17:31:06', '2025-07-10 17:31:06'),
(219, 3312, 6434, 837, 5, 1, 'QUINCALLERIE GENERALE CHEZ MODOU', 'partial', 'P018-02-25-V0/M', 'Mme COULIBALY', '2025-07-10 17:33:56', 'Dispatching automatique pour commande partielle: Scotch a papier (Source: expression_dym)', '2025-07-10 17:33:56', '2025-07-10 17:33:56'),
(220, 3333, 6497, 2245, 20, 0, 'DROCOLOR', 'completed', 'P187-06-25-V0-M', 'M.SIDIBE', '2025-07-11 13:59:04', 'Dispatching automatique pour commande partielle: Peinture autolac mate (Source: expression_dym)', '2025-07-11 13:59:04', '2025-07-11 13:59:04'),
(221, 3334, 248, 2420, 40, 60, 'DROCOLOR', 'partial', '2408141', 'PETROCI', '2025-07-11 14:02:40', 'Dispatching partiel automatique pour Peinture Mat Gris Ral 7032 (Source: expression_dym)', '2025-07-11 14:02:40', '2025-07-11 14:02:40'),
(222, 3338, 6540, 2655, 20, 10, 'DROCOLOR', 'partial', 'P179-06-25-V0-M', 'M.BOLI ROGER', '2025-07-11 14:26:51', 'Dispatching automatique pour commande partielle: Peinture Marron Rhõne - CH2 0915 (Source: expression_dym)', '2025-07-11 14:26:51', '2025-07-11 14:26:51'),
(223, 3352, 378, 1914, 24, 11, 'CHEZ BEN', 'partial', 'SYS', 'Demande DYM FONCTIONNEMENT', '2025-07-11 17:06:23', 'Dispatching automatique pour commande partielle: Polyane (Source: besoins)', '2025-07-11 17:06:23', '2025-07-11 17:06:23'),
(224, 3397, 6549, 2663, 200, 405, 'DROCOLOR', 'partial', 'P177-06-25-V1-M', 'INFAS', '2025-07-14 17:26:21', 'Dispatching automatique pour commande partielle: Peinture Marron RAL 8017 (Source: expression_dym)', '2025-07-14 17:26:21', '2025-07-14 17:26:21');

-- --------------------------------------------------------

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `expression_dym`
--

CREATE TABLE `expression_dym` (
  `id` int(11) NOT NULL,
  `idExpression` varchar(255) NOT NULL,
  `user_emet` varchar(225) DEFAULT NULL,
  `user_stock` varchar(225) DEFAULT NULL,
  `user_achat` varchar(225) DEFAULT NULL,
  `user_finance` varchar(225) DEFAULT NULL,
  `designation` varchar(255) NOT NULL,
  `unit` varchar(255) DEFAULT NULL,
  `quantity` float DEFAULT NULL,
  `quantity_stock` float DEFAULT NULL COMMENT 'Quantité entrée en stock',
  `quantity_reserved` float DEFAULT NULL,
  `qt_stock` varchar(225) DEFAULT NULL,
  `qt_acheter` varchar(225) DEFAULT NULL,
  `qt_restante` float DEFAULT NULL,
  `initial_qt_acheter` varchar(255) DEFAULT NULL,
  `prix_unitaire` varchar(225) DEFAULT NULL,
  `montant` varchar(225) DEFAULT NULL,
  `fournisseur` varchar(225) DEFAULT NULL,
  `modePaiement` varchar(225) DEFAULT NULL,
  `entity` varchar(255) DEFAULT NULL,
  `type` varchar(225) DEFAULT NULL,
  `valide_stock` varchar(225) DEFAULT NULL,
  `valide_achat` enum('pas validé','validé','en_cours','reçu','annulé','commandé','valide_en_cours') DEFAULT 'pas validé',
  `valide_finance` enum('validé','pas validé') DEFAULT 'pas validé',
  `pre_achat` enum('valide','invalide') NOT NULL DEFAULT 'invalide',
  `quantity_dymmain` float DEFAULT NULL COMMENT 'Quantité stock pour zone DYM ANGRE',
  `quantity_dymbing` float DEFAULT NULL COMMENT 'Quantité stock pour zone DYM BINGERVILLE',
  `quantity_dymaes` float DEFAULT NULL COMMENT 'Quantité stock pour zone DYM COCODY',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `expression_dym`
--

INSERT INTO `expression_dym` (`id`, `idExpression`, `user_emet`, `user_stock`, `user_achat`, `user_finance`, `designation`, `unit`, `quantity`, `quantity_stock`, `quantity_reserved`, `qt_stock`, `qt_acheter`, `qt_restante`, `initial_qt_acheter`, `prix_unitaire`, `montant`, `fournisseur`, `modePaiement`, `entity`, `type`, `valide_stock`, `valide_achat`, `valide_finance`, `pre_achat`, `quantity_dymmain`, `quantity_dymbing`, `quantity_dymaes`, `created_at`, `updated_at`) VALUES
(6530, '00263-1751552251313', '25', NULL, NULL, NULL, 'Peinture Noire', 'Kg', 4, NULL, 0, '0', '4', NULL, NULL, '2000.00', '8000', NULL, NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'annulé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-03 14:17:31', '2025-07-10 16:11:22'),
(6531, '00263-1751552251313', '25', NULL, '77', NULL, 'Mastic Americain 1 kg', 'Kg', 1, NULL, 0, '0', '1', 0, NULL, '3500.00', '3500', 'QUINCALLERIE GENERALE CHEZ MODOU', NULL, NULL, 'MATERIELS DE PLOMBERIE', 'validé', 'validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-03 14:17:31', '2025-07-07 08:00:56'),
(6532, '00264-1751552972355', '25', NULL, NULL, NULL, 'Fer rond noir Ø35', 'Mètre', 0.2, NULL, 0.2, '0', '0.2', NULL, NULL, '234000.00', '46800', NULL, NULL, NULL, 'MATERIELS FERREUX', 'validé', 'pas validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-03 14:29:32', '2025-07-03 14:29:32'),
(6533, '00264-1751552972355', '25', NULL, '31', NULL, 'Peinture Noire', 'Kg', 4, 4, 4, '0', '4', 0, NULL, '8000.00', '8000', 'EL BETHEL GROUP', NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'reçu', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-03 14:29:32', '2025-07-05 09:16:32'),
(6534, '00264-1751552972355', '25', NULL, '31', NULL, 'Durcisseur CCH-230', 'Litre', 1, NULL, 1, '0', '1', 0, NULL, '7000.00', '8000', 'EL BETHEL GROUP', NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-03 14:29:32', '2025-07-04 09:02:03'),
(6535, '00264-1751552972355', '25', NULL, NULL, NULL, 'Mastic Americain 2 kg', 'Kg', 1, NULL, 0, '0', '1', NULL, NULL, '6500.00', '6500', NULL, NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'annulé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-03 14:29:32', '2025-07-07 16:39:20'),
(6536, '00265-1751622324114', '53', NULL, NULL, NULL, 'Forêt à fer ø32', 'Pièce', 1, NULL, 1, '0', '1', NULL, NULL, NULL, '0', NULL, NULL, NULL, 'OUTILLAGES ET OUTILS MECANIQUE', 'validé', 'pas validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-04 09:45:25', '2025-07-04 09:45:25'),
(6537, '00266-1751628833653', '53', NULL, NULL, NULL, 'Coffret dynamométrique', 'Pièce', 1, NULL, 1, '0', '1', NULL, NULL, NULL, '0', NULL, NULL, NULL, 'OUTILLAGES ET OUTILS MECANIQUE', 'validé', 'pas validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-04 11:33:55', '2025-07-04 11:33:55'),
(6538, '00267-1751631382038', '25', NULL, '77', NULL, 'Disque à Tronçonneuse 355x2.8X25.4mm', 'unité', 150, NULL, 150, '0', '24', 126, '150', '2625', '60000', 'DMD', NULL, NULL, 'OUTILS ET ACCESSOIRES DE SOUDURE', 'validé', 'en_cours', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-04 12:16:21', '2025-07-05 09:21:16'),
(6539, '00268-1751718129716', '25', NULL, '30', NULL, 'Peinture Mat Gris Ral 7032', 'Kg ', 100, NULL, 100, '0', '100', 0, NULL, '2500.00', '250000', 'DROCOLOR', 'Chèque', NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'validé', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-05 12:22:09', '2025-07-07 13:25:27'),
(6540, '00269-1751965081125', '25', NULL, '30', NULL, 'Peinture Marron Rhõne - CH2 0915', 'Kg', 30, 20, 10, '0', '20', 10, '30', '2500', '0', 'DROCOLOR', NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'en_cours', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-08 08:58:01', '2025-07-14 17:16:20'),
(6541, '00270-1751965220339', '25', NULL, '30', NULL, 'Peinture Marron Utralac- E25-32', 'Kg', 10, NULL, 10, '0', '10', NULL, NULL, '9000', '90000.00', 'EL BETHEL GROUPE', 'Espèces', NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'pas validé', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-08 09:00:21', '2025-07-08 10:50:35'),
(6542, '00271-1751966700061', '25', NULL, NULL, NULL, 'Gaz Argon', 'Bouteille', 2, NULL, 2, '2', NULL, NULL, NULL, '216000.00', '432000', NULL, NULL, NULL, 'ACCESSOIRE', 'validé', 'pas validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-08 09:25:00', '2025-07-08 09:25:00'),
(6543, '00272-1751967108497', '53', NULL, '77', NULL, 'Electrode Basique Geka 3,2 mm', 'Paquet', 2, 2, 2, '0', '1', 1, '2', '10500', '20000', 'DMD', 'Carte bancaire', NULL, 'ACCESSOIRE', 'validé', 'reçu', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-08 09:31:54', '2025-07-09 18:25:28'),
(6544, '00273-1751974567406', '25', NULL, '74', NULL, 'Connecteur de Mandrin Conique B16', 'Pièce', 2, NULL, 2, '0', '2', 0, NULL, '3000', '0', 'ALADJI OUSSENI', NULL, NULL, 'OUTILLAGES ET OUTILS MECANIQUE', 'validé', 'valide_en_cours', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-08 11:36:08', '2025-07-26 14:31:48'),
(6545, '00274-1751999078220', '25', NULL, NULL, NULL, 'Peinture Mat Gris Ral 7032', 'Kg ', 20, NULL, 0, '0', '20', NULL, NULL, '2500.00', '50000', NULL, NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'annulé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-08 18:24:39', '2025-07-09 09:45:05'),
(6546, '00275-1752065590247', '25', NULL, '30', NULL, 'Pienture Mat - RAL 7004', 'Kg', 20, NULL, 20, '0', '20', 0, NULL, '2500.00', '50000.00', 'ARAGA MOUSSA', 'Espèces', NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'validé', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-09 12:53:10', '2025-07-16 14:09:19'),
(6547, '00276-1752146293135', '89', NULL, '31', NULL, 'Tôle Plane Noire 1x2x20/10 mm', 'Feuille', 3, NULL, 3, '0', '3', 0, NULL, '22000', '65752.8', 'ALADJI OUSSENI', 'Chèque', NULL, 'MATERIELS FERREUX', 'validé', 'validé', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-10 11:18:13', '2025-07-16 14:09:19'),
(6548, '00276-1752146293135', '89', NULL, '74', NULL, 'Disque à Poncer ø100x16', 'Pièce', 5, NULL, 5, '0', '2', 3, '5', '850.00', '4250', 'ALADJI OUSSENI', 'Espèces', NULL, 'OUTILS DE MEULAGE, DE DECOUPE ET PRAISSAGE', 'validé', 'en_cours', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-10 11:18:13', '2025-07-26 14:38:48'),
(6549, '00277-1752148665606', '25', NULL, '30', NULL, 'Peinture Marron RAL 8017', 'Kg', 605, 200, 605, '0', '200', 405, '605', '2500.00', '1512500.00', 'DROCOLOR', 'Chèque', NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'en_cours', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-10 11:57:46', '2025-07-14 17:26:21'),
(6550, '00278-1752234299943', '32', NULL, '77', NULL, 'Polyane', 'Rouleau', 1, NULL, 1, '0', '1', 0, NULL, '25000.00', '25000', 'CHEZ BEN', 'Espèces', NULL, 'ACCESSOIRE', 'validé', 'validé', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-11 11:45:00', '2025-07-16 14:09:19'),
(6551, '00279-1752490177177', '25', NULL, '31', NULL, 'Peinture Mat Gris Ral 7032', 'Kg ', 100, NULL, 100, '0', '100', 0, NULL, '2500.00', '250000', 'DROCOLOR', NULL, NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'validé', 'pas validé', 'invalide', NULL, NULL, NULL, '2025-07-14 10:49:36', '2025-07-16 14:09:19'),
(6552, '00280-1752507024094', '25', NULL, '74', NULL, 'Peinture Marron Utralac- E25-32', 'Kg', 2, NULL, 2, '0', '2', 0, NULL, '9000.00', '18000', 'ARENA MACHINE DE SABLEUSE', 'Espèces', NULL, 'REVETEMENT DE PEINTURE ET DE PROTECTION', 'validé', 'validé', 'pas validé', 'valide', NULL, NULL, NULL, '2025-07-14 15:30:23', '2025-07-15 21:54:13');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `fournisseurs`
--

CREATE TABLE `fournisseurs` (
  `id` int(11) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `email` varchar(255) DEFAULT NULL,
  `telephone` varchar(50) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `credit_fournisseur` float DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `fournisseurs`
--

INSERT INTO `fournisseurs` (`id`, `nom`, `email`, `telephone`, `adresse`, `notes`, `credit_fournisseur`, `created_by`, `created_at`, `updated_at`) VALUES
(59, 'NICO.M', '', '', '', '', NULL, 77, '2025-06-25 14:31:47', '2025-06-25 14:31:47'),
(60, 'BATI-INOV', '', '', '', '', NULL, 77, '2025-06-25 16:42:08', '2025-06-25 16:42:08'),
(61, 'CHALLENGE TRANSIT EXPRESS', '', '', '', '', NULL, 77, '2025-06-26 09:21:30', '2025-06-26 09:21:30'),
(62, 'ARENA MACHINE DE SABLEUSE', '', '', '', '', 48350, 77, '2025-06-26 09:27:16', '2025-07-26 14:38:48'),
(63, 'UNIVERSELLE INDUSTRIES', NULL, NULL, NULL, NULL, NULL, 30, '2025-07-01 13:21:40', '2025-07-01 13:21:40'),
(64, 'SOACI', '', '', '', '', NULL, 77, '2025-07-01 17:09:07', '2025-07-01 17:09:07'),
(65, 'SOS BOULONNERIE', '', '', '', '', NULL, 77, '2025-07-03 19:18:49', '2025-07-03 19:18:49'),
(66, 'Total CHU ANGRE', NULL, NULL, NULL, 'Créé automatiquement lors de la migration achats_materiaux - 2025-07-07 17:29:13', NULL, 1, '2025-07-07 15:29:13', '2025-07-07 15:29:13'),
(67, 'Mamah', NULL, NULL, NULL, 'Créé automatiquement lors de la migration achats_materiaux - 2025-07-07 17:29:13', NULL, 1, '2025-07-07 15:29:13', '2025-07-07 15:29:13');

-- --------------------------------------------------------

--
-- Structure de la table `fournisseur_categories`
--

CREATE TABLE `fournisseur_categories` (
  `id` int(11) NOT NULL,
  `fournisseur_id` int(11) NOT NULL,
  `categorie` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `fournisseur_categories`
--

INSERT INTO `fournisseur_categories` (`id`, `fournisseur_id`, `categorie`, `created_at`, `updated_at`) VALUES
(58, 59, 'Divers', '2025-06-25 14:31:47', '2025-06-25 14:31:47'),
(59, 60, 'Quincaillerie', '2025-06-25 16:42:08', '2025-06-25 16:42:08'),
(60, 61, 'Divers', '2025-06-26 09:21:30', '2025-06-26 09:21:30'),
(61, 62, 'Matériaux non ferreux', '2025-06-26 09:27:16', '2025-06-26 09:27:16'),
(62, 64, 'Divers', '2025-07-01 17:09:07', '2025-07-01 17:09:07'),
(63, 65, 'Outillage', '2025-07-03 19:18:49', '2025-07-03 19:18:49'),
(64, 13, 'Quincaillerie', '2025-07-22 11:02:58', '2025-07-22 11:02:58'),
(66, 33, 'Quincaillerie', '2025-07-22 14:17:00', '2025-07-22 14:17:00');

-- --------------------------------------------------------

--
-- Structure de la table `identification_projet`
--

CREATE TABLE `identification_projet` (
  `id` int(11) NOT NULL,
  `idExpression` varchar(255) NOT NULL,
  `code_projet` varchar(255) NOT NULL,
  `nom_client` varchar(225) DEFAULT NULL,
  `description_projet` text NOT NULL,
  `sitgeo` text NOT NULL,
  `chefprojet` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `identification_projet`
--

INSERT INTO `identification_projet` (`id`, `idExpression`, `code_projet`, `nom_client`, `description_projet`, `sitgeo`, `chefprojet`, `created_at`, `updated_at`) VALUES
(756, '00277-1752148665606', 'P177-06-25-V1-M', 'INFAS', 'Peinture finale', 'Trechville', 'TRAORE NOUVEAU', '2025-07-10 11:57:46', '2025-07-10 11:57:46'),
(757, '00278-1752234299943', 'P177-06-25-V1-M', 'INFAS', 'SACHET POLYANE', 'Trechville', 'TRAORE NOUVEAU', '2025-07-11 11:45:00', '2025-07-11 11:45:00'),
(758, '00279-1752490177177', '2408141', 'PETROCI', 'Peinture finale', 'ABIDJAN', 'TRAORÉ NOUVEAU', '2025-07-14 10:49:36', '2025-07-14 10:49:36'),
(759, '00280-1752507024094', 'P187-07-25-V1-M', 'M.SIDIBE', 'RAJOUT DE PEINTURE FINALE', 'RIVIERA 4', 'TRAORE NOUVEAU', '2025-07-14 15:30:23', '2025-07-14 15:30:23');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `invoices`
--

CREATE TABLE `invoices` (
  `id` int(11) NOT NULL,
  `invoice_number` varchar(100) DEFAULT NULL COMMENT 'Numéro de facture (optionnel)',
  `file_path` varchar(255) NOT NULL COMMENT 'Chemin vers le fichier de facture',
  `original_filename` varchar(255) NOT NULL COMMENT 'Nom original du fichier',
  `file_type` varchar(50) NOT NULL COMMENT 'Type MIME du fichier',
  `file_size` int(11) NOT NULL COMMENT 'Taille du fichier en octets',
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Date d''upload',
  `upload_user_id` int(11) DEFAULT NULL COMMENT 'ID de l''utilisateur qui a uploadé la facture',
  `entry_date` date DEFAULT NULL COMMENT 'Date d''entrée des produits',
  `supplier` varchar(255) DEFAULT NULL COMMENT 'Fournisseur lié à cette facture',
  `notes` text DEFAULT NULL COMMENT 'Notes supplémentaires',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `invoices`
--

INSERT INTO `invoices` (`id`, `invoice_number`, `file_path`, `original_filename`, `file_type`, `file_size`, `upload_date`, `upload_user_id`, `entry_date`, `supplier`, `notes`, `created_at`, `updated_at`) VALUES
108, NULL, '/uploads/invoices/2025/07/invoice_68711b6ad62ac_1752243050.jpg', 'WhatsApp Image 2025-07-10 à 17.07.37_78665fb7.jpg', 'image/jpeg', 90882, '2025-07-11 14:10:51', 56, '2025-07-11', 'AMERICAIN', NULL, '2025-07-11 14:10:51', '2025-07-14 11:45:09'),
(109, NULL, '/uploads/invoices/2025/07/invoice_68711f2aeead0_1752244010.jpg', 'WhatsApp Image 2025-07-11 à 13.57.58_528d565a.jpg', 'image/jpeg', 82156, '2025-07-11 14:26:51', 56, '2025-07-11', 'DROCOLOR', NULL, '2025-07-11 14:26:51', '2025-07-14 11:55:32'),
(110, NULL, '/../../uploads/invoices/2025/07/invoice_68712312e9201_1752245010.jpg', 'WhatsApp Image 2025-07-11 à 14.41.45_c23d74cc.jpg', 'image/jpeg', 76623, '2025-07-11 14:43:31', 56, '2025-07-11', 'AMERICAIN', NULL, '2025-07-11 14:43:31', '2025-07-11 14:43:31'),
(111, NULL, '/uploads/invoices/2025/07/invoice_687125598fafe_1752245593.jpg', 'WhatsApp Image 2025-07-11 à 14.52.40_ac67284a.jpg', 'image/jpeg', 82743, '2025-07-11 14:53:13', 56, '2025-07-11', 'CHEZ BEN', NULL, '2025-07-11 14:53:13', '2025-07-14 12:00:58'),
(112, NULL, '/uploads/invoices/2025/07/invoice_6871448f3ec3c_1752253583.jpg', 'WhatsApp Image 2025-07-11 à 16.36.09_1bd450c6.jpg', 'image/jpeg', 87208, '2025-07-11 17:06:23', 56, '2025-07-11', 'CHEZ BEN', NULL, '2025-07-11 17:06:23', '2025-07-14 11:38:21'),
(113, NULL, '/uploads/invoices/2025/07/invoice_687147682270a_1752254312.jpg', 'WhatsApp Image 2025-07-11 à 17.16.38_fea304a3.jpg', 'image/jpeg', 64134, '2025-07-11 17:18:32', 56, '2025-07-11', 'SOS BOULONNERIE', NULL, '2025-07-11 17:18:32', '2025-07-14 09:27:28'),
(114, NULL, 'DYM MANUFACTURE/expressions_besoins/uploads/invoices/2025/07/invoice_68753dbcca414_1752513980.jpg', 'WhatsApp Image 2025-07-14 à 17.25.27_258a58bb.jpg', 'image/jpeg', 105478, '2025-07-14 17:26:21', 56, '2025-07-14', 'DROCOLOR', NULL, '2025-07-14 17:26:21', '2025-07-16 09:58:19');

-- --------------------------------------------------------

-- --------------------------------------------------------
-- --------------------------------------------------------

--
-- Structure de la table `login`
--

CREATE TABLE `login` (
  `id` int(11) NOT NULL,
  `matricule` varchar(255) NOT NULL,
  `nom` varchar(255) NOT NULL,
  `prenom` varchar(255) NOT NULL,
  `e_mail` varchar(255) NOT NULL,
  `nom_utilisateur` varchar(255) NOT NULL,
  `passwd` varchar(255) NOT NULL,
  `dates` date NOT NULL,
  `role` varchar(255) NOT NULL,
  `entreprise` varchar(255) NOT NULL,
  `image` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `login`
--

INSERT INTO `login` (`id`, `matricule`, `nom`, `prenom`, `e_mail`, `nom_utilisateur`, `passwd`, `dates`, `role`, `entreprise`, `image`) VALUES
(46, '', 'Kone', 'Hassan', 'pefouhassan.kone@gmail.com', 'Kone', '805a37282df51da2c2049511e60abef09e7936a3', '2023-11-03', 'comptabilite', '', ''),
(47, '', 'kouai bi', 'bohou thomas', 'kouaibi.thomas@dym.ci', 'kouai bi  thomas', '9b7caeb2cab579e8664656bc5ef6a886bd05aa60', '2023-11-03', 'generaux', '', ''),
(48, '', 'tamboura', 'fatoumata', 'direction@dym.ci', 'tambouradym', '09a17ed74aa96693b5db79ac103bdfd9c5a30639', '2023-11-03', 'admin', '', ''),
(50, '', 'peinture', 'peinture', 'peinture@gmail.com', 'peinture', 'afc978f9e34b59c994523f75afb71b9be6fa8608', '2023-11-07', 'peinture', '', ''),
(51, '', 'KOUAO', 'KADJO', 'kadjokouao00@gmail.com', 'KOUAO', 'ee417e720cfe453053c29c29fe0fb9fdd37bf38b', '2023-11-14', 'peinture', '', '374741024_263597996545632_404450501682504728_n.jpg'),
(52, '', 'DIABY', 'NOURAH', 'tresorerie@dym.ci', 'NOURAH DIABY', '3300752c9bd1bdc617f68ca2a4b2d919d3513051', '2023-11-17', 'achat', '', '');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL COMMENT 'Libellé affiché',
  `description` text DEFAULT NULL COMMENT 'Description détaillée',
  `icon_path` varchar(500) DEFAULT NULL COMMENT 'Chemin vers le fichier d''icône uploadé',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Mode actif/inactif',
  `display_order` int(11) NOT NULL DEFAULT 0 COMMENT 'Ordre d''affichage',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `payment_methods`
--

INSERT INTO `payment_methods` (`id`, `label`, `description`, `icon_path`, `sort_order`, `is_active`, `display_order`, `created_at`, `updated_at`) VALUES
(1, 'Espèces', 'Paiement en liquide', 'uploads/payment_icons/payment_icon_1751925778_ae93521af46466b4_payment-method.png', 0, 1, 1, '2025-07-07 22:02:58', '2025-07-07 22:05:29'),
(3, 'Chèque', 'Paiement par chèque bancaire', 'uploads/payment_icons/payment_icon_1751926370_ff8f9c4adca7f444_bill.png', 0, 1, 2, '2025-07-07 22:12:50', '2025-07-07 22:12:50'),
(4, 'Virement bancaire', 'Virement de compte à compte', 'uploads/payment_icons/payment_icon_1751926484_9b63e87fdcda343a_290147_bank_cash_finance_money_payment_icon.png', 0, 1, 3, '2025-07-07 22:14:44', '2025-07-07 22:14:44'),
(5, 'Carte de crédit', 'Paiement par carte bancaire', 'uploads/payment_icons/payment_icon_1751926573_f4ea36133590f355_credit-card.png', 0, 1, 4, '2025-07-07 22:16:13', '2025-07-07 22:16:13'),
(6, 'Mobile Money', 'Paiement par portefeuille mobile', 'uploads/payment_icons/payment_icon_1751926636_4299989303f751f6_cashless-payment.png', 0, 1, 5, '2025-07-07 22:17:16', '2025-07-07 22:17:16'),
(7, 'Crédit fournisseur', 'Paiement à crédit chez le fournisseur', 'uploads/payment_icons/payment_icon_1751926748_38ce3c12dd36128a_2124225_card_essential_app_credit_icon.png', 0, 1, 6, '2025-07-07 22:19:08', '2025-07-07 22:19:08');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `prix_historique`
--

CREATE TABLE `prix_historique` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `prix` decimal(10,2) NOT NULL,
  `type_prix` varchar(50) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `date_creation` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `barcode` varchar(255) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `quantity` float DEFAULT NULL,
  `quantity_reserved` float DEFAULT NULL,
  `unit` varchar(255) DEFAULT 'unité',
  `unit_price` decimal(10,2) DEFAULT 0.00,
  `prix_moyen` decimal(10,2) DEFAULT NULL,
  `category` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `product_image` varchar(255) DEFAULT NULL COMMENT 'Chemin vers l''image du produit',
  `supplier_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `quantity_dymmain` float DEFAULT NULL COMMENT 'Quantité pour zone DYM ANGRE',
  `quantity_reserved_dymmain` float DEFAULT NULL COMMENT 'Quantité réservée pour zone DYM ANGRE',
  `quantity_dymbing` float DEFAULT NULL COMMENT 'Quantité pour zone DYM BINGERVILLE',
  `quantity_reserved_dymbing` float DEFAULT NULL COMMENT 'Quantité réservée pour zone DYM BINGERVILLE'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `products`
--

INSERT INTO `products` (`id`, `barcode`, `product_name`, `quantity`, `quantity_reserved`, `unit`, `unit_price`, `prix_moyen`, `category`, `created_at`, `updated_at`, `product_image`, `supplier_id`, `notes`, `quantity_dymmain`, `quantity_reserved_dymmain`, `quantity_dymbing`, `quantity_reserved_dymbing`) VALUES
(2662, 'REPP-01212', 'Pienture Mat - RAL 7004', 0, 20, 'Kg', 2500.00, 2500.00, 15, '2025-07-09 12:31:11', '2025-07-09 14:13:25', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2663, 'REPP-01213', 'Peinture Marron RAL 8017', 200, 605, 'Kg', 2500.00, 2500.00, 15, '2025-07-10 11:49:59', '2025-07-14 17:26:21', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2664, 'REPP-01214', 'Bombes de Peinture ', 34, NULL, 'KG', NULL, NULL, 15, '2025-07-10 18:01:47', '2025-07-10 19:00:24', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2665, 'OMDP-01215', 'Cône morse et douille de réduction', 0, NULL, 'Pièce ', NULL, NULL, 25, '2025-07-10 18:01:47', '2025-07-10 18:01:47', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2666, 'ACC-01216', ' Cutter Professional con 5 couchaillas de recambriola', 1, NULL, 'pièce ', NULL, NULL, 18, '2025-07-10 18:17:43', '2025-07-10 18:58:58', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2667, 'ACC-01218', 'Cache nez peinture ', 0, NULL, 'pièce ', NULL, NULL, 18, '2025-07-10 18:17:43', '2025-07-10 18:17:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2668, 'OMDP-01216', 'Foret a fer 28 ', 0, NULL, 'pièce ', NULL, NULL, 25, '2025-07-10 18:17:43', '2025-07-10 18:17:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2669, 'OMDP-01218', 'Foret a fer 32', 0, NULL, 'pièce ', NULL, NULL, 25, '2025-07-10 18:17:43', '2025-07-10 18:17:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2670, 'ACC-01217', 'Bouchons carre 30x30', 0, NULL, 'Pièce ', NULL, NULL, 18, '2025-07-10 18:17:43', '2025-07-10 18:17:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2671, 'REPP-01215', 'Pistolet Peinture', 0, NULL, 'Pièce ', NULL, NULL, 15, '2025-07-10 18:17:43', '2025-07-10 18:17:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2672, 'OMDP-01217', 'Foret a fer 25', 0, NULL, 'Pièce ', NULL, NULL, 25, '2025-07-10 18:17:43', '2025-07-10 18:17:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2673, 'MATO-01208', 'Roulement à bille 6205-2rs', 0, 2, 'pièce', 4101.00, 4101.00, 26, '2025-07-11 10:13:05', '2025-07-14 13:10:10', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(2674, 'ACC-01220', 'Boîte Pharmacie Dym Bingerville ', 0, 10, 'ex', 3000.00, 3000.00, 18, '2025-07-11 15:52:33', '2025-07-15 21:51:55', NULL, 56, NULL, NULL, NULL, NULL, NULL),
(2675, 'ACC-01219', 'Boîte Pharmacie Dym Angré ', 0, 10, 'ex', 3000.00, 3000.00, 18, '2025-07-11 15:52:33', '2025-07-15 16:42:48', NULL, 56, NULL, NULL, NULL, NULL, NULL),
(2676, '', 'Pinceau ', NULL, NULL, '-', 0.00, NULL, 1, '2025-07-12 11:40:59', '2025-07-12 11:40:59', NULL, NULL, NULL, NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `product_substitutions`
--

CREATE TABLE `product_substitutions` (
  `id` int(11) NOT NULL,
  `original_product` varchar(255) NOT NULL,
  `original_unit` varchar(50) DEFAULT NULL,
  `substitute_product` varchar(255) NOT NULL,
  `substitute_unit` varchar(50) DEFAULT NULL,
  `expression_id` varchar(255) NOT NULL,
  `material_id` int(11) NOT NULL,
  `quantity_transferred` float NOT NULL,
  `source_table` varchar(50) DEFAULT 'expression_dym',
  `reason` varchar(255) NOT NULL,
  `other_reason` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `product_substitutions`
--

INSERT INTO `product_substitutions` (`id`, `original_product`, `original_unit`, `substitute_product`, `substitute_unit`, `expression_id`, `material_id`, `quantity_transferred`, `source_table`, `reason`, `other_reason`, `user_id`, `created_at`) VALUES
(1, 'Diluant Special 7', 'litre ', 'Diluant A', 'litre ', '00172-1745521298194', 6076, 20, 'expression_dym', 'autre', 'Le travail qui allait être effectué ne nécessitait pas l\'achat d\'un Diluant de haute qualité', 31, '2025-04-28 09:52:55'),
(2, 'Diluant Special 7', 'litre ', 'Diluant A', 'litre ', '00173-1745596489565', 6080, 15, 'expression_dym', 'indisponibilite', '', 82, '2025-04-28 11:36:47'),
(3, 'Fer Rond Noir Ø 70 mm', 'Barre', 'Fer Rond Noir ø 60', 'Barre', '00175-1745919155891', 6104, 8, 'expression_dym', 'indisponibilite', '', 82, '2025-04-29 09:52:55'),
(4, 'Fer Rond Noir ø 60', 'Barre', 'Fer Rond Noir Ø 70 mm', 'Barre', '00175-1745919155891', 6104, 8, 'expression_dym', 'indisponibilite', '', 82, '2025-04-29 09:54:20'),
(5, 'Boulon Hexagonal M16 x 30', 'Pièce', 'Boulon Hexagonal M12 x 40', 'Pièce', '00140-1742981270843', 5837, 60, 'expression_dym', 'autre', 'Remplacement', 77, '2025-05-27 14:45:56');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `proformas`
--

CREATE TABLE `proformas` (
  `id` int(11) NOT NULL,
  `achat_materiau_id` int(11) NOT NULL COMMENT 'ID de la commande dans achats_materiaux',
  `bon_commande_id` int(11) DEFAULT NULL COMMENT 'ID du bon de commande (si table séparée)',
  `fournisseur_id` int(11) NOT NULL COMMENT 'ID du fournisseur',
  `id_product` int(11) NOT NULL COMMENT 'ID du produit concerné',
  `projet_client` varchar(255) DEFAULT NULL COMMENT 'Projet ou client associé',
  `file_path` varchar(500) NOT NULL COMMENT 'Chemin vers le fichier pro-forma',
  `original_filename` varchar(255) NOT NULL COMMENT 'Nom original du fichier',
  `file_type` varchar(100) NOT NULL COMMENT 'Type MIME du fichier',
  `file_size` int(11) NOT NULL COMMENT 'Taille du fichier en octets',
  `upload_date` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Date d''upload',
  `upload_user_id` int(11) DEFAULT NULL COMMENT 'ID utilisateur qui a uploadé',
  `status` enum('en_attente','validé','rejeté') DEFAULT 'en_attente' COMMENT 'Statut du pro-forma',
  `notes` text DEFAULT NULL COMMENT 'Notes sur le pro-forma',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='Stockage des pro-formas associés aux commandes de matériaux';

--
-- Déchargement des données de la table `proformas`
--

INSERT INTO `proformas` (`id`, `achat_materiau_id`, `bon_commande_id`, `fournisseur_id`, `id_product`, `projet_client`, `file_path`, `original_filename`, `file_type`, `file_size`, `upload_date`, `upload_user_id`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(69, 427, 262, 33, 2675, '00144-EXP_B-20250715', 'uploads/proformas/proforma_20250715164248_9c1f508d_proforma.png', 'proforma.png', 'image/png', 56087, '2025-07-15 16:42:48', 74, 'en_attente', NULL, '2025-07-15 16:42:48', '2025-07-15 16:42:54'),
(70, 428, 263, 62, 2653, '00280-1752507024094', 'uploads/proformas/proforma_20250715215155_0d195729_facture.jpg', 'facture.jpg', 'image/jpeg', 19434, '2025-07-15 21:51:55', 74, 'en_attente', NULL, '2025-07-15 21:51:55', '2025-07-15 21:52:04'),
(71, 429, 263, 62, 2674, '00144-EXP_B-20250715', 'uploads/proformas/proforma_20250715215155_0d195729_facture.jpg', 'facture.jpg', 'image/jpeg', 19434, '2025-07-15 21:51:55', 74, 'en_attente', NULL, '2025-07-15 21:51:55', '2025-07-15 21:52:04'),
(72, 430, 264, 33, 1818, '00144-EXP_B-20250715', 'uploads/proformas/proforma_20250726143147_9c08904d_facture.jpg', 'facture.jpg', 'image/jpeg', 19434, '2025-07-26 14:31:47', 74, 'en_attente', NULL, '2025-07-26 14:31:47', '2025-07-26 14:31:56'),
(73, 431, 264, 33, 1238, '00143-EXP_B-20250715', 'uploads/proformas/proforma_20250726143147_9c08904d_facture.jpg', 'facture.jpg', 'image/jpeg', 19434, '2025-07-26 14:31:48', 74, 'en_attente', NULL, '2025-07-26 14:31:48', '2025-07-26 14:31:56'),
(74, 432, 264, 33, 1330, '00276-1752146293135', 'uploads/proformas/proforma_20250726143147_9c08904d_facture.jpg', 'facture.jpg', 'image/jpeg', 19434, '2025-07-26 14:31:48', 74, 'en_attente', NULL, '2025-07-26 14:31:48', '2025-07-26 14:31:56'),
(75, 433, 264, 33, 2656, '00273-1751974567406', 'uploads/proformas/proforma_20250726143147_9c08904d_facture.jpg', 'facture.jpg', 'image/jpeg', 19434, '2025-07-26 14:31:48', 74, 'en_attente', NULL, '2025-07-26 14:31:48', '2025-07-26 14:31:56'),
(76, 434, 265, 62, 1330, 'P195-07-25-V0-M', 'uploads/proformas/proforma_20250726143848_c84409f1_proforma.png', 'proforma.png', 'image/png', 56087, '2025-07-26 14:38:48', 74, 'en_attente', NULL, '2025-07-26 14:38:48', '2025-07-26 14:38:59');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `purchase_orders`
--

CREATE TABLE `purchase_orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL COMMENT 'Numéro du bon de commande',
  `expression_id` varchar(255) NOT NULL COMMENT 'ID de l''expression de besoin principale',
  `related_expressions` text DEFAULT NULL COMMENT 'IDs des expressions liées (JSON)',
  `file_path` varchar(255) NOT NULL COMMENT 'Chemin du fichier PDF',
  `fournisseur` varchar(255) NOT NULL COMMENT 'Fournisseur concerné',
  `mode_paiement_id` int(11) NOT NULL COMMENT 'ID du mode de paiement utilisé (référence payment_methods.id)',
  `montant_total` decimal(15,2) NOT NULL DEFAULT 0.00 COMMENT 'Montant total du bon de commande',
  `user_id` int(11) NOT NULL COMMENT 'Utilisateur ayant généré le bon',
  `is_multi_project` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Indique si c''est un achat multi-projets',
  `download_reference` varchar(50) DEFAULT NULL,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Date de génération',
  `signature_finance` timestamp NULL DEFAULT NULL COMMENT 'Date de signature par la finance',
  `user_finance_id` int(11) DEFAULT NULL COMMENT 'ID de l''utilisateur finance ayant signé',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `rejected_at` timestamp NULL DEFAULT NULL COMMENT 'Date de rejet par Finance',
  `rejected_by_user_id` int(11) DEFAULT NULL COMMENT 'ID utilisateur Finance ayant rejeté',
  `rejection_reason` text DEFAULT NULL COMMENT 'Motif du rejet',
  `status` enum('pending','signed','rejected') DEFAULT 'pending' COMMENT 'Statut du bon de commande'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `purchase_orders`
--

INSERT INTO `purchase_orders` (`id`, `order_number`, `expression_id`, `related_expressions`, `file_path`, `fournisseur`, `mode_paiement_id`, `montant_total`, `user_id`, `is_multi_project`, `download_reference`, `generated_at`, `signature_finance`, `user_finance_id`, `updated_at`, `rejected_at`, `rejected_by_user_id`, `rejection_reason`, `status`) VALUES
(261, 'BC-20250715-50711-20250715095300', '00141-EXP_B-20250711', '[\"00141-EXP_B-20250711\"]', 'purchase_orders/BC_BC-20250715-50711-20250715095300_687624fcc9df56.95572176.pdf', 'DMD', 1, 2000.00, 77, 0, 'REF-20250715095300-5ffba1b2', '2025-07-15 09:53:00', NULL, NULL, '2025-07-15 09:53:00', NULL, NULL, NULL, 'pending'),
(262, 'BC-20250715-50715-20250715164249', '00144-EXP_B-20250715', '[\"00144-EXP_B-20250715\"]', 'purchase_orders/BC_BC-20250715-50715-20250715164249_6876850edece38.22178630.pdf', 'ALADJI OUSSENI', 7, 7200.00, 74, 0, 'REF-20250715164254-09560910', '2025-07-15 16:42:54', NULL, NULL, '2025-07-16 16:14:55', '2025-07-16 16:14:55', 75, 'Pour tester la nouvelle fonctionnalité de filigram', 'rejected'),
(263, 'BC-MULTI-20250715-9b032-20250715215156', '00280-1752507024094', '[\"00280-1752507024094\",\"00144-EXP_B-20250715\"]', 'purchase_orders/BC_BC-MULTI-20250715-9b032-20250715215156_6876cd84080eb9.60993748.pdf', 'ARENA MACHINE DE SABLEUSE', 7, 48000.00, 74, 1, 'REF-20250715215204-a3dbea39', '2025-07-15 21:52:04', '2025-07-15 21:54:13', 75, '2025-07-15 21:54:13', NULL, NULL, NULL, 'signed'),
(264, 'BC-MULTI-20250726-c61d5-20250726143148', '00144-EXP_B-20250715', '[\"00144-EXP_B-20250715\",\"00143-EXP_B-20250715\",\"00276-1752146293135\",\"00273-1751974567406\"]', 'purchase_orders/BC_BC-MULTI-20250726-c61d5-20250726143148_6884e6dcc71874.13021870.pdf', 'ALADJI OUSSENI', 7, 32118.75, 74, 1, 'REF-20250726143156-d1261076', '2025-07-26 14:31:56', NULL, NULL, '2025-07-26 14:31:56', NULL, NULL, NULL, 'pending'),
(265, 'BC-20250726-93135-20250726143852', '00276-1752146293135', '[\"00276-1752146293135\"]', 'purchase_orders/BC_BC-20250726-93135-20250726143852_6884e883a8a316.10389444.pdf', 'ARENA MACHINE DE SABLEUSE', 7, 350.00, 74, 0, 'REF-20250726143859-0f4858c5', '2025-07-26 14:38:59', NULL, NULL, '2025-07-26 14:38:59', NULL, NULL, NULL, 'pending');

-- --------------------------------------------------------


-- --------------------------------------------------------

--
-- Structure de la table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `signature`
--

CREATE TABLE `signature` (
  `id` int(11) NOT NULL,
  `signature1` int(11) NOT NULL,
  `file_url1` int(11) NOT NULL,
  `signature2` int(11) NOT NULL,
  `file_url3` int(11) NOT NULL,
  `signature3` int(11) NOT NULL,
  `file_url4` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `sites`
--

CREATE TABLE `sites` (
  `id_site` varchar(225) NOT NULL,
  `site_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `stock_movement`
--

CREATE TABLE `stock_movement` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `zone_id` int(11) DEFAULT NULL COMMENT 'Zone concernée par le mouvement',
  `quantity` float NOT NULL,
  `movement_type` varchar(10) NOT NULL COMMENT 'Type de mouvement: entry, output, transfer, return',
  `provenance` varchar(225) NOT NULL,
  `fournisseur` varchar(255) DEFAULT NULL,
  `nom_projet` varchar(225) DEFAULT NULL,
  `destination` varchar(225) NOT NULL COMMENT 'Destination du mouvement (peut être un fournisseur pour les retours)',
  `destination_zone_id` int(11) DEFAULT NULL COMMENT 'Zone de destination (pour les transferts)',
  `demandeur` varchar(225) DEFAULT NULL,
  `invoice_id` int(11) DEFAULT NULL COMMENT 'Référence à la facture',
  `notes` text DEFAULT NULL COMMENT 'Notes additionnelles (motif du retour, etc.)',
  `date` timestamp NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Déchargement des données de la table `stock_movement`
--

INSERT INTO `stock_movement` (`id`, `product_id`, `zone_id`, `quantity`, `movement_type`, `provenance`, `fournisseur`, `nom_projet`, `destination`, `destination_zone_id`, `demandeur`, `invoice_id`, `notes`, `date`, `created_at`, `updated_at`) VALUES
3396, 2283, NULL, 1, 'output', 'Stock général', NULL, 'INFAS', 'DYM ANGRE', NULL, 'Yaya Fofana ', NULL, NULL, '2025-07-14 17:17:18', '2025-07-14 17:17:18', '2025-07-14 17:17:18'),
(3397, 2663, NULL, 200, 'entry', 'DROCOLOR', 'DROCOLOR', '', '', NULL, '', 114, NULL, '2025-07-14 17:26:21', '2025-07-14 17:26:21', '2025-07-14 17:26:21'),
(3398, 1238, NULL, 1, 'output', 'Stock général', NULL, 'INFAS', 'DYM ANGRE', NULL, 'Amian Kouassi ', NULL, NULL, '2025-07-15 09:46:24', '2025-07-15 09:46:24', '2025-07-15 09:46:24');

-- --------------------------------------------------------
-- --------------------------------------------------------

--
-- Structure de la table `supplier_returns`
--

CREATE TABLE `supplier_returns` (
  `id` int(11) NOT NULL,
  `movement_id` int(11) NOT NULL COMMENT 'Référence au mouvement de stock',
  `product_id` int(11) NOT NULL COMMENT 'Référence au produit',
  `supplier_id` int(11) DEFAULT NULL COMMENT 'ID du fournisseur (si disponible)',
  `supplier_name` varchar(255) NOT NULL COMMENT 'Nom du fournisseur',
  `quantity` int(11) NOT NULL COMMENT 'Quantité retournée',
  `reason` varchar(50) NOT NULL COMMENT 'Motif du retour',
  `comment` text DEFAULT NULL COMMENT 'Commentaire additionnel',
  `status` enum('pending','completed','cancelled') NOT NULL DEFAULT 'pending' COMMENT 'Statut du retour',
  `completed_at` timestamp NULL DEFAULT NULL COMMENT 'Date de confirmation du retour',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Date de création',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() COMMENT 'Date de mise à jour',
  `project_id` int(11) DEFAULT NULL COMMENT 'ID du projet associé (si disponible)',
  `project_code` varchar(255) DEFAULT NULL COMMENT 'Code du projet associé',
  `project_name` varchar(255) DEFAULT NULL COMMENT 'Nom du projet associé'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `supplier_returns`
--

INSERT INTO `supplier_returns` (`id`, `movement_id`, `product_id`, `supplier_id`, `supplier_name`, `quantity`, `reason`, `comment`, `status`, `completed_at`, `created_at`, `updated_at`, `project_id`, `project_code`, `project_name`) VALUES
(9, 0, 2293, 25, 'SAS', 30, 'autre', 'pour cause de bon de commende ', 'pending', NULL, '2025-07-01 10:46:00', '2025-07-01 10:46:00', 706, 'P177-06-25-V1-M', 'INFAS'),
(10, 0, 979, NULL, 'MR YAO', 1, 'defectueux', 'pour cause de bon de commende ', 'pending', NULL, '2025-07-08 16:41:40', '2025-07-08 16:41:40', 34, '2303023', 'DYM MANUFACTURE'),
(11, 0, 1960, 13, 'AMERICAIN', 1, 'defectueux', 'c\'est pas le bon numéro ', 'pending', NULL, '2025-07-11 14:30:37', '2025-07-11 14:30:37', 500, '2501005', 'DYM ROUTE'),
(12, 0, 1960, 13, 'AMERICAIN', 1, 'defectueux', 'c\'est pas le bon numéro ', 'pending', NULL, '2025-07-11 14:34:37', '2025-07-11 14:34:37', 500, '2501005', 'DYM ROUTE');

-- --------------------------------------------------------

--
-- Structure de la table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(225) DEFAULT NULL,
  `action` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `entity_id` varchar(50) DEFAULT NULL,
  `entity_name` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `system_logs`
--

INSERT INTO `system_logs` (`id`, `user_id`, `username`, `action`, `type`, `entity_id`, `entity_name`, `details`, `ip_address`, `created_at`) VALUES
(5736, 75, NULL, 'view_pending_orders', 'finance_purchase_orders', '0', NULL, '{\"count\":3}', NULL, '2025-07-25 17:51:55'),
(5737, 74, 'John', 'update', 'fournisseurs', '62', NULL, 'Incrémentation crédit fournisseur: +350.00 FCFA (Commande partielle)', '127.0.0.1', '2025-07-26 14:38:48'),
(5738, 74, 'John', 'commande_partielle', 'achats_materiaux', '434', 'Disque à Poncer ø100x16', '{\"material_id\":\"6548\",\"designation\":\"Disque \\u00e0 Poncer \\u00f8100x16\",\"quantity\":\"0.5\",\"remaining\":\"3\",\"is_complete\":false,\"fournisseur\":\"ARENA MACHINE DE SABLEUSE\",\"payment_method\":\"7\",\"new_fournisseur\":false}', '127.0.0.1', '2025-07-26 14:38:48');

-- --------------------------------------------------------

-- --------------------------------------------------------

--
-- Structure de la table `transferts`
--

CREATE TABLE `transferts` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `source_project_id` int(11) NOT NULL,
  `source_project_code` varchar(255) NOT NULL,
  `destination_project_id` int(11) NOT NULL,
  `destination_project_code` varchar(255) NOT NULL,
  `quantity` float NOT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','completed','canceled') NOT NULL DEFAULT 'pending',
  `requested_by` int(11) NOT NULL,
  `completed_by` int(11) DEFAULT NULL,
  `canceled_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `completed_at` timestamp NULL DEFAULT NULL,
  `canceled_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `transfert_history`
--

CREATE TABLE `transfert_history` (
  `id` int(11) NOT NULL,
  `transfert_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Structure de la table `transport_log`
--

CREATE TABLE `transport_log` (
  `id` int(11) NOT NULL,
  `transporter` varchar(255) NOT NULL,
  `type` varchar(50) NOT NULL,
  `quantity` int(11) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


-- --------------------------------------------------------


-- --------------------------------------------------------

--
-- Structure de la table `users_exp`
--

CREATE TABLE `users_exp` (
  `id` int(11) NOT NULL,
  `name` varchar(225) NOT NULL,
  `email` varchar(225) NOT NULL,
  `password` varchar(225) NOT NULL,
  `confirm_password` varchar(225) DEFAULT NULL,
  `user_type` varchar(225) NOT NULL,
  `profile_image` varchar(225) DEFAULT NULL,
  `signature` varchar(225) DEFAULT NULL,
  `role` enum('super_admin','admin','user') DEFAULT NULL,
  `zone_id` int(11) DEFAULT 2 COMMENT 'Zone principale de l''utilisateur',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Déchargement des données de la table `users_exp`
--

INSERT INTO `users_exp` (`id`, `name`, `email`, `password`, `confirm_password`, `user_type`, `profile_image`, `signature`, `role`, `zone_id`, `created_at`, `updated_at`) VALUES
(82, 'John', 'johnAdmin@gmail.com', '$2y$10$uNh7z9cewfJb5QfXrShm4.PTBjA0Mb4OslEAkGvdF029PvqrHLITm', '$2y$10$uNh7z9cewfJb5QfXrShm4.PTBjA0Mb4OslEAkGvdF029PvqrHLITm', 'stock', NULL, NULL, 'super_admin', 1, '2025-04-12 10:57:33', '2025-05-28 12:03:22');

-- --------------------------------------------------------


-- --------------------------------------------------------

--
-- Structure de la table `zone_access`
--

CREATE TABLE `zone_access` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL COMMENT 'Utilisateur',
  `zone_id` int(11) NOT NULL COMMENT 'Zone accessible',
  `can_view` tinyint(1) NOT NULL DEFAULT 1 COMMENT 'Peut consulter',
  `can_edit` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Peut modifier',
  `can_manage` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Accès administratif',
  `granted_by` int(11) DEFAULT NULL COMMENT 'Accordé par',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Index pour les tables déchargées
--

--
-- Index pour la table `accesoire`
--
ALTER TABLE `accesoire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `accessoire`
--
ALTER TABLE `accessoire`
  ADD PRIMARY KEY (`id_materiaux_p`);

--
-- Index pour la table `achats_materiaux`
--
ALTER TABLE `achats_materiaux`
  ADD PRIMARY KEY (`id`),
  ADD KEY `expression_id` (`expression_id`),
  ADD KEY `idx_parent_id` (`parent_id`),
  ADD KEY `idx_designation_expression` (`designation`,`expression_id`),
  ADD KEY `idx_achats_materiaux_designation_date` (`designation`,`created_at`,`status`),
  ADD KEY `idx_mode_paiement_fk` (`mode_paiement_id`),
  ADD KEY `idx_fournisseur_id` (`fournisseur_id`),
  ADD KEY `idx_mode_paiement_id` (`mode_paiement_id`) USING BTREE,
  ADD KEY `idx_bon_commande_id` (`bon_commande_id`),
  ADD KEY `idx_proforma_id` (`proforma_id`);

--
-- Index pour la table `aes_files`
--
ALTER TABLE `aes_files`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `alertes_documents`
--
ALTER TABLE `alertes_documents`
  ADD PRIMARY KEY (`id_alerte`),
  ADD KEY `id_document` (`id_document`),
  ADD KEY `idx_alertes_statut` (`statut`),
  ADD KEY `idx_alertes_date` (`date_alerte`);

--
-- Index pour la table `appareillage_électrique`
--
ALTER TABLE `appareillage_électrique`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `appels_fonds`
--
ALTER TABLE `appels_fonds`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_appel` (`code_appel`),
  ADD KEY `validé_par` (`validé_par`),
  ADD KEY `idx_appels_statut` (`statut`),
  ADD KEY `idx_appels_user` (`user_id`),
  ADD KEY `fk_appels_categorie` (`categorie_id`),
  ADD KEY `appels_fonds_admin_fk` (`validé_par_admin`),
  ADD KEY `fk_validateur_effectif` (`validateur_effectif_id`),
  ADD KEY `idx_statuts_combined` (`statut_finance`,`statut_admin`),
  ADD KEY `idx_appels_statuts` (`statut_finance`,`statut_admin`,`date_creation`);

--
-- Index pour la table `appels_fonds_elements`
--
ALTER TABLE `appels_fonds_elements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `validé_par` (`validé_par`),
  ADD KEY `idx_elements_appel` (`appel_fonds_id`),
  ADD KEY `appels_fonds_elements_admin_fk` (`validé_par_admin`);

--
-- Index pour la table `appels_fonds_historique`
--
ALTER TABLE `appels_fonds_historique`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appel_fonds_id` (`appel_fonds_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `appels_fonds_justificatifs`
--
ALTER TABLE `appels_fonds_justificatifs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appel_fonds_id` (`appel_fonds_id`);

--
-- Index pour la table `appels_fonds_modifications`
--
ALTER TABLE `appels_fonds_modifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_element_id` (`element_id`),
  ADD KEY `idx_appel_fonds_id` (`appel_fonds_id`),
  ADD KEY `idx_modifie_par` (`modifie_par`),
  ADD KEY `idx_date_modification` (`date_modification`);

--
-- Index pour la table `appels_fonds_progression`
--
ALTER TABLE `appels_fonds_progression`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_appel_progression` (`appel_fonds_id`);

--
-- Index pour la table `appels_fonds_supprimes`
--
ALTER TABLE `appels_fonds_supprimes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_code_appel` (`code_appel`),
  ADD KEY `idx_supprime_par` (`supprime_par`),
  ADD KEY `idx_date_suppression` (`date_suppression`);

--
-- Index pour la table `appels_fonds_validations`
--
ALTER TABLE `appels_fonds_validations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_appel_fonds_id` (`appel_fonds_id`),
  ADD KEY `idx_element_id` (`element_id`),
  ADD KEY `idx_validé_par` (`validé_par`);

--
-- Index pour la table `approvisionnements`
--
ALTER TABLE `approvisionnements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_vehicule` (`id_vehicule`);

--
-- Index pour la table `approvisionnements_carburant`
--
ALTER TABLE `approvisionnements_carburant`
  ADD PRIMARY KEY (`id_approvisionnement`),
  ADD KEY `id_vehicule` (`id_vehicule`),
  ADD KEY `id_chauffeur` (`id_chauffeur`);

--
-- Index pour la table `assembly_log`
--
ALTER TABLE `assembly_log`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `avis`
--
ALTER TABLE `avis`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `besoins`
--
ALTER TABLE `besoins`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_product_id` (`product_id`),
  ADD KEY `idx_besoin` (`idBesoin`),
  ADD KEY `idx_besoins_reservations` (`product_id`,`quantity_reserved`);

--
-- Index pour la table `bon_commande`
--
ALTER TABLE `bon_commande`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `bon_livraison`
--
ALTER TABLE `bon_livraison`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `booking`
--
ALTER TABLE `booking`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `budget_elements`
--
ALTER TABLE `budget_elements`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `canceled_orders_log`
--
ALTER TABLE `canceled_orders_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `project_id` (`project_id`),
  ADD KEY `canceled_by` (`canceled_by`),
  ADD KEY `canceled_at` (`canceled_at`);

--
-- Index pour la table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `categories_fournisseurs`
--
ALTER TABLE `categories_fournisseurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`);

--
-- Index pour la table `categorie_appels`
--
ALTER TABLE `categorie_appels`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `chauffeurs`
--
ALTER TABLE `chauffeurs`
  ADD PRIMARY KEY (`id_chauffeur`),
  ADD UNIQUE KEY `numero_permis` (`numero_permis`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `statut` (`statut`),
  ADD KEY `idx_chauffeurs_statut` (`statut`) USING BTREE,
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `chefprojet`
--
ALTER TABLE `chefprojet`
  ADD PRIMARY KEY (`id_chef`);

--
-- Index pour la table `client`
--
ALTER TABLE `client`
  ADD PRIMARY KEY (`client_id`);

--
-- Index pour la table `client1`
--
ALTER TABLE `client1`
  ADD PRIMARY KEY (`client_id`);

--
-- Index pour la table `client3`
--
ALTER TABLE `client3`
  ADD PRIMARY KEY (`client_id`);

--
-- Index pour la table `client4`
--
ALTER TABLE `client4`
  ADD PRIMARY KEY (`client_id`);

--
-- Index pour la table `clients`
--
ALTER TABLE `clients`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `clients1`
--
ALTER TABLE `clients1`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `components`
--
ALTER TABLE `components`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `contacts`
--
ALTER TABLE `contacts`
  ADD PRIMARY KEY (`id_contact`);

--
-- Index pour la table `demandeur`
--
ALTER TABLE `demandeur`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `depenses_aes`
--
ALTER TABLE `depenses_aes`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `depense_elements`
--
ALTER TABLE `depense_elements`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `depense_files`
--
ALTER TABLE `depense_files`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `deplacements`
--
ALTER TABLE `deplacements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_vehicule` (`id_vehicule`),
  ADD KEY `id_chauffeur` (`id_chauffeur`);

--
-- Index pour la table `designations`
--
ALTER TABLE `designations`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `devis`
--
ALTER TABLE `devis`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code_devis` (`code_devis`),
  ADD KEY `rapport_id` (`rapport_id`),
  ADD KEY `client_id` (`client_id`);

--
-- Index pour la table `devis_accessoire`
--
ALTER TABLE `devis_accessoire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `devis_finition`
--
ALTER TABLE `devis_finition`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `devis_lignes`
--
ALTER TABLE `devis_lignes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `devis_id` (`devis_id`),
  ADD KEY `ouvrage_id` (`ouvrage_id`);

--
-- Index pour la table `devis_ligne_produits`
--
ALTER TABLE `devis_ligne_produits`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_devis_ligne_id` (`devis_ligne_id`),
  ADD KEY `fk_product_id` (`product_id`);

--
-- Index pour la table `devis_ligne_produits_tmp`
--
ALTER TABLE `devis_ligne_produits_tmp`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `devis_materiaux`
--
ALTER TABLE `devis_materiaux`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `devis_protection`
--
ALTER TABLE `devis_protection`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `dispatch_details`
--
ALTER TABLE `dispatch_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movement_id` (`movement_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `status` (`status`);

--
-- Index pour la table `divers`
--
ALTER TABLE `divers`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_utilisateur` (`id_utilisateur`),
  ADD KEY `id_vehicule` (`id_vehicule`);

--
-- Index pour la table `documents_administratifs`
--
ALTER TABLE `documents_administratifs`
  ADD PRIMARY KEY (`id_document`),
  ADD KEY `id_vehicule` (`id_vehicule`),
  ADD KEY `id_chauffeur` (`id_chauffeur`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `dotationuser`
--
ALTER TABLE `dotationuser`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `elements_site`
--
ALTER TABLE `elements_site`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `email`
--
ALTER TABLE `email`
  ADD PRIMARY KEY (`id_mail`);

--
-- Index pour la table `email_achitecture`
--
ALTER TABLE `email_achitecture`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `email_autre`
--
ALTER TABLE `email_autre`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `email_batiment`
--
ALTER TABLE `email_batiment`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `email_pme`
--
ALTER TABLE `email_pme`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `enlevement`
--
ALTER TABLE `enlevement`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `enlevements_files`
--
ALTER TABLE `enlevements_files`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `enlevement_dispo`
--
ALTER TABLE `enlevement_dispo`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `enlevement_materiaux`
--
ALTER TABLE `enlevement_materiaux`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `enlevement_modifier`
--
ALTER TABLE `enlevement_modifier`
  ADD PRIMARY KEY (`id_modif`);

--
-- Index pour la table `ensemble_equipe_tache`
--
ALTER TABLE `ensemble_equipe_tache`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `entreprises`
--
ALTER TABLE `entreprises`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `entretien`
--
ALTER TABLE `entretien`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `equipe_production`
--
ALTER TABLE `equipe_production`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `etat_stock`
--
ALTER TABLE `etat_stock`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `evolution_project`
--
ALTER TABLE `evolution_project`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `expressions`
--
ALTER TABLE `expressions`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `expression_dym`
--
ALTER TABLE `expression_dym`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expression_dym_designation_date` (`designation`,`created_at`),
  ADD KEY `idx_expression_dym_reservations` (`idExpression`,`quantity_reserved`,`designation`);

--
-- Index pour la table `expression_outil`
--
ALTER TABLE `expression_outil`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `factures`
--
ALTER TABLE `factures`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `facture_items`
--
ALTER TABLE `facture_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `facture_id` (`facture_id`);

--
-- Index pour la table `fiche_reception`
--
ALTER TABLE `fiche_reception`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `finition`
--
ALTER TABLE `finition`
  ADD PRIMARY KEY (`id_materiaux_p`);

--
-- Index pour la table `finition_devis`
--
ALTER TABLE `finition_devis`
  ADD PRIMARY KEY (`id_finition`);

--
-- Index pour la table `fixations`
--
ALTER TABLE `fixations`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nom` (`nom`),
  ADD KEY `idx_credit_fournisseur` (`credit_fournisseur`) USING BTREE,
  ADD KEY `created_by` (`created_by`);

--
-- Index pour la table `fournisseur_categories`
--
ALTER TABLE `fournisseur_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fournisseur_id` (`fournisseur_id`),
  ADD KEY `idx_categorie` (`categorie`);

--
-- Index pour la table `identification_projet`
--
ALTER TABLE `identification_projet`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_expression` (`idExpression`),
  ADD KEY `idx_identification_projet_code` (`idExpression`,`code_projet`);

--
-- Index pour la table `images`
--
ALTER TABLE `images`
  ADD PRIMARY KEY (`id_image`),
  ADD KEY `villa_id` (`villa_id`);

--
-- Index pour la table `invoices`
--
ALTER TABLE `invoices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `upload_date` (`upload_date`),
  ADD KEY `supplier` (`supplier`);

--
-- Index pour la table `itineraires`
--
ALTER TABLE `itineraires`
  ADD PRIMARY KEY (`id_itineraire`),
  ADD KEY `id_reservation` (`id_reservation`);

--
-- Index pour la table `journal_activites`
--
ALTER TABLE `journal_activites`
  ADD PRIMARY KEY (`id_activite`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `maintenance`
--
ALTER TABLE `maintenance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_vehicule` (`id_vehicule`);

--
-- Index pour la table `maintenances`
--
ALTER TABLE `maintenances`
  ADD PRIMARY KEY (`id_maintenance`),
  ADD KEY `id_vehicule` (`id_vehicule`);

--
-- Index pour la table `maison`
--
ALTER TABLE `maison`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `materiaux`
--
ALTER TABLE `materiaux`
  ADD PRIMARY KEY (`id_materiaux_p`);

--
-- Index pour la table `materiaux_accessoire`
--
ALTER TABLE `materiaux_accessoire`
  ADD PRIMARY KEY (`id_materiaux_p`);

--
-- Index pour la table `materiaux_divers`
--
ALTER TABLE `materiaux_divers`
  ADD PRIMARY KEY (`id_materiaux_p`);

--
-- Index pour la table `materiaux_expression`
--
ALTER TABLE `materiaux_expression`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `materiaux_expression2`
--
ALTER TABLE `materiaux_expression2`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `materiaux_p`
--
ALTER TABLE `materiaux_p`
  ADD PRIMARY KEY (`id_materiaux`);

--
-- Index pour la table `materiel_en_bois`
--
ALTER TABLE `materiel_en_bois`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `materiel_fereux`
--
ALTER TABLE `materiel_fereux`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `membre`
--
ALTER TABLE `membre`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `news_images`
--
ALTER TABLE `news_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `news_id` (`news_id`);

--
-- Index pour la table `newuser`
--
ALTER TABLE `newuser`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notification`
--
ALTER TABLE `notification`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notifications_expression`
--
ALTER TABLE `notifications_expression`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `notifications_fonds`
--
ALTER TABLE `notifications_fonds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `appel_fonds_id` (`appel_fonds_id`),
  ADD KEY `idx_notifications_user` (`user_id`,`lu`);

--
-- Index pour la table `notifications_lues`
--
ALTER TABLE `notifications_lues`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `utilisateur_notification` (`id_utilisateur`,`type_notification`,`id_reference`),
  ADD KEY `id_utilisateur` (`id_utilisateur`);

--
-- Index pour la table `operation`
--
ALTER TABLE `operation`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `order_modifications_history`
--
ALTER TABLE `order_modifications_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_id` (`order_id`),
  ADD KEY `idx_expression_id` (`expression_id`),
  ADD KEY `idx_modified_by` (`modified_by`),
  ADD KEY `idx_modified_at` (`modified_at`),
  ADD KEY `idx_order_modifications_search` (`order_id`,`modified_at`);

--
-- Index pour la table `ouvrage`
--
ALTER TABLE `ouvrage`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `ouvrages`
--
ALTER TABLE `ouvrages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `ouvrages_rapport_id_foreign` (`rapport_id`);

--
-- Index pour la table `ouvrage_modifier`
--
ALTER TABLE `ouvrage_modifier`
  ADD PRIMARY KEY (`id_modif`);

--
-- Index pour la table `parametres_systeme`
--
ALTER TABLE `parametres_systeme`
  ADD PRIMARY KEY (`id_parametre`),
  ADD UNIQUE KEY `cle` (`cle`);

--
-- Index pour la table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_telephone` (`telephone`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_expiry` (`expiry`);

--
-- Index pour la table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_label_unique` (`label`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_display_order` (`display_order`),
  ADD KEY `idx_label_active` (`label`,`is_active`),
  ADD KEY `idx_active_order` (`is_active`,`display_order`),
  ADD KEY `idx_created_at` (`created_at`),
  ADD KEY `idx_updated_at` (`updated_at`),
  ADD KEY `idx_active_display` (`is_active`,`display_order`),
  ADD KEY `idx_icon_path` (`icon_path`);

--
-- Index pour la table `pc_clients_visite`
--
ALTER TABLE `pc_clients_visite`
  ADD PRIMARY KEY (`id_client`);

--
-- Index pour la table `pc_tombola_participants`
--
ALTER TABLE `pc_tombola_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_tombola_number` (`numero_tombola`),
  ADD KEY `fk_client_id` (`client_id`);

--
-- Index pour la table `peinture_log`
--
ALTER TABLE `peinture_log`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `personnel`
--
ALTER TABLE `personnel`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `personnels`
--
ALTER TABLE `personnels`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `photos`
--
ALTER TABLE `photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `photos_ouvrage_id_foreign` (`ouvrage_id`);

--
-- Index pour la table `prix_historique`
--
ALTER TABLE `prix_historique`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Index pour la table `product`
--
ALTER TABLE `product`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_quantity_dymmain` (`quantity_dymmain`),
  ADD KEY `idx_quantity_reserved_dymmain` (`quantity_reserved_dymmain`),
  ADD KEY `idx_products_category_name` (`category`,`product_name`),
  ADD KEY `idx_products_name_search` (`product_name`,`quantity`,`quantity_reserved`);

--
-- Index pour la table `product_requests`
--
ALTER TABLE `product_requests`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `product_substitutions`
--
ALTER TABLE `product_substitutions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `material_id` (`material_id`),
  ADD KEY `expression_id` (`expression_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Index pour la table `profile`
--
ALTER TABLE `profile`
  ADD PRIMARY KEY (`id_profile`);

--
-- Index pour la table `proformas`
--
ALTER TABLE `proformas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_achat_materiau` (`achat_materiau_id`),
  ADD KEY `idx_upload_date` (`upload_date`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_upload_user` (`upload_user_id`),
  ADD KEY `idx_fournisseur` (`fournisseur_id`) USING BTREE,
  ADD KEY `idx_product` (`id_product`) USING BTREE,
  ADD KEY `idx_bon_commande_id` (`bon_commande_id`) USING BTREE;

--
-- Index pour la table `project`
--
ALTER TABLE `project`
  ADD PRIMARY KEY (`id_project`);

--
-- Index pour la table `projects`
--
ALTER TABLE `projects`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `project_status`
--
ALTER TABLE `project_status`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idExpression` (`idExpression`);

--
-- Index pour la table `projet1`
--
ALTER TABLE `projet1`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `protection`
--
ALTER TABLE `protection`
  ADD PRIMARY KEY (`id_materiaux_p`);

--
-- Index pour la table `protect_devis_autre`
--
ALTER TABLE `protect_devis_autre`
  ADD PRIMARY KEY (`id_protec`);

--
-- Index pour la table `protect_expression`
--
ALTER TABLE `protect_expression`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `idx_download_reference` (`download_reference`),
  ADD KEY `expression_id` (`expression_id`),
  ADD KEY `fournisseur` (`fournisseur`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `generated_at` (`generated_at`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `fk_purchase_orders_finance_user` (`user_finance_id`),
  ADD KEY `idx_rejected_at` (`rejected_at`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `fk_purchase_orders_rejected_by` (`rejected_by_user_id`),
  ADD KEY `idx_mode_paiement` (`mode_paiement_id`) USING BTREE;

--
-- Index pour la table `rapports`
--
ALTER TABLE `rapports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `rapports_code_projet_unique` (`code_projet`),
  ADD KEY `rapports_client_id_foreign` (`client_id`);

--
-- Index pour la table `rapports_flotte`
--
ALTER TABLE `rapports_flotte`
  ADD PRIMARY KEY (`id`),
  ADD KEY `id_vehicule` (`id_vehicule`),
  ADD KEY `id_chauffeur` (`id_chauffeur`),
  ADD KEY `id_utilisateur` (`maintenance_id`),
  ADD KEY `maintenance_id` (`maintenance_id`);

--
-- Index pour la table `rapport_financier`
--
ALTER TABLE `rapport_financier`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rapport_financier_aes`
--
ALTER TABLE `rapport_financier_aes`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rapport_financier_tharros`
--
ALTER TABLE `rapport_financier_tharros`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `reception_log`
--
ALTER TABLE `reception_log`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `related_expressions`
--
ALTER TABLE `related_expressions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_original_id` (`original_id`),
  ADD KEY `idx_partial_id` (`partial_id`),
  ADD KEY `idx_achat_id` (`achat_id`);

--
-- Index pour la table `reservation`
--
ALTER TABLE `reservation`
  ADD PRIMARY KEY (`id_reservation`);

--
-- Index pour la table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id_reservation`),
  ADD KEY `id_villa` (`id_villa`);

--
-- Index pour la table `reservations_vehicules`
--
ALTER TABLE `reservations_vehicules`
  ADD PRIMARY KEY (`id_reservation`),
  ADD KEY `id_utilisateur` (`id_utilisateur`),
  ADD KEY `id_vehicule` (`id_vehicule`),
  ADD KEY `id_chauffeur` (`id_chauffeur`),
  ADD KEY `idx_reservations_dates` (`date_depart`,`date_retour_prevue`) USING BTREE,
  ADD KEY `reservations_ibfk_4` (`zone_vehicule_id`);

--
-- Index pour la table `revetement_peinture`
--
ALTER TABLE `revetement_peinture`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `rp_acteurs`
--
ALTER TABLE `rp_acteurs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_acteur` (`nom`,`prenom`,`email`);

--
-- Index pour la table `rp_rapport_acteurs`
--
ALTER TABLE `rp_rapport_acteurs`
  ADD PRIMARY KEY (`rapport_id`,`acteur_id`),
  ADD KEY `acteur_id` (`acteur_id`);

--
-- Index pour la table `salarier_drh`
--
ALTER TABLE `salarier_drh`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `sites`
--
ALTER TABLE `sites`
  ADD PRIMARY KEY (`id_site`);

--
-- Index pour la table `soudure_log`
--
ALTER TABLE `soudure_log`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_acteur_entre`
--
ALTER TABLE `stock_acteur_entre`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_acteur_sortie`
--
ALTER TABLE `stock_acteur_sortie`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_ancienne_base`
--
ALTER TABLE `stock_ancienne_base`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_article`
--
ALTER TABLE `stock_article`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_entre`
--
ALTER TABLE `stock_entre`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_globale`
--
ALTER TABLE `stock_globale`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_inventaire`
--
ALTER TABLE `stock_inventaire`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_movement`
--
ALTER TABLE `stock_movement`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `idx_invoice_id` (`invoice_id`),
  ADD KEY `idx_stock_movement_product_date` (`product_id`,`created_at`,`movement_type`);

--
-- Index pour la table `stock_produit4`
--
ALTER TABLE `stock_produit4`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_produit_actuel`
--
ALTER TABLE `stock_produit_actuel`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `stock_returns`
--
ALTER TABLE `stock_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `status` (`status`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `created_at` (`created_at`);

--
-- Index pour la table `stock_returns_history`
--
ALTER TABLE `stock_returns_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `return_id` (`return_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `created_at` (`created_at`);

--
-- Index pour la table `stock_sortie`
--
ALTER TABLE `stock_sortie`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `supplier_returns`
--
ALTER TABLE `supplier_returns`
  ADD PRIMARY KEY (`id`),
  ADD KEY `movement_id` (`movement_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `supplier_id` (`supplier_id`),
  ADD KEY `status` (`status`),
  ADD KEY `created_at` (`created_at`),
  ADD KEY `idx_project_code` (`project_code`),
  ADD KEY `idx_project_id` (`project_id`);

--
-- Index pour la table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `type` (`type`),
  ADD KEY `created_at` (`created_at`);

--
-- Index pour la table `table_rdv2`
--
ALTER TABLE `table_rdv2`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `table_rdv3`
--
ALTER TABLE `table_rdv3`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `table_rdv4`
--
ALTER TABLE `table_rdv4`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `table_rdv5`
--
ALTER TABLE `table_rdv5`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `tache_production`
--
ALTER TABLE `tache_production`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `tombola_participants`
--
ALTER TABLE `tombola_participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_tombola_number` (`numero_tombola`),
  ADD KEY `fk_client_id` (`client_id`);

--
-- Index pour la table `transferts`
--
ALTER TABLE `transferts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `source_project_id` (`source_project_id`),
  ADD KEY `destination_project_id` (`destination_project_id`),
  ADD KEY `status` (`status`),
  ADD KEY `requested_by` (`requested_by`),
  ADD KEY `completed_by` (`completed_by`),
  ADD KEY `canceled_by` (`canceled_by`),
  ADD KEY `created_at` (`created_at`);

--
-- Index pour la table `transfert_history`
--
ALTER TABLE `transfert_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `transfert_id` (`transfert_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `created_at` (`created_at`);

--
-- Index pour la table `transport_log`
--
ALTER TABLE `transport_log`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `upgrade_logs`
--
ALTER TABLE `upgrade_logs`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `role_id` (`role_id`);

--
-- Index pour la table `usersyny`
--
ALTER TABLE `usersyny`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Index pour la table `users_exp`
--
ALTER TABLE `users_exp`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_zone_id` (`zone_id`);

--
-- Index pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  ADD PRIMARY KEY (`id_utilisateur`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `telephone` (`telephone`);

--
-- Index pour la table `vehicules`
--
ALTER TABLE `vehicules`
  ADD PRIMARY KEY (`id_vehicule`),
  ADD UNIQUE KEY `immatriculation` (`immatriculation`),
  ADD KEY `id_zone` (`id_zone`),
  ADD KEY `idx_vehicules_statut` (`statut`) USING BTREE;

--
-- Index pour la table `villas`
--
ALTER TABLE `villas`
  ADD PRIMARY KEY (`id_villa`);

--
-- Index pour la table `villas_fin`
--
ALTER TABLE `villas_fin`
  ADD PRIMARY KEY (`id_villa`),
  ADD KEY `id_site` (`id_site`);

--
-- Index pour la table `welding_log`
--
ALTER TABLE `welding_log`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `x`
--
ALTER TABLE `x`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `zones`
--
ALTER TABLE `zones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `responsable_id` (`responsable_id`),
  ADD KEY `status` (`status`),
  ADD KEY `created_by` (`created_by`);

--
-- Index pour la table `zone_access`
--
ALTER TABLE `zone_access`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_zone` (`user_id`,`zone_id`),
  ADD KEY `zone_id` (`zone_id`),
  ADD KEY `granted_by` (`granted_by`);

--
-- Index pour la table `zone_audit_log`
--
ALTER TABLE `zone_audit_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `zone_id` (`zone_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `created_at` (`created_at`);

--
-- Index pour la table `zone_column_mapping`
--
ALTER TABLE `zone_column_mapping`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `zone_id` (`zone_id`),
  ADD KEY `zone_code` (`zone_code`);

--
-- Index pour la table `zone_vehicules`
--
ALTER TABLE `zone_vehicules`
  ADD PRIMARY KEY (`id`);

--
-- Index pour la table `équipements_électriques`
--
ALTER TABLE `équipements_électriques`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT pour les tables déchargées
--

--
-- AUTO_INCREMENT pour la table `accesoire`
--
ALTER TABLE `accesoire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=100;

--
-- AUTO_INCREMENT pour la table `accessoire`
--
ALTER TABLE `accessoire`
  MODIFY `id_materiaux_p` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `achats_materiaux`
--
ALTER TABLE `achats_materiaux`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=435;

--
-- AUTO_INCREMENT pour la table `aes_files`
--
ALTER TABLE `aes_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `alertes_documents`
--
ALTER TABLE `alertes_documents`
  MODIFY `id_alerte` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `appareillage_électrique`
--
ALTER TABLE `appareillage_électrique`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `appels_fonds`
--
ALTER TABLE `appels_fonds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=62;

--
-- AUTO_INCREMENT pour la table `appels_fonds_elements`
--
ALTER TABLE `appels_fonds_elements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=237;

--
-- AUTO_INCREMENT pour la table `appels_fonds_historique`
--
ALTER TABLE `appels_fonds_historique`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT pour la table `appels_fonds_justificatifs`
--
ALTER TABLE `appels_fonds_justificatifs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT pour la table `appels_fonds_modifications`
--
ALTER TABLE `appels_fonds_modifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `appels_fonds_progression`
--
ALTER TABLE `appels_fonds_progression`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `appels_fonds_supprimes`
--
ALTER TABLE `appels_fonds_supprimes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `appels_fonds_validations`
--
ALTER TABLE `appels_fonds_validations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `approvisionnements`
--
ALTER TABLE `approvisionnements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `approvisionnements_carburant`
--
ALTER TABLE `approvisionnements_carburant`
  MODIFY `id_approvisionnement` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=112;

--
-- AUTO_INCREMENT pour la table `assembly_log`
--
ALTER TABLE `assembly_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=245;

--
-- AUTO_INCREMENT pour la table `avis`
--
ALTER TABLE `avis`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `besoins`
--
ALTER TABLE `besoins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=421;

--
-- AUTO_INCREMENT pour la table `bon_commande`
--
ALTER TABLE `bon_commande`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `bon_livraison`
--
ALTER TABLE `bon_livraison`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `booking`
--
ALTER TABLE `booking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=61;

--
-- AUTO_INCREMENT pour la table `budget_elements`
--
ALTER TABLE `budget_elements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT pour la table `canceled_orders_log`
--
ALTER TABLE `canceled_orders_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=291;

--
-- AUTO_INCREMENT pour la table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=27;

--
-- AUTO_INCREMENT pour la table `categories_fournisseurs`
--
ALTER TABLE `categories_fournisseurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `categorie_appels`
--
ALTER TABLE `categorie_appels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `chauffeurs`
--
ALTER TABLE `chauffeurs`
  MODIFY `id_chauffeur` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `chefprojet`
--
ALTER TABLE `chefprojet`
  MODIFY `id_chef` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `client`
--
ALTER TABLE `client`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT pour la table `client1`
--
ALTER TABLE `client1`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `client3`
--
ALTER TABLE `client3`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT pour la table `client4`
--
ALTER TABLE `client4`
  MODIFY `client_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT pour la table `clients`
--
ALTER TABLE `clients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `clients1`
--
ALTER TABLE `clients1`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=202;

--
-- AUTO_INCREMENT pour la table `components`
--
ALTER TABLE `components`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT pour la table `contacts`
--
ALTER TABLE `contacts`
  MODIFY `id_contact` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `demandeur`
--
ALTER TABLE `demandeur`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=162;

--
-- AUTO_INCREMENT pour la table `depenses_aes`
--
ALTER TABLE `depenses_aes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT pour la table `depense_elements`
--
ALTER TABLE `depense_elements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT pour la table `depense_files`
--
ALTER TABLE `depense_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT pour la table `deplacements`
--
ALTER TABLE `deplacements`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `designations`
--
ALTER TABLE `designations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=581;

--
-- AUTO_INCREMENT pour la table `devis`
--
ALTER TABLE `devis`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT pour la table `devis_accessoire`
--
ALTER TABLE `devis_accessoire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `devis_finition`
--
ALTER TABLE `devis_finition`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `devis_lignes`
--
ALTER TABLE `devis_lignes`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=346;

--
-- AUTO_INCREMENT pour la table `devis_ligne_produits`
--
ALTER TABLE `devis_ligne_produits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10060;

--
-- AUTO_INCREMENT pour la table `devis_ligne_produits_tmp`
--
ALTER TABLE `devis_ligne_produits_tmp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7232;

--
-- AUTO_INCREMENT pour la table `devis_materiaux`
--
ALTER TABLE `devis_materiaux`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=239;

--
-- AUTO_INCREMENT pour la table `devis_protection`
--
ALTER TABLE `devis_protection`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `dispatch_details`
--
ALTER TABLE `dispatch_details`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=225;

--
-- AUTO_INCREMENT pour la table `divers`
--
ALTER TABLE `divers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT pour la table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `documents_administratifs`
--
ALTER TABLE `documents_administratifs`
  MODIFY `id_document` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=51;

--
-- AUTO_INCREMENT pour la table `dotationuser`
--
ALTER TABLE `dotationuser`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `elements_site`
--
ALTER TABLE `elements_site`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT pour la table `email`
--
ALTER TABLE `email`
  MODIFY `id_mail` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `email_achitecture`
--
ALTER TABLE `email_achitecture`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `email_autre`
--
ALTER TABLE `email_autre`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `email_batiment`
--
ALTER TABLE `email_batiment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `email_pme`
--
ALTER TABLE `email_pme`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `enlevement`
--
ALTER TABLE `enlevement`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `enlevements_files`
--
ALTER TABLE `enlevements_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT pour la table `enlevement_dispo`
--
ALTER TABLE `enlevement_dispo`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `enlevement_materiaux`
--
ALTER TABLE `enlevement_materiaux`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `enlevement_modifier`
--
ALTER TABLE `enlevement_modifier`
  MODIFY `id_modif` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `ensemble_equipe_tache`
--
ALTER TABLE `ensemble_equipe_tache`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `entreprises`
--
ALTER TABLE `entreprises`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=157;

--
-- AUTO_INCREMENT pour la table `entretien`
--
ALTER TABLE `entretien`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `equipe_production`
--
ALTER TABLE `equipe_production`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `etat_stock`
--
ALTER TABLE `etat_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT pour la table `evolution_project`
--
ALTER TABLE `evolution_project`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `expressions`
--
ALTER TABLE `expressions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=433;

--
-- AUTO_INCREMENT pour la table `expression_dym`
--
ALTER TABLE `expression_dym`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6553;

--
-- AUTO_INCREMENT pour la table `expression_outil`
--
ALTER TABLE `expression_outil`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `factures`
--
ALTER TABLE `factures`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `facture_items`
--
ALTER TABLE `facture_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `fiche_reception`
--
ALTER TABLE `fiche_reception`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `finition`
--
ALTER TABLE `finition`
  MODIFY `id_materiaux_p` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `finition_devis`
--
ALTER TABLE `finition_devis`
  MODIFY `id_finition` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `fixations`
--
ALTER TABLE `fixations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `fournisseurs`
--
ALTER TABLE `fournisseurs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT pour la table `fournisseur_categories`
--
ALTER TABLE `fournisseur_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT pour la table `identification_projet`
--
ALTER TABLE `identification_projet`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=760;

--
-- AUTO_INCREMENT pour la table `images`
--
ALTER TABLE `images`
  MODIFY `id_image` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=195;

--
-- AUTO_INCREMENT pour la table `invoices`
--
ALTER TABLE `invoices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=115;

--
-- AUTO_INCREMENT pour la table `itineraires`
--
ALTER TABLE `itineraires`
  MODIFY `id_itineraire` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=520;

--
-- AUTO_INCREMENT pour la table `journal_activites`
--
ALTER TABLE `journal_activites`
  MODIFY `id_activite` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3710;

--
-- AUTO_INCREMENT pour la table `login`
--
ALTER TABLE `login`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=53;

--
-- AUTO_INCREMENT pour la table `maintenance`
--
ALTER TABLE `maintenance`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `maintenances`
--
ALTER TABLE `maintenances`
  MODIFY `id_maintenance` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `maison`
--
ALTER TABLE `maison`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT pour la table `materiaux`
--
ALTER TABLE `materiaux`
  MODIFY `id_materiaux_p` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=79;

--
-- AUTO_INCREMENT pour la table `materiaux_accessoire`
--
ALTER TABLE `materiaux_accessoire`
  MODIFY `id_materiaux_p` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `materiaux_divers`
--
ALTER TABLE `materiaux_divers`
  MODIFY `id_materiaux_p` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT pour la table `materiaux_expression`
--
ALTER TABLE `materiaux_expression`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `materiaux_expression2`
--
ALTER TABLE `materiaux_expression2`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `materiaux_p`
--
ALTER TABLE `materiaux_p`
  MODIFY `id_materiaux` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `materiel_en_bois`
--
ALTER TABLE `materiel_en_bois`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `materiel_fereux`
--
ALTER TABLE `materiel_fereux`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=128;

--
-- AUTO_INCREMENT pour la table `membre`
--
ALTER TABLE `membre`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `news_images`
--
ALTER TABLE `news_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT pour la table `newuser`
--
ALTER TABLE `newuser`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT pour la table `notification`
--
ALTER TABLE `notification`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `notifications_expression`
--
ALTER TABLE `notifications_expression`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=97;

--
-- AUTO_INCREMENT pour la table `notifications_fonds`
--
ALTER TABLE `notifications_fonds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=104;

--
-- AUTO_INCREMENT pour la table `notifications_lues`
--
ALTER TABLE `notifications_lues`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=300;

--
-- AUTO_INCREMENT pour la table `operation`
--
ALTER TABLE `operation`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT pour la table `order_modifications_history`
--
ALTER TABLE `order_modifications_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `ouvrage`
--
ALTER TABLE `ouvrage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT pour la table `ouvrages`
--
ALTER TABLE `ouvrages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=284;

--
-- AUTO_INCREMENT pour la table `ouvrage_modifier`
--
ALTER TABLE `ouvrage_modifier`
  MODIFY `id_modif` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT pour la table `parametres_systeme`
--
ALTER TABLE `parametres_systeme`
  MODIFY `id_parametre` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `pc_clients_visite`
--
ALTER TABLE `pc_clients_visite`
  MODIFY `id_client` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=259;

--
-- AUTO_INCREMENT pour la table `pc_tombola_participants`
--
ALTER TABLE `pc_tombola_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=242;

--
-- AUTO_INCREMENT pour la table `peinture_log`
--
ALTER TABLE `peinture_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `personnel`
--
ALTER TABLE `personnel`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;

--
-- AUTO_INCREMENT pour la table `personnels`
--
ALTER TABLE `personnels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT pour la table `photos`
--
ALTER TABLE `photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=381;

--
-- AUTO_INCREMENT pour la table `prix_historique`
--
ALTER TABLE `prix_historique`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `product`
--
ALTER TABLE `product`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT pour la table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2677;

--
-- AUTO_INCREMENT pour la table `product_requests`
--
ALTER TABLE `product_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `product_substitutions`
--
ALTER TABLE `product_substitutions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `profile`
--
ALTER TABLE `profile`
  MODIFY `id_profile` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `proformas`
--
ALTER TABLE `proformas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=77;

--
-- AUTO_INCREMENT pour la table `projects`
--
ALTER TABLE `projects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT pour la table `project_status`
--
ALTER TABLE `project_status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT pour la table `projet1`
--
ALTER TABLE `projet1`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `protection`
--
ALTER TABLE `protection`
  MODIFY `id_materiaux_p` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT pour la table `protect_devis_autre`
--
ALTER TABLE `protect_devis_autre`
  MODIFY `id_protec` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `protect_expression`
--
ALTER TABLE `protect_expression`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=266;

--
-- AUTO_INCREMENT pour la table `rapports`
--
ALTER TABLE `rapports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

--
-- AUTO_INCREMENT pour la table `rapports_flotte`
--
ALTER TABLE `rapports_flotte`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `rapport_financier`
--
ALTER TABLE `rapport_financier`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT pour la table `rapport_financier_aes`
--
ALTER TABLE `rapport_financier_aes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pour la table `rapport_financier_tharros`
--
ALTER TABLE `rapport_financier_tharros`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT pour la table `reception_log`
--
ALTER TABLE `reception_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `related_expressions`
--
ALTER TABLE `related_expressions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `reservation`
--
ALTER TABLE `reservation`
  MODIFY `id_reservation` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=76;

--
-- AUTO_INCREMENT pour la table `reservations_vehicules`
--
ALTER TABLE `reservations_vehicules`
  MODIFY `id_reservation` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=520;

--
-- AUTO_INCREMENT pour la table `revetement_peinture`
--
ALTER TABLE `revetement_peinture`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `rp_acteurs`
--
ALTER TABLE `rp_acteurs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT pour la table `salarier_drh`
--
ALTER TABLE `salarier_drh`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `soudure_log`
--
ALTER TABLE `soudure_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `stock_acteur_entre`
--
ALTER TABLE `stock_acteur_entre`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `stock_acteur_sortie`
--
ALTER TABLE `stock_acteur_sortie`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT pour la table `stock_ancienne_base`
--
ALTER TABLE `stock_ancienne_base`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=332;

--
-- AUTO_INCREMENT pour la table `stock_article`
--
ALTER TABLE `stock_article`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `stock_entre`
--
ALTER TABLE `stock_entre`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `stock_globale`
--
ALTER TABLE `stock_globale`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT pour la table `stock_inventaire`
--
ALTER TABLE `stock_inventaire`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT pour la table `stock_movement`
--
ALTER TABLE `stock_movement`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3399;

--
-- AUTO_INCREMENT pour la table `stock_produit4`
--
ALTER TABLE `stock_produit4`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=446;

--
-- AUTO_INCREMENT pour la table `stock_produit_actuel`
--
ALTER TABLE `stock_produit_actuel`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `stock_returns`
--
ALTER TABLE `stock_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `stock_returns_history`
--
ALTER TABLE `stock_returns_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `stock_sortie`
--
ALTER TABLE `stock_sortie`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT pour la table `supplier_returns`
--
ALTER TABLE `supplier_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT pour la table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5739;

--
-- AUTO_INCREMENT pour la table `table_rdv2`
--
ALTER TABLE `table_rdv2`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=78;

--
-- AUTO_INCREMENT pour la table `table_rdv3`
--
ALTER TABLE `table_rdv3`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT pour la table `table_rdv4`
--
ALTER TABLE `table_rdv4`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT pour la table `table_rdv5`
--
ALTER TABLE `table_rdv5`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `tache_production`
--
ALTER TABLE `tache_production`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT pour la table `tombola_participants`
--
ALTER TABLE `tombola_participants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT pour la table `transferts`
--
ALTER TABLE `transferts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `transfert_history`
--
ALTER TABLE `transfert_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `transport_log`
--
ALTER TABLE `transport_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=26;

--
-- AUTO_INCREMENT pour la table `upgrade_logs`
--
ALTER TABLE `upgrade_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT pour la table `usersyny`
--
ALTER TABLE `usersyny`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT pour la table `users_exp`
--
ALTER TABLE `users_exp`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT pour la table `utilisateurs`
--
ALTER TABLE `utilisateurs`
  MODIFY `id_utilisateur` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=45;

--
-- AUTO_INCREMENT pour la table `vehicules`
--
ALTER TABLE `vehicules`
  MODIFY `id_vehicule` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT pour la table `villas`
--
ALTER TABLE `villas`
  MODIFY `id_villa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=55;

--
-- AUTO_INCREMENT pour la table `villas_fin`
--
ALTER TABLE `villas_fin`
  MODIFY `id_villa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT pour la table `welding_log`
--
ALTER TABLE `welding_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `x`
--
ALTER TABLE `x`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT pour la table `zones`
--
ALTER TABLE `zones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT pour la table `zone_access`
--
ALTER TABLE `zone_access`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=229;

--
-- AUTO_INCREMENT pour la table `zone_audit_log`
--
ALTER TABLE `zone_audit_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT pour la table `zone_column_mapping`
--
ALTER TABLE `zone_column_mapping`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT pour la table `zone_vehicules`
--
ALTER TABLE `zone_vehicules`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT pour la table `équipements_électriques`
--
ALTER TABLE `équipements_électriques`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Contraintes pour les tables déchargées
--

--
-- Contraintes pour la table `alertes_documents`
--
ALTER TABLE `alertes_documents`
  ADD CONSTRAINT `alertes_documents_ibfk_1` FOREIGN KEY (`id_document`) REFERENCES `documents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `appels_fonds`
--
ALTER TABLE `appels_fonds`
  ADD CONSTRAINT `appels_fonds_admin_fk` FOREIGN KEY (`validé_par_admin`) REFERENCES `users_exp` (`id`),
  ADD CONSTRAINT `appels_fonds_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users_exp` (`id`),
  ADD CONSTRAINT `appels_fonds_ibfk_2` FOREIGN KEY (`validé_par`) REFERENCES `users_exp` (`id`),
  ADD CONSTRAINT `fk_appels_categorie` FOREIGN KEY (`categorie_id`) REFERENCES `categorie_appels` (`id`),
  ADD CONSTRAINT `fk_validateur_effectif` FOREIGN KEY (`validateur_effectif_id`) REFERENCES `users_exp` (`id`);

--
-- Contraintes pour la table `appels_fonds_elements`
--
ALTER TABLE `appels_fonds_elements`
  ADD CONSTRAINT `appels_fonds_elements_admin_fk` FOREIGN KEY (`validé_par_admin`) REFERENCES `users_exp` (`id`),
  ADD CONSTRAINT `appels_fonds_elements_ibfk_1` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appels_fonds_elements_ibfk_2` FOREIGN KEY (`validé_par`) REFERENCES `users_exp` (`id`);

--
-- Contraintes pour la table `appels_fonds_historique`
--
ALTER TABLE `appels_fonds_historique`
  ADD CONSTRAINT `appels_fonds_historique_ibfk_1` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appels_fonds_historique_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users_exp` (`id`);

--
-- Contraintes pour la table `appels_fonds_justificatifs`
--
ALTER TABLE `appels_fonds_justificatifs`
  ADD CONSTRAINT `appels_fonds_justificatifs_ibfk_1` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `appels_fonds_modifications`
--
ALTER TABLE `appels_fonds_modifications`
  ADD CONSTRAINT `fk_modifications_appel` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_modifications_element` FOREIGN KEY (`element_id`) REFERENCES `appels_fonds_elements` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_modifications_user` FOREIGN KEY (`modifie_par`) REFERENCES `users_exp` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `appels_fonds_progression`
--
ALTER TABLE `appels_fonds_progression`
  ADD CONSTRAINT `appels_fonds_progression_ibfk_1` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `appels_fonds_validations`
--
ALTER TABLE `appels_fonds_validations`
  ADD CONSTRAINT `appels_fonds_validations_ibfk_1` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appels_fonds_validations_ibfk_2` FOREIGN KEY (`element_id`) REFERENCES `appels_fonds_elements` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `approvisionnements`
--
ALTER TABLE `approvisionnements`
  ADD CONSTRAINT `approvisionnements_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `approvisionnements_carburant`
--
ALTER TABLE `approvisionnements_carburant`
  ADD CONSTRAINT `approvisionnements_carburant_ibfk_1` FOREIGN KEY (`id_chauffeur`) REFERENCES `chauffeurs` (`id_chauffeur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `approvisionnements_carburant_ibfk_2` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `chauffeurs`
--
ALTER TABLE `chauffeurs`
  ADD CONSTRAINT `chauffeurs_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `deplacements`
--
ALTER TABLE `deplacements`
  ADD CONSTRAINT `deplacements_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`),
  ADD CONSTRAINT `deplacements_ibfk_2` FOREIGN KEY (`id_chauffeur`) REFERENCES `chauffeurs` (`id_chauffeur`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `devis`
--
ALTER TABLE `devis`
  ADD CONSTRAINT `devis_ibfk_1` FOREIGN KEY (`rapport_id`) REFERENCES `rapports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `devis_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `devis_lignes`
--
ALTER TABLE `devis_lignes`
  ADD CONSTRAINT `devis_lignes_ibfk_1` FOREIGN KEY (`devis_id`) REFERENCES `devis` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `devis_lignes_ibfk_2` FOREIGN KEY (`ouvrage_id`) REFERENCES `ouvrages` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `devis_ligne_produits`
--
ALTER TABLE `devis_ligne_produits`
  ADD CONSTRAINT `fk_devis_ligne_id` FOREIGN KEY (`devis_ligne_id`) REFERENCES `devis_lignes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_product_id` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_documents_vehicules` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `documents_administratifs`
--
ALTER TABLE `documents_administratifs`
  ADD CONSTRAINT `documents_administratifs_ibfk_1` FOREIGN KEY (`id_chauffeur`) REFERENCES `chauffeurs` (`id_chauffeur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `documents_administratifs_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `documents_administratifs_ibfk_3` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `facture_items`
--
ALTER TABLE `facture_items`
  ADD CONSTRAINT `facture_items_ibfk_1` FOREIGN KEY (`facture_id`) REFERENCES `factures` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `fournisseur_categories`
--
ALTER TABLE `fournisseur_categories`
  ADD CONSTRAINT `fk_fournisseur` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `itineraires`
--
ALTER TABLE `itineraires`
  ADD CONSTRAINT `itineraires_ibfk_1` FOREIGN KEY (`id_reservation`) REFERENCES `reservations_vehicules` (`id_reservation`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `maintenance`
--
ALTER TABLE `maintenance`
  ADD CONSTRAINT `maintenance_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `maintenances`
--
ALTER TABLE `maintenances`
  ADD CONSTRAINT `maintenances_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `news_images`
--
ALTER TABLE `news_images`
  ADD CONSTRAINT `news_images_ibfk_1` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`);

--
-- Contraintes pour la table `notifications_fonds`
--
ALTER TABLE `notifications_fonds`
  ADD CONSTRAINT `notifications_fonds_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users_exp` (`id`),
  ADD CONSTRAINT `notifications_fonds_ibfk_2` FOREIGN KEY (`appel_fonds_id`) REFERENCES `appels_fonds` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `notifications_lues`
--
ALTER TABLE `notifications_lues`
  ADD CONSTRAINT `notifications_lues_ibfk_1` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE CASCADE;

--
-- Contraintes pour la table `ouvrages`
--
ALTER TABLE `ouvrages`
  ADD CONSTRAINT `ouvrages_rapport_id_foreign` FOREIGN KEY (`rapport_id`) REFERENCES `rapports` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `photos`
--
ALTER TABLE `photos`
  ADD CONSTRAINT `photos_ouvrage_id_foreign` FOREIGN KEY (`ouvrage_id`) REFERENCES `ouvrages` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `proformas`
--
ALTER TABLE `proformas`
  ADD CONSTRAINT `fk_proforma_achat` FOREIGN KEY (`achat_materiau_id`) REFERENCES `achats_materiaux` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `purchase_orders`
--
ALTER TABLE `purchase_orders`
  ADD CONSTRAINT `fk_purchase_orders_finance_user` FOREIGN KEY (`user_finance_id`) REFERENCES `users_exp` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_purchase_orders_rejected_by` FOREIGN KEY (`rejected_by_user_id`) REFERENCES `users_exp` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_purchase_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users_exp` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `rapports`
--
ALTER TABLE `rapports`
  ADD CONSTRAINT `rapports_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients1` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `rapports_flotte`
--
ALTER TABLE `rapports_flotte`
  ADD CONSTRAINT `rapports_ibfk_1` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `rapports_ibfk_2` FOREIGN KEY (`id_chauffeur`) REFERENCES `chauffeurs` (`id_chauffeur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `rapports_ibfk_3` FOREIGN KEY (`maintenance_id`) REFERENCES `maintenance` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Contraintes pour la table `reservations_vehicules`
--
ALTER TABLE `reservations_vehicules`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`id_chauffeur`) REFERENCES `chauffeurs` (`id_chauffeur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`id_utilisateur`) REFERENCES `utilisateurs` (`id_utilisateur`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`id_vehicule`) REFERENCES `vehicules` (`id_vehicule`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `reservations_ibfk_4` FOREIGN KEY (`zone_vehicule_id`) REFERENCES `zone_vehicules` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Contraintes pour la table `rp_rapport_acteurs`
--
ALTER TABLE `rp_rapport_acteurs`
  ADD CONSTRAINT `rp_rapport_acteurs_ibfk_1` FOREIGN KEY (`rapport_id`) REFERENCES `rapports` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `rp_rapport_acteurs_ibfk_2` FOREIGN KEY (`acteur_id`) REFERENCES `rp_acteurs` (`id`) ON DELETE CASCADE;

--
-- Contraintes pour la table `transferts`
--
ALTER TABLE `transferts`
  ADD CONSTRAINT `fk_transferts_canceled_by` FOREIGN KEY (`canceled_by`) REFERENCES `users_exp` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transferts_completed_by` FOREIGN KEY (`completed_by`) REFERENCES `users_exp` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transferts_destination_project` FOREIGN KEY (`destination_project_id`) REFERENCES `identification_projet` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transferts_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transferts_requested_by` FOREIGN KEY (`requested_by`) REFERENCES `users_exp` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_transferts_source_project` FOREIGN KEY (`source_project_id`) REFERENCES `identification_projet` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
