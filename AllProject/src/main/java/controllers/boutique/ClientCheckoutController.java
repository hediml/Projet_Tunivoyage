package controllers.boutique;

import controllers.NavbarController;
import utils.UIAnimationUtil;
import entities.boutique.Commande;
import entities.boutique.Materiel;
import javafx.animation.FadeTransition;
import javafx.application.Platform;
import javafx.collections.ListChangeListener;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.image.PixelWriter;
import javafx.scene.image.WritableImage;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.scene.layout.Region;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import javafx.util.Duration;

import java.io.File;
import java.io.InputStream;
import java.net.URL;
import java.util.ResourceBundle;

public class ClientCheckoutController implements Initializable {
    @FXML
    private BorderPane rootPane;
    @FXML
    private VBox navbarContainer;

    @FXML
    private VBox lineItemsContainer;
    @FXML
    private Label itemsCountLabel;
    @FXML
    private Label subtotalLabel;
    @FXML
    private Label statusLabel;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        // Inject shared navbar
        navbarContainer.getChildren().add(0, NavbarController.createNavbar("boutique", rootPane));

        ClientCartController.getCartItems()
                .addListener((ListChangeListener<ClientCartController.CartLine>) change -> refreshUI());
        refreshUI();

        FadeTransition fade = new FadeTransition(Duration.millis(260), lineItemsContainer);
        fade.setFromValue(0);
        fade.setToValue(1);
        fade.play();

        Platform.runLater(() -> {
            if (lineItemsContainer != null && lineItemsContainer.getScene() != null) {
                Parent root = lineItemsContainer.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
    }

    private void refreshUI() {
        lineItemsContainer.getChildren().clear();

        if (ClientCartController.getCartItems().isEmpty()) {
            Label empty = new Label("Votre panier est vide.");
            empty.getStyleClass().add("empty-label");
            lineItemsContainer.getChildren().add(empty);
            itemsCountLabel.setText("0 article");
            subtotalLabel.setText("0.00 DT");
            statusLabel.setText("Ajoutez des produits pour continuer.");
            return;
        }

        for (ClientCartController.CartLine line : ClientCartController.getCartItems()) {
            lineItemsContainer.getChildren().add(createLineCard(line));
        }

        itemsCountLabel.setText(ClientCartController.getTotalQuantity() + " article(s)");
        subtotalLabel.setText(String.format("%.2f DT", ClientCartController.getTotalPrice()));
        statusLabel.setText("Panier mis a jour.");
    }

    private HBox createLineCard(ClientCartController.CartLine line) {
        Materiel p = line.getProduct();

        HBox row = new HBox(14);
        row.getStyleClass().add("checkout-line");

        ImageView image = new ImageView(loadProductImage(p == null ? null : p.getImage()));
        image.setFitWidth(80);
        image.setFitHeight(60);
        image.setPreserveRatio(false);

        VBox info = new VBox(5);
        Label name = new Label(p == null ? "Produit" : safe(p.getNom()));
        name.getStyleClass().add("checkout-line-name");

        Label unit = new Label(String.format("Prix unitaire: %.2f DT", p == null ? 0f : p.getPrix()));
        unit.getStyleClass().add("checkout-line-meta");
        info.getChildren().addAll(name, unit);

        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);

        Button minus = new Button("-");
        minus.getStyleClass().add("qty-button");
        minus.setOnAction(e -> {
            int newQty = line.getQuantity() - 1;
            if (p != null) {
                ClientCartController.updateQuantity(p.getIdMateriel(), newQty);
            }
        });

        Label qty = new Label(String.valueOf(line.getQuantity()));
        qty.getStyleClass().add("qty-value");

        Button plus = new Button("+");
        plus.getStyleClass().add("qty-button");
        plus.setOnAction(e -> {
            if (p != null) {
                ClientCartController.updateQuantity(p.getIdMateriel(), line.getQuantity() + 1);
            }
        });

        Button remove = new Button("Retirer");
        remove.getStyleClass().add("remove-button");
        remove.setOnAction(e -> {
            if (p != null) {
                ClientCartController.updateQuantity(p.getIdMateriel(), 0);
            }
        });

        Label subtotal = new Label(String.format("%.2f DT", line.getSubTotal()));
        subtotal.getStyleClass().add("checkout-line-subtotal");

        row.getChildren().addAll(image, info, spacer, minus, qty, plus, remove, subtotal);
        return row;
    }

    @FXML
    private void handleProceed() {
        if (ClientCartController.getCartItems().isEmpty()) {
            showInfo("Panier", "Votre panier est vide.");
            return;
        }

        navigate("/gui/boutique/client_order_form.fxml", "TuniVoyage - Informations commande");
    }

    @FXML
    private void handleBackShop() {
        navigate("/gui/boutique/client_shop.fxml", "TuniVoyage - Boutique");
    }

    private void navigate(String fxmlPath, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxmlPath));
            Stage stage = (Stage) lineItemsContainer.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);
            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }
            stage.setScene(scene);
            stage.setTitle(title);
        } catch (Exception e) {
            showError("Navigation impossible: " + e.getMessage());
        }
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

                File file = new File(value);
                if (file.exists()) {
                    return new Image(file.toURI().toString(), true);
                }

                String[] paths = {
                        "/images/" + value,
                        "/client/images/" + value,
                        "/Boutique/icons/" + value,
                        "/" + value
                };

                for (String path : paths) {
                    InputStream stream = getClass().getResourceAsStream(path);
                    if (stream != null) {
                        stream.close();
                        return new Image(getClass().getResource(path).toExternalForm(), true);
                    }
                }
            } catch (Exception ignored) {
            }
        }

        WritableImage image = new WritableImage(180, 120);
        PixelWriter writer = image.getPixelWriter();
        for (int y = 0; y < 120; y++) {
            for (int x = 0; x < 180; x++) {
                writer.setArgb(x, y, 0xFF2D5F3F);
            }
        }
        return image;
    }

    private void showInfo(String title, String message) {
        Alert alert = new Alert(Alert.AlertType.INFORMATION);
        alert.setTitle(title);
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private void showError(String message) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle("Erreur");
        alert.setHeaderText(null);
        alert.setContentText(message);
        alert.showAndWait();
    }
}
