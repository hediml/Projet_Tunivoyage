package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.control.Alert;
import javafx.scene.control.Button;
import javafx.scene.control.Label;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.stage.Stage;
import org.opencv.core.Mat;
import org.opencv.core.Point;
import org.opencv.core.Rect;
import org.opencv.videoio.VideoCapture;
import services.utilisateur.FaceService;
import services.utilisateur.ServiceUser;

import java.io.IOException;
import java.sql.SQLException;
import java.util.ArrayDeque;
import java.util.ArrayList;
import java.util.Deque;
import java.util.List;
import java.util.Locale;
import java.util.concurrent.Executors;
import java.util.concurrent.ScheduledExecutorService;
import java.util.concurrent.TimeUnit;

public class FaceCaptureController {

    private static final int LIVENESS_WINDOW = 20;
    private static final int MIN_ENROLLMENT_SAMPLES = 10;
    private static final int MAX_ENROLLMENT_SAMPLES = 30;
    private static final double FACE_RECT_SMOOTHING_ALPHA = 0.25;
    private static final double FACE_RECT_RESET_RATIO = 0.65;

    @FXML
    private ImageView imgCamera;
    @FXML
    private Label lblStatus;
    @FXML
    private Button btnStartCamera;
    @FXML
    private Button btnCapture;
    @FXML
    private Button btnSave;

    private FaceService faceService;
    private VideoCapture camera;
    private ScheduledExecutorService executor;

    private final Deque<Point> faceCenters = new ArrayDeque<>();
    private final Deque<Double> faceDiffs = new ArrayDeque<>();
    private final Deque<double[]> enrollmentVectors = new ArrayDeque<>();

    private Mat previousFaceGray;
    private Mat latestFrame;
    private Rect latestFace;
    private Rect smoothedFaceRect;
    private String capturedVector;
    private User pendingUser;
    private int sampleFrameCounter = 0;

    @FXML
    public void initialize() {
        btnCapture.setDisable(true);
        btnSave.setDisable(true);
        try {
            this.faceService = new FaceService();
            this.camera = new VideoCapture();
            this.previousFaceGray = new Mat();
            this.latestFrame = new Mat();
            lblStatus.setText("Start camera, then hold still briefly for detailed face scan.");
        } catch (Exception e) {
            lblStatus.setText("Face module unavailable: " + e.getMessage());
            btnStartCamera.setDisable(true);
        }
    }

    public void setPendingUser(User user) {
        this.pendingUser = user;
    }

    @FXML
    void toggleCamera(ActionEvent event) {
        if (camera != null && camera.isOpened()) {
            stopCamera();
            lblStatus.setText("Camera stopped.");
            return;
        }
        startCamera();
    }

    @FXML
    void captureFace(ActionEvent event) {
        if (latestFrame == null || latestFrame.empty() || latestFace == null) {
            lblStatus.setText("No face detected. Keep your face inside the frame.");
            return;
        }

        double movementScore = faceService.computeMovementScore(new ArrayList<>(faceCenters));
        double avgFrameDiff = faceDiffs.stream().mapToDouble(Double::doubleValue).average().orElse(0.0);

        if (!faceService.isLikelyLive(movementScore, avgFrameDiff)) {
            lblStatus.setText("Liveness check failed. Move your head left/right and try again.");
            return;
        }

        List<double[]> sampleSnapshot = snapshotEnrollmentSamples();
        if (sampleSnapshot.size() < MIN_ENROLLMENT_SAMPLES) {
            lblStatus.setText("Need more samples for precision (" + sampleSnapshot.size() + "/" + MIN_ENROLLMENT_SAMPLES + ").");
            return;
        }

        double[] averagedVector = faceService.averageVectors(sampleSnapshot);
        if (averagedVector == null) {
            lblStatus.setText("Unable to build stable face vector. Retry capture.");
            return;
        }

        capturedVector = faceService.vectorToString(averagedVector);
        btnSave.setDisable(false);
        lblStatus.setText("High precision face template ready. Click Save Face ID.");
    }

