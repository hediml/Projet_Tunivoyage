package utils;

import org.h2.tools.RunScript;

import java.io.IOException;
import java.io.Reader;
import java.nio.charset.StandardCharsets;
import java.nio.file.Files;
import java.nio.file.Path;
import java.sql.Connection;
import java.sql.DatabaseMetaData;
import java.sql.DriverManager;
import java.sql.ResultSet;
import java.sql.SQLException;
import java.sql.Statement;
import java.util.Locale;

public class MyDatabase {
    private static final String DEFAULT_URL = "jdbc:mariadb://127.0.0.1:3306/tunivoyagee?connectTimeout=3000&socketTimeout=3000";
    private static final String DRIVER = AppConfig.get("db.driver", "org.mariadb.jdbc.Driver");
    private static final String URL = resolveJdbcUrl(AppConfig.get("db.url", DEFAULT_URL));
    private static final String USER = AppConfig.get("db.user", "root");
    private static final String PASSWORD = AppConfig.get("db.password", "");
    private static final String INIT_SCRIPT = AppConfig.get("db.init.script", "database/init_database.sql");

    private Connection connection;
    private static MyDatabase instance;

    private MyDatabase() {
        connect();
    }

    private void connect() {
        try {
            Class.forName(DRIVER);
            connection = DriverManager.getConnection(URL, USER, PASSWORD);
            initializeDatabaseIfNeeded();
            System.out.println("Connexion a la base locale etablie avec succes.");
            checkDatabaseSchema();
        } catch (ClassNotFoundException e) {
            System.err.println("Driver base de donnees introuvable: " + DRIVER);
            e.printStackTrace();
        } catch (SQLException e) {
            System.err.println("Erreur de connexion : " + e.getMessage());
            connection = null;
        }
    }

    private static String resolveJdbcUrl(String jdbcUrl) {
        if (jdbcUrl == null || !jdbcUrl.startsWith("jdbc:h2:file:")) {
            return jdbcUrl;
        }

        String prefix = "jdbc:h2:file:";
        int optionsIndex = jdbcUrl.indexOf(';', prefix.length());
        String rawPath = optionsIndex >= 0
                ? jdbcUrl.substring(prefix.length(), optionsIndex)
                : jdbcUrl.substring(prefix.length());
        String options = optionsIndex >= 0 ? jdbcUrl.substring(optionsIndex) : "";

        if (rawPath.trim().isEmpty() || isAbsoluteDatabasePath(rawPath)) {
            return jdbcUrl;
        }

        Path resolvedPath = AppConfig.resolvePath(rawPath);
        Path parent = resolvedPath.getParent();
        if (parent != null) {
            try {
                Files.createDirectories(parent);
            } catch (IOException e) {
                System.err.println("Impossible de creer le dossier de donnees: " + parent);
            }
        }

        String normalizedPath = resolvedPath.toString().replace('\\', '/');
        return prefix + normalizedPath + options;
    }

    private static boolean isAbsoluteDatabasePath(String rawPath) {
        return rawPath.startsWith("~/")
                || rawPath.startsWith("~\\")
                || rawPath.startsWith("/")
                || rawPath.startsWith("\\\\")
                || rawPath.matches("^[A-Za-z]:[\\\\/].*");
    }

    private void initializeDatabaseIfNeeded() throws SQLException {
        if (!isH2Connection()) {
            return;
        }

        DatabaseMetaData metaData = connection.getMetaData();
        if (tableExists(metaData, "users")) {
            return;
        }

        Path initScriptPath = AppConfig.findFirstExistingPath(INIT_SCRIPT, "AllProject/" + INIT_SCRIPT);
        if (initScriptPath == null) {
            throw new SQLException("Script d'initialisation introuvable: " + INIT_SCRIPT);
        }

        try (Reader reader = Files.newBufferedReader(initScriptPath, StandardCharsets.UTF_8)) {
            RunScript.execute(connection, reader);
            System.out.println("Base locale initialisee depuis: " + initScriptPath);
        } catch (IOException e) {
            throw new SQLException("Impossible de lire le script d'initialisation: " + initScriptPath, e);
        }
    }

    private boolean isH2Connection() {
        return DRIVER.toLowerCase(Locale.ROOT).contains("h2") || URL.startsWith("jdbc:h2:");
    }

    public static MyDatabase getInstance() {
        if (instance == null) {
            instance = new MyDatabase();
        }
        return instance;
    }

