package entities.forum;

import java.time.LocalDateTime;

public class ChatbotMessage {
    private int idChatbotMessage;
    private int conversationId;
    private String senderRole;
    private String content;
    private LocalDateTime createdAt;

    public int getIdChatbotMessage() {
        return idChatbotMessage;
    }

    public void setIdChatbotMessage(int idChatbotMessage) {
        this.idChatbotMessage = idChatbotMessage;
    }

    public int getConversationId() {
        return conversationId;
    }

    public void setConversationId(int conversationId) {
        this.conversationId = conversationId;
    }

    public String getSenderRole() {
        return senderRole;
    }

    public void setSenderRole(String senderRole) {
        this.senderRole = senderRole;
    }

    public String getContent() {
        return content;
    }

    public void setContent(String content) {
        this.content = content;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }

    public void setCreatedAt(LocalDateTime createdAt) {
        this.createdAt = createdAt;
    }

    public boolean isUserMessage() {
        return "user".equalsIgnoreCase(senderRole);
    }
}
