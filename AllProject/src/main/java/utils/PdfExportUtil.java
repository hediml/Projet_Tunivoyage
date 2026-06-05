package utils;

import entities.boutique.Commande;
import entities.boutique.LigneCommande;

import com.lowagie.text.Chunk;
import com.lowagie.text.Document;
import com.lowagie.text.DocumentException;
import com.lowagie.text.Font;
import com.lowagie.text.FontFactory;
import com.lowagie.text.PageSize;
import com.lowagie.text.Paragraph;
import com.lowagie.text.Phrase;
import com.lowagie.text.pdf.PdfPCell;
import com.lowagie.text.pdf.PdfPTable;
import com.lowagie.text.pdf.PdfWriter;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.time.format.DateTimeFormatter;
import java.util.List;

/**
 * Export PDF gratuit (OpenPDF). Genere un recu / facture pour une commande.
 */
public final class PdfExportUtil {

    private static final DateTimeFormatter DATE_FORMAT = DateTimeFormatter.ofPattern("dd/MM/yyyy HH:mm");

    private PdfExportUtil() {
    }

    /**
     * Genere un PDF recu pour la commande et l'enregistre dans le fichier donne.
     *
     * @param commande   la commande validee
     * @param lignes     les lignes de la commande (articles)
     * @param outputFile fichier de sortie (.pdf)
     * @throws DocumentException en cas d'erreur PDF
     * @throws IOException       en cas d'erreur fichier
     */
    public static void exportCommandeToPdf(Commande commande, List<LigneCommande> lignes, File outputFile)
            throws DocumentException, IOException {

        if (commande == null) {
            throw new IllegalArgumentException("La commande ne peut pas etre nulle.");
        }
        if (outputFile == null) {
            throw new IllegalArgumentException("Le fichier de sortie est obligatoire.");
        }

        File pdfFile = ensurePdfExtension(outputFile);
        List<LigneCommande> safeLignes = lignes == null ? List.of() : lignes;

        Document document = new Document(PageSize.A4);
        FileOutputStream out = new FileOutputStream(pdfFile);
        try {
            PdfWriter.getInstance(document, out);
            document.open();

            Font titleFont = FontFactory.getFont(FontFactory.HELVETICA_BOLD, 18);
            Font headerFont = FontFactory.getFont(FontFactory.HELVETICA_BOLD, 12);
            Font normalFont = FontFactory.getFont(FontFactory.HELVETICA, 10);

            document.add(new Paragraph("TuniVoyage - Recu de commande", titleFont));
            document.add(Chunk.NEWLINE);

            document.add(new Paragraph("Reference: " + safe(commande.getReference()), normalFont));
            document.add(new Paragraph("Date: "
                    + (commande.getDateCommande() == null ? "-" : commande.getDateCommande().format(DATE_FORMAT)),
                    normalFont));
            document.add(new Paragraph("Statut: " + safe(commande.getStatut()), normalFont));
            document.add(Chunk.NEWLINE);

            document.add(new Paragraph("Client", headerFont));
            document.add(new Paragraph(safe(commande.getPrenom()) + " " + safe(commande.getNom()), normalFont));
            document.add(new Paragraph("CIN: " + commande.getCin(), normalFont));
            document.add(new Paragraph("Adresse: " + safe(commande.getLocalisation()), normalFont));
            if (commande.getTelephone() != null && !commande.getTelephone().isEmpty()) {
                document.add(new Paragraph("Tel: " + commande.getTelephone(), normalFont));
            }
            if (commande.getEmail() != null && !commande.getEmail().isEmpty()) {
                document.add(new Paragraph("Email: " + commande.getEmail(), normalFont));
            }
            document.add(new Paragraph("Paiement: " + safe(commande.getModePaiement()), normalFont));
            document.add(Chunk.NEWLINE);

            document.add(new Paragraph("Detail des articles", headerFont));
            PdfPTable table = new PdfPTable(4);
            table.setWidthPercentage(100f);
            table.setWidths(new float[] { 3f, 1f, 2f, 2f });
            table.addCell(headerCell("Article"));
            table.addCell(headerCell("Qte"));
            table.addCell(headerCell("Prix unit."));
            table.addCell(headerCell("Sous-total"));

            for (LigneCommande l : safeLignes) {
                if (l == null) {
                    continue;
                }
                String nom = l.getMateriel() != null ? safe(l.getMateriel().getNom())
                        : ("Materiel #" + l.getIdMateriel());
                table.addCell(cell(nom, normalFont));
                table.addCell(cell(String.valueOf(l.getQuantite()), normalFont));
                table.addCell(cell(String.format("%.2f DT", l.getPrixUnitaire()), normalFont));
                table.addCell(cell(String.format("%.2f DT", l.getSousTotal()), normalFont));
            }

            document.add(table);
            document.add(Chunk.NEWLINE);

            document.add(new Paragraph(String.format("Montant HT:   %.2f DT", commande.getMontantHT()), normalFont));
            document.add(new Paragraph(String.format("TVA 19%%:      %.2f DT", commande.getMontantTVA()), normalFont));
            document.add(
                    new Paragraph(String.format("Frais livr.:  %.2f DT", commande.getFraisLivraison()), normalFont));
            document.add(new Paragraph(String.format("Total TTC:    %.2f DT", commande.getMontantTTC()), headerFont));
        } finally {
            if (document.isOpen()) {
                document.close();
            }
            out.close();
        }
    }

    private static PdfPCell cell(String text, Font font) {
        PdfPCell c = new PdfPCell(new Phrase(text, font));
        c.setBorderWidth(0.5f);
        return c;
    }

    private static PdfPCell headerCell(String text) {
        PdfPCell c = new PdfPCell(new Phrase(text, FontFactory.getFont(FontFactory.HELVETICA_BOLD, 10)));
        c.setBorderWidth(0.5f);
        c.setGrayFill(0.9f);
        return c;
    }

    private static String safe(String s) {
        return s == null ? "" : s;
    }

    private static File ensurePdfExtension(File file) {
        String path = file.getAbsolutePath();
        if (path.toLowerCase().endsWith(".pdf")) {
            return file;
        }
        return new File(path + ".pdf");
    }
}
