package entities.forum;

import java.time.LocalDateTime;
import java.util.ArrayList;
import java.util.List;

public class Comment {
    private int idComments, postId, userId;
    private String content, username;
    private LocalDateTime createdAt;
    private Integer parentCommentId;
    private List<Comment> replies = new ArrayList<>();

    public Comment() {
    }

    public Comment(int postId, int userId, String content, Integer parentId) {
        this.postId = postId;
        this.userId = userId;
        this.content = content;
        this.parentCommentId = parentId;
    }

    // Getters/Setters
    public int getIdComments() {
        return idComments;
    }

    public void setIdComments(int id) {
        this.idComments = id;
    }

    public int getPostId() {
        return postId;
    }

    public void setPostId(int id) {
        this.postId = id;
    }

    public int getUserId() {
        return userId;
    }

    public void setUserId(int id) {
        this.userId = id;
    }

    public String getContent() {
        return content;
    }

    public void setContent(String c) {
        this.content = c;
    }

    public LocalDateTime getCreatedAt() {
        return createdAt;
    }

    public void setCreatedAt(LocalDateTime d) {
        this.createdAt = d;
    }

    public Integer getParentCommentId() {
        return parentCommentId;
    }

    public void setParentCommentId(Integer id) {
        this.parentCommentId = id;
    }

    public String getUsername() {
        return username;
    }

    public void setUsername(String u) {
        this.username = u;
    }

    public List<Comment> getReplies() {
        return replies;
    }

    public void setReplies(List<Comment> r) {
        this.replies = r;
    }

    public boolean isReply() {
        return parentCommentId != null;
    }

}
