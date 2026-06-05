package controllers.forum;

import entities.forum.ChatbotConversation;
import entities.forum.ChatbotMessage;
import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Insets;
import javafx.geometry.Pos;
import javafx.scene.Parent;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.control.ScrollPane;
import javafx.scene.control.TextField;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.scene.layout.Region;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import services.forum.ChatbotHistoryService;
import services.forum.GroqAiService;
import services.utilisateur.ServiceUser;
import utils.SceneNavigator;

import java.io.IOException;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.List;

public class ChatbotController {
    private static final String DEFAULT_TITLE = "Nouvelle discussion";
    private static final String TEMPORARY_TITLE = "Discussion temporaire";
    private static final String WELCOME_MESSAGE =
            "Bonjour ! Je suis votre assistant TuniVoyage specialise sur la Tunisie. Comment puis-je vous aider aujourd'hui ?";
    private static final String ERROR_MESSAGE =
            "Desole, j'ai rencontre une difficulte technique. Pouvez-vous reformuler votre question sur la Tunisie ?";
    private static final DateTimeFormatter HISTORY_TIME_FORMAT = DateTimeFormatter.ofPattern("dd/MM HH:mm");

    @FXML
    private VBox messagesContainer;
    @FXML
    private VBox historyContainer;
    @FXML
    private ScrollPane scrollPane;
    @FXML
    private ScrollPane historyScrollPane;
    @FXML
    private TextField txtInput;
    @FXML
    private Button btnSend;
    @FXML
    private Button btnNewChat;
    @FXML
    private Label lblConversationTitle;
    @FXML
    private Label lblHistoryStatus;
    @FXML
    private Label lblUserInfo;

    private final GroqAiService aiService = new GroqAiService();
    private User currentUser;
    private ChatbotHistoryService historyService;
    private Integer activeConversationId;
    private boolean historyAvailable;

    @FXML
    private javafx.scene.layout.BorderPane rootPane;

    @FXML
    public void initialize() {
        if (rootPane != null) {
            controllers.NavbarController.injectNavbar(rootPane, "chatbot");
        }
        currentUser = ServiceUser.getCurrentUser();
        initializeHistoryState();
    }

    private void initializeHistoryState() {
        if (currentUser == null) {
            historyAvailable = false;
            lblUserInfo.setText("Mode invite");
            lblHistoryStatus.setText("Connectez-vous pour sauvegarder et retrouver vos discussions.");
            renderHistoryPlaceholder("Aucun historique disponible sans connexion.");
            startEphemeralConversation();
            return;
        }

        lblUserInfo.setText("Connecte : " + currentUser.getUsername());

        historyService = new ChatbotHistoryService();
        historyAvailable = true;
        lblHistoryStatus.setText("Chaque discussion est sauvegardee pour votre compte.");
        loadHistoryAndOpenDefault();
    }

    private void loadHistoryAndOpenDefault() {
        try {
            List<ChatbotConversation> conversations = historyService.getConversationsByUser(currentUser.getIdUser());
            if (conversations.isEmpty()) {
                createAndOpenConversation();
                return;
            }

            activeConversationId = conversations.get(0).getIdChatbotConversation();
            renderHistory(conversations);
            openConversation(conversations.get(0));
        } catch (SQLException e) {
            historyAvailable = false;
            lblHistoryStatus.setText("Historique indisponible pour le moment.");
            renderHistoryPlaceholder("Impossible de charger l'historique du chatbot.");
            startEphemeralConversation();
        }
    }

    @FXML
    void handleSend() {
        String query = txtInput.getText() == null ? "" : txtInput.getText().trim();
        if (query.isEmpty()) {
            return;
        }

        txtInput.clear();
        addMessageToView(query, true);
        scrollDown();
        persistMessageIfPossible("user", query);
        setLoadingState(true);

        Thread worker = new Thread(() -> {
            String response = aiService.askChatbot(query);
            String finalResponse = (response == null || response.trim().isEmpty()) ? ERROR_MESSAGE : response;

            Platform.runLater(() -> {
                setLoadingState(false);
                addMessageToView(finalResponse, false);
                persistMessageIfPossible("assistant", finalResponse);
                scrollDown();
            });
        });
        worker.setDaemon(true);
        worker.start();
    }

