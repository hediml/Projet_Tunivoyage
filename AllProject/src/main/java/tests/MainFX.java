package tests;

import javafx.application.Application;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.image.Image;
import javafx.stage.Stage;
import services.LocalStorageHttpServer;

import java.io.IOException;
import java.net.URL;

public class MainFX extends Application {

    @Override
    public void start(Stage primaryStage) {
        try {
            LocalStorageHttpServer.startIfConfigured();
            primaryStage.getIcons().add(new Image(getClass().getResourceAsStream("/images/logo.jpg")));

            URL fxmlUrl = getClass().getResource("/gui/Accueil.fxml");
            if (fxmlUrl == null) {
                System.err.println("ERREUR: /gui/Accueil.fxml introuvable");
                return;
            }

            FXMLLoader loader = new FXMLLoader(fxmlUrl);
            Parent root = loader.load();

            Scene scene = new Scene(root);
            primaryStage.setTitle("TuniVoyage - Randonnees et Camping en Tunisie");
            primaryStage.setScene(scene);
            primaryStage.setMinWidth(800);
            primaryStage.setMinHeight(600);
            primaryStage.centerOnScreen();
            primaryStage.show();

            System.out.println("Application TuniVoyage demarree avec succes.");
        } catch (IOException e) {
            System.err.println("Erreur lors du chargement de l'interface:");
            System.err.println(e.getMessage());
            e.printStackTrace();
        }
    }

    public static void main(String[] args) {
        launch(args);
    }
}
