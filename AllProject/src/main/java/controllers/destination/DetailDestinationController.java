package controllers.destination;

import entities.destination.Destination;
import entities.utilisateur.User;
import javafx.animation.*;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.fxml.Initializable;
import javafx.scene.Parent;
import javafx.scene.control.*;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.layout.GridPane;
import javafx.scene.layout.HBox;
import javafx.scene.layout.VBox;
import javafx.stage.Stage;
import javafx.util.Duration;
import services.FileStorageService;
import services.destination.DestinationService;
import services.destination.WeatherService;
import services.destination.MapService;
import services.WikipediaService;
import services.utilisateur.ServiceUser;
import services.UnsplashService;
import services.ai.GroqAiService;
import java.awt.Desktop;
import java.util.Optional;
import java.io.IOException;
import java.net.URI;
import java.net.URL;
import java.time.format.DateTimeFormatter;
import java.util.List;
import java.util.ResourceBundle;

public class DetailDestinationController implements Initializable {

    @FXML
    private Button backBtn;
    @FXML
    private Button reserveBtn;
    @FXML
    private Button editBtn;
    @FXML
    private Button deleteBtn;
    @FXML
    private Label lblUsername;

    @FXML
    private Label titleLabel;
    @FXML
    private ImageView detailImage;
    @FXML
    private GridPane fieldsGrid;
    @FXML
    private VBox detailBox;
    @FXML
    private Label photoCreditsLabel;

    @FXML
    private HBox starsBox;
    @FXML
    private Label ratingLabel;
    @FXML
    private Label ratingStatusLabel;

    @FXML
    private VBox weatherBox;
    @FXML
    private Label weatherCityLabel;
    @FXML
    private Label weatherTempLabel;
    @FXML
    private Label weatherDescLabel;
    @FXML
    private Label weatherExtraLabel;
    @FXML
    private Label weatherStatusLabel;

    @FXML
    private VBox mapBox;
    @FXML
    private Label mapStatusLabel;
    @FXML
    private Label mapCoordsLabel;

    @FXML
    private VBox wikiBox;
    @FXML
    private Label wikiStatusLabel;
    @FXML
    private Label wikiTitleLabel;
    @FXML
    private Label wikiExtractLabel;
    @FXML
    private Button wikiLinkBtn;

    private Destination destination;
    private int row;

    private final DestinationService destinationService = new DestinationService();
    private final WeatherService weatherService = new WeatherService();
    private final UnsplashService unsplashService = new UnsplashService();
    private final MapService mapService = new MapService();
    private final WikipediaService wikipediaService = new WikipediaService();
    private final GroqAiService groqAiService = new GroqAiService();

    private List<UnsplashService.PhotoResult> photoBuffer = null;
    private int photoIndex = 0;
    private boolean photosLoading = false;

    private String wikiUrl = null;

    private final Label[] stars = new Label[5];
    private int userRating = 0;

    @Override
    public void initialize(URL location, ResourceBundle resources) {
        User current = ServiceUser.getCurrentUser();
        if (lblUsername != null && current != null) {
            lblUsername.setText(current.getUsername());
        }

        if (detailBox != null) {
            detailBox.setOpacity(0);
            FadeTransition ft = new FadeTransition(Duration.millis(280), detailBox);
            ft.setFromValue(0);
            ft.setToValue(1);
            ft.play();
        }

        buildStars();
    }

    private void buildStars() {
        if (starsBox == null)
            return;
        starsBox.getChildren().clear();
        for (int i = 0; i < 5; i++) {
            Label star = new Label("☆");
            star.setStyle("-fx-font-size: 28px; -fx-cursor: hand; -fx-text-fill: #ccc;");
            final int rating = i + 1;
            star.setOnMouseEntered(e -> highlightStars(rating));
            star.setOnMouseExited(e -> highlightStars(userRating));
            star.setOnMouseClicked(e -> submitRating(rating));
            stars[i] = star;
            starsBox.getChildren().add(star);
        }
    }

