package services;

import services.forum.GroqAiService;

/**
 * Service de correction de texte utilisant UNIQUEMENT l'API IA.
 * Pas de mode offline - retourne le texte original non modifié si l'API échoue.
 */
public class TextCorrectorService {

    private final GroqAiService groqAiService = new GroqAiService();

    /**
     * Corrige un texte en utilisant UNIQUEMENT l'API IA.
     *
     * @param text Le texte à corriger
     * @return CorrectionResult avec:
     *         - correctedText: texte corrigé (ou original si échec)
     *         - correctionsCount: 1 si corrigé, 0 sinon
     *         - success: true si API a répondu, false sinon
     */
    public CorrectionResult correctText(String text) {
        // Validation entrée
        if (text == null || text.trim().isEmpty()) {
            return new CorrectionResult(text, 0, false);
        }

        // Vérifier configuration API
        if (!groqAiService.isConfigured()) {
            System.err.println("TextCorrector: No AI API configured");
            return new CorrectionResult(text, 0, false);
        }

        String normalized = text.trim();

        try {
            System.out.println("ℹ️ TextCorrector: Calling AI API...");

            // Appel API uniquement
            String corrected = groqAiService.correctText(normalized);

            if (corrected != null && !corrected.trim().isEmpty()) {
                // Vérifier s'il y a des changements
                boolean hasChanges = !corrected.trim().equalsIgnoreCase(normalized);

                if (hasChanges) {
                    System.out.println("✅ TextCorrector: Corrections applied");
                    return new CorrectionResult(corrected.trim(), 1, true);
                } else {
                    System.out.println("✅ TextCorrector: No corrections needed");
                    return new CorrectionResult(normalized, 0, true);
                }
            } else {
                // API a retourné null (échec)
                System.err.println("TextCorrector: API returned null");
                return new CorrectionResult(normalized, 0, false);
            }

        } catch (Exception e) {
            System.err.println("TextCorrector: API call failed - " + e.getMessage());
            return new CorrectionResult(normalized, 0, false);
        }
    }

    /**
     * Résultat d'une correction
     */
    public static class CorrectionResult {
        private final String correctedText;
        private final int correctionsCount;
        private final boolean success;

        public CorrectionResult(String correctedText, int correctionsCount, boolean success) {
            this.correctedText = correctedText;
            this.correctionsCount = correctionsCount;
            this.success = success;
        }

        public String getCorrectedText() {
            return correctedText;
        }

        public int getCorrectionsCount() {
            return correctionsCount;
        }

        public boolean hasCorrections() {
            return correctionsCount > 0;
        }

        public boolean isSuccess() {
            return success;
        }
    }

    /**
     * Vérifie si le service est disponible
     */
    public boolean isAvailable() {
        return groqAiService.isConfigured();
    }
}
