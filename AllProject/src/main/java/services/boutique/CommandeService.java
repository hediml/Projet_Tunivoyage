package services.boutique;

import entities.boutique.Commande;
import entities.boutique.LigneCommande;
import utils.MyDatabase;

import java.sql.*;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;

public class CommandeService {

    private final Connection connection;

    public CommandeService() {
        Connection conn = null;
        try {
            conn = MyDatabase.getInstance().getConnection();
        } catch (Exception e) {
            e.printStackTrace();
        }
        this.connection = conn;
        ensureSchema();
    }

    public int createCommandeWithLignes(Commande commande) throws SQLException {
        ensureSchema();

        if (commande == null || commande.getLignes() == null || commande.getLignes().isEmpty()) {
            throw new SQLException("Aucune ligne de commande a enregistrer.");
        }

        boolean legacy = isLegacySchema();
        boolean initialAutoCommit = connection.getAutoCommit();
        connection.setAutoCommit(false);

        try {
            int idCommande = legacy ? insertLegacyCommande(commande) : insertModernCommande(commande);
            insertLignes(idCommande, commande.getLignes());

            connection.commit();
            connection.setAutoCommit(initialAutoCommit);
            return idCommande;
        } catch (SQLException e) {
            connection.rollback();
            connection.setAutoCommit(initialAutoCommit);
            throw e;
        }
    }

