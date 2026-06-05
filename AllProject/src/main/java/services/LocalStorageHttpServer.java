package services;

import com.sun.net.httpserver.Headers;
import com.sun.net.httpserver.HttpExchange;
import com.sun.net.httpserver.HttpHandler;
import com.sun.net.httpserver.HttpServer;
import utils.AppConfig;

import java.io.IOException;
import java.io.OutputStream;
import java.net.InetSocketAddress;
import java.nio.file.Files;
import java.nio.file.Path;
import java.util.concurrent.Executors;

public final class LocalStorageHttpServer {
    private static HttpServer server;

    private LocalStorageHttpServer() {
    }

    public static synchronized void startIfConfigured() {
        if (server != null) {
            return;
        }

        boolean enabled = Boolean.parseBoolean(AppConfig.get("storage.server.enabled", "true"));
        String baseUrl = AppConfig.get("storage.base.url", "");
        if (!enabled || baseUrl.trim().isEmpty()) {
            return;
        }

        String contextPath = AppConfig.get("storage.server.context", "/tunivoyage_uploads/");
        if (!contextPath.startsWith("/")) {
            contextPath = "/" + contextPath;
        }
        if (!contextPath.endsWith("/")) {
            contextPath += "/";
        }

        int port;
        try {
            port = Integer.parseInt(AppConfig.get("storage.server.port", "7878"));
        } catch (NumberFormatException e) {
            port = 7878;
        }

        String host = AppConfig.get("storage.server.host", "127.0.0.1");

        try {
            server = HttpServer.create(new InetSocketAddress(host, port), 0);
            server.createContext(contextPath, new StorageHandler(contextPath));
            server.setExecutor(Executors.newCachedThreadPool());
            server.start();
            System.out.println("Serveur fichiers local demarre sur " + host + ":" + port + contextPath);
        } catch (IOException e) {
            System.err.println("Impossible de demarrer le serveur local des fichiers: " + e.getMessage());
        }
    }

    private static final class StorageHandler implements HttpHandler {
        private final String contextPath;

        private StorageHandler(String contextPath) {
            this.contextPath = contextPath;
        }

        @Override
        public void handle(HttpExchange exchange) throws IOException {
            String method = exchange.getRequestMethod();
            if (!"GET".equalsIgnoreCase(method) && !"HEAD".equalsIgnoreCase(method)) {
                exchange.sendResponseHeaders(405, -1);
                exchange.close();
                return;
            }

            String requestPath = exchange.getRequestURI().getPath();
            if (!requestPath.startsWith(contextPath)) {
                exchange.sendResponseHeaders(404, -1);
                exchange.close();
                return;
            }

            String relativePath = requestPath.substring(contextPath.length());
            Path filePath = FileStorageService.getStorageRootPath().resolve(relativePath).normalize();
            if (!filePath.startsWith(FileStorageService.getStorageRootPath()) || !Files.exists(filePath)
                    || Files.isDirectory(filePath)) {
                exchange.sendResponseHeaders(404, -1);
                exchange.close();
                return;
            }

            Headers headers = exchange.getResponseHeaders();
            String contentType = Files.probeContentType(filePath);
            headers.set("Content-Type", contentType != null ? contentType : "application/octet-stream");
            headers.set("Cache-Control", "no-cache");

            long length = Files.size(filePath);
            if ("HEAD".equalsIgnoreCase(method)) {
                exchange.sendResponseHeaders(200, -1);
                exchange.close();
                return;
            }

            exchange.sendResponseHeaders(200, length);
            try (OutputStream os = exchange.getResponseBody()) {
                Files.copy(filePath, os);
            } finally {
                exchange.close();
            }
        }
    }
}
