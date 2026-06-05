package entities.boutique;

// entities/Categorie.java

public class Categorie {
    private int idCategorie;
    private String service;

    public Categorie() {
    }

    public Categorie(int idCategorie, String service) {
        this.idCategorie = idCategorie;
        this.service = service;
    }

    public Categorie(String service) {
        this.service = service;
    }

    // Getters et Setters
    public int getIdCategorie() {
        return idCategorie;
    }

    public void setIdCategorie(int idCategorie) {
        this.idCategorie = idCategorie;
    }

    public String getService() {
        return service;
    }

    public void setService(String service) {
        this.service = service;
    }

    @Override
    public String toString() {
        return service; // Pour l'affichage dans ChoiceBox/ComboBox
    }
}
