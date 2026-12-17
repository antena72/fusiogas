CREATE TABLE IF NOT EXISTS `maygas_lista_espera_general` (
  `lista_espera_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lista_espera_instalador_id` int(11) NOT NULL,
  `lista_espera_instalador_dni` int(11) NOT NULL,
  `lista_espera_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lista_espera_id`),
  UNIQUE KEY `uq_maygas_espera_general_dni` (`lista_espera_instalador_dni`),
  KEY `idx_maygas_espera_general_instalador` (`lista_espera_instalador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
