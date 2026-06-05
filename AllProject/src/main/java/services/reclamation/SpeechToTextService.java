package services.reclamation;

import org.json.JSONObject;
import utils.ConfigReader;

import java.io.File;
import java.net.URI;
import java.net.http.HttpClient;
import java.net.http.HttpRequest;
import java.net.http.HttpResponse;
import java.nio.file.Files;
import java.time.Duration;

public class SpeechToTextService {

    private static final String DEFAULT_API_KEY = "d0142927b9cd4e9ca4ae9476adaba7b6";
    private static final String ASSEMBLY_AI_UPLOAD_URL = "https://api.assemblyai.com/v2/upload";
    private static final String ASSEMBLY_AI_TRANSCRIPT_URL = "https://api.assemblyai.com/v2/transcript";

    public static String transcribe(File audioFile) {
        if (audioFile == null || !audioFile.exists()) {
            return "Erreur : fichier audio introuvable.";
        }
        if (audioFile.length() < 2048) {
            return "Erreur : enregistrement trop court.";
        }

        String apiKey = resolveApiKey();
        if (apiKey.isEmpty()) {
            return "Erreur : cle API Speech-to-Text manquante.";
        }

        try {
            HttpClient client = HttpClient.newBuilder()
                    .connectTimeout(Duration.ofSeconds(20))
                    .build();

            String uploadUrl = uploadAudio(client, audioFile, apiKey);
            if (uploadUrl == null || uploadUrl.trim().isEmpty()) {
                return "Erreur upload STT.";
            }

            String transcriptId = createTranscript(client, uploadUrl, apiKey);
            if (transcriptId == null || transcriptId.trim().isEmpty()) {
                return "Erreur demande transcription.";
            }

            return pollTranscript(client, transcriptId, apiKey);
        } catch (Exception e) {
            e.printStackTrace();
            return "Erreur transcription : " + e.getMessage();
        }
    }

    private static String resolveApiKey() {
        String fromEnv = System.getenv("ASSEMBLYAI_API_KEY");
        if (fromEnv != null && !fromEnv.trim().isEmpty()) {
            return fromEnv.trim();
        }

        ConfigReader cfg = ConfigReader.getInstance();
        String fromConfig = cfg.getProperty("assemblyai.api.key", "").trim();
        if (!fromConfig.isEmpty()) {
            return fromConfig;
        }

        String legacy = cfg.getProperty("speech.api.key", "").trim();
        if (!legacy.isEmpty()) {
            return legacy;
        }

        if (DEFAULT_API_KEY != null && !DEFAULT_API_KEY.trim().isEmpty() && !DEFAULT_API_KEY.startsWith("YOUR")) {
            return DEFAULT_API_KEY.trim();
        }
        return "";
    }

    private static String uploadAudio(HttpClient client, File audioFile, String apiKey) throws Exception {
        byte[] fileBytes = Files.readAllBytes(audioFile.toPath());
        HttpRequest uploadRequest = HttpRequest.newBuilder()
                .uri(URI.create(ASSEMBLY_AI_UPLOAD_URL))
                .header("Authorization", apiKey)
                .header("Content-Type", "application/octet-stream")
                .timeout(Duration.ofSeconds(60))
                .POST(HttpRequest.BodyPublishers.ofByteArray(fileBytes))
                .build();

        HttpResponse<String> uploadResponse = client.send(uploadRequest, HttpResponse.BodyHandlers.ofString());
        if (uploadResponse.statusCode() < 200 || uploadResponse.statusCode() >= 300) {
            System.err.println("STT upload HTTP " + uploadResponse.statusCode() + ": " + uploadResponse.body());
            return null;
        }

        JSONObject json = new JSONObject(uploadResponse.body());
        return json.optString("upload_url", null);
    }

    private static String createTranscript(HttpClient client, String uploadUrl, String apiKey) throws Exception {
        JSONObject body = new JSONObject();
        body.put("audio_url", uploadUrl);
        body.put("language_code", "fr");
        // Newer AssemblyAI API versions require speech_models list.
        body.put("speech_models", new org.json.JSONArray().put("universal-2"));

        HttpRequest transcriptRequest = HttpRequest.newBuilder()
                .uri(URI.create(ASSEMBLY_AI_TRANSCRIPT_URL))
                .header("Authorization", apiKey)
                .header("Content-Type", "application/json")
                .timeout(Duration.ofSeconds(30))
                .POST(HttpRequest.BodyPublishers.ofString(body.toString()))
                .build();

        HttpResponse<String> transcriptResponse = client.send(transcriptRequest, HttpResponse.BodyHandlers.ofString());
        if (transcriptResponse.statusCode() < 200 || transcriptResponse.statusCode() >= 300) {
            System.err.println("STT transcript HTTP " + transcriptResponse.statusCode() + ": " + transcriptResponse.body());
            return null;
        }

        JSONObject json = new JSONObject(transcriptResponse.body());
        return json.optString("id", null);
    }

    private static String pollTranscript(HttpClient client, String transcriptId, String apiKey) throws Exception {
        int attempts = 0;
        while (attempts < 40) {
            HttpRequest pollRequest = HttpRequest.newBuilder()
                    .uri(URI.create(ASSEMBLY_AI_TRANSCRIPT_URL + "/" + transcriptId))
                    .header("Authorization", apiKey)
                    .timeout(Duration.ofSeconds(30))
                    .GET()
                    .build();

            HttpResponse<String> pollResponse = client.send(pollRequest, HttpResponse.BodyHandlers.ofString());
            if (pollResponse.statusCode() < 200 || pollResponse.statusCode() >= 300) {
                return "Erreur API STT HTTP " + pollResponse.statusCode() + ".";
            }

            JSONObject json = new JSONObject(pollResponse.body());
            String status = json.optString("status", "");

            if ("completed".equalsIgnoreCase(status)) {
                String text = json.optString("text", "").trim();
                return text.isEmpty() ? "Erreur : transcription vide." : text;
            }
            if ("error".equalsIgnoreCase(status)) {
                String err = json.optString("error", "Erreur API STT.");
                return "Erreur API STT : " + err;
            }

            Thread.sleep(2000);
            attempts++;
        }

        return "Transcription trop longue...";
    }
}
