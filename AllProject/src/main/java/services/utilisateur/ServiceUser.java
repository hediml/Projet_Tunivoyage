package services.utilisateur;

import entities.utilisateur.User;
import services.IService;
import utils.MyDatabase;
import utils.EmailUtil;
import org.mindrot.jbcrypt.BCrypt;

import java.sql.*;
import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;
import java.util.Random;

public class ServiceUser implements IService<User> {
    private static final String ADMIN_EMAIL_SUFFIX = ".tunivoyage.com@gmail.com";
    private static final String USER_EMAIL_SUFFIX = "@gmail.com";

    private Connection connection;
    private static User currentUser;

    public ServiceUser() throws SQLException {
        connection = MyDatabase.getInstance().getConnection();
        if (connection == null) {
            throw new SQLException("Impossible d'établir la connexion à la base de données !");
        }
    }

    public static User getCurrentUser() {
        return currentUser;
    }

    public static void setCurrentUser(User user) {
        currentUser = user;
    }

    public static void logout() {
        currentUser = null;
    }

    public boolean isAuthenticated() {
        return currentUser != null;
    }

    public boolean isAdmin() {
        return currentUser != null && currentUser.isAdmin();
    }

    public User authenticate(String email, String password) throws SQLException {
        String req = "SELECT * FROM users WHERE email = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, email);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            String storedPassword = rs.getString("password");
            if (passwordMatches(password, storedPassword)) {
                User user = mapResultSetToUser(rs);
                // Upgrade legacy plain-text password to BCrypt after successful login
                if (!isBcryptHash(storedPassword)) {
                    updateUserPasswordHash(user.getIdUser(), hashPassword(password));
                }
                // On connecte l'utilisateur si les identifiants sont corrects
                setCurrentUser(user);
                return user;
            }
        }
        return null;
    }

    private boolean idExisteDeja(String id) throws SQLException {
        String req = "SELECT COUNT(*) FROM users WHERE id_user_str = ?";
        try (PreparedStatement pst = connection.prepareStatement(req)) {
            pst.setString(1, id);
            ResultSet rs = pst.executeQuery();
            if (rs.next()) {
                return rs.getInt(1) > 0;
            }
            return false;
        }
    }

    private String generateUserID() throws SQLException {
        String chars = "ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789";
        Random random = new Random();
        String id;
        do {
            StringBuilder sb = new StringBuilder("U-");
            for (int i = 0; i < 8; i++) {
                sb.append(chars.charAt(random.nextInt(chars.length())));
            }
            id = sb.toString();
        } while (idExisteDeja(id));
        return id;
    }

    public String generateVerificationCode() {
        return String.format("%06d", new Random().nextInt(1000000));
    }

    private String normalizeEmail(String email) {
        return email == null ? "" : email.trim().toLowerCase();
    }

    private boolean isAdminEmail(String email) {
        return normalizeEmail(email).endsWith(ADMIN_EMAIL_SUFFIX);
    }

    private boolean isGmailEmail(String email) {
        return normalizeEmail(email).endsWith(USER_EMAIL_SUFFIX);
    }

    private void validateEmailPolicy(String email) throws SQLException {
        String normalized = normalizeEmail(email);
        if (normalized.isEmpty()) {
            throw new SQLException("Email obligatoire.");
        }
        if (!isGmailEmail(normalized)) {
            throw new SQLException("Email invalide: l'email doit se terminer par @gmail.com.");
        }
    }

    @Override
    public void ajouter(User user) throws SQLException {
        validateEmailPolicy(user.getEmail());
        String role = isAdminEmail(user.getEmail()) ? "ADMIN" : "USER";
        user.setRole(role);

        // Auto-verify all users
        boolean isAdmin = user.isAdmin();
        user.setIsVerified(true);

        String req = "INSERT INTO users (username, email, password, created_at, role, PhotoProfil, verificationCode, isVerified, id_user_str, verification_code_expires_at, face_vector) VALUES (?, ?, ?, NOW(), ?, ?, ?, ?, ?, ?, ?)";
        PreparedStatement ps = connection.prepareStatement(req, Statement.RETURN_GENERATED_KEYS);

        String code = isAdmin ? null : generateVerificationCode();
        String userStrId = generateUserID();
        Timestamp expiresAt = isAdmin ? null : Timestamp.valueOf(LocalDateTime.now().plusMinutes(10));

        ps.setString(1, user.getUsername());
        ps.setString(2, user.getEmail());
        ps.setString(3, hashPassword(user.getPassword()));
        ps.setString(4, role);
        ps.setString(5, user.getProfilePicture());
        ps.setString(6, code);
        ps.setBoolean(7, user.isVerified());
        ps.setString(8, userStrId);
        ps.setTimestamp(9, expiresAt);
        ps.setString(10, user.getFaceVector());

        ps.executeUpdate();

        // Récupérer l'ID généré
        try (ResultSet generatedKeys = ps.getGeneratedKeys()) {
            if (generatedKeys.next()) {
                user.setIdUser(generatedKeys.getInt(1));
            }
        }

        user.setVerificationCode(code);
        user.setIdUserStr(userStrId);
        if (expiresAt != null) {
            user.setVerificationCodeExpiresAt(expiresAt.toLocalDateTime());
        }

        /*
        if (!isAdmin) {
            EmailUtil.sendVerificationCode(user.getEmail(), code);
        }
        */
        System.out.println("Utilisateur ajouté avec succès (" + (isAdmin ? "ADMIN auto-vérifié" : "USER non vérifié")
                + "). ID: " + user.getIdUser());
    }

    @Override
    public void modifier(User user) throws SQLException {
        validateEmailPolicy(user.getEmail());
        String role = isAdminEmail(user.getEmail()) ? "ADMIN" : "USER";
        user.setRole(role);

        String req = "UPDATE users SET username = ?, email = ?, role = ?, PhotoProfil = ?, verificationCode = ?, isVerified = ?, verification_code_expires_at = ?, face_vector = ? WHERE id_user = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, user.getUsername());
        ps.setString(2, user.getEmail());
        ps.setString(3, role);
        ps.setString(4, user.getProfilePicture());
        ps.setString(5, user.getVerificationCode());
        ps.setBoolean(6, user.isVerified());
        ps.setTimestamp(7,
                user.getVerificationCodeExpiresAt() != null ? Timestamp.valueOf(user.getVerificationCodeExpiresAt())
                        : null);
        ps.setString(8, user.getFaceVector());
        ps.setInt(9, user.getIdUser());
        ps.executeUpdate();
        System.out.println("Utilisateur modifié avec succès !");
    }

    @Override
    public void supprimer(int id) throws SQLException {
        String req = "DELETE FROM users WHERE id_user = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ps.executeUpdate();
        System.out.println("Utilisateur supprimé avec succès !");
    }

    @Override
    public List<User> recuperer() throws SQLException {
        List<User> users = new ArrayList<>();
        String req = "SELECT * FROM users";
        Statement st = connection.createStatement();
        ResultSet rs = st.executeQuery(req);

        while (rs.next()) {
            users.add(mapResultSetToUser(rs));
        }
        return users;
    }

    @Override
    public User getById(int id) throws SQLException {
        String req = "SELECT * FROM users WHERE id_user = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            return mapResultSetToUser(rs);
        }
        return null;
    }

    public boolean emailExists(String email) throws SQLException {
        String req = "SELECT id_user FROM users WHERE email = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, email);
        ResultSet rs = ps.executeQuery();
        return rs.next();
    }

    public User findByEmail(String email) throws SQLException {
        String req = "SELECT * FROM users WHERE email = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, email);
        ResultSet rs = ps.executeQuery();
        if (rs.next()) {
            return mapResultSetToUser(rs);
        }
        return null;
    }

    public void updateFaceVectorByUserId(int idUser, String faceVector) throws SQLException {
        String req = "UPDATE users SET face_vector = ? WHERE id_user = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, faceVector);
        ps.setInt(2, idUser);
        ps.executeUpdate();
    }

    public void updateFaceVectorByEmail(String email, String faceVector) throws SQLException {
        String req = "UPDATE users SET face_vector = ? WHERE email = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, faceVector);
        ps.setString(2, email);
        ps.executeUpdate();
    }

    public List<User> getVerifiedUsersWithFaceVector() throws SQLException {
        List<User> users = new ArrayList<>();
        String req = "SELECT * FROM users WHERE isVerified = TRUE AND face_vector IS NOT NULL AND TRIM(face_vector) <> ''";
        PreparedStatement ps = connection.prepareStatement(req);
        ResultSet rs = ps.executeQuery();
        while (rs.next()) {
            users.add(mapResultSetToUser(rs));
        }
        return users;
    }

    public List<User> getAllUsers() throws SQLException {
        return recuperer();
    }

    public boolean verifyEmailCode(String email, String codeInput) throws SQLException {
        String sql = "SELECT verificationCode, verification_code_expires_at FROM users WHERE email = ?";
        PreparedStatement ps = connection.prepareStatement(sql);
        ps.setString(1, email);
        ResultSet rs = ps.executeQuery();
        if (rs.next()) {
            String storedCode = rs.getString("verificationCode");
            Timestamp expires = rs.getTimestamp("verification_code_expires_at");

            if (storedCode != null && storedCode.equals(codeInput)) {
                if (expires != null && expires.after(new Timestamp(System.currentTimeMillis()))) {
                    String update = "UPDATE users SET isVerified = TRUE, verificationCode = NULL, verification_code_expires_at = NULL WHERE email = ?";
                    PreparedStatement ups = connection.prepareStatement(update);
                    ups.setString(1, email);
                    ups.executeUpdate();
                    return true;
                }
            }
        }
        return false;
    }

    public String generateAndSendVerificationCode(String email) throws SQLException {
        String code = generateVerificationCode();
        Timestamp expiresAt = Timestamp.valueOf(LocalDateTime.now().plusMinutes(10));

        String sql = "UPDATE users SET verificationCode = ?, verification_code_expires_at = ? WHERE email = ?";
        PreparedStatement ps = connection.prepareStatement(sql);
        ps.setString(1, code);
        ps.setTimestamp(2, expiresAt);
        ps.setString(3, email);
        ps.executeUpdate();

        // EmailUtil.sendVerificationCode(email, code);
        return code;
    }

    private User mapResultSetToUser(ResultSet rs) throws SQLException {
        User user = new User();
        user.setIdUser(rs.getInt("id_user"));
        user.setUsername(rs.getString("username"));
        user.setEmail(rs.getString("email"));
        user.setPassword(rs.getString("password"));
        user.setCreatedAt(rs.getTimestamp("created_at").toLocalDateTime());
        user.setProfilePicture(rs.getString("PhotoProfil"));
        user.setRole(rs.getString("role"));
        user.setVerificationCode(rs.getString("verificationCode"));
        user.setIsVerified(rs.getBoolean("isVerified"));
        Timestamp expires = rs.getTimestamp("verification_code_expires_at");
        if (expires != null) {
            user.setVerificationCodeExpiresAt(expires.toLocalDateTime());
        }
        user.setFaceVector(rs.getString("face_vector"));
        return user;
    }

    private boolean isBcryptHash(String value) {
        if (value == null) {
            return false;
        }
        String trimmed = value.trim();
        return trimmed.startsWith("$2a$") || trimmed.startsWith("$2b$") || trimmed.startsWith("$2y$");
    }

    private boolean passwordMatches(String plainPassword, String storedPassword) {
        if (storedPassword == null || storedPassword.isEmpty()) {
            return false;
        }

        if (isBcryptHash(storedPassword)) {
            try {
                return BCrypt.checkpw(plainPassword, normalizeBcryptForJava(storedPassword));
            } catch (IllegalArgumentException e) {
                return false;
            }
        }

        // Legacy compatibility for old plain-text rows
        return storedPassword.equals(plainPassword);
    }

    private String hashPassword(String plainPassword) {
        return BCrypt.hashpw(plainPassword, BCrypt.gensalt(12));
    }

    private String normalizeBcryptForJava(String hash) {
        if (hash == null) {
            return null;
        }
        // PHP password_hash often uses $2y$, while jBCrypt expects $2a$/$2b$.
        if (hash.startsWith("$2y$")) {
            return "$2a$" + hash.substring(4);
        }
        return hash;
    }

    private void updateUserPasswordHash(int userId, String hashedPassword) throws SQLException {
        String update = "UPDATE users SET password = ? WHERE id_user = ?";
        PreparedStatement ps = connection.prepareStatement(update);
        ps.setString(1, hashedPassword);
        ps.setInt(2, userId);
        ps.executeUpdate();
    }
}
