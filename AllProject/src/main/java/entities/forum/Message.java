package entities.forum;

import java.time.LocalDateTime;

public class Message {
    private int idMessage, senderId, receiverId;
    private String content, senderName, receiverName;
    private LocalDateTime createdAt;
    private boolean isRead;

    // New fields for file sharing and likes
    private String filePath; // Path to stored file
    private String fileType; // "IMAGE", "PDF", or null
    private String fileName; // Original filename
    private int likesCount;
    private boolean likedByCurrentUser; // Transient field for UI

    public Message() {
    }

    public Message(int senderId, int receiverId, String content) {
        this.senderId = senderId;
        this.receiverId = receiverId;
        this.content = content;
    }

    // Existing getters/setters...
    public int getIdMessage() {
        return idMessage;
    }

    public void setIdMessage(int id) {
        this.idMessage = id;
    }

    public int getSenderId() {
        return senderId;
    }

    public void setSenderId(int id) {
        this.senderId = id;
    }

    public int getReceiverId() {
        return receiverId;
    }

    public void setReceiverId(int id) {
        this.receiverId = id;
    }

    public String getContent() {
        return content;
    }

    public void setContent(String c) {
        this.content = c;
    }

    public String getSenderName() {
        return senderName;
    }

    public void setSenderName(String n) {
        this.senderName = n;
    }

    public String getReceiverName() {
        return receiverName;
    }

    public void setReceiverName(String n) {
        this.receiverName = n;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }

    public void setCreatedAt(LocalDateTime d) {
        this.createdAt = d;
    }

    public boolean isRead() {
        return isRead;
    }

    public void setRead(boolean r) {
        this.isRead = r;
    }

    // New getters/setters for file sharing
    public String getFilePath() {
        return filePath;
    }

    public void setFilePath(String path) {
        this.filePath = path;
    }

    public String getFileType() {
        return fileType;
    }

    public void setFileType(String type) {
        this.fileType = type;
    }

    public String getFileName() {
        return fileName;
    }

    public void setFileName(String name) {
        this.fileName = name;
    }

    public int getLikesCount() {
        return likesCount;
    }

    public void setLikesCount(int count) {
        this.likesCount = count;
    }

    public boolean isLikedByCurrentUser() {
        return likedByCurrentUser;
    }

    public void setLikedByCurrentUser(boolean liked) {
        this.likedByCurrentUser = liked;
    }

    public boolean hasAttachment() {
        return filePath != null && !filePath.isEmpty();
    }

    public boolean isImage() {
        return "IMAGE".equals(fileType);
    }

    public boolean isPdf() {
        return "PDF".equals(fileType);
    }

    public boolean isAudio() {
        if (fileType != null && fileType.toLowerCase().startsWith("audio/")) {
            return true;
        }
        if (fileName == null) {
            return false;
        }
        String lower = fileName.toLowerCase();
        return lower.endsWith(".wav")
                || lower.endsWith(".mp3")
                || lower.endsWith(".ogg")
                || lower.endsWith(".m4a")
                || lower.endsWith(".aac")
                || lower.endsWith(".webm");
    }
}
