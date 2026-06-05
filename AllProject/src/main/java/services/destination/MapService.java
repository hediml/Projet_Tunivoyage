package services.destination;

import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.util.Optional;

public class MapService {

    public Optional<double[]> getCoordinates(String ville) {
        if (ville == null || ville.trim().isEmpty()) {
            return Optional.empty();
        }

        String[] queries = {
                ville + ", Tunisie",
                ville,
                ville + ", Tunisia"
        };

        for (String q : queries) {
            Optional<double[]> res = fetchCoordinates(q);
            if (res.isPresent()) {
                return res;
            }
        }

        return Optional.empty();
    }

    private Optional<double[]> fetchCoordinates(String queryStr) {
        HttpURLConnection conn = null;
        try {
            String encoded = URLEncoder.encode(queryStr, "UTF-8");
            String url = "https://nominatim.openstreetmap.org/search"
                    + "?q=" + encoded
                    + "&format=json&limit=1";

            conn = (HttpURLConnection) new URL(url).openConnection();
            conn.setConnectTimeout(8000);
            conn.setReadTimeout(8000);
            conn.setRequestMethod("GET");
            conn.setRequestProperty("User-Agent", "TuniVoyage-JavaFX/1.0 (Nominatim-Compliance-Java)");

            int status = conn.getResponseCode();
            if (status != 200) {
                return Optional.empty();
            }

            StringBuilder body = new StringBuilder();
            BufferedReader reader = new BufferedReader(new InputStreamReader(conn.getInputStream(), "UTF-8"));
            try {
                String line;
                while ((line = reader.readLine()) != null) {
                    body.append(line);
                }
            } finally {
                reader.close();
            }

            JsonArray results = JsonParser.parseString(body.toString()).getAsJsonArray();
            if (results == null || results.size() == 0) {
                return Optional.empty();
            }

            JsonObject first = results.get(0).getAsJsonObject();
            double lat = first.get("lat").getAsDouble();
            double lon = first.get("lon").getAsDouble();

            return Optional.of(new double[] { lat, lon });
        } catch (Exception e) {
            return Optional.empty();
        } finally {
            if (conn != null) {
                conn.disconnect();
            }
        }
    }

    public String generateMapHtml(String ville, double lat, double lon) {
        return String.format(
                "<!DOCTYPE html>\n"
                        + "<html>\n"
                        + "<head>\n"
                        + "    <meta charset=\"utf-8\"/>\n"
                        + "    <link rel=\"stylesheet\" href=\"https://unpkg.com/leaflet@1.9.4/dist/leaflet.css\"/>\n"
                        + "    <script src=\"https://unpkg.com/leaflet@1.9.4/dist/leaflet.js\"></script>\n"
                        + "    <style>\n"
                        + "        * { margin: 0; padding: 0; box-sizing: border-box; }\n"
                        + "        body { background: #f0f4f8; }\n"
                        + "        #map { width: 100%%; height: 100vh; border-radius: 12px; }\n"
                        + "        .leaflet-popup-content b { font-size: 14px; color: #2d6a4f; }\n"
                        + "    </style>\n"
                        + "</head>\n"
                        + "<body>\n"
                        + "    <div id=\"map\"></div>\n"
                        + "    <script>\n"
                        + "        var map = L.map('map', { center: [%f, %f], zoom: 12, zoomControl: true, scrollWheelZoom: true });\n"
                        + "        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '© OpenStreetMap contributors', maxZoom: 19 }).addTo(map);\n"
                        + "        L.marker([%f, %f]).addTo(map).bindPopup('<b>?? %s</b><br><span style=\"color:#666\">Tunisie</span>').openPopup();\n"
                        + "    </script>\n"
                        + "</body>\n"
                        + "</html>",
                lat, lon, lat, lon, ville == null ? "" : ville.replace("'", "\\'")
        );
    }
}
