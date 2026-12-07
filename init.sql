CREATE DATABASE IF NOT EXISTS polldb;
USE polldb;

CREATE TABLE IF NOT EXISTS polls (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS options (
    id INT AUTO_INCREMENT PRIMARY KEY,
    poll_id INT NOT NULL,
    option_text VARCHAR(255) NOT NULL,
    votes INT NOT NULL DEFAULT 0,
    FOREIGN KEY (poll_id) REFERENCES polls(id) ON DELETE CASCADE
);

-- Seed default initial poll if empty
INSERT INTO polls (id, question)
SELECT 1, 'Which backend language is your favorite?'
WHERE NOT EXISTS (SELECT 1 FROM polls WHERE id = 1);

INSERT INTO options (poll_id, option_text, votes)
SELECT 1, 'Python', 14 WHERE NOT EXISTS (SELECT 1 FROM options WHERE poll_id = 1 AND option_text = 'Python');
INSERT INTO options (poll_id, option_text, votes)
SELECT 1, 'Go', 19 WHERE NOT EXISTS (SELECT 1 FROM options WHERE poll_id = 1 AND option_text = 'Go');
INSERT INTO options (poll_id, option_text, votes)
SELECT 1, 'Rust', 25 WHERE NOT EXISTS (SELECT 1 FROM options WHERE poll_id = 1 AND option_text = 'Rust');
INSERT INTO options (poll_id, option_text, votes)
SELECT 1, 'TypeScript / Node', 17 WHERE NOT EXISTS (SELECT 1 FROM options WHERE poll_id = 1 AND option_text = 'TypeScript / Node');
