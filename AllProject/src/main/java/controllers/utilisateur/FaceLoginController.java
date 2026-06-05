package controllers.utilisateur;

import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.event.ActionEvent;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.scene.Parent;
import javafx.scene.Scene;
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

public class FaceLoginController {

    private static final int LIVENESS_WINDOW = 20;
    private static final int MIN_PROBE_SAMPLES = 6;
    private static final int MAX_PROBE_SAMPLES = 20;
    private static final double FACE_MATCH_THRESHOLD_DETAILED = 0.84;
    private static final double FACE_MATCH_THRESHOLD_LEGACY = 0.88;
    private static final double MIN_MARGIN_FROM_SECOND = 0.02;
    private static final double FACE_RECT_SMOOTHING_ALPHA = 0.25;
    private static final double FACE_RECT_RESET_RATIO = 0.65;

    @FXML
    private ImageView imgCamera;
    @FXML
    private Label lblStatus;
    @FXML
    private Button btnStartCamera;

    private FaceService faceService;
    private VideoCapture camera;
    private ScheduledExecutorService executor;

    private final Deque<Point> faceCenters = new ArrayDeque<>();
    private final Deque<Double> faceDiffs = new ArrayDeque<>();
    private final Deque<double[]> probeVectors = new ArrayDeque<>();
    private final Deque<double[]> legacyProbeVectors = new ArrayDeque<>();

    private Mat previousFaceGray;
    private Mat latestFrame;
    private Rect latestFace;
    private Rect smoothedFaceRect;
    private int probeFrameCounter = 0;

    private String redirectAfterLogin;

    public void setRedirectAfterLogin(String redirectAfterLogin) {
        this.redirectAfterLogin = redirectAfterLogin;
    }

    @FXML
    public void initialize() {
        try {
            this.faceService = new FaceService();
            this.camera = new VideoCapture();
            this.previousFaceGray = new Mat();
            this.latestFrame = new Mat();
            lblStatus.setText("Start camera for detailed face scan, then click Sign in with Face ID.");
        } catch (Exception e) {
            lblStatus.setText("Face module unavailable: " + e.getMessage());
            btnStartCamera.setDisable(true);
        }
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
    void signInWithFace(ActionEvent event) {
        if (latestFrame == null || latestFrame.empty() || latestFace == null) {
            lblStatus.setText("No face detected.");
            return;
        }

        double movementScore = faceService.computeMovementScore(new ArrayList<>(faceCenters));
        double avgFrameDiff = faceDiffs.stream().mapToDouble(Double::doubleValue).average().orElse(0.0);
        if (!faceService.isLikelyLive(movementScore, avgFrameDiff)) {
            lblStatus.setText("Liveness check failed. Move your head and retry.");
            return;
        }

        try {
            List<double[]> probeSnapshot = snapshotProbeVectors();
            if (probeSnapshot.size() < MIN_PROBE_SAMPLES) {
                lblStatus.setText("Collecting stable samples... " + probeSnapshot.size() + "/" + MIN_PROBE_SAMPLES);
                return;
            }
            double[] detailedProbeVector = faceService.averageVectors(probeSnapshot);
            if (detailedProbeVector == null) {
                lblStatus.setText("Unable to build detailed probe vector. Retry.");
                return;
            }
            double[] legacyProbeVector = null;
            List<double[]> legacySnapshot = snapshotLegacyProbeVectors();
            if (!legacySnapshot.isEmpty()) {
                legacyProbeVector = faceService.averageVectors(legacySnapshot);
            }

            ServiceUser serviceUser = new ServiceUser();
            List<User> candidates = serviceUser.getVerifiedUsersWithFaceVector();
            if (candidates.isEmpty()) {
                lblStatus.setText("No Face ID profiles found.");
                return;
            }

            User bestUser = null;
            double bestScore = -1.0;
            double secondBest = -1.0;
            boolean bestUsedLegacy = false;
            for (User candidate : candidates) {
                double[] candidateVector = faceService.vectorFromString(candidate.getFaceVector());
                if (candidateVector == null) {
                    continue;
                }

                double score;
                boolean usedLegacy = false;
                if (candidateVector.length == detailedProbeVector.length) {
                    score = faceService.cosineSimilarity(detailedProbeVector, candidateVector);
                } else if (legacyProbeVector != null && candidateVector.length == legacyProbeVector.length) {
                    score = faceService.cosineSimilarity(legacyProbeVector, candidateVector);
                    usedLegacy = true;
                } else {
                    continue;
                }

                if (score > bestScore) {
                    secondBest = bestScore;
                    bestScore = score;
                    bestUser = candidate;
                    bestUsedLegacy = usedLegacy;
                } else if (score > secondBest) {
                    secondBest = score;
                }
            }

            double referenceSecond = secondBest < 0 ? 0.0 : secondBest;
            double margin = bestScore - referenceSecond;
            double requiredThreshold = bestUsedLegacy ? FACE_MATCH_THRESHOLD_LEGACY : FACE_MATCH_THRESHOLD_DETAILED;
            if (bestUser == null || bestScore < requiredThreshold || margin < MIN_MARGIN_FROM_SECOND) {
                lblStatus.setText("Face not recognized.");
                return;
            }

            User authenticated = bestUser;
            ServiceUser.setCurrentUser(authenticated);
            String vectorMode = bestUsedLegacy ? "legacy" : "detailed";
            lblStatus.setText(String.format(Locale.US, "Recognized: %s (score=%.3f, margin=%.3f, mode=%s)",
                    authenticated.getUsername(), bestScore, margin, vectorMode));
            openPostLoginScene(authenticated);
        } catch (SQLException e) {
            lblStatus.setText("Database error: " + e.getMessage());
        } catch (Exception e) {
            lblStatus.setText("Face login failed: " + e.getMessage());
        }
    }

    @FXML
    void backToEmailLogin(ActionEvent event) {
        stopCamera();
        try {
            FXMLLoader loader = new FXMLLoader(getClass().getResource("/gui/utilisateur/Login.fxml"));
            Parent root = loader.load();
            LoginController loginController = loader.getController();
            loginController.setRedirectAfterLogin(redirectAfterLogin);

            Stage stage = (Stage) imgCamera.getScene().getWindow();
            stage.setScene(new Scene(root));
            stage.setTitle("Login - TuniVoyage");
            stage.centerOnScreen();
        } catch (IOException e) {
            lblStatus.setText("Unable to load login screen.");
        }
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
        synchronized (probeVectors) {
            probeVectors.clear();
        }
        synchronized (legacyProbeVectors) {
            legacyProbeVectors.clear();
        }
        previousFaceGray = new Mat();
        latestFrame = new Mat();
        smoothedFaceRect = null;
        faceService.resetTemporalTracking();
        probeFrameCounter = 0;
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
            collectProbeSample(rawFrame, faceRect, live);
        }

        Mat displayFrame = rawFrame.clone();
        if (faceRect != null) {
            faceService.drawFaceMesh3D(displayFrame, faceRect);
        }

        latestFrame = rawFrame.clone();
        latestFace = faceRect;

        Image image = faceService.matToImage(displayFrame);
        int sampleCount = getProbeSampleCount();

        Platform.runLater(() -> {
            imgCamera.setImage(image);
            if (faceRect == null) {
                lblStatus.setText("No face detected.");
            } else {
                lblStatus.setText(String.format(Locale.US,
                        "Face detected | detailed scan on | movement=%.1f | texture=%.1f | samples=%d/%d",
                        movementScore, avgFrameDiff, sampleCount, MIN_PROBE_SAMPLES));
            }
        });
    }

