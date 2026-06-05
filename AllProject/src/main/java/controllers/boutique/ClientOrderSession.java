package controllers.boutique;

import entities.boutique.Commande;
import entities.boutique.LigneCommande;

import java.util.ArrayList;
import java.util.List;

public class ClientOrderSession {
    private static Commande lastCommande;
    private static List<LigneCommande> lastLignes = new ArrayList<>();

    private ClientOrderSession() {
    }

    public static void setLastOrder(Commande commande, List<LigneCommande> lignes) {
        lastCommande = commande;
        lastLignes = lignes == null ? new ArrayList<>() : new ArrayList<>(lignes);
    }

    public static Commande getLastCommande() {
        return lastCommande;
    }

    public static List<LigneCommande> getLastLignes() {
        return new ArrayList<>(lastLignes);
    }
}
