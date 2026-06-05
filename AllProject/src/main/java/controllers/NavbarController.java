package controllers;

import controllers.utilisateur.LoginController;
import entities.utilisateur.User;
import javafx.fxml.FXMLLoader;
import javafx.scene.Node;
import javafx.scene.Parent;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Region;
import javafx.scene.layout.Priority;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import services.FileStorageService;
import services.utilisateur.ServiceUser;
import utils.SceneNavigator;

import java.io.IOException;

public class NavbarController {

    public static void injectNavbar(javafx.scene.layout.BorderPane rootPane, String currentSection) {
        if (rootPane == null) {
            return;
        }
        HBox navbar = createNavbar(currentSection, rootPane);
        rootPane.setTop(navbar);
    }

    public static HBox createNavbar(String currentSection, Node contextNode) {
        User currentUser = ServiceUser.getCurrentUser();
        
        // If admin, we show a simplified admin navbar with a logout button
        if (currentUser != null && currentUser.isAdmin()) {
            HBox adminNavbar = new HBox(15);
            adminNavbar.setAlignment(javafx.geometry.Pos.CENTER_RIGHT);
            adminNavbar.setStyle(
                    "-fx-padding: 15 25; "
                            + "-fx-background-color: transparent;");
            
            Label adminLabel = new Label("Compte Admin: " + currentUser.getUsername());
            adminLabel.setStyle("-fx-text-fill: #1b4332; -fx-font-weight: bold; -fx-font-size: 14;");

            Button btnLogout = new Button("Déconnexion");
            btnLogout.setStyle("-fx-background-color: #f44336; -fx-text-fill: white; -fx-font-weight: bold; -fx-background-radius: 15; -fx-padding: 5 15; -fx-cursor: hand;");
            btnLogout.setOnAction(e -> {
                ServiceUser.logout();
                navigateTo(contextNode, "/gui/Accueil.fxml", "TuniVoyage - Accueil");
            });

            adminNavbar.getChildren().addAll(adminLabel, btnLogout);
            return adminNavbar;
        }

        HBox navbar = new HBox(8);
        navbar.setAlignment(javafx.geometry.Pos.CENTER_LEFT);
        navbar.setStyle(
                "-fx-padding: 10 25; "
                        + "-fx-background-color: linear-gradient(to right, #1b5e20, #2e7d32, #43a047); "
                        + "-fx-border-color: rgba(255,255,255,0.22); -fx-border-width: 0 0 1 0;");

        ImageView logo = new ImageView();
        try {
            logo.setImage(new Image(NavbarController.class.getResourceAsStream("/images/logo.jpg")));
        } catch (Exception ignored) {
        }
        logo.setFitHeight(30);
        logo.setPreserveRatio(true);

        Label brand = new Label("TuniVoyage");
        brand.setStyle("-fx-font-size: 18; -fx-font-weight: 800; -fx-text-fill: #f1f8e9;");

        Region spacer1 = new Region();
        spacer1.setPrefWidth(12);

        Button btnHome = createNavButton("Accueil", "accueil", currentSection);
        btnHome.setOnAction(e -> navigateTo(contextNode, "/gui/Accueil.fxml", "TuniVoyage - Accueil"));

        Button btnForum = createNavButton("Forum", "forum", currentSection);
        btnForum.setOnAction(e -> navigateWithLogin(contextNode, "/gui/forum/Forum.fxml", "Forum TuniVoyage",
                "/gui/forum/Forum.fxml"));

        Button btnMessages = createNavButton("Messages", "messages", currentSection);
        btnMessages.setOnAction(e -> navigateWithLogin(contextNode, "/gui/forum/MessagerieListe.fxml", "Messagerie",
                "/gui/forum/MessagerieListe.fxml"));

        Button btnShop = createNavButton("Boutique", "boutique", currentSection);
        btnShop.setOnAction(e -> navigateTo(contextNode, "/gui/boutique/client_shop.fxml", "Boutique TuniVoyage"));

        Button btnDest = createNavButton("Destinations", "destinations", currentSection);
        btnDest.setOnAction(e -> navigateWithLogin(contextNode, "/gui/destination/list_destinations.fxml",
                "Destinations TuniVoyage", "/gui/destination/list_destinations.fxml"));

        Button btnRes = createNavButton("Reservations", "reservations", currentSection);
        btnRes.setOnAction(e -> navigateWithLogin(contextNode, "/gui/reservation/mes_reservations.fxml",
                "Mes Reservations", "/gui/reservation/mes_reservations.fxml"));

        Button btnRec = createNavButton("Reclamations", "reclamations", currentSection);
        btnRec.setOnAction(e -> navigateWithLogin(contextNode, "/gui/reclamation/mes_reclamations.fxml",
                "Mes Reclamations", "/gui/reclamation/mes_reclamations.fxml"));

        Button btnChatbot = createNavButton("Chatbot", "chatbot", currentSection);
        btnChatbot.setOnAction(e -> navigateTo(contextNode, "/gui/forum/Chatbot.fxml", "Assistant IA - TuniVoyage"));

        Region spacerMid = new Region();
        HBox.setHgrow(spacerMid, Priority.ALWAYS);

        // currentUser is already defined at the start of the method
        
        Button btnAdmin = null;
        Button btnLogout = null;
        Button btnLogin = null;
        HBox profileCard = null;
        if (currentUser != null) {
            profileCard = buildProfileCard(currentUser);
            profileCard.setCursor(javafx.scene.Cursor.HAND);
            User profileTarget = currentUser;
            profileCard.setOnMouseClicked(e -> navigateToProfile(contextNode, profileTarget));
            
            if (currentUser.isAdmin()) {
                btnAdmin = createNavButton("Admin", "admin", currentSection);
                btnAdmin.setStyle("-fx-background-color: #ff9800; -fx-text-fill: white; -fx-font-weight: bold; -fx-background-radius: 15; -fx-padding: 5 15; -fx-cursor: hand;");
                btnAdmin.setOnAction(e -> navigateTo(contextNode, "/gui/AdminMainDashboard.fxml", "Tableau de bord Admin"));
            }

            btnLogout = createNavButton("Déconnexion", "logout", currentSection);
            btnLogout.setStyle("-fx-background-color: transparent; -fx-text-fill: #f44336; -fx-font-weight: bold; -fx-border-color: #f44336; -fx-border-radius: 15; -fx-padding: 5 15; -fx-cursor: hand;");
            btnLogout.setOnAction(e -> {
                ServiceUser.logout();
                navigateTo(contextNode, "/gui/Accueil.fxml", "TuniVoyage - Accueil");
            });
        } else {
            btnLogin = createNavButton("Connexion", "login", currentSection);
            btnLogin.setStyle("-fx-background-color: white; -fx-text-fill: #1b5e20; -fx-font-weight: bold; -fx-background-radius: 15; -fx-padding: 5 15; -fx-cursor: hand;");
            btnLogin.setOnAction(e -> navigateTo(contextNode, "/gui/utilisateur/Login.fxml", "Connexion"));
        }

        navbar.getChildren().addAll(
                logo, brand, spacer1,
                btnHome, btnForum, btnMessages, btnShop, btnDest, btnRes, btnRec, btnChatbot,
                spacerMid);
        
        if (btnAdmin != null) {
            navbar.getChildren().add(btnAdmin);
        }
        if (profileCard != null) {
            navbar.getChildren().add(profileCard);
        }
        if (btnLogout != null) {
            navbar.getChildren().add(btnLogout);
        }
        if (btnLogin != null) {
            navbar.getChildren().add(btnLogin);
        }

        return navbar;
    }

