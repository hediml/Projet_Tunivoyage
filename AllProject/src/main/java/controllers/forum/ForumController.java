package controllers.forum;

import entities.forum.Post;
import entities.forum.Comment;
import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Insets;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.layout.*;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import services.FileStorageService;
import services.forum.ServiceComment;
import services.forum.ServicePost;
import services.utilisateur.ServiceUser;
import services.forum.ServiceMessage;
import services.forum.GroqAiService;
import services.EmotionAnalysisService;
import services.TextCorrectorService;
import java.io.File;
import java.io.IOException;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.time.temporal.ChronoUnit;

public class ForumController {
    @FXML
    private VBox postsContainer;
    @FXML
    private ScrollPane scrollPane;
    @FXML
    private TextArea txtNewPost;
    @FXML
    private Label lblUsername, lblSelectedImage;
    @FXML
    private Button btnMessages, btnPublish, btnCorrect;
    @FXML
    private Label lblUnreadCount;
    @FXML
    private HBox hboxEmotion;
    @FXML
    private Label lblEmotionPreview;

    private services.forum.ServiceMessage msgService = new services.forum.ServiceMessage();
    private final services.forum.ServicePost postService = new services.forum.ServicePost();
    private final services.forum.ServiceComment commentService = new services.forum.ServiceComment();
    private final services.EmotionAnalysisService emotionService = new services.EmotionAnalysisService();
    private final services.TextCorrectorService textCorrectorService = new services.TextCorrectorService();
    private String selectedImage;
    private User currentUser;

    // For debounced AI preview
    private java.util.Timer previewTimer;

    @FXML
    public void initialize() throws SQLException {
        currentUser = ServiceUser.getCurrentUser();
        lblUsername.setText(currentUser != null ? "Connecté : " + currentUser.getUsername() : "Non connecté");

        // Inject shared navbar
        javafx.application.Platform.runLater(() -> {
            try {
                javafx.scene.Parent topNode = postsContainer.getParent();
                while (topNode != null && !(topNode instanceof javafx.scene.layout.BorderPane)) {
                    topNode = topNode.getParent();
                }
                if (topNode instanceof javafx.scene.layout.BorderPane) {
                    javafx.scene.layout.BorderPane bp = (javafx.scene.layout.BorderPane) topNode;
                    javafx.scene.layout.HBox navbar = controllers.NavbarController.createNavbar("forum",
                            postsContainer);
                    javafx.scene.layout.VBox topWrap = new javafx.scene.layout.VBox();
                    topWrap.getChildren().add(navbar);
                    javafx.scene.Node existingTop = bp.getTop();
                    if (existingTop != null)
                        topWrap.getChildren().add(existingTop);
                    bp.setTop(topWrap);
                }
            } catch (Exception e) {
                e.printStackTrace();
            }
        });

        // Gérer visibilité du bouton messages (now handled by Navbar)
        // Charger nombre de messages non lus
        updateUnreadCount();

        scrollPane.setFitToWidth(true);
        postsContainer.setFillWidth(true);
        loadPosts();

        // Real-time emotion preview with Debounce (API calls)
        txtNewPost.textProperty().addListener((obs, oldVal, newVal) -> {
            if (previewTimer != null) {
                previewTimer.cancel();
            }

            if (newVal != null && !newVal.trim().isEmpty()) {
                previewTimer = new java.util.Timer();
                previewTimer.schedule(new java.util.TimerTask() {
                    @Override
                    public void run() {
                        EmotionAnalysisService.EmotionResult result = emotionService.analyzeEmotion(newVal);
                        Platform.runLater(() -> {
                            if (lblEmotionPreview != null) {
                                lblEmotionPreview.setText(result.getEmoji() + " " + result.getLabel());
                                lblEmotionPreview.setStyle("-fx-text-fill: " + result.getColor()
                                        + "; -fx-font-weight: bold; -fx-font-size: 14px; -fx-background-color: rgba(255,255,255,0.9); -fx-padding: 5 10; -fx-background-radius: 15;");
                            }
                            if (hboxEmotion != null) {
                                hboxEmotion.setVisible(true);
                                hboxEmotion.setManaged(true);
                            }
                        });
                    }
                }, 800); // 800ms debounce
            } else {
                if (hboxEmotion != null) {
                    hboxEmotion.setVisible(false);
                    hboxEmotion.setManaged(false);
                }
            }
        });

        startAutoRefresh();

        // Rafraîchir compteur
        if (currentUser != null) {
            javafx.animation.Timeline unreadTimeline = new javafx.animation.Timeline(new javafx.animation.KeyFrame(javafx.util.Duration.seconds(5), e -> {
                updateUnreadCount();
            }));
            unreadTimeline.setCycleCount(javafx.animation.Timeline.INDEFINITE);
            unreadTimeline.play();
        }
    }

