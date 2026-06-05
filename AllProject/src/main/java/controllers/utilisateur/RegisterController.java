package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Insets;
import javafx.geometry.Pos;
import javafx.scene.Scene;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.control.PasswordField;
import javafx.scene.control.TextField;
import javafx.scene.image.ImageView;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.VBox;
import javafx.stage.Modality;
import javafx.stage.Stage;
import nu.pattern.OpenCV;
import org.opencv.core.Mat;
import org.opencv.core.MatOfByte;
import org.opencv.videoio.VideoCapture;
import org.opencv.videoio.Videoio;
import org.opencv.imgcodecs.Imgcodecs;
import services.FileStorageService;
import services.utilisateur.ServiceUser;
import utils.SceneNavigator;

import java.io.ByteArrayInputStream;
import java.io.File;
import java.io.IOException;
import java.nio.file.Files;
import java.sql.SQLException;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;

public class RegisterController {
    private static volatile boolean opencvLoaded = false;
    @FXML
    private TextField txtUsername, txtEmail;
    @FXML
    private PasswordField txtPassword, txtConfirmPassword;
    @FXML
    private Label lblError;
    @FXML
    private Label lblPhotoPath;
    @FXML
    private BorderPane rootPane;

    private File selectedProfilePhoto;

    private Stage cameraStage;
    private VideoCapture camera;
    private ScheduledExecutorService cameraExecutor;
    private Mat latestFrame;
    private File capturedTempPhoto;

    @FXML
    public void initialize() {
        if (rootPane != null) {
            controllers.NavbarController.injectNavbar(rootPane, "login");
        }
    }

    @FXML
    void register(ActionEvent event) {
        String user = txtUsername.getText().trim();
        String email = txtEmail.getText().trim();
        String pwd = txtPassword.getText();
        String confirm = txtConfirmPassword.getText();

        if (user.isEmpty() || email.isEmpty() || pwd.isEmpty()) {
            lblError.setText("Remplissez tous les champs");
            return;
        }
        if (!pwd.equals(confirm)) {
            lblError.setText("Mots de passe differents");
            return;
        }
        if (!email.matches("^[A-Za-z0-9+_.-]+@(.+)$")) {
            lblError.setText("Email invalide");
            return;
        }
        if (!email.toLowerCase().endsWith("@gmail.com")) {
            lblError.setText("Email invalide: utilisez un email @gmail.com");
            return;
        }
        if (selectedProfilePhoto == null) {
            lblError.setText("Prenez une photo de profil");
            return;
        }

        try {
            ServiceUser svc = new ServiceUser();
            if (svc.emailExists(email)) {
                lblError.setText("Email deja utilise");
                return;
            }

            User newUser = new User(user, email, pwd);
            String storedPhotoPath = FileStorageService.storeFile(selectedProfilePhoto, FileStorageService.PROFILES_DIR);
            newUser.setProfilePicture(storedPhotoPath);
            svc.ajouter(newUser);

            loadScene("/gui/utilisateur/Login.fxml", "Connexion");
        } catch (SQLException e) {
            lblError.setText("Erreur: " + e.getMessage());
            e.printStackTrace();
        } catch (IOException e) {
            lblError.setText("Erreur sauvegarde photo: " + e.getMessage());
            e.printStackTrace();
        }
    }

    @FXML
    void chooseProfilePhoto(ActionEvent event) {
        openCameraDialog();
    }

    @FXML
    void backToLogin(ActionEvent event) {
        loadScene("/gui/utilisateur/Login.fxml", "Connexion");
    }

