-- Ejecutar una sola vez en la base de datos de destino.
ALTER TABLE fusiogas_cursos
  ADD COLUMN curso_activo TINYINT(1) NOT NULL DEFAULT 1;
