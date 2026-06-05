package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Label;
import javafx.scene.control.PasswordField;
import javafx.scene.control.TextField;
import javafx.stage.Stage;
import services.utilisateur.ServiceUser;
import utils.MyDatabase;
import utils.SceneNavigator;

import java.io.IOException;
import java.sql.SQLException;

public class LoginController {
    @FXML
    private TextField txtEmail;
    @FXML
    private PasswordField txtPassword;
    @FXML
    private Label lblError;

    private String redirectAfterLogin = null;

    public void setRedirectAfterLogin(String redirect) {
        this.redirectAfterLogin = redirect;
    }

    @FXML
    void login(ActionEvent event) {
        String email = txtEmail.getText().trim();
        String pwd = txtPassword.getText();

        if (email.isEmpty() || pwd.isEmpty()) {
            lblError.setText("Remplissez tous les champs");
            return;
        }
        if (!MyDatabase.getInstance().isConnected()) {
            lblError.setText("Base de donnees non disponible");
            return;
        }

        try {
            ServiceUser svc = new ServiceUser();
            User u = svc.authenticate(email, pwd);
            if (u != null) {


                String target;
                if (redirectAfterLogin != null) {
                    target = redirectAfterLogin;
                } else if (u.isAdmin()) {
                    target = "/gui/AdminMainDashboard.fxml";
                } else {
                    target = "/gui/Accueil.fxml";
                }

                String title = u.isAdmin() ? "Tableau de bord Admin - TuniVoyage" : "TuniVoyage";
                loadScene(target, title);
            } else {
                lblError.setText("Email ou mot de passe incorrect");
            }
        } catch (SQLException e) {
            lblError.setText("Erreur: " + e.getMessage());
            e.printStackTrace();
        }
    }

    private void loadVerificationScene(User user) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/utilisateur/VerificationCode.fxml"));
            Parent root = loader.load();

            VerificationController controller = loader.getController();
            controller.setData(user);

            Stage stage = (Stage) txtEmail.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "Verification de l'email - TuniVoyage");
        } catch (IOException e) {
            e.printStackTrace();
            lblError.setText("Erreur interface de verification");
        }
    }

    @FXML
    void openRegister(ActionEvent e) {
        loadScene("/gui/utilisateur/Register.fxml", "Inscription");
    }



    private void loadScene(String path, String title) {
        try {
            java.net.URL url = getClass().getResource(path);
            if (url == null) {
                lblError.setText("Page non trouvee: " + path);
                return;
            }
            Stage stage = (Stage) txtEmail.getScene().getWindow();
            SceneNavigator.navigate(stage, FXMLLoader.load(url), title);
        } catch (IOException e) {
            lblError.setText("Erreur de chargement: " + e.getMessage());
            e.printStackTrace();
        }
    }

    @FXML
    private javafx.scene.layout.BorderPane rootPane;

    @FXML
    public void initialize() {
        if (rootPane != null) {
            controllers.NavbarController.injectNavbar(rootPane, "login");
        }
        Platform.runLater(() -> {
            if (!MyDatabase.getInstance().isConnected()) {
                lblError.setText("Base locale indisponible. Verifiez le dossier data et la configuration.");
            }
        });
        txtPassword.setOnAction(this::login);
    }
}
