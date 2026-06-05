package services.utilisateur;

import entities.utilisateur.User;
import javafx.scene.image.Image;
import nu.pattern.OpenCV;
import org.opencv.core.Core;
import org.opencv.core.CvType;
import org.opencv.core.Mat;
import org.opencv.core.MatOfDouble;
import org.opencv.core.MatOfByte;
import org.opencv.core.MatOfPoint;
import org.opencv.core.MatOfRect;
import org.opencv.core.Point;
import org.opencv.core.Rect;
import org.opencv.core.Scalar;
import org.opencv.core.Size;
import org.opencv.imgcodecs.Imgcodecs;
import org.opencv.imgproc.Imgproc;
import org.opencv.objdetect.CascadeClassifier;
import org.opencv.objdetect.Objdetect;

import java.io.ByteArrayInputStream;
import java.io.IOException;
import java.io.InputStream;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.util.ArrayList;
import java.util.HashSet;
import java.util.List;
import java.util.Locale;
import java.util.Set;

public class FaceService {

    private static final int FACE_SIDE = 32;
    private static final int LEGACY_FACE_SIDE = 32;
    private static final int LEGACY_HIST_BINS = 64;
    private static final int LEGACY_VECTOR_SIZE = (LEGACY_FACE_SIDE * LEGACY_FACE_SIDE) + LEGACY_HIST_BINS; // 1088

    private static final int DETAIL_FACE_SIDE = 64;
    private static final int DETAIL_POOLED_SIDE = 32;
    private static final int DETAIL_LBP_BINS = 64;
    private static final int DETAIL_GRID_SIDE = 4;
    private static final int DETAIL_GRADIENT_BINS = 32;
    private static final int DETAIL_VECTOR_SIZE =
            (DETAIL_POOLED_SIDE * DETAIL_POOLED_SIDE) + DETAIL_LBP_BINS + (DETAIL_GRID_SIDE * DETAIL_GRID_SIDE) + DETAIL_GRADIENT_BINS; // 1136

    private static final double MOVEMENT_THRESHOLD = 8.0;
    private static final double FRAME_DIFF_THRESHOLD = 3.5;

    private static final int MESH_MAX_TRACK_POINTS = 120;
    private static final int MESH_NEIGHBORS_PER_POINT = 3;
    private static final double MESH_POINT_SMOOTHING_ALPHA = 0.28;
    private static final double MESH_MATCH_DISTANCE_RATIO = 0.10;
    private static final double MESH_RESET_SHIFT_RATIO = 0.45;
    // Normalized mesh points (x, y, z) where z simulates depth for a 3D effect.
    private static final double[][] FACE_MESH_POINTS_3D = {
            {0.50, 0.96, -0.10}, // 0 chin
            {0.35, 0.92, -0.06}, // 1 jaw left lower
            {0.22, 0.82, -0.02}, // 2 jaw left mid
            {0.14, 0.67, 0.02},  // 3 jaw left upper
            {0.12, 0.52, 0.04},  // 4 cheek left
            {0.17, 0.35, 0.05},  // 5 temple left
            {0.30, 0.20, 0.03},  // 6 forehead left
            {0.50, 0.13, 0.00},  // 7 forehead center
            {0.70, 0.20, 0.03},  // 8 forehead right
            {0.83, 0.35, 0.05},  // 9 temple right
            {0.88, 0.52, 0.04},  // 10 cheek right
            {0.86, 0.67, 0.02},  // 11 jaw right upper
            {0.78, 0.82, -0.02}, // 12 jaw right mid
            {0.65, 0.92, -0.06}, // 13 jaw right lower
            {0.30, 0.47, 0.10},  // 14 left eye outer
            {0.39, 0.47, 0.13},  // 15 left eye inner
            {0.61, 0.47, 0.13},  // 16 right eye inner
            {0.70, 0.47, 0.10},  // 17 right eye outer
            {0.50, 0.36, 0.10},  // 18 nose bridge
            {0.50, 0.50, 0.16},  // 19 nose center
            {0.44, 0.60, 0.14},  // 20 nose left
            {0.56, 0.60, 0.14},  // 21 nose right
            {0.50, 0.67, 0.18},  // 22 nose tip
            {0.36, 0.75, 0.08},  // 23 mouth left
            {0.50, 0.74, 0.10},  // 24 mouth upper center
            {0.64, 0.75, 0.08},  // 25 mouth right
            {0.50, 0.82, 0.05},  // 26 mouth lower center
            {0.27, 0.61, 0.09},  // 27 cheek center left
            {0.73, 0.61, 0.09}   // 28 cheek center right
    };
    private static final int[][] FACE_MESH_EDGES = {
            {0, 1}, {1, 2}, {2, 3}, {3, 4}, {4, 5}, {5, 6}, {6, 7},
            {7, 8}, {8, 9}, {9, 10}, {10, 11}, {11, 12}, {12, 13}, {13, 0},
            {14, 15}, {16, 17}, {15, 16}, {15, 18}, {16, 18},
            {14, 18}, {17, 18}, {18, 19}, {19, 20}, {19, 21},
            {20, 22}, {21, 22}, {15, 20}, {16, 21},
            {23, 24}, {24, 25}, {23, 26}, {25, 26}, {24, 26},
            {4, 14}, {5, 14}, {6, 15}, {7, 18}, {8, 16}, {9, 17}, {10, 17},
            {4, 27}, {27, 23}, {23, 1}, {27, 20}, {27, 15},
            {10, 28}, {28, 25}, {25, 13}, {28, 21}, {28, 16},
            {20, 23}, {21, 25}, {22, 24}, {22, 26}, {20, 24}, {21, 24},
            {14, 27}, {17, 28}, {27, 28}, {27, 24}, {28, 24},
            {3, 14}, {11, 17}, {2, 23}, {12, 25}
    };

