package controllers.forum;

import entities.utilisateur.User;
import javafx.application.Platform;
import javafx.fxml.FXML;
import javafx.fxml.FXMLLoader;
import javafx.geometry.Pos;
import javafx.scene.Parent;
import javafx.scene.Scene;
import javafx.scene.Node;
import javafx.scene.control.*;
import javafx.scene.image.Image;
import javafx.scene.image.ImageView;
import javafx.scene.layout.*;
import javafx.scene.media.Media;
import javafx.scene.media.MediaPlayer;
import javafx.scene.input.MouseEvent;
import javafx.animation.Timeline;
import javafx.animation.KeyFrame;
import javafx.stage.FileChooser;
import javafx.stage.Stage;
import services.FileStorageService;
import services.forum.ServiceMessage;
import services.utilisateur.ServiceUser;
import services.SmartReplyService;
import services.forum.GroqAiService;
import services.reclamation.AudioRecorderService;
import entities.forum.Message;
import java.sql.PreparedStatement;

import javax.sound.sampled.AudioInputStream;
import javax.sound.sampled.AudioSystem;
import javax.sound.sampled.Clip;
import javax.sound.sampled.UnsupportedAudioFileException;

import java.awt.Desktop;
import java.io.File;
import java.io.IOException;
import java.io.InputStream;
import java.net.URL;
import java.nio.file.Files;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.nio.file.StandardCopyOption;
import java.sql.SQLException;
import java.time.format.DateTimeFormatter;
import java.util.List;

public class MessagerieController {
    @FXML
    private VBox messagesContainer;
    @FXML
    private ScrollPane scrollPane;
    @FXML
    private TextField txtMessage;
    @FXML
    private Label lblInfo, lblNom;
    @FXML
    private Label lblAvatar, lblStatus;
    @FXML
    private Button btnEnvoyer;
    @FXML
    private HBox hboxSuggestions;
    @FXML
    private ScrollPane scrollSuggestions;
    @FXML
    private Button btnAttach; // Reference to attachment button
    @FXML
    private Button btnVoice;

    private User correspondant;
    private User currentUser = services.utilisateur.ServiceUser.getCurrentUser();
    private final services.forum.ServiceMessage msgService = new services.forum.ServiceMessage();
    private final SmartReplyService smartReplyService = new SmartReplyService();
    private final GroqAiService groqAiService = new GroqAiService();
    private boolean premiereFois = false;
    private int lastSuggestedMessageId = -1;
    private File selectedFile = null; // For pending file attachment
    private final AudioRecorderService audioRecorderService = new AudioRecorderService();

    @FXML
    private Button btnAiAssistant;

    private String lastState = "";
    private javafx.animation.Timeline refreshTimeline;
    private MediaPlayer activeVoicePlayer;
    private Clip activeVoiceClip;
    private Timeline activeVoiceTimeline;
    private Button activeVoicePlayButton;
    private static final int[] VOICE_WAVE_BARS = {10, 18, 25, 15, 22, 28, 17, 11, 20, 30, 19, 13, 24, 16, 9};

    public void setCorrespondant(User u) {
        this.correspondant = u;
        if (lblNom != null)
            lblNom.setText(u.getUsername());
        if (lblAvatar != null)
            lblAvatar.setText(u.getUsername().substring(0, 1).toUpperCase());
        if (lblStatus != null)
            lblStatus.setText("En ligne");
        chargerConversation();

        // RafraÃ®chissement auto
        if (refreshTimeline != null) refreshTimeline.stop();
        refreshTimeline = new javafx.animation.Timeline(new javafx.animation.KeyFrame(javafx.util.Duration.seconds(3), e -> {
            chargerConversation();
        }));
        refreshTimeline.setCycleCount(javafx.animation.Timeline.INDEFINITE);
        refreshTimeline.play();
    }

    private void chargerConversation() {
        if (messagesContainer == null)
            return;
        try {
            java.util.List<entities.forum.Message> messages = msgService.getConversation(currentUser.getIdUser(),
                    correspondant.getIdUser(), currentUser.getIdUser());
                    
            String currentState = messages.stream()
                    .map(m -> String.valueOf(m.getIdMessage()))
                    .collect(java.util.stream.Collectors.joining("|"));
                    
            if (currentState.equals(lastState)) return;
            lastState = currentState;
            
            stopActiveVoicePlayer();
            messagesContainer.getChildren().clear();

            if (messages.isEmpty()) {
                premiereFois = true;
                if (lblInfo != null) {
                    lblInfo.setText("\uD83D\uDC4B C'est la 1ere fois que vous discutez avec " + correspondant.getUsername());
                    lblInfo.setManaged(true);
                    lblInfo.setVisible(true);
                }
            } else {
                premiereFois = false;
                if (lblInfo != null) {
                    lblInfo.setManaged(false);
                    lblInfo.setVisible(false);
                }
                messages.forEach(this::ajouterMessageBubble);
                Platform.runLater(() -> scrollPane.setVvalue(1.0));

                // Smart Reply logic
                entities.forum.Message lastMsg = messages.get(messages.size() - 1);
                if (lastMsg.getSenderId() != currentUser.getIdUser()) {
                    if (lastMsg.getIdMessage() != lastSuggestedMessageId) {
                        lastSuggestedMessageId = lastMsg.getIdMessage();
                        loadSmartReplySuggestions(messages);
                    }
                } else {
                    hideSuggestions();
                    lastSuggestedMessageId = -1;
                }
            }
        } catch (SQLException e) {
            e.printStackTrace();
        }
    }

