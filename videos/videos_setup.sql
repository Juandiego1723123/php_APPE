-- =============================================
-- APPE — Videos Table + Seed
-- Ejecuta esto en phpMyAdmin → base de datos: appe
-- =============================================

USE appe;

CREATE TABLE IF NOT EXISTS videos (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    tema_id     INT NOT NULL,
    titulo      VARCHAR(200) NOT NULL,
    descripcion TEXT,
    youtube_id  VARCHAR(30)  NOT NULL,
    duracion    VARCHAR(10)  DEFAULT '0:00',
    orden       INT          DEFAULT 0,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tema_id) REFERENCES temas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Limpiar videos anteriores
TRUNCATE TABLE videos;

-- =============================================
-- VIDEO 1: Direct Speech + Indirect Speech
-- https://www.youtube.com/watch?v=cW3pdeTYFZc
-- =============================================

-- Aparece en Direct Speech
INSERT INTO videos (tema_id, titulo, descripcion, youtube_id, duracion, orden) VALUES
(1,
 'Direct and Indirect Speech — Complete Lesson',
 'A complete lesson covering both Direct Speech and Indirect Speech. Learn how to quote someone exactly and how to report what was said using reported speech, with clear examples and rules.',
 'cW3pdeTYFZc', '0:00', 1);

-- También aparece en Indirect Speech
INSERT INTO videos (tema_id, titulo, descripcion, youtube_id, duracion, orden) VALUES
(2,
 'Direct and Indirect Speech — Complete Lesson',
 'A complete lesson covering both Direct Speech and Indirect Speech. Learn the rules for converting direct quotes into reported speech including tense backshift and pronoun changes.',
 'cW3pdeTYFZc', '0:00', 1);

-- =============================================
-- VIDEO 2: Past Perfect
-- https://www.youtube.com/watch?v=juyIvRaN1kI
-- =============================================

INSERT INTO videos (tema_id, titulo, descripcion, youtube_id, duracion, orden) VALUES
(4,
 'Past Perfect Tense — Full Explanation',
 'Master the Past Perfect tense with this complete lesson. Understand when and how to use "had + past participle" to describe actions completed before another point in the past.',
 'juyIvRaN1kI', '0:00', 1);
