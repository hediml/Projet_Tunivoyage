package controllers;

import entities.forum.Comment;
import entities.forum.Post;
import entities.utilisateur.User;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Insets;
import javafx.geometry.Pos;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.layout.*;
import javafx.stage.Stage;
import services.forum.ServiceComment;
import services.forum.ServicePost;
import services.utilisateur.ServiceUser;

import java.io.IOException;
import java.sql.SQLException;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.time.temporal.ChronoUnit;

public class DashboardController {

    @FXML
    private TabPane tabPane;
    @FXML
    private Tab tabPosts;
    @FXML
    private Tab tabComments;
    @FXML
    private Tab tabStats;

    // Posts tab
    @FXML
    private ScrollPane postsScrollPane;
    @FXML
    private VBox postsContainer;

    // Comments tab
    @FXML
    private ScrollPane commentsScrollPane;
    @FXML
    private VBox commentsContainer;

    // Stats
    @FXML
    private Label lblTotalUsers;
    @FXML
    private Label lblTotalPosts;
    @FXML
    private Label lblTotalComments;
    @FXML
    private Label lblAdminName;

    private final ServicePost postService = new ServicePost();
    private final ServiceComment commentService = new ServiceComment();

    @FXML
    public void initialize() {
        // Vérifier si admin
        User current = ServiceUser.getCurrentUser();
        if (current == null || !current.isAdmin()) {
            showAlert("Accès refusé", "Vous devez être administrateur pour accéder à cette page.");
            backToHome();
            return;
        }

        lblAdminName.setText("Admin: " + current.getUsername());

        // Configuration des ScrollPane
        postsScrollPane.setFitToWidth(true);
        postsContainer.setFillWidth(true);
        commentsScrollPane.setFitToWidth(true);
        commentsContainer.setFillWidth(true);

        loadData();
        loadStats();

        // Rafraîchir quand on change d'onglet
        tabPane.getSelectionModel().selectedItemProperty().addListener((obs, oldTab, newTab) -> {
            if (newTab == tabPosts)
                loadPosts();
            else if (newTab == tabComments)
                loadComments();
            else if (newTab == tabStats)
                loadStats();
        });
    }

    private void loadData() {
        loadPosts();
        loadComments();
    }

    private void loadPosts() {
        postsContainer.getChildren().clear();
        try {
            for (Post post : postService.recuperer()) {
                postsContainer.getChildren().add(createPostCard(post));
            }
        } catch (SQLException e) {
            showAlert("Erreur", "Impossible de charger les posts: " + e.getMessage());
        }
    }

    private void loadComments() {
        commentsContainer.getChildren().clear();
        try {
            for (Comment comment : commentService.recuperer()) {
                commentsContainer.getChildren().add(createCommentCard(comment));
            }
        } catch (SQLException e) {
            showAlert("Erreur", "Impossible de charger les commentaires: " + e.getMessage());
        }
    }

    private VBox createPostCard(Post post) {
        VBox card = new VBox(10);
        card.setStyle("-fx-background-color: white; -fx-padding: 15; -fx-background-radius: 10; " +
                "-fx-effect: dropshadow(gaussian, rgba(76,175,80,0.2), 5, 0, 0, 2);");
        card.setPadding(new Insets(15));

        // Header avec ID, auteur et date
        HBox header = new HBox(10);
        header.setAlignment(Pos.CENTER_LEFT);

        Label lblId = new Label("#" + post.getPostId());
        lblId.setStyle("-fx-font-weight: bold; -fx-text-fill: #2196F3; -fx-font-size: 14;");

        Label lblUser = new Label("👤 " + post.getUsername());
        lblUser.setStyle("-fx-font-weight: bold;");

        Label lblDate = new Label("• " + formatDate(post.getCreatedAt()));
        lblDate.setStyle("-fx-text-fill: #666;");

        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);

        // Bouton supprimer
        Button btnDelete = new Button("🗑 Supprimer");
        btnDelete.setStyle("-fx-background-color: #f44336; -fx-text-fill: white; -fx-background-radius: 5;");
        btnDelete.setOnAction(e -> deletePost(post));

        header.getChildren().addAll(lblId, lblUser, lblDate, spacer, btnDelete);

        // Contenu du post
        Label lblContent = new Label(post.getContent());
        lblContent.setWrapText(true);
        lblContent.setStyle("-fx-font-size: 14;");

        // Image si présente
        VBox contentBox = new VBox(10, lblContent);
        if (post.getImagePath() != null && !post.getImagePath().isEmpty()) {
            Label lblImage = new Label("📷 Image attachée");
            lblImage.setStyle("-fx-text-fill: #666; -fx-font-style: italic;");
            contentBox.getChildren().add(lblImage);
        }

        // Séparateur
        Separator separator = new Separator();

