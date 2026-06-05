package controllers.boutique;

import controllers.NavbarController;
import utils.UIAnimationUtil;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.scene.layout.Region;
import javafx.scene.layout.TilePane;
import javafx.scene.layout.VBox;
import entities.boutique.Commande;
import entities.boutique.LigneCommande;
import entities.boutique.Materiel;
import javafx.animation.FadeTransition;
import javafx.animation.ParallelTransition;
import javafx.animation.ScaleTransition;
import javafx.animation.TranslateTransition;
import javafx.application.Platform;
import javafx.collections.FXCollections;
import javafx.collections.ListChangeListener;
import javafx.collections.ObservableList;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.ComboBox;
import javafx.scene.control.Label;
import javafx.scene.control.TextField;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.image.PixelWriter;
import javafx.scene.image.WritableImage;
import javafx.scene.layout.Priority;
import javafx.scene.layout.Region;
import javafx.scene.layout.TilePane;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import javafx.util.Duration;
import services.boutique.MaterielService;
import services.FileStorageService;
import javafx.animation.KeyFrame;
import javafx.animation.Timeline;
import javafx.util.Duration;

import java.io.File;
import java.io.InputStream;
import java.net.URL;
import java.net.URI;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.ArrayList;
import java.sql.SQLException;
import java.util.LinkedHashSet;
import java.util.List;
import java.util.Random;
import java.util.ResourceBundle;
import java.util.Set;
import java.util.stream.Collectors;
import services.boutique.CommandeService;
import java.util.regex.Pattern;

public class ClientShopController implements Initializable {
    @FXML
    private BorderPane rootPane;
    @FXML
    private VBox navbarContainer;
    @FXML
    private TextField searchField;
    @FXML
    private ComboBox<String> categoryFilter;
    @FXML
    private TilePane productGrid;
    @FXML
    private Label cartCountLabel;
    @FXML
    private Label statusLabel;

    private final MaterielService materielService = new MaterielService();
    private final CommandeService commandeService = new CommandeService();
    private final ObservableList<Materiel> allProducts = FXCollections.observableArrayList();
    private Timeline refreshTimeline;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        // Inject navbar into the container
        navbarContainer.getChildren().add(0, NavbarController.createNavbar("boutique", rootPane));

        setupInputValidation();
        setupFilters();
        setupCartListener();
        loadProducts();
        startAutoRefresh();

