# Migration script: Copy Reservation, Reclamation, Boutique, Utilisateur from Houda's project
# Keep Forum, Messages, Destination untouched

$src = "C:\Users\HP\Downloads\Esprit-PIDEV-3A13-2526-TuniVoyage-test_houda"
$dst = "C:\Users\HP\hedi_WEB64"

Write-Host "=== STEP 1: Copy Entity files ===" -ForegroundColor Cyan

# Entity\Boutique\* (same path)
Copy-Item "$src\src\Entity\Boutique\*" "$dst\src\Entity\Boutique\" -Force -Recurse
Write-Host "  Copied Entity\Boutique"

# Entity\Reclamation\* (same path)
Copy-Item "$src\src\Entity\Reclamation\*" "$dst\src\Entity\Reclamation\" -Force -Recurse
Write-Host "  Copied Entity\Reclamation"

# Entity\Reservation.php -> Entity\Reservation\Reservation.php (need namespace change)
New-Item -ItemType Directory -Force -Path "$dst\src\Entity\Reservation" | Out-Null
Copy-Item "$src\src\Entity\Reservation.php" "$dst\src\Entity\Reservation\Reservation.php" -Force
Write-Host "  Copied Entity\Reservation"

# Entity\User.php -> Entity\Utilisateur\User.php (need namespace change)
New-Item -ItemType Directory -Force -Path "$dst\src\Entity\Utilisateur" | Out-Null
Copy-Item "$src\src\Entity\User.php" "$dst\src\Entity\Utilisateur\User.php" -Force
Write-Host "  Copied Entity\Utilisateur\User"

Write-Host "=== STEP 2: Copy Controller files ===" -ForegroundColor Cyan

# Controller\Boutique\* (same path)
Remove-Item "$dst\src\Controller\Boutique" -Recurse -Force -ErrorAction SilentlyContinue
Copy-Item "$src\src\Controller\Boutique" "$dst\src\Controller\Boutique" -Force -Recurse
Write-Host "  Copied Controller\Boutique"

# Controller\Reclamation\* (same path)
Remove-Item "$dst\src\Controller\Reclamation" -Recurse -Force -ErrorAction SilentlyContinue
Copy-Item "$src\src\Controller\Reclamation" "$dst\src\Controller\Reclamation" -Force -Recurse
Write-Host "  Copied Controller\Reclamation"

# Controller\Reservation\* (same path)
Remove-Item "$dst\src\Controller\Reservation" -Recurse -Force -ErrorAction SilentlyContinue
Copy-Item "$src\src\Controller\Reservation" "$dst\src\Controller\Reservation" -Force -Recurse
Write-Host "  Copied Controller\Reservation"

# Controller\Utilisateur\* (same path)
Remove-Item "$dst\src\Controller\Utilisateur" -Recurse -Force -ErrorAction SilentlyContinue
Copy-Item "$src\src\Controller\Utilisateur" "$dst\src\Controller\Utilisateur" -Force -Recurse
Write-Host "  Copied Controller\Utilisateur"

# Controller\Admin\Utilisateur\* (same path)
New-Item -ItemType Directory -Force -Path "$dst\src\Controller\Admin\Utilisateur" | Out-Null
Copy-Item "$src\src\Controller\Admin\Utilisateur\*" "$dst\src\Controller\Admin\Utilisateur\" -Force -Recurse
Write-Host "  Copied Controller\Admin\Utilisateur"

# Controller\Admin\DashboardController.php
Copy-Item "$src\src\Controller\Admin\DashboardController.php" "$dst\src\Controller\Admin\DashboardController.php" -Force
Write-Host "  Copied Controller\Admin\DashboardController"

# Controller\Shared\SessionControllerTrait.php
Copy-Item "$src\src\Controller\Shared\SessionControllerTrait.php" "$dst\src\Controller\Shared\SessionControllerTrait.php" -Force
Write-Host "  Copied Controller\Shared\SessionControllerTrait"

# Controller\ForgotPasswordController.php (uses User)
Copy-Item "$src\src\Controller\ForgotPasswordController.php" "$dst\src\Controller\ForgotPasswordController.php" -Force
Write-Host "  Copied Controller\ForgotPasswordController"

# Controller\UploadController.php
Copy-Item "$src\src\Controller\UploadController.php" "$dst\src\Controller\UploadController.php" -Force
Write-Host "  Copied Controller\UploadController"

