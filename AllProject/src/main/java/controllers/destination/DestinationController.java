package controllers.destination;

import controllers.NavbarController;
import entities.destination.Destination;
import entities.destination.TypeDestination;
import entities.utilisateur.User;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.control.TextField;
import javafx.scene.control.ToggleButton;
import javafx.scene.control.ToggleGroup;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.FlowPane;
import javafx.stage.Stage;
import javafx.util.Duration;
import services.destination.DestinationService;
import services.destination.TypeDestinationService;
import services.utilisateur.ServiceUser;

import java.io.IOException;
import java.net.URL;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Map;
import java.util.ResourceBundle;
import java.util.stream.Collectors;

public class DestinationController implements Initializable {
    @FXML
    private BorderPane rootPane;
    @FXML
    private javafx.scene.layout.VBox navbarContainer;

    @FXML
    private TextField searchField;
    @FXML
    private Label lblUsername;
    @FXML
    private FlowPane regionFilters;
    @FXML
    private FlowPane difficulteFilters;
    @FXML
    private FlowPane terrainFilters;
    @FXML
    private FlowPane cardsPane;
    @FXML
    private Label countLabel;
    @FXML
    private Button addBtn;
    @FXML
    private Button backBtn;

    private final DestinationService destinationService = new DestinationService();
    private final TypeDestinationService typeService = new TypeDestinationService();

    private final ToggleGroup regionGroup = new ToggleGroup();
    private final ToggleGroup terrainGroup = new ToggleGroup();
    private final ToggleGroup difficulteGroup = new ToggleGroup();

    private Timeline refreshTimeline;
    private String lastState = "";

    @Override
    public void initialize(URL url, ResourceBundle rb) {
        User current = ServiceUser.getCurrentUser();
        boolean isAdmin = current != null && current.isAdmin();

        if (!isAdmin) {
            if (navbarContainer != null) {
                navbarContainer.getChildren().add(0, NavbarController.createNavbar("destinations", rootPane));
            } else {
                NavbarController.injectNavbar(rootPane, "destinations");
            }
        }

        if (backBtn != null) {
            backBtn.setVisible(isAdmin);
            backBtn.setManaged(isAdmin);
        }

        if (addBtn != null) {
            addBtn.setVisible(isAdmin);
            addBtn.setManaged(isAdmin);
        }

        try {
            if (current != null && lblUsername != null) {
                lblUsername.setText(current.getUsername());
            }

            new Thread(() -> {
                try {
                    setupFilters();
                    javafx.application.Platform.runLater(this::refreshList);
                    javafx.application.Platform.runLater(this::startAutoRefresh);
                } catch (Exception e) {
                    e.printStackTrace();
                }
            }).start();
        } catch (Exception e) {
            e.printStackTrace();
            javafx.application.Platform.runLater(() -> {
                Alert alert = new Alert(Alert.AlertType.ERROR);
                alert.setTitle("Erreur critique");
                alert.setHeaderText("Erreur d'initialisation");
                alert.setContentText("Une erreur est survenue lors du chargement des destinations: " + e.getMessage());
                alert.show();
            });
        }
    }

    @FXML
    private void onAddDestination() {
        loadScene("/gui/destination/form_destination.fxml", "Ajouter une destination");
    }

    private void setupFilters() {
        List<TypeDestination> types = typeService.findAll();
        List<Destination> allDestinations = destinationService.getAll();
        Map<Integer, String> availableTypes = new LinkedHashMap<>();
        for (Destination d : allDestinations) {
            if (d.getTypeDestinationId() > 0 && d.getTypeDestination() != null && d.getTypeDestination().getNom() != null) {
                String typeName = d.getTypeDestination().getNom().trim();
                if (!typeName.isEmpty()) {
                    availableTypes.put(d.getTypeDestinationId(), typeName);
                }
            }
        }

        javafx.application.Platform.runLater(() -> {
            regionFilters.getChildren().clear();
            String[] regions = {"Grand Tunis", "Cap Bon", "Nord-Ouest", "Sahel", "Centre", "Sud-Ouest", "Sud-Est"};
            for (String r : regions) {
                ToggleButton b = new ToggleButton(r);
                b.setToggleGroup(regionGroup);
                b.setUserData(r);
                b.setOnAction(e -> refreshList());
                regionFilters.getChildren().add(b);
            }

            terrainFilters.getChildren().clear();
            if (availableTypes.isEmpty()) {
                for (TypeDestination t : types) {
                    if (t.getNom() == null || t.getNom().trim().isEmpty()) {
                        continue;
                    }
                    ToggleButton b = new ToggleButton(t.getNom().trim());
                    b.setToggleGroup(terrainGroup);
                    b.setUserData(t.getId());
                    b.setOnAction(e -> refreshList());
                    terrainFilters.getChildren().add(b);
                }
            } else {
                for (Map.Entry<Integer, String> entry : availableTypes.entrySet()) {
                    ToggleButton b = new ToggleButton(entry.getValue());
                    b.setToggleGroup(terrainGroup);
                    b.setUserData(entry.getKey());
                    b.setOnAction(e -> refreshList());
                    terrainFilters.getChildren().add(b);
                }
            }

            difficulteFilters.getChildren().clear();
            String[] diffs = {"Facile", "Modérée", "Difficile"};
            for (String d : diffs) {
                ToggleButton b = new ToggleButton(d);
                b.setToggleGroup(difficulteGroup);
                b.setUserData(d);
                b.setOnAction(e -> refreshList());
                difficulteFilters.getChildren().add(b);
            }

            searchField.textProperty().addListener((o, a, b) -> refreshList());
        });
    }