    private int insertModernCommande(Commande commande) throws SQLException {
        String insertCommande = "INSERT INTO commande(reference, dateCommande, statut, nom, prenom, CIN, localisation, telephone, email, modePaiement, fraisLivraison, montantHT, montantTVA, montantTTC, user_id) "
                +
                "VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        try (PreparedStatement psCommande = connection.prepareStatement(insertCommande,
                Statement.RETURN_GENERATED_KEYS)) {
            psCommande.setString(1, commande.getReference());
            psCommande.setTimestamp(2, Timestamp.valueOf(
                    commande.getDateCommande() == null ? LocalDateTime.now() : commande.getDateCommande()));
            psCommande.setString(3, commande.getStatut() == null ? "EN_ATTENTE" : commande.getStatut());
            psCommande.setString(4, commande.getNom());
            psCommande.setString(5, commande.getPrenom());
            psCommande.setInt(6, commande.getCin());
            psCommande.setString(7, commande.getLocalisation());
            psCommande.setString(8, commande.getTelephone());
            psCommande.setString(9, commande.getEmail());
            psCommande.setString(10, commande.getModePaiement());
            psCommande.setFloat(11, commande.getFraisLivraison());
            psCommande.setFloat(12, commande.getMontantHT());
            psCommande.setFloat(13, commande.getMontantTVA());
            psCommande.setFloat(14, commande.getMontantTTC());
            if (commande.getUserId() > 0) {
                psCommande.setInt(15, commande.getUserId());
            } else {
                psCommande.setNull(15, Types.INTEGER);
            }
            psCommande.executeUpdate();

            try (ResultSet rs = psCommande.getGeneratedKeys()) {
                if (!rs.next()) {
                    throw new SQLException("Echec creation commande: id non genere");
                }
                return rs.getInt(1);
            }
        }
    }

    private int insertLegacyCommande(Commande commande) throws SQLException {
        int idMateriel = commande.getLignes().get(0).getIdMateriel();

        StringBuilder cols = new StringBuilder("IDmateriel, prixTotale, nom, prenom, localisation, CIN");
        StringBuilder vals = new StringBuilder("?, ?, ?, ?, ?, ?");

        boolean hasReference = hasColumn("commande", "reference");
        boolean hasDateCommande = hasColumn("commande", "dateCommande");
        boolean hasStatut = hasColumn("commande", "statut");
        boolean hasTelephone = hasColumn("commande", "telephone");
        boolean hasEmail = hasColumn("commande", "email");
        boolean hasModePaiement = hasColumn("commande", "modePaiement");
        boolean hasFrais = hasColumn("commande", "fraisLivraison");
        boolean hasHT = hasColumn("commande", "montantHT");
        boolean hasTVA = hasColumn("commande", "montantTVA");
        boolean hasTTC = hasColumn("commande", "montantTTC");

        if (hasReference) {
            cols.append(", reference");
            vals.append(", ?");
        }
        if (hasDateCommande) {
            cols.append(", dateCommande");
            vals.append(", ?");
        }
        if (hasStatut) {
            cols.append(", statut");
            vals.append(", ?");
        }
        if (hasTelephone) {
            cols.append(", telephone");
            vals.append(", ?");
        }
        if (hasEmail) {
            cols.append(", email");
            vals.append(", ?");
        }
        if (hasModePaiement) {
            cols.append(", modePaiement");
            vals.append(", ?");
        }
        if (hasFrais) {
            cols.append(", fraisLivraison");
            vals.append(", ?");
        }
        if (hasHT) {
            cols.append(", montantHT");
            vals.append(", ?");
        }
        if (hasTVA) {
            cols.append(", montantTVA");
            vals.append(", ?");
        }
        if (hasTTC) {
            cols.append(", montantTTC");
            vals.append(", ?");
        }

        String sql = "INSERT INTO commande(" + cols + ") VALUES (" + vals + ")";

        try (PreparedStatement ps = connection.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {
            int i = 1;
            ps.setInt(i++, idMateriel);
            ps.setFloat(i++, commande.getMontantTTC());
            ps.setString(i++, commande.getNom());
            ps.setString(i++, commande.getPrenom());
            ps.setString(i++, commande.getLocalisation());
            ps.setInt(i++, commande.getCin());

            if (hasReference)
                ps.setString(i++, commande.getReference());
            if (hasDateCommande)
                ps.setTimestamp(i++, Timestamp.valueOf(
                        commande.getDateCommande() == null ? LocalDateTime.now() : commande.getDateCommande()));
            if (hasStatut)
                ps.setString(i++, commande.getStatut() == null ? "EN_ATTENTE" : commande.getStatut());
            if (hasTelephone)
                ps.setString(i++, commande.getTelephone());
            if (hasEmail)
                ps.setString(i++, commande.getEmail());
            if (hasModePaiement)
                ps.setString(i++, commande.getModePaiement());
            if (hasFrais)
                ps.setFloat(i++, commande.getFraisLivraison());
            if (hasHT)
                ps.setFloat(i++, commande.getMontantHT());
            if (hasTVA)
                ps.setFloat(i++, commande.getMontantTVA());
            if (hasTTC)
                ps.setFloat(i++, commande.getMontantTTC());

            ps.executeUpdate();
            try (ResultSet rs = ps.getGeneratedKeys()) {
                if (!rs.next()) {
                    throw new SQLException("Echec creation commande legacy: id non genere");
                }
                return rs.getInt(1);
            }
        }
    }

    private void insertLignes(int idCommande, List<LigneCommande> lignes) throws SQLException {
        String insertLigne = "INSERT INTO ligne_commande(idCommande, idMateriel, quantite, prixUnitaire, sousTotal) VALUES (?, ?, ?, ?, ?)";
        try (PreparedStatement psLigne = connection.prepareStatement(insertLigne)) {
            for (LigneCommande ligne : lignes) {
                psLigne.setInt(1, idCommande);
                psLigne.setInt(2, ligne.getIdMateriel());
                psLigne.setInt(3, ligne.getQuantite());
                psLigne.setFloat(4, ligne.getPrixUnitaire());
                psLigne.setFloat(5, ligne.getSousTotal());
                psLigne.addBatch();
            }
            psLigne.executeBatch();
        }
    }

    public List<Commande> getAllCommandes() throws SQLException {
        return getCommandesByEmail(null);
    }

    public List<Commande> getCommandesByEmail(String email) throws SQLException {
        ensureSchema();
        List<Commande> commandes = new ArrayList<>();

        boolean legacy = isLegacySchema();
        String req;
        if (legacy) {
            req = "SELECT IDCommende AS idCommande, " +
                    "COALESCE(reference, CONCAT('CMD-', IDCommende)) AS reference, " +
                    "dateCommande, " +
                    "COALESCE(statut, 'EN_ATTENTE') AS statut, " +
                    "nom, prenom, CIN, localisation, telephone, email, modePaiement, " +
                    "COALESCE(fraisLivraison, 0) AS fraisLivraison, " +
                    "COALESCE(montantHT, prixTotale) AS montantHT, " +
                    "COALESCE(montantTVA, 0) AS montantTVA, " +
                    "COALESCE(montantTTC, prixTotale) AS montantTTC " +
                    "FROM commande " +
                    (email != null ? "WHERE email = ? " : "") +
                    "ORDER BY IDCommende DESC";
        } else {
            req = "SELECT * FROM commande " +
                    (email != null ? "WHERE email = ? " : "") +
                    "ORDER BY dateCommande DESC";
        }

        try (PreparedStatement ps = connection.prepareStatement(req)) {
            if (email != null) {
                ps.setString(1, email);
            }
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    Commande c = new Commande();
                    c.setIdCommande(rs.getInt("idCommande"));
                    c.setReference(rs.getString("reference"));
                    Timestamp ts = rs.getTimestamp("dateCommande");
                    c.setDateCommande(ts == null ? null : ts.toLocalDateTime());
                    c.setStatut(rs.getString("statut"));
                    c.setNom(rs.getString("nom"));
                    c.setPrenom(rs.getString("prenom"));
                    c.setCin(rs.getInt("CIN"));
                    c.setLocalisation(rs.getString("localisation"));
                    c.setTelephone(rs.getString("telephone"));
                    c.setEmail(rs.getString("email"));
                    c.setModePaiement(rs.getString("modePaiement"));
                    c.setFraisLivraison(rs.getFloat("fraisLivraison"));
                    c.setMontantHT(rs.getFloat("montantHT"));
                    c.setMontantTVA(rs.getFloat("montantTVA"));
                    c.setMontantTTC(rs.getFloat("montantTTC"));
                    try {
                        c.setUserId(rs.getInt("user_id"));
                    } catch (SQLException ignored) {
                    }
                    commandes.add(c);
                }
            }
        }

        return commandes;
    }

    public Commande getByReference(String reference) throws SQLException {
        ensureSchema();

        boolean legacy = isLegacySchema();
        String req = legacy
                ? "SELECT IDCommende AS idCommande, COALESCE(reference, CONCAT('CMD-', IDCommende)) AS reference, dateCommande, COALESCE(statut, 'EN_ATTENTE') AS statut, nom, prenom, CIN, localisation, telephone, email, modePaiement, COALESCE(fraisLivraison, 0) AS fraisLivraison, COALESCE(montantHT, prixTotale) AS montantHT, COALESCE(montantTVA, 0) AS montantTVA, COALESCE(montantTTC, prixTotale) AS montantTTC FROM commande WHERE COALESCE(reference, CONCAT('CMD-', IDCommende)) = ?"
                : "SELECT * FROM commande WHERE reference = ?";

        try (PreparedStatement ps = connection.prepareStatement(req)) {
            ps.setString(1, reference);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    Commande c = new Commande();
                    c.setIdCommande(rs.getInt("idCommande"));
                    c.setReference(rs.getString("reference"));
                    Timestamp ts = rs.getTimestamp("dateCommande");
                    c.setDateCommande(ts == null ? null : ts.toLocalDateTime());
                    c.setStatut(rs.getString("statut"));
                    c.setNom(rs.getString("nom"));
                    c.setPrenom(rs.getString("prenom"));
                    c.setCin(rs.getInt("CIN"));
                    c.setLocalisation(rs.getString("localisation"));
                    c.setTelephone(rs.getString("telephone"));
                    c.setEmail(rs.getString("email"));
                    c.setModePaiement(rs.getString("modePaiement"));
                    c.setFraisLivraison(rs.getFloat("fraisLivraison"));
                    c.setMontantHT(rs.getFloat("montantHT"));
                    c.setMontantTVA(rs.getFloat("montantTVA"));
                    c.setMontantTTC(rs.getFloat("montantTTC"));
                    return c;
                }
            }
        }
        return null;
    }

    public void updateStatut(int idCommande, String nouveauStatut) throws SQLException {
        boolean legacy = isLegacySchema();
        String idColumn = legacy ? "IDCommende" : "idCommande";
        String req = "UPDATE commande SET statut = ? WHERE " + idColumn + " = ?";
        try (PreparedStatement ps = connection.prepareStatement(req)) {
            ps.setString(1, nouveauStatut);
            ps.setInt(2, idCommande);
            ps.executeUpdate();
        }
    }

    private void ensureSchema() {
        try {
            if (!tableExists("commande")) {
                try (Statement st = connection.createStatement()) {
                    st.execute("CREATE TABLE commande (" +
                            "idCommande INT PRIMARY KEY AUTO_INCREMENT," +
                            "reference VARCHAR(50) UNIQUE," +
                            "dateCommande DATETIME DEFAULT CURRENT_TIMESTAMP," +
                            "statut VARCHAR(20) DEFAULT 'EN_ATTENTE'," +
                            "nom VARCHAR(200) NOT NULL," +
                            "prenom VARCHAR(200) NOT NULL," +
                            "CIN INT NOT NULL," +
                            "localisation VARCHAR(200) NOT NULL," +
                            "telephone VARCHAR(20)," +
                            "email VARCHAR(100)," +
                            "modePaiement VARCHAR(50)," +
                            "fraisLivraison FLOAT DEFAULT 0," +
                            "montantHT FLOAT," +
                            "montantTVA FLOAT," +
                            "montantTTC FLOAT" +
                            ")");
                }
            } else if (isLegacySchema()) {
                addColumnIfMissing("commande", "reference", "VARCHAR(50)");
                addColumnIfMissing("commande", "dateCommande", "DATETIME DEFAULT CURRENT_TIMESTAMP");
                addColumnIfMissing("commande", "statut", "VARCHAR(20) DEFAULT 'EN_ATTENTE'");
                addColumnIfMissing("commande", "telephone", "VARCHAR(20)");
                addColumnIfMissing("commande", "email", "VARCHAR(100)");
                addColumnIfMissing("commande", "modePaiement", "VARCHAR(50)");
                addColumnIfMissing("commande", "fraisLivraison", "FLOAT DEFAULT 0");
                addColumnIfMissing("commande", "montantHT", "FLOAT");
                addColumnIfMissing("commande", "montantTVA", "FLOAT");
                addColumnIfMissing("commande", "montantTTC", "FLOAT");
            }

            if (!tableExists("ligne_commande")) {
                try (Statement st = connection.createStatement()) {
                    st.execute("CREATE TABLE ligne_commande (" +
                            "idLigne INT PRIMARY KEY AUTO_INCREMENT," +
                            "idCommande INT NOT NULL," +
                            "idMateriel INT NOT NULL," +
                            "quantite INT NOT NULL," +
                            "prixUnitaire FLOAT NOT NULL," +
                            "sousTotal FLOAT NOT NULL" +
                            ")");
                }
            }
        } catch (SQLException e) {
            throw new RuntimeException("Erreur initialisation schema commande: " + e.getMessage(), e);
        }
    }

    private boolean isLegacySchema() throws SQLException {
        return hasColumn("commande", "IDCommende") && !hasColumn("commande", "idCommande");
    }

    private void addColumnIfMissing(String table, String column, String definition) throws SQLException {
        if (!hasColumn(table, column)) {
            try (Statement st = connection.createStatement()) {
                st.execute("ALTER TABLE " + table + " ADD COLUMN " + column + " " + definition);
            }
        }
    }

    private boolean tableExists(String tableName) throws SQLException {
        DatabaseMetaData metaData = connection.getMetaData();
        try (ResultSet rs = metaData.getTables(connection.getCatalog(), null, tableName, null)) {
            return rs.next();
        }
    }

    private boolean hasColumn(String tableName, String columnName) throws SQLException {
        DatabaseMetaData metaData = connection.getMetaData();
        try (ResultSet rs = metaData.getColumns(connection.getCatalog(), null, tableName, columnName)) {
            if (rs.next()) {
                return true;
            }
        }
        try (ResultSet rs = metaData.getColumns(connection.getCatalog(), null, tableName, columnName.toLowerCase())) {
            if (rs.next()) {
                return true;
            }
        }
        try (ResultSet rs = metaData.getColumns(connection.getCatalog(), null, tableName, columnName.toUpperCase())) {
            return rs.next();
        }
    }
}