    public Connection getConnection() {
        try {
            if (connection == null || connection.isClosed() || !connection.isValid(5)) {
                connect();
            }
        } catch (SQLException e) {
            connection = null;
        }
        return connection;
    }

    public boolean isConnected() {
        try {
            return connection != null && !connection.isClosed() && connection.isValid(5);
        } catch (SQLException e) {
            return false;
        }
    }

    private void checkDatabaseSchema() {
        if (connection == null) {
            return;
        }

        try (Statement st = connection.createStatement()) {
            DatabaseMetaData metaData = connection.getMetaData();

            migratePostsSentiment(st, metaData);
            migrateUsersFaceProfil(st, metaData);
            migrateUsersVerificationColumns(st, metaData);
            dropDeprecatedUserColumns(st, metaData);
            migrateChatbotHistoryTables(st, metaData);

            System.out.println("Migration DB terminee avec succes.");
        } catch (SQLException e) {
            System.err.println("Erreur globale migration DB : " + e.getMessage());
        }
    }

    private void migratePostsSentiment(Statement st, DatabaseMetaData metaData) {
        try {
            if (tableExists(metaData, "posts") && !columnExists(metaData, "posts", "sentiment")) {
                st.execute("ALTER TABLE posts ADD COLUMN sentiment VARCHAR(50) DEFAULT 'neutral'");
            }
        } catch (SQLException e) {
            System.err.println("Note: table 'posts' might not exist: " + e.getMessage());
        }
    }

    private void migrateUsersFaceProfil(Statement st, DatabaseMetaData metaData) {
        try {
            if (tableExists(metaData, "users") && !columnExists(metaData, "users", "PhotoProfil")) {
                st.execute("ALTER TABLE users ADD COLUMN PhotoProfil VARCHAR(255)");
                System.out.println("Migration DB : colonne 'PhotoProfil' ajoutee.");
            }
        } catch (SQLException e) {
            System.err.println("Erreur PhotoProfil: " + e.getMessage());
        }
    }

    private void migrateUsersVerificationColumns(Statement st, DatabaseMetaData metaData) {
        String[] definitions = {
                "verificationCode VARCHAR(255) DEFAULT NULL",
                "isVerified BOOLEAN DEFAULT FALSE",
                "id_user_str VARCHAR(255) DEFAULT NULL",
                "verification_code_expires_at TIMESTAMP NULL DEFAULT NULL",
                "face_vector TEXT DEFAULT NULL"
        };

        String[] columnNames = {
                "verificationCode",
                "isVerified",
                "id_user_str",
                "verification_code_expires_at",
                "face_vector"
        };

        for (int i = 0; i < definitions.length; i++) {
            try {
                if (tableExists(metaData, "users") && !columnExists(metaData, "users", columnNames[i])) {
                    st.execute("ALTER TABLE users ADD COLUMN " + definitions[i]);
                    System.out.println("Migration DB : colonne '" + columnNames[i] + "' ajoutee.");
                }
            } catch (SQLException e) {
                System.err.println("Erreur migration '" + columnNames[i] + "': " + e.getMessage());
            }
        }

        try {
            if (tableExists(metaData, "users") && !indexExists(metaData, "users", "idx_users_id_user_str")) {
                st.execute("CREATE UNIQUE INDEX idx_users_id_user_str ON users (id_user_str)");
            }
        } catch (SQLException e) {
            System.err.println("Erreur index id_user_str: " + e.getMessage());
        }
    }

    private void dropDeprecatedUserColumns(Statement st, DatabaseMetaData metaData) {
        String[] deprecatedCols = { "UserID", "mot_de_passe" };
        for (String depCol : deprecatedCols) {
            try {
                if (tableExists(metaData, "users") && columnExists(metaData, "users", depCol)) {
                    st.execute("ALTER TABLE users DROP COLUMN " + depCol);
                    System.out.println("Migration DB : colonne '" + depCol + "' supprimee.");
                }
            } catch (SQLException e) {
                System.err.println("Erreur suppression '" + depCol + "': " + e.getMessage());
            }
        }
    }