    private static HBox buildProfileCard(User currentUser) {
        HBox card = new HBox(10);
        card.setAlignment(javafx.geometry.Pos.CENTER_LEFT);
        card.setStyle("-fx-padding: 6 12 6 8; -fx-background-color: rgba(255,255,255,0.92); "
                + "-fx-background-radius: 22; -fx-border-color: rgba(27,94,32,0.15); -fx-border-radius: 22;");

        javafx.scene.Node avatarNode;
        String photoUri = FileStorageService.toAccessibleUri(currentUser.getProfilePicture());
        if (photoUri != null && !photoUri.trim().isEmpty()) {
            try {
                Image image = new Image(photoUri, true);
                if (image.isError()) {
                    throw new IllegalArgumentException("Image profile invalide");
                }
                ImageView avatar = new ImageView(image);
                avatar.setFitWidth(40);
                avatar.setFitHeight(40);
                avatar.setStyle("-fx-background-radius: 14; -fx-border-color: #8bc34a; -fx-border-width: 2; -fx-border-radius: 14;");
                avatarNode = avatar;
            } catch (Exception ignored) {
                avatarNode = createFallbackAvatar(currentUser);
            }
        } else {
            avatarNode = createFallbackAvatar(currentUser);
        }

        VBox textBox = new VBox(1);
        Label name = new Label(currentUser.getUsername() == null ? "Utilisateur" : currentUser.getUsername());
        name.setStyle("-fx-text-fill: #1f4d39; -fx-font-size: 13; -fx-font-weight: 800;");
        Label email = new Label(currentUser.getEmail() == null ? "" : currentUser.getEmail());
        email.setStyle("-fx-text-fill: #6c7c72; -fx-font-size: 11;");
        textBox.getChildren().addAll(name, email);

        card.getChildren().addAll(avatarNode, textBox);
        return card;
    }