    private static volatile boolean opencvLoaded = false;
    private final CascadeClassifier faceDetector;
    private List<MeshPoint> previousMeshPoints = new ArrayList<>();
    private Rect previousMeshRect;

    public record FaceMatch(User user, double similarity) {
    }

    public FaceService() {
        loadOpenCvOnce();
        this.faceDetector = new CascadeClassifier(resolveCascadeFilePath());
        if (this.faceDetector.empty()) {
            throw new IllegalStateException("Unable to initialize face detector.");
        }
    }

    private static synchronized void loadOpenCvOnce() {
        if (!opencvLoaded) {
            OpenCV.loadLocally();
            opencvLoaded = true;
        }
    }

    private String resolveCascadeFilePath() {
        try (InputStream is = getClass().getResourceAsStream("/opencv/haarcascade_frontalface_default.xml")) {
            if (is == null) {
                throw new IllegalStateException("Missing resource: /opencv/haarcascade_frontalface_default.xml");
            }
            Path tmp = Files.createTempFile("haarcascade_frontalface_", ".xml");
            Files.copy(is, tmp, StandardCopyOption.REPLACE_EXISTING);
            tmp.toFile().deleteOnExit();
            return tmp.toAbsolutePath().toString();
        } catch (IOException e) {
            throw new IllegalStateException("Failed to load face cascade file", e);
        }
    }

    public Rect detectLargestFace(Mat frame) {
        if (frame == null || frame.empty()) {
            return null;
        }

        Mat gray = toGray(frame);
        MatOfRect faces = new MatOfRect();
        this.faceDetector.detectMultiScale(
                gray,
                faces,
                1.1,
                4,
                Objdetect.CASCADE_SCALE_IMAGE,
                new Size(80, 80),
                new Size());

        Rect[] detected = faces.toArray();
        if (detected.length == 0) {
            return null;
        }

        Rect best = detected[0];
        for (Rect rect : detected) {
            if (rect.area() > best.area()) {
                best = rect;
            }
        }
        return best;
    }

    public void drawFaceMesh3D(Mat frame, Rect faceRect) {
        if (frame == null || frame.empty() || faceRect == null) {
            resetTemporalTracking();
            return;
        }

        Rect safeRect = keepRectInsideFrame(faceRect, frame.width(), frame.height());
        if (safeRect.width < 20 || safeRect.height < 20) {
            return;
        }

        List<MeshPoint> meshPoints = stabilizeMeshPoints(detectDenseMeshPoints(frame, safeRect), safeRect);
        if (meshPoints.size() < 18) {
            drawTemplateMesh3D(frame, safeRect);
            return;
        }

        drawDenseMesh(frame, safeRect, meshPoints);
    }

