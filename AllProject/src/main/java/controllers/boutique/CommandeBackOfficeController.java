package controllers.boutique;

import utils.UIAnimationUtil;
import entities.boutique.Commande;
import entities.boutique.LigneCommande;
import javafx.application.Platform;
import javafx.beans.property.SimpleStringProperty;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.stage.Stage;
import services.boutique.CommandeService;
import services.boutique.LigneCommandeService;

import java.net.URL;
import java.time.format.DateTimeFormatter;
import java.util.List;
import java.util.ResourceBundle;
import java.util.stream.Collectors;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;
import utils.SceneNavigator;

public class CommandeBackOfficeController implements Initializable {

    @FXML
    private TableView<Commande> tableCommandes;
    @FXML
    private TableColumn<Commande, Integer> colId;
    @FXML
    private TableColumn<Commande, String> colRef;
    @FXML
    private TableColumn<Commande, String> colDate;
    @FXML
    private TableColumn<Commande, String> colClient;
    @FXML
    private TableColumn<Commande, String> colStatut;
    @FXML
    private TableColumn<Commande, Float> colTotal;
    @FXML
    private Label countLabel;
    @FXML
    private TextArea detailsArea;

    private final CommandeService commandeService = new CommandeService();
    private final LigneCommandeService ligneCommandeService = new LigneCommandeService();
    private final ObservableList<Commande> commandes = FXCollections.observableArrayList();
    private Timeline refreshTimeline;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        setupColumns();
        loadData();

        tableCommandes.getSelectionModel().selectedItemProperty()
                .addListener((obs, oldV, selected) -> showDetails(selected));

