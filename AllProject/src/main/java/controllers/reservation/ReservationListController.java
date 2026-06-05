package controllers.reservation;

import controllers.NavbarController;
import entities.reservation.Reservation;
import entities.utilisateur.User;
import javafx.beans.property.SimpleStringProperty;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.collections.transformation.FilteredList;
import javafx.collections.transformation.SortedList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.ButtonType;
import javafx.scene.control.ComboBox;
import javafx.scene.control.DatePicker;
import javafx.scene.control.Dialog;
import javafx.scene.control.Label;
import javafx.scene.control.Spinner;
import javafx.scene.control.SpinnerValueFactory;
import javafx.scene.control.TableColumn;
import javafx.scene.control.TableView;
import javafx.scene.control.TextField;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.GridPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.stage.Stage;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;
import services.reservation.ReservationService;
import services.utilisateur.ServiceUser;

import java.io.IOException;
import java.net.URL;
import java.time.LocalDate;
import java.util.List;
import java.util.ResourceBundle;

public class ReservationListController implements Initializable {

    @FXML
    private BorderPane rootPane;

    @FXML
    private TableView<Reservation> reservationsTable;
    @FXML
    private TableColumn<Reservation, String> destCol;
    @FXML
    private TableColumn<Reservation, String> dateSouhaiteeCol;
    @FXML
    private TableColumn<Reservation, String> nomUserCol;
    @FXML
    private TableColumn<Reservation, Integer> participantsCol;
    @FXML
    private TableColumn<Reservation, String> statutCol;

    @FXML
    private TextField searchGlobalField;
    @FXML
    private ComboBox<String> statusFilterCombo;
    @FXML
    private Button cancelBtn;
    @FXML
    private Button editBtn;
    @FXML
    private Button validateBtn;
    @FXML
    private Button refuseBtn;
    @FXML
    private Button backBtn;

    private final ReservationService service = new ReservationService();
    private final ObservableList<Reservation> masterList = FXCollections.observableArrayList();
    private FilteredList<Reservation> filteredList;
    private SortedList<Reservation> sortedList;
    private Timeline refreshTimeline;

    @FXML
    private javafx.scene.layout.VBox navbarContainer;

    @Override
    public void initialize(URL url, ResourceBundle rb) {
        User current = ServiceUser.getCurrentUser();
        boolean isAdmin = current != null && current.isAdmin();

        // Only inject client navbar if NOT admin
        if (!isAdmin) {
            if (navbarContainer != null) {
                navbarContainer.getChildren().add(0, NavbarController.createNavbar("reservations", rootPane));
            } else {
                NavbarController.injectNavbar(rootPane, "reservations");
            }
        }

        // Handle Admin-only UI elements
        if (backBtn != null) {
            backBtn.setVisible(isAdmin);
            backBtn.setManaged(isAdmin);
        }

        setupColumns();
        setupFilters();
        setupSelection();
        loadData();
        startAutoRefresh();

        if (isAdmin) {
            validateBtn.setVisible(true);
            validateBtn.setManaged(true);
            refuseBtn.setVisible(true);
            refuseBtn.setManaged(true);
        }
    }

    private void setupColumns() {
        destCol.setCellValueFactory(data -> new SimpleStringProperty(safe(data.getValue().getDestinationNom())));
        dateSouhaiteeCol.setCellValueFactory(data -> new SimpleStringProperty(
                data.getValue().getDate() == null ? "" : data.getValue().getDate().toString()));
        nomUserCol.setCellValueFactory(data -> new SimpleStringProperty(safe(data.getValue().getNomClient())));
        participantsCol.setCellValueFactory(data -> new javafx.beans.property.SimpleObjectProperty<>(
                data.getValue().getNbParticipants()));
        statutCol.setCellValueFactory(data -> new SimpleStringProperty(safe(data.getValue().getStatutAffichage())));

        // Sorting by click on destination/date columns
        destCol.setSortable(true);
        dateSouhaiteeCol.setSortable(true);
    }

    private void setupFilters() {
        statusFilterCombo.setItems(FXCollections.observableArrayList("Tous", "en_attente", "validee", "refusee"));
        statusFilterCombo.setValue("Tous");

        filteredList = new FilteredList<>(masterList, r -> true);
        sortedList = new SortedList<>(filteredList);
        sortedList.comparatorProperty().bind(reservationsTable.comparatorProperty());
        reservationsTable.setItems(sortedList);

        // Real-time destination search
        searchGlobalField.textProperty().addListener((obs, oldVal, newVal) -> applyFilters());
        statusFilterCombo.valueProperty().addListener((obs, oldVal, newVal) -> applyFilters());
    }