    private List<MeshPoint> detectDenseMeshPoints(Mat frame, Rect safeRect) {
        Mat gray = toGray(frame);
        Mat faceRoi = new Mat(gray, safeRect);
        Mat smoothed = new Mat();
        Imgproc.GaussianBlur(faceRoi, smoothed, new Size(3, 3), 0);

        MatOfPoint corners = new MatOfPoint();
        double minDistance = Math.max(4.0, Math.min(safeRect.width, safeRect.height) * 0.04);
        Imgproc.goodFeaturesToTrack(smoothed, corners, MESH_MAX_TRACK_POINTS, 0.01, minDistance);

        List<MeshPoint> points = new ArrayList<>();
        for (Point corner : corners.toArray()) {
            double nx = corner.x / safeRect.width;
            double ny = corner.y / safeRect.height;
            double dx = nx - 0.50;
            double dy = ny - 0.56;
            double ellipseCheck = (dx * dx) / (0.42 * 0.42) + (dy * dy) / (0.50 * 0.50);
            if (ellipseCheck > 1.0) {
                continue;
            }
            Point absolute = new Point(safeRect.x + corner.x, safeRect.y + corner.y);
            addMeshPointIfFar(points, absolute, safeRect);
        }

        for (int i = 0; i < 16; i++) {
            double angle = (2.0 * Math.PI * i) / 16.0;
            double nx = 0.50 + (0.42 * Math.cos(angle));
            double ny = 0.56 + (0.52 * Math.sin(angle));
            addNormalizedAnchor(points, safeRect, nx, ny);
        }

        addNormalizedAnchor(points, safeRect, 0.50, 0.33);
        addNormalizedAnchor(points, safeRect, 0.50, 0.46);
        addNormalizedAnchor(points, safeRect, 0.50, 0.61);
        addNormalizedAnchor(points, safeRect, 0.38, 0.48);
        addNormalizedAnchor(points, safeRect, 0.62, 0.48);
        addNormalizedAnchor(points, safeRect, 0.39, 0.64);
        addNormalizedAnchor(points, safeRect, 0.61, 0.64);
        addNormalizedAnchor(points, safeRect, 0.36, 0.76);
        addNormalizedAnchor(points, safeRect, 0.50, 0.74);
        addNormalizedAnchor(points, safeRect, 0.64, 0.76);
        addNormalizedAnchor(points, safeRect, 0.50, 0.83);

        return points;
    }

    private List<MeshPoint> stabilizeMeshPoints(List<MeshPoint> currentPoints, Rect safeRect) {
        if (currentPoints == null || currentPoints.isEmpty()) {
            if (previousMeshRect == null || previousMeshPoints.isEmpty()) {
                return new ArrayList<>();
            }
            List<MeshPoint> projected = remapMeshPointsToRect(previousMeshPoints, previousMeshRect, safeRect);
            previousMeshPoints = cloneMeshPoints(projected);
            previousMeshRect = copyRect(safeRect);
            return projected;
        }

        if (previousMeshRect == null || previousMeshPoints.isEmpty() || hasLargeRectShift(previousMeshRect, safeRect)) {
            previousMeshPoints = cloneMeshPoints(currentPoints);
            previousMeshRect = copyRect(safeRect);
            return cloneMeshPoints(currentPoints);
        }

        double maxMatchDistance = Math.max(4.0, Math.min(safeRect.width, safeRect.height) * MESH_MATCH_DISTANCE_RATIO);
        double maxMatchDistanceSq = maxMatchDistance * maxMatchDistance;
        boolean[] usedPrevious = new boolean[previousMeshPoints.size()];
        List<MeshPoint> smoothed = new ArrayList<>(currentPoints.size());

        for (MeshPoint current : currentPoints) {
            int bestIndex = -1;
            double bestDistSq = maxMatchDistanceSq;
            for (int i = 0; i < previousMeshPoints.size(); i++) {
                if (usedPrevious[i]) {
                    continue;
                }
                MeshPoint previous = previousMeshPoints.get(i);
                double distSq = squaredDistance(current.point, previous.point);
                if (distSq < bestDistSq) {
                    bestDistSq = distSq;
                    bestIndex = i;
                }
            }

            if (bestIndex < 0) {
                smoothed.add(new MeshPoint(new Point(current.point.x, current.point.y), current.depth));
                continue;
            }

            usedPrevious[bestIndex] = true;
            MeshPoint previous = previousMeshPoints.get(bestIndex);
            double blendedX = interpolate(previous.point.x, current.point.x, MESH_POINT_SMOOTHING_ALPHA);
            double blendedY = interpolate(previous.point.y, current.point.y, MESH_POINT_SMOOTHING_ALPHA);
            double blendedDepth = interpolate(previous.depth, current.depth, MESH_POINT_SMOOTHING_ALPHA);
            smoothed.add(new MeshPoint(new Point(blendedX, blendedY), blendedDepth));
        }

        previousMeshPoints = cloneMeshPoints(smoothed);
        previousMeshRect = copyRect(safeRect);
        return smoothed;
    }

    public void resetTemporalTracking() {
        previousMeshPoints = new ArrayList<>();
        previousMeshRect = null;
    }

    private List<MeshPoint> cloneMeshPoints(List<MeshPoint> points) {
        List<MeshPoint> copied = new ArrayList<>(points.size());
        for (MeshPoint point : points) {
            copied.add(new MeshPoint(new Point(point.point.x, point.point.y), point.depth));
        }
        return copied;
    }

    private List<MeshPoint> remapMeshPointsToRect(List<MeshPoint> points, Rect sourceRect, Rect targetRect) {
        List<MeshPoint> remapped = new ArrayList<>(points.size());
        for (MeshPoint point : points) {
            double nx = (point.point.x - sourceRect.x) / Math.max(1.0, sourceRect.width);
            double ny = (point.point.y - sourceRect.y) / Math.max(1.0, sourceRect.height);
            double x = targetRect.x + (nx * targetRect.width);
            double y = targetRect.y + (ny * targetRect.height);
            remapped.add(new MeshPoint(new Point(x, y), point.depth));
        }
        return remapped;
    }

