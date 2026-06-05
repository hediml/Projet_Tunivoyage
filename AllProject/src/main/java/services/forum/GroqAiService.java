package services.forum;

import org.json.JSONArray;
import org.json.JSONObject;
import utils.ConfigReader;

import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.ArrayList;
import java.util.List;
import java.util.Scanner;

/**
 * Service IA utilisant UNIQUEMENT les APIs Groq et Gemini.
 * Pas de mode offline - retourne null si les APIs échouent.
 */
public class GroqAiService {

    private static final String GROQ_URL = "https://api.groq.com/openai/v1/chat/completions";
    private static final String GEMINI_BASE_URL = "https://generativelanguage.googleapis.com/";
    private static final String MOONSHOT_URL = "https://api.moonshot.cn/v1/chat/completions";

    private static final String[] GEMINI_MODELS = {
            "gemini-1.5-flash",
            "gemini-1.5-pro",
            "gemini-2.0-flash",
            "gemini-2.0-flash-lite"
    };

    private static final String[] GROQ_MODELS = {
            "llama-3.3-70b-versatile",
            "llama-3.1-8b-instant",
            "mixtral-8x7b-32768"
    };

    // ============================================================
    // FONCTIONNALITÉS PUBLIQUES
    // ============================================================

    /**
     * Chatbot spécialisé Tunisie (Utilise Kimi/Moonshot AI)
     */
    public String askChatbot(String userQuery) {
        if (userQuery == null || userQuery.trim().isEmpty())
            return null;

        String systemPrompt = "You are the TuniVoyage AI Assistant. "
                + "You excel at helping users with information about Tunisia (history, culture, tourism, food, geography). "
                + "STRICT RULE: Only answer questions related to TUNISIA. "
                + "If a user asks about anything else (other countries, general coding, math, etc.), "
                + "politely decline and explain that you are a specialist for Tunisia travel and culture. "
                + "Reply in the same language as the user query (French, English, or Arabic).";

        // 1. Try Kimi (Moonshot) as requested
        String response = callMoonshotApi(systemPrompt, userQuery);

        // 2. Fallback to common AI core (Groq/Gemini) if Kimi fails
        if (response == null) {
            String fullPrompt = "SYSTEM: " + systemPrompt + "\nUSER: " + userQuery;
            response = callAI(fullPrompt, 1000, 0.3);
        }

        return response;
    }

    /**
     * Traduit un texte dans la langue cible
     * Retourne null si les APIs échouent
     */
    public String translateText(String text, String targetLanguage) {
        if (text == null || text.trim().isEmpty())
            return null;

        String prompt = "Translate the following text into " + targetLanguage + ". "
                + "Detect the source language automatically. "
                + "Return ONLY the translated text, nothing else.\n\n"
                + "Text: " + text;

        return callAI(prompt, 500, 0.3);
    }

    /**
     * Corrige l'orthographe et la grammaire
     * Retourne null si les APIs échouent
     */
    public String correctText(String text) {
        if (text == null || text.trim().isEmpty())
            return null;

        String prompt = "You are a professional editor. Fix all spelling, grammar, "
                + "and punctuation errors in the following text. "
                + "Return ONLY the corrected version. "
                + "If the text is already perfect, return it exactly.\n\n"
                + "Text to correct: " + text;

        return callAI(prompt, 1000, 0.4);
    }

    /**
     * Génère 3 suggestions de réponses intelligentes
     * Retourne liste vide si les APIs échouent
     */
    public List<String> generateSmartReplies(String conversationHistory) {
        String prompt = "You are a participant in a chat conversation. "
                + "Based on this conversation:\n" + conversationHistory + "\n\n"
                + "Suggest exactly 3 short, natural replies a HUMAN would send. "
                + "Detect the conversation language and reply in the SAME language. "
                + "Each suggestion must be 1-2 sentences maximum. "
                + "Format:\n1. reply1\n2. reply2\n3. reply3\n"
                + "No extra text, no introductions.";

        String response = callAI(prompt, 200, 0.7);
        return parseSmartReplies(response);
    }

    // ============================================================
    // MOTEUR DE SÉLECTION D'API
    // ============================================================

