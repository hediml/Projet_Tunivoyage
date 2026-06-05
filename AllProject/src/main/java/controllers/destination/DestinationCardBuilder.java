package controllers.destination;

import entities.destination.Destination;
import javafx.geometry.Insets;
import javafx.geometry.Pos;
import javafx.scene.control.Label;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.input.MouseButton;
import javafx.scene.input.MouseEvent;
import javafx.scene.layout.*;
import services.FileStorageService;
import javafx.stage.Stage;
import java.util.function.Consumer;

public final class DestinationCardBuilder {

    public static Pane build(Destination d, Consumer<Destination> onCardClick, Runnable onRefresh) {
        VBox card = new VBox();
        card.getStyleClass().add("destination-card");
        card.setAlignment(Pos.TOP_CENTER);
        card.setPrefWidth(280);
        card.setMaxWidth(280);

        // Style manually to ensure it looks good if CSS is missing
        card.setStyle(
                "-fx-background-color: white; -fx-background-radius: 15; -fx-effect: dropshadow(three-pass-box, rgba(0,0,0,0.1), 10, 0, 0, 5); -fx-cursor: hand;");

        card.setOnMouseClicked(e -> {
            if (e.getButton() == MouseButton.PRIMARY) {
                onCardClick.accept(d);
                e.consume();
            }
        });

        StackPane imageStack = new StackPane();
        imageStack.setPrefSize(280, 160);
        imageStack.setMinHeight(160);
        imageStack.setMaxHeight(160);

        ImageView img = new ImageView();
        img.setFitWidth(280);
        img.setFitHeight(160);
        img.setPreserveRatio(false);

        // Clip image to match card radius
        javafx.scene.shape.Rectangle clip = new javafx.scene.shape.Rectangle(280, 160);
        clip.setArcWidth(30);
        clip.setArcHeight(30);
        // We only want top corners rounded, but clip is simpler
        img.setClip(clip);

        try {
            if (d.getImage() != null && !d.getImage().isEmpty()) {
                Image im = new Image(FileStorageService.toAccessibleUri(d.getImage()), true);
                im.errorProperty().addListener((obs, oldVal, newVal) -> {
                    if (newVal) {
                        img.setImage(null);
                        img.setStyle(
                                "-fx-background-color: linear-gradient(from 0% 0% to 100% 100%, #1b5e20, #4caf50);");
                    }
                });
                img.setImage(im);
            } else {
                img.setStyle("-fx-background-color: linear-gradient(from 0% 0% to 100% 100%, #2d5f3f, #1b5e20);");
            }
        } catch (Exception ignored) {
            img.setStyle("-fx-background-color: #cbd5e1;");
        }
        imageStack.getChildren().add(img);

        HBox tags = new HBox(8);
        tags.setAlignment(Pos.TOP_LEFT);
        tags.setPadding(new Insets(8));
        tags.setPickOnBounds(false);

        if (d.getRegion() != null) {
            Label regionTag = new Label(d.getRegion());
            regionTag.setStyle(
                    "-fx-background-color: rgba(255,255,255,0.9); -fx-padding: 4 8; -fx-background-radius: 10; -fx-font-size: 11px; -fx-text-fill: #2E8B57; -fx-font-weight: bold;");
            tags.getChildren().add(regionTag);
        }

        Region spacer = new Region();
        HBox.setHgrow(spacer, Priority.ALWAYS);
        tags.getChildren().add(spacer);

        if (d.getDifficulte() != null) {
            Label diffTag = new Label(d.getDifficulte());
            diffTag.setStyle(
                    "-fx-background-color: #2E8B57; -fx-padding: 4 8; -fx-background-radius: 10; -fx-font-size: 11px; -fx-text-fill: white; -fx-font-weight: bold;");
            tags.getChildren().add(diffTag);
        }

        imageStack.getChildren().add(tags);
        card.getChildren().add(imageStack);

        VBox info = new VBox(6);
        info.setPadding(new Insets(12));
        info.setAlignment(Pos.TOP_LEFT);

        HBox titleRow = new HBox(8);
        titleRow.setAlignment(Pos.CENTER_LEFT);
        Label name = new Label(d.getNom());
        name.setStyle("-fx-font-weight: bold; -fx-font-size: 16px; -fx-text-fill: #333;");

        Region spacer2 = new Region();
        HBox.setHgrow(spacer2, Priority.ALWAYS);
        titleRow.getChildren().add(name);
        titleRow.getChildren().add(spacer2);

        if (d.getNote() != null) {
            Label rating = new Label("★ " + d.getNote());
            rating.setStyle("-fx-text-fill: #FFA000; -fx-font-weight: bold;");
            titleRow.getChildren().add(rating);
        }

        info.getChildren().add(titleRow);

        Label location = new Label("📍 " + (d.getVille() != null ? d.getVille() : d.getRegion()));
        location.setStyle("-fx-text-fill: #666; -fx-font-size: 12px;");

        Label duration = new Label("🕐 " + (d.getDuree() != null ? d.getDuree() : "Durée non spécifiée"));
        duration.setStyle("-fx-text-fill: #666; -fx-font-size: 12px;");

        info.getChildren().addAll(location, duration);

        // Management buttons for Admins
        entities.utilisateur.User currentUser = services.utilisateur.ServiceUser.getCurrentUser();
        if (currentUser != null && currentUser.isAdmin()) {
            HBox adminActions = new HBox(10);
            adminActions.setAlignment(Pos.CENTER_LEFT);
            adminActions.setPadding(new Insets(10, 0, 0, 0));

            javafx.scene.control.Button editBtn = new javafx.scene.control.Button("Modifier");
            editBtn.setStyle("-fx-background-color: #2196f3; -fx-text-fill: white; -fx-font-weight: bold; -fx-background-radius: 5;");
            editBtn.setOnAction(e -> {
                e.consume();
                // We need to trigger an edit action. Usually handled by controller.
                // For simplicity, we can use a custom event or a callback if we had one.
                // But build() only has onCardClick.
                // Let's assume detail view also allows editing or we can repurpose onCardClick if needed.
                // Actually, let's just open the form directly if possible.
                try {
                    javafx.fxml.FXMLLoader loader = new javafx.fxml.FXMLLoader(DestinationCardBuilder.class.getResource("/gui/destination/form_destination.fxml"));
                    javafx.scene.Parent root = loader.load();
                    controllers.destination.FormDestinationController ctrl = loader.getController();
                    ctrl.setDestination(d);
                    Stage stage = (Stage) card.getScene().getWindow();
                    stage.getScene().setRoot(root);
                    stage.setTitle("Modifier Destination");
                } catch (Exception ex) {
                    ex.printStackTrace();
                }
            });

            javafx.scene.control.Button deleteBtn = new javafx.scene.control.Button("Supprimer");
            deleteBtn.setStyle("-fx-background-color: #f44336; -fx-text-fill: white; -fx-font-weight: bold; -fx-background-radius: 5;");
            deleteBtn.setOnAction(e -> {
                e.consume();
                javafx.scene.control.Alert alert = new javafx.scene.control.Alert(javafx.scene.control.Alert.AlertType.CONFIRMATION, "Supprimer cette destination ?", javafx.scene.control.ButtonType.YES, javafx.scene.control.ButtonType.NO);
                alert.showAndWait().ifPresent(type -> {
                    if (type == javafx.scene.control.ButtonType.YES) {
                        boolean success = new services.destination.DestinationService().supprimer(d.getId());
                        if (success) {
                            onRefresh.run();
                        } else {
                            javafx.scene.control.Alert error = new javafx.scene.control.Alert(javafx.scene.control.Alert.AlertType.ERROR, "Impossible de supprimer cette destination. Vérifiez qu'elle n'est pas liée à des réservations existantes.");
                            error.show();
                        }
                    }
                });
            });

            adminActions.getChildren().addAll(editBtn, deleteBtn);
            info.getChildren().add(adminActions);
        }

        card.getChildren().add(info);

        return card;
    }
}
