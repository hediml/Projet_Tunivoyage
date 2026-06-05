package services;

import java.util.HashMap;
import java.util.Map;

public class EmotionAnalysisService {

    private static final Map<String, EmotionInfo> EMOTION_MAP = new HashMap<>();

    static {
        EMOTION_MAP.put("joy", new EmotionInfo("😊", "Joie", "#4caf50", "positive"));
        EMOTION_MAP.put("happy", new EmotionInfo("😊", "Joie", "#4caf50", "positive"));
        EMOTION_MAP.put("sadness", new EmotionInfo("😢", "Tristesse", "#2196f3", "negative"));
        EMOTION_MAP.put("sad", new EmotionInfo("😢", "Tristesse", "#2196f3", "negative"));
        EMOTION_MAP.put("anger", new EmotionInfo("😠", "Colère", "#f44336", "negative"));
        EMOTION_MAP.put("angry", new EmotionInfo("😠", "Colère", "#f44336", "negative"));
        EMOTION_MAP.put("fear", new EmotionInfo("😨", "Peur", "#ff9800", "negative"));
        EMOTION_MAP.put("scared", new EmotionInfo("😨", "Peur", "#ff9800", "negative"));
        EMOTION_MAP.put("disgust", new EmotionInfo("🤢", "Dégoût", "#795548", "negative"));
        EMOTION_MAP.put("surprise", new EmotionInfo("😲", "Surprise", "#9c27b0", "neutral"));
        EMOTION_MAP.put("neutral", new EmotionInfo("😐", "Neutre", "#9e9e9e", "neutral"));
        EMOTION_MAP.put("love", new EmotionInfo("❤️", "Amour", "#e91e63", "positive"));
        EMOTION_MAP.put("excitement", new EmotionInfo("🤩", "Excitation", "#ffeb3b", "positive"));
    }

    private final SentimentApiService sentimentApi = new SentimentApiService();

    public EmotionResult analyzeEmotion(String text) {
        if (text == null || text.trim().isEmpty()) {
            return new EmotionResult("neutral", 0.0, "😐", "Neutre", "#9e9e9e");
        }

        // Use API-only analysis as requested
        String emotion = sentimentApi.analyzeSentiment(text);
        EmotionInfo info = EMOTION_MAP.getOrDefault(emotion, EMOTION_MAP.get("neutral"));
        return new EmotionResult(emotion, 0.9, info.emoji, info.label, info.color);
    }

    /**
     * @deprecated Local analysis removed. Returns same as analyzeEmotion.
     */
    @Deprecated
    public EmotionResult analyzeEmotionFast(String text) {
        return analyzeEmotion(text);
    }

    public TensionReport analyzeConversationTension(String[] messages) {
        TensionReport report = new TensionReport();
        int negativeCount = 0;
        int angerCount = 0;

        for (String msg : messages) {
            EmotionResult emotion = analyzeEmotion(msg);

            if ("negative".equals(emotion.getSentiment())) {
                negativeCount++;
            }
            if ("anger".equals(emotion.getEmotion())) {
                angerCount++;
            }
        }

        double tensionScore = messages.length > 0 ? (negativeCount / (double) messages.length) * 100 : 0;
        report.setTensionScore(tensionScore);
        report.setAngerSpike(angerCount >= 2);

        if (tensionScore > 70 || angerCount >= 3) {
            report.setAlertLevel("HIGH");
            report.setMessage("Cette conversation semble très tendue. Intervention modérateur recommandée.");
        } else if (tensionScore > 40 || angerCount >= 1) {
            report.setAlertLevel("MEDIUM");
            report.setMessage("Tension modérée détectée.");
        } else {
            report.setAlertLevel("LOW");
            report.setMessage("Conversation positive.");
        }

        return report;
    }

    public EmotionResult getEmotionDetails(String emotionKey) {
        EmotionInfo info = EMOTION_MAP.get(emotionKey.toLowerCase());
        if (info != null) {
            return new EmotionResult(emotionKey, 1.0, info.emoji, info.label, info.color);
        }
        return new EmotionResult("neutral", 0.0, "😐", "Neutre", "#9e9e9e");
    }

    public static class EmotionResult {
        private String emotion;
        private double score;
        private String emoji;
        private String label;
        private String color;
        private String sentiment;

        public EmotionResult(String emotion, double score, String emoji, String label, String color) {
            this.emotion = emotion;
            this.score = score;
            this.emoji = emoji;
            this.label = label;
            this.color = color;
            this.sentiment = determineSentiment(emotion);
        }

        private String determineSentiment(String emotion) {
            EmotionInfo info = EMOTION_MAP.get(emotion);
            return info != null ? info.sentiment : "neutral";
        }

        public String getFormatted() {
            return String.format("%s %s", emoji, label);
        }

        public String getEmotion() {
            return emotion;
        }

        public double getScore() {
            return score;
        }

        public String getEmoji() {
            return emoji;
        }

        public String getLabel() {
            return label;
        }

        public String getColor() {
            return color;
        }

        public String getSentiment() {
            return sentiment;
        }

        public boolean isNegative() {
            return "negative".equals(sentiment);
        }

        public boolean isAnger() {
            return "anger".equals(emotion);
        }
    }

    public static class TensionReport {
        private double tensionScore;
        private String alertLevel;
        private String message;
        private boolean angerSpike;

        public double getTensionScore() {
            return tensionScore;
        }

        public void setTensionScore(double tensionScore) {
            this.tensionScore = tensionScore;
        }

        public String getAlertLevel() {
            return alertLevel;
        }

        public void setAlertLevel(String alertLevel) {
            this.alertLevel = alertLevel;
        }

        public String getMessage() {
            return message;
        }

        public void setMessage(String message) {
            this.message = message;
        }

        public boolean isAngerSpike() {
            return angerSpike;
        }

        public void setAngerSpike(boolean angerSpike) {
            this.angerSpike = angerSpike;
        }
    }

    private static class EmotionInfo {
        String emoji;
        String label;
        String color;
        String sentiment;

        EmotionInfo(String emoji, String label, String color, String sentiment) {
            this.emoji = emoji;
            this.label = label;
            this.color = color;
            this.sentiment = sentiment;
        }
    }
}
