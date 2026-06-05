package controllers.reservation;

import entities.destination.Destination;
import entities.reservation.Reservation;
import entities.utilisateur.User;
import javafx.collections.FXCollections;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import services.reservation.ReservationService;
import services.utilisateur.ServiceUser;
import java.io.IOException;
import java.time.LocalDate;

public class FormReservationController {

    @FXML
    private VBox step1Box;
    @FXML
    private Label step1Indicator;
    @FXML
    private Label destNameLabel;
    @FXML
    private Label destDescLabel;
    @FXML
    private Label destExtraLabel;
    @FXML
    private DatePicker datePicker;
    @FXML
    private ComboBox<Integer> participantsCombo;

    @FXML
    private VBox step2Box;
    @FXML
    private Label step2Indicator;
    @FXML
    private RadioButton rbMontagne;
    @FXML
    private RadioButton rbCotiere;
    @FXML
    private RadioButton rbDesertique;
    @FXML
    private RadioButton rbForestiere;
    @FXML
    private RadioButton rbFacile;
    @FXML
    private RadioButton rbModere;
    @FXML
    private RadioButton rbDifficile;
    private ToggleGroup terrainGroup;
    private ToggleGroup difficulteGroup;

    @FXML
    private VBox step3Box;
    @FXML
    private Label step3Indicator;
    @FXML
    private TextField nomField;
    @FXML
    private TextField emailField;
    @FXML
    private TextField telField;
    @FXML
    private Label recapLabel;

    private Destination destination;
    private final ReservationService reservationService = new ReservationService();

    @FXML
    public void initialize() {
        terrainGroup = new ToggleGroup();
        rbMontagne.setToggleGroup(terrainGroup);
        rbCotiere.setToggleGroup(terrainGroup);
        rbDesertique.setToggleGroup(terrainGroup);
        rbForestiere.setToggleGroup(terrainGroup);

        difficulteGroup = new ToggleGroup();
        rbFacile.setToggleGroup(difficulteGroup);
        rbModere.setToggleGroup(difficulteGroup);
        rbDifficile.setToggleGroup(difficulteGroup);

        participantsCombo.setItems(FXCollections.observableArrayList(1, 2, 3, 4, 5, 6, 7, 8, 9, 10));
        participantsCombo.setValue(1);
        datePicker.setValue(LocalDate.now().plusDays(7));

        User current = ServiceUser.getCurrentUser();
        if (current != null) {
            emailField.setText(current.getEmail());
            nomField.setText(current.getUsername());
        }

        updateIndicators(1);
    }

    public void setDestination(Destination d) {
        this.destination = d;
        if (d != null) {
            destNameLabel.setText(d.getNom());
            destDescLabel.setText(d.getDescription());
            destExtraLabel.setText("Durée: " + d.getDuree() + "   Niveau: " + d.getDifficulte());
        }
    }

    @FXML
    private void goToStep1() {
        showStep(1);
    }

    @FXML
    private void goToStep2() {
        if (datePicker.getValue() == null) {
            showError("Veuillez choisir une date.");
            return;
        }
        showStep(2);
    }

    @FXML
    private void goToStep3() {
        if (terrainGroup.getSelectedToggle() == null) {
            showError("Veuillez choisir un type de terrain.");
            return;
        }
        if (difficulteGroup.getSelectedToggle() == null) {
            showError("Veuillez choisir un niveau de difficulté.");
            return;
        }

        showStep(3);

        String terrainText = ((RadioButton) terrainGroup.getSelectedToggle()).getText();
        String diffText = ((RadioButton) difficulteGroup.getSelectedToggle()).getText();

        String recap = String.format("Destination: %s\nDate: %s\nParticipants: %d\nTerrain: %s\nDifficulté: %s",
                destination.getNom(),
                datePicker.getValue().toString(),
                participantsCombo.getValue(),
                terrainText,
                diffText);
        recapLabel.setText(recap);
    }

    private void showStep(int step) {
        step1Box.setVisible(step == 1);
        step2Box.setVisible(step == 2);
        step3Box.setVisible(step == 3);
        updateIndicators(step);
    }

    @FXML
    private void onSubmit() {
        String nom = nomField.getText();
        String tel = telField.getText();

        if (nom == null || nom.trim().isEmpty() || nom.length() < 3) {
            showError("Le nom complet est obligatoire (min 3 caractères).");
            return;
        }
        if (tel == null || !tel.matches("^[0-9]{8}$")) {
            showError("Le numéro de téléphone doit contenir 8 chiffres.");
            return;
        }

        String terrainText = ((RadioButton) terrainGroup.getSelectedToggle()).getText();
        String diffText = ((RadioButton) difficulteGroup.getSelectedToggle()).getText();

        Reservation res = new Reservation();
        res.setDestinationId(destination.getId());
        res.setDestinationNom(destination.getNom());
        res.setEmail(emailField.getText());
        res.setNomClient(nom);
        res.setTelephone(tel);
        res.setDate(datePicker.getValue());
        res.setNbParticipants(participantsCombo.getValue());
        res.setTypeTerrain(terrainText);
        res.setDifficulte(diffText);
        res.setStatut("en_attente");

        User current = ServiceUser.getCurrentUser();
        if (current != null) {
            res.setUserId(current.getIdUser());
        }

        if (reservationService.enregistrer(res)) {
            new Alert(Alert.AlertType.INFORMATION,
                    "✅ Réservation enregistrée ! Vous allez reçevoir un mail de confirmation.").showAndWait();
            onCancel();
        } else {
            showError("Erreur lors de l'enregistrement.");
        }
    }

    @FXML
    private void onCancel() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/destination/list_destinations.fxml"));
            Stage stage = (Stage) step1Box.getScene().getWindow();
            stage.getScene().setRoot(root);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private void updateIndicators(int step) {
        String active = "-fx-background-color: #2d6a4f; -fx-text-fill: white; -fx-background-radius: 15;";
        String inactive = "-fx-background-color: #ccc; -fx-text-fill: white; -fx-background-radius: 15;";
        step1Indicator.setStyle(step >= 1 ? active : inactive);
        step2Indicator.setStyle(step >= 2 ? active : inactive);
        step3Indicator.setStyle(step >= 3 ? active : inactive);
    }

    private void showError(String msg) {
        new Alert(Alert.AlertType.WARNING, msg).showAndWait();
    }
}
