package services.boutique;

import entities.boutique.Categorie;
import utils.MyDatabase;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class CategorieService {

    private Connection connection;

    public CategorieService() {
        try {
            connection = MyDatabase.getInstance().getConnection();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    public void ajouter(Categorie categorie) throws SQLException {
        String req = "INSERT INTO categorie (service) VALUES (?)";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, categorie.getService());
        ps.executeUpdate();
    }

    public void update(Categorie categorie) throws SQLException {
        String req = "UPDATE categorie SET service=? WHERE idCategorie=?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, categorie.getService());
        ps.setInt(2, categorie.getIdCategorie());
        ps.executeUpdate();
    }

    public void supprimer(int id) throws SQLException {
        // D'abord mettre à jour les matériels pour enlever la référence
        String updateMateriel = "UPDATE materiel SET idCategorie = NULL WHERE idCategorie = ?";
        PreparedStatement ps1 = connection.prepareStatement(updateMateriel);
        ps1.setInt(1, id);
        ps1.executeUpdate();

        // Puis supprimer la catégorie
        String req = "DELETE FROM categorie WHERE idCategorie=?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ps.executeUpdate();
    }

    public List<Categorie> getAllCategories() throws SQLException {
        List<Categorie> categories = new ArrayList<>();
        String req = "SELECT * FROM categorie ORDER BY service";
        Statement st = connection.createStatement();
        ResultSet rs = st.executeQuery(req);

        while (rs.next()) {
            Categorie c = new Categorie();
            c.setIdCategorie(rs.getInt("idCategorie"));
            c.setService(rs.getString("service"));
            categories.add(c);
        }
        return categories;
    }

    public Categorie getById(int id) throws SQLException {
        String req = "SELECT * FROM categorie WHERE idCategorie=?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            Categorie c = new Categorie();
            c.setIdCategorie(rs.getInt("idCategorie"));
            c.setService(rs.getString("service"));
            return c;
        }
        return null;
    }
}
