<?php
$dirs = [
    __DIR__ . '/src/Controller/Boutique',
    __DIR__ . '/src/Controller/Reclamation',
    __DIR__ . '/templates/boutique',
    __DIR__ . '/templates/reclamation'
];

function processDir($dir) {
    if (!is_dir($dir)) return;
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($files as $file) {
        if ($file->isFile()) {
            $path = $file->getRealPath();
            $ext = pathinfo($path, PATHINFO_EXTENSION);
            if ($ext === 'php' || $ext === 'twig') {
                $content = file_get_contents($path);
                $original = $content;
                
                if ($ext === 'php') {
                    // Remove use statement
                    $content = preg_replace('/use App\\\\Security\\\\LegacySessionAuth;\\s*/', '', $content);
                    // Remove argument injection (with or without leading/trailing commas)
                    $content = preg_replace('/,?\\s*LegacySessionAuth\\s+\\$legacyAuth\\s*,?/', '', $content);
                    // Remove from render arrays: 'legacy_auth' => $legacyAuth,
                    $content = preg_replace("/'legacy_auth'\\s*=>\\s*\\$legacyAuth,?/", '', $content);
                    // Legacy call to get user:
                    $content = preg_replace('/\\$legacyAuth->getUser\\(\\)/', '$this->getUser()', $content);
                    // Legacy check if auth:
                    $content = preg_replace('/\\$legacyAuth->isAuthenticated\\(\\)/', '($this->getUser() !== null)', $content);
                    // Remove trait usage line if it causes problems? No, leave the trait usage, we'll fix the trait itself.
                    
                } elseif ($ext === 'twig') {
                    // Replace legacy_auth.isAuthenticated() with app.user
                    $content = str_replace('legacy_auth.isAuthenticated()', 'app.user', $content);
                    // Replace legacy_auth.user with app.user
                    $content = str_replace('legacy_auth.user', 'app.user', $content);
                    // Also legacy_auth checking
                    $content = preg_replace('/legacy_auth\\s*\\?\\s*legacy_auth\\.isAuthenticated\\(\\)/', 'app.user', $content);
                }

                if ($content !== $original) {
                    file_put_contents($path, $content);
                    echo "Updated $path\n";
                }
            }
        }
    }
}

foreach ($dirs as $dir) {
    processDir($dir);
}

// Now handle the trait
$traitPath = __DIR__ . '/src/Controller/Shared/LegacySessionControllerTrait.php';
if (file_exists($traitPath)) {
    $trait = file_get_contents($traitPath);
    // Remove the $legacyAuth from requireLegacyAuth and requireLegacyAdmin
    $trait = preg_replace('/public function requireLegacyAuth\\(LegacySessionAuth \\$legacyAuth\\)/', 'public function requireLegacyAuth()', $trait);
    $trait = preg_replace('/public function requireLegacyAdmin\\(LegacySessionAuth \\$legacyAuth\\)/', 'public function requireLegacyAdmin()', $trait);
    $trait = preg_replace('/\\$legacyAuth->isAuthenticated\\(\\)/', '($this->getUser() !== null)', $trait);
    $trait = preg_replace('/\\$legacyAuth->isAdmin\\(\\)/', '$this->isGranted("ROLE_ADMIN")', $trait);
    file_put_contents($traitPath, $trait);
    echo "Updated Trait\n";
}