    private void ajouterMessageBubble(Message m) {
        boolean isMoi = m.getSenderId() == currentUser.getIdUser();

        // Main container
        VBox messageWrapper = new VBox(5);
        messageWrapper.setAlignment(isMoi ? Pos.CENTER_RIGHT : Pos.CENTER_LEFT);
        messageWrapper.setPadding(new javafx.geometry.Insets(5, 10, 5, 10));

        // Bubble container
        VBox msgBox = new VBox(5);
        msgBox.setStyle(
                "-fx-background-color: " + (isMoi ? "linear-gradient(to right, #4caf50, #1b5e20)" : "#c8e6c9") + "; " +
                        "-fx-padding: 10; -fx-background-radius: 15; -fx-max-width: 350;");
        msgBox.setAlignment(isMoi ? Pos.CENTER_RIGHT : Pos.CENTER_LEFT);

        // File attachment (if exists)
        if (m.hasAttachment()) {
            if (m.isImage()) {
                // Display image thumbnail
                try {
                    String filePath = m.getFilePath();
                    String accessibleUri = FileStorageService.toAccessibleUri(filePath);
                    Image image = new Image(accessibleUri, true);

                    ImageView imgView = new ImageView(image);
                    imgView.setFitWidth(250);
                    imgView.setPreserveRatio(true);
                    imgView.setStyle("-fx-cursor: hand; -fx-background-radius: 10;");

                    // Click to open full image
                    imgView.setOnMouseClicked(ev -> openFile(filePath));
                    msgBox.getChildren().add(imgView);

                } catch (Exception ex) {
                    // Fallback si l'image ne peut pas Ãªtre chargÃ©e
                    Label lblImage = new Label("\uD83D\uDDBC\uFE0F " + (m.getFileName() != null ? m.getFileName() : "Image"));
                    lblImage.setStyle("-fx-text-fill: " + (isMoi ? "white" : "#1b5e20") + "; -fx-cursor: hand;");
                    lblImage.setOnMouseClicked(ev -> openFile(m.getFilePath()));
                    msgBox.getChildren().add(lblImage);
                }

            } else if (m.isPdf()) {
                // PDF display
                HBox pdfBox = new HBox(10);
                pdfBox.setAlignment(Pos.CENTER_LEFT);
                pdfBox.setStyle(
                        "-fx-cursor: hand; -fx-background-color: rgba(255,255,255,0.2); -fx-padding: 8; -fx-background-radius: 8;");

                Label pdfIcon = new Label("\uD83D\uDCC4");
                pdfIcon.setStyle("-fx-font-size: 24;");

                VBox pdfInfo = new VBox(2);
                Label lblPdfName = new Label(m.getFileName() != null ? m.getFileName() : "Document.pdf");
                lblPdfName.setStyle("-fx-text-fill: " + (isMoi ? "white" : "#1b5e20")
                        + "; -fx-font-weight: bold; -fx-font-size: 12;");
                Label lblPdfClick = new Label("Cliquez pour ouvrir");
                lblPdfClick.setStyle("-fx-text-fill: " + (isMoi ? "#c8e6c9" : "#4caf50") + "; -fx-font-size: 10;");
                pdfInfo.getChildren().addAll(lblPdfName, lblPdfClick);

                                pdfBox.getChildren().addAll(pdfIcon, pdfInfo);
                pdfBox.setOnMouseClicked(ev -> openFile(m.getFilePath()));
                msgBox.getChildren().add(pdfBox);
            } else if (m.isAudio()) {
                msgBox.getChildren().add(buildInlineAudioPlayer(m, isMoi));
            }
        }

        // Text content (if exists)
        if (m.getContent() != null && !m.getContent().trim().isEmpty()) {
            Label lblContent = new Label(m.getContent());
            lblContent.setWrapText(true);
            lblContent.setStyle("-fx-text-fill: " + (isMoi ? "white" : "#1b5e20") + "; -fx-font-size: 13;");
            msgBox.getChildren().add(lblContent);
        }

        // Time and Like row
        HBox bottomRow = new HBox(10);
        bottomRow.setAlignment(isMoi ? Pos.CENTER_RIGHT : Pos.CENTER_LEFT);

        // Like button
        Button btnLike = new Button(m.isLikedByCurrentUser() ? "\u2764\uFE0F" : "\uD83E\uDD0D");
        btnLike.setStyle("-fx-background-color: transparent; -fx-font-size: 12; -fx-cursor: hand; -fx-padding: 0;");
        if (m.getLikesCount() > 0) {
            btnLike.setText((m.isLikedByCurrentUser() ? "\u2764\uFE0F" : "\uD83E\uDD0D") + " " + m.getLikesCount());
        }
        btnLike.setOnAction(e -> {
            try {
                msgService.toggleLike(m.getIdMessage(), currentUser.getIdUser());
                chargerConversation(); // Refresh to show updated like status
            } catch (SQLException ex) {
                ex.printStackTrace();
            }
        });

        Label lblTime = new Label(m.getCreatedAt().format(DateTimeFormatter.ofPattern("HH:mm")));
        lblTime.setStyle("-fx-text-fill: " + (isMoi ? "#c8e6c9" : "#1b5e20") + "; -fx-font-size: 9;");

        Button btnDelete = new Button("Supprimer");
        btnDelete.setStyle("-fx-background-color: transparent; -fx-text-fill: "
                + (isMoi ? "#ffcdd2" : "#c62828")
                + "; -fx-font-size: 10; -fx-cursor: hand; -fx-padding: 0;");
        btnDelete.setOnAction(e -> onDeleteMessage(m));

        if (isMoi) {
            bottomRow.getChildren().addAll(lblTime, btnLike, btnDelete);
        } else {
            bottomRow.getChildren().addAll(btnLike, lblTime);
        }

        msgBox.getChildren().add(bottomRow);
        messageWrapper.getChildren().add(msgBox);
        messagesContainer.getChildren().add(messageWrapper);
    }

