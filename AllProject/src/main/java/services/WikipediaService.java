package services;

import com.google.gson.JsonArray;
import com.google.gson.JsonObject;
import com.google.gson.JsonParser;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.net.URLEncoder;
import java.util.Optional;

public class WikipediaService {

    public Optional<WikiResult> getSummary(String ville) {
        if (ville == null || ville.trim().isEmpty()) {
            return Optional.empty();
        }

        try {
            String query = URLEncoder.encode(ville + " Tunisie", "UTF-8");
            String searchUrl = "https://fr.wikipedia.org/w/api.php"
                    + "?action=query&list=search"
                    + "&srsearch=" + query
                    + "&format=json&utf8=1&srlimit=1";

            String searchBody = httpGet(searchUrl);
            if (searchBody == null) {
                return Optional.empty();
            }

            JsonObject searchJson = JsonParser.parseString(searchBody).getAsJsonObject();
            JsonObject queryObj = searchJson.getAsJsonObject("query");
            if (queryObj == null) {
                return Optional.empty();
            }

            JsonArray searchItems = queryObj.getAsJsonArray("search");
            if (searchItems == null || searchItems.size() == 0) {
                return Optional.empty();
            }

            String pageTitle = searchItems.get(0).getAsJsonObject().get("title").getAsString();

            String titleEncoded = URLEncoder.encode(pageTitle, "UTF-8");
            String summaryUrl = "https://fr.wikipedia.org/api/rest_v1/page/summary/" + titleEncoded;
            String summaryBody = httpGet(summaryUrl);
            if (summaryBody == null) {
                return Optional.empty();
            }

            JsonObject summaryJson = JsonParser.parseString(summaryBody).getAsJsonObject();

            String title = summaryJson.has("title") ? summaryJson.get("title").getAsString() : pageTitle;
            String extract = summaryJson.has("extract") ? summaryJson.get("extract").getAsString() : "";

            String pageUrl;
            if (summaryJson.has("content_urls")) {
                pageUrl = summaryJson.getAsJsonObject("content_urls")
                        .getAsJsonObject("desktop")
                        .get("page").getAsString();
            } else {
                pageUrl = "https://fr.wikipedia.org/wiki/" + titleEncoded;
            }

            if (extract.length() > 600) {
                extract = extract.substring(0, 600).trim() + "...";
            }

            return Optional.of(new WikiResult(title, extract, pageUrl));
        } catch (Exception e) {
            return Optional.empty();
        }
    }

    private String httpGet(String url) {
        HttpURLConnection conn = null;
        try {
            conn = (HttpURLConnection) new URL(url).openConnection();
            conn.setConnectTimeout(8000);
            conn.setReadTimeout(8000);
            conn.setRequestMethod("GET");
            conn.setRequestProperty("User-Agent", "TuniVoyage/1.0");

            if (conn.getResponseCode() != 200) {
                return null;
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
            return body.toString();
        } catch (Exception e) {
            return null;
        } finally {
            if (conn != null) {
                conn.disconnect();
            }
        }
    }

    public static final class WikiResult {
        private final String title;
        private final String extract;
        private final String pageUrl;

        public WikiResult(String title, String extract, String pageUrl) {
            this.title = title;
            this.extract = extract;
            this.pageUrl = pageUrl;
        }

        public String getTitle() {
            return title;
        }

        public String getExtract() {
            return extract;
        }

        public String getPageUrl() {
            return pageUrl;
        }
    }
}
