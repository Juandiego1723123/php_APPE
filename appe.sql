-- =============================================
-- APPE - AI-Powered English Platform
-- Database Schema
-- =============================================

CREATE DATABASE IF NOT EXISTS appe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE appe;

-- =============================================
-- USUARIOS
-- =============================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellido VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    streak INT DEFAULT 0,
    last_login DATE DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- =============================================
-- TEMAS
-- =============================================
CREATE TABLE IF NOT EXISTS temas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE,
    descripcion TEXT,
    icono VARCHAR(10) DEFAULT '📖',
    color VARCHAR(7) DEFAULT '#FF6B3D',
    orden INT DEFAULT 0
) ENGINE=InnoDB;

-- =============================================
-- CONTENIDOS (content per topic)
-- =============================================
CREATE TABLE IF NOT EXISTS contenidos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tema_id INT NOT NULL,
    definicion TEXT,
    estructura TEXT,
    ejemplos TEXT,
    cambios_comunes TEXT,
    errores_comunes TEXT,
    FOREIGN KEY (tema_id) REFERENCES temas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- QUIZZES
-- =============================================
CREATE TABLE IF NOT EXISTS quizzes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tema_id INT NOT NULL,
    titulo VARCHAR(150) NOT NULL,
    descripcion TEXT,
    FOREIGN KEY (tema_id) REFERENCES temas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- PREGUNTAS
-- =============================================
CREATE TABLE IF NOT EXISTS preguntas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    quiz_id INT NOT NULL,
    pregunta TEXT NOT NULL,
    opcion_a VARCHAR(255) NOT NULL,
    opcion_b VARCHAR(255) NOT NULL,
    opcion_c VARCHAR(255) NOT NULL,
    opcion_d VARCHAR(255) NOT NULL,
    respuesta_correcta ENUM('a','b','c','d') NOT NULL,
    orden INT DEFAULT 0,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- RESULTADOS
