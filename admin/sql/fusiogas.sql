CREATE TABLE `fusiogas_usuarios` (
  `id` int(200) NOT NULL,
  `usuario_admin` varchar(200) DEFAULT NULL,
  `clave_admin` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

CREATE TABLE `fusiogas_promotores` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) DEFAULT NULL,
  `usuario` varchar(200) DEFAULT NULL,
  `funcion` varchar(200) DEFAULT NULL,
  `zona` varchar(200) CHARACTER SET latin1 COLLATE latin1_spanish_ci DEFAULT NULL,
  `clave` int(200) NOT NULL DEFAULT '0',
  `mail` varchar(250) DEFAULT NULL,
  `proceso_nro` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=118 DEFAULT CHARSET=latin1;

CREATE TABLE `fusiogas_matriculas_revisar` (
  `id_matricula` int(11) NOT NULL AUTO_INCREMENT,
  `id_inscripto` int(5) DEFAULT NULL,
  `documento` int(11) DEFAULT NULL,
  `matricula_nro` int(5) DEFAULT NULL,
  `matricula_cat` int(2) DEFAULT NULL,
  `matricula_cat_otorgada` varchar(200) DEFAULT NULL,
  `matricula_usuario` varchar(11) DEFAULT NULL,
  `matricula_aprobada` tinyint(1) DEFAULT '0',
  PRIMARY KEY (`id_matricula`),
  KEY `id_inscripto` (`id_inscripto`)
) ENGINE=InnoDB AUTO_INCREMENT=2559 DEFAULT CHARSET=utf8;

CREATE TABLE `fusiogas_descarga_certificados` (
  `descarga_id` int(11) NOT NULL AUTO_INCREMENT,
  `descarga_fecha` datetime NOT NULL,
  `descarga_tipo` varchar(200) NOT NULL,
  `descarga_instalador_id` int(20) NOT NULL,
  `descarga_instalador_dni` int(20) NOT NULL,
  `descarga_marca` varchar(200) DEFAULT 'fusiogas',
  PRIMARY KEY (`descarga_id`),
  KEY `descarga_instalador_dni` (`descarga_instalador_dni`)
) ENGINE=InnoDB AUTO_INCREMENT=6795 DEFAULT CHARSET=latin1;

CREATE TABLE `fusiogas_cursos` (
  `id_curso` int(11) NOT NULL AUTO_INCREMENT,
  `nombre_curso` int(200) DEFAULT '0',
  `nombre_curso_maygas` int(200) DEFAULT '0',
  `promotor_curso` varchar(200) DEFAULT NULL,
  `provincia_curso` varchar(200) DEFAULT NULL,
  `fecha_curso` date NOT NULL,
  `auditorio_curso` varchar(200) DEFAULT NULL,
  `nombre_curso_interno` varchar(200) DEFAULT NULL,
  `curso_comercio` int(200) DEFAULT NULL,
  `curso_vendedor` int(200) DEFAULT NULL,
  `curso_tipo` varchar(100) DEFAULT NULL,
  `curso_marca` varchar(20) DEFAULT 'fusiogas',
  `curso_formato` varchar(20) DEFAULT 'practico',
  `curso_activo` tinyint(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_curso`)
) ENGINE=MyISAM AUTO_INCREMENT=2847 DEFAULT CHARSET=latin1;

CREATE TABLE `fusiogas_comercios` (
  `comercio_id` int(20) NOT NULL AUTO_INCREMENT,
  `comercio_nombre` varchar(200) DEFAULT NULL,
  `comercio_direccion` varchar(200) DEFAULT NULL,
  `comercio_localidad` varchar(200) DEFAULT NULL,
  `comercio_provincia` varchar(200) DEFAULT NULL,
  `comercio_fecha_alta` date DEFAULT NULL,
  `comercio_mail` varchar(200) DEFAULT NULL,
  `comercio_telefono` varchar(200) DEFAULT NULL,
  `comercio_codigo` varchar(200) DEFAULT NULL,
  `comercio_vendedor` varchar(200) DEFAULT NULL,
  `comercio_cuit` varchar(200) DEFAULT NULL,
  `comercio_iva` varchar(200) DEFAULT NULL,
  `comercio_postal` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`comercio_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1643 DEFAULT CHARSET=latin1;

CREATE TABLE `fusiogas_capacitacion` (
  `id` int(200) NOT NULL AUTO_INCREMENT,
  `nombre` varchar(200) CHARACTER SET utf8 COLLATE utf8_spanish2_ci DEFAULT NULL,
  `apellido` varchar(200) CHARACTER SET utf8 COLLATE utf8_spanish2_ci DEFAULT NULL,
  `nacimiento` date DEFAULT NULL,
  `dni` varchar(11) DEFAULT NULL,
  `foto` varchar(100) DEFAULT 'no',
  `prefijo_telefono` varchar(200) DEFAULT NULL,
  `telefono` varchar(200) DEFAULT NULL,
  `prefijo_celular` varchar(200) DEFAULT NULL,
  `celular` varchar(200) DEFAULT NULL,
  `mail` varchar(200) DEFAULT NULL,
  `calle` varchar(200) CHARACTER SET utf8 COLLATE utf8_spanish2_ci DEFAULT NULL,
  `nro` varchar(200) DEFAULT NULL,
  `piso` varchar(200) DEFAULT NULL,
  `lote` varchar(200) DEFAULT NULL,
  `departamento` varchar(200) DEFAULT NULL,
  `cp` varchar(200) DEFAULT NULL,
  `localidad` varchar(200) DEFAULT NULL,
  `provincia` varchar(200) DEFAULT NULL,
  `matriculado` varchar(200) DEFAULT NULL,
  `matricula` varchar(200) DEFAULT NULL,
  `categoria` varchar(200) DEFAULT NULL,
  `cat_otorgada` varchar(200) DEFAULT NULL,
  `observaciones` text,
  `fecha_inscripcion` date DEFAULT NULL,
  `capacitacion` varchar(200) DEFAULT NULL,
  `termofusiona` varchar(200) DEFAULT NULL,
  `asistio` varchar(200) DEFAULT NULL,
  `fecha_curso` varchar(200) DEFAULT NULL,
  `curso` varchar(200) DEFAULT NULL,
  `curso_calificacion` varchar(200) DEFAULT NULL,
  `orden` int(200) NOT NULL DEFAULT '0',
  `contacto_forma` varchar(200) DEFAULT NULL,
  `contacto_fecha` date DEFAULT NULL,
  `contacto_estado` varchar(200) DEFAULT NULL,
  `contacto_credencial` varchar(200) DEFAULT NULL,
  `contacto_credencial_imp` varchar(200) DEFAULT NULL,
  `contacto_alta` varchar(200) DEFAULT NULL,
  `contacto_modificado` varchar(200) DEFAULT NULL,
  `cupon` varchar(200) DEFAULT NULL,
  `cupon_comercio` varchar(200) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=57918 DEFAULT CHARSET=latin1;
