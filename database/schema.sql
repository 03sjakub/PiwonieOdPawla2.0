SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;



CREATE TABLE `clients` (
                           `id` int(11) NOT NULL,
                           `googleId` varchar(100) DEFAULT NULL,
                           `name` varchar(50) DEFAULT NULL,
                           `surname` varchar(50) DEFAULT NULL,
                           `login` varchar(25) DEFAULT NULL,
                           `password` varchar(100) DEFAULT NULL,
                           `email` varchar(100) NOT NULL,
                           `country` char(3) DEFAULT NULL,
                           `city` varchar(100) DEFAULT NULL,
                           `street` varchar(100) DEFAULT NULL,
                           `houseNumber` varchar(8) DEFAULT NULL,
                           `apartmentNumber` varchar(8) DEFAULT NULL,
                           `zipCode` varchar(9) DEFAULT NULL,
                           `countryCode` varchar(4) DEFAULT NULL,
                           `phoneNumber` varchar(15) DEFAULT NULL,
                           `status` int(2) NOT NULL DEFAULT 1,
                           `date` datetime NOT NULL,
                           `resetToken` varchar(64) DEFAULT NULL,
                           `tokenExpires` datetime DEFAULT NULL,
                           `pendingEmail` varchar(100) DEFAULT NULL,
                           `emailToken` varchar(64) DEFAULT NULL,
                           `emailTokenExpires` datetime DEFAULT NULL,
                           `emailCancelToken` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `diggingentries` (
                                  `id` int(11) NOT NULL,
                                  `peonyId` int(11) NOT NULL,
                                  `diggingYear` int(11) NOT NULL,
                                  `size` enum('1_2','2_3','3_5') NOT NULL,
                                  `quantity` int(11) NOT NULL,
                                  `purpose` enum('sale','planting') NOT NULL,
                                  `createdAt` datetime NOT NULL DEFAULT current_timestamp(),
                                  `updatedAt` datetime DEFAULT NULL ON UPDATE current_timestamp(),
                                  CONSTRAINT `chk_diggingentries_quantity` CHECK (`quantity` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `loggedclients` (
                                 `sessionId` varchar(100) NOT NULL,
                                 `userId` int(11) NOT NULL,
                                 `lastUpdate` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `orderingcustomers` (
                                     `id` int(11) NOT NULL,
                                     `clientId` int(11) DEFAULT NULL,
                                     `orderId` int(11) NOT NULL,
                                     `name` varchar(50) NOT NULL,
                                     `surname` varchar(50) NOT NULL,
                                     `email` varchar(100) NOT NULL,
                                     `country` char(3) NOT NULL,
                                     `city` varchar(100) NOT NULL,
                                     `street` varchar(100) DEFAULT NULL,
                                     `houseNumber` varchar(8) NOT NULL,
                                     `apartmentNumber` varchar(8) DEFAULT NULL,
                                     `zipCode` varchar(9) NOT NULL,
                                     `countryCode` varchar(4) NOT NULL,
                                     `phoneNumber` varchar(15) NOT NULL,
                                     `date` datetime DEFAULT current_timestamp(),
                                     `guestId` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `orderitems` (
                              `id` int(11) NOT NULL,
                              `orderId` int(11) NOT NULL,
                              `peonyId` int(11) NOT NULL,
                              `quantity` int(11) NOT NULL,
                              `unitPrice` decimal(10,2) NOT NULL,
                              `totalPrice` decimal(10,2) NOT NULL,
                              `currency` varchar(3) NOT NULL DEFAULT 'PLN',
                              `peonyName` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `orders` (
                          `id` int(11) NOT NULL,
                          `orderId` int(255) NOT NULL,
                          `clientId` int(11) DEFAULT NULL,
                          `guestId` varchar(255) DEFAULT NULL,
                          `orderYear` int(11) NOT NULL,
                          `deliveryCost` decimal(10,2) NOT NULL,
                          `fullPrice` decimal(10,2) NOT NULL,
                          `totalPrice` decimal(10,2) NOT NULL,
                          `currency` varchar(3) NOT NULL DEFAULT 'PLN',
                          `orderStatus` varchar(255) NOT NULL,
                          `paymentStatus` enum('paid','unpaid') NOT NULL,
                          `paymentMethod` varchar(255) NOT NULL,
                          `deliveryMethod` varchar(255) NOT NULL,
                          `parcelPointCode` varchar(20) DEFAULT NULL,
                          `parcelPointName` varchar(150) DEFAULT NULL,
                          `orderDate` datetime DEFAULT current_timestamp(),
                          `deposit` decimal(10,2) NOT NULL,
                          `discount` decimal(10,2) NOT NULL,
                          `endPrice` decimal(10,2) NOT NULL,
                          `printed` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `shipments` (
                             `id` int(11) NOT NULL,
                             `orderId` int(11) NOT NULL,
                             `carrier` varchar(20) NOT NULL,
                             `size` enum('A','B','C') DEFAULT NULL,
                             `status` enum('pending','sending','sent','error') NOT NULL DEFAULT 'pending',
                             `furgonetkaPackageId` varchar(64) DEFAULT NULL,
                             `orderCommandUuid` varchar(36) DEFAULT NULL,
                             `trackingNumber` varchar(64) DEFAULT NULL,
                             `error` varchar(255) DEFAULT NULL,
                             `createdAt` datetime NOT NULL DEFAULT current_timestamp(),
                             `updatedAt` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `homecontent` (
                               `name` varchar(30) NOT NULL,
                               `content` text NOT NULL,
                               `updatedAt` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
                               PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `visits` (
                          `id` bigint(20) NOT NULL AUTO_INCREMENT,
                          `visitor` char(16) NOT NULL,
                          `page` varchar(40) NOT NULL,
                          `slug` varchar(255) DEFAULT NULL,
                          `referrer` varchar(100) DEFAULT NULL,
                          `visitedAt` datetime NOT NULL,
                          PRIMARY KEY (`id`),
                          KEY `idx_visits_visitedAt` (`visitedAt`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `storage` (
                           `peonyId` int(11) NOT NULL,
                           `peonyName` varchar(40) NOT NULL,
                           `peonyPricePLN` decimal(10,2) NOT NULL,
                           `peonyPriceEUR` decimal(10,2) NOT NULL,
                           `peonyHeight` varchar(10) NOT NULL,
                           `peonyVariant` varchar(20) NOT NULL,
                           `quantity` int(10) NOT NULL,
                           `slug` varchar(255) NOT NULL,
                           `descriptionPL` text NOT NULL,
                           `descriptionEN` text NOT NULL,
                           `color` text NOT NULL,
                           `visibility` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `storageimages` (
                                 `id` int(11) NOT NULL,
                                 `peonyId` int(11) NOT NULL,
                                 `filename` varchar(255) NOT NULL,
                                 `position` int(11) NOT NULL DEFAULT 0,
                                 `isMain` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


ALTER TABLE `clients`
    ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_email` (`email`),
  ADD UNIQUE KEY `unique_login` (`login`),
  ADD UNIQUE KEY `unique_googleId` (`googleId`);

ALTER TABLE `shipments`
    ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_shipments_order` (`orderId`);

ALTER TABLE `diggingentries`
    ADD PRIMARY KEY (`id`),
  ADD KEY `idx_digging_year_peony` (`diggingYear`,`peonyId`),
  ADD KEY `idx_digging_peony` (`peonyId`);

ALTER TABLE `loggedclients`
    ADD PRIMARY KEY (`sessionId`);

ALTER TABLE `orderingcustomers`
    ADD PRIMARY KEY (`id`),
  ADD KEY `idx_clientId` (`clientId`),
  ADD KEY `fk_orderingcustomers_order` (`orderId`),
  ADD KEY `idx_guestId` (`guestId`);

ALTER TABLE `orderitems`
    ADD PRIMARY KEY (`id`),
  ADD KEY `fk_order` (`orderId`);

ALTER TABLE `orders`
    ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_order` (`orderYear`,`orderId`);

ALTER TABLE `storage`
    ADD PRIMARY KEY (`peonyId`),
    ADD UNIQUE KEY `unique_slug` (`slug`);

ALTER TABLE `storageimages`
    ADD PRIMARY KEY (`id`),
  ADD KEY `idx_peony` (`peonyId`);


ALTER TABLE `clients`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `diggingentries`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `shipments`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `orderingcustomers`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `orderitems`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `orders`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `storage`
    MODIFY `peonyId` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `storageimages`
    MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `orderingcustomers`
    ADD CONSTRAINT `fk_orderingCustomers_client` FOREIGN KEY (`clientId`) REFERENCES `clients` (`id`),
  ADD CONSTRAINT `fk_orderingcustomers_clientId_clients` FOREIGN KEY (`clientId`) REFERENCES `clients` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orderingcustomers_order` FOREIGN KEY (`orderId`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `orderitems`
    ADD CONSTRAINT `fk_order` FOREIGN KEY (`orderId`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

ALTER TABLE `shipments`
    ADD CONSTRAINT `fk_shipments_order` FOREIGN KEY (`orderId`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

ALTER TABLE `diggingentries`
    ADD CONSTRAINT `fk_diggingentries_peony` FOREIGN KEY (`peonyId`) REFERENCES `storage` (`peonyId`) ON DELETE CASCADE;

ALTER TABLE `storageimages`
    ADD CONSTRAINT `storageimages_ibfk_1` FOREIGN KEY (`peonyId`) REFERENCES `storage` (`peonyId`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;