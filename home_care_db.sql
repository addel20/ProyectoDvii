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


-- -- ============================================
-- 1. DESACTIVAR RESTRICCIONES DE CLAVES FORÁNEAS
-- ============================================
SET FOREIGN_KEY_CHECKS = 0;

-- ============================================
-- 2. CREAR BASE DE DATOS
-- ============================================
CREATE DATABASE IF NOT EXISTS `home_care_db` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `home_care_db`;

-- ============================================
-- 3. TABLA: usuarios (UNIFICADA)
-- ============================================
DROP TABLE IF EXISTS `usuarios`;
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id_usuario` int NOT NULL AUTO_INCREMENT,
  `username` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre_completo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `telefono` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rol` enum('admin','medico','paciente') COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_usuario`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. TABLA: pacientes (DETALLES ESPECÍFICOS)
-- ============================================
DROP TABLE IF EXISTS `pacientes`;
CREATE TABLE IF NOT EXISTS `pacientes` (
  `id_paciente` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `fecha_nacimiento` date DEFAULT NULL,
  `genero` enum('M','F','Otro') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `direccion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `tipo_diabetes` enum('Tipo1','Tipo2','Gestacional','Otro') DEFAULT NULL,
  `fecha_diagnostico_renal` date DEFAULT NULL,
  PRIMARY KEY (`id_paciente`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `pacientes_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. TABLA: medicos (DETALLES ESPECÍFICOS)
-- ============================================
DROP TABLE IF EXISTS `medicos`;
CREATE TABLE IF NOT EXISTS `medicos` (
  `id_medico` int NOT NULL AUTO_INCREMENT,
  `id_usuario` int NOT NULL,
  `especialidad` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `numero_colegiatura` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `clinica` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id_medico`),
  KEY `id_usuario` (`id_usuario`),
  CONSTRAINT `medicos_ibfk_1` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. TABLA: paciente_medico (RELACIÓN N:M)
