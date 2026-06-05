package controllers.boutique;

import controllers.NavbarController;
import utils.UIAnimationUtil;
import javafx.scene.layout.BorderPane;
import entities.boutique.Commande;
import entities.boutique.LigneCommande;
import javafx.animation.ScaleTransition;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Label;
import javafx.stage.Stage;
import javafx.util.Duration;

import java.net.URL;
import java.time.format.DateTimeFormatter;
import java.util.List;
import java.util.ResourceBundle;
import java.util.stream.Collectors;

public class ClientOrderConfirmationController implements Initializable {

    @FXML
    private Label successIconLabel;
    @FXML
    private Label referenceLabel;
    @FXML
    private Label dateLabel;
    @FXML
    private Label statusLabel;
    @FXML
    private Label clientLabel;
    @FXML
    private Label totalLabel;
    @FXML
    private Label linesLabel;

    @FXML
    private BorderPane rootPane;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        if (rootPane != null) {
            NavbarController.injectNavbar(rootPane, "boutique");
        }
        Commande commande = ClientOrderSession.getLastCommande();
        List<LigneCommande> lignes = ClientOrderSession.getLastLignes();

        if (commande == null) {
            referenceLabel.setText("Aucune commande active");
            return;
        }

        referenceLabel.setText(commande.getReference());
        dateLabel.setText(commande.getDateCommande() == null ? "-"
                : DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm").format(commande.getDateCommande()));
        statusLabel.setText(commande.getStatut());
        clientLabel.setText(commande.getPrenom() + " " + commande.getNom() + " - CIN: " + commande.getCin());
        totalLabel.setText(String.format("%.2f DT", commande.getMontantTTC()));

        String recap = lignes.stream()
                .map(l -> {
                    String nom = l.getMateriel() != null ? l.getMateriel().getNom()
                            : ("Materiel #" + l.getIdMateriel());
                    return "- " + nom + " x" + l.getQuantite() + " = " + String.format("%.2f DT", l.getSousTotal());
                })
                .collect(Collectors.joining("\n"));
        linesLabel.setText(recap);

        ScaleTransition pulse = new ScaleTransition(Duration.millis(600), successIconLabel);
        pulse.setFromX(0.9);
        pulse.setFromY(0.9);
        pulse.setToX(1.08);
        pulse.setToY(1.08);
        pulse.setCycleCount(4);
        pulse.setAutoReverse(true);
        pulse.play();

        if (successIconLabel != null && successIconLabel.getScene() != null) {
            UIAnimationUtil.applyGlobalAnimations(successIconLabel.getScene().getRoot());
        } else {
            UIAnimationUtil.applyGlobalAnimations(successIconLabel.getParent());
        }
        UIAnimationUtil.playPageEntrance(successIconLabel.getParent());
    }

    @FXML
    private void handleBackShop() {
        navigate("/gui/boutique/client_shop.fxml", "TuniVoyage - Boutique");
    }

    @FXML
    private void handleOrderHistory() {
        navigate("/gui/boutique/client_order_history.fxml", "TuniVoyage - Historique commandes");
    }

    private void navigate(String fxmlPath, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxmlPath));
            Stage stage = (Stage) successIconLabel.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);
            URL css = getClass().getResource("/css/eco-horizon.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }
            stage.setScene(scene);
            stage.setTitle(title);
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
