package entities.utilisateur;

import java.time.LocalDateTime;

public class User {
    private int idUser;
    private String username;
    private String email;
    private String password;
    private LocalDateTime createdAt;
    private String role; // "USER" ou "ADMIN"
    private String profilePicture; // Chemin vers l'image Face ID
    private String verificationCode;
    private boolean isVerified;
    private LocalDateTime verificationCodeExpiresAt;
    private String idUserStr;
    private String faceVector;

    public User() {
        this.role = "USER"; // Par défaut
        this.isVerified = false;
    }

    public User(int idUser, String username, String email, String password, LocalDateTime createdAt) {
        this.idUser = idUser;
        this.username = username;
        this.email = email;
        this.password = password;
        this.createdAt = createdAt;
        this.role = email.endsWith(".tunivoyage.com@gmail.com") ? "ADMIN" : "USER";
    }

    public User(String username, String email, String password) {
        this.username = username;
        this.email = email;
        this.password = password;
        this.role = email.endsWith(".tunivoyage.com@gmail.com") ? "ADMIN" : "USER";
    }

    // Getters/Setters
    public int getIdUser() {
        return idUser;
    }

    public void setIdUser(int idUser) {
        this.idUser = idUser;
    }

    public String getUsername() {
        return username;
    }

    public void setUsername(String username) {
        this.username = username;
    }

    public String getEmail() {
        return email;
    }

    public void setEmail(String email) {
        this.email = email;
        this.role = email.endsWith(".tunivoyage.com@gmail.com") ? "ADMIN" : "USER";
    }

    public String getPassword() {
        return password;
    }

    public void setPassword(String password) {
        this.password = password;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }

    public void setCreatedAt(LocalDateTime createdAt) {
        this.createdAt = createdAt;
    }

    public String getRole() {
        return role;
    }

    public void setRole(String role) {
        this.role = role;
    }

    public String getProfilePicture() {
        return profilePicture;
    }

    public void setProfilePicture(String profilePicture) {
        this.profilePicture = profilePicture;
    }

    public boolean isAdmin() {
        return "ADMIN".equals(role) || (email != null && email.endsWith(".tunivoyage.com@gmail.com"));
    }

    public String getVerificationCode() {
        return verificationCode;
    }

    public void setVerificationCode(String verificationCode) {
        this.verificationCode = verificationCode;
    }

    public boolean isVerified() {
        return isVerified;
    }

    public boolean getIsVerified() {
        return isVerified;
    }

    public void setIsVerified(boolean isVerified) {
        this.isVerified = isVerified;
    }

    public LocalDateTime getVerificationCodeExpiresAt() {
        return verificationCodeExpiresAt;
    }

    public void setVerificationCodeExpiresAt(LocalDateTime verificationCodeExpiresAt) {
        this.verificationCodeExpiresAt = verificationCodeExpiresAt;
    }

    public String getIdUserStr() {
        return idUserStr;
    }

    public void setIdUserStr(String idUserStr) {
        this.idUserStr = idUserStr;
    }

    public String getFaceVector() {
        return faceVector;
    }

    public void setFaceVector(String faceVector) {
        this.faceVector = faceVector;
    }
}
