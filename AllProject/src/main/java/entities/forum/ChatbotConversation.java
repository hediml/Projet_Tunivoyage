package entities.forum;

import java.time.LocalDateTime;

public class ChatbotConversation {
    private int idChatbotConversation;
    private int userId;
    private String title;
    private String lastMessagePreview;
    private int messageCount;
    private LocalDateTime createdAt;
    private LocalDateTime updatedAt;

    public int getIdChatbotConversation() {
        return idChatbotConversation;
    }

    public void setIdChatbotConversation(int idChatbotConversation) {
        this.idChatbotConversation = idChatbotConversation;
    }

    public int getUserId() {
        return userId;
    }

    public void setUserId(int userId) {
        this.userId = userId;
    }

    public String getTitle() {
        return title;
    }

    public void setTitle(String title) {
        this.title = title;
    }

    public String getLastMessagePreview() {
        return lastMessagePreview;
    }

    public void setLastMessagePreview(String lastMessagePreview) {
        this.lastMessagePreview = lastMessagePreview;
    }

    public int getMessageCount() {
        return messageCount;
    }

    public void setMessageCount(int messageCount) {
        this.messageCount = messageCount;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }

    public void setCreatedAt(LocalDateTime createdAt) {
        this.createdAt = createdAt;
    }

    public LocalDateTime getUpdatedAt() {
        return updatedAt;
    }

    public void setUpdatedAt(LocalDateTime updatedAt) {
        this.updatedAt = updatedAt;
    }
}
