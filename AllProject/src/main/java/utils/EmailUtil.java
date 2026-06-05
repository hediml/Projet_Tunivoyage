package utils;

import javax.mail.Authenticator;
import javax.mail.Message;
import javax.mail.MessagingException;
import javax.mail.PasswordAuthentication;
import javax.mail.Session;
import javax.mail.Transport;
import javax.mail.internet.InternetAddress;
import javax.mail.internet.MimeMessage;
import java.io.IOException;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.Locale;
import java.util.Properties;

public final class EmailUtil {
    private static final DateTimeFormatter FILE_STAMP = DateTimeFormatter.ofPattern("yyyyMMdd-HHmmss");
    private static final String MAIL_MODE = AppConfig.get("mail.mode", "local").toLowerCase(Locale.ROOT);
    private static final Path LOCAL_OUTBOX = AppConfig.resolvePath(AppConfig.get("mail.local.outbox", "data/mailbox"));

    private EmailUtil() {
    }

    public static void sendVerificationCode(String toEmail, String code) {
        String subject = "Votre code de verification - TuniVoyage";
        String body = "Bonjour,\n\n"
                + "Voici votre code de verification : " + code + "\n\n"
                + "Ce code expire dans 10 minutes.\n"
                + "Si vous n'avez pas demande ce code, ignorez ce message.\n\n"
                + "L'equipe TuniVoyage";
        sendOrStoreEmail(toEmail, subject, body);
    }

    public static void sendEmail(String toEmail, String subject, String body) {
        sendOrStoreEmail(toEmail, subject, body);
    }

    public static void sendProfileUpdateNotification(String toEmail, String oldUsername, String newUsername,
            String newPassword) {
        StringBuilder body = new StringBuilder();
        body.append("Bonjour ").append(safe(oldUsername)).append(",\n\n");
        body.append("Un administrateur a mis a jour vos informations de compte :\n\n");

        if (newUsername != null && !newUsername.trim().isEmpty()) {
            body.append("- Nouveau nom d'utilisateur : ").append(newUsername).append("\n");
        }
        if (newPassword != null && !newPassword.trim().isEmpty()) {
            body.append("- Nouveau mot de passe : ").append(newPassword).append("\n");
        }

        body.append("\nSi vous n'etes pas a l'origine de cette demande, contactez le support.\n\n");
        body.append("L'equipe TuniVoyage");

        sendOrStoreEmail(toEmail, "Mise a jour de votre compte - TuniVoyage", body.toString());
    }

    private static void sendOrStoreEmail(String toEmail, String subject, String body) {
        if ("smtp".equals(MAIL_MODE) && sendViaSmtp(toEmail, subject, body)) {
            return;
        }

        try {
            Files.createDirectories(LOCAL_OUTBOX);
            String baseName = FILE_STAMP.format(LocalDateTime.now()) + "-" + sanitize(toEmail) + ".txt";
            Path mailFile = LOCAL_OUTBOX.resolve(baseName);
            String content = "TO: " + safe(toEmail) + "\n"
                    + "SUBJECT: " + safe(subject) + "\n"
                    + "DATE: " + LocalDateTime.now() + "\n\n"
                    + body + "\n";
            Files.write(mailFile, content.getBytes(StandardCharsets.UTF_8));
            System.out.println("Email enregistre localement: " + mailFile);
        } catch (IOException e) {
            System.err.println("Impossible d'enregistrer l'email localement: " + e.getMessage());
        }
    }

    private static boolean sendViaSmtp(String toEmail, String subject, String body) {
        String smtpHost = AppConfig.get("mail.smtp.host", "smtp.gmail.com");
        String smtpPort = AppConfig.get("mail.smtp.port", "587");
        String smtpUser = AppConfig.get("mail.smtp.username", "");
        String smtpPassword = AppConfig.get("mail.smtp.password", "");
        String fromEmail = AppConfig.get("mail.from.email", smtpUser);
        String fromName = AppConfig.get("mail.from.name", "TuniVoyage");
        boolean startTls = Boolean.parseBoolean(AppConfig.get("mail.smtp.starttls", "true"));

        if (smtpUser.trim().isEmpty() || smtpPassword.trim().isEmpty() || fromEmail.trim().isEmpty()) {
            System.out.println("SMTP non configure, bascule vers la boite locale.");
            return false;
        }

        Properties props = new Properties();
        props.put("mail.smtp.auth", "true");
        props.put("mail.smtp.starttls.enable", String.valueOf(startTls));
        props.put("mail.smtp.host", smtpHost);
        props.put("mail.smtp.port", smtpPort);

        Session session = Session.getInstance(props, new Authenticator() {
            @Override
            protected PasswordAuthentication getPasswordAuthentication() {
                return new PasswordAuthentication(smtpUser, smtpPassword);
            }
        });

        try {
            Message message = new MimeMessage(session);
            message.setFrom(new InternetAddress(fromEmail, fromName));
            message.setRecipients(Message.RecipientType.TO, InternetAddress.parse(toEmail));
            message.setSubject(subject);
            message.setText(body);
            Transport.send(message);
            System.out.println("Email envoye avec succes a : " + toEmail);
            return true;
        } catch (MessagingException | IOException e) {
            System.err.println("Echec envoi SMTP a " + toEmail + " -> " + e.getMessage());
            return false;
        }
    }

    private static String sanitize(String value) {
        String normalized = safe(value).replaceAll("[^a-zA-Z0-9._-]", "_");
        return normalized.trim().isEmpty() ? "unknown" : normalized;
    }

    private static String safe(String value) {
        return value == null ? "" : value;
    }
}