    private Rect copyRect(Rect rect) {
        return new Rect(rect.x, rect.y, rect.width, rect.height);
    }

    private boolean hasLargeRectShift(Rect previous, Rect current) {
        double prevCenterX = previous.x + (previous.width / 2.0);
        double prevCenterY = previous.y + (previous.height / 2.0);
        double currentCenterX = current.x + (current.width / 2.0);
        double currentCenterY = current.y + (current.height / 2.0);

        double dx = currentCenterX - prevCenterX;
        double dy = currentCenterY - prevCenterY;
        double centerDistance = Math.sqrt((dx * dx) + (dy * dy));
        double baselineSide = Math.max(1.0, Math.min(previous.width, previous.height));
        double centerShiftRatio = centerDistance / baselineSide;

        double previousArea = Math.max(1.0, previous.area());
        double currentArea = Math.max(1.0, current.area());
        double areaShift = Math.abs(Math.log(currentArea / previousArea));
        return centerShiftRatio > MESH_RESET_SHIFT_RATIO || areaShift > 0.55;
    }

    private double interpolate(double previous, double current, double alpha) {
        return (previous * (1.0 - alpha)) + (current * alpha);
    }

    private void drawDenseMesh(Mat frame, Rect safeRect, List<MeshPoint> points) {
        Set<Long> drawnEdges = new HashSet<>();
        double maxNeighborDistance = Math.min(safeRect.width, safeRect.height) * 0.28;
        double maxNeighborDistanceSq = maxNeighborDistance * maxNeighborDistance;

        for (int i = 0; i < points.size(); i++) {
            int[] nearestIndexes = new int[MESH_NEIGHBORS_PER_POINT];
            double[] nearestDistSq = new double[MESH_NEIGHBORS_PER_POINT];
            for (int k = 0; k < MESH_NEIGHBORS_PER_POINT; k++) {
                nearestIndexes[k] = -1;
                nearestDistSq[k] = Double.MAX_VALUE;
            }

            Point source = points.get(i).point;
            for (int j = 0; j < points.size(); j++) {
                if (i == j) {
                    continue;
                }
                double distSq = squaredDistance(source, points.get(j).point);
                if (distSq > maxNeighborDistanceSq) {
                    continue;
                }
                for (int k = 0; k < MESH_NEIGHBORS_PER_POINT; k++) {
                    if (distSq < nearestDistSq[k]) {
                        for (int shift = MESH_NEIGHBORS_PER_POINT - 1; shift > k; shift--) {
                            nearestDistSq[shift] = nearestDistSq[shift - 1];
                            nearestIndexes[shift] = nearestIndexes[shift - 1];
                        }
                        nearestDistSq[k] = distSq;
                        nearestIndexes[k] = j;
                        break;
                    }
                }
            }

            for (int neighbor : nearestIndexes) {
                if (neighbor < 0) {
                    continue;
                }
                int a = Math.min(i, neighbor);
                int b = Math.max(i, neighbor);
                long edgeKey = (((long) a) << 32) | (b & 0xffffffffL);
                if (!drawnEdges.add(edgeKey)) {
                    continue;
                }

                double depth = (points.get(i).depth + points.get(neighbor).depth) / 2.0;
                Scalar color = meshLineColor(depth);
                int thickness = depth >= 0.10 ? 2 : 1;
                Imgproc.line(frame, points.get(i).point, points.get(neighbor).point, color, thickness, Imgproc.LINE_AA, 0);
            }
        }

        int minSide = Math.min(safeRect.width, safeRect.height);
        int baseRadius = Math.max(1, (int) Math.round(minSide * 0.009));
        for (MeshPoint point : points) {
            int radius = baseRadius + (point.depth >= 0.10 ? 1 : 0);
            Imgproc.circle(frame, point.point, radius, new Scalar(255, 255, 255), Imgproc.FILLED, Imgproc.LINE_AA, 0);
        }
    }