-- =============================================
CREATE TABLE IF NOT EXISTS resultados (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    quiz_id INT NOT NULL,
    puntaje INT NOT NULL DEFAULT 0,
    total_preguntas INT NOT NULL DEFAULT 0,
    porcentaje DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (quiz_id) REFERENCES quizzes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- PROGRESO
-- =============================================
CREATE TABLE IF NOT EXISTS progreso (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    tema_id INT NOT NULL,
    porcentaje DECIMAL(5,2) DEFAULT 0.00,
    completado TINYINT(1) DEFAULT 0,
    ultima_vez TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuario_tema (usuario_id, tema_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (tema_id) REFERENCES temas(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================
-- SEED: TEMAS
-- =============================================
INSERT INTO temas (nombre, slug, descripcion, icono, color, orden) VALUES
('Direct Speech', 'direct-speech', 'Learn how to report exactly what someone said using their original words.', '💬', '#FF6B3D', 1),
('Indirect Speech', 'indirect-speech', 'Learn how to report what someone said without using their exact words.', '🗣️', '#FF3D2E', 2),
('Indirect Speech Questions', 'indirect-questions', 'Learn how to transform direct questions into reported questions.', '❓', '#9B59B6', 3),
('Past Perfect', 'past-perfect', 'Learn how to express an action completed before another past action.', '✅', '#27AE60', 4);

-- =============================================
-- SEED: CONTENIDOS
-- =============================================
INSERT INTO contenidos (tema_id, definicion, estructura, ejemplos, cambios_comunes, errores_comunes) VALUES
(1,
'Direct Speech is the exact words spoken by someone, placed inside quotation marks. It reproduces the speaker\'s words faithfully, preserving tense, pronouns, and punctuation.',
'[Speaker] + said/asked: + "Exact words"',
'• She said: "I am happy."\n• He asked: "Are you coming?"\n• They shouted: "We won the game!"\n• Maria said: "I will call you tomorrow."',
'• Use quotation marks around the spoken words\n• Comma before the opening quote\n• Capital letter inside the quote\n• Period/question mark inside the closing quote',
'• Forgetting quotation marks\n• Using lowercase after the opening quote\n• Placing punctuation outside quotation marks\n• Not using a comma before the quote'
),
(2,
'Indirect Speech (Reported Speech) conveys what someone said without using their exact words. The tense usually shifts back one step, and pronouns and time expressions change.',
'[Speaker] + said (that) + [reported clause with shifted tense]',
'• Direct: "I am tired." → Indirect: She said that she was tired.\n• Direct: "I will help you." → Indirect: He said he would help me.\n• Direct: "We are leaving." → Indirect: They said they were leaving.\n• Direct: "I have finished." → Indirect: She said she had finished.',
'• Present Simple → Past Simple\n• Present Continuous → Past Continuous\n• Will → Would\n• Can → Could\n• Am/Is/Are → Was/Were\n• Have/Has → Had\n• Time: now→then, today→that day, tomorrow→the next day',
'• Forgetting to backshift tenses\n• Not changing pronouns (I→she/he, we→they)\n• Keeping "now" instead of changing to "then"\n• Using "told" without an object (say vs tell)'
),
(3,
'Indirect Questions are reported questions. Unlike direct questions, indirect questions use statement word order (no inversion) and do not use question marks when embedded in a statement.',
'She asked + if/whether + [statement order] OR She asked + wh-word + [statement order]',
'• Direct: "Are you ready?" → Indirect: She asked if I was ready.\n• Direct: "Where do you live?" → Indirect: He asked where I lived.\n• Direct: "What time is it?" → Indirect: She asked what time it was.\n• Direct: "Did you finish?" → Indirect: He asked if I had finished.',
'• Yes/No questions → use if/whether\n• Wh-questions → use the wh-word\n• No auxiliary do/does/did in indirect\n• No question mark (when embedded in statement)\n• Verb tenses backshift',
'• Using question word order in indirect speech\n• Adding a question mark at the end\n• Keeping do/does/did: ❌ He asked where did I live\n• Forgetting if/whether for yes/no questions'
),
(4,
'The Past Perfect tense expresses an action that was completed before another action or time in the past. It establishes a clear sequence of past events.',
'Subject + had + past participle (V3)',
'• She had eaten before he arrived.\n• By the time we got there, the movie had already started.\n• I had never seen snow before that winter.\n• They had finished the project when the boss called.',
'• Use "had" for ALL subjects (I/you/he/she/we/they)\n• Always followed by past participle\n• Often used with: before, after, by the time, when, already, never, just',
'• Using simple past instead: ❌ She ate before he arrived (ambiguous)\n• Confusing past participle with past simple: ❌ She had went\n• Overusing it when simple past is enough\n• Forgetting "had" and using only the participle'
);

-- =============================================
-- SEED: QUIZZES
-- =============================================
INSERT INTO quizzes (tema_id, titulo, descripcion) VALUES
(1, 'Direct Speech Quiz', 'Test your knowledge of Direct Speech rules and punctuation.'),
(2, 'Indirect Speech Quiz', 'Practice converting Direct Speech into Indirect Speech.'),
(3, 'Indirect Questions Quiz', 'Test your ability to form indirect questions correctly.'),
(4, 'Past Perfect Quiz', 'Evaluate your understanding of the Past Perfect tense.');

-- =============================================
-- SEED: PREGUNTAS - Direct Speech (quiz_id=1)
-- =============================================
INSERT INTO preguntas (quiz_id, pregunta, opcion_a, opcion_b, opcion_c, opcion_d, respuesta_correcta, orden) VALUES
(1, 'Which sentence uses Direct Speech correctly?', '"She said I am happy."', 'She said, "I am happy."', 'She said that I am happy.', 'She said: I am happy.', 'b', 1),
(1, 'In Direct Speech, the spoken words are enclosed in:', 'Parentheses ( )', 'Square brackets [ ]', 'Quotation marks " "', 'Dashes — —', 'c', 2),
(1, 'Choose the correct punctuation:', 'He asked "are you coming"', 'He asked: "Are you coming?"', 'He asked, are you coming?', 'He asked "Are you coming"', 'b', 3),
(1, 'What does Direct Speech preserve?', 'Only the meaning', 'The exact words of the speaker', 'A summary of what was said', 'The listener\'s interpretation', 'b', 4),
(1, 'Which is an example of Direct Speech?', 'She told me she was tired.', 'He mentioned he would call.', 'Tom said, "I love this city."', 'They reported the match had ended.', 'c', 5),
(1, 'Where does the comma go when introducing Direct Speech?', 'Inside the quotation marks', 'After the closing quotation mark', 'Before the opening quotation mark', 'At the end of the sentence', 'c', 6),
(1, 'Which sentence is NOT Direct Speech?', '"Stop!" she shouted.', '"Come in," he said.', 'She said she was hungry.', '"I can\'t believe it!" they cried.', 'c', 7),
(1, 'In Direct Speech, what happens to the first letter inside the quotes?', 'It is always lowercase', 'It is capitalized', 'It follows the previous word', 'It depends on the verb', 'b', 8),
(1, 'Choose the correctly punctuated Direct Speech sentence:', 'Maria said "I will be there"', 'Maria said, "I will be there."', 'Maria said: I will be there.', 'Maria, said "I will be there."', 'b', 9),
(1, 'Direct Speech is best described as:', 'Summarizing what someone said', 'Paraphrasing a speaker\'s words', 'Quoting someone\'s exact words', 'Describing someone\'s actions', 'c', 10);

-- =============================================
-- SEED: PREGUNTAS - Indirect Speech (quiz_id=2)
-- =============================================
INSERT INTO preguntas (quiz_id, pregunta, opcion_a, opcion_b, opcion_c, opcion_d, respuesta_correcta, orden) VALUES
(2, 'Convert to Indirect Speech: "I am tired," she said.', 'She said she is tired.', 'She said she was tired.', 'She said I am tired.', 'She told she was tired.', 'b', 1),
(2, '"I will call you," he said. → Indirect Speech:', 'He said he will call me.', 'He said he would call me.', 'He said he calls me.', 'He told me he will call.', 'b', 2),
(2, 'In Indirect Speech, Present Simple usually changes to:', 'Present Perfect', 'Past Simple', 'Past Perfect', 'Future Simple', 'b', 3),
(2, '"We are leaving now," they said. → Indirect:', 'They said they are leaving now.', 'They said they were leaving then.', 'They said we were leaving now.', 'They told they are leaving.', 'b', 4),
(2, 'Which verb cannot be followed directly by an object?', 'tell', 'ask', 'say', 'order', 'c', 5),
(2, '"I have finished the report," she said. → Indirect:', 'She said she has finished the report.', 'She said she had finished the report.', 'She said she finished the report.', 'She told she had finish the report.', 'b', 6),
(2, 'In Indirect Speech, "will" changes to:', 'shall', 'would', 'could', 'should', 'b', 7),
(2, '"I can swim," he said. → Indirect:', 'He said he can swim.', 'He said he could swim.', 'He said he would swim.', 'He told he can swim.', 'b', 8),
(2, 'Which time expression changes from "today" to:', 'this day', 'that day', 'the same day', 'every day', 'b', 9),
(2, '"I am going to the store now," she said. The word "now" in Indirect Speech becomes:', 'here', 'today', 'then', 'soon', 'c', 10);

-- =============================================
-- SEED: PREGUNTAS - Indirect Questions (quiz_id=3)
-- =============================================
INSERT INTO preguntas (quiz_id, pregunta, opcion_a, opcion_b, opcion_c, opcion_d, respuesta_correcta, orden) VALUES
(3, '"Are you ready?" she asked. → Indirect:', 'She asked if I was ready.', 'She asked if was I ready.', 'She asked were I ready.', 'She asked am I ready.', 'a', 1),
(3, 'For Yes/No questions in Indirect Speech, we use:', 'that', 'which', 'if/whether', 'when', 'c', 2),
(3, '"Where do you live?" he asked. → Indirect:', 'He asked where did I live.', 'He asked where I lived.', 'He asked where do I live.', 'He asked where I live.', 'b', 3),
(3, 'Indirect questions end with:', 'A question mark', 'An exclamation mark', 'A period (full stop)', 'A comma', 'c', 4),
(3, '"What time is it?" she asked. → Indirect:', 'She asked what time is it.', 'She asked what time it was.', 'She asked what time it is.', 'She asked what time was it.', 'b', 5),
(3, 'In Indirect Questions, do we use do/does/did?', 'Yes, always', 'Only in Wh-questions', 'No, never', 'Only in Yes/No questions', 'c', 6),
(3, '"Did you finish?" he asked. → Indirect:', 'He asked if I finished.', 'He asked if had I finished.', 'He asked if I had finished.', 'He asked did I finish.', 'c', 7),
(3, 'Which is the CORRECT Indirect Question?', 'She asked where was he going.', 'She asked where he was going.', 'She asked where is he going.', 'She asked where did he go.', 'b', 8),
(3, '"Can you help me?" → Indirect:', 'She asked if I can help her.', 'She asked if could I help her.', 'She asked if I could help her.', 'She asked whether could I help.', 'c', 9),
(3, '"Who are you?" → Indirect:', 'He asked who was I.', 'He asked who I was.', 'He asked who am I.', 'He asked who I am.', 'b', 10);

-- =============================================
-- SEED: PREGUNTAS - Past Perfect (quiz_id=4)
-- =============================================
INSERT INTO preguntas (quiz_id, pregunta, opcion_a, opcion_b, opcion_c, opcion_d, respuesta_correcta, orden) VALUES
(4, 'Which sentence uses Past Perfect correctly?', 'She had went to the store.', 'She had gone to the store before he arrived.', 'She has gone to the store.', 'She went to the store before he has arrived.', 'b', 1),
(4, 'The structure of Past Perfect is:', 'Subject + was/were + V-ing', 'Subject + have/has + V3', 'Subject + had + V3', 'Subject + did + V3', 'c', 2),
(4, '"By the time we arrived, the film ___."', 'already started', 'had already started', 'has already started', 'was already starting', 'b', 3),
(4, 'We use Past Perfect to show:', 'A future action', 'An action happening now', 'An action completed before another past action', 'A habitual past action', 'c', 4),
(4, '"I ___ never seen snow before that winter."', 'have', 'had', 'was', 'did', 'b', 5),
(4, 'Which is the past participle of "go"?', 'goed', 'went', 'gone', 'going', 'c', 6),
(4, '"She ___ already left when I called."', 'has', 'have', 'had', 'was', 'c', 7),
(4, 'Which sentence is INCORRECT?', 'They had finished before noon.', 'He had never tried sushi before.', 'She had went to Paris twice.', 'We had already eaten.', 'c', 8),
(4, 'The Past Perfect is often used with:', 'since, for, yet', 'before, after, by the time', 'now, today, currently', 'tomorrow, next week', 'b', 9),
(4, '"After he ___ the letter, he felt relieved."', 'sends', 'sent', 'has sent', 'had sent', 'd', 10);
