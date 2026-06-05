package controllers.reclamation;

import entities.reclamation.Declaration;
import entities.utilisateur.User;
import javafx.beans.property.SimpleStringProperty;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.stage.Stage;
import javafx.scene.layout.BorderPane;
import controllers.NavbarController;
import javafx.fxml.Initializable;
import java.net.URL;
import java.util.ResourceBundle;
import services.reclamation.DeclarationService;
import services.utilisateur.ServiceUser;

import java.io.IOException;
import java.util.List;

public class MesReclamationsController implements Initializable {

    @FXML
    private BorderPane rootPane;
    @FXML
    private javafx.scene.layout.VBox navbarContainer;

    @FXML
    private TableView<Declaration> reclamationsTable;
    @FXML
    private TableColumn<Declaration, String> dateCol;
    @FXML
    private TableColumn<Declaration, String> typeCol;
    @FXML
    private TableColumn<Declaration, String> messageCol;
    @FXML
    private TableColumn<Declaration, String> statutCol;
    @FXML
    private TableColumn<Declaration, String> reponseCol;

    private final DeclarationService service = new DeclarationService();
    private ObservableList<Declaration> declarationsList = FXCollections.observableArrayList();

    @Override
    public void initialize(URL url, ResourceBundle rb) {
        if (navbarContainer != null) {
            navbarContainer.getChildren().add(0, NavbarController.createNavbar("reclamations", rootPane));
        } else if (rootPane != null) {
            NavbarController.injectNavbar(rootPane, "reclamations");
        }
        setupColumns();
        loadData();
    }

    private void setupColumns() {
        dateCol.setCellValueFactory(data -> new SimpleStringProperty(data.getValue().getDateAffichage()));
        typeCol.setCellValueFactory(new PropertyValueFactory<>("type"));
        messageCol.setCellValueFactory(new PropertyValueFactory<>("message"));
        statutCol.setCellValueFactory(data -> new SimpleStringProperty(data.getValue().getStatutAffichage()));
        reponseCol.setCellValueFactory(new PropertyValueFactory<>("reponseAdmin"));

        reclamationsTable.setItems(declarationsList);
    }

    private void loadData() {
        User current = ServiceUser.getCurrentUser();
        if (current != null) {
            List<Declaration> list = service.getByEmail(current.getEmail());
            declarationsList.setAll(list);
        }
    }

    @FXML
    private void onNewReclamation() {
        loadScene("/gui/reclamation/form_reclamation.fxml", "TuniVoyage - Nouvelle Réclamation");
    }

    @FXML
    private void onBackToHome() {
        loadScene("/gui/Accueil.fxml", "TuniVoyage - Accueil");
    }

    private void loadScene(String fxml, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxml));
            Stage stage = (Stage) reclamationsTable.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle(title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }
}