    private void drawTemplateMesh3D(Mat frame, Rect safeRect) {
        Point[] projected = new Point[FACE_MESH_POINTS_3D.length];
        double[] depthByPoint = new double[FACE_MESH_POINTS_3D.length];

        for (int i = 0; i < FACE_MESH_POINTS_3D.length; i++) {
            double nx = FACE_MESH_POINTS_3D[i][0];
            double ny = FACE_MESH_POINTS_3D[i][1];
            double z = FACE_MESH_POINTS_3D[i][2];

            double perspective = 1.0 + (z * 0.75);
            double px = safeRect.x + (((nx - 0.5) * perspective) + 0.5) * safeRect.width;
            double py = safeRect.y + (((ny - 0.5) * perspective) + 0.5) * safeRect.height - (z * safeRect.height * 0.12);

            projected[i] = new Point(px, py);
            depthByPoint[i] = z;
        }

        for (int[] edge : FACE_MESH_EDGES) {
            int a = edge[0];
            int b = edge[1];
            double depth = (depthByPoint[a] + depthByPoint[b]) / 2.0;
            Scalar color = meshLineColor(depth);
            int thickness = depth >= 0.10 ? 2 : 1;
            Imgproc.line(frame, projected[a], projected[b], color, thickness, Imgproc.LINE_AA, 0);
        }

        int minSide = Math.min(safeRect.width, safeRect.height);
        int baseRadius = Math.max(2, (int) Math.round(minSide * 0.012));
        for (int i = 0; i < projected.length; i++) {
            int radius = baseRadius + (depthByPoint[i] >= 0.10 ? 1 : 0);
            Imgproc.circle(frame, projected[i], radius, new Scalar(255, 255, 255), Imgproc.FILLED, Imgproc.LINE_AA, 0);
        }
    }

    private void addNormalizedAnchor(List<MeshPoint> points, Rect safeRect, double nx, double ny) {
        if (nx < 0.0 || nx > 1.0 || ny < 0.0 || ny > 1.0) {
            return;
        }
        Point point = new Point(safeRect.x + (nx * safeRect.width), safeRect.y + (ny * safeRect.height));
        addMeshPointIfFar(points, point, safeRect);
    }

    private void addMeshPointIfFar(List<MeshPoint> points, Point candidate, Rect safeRect) {
        if (candidate.x < safeRect.x || candidate.x > (safeRect.x + safeRect.width)
                || candidate.y < safeRect.y || candidate.y > (safeRect.y + safeRect.height)) {
            return;
        }

        double minDistance = Math.max(3.0, Math.min(safeRect.width, safeRect.height) * 0.025);
        double minDistanceSq = minDistance * minDistance;
        for (MeshPoint existing : points) {
            if (squaredDistance(existing.point, candidate) < minDistanceSq) {
                return;
            }
        }

        points.add(new MeshPoint(candidate, estimateMeshDepth(candidate, safeRect)));
    }

    private double estimateMeshDepth(Point point, Rect safeRect) {
        double nx = (point.x - safeRect.x) / safeRect.width;
        double ny = (point.y - safeRect.y) / safeRect.height;

        double dx = nx - 0.50;
        double dy = ny - 0.58;
        double radial = Math.sqrt((dx * dx) + (dy * dy * 1.15));
        double curvature = Math.max(0.0, 1.0 - (radial / 0.72));

        double centerBoost = Math.max(0.0, 1.0 - (Math.abs(dx) / 0.22));
        double noseZone = (ny >= 0.32 && ny <= 0.74) ? (0.06 * centerBoost) : 0.0;

        return -0.06 + (0.20 * curvature) + noseZone;
    }

    private double squaredDistance(Point a, Point b) {
        double dx = a.x - b.x;
        double dy = a.y - b.y;
        return (dx * dx) + (dy * dy);
    }

    public double[] extractFaceVector(Mat frame, Rect faceRect) {
        if (frame == null || frame.empty() || faceRect == null) {
            throw new IllegalArgumentException("Frame/face is missing.");
        }

        Rect safeRect = keepRectInsideFrame(faceRect, frame.width(), frame.height());
        Mat detailedFace = prepareDetailedFace(frame, safeRect);

        double[] vector = new double[DETAIL_VECTOR_SIZE];
        int index = 0;

        for (int row = 0; row < DETAIL_POOLED_SIDE; row++) {
            int sourceRow = row * 2;
            for (int col = 0; col < DETAIL_POOLED_SIDE; col++) {
                int sourceCol = col * 2;
                double pooled = detailedFace.get(sourceRow, sourceCol)[0]
                        + detailedFace.get(sourceRow + 1, sourceCol)[0]
                        + detailedFace.get(sourceRow, sourceCol + 1)[0]
                        + detailedFace.get(sourceRow + 1, sourceCol + 1)[0];
                vector[index++] = (pooled / 4.0) / 255.0;
            }
        }

        double[] lbpHistogram = computeLbpHistogram(detailedFace);
        for (double value : lbpHistogram) {
            vector[index++] = value;
        }

        int cellSize = DETAIL_FACE_SIDE / DETAIL_GRID_SIDE;
        for (int gy = 0; gy < DETAIL_GRID_SIDE; gy++) {
            for (int gx = 0; gx < DETAIL_GRID_SIDE; gx++) {
                double sum = 0.0;
                for (int y = gy * cellSize; y < (gy + 1) * cellSize; y++) {
                    for (int x = gx * cellSize; x < (gx + 1) * cellSize; x++) {
                        sum += detailedFace.get(y, x)[0];
                    }
                }
                vector[index++] = (sum / (cellSize * cellSize)) / 255.0;
            }
        }

        double[] gradientHistogram = computeGradientOrientationHistogram(detailedFace, DETAIL_GRADIENT_BINS);
        for (double value : gradientHistogram) {
            vector[index++] = value;
        }

        if (index != DETAIL_VECTOR_SIZE) {
            throw new IllegalStateException("Invalid detailed vector size: " + index + "/" + DETAIL_VECTOR_SIZE);
        }

        normalizeInPlace(vector);
        return vector;
    }

