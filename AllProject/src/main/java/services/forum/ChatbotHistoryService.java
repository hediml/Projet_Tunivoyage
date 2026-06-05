package services.forum;

import entities.forum.ChatbotConversation;
import entities.forum.ChatbotMessage;
import utils.MyDatabase;

import java.sql.Connection;
import java.sql.PreparedStatement;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.sql.Timestamp;
import java.util.ArrayList;
import java.util.List;

public class ChatbotHistoryService {
    private static final String DEFAULT_TITLE = "Nouvelle discussion";

    private Connection getConnection() throws SQLException {
        Connection connection = MyDatabase.getInstance().getConnection();
        if (connection == null) {
            throw new SQLException("Connexion base de donnees indisponible.");
        }
        return connection;
    }

    public ChatbotConversation createConversation(int userId, String title) throws SQLException {
        String sql = "INSERT INTO chatbot_conversations (id_user, title) VALUES (?, ?)";
        try (PreparedStatement ps = getConnection().prepareStatement(sql, Statement.RETURN_GENERATED_KEYS)) {
            ps.setInt(1, userId);
            ps.setString(2, sanitizeTitle(title));
            ps.executeUpdate();

            try (ResultSet rs = ps.getGeneratedKeys()) {
                if (rs.next()) {
                    return getConversationById(rs.getInt(1), userId);
                }
            }
        }
        throw new SQLException("Impossible de creer une discussion chatbot.");
    }