        Platform.runLater(() -> {
            if (tableCommandes != null && tableCommandes.getScene() != null) {
                Parent root = tableCommandes.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
        
        startAutoRefresh();
    }

    private void setupColumns() {
        colId.setCellValueFactory(new PropertyValueFactory<>("idCommande"));
        colRef.setCellValueFactory(new PropertyValueFactory<>("reference"));

        colDate.setCellValueFactory(cell -> {
            Commande c = cell.getValue();
            String value = c.getDateCommande() == null
                    ? "-"
                    : c.getDateCommande().format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm"));
            return new SimpleStringProperty(value);
        });

        colClient.setCellValueFactory(cell -> {
            Commande c = cell.getValue();
            return new SimpleStringProperty(
                    (c.getPrenom() == null ? "" : c.getPrenom()) + " " + (c.getNom() == null ? "" : c.getNom()));
        });

        colStatut.setCellValueFactory(new PropertyValueFactory<>("statut"));

        colTotal.setCellValueFactory(new PropertyValueFactory<>("montantTTC"));
        colTotal.setCellFactory(tc -> new TableCell<Commande, Float>() {
            @Override
            protected void updateItem(Float item, boolean empty) {
                super.updateItem(item, empty);
                if (empty || item == null) {
                    setText(null);
                } else {
                    setText(String.format("%.2f DT", item));
                }
            }
        });
    }

    private String lastState = "";

    private void loadData() {
        try {
            List<Commande> list = commandeService.getAllCommandes();
            String currentState = list.stream()
                    .map(c -> c.getIdCommande() + ":" + c.getStatut())
                    .collect(Collectors.joining("|"));

            if (currentState.equals(lastState)) {
                return; // Pas de changement
            }
            lastState = currentState;

            int selectedId = -1;
            Commande selected = tableCommandes.getSelectionModel().getSelectedItem();
            if (selected != null) {
                selectedId = selected.getIdCommande();
            }
            
            commandes.setAll(list);
            tableCommandes.setItems(commandes);
            countLabel.setText(commandes.size() + " commande(s)");
            
            if (selectedId != -1) {
                for (Commande c : commandes) {
                    if (c.getIdCommande() == selectedId) {
                        tableCommandes.getSelectionModel().select(c);
                        break;
                    }
                }
            }
        } catch (Exception e) {
            showAlert(Alert.AlertType.ERROR, "Erreur", "Chargement commandes impossible: " + e.getMessage());
        }
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            loadData();
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }

    private void showDetails(Commande commande) {
        if (commande == null) {
            detailsArea.clear();
            return;
        }

        try {
            List<LigneCommande> lignes = ligneCommandeService.getByCommande(commande.getIdCommande());
            String articles = lignes.stream()
                    .map(l -> {
                        String nom = l.getMateriel() != null ? l.getMateriel().getNom()
                                : ("Materiel #" + l.getIdMateriel());
                        return "- " + nom + " x" + l.getQuantite() + " = " + String.format("%.2f DT", l.getSousTotal());
                    })
                    .collect(Collectors.joining("\n"));

            String detail = "Reference: " + commande.getReference() + "\n"
                    + "Date: "
                    + (commande.getDateCommande() == null ? "-"
                            : commande.getDateCommande().format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm")))
                    + "\n"
                    + "Client: " + commande.getPrenom() + " " + commande.getNom() + "\n"
                    + "CIN: " + commande.getCin() + "\n"
                    + "Telephone: " + safe(commande.getTelephone()) + "\n"
                    + "Email: " + safe(commande.getEmail()) + "\n"
                    + "Adresse: " + safe(commande.getLocalisation()) + "\n"
                    + "Paiement: " + safe(commande.getModePaiement()) + "\n"
                    + "Statut: " + safe(commande.getStatut()) + "\n\n"
                    + "Articles:\n" + articles + "\n\n"
                    + "Montant HT: " + String.format("%.2f DT", commande.getMontantHT()) + "\n"
                    + "TVA: " + String.format("%.2f DT", commande.getMontantTVA()) + "\n"
                    + "Livraison: " + String.format("%.2f DT", commande.getFraisLivraison()) + "\n"
                    + "Total TTC: " + String.format("%.2f DT", commande.getMontantTTC());

            detailsArea.setText(detail);
        } catch (Exception e) {
            detailsArea.setText("Erreur chargement details: " + e.getMessage());
        }
    }

    private String safe(String s) {
        return s == null ? "-" : s;
    }

    @FXML
    private void handleRefresh() {
        loadData();
    }

    @FXML
    private void handleBack() {
        try {
            URL fxml = getClass().getResource("/gui/boutique/materiel_admin.fxml");
            if (fxml == null) {
                showAlert(Alert.AlertType.ERROR, "Erreur", "FXML introuvable: /Boutique/materiel.fxml");
                return;
            }
            Parent root = FXMLLoader.load(fxml);
            Stage stage = (Stage) tableCommandes.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "TuniVoyage - Back Office Materiel");
        } catch (Exception e) {
            showAlert(Alert.AlertType.ERROR, "Erreur", "Retour impossible: " + e.getMessage());
        }
    }

    @FXML
    private void handleValider() {
        Commande selected = tableCommandes.getSelectionModel().getSelectedItem();
        if (selected == null) {
            showAlert(Alert.AlertType.WARNING, "Attention", "Veuillez selectionner une commande a valider.");
            return;
        }

        if ("VALIDEE".equalsIgnoreCase(selected.getStatut())) {
            showAlert(Alert.AlertType.INFORMATION, "Information", "Cette commande est deja validee.");
            return;
        }

        try {
            commandeService.updateStatut(selected.getIdCommande(), "VALIDEE");
            loadData();
            showAlert(Alert.AlertType.INFORMATION, "Succes",
                    "Commande #" + selected.getReference() + " validee avec succes.");
        } catch (Exception e) {
            showAlert(Alert.AlertType.ERROR, "Erreur", "Validation impossible: " + e.getMessage());
        }
    }

    @FXML
    private void goToHome() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/AdminMainDashboard.fxml"));
            Stage stage = (Stage) tableCommandes.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle("TuniVoyage - Administration");
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    private void showAlert(Alert.AlertType type, String title, String message) {
        Alert alert = new Alert(type);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }
}