    public double[] extractLegacyFaceVector(Mat frame, Rect faceRect) {
        if (frame == null || frame.empty() || faceRect == null) {
            throw new IllegalArgumentException("Frame/face is missing.");
        }

        Rect safeRect = keepRectInsideFrame(faceRect, frame.width(), frame.height());
        Mat gray = toGray(frame);
        Mat faceRoi = new Mat(gray, safeRect);

        Mat resizedU8 = new Mat();
        Imgproc.resize(faceRoi, resizedU8, new Size(LEGACY_FACE_SIDE, LEGACY_FACE_SIDE));

        Mat normalized = new Mat();
        resizedU8.convertTo(normalized, CvType.CV_32F, 1.0 / 255.0);

        double[] vector = new double[LEGACY_VECTOR_SIZE];
        int index = 0;
        for (int row = 0; row < LEGACY_FACE_SIDE; row++) {
            for (int col = 0; col < LEGACY_FACE_SIDE; col++) {
                vector[index++] = normalized.get(row, col)[0];
            }
        }

        for (int row = 0; row < LEGACY_FACE_SIDE; row++) {
            for (int col = 0; col < LEGACY_FACE_SIDE; col++) {
                int value = (int) resizedU8.get(row, col)[0];
                int bin = Math.min(LEGACY_HIST_BINS - 1, (value * LEGACY_HIST_BINS) / 256);
                vector[index + bin] += 1.0;
            }
        }

        double pixelCount = LEGACY_FACE_SIDE * LEGACY_FACE_SIDE;
        for (int i = index; i < LEGACY_VECTOR_SIZE; i++) {
            vector[i] = vector[i] / pixelCount;
        }

        normalizeInPlace(vector);
        return vector;
    }

    private Mat prepareDetailedFace(Mat frame, Rect safeRect) {
        Mat gray = toGray(frame);
        Mat faceRoi = new Mat(gray, safeRect);

        Mat resized = new Mat();
        Imgproc.resize(faceRoi, resized, new Size(DETAIL_FACE_SIDE, DETAIL_FACE_SIDE));

        Mat smoothed = new Mat();
        Imgproc.GaussianBlur(resized, smoothed, new Size(3, 3), 0);

        Mat normalized = new Mat();
        Core.normalize(smoothed, normalized, 0, 255, Core.NORM_MINMAX, CvType.CV_8U);
        return normalized;
    }

    private double[] computeLbpHistogram(Mat faceU8) {
        double[] histogram = new double[DETAIL_LBP_BINS];
        if (faceU8 == null || faceU8.empty()) {
            return histogram;
        }

        double totalPatterns = 0.0;
        for (int row = 1; row < faceU8.rows() - 1; row++) {
            for (int col = 1; col < faceU8.cols() - 1; col++) {
                double center = faceU8.get(row, col)[0];
                int pattern = 0;
                pattern |= faceU8.get(row - 1, col - 1)[0] >= center ? (1 << 7) : 0;
                pattern |= faceU8.get(row - 1, col)[0] >= center ? (1 << 6) : 0;
                pattern |= faceU8.get(row - 1, col + 1)[0] >= center ? (1 << 5) : 0;
                pattern |= faceU8.get(row, col + 1)[0] >= center ? (1 << 4) : 0;
                pattern |= faceU8.get(row + 1, col + 1)[0] >= center ? (1 << 3) : 0;
                pattern |= faceU8.get(row + 1, col)[0] >= center ? (1 << 2) : 0;
                pattern |= faceU8.get(row + 1, col - 1)[0] >= center ? (1 << 1) : 0;
                pattern |= faceU8.get(row, col - 1)[0] >= center ? 1 : 0;

                int bin = (pattern >> 2) & (DETAIL_LBP_BINS - 1);
                histogram[bin] += 1.0;
                totalPatterns += 1.0;
            }
        }

        if (totalPatterns > 0.0) {
            for (int i = 0; i < histogram.length; i++) {
                histogram[i] = histogram[i] / totalPatterns;
            }
        }
        return histogram;
    }

