-- --------------------------------------------------------
-- Host:                         127.0.0.1
-- Versión del servidor:         8.4.3 - MySQL Community Server - GPL
-- SO del servidor:              Win64
-- HeidiSQL Versión:             12.8.0.6908
-- --------------------------------------------------------

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET NAMES utf8 */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;


-- Volcando estructura de base de datos para home_care_db
DROP DATABASE IF EXISTS `home_care_db`;
CREATE DATABASE IF NOT EXISTS `home_care_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;
USE `home_care_db`;

-- Volcando estructura para tabla home_care_db.balance_hidrico
DROP TABLE IF EXISTS `balance_hidrico`;
CREATE TABLE IF NOT EXISTS `balance_hidrico` (
  `id_balance` int NOT NULL AUTO_INCREMENT,
  `id_paciente` int NOT NULL,
  `fecha_tratamiento` date NOT NULL,
  `tipo_sistemadp` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `presion_arterial` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pulso` int DEFAULT NULL,
  `total_infusion` int NOT NULL DEFAULT '0',
  `total_drenaje` int NOT NULL DEFAULT '0',
  `total_balance_final` int NOT NULL DEFAULT '0',
  PRIMARY KEY (`id_balance`),
  KEY `id_paciente` (`id_paciente`),
  CONSTRAINT `balance_hidrico_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla home_care_db.balance_hidrico: ~0 rows (aproximadamente)

-- Volcando estructura para tabla home_care_db.glicemia
DROP TABLE IF EXISTS `glicemia`;
CREATE TABLE IF NOT EXISTS `glicemia` (
  `id_glicemia` int NOT NULL AUTO_INCREMENT,
  `id_paciente` int NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `estado_medicion` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nivel_glucosa` int NOT NULL,
  `diagnostico` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_glicemia`),
  KEY `id_paciente` (`id_paciente`),
  CONSTRAINT `glicemia_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `paciente` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla home_care_db.glicemia: ~0 rows (aproximadamente)
INSERT IGNORE INTO `glicemia` (`id_glicemia`, `id_paciente`, `fecha`, `hora`, `estado_medicion`, `nivel_glucosa`, `diagnostico`) VALUES
	(1, 2, '2026-07-09', '04:59:00', 'En ayunas', 95, 'Normal'),
	(2, 2, '2026-07-09', '15:15:00', '2 horas después de comer', 70, 'Normal'),
	(3, 2, '2026-07-09', '18:07:00', '2 horas después de comer', 200, 'Hiperglucemia');

-- Volcando estructura para tabla home_care_db.medico
DROP TABLE IF EXISTS `medico`;
CREATE TABLE IF NOT EXISTS `medico` (
  `id_medico` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `nombre_medico` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `especialidad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_medico`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `medico_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario_acceso` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla home_care_db.medico: ~0 rows (aproximadamente)

-- Volcando estructura para tabla home_care_db.paciente
DROP TABLE IF EXISTS `paciente`;
CREATE TABLE IF NOT EXISTS `paciente` (
  `id_paciente` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `nombre_paciente` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_paciente`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `paciente_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuario_acceso` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla home_care_db.paciente: ~2 rows (aproximadamente)
INSERT IGNORE INTO `paciente` (`id_paciente`, `id_usuario`, `nombre_paciente`) VALUES
	(1, 2, 'Juan Pérez (Paciente Genérico)'),
	(2, 3, 'keymer castillo');

-- Volcando estructura para tabla home_care_db.recambios
DROP TABLE IF EXISTS `recambios`;
CREATE TABLE IF NOT EXISTS `recambios` (
  `id_recambio` int NOT NULL AUTO_INCREMENT,
  `id_balance` int NOT NULL,
  `numero_recambio` int NOT NULL,
  `concentracion` varchar(10) COLLATE utf8mb4_unicode_ci NOT NULL,
  `infusion` int NOT NULL DEFAULT '2000',
  `drenaje` int NOT NULL,
  `cualidad` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `balance` int NOT NULL,
  PRIMARY KEY (`id_recambio`),
  KEY `id_balance` (`id_balance`),
  CONSTRAINT `recambios_ibfk_1` FOREIGN KEY (`id_balance`) REFERENCES `balance_hidrico` (`id_balance`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla home_care_db.recambios: ~0 rows (aproximadamente)

-- Volcando estructura para tabla home_care_db.usuario_acceso
DROP TABLE IF EXISTS `usuario_acceso`;
CREATE TABLE IF NOT EXISTS `usuario_acceso` (
  `id_usuario` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rol` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Volcando datos para la tabla home_care_db.usuario_acceso: ~3 rows (aproximadamente)
INSERT IGNORE INTO `usuario_acceso` (`id_usuario`, `username`, `password`, `rol`) VALUES
	(1, 'admin', '$2y$10$Uv12Xm68YJ7K6k1Npe0S/.kE5h5Q0G6G3bQJ8r0eH39H4A8e5Z1e.', 'admin'),
	(2, 'paciente', '$2y$10$R9oR2bO4dE8mS5w7f8g9u.wYV6PzX2K5mQx7O3H9L1k0R1e2Z3a4.', 'paciente'),
	(3, '4-814-48', '$2y$10$IbM0NPbKFigF64FlRpAUrOdMAsQDUlIXwg72NXl5qSs.jTeC5yluq', 'paciente');

/*!40103 SET TIME_ZONE=IFNULL(@OLD_TIME_ZONE, 'system') */;
/*!40101 SET SQL_MODE=IFNULL(@OLD_SQL_MODE, '') */;
/*!40014 SET FOREIGN_KEY_CHECKS=IFNULL(@OLD_FOREIGN_KEY_CHECKS, 1) */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40111 SET SQL_NOTES=IFNULL(@OLD_SQL_NOTES, 1) */;
