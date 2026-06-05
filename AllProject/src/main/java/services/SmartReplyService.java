package services;

import entities.forum.Message;
import services.forum.GroqAiService;

import java.util.ArrayList;
import java.util.Collections;
import java.util.List;

/**
 * Service de Smart Replies utilisant UNIQUEMENT l'API IA.
 * Pas de mode offline - retourne liste vide si l'API échoue.
 */
public class SmartReplyService {

    private final GroqAiService groqAiService = new GroqAiService();

    /**
     * Génère 3 suggestions basées sur l'historique de conversation.
     * Utilise UNIQUEMENT l'API Groq/Gemini.
     * Retourne liste vide si aucune API n'est disponible ou en cas d'erreur.
     */
    public List<String> getSuggestions(List<Message> conversationHistory) {
        // Vérifier si configuré
        if (!groqAiService.isConfigured()) {
            System.err.println("SmartReply: No AI API configured");
            return Collections.emptyList();
        }

        if (conversationHistory == null || conversationHistory.isEmpty()) {
            return Collections.emptyList();
        }

        // Formater l'historique
        String history = formatConversationHistory(conversationHistory);

        try {
            // Appel API uniquement
            List<String> suggestions = groqAiService.generateSmartReplies(history);

            if (!suggestions.isEmpty()) {
                System.out.println("✅ SmartReply: " + suggestions.size() + " suggestions generated");
                return suggestions;
            } else {
                System.err.println("SmartReply: API returned empty suggestions");
                return Collections.emptyList();
            }

        } catch (Exception e) {
            System.err.println("SmartReply: API call failed - " + e.getMessage());
            return Collections.emptyList();
        }
    }

    /**
     * Formate l'historique de conversation pour l'API
     */
    private String formatConversationHistory(List<Message> history) {
        StringBuilder sb = new StringBuilder();

        // Prendre les 10 derniers messages pour le contexte
        int start = Math.max(0, history.size() - 10);

        for (int i = start; i < history.size(); i++) {
            Message m = history.get(i);
            boolean isLast = (i == history.size() - 1);

            String role = isLast ? "LAST MESSAGE (reply to this)" : "PAST";
            String sender = m.getSenderId() == history.get(0).getSenderId() ? "Me" : "Other";

            sb.append("[").append(role).append("] ")
                    .append(sender).append(": ")
                    .append(m.getContent())
                    .append("\n");
        }

        return sb.toString();
    }

    /**
     * Vérifie si le service est disponible (API configurée)
     */
    public boolean isAvailable() {
        return groqAiService.isConfigured();
    }
}