    private double[] computeGradientOrientationHistogram(Mat faceU8, int bins) {
        double[] histogram = new double[bins];
        if (faceU8 == null || faceU8.empty()) {
            return histogram;
        }

        Mat gradX = new Mat();
        Mat gradY = new Mat();
        Imgproc.Sobel(faceU8, gradX, CvType.CV_32F, 1, 0, 3);
        Imgproc.Sobel(faceU8, gradY, CvType.CV_32F, 0, 1, 3);

        double totalMagnitude = 0.0;
        for (int row = 0; row < faceU8.rows(); row++) {
            for (int col = 0; col < faceU8.cols(); col++) {
                double gx = gradX.get(row, col)[0];
                double gy = gradY.get(row, col)[0];
                double magnitude = Math.sqrt((gx * gx) + (gy * gy));
                if (magnitude < 4.0) {
                    continue;
                }

                double angle = Math.atan2(gy, gx);
                if (angle < 0.0) {
                    angle += 2.0 * Math.PI;
                }
                int bin = (int) Math.floor((angle / (2.0 * Math.PI)) * bins);
                if (bin >= bins) {
                    bin = bins - 1;
                }
                histogram[bin] += magnitude;
                totalMagnitude += magnitude;
            }
        }

        if (totalMagnitude > 0.0) {
            for (int i = 0; i < histogram.length; i++) {
                histogram[i] = histogram[i] / totalMagnitude;
            }
        }
        return histogram;
    }

    public String vectorToString(double[] vector) {
        if (vector == null || vector.length == 0) {
            return null;
        }
        StringBuilder sb = new StringBuilder(vector.length * 7);
        for (int i = 0; i < vector.length; i++) {
            if (i > 0) {
                sb.append(',');
            }
            sb.append(String.format(Locale.US, "%.6f", vector[i]));
        }
        return sb.toString();
    }

    public double[] vectorFromString(String raw) {
        if (raw == null || raw.trim().isEmpty()) {
            return null;
        }
        String cleaned = raw.replace("[", "").replace("]", "").trim();
        if (cleaned.startsWith("v1|") || cleaned.startsWith("v2|")) {
            cleaned = cleaned.substring(3);
        }
        String[] parts = cleaned.split("[,;\\s]+");
        if (parts.length < 64) {
            return null;
        }
        double[] parsed = new double[parts.length];
        try {
            for (int i = 0; i < parts.length; i++) {
                parsed[i] = Double.parseDouble(parts[i].trim());
            }
        } catch (NumberFormatException e) {
            return null;
        }
        return parsed;
    }

    public FaceMatch findBestMatch(double[] probeVector, List<User> candidates) {
        if (probeVector == null || candidates == null || candidates.isEmpty()) {
            return null;
        }

        User bestUser = null;
        double bestScore = -1.0;

        for (User candidate : candidates) {
            double[] candidateVector = vectorFromString(candidate.getFaceVector());
            if (candidateVector == null) {
                continue;
            }
            double score = cosineSimilarity(probeVector, candidateVector);
            if (score > bestScore) {
                bestScore = score;
                bestUser = candidate;
            }
        }

        return bestUser == null ? null : new FaceMatch(bestUser, bestScore);
    }

    public double cosineSimilarity(double[] left, double[] right) {
        if (left == null || right == null || left.length != right.length) {
            return -1.0;
        }

        double dot = 0.0;
        double normA = 0.0;
        double normB = 0.0;
        for (int i = 0; i < left.length; i++) {
            dot += left[i] * right[i];
            normA += left[i] * left[i];
            normB += right[i] * right[i];
        }

        if (normA == 0.0 || normB == 0.0) {
            return -1.0;
        }
        return dot / (Math.sqrt(normA) * Math.sqrt(normB));
    }

    public double computeMovementScore(List<Point> centers) {
        if (centers == null || centers.size() < 2) {
            return 0.0;
        }
        double score = 0.0;
        for (int i = 1; i < centers.size(); i++) {
            Point p1 = centers.get(i - 1);
            Point p2 = centers.get(i);
            double dx = p2.x - p1.x;
            double dy = p2.y - p1.y;
            score += Math.sqrt((dx * dx) + (dy * dy));
        }
        return score;
    }

    public double computeFrameDifference(Mat currentFaceGray, Mat previousFaceGray) {
        if (currentFaceGray == null || previousFaceGray == null
                || currentFaceGray.empty() || previousFaceGray.empty()
                || currentFaceGray.rows() != previousFaceGray.rows()
                || currentFaceGray.cols() != previousFaceGray.cols()) {
            return 0.0;
        }
        Mat diff = new Mat();
        Core.absdiff(currentFaceGray, previousFaceGray, diff);
        Scalar mean = Core.mean(diff);
        return mean.val[0];
    }

    public boolean isLikelyLive(double movementScore, double averageFrameDiff) {
        return movementScore >= MOVEMENT_THRESHOLD && averageFrameDiff >= FRAME_DIFF_THRESHOLD;
    }

