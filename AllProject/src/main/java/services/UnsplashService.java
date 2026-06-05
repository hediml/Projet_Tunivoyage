package services;

import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;
import utils.AppConfig;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.util.ArrayList;
import java.util.List;
import java.util.Optional;

public class UnsplashService {

    private static final String ACCESS_KEY = AppConfig.get("unsplash.access.key", "");
    private static final String BASE_URL = "https://api.unsplash.com/search/photos";

    public boolean isConfigured() {
        return ACCESS_KEY != null && !ACCESS_KEY.trim().isEmpty() && !ACCESS_KEY.startsWith("REMPLACE");
    }

    public Optional<List<PhotoResult>> searchPhotos(String ville, int count) {
        if (!isConfigured() || ville == null || ville.trim().isEmpty()) {
            return Optional.empty();
        }
        HttpURLConnection conn = null;
        try {
            String query = URLEncoder.encode(ville + " Tunisia", "UTF-8");
            String url = BASE_URL
                    + "?query=" + query
                    + "&per_page=" + count
                    + "&orientation=landscape"
                    + "&client_id=" + ACCESS_KEY;

            conn = (HttpURLConnection) new URL(url).openConnection();
            conn.setConnectTimeout(8000);
            conn.setReadTimeout(8000);
            conn.setRequestMethod("GET");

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

            JsonObject root = JsonParser.parseString(body.toString()).getAsJsonObject();
            JsonArray results = root.getAsJsonArray("results");

            List<PhotoResult> photos = new ArrayList<PhotoResult>();
            for (int i = 0; i < results.size(); i++) {
                JsonObject photo = results.get(i).getAsJsonObject();
                JsonObject urls = photo.getAsJsonObject("urls");

                String imageUrl = urls.get("small").getAsString();
                String desc = photo.has("alt_description") && !photo.get("alt_description").isJsonNull()
                        ? capitalize(photo.get("alt_description").getAsString())
                        : ville;
                String photographer = photo.getAsJsonObject("user").get("name").getAsString();

                photos.add(new PhotoResult(imageUrl, desc, photographer));
            }

            return photos.isEmpty() ? Optional.<List<PhotoResult>>empty() : Optional.of(photos);
        } catch (Exception e) {
            return Optional.empty();
        } finally {
            if (conn != null) {
                conn.disconnect();
            }
        }
    }

    private static String capitalize(String s) {
        if (s == null || s.trim().isEmpty()) {
            return "";
        }
        return Character.toUpperCase(s.charAt(0)) + s.substring(1);
    }

    public static final class PhotoResult {
        private final String url;
        private final String description;
        private final String photographer;

        public PhotoResult(String url, String description, String photographer) {
            this.url = url;
            this.description = description;
            this.photographer = photographer;
        }

        public String getUrl() {
            return url;
        }

        public String getDescription() {
            return description;
        }

        public String getPhotographer() {
            return photographer;
        }
    }
}
