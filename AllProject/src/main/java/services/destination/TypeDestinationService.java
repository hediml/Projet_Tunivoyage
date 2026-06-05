package services.destination;

import entities.destination.TypeDestination;
import utils.MyDatabase;
import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class TypeDestinationService {
    private final Connection conn = MyDatabase.getInstance().getConnection();

    private boolean hasDescriptionColumn() {
        try {
            DatabaseMetaData metaData = conn.getMetaData();
            try (ResultSet rs = metaData.getColumns(null, null, "type_destination", "description")) {
                return rs.next();
            }
        } catch (SQLException e) {
            return false;
        }
    }

    public List<TypeDestination> findAll() {
        List<TypeDestination> list = new ArrayList<>();
        boolean hasDescription = hasDescriptionColumn();
        String sql = hasDescription
                ? "SELECT id, nom, description FROM type_destination"
                : "SELECT id, nom FROM type_destination";
        try (Statement st = conn.createStatement();
                ResultSet rs = st.executeQuery(sql)) {
            while (rs.next()) {
                String description = hasDescription ? rs.getString("description") : "";
                list.add(new TypeDestination(rs.getInt("id"), rs.getString("nom"), description));
            }
        } catch (SQLException e) {
            e.printStackTrace();
        }
        return list;
    }

    public TypeDestination findById(int id) {
        boolean hasDescription = hasDescriptionColumn();
        String sql = hasDescription
                ? "SELECT id, nom, description FROM type_destination WHERE id = ?"
                : "SELECT id, nom FROM type_destination WHERE id = ?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setInt(1, id);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    String description = hasDescription ? rs.getString("description") : "";
                    return new TypeDestination(rs.getInt("id"), rs.getString("nom"), description);
                }
            }
        } catch (SQLException e) {
            e.printStackTrace();
        }
        return null;
    }

    public void ajouter(TypeDestination t) {
        boolean hasDescription = hasDescriptionColumn();
        String sql = hasDescription
                ? "INSERT INTO type_destination (nom, description) VALUES (?, ?)"
                : "INSERT INTO type_destination (nom) VALUES (?)";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setString(1, t.getNom());
            if (hasDescription) {
                ps.setString(2, t.getDescription());
            }
            ps.executeUpdate();
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }
}