    public boolean isFaceQualityAcceptable(Mat frame, Rect faceRect) {
        if (frame == null || frame.empty() || faceRect == null) {
            return false;
        }
        double sharpness = computeSharpness(frame, faceRect);
        double brightness = computeBrightness(frame, faceRect);
        double coverage = computeCoverageRatio(frame, faceRect);
        return sharpness >= 30.0 && brightness >= 50.0 && brightness <= 210.0 && coverage >= 0.07;
    }

    public double computeSharpness(Mat frame, Rect faceRect) {
        Mat faceGray = extractGrayFace(frame, faceRect);
        if (faceGray.empty()) {
            return 0.0;
        }
        Mat laplacian = new Mat();
        Imgproc.Laplacian(faceGray, laplacian, CvType.CV_64F);
        MatOfDouble mean = new MatOfDouble();
        MatOfDouble stddev = new MatOfDouble();
        Core.meanStdDev(laplacian, mean, stddev);
        double sigma = stddev.toArray().length > 0 ? stddev.toArray()[0] : 0.0;
        return sigma * sigma;
    }

    public double computeBrightness(Mat frame, Rect faceRect) {
        Mat faceGray = extractGrayFace(frame, faceRect);
        if (faceGray.empty()) {
            return 0.0;
        }
        return Core.mean(faceGray).val[0];
    }

    public double computeCoverageRatio(Mat frame, Rect faceRect) {
        if (frame == null || frame.empty() || faceRect == null) {
            return 0.0;
        }
        double frameArea = (double) frame.width() * frame.height();
        if (frameArea <= 0.0) {
            return 0.0;
        }
        return faceRect.area() / frameArea;
    }

    public double[] averageVectors(List<double[]> vectors) {
        if (vectors == null || vectors.isEmpty()) {
            return null;
        }

        List<double[]> valid = new ArrayList<>();
        int expectedLength = -1;
        for (double[] vector : vectors) {
            if (vector != null && vector.length > 0) {
                expectedLength = vector.length;
                break;
            }
        }
        if (expectedLength <= 0) {
            return null;
        }
        for (double[] vector : vectors) {
            if (vector != null && vector.length == expectedLength) {
                valid.add(vector);
            }
        }
        if (valid.isEmpty()) {
            return null;
        }

        double[] avg = new double[expectedLength];
        for (double[] vector : valid) {
            for (int i = 0; i < expectedLength; i++) {
                avg[i] += vector[i];
            }
        }
        for (int i = 0; i < expectedLength; i++) {
            avg[i] = avg[i] / valid.size();
        }
        normalizeInPlace(avg);
        return avg;
    }

    public Image matToImage(Mat frame) {
        if (frame == null || frame.empty()) {
            return null;
        }
        MatOfByte buffer = new MatOfByte();
        if (!Imgcodecs.imencode(".png", frame, buffer)) {
            return null;
        }
        return new Image(new ByteArrayInputStream(buffer.toArray()));
    }

    public Mat extractGrayFace(Mat frame, Rect faceRect) {
        if (frame == null || frame.empty() || faceRect == null) {
            return new Mat();
        }
        Rect safeRect = keepRectInsideFrame(faceRect, frame.width(), frame.height());
        Mat gray = toGray(frame);
        Mat face = new Mat(gray, safeRect);
        Mat resized = new Mat();
        Imgproc.resize(face, resized, new Size(FACE_SIDE, FACE_SIDE));
        return resized;
    }

    private Mat toGray(Mat frame) {
        if (frame.channels() == 1) {
            return frame;
        }
        Mat gray = new Mat();
        Imgproc.cvtColor(frame, gray, Imgproc.COLOR_BGR2GRAY);
        Imgproc.equalizeHist(gray, gray);
        return gray;
    }

    private Rect keepRectInsideFrame(Rect rect, int frameWidth, int frameHeight) {
        int x = Math.max(0, rect.x);
        int y = Math.max(0, rect.y);
        int width = Math.min(rect.width, frameWidth - x);
        int height = Math.min(rect.height, frameHeight - y);
        return new Rect(x, y, Math.max(1, width), Math.max(1, height));
    }

    private void normalizeInPlace(double[] vector) {
        double norm = 0.0;
        for (double value : vector) {
            norm += value * value;
        }
        norm = Math.sqrt(norm);
        if (norm == 0.0) {
            return;
        }
        for (int i = 0; i < vector.length; i++) {
            vector[i] = vector[i] / norm;
        }
    }

    private static final class MeshPoint {
        private final Point point;
        private final double depth;

        private MeshPoint(Point point, double depth) {
            this.point = point;
            this.depth = depth;
        }
    }

    private Scalar meshLineColor(double depth) {
        double clampedDepth = Math.max(-0.10, Math.min(0.20, depth));
        double normalized = (clampedDepth + 0.10) / 0.30;
        double intensity = 170.0 + (normalized * 85.0);
        return new Scalar(intensity, intensity, intensity);
    }
}