    /**
     * Ouvre un fichier ou une URL dans l'application appropriÃ©e
     * Supporte les URLs HTTP (htdocs) et les chemins locaux
     */
    private void openFile(String filePath) {
        if (filePath == null || filePath.trim().isEmpty()) {
            showAlert("Erreur", "Chemin de fichier invalide");
            return;
        }

        try {
            String accessibleUri = FileStorageService.toAccessibleUri(filePath);
            String localPath = FileStorageService.urlToLocalPath(filePath);

            if (localPath != null) {
                File file = new File(localPath);
                if (file.exists()) {
                    Desktop.getDesktop().open(file);
                    return;
                }
            }

            if (accessibleUri != null && (accessibleUri.startsWith("http://")
                    || accessibleUri.startsWith("https://")
                    || accessibleUri.startsWith("file:"))) {
                Desktop.getDesktop().browse(new java.net.URI(accessibleUri));
            } else {
                showAlert("Fichier introuvable",
                        "Le fichier n'existe plus sur le disque.\nChemin: " + filePath);
            }

        } catch (java.net.URISyntaxException e) {
            showAlert("Erreur", "URL invalide: " + e.getMessage());
        } catch (IOException e) {
            showAlert("Erreur", "Impossible d'ouvrir le fichier: " + e.getMessage());
        } catch (Exception e) {
            showAlert("Erreur", "Erreur inattendue: " + e.getMessage());
        }
    }

    @FXML
    void envoyerMessage() {
        String txt = txtMessage.getText().trim();

        // If no text and no file, don't send
        if (txt.isEmpty() && selectedFile == null) {
            return;
        }
        if (btnEnvoyer != null && btnEnvoyer.isDisabled()) {
            return;
        }
        if (btnEnvoyer != null) {
            btnEnvoyer.setDisable(true);
        }

        try {
            if (selectedFile != null) {
                ensureAudioFileReady(selectedFile);
            }

            Message m = new Message(currentUser.getIdUser(), correspondant.getIdUser(), txt);
            boolean audioAttachment = false;

            // Handle file attachment BEFORE inserting
            if (selectedFile != null) {
                // Determine file type
                String fileName = selectedFile.getName().toLowerCase();
                if (fileName.endsWith(".jpg") || fileName.endsWith(".jpeg") ||
                        fileName.endsWith(".png") || fileName.endsWith(".gif") || fileName.endsWith(".bmp")) {
                    m.setFileType("IMAGE");
                } else if (fileName.endsWith(".pdf")) {
                    m.setFileType("PDF");
                } else if (fileName.endsWith(".wav") || fileName.endsWith(".mp3") || fileName.endsWith(".ogg")
                        || fileName.endsWith(".m4a") || fileName.endsWith(".aac") || fileName.endsWith(".webm")) {
                    audioAttachment = true;
                    String mimeType = Files.probeContentType(selectedFile.toPath());
                    m.setFileType(mimeType != null && !mimeType.trim().isEmpty() ? mimeType : "audio/wav");
                }
                m.setFileName(selectedFile.getName());
                if (audioAttachment && (m.getContent() == null || m.getContent().trim().isEmpty())) {
                    m.setContent("\uD83C\uDFA4 Message vocal");
                }

                // Create a temporary path first (we'll update it after getting message ID)
                // Actually, we need to insert first to get ID, then update with file path
            }

            // Insert message first
            msgService.envoyer((entities.forum.Message) m);

            // If there's a file, upload it now that we have the message ID
            if (selectedFile != null) {
                String storedPath = msgService.uploadFile(selectedFile, m.getIdMessage());

                // Update the message with file path
                String updateReq = "UPDATE messages SET file_path = ? WHERE id_message = ?";
                PreparedStatement ps = msgService.getConnection().prepareStatement(updateReq);
                ps.setString(1, storedPath);
                ps.setInt(2, m.getIdMessage());
                ps.executeUpdate();

                m.setFilePath(storedPath);
            }

            // Clear inputs
            txtMessage.clear();
            clearAttachment();

            if (premiereFois && lblInfo != null) {
                lblInfo.setVisible(false);
                lblInfo.setManaged(false);
                premiereFois = false;
            }

            // Refresh from DB (single source of truth) to avoid duplicates/misalignment
            lastState = "";
            chargerConversation();
            hideSuggestions();
            lastSuggestedMessageId = -1;
            Platform.runLater(() -> scrollPane.setVvalue(1.0));

        } catch (Exception ex) {
            ex.printStackTrace();
            showAlert("Erreur d'envoi", "Impossible d'envoyer le message: " + ex.getMessage());
        } finally {
            if (btnEnvoyer != null) {
                btnEnvoyer.setDisable(false);
            }
        }
    }

