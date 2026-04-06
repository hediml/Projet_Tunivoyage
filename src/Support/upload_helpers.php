<?php

if (!function_exists('tunivoyage_upload_root')) {
    function tunivoyage_upload_root() {
        $configured = $_ENV['TUNIVOYAGE_UPLOAD_DIR'] ?? $_SERVER['TUNIVOYAGE_UPLOAD_DIR'] ?? getenv('TUNIVOYAGE_UPLOAD_DIR');
        $root = trim((string) ($configured ?: 'C:/xampp/htdocs/tunivoyage_uploads'));

        return rtrim(str_replace('\\', '/', $root), '/');
    }
}

if (!function_exists('tunivoyage_upload_directory')) {
    function tunivoyage_upload_directory($folder = '') {
        $normalizedFolder = trim(str_replace('\\', '/', (string) $folder), '/');
        if ($normalizedFolder === '') {
            return tunivoyage_upload_root();
        }

        return tunivoyage_upload_root() . '/' . $normalizedFolder;
    }
}

if (!function_exists('tunivoyage_upload_public_path')) {
    function tunivoyage_upload_public_path($folder, $fileName) {
        $normalizedFolder = trim(str_replace('\\', '/', (string) $folder), '/');
        $normalizedFileName = ltrim(str_replace('\\', '/', (string) $fileName), '/');

        if ($normalizedFolder === '') {
            return 'tunivoyage_uploads/' . $normalizedFileName;
        }

        return 'tunivoyage_uploads/' . $normalizedFolder . '/' . $normalizedFileName;
    }
}

if (!function_exists('tunivoyage_ensure_directory')) {
    function tunivoyage_ensure_directory($directory) {
        if (is_dir($directory)) {
            return true;
        }

        return @mkdir($directory, 0775, true) || is_dir($directory);
    }
}

if (!function_exists('tunivoyage_extract_upload_relative_path')) {
    function tunivoyage_extract_upload_relative_path($path, $fallbackFolder = null) {
        $value = trim((string) $path);
        if ($value === '') {
            return '';
        }

        $normalized = str_replace('\\', '/', $value);

        if (preg_match('#(?:^|/)(tunivoyage_uploads/.+)$#i', $normalized, $matches)) {
            return ltrim($matches[1], '/');
        }

        if (preg_match('#(?:^|/)(uploads/(posts|messages|profiles|forum|destinations)/[^?]+)$#i', $normalized, $matches)) {
            return 'tunivoyage_uploads/' . $matches[2] . '/' . basename($matches[1]);
        }

        if (preg_match('#(?:^|/)(posts|messages|profiles|forum|destinations)/([^/?\#]+)$#i', $normalized, $matches)) {
            return 'tunivoyage_uploads/' . strtolower($matches[1]) . '/' . $matches[2];
        }

        if (preg_match('#^https?://#i', $normalized)) {
            $parsedPath = parse_url($normalized, PHP_URL_PATH);
            if (is_string($parsedPath) && $parsedPath !== '') {
                return tunivoyage_extract_upload_relative_path($parsedPath, $fallbackFolder);
            }

            return $normalized;
        }

        if ($fallbackFolder !== null && $fallbackFolder !== '') {
            return 'tunivoyage_uploads/' . trim((string) $fallbackFolder, '/\\') . '/' . basename($normalized);
        }

        return $normalized;
    }
}

if (!function_exists('tunivoyage_is_image_path')) {
    function tunivoyage_is_image_path($path, $fileType = null) {
        $type = strtolower(trim((string) $fileType));
        if ($type !== '' && (strpos($type, 'image/') === 0 || $type === 'image')) {
            return true;
        }

        $normalizedPath = str_replace('\\', '/', (string) $path);
        $parsedPath = parse_url($normalizedPath, PHP_URL_PATH);
        $extension = strtolower(pathinfo((string) ($parsedPath ?: $normalizedPath), PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp'], true);
    }
}
