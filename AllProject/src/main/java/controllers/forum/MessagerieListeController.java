package controllers.forum;

import entities.forum.Conversation;
import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Insets;
import javafx.geometry.Pos;
import javafx.scene.Parent;
import javafx.scene.control.Label;
import javafx.scene.control.ScrollPane;
import javafx.scene.control.TextField;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.scene.layout.Region;
import javafx.scene.layout.StackPane;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import services.utilisateur.ServiceUser;
import utils.SceneNavigator;

import java.io.IOException;
import java.sql.SQLException;
import java.util.List;

public class MessagerieListeController {
    @FXML
    private VBox conversationsContainer;
    @FXML
    private ScrollPane scrollPane;
    @FXML
    private TextField txtSearch;
    @FXML
    private Label lblTotalUnread;

    @FXML
    private javafx.scene.layout.BorderPane rootPane;

    private User currentUser;
    private final services.forum.ServiceMessage msgService = new services.forum.ServiceMessage();

    @FXML
    public void initialize() {
        if (rootPane != null) {
            controllers.NavbarController.injectNavbar(rootPane, "messages");
        }
        
        currentUser = ServiceUser.getCurrentUser();
        if (currentUser == null) {
            // User not logged in — show empty state and return
            Label notLoggedIn = new Label("Veuillez vous connecter pour accéder à la messagerie.");
            notLoggedIn.setStyle("-fx-text-fill: #e53935; -fx-font-size: 14; -fx-alignment: center;");
            notLoggedIn.setAlignment(javafx.geometry.Pos.CENTER);
            conversationsContainer.getChildren().add(notLoggedIn);
            if (lblTotalUnread != null) lblTotalUnread.setVisible(false);
            return;
        }

        chargerConversations();

        refreshTimeline = new javafx.animation.Timeline(new javafx.animation.KeyFrame(javafx.util.Duration.seconds(5), e -> {
            chargerConversations();
        }));
        refreshTimeline.setCycleCount(javafx.animation.Timeline.INDEFINITE);
        refreshTimeline.play();

        if (txtSearch != null) {
            txtSearch.textProperty().addListener((obs, oldValue, newValue) -> filtrerConversations(newValue));
        }
    }

    private String lastState = "";
    private javafx.animation.Timeline refreshTimeline;