    private void ensureAudioFileReady(File file) throws Exception {
        if (file == null) {
            return;
        }
        String lower = file.getName().toLowerCase();
        if (!(lower.endsWith(".wav") || lower.endsWith(".mp3") || lower.endsWith(".ogg")
                || lower.endsWith(".m4a") || lower.endsWith(".aac") || lower.endsWith(".webm"))) {
            return;
        }

        long lastSize = -1L;
        for (int i = 0; i < 12; i++) {
            if (!file.exists()) {
                Thread.sleep(80);
                continue;
            }
            long size = file.length();
            if (size > 44 && size == lastSize) {
                if (lower.endsWith(".wav")) {
                    try (AudioInputStream ignored = AudioSystem.getAudioInputStream(file)) {
                        return;
                    } catch (UnsupportedAudioFileException wavNotReady) {
                        // Keep waiting a bit more for WAV header finalization.
                    }
                } else {
                    return;
                }
            }
            lastSize = size;
            Thread.sleep(80);
        }
    }

    @FXML
    void joindreFichier() {
        FileChooser fileChooser = new FileChooser();
        fileChooser.setTitle("Choisir un fichier");

        // Add filters for images and PDFs
        FileChooser.ExtensionFilter imageFilter = new FileChooser.ExtensionFilter("Images", "*.jpg", "*.jpeg", "*.png",
                "*.gif");
        FileChooser.ExtensionFilter pdfFilter = new FileChooser.ExtensionFilter("PDF", "*.pdf");
        FileChooser.ExtensionFilter audioFilter = new FileChooser.ExtensionFilter("Audio", "*.wav", "*.mp3", "*.ogg",
                "*.m4a", "*.aac", "*.webm");
        FileChooser.ExtensionFilter allFilter = new FileChooser.ExtensionFilter("Tous les fichiers supportes", "*.jpg",
                "*.jpeg", "*.png", "*.gif", "*.pdf", "*.wav", "*.mp3", "*.ogg", "*.m4a", "*.aac", "*.webm");

        fileChooser.getExtensionFilters().addAll(allFilter, imageFilter, pdfFilter, audioFilter);

        File file = fileChooser.showOpenDialog(btnEnvoyer.getScene().getWindow());

        if (file != null) {
            selectedFile = file;
            // Show file name in text field or tooltip
            txtMessage.setPromptText("\uD83D\uDCCE " + file.getName() + " (appuyez sur envoyer)");

            // Visual feedback on attachment button
            if (btnAttach != null) {
                btnAttach.setStyle("-fx-background-color: #4caf50; -fx-text-fill: white; -fx-font-size: 20;");
            }
        }
    }

    private void clearAttachment() {
        selectedFile = null;
        txtMessage.setPromptText("Ecrivez un message...");
        if (btnAttach != null) {
            btnAttach.setStyle("-fx-background-color: transparent; -fx-text-fill: #81c784; -fx-font-size: 20;");
        }
        if (btnVoice != null && !audioRecorderService.isRecording()) {
            btnVoice.setText("\uD83C\uDFA4");
            btnVoice.setStyle("-fx-background-color: #eef7ee; -fx-text-fill: #2e7d32; -fx-font-size: 16; "
                    + "-fx-background-radius: 50%; -fx-min-width: 40; -fx-min-height: 40; -fx-cursor: hand;");
        }
    }

    private Node buildInlineAudioPlayer(Message message, boolean isMe) {
        HBox audioBox = new HBox(10);
        audioBox.setAlignment(Pos.CENTER_LEFT);
        audioBox.setMinWidth(210);
        audioBox.setMaxWidth(330);
        audioBox.setStyle("-fx-background-color: " + (isMe
                ? "linear-gradient(to right, #4d97ff, #2f7aee)"
                : "linear-gradient(to bottom, #f7f9fd, #eef3fb)")
                + "; -fx-padding: 9 14; -fx-background-radius: 999;"
                + " -fx-border-color: " + (isMe ? "transparent" : "rgba(60,124,240,0.10)") + ";"
                + " -fx-border-radius: 999;");

        Button btnPlayPause = new Button(">");
        btnPlayPause.setStyle("-fx-background-color: " + (isMe ? "#ffffff" : "rgba(60,124,240,0.14)") + ";"
                + " -fx-text-fill: " + (isMe ? "#2f79f0" : "#3c7cf0") + ";"
                + " -fx-font-weight: bold; -fx-background-radius: 50; -fx-cursor: hand;"
                + " -fx-min-width: 32; -fx-min-height: 32; -fx-max-width: 32; -fx-max-height: 32; -fx-padding: 0;");

        HBox wave = buildVoiceWave(isMe);
        Label durationLabel = new Label("--:--");
        durationLabel.setMinWidth(42);
        durationLabel.setAlignment(Pos.CENTER_RIGHT);
        durationLabel.setStyle("-fx-text-fill: " + (isMe ? "rgba(255,255,255,0.96)" : "#32415f")
                + "; -fx-font-weight: bold; -fx-font-size: 11;");

        audioBox.getChildren().addAll(btnPlayPause, wave, durationLabel);

        try {
            String uri = FileStorageService.toAccessibleUri(message.getFilePath());
            if (uri == null || uri.trim().isEmpty()) {
                throw new IllegalStateException("Audio URL vide");
            }

            Path playablePath = resolvePlayableAudioPath(message, uri);
            if (playablePath != null && Files.exists(playablePath)) {
                attachNativeVoicePlayback(playablePath, btnPlayPause, durationLabel, wave);
            } else {
                attachUriVoicePlayback(buildPlayableWebUri(uri), btnPlayPause, durationLabel, wave);
            }
        } catch (Exception ex) {
            configureAudioFallback(message.getFilePath(), btnPlayPause, durationLabel, audioBox);
        }

        return audioBox;
    }

