package controllers;

import javafx.application.Platform;
import javafx.fxml.FXML;
import javafx.scene.control.Label;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.stage.Stage;
import utils.SceneNavigator;
import utils.UIAnimationUtil;
import services.destination.DestinationService;
import services.reservation.ReservationService;
import services.reclamation.DeclarationService;
import services.utilisateur.ServiceUser;
import services.forum.ServicePost;
import services.forum.ServiceComment;

public class AdminStatsController {

    @FXML
    private Label destCountLabel;
    @FXML
    private Label resCountLabel;
    @FXML
    private Label recCountLabel;
    @FXML
    private Label userCountLabel;
    @FXML
    private Label postCountLabel;
    @FXML
    private Label commentCountLabel;

    private final DestinationService destService = new DestinationService();
    private final ReservationService resService = new ReservationService();
    private final DeclarationService decService = new DeclarationService();
    private final ServicePost postService = new ServicePost();
    private final ServiceComment commentService = new ServiceComment();

    @FXML
    public void initialize() {
        loadStatistics();
    }

    private void loadStatistics() {
        new Thread(() -> {
            try {
                ServiceUser userService = new ServiceUser();
                int destCount = destService.getAll().size();
                int resCount = resService.getAll().size();
                int recCount = decService.getAll().size();
                int userCount = userService.getAllUsers().size();
                int postCount = postService.recuperer().size();
                int commentCount = commentService.recuperer().size();

                Platform.runLater(() -> {
                    destCountLabel.setText(String.valueOf(destCount));
                    resCountLabel.setText(String.valueOf(resCount));
                    recCountLabel.setText(String.valueOf(recCount));
                    userCountLabel.setText(String.valueOf(userCount));
                    postCountLabel.setText(String.valueOf(postCount));
                    commentCountLabel.setText(String.valueOf(commentCount));
                });
            } catch (Exception e) {
                e.printStackTrace();
            }
        }).start();
    }

    @FXML
    private void handleBack() {
        try {
            Parent root = FXMLLoader.load(getClass().getResource("/gui/AdminMainDashboard.fxml"));
            Stage stage = (Stage) destCountLabel.getScene().getWindow();
            SceneNavigator.navigate(stage, root, "TuniVoyage - Administration");
            UIAnimationUtil.applyGlobalAnimations(root);
            UIAnimationUtil.playPageEntrance(root);
        } catch (Exception e) {
            e.printStackTrace();
        }
    }
}
