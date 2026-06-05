package services;

import entities.destination.Destination;
import java.awt.Desktop;
import java.io.FileWriter;
import java.io.PrintWriter;
import java.nio.file.Path;
import java.nio.file.Paths;
import java.time.LocalDateTime;
import java.time.format.DateTimeFormatter;
import java.util.List;

public class GoogleSheetsService {

    public boolean exportDestinations(List<Destination> destinations) {
        try {
            String home = System.getProperty("user.home");
            String now = LocalDateTime.now().format(DateTimeFormatter.ofPattern("yyyy-MM-dd_HH-mm"));
            Path csvPath = Paths.get(home, "Desktop", "TuniVoyage_Destinations_" + now + ".csv");

            try (PrintWriter pw = new PrintWriter(
                    new FileWriter(csvPath.toFile(), java.nio.charset.StandardCharsets.UTF_8))) {
                pw.print('\uFEFF'); // BOM for Excel
                pw.println("RAPPORT TUNIVOYAGE — Destinations");
                pw.println("Généré le: " + LocalDateTime.now().format(DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm")));
                pw.println();

                pw.println("#;Nom;Région;Ville;Note;Statut");
                int i = 1;
                for (Destination d : destinations) {
                    pw.println(i++ + ";" + d.getNom() + ";" + d.getRegion() + ";" + d.getVille() + ";"
                            + (d.getNote() != null ? d.getNote() : "-") + ";" + d.getStatut());
                }
            }

            if (Desktop.isDesktopSupported() && Desktop.getDesktop().isSupported(Desktop.Action.OPEN)) {
                Desktop.getDesktop().open(csvPath.toFile());
            }
            return true;
        } catch (Exception e) {
            e.printStackTrace();
            return false;
        }
    }
}
