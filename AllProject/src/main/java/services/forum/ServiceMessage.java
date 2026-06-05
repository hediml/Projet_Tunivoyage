package services.forum;

import entities.forum.Conversation;
import entities.forum.Message;
import services.FileStorageService;
import utils.MyDatabase;

import java.io.File;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.StandardCopyOption;
import java.sql.*;
import java.util.ArrayList;
import java.util.List;
import java.util.Locale;

public class ServiceMessage {
    private Connection cnx = MyDatabase.getInstance().getConnection();
    private static final String UPLOAD_DIR = "uploads/messages/";

    public ServiceMessage() {
        File dir = new File(UPLOAD_DIR);
        if (!dir.exists()) {
            dir.mkdirs();
        }
    }

    public Connection getConnection() {
        return cnx;
    }

    public void envoyer(Message m) throws SQLException {
        String req = "INSERT INTO messages (sender_id, receiver_id, content, created_at, file_path, file_type, file_name, likes_count) VALUES (?, ?, ?, NOW(), ?, ?, ?, 0)";
        PreparedStatement ps = cnx.prepareStatement(req, Statement.RETURN_GENERATED_KEYS);
        ps.setInt(1, m.getSenderId());
        ps.setInt(2, m.getReceiverId());
        ps.setString(3, m.getContent());
        ps.setString(4, m.getFilePath());
        ps.setString(5, m.getFileType());
        ps.setString(6, m.getFileName());
        ps.executeUpdate();

        ResultSet rs = ps.getGeneratedKeys();
        if (rs.next()) {
            m.setIdMessage(rs.getInt(1));
        }
    }

    private String getFileExtension(String filename) {
        int dotIndex = filename.lastIndexOf('.');
        return (dotIndex > 0) ? filename.substring(dotIndex + 1).toLowerCase() : "";
    }

    public List<Message> getConversation(int u1, int u2, int currentUserId) throws SQLException {
        List<Message> list = new ArrayList<>();
        String req = "SELECT m.*, s.username as sender_name, r.username as receiver_name " +
                "FROM messages m JOIN users s ON m.sender_id = s.id_user " +
                "JOIN users r ON m.receiver_id = r.id_user " +
                "WHERE (m.sender_id=? AND m.receiver_id=?) OR (m.sender_id=? AND m.receiver_id=?) " +
                "ORDER BY m.id_message ASC";
        PreparedStatement ps = cnx.prepareStatement(req);
        ps.setInt(1, u1);
        ps.setInt(2, u2);
        ps.setInt(3, u2);
        ps.setInt(4, u1);
        ResultSet rs = ps.executeQuery();
        while (rs.next()) {
            Message m = mapResultSetToMessage(rs);
            m.setLikedByCurrentUser(checkUserLiked(m.getIdMessage(), currentUserId));
            list.add(m);
        }
        return list;
    }

    private Message mapResultSetToMessage(ResultSet rs) throws SQLException {
        Message m = new Message();
        m.setIdMessage(rs.getInt("id_message"));
        m.setSenderId(rs.getInt("sender_id"));
        m.setReceiverId(rs.getInt("receiver_id"));
        m.setContent(rs.getString("content"));
        m.setCreatedAt(rs.getTimestamp("created_at").toLocalDateTime());
        m.setSenderName(rs.getString("sender_name"));
        m.setReceiverName(rs.getString("receiver_name"));
        m.setRead(rs.getBoolean("is_read"));
        m.setFilePath(rs.getString("file_path"));
        m.setFileType(rs.getString("file_type"));
        m.setFileName(rs.getString("file_name"));
        m.setLikesCount(rs.getInt("likes_count"));
        return m;
    }

    public void toggleLike(int messageId, int userId) throws SQLException {
        boolean alreadyLiked = checkUserLiked(messageId, userId);

        if (alreadyLiked) {
            String req = "UPDATE messages SET likes_count = likes_count - 1, " +
                    "liked_by_user_ids = REPLACE(REPLACE(liked_by_user_ids, ?, ''), ',,', ',') " +
                    "WHERE id_message = ?";
            PreparedStatement ps = cnx.prepareStatement(req);
            ps.setString(1, "," + userId + ",");
            ps.setInt(2, messageId);
            ps.executeUpdate();
        } else {
            String req = "UPDATE messages SET likes_count = likes_count + 1, " +
                    "liked_by_user_ids = CONCAT(COALESCE(liked_by_user_ids, ','), ?, ',') " +
                    "WHERE id_message = ?";
            PreparedStatement ps = cnx.prepareStatement(req);
            ps.setString(1, String.valueOf(userId));
            ps.setInt(2, messageId);
            ps.executeUpdate();
        }
    }

