package services.forum;

import entities.forum.Post;
import entities.utilisateur.User;
import services.IService;
import services.utilisateur.ServiceUser;
import utils.MyDatabase;
import services.FileStorageService;

import java.io.File;
import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class ServicePost implements services.IService<entities.forum.Post> {

    private Connection connection;

    public ServicePost() {
        connection = MyDatabase.getInstance().getConnection();
    }

    @Override
    public void ajouter(entities.forum.Post post) throws SQLException {
        Connection conn = MyDatabase.getInstance().getConnection();
        String req = "INSERT INTO posts (content, created_at, user_id, image_path, sentiment) VALUES (?, ?, ?, ?, ?)";
        try (PreparedStatement ps = conn.prepareStatement(req)) {
            ps.setString(1, post.getContent());
            ps.setTimestamp(2, new Timestamp(System.currentTimeMillis())); // Synchronisation date
            ps.setInt(3, post.getUserId());
            ps.setString(4, post.getImagePath());
            ps.setString(5, post.getSentiment());
            ps.executeUpdate();
            
            // Diagnostic immédiat
            try (Statement st = conn.createStatement();
                 ResultSet rs = st.executeQuery("SELECT COUNT(*) FROM posts")) {
                if (rs.next()) {
                    System.out.println("DEBUG: Post ajouté en DB par user " + post.getUserId() + ". Total posts en DB: " + rs.getInt(1));
                }
            }
        } catch (SQLException e) {
            System.err.println("ERREUR SQL ajouter post: " + e.getMessage());
            throw e;
        }
    }

    @Override
    public void modifier(entities.forum.Post post) throws SQLException {
        if (!isOwner(post.getPostId(), post.getUserId())) {
            throw new SQLException("Vous ne pouvez modifier que vos propres posts !");
        }

        String req = "UPDATE posts SET content = ?, image_path = ? WHERE post_id = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, post.getContent());
        ps.setString(2, post.getImagePath());
        ps.setInt(3, post.getPostId());
        ps.executeUpdate();
        System.out.println("Post modifié avec succès !");
    }

    @Override
    public void supprimer(int id) throws SQLException {
        Post post = getById(id);
        if (post == null) {
            throw new SQLException("Post inexistant !");
        }

        User currentUser = services.utilisateur.ServiceUser.getCurrentUser();
        if (currentUser == null) {
            throw new SQLException("Vous devez être connecté !");
        }

        // Vérifier si admin ou propriétaire du post
        boolean isAdmin = currentUser.isAdmin();
        boolean isOwner = post.getUserId() == currentUser.getIdUser();

        if (!isAdmin && !isOwner) {
            throw new SQLException("Vous ne pouvez supprimer que vos propres posts !");
        }

        // Supprimer d'abord les commentaires associés
        String deleteComments = "DELETE FROM comments WHERE post_id = ?";
        PreparedStatement psComments = connection.prepareStatement(deleteComments);
        psComments.setInt(1, id);
        psComments.executeUpdate();

        // Supprimer le post
        String req = "DELETE FROM posts WHERE post_id = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ps.executeUpdate();
        System.out.println("Post supprimé avec succès !");
    }

    @Override
    public List<entities.forum.Post> recuperer() throws SQLException {
        List<Post> posts = new ArrayList<>();
        Connection conn = MyDatabase.getInstance().getConnection();
        String req = "SELECT p.*, u.username FROM posts p LEFT JOIN users u ON p.user_id = u.id_user ORDER BY p.post_id DESC";
        try (Statement st = conn.createStatement();
             ResultSet rs = st.executeQuery(req)) {
            while (rs.next()) {
                Post post = new Post();
                post.setPostId(rs.getInt("post_id"));
                post.setContent(rs.getString("content"));
                Timestamp ts = rs.getTimestamp("created_at");
                if (ts != null) post.setCreatedAt(ts.toLocalDateTime());
                post.setUserId(rs.getInt("user_id"));
                post.setImagePath(rs.getString("image_path"));
                String uname = rs.getString("username");
                post.setUsername(uname != null ? uname : "Utilisateur inconnu");
                post.setSentiment(rs.getString("sentiment"));
                posts.add(post);
            }
        }
        return posts;
    }

    @Override
    public entities.forum.Post getById(int id) throws SQLException {
        Connection conn = MyDatabase.getInstance().getConnection();
        String req = "SELECT p.*, u.username FROM posts p LEFT JOIN users u ON p.user_id = u.id_user WHERE p.post_id = ?";
        try (PreparedStatement ps = conn.prepareStatement(req)) {
            ps.setInt(1, id);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    Post post = new Post();
                    post.setPostId(rs.getInt("post_id"));
                    post.setContent(rs.getString("content"));
                    Timestamp ts = rs.getTimestamp("created_at");
                    if (ts != null) post.setCreatedAt(ts.toLocalDateTime());
                    post.setUserId(rs.getInt("user_id"));
                    post.setImagePath(rs.getString("image_path"));
                    String uname = rs.getString("username");
                    post.setUsername(uname != null ? uname : "Utilisateur inconnu");
                    post.setSentiment(rs.getString("sentiment"));
                    return post;
                }
            }
        }
        return null;
    }

    private boolean isOwner(int postId, int userId) throws SQLException {
        String req = "SELECT user_id FROM posts WHERE post_id = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, postId);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            return rs.getInt("user_id") == userId;
        }
        return false;
    }

    public String savePostImage(File imageFile) throws Exception {
        return FileStorageService.storeFile(imageFile, FileStorageService.POSTS_DIR);
    }

    /**
     * Méthode utilitaire pour sauvegarder une image à partir d'un chemin
     */
    public String savePostImage(String imagePath) throws Exception {
        return FileStorageService.storeFile(new File(imagePath), FileStorageService.POSTS_DIR);
    }
}
