package controllers.boutique;

import entities.boutique.Categorie;
import entities.boutique.Materiel;
import entities.boutique.MaterielFX;
import services.boutique.MaterielService;
import services.boutique.CategorieService;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.collections.transformation.FilteredList;
import javafx.collections.transformation.SortedList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import javafx.scene.image.ImageView;
import javafx.scene.image.Image;
import services.FileStorageService;
import utils.SceneNavigator;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;

import java.io.File;
import java.net.URL;
import java.sql.SQLException;
import java.util.ResourceBundle;

public class MaterielController implements Initializable {

    // === CHAMPS DU FORMULAIRE ===
    @FXML
    private TextField tfNom;
    @FXML
    private TextArea taDescription;
    @FXML
    private TextField tfPrix;
    @FXML
    private TextField tfImage;
    @FXML
    private TextField tfQuantite;
    @FXML
    private ComboBox<Categorie> cbCategorie;
    @FXML
    private TextField tfIdUser;

    // === RECHERCHE & TRI ===
    @FXML
    private TextField tfRecherche;
    @FXML
    private ChoiceBox<String> cbTri;
    @FXML
    private Label statusLabel;
    @FXML
    private Label rowCountLabel;
    @FXML
    private Label totalStockLabel;
    @FXML
    private Label totalValueLabel;
    @FXML
    private Label totalCategoriesLabel;
    @FXML
    private Label lowStockLabel;
    @FXML
    private ImageView imagePreview;

    // === TABLE VIEW ===
    @FXML
    private TableView<MaterielFX> tableMateriels;
    @FXML
    private TableColumn<MaterielFX, Integer> colId;
    @FXML
    private TableColumn<MaterielFX, String> colNom;
    @FXML
    private TableColumn<MaterielFX, String> colDescription;
    @FXML
    private TableColumn<MaterielFX, Float> colPrix;
    @FXML
    private TableColumn<MaterielFX, String> colImage;
    @FXML
    private TableColumn<MaterielFX, Integer> colQuantite;
    @FXML
    private TableColumn<MaterielFX, String> colCategorie;
    @FXML
    private TableColumn<MaterielFX, Integer> colIdUser;

    // === BOUTONS ===
    @FXML
    private Button btnAjouter;
    @FXML
    private Button btnModifier;
    @FXML
    private Button btnSupprimer;
    @FXML
    private Button btnActualiser;
    @FXML
    private Button btnChoixImage;
    @FXML
    private Button btnGererCategories;

    // === SERVICES & DONNÉES ===
    private MaterielService materielService = new MaterielService();
    private CategorieService categorieService = new CategorieService();
    private ObservableList<MaterielFX> materielList = FXCollections.observableArrayList();
    private ObservableList<Categorie> categorieList = FXCollections.observableArrayList();
    private FilteredList<MaterielFX> filteredData = new FilteredList<>(materielList, p -> true);
    private Timeline refreshTimeline;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        System.out.println("✅ Initialisation du contrôleur Matériel...");

        // Configuration des colonnes
        configureColumns();

        // Charger les catégories dans la ComboBox
        chargerCategories();

        // Charger les données
        refreshTable();

        // Configuration de la recherche
        setupSearchFilter();

        // Configuration du tri
        setupTriChoiceBox();

        // Désactiver boutons modification/suppression initialement
        btnModifier.setDisable(true);
        btnSupprimer.setDisable(true);

        // Écouteur de sélection dans la table
        tableMateriels.getSelectionModel().selectedItemProperty().addListener(
                (observable, oldValue, newValue) -> {
                    boolean itemSelected = (newValue != null);
                    btnModifier.setDisable(!itemSelected);
                    btnSupprimer.setDisable(!itemSelected);

                    if (itemSelected) {
                        fillFormWithMateriel(newValue);
                    }
                });