# Controller\ChatbotController.php
Copy-Item "$src\src\Controller\ChatbotController.php" "$dst\src\Controller\ChatbotController.php" -Force
Write-Host "  Copied Controller\ChatbotController"

Write-Host "=== STEP 3: Copy Repository files ===" -ForegroundColor Cyan

# Repository\Boutique\* (same path)
Copy-Item "$src\src\Repository\Boutique\*" "$dst\src\Repository\Boutique\" -Force -Recurse
Write-Host "  Copied Repository\Boutique"

# Repository\Reclamation\* (same path)
Copy-Item "$src\src\Repository\Reclamation\*" "$dst\src\Repository\Reclamation\" -Force -Recurse
Write-Host "  Copied Repository\Reclamation"

# Repository\ReservationRepository.php (same path)
Copy-Item "$src\src\Repository\ReservationRepository.php" "$dst\src\Repository\ReservationRepository.php" -Force
Write-Host "  Copied Repository\ReservationRepository"

# Repository\UserRepository.php -> Repository\Utilisateur\UserRepository.php
New-Item -ItemType Directory -Force -Path "$dst\src\Repository\Utilisateur" | Out-Null
Copy-Item "$src\src\Repository\UserRepository.php" "$dst\src\Repository\Utilisateur\UserRepository.php" -Force
# Also keep root level if it exists
Copy-Item "$src\src\Repository\UserRepository.php" "$dst\src\Repository\UserRepository.php" -Force
Write-Host "  Copied Repository\UserRepository"

Write-Host "=== STEP 4: Copy Form files ===" -ForegroundColor Cyan

# Form\Boutique\* (same path)
Copy-Item "$src\src\Form\Boutique\*" "$dst\src\Form\Boutique\" -Force -Recurse
Write-Host "  Copied Form\Boutique"

# Form\Reclamation\* (same path)
Copy-Item "$src\src\Form\Reclamation\*" "$dst\src\Form\Reclamation\" -Force -Recurse
Write-Host "  Copied Form\Reclamation"

# Form\ReservationType.php -> Form\Reservation\ReservationType.php
New-Item -ItemType Directory -Force -Path "$dst\src\Form\Reservation" | Out-Null
Copy-Item "$src\src\Form\ReservationType.php" "$dst\src\Form\Reservation\ReservationType.php" -Force
Write-Host "  Copied Form\Reservation\ReservationType"

# Form\LoginType.php -> Form\Utilisateur\LoginType.php
New-Item -ItemType Directory -Force -Path "$dst\src\Form\Utilisateur" | Out-Null
Copy-Item "$src\src\Form\LoginType.php" "$dst\src\Form\Utilisateur\LoginType.php" -Force
Write-Host "  Copied Form\Utilisateur\LoginType"

# Form\ProfileType.php -> Form\Utilisateur\ProfileType.php
Copy-Item "$src\src\Form\ProfileType.php" "$dst\src\Form\Utilisateur\ProfileType.php" -Force
Write-Host "  Copied Form\Utilisateur\ProfileType"

# Form\RegistrationType.php -> Form\Utilisateur\RegistrationType.php
Copy-Item "$src\src\Form\RegistrationType.php" "$dst\src\Form\Utilisateur\RegistrationType.php" -Force
Write-Host "  Copied Form\Utilisateur\RegistrationType"

# Form\UserType.php -> Form\Utilisateur\UserType.php
Copy-Item "$src\src\Form\UserType.php" "$dst\src\Form\Utilisateur\UserType.php" -Force
Write-Host "  Copied Form\Utilisateur\UserType"

# Form\Validation\Boutique\* (same path)
New-Item -ItemType Directory -Force -Path "$dst\src\Form\Validation\Boutique" | Out-Null
Copy-Item "$src\src\Form\Validation\Boutique\*" "$dst\src\Form\Validation\Boutique\" -Force -Recurse
Write-Host "  Copied Form\Validation\Boutique"

# Form\Validation\Utilisateur\* (same path)
Copy-Item "$src\src\Form\Validation\Utilisateur\*" "$dst\src\Form\Validation\Utilisateur\" -Force -Recurse
Write-Host "  Copied Form\Validation\Utilisateur"

Write-Host "=== STEP 5: Copy Service files ===" -ForegroundColor Cyan

# Service\Boutique\* (same path)
Copy-Item "$src\src\Service\Boutique\*" "$dst\src\Service\Boutique\" -Force -Recurse
Write-Host "  Copied Service\Boutique"

