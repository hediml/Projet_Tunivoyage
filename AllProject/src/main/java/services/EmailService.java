package services;

import entities.reclamation.Declaration;
import entities.reservation.Reservation;
import utils.EmailUtil;

public class EmailService {

    public String generateVerificationCode() {
        return String.format("%06d", (int) (Math.random() * 1000000));
    }

    public boolean sendVerificationEmail(String email, String code) {
        EmailUtil.sendVerificationCode(email, code);
        return true;
    }

    public static boolean envoyerReceptionReservation(Reservation r) {
        String subject = "Votre reservation a ete recue - TuniVoyage";
        String body = "Bonjour " + safe(r.getNomClient()) + ",\n\n" +
                "Votre reservation pour " + safe(r.getDestinationNom()) +
                " le " + r.getDate() + " a bien ete enregistree.\n" +
                "Nous vous confirmerons le plus tot possible.\n\n" +
                "L'equipe TuniVoyage";
        EmailUtil.sendEmail(r.getEmail(), subject, body);
        return true;
    }

    public static boolean envoyerValidation(Reservation r) {
        String subject = "Reservation confirmee - TuniVoyage";
        String body = "Bonjour " + safe(r.getNomClient()) + ",\n\n" +
                "Votre reservation pour " + safe(r.getDestinationNom()) +
                " est CONFIRMEE !\n\n" +
                "L'equipe TuniVoyage";
        EmailUtil.sendEmail(r.getEmail(), subject, body);
        return true;
    }

    public static boolean envoyerRefus(Reservation r) {
        String subject = "Reservation non confirmee - TuniVoyage";
        String body = "Bonjour " + safe(r.getNomClient()) + ",\n\n" +
                "Nous sommes desoles, votre reservation pour " +
                safe(r.getDestinationNom()) + " n'a pas pu etre validee.\n\n" +
                "L'equipe TuniVoyage";
        EmailUtil.sendEmail(r.getEmail(), subject, body);
        return true;
    }

    public static boolean envoyerReponseDeclaration(Declaration d, String reponse) {
        String subject = "Reponse a votre declaration - TuniVoyage";
        String body = "Bonjour " + safe(d.getNomClient()) + ",\n\n" +
                "Reponse de TuniVoyage :\n" + safe(reponse) + "\n\n" +
                "L'equipe TuniVoyage";
        EmailUtil.sendEmail(d.getEmailClient(), subject, body);
        return true;
    }

    private static String safe(String s) {
        return (s != null && !s.trim().isEmpty()) ? s : "-";
    }
}