    private void chargerConversations() {
        try {
            int totalUnread = msgService.getUnreadTotal(currentUser.getIdUser());
            if (totalUnread > 0) {
                lblTotalUnread.setText(String.valueOf(totalUnread));
                lblTotalUnread.setVisible(true);
            } else {
                lblTotalUnread.setVisible(false);
            }

            List<Conversation> conversations = msgService.getConversations(currentUser.getIdUser());
            if (conversations == null || conversations.isEmpty()) {
                if (!lastState.equals("EMPTY")) {
                    conversationsContainer.getChildren().clear();
                    Label empty = new Label("Aucune conversation\nCommencez a discuter avec quelqu'un !");
                    empty.setStyle("-fx-text-fill: #81c784; -fx-font-size: 14; -fx-alignment: center;");
                    empty.setAlignment(Pos.CENTER);
                    conversationsContainer.getChildren().add(empty);
                    lastState = "EMPTY";
                }
                return;
            }

            String currentState = conversations.stream()
                    .map(c -> c.getOtherUserId() + ":" + c.getLastMessage() + ":" + c.getUnreadCount() + ":" + c.isOnline())
                    .collect(java.util.stream.Collectors.joining("|"));

            if (currentState.equals(lastState)) {
                return;
            }
            lastState = currentState;

            conversationsContainer.getChildren().clear();
            conversations.forEach(this::creerCarteConversation);
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    private void creerCarteConversation(Conversation conversation) {
        HBox card = new HBox(10);
        card.setAlignment(Pos.CENTER_LEFT);
        card.setPadding(new Insets(12, 15, 12, 15));
        card.setStyle(
                "-fx-background-color: " + (conversation.getUnreadCount() > 0 ? "#c8e6c9" : "white") + "; "
                        + "-fx-cursor: hand; -fx-border-color: #e8f5e9; -fx-border-width: 0 0 1 0;");
        card.setOnMouseClicked(event -> ouvrirConversation(conversation));

        StackPane avatar = new StackPane();
        avatar.setStyle("-fx-background-color: " + (conversation.isOnline() ? "#4caf50" : "#81c784") + "; "
                + "-fx-background-radius: 50%; -fx-min-width: 50; -fx-min-height: 50;");
        Label initialLabel = new Label(conversation.getOtherUsername().substring(0, 1).toUpperCase());
        initialLabel.setStyle("-fx-text-fill: white; -fx-font-size: 20; -fx-font-weight: bold;");
        avatar.getChildren().add(initialLabel);

        VBox info = new VBox(5);
        info.setAlignment(Pos.CENTER_LEFT);
        HBox.setHgrow(info, Priority.ALWAYS);

        HBox header = new HBox(10);
        header.setAlignment(Pos.CENTER_LEFT);
        Label nameLabel = new Label(conversation.getOtherUsername());
        nameLabel.setStyle("-fx-font-weight: bold; -fx-font-size: 14; -fx-text-fill: #1b5e20;");
        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);
        Label timeLabel = new Label(conversation.getFormattedTime());
        timeLabel.setStyle("-fx-text-fill: #81c784; -fx-font-size: 11;");
        header.getChildren().addAll(nameLabel, spacer, timeLabel);

        String lastMessage = conversation.getLastMessage() != null ? conversation.getLastMessage() : "";
        if (lastMessage.length() > 30) {
            lastMessage = lastMessage.substring(0, 30) + "...";
        }

        Label previewLabel = new Label(lastMessage);
        previewLabel.setStyle(
                "-fx-text-fill: " + (conversation.getUnreadCount() > 0 ? "#1b5e20" : "#81c784") + "; -fx-font-size: 12;");

        info.getChildren().addAll(header, previewLabel);

        if (conversation.getUnreadCount() > 0) {
            Label badge = new Label(String.valueOf(conversation.getUnreadCount()));
            badge.setStyle("-fx-background-color: #f44336; -fx-text-fill: white; -fx-font-weight: bold; "
                    + "-fx-padding: 2 8; -fx-background-radius: 10; -fx-font-size: 11;");
            card.getChildren().addAll(avatar, info, badge);
        } else {
            card.getChildren().addAll(avatar, info);
        }

        card.setOnMouseEntered(event -> card.setStyle(card.getStyle().replace("white", "#f1f8e9")));
        card.setOnMouseExited(event -> card.setStyle(card.getStyle().replace(
                "#f1f8e9",
                conversation.getUnreadCount() > 0 ? "#c8e6c9" : "white")));

        conversationsContainer.getChildren().add(card);
    }

    private void ouvrirConversation(Conversation conversation) {
        try {
            ServiceUser serviceUser = new ServiceUser();
            User otherUser = serviceUser.getById(conversation.getOtherUserId());
            if (otherUser == null) {
                return;
            }

            msgService.marquerLu(conversation.getOtherUserId(), currentUser.getIdUser());

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/forum/Messagerie.fxml"));
            Parent root = loader.load();
            MessagerieController controller = loader.getController();
            controller.setCorrespondant(otherUser);

            Stage stage = (Stage) conversationsContainer.getScene().getWindow();
            SceneNavigator.navigate(stage, root, otherUser.getUsername());
        } catch (Exception e) {
            e.printStackTrace();
        }
    }

    private void filtrerConversations(String filter) {
        if (filter == null || filter.isEmpty()) {
            chargerConversations();
            return;
        }

        conversationsContainer.getChildren().removeIf(node -> {
            if (!(node instanceof HBox)) {
                return false;
            }
            HBox card = (HBox) node;
            if (card.getChildren().size() < 2) {
                return false;
            }

            VBox info = (VBox) card.getChildren().get(1);
            HBox header = (HBox) info.getChildren().get(0);
            Label name = (Label) header.getChildren().get(0);
            return !name.getText().toLowerCase().contains(filter.toLowerCase());
        });
    }

    @FXML
    void retourForum() {
        try {
            Stage stage = (Stage) conversationsContainer.getScene().getWindow();
            Parent root = FXMLLoader.load(getClass().getResource("/gui/forum/Forum.fxml"));
            SceneNavigator.navigate(stage, root, "Forum TuniVoyage");
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    void fermer() {
        ((Stage) conversationsContainer.getScene().getWindow()).close();
    }
}
