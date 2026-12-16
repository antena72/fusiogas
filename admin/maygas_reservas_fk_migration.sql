-- Run once on existing databases created with the original banda_horaria.sql.
-- Confirm the generated foreign-key name with SHOW CREATE TABLE if this table
-- was created with a manually assigned constraint name.
ALTER TABLE maygas_reservas_practico
  DROP FOREIGN KEY maygas_reservas_practico_ibfk_1,
  DROP INDEX uq_reserva,
  ADD INDEX idx_reserva_horario_id (reserva_horario_id),
  ADD CONSTRAINT fk_maygas_reserva_horario
    FOREIGN KEY (reserva_horario_id) REFERENCES maygas_horarios(horario_id);
