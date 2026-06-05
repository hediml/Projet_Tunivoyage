package controllers.boutique;

import controllers.NavbarController;
import utils.UIAnimationUtil;
import entities.boutique.Materiel;
import javafx.animation.FadeTransition;
import javafx.collections.ListChangeListener;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Label;
import javafx.scene.control.TextArea;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.image.PixelWriter;
import javafx.scene.image.WritableImage;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.VBox;
import javafx.scene.layout.HBox;
import javafx.stage.Stage;
import javafx.util.Duration;

import java.io.File;
import java.io.InputStream;
import java.net.URL;
import java.net.URI;
import java.util.ResourceBundle;

public class ClientProductDetailController implements Initializable {
    @FXML
    private BorderPane rootPane;
    @FXML
    private VBox navbarContainer;
    @FXML
    private ImageView productImageView;
    @FXML
    private Label productNameLabel;
    @FXML
    private Label productCategoryLabel;
    @FXML
    private Label productPriceLabel;
    @FXML
    private Label productStockLabel;
    @FXML
    private TextArea productDescriptionArea;
    @FXML
    private Label cartCountLabel;
    @FXML
    private Label statusLabel;

    private Materiel product;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        // Inject shared navbar
        navbarContainer.getChildren().add(0, NavbarController.createNavbar("boutique", rootPane));

        setupCartListener();
        productDescriptionArea.setEditable(false);
        productDescriptionArea.setWrapText(true);

        rootPane.setOpacity(0);
        FadeTransition fadeIn = new FadeTransition(Duration.millis(260), rootPane);
        fadeIn.setFromValue(0);
        fadeIn.setToValue(1);
        fadeIn.play();

        UIAnimationUtil.applyGlobalAnimations(rootPane);
        UIAnimationUtil.playPageEntrance(rootPane);
    }

    private void setupCartListener() {
        ClientCartController.getCartItems()
                .addListener((ListChangeListener<ClientCartController.CartLine>) change -> refreshCartCount());
        refreshCartCount();
    }

    public void setProduct(Materiel product) {
        this.product = product;
        if (productNameLabel != null) {
            displayProduct();
        }
    }

    private void displayProduct() {
        if (product == null) {
            return;
        }

        productNameLabel.setText(safe(product.getNom()));
        productCategoryLabel.setText(getCategoryName(product));
        productPriceLabel.setText(String.format("%.2f DT", product.getPrix()));
        productStockLabel.setText("Stock: " + product.getQuantite());

        String description = safe(product.getDescription()).trim().isEmpty()
                ? "Aucune description disponible pour ce materiel."
                : safe(product.getDescription());
        productDescriptionArea.setText(description);

        productImageView.setImage(loadProductImage(product.getImage()));
    }

    @FXML
    private void handleAddToCart() {
        if (product == null) {
            return;
        }

        ClientCartController.addToCart(product, 1);
        setStatus("Produit ajoute au panier.");
        refreshCartCount();
    }

    @FXML
    private void handleBuyNow() {
        if (product == null) {
            return;
        }

        ClientCartController.addToCart(product, 1);
        setStatus("Redirection vers la validation...");

        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/client_checkout.fxml"));
            Stage stage = (Stage) rootPane.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);

            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }

            stage.setScene(scene);
            stage.setTitle("TuniVoyage - Panier");
        } catch (Exception e) {
            showError("Impossible d'ouvrir le panier: " + e.getMessage());
        }
    }

    @FXML
    private void handleBackToShop() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/client_shop.fxml"));
            Stage stage = (Stage) rootPane.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);

            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }

            stage.setScene(scene);
            stage.setTitle("TuniVoyage Boutique - Materiel de voyage");
        } catch (Exception e) {
            showError("Impossible de revenir a la boutique: " + e.getMessage());
        }
    }

    @FXML
    private void handleOpenCart() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/boutique/client_checkout.fxml"));
            Stage stage = (Stage) rootPane.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);

            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }

            stage.setScene(scene);
            stage.setTitle("TuniVoyage - Panier");
        } catch (Exception e) {
            showError("Impossible d'ouvrir le panier: " + e.getMessage());
        }
    }

    private void refreshCartCount() {
        cartCountLabel.setText(String.valueOf(ClientCartController.getTotalQuantity()));
    }

    private void setStatus(String message) {
        statusLabel.setText(message);
    }

    private String getCategoryName(Materiel item) {
        if (item.getCategorie() != null && item.getCategorie().getService() != null
                && !item.getCategorie().getService().trim().isEmpty()) {
            return item.getCategorie().getService();
        }
        return "Sans categorie";
    }

    private String safe(String value) {
        return value == null ? "" : value;
    }

    private Image loadProductImage(String imageValue) {
        String value = safe(imageValue).trim();

        if (!value.isEmpty()) {
            try {
                if (value.startsWith("http://") || value.startsWith("https://")) {
                    return new Image(value, true);
                }

                if (value.startsWith("file:/")) {
                    try {
                        File fromUri = new File(URI.create(value));
                        if (fromUri.exists() && fromUri.isFile()) {
                            return new Image(fromUri.toURI().toString(), true);
                        }
                    } catch (Exception ignored) {
                    }
                }

                File file = new File(value);
                if (file.exists()) {
                    return new Image(file.toURI().toString(), true);
                }

                File normalizedFile = new File(value.replace("\\", File.separator));
                if (normalizedFile.exists() && normalizedFile.isFile()) {
                    return new Image(normalizedFile.toURI().toString(), true);
                }

                File fallback = resolveFileFromCommonFolders(value);
                if (fallback != null) {
                    return new Image(fallback.toURI().toString(), true);
                }

                String normalizedPath = value.replace("\\", "/");
                if (!normalizedPath.startsWith("/")) {
                    normalizedPath = "/" + normalizedPath;
                }

                String[] paths = {
                        "/images/" + value,
                        "/client/images/" + value,
                        "/Boutique/icons/" + value,
                        "/" + value,
                        normalizedPath,
                        "/images/" + new File(value).getName(),
                        "/client/images/" + new File(value).getName(),
                        "/Boutique/icons/" + new File(value).getName(),
                        "/images/icons/" + new File(value).getName()
                };

                for (String path : paths) {
                    String cleanPath = path.replace("\\", "/");
                    InputStream stream = getClass().getResourceAsStream(cleanPath);
                    if (stream != null && getClass().getResource(cleanPath) != null) {
                        stream.close();
                        return new Image(getClass().getResource(cleanPath).toExternalForm(), true);
                    }
                }
            } catch (Exception ignored) {
            }
        }

        return createPlaceholderImage();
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

    private Image createPlaceholderImage() {
        int width = 800;
        int height = 520;
        WritableImage image = new WritableImage(width, height);
        PixelWriter writer = image.getPixelWriter();

        for (int y = 0; y < height; y++) {
            for (int x = 0; x < width; x++) {
                double ratio = (double) y / height;
                int r = (int) (30 + (70 * ratio));
                int g = (int) (95 + (90 * ratio));
                int b = (int) (110 + (90 * ratio));
                int argb = (255 << 24) | (r << 16) | (g << 8) | b;
                writer.setArgb(x, y, argb);
            }
        }

        return image;
    }

    private void showError(String message) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle("Erreur");
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }
}
