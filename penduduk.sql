SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------
-- Table structure for penduduk
-- ----------------------------
DROP TABLE IF EXISTS `penduduk`;
CREATE TABLE `penduduk`  (
  `id` int NOT NULL AUTO_INCREMENT,
  `kecamatan` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NULL DEFAULT NULL,
  `luas` float NULL DEFAULT NULL,
  `jumlah_penduduk` int NULL DEFAULT NULL,
  `longitude` float NULL DEFAULT NULL,
  `latitude` float NULL DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE = InnoDB AUTO_INCREMENT = 7 CHARACTER SET = utf8mb4 COLLATE = utf8mb4_unicode_ci ROW_FORMAT = Dynamic;

-- ----------------------------
-- Records of penduduk
-- ----------------------------
INSERT INTO `penduduk` VALUES (1, 'Moyudan', 27.62, 31497, 110.248, -7.7774);
INSERT INTO `penduduk` VALUES (2, 'Minggir', 27.27, 29886, 110.248, -7.7318);
INSERT INTO `penduduk` VALUES (3, 'Seyegan', 26.63, 47129, 110.3, -7.7265);
INSERT INTO `penduduk` VALUES (4, 'Godean', 26.84, 72028, 110.296, -7.7681);
INSERT INTO `penduduk` VALUES (5, 'Gamping', 29.25, 108675, 110.32, -7.7903);

SET FOREIGN_KEY_CHECKS = 1;
