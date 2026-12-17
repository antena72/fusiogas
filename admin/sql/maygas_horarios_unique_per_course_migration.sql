-- Run once on existing databases created with the original banda_horaria.sql.
ALTER TABLE maygas_horarios
  ADD INDEX idx_horario_espacio_id (horario_espacio_id),
  DROP INDEX uq_banda,
  ADD UNIQUE KEY uq_banda_curso_espacio_inicio
    (horario_curso_id, horario_espacio_id, horario_inicio);
