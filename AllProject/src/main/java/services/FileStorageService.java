package services;

import utils.AppConfig;

import java.io.File;
import java.io.IOException;
import java.net.URI;
import java.net.URISyntaxException;
import java.nio.file.FileSystemNotFoundException;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.nio.file.StandardCopyOption;

public class FileStorageService {
    private static final String LEGACY_HTDOCS_PATH = "C:/xampp/htdocs/tunivoyage_uploads/";
    private static final String LEGACY_BASE_URL = "http://localhost/tunivoyage_uploads/";
    private static final Path STORAGE_ROOT = AppConfig.resolvePath(AppConfig.get("storage.root", "uploads"));
    private static final String BASE_URL = normalizeBaseUrl(AppConfig.get("storage.base.url", ""));

    public static final String POSTS_DIR = "posts/";
    public static final String MESSAGES_DIR = "messages/";
    public static final String PROFILES_DIR = "profiles/";
    public static final String DESTINATIONS_DIR = "destinations/";
    public static final String BOUTIQUE_DIR = "boutique/";
    public static final String RECLAMATIONS_DIR = "reclamations/";

    static {
        createDirectoryIfNotExists(STORAGE_ROOT);
        createDirectoryIfNotExists(resolveSubdirectory(POSTS_DIR));
        createDirectoryIfNotExists(resolveSubdirectory(MESSAGES_DIR));
        createDirectoryIfNotExists(resolveSubdirectory(PROFILES_DIR));
        createDirectoryIfNotExists(resolveSubdirectory(DESTINATIONS_DIR));
        createDirectoryIfNotExists(resolveSubdirectory(BOUTIQUE_DIR));
        createDirectoryIfNotExists(resolveSubdirectory(RECLAMATIONS_DIR));
    }

    private static String normalizeBaseUrl(String value) {
        if (value == null || value.trim().isEmpty()) {
            return "";
        }
        String trimmed = value.trim();
        return trimmed.endsWith("/") ? trimmed : trimmed + "/";
    }

    private static String normalizeSubdirectory(String subdirectory) {
        String normalized = subdirectory == null ? "" : subdirectory.trim().replace("\\", "/");
        while (normalized.startsWith("/")) {
            normalized = normalized.substring(1);
        }
        return normalized.endsWith("/") ? normalized : normalized + "/";
    }

    private static Path resolveSubdirectory(String subdirectory) {
        String normalized = normalizeSubdirectory(subdirectory);
        return STORAGE_ROOT.resolve(normalized.replace("/", File.separator)).normalize();
    }

    private static void createDirectoryIfNotExists(Path path) {
        try {
            Files.createDirectories(path);
        } catch (IOException e) {
            System.err.println("Impossible de creer le dossier " + path + ": " + e.getMessage());
        }
    }

    private static String buildStoredReference(Path destination, String subdirectory) {
        String filename = destination.getFileName().toString();
        String sub = normalizeSubdirectory(subdirectory);
        
        // Return reference starting with '/uploads/' for standard resolution
        return "/uploads/" + sub + filename;
    }

    public static String storeFile(File sourceFile, String subdirectory) throws IOException {
        if (sourceFile == null || !sourceFile.exists()) {
            throw new IOException("Fichier source invalide");
        }

        String originalName = sourceFile.getName();
        String uniqueName = System.currentTimeMillis() + "_" + sanitizeFileName(originalName);
        Path targetDirectory = resolveSubdirectory(subdirectory);
        createDirectoryIfNotExists(targetDirectory);
        Path destination = targetDirectory.resolve(uniqueName);

        Files.copy(sourceFile.toPath(), destination, StandardCopyOption.REPLACE_EXISTING);

        String fileReference = buildStoredReference(destination, subdirectory);
        System.out.println("Fichier stocke: " + fileReference);
        return fileReference;
    }

    public static String storeFile(String sourcePath, String subdirectory) throws IOException {
        return storeFile(new File(sourcePath), subdirectory);
    }

    public static boolean deleteFile(String fileReference) {
        try {
            Path filePath = resolveStoredPath(fileReference);
            if (filePath == null || !Files.exists(filePath)) {
                return false;
            }

            Files.delete(filePath);
            System.out.println("Fichier supprime: " + filePath);
            return true;
        } catch (Exception e) {
            System.err.println("Erreur suppression fichier: " + e.getMessage());
            return false;
        }
    }

