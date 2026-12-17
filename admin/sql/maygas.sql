CREATE TABLE `maygas_descarga_certificados` (
  `maygas_descarga_id` int(11) NOT NULL AUTO_INCREMENT,
  `maygas_descarga_fecha` datetime NOT NULL,
  `maygas_descarga_tipo` varchar(200) NOT NULL,
  `maygas_descarga_instalador_id` int(20) NOT NULL,
  `maygas_descarga_instalador_dni` int(20) NOT NULL,
  PRIMARY KEY (`maygas_descarga_id`),
  KEY `maygas_descarga_instalador_dni` (`maygas_descarga_instalador_dni`)
) ENGINE=InnoDB AUTO_INCREMENT=1291 DEFAULT CHARSET=latin1;

CREATE TABLE `maygas_espacios` (
  `maygas_espacio_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `maygas_espacio_nombre` varchar(100) NOT NULL,
  `maygas_espacio_direccion` varchar(255) DEFAULT NULL,
  `maygas_espacio_maps_url` varchar(500) DEFAULT NULL,
  `maygas_espacio_activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`maygas_espacio_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

CREATE TABLE `maygas_examen_curso` (
  `curso_id` int(11) NOT NULL,
  `examen_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`curso_id`),
  KEY `idx_maygas_examen_curso_examen` (`examen_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `maygas_aviso_examen_asistencia` (
  `curso_id` int(11) NOT NULL,
  `instalador_id` int(11) NOT NULL,
  `estado` enum('pendiente','enviando','enviado','fallido') NOT NULL DEFAULT 'pendiente',
  `actualizado` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`curso_id`,`instalador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `maygas_examenes` (
  `examen_id` int(11) NOT NULL AUTO_INCREMENT,
  `examen_nombre` varchar(200) DEFAULT NULL,
  `examen_aprobacion` int(20) DEFAULT NULL,
  `examen_usuario` varchar(200) DEFAULT NULL,
  `examen_fecha` date DEFAULT NULL,
  `examen_marca` varchar(200) DEFAULT 'maygas',
  `examen_activo` varchar(20) NOT NULL DEFAULT 'no',
  PRIMARY KEY (`examen_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

CREATE TABLE `maygas_examenes_modelo` (
  `modelo_id` int(11) NOT NULL AUTO_INCREMENT,
  `modelo_examen_id` int(20) DEFAULT NULL,
  `modelo_pregunta_id` int(20) DEFAULT NULL,
  `modelo_pregunta_orden` int(20) DEFAULT NULL,
  PRIMARY KEY (`modelo_id`)
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=latin1;

CREATE TABLE `maygas_examen_preguntas` (
  `pregunta_id` int(200) NOT NULL AUTO_INCREMENT,
  `pregunta_texto` text,
  `pregunta_alta` date DEFAULT NULL,
  `pregunta_usuario` varchar(20) NOT NULL,
  `pregunta_activo` varchar(10) DEFAULT NULL,
  PRIMARY KEY (`pregunta_id`)
) ENGINE=InnoDB AUTO_INCREMENT=55 DEFAULT CHARSET=latin1;

CREATE TABLE `maygas_examen_respuestas` (
  `respuesta_id` int(11) NOT NULL AUTO_INCREMENT,
  `respuesta_pregunta_id` int(20) DEFAULT NULL,
  `respuesta_texto` text,
  `respuesta_correcta` varchar(10) DEFAULT NULL,
  `respuesta_orden` int(10) DEFAULT '0',
  PRIMARY KEY (`respuesta_id`)
) ENGINE=InnoDB AUTO_INCREMENT=164 DEFAULT CHARSET=latin1;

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
  KEY `idx_horario_curso` (`horario_curso_id`),
  KEY `idx_horario_espacio_id` (`horario_espacio_id`),
  CONSTRAINT `maygas_horarios_ibfk_1` FOREIGN KEY (`horario_espacio_id`) REFERENCES `maygas_espacios` (`maygas_espacio_id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=latin1;

CREATE TABLE `maygas_lista_espera_general` (
  `lista_espera_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lista_espera_instalador_id` int(11) NOT NULL,
  `lista_espera_instalador_dni` int(11) NOT NULL,
  `lista_espera_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`lista_espera_id`),
  UNIQUE KEY `uq_maygas_espera_general_dni` (`lista_espera_instalador_dni`),
  KEY `idx_maygas_espera_general_instalador` (`lista_espera_instalador_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `maygas_lista_espera_practico` (
  `lista_espera_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lista_espera_curso_id` int(11) NOT NULL,
  `lista_espera_instalador_id` int(11) NOT NULL,
  `lista_espera_instalador_dni` int(11) NOT NULL,
  `lista_espera_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `lista_espera_aviso_enviado` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`lista_espera_id`),
  UNIQUE KEY `uq_maygas_lista_espera_curso_dni` (`lista_espera_curso_id`,`lista_espera_instalador_dni`),
  KEY `idx_maygas_lista_espera_instalador` (`lista_espera_instalador_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8;

CREATE TABLE `maygas_reservas_practico` (
  `reserva_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reserva_horario_id` int(10) unsigned NOT NULL,
  `reserva_instalador_dni` int(11) NOT NULL,
  `reserva_alta` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `resrva_estado` enum('confirmada','cancelada') NOT NULL DEFAULT 'confirmada',
  PRIMARY KEY (`reserva_id`),
  KEY `idx_reserva_horario_id` (`reserva_horario_id`),
  CONSTRAINT `fk_maygas_reserva_horario` FOREIGN KEY (`reserva_horario_id`) REFERENCES `maygas_horarios` (`horario_id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;