    private void setupSelection() {
        reservationsTable.getSelectionModel().selectedItemProperty().addListener((obs, old, sel) -> {
            boolean selected = sel != null;
            if (!selected) {
                cancelBtn.setDisable(true);
                editBtn.setDisable(true);
                validateBtn.setDisable(true);
                refuseBtn.setDisable(true);
                return;
            }

            boolean canCancel = isPending(sel);
            boolean canEdit = isPending(sel) || isValidated(sel);
            cancelBtn.setDisable(!canCancel);
            editBtn.setDisable(!canEdit);
            validateBtn.setDisable(!isPending(sel));
            refuseBtn.setDisable(!isPending(sel));
        });
    }

    private boolean isPending(Reservation r) {
        return normalizeStatus(r.getStatut()).equals("en_attente");
    }

    private boolean isValidated(Reservation r) {
        return normalizeStatus(r.getStatut()).equals("validee");
    }

    private String normalizeStatus(String status) {
        if (status == null) {
            return "";
        }
        return status.toLowerCase()
                .replace("é", "e")
                .replace("è", "e")
                .replace("ê", "e")
                .replace("à", "a")
                .replace("ù", "u");
    }

    private void applyFilters() {
        String search = searchGlobalField.getText() == null ? "" : searchGlobalField.getText().trim().toLowerCase();
        String statusFilter = statusFilterCombo.getValue() == null ? "Tous" : statusFilterCombo.getValue();
        String normalizedStatusFilter = normalizeStatus(statusFilter);

        filteredList.setPredicate(r -> {
            boolean matchesDestination = safe(r.getDestinationNom()).toLowerCase().contains(search);
            boolean matchesStatus = "tous".equals(normalizedStatusFilter)
                    || normalizeStatus(r.getStatut()).equals(normalizedStatusFilter);
            return matchesDestination && matchesStatus;
        });
    }

    private String lastState = "";

    private void loadData() {
        User current = ServiceUser.getCurrentUser();
        if (current == null) {
            return;
        }

        List<Reservation> list = current.isAdmin() ? service.getAll() : service.getByEmail(current.getEmail());
        
        String currentState = list.stream()
                .map(r -> r.getId() + ":" + r.getStatut())
                .collect(java.util.stream.Collectors.joining("|"));

        if (currentState.equals(lastState)) {
            return; // Pas de changement
        }
        lastState = currentState;

        int selectedId = -1;
        Reservation selected = reservationsTable.getSelectionModel().getSelectedItem();
        if (selected != null) {
            selectedId = selected.getId();
        }

        masterList.setAll(list);
        applyFilters();

        if (selectedId != -1) {
            for (Reservation r : sortedList) {
                if (r.getId() == selectedId) {
                    reservationsTable.getSelectionModel().select(r);
                    break;
                }
            }
        }
    }

    @FXML
    private void onFilter() {
        applyFilters();
    }

    @FXML
    private void onResetFilter() {
        searchGlobalField.clear();
        statusFilterCombo.setValue("Tous");
        applyFilters();
    }

    @FXML
    private void onCancelReservation() {
        Reservation selected = reservationsTable.getSelectionModel().getSelectedItem();
        if (selected == null) {
            return;
        }

        Alert alert = new Alert(Alert.AlertType.CONFIRMATION,
                "Voulez-vous vraiment annuler cette reservation ?",
                ButtonType.YES, ButtonType.NO);
        alert.showAndWait().ifPresent(response -> {
            if (response == ButtonType.YES) {
                if (service.annuler(selected.getId())) {
                    loadData();
                }
            }
        });
    }

