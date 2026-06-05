-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: tunivoyagee
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `categorie`
--

DROP TABLE IF EXISTS `categorie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categorie` (
  `idCategorie` int(11) NOT NULL AUTO_INCREMENT,
  `service` varchar(20) NOT NULL,
  PRIMARY KEY (`idCategorie`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categorie`
--

LOCK TABLES `categorie` WRITE;
/*!40000 ALTER TABLE `categorie` DISABLE KEYS */;
INSERT INTO `categorie` VALUES (1,'campingg'),(2,'koussay'),(3,'campingg'),(4,'hedi'),(5,'eee');
/*!40000 ALTER TABLE `categorie` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chatbot_conversations`
--

DROP TABLE IF EXISTS `chatbot_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chatbot_conversations` (
  `id_chatbot_conversation` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT 'Nouvelle discussion',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_chatbot_conversation`),
  KEY `idx_chatbot_conversations_user_updated` (`id_user`,`updated_at`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chatbot_conversations`
--

LOCK TABLES `chatbot_conversations` WRITE;
/*!40000 ALTER TABLE `chatbot_conversations` DISABLE KEYS */;
INSERT INTO `chatbot_conversations` VALUES (1,54,'donnez moi la meilleur mer en tunisie','2026-03-27 16:26:55','2026-03-27 16:27:57'),(2,54,'qui est sabri lamouchi','2026-03-27 16:28:02','2026-03-27 16:28:23'),(3,46,'Nouvelle discussion','2026-03-27 16:29:32','2026-03-27 16:29:32');
/*!40000 ALTER TABLE `chatbot_conversations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chatbot_messages`
--

DROP TABLE IF EXISTS `chatbot_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chatbot_messages` (
  `id_chatbot_message` int(11) NOT NULL AUTO_INCREMENT,
  `id_chatbot_conversation` int(11) NOT NULL,
  `sender_role` varchar(20) NOT NULL,
  `content` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_chatbot_message`),
  KEY `idx_chatbot_messages_conversation_created` (`id_chatbot_conversation`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chatbot_messages`
--

LOCK TABLES `chatbot_messages` WRITE;
/*!40000 ALTER TABLE `chatbot_messages` DISABLE KEYS */;
INSERT INTO `chatbot_messages` VALUES (1,1,'assistant','Bonjour ! Je suis votre assistant TuniVoyage specialise sur la Tunisie. Comment puis-je vous aider aujourd\'hui ?','2026-03-27 16:26:55'),(2,1,'user','donnez moi la meilleur mer en tunisie','2026-03-27 16:27:12'),(3,1,'assistant','La Tunisie est connue pour ses belles plages et ses mers cristallines. Il est difficile de désigner une seule \"meilleure\" mer en Tunisie, car cela dépend des préférences personnelles et de ce que vous recherchez. Cependant, voici quelques-unes des mers les plus populaires en Tunisie :\n\n* La mer Méditerranée, qui borde la côte nord de la Tunisie, est connue pour ses eaux calmes et ses plages de sable fin. Les villes de Hammamet, Sousse et Monastir sont des destinations très prisées pour leurs plages méditerranéennes.\n* Le golfe de Gabès, situé au sud-est de la Tunisie, est une autre mer très appréciée pour ses eaux chaudes et ses plages de sable blanc. Les îles de Djerba et de Zarzis sont des destinations de rêve pour les amoureux de la mer.\n* La mer de Sfax, située au centre-est de la Tunisie, est connue pour ses eaux profondes et ses plages rocheuses. C\'est un endroit idéal pour les amateurs de plongée et de pêche.\n\nEn résumé, la meilleure mer en Tunisie dépend de vos préférences et de ce que vous recherchez. Mais en général, la Tunisie offre une grande variété de mers et de plages pour tous les goûts et les budgets.','2026-03-27 16:27:16'),(4,1,'user','ou se trouve bizerte','2026-03-27 16:27:55'),(5,1,'assistant','Bienvenue ! Bizerte est une ville située dans le nord de la Tunisie, à environ 65 kilomètres au nord de la capitale, Tunis. Elle est la capitale du gouvernorat de Bizerte et est connue pour son port historique, ses plages et son patrimoine culturel riche. Bizerte est également une ville stratégique, car elle est située à l\'entrée du canal de Bizerte, qui relie la mer Méditerranée au lac de Bizerte. La ville offre une belle combinaison de histoire, de culture et de paysages naturels, ce qui en fait une destination touristique intéressante pour les visiteurs de la Tunisie.','2026-03-27 16:27:57'),(6,2,'assistant','Bonjour ! Je suis votre assistant TuniVoyage specialise sur la Tunisie. Comment puis-je vous aider aujourd\'hui ?','2026-03-27 16:28:02'),(7,2,'user','qui est sabri lamouchi','2026-03-27 16:28:21'),(8,2,'assistant','Sabri Lamouchi est un footballeur tunisien reconverti en entraîneur. Il est né le 9 novembre 1971 à Livry-Gargan, en France. Lamouchi a joué pour l\'équipe nationale de Tunisie et a également entraîné plusieurs clubs, dont le Rennes FC et l\'équipe nationale de Tunisie. Il est connu pour son style de jeu offensif et son expérience en tant que joueur et entraîneur. Actuellement, il est l\'entraîneur de l\'équipe nationale de Tunisie.','2026-03-27 16:28:23'),(9,3,'assistant','Bonjour ! Je suis votre assistant TuniVoyage specialise sur la Tunisie. Comment puis-je vous aider aujourd\'hui ?','2026-03-27 16:29:32');
/*!40000 ALTER TABLE `chatbot_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commande`
--

DROP TABLE IF EXISTS `commande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `commande` (
  `idCommande` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) DEFAULT NULL,
  `dateCommande` datetime DEFAULT current_timestamp(),
  `statut` varchar(20) DEFAULT 'EN_ATTENTE',
  `nom` varchar(200) NOT NULL,
  `prenom` varchar(200) NOT NULL,
  `CIN` int(11) NOT NULL,
  `localisation` varchar(200) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `modePaiement` varchar(50) DEFAULT NULL,
  `fraisLivraison` float DEFAULT 0,
  `montantHT` float DEFAULT NULL,
  `montantTVA` float DEFAULT NULL,
  `montantTTC` float DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`idCommande`),
  UNIQUE KEY `reference` (`reference`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `commande_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commande`
--

LOCK TABLES `commande` WRITE;
/*!40000 ALTER TABLE `commande` DISABLE KEYS */;
INSERT INTO `commande` VALUES (1,'TV-20260215065145-579','2026-02-15 06:51:45','VALIDEE','aa','aaa',12345678,'aaaa','22222222','add@gmail.com','CB',8,40,7.6,55.6,1),(2,'TV-20260301114705-417','2026-03-01 11:47:05','VALIDEE','hedi','Client',1,'36.787601, 10.103087','20805030','hedi@gmail.com','ESPECES',7,80,15.2,102.2,NULL),(3,'TV-20260301115601-475','2026-03-01 11:56:01','VALIDEE','hedi','Client',30,'sidi hassine','20805030','hedi.tunivoyage.com@gmail.com','ESPECES',0,120,22.8,142.8,NULL),(4,'TV-20260301120846-731','2026-03-01 12:08:46','VALIDEE','hedi','Client',27,'sidi hassine','20805030','hedi0024@gmail.com','ESPECES',0,50,9.5,59.5,NULL),(5,'TV-20260301120921-775','2026-03-01 12:09:21','EN_ATTENTE','hedi','Client',27,'sidi hassine','20805030','hedi0024@gmail.com','ESPECES',0,40,7.6,47.6,NULL),(6,'TV-20260301121858-372','2026-03-01 12:18:58','EN_ATTENTE','mustapha','Client',2,'zgh','20805030','mustapha@gmail.com','ESPECES',0,50,9.5,59.5,NULL),(7,'CART-20260301195026-509','2026-03-01 19:50:26','PANIER_SAUVE','CLIENT','ANONYME',11111111,'Panier sauvegarde lors deconnexion',NULL,NULL,'NON_DEFINI',0,40,7.6,47.6,NULL),(8,'TV-20260301200915-307','2026-03-01 20:09:15','EN_ATTENTE','hedi','el mouldi',5,'sidi hassine','20805030',NULL,'ESPECES',0,40,7.6,47.6,NULL),(9,'TV-20260301203057-609','2026-03-01 20:30:57','VALIDEE','hedi','mouldi',110022,'sidi hassine','20805030','hedi@gmail.com','ESPECES',7,100,19,126,NULL),(10,'TV-20260301205226-450','2026-03-01 20:52:26','EN_ATTENTE','hedi','de',0,'ssss','20805030','hedi@gmail.com','ESPECES',0,80,15.2,95.2,NULL),(11,'TV-20260301210503-891','2026-03-01 21:05:03','EN_ATTENTE','hedi','eda',0,'36.790797, 10.101328','20805030','hedi@gmail.com','VIREMENT',0,40,7.6,47.6,NULL),(12,'CART-20260301214320-903','2026-03-01 21:43:20','PANIER_SAUVE','CLIENT','ANONYME',11111111,'Panier sauvegarde lors deconnexion',NULL,NULL,'NON_DEFINI',0,50,9.5,59.5,NULL),(13,'TV-20260302105929-406','2026-03-02 10:59:29','EN_ATTENTE','hedi','hedi',0,'36.805436, 10.101242','20805030','hedi@gmail.com','ESPECES',7,50,9.5,66.5,NULL),(14,'TV-20260302170728-358','2026-03-02 17:07:28','VALIDEE','hedi','hedi',0,'sidi hassine','20805030','hedi@gmail.com','CB',7,50,9.5,66.5,NULL),(15,'TV-20260302171248-834','2026-03-02 17:12:48','EN_ATTENTE','hedi','hedi',0,'eee','20805030','hedi@gmail.com','VIREMENT',0,45,8.55,53.55,NULL),(16,'TV-20260302171321-570','2026-03-02 17:13:21','EN_ATTENTE','hedi','hedi',0,'hhh','20805030','hedi@gmail.com','CB',0,50,9.5,59.5,NULL),(17,'TV-20260302193750-467','2026-03-02 19:37:50','EN_ATTENTE','hedi','hedi',0,'sidi hassine','20805030','hedielmouldi04@gmail.com','CB',0,95,18.05,113.05,NULL),(18,'TV-20260302224615-389','2026-03-02 22:46:15','VALIDEE','hedi','hedi',0,'36.771892, 10.144501','20805030','hedielmouldi04@gmail.com','CB',7,50,9.5,66.5,NULL),(19,'TV-20260303201521-951','2026-03-03 20:15:21','EN_ATTENTE','hedi','hedi',0,'36.752639, 10.075150','20805030','hedielmouldi04@gmail.com','ESPECES',0,50,9.5,59.5,NULL);
/*!40000 ALTER TABLE `commande` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commende`
--

DROP TABLE IF EXISTS `commende`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `commende` (
  `IDCommende` int(11) NOT NULL AUTO_INCREMENT,
  `IDmateriel` int(11) NOT NULL,
  `prixTotale` float NOT NULL,
  `nom` varchar(200) NOT NULL,
  `prenom` varchar(200) NOT NULL,
  `localisation` varchar(200) NOT NULL,
  `CIN` int(11) NOT NULL,
  PRIMARY KEY (`IDCommende`),
  KEY `IDmateriel` (`IDmateriel`),
  CONSTRAINT `commende_materiel_fk` FOREIGN KEY (`IDmateriel`) REFERENCES `materiel` (`idMateriel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commende`
--

LOCK TABLES `commende` WRITE;
/*!40000 ALTER TABLE `commende` DISABLE KEYS */;
/*!40000 ALTER TABLE `commende` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `comments` (
  `id_comments` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `parent_comment_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_comments`),
  KEY `post_id` (`post_id`),
  KEY `user_id` (`user_id`),
  KEY `parent_comment_id` (`parent_comment_id`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`),
  CONSTRAINT `comments_ibfk_3` FOREIGN KEY (`parent_comment_id`) REFERENCES `comments` (`id_comments`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `conversations_view`
--

DROP TABLE IF EXISTS `conversations_view`;
/*!50001 DROP VIEW IF EXISTS `conversations_view`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `conversations_view` AS SELECT
 1 AS `user1`,
  1 AS `user2`,
  1 AS `last_message_date`,
  1 AS `last_message` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `destination`
--

DROP TABLE IF EXISTS `destination`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `destination` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) DEFAULT NULL,
  `region` varchar(100) DEFAULT '',
  `description` text DEFAULT NULL,
  `duree` varchar(50) DEFAULT NULL,
  `difficulte` varchar(50) DEFAULT NULL,
  `type_destination_id` int(11) DEFAULT NULL,
  `ville` varchar(50) DEFAULT NULL,
  `adresse` varchar(100) DEFAULT NULL,
  `date_voyage` timestamp NULL DEFAULT NULL,
  `statut` varchar(50) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `note` decimal(2,1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `type_destination_id` (`type_destination_id`),
  CONSTRAINT `destination_type_fk` FOREIGN KEY (`type_destination_id`) REFERENCES `type_destination` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `destination`
--

LOCK TABLES `destination` WRITE;
/*!40000 ALTER TABLE `destination` DISABLE KEYS */;
INSERT INTO `destination` VALUES (31,'Djerba','Nord-Ouest','Sentiers en forêt et paysages verts du Nord-Ouest.','2 jours','Modérée',4,'Djerba','Kroumirie','2026-02-15 14:02:37','Actif','https://images.unsplash.com/photo-1745999739867-06d3ae08d476?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w4ODYxNDd8MHwxfHNlYXJjaHwxfHxEamVyYmElMjBUdW5pc2lhfGVufDB8MHx8fDE3NzI0Njg2MDJ8MA&ixlib=rb-4.1.0&q=80&w=400',3.0),(32,'Zaghouan','Nord-Est','Randonnée alpine au sud de Tunis.','1 jour','Technique/Difficile',1,'zaghouan','Jebel Ressas','2026-02-15 14:02:37','Actif','https://images.unsplash.com/photo-1726428977720-1f15a5a2559e?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w4ODYxNDd8MHwxfHNlYXJjaHw1fHx6YWdob3VhbiUyMFR1bmlzaWF8ZW58MHwwfHx8MTc3MjQ2ODYxNnww&ixlib=rb-4.1.0&q=80&w=400',4.6),(33,'Île de Djerba','Sud','Plages et culture sur l\'île des Lotophages.','2 jours','Facile/Familiale',2,'Djerba','Houmt Souk','2026-02-15 14:02:37','Actif','https://images.unsplash.com/photo-1745999739867-06d3ae08d476?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w4ODYxNDd8MHwxfHNlYXJjaHwxfHxEamVyYmElMjBUdW5pc2lhfGVufDB8MHx8fDE3NzI0Njg2MDJ8MA&ixlib=rb-4.1.0&q=80&w=400',4.5),(34,'mestirrrr','centre','mezyena','2jours','facile',1,'monastir','mestirr','2026-02-15 20:36:56','dispo','https://images.unsplash.com/photo-1653173449794-09b4ec96a17f?crop=entropy&cs=tinysrgb&fit=max&fm=jpg&ixid=M3w4ODYxNDd8MHwxfHNlYXJjaHwxfHxtb25hc3RpciUyMFR1bmlzaWF8ZW58MHwwfHx8MTc3MjU2NTMzNXww&ixlib=rb-4.1.0&q=80&w=400',4.0);
/*!40000 ALTER TABLE `destination` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ligne_commande`
--

DROP TABLE IF EXISTS `ligne_commande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ligne_commande` (
  `idLigne` int(11) NOT NULL AUTO_INCREMENT,
  `idCommande` int(11) NOT NULL,
  `idMateriel` int(11) NOT NULL,
  `quantite` int(11) NOT NULL,
  `prixUnitaire` float NOT NULL,
  `sousTotal` float NOT NULL,
  PRIMARY KEY (`idLigne`),
  KEY `idCommande` (`idCommande`),
  KEY `idMateriel` (`idMateriel`),
  CONSTRAINT `ligne_commande_commande_fk` FOREIGN KEY (`idCommande`) REFERENCES `commande` (`idCommande`),
  CONSTRAINT `ligne_commande_materiel_fk` FOREIGN KEY (`idMateriel`) REFERENCES `materiel` (`idMateriel`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ligne_commande`
--

LOCK TABLES `ligne_commande` WRITE;
/*!40000 ALTER TABLE `ligne_commande` DISABLE KEYS */;
INSERT INTO `ligne_commande` VALUES (1,1,1,1,40,40),(2,2,1,2,40,80),(3,3,1,3,40,120),(4,4,4,1,50,50),(5,5,1,1,40,40),(6,6,4,1,50,50),(7,7,1,1,40,40),(8,8,1,1,40,40),(9,9,4,2,50,100),(10,10,1,2,40,80),(11,11,1,1,40,40),(12,12,6,1,50,50),(13,13,4,1,50,50),(14,14,6,1,50,50),(15,15,5,1,45,45),(16,16,6,1,50,50),(17,17,6,1,50,50),(18,17,5,1,45,45),(19,18,6,1,50,50),(20,19,6,1,50,50);
/*!40000 ALTER TABLE `ligne_commande` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `likes`
--

DROP TABLE IF EXISTS `likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `likes` (
  `id_likes` int(11) NOT NULL AUTO_INCREMENT,
  `post_id` int(11) NOT NULL,
  `message_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(20) DEFAULT 'JAIME',
  PRIMARY KEY (`id_likes`),
  UNIQUE KEY `unique_like` (`post_id`,`user_id`),
  KEY `post_id` (`post_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `likes_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `posts` (`post_id`),
  CONSTRAINT `likes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `likes`
--

LOCK TABLES `likes` WRITE;
/*!40000 ALTER TABLE `likes` DISABLE KEYS */;
/*!40000 ALTER TABLE `likes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `materiel`
--

DROP TABLE IF EXISTS `materiel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `materiel` (
  `idMateriel` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `description` varchar(100) NOT NULL,
  `prix` float NOT NULL,
  `image` varchar(200) NOT NULL,
  `quantite` int(11) NOT NULL,
  `idCategorie` int(11) NOT NULL,
  `idUser` int(11) NOT NULL,
  PRIMARY KEY (`idMateriel`),
  KEY `idCategorie` (`idCategorie`),
  KEY `idUser` (`idUser`),
  CONSTRAINT `materiel_categorie_fk` FOREIGN KEY (`idCategorie`) REFERENCES `categorie` (`idCategorie`),
  CONSTRAINT `materiel_user_fk` FOREIGN KEY (`idUser`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `materiel`
--

LOCK TABLES `materiel` WRITE;
/*!40000 ALTER TABLE `materiel` DISABLE KEYS */;
INSERT INTO `materiel` VALUES (1,'koussay','si koussay',40,'Capture d\'écran 2026-02-14 003235.png',12,2,1),(4,'casque a oreils','cette casque est dediè pour la protection des oreils contre la bas temperature',50,'C:\\Users\\HP\\IdeaProjects\\AllProject\\src\\main\\resources\\images\\posts\\1770405652626_logo.png',30,1,32),(5,'aaaa','aaa',45,'aaa',30,1,32),(6,'test','testest',50,'C:\\Users\\HP\\IdeaProjects\\AllProject\\src\\main\\resources\\images\\posts\\1770549129827_Screenshot 2026-02-08 121146.png',15,4,32),(7,'eee','eee',2,'eee',20,1,1);
/*!40000 ALTER TABLE `materiel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `messages` (
  `id_message` int(11) NOT NULL AUTO_INCREMENT,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `content` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `is_read` tinyint(1) DEFAULT 0,
  `emotion_tag` varchar(50) DEFAULT NULL,
  `file_path` varchar(500) DEFAULT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `likes_count` int(11) DEFAULT 0,
  `liked_by_user_ids` text DEFAULT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_message`),
  KEY `sender_id` (`sender_id`),
  KEY `receiver_id` (`receiver_id`),
  CONSTRAINT `msg_receiver_fk` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id_user`),
  CONSTRAINT `msg_sender_fk` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES (1,1,2,'bonjour','2026-02-17 16:44:34',1,NULL,NULL,NULL,0,NULL,NULL),(2,1,2,'chneyya loumour','2026-02-17 16:45:27',1,NULL,NULL,NULL,0,NULL,NULL),(3,2,1,'hamdoullah','2026-02-17 19:51:02',1,NULL,NULL,NULL,0,NULL,NULL),(4,2,1,'nchlh romdhanek mabrouk','2026-02-17 19:51:08',1,NULL,NULL,NULL,0,NULL,NULL),(5,1,2,'mercii','2026-02-17 20:26:23',1,NULL,NULL,NULL,0,NULL,NULL),(6,5,2,'bonjour','2026-02-17 21:56:53',0,NULL,NULL,NULL,0,NULL,NULL),(7,5,2,'test test','2026-02-17 21:57:12',0,NULL,NULL,NULL,0,NULL,NULL),(8,5,1,'hello je suis koussay','2026-02-17 21:59:10',1,NULL,NULL,NULL,0,NULL,NULL),(9,1,5,'bonjour','2026-02-18 09:14:07',1,NULL,NULL,NULL,0,NULL,NULL),(10,1,5,'romdhanek mabrouk','2026-02-18 10:39:07',1,NULL,NULL,NULL,0,NULL,NULL),(11,5,1,'frs','2026-02-19 09:33:47',1,NULL,NULL,NULL,0,NULL,NULL),(12,1,5,'heeey','2026-02-19 23:53:18',1,NULL,NULL,NULL,0,NULL,NULL),(13,1,5,'go to hell','2026-02-19 23:53:25',1,NULL,NULL,NULL,0,NULL,NULL),(14,1,5,'hello','2026-02-20 11:24:30',1,NULL,NULL,NULL,0,NULL,NULL),(15,1,5,'good afternoon','2026-02-20 16:32:53',1,NULL,NULL,NULL,0,NULL,NULL),(16,1,5,'hello','2026-02-20 18:43:19',1,NULL,NULL,NULL,0,NULL,NULL),(17,5,1,'D\'accord, merci !','2026-02-20 19:01:12',1,NULL,NULL,NULL,0,NULL,NULL),(18,1,5,'qu\'est ce que vous etes en train de faire','2026-02-20 19:01:58',1,NULL,NULL,NULL,0,NULL,NULL),(19,5,1,'Je te réponds plus tard','2026-02-20 19:16:48',1,NULL,NULL,NULL,0,NULL,NULL),(20,1,5,'qu\'elle est l\'animale le plus drole','2026-02-20 19:35:09',1,NULL,NULL,NULL,0,NULL,NULL),(21,5,1,'what do u think about going on a walk tomorrow?','2026-02-21 01:22:08',1,NULL,NULL,NULL,0,NULL,NULL),(22,1,5,'qu\'est ce que tu recommende que je mange demain dans le restaurent?','2026-02-21 01:23:08',1,NULL,NULL,NULL,0,NULL,NULL),(23,5,1,'where do u advice me to go?','2026-02-21 01:35:15',1,NULL,NULL,NULL,0,NULL,NULL),(28,5,1,'et qu\'est ce que vous me suggestez de manger dans le restaurent demain','2026-02-21 02:29:02',1,NULL,NULL,NULL,0,NULL,NULL),(29,1,5,'bonjours qu\'est ce que vous faisaient dans le travail','2026-02-21 12:06:39',1,NULL,NULL,NULL,0,NULL,NULL),(30,5,1,'where are we going tomorrow','2026-02-21 12:44:55',1,NULL,NULL,NULL,0,NULL,NULL),(31,1,5,'J\'avais suggéré d\'aller au musée, mais on peut choisir autre chose si tu veux !','2026-02-21 15:08:04',1,NULL,NULL,NULL,0,NULL,NULL),(32,5,1,'i want to go to the restaurent and eat some pizza','2026-02-21 15:12:55',1,NULL,NULL,NULL,0,NULL,NULL),(33,1,5,'Quelle sorte de pizza veux-tu prendre demain au restaurant ?','2026-02-21 15:13:38',1,NULL,NULL,NULL,0,NULL,NULL),(34,5,1,'i want to eat a pizza with fromage and pepperoni','2026-02-21 16:22:16',1,NULL,NULL,NULL,0,NULL,NULL),(35,1,5,'Je pense que nous devrions arriver tôt au restaurant pour avoir une table près de la fenêtre.','2026-02-21 16:22:49',1,NULL,NULL,NULL,0,NULL,NULL),(36,5,1,'i want to go late because i finish my work late','2026-02-21 23:16:20',1,NULL,NULL,NULL,0,NULL,NULL),(37,1,5,'aaaa','2026-02-23 11:38:45',1,NULL,NULL,NULL,0,NULL,NULL),(38,1,2,'ahla mustapha chneyya ta3ml fl denya','2026-02-24 10:30:31',1,NULL,NULL,NULL,0,NULL,NULL),(39,1,2,'hello what are u doing','2026-02-24 13:30:32',1,NULL,NULL,NULL,1,',1,',NULL),(40,2,1,'Salut, je suis en train de préparer mon voyage en Tunisie, et toi ?','2026-02-24 13:31:41',1,NULL,NULL,NULL,0,'',NULL),(41,1,2,'','2026-02-25 14:27:21',1,NULL,'uploads\\messages\\41_1772026041875.jpg','IMAGE',1,',2,','TunivoyageLogo.jpg'),(42,2,1,'','2026-02-25 14:28:44',1,NULL,'uploads\\messages\\42_1772026124690.pdf','PDF',0,NULL,'EDT des classes CJ_2 fevrier.pdf'),(43,1,2,'hey what are u doing','2026-02-25 20:35:34',1,NULL,NULL,NULL,0,NULL,NULL),(44,1,2,'i want to go to the beach what about going with me?','2026-02-27 22:53:40',1,NULL,NULL,NULL,0,NULL,NULL),(45,2,1,'Oui, pourquoi pas, on pourrait aller à la plage ensemble, mais où comptes-tu aller exactement ?','2026-02-27 22:54:37',0,NULL,NULL,NULL,0,NULL,NULL),(46,27,1,'hello','2026-02-27 22:56:53',1,NULL,NULL,NULL,0,NULL,NULL),(47,27,1,'what do u think about going out in the weekend to watch a film','2026-02-27 23:12:32',1,NULL,NULL,NULL,0,NULL,NULL),(48,45,2,'bon ramadhan','2026-03-02 22:44:18',0,NULL,NULL,NULL,0,NULL,NULL),(49,46,45,'what about going to the coffee','2026-03-03 13:16:07',1,NULL,NULL,NULL,1,',45,',NULL),(50,45,46,'That sounds great, when were you thinking of going?','2026-03-03 13:17:05',1,NULL,NULL,NULL,0,NULL,NULL),(51,45,46,'','2026-03-03 13:17:11',1,NULL,'http://localhost:7878/tunivoyage_uploads/messages/1772540231958_1770405652626_logo.png','IMAGE',0,NULL,'1770405652626_logo.png');
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `posts`
--

DROP TABLE IF EXISTS `posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `posts` (
  `post_id` int(11) NOT NULL AUTO_INCREMENT,
  `content` varchar(500) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `user_id` int(11) DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `detected_landmark` varchar(255) DEFAULT NULL,
  `landmark_latitude` double DEFAULT NULL,
  `landmark_longitude` double DEFAULT NULL,
  `detected_location` varchar(255) DEFAULT NULL,
  `emotion_type` varchar(20) DEFAULT NULL,
  `emotion_label` varchar(20) DEFAULT NULL,
  `emotion_emoji` varchar(10) DEFAULT NULL,
  `sentiment` varchar(50) DEFAULT 'neutral',
  PRIMARY KEY (`post_id`),
  KEY `idx_posts_user` (`user_id`),
  CONSTRAINT `posts_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `posts`
--

LOCK TABLES `posts` WRITE;
/*!40000 ALTER TABLE `posts` DISABLE KEYS */;
INSERT INTO `posts` (`post_id`,`content`,`created_at`,`user_id`,`image_path`,`detected_landmark`,`landmark_latitude`,`landmark_longitude`,`detected_location`,`emotion_type`,`emotion_label`,`emotion_emoji`,`sentiment`) VALUES
(1,'Question: Quel est le meilleur camping pour un week-end en famille vers le nord de la Tunisie ? Merci pour vos avis et retours d''experience.','2026-05-10 09:30:00',1,'images/posts/1770415417039_Screenshot 2026-02-06 230253.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'neutral'),
(2,'Conseil itineraire: Nous avons teste une route plus sure vers les zones de montagne. Je partage ici les points de passage utiles et les zones a eviter.','2026-05-10 10:15:00',2,'images/posts/1770549129827_Screenshot 2026-02-08 121146.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'joy'),
(3,'Meteo et securite: Vent fort prevu ce soir dans plusieurs zones de bivouac. Pensez a renforcer les tentes et verifier les alertes locales avant depart.','2026-05-10 11:05:00',5,'images/posts/1771337468623_1770405652626_logo.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'fear'),
(4,'Equipement recommande: Pour la randonnee longue distance, je recommande lampe frontale, batterie externe, trousse de secours et couverture thermique.','2026-05-10 12:20:00',27,'uploads/posts/1778081065959_Screenshot_2026-02-06_230253.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'neutral'),
(5,'Feedback communaute: L''espace forum nous aide a poser des questions, echanger des conseils et partager les retours d''experience plus facilement.','2026-05-10 13:45:00',45,'images/posts/1770405652626_logo.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'joy'),
(6,'Messagerie privee: Pour les echanges directs et personnalises (covoiturage, planning, securite), utilisez la messagerie entre utilisateurs.','2026-05-10 14:10:00',46,'images/posts/1770415417039_Screenshot 2026-02-06 230253.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'neutral');
/*!40000 ALTER TABLE `posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reclamation`
--

DROP TABLE IF EXISTS `reclamation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reclamation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(50) NOT NULL,
  `message` text NOT NULL,
  `nom_client` varchar(100) NOT NULL,
  `email_client` varchar(150) NOT NULL,
  `date_envoi` datetime DEFAULT current_timestamp(),
  `statut` varchar(20) DEFAULT 'non_lu',
  `reponse_admin` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `piece_jointe` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `declaration_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reclamation`
--

LOCK TABLES `reclamation` WRITE;
/*!40000 ALTER TABLE `reclamation` DISABLE KEYS */;
INSERT INTO `reclamation` VALUES (1,'Problème avec une réservation','problemmmmmmmm','houda','hudaelorf@gmail.com','2026-02-21 22:26:51','repondu','de',NULL,NULL),(2,'📋 Réclamation','houda houda','houda','hudaelorf@gmail.com','2026-02-24 13:38:53','repondu','dddddddd',NULL,NULL),(3,'❓ Autre','dasdsa','houda','hudaelorf@gmail.com','2026-03-01 17:12:02','repondu','eeee',NULL,NULL),(4,'💡 Suggestion','eeeeee','hedi','hedi@gmail.com','2026-03-01 18:10:24','repondu','gfve',NULL,NULL),(5,'📋 Réclamation','hjk','hedi','hedi@gmail.com','2026-03-01 21:44:58','lu',NULL,NULL,NULL),(6,'💡 Suggestion','efvcwdesw','hedi023','hedielmouldi04@gmail.com','2026-03-02 22:50:59','repondu','kjnkml',NULL,NULL),(7,'Reclamation','Bonjour Monsieur, comment allez-vous..?','hedi023','hedielmouldi04@gmail.com','2026-03-03 12:28:57','lu',NULL,NULL,NULL),(8,'Reclamation','Bonjour, je m\'appelle Huda.','hedi023','hedielmouldi04@gmail.com','2026-03-03 13:01:44','lu',NULL,NULL,NULL),(9,'Reclamation','Hamma,','hedi008','hedielmouldi04@gmail.com','2026-03-03 20:17:07','non_lu',NULL,NULL,NULL);
/*!40000 ALTER TABLE `reclamation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservation`
--

DROP TABLE IF EXISTS `reservation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `destination_id` int(11) DEFAULT NULL,
  `terrain` varchar(50) DEFAULT NULL,
  `difficulte` varchar(50) DEFAULT NULL,
  `date_reservation` date DEFAULT NULL,
  `participants` int(11) DEFAULT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `statut` varchar(20) DEFAULT 'en_attente',
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `destination_id` (`destination_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reservation_destination_fk` FOREIGN KEY (`destination_id`) REFERENCES `destination` (`id`),
  CONSTRAINT `reservation_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id_user`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservation`
--

LOCK TABLES `reservation` WRITE;
/*!40000 ALTER TABLE `reservation` DISABLE KEYS */;
INSERT INTO `reservation` VALUES (14,34,'Montagne','Facile','2026-03-09',1,'hedi478','hedielmouldi04@gmail.com','20805030','refusee',NULL),(15,34,'Côtière','Modérée','2026-03-09',2,'hedi023','hedielmouldi04@gmail.com','20805030','validée',NULL),(16,34,'Côtière','Modérée','2026-03-20',2,'hedi023','hedielmouldi04@gmail.com','54480552','validee',NULL),(17,34,'Montagne','Facile','2026-03-10',1,'hedi008','hedielmouldi04@gmail.com','20805030','en_attente',NULL);
/*!40000 ALTER TABLE `reservation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `type_destination`
--

DROP TABLE IF EXISTS `type_destination`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `type_destination` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `type_destination`
--

LOCK TABLES `type_destination` WRITE;
/*!40000 ALTER TABLE `type_destination` DISABLE KEYS */;
INSERT INTO `type_destination` VALUES (1,'Montagne/Alpine'),(2,'Côtière'),(3,'Désertique'),(4,'Forestière'),(5,'Urbaine');
/*!40000 ALTER TABLE `type_destination` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `role` varchar(20) DEFAULT 'USER',
  `PhotoProfil` varchar(255) DEFAULT NULL,
  `verificationCode` varchar(10) DEFAULT NULL,
  `isVerified` tinyint(1) DEFAULT 0,
  `verification_code_expires_at` timestamp NULL DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `id_user_str` varchar(255) DEFAULT NULL,
  `face_vector` text DEFAULT NULL,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `uk_user_email` (`email`),
  UNIQUE KEY `uk_user_username` (`username`),
  UNIQUE KEY `id_user_str` (`id_user_str`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'hedi','hedi@gmail.com','hedihedi','2026-01-26 00:00:00','USER',NULL,NULL,0,NULL,NULL,NULL,NULL),(2,'mustapha','mustapha@gmail.com','mustapha','2026-02-06 00:00:00','USER',NULL,NULL,0,NULL,NULL,NULL,NULL),(5,'koussay','koussay@gmail.com','koussay','2026-02-17 21:56:17','USER',NULL,NULL,0,NULL,NULL,NULL,NULL),(27,'hedi0024','hedi0024@gmail.com','hedihedi','2026-02-27 22:11:57','USER','hedi0024_55cf5f4e.png',NULL,0,NULL,NULL,NULL,NULL),(30,'hedi55','hedi.tunivoyage.com@gmail.com','hedihedi','2026-03-01 11:54:34','user',NULL,NULL,1,NULL,NULL,NULL,NULL),(32,'hedi46','hedi1.tunivoyage.com@gmail.com','hedihedi','2026-03-01 11:58:10','ADMIN',NULL,NULL,0,NULL,NULL,NULL,NULL),(45,'hedi023','hedielmouldi@gmail.com','hedihedi','2026-03-02 22:39:57','USER',NULL,NULL,1,NULL,NULL,'U-AIKXF0MR','[0,537037,0,407407,0,407407,0,796296,0,666667,0,518519,0,611111,0,203704,1,000000,0,481481,0,611111,0,592593,0,592593,0,370370,0,518519,0,555556,0,648148,0,648148,0,592593,0,611111,0,611111,0,611111,0,259259,0,722222,0,425926,0,592593,0,796296,0,666667,0,333333,0,592593,0,537037,0,833333,0,462963,0,370370,0,888889,0,574074,0,000000,0,981481,0,111111,0,925926,0,814815,0,277778,0,648148,0,629630,0,685185,0,555556,0,685185,0,370370,0,555556,0,537037,0,648148,0,722222,0,629630,0,592593,0,185185,0,722222,0,518519,0,629630,0,462963,0,925926,0,592593,0,444444,0,629630,0,611111,0,380392,0,145098,0,101961,0,227451,0,047059,0,133333,0,235294,0,247059,0,219608,0,239216,0,294118,0,345098,0,349020,0,411765,0,447059,0,447059,0,494118,0,525490,0,572549,0,568627,0,498039,0,486275,0,443137,0,419608,0,407843,0,258824,0,027451,0,019608,0,003922,0,031373,0,027451,0,129412,0,176471,0,141176,0,113725,0,074510,0,109804,0,203922,0,239216,0,223529,0,231373,0,266667,0,333333,0,384314,0,423529,0,439216,0,490196,0,482353,0,560784,0,592157,0,643137,0,607843,0,584314,0,631373,0,607843,0,572549,0,478431,0,384314,0,164706,0,035294,0,058824,0,019608,0,101961,0,180392,0,133333,0,109804,0,168627,0,078431,0,168627,0,231373,0,227451,0,207843,0,235294,0,278431,0,337255,0,392157,0,419608,0,466667,0,545098,0,517647,0,603922,0,666667,0,686275,0,631373,0,639216,0,717647,0,698039,0,647059,0,529412,0,478431,0,352941,0,039216,0,047059,0,003922,0,113725,0,137255,0,117647,0,086275,0,301961,0,101961,0,196078,0,227451,0,215686,0,215686,0,231373,0,282353,0,349020,0,400000,0,443137,0,498039,0,541176,0,588235,0,635294,0,670588,0,674510,0,639216,0,682353,0,729412,0,674510,0,623529,0,564706,0,517647,0,450980,0,094118,0,109804,0,007843,0,027451,0,078431,0,094118,0,062745,0,121569,0,113725,0,200000,0,235294,0,231373,0,227451,0,250980,0,294118,0,356863,0,403922,0,458824,0,521569,0,537255,0,580392,0,615686,0,619608,0,619608,0,600000,0,662745,0,721569,0,666667,0,635294,0,596078,0,564706,0,482353,0,125490,0,149020,0,027451,0,070588,0,298039,0,050980,0,105882,0,113725,0,109804,0,192157,0,231373,0,247059,0,254902,0,278431,0,325490,0,388235,0,447059,0,494118,0,572549,0,572549,0,580392,0,615686,0,619608,0,603922,0,639216,0,682353,0,709804,0,666667,0,580392,0,572549,0,607843,0,517647,0,145098,0,152941,0,078431,0,011765,0,286275,0,031373,0,066667,0,086275,0,105882,0,192157,0,243137,0,278431,0,290196,0,317647,0,384314,0,470588,0,560784,0,627451,0,639216,0,650980,0,658824,0,670588,0,682353,0,698039,0,713726,0,764706,0,776471,0,772549,0,690196,0,635294,0,623529,0,521569,0,141176,0,137255,0,094118,0,019608,0,164706,0,031373,0,027451,0,031373,0,113725,0,207843,0,262745,0,286275,0,309804,0,368627,0,443137,0,572549,0,674510,0,749020,0,756863,0,760784,0,768627,0,764706,0,815686,0,839216,0,874510,0,905882,0,878431,0,858824,0,776471,0,698039,0,615686,0,529412,0,125490,0,070588,0,066667,0,015686,0,039216,0,047059,0,039216,0,031373,0,133333,0,207843,0,192157,0,180392,0,192157,0,239216,0,349020,0,545098,0,729412,0,784314,0,835294,0,854902,0,874510,0,890196,0,894118,0,890196,0,890196,0,835294,0,639216,0,541176,0,415686,0,403922,0,435294,0,525490,0,113725,0,054902,0,019608,0,019608,0,000000,0,047059,0,050980,0,043137,0,168627,0,156863,0,149020,0,203922,0,270588,0,333333,0,247059,0,254902,0,392157,0,572549,0,780392,0,823529,0,901961,0,941176,0,862745,0,658824,0,411765,0,294118,0,270588,0,419608,0,482353,0,458824,0,407843,0,321569,0,231373,0,070588,0,058824,0,027451,0,007843,0,054902,0,058824,0,054902,0,192157,0,207843,0,239216,0,309804,0,372549,0,450980,0,466667,0,447059,0,458824,0,478431,0,607843,0,756863,0,894118,0,960784,0,878431,0,690196,0,647059,0,545098,0,447059,0,517647,0,549020,0,643137,0,694118,0,470588,0,321569,0,098039,0,066667,0,031373,0,011765,0,062745,0,062745,0,082353,0,231373,0,247059,0,207843,0,168627,0,196078,0,192157,0,278431,0,356863,0,423529,0,400000,0,419608,0,596078,0,858824,0,976471,0,917647,0,725490,0,427451,0,262745,0,239216,0,278431,0,333333,0,388235,0,592157,0,701961,0,380392,0,094118,0,070588,0,031373,0,015686,0,070588,0,074510,0,129412,0,262745,0,278431,0,176471,0,180392,0,274510,0,211765,0,407843,0,588235,0,274510,0,305882,0,309804,0,447059,0,776471,0,921569,0,843137,0,733333,0,474510,0,329412,0,286275,0,400000,0,870588,0,313726,0,454902,0,752941,0,423529,0,090196,0,074510,0,039216,0,023529,0,098039,0,090196,0,156863,0,262745,0,278431,0,203922,0,211765,0,286275,0,372549,0,419608,0,333333,0,282353,0,270588,0,298039,0,411765,0,678431,0,850980,0,811765,0,635294,0,474510,0,450980,0,337255,0,725490,0,572549,0,407843,0,619608,0,756863,0,537255,0,109804,0,078431,0,078431,0,031373,0,117647,0,098039,0,172549,0,258824,0,278431,0,270588,0,298039,0,388235,0,439216,0,396078,0,321569,0,305882,0,337255,0,298039,0,407843,0,662745,0,839216,0,850980,0,776471,0,666667,0,592157,0,596078,0,682353,0,729412,0,682353,0,745098,0,733333,0,623529,0,141176,0,101961,0,117647,0,086275,0,125490,0,101961,0,176471,0,258824,0,294118,0,317647,0,349020,0,376471,0,345098,0,341176,0,368627,0,380392,0,364706,0,294118,0,407843,0,682353,0,843137,0,866667,0,909804,0,854902,0,745098,0,741176,0,784314,0,784314,0,792157,0,780392,0,768627,0,670588,0,160784,0,109804,0,172549,0,188235,0,113725,0,109804,0,188235,0,278431,0,313726,0,364706,0,392157,0,372549,0,372549,0,403922,0,431373,0,423529,0,341176,0,282353,0,411765,0,690196,0,823529,0,819608,0,929412,0,956863,0,905882,0,850980,0,776471,0,764706,0,800000,0,835294,0,811765,0,643137,0,164706,0,090196,0,141176,0,074510,0,101961,0,117647,0,192157,0,290196,0,333333,0,384314,0,427451,0,423529,0,454902,0,505882,0,521569,0,482353,0,282353,0,298039,0,447059,0,721569,0,800000,0,788235,0,827451,0,972549,0,980392,0,949020,0,921569,0,886275,0,882353,0,890196,0,839216,0,537255,0,176471,0,086275,0,180392,0,211765,0,117647,0,121569,0,192157,0,313726,0,352941,0,400000,0,450980,0,517647,0,552941,0,623529,0,623529,0,360784,0,258824,0,317647,0,490196,0,776471,0,831373,0,792157,0,737255,0,854902,0,968627,0,992157,0,980392,0,964706,0,949020,0,894118,0,843137,0,450980,0,164706,0,094118,0,152941,0,141176,0,152941,0,133333,0,172549,0,333333,0,384314,0,435294,0,517647,0,572549,0,650980,0,694118,0,611765,0,325490,0,325490,0,356863,0,643137,0,894118,0,933333,0,854902,0,823529,0,819608,0,941176,0,984314,0,988235,0,992157,0,976471,0,933333,0,827451,0,360784,0,117647,0,098039,0,086275,0,082353,0,168627,0,172549,0,196078,0,352941,0,415686,0,462745,0,592157,0,662745,0,690196,0,701961,0,568627,0,403922,0,474510,0,486275,0,776471,0,952941,0,996078,0,980392,0,976471,0,921569,0,960784,0,956863,0,984314,0,992157,0,984314,0,941176,0,796078,0,407843,0,094118,0,113725,0,090196,0,074510,0,643137,0,701961,0,494118,0,356863,0,427451,0,450980,0,611765,0,733333,0,784314,0,662745,0,537255,0,443137,0,439216,0,439216,0,690196,0,921569,0,960784,0,941176,0,847059,0,894118,0,960784,0,952941,0,956863,0,980392,0,976471,0,933333,0,745098,0,184314,0,066667,0,125490,0,098039,0,094118,0,850980,0,768627,0,592157,0,427451,0,431373,0,498039,0,592157,0,698039,0,717647,0,619608,0,541176,0,478431,0,349020,0,298039,0,529412,0,843137,0,898039,0,643137,0,564706,0,686275,0,847059,0,917647,0,917647,0,952941,0,968627,0,878431,0,694118,0,101961,0,113725,0,125490,0,172549,0,117647,0,807843,0,784314,0,686275,0,474510,0,415686,0,494118,0,545098,0,541176,0,372549,0,313726,0,290196,0,270588,0,235294,0,188235,0,317647,0,745098,0,654902,0,380392,0,282353,0,407843,0,392157,0,415686,0,600000,0,796078,0,921569,0,811765,0,529412,0,278431,0,172549,0,552941,0,600000,0,560784,0,788235,0,847059,0,815686,0,650980,0,392157,0,494118,0,509804,0,356863,0,192157,0,270588,0,274510,0,337255,0,356863,0,313726,0,458824,0,721569,0,619608,0,698039,0,674510,0,650980,0,607843,0,345098,0,278431,0,533333,0,870588,0,745098,0,603922,0,400000,0,200000,0,858824,0,772549,0,572549,0,796078,0,866667,0,874510,0,741176,0,392157,0,454902,0,529412,0,443137,0,333333,0,466667,0,352941,0,411765,0,427451,0,478431,0,541176,0,650980,0,694118,0,713726,0,647059,0,615686,0,631373,0,615686,0,592157,0,654902,0,811765,0,674510,0,756863,0,235294,0,321569,0,713726,0,874510,0,913725,0,847059,0,905882,0,917647,0,807843,0,482353,0,407843,0,474510,0,592157,0,635294,0,584314,0,392157,0,286275,0,294118,0,376471,0,447059,0,486275,0,545098,0,584314,0,564706,0,580392,0,800000,0,811765,0,850980,0,874510,0,756863,0,615686,0,760784,0,364706,0,505882,0,686275,0,854902,0,901961,0,898039,0,921569,0,949020,0,870588,0,709804,0,392157,0,490196,0,580392,0,580392,0,572549,0,482353,0,435294,0,368627,0,450980,0,627451,0,694118,0,713726,0,784314,0,709804,0,792157,0,858824,0,854902,0,890196,0,835294,0,635294,0,917647,0,745098,0,474510,0,384314,0,647059,0,823529,0,823529,0,925490,0,941176,0,968627,0,905882,0,792157,0,549020,0,396078,0,525490,0,529412,0,556863,0,588235,0,541176,0,486275,0,482353,0,572549,0,662745,0,690196,0,721569,0,827451,0,850980,0,866667,0,901961,0,898039,0,796078,0,572549,0,937255,0,772549,0,588235,0,392157,0,639216,0,756863,0,764706,0,905882,0,921569,0,972549,0,964706,0,890196,0,725490,0,333333,0,458824,0,505882,0,505882,0,556863,0,568627,0,611765,0,560784,0,447059,0,474510,0,615686,0,792157,0,870588,0,905882,0,905882,0,909804,0,858824,0,725490,0,788235,0,925490,0,764706,0,682353,0,239216,0,615686,0,690196,0,784314,0,921569,0,933333,0,972549,0,988235,0,937255,0,831373,0,556863,0,313726,0,419608,0,396078,0,501961,0,584314,0,701961,0,776471,0,819608,0,847059,0,941176,0,972549,0,952941,0,941176,0,917647,0,882353,0,741176,0,921569,0,937255,0,850980,0,800000,0,827451,0,360784,0,627451,0,662745,0,784314,0,972549,0,945098,0,972549,0,988235,0,968627,0,941176,0,807843,0,454902,0,309804,0,317647,0,411765,0,486275,0,631373,0,752941,0,850980,0,921569,0,941176,0,949020,0,929412,0,803922,0,819608,0,650980,0,921569,1,000000,1,000000,0,866667,0,831373,0,890196,0,450980,0,607843,0,658824,0,784314]'),(46,'mustapha005','mustaphaabbes33@gmail.com','mustapha','2026-03-03 13:09:49','USER',NULL,NULL,1,NULL,NULL,'U-9RAE8R22','[0,110039,0,117761,0,125483,0,127413,0,119691,0,121622,0,098456,0,154440,0,100386,0,150579,0,000000,0,000000,0,260618,0,000000,0,312741,0,000000,0,000000,0,413127,0,000000,0,000000,0,000000,0,000000,0,563707,0,000000,0,000000,0,000000,0,000000,0,631274,0,000000,0,000000,0,000000,0,000000,0,000000,0,712355,0,000000,0,000000,0,000000,0,000000,0,000000,0,000000,0,857143,0,000000,0,000000,0,000000,0,000000,0,000000,0,000000,0,000000,1,000000,0,000000,0,000000,0,000000,0,000000,0,000000,0,000000,0,928571,0,000000,0,000000,0,000000,0,000000,0,610039,0,000000,0,266409,0,125483,0,352941,0,576471,0,662745,0,662745,0,666667,0,611765,0,705882,0,639216,0,305882,0,207843,0,525490,0,729412,0,874510,0,941176,0,776471,0,670588,0,976471,0,968627,0,980392,0,968627,0,803922,0,607843,0,666667,0,635294,0,454902,0,262745,0,243137,0,192157,0,125490,0,105882,0,101961,0,082353,0,278431,0,576471,0,576471,0,745098,0,952941,0,839216,0,756863,0,862745,0,584314,0,537255,0,639216,0,815686,0,752941,0,862745,0,941176,0,862745,0,984314,0,996078,0,992157,0,988235,0,949020,0,788235,0,847059,0,815686,0,725490,0,364706,0,200000,0,219608,0,172549,0,137255,0,125490,0,094118,0,403922,0,756863,0,835294,0,968627,1,000000,0,956863,0,921569,0,968627,0,729412,0,513726,0,482353,0,482353,0,501961,0,462745,0,486275,0,670588,0,921569,0,913725,0,968627,0,956863,0,894118,0,894118,0,874510,0,788235,0,862745,0,478431,0,149020,0,231373,0,188235,0,145098,0,145098,0,117647,0,278431,0,313726,0,513726,0,521569,0,631373,0,552941,0,509804,0,815686,0,752941,0,454902,0,600000,0,345098,0,333333,0,431373,0,301961,0,388235,0,650980,0,913725,0,992157,0,992157,0,949020,0,921569,0,874510,0,788235,0,756863,0,462745,0,141176,0,282353,0,219608,0,168627,0,125490,0,152941,0,145098,0,168627,0,396078,0,392157,0,478431,0,576471,0,635294,0,913725,0,815686,0,721569,0,894118,0,894118,0,803922,0,525490,0,454902,0,560784,0,835294,0,666667,0,858824,0,992157,0,929412,0,756863,0,815686,0,756863,0,611765,0,513726,0,254902,0,313726,0,321569,0,172549,0,133333,0,113725,0,176471,0,219608,0,541176,0,521569,0,454902,0,454902,0,752941,0,847059,0,549020,0,635294,0,752941,0,694118,0,882353,0,756863,0,552941,0,525490,0,694118,0,725490,0,752941,0,913725,0,862745,0,725490,0,756863,0,862745,0,619608,0,282353,0,219608,0,313726,0,372549,0,231373,0,137255,0,125490,0,125490,0,152941,0,352941,0,584314,0,752941,0,549020,0,694118,0,788235,0,478431,0,454902,0,694118,0,803922,0,992157,0,658824,0,576471,0,752941,0,894118,0,968627,0,803922,0,552941,0,584314,0,666667,0,756863,0,862745,0,803922,0,725490,0,321569,0,282353,0,301961,0,333333,0,184314,0,137255,0,109804,0,180392,0,356863,0,352941,0,552941,0,525490,0,600000,0,725490,0,478431,0,501961,0,600000,0,501961,0,831373,0,725490,0,803922,0,894118,0,976471,0,929412,0,776471,0,423529,0,301961,0,529412,0,803922,0,929412,0,666667,0,549020,0,282353,0,219608,0,231373,0,333333,0,235294,0,152941,0,113725,0,200000,0,219608,0,313726,0,584314,0,694118,0,694118,0,658824,0,549020,0,435294,0,482353,0,392157,0,670588,0,874510,0,882353,0,815686,0,956863,0,949020,0,988235,0,862745,0,635294,0,501961,0,788235,0,968627,0,752941,0,694118,0,505882,0,219608,0,172549,0,262745,0,235294,0,113725,0,098039,0,180392,0,207843,0,282353,0,607843,0,635294,0,835294,0,921569,0,776471,0,439216,0,501961,0,368627,0,435294,0,576471,0,635294,0,874510,0,976471,0,968627,1,000000,0,972549,0,733333,0,333333,0,721569,0,921569,0,784314,0,729412,0,635294,0,321569,0,200000,0,188235,0,180392,0,121569,0,082353,0,145098,0,156863,0,313726,0,552941,0,694118,0,698039,0,878431,0,956863,0,862745,0,894118,0,729412,0,501961,0,580392,0,847059,0,941176,0,929412,0,913725,0,980392,0,980392,0,941176,0,443137,0,603922,0,815686,0,815686,0,882353,0,784314,0,525490,0,270588,0,341176,0,435294,0,313726,0,074510,0,117647,0,180392,0,266667,0,435294,0,815686,0,623529,0,482353,0,831373,0,929412,0,949020,0,874510,0,752941,0,752941,0,874510,0,788235,0,941176,0,941176,0,968627,0,992157,1,000000,0,729412,0,454902,0,627451,0,725490,0,913725,0,847059,0,635294,0,501961,0,392157,0,411765,0,321569,0,058824,0,086275,0,141176,0,207843,0,376471,0,643137,0,694118,0,560784,0,784314,0,949020,0,862745,0,635294,0,725490,0,721569,0,921569,0,862745,0,843137,0,929412,0,968627,0,976471,0,992157,0,882353,0,803922,0,815686,0,635294,0,901961,0,913725,0,847059,0,721569,0,435294,0,435294,0,384314,0,054902,0,078431,0,109804,0,164706,0,435294,0,600000,0,741176,0,627451,0,725490,0,835294,0,913725,0,913725,0,894118,0,874510,0,968627,0,894118,0,725490,0,607843,0,729412,0,894118,0,956863,0,874510,0,949020,0,815686,0,533333,0,584314,0,607843,0,670588,0,556863,0,313726,0,282353,0,333333,0,058824,0,074510,0,094118,0,141176,0,552941,0,839216,0,913725,0,835294,0,847059,0,894118,0,968627,0,968627,0,752941,0,627451,0,815686,0,847059,0,815686,0,666667,0,666667,0,929412,0,949020,0,968627,0,968627,0,901961,0,537255,0,454902,0,431373,0,431373,0,431373,0,411765,0,313726,0,247059,0,043137,0,054902,0,098039,0,360784,0,435294,0,717647,0,741176,0,745098,0,694118,0,721569,0,803922,0,713726,0,576471,0,627451,0,658824,0,525490,0,788235,0,894118,0,815686,0,862745,0,968627,0,956863,0,913725,0,882353,0,658824,0,580392,0,639216,0,576471,0,607843,0,537255,0,313726,0,333333,0,035294,0,054902,0,078431,0,129412,0,200000,0,435294,0,537255,0,647059,0,529412,0,666667,0,847059,0,752941,0,929412,0,929412,0,894118,0,937255,0,862745,0,941176,0,941176,0,752941,0,882353,0,874510,0,913725,0,729412,0,600000,0,862745,0,913725,0,752941,0,694118,0,611765,0,313726,0,266667,0,031373,0,047059,0,062745,0,180392,0,270588,0,368627,0,698039,0,968627,0,788235,0,725490,0,694118,0,584314,0,729412,0,592157,0,639216,0,929412,0,552941,0,752941,0,784314,0,600000,0,552941,0,615686,0,949020,0,890196,0,482353,0,501961,0,615686,0,694118,0,525490,0,435294,0,231373,0,207843,0,035294,0,050980,0,062745,0,113725,0,321569,0,392157,0,627451,0,968627,0,972549,0,921569,0,580392,0,580392,0,635294,0,509804,0,435294,0,788235,0,549020,0,600000,0,576471,0,529412,0,666667,0,698039,0,847059,0,949020,0,729412,0,458824,0,529412,0,576471,0,392157,0,392157,0,188235,0,207843,0,039216,0,050980,0,062745,0,082353,0,215686,0,505882,0,635294,0,941176,0,996078,0,984314,0,721569,0,635294,0,600000,0,611765,0,572549,0,850980,0,835294,0,756863,0,847059,0,784314,0,815686,0,756863,0,752941,0,941176,0,894118,0,788235,0,874510,0,815686,0,694118,0,607843,0,313726,0,219608,0,027451,0,047059,0,066667,0,074510,0,141176,0,694118,0,525490,0,694118,0,862745,0,976471,0,862745,0,607843,0,501961,0,658824,0,772549,0,980392,0,929412,0,788235,0,921569,0,956863,0,752941,0,607843,0,729412,0,921569,0,862745,0,862745,0,862745,0,666667,0,552941,0,596078,0,282353,0,231373,0,023529,0,043137,0,062745,0,074510,0,101961,0,345098,0,525490,0,847059,0,941176,0,992157,0,949020,0,721569,0,607843,0,478431,0,549020,0,752941,0,815686,0,788235,0,741176,0,811765,0,443137,0,301961,0,376471,0,635294,0,658824,0,835294,0,862745,0,607843,0,666667,0,615686,0,223529,0,125490,0,019608,0,035294,0,050980,0,066667,0,086275,0,164706,0,529412,0,831373,0,952941,0,980392,0,929412,0,752941,0,552941,0,454902,0,658824,0,694118,0,529412,0,525490,0,435294,0,513726,0,592157,0,392157,0,298039,0,254902,0,454902,0,666667,0,627451,0,658824,0,600000,0,756863,0,505882,0,250980,0,015686,0,027451,0,043137,0,062745,0,082353,0,117647,0,329412,0,411765,0,690196,0,976471,0,956863,0,882353,0,607843,0,521569,0,415686,0,313726,0,266667,0,313726,0,313726,0,423529,0,756863,0,729412,0,435294,0,392157,0,411765,0,454902,0,498039,0,666667,0,815686,0,929412,0,584314,0,333333,0,015686,0,023529,0,039216,0,058824,0,078431,0,094118,0,168627,0,333333,0,411765,0,831373,0,929412,0,874510,0,729412,0,635294,0,321569,0,223529,0,333333,0,231373,0,188235,0,219608,0,411765,0,658824,0,478431,0,356863,0,290196,0,360784,0,454902,0,411765,0,509804,0,560784,0,305882,0,254902,0,011765,0,023529,0,035294,0,047059,0,066667,0,086275,0,117647,0,184314,0,180392,0,501961,0,874510,0,894118,0,941176,0,509804,0,411765,0,411765,0,498039,0,282353,0,231373,0,309804,0,454902,0,556863,0,525490,0,274510,0,160784,0,270588,0,411765,0,313726,0,333333,0,454902,0,352941,0,282353,0,007843,0,015686,0,027451,0,043137,0,062745,0,086275,0,129412,0,168627,0,376471,0,560784,0,635294,0,725490,0,615686,0,372549,0,333333,0,580392,0,635294,0,462745,0,294118,0,329412,0,392157,0,666667,0,803922,0,541176,0,152941,0,231373,0,411765,0,333333,0,278431,0,298039,0,243137,0,266667,0,007843,0,015686,0,023529,0,031373,0,050980,0,082353,0,117647,0,192157,0,611765,0,815686,0,725490,0,615686,0,501961,0,549020,0,623529,0,909804,0,835294,0,862745,0,666667,0,529412,0,290196,0,333333,0,666667,0,494118,0,172549,0,200000,0,270588,0,270588,0,298039,0,411765,0,282353,0,298039,0,007843,0,011765,0,019608,0,035294,0,039216,0,074510,0,105882,0,258824,0,470588,0,596078,0,729412,0,874510,0,784314,0,635294,0,952941,0,933333,0,921569,0,839216,0,635294,0,411765,0,352941,0,352941,0,454902,0,435294,0,270588,0,207843,0,172549,0,207843,0,298039,0,333333,0,333333,0,313726,0,007843,0,007843,0,015686,0,043137,0,050980,0,078431,0,152941,0,215686,0,239216,0,694118,0,803922,0,862745,0,949020,0,788235,0,815686,0,788235,0,815686,0,784314,0,725490,0,584314,0,576471,0,454902,0,349020,0,298039,0,266667,0,180392,0,149020,0,172549,0,254902,0,305882,0,498039,0,368627,0,003922,0,003922,0,011765,0,027451,0,039216,0,062745,0,086275,0,117647,0,309804,0,752941,0,784314,0,694118,0,639216,0,756863,0,627451,0,815686,0,913725,0,862745,0,788235,0,635294,0,658824,0,635294,0,478431,0,352941,0,333333,0,274510,0,239216,0,262745,0,411765,0,321569,0,392157,0,349020,0,003922,0,003922,0,007843,0,019608,0,047059,0,062745,0,082353,0,113725,0,172549,0,349020,0,729412,0,564706,0,525490,0,815686,0,725490,0,658824,0,721569,0,647059,0,635294,0,454902,0,376471,0,466667,0,498039,0,392157,0,372549,0,282353,0,168627,0,215686,0,247059,0,133333,0,188235,0,341176]'),(54,'hedi4568','hedielmouldi04@gmail.com','hedihedi','2026-03-04 12:25:52','USER',NULL,NULL,1,NULL,NULL,'U-MJUKFFB5','0.051221,0.050875,0.050549,0.050194,0.049852,0.048936,0.042956,0.027822,0.019795,0.021820,0.023780,0.023980,0.023746,0.023437,0.024211,0.025407,0.028604,0.033518,0.036742,0.040426,0.036172,0.032525,0.032437,0.032277,0.026208,0.020527,0.030132,0.041876,0.043347,0.042504,0.041912,0.041424,0.051422,0.051076,0.050721,0.050376,0.049744,0.047341,0.036537,0.027619,0.024636,0.025762,0.026438,0.026344,0.025932,0.025845,0.027174,0.029816,0.035528,0.040851,0.043895,0.045541,0.044894,0.042861,0.040904,0.040149,0.039223,0.029330,0.026584,0.038510,0.042823,0.042663,0.042054,0.041819,0.051613,0.051315,0.050931,0.050556,0.049227,0.040931,0.031310,0.027923,0.026641,0.026916,0.027204,0.027410,0.027608,0.028298,0.030599,0.032180,0.036053,0.039822,0.043735,0.046004,0.046663,0.043522,0.040549,0.040408,0.042445,0.041735,0.029818,0.030354,0.041339,0.042191,0.041947,0.041715,0.051728,0.051491,0.051115,0.050693,0.046957,0.035288,0.030838,0.027894,0.026982,0.027262,0.027832,0.028477,0.029534,0.031429,0.031903,0.032450,0.034103,0.038833,0.044165,0.046938,0.047333,0.044250,0.039454,0.039070,0.040621,0.044262,0.038914,0.027474,0.035144,0.039304,0.039086,0.038856,0.051891,0.051628,0.051308,0.050732,0.043704,0.036233,0.030701,0.028131,0.027637,0.027985,0.028633,0.029667,0.030834,0.034237,0.035679,0.035504,0.038839,0.043066,0.046110,0.048531,0.048814,0.046947,0.044027,0.042574,0.042639,0.043103,0.042236,0.029176,0.028722,0.038238,0.038416,0.038445,0.052246,0.051884,0.051597,0.050357,0.042200,0.040128,0.031057,0.028605,0.028745,0.029038,0.029245,0.030169,0.030711,0.033097,0.036418,0.038160,0.039599,0.041323,0.043596,0.045578,0.047098,0.047282,0.046428,0.045255,0.043687,0.041295,0.038723,0.027342,0.024970,0.039303,0.040704,0.040669,0.052711,0.052212,0.051771,0.049663,0.042137,0.043879,0.032671,0.029202,0.028758,0.027831,0.027192,0.027212,0.027453,0.028118,0.029430,0.030745,0.032747,0.032991,0.033783,0.035875,0.038391,0.041021,0.043741,0.044986,0.044357,0.041043,0.034224,0.024767,0.021986,0.038528,0.041502,0.039493,0.053171,0.052612,0.051921,0.048291,0.041562,0.045838,0.033158,0.027488,0.025835,0.024775,0.024057,0.023890,0.023987,0.024514,0.024949,0.025565,0.026156,0.026332,0.025985,0.026079,0.027004,0.028027,0.030633,0.034203,0.037691,0.039276,0.032968,0.023353,0.020316,0.035774,0.040166,0.036639,0.053564,0.052422,0.051147,0.046922,0.041632,0.044622,0.028916,0.021646,0.018976,0.017596,0.017226,0.017573,0.018680,0.020348,0.022055,0.023281,0.023554,0.022243,0.019658,0.017556,0.016105,0.015998,0.017561,0.020820,0.024368,0.029980,0.031958,0.023490,0.018545,0.032943,0.037571,0.036139,0.053795,0.052045,0.049628,0.043745,0.037059,0.032224,0.021436,0.018626,0.017874,0.016707,0.015411,0.014189,0.014128,0.015787,0.018748,0.021398,0.022326,0.019293,0.014962,0.013100,0.012770,0.014188,0.016413,0.018203,0.018846,0.019147,0.021538,0.021464,0.017841,0.031880,0.035452,0.037541,0.053972,0.051486,0.040306,0.029623,0.026614,0.031259,0.024871,0.021770,0.020449,0.018748,0.016846,0.015661,0.013637,0.011527,0.014117,0.019367,0.020035,0.013986,0.012013,0.014131,0.014802,0.016218,0.018705,0.020564,0.020970,0.020397,0.017127,0.012431,0.014777,0.026490,0.034846,0.039061,0.053668,0.051206,0.039100,0.027278,0.031061,0.036376,0.025303,0.021065,0.018951,0.016734,0.014529,0.014171,0.014920,0.011808,0.018731,0.031534,0.032538,0.012877,0.014339,0.015202,0.013824,0.015087,0.018358,0.020499,0.020579,0.021528,0.022461,0.012675,0.011711,0.018692,0.035353,0.040465,0.053945,0.052575,0.047967,0.034740,0.030102,0.029655,0.022833,0.018559,0.014487,0.011990,0.011798,0.013876,0.017340,0.013616,0.019069,0.031246,0.032469,0.014111,0.017575,0.015731,0.012792,0.011601,0.013421,0.016274,0.017982,0.020161,0.023551,0.015058,0.014657,0.027776,0.039917,0.041297,0.054046,0.052857,0.049996,0.038509,0.034720,0.030819,0.022594,0.017264,0.013613,0.012344,0.014532,0.018520,0.020883,0.015138,0.021580,0.034913,0.028610,0.014164,0.020447,0.020243,0.016921,0.014229,0.013244,0.014487,0.017734,0.022618,0.024586,0.016990,0.021149,0.037811,0.041715,0.041292,0.054035,0.053231,0.050678,0.040619,0.035608,0.033944,0.025635,0.021708,0.018849,0.017949,0.019792,0.022215,0.020966,0.015567,0.028854,0.045554,0.036504,0.017319,0.022309,0.025017,0.023382,0.020717,0.018547,0.019493,0.025580,0.033851,0.029057,0.018615,0.023063,0.029103,0.039661,0.041661,0.054265,0.053644,0.050660,0.044606,0.037330,0.033520,0.027045,0.023992,0.022644,0.022408,0.022984,0.022711,0.018515,0.019109,0.032928,0.046643,0.043523,0.024669,0.021679,0.026046,0.027087,0.026253,0.025037,0.027375,0.034765,0.040281,0.029061,0.020586,0.025169,0.026932,0.040031,0.041972,0.054359,0.053809,0.050394,0.046164,0.042436,0.029843,0.026399,0.025004,0.024113,0.023896,0.023216,0.020212,0.017484,0.023475,0.031007,0.039791,0.042905,0.032522,0.021398,0.024142,0.027417,0.029671,0.031572,0.035184,0.039155,0.035430,0.023809,0.024101,0.028209,0.030192,0.040710,0.042107,0.054148,0.053599,0.050898,0.046337,0.042373,0.030211,0.025414,0.024742,0.023211,0.022076,0.019949,0.017856,0.020686,0.024608,0.027508,0.030786,0.033998,0.032165,0.025179,0.021917,0.026404,0.030883,0.033758,0.036896,0.036135,0.028137,0.024362,0.027777,0.029148,0.032283,0.040540,0.041471,0.053394,0.052935,0.051211,0.047100,0.038127,0.029665,0.026857,0.024573,0.022317,0.020920,0.020726,0.019806,0.021932,0.021241,0.023967,0.026430,0.025833,0.022698,0.023989,0.023892,0.024800,0.028176,0.031071,0.032993,0.032039,0.030258,0.028122,0.028008,0.028121,0.033432,0.039914,0.040116,0.053019,0.052614,0.051175,0.046180,0.035725,0.029161,0.027301,0.026013,0.024660,0.023355,0.022335,0.020658,0.019416,0.015782,0.019371,0.023218,0.020773,0.015510,0.018926,0.024394,0.028437,0.027644,0.030096,0.034464,0.033532,0.030037,0.027525,0.026747,0.026531,0.034238,0.039339,0.039190,0.054163,0.053713,0.052163,0.044231,0.033892,0.029090,0.027075,0.025792,0.024736,0.023879,0.023232,0.021850,0.018741,0.014922,0.016122,0.019762,0.018103,0.015420,0.017859,0.023786,0.028920,0.028375,0.028342,0.030276,0.029701,0.027453,0.026398,0.026012,0.025130,0.033681,0.041200,0.041187,0.055658,0.055138,0.053478,0.042591,0.032403,0.028606,0.026694,0.025638,0.024709,0.023881,0.022766,0.019891,0.015526,0.011000,0.013441,0.017969,0.016669,0.015008,0.016948,0.020767,0.023685,0.026184,0.027436,0.027866,0.027417,0.026520,0.025978,0.025103,0.024857,0.036652,0.042862,0.042447,0.057107,0.056527,0.055003,0.045769,0.033350,0.028348,0.026565,0.025411,0.023666,0.021128,0.018133,0.016379,0.015320,0.014330,0.016712,0.019028,0.020177,0.020344,0.019321,0.018701,0.018767,0.020962,0.024859,0.026463,0.026254,0.025900,0.025319,0.023910,0.026369,0.040637,0.043803,0.043222,0.058470,0.057767,0.056470,0.049424,0.034231,0.027939,0.026319,0.024664,0.020099,0.016064,0.016593,0.017482,0.017187,0.016310,0.017163,0.018625,0.019546,0.019201,0.019294,0.019695,0.018219,0.015518,0.017536,0.023266,0.025096,0.025301,0.024456,0.023269,0.029159,0.042705,0.044525,0.044142,0.059474,0.058818,0.057788,0.051833,0.035105,0.027538,0.025884,0.023789,0.017400,0.015801,0.017940,0.016014,0.015030,0.014741,0.015313,0.015909,0.016343,0.015860,0.015517,0.016098,0.017286,0.015873,0.013518,0.019279,0.024070,0.024454,0.023801,0.022805,0.031677,0.042298,0.043542,0.043774,0.059042,0.058363,0.057040,0.051666,0.036655,0.027460,0.025383,0.023739,0.018583,0.017191,0.016985,0.015355,0.016285,0.016031,0.016096,0.015694,0.015808,0.015947,0.016379,0.015913,0.015309,0.016316,0.016432,0.019619,0.023373,0.023353,0.022770,0.021902,0.033025,0.040946,0.040859,0.041095,0.055812,0.054812,0.053778,0.050255,0.037715,0.026272,0.024421,0.023609,0.021279,0.019802,0.019224,0.018009,0.017537,0.017654,0.018165,0.017829,0.018200,0.018652,0.018696,0.018100,0.018227,0.018495,0.019503,0.021429,0.022609,0.022225,0.020284,0.018890,0.030853,0.037186,0.038760,0.039616,0.053367,0.052370,0.051253,0.047163,0.031982,0.021883,0.022843,0.022924,0.022078,0.021134,0.020148,0.019253,0.018090,0.016863,0.016326,0.015796,0.016626,0.017463,0.017870,0.018529,0.019372,0.019813,0.020772,0.021652,0.021323,0.019961,0.015623,0.012647,0.017720,0.021965,0.027126,0.031851,0.048616,0.047092,0.042255,0.030051,0.016086,0.015342,0.020030,0.021967,0.021909,0.021179,0.020513,0.019885,0.018655,0.016685,0.014271,0.012610,0.014199,0.016031,0.017562,0.018996,0.019707,0.020373,0.021373,0.021474,0.020144,0.016436,0.010031,0.007552,0.009192,0.011236,0.013136,0.015975,0.033380,0.029367,0.019487,0.010839,0.007816,0.009766,0.015245,0.019529,0.020790,0.020372,0.020646,0.020665,0.020204,0.019715,0.018560,0.017795,0.018665,0.019603,0.020150,0.020686,0.021068,0.021368,0.021522,0.020519,0.017767,0.011659,0.005737,0.005691,0.005460,0.006697,0.009039,0.011006,0.015292,0.011731,0.007514,0.005281,0.004797,0.005772,0.009819,0.015711,0.018174,0.018025,0.019127,0.019980,0.020223,0.020737,0.021040,0.021138,0.021078,0.021142,0.021194,0.020876,0.021149,0.021227,0.020339,0.018036,0.013787,0.008130,0.003896,0.004720,0.006347,0.005211,0.005898,0.008178,0.008988,0.005851,0.004062,0.003292,0.003086,0.003419,0.006264,0.011675,0.014407,0.014407,0.015750,0.017022,0.017131,0.018651,0.020426,0.021113,0.020572,0.019957,0.018810,0.017416,0.017888,0.018319,0.017118,0.014433,0.010303,0.007508,0.004750,0.002789,0.005826,0.004682,0.005767,0.006894,0.001186,0.001590,0.000081,0.003973,0.000442,0.000160,0.000360,0.005216,0.000107,0.000073,0.000001,0.000101,0.000433,0.000107,0.000588,0.003253,0.000319,0.000065,0.000018,0.000044,0.000027,0.000003,0.000047,0.000032,0.000357,0.000088,0.000001,0.000059,0.001198,0.000097,0.001712,0.001246,0.001261,0.003706,0.000034,0.001735,0.000061,0.000022,0.000045,0.000713,0.000008,0.000076,0.000001,0.000043,0.000029,0.000035,0.000058,0.000627,0.005775,0.002398,0.000172,0.000853,0.000149,0.000029,0.000116,0.000647,0.006322,0.000700,0.000110,0.000593,0.007360,0.000341,0.001980,0.002472,0.044340,0.027983,0.039395,0.036811,0.038220,0.019443,0.019363,0.027062,0.040701,0.020823,0.024800,0.032147,0.028429,0.018146,0.018559,0.018497,0.002340,0.001832,0.001415,0.001274,0.001619,0.001321,0.001236,0.001249,0.001619,0.001463,0.001310,0.001231,0.001537,0.002255,0.002464,0.002815,0.003038,0.002159,0.002141,0.002099,0.001710,0.002579,0.001682,0.002220,0.003517,0.003457,0.002068,0.001451,0.001656,0.001358,0.001478,0.001861');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'tunivoyagee'
--

--
-- Dumping routines for database 'tunivoyagee'
--

--
-- Final view structure for view `conversations_view`
--

/*!50001 DROP VIEW IF EXISTS `conversations_view`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `conversations_view` AS select case when `m1`.`sender_id` < `m1`.`receiver_id` then `m1`.`sender_id` else `m1`.`receiver_id` end AS `user1`,case when `m1`.`sender_id` < `m1`.`receiver_id` then `m1`.`receiver_id` else `m1`.`sender_id` end AS `user2`,max(`m1`.`created_at`) AS `last_message_date`,(select `m2`.`content` from `messages` `m2` where `m2`.`sender_id` = `m1`.`sender_id` and `m2`.`receiver_id` = `m1`.`receiver_id` or `m2`.`sender_id` = `m1`.`receiver_id` and `m2`.`receiver_id` = `m1`.`sender_id` order by `m2`.`created_at` desc limit 1) AS `last_message` from `messages` `m1` group by case when `m1`.`sender_id` < `m1`.`receiver_id` then `m1`.`sender_id` else `m1`.`receiver_id` end,case when `m1`.`sender_id` < `m1`.`receiver_id` then `m1`.`receiver_id` else `m1`.`sender_id` end */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-03-28 20:08:14


-- Delivery adjustments for the packaged desktop app
UPDATE messages SET file_path = REPLACE(file_path, 'uploads\\messages\\', 'http://localhost:7878/tunivoyage_uploads/messages/') WHERE file_path LIKE 'uploads\\messages\\%';
UPDATE messages SET file_path = REPLACE(file_path, 'uploads/messages/', 'http://localhost:7878/tunivoyage_uploads/messages/') WHERE file_path LIKE 'uploads/messages/%';
UPDATE messages SET file_path = REPLACE(file_path, 'http://localhost/tunivoyage_uploads/', 'http://localhost:7878/tunivoyage_uploads/') WHERE file_path LIKE 'http://localhost/tunivoyage_uploads/%';