    private void migrateChatbotHistoryTables(Statement st, DatabaseMetaData metaData) throws SQLException {
        st.execute("""
                CREATE TABLE IF NOT EXISTS chatbot_conversations (
                    id_chatbot_conversation INT AUTO_INCREMENT PRIMARY KEY,
                    id_user INT NOT NULL,
                    title VARCHAR(255) NOT NULL DEFAULT 'Nouvelle discussion',
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                )
                """);
        st.execute(
                "CREATE INDEX IF NOT EXISTS idx_chatbot_conversations_user_updated ON chatbot_conversations (id_user, updated_at)");

        st.execute("""
                CREATE TABLE IF NOT EXISTS chatbot_messages (
                    id_chatbot_message INT AUTO_INCREMENT PRIMARY KEY,
                    id_chatbot_conversation INT NOT NULL,
                    sender_role VARCHAR(20) NOT NULL,
                    content TEXT NOT NULL,
                    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                )
                """);
        st.execute(
                "CREATE INDEX IF NOT EXISTS idx_chatbot_messages_conversation_created ON chatbot_messages (id_chatbot_conversation, created_at)");

        if (tableExists(metaData, "chatbot_conversations")) {
            if (!columnExists(metaData, "chatbot_conversations", "id_user")) {
                st.execute("ALTER TABLE chatbot_conversations ADD COLUMN id_user INT NOT NULL DEFAULT 0");
            }
            if (!columnExists(metaData, "chatbot_conversations", "title")) {
                st.execute(
                        "ALTER TABLE chatbot_conversations ADD COLUMN title VARCHAR(255) NOT NULL DEFAULT 'Nouvelle discussion'");
            }
            if (!columnExists(metaData, "chatbot_conversations", "created_at")) {
                st.execute(
                        "ALTER TABLE chatbot_conversations ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            }
            if (!columnExists(metaData, "chatbot_conversations", "updated_at")) {
                st.execute(
                        "ALTER TABLE chatbot_conversations ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP");
            }
        }

        if (tableExists(metaData, "chatbot_messages")) {
            if (!columnExists(metaData, "chatbot_messages", "id_chatbot_conversation")) {
                st.execute("ALTER TABLE chatbot_messages ADD COLUMN id_chatbot_conversation INT NOT NULL DEFAULT 0");
            }
            if (!columnExists(metaData, "chatbot_messages", "sender_role")) {
                st.execute(
                        "ALTER TABLE chatbot_messages ADD COLUMN sender_role VARCHAR(20) NOT NULL DEFAULT 'assistant'");
            }
            if (!columnExists(metaData, "chatbot_messages", "content")) {
                st.execute("ALTER TABLE chatbot_messages ADD COLUMN content TEXT NOT NULL");
            }
            if (!columnExists(metaData, "chatbot_messages", "created_at")) {
                st.execute("ALTER TABLE chatbot_messages ADD COLUMN created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP");
            }
        }
    }

    private boolean tableExists(DatabaseMetaData metaData, String tableName) throws SQLException {
        return findActualTableName(metaData, tableName) != null;
    }

    private boolean columnExists(DatabaseMetaData metaData, String tableName, String columnName) throws SQLException {
        try (ResultSet rs = metaData.getColumns(null, null, "%", "%")) {
            while (rs.next()) {
                if (matchesIdentifier(rs.getString("TABLE_NAME"), tableName)
                        && matchesIdentifier(rs.getString("COLUMN_NAME"), columnName)) {
                    return true;
                }
            }
        }
        return false;
    }

    private boolean indexExists(DatabaseMetaData metaData, String tableName, String indexName) throws SQLException {
        String actualTableName = findActualTableName(metaData, tableName);
        if (actualTableName == null) {
            return false;
        }

        try (ResultSet rs = metaData.getIndexInfo(null, null, actualTableName, false, false)) {
            while (rs.next()) {
                if (matchesIdentifier(rs.getString("INDEX_NAME"), indexName)) {
                    return true;
                }
            }
        }
        return false;
    }

    private String findActualTableName(DatabaseMetaData metaData, String tableName) throws SQLException {
        try (ResultSet rs = metaData.getTables(null, null, "%", new String[] { "TABLE", "VIEW" })) {
            while (rs.next()) {
                String actualName = rs.getString("TABLE_NAME");
                if (matchesIdentifier(actualName, tableName)) {
                    return actualName;
                }
            }
        }
        return null;
    }

    private boolean matchesIdentifier(String actual, String expected) {
        return actual != null && expected != null && actual.equalsIgnoreCase(expected);
    }

    public void closeConnection() {
        if (connection != null) {
            try {
                connection.close();
            } catch (SQLException ignored) {
            }
        }
    }
}
