-- MySQL dump 10.13  Distrib 8.4.7, for Win64 (x86_64)
--
-- Host: localhost    Database: andablotacos
-- ------------------------------------------------------
-- Server version	9.7.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Table structure for table `detalle_venta`
--

DROP TABLE IF EXISTS `detalle_venta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `detalle_venta` (
  `id_detalle` int NOT NULL AUTO_INCREMENT,
  `id_venta` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL,
  `precio_unitario` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id_detalle`),
  KEY `fk_detalle_venta` (`id_venta`),
  KEY `fk_detalle_productos` (`id_producto`),
  CONSTRAINT `fk_detalle_productos` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_detalle_venta` FOREIGN KEY (`id_venta`) REFERENCES `venta` (`id_venta`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `detalle_venta`
--

LOCK TABLES `detalle_venta` WRITE;
/*!40000 ALTER TABLE `detalle_venta` DISABLE KEYS */;
INSERT INTO `detalle_venta` VALUES (1,1,2,1,30.00,30.00),(2,2,1,11,20.00,220.00),(3,3,1,3,20.00,60.00),(4,4,1,4,20.00,80.00),(5,5,1,1,20.00,20.00),(6,5,2,1,30.00,30.00),(7,6,1,2,20.00,40.00),(8,6,4,2,18.00,36.00),(9,6,7,2,20.00,40.00),(10,7,1,1,20.00,20.00),(11,8,1,1,20.00,20.00),(12,8,2,1,30.00,30.00),(13,9,1,3,20.00,60.00),(14,9,4,1,18.00,18.00),(15,10,1,1,20.00,20.00),(16,10,2,1,30.00,30.00),(17,10,3,2,22.00,44.00),(18,10,4,5,18.00,90.00),(19,11,4,1,18.00,18.00),(20,12,1,1,20.00,20.00),(21,12,7,1,20.00,20.00),(22,13,1,1,20.00,20.00),(23,13,3,1,22.00,22.00),(24,13,7,1,20.00,20.00);
/*!40000 ALTER TABLE `detalle_venta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `productos`
--