        Platform.runLater(() -> {
            if (productGrid != null && productGrid.getScene() != null) {
                Parent root = productGrid.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
    }

    private void setupFilters() {
        categoryFilter.getItems().setAll("Toutes");
        categoryFilter.getSelectionModel().selectFirst();

        searchField.textProperty().addListener((obs, oldValue, newValue) -> renderFilteredProducts());
        categoryFilter.valueProperty().addListener((obs, oldValue, newValue) -> renderFilteredProducts());
    }

    private void setupInputValidation() {
        if (searchField != null) {
            Pattern pattern = Pattern.compile("[\\p{L}0-9\\s\\-_'.,]{0,120}");
            searchField.setTextFormatter(new javafx.scene.control.TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }
    }

    private void setupCartListener() {
        ClientCartController.getCartItems()
                .addListener((ListChangeListener<ClientCartController.CartLine>) change -> refreshCartCount());
        refreshCartCount();
    }

    private String lastState = "";

    private void loadProducts() {
        try {
            List<Materiel> loaded = materielService.getAllWithCategorie().stream()
                    .filter(p -> p.getQuantite() > 0)
                    .collect(Collectors.toList());

            String currentState = loaded.stream()
                    .map(p -> p.getIdMateriel() + ":" + p.getQuantite() + ":" + p.getPrix() + ":" + p.getNom())
                    .collect(Collectors.joining("|"));

            if (currentState.equals(lastState)) {
                return; // Pas de changement
            }
            lastState = currentState;

            allProducts.setAll(loaded);
            loadCategoryChoices(loaded);
            renderFilteredProducts();
            setStatus(loaded.size() + " produits disponibles");
        } catch (SQLException e) {
            setStatus("Erreur chargement produits");
            showError("Impossible de charger les materiels: " + e.getMessage());
        }
    }

    private void loadCategoryChoices(List<Materiel> products) {
        Set<String> categories = new LinkedHashSet<>();
        categories.add("Toutes");

        for (Materiel product : products) {
            categories.add(getCategoryName(product));
        }

        String selected = categoryFilter.getValue();
        categoryFilter.getItems().setAll(categories);
        if (selected != null && categories.contains(selected)) {
            categoryFilter.setValue(selected);
        } else {
            categoryFilter.getSelectionModel().selectFirst();
        }
    }

    private void renderFilteredProducts() {
        String search = searchField.getText() == null ? "" : searchField.getText().trim().toLowerCase();
        String selectedCategory = categoryFilter.getValue() == null ? "Toutes" : categoryFilter.getValue();

        List<Materiel> filtered = allProducts.stream()
                .filter(product -> "Toutes".equals(selectedCategory)
                        || getCategoryName(product).equalsIgnoreCase(selectedCategory))
                .filter(product -> search.isEmpty() || matchesSearch(product, search))
                .collect(Collectors.toList());

        productGrid.getChildren().clear();

        for (int i = 0; i < filtered.size(); i++) {
            VBox card = createProductCard(filtered.get(i));
            productGrid.getChildren().add(card);
            animateProductCard(card, i);
        }

        setStatus(filtered.size() + " produit(s) affiche(s)");
    }

    private boolean matchesSearch(Materiel product, String search) {
        return safe(product.getNom()).toLowerCase().contains(search)
                || safe(product.getDescription()).toLowerCase().contains(search)
                || getCategoryName(product).toLowerCase().contains(search);
    }

    private VBox createProductCard(Materiel product) {
        VBox card = new VBox(10);
        card.getStyleClass().add("product-card");
        card.setPrefWidth(260);

        ImageView imageView = new ImageView(loadProductImage(product));
        imageView.setFitWidth(230);
        imageView.setFitHeight(170);
        imageView.setPreserveRatio(false);
        imageView.getStyleClass().add("product-image");

        Label nameLabel = new Label(safe(product.getNom()));
        nameLabel.getStyleClass().add("product-name");
        nameLabel.setWrapText(true);

        Label categoryLabel = new Label(getCategoryName(product));
        categoryLabel.getStyleClass().add("product-category");

        Label priceLabel = new Label(String.format("%.2f DT", product.getPrix()));
        priceLabel.getStyleClass().add("product-price");

        Button detailsBtn = new Button("Voir details");
        detailsBtn.getStyleClass().add("primary-button");
        detailsBtn.setMaxWidth(Double.MAX_VALUE);
        detailsBtn.setOnAction(event -> openProductDetail(product));

        Region spacer = new Region();
        VBox.setVgrow(spacer, Priority.ALWAYS);

        card.getChildren().addAll(imageView, nameLabel, categoryLabel, priceLabel, spacer, detailsBtn);
        installHoverAnimation(card);
        return card;
    }

    private void installHoverAnimation(VBox card) {
        card.setOnMouseEntered(event -> {
            ScaleTransition scale = new ScaleTransition(Duration.millis(180), card);
            scale.setToX(1.03);
            scale.setToY(1.03);
            scale.play();
        });

        card.setOnMouseExited(event -> {
            ScaleTransition scale = new ScaleTransition(Duration.millis(180), card);
            scale.setToX(1.0);
            scale.setToY(1.0);
            scale.play();
        });
    }

    private void animateProductCard(VBox card, int index) {
        card.setOpacity(0);
        card.setTranslateY(22);

        FadeTransition fade = new FadeTransition(Duration.millis(420), card);
        fade.setFromValue(0);
        fade.setToValue(1);

        TranslateTransition slide = new TranslateTransition(Duration.millis(420), card);
        slide.setFromY(22);
        slide.setToY(0);

        ParallelTransition transition = new ParallelTransition(fade, slide);
        transition.setDelay(Duration.millis(index * 70L));
        transition.play();
    }

    private void openProductDetail(Materiel product) {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/boutique/client_product_detail.fxml"));
            Parent root = loader.load();

            ClientProductDetailController controller = loader.getController();
            controller.setProduct(product);

            switchScene(root, "TuniVoyage - Detail produit");
        } catch (Exception e) {
            showError("Impossible d'ouvrir le detail: " + e.getMessage());
        }
    }

    @FXML
    private void handleOpenCart() {
        if (ClientCartController.getCartItems().isEmpty()) {
            showInfo("Panier", "Votre panier est vide.");
            return;
        }

        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/client_checkout.fxml"));
            switchScene(root, "TuniVoyage - Panier");
        } catch (Exception e) {
            showError("Impossible d'ouvrir le panier: " + e.getMessage());
        }
    }

    @FXML
    private void handleViewOrders() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/client_order_history.fxml"));
            switchScene(root, "TuniVoyage - Historique des commandes");
        } catch (Exception e) {
            showError("Impossible d'ouvrir l'historique: " + e.getMessage());
        }
    }

    @FXML
    private void handleLogout() {
        try {
            saveCartBeforeLogoutIfNeeded();
            Parent root = FXMLLoader.load(getClass().getResource("/gui/utilisateur/Login.fxml"));
            switchScene(root, "TuniVoyage - Connexion");
        } catch (Exception e) {
            showError("Erreur deconnexion: " + e.getMessage());
        }
    }

    private void switchScene(Parent newRoot, String title) {
        Stage stage = (Stage) productGrid.getScene().getWindow();

        Scene current = stage.getScene();
        if (current == null) {
            Scene scene = new Scene(newRoot, 1300, 800);
            addClientStylesheet(scene);
            stage.setScene(scene);
            stage.setTitle(title);
            return;
        }

        Parent oldRoot = current.getRoot();
        FadeTransition fadeOut = new FadeTransition(Duration.millis(160), oldRoot);
        fadeOut.setFromValue(1);
        fadeOut.setToValue(0);

        fadeOut.setOnFinished(event -> {
            Scene newScene = new Scene(newRoot, 1300, 800);
            addClientStylesheet(newScene);
            stage.setScene(newScene);
            stage.setTitle(title);

            newRoot.setOpacity(0);
            FadeTransition fadeIn = new FadeTransition(Duration.millis(220), newRoot);
            fadeIn.setFromValue(0);
            fadeIn.setToValue(1);
            fadeIn.play();
        });

        fadeOut.play();
    }

    private void addClientStylesheet(Scene scene) {
        URL css = getClass().getResource("/css/eco-horizon.css");
        if (css != null && !scene.getStylesheets().contains(css.toExternalForm())) {
            scene.getStylesheets().add(css.toExternalForm());
        }
    }

    private void refreshCartCount() {
        cartCountLabel.setText(String.valueOf(ClientCartController.getTotalQuantity()));
    }

    private String getCategoryName(Materiel product) {
        if (product.getCategorie() != null && product.getCategorie().getService() != null
                && !product.getCategorie().getService().trim().isEmpty()) {
            return product.getCategorie().getService();
        }
        return "Sans categorie";
    }

    private String safe(String value) {
        return value == null ? "" : value;
    }

    private Image loadProductImage(Materiel product) {
        String imageValue = product == null ? null : product.getImage();
        String imageRef = safe(imageValue).trim().toLowerCase();
        if (!imageRef.isEmpty() && !isLikelyScenicImage(imageRef)) {
            String uri = FileStorageService.toAccessibleUri(imageValue);
            if (uri != null) {
                try {
                    Image img = new Image(uri, true);
                    if (!img.isError()) {
                        return img;
                    }
                } catch (Exception ignored) {
                }
            }
        }
        return createProfessionalPlaceholder(product);
    }

    private File resolveFileFromCommonFolders(String value) {
        File raw = new File(value);
        String fileName = raw.getName();
        String userHome = System.getProperty("user.home", "");

        File[] candidates = {
                new File(userHome + File.separator + "Desktop", fileName),
                new File(userHome + File.separator + "Pictures", fileName),
                new File(userHome + File.separator + "Downloads", fileName),
                new File("src" + File.separator + "main" + File.separator + "resources" + File.separator + "images",
                        fileName),
                new File("src" + File.separator + "main" + File.separator + "resources" + File.separator + "images"
                        + File.separator + "icons", fileName)
        };

        for (File candidate : candidates) {
            if (candidate.exists() && candidate.isFile()) {
                return candidate;
            }
        }
        return null;
    }

    private Image createProfessionalPlaceholder(Materiel product) {
        int width = 360;
        int height = 240;
        WritableImage image = new WritableImage(width, height);
        PixelWriter writer = image.getPixelWriter();

        String name = product == null ? "" : safe(product.getNom()).toLowerCase();
        String category = product == null ? "" : getCategoryName(product).toLowerCase();
        int[] palette = pickPalette(name + " " + category);
        int rBase = palette[0];
        int gBase = palette[1];
        int bBase = palette[2];

        for (int y = 0; y < height; y++) {
            for (int x = 0; x < width; x++) {
                double ratio = (double) y / height;
                int r = (int) (rBase + (35 * ratio));
                int g = (int) (gBase + (45 * ratio));
                int b = (int) (bBase + (40 * ratio));
                if (x > width * 0.62 && y < height * 0.32) {
                    r = Math.min(255, r + 25);
                    g = Math.min(255, g + 25);
                    b = Math.min(255, b + 25);
                }
                int argb = (255 << 24) | (r << 16) | (g << 8) | b;
                writer.setArgb(x, y, argb);
            }
        }

        // Minimal "product card" motif to feel intentional/professional.
        int cardW = 150;
        int cardH = 110;
        int sx = (width - cardW) / 2;
        int sy = (height - cardH) / 2;
        for (int y = sy; y < sy + cardH; y++) {
            for (int x = sx; x < sx + cardW; x++) {
                int argb = (225 << 24) | (245 << 16) | (248 << 8) | 250;
                writer.setArgb(x, y, argb);
            }
        }
        for (int y = sy + 12; y < sy + 22; y++) {
            for (int x = sx + 18; x < sx + cardW - 18; x++) {
                int argb = (255 << 24) | (120 << 16) | (140 << 8) | 150;
                writer.setArgb(x, y, argb);
            }
        }
        for (int y = sy + 34; y < sy + 44; y++) {
            for (int x = sx + 18; x < sx + cardW - 48; x++) {
                int argb = (255 << 24) | (150 << 16) | (167 << 8) | 176;
                writer.setArgb(x, y, argb);
            }
        }
        for (int y = sy + 56; y < sy + 66; y++) {
            for (int x = sx + 18; x < sx + cardW - 72; x++) {
                int argb = (255 << 24) | (178 << 16) | (192 << 8) | 199;
                writer.setArgb(x, y, argb);
            }
        }

        return image;
    }

    private boolean isLikelyScenicImage(String value) {
        String v = value.toLowerCase();
        String[] scenicHints = {
                "beach", "plage", "mountain", "montagne", "lake", "lac", "road", "desert",
                "forest", "valley", "paysage", "coast", "sunset", "djerba", "tozeur",
                "bizerte", "hammamet", "chebika", "ain draham"
        };
        for (String hint : scenicHints) {
            if (v.contains(hint)) {
                return true;
            }
        }
        return false;
    }

    private int[] pickPalette(String context) {
        String c = context == null ? "" : context;
        if (c.contains("secours") || c.contains("first") || c.contains("security")) {
            return new int[] {66, 98, 114};
        }
        if (c.contains("lampe") || c.contains("frontal") || c.contains("batterie") || c.contains("electron")) {
            return new int[] {48, 74, 102};
        }
        if (c.contains("sac") || c.contains("organisateur") || c.contains("bag")) {
            return new int[] {71, 96, 82};
        }
        if (c.contains("paddle") || c.contains("gilet") || c.contains("drybag") || c.contains("eau")) {
            return new int[] {45, 95, 110};
        }
        if (c.contains("popote") || c.contains("rechaud") || c.contains("cuisine")) {
            return new int[] {96, 88, 68};
        }
        if (c.contains("tente") || c.contains("couchage") || c.contains("camping")) {
            return new int[] {73, 85, 62};
        }
        return new int[] {56, 92, 88};
    }

    private void setStatus(String message) {
        statusLabel.setText(message);
    }

    private void showError(String message) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle("Erreur");
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private void showInfo(String title, String message) {
        Alert alert = new Alert(Alert.AlertType.INFORMATION);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private void saveCartBeforeLogoutIfNeeded() {
        if (ClientCartController.getCartItems().isEmpty()) {
            return;
        }

        try {
            Commande commande = new Commande();
            commande.setReference(generateCartReference());
            commande.setDateCommande(LocalDateTime.now());
            commande.setStatut("PANIER_SAUVE");
            commande.setNom("CLIENT");
            commande.setPrenom("ANONYME");
            commande.setCin(11111111);
            commande.setLocalisation("Panier sauvegarde lors deconnexion");
            commande.setTelephone(null);
            commande.setEmail(null);
            commande.setModePaiement("NON_DEFINI");
            commande.setFraisLivraison(0f);

            float ht = (float) ClientCartController.getTotalPrice();
            float tva = ht * 0.19f;
            commande.setMontantHT(ht);
            commande.setMontantTVA(tva);
            commande.setMontantTTC(ht + tva);

            List<LigneCommande> lignes = new ArrayList<>();
            for (ClientCartController.CartLine line : ClientCartController.getCartItems()) {
                Materiel p = line.getProduct();
                if (p == null) {
                    continue;
                }
                LigneCommande lc = new LigneCommande();
                lc.setIdMateriel(p.getIdMateriel());
                lc.setQuantite(line.getQuantity());
                lc.setPrixUnitaire(p.getPrix());
                lc.setSousTotal((float) line.getSubTotal());
                lc.setMateriel(p);
                lignes.add(lc);
            }
            commande.setLignes(lignes);

            if (!lignes.isEmpty()) {
                commandeService.createCommandeWithLignes(commande);
                ClientCartController.clearCart();
                showInfo("Panier sauvegarde", "Le panier a ete enregistre avant la deconnexion.");
            }
        } catch (Exception e) {
            showError("Echec sauvegarde panier avant deconnexion: " + e.getMessage());
        }
    }

    private String generateCartReference() {
        String datePart = DateTimeFormatter.ofPattern("yyyyMMddHHmmss").format(LocalDateTime.now());
        int rnd = new Random().nextInt(900) + 100;
        return "CART-" + datePart + "-" + rnd;
    }

    private void startAutoRefresh() {
        if (refreshTimeline != null) {
            refreshTimeline.stop();
        }
        refreshTimeline = new Timeline(new KeyFrame(Duration.seconds(10), e -> {
            if (searchField == null || searchField.getText().isEmpty()) {
                loadProducts();
            }
        }));
        refreshTimeline.setCycleCount(Timeline.INDEFINITE);
        refreshTimeline.play();
    }
}
