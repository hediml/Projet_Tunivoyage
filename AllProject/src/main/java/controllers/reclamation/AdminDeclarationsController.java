package controllers.reclamation;

import entities.reclamation.Declaration;
import javafx.beans.property.SimpleStringProperty;
import javafx.collections.FXCollections;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.control.cell.PropertyValueFactory;
import javafx.stage.Stage;
import services.reclamation.DeclarationService;

import java.io.IOException;
import java.net.URL;
import java.util.List;
import java.util.ResourceBundle;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;

public class AdminDeclarationsController implements Initializable {

    @FXML
    private TableView<Declaration> reclamationsTable;
    @FXML
    private TableColumn<Declaration, Integer> idCol;
    @FXML
    private TableColumn<Declaration, String> emailCol;
    @FXML
    private TableColumn<Declaration, String> typeCol;
    @FXML
    private TableColumn<Declaration, String> dateCol;
    @FXML
    private TableColumn<Declaration, String> statutCol;

    @FXML
    private TextArea detailsArea;
    @FXML
    private TextArea responseArea;
    @FXML
    private Button sendResponseBtn;

    private final DeclarationService service = new DeclarationService();
    private ObservableList<Declaration> declarations = FXCollections.observableArrayList();
    private Declaration selected;
    private Timeline refreshTimeline;

    @Override
    public void initialize(URL url, ResourceBundle rb) {
        setupColumns();
        loadData();
        setupSelection();
        startAutoRefresh();
    }

    private void setupColumns() {
        idCol.setCellValueFactory(new PropertyValueFactory<>("id"));
        typeCol.setCellValueFactory(new PropertyValueFactory<>("type"));
        emailCol.setCellValueFactory(new PropertyValueFactory<>("emailClient"));
        dateCol.setCellValueFactory(data -> new SimpleStringProperty(data.getValue().getDateAffichage()));
        statutCol.setCellValueFactory(data -> new SimpleStringProperty(data.getValue().getStatutAffichage()));

        reclamationsTable.setItems(declarations);
    }

    private void setupSelection() {
        reclamationsTable.getSelectionModel().selectedItemProperty().addListener((obs, old, sel) -> {
            if (sel == null)
                return;
            selected = sel;

            if ("non_lu".equals(sel.getStatut())) {
                service.marquerLu(sel.getId());
                sel.setStatut("lu");
                reclamationsTable.refresh();
            }

            detailsArea.setText(sel.getMessage());
            responseArea.setDisable(false);
            sendResponseBtn.setDisable(false);

            if (sel.getReponseAdmin() != null) {
                responseArea.setText(sel.getReponseAdmin());
            } else {
                responseArea.clear();
            }
        });
    }

    private String lastState = "";

    private void loadData() {
        List<Declaration> list = service.getAll();
        String currentState = list.stream()
                .map(d -> d.getId() + ":" + d.getStatut())
                .collect(java.util.stream.Collectors.joining("|"));

        if (currentState.equals(lastState)) {
            return; // Pas de changement, on ne rafraîchit pas l'interface
        }
        lastState = currentState;

        int selectedId = (selected != null) ? selected.getId() : -1;
        declarations.setAll(list);
        
        if (selectedId != -1) {
            for (Declaration d : declarations) {
                if (d.getId() == selectedId) {
                    reclamationsTable.getSelectionModel().select(d);
                    break;
                }
            }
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

    @FXML
    private void onSendResponse() {
        if (selected == null)
            return;
        String reponse = responseArea.getText().trim();
        if (reponse.isEmpty())
            return;

        if (service.repondre(selected.getId(), reponse, selected)) {
            selected.setStatut("repondu");
            selected.setReponseAdmin(reponse);
            reclamationsTable.refresh();
            Alert a = new Alert(Alert.AlertType.INFORMATION, "Réponse envoyée !");
            a.showAndWait();
        }
    }

    @FXML
    private void onOpenAttachment() {
        if (selected == null) {
            Alert a = new Alert(Alert.AlertType.WARNING, "Veuillez sélectionner une réclamation.");
            a.showAndWait();
            return;
        }
        
        String pieceJointe = selected.getPieceJointe();
        if (pieceJointe == null || pieceJointe.trim().isEmpty()) {
            Alert a = new Alert(Alert.AlertType.INFORMATION, "Cette réclamation n'a pas de pièce jointe.");
            a.showAndWait();
            return;
        }

        // Le répertoire par défaut où Symfony enregistre les fichiers
        String basePath = "C:/Users/HP/hedi_WEB64/public/uploads/reclamations/";
        java.io.File file = new java.io.File(basePath + pieceJointe);

        if (!file.exists()) {
            Alert a = new Alert(Alert.AlertType.ERROR, "Le fichier de la pièce jointe est introuvable sur le disque : \n" + file.getAbsolutePath());
            a.showAndWait();
            return;
        }

        try {
            if (java.awt.Desktop.isDesktopSupported()) {
                java.awt.Desktop.getDesktop().open(file);
            } else {
                Alert a = new Alert(Alert.AlertType.ERROR, "L'ouverture de fichier n'est pas supportée sur ce système.");
                a.showAndWait();
            }
        } catch (IOException e) {
            e.printStackTrace();
            Alert a = new Alert(Alert.AlertType.ERROR, "Impossible d'ouvrir le fichier : " + e.getMessage());
            a.showAndWait();
        }
    }

    @FXML
    private void onBackToHome() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/AdminMainDashboard.fxml"));
            Stage stage = (Stage) reclamationsTable.getScene().getWindow();
            stage.setScene(new Scene(root));
        } catch (IOException e) {
            e.printStackTrace();
        }
    }
}