    @FXML
    private void onEditReservation() {
        Reservation selected = reservationsTable.getSelectionModel().getSelectedItem();
        if (selected == null) {
            return;
        }

        Dialog<ButtonType> dialog = new Dialog<>();
        dialog.setTitle("Modifier Reservation");
        dialog.setHeaderText("Mettez a jour votre reservation");
        dialog.getDialogPane().getButtonTypes().addAll(ButtonType.OK, ButtonType.CANCEL);

        DatePicker datePicker = new DatePicker(selected.getDate());
        datePicker.setDayCellFactory(picker -> new javafx.scene.control.DateCell() {
            @Override
            public void updateItem(LocalDate item, boolean empty) {
                super.updateItem(item, empty);
                setDisable(empty || item.isBefore(LocalDate.now()));
            }
        });

        Spinner<Integer> participantsSpinner = new Spinner<>();
        participantsSpinner.setValueFactory(new SpinnerValueFactory.IntegerSpinnerValueFactory(1, 20,
                Math.max(1, selected.getNbParticipants())));
        participantsSpinner.setEditable(true);

        TextField phoneField = new TextField(safe(selected.getTelephone()));
        phoneField.setPromptText("Telephone (8 chiffres)");

        GridPane form = new GridPane();
        form.setHgap(12);
        form.setVgap(10);
        form.add(new Label("Destination"), 0, 0);
        form.add(new Label(safe(selected.getDestinationNom())), 1, 0);
        form.add(new Label("Date"), 0, 1);
        form.add(datePicker, 1, 1);
        form.add(new Label("Participants"), 0, 2);
        form.add(participantsSpinner, 1, 2);
        form.add(new Label("Telephone"), 0, 3);
        form.add(phoneField, 1, 3);
        GridPane.setHgrow(datePicker, Priority.ALWAYS);
        GridPane.setHgrow(participantsSpinner, Priority.ALWAYS);
        GridPane.setHgrow(phoneField, Priority.ALWAYS);

        dialog.getDialogPane().setContent(form);

        dialog.showAndWait().ifPresent(btn -> {
            if (btn != ButtonType.OK) {
                return;
            }

            LocalDate newDate = datePicker.getValue();
            if (newDate == null || newDate.isBefore(LocalDate.now())) {
                showWarning("Date invalide", "Veuillez choisir une date valide.");
                return;
            }

            String phone = phoneField.getText() == null ? "" : phoneField.getText().trim();
            if (!phone.isEmpty() && !phone.matches("\\d{8}")) {
                showWarning("Telephone invalide", "Le telephone doit contenir 8 chiffres.");
                return;
            }

            Reservation updated = copyReservation(selected);
            updated.setDate(newDate);
            updated.setNbParticipants(participantsSpinner.getValue());
            updated.setTelephone(phone);

            // Important: modification becomes pending again, visible for admin.
            boolean ok = service.modifierAvecResoumission(updated);
            if (ok) {
                new Alert(Alert.AlertType.INFORMATION,
                        "Modification enregistree. Votre reservation est remise en attente de validation admin.")
                        .showAndWait();
                loadData();
            } else {
                showWarning("Echec", "Impossible d'enregistrer la modification.");
            }
        });
    }

    private Reservation copyReservation(Reservation source) {
        Reservation r = new Reservation();
        r.setId(source.getId());
        r.setDestinationId(source.getDestinationId());
        r.setDestinationNom(source.getDestinationNom());
        r.setDate(source.getDate());
        r.setNbParticipants(source.getNbParticipants());
        r.setTypeTerrain(source.getTypeTerrain());
        r.setDifficulte(source.getDifficulte());
        r.setNomClient(source.getNomClient());
        r.setEmail(source.getEmail());
        r.setTelephone(source.getTelephone());
        r.setStatut(source.getStatut());
        return r;
    }

    @FXML
    private void onValidateReservation() {
        Reservation selected = reservationsTable.getSelectionModel().getSelectedItem();
        if (selected != null && service.changerStatut(selected.getId(), "validee")) {
            loadData();
        }
    }

    @FXML
    private void onRefuseReservation() {
        Reservation selected = reservationsTable.getSelectionModel().getSelectedItem();
        if (selected != null && service.changerStatut(selected.getId(), "refusee")) {
            loadData();
        }
    }

    @FXML
    private void onBackToHome() {
        User current = ServiceUser.getCurrentUser();
        if (current != null && current.isAdmin()) {
            loadScene("/gui/AdminMainDashboard.fxml", "Tableau de Bord Administratif");
        } else {
            loadScene("/gui/Accueil.fxml", "TuniVoyage - Accueil");
        }
    }

    private void loadScene(String fxml, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxml));
            Stage stage = (Stage) reservationsTable.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle(title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private void showWarning(String title, String message) {
        Alert alert = new Alert(Alert.AlertType.WARNING, message);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.showAndWait();
    }

    private String safe(String value) {
        return value == null ? "" : value;
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            if (searchGlobalField == null || searchGlobalField.getText().isEmpty()) {
                loadData();
            }
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }
}