    @FXML
    void startNewConversation() {
        if (!historyAvailable || currentUser == null) {
            startEphemeralConversation();
            return;
        }

        try {
            createAndOpenConversation();
        } catch (SQLException e) {
            historyAvailable = false;
            lblHistoryStatus.setText("Historique indisponible pour le moment.");
            renderHistoryPlaceholder("Impossible de creer une nouvelle discussion.");
            startEphemeralConversation();
        }
    }

    private void createAndOpenConversation() throws SQLException {
        ChatbotConversation conversation = historyService.createConversation(currentUser.getIdUser(), DEFAULT_TITLE);
        historyService.addMessage(conversation.getIdChatbotConversation(), "assistant", WELCOME_MESSAGE);
        activeConversationId = conversation.getIdChatbotConversation();

        List<ChatbotConversation> conversations = historyService.getConversationsByUser(currentUser.getIdUser());
        renderHistory(conversations);
        openConversation(conversation);
    }

    private void openConversation(ChatbotConversation conversation) {
        if (conversation == null || currentUser == null || historyService == null) {
            return;
        }

        activeConversationId = conversation.getIdChatbotConversation();
        lblConversationTitle.setText(conversation.getTitle());

        try {
            List<ChatbotMessage> messages = historyService.getMessagesForConversation(
                    conversation.getIdChatbotConversation(),
                    currentUser.getIdUser());

            messagesContainer.getChildren().clear();
            if (messages.isEmpty()) {
                addMessageToView(WELCOME_MESSAGE, false);
            } else {
                for (ChatbotMessage message : messages) {
                    addMessageToView(message.getContent(), message.isUserMessage());
                }
            }

            renderHistory(historyService.getConversationsByUser(currentUser.getIdUser()));
            scrollDown();
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    private void startEphemeralConversation() {
        activeConversationId = null;
        messagesContainer.getChildren().clear();
        lblConversationTitle.setText(TEMPORARY_TITLE);
        addMessageToView(WELCOME_MESSAGE, false);
        scrollDown();
    }

    private void persistMessageIfPossible(String senderRole, String content) {
        if (!historyAvailable || currentUser == null || historyService == null) {
            return;
        }

        try {
            if (activeConversationId == null) {
                ChatbotConversation conversation = historyService.createConversation(currentUser.getIdUser(), DEFAULT_TITLE);
                activeConversationId = conversation.getIdChatbotConversation();
            }

            historyService.addMessage(activeConversationId, senderRole, content);

            ChatbotConversation currentConversation = historyService.getConversationById(
                    activeConversationId,
                    currentUser.getIdUser());
            if (currentConversation != null) {
                lblConversationTitle.setText(currentConversation.getTitle());
            }

            renderHistory(historyService.getConversationsByUser(currentUser.getIdUser()));
        } catch (SQLException e) {
            historyAvailable = false;
            lblHistoryStatus.setText("La discussion continue, mais la sauvegarde est temporairement indisponible.");
            renderHistoryPlaceholder("La sauvegarde du chatbot est actuellement indisponible.");
        }
    }

    private void renderHistory(List<ChatbotConversation> conversations) {
        historyContainer.getChildren().clear();

        if (conversations == null || conversations.isEmpty()) {
            renderHistoryPlaceholder("Aucune discussion pour le moment.");
            return;
        }

        for (ChatbotConversation conversation : conversations) {
            historyContainer.getChildren().add(createHistoryCard(conversation));
        }
    }

    private VBox createHistoryCard(ChatbotConversation conversation) {
        boolean selected = activeConversationId != null
                && activeConversationId == conversation.getIdChatbotConversation();

        VBox card = new VBox(4);
        card.setPadding(new Insets(10, 12, 10, 12));
        card.setMaxWidth(Double.MAX_VALUE);
        card.setStyle(selected
                ? "-fx-background-color: rgba(223,244,227,0.95); -fx-background-radius: 14; -fx-cursor: hand; -fx-border-color: rgba(255,255,255,0.35); -fx-border-radius: 14;"
                : "-fx-background-color: rgba(255,255,255,0.12); -fx-background-radius: 14; -fx-cursor: hand; -fx-border-color: transparent;");
        card.setOnMouseClicked(event -> openConversation(conversation));

        Label title = new Label(conversation.getTitle());
        title.setWrapText(true);
        title.setStyle(selected
                ? "-fx-text-fill: #1a4b27; -fx-font-size: 13; -fx-font-weight: bold;"
                : "-fx-text-fill: white; -fx-font-size: 13; -fx-font-weight: bold;");

        Label preview = new Label(buildHistoryPreview(conversation));
        preview.setWrapText(true);
        preview.setStyle(selected
                ? "-fx-text-fill: #42634c; -fx-font-size: 11;"
                : "-fx-text-fill: #d7f3db; -fx-font-size: 11;");

        HBox footer = new HBox();
        footer.setAlignment(Pos.CENTER_LEFT);
        Label time = new Label(formatHistoryTime(conversation.getUpdatedAt()));
        time.setStyle(selected
                ? "-fx-text-fill: #5f7d66; -fx-font-size: 10;"
                : "-fx-text-fill: #bfe6c4; -fx-font-size: 10;");
        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);
        Label count = new Label(conversation.getMessageCount() + " msg");
        count.setStyle(selected
                ? "-fx-text-fill: #5f7d66; -fx-font-size: 10;"
                : "-fx-text-fill: #bfe6c4; -fx-font-size: 10;");
        footer.getChildren().addAll(time, spacer, count);

        card.getChildren().addAll(title, preview, footer);
        return card;
    }

    private String buildHistoryPreview(ChatbotConversation conversation) {
        String preview = conversation.getLastMessagePreview();
        if (preview == null || preview.trim().isEmpty()) {
            return "Discussion prete a reprendre";
        }

        preview = preview.replaceAll("\\s+", " ").trim();
        int maxLength = 65;
        return preview.length() <= maxLength ? preview : preview.substring(0, maxLength) + "...";
    }

    private String formatHistoryTime(LocalDateTime dateTime) {
        if (dateTime == null) {
            return "Maintenant";
        }
        return dateTime.format(HISTORY_TIME_FORMAT);
    }

    private void renderHistoryPlaceholder(String text) {
        historyContainer.getChildren().clear();
        Label placeholder = new Label(text);
        placeholder.setWrapText(true);
        placeholder.setStyle("-fx-text-fill: #d7f3db; -fx-font-size: 11; -fx-padding: 8 4;");
        historyContainer.getChildren().add(placeholder);
    }

    private void addMessageToView(String text, boolean userMessage) {
        Label label = new Label(text);
        label.setWrapText(true);
        label.setMaxWidth(540);
        label.setStyle(userMessage
                ? "-fx-background-color: #1b5e20; -fx-text-fill: white; -fx-padding: 12 16; -fx-background-radius: 18 18 4 18; -fx-font-size: 14;"
                : "-fx-background-color: white; -fx-text-fill: #1b5e20; -fx-padding: 12 16; -fx-background-radius: 18 18 18 4; -fx-font-size: 14; -fx-border-color: #c8e6c9; -fx-border-radius: 18 18 18 4;");

        HBox wrapper = new HBox(label);
        wrapper.setAlignment(userMessage ? Pos.CENTER_RIGHT : Pos.CENTER_LEFT);
        wrapper.setPadding(new Insets(2, 0, 2, 0));
        messagesContainer.getChildren().add(wrapper);
    }

    private void setLoadingState(boolean loading) {
        btnSend.setDisable(loading);
        btnSend.setText(loading ? "..." : "Envoyer");
    }

    private void scrollDown() {
        Platform.runLater(() -> scrollPane.setVvalue(1.0));
    }
}