    private void highlightStars(int count) {
        for (int i = 0; i < 5; i++) {
            if (stars[i] == null)
                continue;
            if (i < count) {
                stars[i].setText("★");
                stars[i].setStyle("-fx-font-size: 28px; -fx-cursor: hand; -fx-text-fill: #f4a01c;");
            } else {
                stars[i].setText("☆");
                stars[i].setStyle("-fx-font-size: 28px; -fx-cursor: hand; -fx-text-fill: #ccc;");
            }
        }
    }

    private void submitRating(int rating) {
        if (destination == null)
            return;
        userRating = rating;
        highlightStars(rating);

        double oldNote = destination.getNote() != null ? destination.getNote() : 0.0;
        double newNote = (destination.getNote() == null) ? rating
                : Math.round(((oldNote + rating) / 2.0) * 10.0) / 10.0;
        destination.setNote(newNote);

        new Thread(() -> {
            try {
                destinationService.modifier(destination);
                javafx.application.Platform.runLater(() -> {
                    if (ratingLabel != null)
                        ratingLabel.setText(String.format("%.1f / 5", newNote));
                    if (ratingStatusLabel != null) {
                        ratingStatusLabel.setText("✅ Merci pour votre note !");
                        showStatus(ratingStatusLabel);
                    }
                    animateStars();
                });
            } catch (Exception ex) {
                javafx.application.Platform.runLater(() -> {
                    if (ratingStatusLabel != null)
                        ratingStatusLabel.setText("❌ Erreur de sauvegarde.");
                });
            }
        }).start();
    }

    private void showStatus(Label label) {
        label.setOpacity(0);
        FadeTransition ft = new FadeTransition(Duration.millis(400), label);
        ft.setFromValue(0);
        ft.setToValue(1);
        ft.play();
        PauseTransition pause = new PauseTransition(Duration.seconds(3));
        pause.setOnFinished(e -> {
            FadeTransition fadeOut = new FadeTransition(Duration.millis(500), label);
            fadeOut.setToValue(0);
            fadeOut.play();
        });
        pause.play();
    }

    private void animateStars() {
        for (int i = 0; i < userRating; i++) {
            ScaleTransition st = new ScaleTransition(Duration.millis(150), stars[i]);
            st.setFromX(1.0);
            st.setFromY(1.0);
            st.setToX(1.4);
            st.setToY(1.4);
            st.setAutoReverse(true);
            st.setCycleCount(2);
            st.setDelay(Duration.millis(60L * i));
            st.play();
        }
    }