    /**
     * Appelle Groq d'abord, puis Gemini si Groq échoue
     * Retourne null si les deux échouent
     */
    private String callAI(String prompt, int maxTokens, double temperature) {
        // 1. Essayer Groq
        String groqResult = callGroqApi(prompt, maxTokens, temperature);
        if (groqResult != null) {
            System.out.println("✅ AI: Groq response successful");
            return groqResult;
        }

        // 2. Fallback Gemini
        String geminiResult = callGeminiApi(prompt, maxTokens, temperature);
        if (geminiResult != null) {
            System.out.println("✅ AI: Gemini fallback successful");
            return geminiResult;
        }

        System.err.println("❌ AI: Both Groq and Gemini failed");
        return null;
    }

    private String callGroqApi(String prompt, int maxTokens, double temperature) {
        ConfigReader config = ConfigReader.getInstance();
        String apiKey = config.getGroqApiKey();

        if (!isValidKey(apiKey)) {
            System.err.println("Groq: No valid API key configured");
            return null;
        }

        java.util.LinkedHashSet<String> models = new java.util.LinkedHashSet<>();
        models.add(config.getGroqModel());
        for (String fallbackModel : GROQ_MODELS) {
            models.add(fallbackModel);
        }

        for (String model : models) {
            try {
                JSONObject body = new JSONObject();
                body.put("model", model);
                body.put("temperature", temperature);
                body.put("max_tokens", maxTokens);

                JSONArray messages = new JSONArray();
                messages.put(new JSONObject()
                        .put("role", "user")
                        .put("content", prompt));
                body.put("messages", messages);

                HttpURLConnection conn = createConnection(GROQ_URL);
                conn.setRequestProperty("Authorization", "Bearer " + apiKey);
                sendBody(conn, body);

                int code = conn.getResponseCode();
                if (code != 200) {
                    System.err.println("Groq (" + model + "): HTTP " + code + " - " + readError(conn));
                    continue;
                }

                String response = readResponse(conn);
                return extractGroqContent(response);
            } catch (Exception e) {
                System.err.println("Groq error (" + model + "): " + e.getMessage());
            }
        }
        return null;
    }

    public String callMoonshotApi(String systemPrompt, String userPrompt) {
        ConfigReader config = ConfigReader.getInstance();
        String apiKey = config.getMoonshotApiKey();

        if (!isValidKey(apiKey)) {
            System.err.println("Moonshot: No valid API key configured");
            return null;
        }

        try {
            JSONObject body = new JSONObject();
            body.put("model", "moonshot-v1-8k");
            body.put("temperature", 0.3);
            body.put("max_tokens", 1000);

            JSONArray messages = new JSONArray();
            messages.put(new JSONObject().put("role", "system").put("content", systemPrompt));
            messages.put(new JSONObject().put("role", "user").put("content", userPrompt));
            body.put("messages", messages);

            // Try .cn first, then .com if needed
            HttpURLConnection conn;
            try {
                conn = createConnection(MOONSHOT_URL);
                conn.setRequestProperty("Authorization", "Bearer " + apiKey);
                sendBody(conn, body);
            } catch (Exception e) {
                String altUrl = MOONSHOT_URL.replace(".cn", ".com");
                conn = createConnection(altUrl);
                conn.setRequestProperty("Authorization", "Bearer " + apiKey);
                sendBody(conn, body);
            }

            int code = conn.getResponseCode();
            if (code != 200) {
                System.err.println("Moonshot: HTTP " + code + " - " + readError(conn));
                return null;
            }

            String response = readResponse(conn);
            return extractMoonshotContent(response);

        } catch (Exception e) {
            System.err.println("Moonshot error: " + e.getMessage());
            return null;
        }
    }

    private String extractMoonshotContent(String json) {
        return extractGroqContent(json); // Same OpenAI format
    }

