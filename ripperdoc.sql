-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: db
-- Generation Time: Dec 03, 2026 at 07:06 PM
-- Server version: 8.1.0
-- PHP Version: 8.3.36

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ripperdoc`
--

-- --------------------------------------------------------

--
-- Table structure for table `carrito_compras`
--

CREATE TABLE `carrito_compras` (
  `id_carrito` int NOT NULL,
  `id_usuario` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `carrito_compras`
--

INSERT INTO `carrito_compras` (`id_carrito`, `id_usuario`, `id_producto`, `cantidad`) VALUES
(13, 3, 32, 1);

-- --------------------------------------------------------

--
-- Table structure for table `historial_compras`
--

CREATE TABLE `historial_compras` (
  `id_compra` int NOT NULL,
  `id_usuario` int NOT NULL,
  `id_producto` int NOT NULL,
  `cantidad` int NOT NULL DEFAULT '1',
  `fecha_compra` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `historial_compras`
--

INSERT INTO `historial_compras` (`id_compra`, `id_usuario`, `id_producto`, `cantidad`, `fecha_compra`) VALUES
(1, 4, 11, 1, '2026-12-03 17:10:21'),
(2, 4, 4, 2, '2026-12-03 17:10:21'),
(3, 4, 10, 1, '2026-12-03 17:14:57'),
(4, 4, 8, 3, '2026-12-03 17:16:06'),
(5, 3, 32, 1, '2026-12-03 18:50:41');

-- --------------------------------------------------------

--
-- Table structure for table `productos`
--

CREATE TABLE `productos` (
  `id_producto` int NOT NULL,
  `nombre` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `descripcion` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `fotos` varchar(255) NOT NULL,
  `precio` decimal(10,2) NOT NULL,
  `cantidad_almacen` int NOT NULL,
  `fabricante` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `origen` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `productos`
--

INSERT INTO `productos` (`id_producto`, `nombre`, `descripcion`, `fotos`, `precio`, `cantidad_almacen`, `fabricante`, `origen`) VALUES
(4, 'Cyberpunk TCG Welcome to Night City - Booster Pack', 'Welcome to Night City Booster Rarity breakdown:\r\n\r\n7 Commons\r\n3 Uncommons\r\n2 Rares, which could be Rare, Epic Rare, Secret Rare, and/or Iconic Rare', 'img/prod_1796316604_abbb4638.jpg', 140.00, 38, 'Cyberpunk TCG', 'Talsorian Games'),
(5, 'Cyberpunk TCG Welcome to Night City - Booster Box', 'Contiene 24 booster packs de la expansion Welcome to Night City', 'img/prod_1796316733_4b3b2a0f.png', 3023.00, 5, 'Cyberpunk TCG', 'Talsorian Games'),
(6, 'Cyberpunk TCG Burn Bright - Booster Box', 'Contiene 24 booster packs de la expansion Burn Bright', 'img/prod_1796316866_f0eecd18.png', 3600.00, 15, 'Cyberpunk TCG', 'Talsorian Games'),
(7, 'Cyberpunk TCG Burn Bright - Booster Pack', 'Rarities include:\r\nCommon\r\nUncommon\r\nRare\r\nEpic Rare\r\nSecret Rare\r\nIconic Rare (Alt-Art Treatments)\r\nand an all-new chase rarity (to be announced at a later date)\r\n\r\nContents:\r\n1 Sealed Booster Pack\r\n  ‣ 12 Randomized Cards', 'img/prod_1796316990_acad72dc.png', 150.00, 50, 'Cyberpunk TCG', 'Talsorian Games'),
(8, 'Palworld TCG Dawn of Palpalagos Booster Box', 'Contiene 12 booster packs de la expansión Dawn of Palpalagos', 'img/prod_1796317187_073ef559.png', 2723.00, 6, 'Palworld TCG', 'pocketpair'),
(9, 'Palworld TCG Dawn of Palpalagos Booster Pack', 'Contiene 7 cartas de rareza comun, rara o epica de la expansion Dawn of Palpalagos', 'img/prod_1796317265_3310d3f4.png', 100.00, 38, 'Palworld TCG', 'pocketpair'),
(10, 'Palworld TCG Red/Blue Trial Deck', 'Deck listo para jugar con cartas de la expansion Dawn of Palpalagos.', 'img/prod_1796317358_bd61fe82.png', 500.00, 7, 'Palworld TCG', 'Talsorian Games'),
(11, 'Palworld TCG Legends Awaken Booster Box', 'Contiene 12 booster packs de la expansion Legends Awaken', 'img/prod_1796317424_dd86b9ec.png', 2160.00, 10, 'Palworld TCG', 'Talsorian Games'),
(12, 'Palworld TCG Legends Awaken Booster Pack', 'Contiene 7 cartas de rareza comun, rara o epica de la expansion Legends Awaken', 'img/prod_1796318782_ca32fa06.png', 100.00, 13, 'Palworld TCG', 'Talsorian Games'),
(13, 'Magic The Gathering Reality Fracture Booster Box', 'Contiene 30 play boosters de la expansion de Reality Fracture', 'img/prod_1796318958_b3a81381.png', 3200.00, 16, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(14, 'MTG Multiverse Reforged Commander Deck', 'Deck Preconstruido de la expansion de Reality Fracture, reforga el multiverso con este deck lleno de planeswalker', 'img/prod_1796319028_94a6813e.png', 1200.00, 7, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(15, 'MTG Reality Fracture Play Booster', 'Play Booster que contiene 11 cartas de la expansion Reality Fracture.', 'img/prod_1796319129_6b945c8d.png', 120.00, 12, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(16, 'MTG Reality Fracture Collector Booster', 'Collector Booster que contiene 11 cartas foil de la expansion Reality Fracture.', 'img/prod_1796319238_91e0561e.png', 300.00, 9, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(17, 'MTG Counter Intelligence Commander Deck', 'Deck Preconstruido de la expansión Edge of Eternities, derrota a tus enemigos con criaturas y contadores que van creciendo', 'img/prod_1796319343_2f01e552.png', 1000.00, 5, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(18, 'MTG World Shaper Commander Deck', 'Deck Preconstruido de la expansion Edge of Eternities, derrota a tus enemigos sacrificando tierrras y regresandolas del cementerio', 'img/prod_1796319493_f1fdbc4b.png', 1000.00, 7, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(19, 'MTG Edge of Eternities Booster Box', 'Contiene 30 booster packs de la expansion Edge of Eternities', 'img/prod_1796319567_b31f5625.png', 3300.00, 10, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(20, 'MTG Edge of Eternities Play Booster', 'Contiene 11 cartas de la expansion Edge of eterniteis de rareza comun, rara y epica', 'img/prod_1796319652_3f1a7b72.png', 110.00, 11, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(21, 'MTG Edge of Eternities Bundle', 'Caja de la expansion de Edge of Eternities, contiene 25 tierras, 6 play boosters y un dado d20 especial.', 'img/prod_1796319762_cfddad72.png', 1300.00, 6, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(22, 'MTG Edge of Eternities Collector Booster', 'Contiene 11 cartas foil de la expansion edge of eternities', 'img/prod_1796319830_b0e03703.png', 320.00, 14, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(23, 'MTG Spider-Man Booster Box', 'Contiene 30 play boosters de la expansion Marvel Spider-man', 'img/prod_1796319938_c5c25828.png', 3200.00, 24, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(24, 'MTG Spider-Man Bundle', 'Caja de la expansion de Marvel Spider-Man, contiene 25 tierras, 6 sobres y un dado conmemorativo', 'img/prod_1796320013_e76f3c00.png', 1400.00, 21, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(25, 'MTG Spider-Man Spidey\'s Sensational Showdown', 'Caja conmemorativa del set de Marvel Spider-Man, contiene 6 cartas escenicas, 3 play boosters y 6 cartas de arte.', 'img/prod_1796320183_b413293d.png', 1100.00, 3, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(26, 'MTG Spider-Man Play Booster', 'Contiene 11 cartas de la expansion Marvel Spider-Man de rareza comun, rara y epica', 'img/prod_1796320245_a8ef6ea6.png', 130.00, 4, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(27, 'MTG Green Welcome Deck', 'Deck de bienvenida de la expansion de Marvel Spider-Man, contiene un deck de 40 cartas listo para jugar en el formato estandar.', 'img/prod_1796320382_ec505efc.png', 500.00, 15, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(28, 'MTG Avatar Bundle', 'Caja de la expansion de Avatar, contiene 25 tierras, 6 play boosters y un dado conmemorativo.', 'img/prod_1796320495_c253e0db.png', 1200.00, 28, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(29, 'MTG Avatar Booster Box', 'Contiene 30 play boosters de la expansion de Avatar', 'img/prod_1796320545_8e3029a3.png', 3400.00, 27, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(30, 'MTG Avatar Play Booster', 'Contiene 11 cartas de la expansion de Avatar, re rareza comun, rara y epica', 'img/prod_1796320617_6ad14bf2.png', 140.00, 67, 'Magic The Gathering', 'Wizard\'s of the Coast'),
(31, 'Gundam Dual Impact Booster Box', 'Contiene 20 booster packs de la expansion Dual Impact', 'img/prod_1796320736_a98d4bc4.png', 2400.00, 16, 'Gundam', 'Bandai Namco'),
(32, 'Gundam Phantom Aria Booster Pack', 'Contiene 13 cartas de la expansion Phantom aria de rarezas comun, raras y ultra raras', 'img/prod_1796320808_128ebb42.png', 283.00, 40, 'Gundam', 'Bandai Namco'),
(33, 'Gundam Dual Impact Booster Pack', 'Contiene 13 cartas de la expansion Dual Impact de rarezas comun, rara y ultra rara', 'img/prod_1796320869_26681c84.png', 360.00, 20, 'Gundam', 'Bandai Namco');

-- --------------------------------------------------------

--
-- Table structure for table `usuarios`
--

CREATE TABLE `usuarios` (
  `id_usuario` int NOT NULL,
  `nombre` varchar(150) NOT NULL,
  `correo` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `fecha_nacimiento` date NOT NULL,
  `numero_tarjeta` varchar(20) NOT NULL,
  `direccion_postal` int NOT NULL,
  `rol` enum('cliente','admin') NOT NULL DEFAULT 'cliente'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `usuarios`
--

INSERT INTO `usuarios` (`id_usuario`, `nombre`, `correo`, `password`, `fecha_nacimiento`, `numero_tarjeta`, `direccion_postal`, `rol`) VALUES
(1, 'Emilio Cruz Matienzo', 'emiliocm.1812@gmail.com', '$2y$10$iLZEvIFnOw65Bupjjof8n.LM9l/O0/EQTUwfxP7EhbE5Y6g04f6ka', '2003-12-18', '1234567890123456', 12345, 'cliente'),
(3, 'admin', 'admin@admin.com', '$2y$10$.d.pf0GvAlFuRXeeJVQ3necr491LzQBYb/1RLsx6QADRjLYqXxAQ6', '2026-12-03', '10293847561029', 6293, 'admin'),
(4, 'Diego Isaac Rojas Lara', 'diego.rojas05@anahuac.mx', '$2y$10$6m8DldUG3WBs8JV/VJHuyusrj.C4re15BbonAqKEEynFU.Dajj6L.', '2005-06-07', '10293847561029', 0, 'cliente');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `carrito_compras`
--
ALTER TABLE `carrito_compras`
  ADD PRIMARY KEY (`id_carrito`),
  ADD KEY `fk_carrito_usuario` (`id_usuario`),
  ADD KEY `fk_carrito_producto` (`id_producto`);

--
-- Indexes for table `historial_compras`
--
ALTER TABLE `historial_compras`
  ADD PRIMARY KEY (`id_compra`),
  ADD KEY `fk_historial_usuario` (`id_usuario`),
  ADD KEY `fk_historial_producto` (`id_producto`);

--
-- Indexes for table `productos`
--
ALTER TABLE `productos`
  ADD PRIMARY KEY (`id_producto`);

--
-- Indexes for table `usuarios`
--
ALTER TABLE `usuarios`
  ADD PRIMARY KEY (`id_usuario`),
  ADD KEY `correo` (`correo`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `carrito_compras`
--
ALTER TABLE `carrito_compras`
  MODIFY `id_carrito` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `historial_compras`
--
ALTER TABLE `historial_compras`
  MODIFY `id_compra` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `productos`
--
ALTER TABLE `productos`
  MODIFY `id_producto` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `usuarios`
--
ALTER TABLE `usuarios`
  MODIFY `id_usuario` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `carrito_compras`
--
ALTER TABLE `carrito_compras`
  ADD CONSTRAINT `fk_carrito_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_carrito_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `historial_compras`
--
ALTER TABLE `historial_compras`
  ADD CONSTRAINT `fk_historial_producto` FOREIGN KEY (`id_producto`) REFERENCES `productos` (`id_producto`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_historial_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
