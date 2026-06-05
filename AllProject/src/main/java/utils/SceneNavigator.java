package utils;

import javafx.application.Platform;
import javafx.fxml.FXMLLoader;
import javafx.scene.Node;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.stage.Stage;

import java.io.IOException;

public final class SceneNavigator {

    private SceneNavigator() {
    }

    public static void navigate(Node contextNode, String fxmlPath, String title, Class<?> resourceAnchor)
            throws IOException {
        if (contextNode == null || contextNode.getScene() == null) {
            throw new IllegalStateException("Impossible de retrouver la fenetre courante.");
        }

        Stage stage = (Stage) contextNode.getScene().getWindow();
        navigate(stage, fxmlPath, title, resourceAnchor);
    }

    public static void navigate(Stage stage, String fxmlPath, String title, Class<?> resourceAnchor)
            throws IOException {
        Parent root = FXMLLoader.load(resourceAnchor.getResource(fxmlPath));
        navigate(stage, root, title);
    }

    public static void navigate(Stage stage, Parent root, String title) {
        if (stage == null || root == null) {
            return;
        }

        Scene currentScene = stage.getScene();
        boolean wasFullScreen = stage.isFullScreen();
        boolean wasMaximized = stage.isMaximized();
        double previousWidth = stage.getWidth();
        double previousHeight = stage.getHeight();
        double previousX = stage.getX();
        double previousY = stage.getY();

        if (currentScene == null) {
            stage.setScene(new Scene(root));
        } else {
            currentScene.setRoot(root);
        }

        if (title != null && !title.trim().isEmpty()) {
            stage.setTitle(title);
        }

        Platform.runLater(() -> restoreWindowState(
                stage,
                previousWidth,
                previousHeight,
                previousX,
                previousY,
                wasFullScreen,
                wasMaximized));
    }

    private static void restoreWindowState(
            Stage stage,
            double width,
            double height,
            double x,
            double y,
            boolean wasFullScreen,
            boolean wasMaximized) {
        if (stage == null) {
            return;
        }

        stage.setFullScreen(wasFullScreen);
        stage.setMaximized(wasMaximized);
        stage.setResizable(true);

        if (!wasFullScreen && !wasMaximized && width > 0 && height > 0) {
            stage.setWidth(width);
            stage.setHeight(height);
            stage.setX(x);
            stage.setY(y);
        }
    }
}