    public List<ChatbotConversation> getConversationsByUser(int userId) throws SQLException {
        String sql = """
                SELECT c.id_chatbot_conversation,
                       c.id_user,
                       c.title,
                       c.created_at,
                       c.updated_at,
                       COALESCE(
                           (
                               SELECT m.content
                               FROM chatbot_messages m
                               WHERE m.id_chatbot_conversation = c.id_chatbot_conversation
                               ORDER BY m.created_at DESC, m.id_chatbot_message DESC
                               LIMIT 1
                           ),
                           ''
                       ) AS last_message_preview,
                       (
                           SELECT COUNT(*)
                           FROM chatbot_messages m
                           WHERE m.id_chatbot_conversation = c.id_chatbot_conversation
                       ) AS message_count
                FROM chatbot_conversations c
                WHERE c.id_user = ?
                ORDER BY c.updated_at DESC, c.id_chatbot_conversation DESC
                """;

        List<ChatbotConversation> conversations = new ArrayList<>();
        try (PreparedStatement ps = getConnection().prepareStatement(sql)) {
            ps.setInt(1, userId);
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    conversations.add(mapConversation(rs));
                }
            }
        }
        return conversations;
    }

    public ChatbotConversation getConversationById(int conversationId, int userId) throws SQLException {
        String sql = """
                SELECT c.id_chatbot_conversation,
                       c.id_user,
                       c.title,
                       c.created_at,
                       c.updated_at,
                       '' AS last_message_preview,
                       0 AS message_count
                FROM chatbot_conversations c
                WHERE c.id_chatbot_conversation = ? AND c.id_user = ?
                """;

        try (PreparedStatement ps = getConnection().prepareStatement(sql)) {
            ps.setInt(1, conversationId);
            ps.setInt(2, userId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    return mapConversation(rs);
                }
            }
        }
        return null;
    }

    public List<ChatbotMessage> getMessagesForConversation(int conversationId, int userId) throws SQLException {
        String sql = """
                SELECT m.id_chatbot_message,
                       m.id_chatbot_conversation,
                       m.sender_role,
                       m.content,
                       m.created_at
                FROM chatbot_messages m
                JOIN chatbot_conversations c
                  ON c.id_chatbot_conversation = m.id_chatbot_conversation
                WHERE m.id_chatbot_conversation = ? AND c.id_user = ?
                ORDER BY m.created_at ASC, m.id_chatbot_message ASC
                """;

        List<ChatbotMessage> messages = new ArrayList<>();
        try (PreparedStatement ps = getConnection().prepareStatement(sql)) {
            ps.setInt(1, conversationId);
            ps.setInt(2, userId);
            try (ResultSet rs = ps.executeQuery()) {
                while (rs.next()) {
                    messages.add(mapMessage(rs));
                }
            }
        }
        return messages;
    }

    public void addMessage(int conversationId, String senderRole, String content) throws SQLException {
        String insertSql = """
                INSERT INTO chatbot_messages (id_chatbot_conversation, sender_role, content)
                VALUES (?, ?, ?)
                """;

        try (PreparedStatement ps = getConnection().prepareStatement(insertSql)) {
            ps.setInt(1, conversationId);
            ps.setString(2, senderRole);
            ps.setString(3, content);
            ps.executeUpdate();
        }

        try (PreparedStatement ps = getConnection().prepareStatement(
                "UPDATE chatbot_conversations SET updated_at = CURRENT_TIMESTAMP WHERE id_chatbot_conversation = ?")) {
            ps.setInt(1, conversationId);
            ps.executeUpdate();
        }

        if ("user".equalsIgnoreCase(senderRole)) {
            updateTitleFromFirstUserMessage(conversationId, content);
        }
    }

    private void updateTitleFromFirstUserMessage(int conversationId, String userMessage) throws SQLException {
        String currentTitle = null;
        try (PreparedStatement ps = getConnection().prepareStatement(
                "SELECT title FROM chatbot_conversations WHERE id_chatbot_conversation = ?")) {
            ps.setInt(1, conversationId);
            try (ResultSet rs = ps.executeQuery()) {
                if (rs.next()) {
                    currentTitle = rs.getString("title");
                }
            }
        }

        if (currentTitle != null && !DEFAULT_TITLE.equalsIgnoreCase(currentTitle.trim())) {
            return;
        }

        try (PreparedStatement ps = getConnection().prepareStatement(
                "UPDATE chatbot_conversations SET title = ? WHERE id_chatbot_conversation = ?")) {
            ps.setString(1, buildTitleFromMessage(userMessage));
            ps.setInt(2, conversationId);
            ps.executeUpdate();
        }
    }

    private String buildTitleFromMessage(String text) {
        if (text == null || text.trim().isEmpty()) {
            return DEFAULT_TITLE;
        }

        String normalized = text.replaceAll("\\s+", " ").trim();
        int maxLength = 45;
        return normalized.length() <= maxLength ? normalized : normalized.substring(0, maxLength) + "...";
    }

    private String sanitizeTitle(String title) {
        if (title == null || title.trim().isEmpty()) {
            return DEFAULT_TITLE;
        }
        return title.trim();
    }

    private ChatbotConversation mapConversation(ResultSet rs) throws SQLException {
        ChatbotConversation conversation = new ChatbotConversation();
        conversation.setIdChatbotConversation(rs.getInt("id_chatbot_conversation"));
        conversation.setUserId(rs.getInt("id_user"));
        conversation.setTitle(rs.getString("title"));
        conversation.setLastMessagePreview(rs.getString("last_message_preview"));
        conversation.setMessageCount(rs.getInt("message_count"));

        Timestamp createdAt = rs.getTimestamp("created_at");
        if (createdAt != null) {
            conversation.setCreatedAt(createdAt.toLocalDateTime());
        }

        Timestamp updatedAt = rs.getTimestamp("updated_at");
        if (updatedAt != null) {
            conversation.setUpdatedAt(updatedAt.toLocalDateTime());
        }
        return conversation;
    }

    private ChatbotMessage mapMessage(ResultSet rs) throws SQLException {
        ChatbotMessage message = new ChatbotMessage();
        message.setIdChatbotMessage(rs.getInt("id_chatbot_message"));
        message.setConversationId(rs.getInt("id_chatbot_conversation"));
        message.setSenderRole(rs.getString("sender_role"));
        message.setContent(rs.getString("content"));

        Timestamp createdAt = rs.getTimestamp("created_at");
        if (createdAt != null) {
            message.setCreatedAt(createdAt.toLocalDateTime());
        }
        return message;
    }
}