    private void updateUnreadCount() {
        if (currentUser == null || lblUnreadCount == null)
            return;
        try {
            int count = msgService.getUnreadTotal(currentUser.getIdUser());
            if (count > 0) {
                lblUnreadCount.setText(String.valueOf(count));
                lblUnreadCount.setVisible(true);
                lblUnreadCount.setManaged(true);
            } else {
                lblUnreadCount.setVisible(false);
                lblUnreadCount.setManaged(false);
            }
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    @FXML
    void openMessages() {
        if (currentUser == null) {
            showAlert("Connexion requise", "Veuillez vous connecter pour accéder aux messages");
            return;
        }
        try {
            Stage stage = (Stage) btnMessages.getScene().getWindow();
            Parent root = FXMLLoader.load(getClass().getResource("/gui/forum/MessagerieListe.fxml"));
            stage.setScene(new Scene(root));
            stage.setTitle("Messages");
        } catch (IOException e) {
            e.printStackTrace();
            showAlert("Erreur", "Impossible d'ouvrir la messagerie");
        }
    }

    private String lastState = "";
    private javafx.animation.Timeline refreshTimeline;

    private void loadPosts() {
        try {
            java.util.List<entities.forum.Post> posts = postService.recuperer();
            String currentState = posts.stream()
                    .map(p -> p.getPostId() + ":" + p.getContent())
                    .collect(java.util.stream.Collectors.joining("|"));
            
            if (currentState.equals(lastState)) return;
            lastState = currentState;
            
            postsContainer.getChildren().clear();
            System.out.println("DEBUG: Recuperation de " + posts.size() + " posts depuis la DB.");
            for (entities.forum.Post p : posts) {
                System.out.println("  -> ID: " + p.getPostId() + " | Content: " + p.getContent() + " | UserID: " + p.getUserId());
                try {
                    addPostCard(p);
                } catch (Exception e) {
                    System.err.println("ERREUR d'affichage pour le post " + p.getPostId() + ": " + e.getMessage());
                }
            }
        } catch (SQLException e) {
            showAlert("Erreur", e.getMessage());
        }
    }
    
    private void startAutoRefresh() {
        if (refreshTimeline != null) refreshTimeline.stop();
        refreshTimeline = new javafx.animation.Timeline(new javafx.animation.KeyFrame(javafx.util.Duration.seconds(10), e -> {
            loadPosts();
        }));
        refreshTimeline.setCycleCount(javafx.animation.Timeline.INDEFINITE);
        refreshTimeline.play();
    }

    private void addPostCard(entities.forum.Post p) {
        VBox card = new VBox(10);
        card.setStyle(
                "-fx-background-color: white; -fx-padding: 15; -fx-background-radius: 10; -fx-effect: dropshadow(gaussian, rgba(76,175,80,0.2), 5, 0, 0, 2);");
        card.setMaxWidth(Double.MAX_VALUE);

        // Header with emotion badge
        Hyperlink linkUser = creerLabelCliquable(p.getUsername(), p.getUserId());

        // Use stored sentiment if available, otherwise analyze on the fly (fallback)
        EmotionAnalysisService.EmotionResult emotion;
        if (p.getSentiment() != null && !p.getSentiment().isEmpty()) {
            emotion = emotionService.getEmotionDetails(p.getSentiment());
        } else {
            emotion = emotionService.analyzeEmotion(p.getContent());
        }

        Label emotionBadge = new Label(emotion.getEmoji() + " " + emotion.getLabel());
        emotionBadge.setStyle("-fx-background-color: " + emotion.getColor() + "22; -fx-text-fill: " + emotion.getColor()
                + "; -fx-padding: 3 8; -fx-background-radius: 10; -fx-font-size: 11; -fx-font-weight: bold;");

        HBox header = new HBox(10,
                linkUser,
                new Label("• " + formatDate(p.getCreatedAt())) {
                    {
                        setStyle("-fx-text-fill: #81c784;");
                    }
                },
                emotionBadge,
                spacer());

        if (isOwner(p.getUserId())) {
            MenuButton menu = new MenuButton("⋮");
            menu.getItems().addAll(
                    item("✏ Modifier", () -> editPost(p)),
                    item("🗑 Supprimer", () -> deletePost(p)));
            header.getChildren().add(menu);
        }

        // Content
        VBox content = new VBox(10, wrapLabel(p.getContent()));
        if (p.getImagePath() != null && !p.getImagePath().isEmpty()) {
            try {
                String imageUri = FileStorageService.toAccessibleUri(p.getImagePath());
                ImageView iv = new ImageView(new Image(imageUri, true));
                iv.setFitWidth(400);
                iv.setPreserveRatio(true);
                content.getChildren().add(iv);
            } catch (Exception e) {
                System.err.println("Erreur chargement image: " + e.getMessage());
                // Image non trouvée, afficher un placeholder
                Label lblError = new Label("🖼️ Image non disponible");
                lblError.setStyle("-fx-text-fill: #999;");
                content.getChildren().add(lblError);
            }
        }

        // Comments section
        VBox commentsBox = createCommentsBox(p);

        card.getChildren().addAll(header, content, new Separator(), commentsBox);
        postsContainer.getChildren().add(card);
    }

    private VBox createCommentsBox(entities.forum.Post p) {
        VBox box = new VBox(10, boldLabel("💬 Commentaires"));

        try {
            commentService.getByPost(p.getPostId()).forEach(c -> box.getChildren().add(createCommentNode(c, p)));
        } catch (SQLException ignored) {
        }

        if (currentUser != null) {
            TextField field = new TextField();
            field.setPromptText("Ajouter un commentaire...");

            Button btn = new Button("Publier");
            btn.setStyle(
                    "-fx-background-color: #4caf50; -fx-text-fill: white; -fx-background-radius: 20; -fx-font-weight: bold;");

            btn.setDisable(true);

            field.textProperty().addListener((observable, oldValue, newValue) -> {
                btn.setDisable(newValue == null || newValue.trim().isEmpty());
            });

            btn.setOnAction(e -> {
                String text = field.getText();
                if (text == null || text.trim().isEmpty()) {
                    showAlert("Erreur", "Le commentaire ne peut pas être vide !");
                    return;
                }
                addComment(p, null, text.trim(), field, btn);
            });

            box.getChildren().add(new HBox(10, field, btn) {
                {
                    HBox.setHgrow(field, Priority.ALWAYS);
                }
            });
        }
        return box;
    }

    private VBox createCommentNode(entities.forum.Comment c, entities.forum.Post p) {
        VBox box = new VBox(5);
        box.setStyle(
                "-fx-background-color: #c8e6c9; -fx-padding: 10; -fx-background-radius: 8; -fx-border-color: #4caf50; -fx-border-radius: 8;");
        box.setPadding(new Insets(5, 10, 5, c.isReply() ? 30 : 10));

        // Header
        Hyperlink linkUser = creerLabelCliquable(c.getUsername(), c.getUserId());
        linkUser.setStyle(
                "-fx-font-weight: bold; -fx-text-fill: #1b5e20; -fx-font-size: 12; -fx-border-color: transparent; -fx-underline: false;");

        HBox header = new HBox(10,
                linkUser,
                new Label(formatDate(c.getCreatedAt())) {
                    {
                        setStyle("-fx-text-fill: #1b5e20; -fx-font-size: 10;");
                    }
                },
                spacer());

        if (isOwner(c.getUserId()) || isOwner(p.getUserId())) {
            MenuButton menu = new MenuButton("⋮") {
                {
                    setStyle("-fx-background-color: transparent;");
                }
            };
            if (isOwner(c.getUserId()))
                menu.getItems().add(item("✏ Modifier", () -> editComment(c)));
            menu.getItems().add(item("🗑 Supprimer", () -> deleteComment(c)));
            header.getChildren().add(menu);
        }

        box.getChildren().addAll(header, wrapLabel(c.getContent()));

        if (currentUser != null) {
            Button reply = new Button("↩ Répondre");
            reply.setStyle("-fx-background-color: transparent; -fx-text-fill: #1b5e20; -fx-font-weight: bold;");
            reply.setOnAction(e -> showReply(box, c, p));
            box.getChildren().add(reply);
        }

        c.getReplies().forEach(r -> box.getChildren().add(createCommentNode(r, p)));

        return box;
    }

    private Hyperlink creerLabelCliquable(String username, int userId) {
        Hyperlink link = new Hyperlink("👤 " + username);
        link.setStyle(
                "-fx-font-weight: bold; -fx-text-fill: #4caf50; -fx-border-color: transparent; -fx-underline: false;");
        link.setOnAction(e -> ouvrirProfil(userId));
        return link;
    }

    private void ouvrirProfil(int userId) {
        try {
            services.utilisateur.ServiceUser svc = new services.utilisateur.ServiceUser();
            User u = svc.getById(userId);
            if (u == null)
                return;

            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/utilisateur/Profil.fxml"));
            Parent root = loader.load();
            controllers.utilisateur.ProfilController ctrl = loader.getController();
            ctrl.setUser(u);

            Stage stage = new Stage();
            stage.setScene(new Scene(root));
            stage.setTitle("Profil de " + u.getUsername());
            stage.show();
        } catch (Exception ex) {
            ex.printStackTrace();
        }
    }

    private void showReply(VBox parent, Comment parentComment, Post post) {
        TextField field = new TextField();
        field.setPromptText("Répondre à " + parentComment.getUsername() + "...");

        Button btn = new Button("Envoyer");
        btn.setStyle("-fx-background-color: #1b5e20; -fx-text-fill: #c8e6c9; -fx-font-weight: bold;");

        btn.setDisable(true);

        field.textProperty().addListener((observable, oldValue, newValue) -> {
            btn.setDisable(newValue == null || newValue.trim().isEmpty());
        });

        btn.setOnAction(e -> {
            String text = field.getText();
            if (text == null || text.trim().isEmpty()) {
                showAlert("Erreur", "La réponse ne peut pas être vide !");
                return;
            }
            addComment(post, parentComment.getIdComments(), text.trim(), field, btn);
        });

        HBox replyBox = new HBox(10, field, btn) {
            {
                HBox.setHgrow(field, Priority.ALWAYS);
            }
        };
        parent.getChildren().add(replyBox);
    }

    @FXML
    void chooseImage() {
        FileChooser fc = new FileChooser();
        fc.setTitle("Choisir une image");
        fc.getExtensionFilters().add(new FileChooser.ExtensionFilter("Images", "*.png", "*.jpg", "*.jpeg"));
        File f = fc.showOpenDialog(lblUsername.getScene().getWindow());
        if (f != null) {
            selectedImage = f.getAbsolutePath();
            lblSelectedImage.setText("📷 Image choisie");
        }
    }

    /**
     * Correction de texte par IA (API uniquement)
     */
    @FXML
    void correctText() {
        String content = txtNewPost.getText();

        if (content == null || content.trim().isEmpty()) {
            showAlert("Info", "Écrivez d'abord du texte à corriger");
            return;
        }

        // Vérifier si l'API est configurée
        if (!textCorrectorService.isAvailable()) {
            showAlert("Configuration IA",
                    "Aucune clé API configurée pour la correction.\n" +
                            "Ajoutez groq.api.key ou gemini.api.key dans config.properties");
            return;
        }

        // Animation chargement
        if (btnCorrect != null) {
            btnCorrect.setDisable(true);
            btnCorrect.setText("⏳ Vérification...");
        }

        new Thread(() -> {
            TextCorrectorService.CorrectionResult result = textCorrectorService.correctText(content);

            Platform.runLater(() -> {
                if (btnCorrect != null) {
                    btnCorrect.setDisable(false);
                    btnCorrect.setText("✍ Corriger");
                }

                if (result.isSuccess()) {
                    // API a répondu
                    if (result.hasCorrections()) {
                        txtNewPost.setText(result.getCorrectedText());
                        new Alert(Alert.AlertType.INFORMATION,
                                "✅ Votre texte a été corrigé par l'IA !") {
                            {
                                setTitle("Correction IA");
                                setHeaderText("Texte corrigé");
                            }
                        }.showAndWait();
                    } else {
                        new Alert(Alert.AlertType.INFORMATION,
                                "✅ Aucune erreur détectée, votre texte est correct !") {
                            {
                                setTitle("Correction");
                                setHeaderText("Vérification terminée");
                            }
                        }.showAndWait();
                    }
                } else {
                    // API a échoué
                    new Alert(Alert.AlertType.WARNING,
                            "⚠️ Le service de correction est indisponible.\n\n" +
                                    "Vérifiez votre connexion internet et les clés API configurées.") {
                        {
                            setTitle("Service IA");
                            setHeaderText("Indisponible");
                        }
                    }.showAndWait();
                }
            });
        }).start();
    }

    @FXML
    void publishPost() {
        String content = txtNewPost.getText().trim();
        
        // Re-vérifier l'utilisateur au cas où
        if (currentUser == null) {
            currentUser = ServiceUser.getCurrentUser();
        }

        if (content.isEmpty() || currentUser == null) {
            showAlert("Erreur", "Veuillez vous connecter et écrire un message avant de publier.");
            return;
        }

        // État de chargement
        btnPublish.setDisable(true);
        btnPublish.setText("⏳ Publication...");

        new Thread(() -> {
            try {
                // 1. Analyse d'émotion (peut être lent)
                EmotionAnalysisService.EmotionResult emotion = emotionService.analyzeEmotion(content);
                String sentiment = emotion.getEmotion();

                // 2. Traitement image
                String imgUrl = null;
                if (selectedImage != null) {
                    imgUrl = postService.savePostImage(selectedImage);
                }

                // 3. Création du post
                Post newPost = new Post(content, currentUser.getIdUser(), imgUrl);
                newPost.setSentiment(sentiment);
                postService.ajouter(newPost);

                // 4. Succès -> Retour au thread UI
                Platform.runLater(() -> {
                    txtNewPost.clear();
                    selectedImage = null;
                    lblSelectedImage.setText("");
                    btnPublish.setDisable(false);
                    btnPublish.setText("Publier");
                    loadPosts();
                });

            } catch (Exception e) {
                Platform.runLater(() -> {
                    btnPublish.setDisable(false);
                    btnPublish.setText("Publier");
                    showAlert("Erreur", "Impossible de publier votre post : " + e.getMessage());
                    e.printStackTrace();
                });
            }
        }).start();
    }

    // Supprimer l'ancienne méthode saveImage ou la marquer comme @Deprecated

    private void addComment(Post p, Integer parentId, String text, TextField field, Button btn) {
        if (text == null || text.trim().isEmpty()) {
            showAlert("Erreur", "Le commentaire ne peut pas être vide !");
            return;
        }

        btn.setDisable(true);
        btn.setText("⏳...");

        new Thread(() -> {
            try {
                commentService.ajouter(new Comment(p.getPostId(), currentUser.getIdUser(), text.trim(), parentId));
                Platform.runLater(() -> {
                    field.clear();
                    btn.setDisable(false);
                    btn.setText("Publier");
                    loadPosts();
                });
            } catch (SQLException e) {
                Platform.runLater(() -> {
                    btn.setDisable(false);
                    btn.setText("Publier");
                    showAlert("Erreur", "Impossible d'ajouter le commentaire : " + e.getMessage());
                });
            }
        }).start();
    }

    private void editPost(Post p) {
        TextInputDialog dialog = new TextInputDialog(p.getContent());
        dialog.setTitle("Modifier");
        dialog.setHeaderText("Modifier le post");
        dialog.showAndWait().ifPresent(c -> {
            try {
                p.setContent(c);
                postService.modifier(p);
                loadPosts();
            } catch (SQLException e) {
                showAlert("Erreur", e.getMessage());
            }
        });
    }

    private void deletePost(Post p) {
        if (!confirm("Supprimer ce post ?"))
            return;
        try {
            postService.supprimer(p.getPostId());
            loadPosts();
        } catch (SQLException e) {
            showAlert("Erreur", e.getMessage());
        }
    }

    private void editComment(Comment c) {
        TextInputDialog dialog = new TextInputDialog(c.getContent());
        dialog.setTitle("Modifier");
        dialog.setHeaderText("Modifier le commentaire");
        dialog.showAndWait().ifPresent(t -> {
            try {
                c.setContent(t);
                commentService.modifier(c);
                loadPosts();
            } catch (SQLException e) {
                showAlert("Erreur", e.getMessage());
            }
        });
    }

    private void deleteComment(Comment c) {
        if (!confirm("Supprimer ce commentaire ?"))
            return;
        try {
            commentService.supprimer(c.getIdComments());
            loadPosts();
        } catch (SQLException e) {
            showAlert("Erreur", e.getMessage());
        }
    }

    @FXML
    void refresh() {
        loadPosts();
    }

    @FXML
    void backToHome() {
        try {
            Stage s = (Stage) postsContainer.getScene().getWindow();
            s.setScene(new Scene(FXMLLoader.load(getClass().getResource("/gui/Accueil.fxml"))));
            s.setTitle("TuniVoyage");
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private boolean isOwner(int uid) {
        return currentUser != null && currentUser.getIdUser() == uid;
    }

    private Region spacer() {
        Region r = new Region();
        HBox.setHgrow(r, Priority.ALWAYS);
        return r;
    }

    private Label boldLabel(String text) {
        return boldLabel(text, 14);
    }

    private Label boldLabel(String text, int size) {
        return new Label(text) {
            {
                setStyle("-fx-font-weight: bold; -fx-font-size: " + size + "; -fx-text-fill: #1b5e20;");
            }
        };
    }

    private Label wrapLabel(String text) {
        return new Label(text) {
            {
                setWrapText(true);
                setStyle("-fx-text-fill: #1b5e20;");
            }
        };
    }

    private MenuItem item(String text, Runnable action) {
        return new MenuItem(text) {
            {
                setOnAction(e -> action.run());
            }
        };
    }

    private String formatDate(LocalDateTime d) {
        if (d == null) return "À l'instant";
        try {
            long m = ChronoUnit.MINUTES.between(d, LocalDateTime.now());
            return m < 1 ? "À l'instant"
                    : m < 60 ? "Il y a " + m + " min"
                            : ChronoUnit.HOURS.between(d, LocalDateTime.now()) < 24
                                    ? "Il y a " + ChronoUnit.HOURS.between(d, LocalDateTime.now()) + " h"
                                    : d.format(DateTimeFormatter.ofPattern("dd/MM/yyyy"));
        } catch (Exception e) {
            return "Récemment";
        }
    }

    private void showAlert(String t, String m) {
        new Alert(Alert.AlertType.ERROR, m) {
            {
                setTitle(t);
            }
        }.showAndWait();
    }

    private boolean confirm(String m) {
        return new Alert(Alert.AlertType.CONFIRMATION, m).showAndWait().filter(b -> b == ButtonType.OK).isPresent();
    }
}