    private boolean checkUserLiked(int messageId, int userId) throws SQLException {
        String req = "SELECT liked_by_user_ids FROM messages WHERE id_message = ?";
        PreparedStatement ps = cnx.prepareStatement(req);
        ps.setInt(1, messageId);
        ResultSet rs = ps.executeQuery();
        if (rs.next()) {
            String likedBy = rs.getString("liked_by_user_ids");
            return likedBy != null && likedBy.contains("," + userId + ",");
        }
        return false;
    }

    public boolean aDejaConversation(int u1, int u2) throws SQLException {
        String req = "SELECT COUNT(*) FROM messages WHERE (sender_id=? AND receiver_id=?) OR (sender_id=? AND receiver_id=?)";
        PreparedStatement ps = cnx.prepareStatement(req);
        ps.setInt(1, u1);
        ps.setInt(2, u2);
        ps.setInt(3, u2);
        ps.setInt(4, u1);
        ResultSet rs = ps.executeQuery();
        return rs.next() && rs.getInt(1) > 0;
    }

    public void marquerLu(int senderId, int receiverId) throws SQLException {
        String req = "UPDATE messages SET is_read=1 WHERE sender_id=? AND receiver_id=? AND is_read=0";
        PreparedStatement ps = cnx.prepareStatement(req);
        ps.setInt(1, senderId);
        ps.setInt(2, receiverId);
        ps.executeUpdate();
    }

    public List<Conversation> getConversations(int userId) throws SQLException {
        List<Conversation> list = new ArrayList<>();
        String req = "SELECT DISTINCT " +
                "  CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END as other_id, " +
                "  u.username, " +
                "  (SELECT CASE " +
                "      WHEN COALESCE(TRIM(m2.content), '') <> '' THEN m2.content " +
                "      WHEN LOWER(COALESCE(m2.file_type, '')) LIKE 'audio/%' " +
                "           OR LOWER(COALESCE(m2.file_name, '')) LIKE '%.wav' " +
                "           OR LOWER(COALESCE(m2.file_name, '')) LIKE '%.mp3' " +
                "           OR LOWER(COALESCE(m2.file_name, '')) LIKE '%.ogg' " +
                "           OR LOWER(COALESCE(m2.file_name, '')) LIKE '%.m4a' " +
                "           OR LOWER(COALESCE(m2.file_name, '')) LIKE '%.aac' " +
                "           OR LOWER(COALESCE(m2.file_name, '')) LIKE '%.webm' " +
                "           THEN 'Message vocal' " +
                "      WHEN COALESCE(m2.file_path, '') <> '' THEN CONCAT('Fichier: ', COALESCE(m2.file_name, 'Fichier')) " +
                "      ELSE '' END " +
                "    FROM messages m2 WHERE " +
                "    ((m2.sender_id = ? AND m2.receiver_id = other_id) OR (m2.sender_id = other_id AND m2.receiver_id = ?)) " +
                "    ORDER BY m2.created_at DESC LIMIT 1) as last_msg, " +
                "  (SELECT created_at FROM messages m3 WHERE " +
                "    ((m3.sender_id = ? AND m3.receiver_id = other_id) OR (m3.sender_id = other_id AND m3.receiver_id = ?)) " +
                "    ORDER BY m3.created_at DESC LIMIT 1) as last_date, " +
                "  (SELECT COUNT(*) FROM messages m4 WHERE m4.sender_id = other_id AND m4.receiver_id = ? AND m4.is_read = 0) as unread " +
                "FROM messages m " +
                "JOIN users u ON u.id_user = CASE WHEN m.sender_id = ? THEN m.receiver_id ELSE m.sender_id END " +
                "WHERE m.sender_id = ? OR m.receiver_id = ? " +
                "ORDER BY last_date DESC";

        PreparedStatement ps = cnx.prepareStatement(req);
        for (int i = 1; i <= 9; i++) {
            ps.setInt(i, userId);
        }

        ResultSet rs = ps.executeQuery();
        while (rs.next()) {
            Conversation c = new Conversation();
            c.setOtherUserId(rs.getInt("other_id"));
            c.setOtherUsername(rs.getString("username"));
            c.setLastMessage(rs.getString("last_msg"));
            Timestamp ts = rs.getTimestamp("last_date");
            if (ts != null) {
                c.setLastMessageDate(ts.toLocalDateTime());
            }
            c.setUnreadCount(rs.getInt("unread"));
            list.add(c);
        }
        return list;
    }

