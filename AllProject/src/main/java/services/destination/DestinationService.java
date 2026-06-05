package services.destination;

import dao.destination.DestinationDAO;
import entities.destination.Destination;

import java.text.Normalizer;
import java.util.List;
import java.util.Locale;
import java.util.stream.Collectors;

public class DestinationService {

    private final DestinationDAO dao = new DestinationDAO();
    private final TypeDestinationService typeService = new TypeDestinationService();

    public List<Destination> getAll() {
        List<Destination> list = dao.findAll();
        for (Destination d : list) {
            d.setTypeDestination(typeService.findById(d.getTypeDestinationId()));
        }
        return list;
    }

    public List<Destination> findByFilters(String search, String region, Integer typeId, String difficulte) {
        List<Destination> all = getAll();
        String normalizedSearch = normalize(search);
        String normalizedRegion = normalize(region);
        String normalizedDifficulte = normalize(difficulte);

        return all.stream()
                .filter(d -> normalizedSearch.isEmpty()
                        || normalize(d.getNom()).contains(normalizedSearch)
                        || normalize(d.getDescription()).contains(normalizedSearch))
                .filter(d -> normalizedRegion.isEmpty()
                        || normalize(d.getRegion()).equals(normalizedRegion))
                .filter(d -> typeId == null || typeId <= 0 || d.getTypeDestinationId() == typeId)
                .filter(d -> normalizedDifficulte.isEmpty()
                        || normalize(d.getDifficulte()).equals(normalizedDifficulte))
                .collect(Collectors.toList());
    }

    public Destination findById(int id) {
        Destination d = dao.findById(id);
        if (d != null) {
            d.setTypeDestination(typeService.findById(d.getTypeDestinationId()));
        }
        return d;
    }

    public boolean ajouter(Destination d) {
        return dao.insert(d);
    }

    public boolean modifier(Destination d) {
        return dao.update(d);
    }

    public boolean supprimer(int id) {
        return dao.delete(id);
    }

    private String normalize(String value) {
        if (value == null) {
            return "";
        }
        String trimmed = value.trim();
        if (trimmed.isEmpty()) {
            return "";
        }
        String withoutAccents = Normalizer.normalize(trimmed, Normalizer.Form.NFD)
                .replaceAll("\\p{M}+", "");
        return withoutAccents.toLowerCase(Locale.ROOT);
    }
}
