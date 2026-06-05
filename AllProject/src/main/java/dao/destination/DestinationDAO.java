package dao.destination;

import entities.destination.Destination;
import utils.MyDatabase;
import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class DestinationDAO {

    private final Connection conn = MyDatabase.getInstance().getConnection();

    public List<Destination> findAll() {
        List<Destination> list = new ArrayList<>();
        String sql = buildFindAllQuery();
        try (Statement st = conn.createStatement();
             ResultSet rs = st.executeQuery(sql)) {
            while (rs.next())
                list.add(mapRow(rs));
        } catch (SQLException e) {
            System.err.println("Erreur findAll destinations : " + e.getMessage());
            e.printStackTrace();
        }
        return list;
    }

    public Destination findById(int id) {
        String sql = "SELECT * FROM destination WHERE id = ?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setInt(1, id);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next())
                    return mapRow(rs);
            }
        } catch (SQLException e) {
            System.err.println("Erreur findById destination : " + e.getMessage());
        }
        return null;
    }

    public boolean insert(Destination d) {
        String sql = "INSERT INTO destination (type_destination_id, nom, description, region, ville, adresse, " +
                "date_voyage, statut, image, duree, difficulte, note) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            setParams(ps, d);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur insert destination : " + e.getMessage());
        }
        return false;
    }

    public boolean update(Destination d) {
        String sql = "UPDATE destination SET type_destination_id=?, nom=?, description=?, region=?, ville=?, adresse=?, "
                +
                "date_voyage=?, statut=?, image=?, duree=?, difficulte=?, note=? WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            setParams(ps, d);
            ps.setInt(13, d.getId());
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur update destination : " + e.getMessage());
        }
        return false;
    }

    public boolean delete(int id) {
        if (hasLinkedReservations(id)) {
            return false;
        }

        String sql = "DELETE FROM destination WHERE id = ?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setInt(1, id);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur delete destination : " + e.getMessage());
        }
        return false;
    }

    private boolean hasLinkedReservations(int destinationId) {
        String sql = "SELECT 1 FROM reservation WHERE destination_id = ? LIMIT 1";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setInt(1, destinationId);
            try (ResultSet rs = ps.executeQuery()) {
                return rs.next();
            }
        } catch (SQLException e) {
            System.err.println("Erreur verification reservations liees : " + e.getMessage());
            // Safety first: if check fails, we refuse delete.
            return true;
        }
    }

    private void setParams(PreparedStatement ps, Destination d) throws SQLException {
        ps.setInt(1, d.getTypeDestinationId());
        ps.setString(2, d.getNom());
        ps.setString(3, d.getDescription());
        ps.setString(4, d.getRegion());
        ps.setString(5, d.getVille());
        ps.setString(6, d.getAdresse());
        ps.setObject(7, d.getDateVoyage() != null ? Timestamp.valueOf(d.getDateVoyage()) : null);
        ps.setString(8, d.getStatut());
        ps.setString(9, d.getImage());
        ps.setString(10, d.getDuree());
        ps.setString(11, d.getDifficulte());
        ps.setObject(12, d.getNote());
    }

    private Destination mapRow(ResultSet rs) throws SQLException {
        Destination d = new Destination();
        d.setId(rs.getInt("id"));
        d.setTypeDestinationId(rs.getInt("type_destination_id"));
        d.setNom(rs.getString("nom"));
        d.setDescription(rs.getString("description"));
        d.setRegion(rs.getString("region"));
        d.setVille(rs.getString("ville"));
        d.setAdresse(rs.getString("adresse"));
        Timestamp ts = rs.getTimestamp("date_voyage");
        d.setDateVoyage(ts != null ? ts.toLocalDateTime() : null);
        d.setStatut(rs.getString("statut"));
        d.setImage(rs.getString("image"));
        d.setDuree(rs.getString("duree"));
        d.setDifficulte(rs.getString("difficulte"));
        double n = rs.getDouble("note");
        d.setNote(rs.wasNull() ? null : n);
        return d;
    }

    private String buildFindAllQuery() {
        String base = "SELECT * FROM destination";
        String orderBy = " ORDER BY nom";
        if (!hasColumn("destination", "statut")) {
            return base + orderBy;
        }
        return base + " WHERE statut IS NULL OR LOWER(statut) <> 'archive'" + orderBy;
    }

    private boolean hasColumn(String tableName, String columnName) {
        if (conn == null) {
            return false;
        }
        try {
            DatabaseMetaData metaData = conn.getMetaData();
            try (ResultSet rs = metaData.getColumns(null, null, "%", "%")) {
                while (rs.next()) {
                    String actualTable = rs.getString("TABLE_NAME");
                    String actualColumn = rs.getString("COLUMN_NAME");
                    if (actualTable != null && actualColumn != null
                            && actualTable.equalsIgnoreCase(tableName)
                            && actualColumn.equalsIgnoreCase(columnName)) {
                        return true;
                    }
                }
            }
        } catch (SQLException e) {
            System.err.println("Impossible de verifier la colonne " + tableName + "." + columnName + " : " + e.getMessage());
        }
        return false;
    }
}