    private HBox buildVoiceWave(boolean isMe) {
        HBox wave = new HBox(3);
        wave.setAlignment(Pos.CENTER_LEFT);
        wave.setMinWidth(82);
        wave.setPrefWidth(118);
        wave.setMaxWidth(140);
        for (int h : VOICE_WAVE_BARS) {
            Region bar = new Region();
            bar.setMinSize(3, h);
            bar.setPrefSize(3, h);
            bar.setMaxSize(3, h);
            bar.setStyle("-fx-background-color: " + (isMe ? "rgba(255,255,255,0.96)" : "rgba(60,124,240,0.78)")
                    + "; -fx-background-radius: 999;");
            wave.getChildren().add(bar);
        }
        return wave;
    }

    private void stopActiveVoicePlayer() {
        try {
            if (activeVoiceTimeline != null) {
                activeVoiceTimeline.stop();
            }
            if (activeVoiceClip != null) {
                activeVoiceClip.stop();
            }
            if (activeVoicePlayer != null) {
                activeVoicePlayer.stop();
                activeVoicePlayer.dispose();
            }
        } catch (Exception ignored) {
        } finally {
            activeVoiceTimeline = null;
            activeVoiceClip = null;
            activeVoicePlayer = null;
            if (activeVoicePlayButton != null) {
                activeVoicePlayButton.setText(">");
            }
            activeVoicePlayButton = null;
        }
    }

    private void attachNativeVoicePlayback(Path playablePath, Button button, Label durationLabel, HBox wave) throws Exception {
        // Do not rely only on file extension: many stored/renamed audio files are WAV content
        // with non-wav extension. Try native WAV clip first, then JavaFX media as fallback.
        try {
            attachWavClipPlayback(playablePath, button, durationLabel, wave);
        } catch (Exception wavError) {
            attachJavaFxMediaPlayback(playablePath, button, durationLabel, wave);
        }
    }

    private void attachWavClipPlayback(Path playablePath, Button button, Label durationLabel, HBox wave) throws Exception {
        final Clip[] holder = new Clip[1];
        try (AudioInputStream audioStream = AudioSystem.getAudioInputStream(playablePath.toFile())) {
            Clip clip = AudioSystem.getClip();
            clip.open(audioStream);
            holder[0] = clip;
            durationLabel.setText(formatVoiceDuration(clip.getMicrosecondLength() / 1_000_000.0));
        }

        button.setOnAction(e -> {
            Clip clip = holder[0];
            if (clip == null) {
                return;
            }
            if (clip.isRunning()) {
                clip.stop();
                stopVoiceAnimation();
                button.setText(">");
                return;
            }

            stopActiveVoicePlayer();
            if (clip.getMicrosecondPosition() >= clip.getMicrosecondLength()) {
                clip.setMicrosecondPosition(0);
            }
            activeVoiceClip = clip;
            activeVoicePlayButton = button;
            activeVoiceTimeline = createVoiceTimeline(clip, durationLabel, wave);
            activeVoiceTimeline.play();
            clip.start();
            button.setText("||");
        });

        holder[0].addLineListener(event -> {
            if (event.getType() == javax.sound.sampled.LineEvent.Type.STOP) {
                Platform.runLater(() -> {
                    Clip clip = holder[0];
                    if (clip != null && clip.getMicrosecondPosition() >= clip.getMicrosecondLength()) {
                        clip.setMicrosecondPosition(0);
                    }
                    if (activeVoiceClip == clip) {
                        stopVoiceAnimation();
                        activeVoiceClip = null;
                        activeVoicePlayButton = null;
                    }
                    button.setText(">");
                });
            }
        });
    }

    private void attachJavaFxMediaPlayback(Path playablePath, Button button, Label durationLabel, HBox wave) {
        Media media = new Media(playablePath.toUri().toString());
        attachJavaFxMediaPlayback(media, button, durationLabel, wave);
    }

    private void attachUriVoicePlayback(String uri, Button button, Label durationLabel, HBox wave) {
        Media media = new Media(uri);
        attachJavaFxMediaPlayback(media, button, durationLabel, wave);
    }

    private String buildPlayableWebUri(String uri) {
        if (uri == null) {
            return null;
        }
        String trimmed = uri.trim();
        if (trimmed.startsWith("http://") || trimmed.startsWith("https://") || trimmed.startsWith("file:")) {
            return trimmed;
        }
        // Stored references like "/uploads/messages/..." need a full URL for JavaFX Media.
        if (trimmed.startsWith("/")) {
            String base = FileStorageService.getBaseUrl();
            if (base != null && !base.trim().isEmpty()) {
                String normalizedBase = base.endsWith("/") ? base.substring(0, base.length() - 1) : base;
                String normalizedPath = trimmed;
                // Avoid duplicate "/uploads/uploads/..." when base URL already targets /uploads/
                if (normalizedBase.toLowerCase().endsWith("/uploads")
                        && normalizedPath.toLowerCase().startsWith("/uploads/")) {
                    normalizedPath = normalizedPath.substring("/uploads".length());
                }
                return normalizedBase + normalizedPath;
            }
            return "http://localhost" + trimmed;
        }
        return trimmed;
    }