    public void setDestination(Destination d) {
        this.destination = d;
        if (d == null)
            return;

        User current = ServiceUser.getCurrentUser();
        boolean isAdmin = current != null && current.isAdmin();
        editBtn.setVisible(isAdmin);
        deleteBtn.setVisible(isAdmin);

        titleLabel.setText(d.getNom());
        try {
            if (d.getImage() != null && !d.getImage().isEmpty())
                detailImage.setImage(new Image(FileStorageService.toAccessibleUri(d.getImage()), true));
        } catch (Exception ignored) {
        }

        fieldsGrid.getChildren().clear();
        row = 0;
        addRow("Région", d.getRegion());
        addRow("Ville", d.getVille());
        addRow("Adresse", d.getAdresse());
        addRow("Description", d.getDescription());
        addRow("Difficulté", d.getDifficulte());
        addRow("Durée", d.getDuree());
        if (d.getDateVoyage() != null)
            addRow("Date voyage", d.getDateVoyage().format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm")));

        if (d.getNote() != null) {
            userRating = (int) Math.round(d.getNote());
            highlightStars(userRating);
            if (ratingLabel != null)
                ratingLabel.setText(String.format("%.1f / 5", d.getNote()));
        } else {
            highlightStars(0);
            if (ratingLabel != null)
                ratingLabel.setText("Pas encore noté");
        }

        loadWeather(d.getVille());
        onLoadCulturalInfo();
        onLoadPhotos();
    }

    private void addRow(String label, String value) {
        if (value == null)
            value = "";
        Label k = new Label(label + " :");
        k.setStyle("-fx-font-weight: bold; -fx-text-fill: #2d6a4f;");
        fieldsGrid.add(k, 0, row);

        Label v = new Label(value);
        v.setWrapText(true);
        v.setMaxWidth(500);
        fieldsGrid.add(v, 1, row);
        row++;
    }

    private void loadWeather(String city) {
        if (weatherBox == null || city == null)
            return;
        weatherStatusLabel.setText("Chargement météo...");
        new Thread(() -> {
            Optional<WeatherService.WeatherInfo> weatherOpt = weatherService.getCurrentWeatherByCity(city);
            if (weatherOpt.isPresent()) {
                WeatherService.WeatherInfo w = weatherOpt.get();
                javafx.application.Platform.runLater(() -> {
                    weatherCityLabel.setText(w.getCity());
                    weatherTempLabel.setText(String.format("%.0f°C", w.getTemperature()));
                    weatherDescLabel.setText(w.getDescription());
                    weatherExtraLabel
                            .setText(String.format("Vent %.1f m/s  •  Hum %d%%", w.getWindSpeed(), w.getHumidity()));
                    weatherStatusLabel.setText("Source: OpenWeatherMap");
                });
            } else {
                javafx.application.Platform.runLater(() -> weatherStatusLabel.setText("Météo indisponible"));
            }
        }).start();
    }

    @FXML
    private void onBack() {
        loadScene("/gui/destination/list_destinations.fxml", "Destinations - TuniVoyage");
    }

    @FXML
    private void onReserve() {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/reservation/form_reservation.fxml"));
            Parent root = loader.load();
            controllers.reservation.FormReservationController ctrl = loader.getController();
            ctrl.setDestination(destination);

            Stage stage = (Stage) backBtn.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle("Réserver - " + destination.getNom());
        } catch (IOException e) {
            e.printStackTrace();
            new Alert(Alert.AlertType.ERROR, "Erreur lors du chargement du formulaire de réservation.").show();
        }
    }

