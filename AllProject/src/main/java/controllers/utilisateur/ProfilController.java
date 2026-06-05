package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.fxml.FXML;
import javafx.scene.control.Label;
import javafx.scene.control.TableColumn;
import javafx.scene.control.TableView;
import javafx.scene.control.TextField;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import services.FileStorageService;
import services.utilisateur.ServiceUser;

import java.io.File;
import java.sql.SQLException;

public class ProfilController {
    @FXML
    private javafx.scene.layout.BorderPane rootPane;
    @FXML
    private Label lblUsername, lblEmail, lblRole, lblPhotoName, lblStatus;
    @FXML
    private TextField txtUsername, txtEmail;
    @FXML
    private ImageView imgProfile;
    @FXML
    private TableView<?> tblReservations;
    @FXML
    private TableColumn<?, ?> colDestination, colDate, colParticipants, colStatut;

    private User userAffiche;
    private File selectedPhoto;

    @FXML
    public void initialize() {
        if (rootPane != null) {
            controllers.NavbarController.injectNavbar(rootPane, "profil");
        }
        if (userAffiche == null) {
            userAffiche = ServiceUser.getCurrentUser();
            refreshView();
        }
    }

    public void setUser(User user) {
        this.userAffiche = user;
        refreshView();
    }

    private void refreshView() {
        if (userAffiche == null || lblUsername == null) {
            return;
        }
        lblUsername.setText(userAffiche.getUsername() == null ? "Utilisateur" : userAffiche.getUsername());
        lblEmail.setText(userAffiche.getEmail() == null ? "" : userAffiche.getEmail());
        lblRole.setText(userAffiche.isAdmin() ? "Admin" : "Client");
        txtUsername.setText(userAffiche.getUsername() == null ? "" : userAffiche.getUsername());
        txtEmail.setText(userAffiche.getEmail() == null ? "" : userAffiche.getEmail());

        String uri = FileStorageService.toAccessibleUri(userAffiche.getProfilePicture());
        if (uri != null && !uri.trim().isEmpty()) {
            try {
                imgProfile.setImage(new Image(uri, true));
            } catch (Exception ignored) {
                imgProfile.setImage(null);
            }
        } else {
            imgProfile.setImage(null);
        }
    }

    @FXML
    void choosePhoto() {
        FileChooser chooser = new FileChooser();
        chooser.setTitle("Choisir une photo de profil");
        chooser.getExtensionFilters().add(
                new FileChooser.ExtensionFilter("Images", "*.png", "*.jpg", "*.jpeg", "*.webp")
        );
        Stage stage = (Stage) rootPane.getScene().getWindow();
        File file = chooser.showOpenDialog(stage);
        if (file != null) {
            selectedPhoto = file;
            lblPhotoName.setText(file.getName());
        }
    }

    @FXML
    void saveProfile() {
        if (userAffiche == null) {
            return;
        }
        String username = txtUsername.getText() == null ? "" : txtUsername.getText().trim();
        if (username.isEmpty()) {
            lblStatus.setStyle("-fx-text-fill: #c62828; -fx-font-weight: 700;");
            lblStatus.setText("Nom utilisateur requis.");
            return;
        }

        try {
            ServiceUser svc = new ServiceUser();
            User dbUser = svc.findByEmail(userAffiche.getEmail());
            if (dbUser == null) {
                lblStatus.setStyle("-fx-text-fill: #c62828; -fx-font-weight: 700;");
                lblStatus.setText("Utilisateur introuvable en base.");
                return;
            }

            dbUser.setUsername(username);
            if (selectedPhoto != null) {
                String storedPath = FileStorageService.storeFile(selectedPhoto, FileStorageService.PROFILES_DIR);
                dbUser.setProfilePicture(storedPath);
            }

            svc.modifier(dbUser);
            ServiceUser.setCurrentUser(dbUser);
            userAffiche = dbUser;
            refreshView();
            lblStatus.setStyle("-fx-text-fill: #2e6b2f; -fx-font-weight: 700;");
            lblStatus.setText("Profil mis a jour avec succes.");
        } catch (SQLException e) {
            lblStatus.setStyle("-fx-text-fill: #c62828; -fx-font-weight: 700;");
            lblStatus.setText("Erreur SQL: " + e.getMessage());
        } catch (Exception e) {
            lblStatus.setStyle("-fx-text-fill: #c62828; -fx-font-weight: 700;");
            lblStatus.setText("Erreur: " + e.getMessage());
        }
    }
}
