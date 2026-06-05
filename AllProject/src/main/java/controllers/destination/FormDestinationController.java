package controllers.destination;

import entities.destination.Destination;
import entities.utilisateur.User;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.ComboBox;
import javafx.scene.control.Label;
import javafx.scene.control.TextField;
import javafx.scene.layout.GridPane;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import services.FileStorageService;
import services.destination.DestinationService;
import services.utilisateur.ServiceUser;

import java.io.File;
import java.io.IOException;
import java.net.URL;
import java.time.LocalDateTime;
import java.util.ResourceBundle;

public class FormDestinationController implements Initializable {

    @FXML
    private GridPane formGrid;
    @FXML
    private Button cancelBtn;
    @FXML
    private Button saveBtn;
    @FXML
    private Label lblUsername;

    private final DestinationService destinationService = new DestinationService();

    private Destination destination;

    private TextField nomField;
    private TextField descriptionField;
    private TextField villeField;
    private TextField adresseField;
    private TextField dureeField;
    private TextField noteField;
    private TextField imageField;
    private ComboBox<String> regionCombo;
    private ComboBox<String> difficulteCombo;
    private ComboBox<String> statutCombo;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        User current = ServiceUser.getCurrentUser();
        if (lblUsername != null && current != null) {
            lblUsername.setText(current.getUsername());
        }

        int r = 0;
        nomField = addRow("Nom", r++);
        descriptionField = addRow("Description", r++);
        regionCombo = addComboRow("Région", r++, "Grand Tunis", "Cap Bon", "Nord-Ouest", "Sahel", "Centre", "Sud-Ouest", "Sud-Est");
        villeField = addRow("Ville", r++);
        adresseField = addRow("Adresse", r++);
        dureeField = addRow("Durée", r++);
        difficulteCombo = addComboRow("Difficulté", r++, "Facile", "Modérée", "Difficile");
        statutCombo = addComboRow("Statut", r++, "Ouvert", "Fermé", "En attente", "Complet");
        imageField = addImageRow("Image", r++);
        noteField = addRow("Note (0-5)", r++);
    }

    private ComboBox<String> addComboRow(String label, int row, String... options) {
        Label l = new Label(label);
        l.setStyle("-fx-font-weight: bold; -fx-text-fill: #2d6a4f;");
        formGrid.add(l, 0, row);
        ComboBox<String> cb = new ComboBox<>();
        cb.getItems().addAll(options);
        cb.setPrefWidth(300);
        formGrid.add(cb, 1, row);
        return cb;
    }

    private TextField addImageRow(String label, int row) {
        Label l = new Label(label);
        l.setStyle("-fx-font-weight: bold; -fx-text-fill: #2d6a4f;");
        formGrid.add(l, 0, row);

        javafx.scene.layout.HBox hb = new javafx.scene.layout.HBox(10);
        TextField t = new TextField();
        t.setPrefWidth(220);
        Button browseBtn = new Button("Parcourir...");
        browseBtn.setStyle("-fx-background-color: #e8f5e9; -fx-text-fill: #2d6a4f; -fx-font-weight: bold; -fx-background-radius: 5;");
        browseBtn.setOnAction(e -> onBrowseImage(t));

        hb.getChildren().addAll(t, browseBtn);
        formGrid.add(hb, 1, row);
        return t;
    }

    private void onBrowseImage(TextField targetField) {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Sélectionner une image");
        fileChooser.getExtensionFilters().addAll(new FileChooser.ExtensionFilter("Images", "*.png", "*.jpg", "*.jpeg", "*.gif"));
        File selectedFile = fileChooser.showOpenDialog(cancelBtn.getScene().getWindow());
        if (selectedFile != null) {
            try {
                String storedImage = FileStorageService.storeFile(selectedFile, FileStorageService.DESTINATIONS_DIR);
                targetField.setText(storedImage);
            } catch (IOException e) {
                e.printStackTrace();
                new Alert(Alert.AlertType.ERROR, "Erreur lors de la copie de l'image: " + e.getMessage()).show();
            }
        }
    }

    private TextField addRow(String label, int row) {
        Label l = new Label(label);
        l.setStyle("-fx-font-weight: bold; -fx-text-fill: #2d6a4f;");
        formGrid.add(l, 0, row);
        TextField t = new TextField();
        t.setPrefWidth(300);
        formGrid.add(t, 1, row);
        return t;
    }

    public void setDestination(Destination d) {
        this.destination = d;
        if (d == null) {
            return;
        }

        nomField.setText(d.getNom());
        descriptionField.setText(d.getDescription());
        regionCombo.getSelectionModel().select(d.getRegion());
        villeField.setText(d.getVille());
        adresseField.setText(d.getAdresse());
        dureeField.setText(d.getDuree());
        difficulteCombo.getSelectionModel().select(d.getDifficulte());
        statutCombo.getSelectionModel().select(d.getStatut());
        imageField.setText(d.getImage());
        noteField.setText(d.getNote() != null ? String.valueOf(d.getNote()) : "");
    }

    @FXML
    private void onCancel() {
        loadScene("/gui/destination/list_destinations.fxml", "Destinations - TuniVoyage");
    }

    @FXML
    private void onSave() {
        if (!validate()) {
            return;
        }

        Destination d = (this.destination != null) ? this.destination : new Destination();
        d.setNom(nomField.getText().trim());
        d.setDescription(descriptionField.getText().trim());
        d.setTypeDestinationId(1);
        d.setRegion(regionCombo.getSelectionModel().getSelectedItem());
        d.setVille(villeField.getText().trim());
        d.setAdresse(adresseField.getText().trim());
        d.setStatut(statutCombo.getSelectionModel().getSelectedItem());
        d.setImage(imageField.getText().trim());
        d.setDuree(dureeField.getText().trim());
        d.setDifficulte(difficulteCombo.getSelectionModel().getSelectedItem());

        try {
            if (noteField.getText() != null && !noteField.getText().trim().isEmpty()) {
                d.setNote(Double.parseDouble(noteField.getText().replace(",", ".")));
            }
        } catch (NumberFormatException e) {
            d.setNote(0.0);
        }

        if (d.getDateVoyage() == null) {
            d.setDateVoyage(LocalDateTime.now());
        }

        try {
            if (this.destination == null) {
                destinationService.ajouter(d);
            } else {
                destinationService.modifier(d);
            }
            onCancel();
        } catch (Exception e) {
            new Alert(Alert.AlertType.ERROR, "Erreur: " + e.getMessage()).showAndWait();
        }
    }

    private boolean validate() {
        if (nomField.getText().trim().isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "Le nom est requis.").showAndWait();
            return false;
        }
        if (regionCombo.getSelectionModel().isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "La région est requise.").showAndWait();
            return false;
        }
        if (difficulteCombo.getSelectionModel().isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "La difficulté est requise.").showAndWait();
            return false;
        }
        if (statutCombo.getSelectionModel().isEmpty()) {
            new Alert(Alert.AlertType.WARNING, "Le statut est requis.").showAndWait();
            return false;
        }
        return true;
    }

    private void loadScene(String fxml, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxml));
            Stage stage = (Stage) cancelBtn.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle(title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }
}
