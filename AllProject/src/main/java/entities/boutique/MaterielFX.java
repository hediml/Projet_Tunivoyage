package entities.boutique;

// entities/MaterielFX.java (pour JavaFX)

import javafx.beans.property.*;

public class MaterielFX {
    private final IntegerProperty idMateriel = new SimpleIntegerProperty();
    private final StringProperty nom = new SimpleStringProperty();
    private final StringProperty description = new SimpleStringProperty();
    private final FloatProperty prix = new SimpleFloatProperty();
    private final StringProperty image = new SimpleStringProperty();
    private final IntegerProperty quantite = new SimpleIntegerProperty();
    private final IntegerProperty idCategorie = new SimpleIntegerProperty();
    private final IntegerProperty idUser = new SimpleIntegerProperty();
    private final StringProperty categorieService = new SimpleStringProperty();

    public MaterielFX() {
    }

    public MaterielFX(Materiel materiel) {
        setIdMateriel(materiel.getIdMateriel());
        setNom(materiel.getNom());
        setDescription(materiel.getDescription());
        setPrix(materiel.getPrix());
        setImage(materiel.getImage());
        setQuantite(materiel.getQuantite());
        setIdCategorie(materiel.getIdCategorie());
        setIdUser(materiel.getIdUser());
        if (materiel.getCategorie() != null) {
            setCategorieService(materiel.getCategorie().getService());
        }
    }

    public Materiel toMateriel() {
        Materiel m = new Materiel();
        m.setIdMateriel(getIdMateriel());
        m.setNom(getNom());
        m.setDescription(getDescription());
        m.setPrix(getPrix());
        m.setImage(getImage());
        m.setQuantite(getQuantite());
        m.setIdCategorie(getIdCategorie());
        m.setIdUser(getIdUser());
        return m;
    }

    // Getters et Setters avec JavaFX Properties
    public int getIdMateriel() {
        return idMateriel.get();
    }

    public void setIdMateriel(int value) {
        idMateriel.set(value);
    }

    public IntegerProperty idMaterielProperty() {
        return idMateriel;
    }

    public String getNom() {
        return nom.get();
    }

    public void setNom(String value) {
        nom.set(value);
    }

    public StringProperty nomProperty() {
        return nom;
    }

    public String getDescription() {
        return description.get();
    }

    public void setDescription(String value) {
        description.set(value);
    }

    public StringProperty descriptionProperty() {
        return description;
    }

    public float getPrix() {
        return prix.get();
    }

    public void setPrix(float value) {
        prix.set(value);
    }

    public FloatProperty prixProperty() {
        return prix;
    }

    public String getImage() {
        return image.get();
    }

    public void setImage(String value) {
        image.set(value);
    }

    public StringProperty imageProperty() {
        return image;
    }

    public int getQuantite() {
        return quantite.get();
    }

    public void setQuantite(int value) {
        quantite.set(value);
    }

    public IntegerProperty quantiteProperty() {
        return quantite;
    }

    public int getIdCategorie() {
        return idCategorie.get();
    }

    public void setIdCategorie(int value) {
        idCategorie.set(value);
    }

    public IntegerProperty idCategorieProperty() {
        return idCategorie;
    }

    public int getIdUser() {
        return idUser.get();
    }

    public void setIdUser(int value) {
        idUser.set(value);
    }

    public IntegerProperty idUserProperty() {
        return idUser;
    }

    public String getCategorieService() {
        return categorieService.get();
    }

    public void setCategorieService(String value) {
        categorieService.set(value);
    }

    public StringProperty categorieServiceProperty() {
        return categorieService;
    }
}