    private void refreshList() {
        String search = searchField != null ? searchField.getText() : "";
        String region = regionGroup.getSelectedToggle() != null ? (String) regionGroup.getSelectedToggle().getUserData() : null;
        Integer typeId = terrainGroup.getSelectedToggle() != null ? (Integer) terrainGroup.getSelectedToggle().getUserData() : null;
        String diff = difficulteGroup.getSelectedToggle() != null ? (String) difficulteGroup.getSelectedToggle().getUserData() : null;

        new Thread(() -> {
            try {
                List<Destination> destinations = destinationService.findByFilters(search, region, typeId, diff);
                String currentState = destinations.stream()
                        .map(d -> String.valueOf(d.getId()))
                        .collect(Collectors.joining("|"));

                javafx.application.Platform.runLater(() -> {
                    if (currentState.equals(lastState)) {
                        return;
                    }
                    lastState = currentState;

                    if (countLabel != null) {
                        countLabel.setText(destinations.size() + " destinations trouvées");
                    }

                    cardsPane.getChildren().clear();
                    for (Destination d : destinations) {
                        cardsPane.getChildren().add(DestinationCardBuilder.build(d, this::openDetail, this::refreshList));
                    }
                });
            } catch (Exception e) {
                e.printStackTrace();
            }
        }).start();
    }

    private void openDetail(Destination d) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/destination/detail_destination.fxml"));
            Parent root = loader.load();
            DetailDestinationController ctrl = loader.getController();
            ctrl.setDestination(d);

            javafx.scene.Scene currentScene = cardsPane != null ? cardsPane.getScene() : null;
            if (currentScene == null && rootPane != null) {
                currentScene = rootPane.getScene();
            }
            if (currentScene == null) {
                throw new IllegalStateException("Scene indisponible au moment de l'ouverture du détail.");
            }
            Stage stage = (Stage) currentScene.getWindow();
            stage.setScene(new javafx.scene.Scene(root));
            stage.setTitle(d.getNom() + " - Détails");
        } catch (Exception e) {
            e.printStackTrace();
            Alert alert = new Alert(Alert.AlertType.ERROR, "Erreur chargement détails: " + e.getMessage());
            alert.show();
        }
    }

    @FXML
    private void backToHome() {
        User current = ServiceUser.getCurrentUser();
        if (current != null && current.isAdmin()) {
            loadScene("/gui/AdminMainDashboard.fxml", "Tableau de bord administratif");
        } else {
            loadScene("/gui/Accueil.fxml", "TuniVoyage - Accueil");
        }
    }

    @FXML
    private void onMyReservations() {
        loadScene("/gui/reservation/mes_reservations.fxml", "Mes réservations");
    }

    @FXML
    private void onReclamation() {
        loadScene("/gui/reclamation/form_reclamation.fxml", "Envoyer une réclamation");
    }

    private void loadScene(String fxml, String title) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource(fxml));
            Parent root = loader.load();
            Stage stage = (Stage) searchField.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle(title);
            stage.centerOnScreen();
        } catch (IOException e) {
            e.printStackTrace();
            Alert alert = new Alert(Alert.AlertType.ERROR, "Erreur de navigation: " + e.getMessage());
            alert.show();
        }
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            if (searchField == null || searchField.getText().isEmpty()) {
                refreshList();
            }
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }
}
