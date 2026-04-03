-- Création des tables pour le reverse engineering
-- Database: tunivoyage

-- Table Classe
CREATE TABLE IF NOT EXISTS classe (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table Etudiant
CREATE TABLE IF NOT EXISTS etudiant (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(255) NOT NULL,
    moyenne DECIMAL(4,2),
    classe_id INT,
    FOREIGN KEY (classe_id) REFERENCES classe(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Index for foreign key
CREATE INDEX idx_etudiant_classe ON etudiant(classe_id);
