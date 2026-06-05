package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.collections.transformation.FilteredList;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.stage.Stage;
import javafx.util.Callback;
import services.utilisateur.ServiceUser;
import utils.SceneNavigator;
import java.io.IOException;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.util.List;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;

public class AdminUsersDashboardController {

    @FXML
    private TableView<User> tableUsers;
    @FXML
    private TableColumn<User, Integer> colId;
    @FXML
    private TableColumn<User, String> colUsername;
    @FXML
    private TableColumn<User, String> colEmail;
    @FXML
    private TableColumn<User, LocalDateTime> colDate;
    @FXML
    private TableColumn<User, Void> colAction;
    @FXML
    private TextField txtSearch;

    private ServiceUser userService;
    private ObservableList<User> userList = FXCollections.observableArrayList();
    private Timeline refreshTimeline;

    @FXML
    public void initialize() {
        try {
            userService = new ServiceUser();
            setupTable();
            loadUsers();
            setupSearch();
            startAutoRefresh();
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    private void setupTable() {
        colId.setCellValueFactory(new PropertyValueFactory<>("idUser"));
        colUsername.setCellValueFactory(new PropertyValueFactory<>("username"));
        colEmail.setCellValueFactory(new PropertyValueFactory<>("email"));
        colDate.setCellValueFactory(new PropertyValueFactory<>("createdAt"));

        Callback<TableColumn<User, Void>, TableCell<User, Void>> cellFactory = new Callback<>() {
            @Override
            public TableCell<User, Void> call(final TableColumn<User, Void> param) {
                return new TableCell<>() {
                    private final Button btnDelete = new Button("Supprimer");

                    {
                        btnDelete.setStyle(
                                "-fx-background-color: #f44336; -fx-text-fill: white; -fx-font-weight: bold;");
                        btnDelete.setOnAction((ActionEvent event) -> {
                            User u = getTableView().getItems().get(getIndex());
                            deleteUser(u);
                        });
                    }

                    @Override
                    protected void updateItem(Void item, boolean empty) {
                        super.updateItem(item, empty);
                        if (empty) {
                            setGraphic(null);
                        } else {
                            setGraphic(btnDelete);
                        }
                    }
                };
            }
        };

        colAction.setCellFactory(cellFactory);
    }

    private String lastState = "";

    private void loadUsers() {
        try {
            List<User> users = userService.recuperer();
            String currentState = users.stream()
                    .map(u -> String.valueOf(u.getIdUser()))
                    .collect(java.util.stream.Collectors.joining("|"));

            if (currentState.equals(lastState)) {
                return; // Pas de changement
            }
            lastState = currentState;

            userList.setAll(users);
            tableUsers.setItems(userList);
        } catch (SQLException e) {
            showError("Erreur", "Impossible de charger les utilisateurs: " + e.getMessage());
        }
    }

    private void setupSearch() {
        FilteredList<User> filteredData = new FilteredList<>(userList, p -> true);
        txtSearch.textProperty().addListener((observable, oldValue, newValue) -> {
            filteredData.setPredicate(user -> {
                if (newValue == null || newValue.isEmpty())
                    return true;
                String lowerCaseFilter = newValue.toLowerCase();
                if (user.getUsername().toLowerCase().contains(lowerCaseFilter))
                    return true;
                return user.getEmail().toLowerCase().contains(lowerCaseFilter);
            });
        });
        tableUsers.setItems(filteredData);
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            if (txtSearch == null || txtSearch.getText().isEmpty()) {
                loadUsers();
            }
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }

    private void deleteUser(User user) {
        if (user.getEmail().endsWith(".tunivoyage.com@gmail.com")) {
            showError("Accès refusé", "Vous ne pouvez pas supprimer un administrateur principal.");
            return;
        }

        Alert alert = new Alert(Alert.AlertType.CONFIRMATION);
        alert.setTitle("Confirmation");
        alert.setHeaderText("Supprimer l'utilisateur: " + user.getUsername());
        alert.setContentText("Voulez-vous vraiment supprimer cet utilisateur ? Cette action est définitive.");

        if (alert.showAndWait().orElse(ButtonType.CANCEL) == ButtonType.OK) {
            try {
                userService.supprimer(user.getIdUser());
                loadUsers();
            } catch (SQLException e) {
                showError("Erreur", "Impossible de supprimer l'utilisateur: " + e.getMessage());
            }
        }
    }

    @FXML
    void goBack(ActionEvent event) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/AdminMainDashboard.fxml"));
            Stage stage = (Stage) tableUsers.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "TuniVoyage Admin Panel");
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    void refreshData(ActionEvent event) {
        loadUsers();
    }

    private void showError(String title, String content) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(content);
        alert.showAndWait();
    }
}
