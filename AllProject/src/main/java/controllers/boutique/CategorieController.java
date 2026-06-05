package controllers.boutique;

import utils.UIAnimationUtil;
import entities.boutique.Categorie;
import services.boutique.CategorieService;
import javafx.application.Platform;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.stage.Stage;
import utils.SceneNavigator;

import java.net.URL;
import java.sql.SQLException;
import java.util.ResourceBundle;
import java.util.function.UnaryOperator;
import java.util.regex.Pattern;

public class CategorieController implements Initializable {

    @FXML
    private TextField tfService;
    @FXML
    private TableView<Categorie> tableCategories;
    @FXML
    private TableColumn<Categorie, Integer> colId;
    @FXML
    private TableColumn<Categorie, String> colService;

    @FXML
    private Button btnAjouter;
    @FXML
    private Button btnModifier;
    @FXML
    private Button btnSupprimer;
    @FXML
    private Button btnActualiser;
    @FXML
    private Button btnRetour;

    @FXML
    private Label statusLabel;

    private final CategorieService categorieService = new CategorieService();
    private final ObservableList<Categorie> categorieList = FXCollections.observableArrayList();

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        setupInputValidation();

        // Configuration des colonnes
        colId.setCellValueFactory(new PropertyValueFactory<>("idCategorie"));
        colService.setCellValueFactory(new PropertyValueFactory<>("service"));

        // Charger les donnees
        refreshTable();

        // Ecouteur de selection
        tableCategories.getSelectionModel().selectedItemProperty().addListener(
                (observable, oldValue, newValue) -> {
                    if (newValue != null) {
                        tfService.setText(newValue.getService());
                        btnModifier.setDisable(false);
                        btnSupprimer.setDisable(false);
                    } else {
                        btnModifier.setDisable(true);
                        btnSupprimer.setDisable(true);
                    }
                });

        btnModifier.setDisable(true);
        btnSupprimer.setDisable(true);

        Platform.runLater(() -> {
            if (tableCategories != null && tableCategories.getScene() != null) {
                Parent root = tableCategories.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
    }

    @FXML
    private void handleAjouter() {
        String service = tfService.getText() == null ? "" : tfService.getText().trim();
        if (!service.isEmpty()) {
            try {
                Categorie categorie = new Categorie(service);
                categorieService.ajouter(categorie);
                refreshTable();
                clearForm();
                showAlert(Alert.AlertType.INFORMATION, "Succes", "Categorie ajoutee!");
            } catch (SQLException e) {
                showAlert(Alert.AlertType.ERROR, "Erreur", e.getMessage());
            }
        }
    }

    @FXML
    private void handleModifier() {
        Categorie selected = tableCategories.getSelectionModel().getSelectedItem();
        String service = tfService.getText() == null ? "" : tfService.getText().trim();
        if (selected != null && !service.isEmpty()) {
            try {
                selected.setService(service);
                categorieService.update(selected);
                refreshTable();
                clearForm();
                showAlert(Alert.AlertType.INFORMATION, "Succes", "Categorie modifiee!");
            } catch (SQLException e) {
                showAlert(Alert.AlertType.ERROR, "Erreur", e.getMessage());
            }
        }
    }

    @FXML
    private void handleSupprimer() {
        Categorie selected = tableCategories.getSelectionModel().getSelectedItem();
        if (selected != null) {
            Alert confirmation = new Alert(Alert.AlertType.CONFIRMATION);
            confirmation.setTitle("Confirmation");
            confirmation.setHeaderText("Supprimer la categorie");
            confirmation.setContentText("Voulez-vous vraiment supprimer cette categorie?");

            if (confirmation.showAndWait().orElse(ButtonType.CANCEL) == ButtonType.OK) {
                try {
                    categorieService.supprimer(selected.getIdCategorie());
                    refreshTable();
                    clearForm();
                    showAlert(Alert.AlertType.INFORMATION, "Succes", "Categorie supprimee!");
                } catch (SQLException e) {
                    showAlert(Alert.AlertType.ERROR, "Erreur",
                            "Impossible de supprimer: " + e.getMessage());
                }
            }
        }
    }

    @FXML
    private void handleActualiser() {
        refreshTable();
        clearForm();
    }

    @FXML
    private void handleRetour() {
        try {
            URL fxml = getClass().getResource("/gui/boutique/materiel_admin.fxml");
            if (fxml != null) {
                Parent root = FXMLLoader.load(fxml);
                Stage stage = (Stage) btnRetour.getScene().getWindow();
                SceneNavigator.navigate(stage, root, "Gestion du Materiel - Boutique");
            }
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    @FXML
    private void handleHome() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/AdminMainDashboard.fxml"));
            Stage stage = (Stage) btnRetour.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "TuniVoyage - Administration");
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    private void refreshTable() {
        try {
            categorieList.clear();
            categorieList.addAll(categorieService.getAllCategories());
            tableCategories.setItems(categorieList);

            if (statusLabel != null) {
                statusLabel.setText(categorieList.size() + " categorie(s)");
            }
        } catch (SQLException e) {
            showAlert(Alert.AlertType.ERROR, "Erreur", "Erreur de chargement: " + e.getMessage());
        }
    }

    private void clearForm() {
        tfService.clear();
        tableCategories.getSelectionModel().clearSelection();
    }

    private void showAlert(Alert.AlertType type, String title, String message) {
        Alert alert = new Alert(type);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private void setupInputValidation() {
        if (tfService != null) {
            Pattern pattern = Pattern.compile("[\\p{L}0-9\\s\\-']{0,100}");
            UnaryOperator<TextFormatter.Change> filter = change -> {
                String newText = change.getControlNewText();
                return pattern.matcher(newText).matches() ? change : null;
            };
            tfService.setTextFormatter(new TextFormatter<>(filter));
        }
    }
}