    public int getUnreadTotal(int userId) throws SQLException {
        String req = "SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = 0";
        PreparedStatement ps = cnx.prepareStatement(req);
        ps.setInt(1, userId);
        ResultSet rs = ps.executeQuery();
        return rs.next() ? rs.getInt(1) : 0;
    }

    public void supprimerMessageEnvoye(int messageId, int currentUserId) throws SQLException {
        String selectReq = "SELECT sender_id, file_path FROM messages WHERE id_message = ?";
        try (PreparedStatement ps = cnx.prepareStatement(selectReq)) {
            ps.setInt(1, messageId);
            try (ResultSet rs = ps.executeQuery()) {
                if (!rs.next()) {
                    throw new SQLException("Message introuvable.");
                }

                int senderId = rs.getInt("sender_id");
                String filePath = rs.getString("file_path");
                if (senderId != currentUserId) {
                    throw new SQLException("Vous ne pouvez supprimer que vos propres messages.");
                }

                String deleteReq = "DELETE FROM messages WHERE id_message = ?";
                try (PreparedStatement del = cnx.prepareStatement(deleteReq)) {
                    del.setInt(1, messageId);
                    del.executeUpdate();
                }

                if (filePath != null && !filePath.trim().isEmpty()) {
                    FileStorageService.deleteFile(filePath);
                }
            }
        }
    }

    public String uploadFile(File sourceFile, int messageId) throws Exception {
        String subdir = FileStorageService.MESSAGES_DIR;
        File normalizedSource = ensureKnownAudioExtension(sourceFile);
        return FileStorageService.storeFile(normalizedSource, subdir);
    }

    public File getFileFromUrl(String fileUrl) {
        String localPath = FileStorageService.urlToLocalPath(fileUrl);
        return localPath != null ? new File(localPath) : null;
    }

    private File ensureKnownAudioExtension(File sourceFile) {
        if (sourceFile == null) {
            return null;
        }

        String lower = sourceFile.getName().toLowerCase(Locale.ROOT);
        if (lower.endsWith(".wav") || lower.endsWith(".mp3") || lower.endsWith(".ogg")
                || lower.endsWith(".m4a") || lower.endsWith(".aac") || lower.endsWith(".webm")) {
            return sourceFile;
        }

        String ext = detectAudioExtension(sourceFile);
        if (ext == null) {
            return sourceFile;
        }

        try {
            Path temp = Files.createTempFile("voice_upload_", ext);
            Files.copy(sourceFile.toPath(), temp, StandardCopyOption.REPLACE_EXISTING);
            temp.toFile().deleteOnExit();
            return temp.toFile();
        } catch (Exception ignored) {
            return sourceFile;
        }
    }

    private String detectAudioExtension(File file) {
        try {
            byte[] header = Files.readAllBytes(file.toPath());
            if (header.length >= 12
                    && header[0] == 'R' && header[1] == 'I' && header[2] == 'F' && header[3] == 'F'
                    && header[8] == 'W' && header[9] == 'A' && header[10] == 'V' && header[11] == 'E') {
                return ".wav";
            }
            if (header.length >= 4
                    && header[0] == 'O' && header[1] == 'g' && header[2] == 'g' && header[3] == 'S') {
                return ".ogg";
            }
            if (header.length >= 3
                    && header[0] == 'I' && header[1] == 'D' && header[2] == '3') {
                return ".mp3";
            }
        } catch (Exception ignored) {
        }
        return null;
    }
}