-- ============================================
DROP TABLE IF EXISTS `paciente_medico`;
CREATE TABLE IF NOT EXISTS `paciente_medico` (
  `id_relacion` int NOT NULL AUTO_INCREMENT,
  `id_paciente` int NOT NULL,
  `id_medico` int NOT NULL,
  `fecha_asignacion` datetime DEFAULT CURRENT_TIMESTAMP,
  `activo` tinyint(1) DEFAULT '1',
  `notas_asignacion` text COLLATE utf8mb4_unicode_ci,
  PRIMARY KEY (`id_relacion`),
  KEY `id_paciente` (`id_paciente`),
  KEY `id_medico` (`id_medico`),
  UNIQUE KEY `relacion_unica` (`id_paciente`, `id_medico`),
  CONSTRAINT `paciente_medico_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `paciente_medico_ibfk_2` FOREIGN KEY (`id_medico`) REFERENCES `medicos` (`id_medico`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. TABLA: balance_hidrico
-- ============================================
DROP TABLE IF EXISTS `balance_hidrico`;
CREATE TABLE IF NOT EXISTS `balance_hidrico` (
  `id_balance` int NOT NULL AUTO_INCREMENT,
  `id_paciente` int NOT NULL,
  `fecha_tratamiento` date NOT NULL,
  `tipo_sistemadp` enum('Baxter','Fresenius Medical Care') COLLATE utf8mb4_unicode_ci NOT NULL,
  `presion_arterial_sistolica` int DEFAULT NULL,
  `presion_arterial_diastolica` int DEFAULT NULL,
  `pulso` int DEFAULT NULL,
  `total_infusion` int NOT NULL DEFAULT '0',
  `total_drenaje` int NOT NULL DEFAULT '0',
  `total_balance_final` int NOT NULL DEFAULT '0',
  `fecha_registro` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_balance`),
  KEY `id_paciente` (`id_paciente`),
  CONSTRAINT `balance_hidrico_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. TABLA: recambios
-- ============================================
DROP TABLE IF EXISTS `recambios`;
CREATE TABLE IF NOT EXISTS `recambios` (
  `id_recambio` int NOT NULL AUTO_INCREMENT,
  `id_balance` int NOT NULL,
  `numero_recambio` int NOT NULL CHECK (`numero_recambio` BETWEEN 1 AND 4),
  `concentracion` enum('1.5%','2.5%','7.5%') COLLATE utf8mb4_unicode_ci NOT NULL,
  `infusion` int NOT NULL DEFAULT '2000',
  `drenaje` int NOT NULL,
  `cualidad` enum('Claro','Turbio') COLLATE utf8mb4_unicode_ci NOT NULL,
  `balance` int NOT NULL,
  PRIMARY KEY (`id_recambio`),
  KEY `id_balance` (`id_balance`),
  UNIQUE KEY `recambio_unico` (`id_balance`, `numero_recambio`),
  CONSTRAINT `recambios_ibfk_1` FOREIGN KEY (`id_balance`) REFERENCES `balance_hidrico` (`id_balance`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 9. TABLA: glicemia
-- ============================================
DROP TABLE IF EXISTS `glicemia`;
CREATE TABLE IF NOT EXISTS `glicemia` (
  `id_glicemia` int NOT NULL AUTO_INCREMENT,
  `id_paciente` int NOT NULL,
  `fecha` date NOT NULL,
  `hora` time NOT NULL,
  `estado_medicion` enum('En ayunas','Antes de la comida','2 horas después de la comida') COLLATE utf8mb4_unicode_ci NOT NULL,
  `nivel_glucosa` int NOT NULL,
  `diagnostico` enum('Hipoglucemia','Normal','Prediabetes','Hiperglucemia') COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`id_glicemia`),
  KEY `id_paciente` (`id_paciente`),
  CONSTRAINT `glicemia_ibfk_1` FOREIGN KEY (`id_paciente`) REFERENCES `pacientes` (`id_paciente`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 10. USUARIOS PREDETERMINADOS (CONTRASEÑAS: admin2026, paciente2026, medico2026)
-- ============================================
INSERT IGNORE INTO `usuarios` (`username`, `password`, `nombre_completo`, `email`, `rol`) VALUES
('admin', '$2y$10$Uv12Xm68YJ7K6k1Npe0S/.kE5h5Q0G6G3bQJ8r0eH39H4A8e5Z1e.', 'Administrador Sistema', 'admin@homecare.com', 'admin'),
('paciente', '$2y$10$R9oR2bO4dE8mS5w7f8g9u.wYV6PzX2K5mQx7O3H9L1k0R1e2Z3a4.', 'Juan Pérez', 'juan.perez@email.com', 'paciente'),
('medico', '$2y$10$X9yR2bO4dE8mS5w7f8g9u.wYV6PzX2K5mQx7O3H9L1k0R1e2Z3a4.', 'Dr. Carlos Gómez', 'carlos.gomez@hospital.com', 'medico');

-- Insertar paciente específico
INSERT IGNORE INTO `pacientes` (`id_usuario`, `fecha_nacimiento`, `genero`, `direccion`, `tipo_diabetes`) VALUES
((SELECT id_usuario FROM `usuarios` WHERE username = 'paciente'), '1985-05-15', 'M', 'Calle Principal #123', 'Tipo2');

-- Insertar médico específico
INSERT IGNORE INTO `medicos` (`id_usuario`, `especialidad`, `numero_colegiatura`, `clinica`) VALUES
((SELECT id_usuario FROM `usuarios` WHERE username = 'medico'), 'Nefrología', 'MED-2026-001', 'Hospital Regional de Chiriquí');

-- Relacionar paciente con médico
INSERT IGNORE INTO `paciente_medico` (`id_paciente`, `id_medico`) VALUES
((SELECT id_paciente FROM `pacientes` WHERE id_usuario = (SELECT id_usuario FROM `usuarios` WHERE username = 'paciente')),
 (SELECT id_medico FROM `medicos` WHERE id_usuario = (SELECT id_usuario FROM `usuarios` WHERE username = 'medico')));

-- ============================================
-- 11. REACTIVAR RESTRICCIONES DE CLAVES FORÁNEAS
-- ============================================
SET FOREIGN_KEY_CHECKS = 1;