    private void openCameraDialog() {
        if (cameraStage != null && cameraStage.isShowing()) {
            cameraStage.toFront();
            return;
        }

        ImageView cameraView = new ImageView();
        cameraView.setFitWidth(520);
        cameraView.setFitHeight(360);
        cameraView.setPreserveRatio(true);
        cameraView.setStyle("-fx-background-color:#000000; -fx-border-color:#2e7d32; -fx-border-width:2;");

        Label status = new Label("Camera prete");
        status.setStyle("-fx-text-fill:#1b5e20; -fx-font-weight:bold;");

        Button btnCapture = new Button("Capturer");
        Button btnUse = new Button("Utiliser cette photo");
        Button btnCancel = new Button("Annuler");
        btnUse.setDisable(true);

        btnCapture.setOnAction(e -> {
            if (latestFrame == null || latestFrame.empty()) {
                status.setText("Aucune image detectee");
                return;
            }
            try {
                File tmp = Files.createTempFile("tv_profile_", ".jpg").toFile();
                Imgcodecs.imwrite(tmp.getAbsolutePath(), latestFrame);
                capturedTempPhoto = tmp;
                status.setText("Photo capturee");
                btnUse.setDisable(false);
            } catch (IOException ex) {
                status.setText("Erreur capture: " + ex.getMessage());
            }
        });

        btnUse.setOnAction(e -> {
            if (capturedTempPhoto != null && capturedTempPhoto.exists()) {
                selectedProfilePhoto = capturedTempPhoto;
                lblPhotoPath.setText(capturedTempPhoto.getName());
                closeCameraDialog();
            }
        });

        btnCancel.setOnAction(e -> closeCameraDialog());

        HBox actions = new HBox(10, btnCapture, btnUse, btnCancel);
        actions.setAlignment(Pos.CENTER);

        VBox container = new VBox(12, cameraView, status, actions);
        container.setPadding(new Insets(12));
        container.setAlignment(Pos.CENTER);
        container.setStyle("-fx-background-color:#e8f5e9;");

        cameraStage = new Stage();
        cameraStage.initModality(Modality.APPLICATION_MODAL);
        cameraStage.initOwner((Stage) txtUsername.getScene().getWindow());
        cameraStage.setTitle("Prendre une photo de profil");
        cameraStage.setScene(new Scene(container));
        cameraStage.setOnCloseRequest(e -> closeCameraDialog());

        startCameraStream(cameraView, status);
        cameraStage.showAndWait();
    }

    private void startCameraStream(ImageView cameraView, Label status) {
        stopCameraStream();
        if (!ensureOpenCvLoaded(status)) {
            return;
        }

        try {
            camera = new VideoCapture();
        } catch (UnsatisfiedLinkError e) {
            status.setText("OpenCV natif introuvable: " + e.getMessage());
            return;
        }
        latestFrame = new Mat();

        boolean opened = camera.open(0, Videoio.CAP_DSHOW);
        if (!opened) {
            opened = camera.open(0, Videoio.CAP_MSMF);
        }
        if (!opened) {
            status.setText("Impossible d'ouvrir la camera");
            return;
        }

        cameraExecutor = Executors.newSingleThreadScheduledExecutor();
        cameraExecutor.scheduleAtFixedRate(() -> {
            if (camera == null || !camera.isOpened()) {
                return;
            }
            Mat frame = new Mat();
            if (!camera.read(frame) || frame.empty()) {
                return;
            }
            latestFrame = frame.clone();
            Platform.runLater(() -> cameraView.setImage(matToImage(frame)));
        }, 0, 33, TimeUnit.MILLISECONDS);
    }

    private boolean ensureOpenCvLoaded(Label status) {
        if (opencvLoaded) {
            return true;
        }
        try {
            OpenCV.loadLocally();
            opencvLoaded = true;
            return true;
        } catch (Throwable t) {
            status.setText("Impossible de charger OpenCV");
            return false;
        }
    }

    private void stopCameraStream() {
        if (cameraExecutor != null) {
            cameraExecutor.shutdownNow();
            cameraExecutor = null;
        }
        if (camera != null && camera.isOpened()) {
            camera.release();
        }
    }

    private void closeCameraDialog() {
        stopCameraStream();
        if (cameraStage != null) {
            Stage s = cameraStage;
            cameraStage = null;
            s.close();
        }
    }

    private void loadScene(String path, String title) {
        try {
            Stage stage = (Stage) txtUsername.getScene().getWindow();
            SceneNavigator.navigate(stage, FXMLLoader.load(getClass().getResource(path)), title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private javafx.scene.image.Image matToImage(Mat frame) {
        if (frame == null || frame.empty()) {
            return null;
        }
        MatOfByte buffer = new MatOfByte();
        if (!Imgcodecs.imencode(".png", frame, buffer)) {
            return null;
        }
        return new javafx.scene.image.Image(new ByteArrayInputStream(buffer.toArray()));
    }
}
