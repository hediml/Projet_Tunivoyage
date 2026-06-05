package services.ai;

import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import utils.AppConfig;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.util.Optional;

public class GroqAiService {
    private static final String API_URL = "https://api.groq.com/openai/v1/chat/completions";
    private static final String MODEL = "llama-3.3-70b-versatile";
    private final String apiKey;

    public GroqAiService() {
        this.apiKey = AppConfig.get("groq.api.key", "");
    }

    public boolean isConfigured() {
        return apiKey != null && !apiKey.trim().isEmpty() && !apiKey.startsWith("gsk_REMPLACE_MOI");
    }

    public Optional<String> getCulturalInfo(String destinationName, String region, String ville) {
        if (!isConfigured()) {
            return Optional.empty();
        }

        String prompt = String.format(
                "Tu es un guide culturel expert pour TuniVoyage. Rédige un court paragraphe (3-4 phrases) sur l'histoire, la culture ou les traditions de la destination suivante en Tunisie : Nom: %s, Ville: %s, Région: %s. Sois précis, informatif et passionnant. Ne retourne QUE le texte du paragraphe.",
                destinationName, ville, region);

        HttpURLConnection conn = null;
        try {
            JsonObject requestBody = new JsonObject();
            requestBody.addProperty("model", MODEL);
            requestBody.addProperty("temperature", 0.6);
            requestBody.addProperty("max_tokens", 400);

            JsonArray messages = new JsonArray();
            JsonObject systemMsg = new JsonObject();
            systemMsg.addProperty("role", "system");
            systemMsg.addProperty("content", "Tu es un guide culturel tunisien expert.");
            messages.add(systemMsg);

            JsonObject userMsg = new JsonObject();
            userMsg.addProperty("role", "user");
            userMsg.addProperty("content", prompt);
            messages.add(userMsg);

            requestBody.add("messages", messages);

            conn = (HttpURLConnection) new URL(API_URL).openConnection();
            conn.setConnectTimeout(15000);
            conn.setReadTimeout(15000);
            conn.setRequestMethod("POST");
            conn.setDoOutput(true);
            conn.setRequestProperty("Authorization", "Bearer " + apiKey);
            conn.setRequestProperty("Content-Type", "application/json");

            byte[] payload = requestBody.toString().getBytes("UTF-8");
            OutputStream os = conn.getOutputStream();
            try {
                os.write(payload);
            } finally {
                os.close();
            }

            if (conn.getResponseCode() != 200) {
                return Optional.empty();
            }

            StringBuilder body = new StringBuilder();
            BufferedReader reader = new BufferedReader(new InputStreamReader(conn.getInputStream(), "UTF-8"));
            try {
                String line;
                while ((line = reader.readLine()) != null) {
                    body.append(line);
                }
            } finally {
                reader.close();
            }

            JsonObject jsonResponse = JsonParser.parseString(body.toString()).getAsJsonObject();
            String content = jsonResponse.getAsJsonArray("choices")
                    .get(0).getAsJsonObject()
                    .getAsJsonObject("message")
                    .get("content").getAsString();

            return Optional.ofNullable(content);
        } catch (Exception e) {
            return Optional.empty();
        } finally {
            if (conn != null) {
                conn.disconnect();
            }
        }
    }
}
