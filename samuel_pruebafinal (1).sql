-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 02-12-2026 a las 14:45:37
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `samuel_pruebafinal`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ambien`
--

CREATE TABLE `ambien` (
  `id_ambien` int(11) NOT NULL,
  `nombre_ambiente` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ambien`
--

INSERT INTO `ambien` (`id_ambien`, `nombre_ambiente`) VALUES
(1, 'Ambiente 4010'),
(2, 'Ambiente 4011'),
(3, 'Ambiente 4012'),
(4, 'Ambiente 4013'),
(5, 'Ambiente 4014'),
(6, 'Ambiente 4015'),
(7, 'Ambiente 4016'),
(8, 'Ambiente 4017'),
(9, 'Ambiente 4018'),
(10, 'Ambiente 4019');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `devolucion`
--

CREATE TABLE `devolucion` (
  `id_devolucion` int(11) NOT NULL,
  `fecha_devolucion` datetime NOT NULL DEFAULT current_timestamp(),
  `observaciones` text DEFAULT NULL,
  `id_estado` int(11) NOT NULL,
  `id_prestamo` int(11) NOT NULL,
  `id_usuario_admin` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `devolucion`
--

INSERT INTO `devolucion` (`id_devolucion`, `fecha_devolucion`, `observaciones`, `id_estado`, `id_prestamo`, `id_usuario_admin`) VALUES
(21, '2026-12-01 16:09:55', NULL, 18, 28, 1000000001),
(22, '2026-12-02 08:25:50', NULL, 18, 29, 1000000001);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `equipo_electronico`
--

CREATE TABLE `equipo_electronico` (
  `serial` varchar(50) NOT NULL,
  `id_marca` int(11) NOT NULL,
  `id_modelo` int(11) DEFAULT NULL,
  `id_tipo` int(11) NOT NULL,
  `id_estado` int(11) NOT NULL,
  `id_ambien` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `equipo_electronico`
--

INSERT INTO `equipo_electronico` (`serial`, `id_marca`, `id_modelo`, `id_tipo`, `id_estado`, `id_ambien`) VALUES
('Abcn123', 4, NULL, 1, 2, 3),
('EQ-0011', 1, NULL, 1, 2, 1),
('EQ-3241', 7, NULL, 2, 3, 1);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `estado`
--

CREATE TABLE `estado` (
  `id_estado` int(11) NOT NULL,
  `nombre_estado` text NOT NULL,
  `tipo_estado` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `estado`
--

INSERT INTO `estado` (`id_estado`, `nombre_estado`, `tipo_estado`) VALUES
(1, 'Activo', 'USUARIO'),
(2, 'Disponible', 'EQUIPO'),
(3, 'Prestado', 'EQUIPO'),
(4, 'Mantenimiento', 'EQUIPO'),
(5, 'Reservado por turno', 'EQUIPO'),
(6, 'Inactivo', 'USUARIO'),
(7, 'En cola', 'PRESTAMO'),
(8, 'Vigente', 'PRESTAMO'),
(9, 'Cancelado', 'PRESTAMO'),
(10, 'Finalizado', 'PRESTAMO'),
(11, 'Registrada', 'DEVOLUCION'),
(12, 'Pendiente', 'MULTA'),
(13, 'Pagada', 'MULTA'),
(14, 'En proceso', 'MANTENIMIENTO'),
(15, 'Finalizado', 'MANTENIMIENTO'),
(17, 'Inactivo', 'EQUIPO'),
(18, 'Buen estado', 'DEVOLUCION'),
(19, 'Con desgaste', 'DEVOLUCION'),
(20, 'Dañado', 'DEVOLUCION');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `ficha`
--

CREATE TABLE `ficha` (
  `id_ficha` int(11) NOT NULL,
  `id_jornada` int(11) NOT NULL,
  `nom_forma` text NOT NULL,
  `nivel_forma` int(11) NOT NULL,
  `ambiente` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `ficha`
--

INSERT INTO `ficha` (`id_ficha`, `id_jornada`, `nom_forma`, `nivel_forma`, `ambiente`) VALUES
(2758345, 1, 'ADSO', 2, 'Ambiente 4010'),
(2758346, 2, 'ADSO', 2, 'Ambiente 4011'),
(2758347, 3, 'Desarrollo de Videojuegos', 2, 'Ambiente 4012'),
(2758348, 1, 'Producción Multimedia', 2, 'Ambiente 4013'),
(2758349, 2, 'Animación 3D', 2, 'Ambiente 4014'),
(2758350, 1, 'Desarrollo Web', 1, 'Ambiente 4015'),
(2758351, 2, 'Diseño Gráfico', 1, 'Ambiente 4016'),
(2758352, 3, 'Mantenimiento de Equipos de Cómputo', 1, 'Ambiente 4017'),
(2758353, 1, 'Redes y Seguridad Informática', 2, 'Ambiente 4018'),
(2758354, 3, 'Desarrollo Web', 1, 'Ambiente 4019');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `jornada`
--

CREATE TABLE `jornada` (
  `id_jornada` int(11) NOT NULL,
  `nombre_jornada` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `jornada`
--

INSERT INTO `jornada` (`id_jornada`, `nombre_jornada`) VALUES
(1, 'Mañana'),
(2, 'Tarde'),
(3, 'Noche');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `mantenimiento`
--

CREATE TABLE `mantenimiento` (
  `id_mantenimiento` int(11) NOT NULL,
  `descripcion` text DEFAULT NULL,
  `fecha_inicio` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_finalizacion` datetime DEFAULT NULL,
  `id_usuario` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL,
  `id_estado` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `marca`
--

CREATE TABLE `marca` (
  `id_marca` int(11) NOT NULL,
  `nombre_marca` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `marca`
--

INSERT INTO `marca` (`id_marca`, `nombre_marca`) VALUES
(1, 'Lenovo'),
(2, 'Dell'),
(3, 'HP'),
(4, 'Asus'),
(5, 'Acer'),
(6, 'Apple'),
(7, 'Epson'),
(8, 'BenQ'),
(9, 'ViewSonic'),
(10, 'Optoma');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `modelo`
--

CREATE TABLE `modelo` (
  `id_modelo` int(11) NOT NULL,
  `nombre_modelo` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `multa`
--

CREATE TABLE `multa` (
  `id_multa` int(11) NOT NULL,
  `horas_retraso` decimal(10,2) NOT NULL DEFAULT 0.00,
  `horas_retraso_fin` decimal(10,2) NOT NULL DEFAULT 0.00,
  `valor_total` decimal(10,2) NOT NULL DEFAULT 0.00,
  `id_tarifa` int(11) NOT NULL,
  `id_estado` int(11) NOT NULL,
  `id_devolucion` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `multa`
--

INSERT INTO `multa` (`id_multa`, `horas_retraso`, `horas_retraso_fin`, `valor_total`, `id_tarifa`, `id_estado`, `id_devolucion`) VALUES
(1, 10.00, 48.00, 17000.00, 1, 12, 21);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `prestamo`
--

CREATE TABLE `prestamo` (
  `id_prestamo` int(11) NOT NULL,
  `fecha_prestamo_solicitud` datetime NOT NULL DEFAULT current_timestamp(),
  `fecha_entrega_equipo` datetime DEFAULT NULL,
  `fecha_devolucion_programada` datetime NOT NULL,
  `posicion_turno` int(11) DEFAULT NULL,
  `fecha_cancelacion` datetime DEFAULT NULL,
  `id_usuario_aprendiz` int(11) NOT NULL,
  `id_estado` int(11) NOT NULL,
  `codigo` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `prestamo`
--

INSERT INTO `prestamo` (`id_prestamo`, `fecha_prestamo_solicitud`, `fecha_entrega_equipo`, `fecha_devolucion_programada`, `posicion_turno`, `fecha_cancelacion`, `id_usuario_aprendiz`, `id_estado`, `codigo`) VALUES
(28, '2026-12-01 15:53:57', '2026-12-01 15:54:34', '2026-12-17 23:59:59', NULL, NULL, 1000000001, 10, 'Abcn123'),
(29, '2026-12-01 15:54:15', '2026-12-01 16:10:07', '2026-12-31 23:59:59', NULL, NULL, 1000000001, 10, 'Abcn123');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `rol`
--

CREATE TABLE `rol` (
  `id_rol` int(11) NOT NULL,
  `nombre_rol` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `rol`
--

INSERT INTO `rol` (`id_rol`, `nombre_rol`) VALUES
(1, 'Administrador'),
(2, 'Aprendiz'),
(3, 'Técnico');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tarifa`
--

CREATE TABLE `tarifa` (
  `id_tarifa` int(11) NOT NULL,
  `tarifa_base` decimal(10,2) NOT NULL,
  `tarifa_fin` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tarifa`
--

INSERT INTO `tarifa` (`id_tarifa`, `tarifa_base`, `tarifa_fin`) VALUES
(1, 500.00, 250.00);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `tipo_equipo`
--

CREATE TABLE `tipo_equipo` (
  `id_tipo` int(11) NOT NULL,
  `nombre_tipo` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `tipo_equipo`
--

INSERT INTO `tipo_equipo` (`id_tipo`, `nombre_tipo`) VALUES
(1, 'Computador'),
(2, 'Proyector');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `usuario`
--

CREATE TABLE `usuario` (
  `documento` int(11) NOT NULL,
  `nombre` text NOT NULL,
  `apellido` text NOT NULL,
  `correo` varchar(255) NOT NULL,
  `contrasena` varchar(255) NOT NULL,
  `telefono` int(10) UNSIGNED DEFAULT NULL,
  `id_estado` int(11) NOT NULL,
  `id_ficha` int(11) DEFAULT NULL,
  `id_rol` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `usuario`
--

INSERT INTO `usuario` (`documento`, `nombre`, `apellido`, `correo`, `contrasena`, `telefono`, `id_estado`, `id_ficha`, `id_rol`) VALUES
(1000000001, 'Admin', 'Principal', 'admin@sistema.com', '$2y$10$WSbnoTlli6U5kldPTV7MoOPOflcXCQdOh/EqNqN4b/ojQu2S8A0Im', NULL, 1, NULL, 1);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `ambien`
--
ALTER TABLE `ambien`
  ADD PRIMARY KEY (`id_ambien`);

--
-- Indices de la tabla `devolucion`
--
ALTER TABLE `devolucion`
  ADD PRIMARY KEY (`id_devolucion`),
  ADD KEY `fk_devolucion_estado` (`id_estado`),
  ADD KEY `fk_devolucion_prestamo` (`id_prestamo`),
  ADD KEY `fk_devolucion_admin` (`id_usuario_admin`);

--
-- Indices de la tabla `equipo_electronico`
--
ALTER TABLE `equipo_electronico`
  ADD PRIMARY KEY (`serial`),
  ADD KEY `fk_equipo_marca` (`id_marca`),
  ADD KEY `fk_equipo_modelo` (`id_modelo`),
  ADD KEY `fk_equipo_tipo` (`id_tipo`),
  ADD KEY `fk_equipo_estado` (`id_estado`),
  ADD KEY `fk_equipo_ambien` (`id_ambien`);

--
-- Indices de la tabla `estado`
--
ALTER TABLE `estado`
  ADD PRIMARY KEY (`id_estado`),
  ADD UNIQUE KEY `uq_estado` (`nombre_estado`(100),`tipo_estado`(100));

--
-- Indices de la tabla `ficha`
--
ALTER TABLE `ficha`
  ADD PRIMARY KEY (`id_ficha`),
  ADD KEY `idx_ficha_jornada` (`id_jornada`);

--
-- Indices de la tabla `jornada`
--
ALTER TABLE `jornada`
  ADD PRIMARY KEY (`id_jornada`);

--
-- Indices de la tabla `mantenimiento`
--
ALTER TABLE `mantenimiento`
  ADD PRIMARY KEY (`id_mantenimiento`),
  ADD KEY `fk_mant_usuario` (`id_usuario`),
  ADD KEY `fk_mant_equipo` (`codigo`),
  ADD KEY `fk_mant_estado` (`id_estado`);

--
-- Indices de la tabla `marca`
--
ALTER TABLE `marca`
  ADD PRIMARY KEY (`id_marca`);

--
-- Indices de la tabla `modelo`
--
ALTER TABLE `modelo`
  ADD PRIMARY KEY (`id_modelo`);

--
-- Indices de la tabla `multa`
--
ALTER TABLE `multa`
  ADD PRIMARY KEY (`id_multa`),
  ADD KEY `fk_multa_tarifa` (`id_tarifa`),
  ADD KEY `fk_multa_estado` (`id_estado`),
  ADD KEY `fk_multa_devolucion` (`id_devolucion`);

--
-- Indices de la tabla `prestamo`
--
ALTER TABLE `prestamo`
  ADD PRIMARY KEY (`id_prestamo`),
  ADD KEY `fk_prestamo_usuario` (`id_usuario_aprendiz`),
  ADD KEY `fk_prestamo_estado` (`id_estado`),
  ADD KEY `fk_prestamo_equipo` (`codigo`);

--
-- Indices de la tabla `rol`
--
ALTER TABLE `rol`
  ADD PRIMARY KEY (`id_rol`),
  ADD UNIQUE KEY `uq_rol_nombre` (`nombre_rol`(100));

--
-- Indices de la tabla `tarifa`
--
ALTER TABLE `tarifa`
  ADD PRIMARY KEY (`id_tarifa`);

--
-- Indices de la tabla `tipo_equipo`
--
ALTER TABLE `tipo_equipo`
  ADD PRIMARY KEY (`id_tipo`);

--
-- Indices de la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD PRIMARY KEY (`documento`),
  ADD UNIQUE KEY `correo` (`correo`),
  ADD KEY `fk_usuario_estado` (`id_estado`),
  ADD KEY `fk_usuario_ficha` (`id_ficha`),
  ADD KEY `fk_usuario_rol` (`id_rol`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `ambien`
--
ALTER TABLE `ambien`
  MODIFY `id_ambien` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `devolucion`
--
ALTER TABLE `devolucion`
  MODIFY `id_devolucion` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT de la tabla `estado`
--
ALTER TABLE `estado`
  MODIFY `id_estado` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT de la tabla `jornada`
--
ALTER TABLE `jornada`
  MODIFY `id_jornada` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `mantenimiento`
--
ALTER TABLE `mantenimiento`
  MODIFY `id_mantenimiento` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `marca`
--
ALTER TABLE `marca`
  MODIFY `id_marca` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT de la tabla `modelo`
--
ALTER TABLE `modelo`
  MODIFY `id_modelo` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `multa`
--
ALTER TABLE `multa`
  MODIFY `id_multa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `prestamo`
--
ALTER TABLE `prestamo`
  MODIFY `id_prestamo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT de la tabla `rol`
--
ALTER TABLE `rol`
  MODIFY `id_rol` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `tarifa`
--
ALTER TABLE `tarifa`
  MODIFY `id_tarifa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `tipo_equipo`
--
ALTER TABLE `tipo_equipo`
  MODIFY `id_tipo` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `devolucion`
--
ALTER TABLE `devolucion`
  ADD CONSTRAINT `fk_devolucion_admin` FOREIGN KEY (`id_usuario_admin`) REFERENCES `usuario` (`documento`),
  ADD CONSTRAINT `fk_devolucion_estado` FOREIGN KEY (`id_estado`) REFERENCES `estado` (`id_estado`),
  ADD CONSTRAINT `fk_devolucion_prestamo` FOREIGN KEY (`id_prestamo`) REFERENCES `prestamo` (`id_prestamo`);

--
-- Filtros para la tabla `equipo_electronico`
--
ALTER TABLE `equipo_electronico`
  ADD CONSTRAINT `fk_equipo_ambien` FOREIGN KEY (`id_ambien`) REFERENCES `ambien` (`id_ambien`),
  ADD CONSTRAINT `fk_equipo_estado` FOREIGN KEY (`id_estado`) REFERENCES `estado` (`id_estado`),
  ADD CONSTRAINT `fk_equipo_marca` FOREIGN KEY (`id_marca`) REFERENCES `marca` (`id_marca`),
  ADD CONSTRAINT `fk_equipo_modelo` FOREIGN KEY (`id_modelo`) REFERENCES `modelo` (`id_modelo`),
  ADD CONSTRAINT `fk_equipo_tipo` FOREIGN KEY (`id_tipo`) REFERENCES `tipo_equipo` (`id_tipo`);

--
-- Filtros para la tabla `ficha`
--
ALTER TABLE `ficha`
  ADD CONSTRAINT `fk_ficha_jornada` FOREIGN KEY (`id_jornada`) REFERENCES `jornada` (`id_jornada`);

--
-- Filtros para la tabla `mantenimiento`
--
ALTER TABLE `mantenimiento`
  ADD CONSTRAINT `fk_mant_equipo` FOREIGN KEY (`codigo`) REFERENCES `equipo_electronico` (`serial`),
  ADD CONSTRAINT `fk_mant_estado` FOREIGN KEY (`id_estado`) REFERENCES `estado` (`id_estado`),
  ADD CONSTRAINT `fk_mant_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuario` (`documento`);

--
-- Filtros para la tabla `multa`
--
ALTER TABLE `multa`
  ADD CONSTRAINT `fk_multa_devolucion` FOREIGN KEY (`id_devolucion`) REFERENCES `devolucion` (`id_devolucion`),
  ADD CONSTRAINT `fk_multa_estado` FOREIGN KEY (`id_estado`) REFERENCES `estado` (`id_estado`),
  ADD CONSTRAINT `fk_multa_tarifa` FOREIGN KEY (`id_tarifa`) REFERENCES `tarifa` (`id_tarifa`);

--
-- Filtros para la tabla `prestamo`
--
ALTER TABLE `prestamo`
  ADD CONSTRAINT `fk_prestamo_equipo` FOREIGN KEY (`codigo`) REFERENCES `equipo_electronico` (`serial`),
  ADD CONSTRAINT `fk_prestamo_estado` FOREIGN KEY (`id_estado`) REFERENCES `estado` (`id_estado`),
  ADD CONSTRAINT `fk_prestamo_usuario` FOREIGN KEY (`id_usuario_aprendiz`) REFERENCES `usuario` (`documento`);

--
-- Filtros para la tabla `usuario`
--
ALTER TABLE `usuario`
  ADD CONSTRAINT `fk_usuario_estado` FOREIGN KEY (`id_estado`) REFERENCES `estado` (`id_estado`),
  ADD CONSTRAINT `fk_usuario_ficha` FOREIGN KEY (`id_ficha`) REFERENCES `ficha` (`id_ficha`),
  ADD CONSTRAINT `fk_usuario_rol` FOREIGN KEY (`id_rol`) REFERENCES `rol` (`id_rol`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