# Service\Reclamation\* (same path)
Copy-Item "$src\src\Service\Reclamation\*" "$dst\src\Service\Reclamation\" -Force -Recurse
Write-Host "  Copied Service\Reclamation"

# Service\Reservation\* (same path)
New-Item -ItemType Directory -Force -Path "$dst\src\Service\Reservation" | Out-Null
Copy-Item "$src\src\Service\Reservation\*" "$dst\src\Service\Reservation\" -Force -Recurse
Write-Host "  Copied Service\Reservation"

# Service\Utilisateur\* (same path)
Copy-Item "$src\src\Service\Utilisateur\*" "$dst\src\Service\Utilisateur\" -Force -Recurse
Write-Host "  Copied Service\Utilisateur"

# Service\AI\* (same path)
Copy-Item "$src\src\Service\AI\*" "$dst\src\Service\AI\" -Force -Recurse
Write-Host "  Copied Service\AI"

# Service\Shared\* (same path)
Copy-Item "$src\src\Service\Shared\*" "$dst\src\Service\Shared\" -Force -Recurse
Write-Host "  Copied Service\Shared"

Write-Host "=== STEP 6: Copy Security files ===" -ForegroundColor Cyan

# Security\* (same path)
New-Item -ItemType Directory -Force -Path "$dst\src\Security" | Out-Null
Copy-Item "$src\src\Security\*" "$dst\src\Security\" -Force -Recurse
Write-Host "  Copied Security"

# EventSubscriber
if (Test-Path "$src\src\EventSubscriber\FaceLoginSubscriber.php") {
    New-Item -ItemType Directory -Force -Path "$dst\src\EventSubscriber" | Out-Null
    Copy-Item "$src\src\EventSubscriber\FaceLoginSubscriber.php" "$dst\src\EventSubscriber\FaceLoginSubscriber.php" -Force
    Write-Host "  Copied EventSubscriber\FaceLoginSubscriber"
}

Write-Host "=== STEP 7: Copy Template files ===" -ForegroundColor Cyan

# Templates for the 4 modules
foreach ($tplDir in @('reservation','reclamation','boutique','utilisateur','registration','security','auth')) {
    $srcDir = "$src\templates\$tplDir"
    if (Test-Path $srcDir) {
        Remove-Item "$dst\templates\$tplDir" -Recurse -Force -ErrorAction SilentlyContinue
        Copy-Item $srcDir "$dst\templates\$tplDir" -Force -Recurse
        Write-Host "  Copied templates\$tplDir"
    }
}

# Also copy chatbot, home, admin templates
foreach ($tplDir in @('chatbot','home','admin')) {
    $srcDir = "$src\templates\$tplDir"
    if (Test-Path $srcDir) {
        Remove-Item "$dst\templates\$tplDir" -Recurse -Force -ErrorAction SilentlyContinue
        Copy-Item $srcDir "$dst\templates\$tplDir" -Force -Recurse
        Write-Host "  Copied templates\$tplDir"
    }
}

Write-Host "=== STEP 8: Fix namespaces in all PHP files ===" -ForegroundColor Cyan

# Get all PHP files in src that we need to fix
$phpFiles = Get-ChildItem "$dst\src" -Recurse -File -Filter "*.php"

