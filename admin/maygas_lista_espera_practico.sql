CREATE TABLE IF NOT EXISTS `maygas_lista_espera_practico` (
  `lista_espera_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lista_espera_curso_id` int(11) NOT NULL,
  `lista_espera_instalador_id` int(11) NOT NULL,
  `lista_espera_instalador_dni` int(11) NOT NULL,
  `lista_espera_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lista_espera_aviso_enviado` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`lista_espera_id`),
  UNIQUE KEY `uq_maygas_lista_espera_curso_dni` (`lista_espera_curso_id`,`lista_espera_instalador_dni`),
  KEY `idx_maygas_lista_espera_instalador` (`lista_espera_instalador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
