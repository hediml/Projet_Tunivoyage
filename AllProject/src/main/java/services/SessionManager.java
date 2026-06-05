package services;

public class SessionManager {

    private static SessionManager instance;
    private String nomClient;
    private String emailClient;
    private boolean isAdmin;

    private SessionManager() {
    }

    public static SessionManager getInstance() {
        if (instance == null)
            instance = new SessionManager();
        return instance;
    }

    public void connecterAdmin(String nom, String email) {
        this.nomClient = nom;
        this.emailClient = email;
        this.isAdmin = true;
    }

    public void connecterClient(String nom, String email) {
        this.nomClient = nom;
        this.emailClient = email;
        this.isAdmin = false;
    }

    public void deconnecter() {
        this.nomClient = null;
        this.emailClient = null;
        this.isAdmin = false;
    }

    public boolean isConnecte() {
        return nomClient != null;
    }

    public boolean isAdmin() {
        return isAdmin;
    }

    public String getNomClient() {
        return nomClient;
    }

    public String getEmail() {
        return emailClient;
    }
}
