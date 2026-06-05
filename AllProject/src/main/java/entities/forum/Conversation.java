package entities.forum;

import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.time.temporal.ChronoUnit;

public class Conversation {
    private int otherUserId;
    private String otherUsername;
    private String lastMessage;
    private LocalDateTime lastMessageDate;
    private int unreadCount;
    private boolean isOnline;

    public Conversation() {
    }

    public int getOtherUserId() {
        return otherUserId;
    }

    public void setOtherUserId(int id) {
        this.otherUserId = id;
    }

    public String getOtherUsername() {
        return otherUsername;
    }

    public void setOtherUsername(String u) {
        this.otherUsername = u;
    }

    public String getLastMessage() {
        return lastMessage;
    }

    public void setLastMessage(String m) {
        this.lastMessage = m;
    }

    public LocalDateTime getLastMessageDate() {
        return lastMessageDate;
    }

    public void setLastMessageDate(LocalDateTime d) {
        this.lastMessageDate = d;
    }

    public int getUnreadCount() {
        return unreadCount;
    }

    public void setUnreadCount(int c) {
        this.unreadCount = c;
    }

    public boolean isOnline() {
        return isOnline;
    }

    public void setOnline(boolean o) {
        this.isOnline = o;
    }

    public String getFormattedTime() {
        if (lastMessageDate == null)
            return "";
        long days = ChronoUnit.DAYS.between(lastMessageDate, LocalDateTime.now());
        if (days == 0)
            return lastMessageDate.format(DateTimeFormatter.ofPattern("HH:mm"));
        if (days == 1)
            return "Hier";
        return lastMessageDate.format(DateTimeFormatter.ofPattern("dd/MM"));
    }
}
