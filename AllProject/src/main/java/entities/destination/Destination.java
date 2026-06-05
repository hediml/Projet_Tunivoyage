package entities.destination;

public class Destination {
    private int id;
    private int typeDestinationId;
    private String nom;
    private String description;
    private String region;
    private String ville;
    private String adresse;
    private java.time.LocalDateTime dateVoyage;
    private String statut;
    private String image;
    private String duree;
    private String difficulte;
    private Double note;

    private TypeDestination typeDestination;

    public Destination() {
    }

    public int getId() {
        return id;
    }

    public void setId(int id) {
        this.id = id;
    }

    public int getTypeDestinationId() {
        return typeDestinationId;
    }

    public void setTypeDestinationId(int typeDestinationId) {
        this.typeDestinationId = typeDestinationId;
    }

    public String getNom() {
        return nom;
    }

    public void setNom(String nom) {
        this.nom = nom;
    }

    public String getDescription() {
        return description;
    }

    public void setDescription(String description) {
        this.description = description;
    }

    public String getRegion() {
        return region;
    }

    public void setRegion(String region) {
        this.region = region;
    }

    public String getVille() {
        return ville;
    }

    public void setVille(String ville) {
        this.ville = ville;
    }

    public String getAdresse() {
        return adresse;
    }

    public void setAdresse(String adresse) {
        this.adresse = adresse;
    }

    public java.time.LocalDateTime getDateVoyage() {
        return dateVoyage;
    }

    public void setDateVoyage(java.time.LocalDateTime dateVoyage) {
        this.dateVoyage = dateVoyage;
    }

    public String getStatut() {
        return statut;
    }

    public void setStatut(String statut) {
        this.statut = statut;
    }

    public String getImage() {
        return image;
    }

    public void setImage(String image) {
        this.image = image;
    }

    public String getDuree() {
        return duree;
    }

    public void setDuree(String duree) {
        this.duree = duree;
    }

    public String getDifficulte() {
        return difficulte;
    }

    public void setDifficulte(String difficulte) {
        this.difficulte = difficulte;
    }

    public Double getNote() {
        return note;
    }

    public void setNote(Double note) {
        this.note = note;
    }

    public TypeDestination getTypeDestination() {
        return typeDestination;
    }

    public void setTypeDestination(TypeDestination typeDestination) {
        this.typeDestination = typeDestination;
    }

    @Override
    public String toString() {
        return nom + (region != null && !region.isEmpty() ? " – " + region : "");
    }
}