    @FXML
    void saveFaceVector(ActionEvent event) {
        if (capturedVector == null || capturedVector.trim().isEmpty()) {
            lblStatus.setText("Capture a face before saving.");
            return;
        }
        if (pendingUser == null || pendingUser.getEmail() == null || pendingUser.getEmail().trim().isEmpty()) {
            lblStatus.setText("No target account found for face enrollment.");
            return;
        }

        try {
            ServiceUser userService = new ServiceUser();
            if (pendingUser.getIdUser() > 0) {
                userService.updateFaceVectorByUserId(pendingUser.getIdUser(), capturedVector);
            } else {
                userService.updateFaceVectorByEmail(pendingUser.getEmail(), capturedVector);
            }

            Alert alert = new Alert(Alert.AlertType.INFORMATION);
            alert.setTitle("Face ID");
            alert.setHeaderText(null);
            alert.setContentText("Face ID saved successfully. You can now sign in with Face ID.");
            alert.showAndWait();

            openLoginScene();
        } catch (SQLException e) {
            lblStatus.setText("Database error: " + e.getMessage());
        }
    }

    @FXML
    void skipForNow(ActionEvent event) {
        openLoginScene();
    }

    @FXML
    void backToLogin(ActionEvent event) {
        openLoginScene();
    }

    private void startCamera() {
        if (camera == null) {
            camera = new VideoCapture();
        }

        if (!camera.open(0)) {
            lblStatus.setText("Unable to open camera.");
            return;
        }

        faceCenters.clear();
        faceDiffs.clear();
        synchronized (enrollmentVectors) {
            enrollmentVectors.clear();
        }
        previousFaceGray = new Mat();
        latestFrame = new Mat();
        smoothedFaceRect = null;
        faceService.resetTemporalTracking();
        sampleFrameCounter = 0;
        capturedVector = null;
        btnSave.setDisable(true);
        btnCapture.setDisable(false);
        btnStartCamera.setText("Stop Camera");

        executor = Executors.newSingleThreadScheduledExecutor();
        executor.scheduleAtFixedRate(this::grabAndRenderFrame, 0, 33, TimeUnit.MILLISECONDS);
    }

    private void grabAndRenderFrame() {
        if (camera == null || !camera.isOpened()) {
            return;
        }

        Mat rawFrame = new Mat();
        if (!camera.read(rawFrame) || rawFrame.empty()) {
            return;
        }

        Rect detectedFace = faceService.detectLargestFace(rawFrame);
        Rect faceRect = stabilizeFaceRect(detectedFace, rawFrame.width(), rawFrame.height());
        double movementScore;
        double avgFrameDiff;
        boolean live;

        if (detectedFace != null) {
            updateLivenessData(rawFrame, detectedFace);
        }

        movementScore = faceService.computeMovementScore(new ArrayList<>(faceCenters));
        avgFrameDiff = faceDiffs.stream().mapToDouble(Double::doubleValue).average().orElse(0.0);
        live = faceService.isLikelyLive(movementScore, avgFrameDiff);
        if (faceRect != null) {
            collectEnrollmentSample(rawFrame, faceRect, live);
        }

        Mat displayFrame = rawFrame.clone();
        if (faceRect != null) {
            faceService.drawFaceMesh3D(displayFrame, faceRect);
        }

        latestFrame = rawFrame.clone();
        latestFace = faceRect;

        Image image = faceService.matToImage(displayFrame);
        int sampleCount = getEnrollmentSampleCount();

        Platform.runLater(() -> {
            imgCamera.setImage(image);
            if (faceRect == null) {
                lblStatus.setText("No face detected.");
            } else {
                lblStatus.setText(String.format(Locale.US,
                        "Face detected | detailed scan on | movement=%.1f | texture=%.1f | samples=%d/%d",
                        movementScore, avgFrameDiff, sampleCount, MIN_ENROLLMENT_SAMPLES));
            }
        });
    }

    private void collectEnrollmentSample(Mat frame, Rect faceRect, boolean live) {
        if (!live || !faceService.isFaceQualityAcceptable(frame, faceRect)) {
            return;
        }
        sampleFrameCounter++;
        if (sampleFrameCounter % 2 != 0) {
            return;
        }

        double[] vector = faceService.extractFaceVector(frame, faceRect);
        synchronized (enrollmentVectors) {
            enrollmentVectors.addLast(vector);
            while (enrollmentVectors.size() > MAX_ENROLLMENT_SAMPLES) {
                enrollmentVectors.removeFirst();
            }
        }
    }