        card.getChildren().addAll(header, contentBox, separator);
        return card;
    }

    private VBox createCommentCard(Comment comment) {
        VBox card = new VBox(10);
        card.setStyle("-fx-background-color: #c8e6c9; -fx-padding: 15; -fx-background-radius: 10; " +
                "-fx-border-color: #4caf50; -fx-border-radius: 10;");
        card.setPadding(new Insets(15));

        // Header avec ID, auteur et date
        HBox header = new HBox(10);
        header.setAlignment(Pos.CENTER_LEFT);

        Label lblId = new Label("#" + comment.getIdComments());
        lblId.setStyle("-fx-font-weight: bold; -fx-text-fill: #4CAF50; -fx-font-size: 14;");

        Label lblUser = new Label("👤 " + comment.getUsername());
        lblUser.setStyle("-fx-font-weight: bold;");

        Label lblDate = new Label("• " + formatDate(comment.getCreatedAt()));
        lblDate.setStyle("-fx-text-fill: #666;");

        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);

        // Bouton supprimer
        Button btnDelete = new Button("🗑 Supprimer");
        btnDelete.setStyle("-fx-background-color: #f44336; -fx-text-fill: white; -fx-background-radius: 5;");
        btnDelete.setOnAction(e -> deleteComment(comment));

        header.getChildren().addAll(lblId, lblUser, lblDate, spacer, btnDelete);

        // Info du post parent
        String postInfo;
        try {
            Post parentPost = postService.getById(comment.getPostId());
            postInfo = parentPost != null
                    ? "Sur: " + parentPost.getContent().substring(0, Math.min(40, parentPost.getContent().length()))
                            + "..."
                    : "Post #" + comment.getPostId();
        } catch (SQLException e) {
            postInfo = "Post #" + comment.getPostId();
        }
        Label lblPost = new Label("📝 " + postInfo);
        lblPost.setStyle("-fx-text-fill: #666; -fx-font-size: 12;");

        // Contenu du commentaire
        Label lblContent = new Label(comment.getContent());
        lblContent.setWrapText(true);
        lblContent.setStyle("-fx-font-size: 14; -fx-padding: 10 0 0 0;");

        // Indication si c'est une réponse
        if (comment.isReply()) {
            Label lblReply = new Label("↩️ Réponse au commentaire #" + comment.getParentCommentId());
            lblReply.setStyle("-fx-text-fill: #2196F3; -fx-font-size: 11; -fx-font-style: italic;");
            card.getChildren().addAll(header, lblPost, lblReply, lblContent);
        } else {
            card.getChildren().addAll(header, lblPost, lblContent);
        }

        return card;
    }

    private void loadStats() {
        try {
            ServiceUser userService = new ServiceUser();
            int users = userService.recuperer().size();
            int posts = postService.recuperer().size();
            int comments = commentService.recuperer().size();

            lblTotalUsers.setText(String.valueOf(users));
            lblTotalPosts.setText(String.valueOf(posts));
            lblTotalComments.setText(String.valueOf(comments));
        } catch (SQLException e) {
            showAlert("Erreur", "Impossible de charger les statistiques: " + e.getMessage());
        }
    }

    private void deletePost(Post post) {
        Alert confirm = new Alert(Alert.AlertType.CONFIRMATION);
        confirm.setTitle("Confirmation");
        confirm.setHeaderText("Supprimer le post #" + post.getPostId());
        confirm.setContentText("De: " + post.getUsername() + "\nContenu: " +
                post.getContent().substring(0, Math.min(50, post.getContent().length()))
                + "...\n\nCette action est irréversible.");

        confirm.showAndWait().ifPresent(response -> {
            if (response == ButtonType.OK) {
                try {
                    postService.supprimer(post.getPostId());
                    loadPosts();
                    loadStats();
                    showAlert("Succès", "Post supprimé avec succès");
                } catch (SQLException e) {
                    showAlert("Erreur", "Impossible de supprimer: " + e.getMessage());
                }
            }
        });
    }

    private void deleteComment(Comment comment) {
        Alert confirm = new Alert(Alert.AlertType.CONFIRMATION);
        confirm.setTitle("Confirmation");
        confirm.setHeaderText("Supprimer le commentaire #" + comment.getIdComments());
        confirm.setContentText("De: " + comment.getUsername() + "\nContenu: " +
                comment.getContent().substring(0, Math.min(50, comment.getContent().length()))
                + "...\n\nCette action est irréversible.");

        confirm.showAndWait().ifPresent(response -> {
            if (response == ButtonType.OK) {
                try {
                    commentService.supprimer(comment.getIdComments());
                    loadComments();
                    loadStats();
                    showAlert("Succès", "Commentaire supprimé avec succès");
                } catch (SQLException e) {
                    showAlert("Erreur", "Impossible de supprimer: " + e.getMessage());
                }
            }
        });
    }

    @FXML
    void refreshData() {
        loadData();
        loadStats();
    }

    @FXML
    void backToHome() {
        try {
            Stage stage = (Stage) tabPane.getScene().getWindow();
            Parent root = FXMLLoader.load(getClass().getResource("/gui/Accueil.fxml"));
            stage.setScene(new Scene(root));
            stage.setTitle("TuniVoyage");
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    void logout() {
        ServiceUser.logout();
        backToHome();
    }

    private void showAlert(String title, String message) {
        Alert alert = new Alert(title.equals("Succès") ? Alert.AlertType.INFORMATION : Alert.AlertType.ERROR);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private String formatDate(LocalDateTime d) {
        long m = ChronoUnit.MINUTES.between(d, LocalDateTime.now());
        return m < 1 ? "À l'instant"
                : m < 60 ? "Il y a " + m + " min"
                        : ChronoUnit.HOURS.between(d, LocalDateTime.now()) < 24
                                ? "Il y a " + ChronoUnit.HOURS.between(d, LocalDateTime.now()) + " h"
                                : d.format(DateTimeFormatter.ofPattern("dd/MM/yyyy"));
    }
}
