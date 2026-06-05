package services.reservation;

import dao.reservation.ReservationDAO;
import entities.reservation.Reservation;
import services.EmailService;

import java.util.List;

public class ReservationService {

    private final ReservationDAO dao = new ReservationDAO();

    public boolean enregistrer(Reservation r) {
        if (r.getNomClient() == null || r.getNomClient().trim().isEmpty()) {
            return false;
        }
        if (r.getEmail() == null || !r.getEmail().contains("@")) {
            return false;
        }
        if (r.getDate() == null) {
            return false;
        }
        if (r.getNbParticipants() <= 0) {
            return false;
        }

        boolean ok = dao.insert(r);
        if (ok) {
            EmailService.envoyerReceptionReservation(r);
        }
        return ok;
    }

    public boolean changerStatut(int id, String statut) {
        boolean ok = dao.updateStatut(id, statut);
        if (ok) {
            Reservation r = dao.findById(id);
            if (r != null) {
                String normalized = normalize(statut);
                if ("validee".equals(normalized)) {
                    EmailService.envoyerValidation(r);
                } else if ("refusee".equals(normalized)) {
                    EmailService.envoyerRefus(r);
                }
            }
        }
        return ok;
    }

    public List<Reservation> getAll() {
        return dao.findAll();
    }

    public List<Reservation> getByEmail(String email) {
        return dao.findByEmail(email);
    }

    public Reservation getById(int id) {
        return dao.findById(id);
    }

    public boolean annuler(int id) {
        return dao.delete(id);
    }

    public boolean modifier(Reservation r) {
        return dao.update(r);
    }

    // User modifies an existing reservation. It is resubmitted to admin as pending.
    public boolean modifierAvecResoumission(Reservation r) {
        if (r == null || r.getId() <= 0) {
            return false;
        }
        if (r.getDate() == null || r.getNbParticipants() <= 0) {
            return false;
        }
        return dao.updateAsPending(r);
    }

    private String normalize(String status) {
        if (status == null) {
            return "";
        }
        return status.toLowerCase()
                .replace("é", "e")
                .replace("è", "e")
                .replace("ê", "e")
                .replace("à", "a")
                .replace("ù", "u");
    }
}
