package entities.forum;

import java.time.LocalDateTime;

public class Post {
    private int postId;
    private String content;
    private LocalDateTime createdAt;
    private int userId;
    private String imagePath;
    private String username;
    private String sentiment; // joy, sadness, anger, fear, neutral

    public Post() {
    }

    public Post(String content, int userId, String imagePath) {
        this.content = content;
        this.userId = userId;
        this.imagePath = imagePath;
    }

    public Post(String content, int userId, String imagePath, String sentiment) {
        this.content = content;
        this.userId = userId;
        this.imagePath = imagePath;
        this.sentiment = sentiment;
    }

    // Getters/Setters compact
    public int getPostId() {
        return postId;
    }

    public void setPostId(int postId) {
        this.postId = postId;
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

    public int getUserId() {
        return userId;
    }

    public void setUserId(int userId) {
        this.userId = userId;
    }

    public String getImagePath() {
        return imagePath;
    }

    public void setImagePath(String imagePath) {
        this.imagePath = imagePath;
    }

    public String getUsername() {
        return username;
    }

    public void setUsername(String username) {
        this.username = username;
    }

    public String getSentiment() {
        return sentiment;
    }

    public void setSentiment(String sentiment) {
        this.sentiment = sentiment;
    }
}
