package services.forum;

import entities.forum.Comment;
import entities.utilisateur.User;
import entities.forum.Post;
import services.IService;
import services.utilisateur.ServiceUser;
import utils.MyDatabase;

import java.sql.*;
import java.util.ArrayList;
import java.util.List;

public class ServiceComment implements services.IService<entities.forum.Comment> {

    private Connection connection;
    private ServicePost servicePost; // Instance de ServicePost

    public ServiceComment() {
        connection = MyDatabase.getInstance().getConnection();
        servicePost = new ServicePost(); // Initialisation

    }

    @Override
    public void ajouter(entities.forum.Comment comment) throws SQLException {
        Connection conn = MyDatabase.getInstance().getConnection();
        String req = "INSERT INTO comments (post_id, user_id, content, created_at, parent_comment_id) VALUES (?, ?, ?, NOW(), ?)";
        try (PreparedStatement ps = conn.prepareStatement(req)) {
            ps.setInt(1, comment.getPostId());
            ps.setInt(2, comment.getUserId());
            ps.setString(3, comment.getContent());

            if (comment.getParentCommentId() != null) {
                ps.setInt(4, comment.getParentCommentId());
            } else {
                ps.setNull(4, Types.INTEGER);
            }

            ps.executeUpdate();
            System.out.println("DEBUG: Commentaire ajouté en DB par user " + comment.getUserId());
        } catch (SQLException e) {
            System.err.println("ERREUR SQL ajouter commentaire: " + e.getMessage());
            throw e;
        }
    }

    @Override
    public void modifier(entities.forum.Comment comment) throws SQLException {
        User currentUser = ServiceUser.getCurrentUser();
        if (currentUser == null) {
            throw new SQLException("Vous devez etre connecte !");
        }

        boolean isAdmin = currentUser.isAdmin();
        boolean isOwner = isCommentOwner(comment.getIdComments(), currentUser.getIdUser());

        if (!isAdmin && !isOwner) {
            throw new SQLException("Vous ne pouvez modifier que vos propres commentaires !");
        }

        String req = "UPDATE comments SET content = ? WHERE id_comments = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setString(1, comment.getContent());
        ps.setInt(2, comment.getIdComments());
        ps.executeUpdate();
        System.out.println("Commentaire modifié avec succès !");
    }

    @Override
    public void supprimer(int id) throws SQLException {
        Comment comment = getById(id);
        if (comment == null) {
            throw new SQLException("Commentaire inexistant !");
        }

        User currentUser = services.utilisateur.ServiceUser.getCurrentUser();
        if (currentUser == null) {
            throw new SQLException("Vous devez être connecté !");
        }

        // Vérifier si admin, propriétaire du commentaire, ou propriétaire du post
        boolean isAdmin = currentUser.isAdmin();
        boolean isCommentOwner = comment.getUserId() == currentUser.getIdUser();
        boolean isPostOwner = isPostOwner(comment.getPostId(), currentUser.getIdUser());

        if (!isAdmin && !isCommentOwner && !isPostOwner) {
            throw new SQLException("Vous ne pouvez supprimer que vos commentaires ou ceux sur vos posts !");
        }

        supprimerReplies(id);

        String req = "DELETE FROM comments WHERE id_comments = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ps.executeUpdate();
        System.out.println("Commentaire supprimé avec succès !");
    }

    @Override
    public List<entities.forum.Comment> recuperer() throws SQLException {
        List<Comment> comments = new ArrayList<>();
        String req = "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id_user ORDER BY c.created_at DESC";
        Statement st = connection.createStatement();
        ResultSet rs = st.executeQuery(req);

        while (rs.next()) {
            comments.add(mapResultSetToComment(rs));
        }
        return comments;
    }

    @Override
    public entities.forum.Comment getById(int id) throws SQLException {
        String req = "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id_user WHERE c.id_comments = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, id);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            return mapResultSetToComment(rs);
        }
        return null;
    }

    public List<Comment> getByPost(int postId) throws SQLException {
        List<Comment> comments = new ArrayList<>();
        String req = "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id_user WHERE c.post_id = ? AND c.parent_comment_id IS NULL ORDER BY c.created_at ASC";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, postId);
        ResultSet rs = ps.executeQuery();

        while (rs.next()) {
            Comment comment = mapResultSetToComment(rs);
            comment.setReplies(getReplies(comment.getIdComments()));
            comments.add(comment);
        }
        return comments;
    }

    private List<Comment> getReplies(int parentId) throws SQLException {
        List<Comment> replies = new ArrayList<>();
        String req = "SELECT c.*, u.username FROM comments c JOIN users u ON c.user_id = u.id_user WHERE c.parent_comment_id = ? ORDER BY c.created_at ASC";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, parentId);
        ResultSet rs = ps.executeQuery();

        while (rs.next()) {
            replies.add(mapResultSetToComment(rs));
        }
        return replies;
    }

    private void supprimerReplies(int parentId) throws SQLException {
        String reqSelect = "SELECT id_comments FROM comments WHERE parent_comment_id = ?";
        PreparedStatement psSelect = connection.prepareStatement(reqSelect);
        psSelect.setInt(1, parentId);
        ResultSet rs = psSelect.executeQuery();

        while (rs.next()) {
            int replyId = rs.getInt("id_comments");
            supprimerReplies(replyId);

            String reqDelete = "DELETE FROM comments WHERE id_comments = ?";
            PreparedStatement psDelete = connection.prepareStatement(reqDelete);
            psDelete.setInt(1, replyId);
            psDelete.executeUpdate();
        }
    }

    private Comment mapResultSetToComment(ResultSet rs) throws SQLException {
        Comment comment = new Comment();
        comment.setIdComments(rs.getInt("id_comments"));
        comment.setPostId(rs.getInt("post_id"));
        comment.setUserId(rs.getInt("user_id"));
        comment.setContent(rs.getString("content"));
        comment.setCreatedAt(rs.getTimestamp("created_at").toLocalDateTime());

        int parentId = rs.getInt("parent_comment_id");
        if (!rs.wasNull()) {
            comment.setParentCommentId(parentId);
        }

        comment.setUsername(rs.getString("username"));
        return comment;
    }

    private boolean isCommentOwner(int commentId, int userId) throws SQLException {
        String req = "SELECT user_id FROM comments WHERE id_comments = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, commentId);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            return rs.getInt("user_id") == userId;
        }
        return false;
    }

    private boolean isPostOwner(int postId, int userId) throws SQLException {
        String req = "SELECT user_id FROM posts WHERE post_id = ?";
        PreparedStatement ps = connection.prepareStatement(req);
        ps.setInt(1, postId);
        ResultSet rs = ps.executeQuery();

        if (rs.next()) {
            return rs.getInt("user_id") == userId;
        }
        return false;
    }

}
