package controllers.boutique;

import controllers.NavbarController;
import utils.PdfExportUtil;
import utils.UIAnimationUtil;
import entities.boutique.Commande;
import entities.boutique.LigneCommande;
import entities.boutique.Materiel;
import javafx.animation.FadeTransition;
import javafx.application.Platform;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.*;
import javafx.scene.layout.BorderPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.Priority;
import javafx.scene.web.WebEngine;
import javafx.scene.web.WebView;
import javafx.geometry.Insets;
import javafx.stage.Modality;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import javafx.util.Duration;
import services.boutique.CommandeService;
import services.utilisateur.ServiceUser;
import services.boutique.StripePaymentService;
import entities.utilisateur.User;

import java.awt.Desktop;
import java.io.File;
import java.net.URI;
import java.net.URL;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.ArrayList;
import java.util.List;
import java.util.Random;
import java.util.ResourceBundle;
import java.util.regex.Pattern;
import com.stripe.exception.AuthenticationException;

public class ClientOrderFormController implements Initializable {

    @FXML
    private BorderPane rootPane;
    @FXML
    private javafx.scene.layout.VBox navbarContainer;

    @FXML
    private ProgressBar progressBar;

    @FXML
    private TextField nomField;
    @FXML
    private TextField prenomField;
    @FXML
    private TextField cinField;
    @FXML
    private TextField telephoneField;
    @FXML
    private TextField emailField;
    @FXML
    private TextField localisationField;
    @FXML
    private TextField fraisLivraisonField;

    @FXML
    private RadioButton paiementCarte;
    @FXML
    private RadioButton paiementLivraison;
    @FXML
    private RadioButton paiementVirement;

    @FXML
    private Label montantHTLabel;
    @FXML
    private Label livraisonLabel;
    @FXML
    private Label montantTVALabel;
    @FXML
    private Label montantTTCLabel;
    @FXML
    private Label statusLabel;
    @FXML
    private ProgressIndicator loadingIndicator;

    private final ToggleGroup groupPaiement = new ToggleGroup();
    private final CommandeService commandeService = new CommandeService();

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        if (navbarContainer != null) {
            navbarContainer.getChildren().add(0, NavbarController.createNavbar("boutique", rootPane));
        } else if (rootPane != null) {
            NavbarController.injectNavbar(rootPane, "boutique");
        }
        progressBar.setProgress(0.66);
        setupInputValidation();

        paiementCarte.setToggleGroup(groupPaiement);
        paiementLivraison.setToggleGroup(groupPaiement);
        paiementVirement.setToggleGroup(groupPaiement);
        paiementCarte.setSelected(true);

        fraisLivraisonField.setText("0.00");
        loadingIndicator.setVisible(false);
        loadingIndicator.setManaged(false);

        fraisLivraisonField.textProperty().addListener((obs, oldValue, newValue) -> updateTotals());
        updateTotals();
        prefillUserInfo();

        FadeTransition fade = new FadeTransition(Duration.millis(260),
                nomField.getScene() == null ? progressBar : nomField.getScene().getRoot());
        fade.setFromValue(0);
        fade.setToValue(1);
        fade.play();

