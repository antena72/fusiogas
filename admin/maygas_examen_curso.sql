-- Apply once to the target database before using course/exam associations.
-- Existing course/exam column definitions are not provided in this project,
-- so references are validated by the application rather than foreign keys.
-- Removing a course or exam outside this workflow can leave an orphaned link.
CREATE TABLE IF NOT EXISTS maygas_examen_curso (
    curso_id INT NOT NULL,
    examen_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (curso_id),
    KEY idx_maygas_examen_curso_examen (examen_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;
