package services.destination;

import com.google.gson.JsonObject;
import com.google.gson.JsonParser;

import java.io.BufferedReader;
import java.io.IOException;
import java.io.InputStreamReader;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;
import java.util.Locale;
import java.util.Optional;

public class WeatherService {

    private final MapService mapService = new MapService();

    public Optional<WeatherInfo> getCurrentWeatherByCity(String city) {
        if (city == null || city.trim().isEmpty()) {
            return Optional.empty();
        }

        try {
            Optional<double[]> coords = mapService.getCoordinates(city);
            if (!coords.isPresent()) {
                return Optional.empty();
            }

            double lat = coords.get()[0];
            double lon = coords.get()[1];

            String url = String.format(Locale.US,
                    "https://api.open-meteo.com/v1/forecast?latitude=%f&longitude=%f&current=temperature_2m,relative_humidity_2m,apparent_temperature,weather_code,wind_speed_10m&timezone=Africa/Tunis",
                    lat, lon);

            HttpURLConnection conn = (HttpURLConnection) new URL(url).openConnection();
            conn.setConnectTimeout(10000);
            conn.setReadTimeout(10000);
            conn.setRequestMethod("GET");
            conn.setRequestProperty("User-Agent", "TuniVoyage/1.0");

            int status = conn.getResponseCode();
            if (status != 200) {
                return Optional.empty();
            }

            StringBuilder body = new StringBuilder();
            try (BufferedReader reader = new BufferedReader(
                    new InputStreamReader(conn.getInputStream(), StandardCharsets.UTF_8))) {
                String line;
                while ((line = reader.readLine()) != null) {
                    body.append(line);
                }
            }

            JsonObject root = JsonParser.parseString(body.toString()).getAsJsonObject();
            JsonObject current = root.getAsJsonObject("current");
            if (current == null) {
                return Optional.empty();
            }

            WeatherInfo info = new WeatherInfo();
            info.setCity(city);
            info.setTemperature(current.get("temperature_2m").getAsDouble());
            info.setFeelsLike(current.get("apparent_temperature").getAsDouble());
            info.setHumidity(current.get("relative_humidity_2m").getAsInt());
            info.setWindSpeed(current.get("wind_speed_10m").getAsDouble());

            int code = current.get("weather_code").getAsInt();
            info.setDescription(mapWeatherCode(code));
            info.setIconCode(getIconForCode(code));

            return Optional.of(info);
        } catch (IOException | RuntimeException e) {
            return Optional.empty();
        }
    }

    private String mapWeatherCode(int code) {
        switch (code) {
            case 0:
                return "Ciel degage";
            case 1:
            case 2:
            case 3:
                return "Partiellement nuageux";
            case 45:
            case 48:
                return "Brouillard";
            case 51:
            case 53:
            case 55:
                return "Bruine";
            case 61:
            case 63:
            case 65:
                return "Pluie";
            case 71:
            case 73:
            case 75:
                return "Neige";
            case 80:
            case 81:
            case 82:
                return "Averses de pluie";
            case 95:
            case 96:
            case 99:
                return "Orage";
            default:
                return "Beau temps";
        }
    }

    private String getIconForCode(int code) {
        if (code == 0) return "01d";
        if (code <= 3) return "02d";
        if (code <= 48) return "50d";
        if (code <= 55) return "09d";
        if (code <= 65) return "10d";
        if (code <= 75) return "13d";
        if (code <= 82) return "09d";
        return "11d";
    }

    public static final class WeatherInfo {
        private String city;
        private String description;
        private String iconCode;
        private double temperature;
        private double feelsLike;
        private int humidity;
        private double windSpeed;

        public String getCity() { return city; }
        public void setCity(String city) { this.city = city; }
        public String getDescription() { return description; }
        public void setDescription(String description) { this.description = description; }
        public String getIconCode() { return iconCode; }
        public void setIconCode(String iconCode) { this.iconCode = iconCode; }
        public double getTemperature() { return temperature; }
        public void setTemperature(double temperature) { this.temperature = temperature; }
        public double getFeelsLike() { return feelsLike; }
        public void setFeelsLike(double feelsLike) { this.feelsLike = feelsLike; }
        public int getHumidity() { return humidity; }
        public void setHumidity(int humidity) { this.humidity = humidity; }
        public double getWindSpeed() { return windSpeed; }
        public void setWindSpeed(double windSpeed) { this.windSpeed = windSpeed; }
    }
}