        Platform.runLater(() -> {
            if (progressBar != null && progressBar.getScene() != null) {
                Parent root = progressBar.getScene().getRoot();
                UIAnimationUtil.applyGlobalAnimations(root);
                UIAnimationUtil.playPageEntrance(root);
            }
        });
    }

    private void updateTotals() {
        float ht = (float) ClientCartController.getTotalPrice();
        float frais = getFraisLivraison();
        float tva = ht * 0.19f;
        float ttc = ht + tva + frais;

        montantHTLabel.setText(String.format("%.2f DT", ht));
        livraisonLabel.setText(String.format("%.2f DT", frais));
        montantTVALabel.setText(String.format("%.2f DT", tva));
        montantTTCLabel.setText(String.format("%.2f DT", ttc));
    }

    private float getFraisLivraison() {
        if (fraisLivraisonField == null || fraisLivraisonField.getText() == null
                || fraisLivraisonField.getText().trim().isEmpty()) {
            return 0f;
        }
        try {
            return Float.parseFloat(fraisLivraisonField.getText().trim());
        } catch (NumberFormatException e) {
            return 0f;
        }
    }

    @FXML
    private void handleConfirmOrder() {
        String validation = validateForm();
        if (validation != null) {
            statusLabel.setText(validation);
            return;
        }

        if (ClientCartController.getCartItems().isEmpty()) {
            statusLabel.setText("Panier vide. Retournez a la boutique.");
            return;
        }

        try {
            loadingIndicator.setVisible(true);
            loadingIndicator.setManaged(true);
            statusLabel.setText("Validation et enregistrement en cours...");

            Commande commande = buildCommande();
            if ("CB".equalsIgnoreCase(commande.getModePaiement())) {
                boolean paid = processStripeCardPayment(commande);
                if (!paid) {
                    statusLabel.setText("Paiement CB non confirme. Commande non enregistree.");
                    return;
                }
            }
            int generatedId = commandeService.createCommandeWithLignes(commande);
            commande.setIdCommande(generatedId);

            ClientOrderSession.setLastOrder(commande, commande.getLignes());
            ClientCartController.clearCart();

            exportCommandePdf(commande);

            navigate("/gui/boutique/client_order_confirmation.fxml", "TuniVoyage - Confirmation commande");
        } catch (Exception e) {
            statusLabel.setText("Erreur enregistrement: " + e.getMessage());
        } finally {
            loadingIndicator.setVisible(false);
            loadingIndicator.setManaged(false);
        }
    }

    private boolean processStripeCardPayment(Commande commande) {
        try {
            statusLabel.setText("Redirection vers Stripe...");
            StripePaymentService stripePaymentService = new StripePaymentService();
            com.stripe.model.checkout.Session session = stripePaymentService.createCheckoutSession(commande);

            String checkoutUrl = session.getUrl();
            if (checkoutUrl == null || checkoutUrl.trim().isEmpty()) {
                throw new IllegalStateException("URL Stripe Checkout non disponible.");
            }

            openUrlInBrowser(checkoutUrl);

            ButtonType verifyBtn = new ButtonType("Verifier paiement", ButtonBar.ButtonData.OK_DONE);
            ButtonType cancelBtn = new ButtonType("Annuler", ButtonBar.ButtonData.CANCEL_CLOSE);
            Alert prompt = new Alert(Alert.AlertType.INFORMATION);
            prompt.setTitle("Paiement Stripe");
            prompt.setHeaderText("Terminez le paiement dans votre navigateur");
            prompt.setContentText(
                    "Apres paiement, cliquez sur \"Verifier paiement\".\nSi le navigateur ne s'ouvre pas, utilisez ce lien:\n"
                            + checkoutUrl);
            prompt.getButtonTypes().setAll(verifyBtn, cancelBtn);
            java.util.Optional<ButtonType> result = prompt.showAndWait();
            if (!result.isPresent() || result.get() == cancelBtn) {
                return false;
            }

            boolean paid = stripePaymentService.isPaymentPaid(session.getId());
            if (!paid) {
                Alert notPaid = new Alert(Alert.AlertType.WARNING);
                notPaid.setTitle("Paiement non confirme");
                notPaid.setHeaderText(null);
                notPaid.setContentText("Stripe indique que le paiement n'est pas encore valide.");
                notPaid.showAndWait();
            }
            return paid;
        } catch (Exception e) {
            String message = e.getMessage();
            if (e instanceof AuthenticationException
                    || (message != null && message.toLowerCase().contains("invalid api key"))) {
                message = "Cle Stripe invalide. Mettez une vraie cle secrete Stripe (sk_test_... ou sk_live_...) dans config.properties (stripe.secret.key) ou variable STRIPE_SECRET_KEY.";
            }
            Alert a = new Alert(Alert.AlertType.ERROR);
            a.setTitle("Erreur paiement Stripe");
            a.setHeaderText(null);
            a.setContentText("Paiement impossible: " + message);
            a.showAndWait();
            return false;
        }
    }

    private void openUrlInBrowser(String url) {
        try {
            if (Desktop.isDesktopSupported() && Desktop.getDesktop().isSupported(Desktop.Action.BROWSE)) {
                Desktop.getDesktop().browse(new URI(url));
            }
        } catch (Exception ignored) {
            // Le lien reste visible dans la popup pour ouverture manuelle.
        }
    }

    private Commande buildCommande() {
        float ht = (float) ClientCartController.getTotalPrice();
        float frais = getFraisLivraison();
        float tva = ht * 0.19f;
        float ttc = ht + tva + frais;

        Commande commande = new Commande();
        commande.setReference(generateReference());
        commande.setDateCommande(LocalDateTime.now());
        commande.setStatut("EN_ATTENTE");
        commande.setNom(nomField.getText().trim());
        commande.setPrenom(prenomField.getText().trim());
        commande.setCin(Integer.parseInt(cinField.getText().trim()));
        commande.setTelephone(emptyToNull(telephoneField.getText()));
        commande.setEmail(emptyToNull(emailField.getText()));
        commande.setLocalisation(localisationField.getText().trim());
        commande.setModePaiement(getModePaiement());
        commande.setFraisLivraison(frais);
        commande.setMontantHT(ht);
        commande.setMontantTVA(tva);
        commande.setMontantTTC(ttc);

        User current = ServiceUser.getCurrentUser();
        if (current != null) {
            commande.setUserId(current.getIdUser());
        }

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

        return commande;
    }

    private String getModePaiement() {
        if (paiementCarte.isSelected()) {
            return "CB";
        }
        if (paiementLivraison.isSelected()) {
            return "ESPECES";
        }
        return "VIREMENT";
    }

    private String validateForm() {
        if (isBlank(nomField.getText()) || isBlank(prenomField.getText()) || isBlank(cinField.getText())
                || isBlank(localisationField.getText())) {
            return "Veuillez remplir tous les champs obligatoires (*).";
        }

        if (!Pattern.matches("\\d{8}", cinField.getText().trim())) {
            return "Le CIN doit contenir exactement 8 chiffres.";
        }

        String tel = telephoneField.getText() == null ? "" : telephoneField.getText().trim();
        if (!tel.isEmpty() && !Pattern.matches("(\\+216\\s?)?[0-9]{2}[\\s-]?[0-9]{3}[\\s-]?[0-9]{3}", tel)) {
            return "Telephone invalide (format attendu ex: 98 765 432).";
        }

        String email = emailField.getText() == null ? "" : emailField.getText().trim();
        if (!email.isEmpty() && !Pattern.matches("^[A-Za-z0-9+_.-]+@[A-Za-z0-9.-]+$", email)) {
            return "Email invalide.";
        }

        if (getFraisLivraison() < 0f) {
            return "Les frais de livraison doivent etre positifs.";
        }

        return null;
    }

    private void setupInputValidation() {
        if (nomField != null) {
            Pattern pattern = Pattern.compile("[\\p{L}\\s\\-']{0,100}");
            nomField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }

        if (prenomField != null) {
            Pattern pattern = Pattern.compile("[\\p{L}\\s\\-']{0,100}");
            prenomField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }

        if (cinField != null) {
            Pattern pattern = Pattern.compile("\\d{0,8}");
            cinField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }

        if (telephoneField != null) {
            Pattern pattern = Pattern.compile("[+0-9\\s-]{0,20}");
            telephoneField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }

        if (emailField != null) {
            Pattern pattern = Pattern.compile("[A-Za-z0-9@._+\\-]{0,100}");
            emailField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }

        if (localisationField != null) {
            Pattern pattern = Pattern.compile("[\\p{L}0-9\\s,\\.\\-'/()]{0,200}");
            localisationField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }

        if (fraisLivraisonField != null) {
            Pattern pattern = Pattern.compile("\\d{0,5}(\\.\\d{0,2})?");
            fraisLivraisonField.setTextFormatter(new TextFormatter<>(
                    change -> pattern.matcher(change.getControlNewText()).matches() ? change : null));
        }
    }

    private String generateReference() {
        String datePart = DateTimeFormatter.ofPattern("yyyyMMddHHmmss").format(LocalDateTime.now());
        int rnd = new Random().nextInt(900) + 100;
        return "TV-" + datePart + "-" + rnd;
    }

    private String emptyToNull(String value) {
        if (value == null) {
            return null;
        }
        String v = value.trim();
        return v.isEmpty() ? null : v;
    }

    private boolean isBlank(String value) {
        return value == null || value.trim().isEmpty();
    }

    @FXML
    private void handleBackCheckout() {
        navigate("/gui/boutique/client_checkout.fxml", "TuniVoyage - Panier");
    }

    @FXML
    private void handlePickLocationOnMap() {
        URL mapUrl = getClass().getResource("/gui/destination/map-picker-osm.html");
        if (mapUrl == null) {
            Alert alert = new Alert(Alert.AlertType.ERROR);
            alert.setTitle("Carte indisponible");
            alert.setHeaderText(null);
            alert.setContentText("Ressource carte introuvable: /gui/destination/map-picker-osm.html");
            alert.showAndWait();
            return;
        }

        try {
            WebView webView = new WebView();
            WebEngine engine = webView.getEngine();
            engine.load(mapUrl.toExternalForm());

            Button useButton = new Button("Utiliser cette position");
            useButton.getStyleClass().add("primary-button");
            Button cancelButton = new Button("Annuler");
            cancelButton.getStyleClass().add("ghost-button");

            Stage owner = (Stage) (progressBar.getScene() != null ? progressBar.getScene().getWindow() : null);
            Stage mapStage = new Stage();
            if (owner != null) {
                mapStage.initOwner(owner);
            }
            mapStage.initModality(Modality.WINDOW_MODAL);
            mapStage.setTitle("Choisir la localisation (OpenStreetMap)");

            useButton.setOnAction(event -> {
                try {
                    Object raw = engine.executeScript("getSelectedPosition()");
                    String value = raw == null ? "" : raw.toString().trim();
                    if (value.isEmpty()) {
                        Alert info = new Alert(Alert.AlertType.INFORMATION);
                        info.setTitle("Aucune position");
                        info.setHeaderText(null);
                        info.setContentText("Clique d'abord sur la carte pour choisir une position.");
                        info.showAndWait();
                        return;
                    }
                    localisationField.setText(value);
                    mapStage.close();
                } catch (Exception ex) {
                    Alert err = new Alert(Alert.AlertType.ERROR);
                    err.setTitle("Erreur carte");
                    err.setHeaderText(null);
                    err.setContentText("Impossible de recuperer la position: " + ex.getMessage());
                    err.showAndWait();
                }
            });
            cancelButton.setOnAction(event -> mapStage.close());

            HBox actions = new HBox(10, cancelButton, useButton);
            actions.setPadding(new Insets(10));
            HBox.setHgrow(useButton, Priority.NEVER);

            BorderPane root = new BorderPane();
            root.setCenter(webView);
            root.setBottom(actions);

            Scene scene = new Scene(root, 920, 620);
            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }
            mapStage.setScene(scene);
            mapStage.showAndWait();
        } catch (Exception e) {
            Alert alert = new Alert(Alert.AlertType.ERROR);
            alert.setTitle("Erreur carte");
            alert.setHeaderText(null);
            alert.setContentText("Impossible d'ouvrir la carte: " + e.getMessage());
            alert.showAndWait();
        }
    }

    private void exportCommandePdf(Commande commande) {
        FileChooser chooser = new FileChooser();
        chooser.setTitle("Enregistrer le recu PDF");
        String ref = commande.getReference() == null ? "commande"
                : commande.getReference().replaceAll("[^a-zA-Z0-9-_]", "_");
        chooser.setInitialFileName("recu_" + ref + ".pdf");
        chooser.getExtensionFilters().add(new FileChooser.ExtensionFilter("PDF", "*.pdf"));
        Stage stage = (Stage) (progressBar.getScene() != null ? progressBar.getScene().getWindow() : null);
        File file = stage != null ? chooser.showSaveDialog(stage) : null;
        if (file == null) {
            return;
        }
        if (!file.getName().toLowerCase().endsWith(".pdf")) {
            file = new File(file.getParentFile(), file.getName() + ".pdf");
        }
        try {
            PdfExportUtil.exportCommandeToPdf(commande, commande.getLignes(), file);
            Alert a = new Alert(Alert.AlertType.INFORMATION);
            a.setTitle("PDF enregistre");
            a.setHeaderText(null);
            a.setContentText("Le recu a ete enregistre :\n" + file.getAbsolutePath());
            a.showAndWait();
        } catch (Exception e) {
            Alert a = new Alert(Alert.AlertType.ERROR);
            a.setTitle("Erreur export PDF");
            a.setHeaderText(null);
            a.setContentText("Impossible d'enregistrer le PDF : " + e.getMessage());
            a.showAndWait();
        }
    }

    private void prefillUserInfo() {
        entities.utilisateur.User user = services.utilisateur.ServiceUser.getCurrentUser();
        if (user != null) {
            String fullName = user.getUsername();
            if (fullName != null && !fullName.isEmpty()) {
                String[] parts = fullName.split("\\s+", 2);
                if (parts.length > 1) {
                    nomField.setText(parts[0]);
                    prenomField.setText(parts[1]);
                } else {
                    nomField.setText(fullName);
                }
            }
            emailField.setText(user.getEmail());
        }
    }

    private void navigate(String fxmlPath, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxmlPath));
            Stage stage = (Stage) progressBar.getScene().getWindow();
            Scene scene = new Scene(root, 1300, 800);
            URL css = getClass().getResource("/css/Styles.css");
            if (css != null) {
                scene.getStylesheets().add(css.toExternalForm());
            }
            stage.setScene(scene);
            stage.setTitle(title);
        } catch (Exception e) {
            Alert alert = new Alert(Alert.AlertType.ERROR);
            alert.setTitle("Erreur");
            alert.setHeaderText(null);
            alert.setContentText("Navigation impossible: " + e.getMessage());
            alert.showAndWait();
        }
    }
}
