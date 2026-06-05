package controllers.boutique;

import entities.boutique.Commande;
import entities.boutique.Materiel;
import entities.boutique.Categorie;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.Label;
import javafx.application.Platform;
import javafx.stage.Stage;
import services.boutique.CommandeService;
import services.boutique.MaterielService;
import services.boutique.CategorieService;
import utils.UIAnimationUtil;

import java.net.URL;
import java.sql.SQLException;
import java.util.List;
import java.util.ResourceBundle;

public class BoutiqueDashboardController implements Initializable {

    @FXML
    private Label lblTotalProducts;
    @FXML
    private Label lblTotalCategories;
    @FXML
    private Label lblTotalOrders;
    @FXML
    private Label lblTotalRevenue;

    private final MaterielService materielService = new MaterielService();
    private final CategorieService categorieService = new CategorieService();
    private final CommandeService commandeService = new CommandeService();

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        refreshStats();
        Platform.runLater(() -> {
            if (lblTotalProducts != null && lblTotalProducts.getScene() != null) {
                Parent root = lblTotalProducts.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
    }

    private void refreshStats() {
        try {
            // Stats Materiels
            List<Materiel> materiels = materielService.read();
            lblTotalProducts.setText(String.valueOf(materiels.size()));

            // Stats Categories
            List<Categorie> categories = categorieService.getAllCategories();
            lblTotalCategories.setText(String.valueOf(categories.size()));

            // Stats Commandes & Revenu
            List<Commande> commandes = commandeService.getAllCommandes();
            lblTotalOrders.setText(String.valueOf(commandes.size()));

            double revenue = commandes.stream()
                    .filter(c -> "Validee".equalsIgnoreCase(c.getStatut()) || "Payee".equalsIgnoreCase(c.getStatut()))
                    .mapToDouble(Commande::getMontantTTC)
                    .sum();
            lblTotalRevenue.setText(String.format("%.2f DT", revenue));

        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    @FXML
    private void goToMateriels() {
        navigate("/gui/boutique/materiel_admin.fxml", "Gestion Boutique - Inventaire");
    }

    @FXML
    private void goToCategories() {
        navigate("/gui/boutique/categorie_admin.fxml", "Gestion Boutique - Catégories");
    }

    @FXML
    private void goToCommandes() {
        navigate("/gui/boutique/commande_admin.fxml", "Gestion Boutique - Commandes");
    }

    @FXML
    private void handleBackToMain() {
        navigate("/gui/AdminMainDashboard.fxml", "TuniVoyage - Administration");
    }

    private void navigate(String fxmlPath, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxmlPath));
            Stage stage = (Stage) lblTotalProducts.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle(title);
            UIAnimationUtil.applyGlobalAnimations(root);
            UIAnimationUtil.playPageEntrance(root);
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
