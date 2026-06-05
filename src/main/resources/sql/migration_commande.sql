-- Migration commande multi-articles pour TuniVoyage

CREATE TABLE IF NOT EXISTS commande (
    idCommande INT PRIMARY KEY AUTO_INCREMENT,
    reference VARCHAR(50) UNIQUE,
    dateCommande DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(20) DEFAULT 'EN_ATTENTE',
    nom VARCHAR(200) NOT NULL,
    prenom VARCHAR(200) NOT NULL,
    CIN INT NOT NULL,
    localisation VARCHAR(200) NOT NULL,
    telephone VARCHAR(20),
    email VARCHAR(100),
    modePaiement VARCHAR(50),
    fraisLivraison FLOAT DEFAULT 0,
    montantHT FLOAT,
    montantTVA FLOAT,
    montantTTC FLOAT
);

CREATE TABLE IF NOT EXISTS ligne_commande (
    idLigne INT PRIMARY KEY AUTO_INCREMENT,
    idCommande INT NOT NULL,
    idMateriel INT NOT NULL,
    quantite INT NOT NULL,
    prixUnitaire FLOAT NOT NULL,
    sousTotal FLOAT NOT NULL,
    CONSTRAINT fk_ligne_commande_commande
        FOREIGN KEY (idCommande) REFERENCES commande(idCommande) ON DELETE CASCADE,
    CONSTRAINT fk_ligne_commande_materiel
        FOREIGN KEY (idMateriel) REFERENCES materiel(idMateriel)
);