    private void attachJavaFxMediaPlayback(Media media, Button button, Label durationLabel, HBox wave) {
        MediaPlayer player = new MediaPlayer(media);
        player.setVolume(1.0);

        player.setOnReady(() -> durationLabel.setText(formatVoiceDuration(player.getTotalDuration().toSeconds())));
        button.setOnAction(e -> {
            if (player.getStatus() == MediaPlayer.Status.PLAYING) {
                player.pause();
                stopVoiceAnimation();
                button.setText(">");
                return;
            }

            stopActiveVoicePlayer();
            activeVoicePlayer = player;
            activeVoicePlayButton = button;
            activeVoiceTimeline = createVoiceTimeline(player, durationLabel, wave);
            activeVoiceTimeline.play();
            player.play();
            button.setText("||");
        });
        player.setOnEndOfMedia(() -> {
            player.seek(javafx.util.Duration.ZERO);
            stopVoiceAnimation();
            button.setText(">");
        });
        player.setOnPaused(() -> {
            stopVoiceAnimation();
            button.setText(">");
        });
        player.setOnError(() -> {
            String fallbackRef = media.getSource();
            configureAudioFallback(fallbackRef, button, durationLabel, wave);
        });
    }

    private void configureAudioFallback(String fallbackPath, Button button, Label durationLabel, Node tooltipTarget) {
        button.setDisable(false);
        button.setText("!");
        durationLabel.setText("N/A");
        button.setOnAction(e -> openFile(fallbackPath));
        Tooltip.install(tooltipTarget, new Tooltip("Lecture integree indisponible. Cliquez pour ouvrir le vocal."));
    }

    private Timeline createVoiceTimeline(Clip clip, Label durationLabel, HBox wave) {
        Timeline timeline = new Timeline(new KeyFrame(javafx.util.Duration.millis(180), e -> {
            durationLabel.setText(formatVoiceDuration(clip.getMicrosecondPosition() / 1_000_000.0));
            pulseVoiceWave(wave);
        }));
        timeline.setCycleCount(Timeline.INDEFINITE);
        return timeline;
    }

    private Timeline createVoiceTimeline(MediaPlayer player, Label durationLabel, HBox wave) {
        Timeline timeline = new Timeline(new KeyFrame(javafx.util.Duration.millis(180), e -> {
            durationLabel.setText(formatVoiceDuration(player.getCurrentTime().toSeconds()));
            pulseVoiceWave(wave);
        }));
        timeline.setCycleCount(Timeline.INDEFINITE);
        return timeline;
    }

    private void stopVoiceAnimation() {
        if (activeVoiceTimeline != null) {
            activeVoiceTimeline.stop();
            activeVoiceTimeline = null;
        }
    }

    private void pulseVoiceWave(HBox wave) {
        for (int i = 0; i < wave.getChildren().size(); i++) {
            Node node = wave.getChildren().get(i);
            double scale = 0.72 + (Math.sin(System.currentTimeMillis() / 160.0 + i * 0.7) + 1) * 0.24;
            node.setScaleY(scale);
        }
    }

    private String formatVoiceDuration(double seconds) {
        if (Double.isNaN(seconds) || Double.isInfinite(seconds) || seconds < 0) {
            return "--:--";
        }
        int total = (int) Math.round(seconds);
        return String.format("%02d:%02d", total / 60, total % 60);
    }

    private Path resolvePlayableAudioPath(Message message, String uri) throws IOException {
        String fileReference = message.getFilePath();
        String localPath = FileStorageService.urlToLocalPath(fileReference);
        Path source;

        if (localPath != null && !localPath.trim().isEmpty() && Files.exists(Paths.get(localPath))) {
            source = Paths.get(localPath);
        } else {
            Path byReference = resolveReferenceToExistingPath(fileReference);
            if (byReference != null) {
                source = byReference;
            } else {
                Path byFileName = resolveByMessageFileName(message);
                if (byFileName != null) {
                    source = byFileName;
                } else if (uri.startsWith("http://") || uri.startsWith("https://")) {
                    String ext = guessExtension(message);
                    Path tempSource = Files.createTempFile("voice_src_", ext);
                    try (InputStream in = new URL(uri).openStream()) {
                        Files.copy(in, tempSource, StandardCopyOption.REPLACE_EXISTING);
                    }
                    source = tempSource;
                } else if (uri.startsWith("file:")) {
                    source = Paths.get(java.net.URI.create(uri));
                } else {
                    Path fromUri = resolveReferenceToExistingPath(uri);
                    if (fromUri == null) {
                        return null;
                    }
                    source = fromUri;
                }
            }
        }

        if (!Files.exists(source) || Files.size(source) == 0) {
            return null;
        }
        return source;
    }

