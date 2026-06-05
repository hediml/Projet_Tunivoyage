package controllers.reclamation;

import entities.reclamation.Declaration;
import entities.utilisateur.User;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.ComboBox;
import javafx.scene.control.Label;
import javafx.scene.control.TextArea;
import javafx.scene.control.TextField;
import javafx.stage.Stage;
import services.reclamation.AudioRecorderService;
import services.reclamation.DeclarationService;
import services.reclamation.SpeechToTextService;
import services.utilisateur.ServiceUser;

import javax.sound.sampled.LineUnavailableException;
import java.io.File;
import java.io.IOException;
import java.net.URL;
import java.util.ResourceBundle;

public class DeclarationController implements Initializable {

    @FXML
    private ComboBox<String> typeCombo;
    @FXML
    private TextArea textField;
    @FXML
    private TextField emailField;
    @FXML
    private Label attachmentLabel;
    @FXML
    private Button recordBtn;
    @FXML
    private Button stopRecordBtn;

    private final DeclarationService service = new DeclarationService();
    private final AudioRecorderService recorderService = new AudioRecorderService();

    @Override
    public void initialize(URL url, ResourceBundle rb) {
        typeCombo.getItems().addAll(
                "Reclamation",
                "Demande d'information",
                "Suggestion",
                "Probleme avec une reservation",
                "Autre");
        typeCombo.setValue("Reclamation");

        User current = ServiceUser.getCurrentUser();
        if (current != null) {
            emailField.setText(current.getEmail());
        }
    }

    @FXML
    private void onSubmit() {
        if (typeCombo.getValue() == null || textField.getText().trim().isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "Veuillez remplir tous les champs.").showAndWait();
            return;
        }

        User current = ServiceUser.getCurrentUser();
        if (current == null) {
            new Alert(Alert.AlertType.WARNING, "Vous devez etre connecte.").showAndWait();
            return;
        }

        Declaration d = new Declaration();
        d.setType(typeCombo.getValue());
        d.setMessage(textField.getText().trim());
        d.setNomClient(current.getUsername());
        d.setEmailClient(current.getEmail());
        d.setUserId(current.getIdUser());

        if (service.soumettre(d)) {
            new Alert(Alert.AlertType.INFORMATION, "Message envoye avec succes.").showAndWait();
            onCancel();
        }
    }

    @FXML
    private void onCancel() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/destination/list_destinations.fxml"));
            Stage stage = (Stage) textField.getScene().getWindow();
            stage.setScene(new Scene(root));
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    private void onStartRecord() {
        try {
            recorderService.startRecording();
            recordBtn.setDisable(true);
            stopRecordBtn.setDisable(false);
            attachmentLabel.setText("Enregistrement en cours...");
        } catch (LineUnavailableException e) {
            new Alert(Alert.AlertType.ERROR, "Erreur micro : " + e.getMessage()).showAndWait();
        } catch (Exception e) {
            new Alert(Alert.AlertType.ERROR, "Impossible de demarrer l'enregistrement : " + e.getMessage()).showAndWait();
        }
    }

    @FXML
    private void onStopRecord() {
        if (!recorderService.isRecording()) {
            attachmentLabel.setText("Aucun enregistrement en cours.");
            return;
        }

        recorderService.stopRecording();
        recordBtn.setDisable(false);
        stopRecordBtn.setDisable(true);
        attachmentLabel.setText("Transcription en cours...");

        File audioFile = recorderService.getAudioFile();
        if (audioFile == null || !audioFile.exists() || audioFile.length() < 2048) {
            attachmentLabel.setText("Enregistrement trop court ou invalide.");
            return;
        }

        new Thread(() -> {
            String text = SpeechToTextService.transcribe(audioFile);
            javafx.application.Platform.runLater(() -> {
                if (text != null && !text.startsWith("Erreur")) {
                    String currentText = textField.getText() == null ? "" : textField.getText().trim();
                    String merged = currentText.isEmpty() ? text : currentText + "\n" + text;
                    textField.setText(merged);
                    attachmentLabel.setText("Message transcrit avec succes.");
                } else {
                    attachmentLabel.setText(text == null ? "Erreur de transcription." : text);
                }
            });
        }, "reclamation-stt-thread").start();
    }

    @FXML
    private void onAttachFile() {
        javafx.stage.FileChooser fc = new javafx.stage.FileChooser();
        File selectedFile = fc.showOpenDialog(textField.getScene().getWindow());
        if (selectedFile != null) {
            attachmentLabel.setText("Fichier joint: " + selectedFile.getName());
        }
    }
}