DROP TABLE IF EXISTS `productos`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `productos` (
  `id_producto` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(100) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `descripcion` text,
  `categoria` varchar(50) NOT NULL,
  `disponible` tinyint(1) DEFAULT '1',
  `imagen` varchar(255) DEFAULT NULL,
  `archivo_pdf` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_producto`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `productos`
--

LOCK TABLES `productos` WRITE;
/*!40000 ALTER TABLE `productos` DISABLE KEYS */;
INSERT INTO `productos` VALUES (1,'Tacos al Pastor',20.00,'Carne marinada con receta secreta, piña asada, cebolla, cilantro y limón al gusto.','Tacos',1,NULL,NULL),(2,'Tacos de Suadero',30.00,'Suave, jugoso y dorado en su punto exacto. El clásico de las noches de taquería.','Tacos',1,NULL,NULL),(3,'Tacos de Bistec',22.00,'Bistec de res fresco a la plancha con cebollitas cambray y frijolitos charros.','Tacos',1,NULL,NULL),(4,'Tacos de Longaniza',18.00,'Longaniza de primera calidad bien doradita con salsa verde o roja.','Tacos',1,NULL,NULL),(5,'Combo Taquiza Familiar',220.00,'Incluye 10 tacos surtidos (pastor, suadero y bistec) con cebollitas y dos refrescos.','Combos',1,NULL,NULL),(6,'Refresco de Vidrio',25.00,'Refresco frío en botella de vidrio de 355ml (Coca-Cola, Jarrito, Sidral).','Bebidas',1,NULL,NULL),(7,'Agua Fresca del Día',20.00,'Agua natural preparada al día (Horchata, Jamaica o Limón con chía).','Bebidas',1,NULL,NULL);
/*!40000 ALTER TABLE `productos` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `usuarios`
--

DROP TABLE IF EXISTS `usuarios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `usuarios` (
  `id_usuario` int NOT NULL AUTO_INCREMENT,
  `nombre` varchar(50) NOT NULL,
  `apellido_paterno` varchar(50) NOT NULL,
  `apellido_materno` varchar(50) DEFAULT NULL,
  `correo` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `telefono` varchar(20) NOT NULL,
  `rol` enum('cliente','admin') NOT NULL DEFAULT 'cliente',
  `foto_perfil` varchar(255) DEFAULT NULL,
  `fecha_registro` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `uq_usuarios_correo` (`correo`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `usuarios`
--

LOCK TABLES `usuarios` WRITE;
/*!40000 ALTER TABLE `usuarios` DISABLE KEYS */;
INSERT INTO `usuarios` VALUES (1,'','',NULL,'','','','cliente',NULL,'2026-11-29 10:26:20'),(2,'irving','andablo','Islas','lospekas2@gmail.com','$2y$10$n311U2x8ih/1.6vFb.ITe.wY6Er1LHRrGPvBpOPtthIuhpJdog/l.','5621404676','admin','img/avatares/avatar_taco.svg','2026-11-29 10:47:06'),(6,'usuario1','hernandez','pineda','e@e.com','$2y$10$sdvlrd4mgAiAJyabMYcH5O5l/gRt.t5lhmGtqNJT./uTk6invg97W','1234567890','cliente',NULL,'2026-11-29 11:02:44'),(7,'user','user','user','user@gmail.com','$2y$10$8wE0wf0NnK2eCglh/6w2GOY9TrpPIKc1.5CBiKu3Y/az3MK4QVVr6','1234567890','cliente',NULL,'2026-11-29 13:57:20'),(8,'Angel Ulises','Gonzalez','a','a@gmail.com','$2y$10$w.yNLwIlLRi1X6fwIBSmq.287W4BQNvsOtC/knlU5Nm97WvJ.PEIa','7731886755','cliente','img/perfiles/avatar_8_1796071326.webp','2026-11-30 14:38:56'),(9,'monserrath','muñoz','juarez','monse@gmail.com','$2y$10$Xc1Nq18pn.GPFPhTQypOvuOuRG/vHJ9eTUk6UOLJusedDKPvRDSHC','5633716710','cliente','img/perfiles/avatar_9_1796086826.webp','2026-11-30 18:59:42');
/*!40000 ALTER TABLE `usuarios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `venta`
--

DROP TABLE IF EXISTS `venta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `venta` (
  `id_venta` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `total` decimal(10,2) NOT NULL,
  `tipo_de_servicio` varchar(50) NOT NULL,
  `notas` text,
  `estado` varchar(30) DEFAULT 'pendiente',
  `fecha_venta` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_venta`),
  KEY `fk_venta_usuarios` (`id_usuario`),
  CONSTRAINT `fk_venta_usuarios` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `venta`
--

LOCK TABLES `venta` WRITE;
/*!40000 ALTER TABLE `venta` DISABLE KEYS */;
INSERT INTO `venta` VALUES (1,2,30.00,'domicilio','','pendiente','2026-11-29 21:32:16'),(2,2,220.00,'recoger','Con salsa verde 🌶️','pendiente','2026-11-29 21:39:25'),(3,2,60.00,'recoger','','pendiente','2026-11-29 22:19:39'),(4,2,80.00,'recoger','','pendiente','2026-11-29 22:20:23'),(5,2,50.00,'recoger','','pendiente','2026-11-30 00:20:18'),(6,2,116.00,'domicilio','Con mucha piña asada 🍍 · Con todo (cebolla y cilantro) 🧅','pendiente','2026-11-30 12:27:46'),(7,8,20.00,'recoger','','pendiente','2026-11-30 14:39:40'),(8,2,50.00,'domicilio','Con salsa verde 🌶️ · Con salsa roja bien brava 🔥','pendiente','2026-11-30 16:00:44'),(9,2,78.00,'recoger','Sin verdura 🚫','pendiente','2026-11-30 18:57:05'),(10,9,184.00,'recoger','','pendiente','2026-11-30 19:00:55'),(11,2,18.00,'recoger','Sin verdura 🚫','pendiente','2026-12-01 20:27:17'),(12,2,40.00,'recoger','','pendiente','2026-12-01 20:49:15'),(13,2,62.00,'recoger','Con salsa verde 🌶️ · Con salsa roja bien brava 🔥','pendiente','2026-12-01 21:22:33');
/*!40000 ALTER TABLE `venta` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-01 22:30:13