        // Utiliser l'ID de l'utilisateur connecté
        entities.utilisateur.User current = services.utilisateur.ServiceUser.getCurrentUser();
        if (current != null) {
            tfIdUser.setText(String.valueOf(current.getIdUser()));
        } else {
            tfIdUser.setText("1"); // Fallback
        }
        tfIdUser.setDisable(true);
        startAutoRefresh();
        System.out.println("✅ Contrôleur Matériel initialisé");
    }

    /**
     * Configuration des colonnes du TableView
     */
    private void configureColumns() {
        colId.setCellValueFactory(new PropertyValueFactory<>("idMateriel"));
        colNom.setCellValueFactory(new PropertyValueFactory<>("nom"));
        colDescription.setCellValueFactory(new PropertyValueFactory<>("description"));
        colPrix.setCellValueFactory(new PropertyValueFactory<>("prix"));
        colImage.setCellValueFactory(new PropertyValueFactory<>("image"));
        colQuantite.setCellValueFactory(new PropertyValueFactory<>("quantite"));
        colCategorie.setCellValueFactory(new PropertyValueFactory<>("categorieService"));
        colIdUser.setCellValueFactory(new PropertyValueFactory<>("idUser"));

        // Formatage du prix
        colPrix.setCellFactory(tc -> new TableCell<MaterielFX, Float>() {
            @Override
            protected void updateItem(Float price, boolean empty) {
                super.updateItem(price, empty);
                if (empty || price == null) {
                    setText(null);
                } else {
                    setText(String.format("%.2f DT", price));
                }
            }
        });
    }

    /**
     * Charger les catégories dans la ComboBox
     */
    private void chargerCategories() {
        try {
            categorieList.clear();
            categorieList.addAll(categorieService.getAllCategories());
            cbCategorie.setItems(categorieList);

            cbCategorie.setCellFactory(param -> new ListCell<Categorie>() {
                @Override
                protected void updateItem(Categorie item, boolean empty) {
                    super.updateItem(item, empty);
                    setText(empty || item == null ? null : item.getService());
                }
            });

            cbCategorie.setButtonCell(new ListCell<Categorie>() {
                @Override
                protected void updateItem(Categorie item, boolean empty) {
                    super.updateItem(item, empty);
                    setText(empty || item == null ? null : item.getService());
                }
            });

            if (totalCategoriesLabel != null) {
                totalCategoriesLabel.setText(String.valueOf(categorieList.size()));
            }

        } catch (SQLException e) {
            showAlert(Alert.AlertType.ERROR, "Erreur",
                    "Impossible de charger les catégories: " + e.getMessage());
        }
    }

    /**
     * Configuration du filtre de recherche
     */
    private void setupSearchFilter() {
        if (tfRecherche == null)
            return;

        tfRecherche.textProperty().addListener((observable, oldValue, newValue) -> {
            filteredData.setPredicate(materiel -> {
                if (newValue == null || newValue.isEmpty()) {
                    return true;
                }

                String lowerCaseFilter = newValue.toLowerCase();

                if (materiel.getNom().toLowerCase().contains(lowerCaseFilter)) {
                    return true;
                } else if (materiel.getDescription().toLowerCase().contains(lowerCaseFilter)) {
                    return true;
                } else if (materiel.getCategorieService() != null &&
                        materiel.getCategorieService().toLowerCase().contains(lowerCaseFilter)) {
                    return true;
                }
                return false;
            });

            if (rowCountLabel != null) {
                rowCountLabel.setText(filteredData.size() + " matériel(s)");
            }
        });

        SortedList<MaterielFX> sortedData = new SortedList<>(filteredData);
        sortedData.comparatorProperty().bind(tableMateriels.comparatorProperty());
        tableMateriels.setItems(sortedData);
    }

    /**
     * Configuration de la ChoiceBox de tri
     */
    private void setupTriChoiceBox() {
        if (cbTri == null)
            return;

        cbTri.setItems(FXCollections.observableArrayList("Nom", "Prix", "Quantité", "Catégorie"));
        cbTri.getSelectionModel().select("Nom");
        applyTri("Nom");

        cbTri.getSelectionModel().selectedItemProperty().addListener((obs, oldV, newV) -> applyTri(newV));
    }

    /**
     * Appliquer le tri sélectionné
     */
    private void applyTri(String choix) {
        if (choix == null || tableMateriels == null)
            return;

        tableMateriels.getSortOrder().clear();

        switch (choix.trim().toLowerCase()) {
            case "prix":
                colPrix.setSortType(TableColumn.SortType.DESCENDING);
                tableMateriels.getSortOrder().add(colPrix);
                break;
            case "quantité":
            case "quantite":
                colQuantite.setSortType(TableColumn.SortType.DESCENDING);
                tableMateriels.getSortOrder().add(colQuantite);
                break;
            case "catégorie":
            case "categorie":
                colCategorie.setSortType(TableColumn.SortType.ASCENDING);
                tableMateriels.getSortOrder().add(colCategorie);
                break;
            case "nom":
            default:
                colNom.setSortType(TableColumn.SortType.ASCENDING);
                tableMateriels.getSortOrder().add(colNom);
                break;
        }

        tableMateriels.sort();
    }

    /**
     * Choisir une image pour le matériel
     */
    @FXML
    private void handleChoixImage() {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Choisir une image");
        fileChooser.getExtensionFilters().addAll(
                new FileChooser.ExtensionFilter("Images", "*.png", "*.jpg", "*.jpeg", "*.gif"));

        Stage stage = (Stage) btnChoixImage.getScene().getWindow();
        File selectedFile = fileChooser.showOpenDialog(stage);

        if (selectedFile != null) {
            try {
                // Store file in shared directory and get relative path
                String storedPath = FileStorageService.storeFile(selectedFile, FileStorageService.BOUTIQUE_DIR);
                tfImage.setText(storedPath);

                // Mettre à jour l'aperçu
                if (imagePreview != null) {
                    Image image = new Image(selectedFile.toURI().toString());
                    imagePreview.setImage(image);
                }
            } catch (Exception e) {
                showAlert(Alert.AlertType.ERROR, "Erreur Image", "Impossible de stocker l'image : " + e.getMessage());
            }
        }
    }

    /**
     * Ajouter un nouveau matériel
     */
    @FXML
    private void handleAjouter() {
        if (validerFormulaire()) {
            try {
                MaterielFX nouveauMaterielFX = createMaterielFXFromForm();
                Materiel nouveauMateriel = nouveauMaterielFX.toMateriel();

                materielService.ajouter(nouveauMateriel);
                refreshTable();
                clearForm();

                showAlert(Alert.AlertType.INFORMATION, "Succès",
                        "Matériel ajouté avec succès!");

            } catch (SQLException e) {
                showAlert(Alert.AlertType.ERROR, "Erreur SQL",
                        "Erreur lors de l'ajout: " + e.getMessage());
            } catch (NumberFormatException e) {
                showAlert(Alert.AlertType.ERROR, "Erreur de format",
                        "Vérifiez le prix et la quantité (nombres valides)!");
            }
        }
    }

    /**
     * Modifier un matériel existant
     */
    @FXML
    private void handleModifier() {
        MaterielFX selected = tableMateriels.getSelectionModel().getSelectedItem();
        if (selected != null && validerFormulaire()) {
            try {
                updateMaterielFXFromForm(selected);
                materielService.update(selected.toMateriel());
                refreshTable();
                showAlert(Alert.AlertType.INFORMATION, "Succès",
                        "Matériel modifié avec succès!");

            } catch (SQLException e) {
                showAlert(Alert.AlertType.ERROR, "Erreur SQL",
                        "Erreur lors de la modification: " + e.getMessage());
            }
        }
    }

    /**
     * Supprimer un matériel
     */
    @FXML
    private void handleSupprimer() {
        MaterielFX selected = tableMateriels.getSelectionModel().getSelectedItem();
        if (selected != null) {
            Alert confirmation = new Alert(Alert.AlertType.CONFIRMATION);
            confirmation.setTitle("Confirmation de suppression");
            confirmation.setHeaderText("Supprimer le matériel");
            confirmation.setContentText("Voulez-vous vraiment supprimer: " +
                    selected.getNom() + " ?");

            if (confirmation.showAndWait().get() == ButtonType.OK) {
                try {
                    materielService.supprimer(selected.getIdMateriel());
                    refreshTable();
                    clearForm();
                    showAlert(Alert.AlertType.INFORMATION, "Succès",
                            "Matériel supprimé avec succès!");

                } catch (SQLException e) {
                    showAlert(Alert.AlertType.ERROR, "Erreur SQL",
                            "Erreur lors de la suppression: " + e.getMessage());
                }
            }
        }
    }

    /**
     * Actualiser la table et les données
     */
    @FXML
    private void handleActualiser() {
        refreshTable();
        chargerCategories();
        clearForm();
        if (tfRecherche != null) {
            tfRecherche.clear();
        }
        showAlert(Alert.AlertType.INFORMATION, "Actualisation",
                "Les données ont été actualisées avec succès!");
    }

    /**
     * Ouvrir la gestion des catégories
     */
    @FXML
    private void handleGererCategories() {
        try {
            // ✅ CHEMIN CORRECT - avec C majuscule !
            URL fxml = getClass().getResource("/gui/boutique/categorie_admin.fxml");

            System.out.println("🔍 Chargement: " + fxml);

            if (fxml == null) {
                showAlert(Alert.AlertType.ERROR, "Erreur",
                        "FXML introuvable!\n" +
                                "Chemin: /gui/boutique/categorie_admin.fxml\n" +
                                "Vérifiez que le fichier existe dans resources/gui/boutique/");
                return;
            }

            Parent root = FXMLLoader.load(fxml);
            Stage stage = (Stage) tableMateriels.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "Gestion des CatÃ©gories - Boutique");
            stage.setTitle("Gestion des Catégories - Boutique");

        } catch (Exception e) {
            showAlert(Alert.AlertType.ERROR, "Erreur",
                    "Impossible d'ouvrir la gestion des catégories:\n" + e.getMessage());
            e.printStackTrace();
        }
    }

    @FXML
    private void handleGererCommandes() {
        try {
            URL fxml = getClass().getResource("/gui/boutique/commande_admin.fxml");
            if (fxml == null) {
                showAlert(Alert.AlertType.ERROR, "Erreur",
                        "FXML introuvable: /gui/boutique/commande_admin.fxml");
                return;
            }

            Parent root = FXMLLoader.load(fxml);
            Stage stage = (Stage) tableMateriels.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "TuniVoyage - Back Office Commandes");
            stage.setTitle("TuniVoyage - Back Office Commandes");
        } catch (Exception e) {
            showAlert(Alert.AlertType.ERROR, "Erreur",
                    "Impossible d'ouvrir les commandes: " + e.getMessage());
        }
    }

    @FXML
    private void handleBack() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/boutique_dashboard.fxml"));
            Stage stage = (Stage) tableMateriels.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle("TuniVoyage - Dashboard Boutique");
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    /**
     * Déconnexion
     */
    @FXML
    private void handleLogout() {
        try {
            Stage stage = (Stage) tableMateriels.getScene().getWindow();
            stage.close();

            // Option: Ouvrir la page de login
            // URL loginFxml = getClass().getResource("/Login.fxml");
            // if (loginFxml != null) {
            // Parent root = FXMLLoader.load(loginFxml);
            // Stage newStage = new Stage();
            // newStage.setScene(new Scene(root));
            // newStage.show();
            // }
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    /**
     * Vider le formulaire
     */
    @FXML
    private void clearForm() {
        tfNom.clear();
        taDescription.clear();
        tfPrix.clear();
        tfImage.clear();
        tfQuantite.clear();
        cbCategorie.setValue(null);
        tfIdUser.setText("1");

        // Réinitialiser l'aperçu de l'image
        if (imagePreview != null) {
            try {
                URL defaultImage = getClass().getResource("/icons/placeholder.png");
                if (defaultImage != null) {
                    imagePreview.setImage(new Image(defaultImage.toString()));
                }
            } catch (Exception e) {
                // Ignorer l'erreur
            }
        }

        tableMateriels.getSelectionModel().clearSelection();
        btnModifier.setDisable(true);
        btnSupprimer.setDisable(true);

        System.out.println("✅ Formulaire vidé");
        if (statusLabel != null) {
            statusLabel.setText("✓ Formulaire réinitialisé");
        }
    }

    /**
     * Rafraîchir la table avec les données de la base
     */
    private String lastState = "";

    private void refreshTable() {
        try {
            java.util.List<Materiel> materials = materielService.getAllWithCategorie();
            String currentState = materials.stream()
                    .map(m -> m.getIdMateriel() + ":" + m.getQuantite() + ":" + m.getPrix() + ":" + m.getNom())
                    .collect(java.util.stream.Collectors.joining("|"));

            if (currentState.equals(lastState)) {
                return; // Pas de changement
            }
            lastState = currentState;

            // Retenir la sélection
            int selectedId = -1;
            MaterielFX selected = tableMateriels.getSelectionModel().getSelectedItem();
            if (selected != null) {
                selectedId = selected.getIdMateriel();
            }

            materielList.clear();

            for (Materiel m : materials) {
                materielList.add(new MaterielFX(m));
            }

            // Restaurer la sélection
            if (selectedId != -1) {
                for (MaterielFX m : materielList) {
                    if (m.getIdMateriel() == selectedId) {
                        tableMateriels.getSelectionModel().select(m);
                        break;
                    }
                }
            }

            if (statusLabel != null) {
                statusLabel.setText("✓ " + materielList.size() + " matériel(s) chargé(s)");
            }

            if (rowCountLabel != null) {
                rowCountLabel.setText(materielList.size() + " matériel(s)");
            }

            // Mettre à jour les statistiques
            updateStats();

        } catch (SQLException e) {
            System.err.println("❌ Erreur SQL: " + e.getMessage());
            if (statusLabel != null) {
                statusLabel.setText("✗ Erreur chargement");
            }
            e.printStackTrace();
        }
    }

    /**
     * Mettre à jour les statistiques
     */
    private void updateStats() {
        int totalStock = 0;
        double totalValue = 0;
        int lowStock = 0;

        for (MaterielFX m : materielList) {
            totalStock += m.getQuantite();
            totalValue += m.getPrix() * m.getQuantite();
            if (m.getQuantite() < 5) {
                lowStock++;
            }
        }

        if (totalStockLabel != null) {
            totalStockLabel.setText(String.valueOf(totalStock));
        }

        if (totalValueLabel != null) {
            totalValueLabel.setText(String.format("%.2f DT", totalValue));
        }

        if (lowStockLabel != null) {
            lowStockLabel.setText(String.valueOf(lowStock));
        }
    }

    /**
     * Remplir le formulaire avec les données du matériel sélectionné
     */
    private void fillFormWithMateriel(MaterielFX materiel) {
        tfNom.setText(materiel.getNom());
        taDescription.setText(materiel.getDescription());
        tfPrix.setText(String.valueOf(materiel.getPrix()));
        tfImage.setText(materiel.getImage());
        tfQuantite.setText(String.valueOf(materiel.getQuantite()));

        // Sélectionner la catégorie
        for (Categorie c : categorieList) {
            if (c.getIdCategorie() == materiel.getIdCategorie()) {
                cbCategorie.setValue(c);
                break;
            }
        }

        tfIdUser.setText(String.valueOf(materiel.getIdUser()));
    }

    /**
     * Créer un MaterielFX à partir du formulaire
     */
    private MaterielFX createMaterielFXFromForm() {
        MaterielFX mfx = new MaterielFX();
        mfx.setNom(tfNom.getText());
        mfx.setDescription(taDescription.getText());
        mfx.setPrix(Float.parseFloat(tfPrix.getText()));
        mfx.setImage(tfImage.getText());
        mfx.setQuantite(Integer.parseInt(tfQuantite.getText()));

        Categorie selectedCategorie = cbCategorie.getValue();
        if (selectedCategorie != null) {
            mfx.setIdCategorie(selectedCategorie.getIdCategorie());
            mfx.setCategorieService(selectedCategorie.getService());
        }

        mfx.setIdUser(Integer.parseInt(tfIdUser.getText()));
        return mfx;
    }

    /**
     * Mettre à jour un MaterielFX avec les données du formulaire
     */
    private void updateMaterielFXFromForm(MaterielFX materiel) {
        materiel.setNom(tfNom.getText());
        materiel.setDescription(taDescription.getText());
        materiel.setPrix(Float.parseFloat(tfPrix.getText()));
        materiel.setImage(tfImage.getText());
        materiel.setQuantite(Integer.parseInt(tfQuantite.getText()));

        Categorie selectedCategorie = cbCategorie.getValue();
        if (selectedCategorie != null) {
            materiel.setIdCategorie(selectedCategorie.getIdCategorie());
            materiel.setCategorieService(selectedCategorie.getService());
        }

        materiel.setIdUser(Integer.parseInt(tfIdUser.getText()));
    }

    /**
     * Valider le formulaire
     */
    private boolean validerFormulaire() {
        StringBuilder errors = new StringBuilder();

        if (tfNom.getText() == null || tfNom.getText().trim().isEmpty()) {
            errors.append("- Le nom est obligatoire\n");
        }

        if (tfPrix.getText() == null || tfPrix.getText().trim().isEmpty()) {
            errors.append("- Le prix est obligatoire\n");
        } else {
            try {
                Float.parseFloat(tfPrix.getText().trim());
            } catch (NumberFormatException e) {
                errors.append("- Le prix doit être un nombre valide\n");
            }
        }

        if (tfQuantite.getText() == null || tfQuantite.getText().trim().isEmpty()) {
            errors.append("- La quantité est obligatoire\n");
        } else {
            try {
                Integer.parseInt(tfQuantite.getText().trim());
            } catch (NumberFormatException e) {
                errors.append("- La quantité doit être un nombre entier\n");
            }
        }

        if (cbCategorie.getValue() == null) {
            errors.append("- Veuillez sélectionner une catégorie\n");
        }

        if (errors.length() > 0) {
            showAlert(Alert.AlertType.WARNING, "Formulaire invalide",
                    "Veuillez corriger:\n\n" + errors.toString());
            return false;
        }

        return true;
    }

    /**
     * Afficher une alerte
     */
    private void showAlert(Alert.AlertType type, String title, String message) {
        Alert alert = new Alert(type);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            if (tfRecherche == null || tfRecherche.getText().isEmpty()) {
                refreshTable();
            }
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }
}
