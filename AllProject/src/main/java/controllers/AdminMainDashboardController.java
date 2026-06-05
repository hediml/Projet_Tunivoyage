package controllers;

import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.control.Alert;
import javafx.scene.input.MouseEvent;
import javafx.stage.Stage;
import javafx.stage.Window;
import services.utilisateur.ServiceUser;
import utils.SceneNavigator;
import java.io.IOException;

public class AdminMainDashboardController {

    @FXML
    void goToPosts(ActionEvent event) {
        loadScene("/gui/forum/AdminPostsDashboard.fxml", "Gestion des Posts");
    }

    @FXML
    void goToPostsMouse(MouseEvent event) {
        loadScene("/gui/forum/AdminPostsDashboard.fxml", "Gestion des Posts");
    }

    @FXML
    void goToUsers(ActionEvent event) {
        loadScene("/gui/utilisateur/AdminUsersDashboard.fxml", "Gestion des Utilisateurs");
    }

    @FXML
    void goToUsersMouse(MouseEvent event) {
        loadScene("/gui/utilisateur/AdminUsersDashboard.fxml", "Gestion des Utilisateurs");
    }

    @FXML
    private javafx.scene.layout.BorderPane rootPane;

    @FXML
    public void initialize() {
        if (rootPane != null) {
            controllers.NavbarController.injectNavbar(rootPane, "admin");
        }
    }

    @FXML
    void handleNotImplemented(ActionEvent event) {
        Alert alert = new Alert(Alert.AlertType.INFORMATION);
        alert.setTitle("Information");
        alert.setHeaderText(null);
        alert.setContentText("Cette fonctionnalité n'est pas encore implémentée.");
        alert.showAndWait();
    }

    @FXML
    void goToDestinations(ActionEvent event) {
        loadScene("/gui/destination/list_destinations.fxml", "Gestion Destinations");
    }

    @FXML
    void goToDestinationsMouse(MouseEvent event) {
        loadScene("/gui/destination/list_destinations.fxml", "Gestion Destinations");
    }

    @FXML
    void goToReservations(ActionEvent event) {
        loadScene("/gui/reservation/mes_reservations.fxml", "Gestion Réservations");
    }

    @FXML
    void goToReclamations(ActionEvent event) {
        loadScene("/gui/reclamation/admin_reclamations.fxml", "Gestion Réclamations");
    }

    @FXML
    void goToStats(ActionEvent event) {
        loadScene("/gui/admin_stats.fxml", "Statistiques Globales");
    }

    @FXML
    void goToStatsMouse(MouseEvent event) {
        loadScene("/gui/admin_stats.fxml", "Statistiques Globales");
    }

    @FXML
    void goToBoutique(ActionEvent event) {
        loadScene("/gui/boutique/boutique_dashboard.fxml", "TuniVoyage - Dashboard Boutique");
    }

    @FXML
    void goToBoutiqueMouse(MouseEvent event) {
        loadScene("/gui/boutique/boutique_dashboard.fxml", "TuniVoyage - Dashboard Boutique");
    }

    private void loadScene(String fxmlPath, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxmlPath));
            // Get the stage using the list of open windows
            Stage stage = Window.getWindows().stream()
                    .filter(window -> window instanceof Stage && window.isShowing())
                    .map(window -> (Stage) window)
                    .findFirst()
                    .orElse(null);

            if (stage != null) {
                SceneNavigator.navigate(stage, root, title);
            }
        } catch (IOException e) {
            e.printStackTrace();
            Alert alert = new Alert(Alert.AlertType.ERROR);
            alert.setTitle("Erreur");
            alert.setHeaderText("Erreur de chargement");
            alert.setContentText("Impossible de charger la page: " + fxmlPath);
            alert.showAndWait();
        }
    }
}
