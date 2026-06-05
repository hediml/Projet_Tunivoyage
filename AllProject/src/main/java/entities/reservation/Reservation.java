package entities.reservation;

import java.time.LocalDate;

public class Reservation {
    private int id;
    private int destinationId;
    private String destinationNom;
    private LocalDate date;
    private int nbParticipants;
    private String typeTerrain;
    private String difficulte;
    private String nomClient;
    private String email;
    private String telephone;
    private String statut;
    private int userId;

    public Reservation() {
    }

    public int getUserId() {
        return userId;
    }

    public void setUserId(int userId) {
        this.userId = userId;
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public int getDestinationId() {
        return destinationId;
    }

    public void setDestinationId(int destinationId) {
        this.destinationId = destinationId;
    }

    public String getDestinationNom() {
        return destinationNom;
    }

    public void setDestinationNom(String destinationNom) {
        this.destinationNom = destinationNom;
    }

    public LocalDate getDate() {
        return date;
    }

    public void setDate(LocalDate date) {
        this.date = date;
    }

    public int getNbParticipants() {
        return nbParticipants;
    }

    public void setNbParticipants(int nbParticipants) {
        this.nbParticipants = nbParticipants;
    }

    public String getTypeTerrain() {
        return typeTerrain;
    }

    public void setTypeTerrain(String typeTerrain) {
        this.typeTerrain = typeTerrain;
    }

    public String getDifficulte() {
        return difficulte;
    }

    public void setDifficulte(String difficulte) {
        this.difficulte = difficulte;
    }

    public String getNomClient() {
        return nomClient;
    }

    public void setNomClient(String nomClient) {
        this.nomClient = nomClient;
    }

    public String getEmail() {
        return email;
    }

    public void setEmail(String email) {
        this.email = email;
    }

    public String getTelephone() {
        return telephone;
    }

    public void setTelephone(String telephone) {
        this.telephone = telephone;
    }

    public String getStatut() {
        return statut != null ? statut : "en_attente";
    }

    public void setStatut(String statut) {
        this.statut = statut;
    }

    public String getStatutAffichage() {
        String normalized = getStatut().toLowerCase()
                .replace("é", "e")
                .replace("è", "e")
                .replace("ê", "e");
        if ("validee".equals(normalized)) {
            return "✓ Validee";
        }
        if ("refusee".equals(normalized)) {
            return "✗ Refusee";
        }
        return "⌛ En attente";
    }
}
