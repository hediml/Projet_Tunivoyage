package controllers;

import controllers.utilisateur.LoginController;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import services.utilisateur.ServiceUser;
import entities.utilisateur.User;
import controllers.utilisateur.LoginController;
import java.io.IOException;

public class AccueilController {
    @FXML
    private javafx.scene.layout.BorderPane mainContainer;
    @FXML
    private Label welcomeLabel;
    @FXML
    private ImageView bannerImage;

    @FXML
    public void initialize() {
        if (mainContainer != null) {
            controllers.NavbarController.injectNavbar(mainContainer, "accueil");
        }
        updateUI();
    }

    private void updateUI() {
        User current = ServiceUser.getCurrentUser();
        if (current != null) {
            if (welcomeLabel != null) {
                welcomeLabel.setText("Bienvenue " + current.getUsername() + " ! Explorez l'écotourisme tunisien.");
            }
        } else {
            if (welcomeLabel != null) {
                welcomeLabel.setText("Découvrez la Tunisie comme jamais auparavant. Ecotourisme, randonnées et séjours immersifs.");
            }
        }
    }


    @FXML
    void openForum(ActionEvent event) {
        if (ServiceUser.getCurrentUser() == null)
            openLoginWithRedirect("/gui/forum/Forum.fxml");
        else
            loadScene("/gui/forum/Forum.fxml", "Forum TuniVoyage");
    }

    @FXML
    void openChatbot(ActionEvent event) {
        loadScene("/gui/forum/Chatbot.fxml", "Assistant IA - TuniVoyage");
    }

    @FXML
    void openMessages(ActionEvent event) {
        if (ServiceUser.getCurrentUser() == null)
            openLoginWithRedirect("/gui/forum/MessagerieListe.fxml");
        else
            loadScene("/gui/forum/MessagerieListe.fxml", "Messagerie");
    }

    @FXML
    void openShop(ActionEvent event) {
        loadScene("/gui/boutique/client_shop.fxml", "Boutique TuniVoyage");
    }

    @FXML
    void openDestinations(ActionEvent event) {
        if (ServiceUser.getCurrentUser() == null)
            openLoginWithRedirect("/gui/destination/list_destinations.fxml");
        else
            loadScene("/gui/destination/list_destinations.fxml", "Destinations TuniVoyage");
    }

    @FXML
    void openReservations(ActionEvent event) {
        if (ServiceUser.getCurrentUser() == null)
            openLoginWithRedirect("/gui/reservation/mes_reservations.fxml");
        else
            loadScene("/gui/reservation/mes_reservations.fxml", "Mes Réservations");
    }

    @FXML
    void openReclamations(ActionEvent event) {
        if (ServiceUser.getCurrentUser() == null)
            openLoginWithRedirect("/gui/reclamation/mes_reclamations.fxml");
        else
            loadScene("/gui/reclamation/mes_reclamations.fxml", "Mes Réclamations");
    }

    private void showComingSoon(String feature) {
        javafx.scene.control.Alert alert = new javafx.scene.control.Alert(
                javafx.scene.control.Alert.AlertType.INFORMATION);
        alert.setTitle("TuniVoyage - " + feature);
        alert.setHeaderText("Bientôt disponible !");
        alert.setContentText("La fonctionnalité " + feature + " arrive très prochainement sur votre application.");
        alert.showAndWait();
    }

    @FXML
    void openLogin(ActionEvent event) {
        loadScene("/gui/utilisateur/Login.fxml", "Connexion");
    }

    @FXML
    void logout(ActionEvent event) {
        ServiceUser.logout();
        updateUI();
    }

    @FXML
    void openDashboard(ActionEvent event) {
        if (ServiceUser.getCurrentUser() != null && ServiceUser.getCurrentUser().isAdmin()) {
            loadScene("/gui/AdminMainDashboard.fxml", "Tableau de bord Admin");
        } else {
            loadScene("/gui/utilisateur/Login.fxml", "Connexion");
        }
    }

    private void openLoginWithRedirect(String redirectTo) {
        try {
            java.net.URL loginUrl = getClass().getResource("/gui/utilisateur/Login.fxml");
            if (loginUrl == null) {
                throw new IOException("FXML introuvable: /gui/utilisateur/Login.fxml");
            }
            FXMLLoader loader = new FXMLLoader(loginUrl);
            Parent root = loader.load();
            LoginController controller = loader.getController();
            controller.setRedirectAfterLogin(redirectTo);
            Stage stage = (Stage) mainContainer.getScene().getWindow();
            stage.setScene(new Scene(root));
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    private void loadScene(String fxmlPath, String title) {
        try {
            java.net.URL pageUrl = getClass().getResource(fxmlPath);
            if (pageUrl == null) {
                throw new IOException("FXML introuvable: " + fxmlPath);
            }
            Parent root = FXMLLoader.load(pageUrl);
            Stage stage = (Stage) mainContainer.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle(title);
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