    private Path resolveReferenceToExistingPath(String reference) {
        if (reference == null || reference.trim().isEmpty()) {
            return null;
        }

        String normalized = reference.trim().replace("\\", "/");
        if (normalized.startsWith("http://") || normalized.startsWith("https://")) {
            try {
                java.net.URI uri = java.net.URI.create(normalized);
                String urlPath = uri.getPath();
                if (urlPath != null && !urlPath.trim().isEmpty()) {
                    String path = urlPath.replace("\\", "/");
                    if (path.startsWith("/uploads/")) {
                        path = path.substring("/uploads/".length());
                    } else if (path.startsWith("uploads/")) {
                        path = path.substring("uploads/".length());
                    } else if (path.startsWith("/")) {
                        path = path.substring(1);
                    }
                    if (!path.trim().isEmpty()) {
                        Path fromStorageRoot = FileStorageService.getStorageRootPath()
                                .resolve(path.replace("/", File.separator))
                                .normalize();
                        if (Files.exists(fromStorageRoot)) {
                            return fromStorageRoot;
                        }
                    }
                }
            } catch (Exception ignored) {
            }
        }
        String relative = normalized.startsWith("/") ? normalized.substring(1) : normalized;

        if (relative.startsWith("uploads/")) {
            String underUploads = relative.substring("uploads/".length());
            Path p = FileStorageService.getStorageRootPath().resolve(underUploads.replace("/", File.separator));
            if (Files.exists(p)) {
                return p.normalize();
            }
        }

        Path p2 = FileStorageService.getStorageRootPath().resolve(relative.replace("/", File.separator));
        if (Files.exists(p2)) {
            return p2.normalize();
        }

        String tail = relative;
        int slash = tail.lastIndexOf('/');
        if (slash >= 0 && slash < tail.length() - 1) {
            tail = tail.substring(slash + 1);
        }
        if (!tail.trim().isEmpty()) {
            Path inMessages = FileStorageService.getStorageRootPath()
                    .resolve(FileStorageService.MESSAGES_DIR.replace("/", File.separator))
                    .resolve(tail);
            if (Files.exists(inMessages)) {
                return inMessages.normalize();
            }
        }

        try {
            Path explicit = Paths.get(normalized);
            if (explicit.isAbsolute() && Files.exists(explicit)) {
                return explicit.normalize();
            }
        } catch (Exception ignored) {
        }

        return null;
    }

    private Path resolveByMessageFileName(Message message) {
        if (message == null || message.getFileName() == null || message.getFileName().trim().isEmpty()) {
            return null;
        }
        Path inMessages = FileStorageService.getStorageRootPath()
                .resolve(FileStorageService.MESSAGES_DIR.replace("/", File.separator))
                .resolve(message.getFileName().trim());
        if (Files.exists(inMessages)) {
            return inMessages.normalize();
        }
        return null;
    }

    private String guessExtension(Message message) {
        String fn = message.getFileName();
        if (fn != null) {
            String lower = fn.toLowerCase();
            if (lower.endsWith(".webm")) return ".webm";
            if (lower.endsWith(".ogg")) return ".ogg";
            if (lower.endsWith(".m4a")) return ".m4a";
            if (lower.endsWith(".aac")) return ".aac";
            if (lower.endsWith(".mp3")) return ".mp3";
            if (lower.endsWith(".wav")) return ".wav";
        }
        String filePath = message.getFilePath();
        if (filePath != null) {
            String lowerPath = filePath.toLowerCase();
            if (lowerPath.contains(".webm")) return ".webm";
            if (lowerPath.contains(".ogg")) return ".ogg";
            if (lowerPath.contains(".m4a")) return ".m4a";
            if (lowerPath.contains(".aac")) return ".aac";
            if (lowerPath.contains(".mp3")) return ".mp3";
            if (lowerPath.contains(".wav")) return ".wav";
        }
        String fileType = message.getFileType();
        if (fileType != null) {
            String type = fileType.toLowerCase();
            if (type.contains("webm")) return ".webm";
            if (type.contains("ogg")) return ".ogg";
            if (type.contains("m4a") || type.contains("mp4")) return ".m4a";
            if (type.contains("aac")) return ".aac";
            if (type.contains("mpeg") || type.contains("mp3")) return ".mp3";
            if (type.contains("wav")) return ".wav";
        }
        return ".audio";
    }

    @FXML
    void toggleVoiceRecording() {
        try {
            if (!audioRecorderService.isRecording()) {
                audioRecorderService.startRecording();
                if (btnVoice != null) {
                    btnVoice.setText("\u23F9");
                    btnVoice.setStyle("-fx-background-color: #d32f2f; -fx-text-fill: white; -fx-font-size: 16; "
                            + "-fx-background-radius: 50%; -fx-min-width: 40; -fx-min-height: 40; -fx-cursor: hand;");
                }
                txtMessage.setPromptText("Enregistrement vocal en cours... cliquez stop pour arreter");
                return;
            }

            audioRecorderService.stopRecording();
            File recordedFile = audioRecorderService.getAudioFile();

            if (btnVoice != null) {
                btnVoice.setText("\uD83C\uDFA4");
                btnVoice.setStyle("-fx-background-color: #eef7ee; -fx-text-fill: #2e7d32; -fx-font-size: 16; "
                        + "-fx-background-radius: 50%; -fx-min-width: 40; -fx-min-height: 40; -fx-cursor: hand;");
            }

            if (recordedFile == null || !recordedFile.exists() || Files.size(recordedFile.toPath()) == 0) {
                txtMessage.setPromptText("Aucun son detecte. Reessayez.");
                return;
            }

            selectedFile = recordedFile;
            if (btnAttach != null) {
                btnAttach.setStyle("-fx-background-color: #4caf50; -fx-text-fill: white; -fx-font-size: 20;");
            }
            txtMessage.setPromptText("Message vocal pret (" + recordedFile.getName() + ")");
        } catch (Exception ex) {
            ex.printStackTrace();
            showAlert("Microphone", "Impossible d'enregistrer le message vocal: " + ex.getMessage());
            if (btnVoice != null) {
                btnVoice.setText("\uD83C\uDFA4");
            }
        }
    }

