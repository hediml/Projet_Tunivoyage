package dao.reclamation;

import entities.reclamation.Declaration;
import utils.MyDatabase;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class DeclarationDAO {

    private final Connection conn = MyDatabase.getInstance().getConnection();
    private final String tableName;

    public DeclarationDAO() {
        this.tableName = resolveTableName();
    }

    private String resolveTableName() {
        if (tableExists("declaration")) {
            return "declaration";
        }
        if (tableExists("reclamation")) {
            return "reclamation";
        }
        // fallback historique: les anciennes requetes utilisaient declaration
        return "declaration";
    }

    private boolean tableExists(String table) {
        try {
            DatabaseMetaData md = conn.getMetaData();
            try (ResultSet rs = md.getTables(conn.getCatalog(), null, table, new String[] { "TABLE" })) {
                return rs.next();
            }
        } catch (SQLException e) {
            return false;
        }
    }

    public boolean insert(Declaration d) {
        String sql = "INSERT INTO " + tableName + " (type, message, nom_client, email_client, statut, user_id) "
                + "VALUES (?, ?, ?, ?, 'non_lu', ?)";
        try (PreparedStatement ps = conn.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {
            ps.setString(1, d.getType());
            ps.setString(2, d.getMessage());
            ps.setString(3, d.getNomClient());
            ps.setString(4, d.getEmailClient());
            if (d.getUserId() > 0) {
                ps.setInt(5, d.getUserId());
            } else {
                ps.setNull(5, Types.INTEGER);
            }
            int rows = ps.executeUpdate();
            if (rows > 0) {
                ResultSet keys = ps.getGeneratedKeys();
                if (keys.next()) {
                    d.setId(keys.getInt(1));
                }
                return true;
            }
        } catch (SQLException e) {
            System.err.println("Erreur insert declaration : " + e.getMessage());
        }
        return false;
    }

    public List<Declaration> findAll() {
        return execQuery(
                "SELECT * FROM " + tableName + " ORDER BY "
                        + "CASE statut WHEN 'non_lu' THEN 0 WHEN 'lu' THEN 1 ELSE 2 END, date_envoi DESC",
                null);
    }

    public List<Declaration> findByEmail(String email) {
        return execQuery("SELECT * FROM " + tableName + " WHERE email_client = ? ORDER BY date_envoi DESC", email);
    }

    public boolean marquerLu(int id) {
        return updateStatut(id, "lu");
    }

    public boolean repondre(int id, String reponse) {
        String sql = "UPDATE " + tableName + " SET statut='repondu', reponse_admin=? WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setString(1, reponse);
            ps.setInt(2, id);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur repondre : " + e.getMessage());
        }
        return false;
    }

    public boolean delete(int id) {
        String sql = "DELETE FROM " + tableName + " WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setInt(1, id);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur delete : " + e.getMessage());
        }
        return false;
    }

    public int compterNonLues() {
        String sql = "SELECT COUNT(*) FROM " + tableName + " WHERE statut='non_lu'";
        try (Statement st = conn.createStatement(); ResultSet rs = st.executeQuery(sql)) {
            if (rs.next()) {
                return rs.getInt(1);
            }
        } catch (SQLException e) {
            System.err.println("Erreur count : " + e.getMessage());
        }
        return 0;
    }

    private boolean updateStatut(int id, String statut) {
        String sql = "UPDATE " + tableName + " SET statut=? WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setString(1, statut);
            ps.setInt(2, id);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur updateStatut : " + e.getMessage());
        }
        return false;
    }

    private List<Declaration> execQuery(String sql, String param) {
        List<Declaration> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            if (param != null) {
                ps.setString(1, param);
            }
            ResultSet rs = ps.executeQuery();
            while (rs.next()) {
                list.add(mapRow(rs));
            }
        } catch (SQLException e) {
            System.err.println("Erreur query : " + e.getMessage());
        }
        return list;
    }

    private Declaration mapRow(ResultSet rs) throws SQLException {
        Declaration d = new Declaration();
        d.setId(rs.getInt("id"));
        d.setType(rs.getString("type"));
        d.setMessage(rs.getString("message"));
        d.setNomClient(rs.getString("nom_client"));
        d.setEmailClient(rs.getString("email_client"));

        Timestamp ts = rs.getTimestamp("date_envoi");
        if (ts != null) {
            d.setDateEnvoi(ts.toLocalDateTime());
        }

        d.setStatut(rs.getString("statut"));
        d.setReponseAdmin(rs.getString("reponse_admin"));
        
        try {
            d.setPieceJointe(rs.getString("piece_jointe"));
        } catch (SQLException ignore) {
            // Ignorer si la colonne n'existe pas dans les anciennes tables
        }

        d.setUserId(rs.getInt("user_id"));
        return d;
    }
}