foreach ($file in $phpFiles) {
    $content = Get-Content $file.FullName -Raw
    $original = $content
    
    # --- Fix Entity namespace declarations for relocated files ---
    
    # Entity\Utilisateur\User.php: fix namespace
    if ($file.FullName -like "*\Entity\Utilisateur\User.php") {
        $content = $content -replace 'namespace App\\Entity;', 'namespace App\Entity\Utilisateur;'
        # Add PasswordAuthenticatedUserInterface
        if ($content -notmatch 'PasswordAuthenticatedUserInterface') {
            $content = $content -replace 'use Symfony\\Component\\Security\\Core\\User\\UserInterface;', "use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;`nuse Symfony\Component\Security\Core\User\UserInterface;"
            $content = $content -replace 'class User implements UserInterface', 'class User implements UserInterface, PasswordAuthenticatedUserInterface'
        }
    }
    
    # Entity\Reservation\Reservation.php: fix namespace
    if ($file.FullName -like "*\Entity\Reservation\Reservation.php") {
        $content = $content -replace 'namespace App\\Entity;', 'namespace App\Entity\Reservation;'
    }
    
    # Repository\Utilisateur\UserRepository.php: fix namespace
    if ($file.FullName -like "*\Repository\Utilisateur\UserRepository.php") {
        $content = $content -replace 'namespace App\\Repository;', 'namespace App\Repository\Utilisateur;'
    }
    
    # Form\Reservation\ReservationType.php: fix namespace
    if ($file.FullName -like "*\Form\Reservation\ReservationType.php") {
        $content = $content -replace 'namespace App\\Form;', 'namespace App\Form\Reservation;'
    }
    
    # Form\Utilisateur\*.php: fix namespace
    if ($file.FullName -match '\\Form\\Utilisateur\\(LoginType|ProfileType|RegistrationType|UserType)\.php$') {
        $content = $content -replace 'namespace App\\Form;', 'namespace App\Form\Utilisateur;'
    }
    
    # --- Fix use statements globally across ALL files ---
    
    # Entity references
    $content = $content -replace 'use App\\Entity\\User;', 'use App\Entity\Utilisateur\User;'
    $content = $content -replace '(?<!Reservation\\)use App\\Entity\\Reservation;', 'use App\Entity\Reservation\Reservation;'
    $content = $content -replace 'use App\\Entity\\Destination;', 'use App\Entity\Destination\Destination;'
    $content = $content -replace 'use App\\Entity\\TypeDestination;', 'use App\Entity\Destination\TypeDestination;'
    $content = $content -replace 'use App\\Entity\\Avis;', 'use App\Entity\Destination\Avis;'
    
    # Repository references
    $content = $content -replace 'use App\\Repository\\UserRepository;', 'use App\Repository\Utilisateur\UserRepository;'
    
    # Form references
    $content = $content -replace 'use App\\Form\\ReservationType;', 'use App\Form\Reservation\ReservationType;'
    $content = $content -replace 'use App\\Form\\LoginType;', 'use App\Form\Utilisateur\LoginType;'
    $content = $content -replace 'use App\\Form\\ProfileType;', 'use App\Form\Utilisateur\ProfileType;'
    $content = $content -replace 'use App\\Form\\RegistrationType;', 'use App\Form\Utilisateur\RegistrationType;'
    $content = $content -replace 'use App\\Form\\UserType;', 'use App\Form\Utilisateur\UserType;'
    
    # Fix double-nested references (if replacements create duplicates)
    $content = $content -replace 'App\\Entity\\Utilisateur\\Utilisateur\\', 'App\Entity\Utilisateur\'
    $content = $content -replace 'App\\Entity\\Reservation\\Reservation\\', 'App\Entity\Reservation\'
    $content = $content -replace 'App\\Entity\\Destination\\Destination\\', 'App\Entity\Destination\'
    $content = $content -replace 'App\\Repository\\Utilisateur\\Utilisateur\\', 'App\Repository\Utilisateur\'
    $content = $content -replace 'App\\Form\\Reservation\\Reservation\\', 'App\Form\Reservation\'
    $content = $content -replace 'App\\Form\\Utilisateur\\Utilisateur\\', 'App\Form\Utilisateur\'
    
    if ($content -ne $original) {
        Set-Content $file.FullName -Value $content -NoNewline
        Write-Host "  Fixed: $($file.FullName.Replace($dst, ''))" -ForegroundColor Yellow
    }
}

Write-Host "=== STEP 9: Fix namespaces in Twig templates ===" -ForegroundColor Cyan

# Fix any entity references in twig templates for the 4 modules
$twigFiles = Get-ChildItem "$dst\templates" -Recurse -File -Filter "*.twig"
foreach ($file in $twigFiles) {
    $content = Get-Content $file.FullName -Raw -ErrorAction SilentlyContinue
    if ($content) {
        $original = $content
        # Fix any PHP-style class references in Twig
        $content = $content -replace 'App\\Entity\\User', 'App\Entity\Utilisateur\User'
        $content = $content -replace 'App\\Entity\\Utilisateur\\Utilisateur\\', 'App\Entity\Utilisateur\'
        if ($content -ne $original) {
            Set-Content $file.FullName -Value $content -NoNewline
            Write-Host "  Fixed: $($file.FullName.Replace($dst, ''))" -ForegroundColor Yellow
        }
    }
}

Write-Host "`n=== MIGRATION COMPLETE ===" -ForegroundColor Green
Write-Host "Modules replaced: Reservation, Reclamation, Boutique, Utilisateur"
Write-Host "Modules preserved: Forum, Messages, Destination"