    private static Label createFallbackAvatar(User currentUser) {
        Label fallback = new Label(initialOf(currentUser != null ? currentUser.getUsername() : null));
        fallback.setMinSize(40, 40);
        fallback.setPrefSize(40, 40);
        fallback.setAlignment(javafx.geometry.Pos.CENTER);
        fallback.setStyle("-fx-background-color: linear-gradient(to right, #8bc34a, #4caf50); "
                + "-fx-background-radius: 14; -fx-text-fill: #1b4332; -fx-font-weight: 800;");
        return fallback;
    }

    private static String initialOf(String value) {
        if (value == null || value.trim().isEmpty()) {
            return "U";
        }
        return value.trim().substring(0, 1).toUpperCase();
    }

    private static Button createNavButton(String text, String section, String currentSection) {
        Button btn = new Button(text);
        if (section.equals(currentSection)) {
            btn.setStyle("-fx-background-color: #f1f8e9; -fx-text-fill: #1b5e20; -fx-font-size: 12; "
                    + "-fx-font-weight: 800; -fx-padding: 7 14; -fx-background-radius: 18; -fx-cursor: hand; "
                    + "-fx-border-color: rgba(255,255,255,0.75); -fx-border-radius: 18; -fx-border-width: 1.2;");
        } else {
            btn.setStyle("-fx-background-color: transparent; -fx-text-fill: #ecf7ed; -fx-font-size: 12; "
                    + "-fx-font-weight: 700; -fx-padding: 7 14; -fx-background-radius: 18; -fx-cursor: hand; "
                    + "-fx-border-color: transparent;");
        }
        return btn;
    }

    private static void navigateTo(Node contextNode, String fxmlPath, String title) {
        try {
            Parent root = FXMLLoader.load(NavbarController.class.getResource(fxmlPath));
            Stage stage = (Stage) contextNode.getScene().getWindow();
            SceneNavigator.navigate(stage, root, title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private static void navigateToProfile(Node contextNode, User user) {
        try {
            FXMLLoader loader = new FXMLLoader(NavbarController.class.getResource("/gui/utilisateur/Profil.fxml"));
            Parent root = loader.load();
            controllers.utilisateur.ProfilController controller = loader.getController();
            controller.setUser(user);
            Stage stage = (Stage) contextNode.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "Mon profil - TuniVoyage");
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    private static void navigateWithLogin(Node contextNode, String fxmlPath, String title, String redirectTo) {
        if (ServiceUser.getCurrentUser() == null) {
            try {
                FXMLLoader loader = new FXMLLoader(NavbarController.class.getResource("/gui/utilisateur/Login.fxml"));
                Parent root = loader.load();
                LoginController controller = loader.getController();
                controller.setRedirectAfterLogin(redirectTo);
                Stage stage = (Stage) contextNode.getScene().getWindow();
                SceneNavigator.navigate(stage, root, "Connexion");
            } catch (IOException e) {
                e.printStackTrace();
            }
        } else {
            navigateTo(contextNode, fxmlPath, title);
        }
    }
}