    private void updateLivenessData(Mat frame, Rect faceRect) {
        Point center = new Point(faceRect.x + (faceRect.width / 2.0), faceRect.y + (faceRect.height / 2.0));
        faceCenters.addLast(center);
        trimDeque(faceCenters, LIVENESS_WINDOW);

        Mat currentFaceGray = faceService.extractGrayFace(frame, faceRect);
        if (!previousFaceGray.empty()) {
            double diff = faceService.computeFrameDifference(currentFaceGray, previousFaceGray);
            faceDiffs.addLast(diff);
            trimDeque(faceDiffs, LIVENESS_WINDOW);
        }
        previousFaceGray = currentFaceGray;
    }

    private <T> void trimDeque(Deque<T> deque, int maxSize) {
        while (deque.size() > maxSize) {
            deque.removeFirst();
        }
    }

    private Rect stabilizeFaceRect(Rect detectedFace, int frameWidth, int frameHeight) {
        if (detectedFace == null) {
            smoothedFaceRect = null;
            faceService.resetTemporalTracking();
            return null;
        }

        Rect bounded = keepRectInsideFrame(detectedFace, frameWidth, frameHeight);
        if (smoothedFaceRect == null) {
            smoothedFaceRect = copyRect(bounded);
            return smoothedFaceRect;
        }

        double dx = (bounded.x + (bounded.width / 2.0)) - (smoothedFaceRect.x + (smoothedFaceRect.width / 2.0));
        double dy = (bounded.y + (bounded.height / 2.0)) - (smoothedFaceRect.y + (smoothedFaceRect.height / 2.0));
        double centerShift = Math.sqrt((dx * dx) + (dy * dy));
        double baseline = Math.max(1.0, Math.min(smoothedFaceRect.width, smoothedFaceRect.height));
        if ((centerShift / baseline) > FACE_RECT_RESET_RATIO) {
            smoothedFaceRect = copyRect(bounded);
            faceService.resetTemporalTracking();
            return smoothedFaceRect;
        }

        int x = (int) Math.round((smoothedFaceRect.x * (1.0 - FACE_RECT_SMOOTHING_ALPHA)) + (bounded.x * FACE_RECT_SMOOTHING_ALPHA));
        int y = (int) Math.round((smoothedFaceRect.y * (1.0 - FACE_RECT_SMOOTHING_ALPHA)) + (bounded.y * FACE_RECT_SMOOTHING_ALPHA));
        int width = (int) Math.round((smoothedFaceRect.width * (1.0 - FACE_RECT_SMOOTHING_ALPHA)) + (bounded.width * FACE_RECT_SMOOTHING_ALPHA));
        int height = (int) Math.round((smoothedFaceRect.height * (1.0 - FACE_RECT_SMOOTHING_ALPHA)) + (bounded.height * FACE_RECT_SMOOTHING_ALPHA));

        smoothedFaceRect = keepRectInsideFrame(new Rect(x, y, Math.max(1, width), Math.max(1, height)), frameWidth, frameHeight);
        return smoothedFaceRect;
    }

    private Rect keepRectInsideFrame(Rect rect, int frameWidth, int frameHeight) {
        int x = Math.max(0, rect.x);
        int y = Math.max(0, rect.y);
        int width = Math.min(rect.width, frameWidth - x);
        int height = Math.min(rect.height, frameHeight - y);
        return new Rect(x, y, Math.max(1, width), Math.max(1, height));
    }

    private Rect copyRect(Rect rect) {
        return new Rect(rect.x, rect.y, rect.width, rect.height);
    }

    private void stopCamera() {
        if (executor != null) {
            executor.shutdownNow();
            try {
                executor.awaitTermination(500, TimeUnit.MILLISECONDS);
            } catch (InterruptedException ignored) {
            }
            executor = null;
        }

        if (camera != null && camera.isOpened()) {
            camera.release();
        }
        smoothedFaceRect = null;
        if (faceService != null) {
            faceService.resetTemporalTracking();
        }

        Platform.runLater(() -> {
            btnCapture.setDisable(true);
            btnStartCamera.setText("Start Camera");
        });
    }

    private int getEnrollmentSampleCount() {
        synchronized (enrollmentVectors) {
            return enrollmentVectors.size();
        }
    }

    private List<double[]> snapshotEnrollmentSamples() {
        synchronized (enrollmentVectors) {
            return new ArrayList<>(enrollmentVectors);
        }
    }

    private void openLoginScene() {
        stopCamera();
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/utilisateur/Login.fxml"));
            Parent root = loader.load();
            Stage stage = (Stage) imgCamera.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle("Login - TuniVoyage");
            stage.centerOnScreen();
        } catch (IOException e) {
            lblStatus.setText("Unable to load login screen.");
        }
    }
}
