
CREATE TABLE `maygas_espacios` (
  `maygas_espacio_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `maygas_espacio_nombre` varchar(100) NOT NULL,
  `maygas_espacio_direccion` varchar(255) DEFAULT NULL,
  `maygas_espacio_activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`maygas_espacio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1	1	

ALTER TABLE `maygas_espacios` ADD COLUMN `maygas_espacio_maps_url` VARCHAR(500) DEFAULT NULL AFTER `maygas_espacio_direccion`;

CREATE TABLE `maygas_horarios` (
  `horario_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `horario_curso_id` int(11) NOT NULL,
  `horario_espacio_id` int(10) unsigned NOT NULL,
  `horario_inicio` time NOT NULL,
  `horario_fin` time NOT NULL,
  `horario_cupo` int(10) unsigned NOT NULL,
  `activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`horario_id`),
  UNIQUE KEY `uq_banda_curso_espacio_inicio` (`horario_curso_id`,`horario_espacio_id`,`horario_inicio`),
  KEY `idx_horario_espacio_id` (`horario_espacio_id`),
  KEY `idx_horario_curso` (`horario_curso_id`),
  CONSTRAINT `maygas_horarios_ibfk_1` FOREIGN KEY (`horario_espacio_id`) REFERENCES `maygas_espacios` (`maygas_espacio_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1

CREATE TABLE maygas_reservas_practico (
  reserva_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  reserva_horario_id INT UNSIGNED NOT NULL,
  reserva_instalador_dni INT NOT NULL,
  reserva_alta DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  resrva_estado ENUM('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
  KEY idx_reserva_horario_id (reserva_horario_id),
  CONSTRAINT fk_maygas_reserva_horario
    FOREIGN KEY (reserva_horario_id) REFERENCES maygas_horarios(horario_id)
);




	
