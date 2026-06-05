package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Label;
import javafx.scene.control.TextField;
import javafx.stage.Stage;
import services.utilisateur.ServiceUser;

import java.io.IOException;
import java.sql.SQLException;

public class VerificationController {

    @FXML
    private Label lblEmail;
    @FXML
    private Label lblError;
    @FXML
    private TextField txtCode;

    private User pendingUser;

    public void setData(User user) {
        this.pendingUser = user;
        this.lblEmail.setText(user.getEmail());
    }

    @FXML
    void verifyCode(ActionEvent event) {
        String enteredCode = txtCode.getText().trim();
        if (pendingUser == null || pendingUser.getEmail() == null || pendingUser.getEmail().trim().isEmpty()) {
            lblError.setText("Session utilisateur invalide, recommencez l'inscription.");
            return;
        }

        if (enteredCode.isEmpty()) {
            lblError.setText("Veuillez entrer le code");
            return;
        }

        try {
            ServiceUser userService = new ServiceUser();
            if (userService.verifyEmailCode(pendingUser.getEmail(), enteredCode)) {
                Alert alert = new Alert(Alert.AlertType.INFORMATION);
                alert.setTitle("Felicitations");
                alert.setHeaderText(null);
                alert.setContentText("Email verifie. Vous pouvez maintenant vous connecter.");
                alert.showAndWait();

                User verifiedUser = userService.findByEmail(pendingUser.getEmail());
                loadScene("/gui/utilisateur/Login.fxml", "Connexion");
            } else {
                lblError.setText("Code incorrect ou expire.");
            }
        } catch (SQLException e) {
            lblError.setText("Erreur base de donnees : " + e.getMessage());
            e.printStackTrace();
        }
    }

    @FXML
    void resendCode(ActionEvent event) {
        if (pendingUser == null || pendingUser.getEmail() == null || pendingUser.getEmail().trim().isEmpty()) {
            lblError.setText("Session utilisateur invalide.");
            return;
        }
        try {
            ServiceUser userService = new ServiceUser();
            userService.generateAndSendVerificationCode(pendingUser.getEmail());
            lblError.setText("");
            new Alert(Alert.AlertType.INFORMATION, "Un nouveau code a ete envoye.").showAndWait();
        } catch (SQLException e) {
            lblError.setText("Erreur d'envoi : " + e.getMessage());
            e.printStackTrace();
        }
    }

    @FXML
    void backToRegister(ActionEvent event) {
        loadScene("/gui/utilisateur/Register.fxml", "Inscription");
    }

    private void loadFaceCaptureScene(User user) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/utilisateur/FaceCapture.fxml"));
            Parent root = loader.load();
            FaceCaptureController controller = loader.getController();
            controller.setPendingUser(user);

            Stage stage = (Stage) lblEmail.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle("Face ID Enrollment - TuniVoyage");
        } catch (IOException e) {
            lblError.setText("Erreur chargement Face ID.");
            e.printStackTrace();
        }
    }

    private void loadScene(String path, String title) {
        try {
            Stage stage = (Stage) lblEmail.getScene().getWindow();
            stage.setScene(new Scene(FXMLLoader.load(getClass().getResource(path))));
            stage.setTitle(title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }
}
