package controllers;

import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Label;
import javafx.scene.control.PasswordField;
import javafx.scene.control.TextField;
import javafx.stage.Stage;

import java.net.URL;

public class LoginController {

    @FXML private TextField emailField;
    @FXML private PasswordField passwordField;
    @FXML private Label errorLabel;

    @FXML
    private void handleLogin() {
        String email = emailField == null || emailField.getText() == null ? "" : emailField.getText().trim();
        String password = passwordField == null || passwordField.getText() == null ? "" : passwordField.getText();

        if ("admin".equals(email) && "admin".equals(password)) {
            loadBackOffice();
            return;
        }

        if ("client".equals(email) && "client".equals(password)) {
            loadFrontOffice();
            return;
        }

        showError("Identifiants incorrects");
        if (emailField != null) {
            emailField.clear();
            emailField.requestFocus();
        }
        if (passwordField != null) {
            passwordField.clear();
        }
    }

    private void loadBackOffice() {
        try {
            URL fxml = getClass().getResource("/Boutique/materiel.fxml");
            if (fxml == null) {
                showError("FXML introuvable: /Boutique/materiel.fxml");
                return;
            }

            Parent root = FXMLLoader.load(fxml);
            Stage stage = (Stage) emailField.getScene().getWindow();
            Scene scene = stage.getScene();

            if (scene == null) {
                stage.setScene(new Scene(root, 1300, 850));
            } else {
                scene.setRoot(root);
            }

            stage.setTitle("TuniVoyage - Back Office Materiel");
        } catch (Exception e) {
            String details = e.getMessage();
            if ((details == null || details.isBlank()) && e.getCause() != null) {
                details = e.getCause().getMessage();
            }
            showError("Erreur chargement back-office: " + (details == null ? e.getClass().getSimpleName() : details));
        }
    }

    private void loadFrontOffice() {
        try {
            URL fxml = getClass().getResource("/client/client_shop.fxml");
            if (fxml == null) {
                showError("FXML introuvable: /client/client_shop.fxml");
                return;
            }

            Parent root = FXMLLoader.load(fxml);
            Stage stage = (Stage) emailField.getScene().getWindow();
            stage.setScene(new Scene(root, 1300, 800));
            stage.setTitle("TuniVoyage Boutique - Materiel de Voyage");
        } catch (Exception e) {
            String details = e.getMessage();
            if ((details == null || details.isBlank()) && e.getCause() != null) {
                details = e.getCause().getMessage();
            }
            showError("Erreur chargement boutique: " + (details == null ? e.getClass().getSimpleName() : details));
        }
    }

    private void showError(String msg) {
        if (errorLabel != null) {
            errorLabel.setText(msg);
            errorLabel.setStyle("-fx-text-fill: red;");
        }
    }
}
