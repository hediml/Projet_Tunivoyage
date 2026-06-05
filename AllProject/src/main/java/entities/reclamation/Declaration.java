package entities.reclamation;

import java.time.LocalDateTime;

public class Declaration {
    private int id;
    private String type; // Réclamation | Demande | Suggestion | Autre
    private String message;
    private String nomClient;
    private String emailClient;
    private LocalDateTime dateEnvoi;
    private String statut; // non_lu | lu | repondu
    private String reponseAdmin;
    private String pieceJointe;
    private int userId;

    public Declaration() {
    }

    public String getPieceJointe() {
        return pieceJointe;
    }

    public void setPieceJointe(String pieceJointe) {
        this.pieceJointe = pieceJointe;
    }

    public int getUserId() {
        return userId;
    }

    public void setUserId(int userId) {
        this.userId = userId;
    }

    // ── Getters / Setters ──────────────────────────────────────────────────
    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public String getType() {
        return type;
    }

    public void setType(String t) {
        this.type = t;
    }

    public String getMessage() {
        return message;
    }

    public void setMessage(String m) {
        this.message = m;
    }

    public String getNomClient() {
        return nomClient;
    }

    public void setNomClient(String n) {
        this.nomClient = n;
    }

    public String getEmailClient() {
        return emailClient;
    }

    public void setEmailClient(String e) {
        this.emailClient = e;
    }

    public LocalDateTime getDateEnvoi() {
        return dateEnvoi;
    }

    public void setDateEnvoi(LocalDateTime d) {
        this.dateEnvoi = d;
    }

    public String getStatut() {
        return statut != null ? statut : "non_lu";
    }

    public void setStatut(String s) {
        this.statut = s;
    }

    public String getReponseAdmin() {
        return reponseAdmin;
    }

    public void setReponseAdmin(String r) {
        this.reponseAdmin = r;
    }

    // ✅ Affichage avec emoji pour la TableView
    public String getStatutAffichage() {
        return switch (getStatut()) {
            case "lu" -> "👁 Lu";
            case "repondu" -> "✅ Répondu";
            default -> "🔴 Non lu";
        };
    }

    public String getDateAffichage() {
        if (dateEnvoi == null)
            return "–";
        return dateEnvoi.toLocalDate() + " " +
                String.format("%02d:%02d", dateEnvoi.getHour(), dateEnvoi.getMinute());
    }
}
