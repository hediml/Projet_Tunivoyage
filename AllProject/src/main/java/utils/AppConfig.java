package utils;

import java.io.IOException;
import java.io.InputStream;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.util.Properties;

public final class AppConfig {
    private static final String EXTERNAL_CONFIG = "config/application.properties";
    private static final String[] INTERNAL_CONFIGS = { "config.properties", "config/config.properties" };
    private static final Properties PROPS = new Properties();

    static {
        loadExternalConfig();
        loadInternalConfig();
    }

    private AppConfig() {
    }

    private static void loadExternalConfig() {
        Path configPath = findFirstExistingPath(EXTERNAL_CONFIG, "AllProject/" + EXTERNAL_CONFIG);
        if (configPath == null) {
            return;
        }

        try (InputStream in = Files.newInputStream(configPath)) {
            PROPS.load(in);
        } catch (IOException ignored) {
            // Fallback sur config interne et variables d'environnement.
        }
    }

    private static void loadInternalConfig() {
        for (String configName : INTERNAL_CONFIGS) {
            try (InputStream in = AppConfig.class.getClassLoader().getResourceAsStream(configName)) {
                if (in == null) {
                    continue;
                }

                Properties internalProps = new Properties();
                internalProps.load(in);
                internalProps.forEach((key, value) -> PROPS.putIfAbsent(key, value));
            } catch (IOException ignored) {
                // Fallback sur variables d'environnement.
            }
        }
    }

    public static String get(String key, String defaultValue) {
        String env = System.getenv(key.toUpperCase().replace('.', '_'));
        if (env != null && !env.trim().isEmpty()) {
            return env.trim();
        }

        String value = PROPS.getProperty(key);
        if (value == null || value.trim().isEmpty()) {
            return defaultValue;
        }
        return value.trim();
    }

    public static Path getAppBaseDir() {
        String jpackageAppPath = System.getProperty("jpackage.app-path");
        if (jpackageAppPath != null && !jpackageAppPath.trim().isEmpty()) {
            Path appPath = Paths.get(jpackageAppPath).toAbsolutePath().normalize();
            Path parent = appPath.getParent();
            if (parent != null) {
                return parent;
            }
        }

        return Paths.get("").toAbsolutePath().normalize();
    }

    public static Path resolvePath(String pathValue) {
        Path path = Paths.get(pathValue);
        if (!path.isAbsolute()) {
            path = getAppBaseDir().resolve(path);
        }
        return path.normalize();
    }

    public static Path findFirstExistingPath(String... candidates) {
        String explicitConfig = firstNonBlank(
                System.getProperty("tunivoyage.config"),
                System.getenv("TUNIVOYAGE_CONFIG"));
        if (explicitConfig != null) {
            Path explicitPath = resolvePath(explicitConfig);
            if (Files.exists(explicitPath)) {
                return explicitPath;
            }
        }

        for (String candidate : candidates) {
            Path path = resolvePath(candidate);
            if (Files.exists(path)) {
                return path;
            }
        }
        return null;
    }

    private static String firstNonBlank(String... values) {
        for (String value : values) {
            if (value != null && !value.trim().isEmpty()) {
                return value.trim();
            }
        }
        return null;
    }
}
