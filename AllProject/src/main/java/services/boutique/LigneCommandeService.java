package services.boutique;

import entities.boutique.LigneCommande;
import entities.boutique.Materiel;
import utils.MyDatabase;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class LigneCommandeService {

    private Connection connection;

    public LigneCommandeService() {
        try {
            connection = MyDatabase.getInstance().getConnection();
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    public List<LigneCommande> getByCommande(int idCommande) throws SQLException {
        List<LigneCommande> lignes = new ArrayList<>();
        String req = "SELECT lc.*, m.nom, m.image FROM ligne_commande lc " +
                "LEFT JOIN materiel m ON m.idMateriel = lc.idMateriel " +
                "WHERE lc.idCommande = ?";

        try (PreparedStatement ps = connection.prepareStatement(req)) {
            ps.setInt(1, idCommande);
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    LigneCommande ligne = new LigneCommande();
                    ligne.setIdLigne(rs.getInt("idLigne"));
                    ligne.setIdCommande(rs.getInt("idCommande"));
                    ligne.setIdMateriel(rs.getInt("idMateriel"));
                    ligne.setQuantite(rs.getInt("quantite"));
                    ligne.setPrixUnitaire(rs.getFloat("prixUnitaire"));
                    ligne.setSousTotal(rs.getFloat("sousTotal"));

                    Materiel m = new Materiel();
                    m.setIdMateriel(rs.getInt("idMateriel"));
                    m.setNom(rs.getString("nom"));
                    m.setImage(rs.getString("image"));
                    ligne.setMateriel(m);

                    lignes.add(ligne);
                }
            }
        }

        return lignes;
    }
}
