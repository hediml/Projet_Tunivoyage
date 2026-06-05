package entities.boutique;

// entities/Materiel.java

public class Materiel {
    private int idMateriel;
    private String nom;
    private String description;
    private float prix;
    private String image;
    private int quantite;
    private int idCategorie;
    private int idUser;

    // Pour la jointure
    private Categorie categorie;

    public Materiel() {
    }

    public Materiel(String nom, String description, float prix, String image,
            int quantite, int idCategorie, int idUser) {
        this.nom = nom;
        this.description = description;
        this.prix = prix;
        this.image = image;
        this.quantite = quantite;
        this.idCategorie = idCategorie;
        this.idUser = idUser;
    }

    // Getters et Setters
    public int getIdMateriel() {
        return idMateriel;
    }

    public void setIdMateriel(int idMateriel) {
        this.idMateriel = idMateriel;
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

    public float getPrix() {
        return prix;
    }

    public void setPrix(float prix) {
        this.prix = prix;
    }

    public String getImage() {
        return image;
    }

    public void setImage(String image) {
        this.image = image;
    }

    public int getQuantite() {
        return quantite;
    }

    public void setQuantite(int quantite) {
        this.quantite = quantite;
    }

    public int getIdCategorie() {
        return idCategorie;
    }

    public void setIdCategorie(int idCategorie) {
        this.idCategorie = idCategorie;
    }

    public int getIdUser() {
        return idUser;
    }

    public void setIdUser(int idUser) {
        this.idUser = idUser;
    }

    public Categorie getCategorie() {
        return categorie;
    }

    public void setCategorie(Categorie categorie) {
        this.categorie = categorie;
        this.idCategorie = categorie != null ? categorie.getIdCategorie() : 0;
    }
}
