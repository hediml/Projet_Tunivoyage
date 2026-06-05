package controllers.boutique;

import controllers.NavbarController;
import utils.UIAnimationUtil;
import entities.boutique.Commande;
import entities.boutique.LigneCommande;
import javafx.application.Platform;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.collections.transformation.FilteredList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import services.boutique.CommandeService;
import services.boutique.LigneCommandeService;
import services.utilisateur.ServiceUser;
import entities.utilisateur.User;

import java.net.URL;
import java.time.format.DateTimeFormatter;
import java.util.List;
import java.util.ResourceBundle;
import java.util.stream.Collectors;
import java.util.regex.Pattern;

public class ClientOrderHistoryController implements Initializable {

    @FXML
    private BorderPane rootPane;
    @FXML
    private VBox navbarContainer;

    @FXML
    private TextField searchField;
    @FXML
    private TableView<Commande> orderTable;
    @FXML
    private TableColumn<Commande, String> refCol;
    @FXML
    private TableColumn<Commande, String> dateCol;
    @FXML
    private TableColumn<Commande, String> statusCol;
    @FXML
    private TableColumn<Commande, Float> totalCol;
    @FXML
    private TableColumn<Commande, String> clientCol;
    @FXML
    private TextArea detailsArea;

    private final CommandeService commandeService = new CommandeService();
    private final LigneCommandeService ligneService = new LigneCommandeService();

    private final ObservableList<Commande> orders = FXCollections.observableArrayList();

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        // Inject shared navbar
        navbarContainer.getChildren().add(0, NavbarController.createNavbar("boutique", rootPane));
        setupInputValidation();
        setupTable();
        loadOrders();
        startAutoRefresh();
        setupSearch();

        Platform.runLater(() -> {
            if (orderTable != null && orderTable.getScene() != null) {
                Parent root = orderTable.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
    }

    private void setupTable() {
        refCol.setCellValueFactory(new PropertyValueFactory<>("reference"));

        dateCol.setCellValueFactory(cell -> {
            Commande c = cell.getValue();
            String date = c.getDateCommande() == null ? "-"
                    : DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm").format(c.getDateCommande());
            return new javafx.beans.property.SimpleStringProperty(date);
        });

        statusCol.setCellValueFactory(new PropertyValueFactory<>("statut"));

        totalCol.setCellValueFactory(new PropertyValueFactory<>("montantTTC"));
        totalCol.setCellFactory(tc -> new TableCell<Commande, Float>() {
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

        clientCol.setCellValueFactory(cell -> {
            Commande c = cell.getValue();
            return new javafx.beans.property.SimpleStringProperty(
                    (c.getPrenom() == null ? "" : c.getPrenom()) + " " + (c.getNom() == null ? "" : c.getNom()));
        });

        orderTable.getSelectionModel().selectedItemProperty()
                .addListener((obs, oldValue, selected) -> showDetails(selected));
    }

    private String lastState = "";
    private javafx.animation.Timeline refreshTimeline;

    private void loadOrders() {
        try {
            User currentUser = ServiceUser.getCurrentUser();
            if (currentUser != null) {
                List<Commande> currentOrders = commandeService.getCommandesByEmail(currentUser.getEmail());
                
                String currentState = currentOrders.stream()
                        .map(c -> c.getIdCommande() + ":" + c.getStatut())
                        .collect(Collectors.joining("|"));
                        
                if (currentState.equals(lastState)) return;
                lastState = currentState;
                
                orders.setAll(currentOrders);
            } else {
                if (!lastState.equals("EMPTY")) {
                    orders.clear();
                    detailsArea.setText("Veuillez vous connecter pour voir vos commandes.");
                    lastState = "EMPTY";
                }
            }
            orderTable.setItems(orders);
        } catch (Exception e) {
            detailsArea.setText("Erreur chargement historique: " + e.getMessage());
        }
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new javafx.animation.Timeline(new javafx.animation.KeyFrame(javafx.util.Duration.seconds(10), e -> {
            loadOrders();
        }));
        refreshTimeline.setCycleCount(javafx.animation.Timeline.INDEFINITE);
        refreshTimeline.play();
    }

    private void setupSearch() {
        FilteredList<Commande> filtered = new FilteredList<>(orders, c -> true);
        searchField.textProperty().addListener((obs, oldValue, query) -> {
            String q = query == null ? "" : query.trim().toLowerCase();
            filtered.setPredicate(c -> {
                if (q.isEmpty()) {
                    return true;
                }
                return contains(c.getReference(), q)
                        || contains(c.getNom(), q)
                        || contains(c.getPrenom(), q)
                        || contains(c.getStatut(), q);
            });
        });
        orderTable.setItems(filtered);
    }

    private void setupInputValidation() {
        if (searchField != null) {
            Pattern pattern = Pattern.compile("[\\p{L}0-9\\s\\-_'.,]{0,120}");
            searchField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }
    }

    private boolean contains(String value, String q) {
        return value != null && value.toLowerCase().contains(q);
    }

    private void showDetails(Commande commande) {
        if (commande == null) {
            detailsArea.clear();
            return;
        }

        try {
            List<LigneCommande> lignes = ligneService.getByCommande(commande.getIdCommande());
            String lines = lignes.stream()
                    .map(l -> {
                        String nom = l.getMateriel() != null ? l.getMateriel().getNom()
                                : ("Materiel #" + l.getIdMateriel());
                        return "- " + nom + " x" + l.getQuantite() + " = " + String.format("%.2f DT", l.getSousTotal());
                    })
                    .collect(Collectors.joining("\n"));

            String details = "Reference: " + commande.getReference() + "\n"
                    + "Date: "
                    + (commande.getDateCommande() == null ? "-"
                            : commande.getDateCommande().format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm")))
                    + "\n"
                    + "Client: " + commande.getPrenom() + " " + commande.getNom() + "\n"
                    + "Statut: " + commande.getStatut() + "\n"
                    + "Paiement: " + commande.getModePaiement() + "\n"
                    + "Adresse: " + commande.getLocalisation() + "\n\n"
                    + "Articles:\n" + lines + "\n\n"
                    + "Montant TTC: " + String.format("%.2f DT", commande.getMontantTTC());

            detailsArea.setText(details);
        } catch (Exception e) {
            detailsArea.setText("Erreur detail commande: " + e.getMessage());
        }
    }

    @FXML
    private void handleBackShop() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/client_shop.fxml"));
            Stage stage = (Stage) orderTable.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);
            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }
            stage.setScene(scene);
            stage.setTitle("TuniVoyage - Boutique");
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
