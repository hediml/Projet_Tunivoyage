package controllers.forum;

import entities.forum.Comment;
import entities.forum.Post;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Insets;
import javafx.geometry.Pos;
import javafx.scene.Parent;
import javafx.scene.control.*;
import javafx.scene.control.Tooltip;
import javafx.scene.layout.*;
import javafx.stage.Stage;
import services.forum.ServiceComment;
import services.forum.ServicePost;
import utils.SceneNavigator;
import java.io.IOException;
import java.sql.SQLException;
import java.util.List;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;

public class AdminPostsDashboardController {

    @FXML
    private VBox postsContainer;
    @FXML
    private VBox commentsContainer;
    @FXML
    private Label lblSelectedPost;

    private final ServicePost postService = new ServicePost();
    private final ServiceComment commentService = new ServiceComment();
    private Post selectedPost = null;
    private Timeline refreshTimeline;

    private String lastPostsState = "";
    private String lastCommentsState = "";

    @FXML
    public void initialize() {
        loadPosts();
        startAutoRefresh();
    }

    private void loadPosts() {
        try {
            List<Post> posts = postService.recuperer();
            String currentState = posts.stream()
                    .map(p -> String.valueOf(p.getPostId()))
                    .collect(java.util.stream.Collectors.joining("|"));

            if (currentState.equals(lastPostsState)) {
                return; // Pas de changement
            }
            lastPostsState = currentState;

            postsContainer.getChildren().clear();
            for (Post post : posts) {
                postsContainer.getChildren().add(createPostCard(post));
            }
        } catch (SQLException e) {
            showError("Erreur de chargement", e.getMessage());
        }
    }

    private VBox createPostCard(Post post) {
        VBox card = new VBox(10);
        card.setPadding(new Insets(15));
        card.setStyle(
                "-fx-background-color: white; -fx-background-radius: 10; -fx-border-color: #ddd; -fx-border-radius: 10; -fx-cursor: hand;");

        if (selectedPost != null && selectedPost.getPostId() == post.getPostId()) {
            card.setStyle(card.getStyle() + "-fx-border-color: #2e7d32; -fx-border-width: 2;");
        }

        card.setOnMouseClicked(e -> {
            selectedPost = post;
            lblSelectedPost.setText("Commentaires pour le post #" + post.getPostId());
            lastCommentsState = ""; // Force reload comments
            loadComments(post.getPostId());
            lastPostsState = ""; // Force reload posts to update border color
            loadPosts();
        });

        HBox header = new HBox(10);
        header.setAlignment(Pos.CENTER_LEFT);
        
        Label lblId = new Label("#" + post.getPostId());
        lblId.setStyle("-fx-font-weight: bold; -fx-text-fill: #2e7d32;");

        // Sentiment Emoji
        String sentimentEmoji = getSentimentEmoji(post.getSentiment());
        Label lblSentiment = new Label(sentimentEmoji);
        lblSentiment.setTooltip(new Tooltip("Sentiment: " + post.getSentiment()));
        lblSentiment.setStyle("-fx-font-size: 16px;");

        Label lblUser = new Label("👤 " + post.getUsername());
        lblUser.setStyle("-fx-font-weight: bold;");
        
        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);
        
        Button btnDelete = new Button("🗑");
        btnDelete.setStyle("-fx-background-color: #ffcdd2; -fx-text-fill: #c62828; -fx-font-weight: bold;");
        btnDelete.setOnAction(e -> deletePost(post));

        header.getChildren().addAll(lblId, lblSentiment, lblUser, spacer, btnDelete);

        Label lblContent = new Label(post.getContent());
        lblContent.setWrapText(true);
        lblContent.setStyle("-fx-font-size: 14px;");

        card.getChildren().addAll(header, lblContent);

        // Post Image
        if (post.getImagePath() != null && !post.getImagePath().isEmpty()) {
            try {
                javafx.scene.image.ImageView imageView = new javafx.scene.image.ImageView();
                javafx.scene.image.Image img = new javafx.scene.image.Image(services.FileStorageService.toAccessibleUri(post.getImagePath()), true);
                imageView.setImage(img);
                imageView.setFitWidth(300);
                imageView.setPreserveRatio(true);
                imageView.setStyle("-fx-effect: dropshadow(three-pass-box, rgba(0,0,0,0.1), 5, 0, 0, 2); -fx-background-radius: 5;");
                card.getChildren().add(imageView);
            } catch (Exception ignored) {}
        }

