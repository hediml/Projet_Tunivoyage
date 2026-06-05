package services.boutique;

import entities.boutique.Categorie;
import entities.boutique.Materiel;
import utils.MyDatabase;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class MaterielService {

    private Connection connection;

    public MaterielService() {
        try {
            connection = MyDatabase.getInstance().getConnection();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    // Ajouter un matériel
    public void ajouter(Materiel materiel) throws SQLException {
        String req = "INSERT INTO materiel (nom, description, prix, image, quantite, idCategorie, idUser) " +
                "VALUES (?, ?, ?, ?, ?, ?, ?)";
        PreparedStatement ps = connection.prepareStatement(req, Statement.RETURN_GENERATED_KEYS);
        ps.setString(1, materiel.getNom());
        ps.setString(2, materiel.getDescription());
        ps.setFloat(3, materiel.getPrix());
        ps.setString(4, materiel.getImage());
        ps.setInt(5, materiel.getQuantite());
        ps.setInt(6, materiel.getIdCategorie());
        ps.setInt(7, materiel.getIdUser());
        ps.executeUpdate();

        ResultSet rs = ps.getGeneratedKeys();
        if (rs.next()) {
            materiel.setIdMateriel(rs.getInt(1));
        }
    }

    // Modifier un matériel
    public void update(Materiel materiel) throws SQLException {
        String req = "UPDATE materiel SET nom=?, description=?, prix=?, image=?, " +
                "quantite=?, idCategorie=?, idUser=? WHERE idMateriel=?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, materiel.getNom());
        ps.setString(2, materiel.getDescription());
        ps.setFloat(3, materiel.getPrix());
        ps.setString(4, materiel.getImage());
        ps.setInt(5, materiel.getQuantite());
        ps.setInt(6, materiel.getIdCategorie());
        ps.setInt(7, materiel.getIdUser());
        ps.setInt(8, materiel.getIdMateriel());
        ps.executeUpdate();
    }

    // Supprimer un matériel
    public void supprimer(int id) throws SQLException {
        String req = "DELETE FROM materiel WHERE idMateriel=?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ps.executeUpdate();
    }

    // Récupérer tous les matériels (sans jointure)
    public List<Materiel> read() throws SQLException {
        List<Materiel> materiels = new ArrayList<>();
        String req = "SELECT * FROM materiel";
        Statement st = connection.createStatement();
        ResultSet rs = st.executeQuery(req);

        while (rs.next()) {
            Materiel m = new Materiel();
            m.setIdMateriel(rs.getInt("idMateriel"));
            m.setNom(rs.getString("nom"));
            m.setDescription(rs.getString("description"));
            m.setPrix(rs.getFloat("prix"));
            m.setImage(rs.getString("image"));
            m.setQuantite(rs.getInt("quantite"));
            m.setIdCategorie(rs.getInt("idCategorie"));
            m.setIdUser(rs.getInt("idUser"));
            materiels.add(m);
        }
        return materiels;
    }

    // Récupérer tous les matériels AVEC leur catégorie (JOINTURE)
    public List<Materiel> getAllWithCategorie() throws SQLException {
        List<Materiel> materiels = new ArrayList<>();
        String req = "SELECT m.*, c.idCategorie as cat_id, c.service as cat_service " +
                "FROM materiel m " +
                "LEFT JOIN categorie c ON m.idCategorie = c.idCategorie " +
                "ORDER BY m.idMateriel DESC";

        PreparedStatement ps = connection.prepareStatement(req);
        ResultSet rs = ps.executeQuery();

        while (rs.next()) {
            Materiel m = new Materiel();
            m.setIdMateriel(rs.getInt("idMateriel"));
            m.setNom(rs.getString("nom"));
            m.setDescription(rs.getString("description"));
            m.setPrix(rs.getFloat("prix"));
            m.setImage(rs.getString("image"));
            m.setQuantite(rs.getInt("quantite"));
            m.setIdCategorie(rs.getInt("idCategorie"));
            m.setIdUser(rs.getInt("idUser"));

            // Créer et attacher la catégorie
            Categorie c = new Categorie();
            c.setIdCategorie(rs.getInt("cat_id"));
            c.setService(rs.getString("cat_service"));
            m.setCategorie(c);

            materiels.add(m);
        }
        return materiels;
    }

    // Récupérer les matériels par catégorie
    public List<Materiel> getByCategorie(int idCategorie) throws SQLException {
        List<Materiel> materiels = new ArrayList<>();
        String req = "SELECT * FROM materiel WHERE idCategorie = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, idCategorie);
        ResultSet rs = ps.executeQuery();

        while (rs.next()) {
            Materiel m = new Materiel();
            m.setIdMateriel(rs.getInt("idMateriel"));
            m.setNom(rs.getString("nom"));
            m.setDescription(rs.getString("description"));
            m.setPrix(rs.getFloat("prix"));
            m.setImage(rs.getString("image"));
            m.setQuantite(rs.getInt("quantite"));
            m.setIdCategorie(rs.getInt("idCategorie"));
            m.setIdUser(rs.getInt("idUser"));
            materiels.add(m);
        }
        return materiels;
    }
}