    private String callGeminiApi(String prompt, int maxTokens, double temperature) {
        ConfigReader config = ConfigReader.getInstance();
        String apiKey = config.getGeminiApiKey();

        if (!isValidKey(apiKey)) {
            System.err.println("Gemini: No valid API key configured");
            return null;
        }

        for (String version : new String[] { "v1beta", "v1" }) {
            for (String model : GEMINI_MODELS) {
                try {
                    String url = GEMINI_BASE_URL + version + "/models/" +
                            model + ":generateContent?key=" + apiKey;

                    JSONObject body = buildGeminiRequest(prompt, maxTokens, temperature);
                    HttpURLConnection conn = createConnection(url);
                    sendBody(conn, body);

                    int code = conn.getResponseCode();
                    if (code == 200) {
                        String response = readResponse(conn);
                        return extractGeminiContent(response);
                    }

                    System.err.println("Gemini " + model + ": HTTP " + code);

                } catch (Exception e) {
                    System.err.println("Gemini " + model + " failed: " + e.getMessage());
                }
            }
        }

        return null;
    }

    // ============================================================
    // MÉTHODES UTILITAIRES
    // ============================================================

    private HttpURLConnection createConnection(String url) throws Exception {
        HttpURLConnection conn = (HttpURLConnection) new URL(url).openConnection();
        conn.setRequestMethod("POST");
        conn.setRequestProperty("Content-Type", "application/json");
        conn.setDoOutput(true);
        conn.setConnectTimeout(10000);
        conn.setReadTimeout(15000);
        return conn;
    }

    private void sendBody(HttpURLConnection conn, JSONObject body) throws Exception {
        try (OutputStream os = conn.getOutputStream()) {
            os.write(body.toString().getBytes(StandardCharsets.UTF_8));
        }
    }

    private String readResponse(HttpURLConnection conn) throws Exception {
        try (Scanner s = new Scanner(conn.getInputStream(), StandardCharsets.UTF_8)) {
            return s.useDelimiter("\\A").next();
        }
    }

    private String readError(HttpURLConnection conn) {
        try {
            if (conn.getErrorStream() != null) {
                try (Scanner s = new Scanner(conn.getErrorStream(), StandardCharsets.UTF_8)) {
                    return s.useDelimiter("\\A").next();
                }
            }
        } catch (Exception ignored) {
        }
        return "";
    }

    private JSONObject buildGeminiRequest(String prompt, int maxTokens, double temp) {
        JSONObject body = new JSONObject();
        JSONArray contents = new JSONArray();
        JSONObject content = new JSONObject();
        JSONArray parts = new JSONArray();
        parts.put(new JSONObject().put("text", prompt));
        content.put("parts", parts);
        contents.put(content);
        body.put("contents", contents);

        JSONObject config = new JSONObject();
        config.put("maxOutputTokens", maxTokens);
        config.put("temperature", temp);
        body.put("generationConfig", config);

        return body;
    }

    private String extractGroqContent(String json) {
        JSONObject obj = new JSONObject(json);
        return obj.getJSONArray("choices")
                .getJSONObject(0)
                .getJSONObject("message")
                .getString("content")
                .trim();
    }

    private String extractGeminiContent(String json) {
        JSONObject obj = new JSONObject(json);
        return obj.getJSONArray("candidates")
                .getJSONObject(0)
                .getJSONObject("content")
                .getJSONArray("parts")
                .getJSONObject(0)
                .getString("text")
                .trim();
    }

    private List<String> parseSmartReplies(String response) {
        List<String> replies = new ArrayList<>();
        if (response == null)
            return replies;

        for (String line : response.split("\n")) {
            String cleaned = line.replaceAll("^[\\*\\s]*\\d+[.)]\\s*", "")
                    .replaceAll("\\*\\*", "")
                    .trim();
            if (!cleaned.isEmpty() && cleaned.length() >= 5) {
                replies.add(cleaned);
            }
            if (replies.size() >= 3)
                break;
        }
        return replies;
    }

    private boolean isValidKey(String key) {
        return key != null && !key.isEmpty() && !key.contains("YOUR_KEY");
    }

    public boolean isConfigured() {
        ConfigReader c = ConfigReader.getInstance();
        return isValidKey(c.getGroqApiKey()) || isValidKey(c.getGeminiApiKey()) || isValidKey(c.getMoonshotApiKey());
    }
}