    /**
     * Charge les suggestions Smart Reply (API uniquement)
     */
    private void loadSmartReplySuggestions(List<Message> conversation) {
        // VÃ©rifier si l'API est configurÃ©e
            if (!smartReplyService.isAvailable()) {
            System.out.println("SmartReply: API not configured, hiding suggestions");
            hideSuggestions();
            return;
        }

        new Thread(() -> {
            List<String> suggestions = smartReplyService.getSuggestions(conversation);

            Platform.runLater(() -> {
                if (!suggestions.isEmpty() && hboxSuggestions != null) {
                    hboxSuggestions.getChildren().removeIf(node -> node instanceof Button);

                    for (String suggestion : suggestions) {
                        Button chip = createSuggestionChip(suggestion);
                        hboxSuggestions.getChildren().add(chip);
                    }

                    hboxSuggestions.setVisible(true);
                    hboxSuggestions.setManaged(true);

                    if (scrollSuggestions != null) {
                        scrollSuggestions.setVisible(true);
                        scrollSuggestions.setManaged(true);
                    }
                } else {
                    // Pas de suggestions (API Ã©chouÃ©e ou vide)
                    hideSuggestions();
                }
            });
        }).start();
    }

    /**
     * Creates a suggestion chip button for Smart Reply
     */
    private Button createSuggestionChip(String suggestion) {
        Button chip = new Button(suggestion);
        chip.setStyle(
                "-fx-background-color: #e8f5e9; " +
                        "-fx-text-fill: #1b5e20; " +
                        "-fx-background-radius: 15; " +
                        "-fx-padding: 8 15; " +
                        "-fx-font-size: 12; " +
                        "-fx-cursor: hand;");
        chip.setOnAction(e -> {
            txtMessage.setText(suggestion);
            hideSuggestions();
        });
        return chip;
    }

    private void hideSuggestions() {
        if (hboxSuggestions != null) {
            hboxSuggestions.setVisible(false);
            hboxSuggestions.setManaged(false);
        }
        if (scrollSuggestions != null) {
            scrollSuggestions.setVisible(false);
            scrollSuggestions.setManaged(false);
        }
    }

    /**
     * Bouton Assistant IA - Traduction (API uniquement)
     */
    @FXML
    void askAiAssistant() {
        // VÃ©rifier configuration
        if (!groqAiService.isConfigured()) {
            showAlert("Configuration IA",
                    "Aucune clÃ© API configurÃ©e.\n" +
                            "Ajoutez groq.api.key ou gemini.api.key dans config.properties");
            return;
        }

        try {
            java.util.List<entities.forum.Message> messages = msgService.getConversation(
                    currentUser.getIdUser(),
                    correspondant.getIdUser(),
                    currentUser.getIdUser());

            if (messages.isEmpty())
                return;

            // Trouver dernier message reÃ§u
            entities.forum.Message lastReceived = null;
            for (int i = messages.size() - 1; i >= 0; i--) {
                if (messages.get(i).getSenderId() != currentUser.getIdUser()) {
                    lastReceived = messages.get(i);
                    break;
                }
            }
            if (lastReceived == null)
                return;

            // Animation chargement
            btnAiAssistant.setDisable(true);
            btnAiAssistant.setText("\u23F3");

            final String textToTranslate = lastReceived.getContent();

            // Appel API
            new Thread(() -> {
                String translated = groqAiService.translateText(textToTranslate, "French");

                Platform.runLater(() -> {
                    btnAiAssistant.setDisable(false);
                    btnAiAssistant.setText("\uD83C\uDF10");

                    if (translated != null && !translated.isEmpty()) {
                        // SuccÃ¨s
                        txtMessage.setText(translated);
                        txtMessage.requestFocus();
                        txtMessage.positionCaret(translated.length());

                        if (lblInfo != null) {
                            lblInfo.setText("Traduction : " + textToTranslate);
                            lblInfo.setVisible(true);
                            lblInfo.setManaged(true);
                        }
                    } else {
                        // Ã‰chec API
                        showAlert("Traduction",
                                "La traduction a Ã©chouÃ©.\nVÃ©rifiez votre connexion et les clÃ©s API.");
                    }
                });
            }).start();

        } catch (SQLException e) {
            e.printStackTrace();
            showAlert("Erreur", "Impossible de charger la conversation");
        }
    }

    @FXML
    void retourListe() {
        try {
            Stage stage = (Stage) lblNom.getScene().getWindow();
            Parent root = FXMLLoader.load(getClass().getResource("/gui/forum/MessagerieListe.fxml"));
            stage.setScene(new Scene(root));
            stage.setTitle("Messages");

        } catch (IOException e) {
            e.printStackTrace();
        }
    }

    @FXML
    void fermer() {
        ((Stage) lblNom.getScene().getWindow()).close();
    }

    private void showAlert(String title, String message) {
        Alert alert = new Alert(Alert.AlertType.ERROR);
        alert.setTitle(title);
        alert.setContentText(message);
        alert.showAndWait();
    }

    private void onDeleteMessage(Message message) {
        if (message == null || currentUser == null) {
            return;
        }

        Alert confirm = new Alert(
                Alert.AlertType.CONFIRMATION,
                "Supprimer ce message ?",
                ButtonType.YES,
                ButtonType.NO
        );
        confirm.setTitle("Confirmation");
        confirm.setHeaderText(null);

        if (confirm.showAndWait().orElse(ButtonType.NO) != ButtonType.YES) {
            return;
        }

        try {
            msgService.supprimerMessageEnvoye(message.getIdMessage(), currentUser.getIdUser());
            lastState = "";
            chargerConversation();
        } catch (SQLException ex) {
            showAlert("Erreur", "Impossible de supprimer le message: " + ex.getMessage());
        }
    }
}