    private void collectProbeSample(Mat frame, Rect faceRect, boolean live) {
        if (!live || !faceService.isFaceQualityAcceptable(frame, faceRect)) {
            return;
        }
        probeFrameCounter++;
        if (probeFrameCounter % 2 != 0) {
            return;
        }

        double[] detailedVector;
        double[] legacyVector;
        try {
            detailedVector = faceService.extractFaceVector(frame, faceRect);
            legacyVector = faceService.extractLegacyFaceVector(frame, faceRect);
        } catch (Exception ignored) {
            return;
        }

        synchronized (probeVectors) {
            probeVectors.addLast(detailedVector);
            while (probeVectors.size() > MAX_PROBE_SAMPLES) {
                probeVectors.removeFirst();
            }
        }
        synchronized (legacyProbeVectors) {
            legacyProbeVectors.addLast(legacyVector);
            while (legacyProbeVectors.size() > MAX_PROBE_SAMPLES) {
                legacyProbeVectors.removeFirst();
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

        Platform.runLater(() -> btnStartCamera.setText("Start Camera"));
    }

    private int getProbeSampleCount() {
        synchronized (probeVectors) {
            return probeVectors.size();
        }
    }

    private List<double[]> snapshotProbeVectors() {
        synchronized (probeVectors) {
            return new ArrayList<>(probeVectors);
        }
    }

    private List<double[]> snapshotLegacyProbeVectors() {
        synchronized (legacyProbeVectors) {
            return new ArrayList<>(legacyProbeVectors);
        }
    }

    private void openPostLoginScene(User user) {
        stopCamera();

        String target;
        if (redirectAfterLogin != null && !redirectAfterLogin.trim().isEmpty()) {
            target = redirectAfterLogin;
        } else if (user.isAdmin()) {
            target = "/gui/AdminMainDashboard.fxml";
        } else {
            target = "/gui/Accueil.fxml";
        }

        String title = user.isAdmin() ? "Admin Dashboard - TuniVoyage" : "TuniVoyage";

        try {
            Stage stage = (Stage) imgCamera.getScene().getWindow();
            stage.setScene(new Scene(FXMLLoader.load(getClass().getResource(target))));
            stage.setTitle(title);
            stage.centerOnScreen();
        } catch (IOException e) {
            lblStatus.setText("Unable to open target page.");
        }
    }
}