    public static boolean fileExists(String fileReference) {
        Path filePath = resolveStoredPath(fileReference);
        return filePath != null && Files.exists(filePath);
    }

    public static String urlToLocalPath(String fileReference) {
        Path filePath = resolveStoredPath(fileReference);
        return filePath != null ? filePath.toString() : null;
    }

    public static String toAccessibleUri(String fileReference) {
        if (fileReference == null || fileReference.trim().isEmpty()) {
            return null;
        }

        Path filePath = resolveStoredPath(fileReference);
        if (filePath != null && Files.exists(filePath)) {
            return filePath.toUri().toString();
        }

        String trimmed = fileReference.trim();
        if (trimmed.startsWith("http://") || trimmed.startsWith("https://") || trimmed.startsWith("file:")) {
            return trimmed;
        }

        Path directPath = AppConfig.resolvePath(trimmed);
        if (Files.exists(directPath)) {
            return directPath.toUri().toString();
        }

        return trimmed;
    }

    private static Path resolveStoredPath(String fileReference) {
        if (fileReference == null || fileReference.trim().isEmpty()) {
            return null;
        }

        String trimmed = fileReference.trim().replace("\\", "/");

        // 1. Check direct URL
        if (trimmed.startsWith("http://") || trimmed.startsWith("https://")) {
            return null; // Not a local path
        }

        // 2. Handle prefixes (uploads/ or tunivoyage_uploads/)
        // These are often stored in the DB as 'uploads/destinations/foo.jpg'
        if (trimmed.startsWith("uploads/")) {
            String relative = trimmed.substring("uploads/".length());
            Path p = STORAGE_ROOT.resolve(relative.replace("/", File.separator)).normalize();
            if (Files.exists(p)) return p;
        }
        
        if (trimmed.startsWith("tunivoyage_uploads/")) {
            String relative = trimmed.substring("tunivoyage_uploads/".length());
            Path p = Paths.get(LEGACY_HTDOCS_PATH).resolve(relative.replace("/", File.separator)).normalize();
            if (Files.exists(p)) return p;
        }

        // 3. Handle leading slash
        if (trimmed.startsWith("/")) {
            return resolveStoredPath(trimmed.substring(1));
        }

        // 4. Check in STORAGE_ROOT directly (without prefix)
        Path rootPath = STORAGE_ROOT.resolve(trimmed.replace("/", File.separator)).normalize();
        if (Files.exists(rootPath)) return rootPath;

        // 5. Search in subdirectories (if only filename is provided)
        String[] dirs = { DESTINATIONS_DIR, BOUTIQUE_DIR, RECLAMATIONS_DIR, POSTS_DIR, MESSAGES_DIR, PROFILES_DIR };
        for (String dir : dirs) {
            Path p = resolveSubdirectory(dir).resolve(trimmed.replace("/", File.separator)).normalize();
            if (Files.exists(p)) return p;
        }

        // 6. Legacy and explicit paths
        if (trimmed.startsWith(LEGACY_BASE_URL)) {
            String relative = trimmed.substring(LEGACY_BASE_URL.length());
            return Paths.get(LEGACY_HTDOCS_PATH).resolve(relative.replace("/", File.separator)).normalize();
        }

        if (trimmed.startsWith("file:")) {
            try { return Paths.get(new URI(trimmed)).normalize(); } catch (Exception e) { return null; }
        }

        try {
            Path explicitPath = Paths.get(trimmed);
            if (explicitPath.isAbsolute() && Files.exists(explicitPath)) return explicitPath.normalize();
        } catch (Exception ignored) {}

        return AppConfig.resolvePath(trimmed);
    }

    private static String sanitizeFileName(String filename) {
        return filename.replaceAll("[^a-zA-Z0-9.-]", "_");
    }

    public static String getBaseUrl() {
        return BASE_URL;
    }

    public static String getStorageRoot() {
        return STORAGE_ROOT.toString();
    }

    public static Path getStorageRootPath() {
        return STORAGE_ROOT;
    }
}