        return card;
    }

    private String getSentimentEmoji(String sentiment) {
        if (sentiment == null) return "😐";
        return switch (sentiment.toLowerCase()) {
            case "joy", "positive", "happy" -> "😊";
            case "sadness", "negative", "sad" -> "😢";
            case "anger", "angry" -> "😠";
            case "fear", "scared" -> "😨";
            default -> "😐";
        };
    }

    private void loadComments(int postId) {
        try {
            List<Comment> comments = commentService.recuperer();
            List<Comment> postComments = comments.stream().filter(c -> c.getPostId() == postId).collect(java.util.stream.Collectors.toList());
            
            String currentState = postComments.stream()
                    .map(c -> String.valueOf(c.getIdComments()))
                    .collect(java.util.stream.Collectors.joining("|"));

            if (currentState.equals(lastCommentsState)) {
                return;
            }
            lastCommentsState = currentState;

            commentsContainer.getChildren().clear();
            for (Comment comment : postComments) {
                commentsContainer.getChildren().add(createCommentCard(comment));
            }
        } catch (SQLException e) {
            showError("Erreur", e.getMessage());
        }
    }

    private VBox createCommentCard(Comment comment) {
        VBox card = new VBox(5);
        card.setPadding(new Insets(10));
        card.setStyle(
                "-fx-background-color: #f9f9f9; -fx-background-radius: 5; -fx-border-color: #eee; -fx-border-radius: 5;");

        HBox header = new HBox(10);
        header.setAlignment(Pos.CENTER_LEFT);
        Label lblUser = new Label("👤 " + comment.getUsername());
        lblUser.setStyle("-fx-font-weight: bold; -fx-font-size: 11;");
        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);
        Button btnDelete = new Button("🗑");
        btnDelete.setStyle("-fx-background-color: transparent; -fx-text-fill: #c62828; -fx-font-size: 10;");
        btnDelete.setOnAction(e -> deleteComment(comment));

        header.getChildren().addAll(lblUser, spacer, btnDelete);

        Label lblContent = new Label(comment.getContent());
        lblContent.setWrapText(true);
        lblContent.setStyle("-fx-font-size: 12;");

        card.getChildren().addAll(header, lblContent);
        return card;
    }

    private void deletePost(Post post) {
        Alert alert = new Alert(Alert.AlertType.CONFIRMATION);
        alert.setTitle("Confirmation");
        alert.setHeaderText("Supprimer le post #" + post.getPostId());
        alert.setContentText("Voulez-vous vraiment supprimer ce post et tous ses commentaires ?");

        if (alert.showAndWait().orElse(ButtonType.CANCEL) == ButtonType.OK) {
            try {
                postService.supprimer(post.getPostId());
                selectedPost = null;
                lblSelectedPost.setText("Sélectionnez un post pour voir les commentaires");
                commentsContainer.getChildren().clear();
                loadPosts();
            } catch (SQLException e) {
                showError("Erreur de suppression", e.getMessage());
            }
        }
    }

    private void deleteComment(Comment comment) {
        Alert alert = new Alert(Alert.AlertType.CONFIRMATION);
        alert.setTitle("Confirmation");
        alert.setHeaderText("Supprimer le commentaire #" + comment.getIdComments());
        alert.setContentText("Voulez-vous vraiment supprimer ce commentaire ?");

        if (alert.showAndWait().orElse(ButtonType.CANCEL) == ButtonType.OK) {
            try {
                commentService.supprimer(comment.getIdComments());
                if (selectedPost != null) {
                    loadComments(selectedPost.getPostId());
                }
            } catch (SQLException e) {
                showError("Erreur de suppression", e.getMessage());
            }
        }
    }

    @FXML
    void goBack(ActionEvent event) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/AdminMainDashboard.fxml"));
            Stage stage = (Stage) postsContainer.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "TuniVoyage Admin Panel");
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            refreshData(null);
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }

    @FXML
    void refreshData(ActionEvent event) {
        loadPosts();
        if (selectedPost != null) {
            loadComments(selectedPost.getPostId());
        }
    }

    private void showError(String title, String content) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(content);
        alert.showAndWait();
    }
}