    @FXML
    private void onEdit() {
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/destination/form_destination.fxml"));
            Parent root = loader.load();
            FormDestinationController ctrl = loader.getController();
            ctrl.setDestination(destination);
            Stage stage = (Stage) backBtn.getScene().getWindow();
            stage.getScene().setRoot(root);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    private void onDelete() {
        Alert confirm = new Alert(Alert.AlertType.CONFIRMATION, "Supprimer \"" + destination.getNom() + "\" ?",
                ButtonType.YES, ButtonType.NO);
        if (confirm.showAndWait().orElse(ButtonType.NO) == ButtonType.YES) {
            if (destinationService.supprimer(destination.getId())) {
                onBack();
            } else {
                new Alert(
                        Alert.AlertType.ERROR,
                        "Impossible de supprimer cette destination. Verifiez qu'elle n'est pas liee a des reservations existantes.")
                        .show();
            }
        }
    }

    @FXML
    private void onLoadPhotos() {
        if (destination == null || photosLoading)
            return;

        // If we already have a buffer, cycle to next photo
        if (photoBuffer != null && !photoBuffer.isEmpty()) {
            photoIndex = (photoIndex + 1) % photoBuffer.size();
            applyPhoto(photoBuffer.get(photoIndex));
            return;
        }

        photosLoading = true;
        new Thread(() -> {
            unsplashService.searchPhotos(destination.getVille(), 5).ifPresent(photos -> {
                photoBuffer = photos;
                photoIndex = 0;
                javafx.application.Platform.runLater(() -> {
                    applyPhoto(photoBuffer.get(0));
                    photosLoading = false;
                });
            });
        }).start();
    }

    private void applyPhoto(UnsplashService.PhotoResult photo) {
        detailImage.setImage(new Image(photo.getUrl(), true));
        photoCreditsLabel.setText("📷 " + photo.getPhotographer());
        destination.setImage(photo.getUrl());
        destinationService.modifier(destination);
    }

    @FXML
    private void onLoadMap() {
        if (destination == null)
            return;
        new Thread(() -> {
            mapService.getCoordinates(destination.getVille()).ifPresent(coords -> {
                javafx.application.Platform.runLater(() -> {
                    try {
                        String url = "https://www.openstreetmap.org/?mlat=" + coords[0] + "&mlon=" + coords[1]
                                + "&zoom=13";
                        Desktop.getDesktop().browse(new URI(url));
                    } catch (Exception e) {
                        e.printStackTrace();
                    }
                });
            });
        }).start();
    }

    @FXML
    private void onLoadCulturalInfo() {
        if (destination == null)
            return;
        
        wikiStatusLabel.setText("Chargement des informations...");
        
        new Thread(() -> {
            // 1. Try Groq AI first for specific context
            Optional<String> aiInfo = groqAiService.getCulturalInfo(
                destination.getNom(), destination.getRegion(), destination.getVille()
            );

            if (aiInfo.isPresent()) {
                javafx.application.Platform.runLater(() -> {
                    wikiTitleLabel.setText("Assistant Culturel TuniVoyage");
                    wikiExtractLabel.setText(aiInfo.get());
                    wikiStatusLabel.setText("Source: Intelligence Artificielle");
                    
                    wikiTitleLabel.setVisible(true);
                    wikiTitleLabel.setManaged(true);
                    wikiExtractLabel.setVisible(true);
                    wikiExtractLabel.setManaged(true);
                    wikiLinkBtn.setVisible(false);
                    wikiLinkBtn.setManaged(false);
                });
                return;
            }

            // 2. Fallback to Wikipedia if AI fails or not configured
            // 2. Fallback to Wikipedia if AI fails or not configured
            Optional<WikipediaService.WikiResult> wikiOpt = wikipediaService.getSummary(destination.getVille());
            if (wikiOpt.isPresent()) {
                WikipediaService.WikiResult w = wikiOpt.get();
                javafx.application.Platform.runLater(() -> {
                    wikiTitleLabel.setText(w.getTitle());
                    wikiExtractLabel.setText(w.getExtract());
                    wikiUrl = w.getPageUrl();

                    wikiTitleLabel.setVisible(true);
                    wikiTitleLabel.setManaged(true);
                    wikiExtractLabel.setVisible(true);
                    wikiExtractLabel.setManaged(true);
                    wikiLinkBtn.setVisible(true);
                    wikiLinkBtn.setManaged(true);

                    wikiStatusLabel.setText("Source: Wikipedia");
                });
            } else {
                javafx.application.Platform.runLater(() -> {
                    wikiStatusLabel.setText("Aucune info trouvée");
                    wikiTitleLabel.setVisible(false);
                    wikiTitleLabel.setManaged(false);
                    wikiExtractLabel.setVisible(false);
                    wikiExtractLabel.setManaged(false);
                    wikiLinkBtn.setVisible(false);
                    wikiLinkBtn.setManaged(false);
                });
            }
        }).start();
    }

    @FXML
    private void onOpenWikiLink() {
        if (wikiUrl != null) {
            try {
                Desktop.getDesktop().browse(new URI(wikiUrl));
            } catch (Exception e) {
                e.printStackTrace();
            }
        }
    }

    private void loadScene(String fxml, String title) {
        try {
            Parent root = FXMLLoader.load(getClass().getResource(fxml));
            Stage stage = (Stage) backBtn.getScene().getWindow();
            stage.getScene().setRoot(root);
            stage.setTitle(title);
        } catch (IOException e) {
            e.printStackTrace();
        }
    }
}

