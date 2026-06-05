package services.reclamation;

import dao.reclamation.DeclarationDAO;
import entities.reclamation.Declaration;
import services.EmailService;

import java.util.List;

public class DeclarationService {

    private final DeclarationDAO dao = new DeclarationDAO();

    public boolean soumettre(Declaration d) {
        if (d.getNomClient() == null || d.getNomClient().trim().isEmpty())
            return false;
        if (d.getEmailClient() == null || !d.getEmailClient().contains("@"))
            return false;
        if (d.getMessage() == null || d.getMessage().trim().isEmpty())
            return false;
        return dao.insert(d);
    }

    public boolean repondre(int id, String reponse, Declaration d) {
        boolean ok = dao.repondre(id, reponse);
        if (ok) {
            EmailService.envoyerReponseDeclaration(d, reponse);
        }
        return ok;
    }

    public List<Declaration> getAll() {
        return dao.findAll();
    }

    public List<Declaration> getByEmail(String email) {
        return dao.findByEmail(email);
    }

    public int getNonLuesCount() {
        return dao.compterNonLues();
    }

    public boolean marquerLu(int id) {
        return dao.marquerLu(id);
    }

    public boolean supprimer(int id) {
        return dao.delete(id);
    }
}
