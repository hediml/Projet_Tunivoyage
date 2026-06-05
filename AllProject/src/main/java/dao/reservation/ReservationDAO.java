package dao.reservation;

import entities.reservation.Reservation;
import utils.MyDatabase;
import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class ReservationDAO {

    private final Connection conn = MyDatabase.getInstance().getConnection();

    public boolean insert(Reservation r) {
        String sql = "INSERT INTO reservation " +
                "(destination_id, terrain, difficulte, date_reservation, participants, nom, email, telephone, statut, user_id) "
                +
                "VALUES (?,?,?,?,?,?,?,?,?,?)";
        try (PreparedStatement ps = conn.prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {
            ps.setInt(1, r.getDestinationId());
            ps.setString(2, r.getTypeTerrain());
            ps.setString(3, r.getDifficulte());
            ps.setDate(4, Date.valueOf(r.getDate()));
            ps.setInt(5, r.getNbParticipants());
            ps.setString(6, r.getNomClient());
            ps.setString(7, r.getEmail());
            ps.setString(8, r.getTelephone());
            ps.setString(9, "en_attente"); // statut par défaut
            if (r.getUserId() > 0) {
                ps.setInt(10, r.getUserId());
            } else {
                ps.setNull(10, Types.INTEGER);
            }
            int rows = ps.executeUpdate();
            if (rows > 0) {
                ResultSet keys = ps.getGeneratedKeys();
                if (keys.next())
                    r.setId(keys.getInt(1));
                return true;
            }
        } catch (SQLException e) {
            System.err.println("Erreur insert : " + e.getMessage());
        }
        return false;
    }

    public List<Reservation> findAll() {
        return execQuery("SELECT r.*, d.nom AS dest_nom FROM reservation r " +
                "LEFT JOIN destination d ON r.destination_id = d.id " +
                "ORDER BY r.date_reservation DESC", null, null);
    }

    public List<Reservation> findByEmail(String email) {
        return execQuery("SELECT r.*, d.nom AS dest_nom FROM reservation r " +
                "LEFT JOIN destination d ON r.destination_id = d.id " +
                "WHERE r.email = ? ORDER BY r.date_reservation DESC", email, null);
    }

    public List<Reservation> findByEmailAndStatut(String email, String statut) {
        return execQuery("SELECT r.*, d.nom AS dest_nom FROM reservation r " +
                "LEFT JOIN destination d ON r.destination_id = d.id " +
                "WHERE r.email = ? AND r.statut = ? ORDER BY r.date_reservation DESC",
                email, statut);
    }

    public Reservation findById(int id) {
        List<Reservation> list = execQuery(
                "SELECT r.*, d.nom AS dest_nom FROM reservation r " +
                        "LEFT JOIN destination d ON r.destination_id = d.id WHERE r.id=?",
                String.valueOf(id), null);
        return list.isEmpty() ? null : list.get(0);
    }

    public boolean update(Reservation r) {
        String sql = "UPDATE reservation SET terrain=?, difficulte=?, date_reservation=?, " +
                "participants=?, nom=?, email=?, telephone=? WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setString(1, r.getTypeTerrain());
            ps.setString(2, r.getDifficulte());
            ps.setDate(3, Date.valueOf(r.getDate()));
            ps.setInt(4, r.getNbParticipants());
            ps.setString(5, r.getNomClient());
            ps.setString(6, r.getEmail());
            ps.setString(7, r.getTelephone());
            ps.setInt(8, r.getId());
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur update : " + e.getMessage());
        }
        return false;
    }

    public boolean updateAsPending(Reservation r) {
        String sql = "UPDATE reservation SET terrain=?, difficulte=?, date_reservation=?, " +
                "participants=?, nom=?, email=?, telephone=?, statut=? WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setString(1, r.getTypeTerrain());
            ps.setString(2, r.getDifficulte());
            ps.setDate(3, Date.valueOf(r.getDate()));
            ps.setInt(4, r.getNbParticipants());
            ps.setString(5, r.getNomClient());
            ps.setString(6, r.getEmail());
            ps.setString(7, r.getTelephone());
            ps.setString(8, "en_attente");
            ps.setInt(9, r.getId());
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur updateAsPending : " + e.getMessage());
        }
        return false;
    }

    public boolean updateStatut(int id, String statut) {
        String sql = "UPDATE reservation SET statut=? WHERE id=?";
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            ps.setString(1, statut);
            ps.setInt(2, id);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur updateStatut : " + e.getMessage());
        }
        return false;
    }

    public boolean delete(int id) {
        try (PreparedStatement ps = conn.prepareStatement("DELETE FROM reservation WHERE id=?")) {
            ps.setInt(1, id);
            return ps.executeUpdate() > 0;
        } catch (SQLException e) {
            System.err.println("Erreur delete : " + e.getMessage());
        }
        return false;
    }

    private List<Reservation> execQuery(String sql, String p1, String p2) {
        List<Reservation> list = new ArrayList<>();
        try (PreparedStatement ps = conn.prepareStatement(sql)) {
            if (p1 != null)
                ps.setString(1, p1);
            if (p2 != null)
                ps.setString(2, p2);
            ResultSet rs = ps.executeQuery();
            while (rs.next())
                list.add(mapRow(rs));
        } catch (SQLException e) {
            System.err.println("Erreur query : " + e.getMessage());
        }
        return list;
    }

    private Reservation mapRow(ResultSet rs) throws SQLException {
        Reservation r = new Reservation();
        r.setId(rs.getInt("id"));
        r.setDestinationId(rs.getInt("destination_id"));
        r.setDestinationNom(rs.getString("dest_nom"));
        r.setDate(rs.getDate("date_reservation").toLocalDate());
        r.setNbParticipants(rs.getInt("participants"));
        r.setTypeTerrain(rs.getString("terrain"));
        r.setDifficulte(rs.getString("difficulte"));
        r.setNomClient(rs.getString("nom"));
        r.setEmail(rs.getString("email"));
        r.setTelephone(rs.getString("telephone"));
        r.setStatut(rs.getString("statut"));
        r.setUserId(rs.getInt("user_id"));
        return r;
    }
}
