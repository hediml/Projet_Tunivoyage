package utils;

import java.io.FileInputStream;
import java.io.IOException;
import java.io.InputStream;
import java.nio.file.Path;
import java.util.Properties;

public class ConfigReader {

    private static ConfigReader instance;
    private final Properties properties;

    private static final String EXTERNAL_CONFIG = "config/application.properties";
    private static final String[] INTERNAL_CONFIGS = {
            "/config.properties",
            "/config/config.properties"
    };

    private ConfigReader() {
        properties = new Properties();
        loadExternalConfig();
        loadInternalConfig();
    }

    public static ConfigReader getInstance() {
        if (instance == null) {
            instance = new ConfigReader();
        }
        return instance;
    }

    private void loadExternalConfig() {
        Path path = AppConfig.findFirstExistingPath(EXTERNAL_CONFIG, "AllProject/" + EXTERNAL_CONFIG);
        if (path != null) {
            try (FileInputStream fis = new FileInputStream(path.toFile())) {
                properties.load(fis);
                System.out.println("Config externe chargee: " + path);
            } catch (IOException e) {
                System.err.println("Erreur lors du chargement de " + path + ": " + e.getMessage());
            }
        } else {
            System.out.println("Pas de config externe trouvee (" + EXTERNAL_CONFIG + "), utilisation config interne");
        }
    }

    private void loadInternalConfig() {
        for (String internalConfig : INTERNAL_CONFIGS) {
            try (InputStream is = getClass().getResourceAsStream(internalConfig)) {
                if (is != null) {
                    Properties internalProps = new Properties();
                    internalProps.load(is);
                    internalProps.forEach((k, v) -> {
                        if (!properties.containsKey(k)) {
                            properties.put(k, v);
                        }
                    });
                    System.out.println("Config interne chargee: " + internalConfig);
                    return;
                }
            } catch (IOException e) {
                System.err.println("Erreur config interne (" + internalConfig + "): " + e.getMessage());
            }
        }
        System.out.println("Aucune config interne trouvee");
    }

    public String getProperty(String key) {
        return properties.getProperty(key);
    }

    public String getProperty(String key, String defaultValue) {
        return properties.getProperty(key, defaultValue);
    }

    private String sanitize(String value) {
        return value == null ? "" : value.trim();
    }

    private String getEnvOrProperty(String envKey, String propKey) {
        String envValue = sanitize(System.getenv(envKey));
        if (!envValue.isEmpty()) {
            return envValue;
        }
        return sanitize(getProperty(propKey, ""));
    }

    public String getTextEnhancementApiKey() {
        String key = sanitize(getProperty("groq.text.api.key"));
        if (key.isEmpty() || key.contains("votre_cle")) {
            key = getGroqApiKey();
        }
        return key;
    }

    public String getSmartReplyApiKey() {
        String key = sanitize(getProperty("groq.reply.api.key"));
        if (key.isEmpty() || key.contains("votre_cle")) {
            key = getGroqApiKey();
        }
        return key;
    }

    public String getTextEnhancementModel() {
        return sanitize(getProperty("groq.text.model", "llama-3.3-70b-versatile"));
    }

    public String getSmartReplyModel() {
        return sanitize(getProperty("groq.reply.model", "llama-3.3-70b-versatile"));
    }

    public int getGrokMaxTokens() {
        try {
            return Integer.parseInt(getProperty("groq.max.tokens", "150"));
        } catch (NumberFormatException e) {
            return 150;
        }
    }

    public double getGrokTemperature() {
        try {
            return Double.parseDouble(getProperty("groq.temperature", "0.3"));
        } catch (NumberFormatException e) {
            return 0.3;
        }
    }

    public String getGeminiApiKey() {
        return getEnvOrProperty("GEMINI_API_KEY", "gemini.api.key");
    }

    public boolean isGeminiConfigured() {
        String key = getGeminiApiKey();
        return key != null && !key.isEmpty() && !key.contains("YOUR_KEY");
    }

    public String getGroqApiKey() {
        return getEnvOrProperty("GROQ_API_KEY", "groq.api.key");
    }

    public String getGroqModel() {
        String model = sanitize(getProperty("groq.model", "llama-3.3-70b-versatile"));
        return model.isEmpty() ? "llama-3.3-70b-versatile" : model;
    }

    public boolean isGroqConfigured() {
        String key = getGroqApiKey();
        return key != null && !key.isEmpty() && !key.contains("YOUR_KEY");
    }

    public String getMoonshotApiKey() {
        return getEnvOrProperty("MOONSHOT_API_KEY", "moonshot.api.key");
    }

    public boolean isTextEnhancementConfigured() {
        String key = getTextEnhancementApiKey();
        return key != null && !key.isEmpty() && !key.contains("votre_cle");
    }

    public boolean isSmartReplyConfigured() {
        String key = getSmartReplyApiKey();
        return key != null && !key.isEmpty() && !key.contains("votre_cle");
    }

    public void printConfigStatus() {
        System.out.println("=== Configuration IA ===");
        System.out.println("Text Enhancement: " + (isTextEnhancementConfigured() ? "OK" : "KO"));
        System.out.println("Smart Replies: " + (isSmartReplyConfigured() ? "OK" : "KO"));
        System.out.println("Groq: " + (isGroqConfigured() ? "OK" : "KO"));
        System.out.println("Gemini: " + (isGeminiConfigured() ? "OK" : "KO"));
        System.out.println("========================");
    }
}
