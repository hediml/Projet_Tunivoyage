package services;

import org.json.JSONArray;
import org.json.JSONObject;
import utils.ConfigReader;

import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.Scanner;

/**
 * Dedicated service for AI-powered Sentiment Analysis.
 * Uses Groq (LLAMA) as primary engine and Gemini as fallback.
 */
public class SentimentApiService {

    private static final String GROQ_URL = "https://api.groq.com/openai/v1/chat/completions";
    private static final String GEMINI_BASE_URL = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=";

    private static final String SYSTEM_PROMPT = "Tu es un expert en analyse de sentiments. Analyse le texte fourni symentiquement et réponds UNIQUEMENT avec l'un des mots suivants : "
            +
            "joy, sadness, anger, fear, neutral. Ne donne aucune explication, juste le mot exact.";

    /**
     * Analyzes sentiment using the best available API.
     *
     * @param text The text to analyze.
     * @return One of: joy, sadness, anger, fear, neutral.
     */
    public String analyzeSentiment(String text) {
        if (text == null || text.trim().isEmpty()) {
            return "neutral";
        }

        // 1. Try Groq
        String groqResult = callGroq(text);
        if (groqResult != null)
            return groqResult;

        // 2. Fallback to Gemini
        String geminiResult = callGemini(text);
        if (geminiResult != null)
            return geminiResult;

        return "neutral"; // Final fallback
    }

    private String callGroq(String text) {
        ConfigReader config = ConfigReader.getInstance();
        if (!config.isGroqConfigured())
            return null;

        try {
            JSONObject body = new JSONObject();
            body.put("model", config.getGroqModel());
            body.put("temperature", 0.1); // Low temp for classification
            body.put("max_tokens", 10);

            JSONArray messages = new JSONArray();
            messages.put(new JSONObject().put("role", "system").put("content", SYSTEM_PROMPT));
            messages.put(new JSONObject().put("role", "user").put("content", "Texte: " + text));
            body.put("messages", messages);

            URL url = new URL(GROQ_URL);
            HttpURLConnection conn = (HttpURLConnection) url.openConnection();
            conn.setRequestMethod("POST");
            conn.setRequestProperty("Content-Type", "application/json");
            conn.setRequestProperty("Authorization", "Bearer " + config.getGroqApiKey());
            conn.setDoOutput(true);
            conn.setConnectTimeout(10000);
            conn.setReadTimeout(15000);

            try (OutputStream os = conn.getOutputStream()) {
                os.write(body.toString().getBytes(StandardCharsets.UTF_8));
            }

            if (conn.getResponseCode() == 200) {
                try (Scanner s = new Scanner(conn.getInputStream(), StandardCharsets.UTF_8.toString())) {
                    String resp = s.useDelimiter("\\A").next();
                    JSONObject json = new JSONObject(resp);
                    String content = json.getJSONArray("choices").getJSONObject(0)
                            .getJSONObject("message").getString("content").trim().toLowerCase();
                    return validateCategory(content);
                }
            }
        } catch (Exception e) {
            System.err.println("SentimentAPI (Groq): " + e.getMessage());
        }
        return null;
    }

    private String callGemini(String text) {
        ConfigReader config = ConfigReader.getInstance();
        if (!config.isGeminiConfigured())
            return null;

        try {
            String apiUrl = GEMINI_BASE_URL + config.getGeminiApiKey();
            JSONObject body = new JSONObject();
            JSONArray contents = new JSONArray();
            JSONObject part = new JSONObject().put("text", SYSTEM_PROMPT + "\n\nTexte à analyser: " + text);
            contents.put(new JSONObject().put("parts", new JSONArray().put(part)));
            body.put("contents", contents);

            JSONObject genConfig = new JSONObject();
            genConfig.put("temperature", 0.1);
            genConfig.put("maxOutputTokens", 10);
            body.put("generationConfig", genConfig);

            URL url = new URL(apiUrl);
            HttpURLConnection conn = (HttpURLConnection) url.openConnection();
            conn.setRequestMethod("POST");
            conn.setRequestProperty("Content-Type", "application/json");
            conn.setDoOutput(true);

            try (OutputStream os = conn.getOutputStream()) {
                os.write(body.toString().getBytes(StandardCharsets.UTF_8));
            }

            if (conn.getResponseCode() == 200) {
                try (Scanner s = new Scanner(conn.getInputStream(), StandardCharsets.UTF_8.toString())) {
                    String resp = s.useDelimiter("\\A").next();
                    JSONObject json = new JSONObject(resp);
                    String content = json.getJSONArray("candidates").getJSONObject(0)
                            .getJSONObject("content").getJSONArray("parts")
                            .getJSONObject(0).getString("text").trim().toLowerCase();
                    return validateCategory(content);
                }
            }
        } catch (Exception e) {
            System.err.println("SentimentAPI (Gemini): " + e.getMessage());
        }
        return null;
    }

    private String validateCategory(String content) {
        if (content.contains("joy"))
            return "joy";
        if (content.contains("sadness") || content.contains("sad"))
            return "sadness";
        if (content.contains("anger") || content.contains("angry"))
            return "anger";
        if (content.contains("fear") || content.contains("scared"))
            return "fear";
        return "neutral";
    }
}
