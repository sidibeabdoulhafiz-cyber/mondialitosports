@echo off
setlocal
rem Placer ce fichier a la racine du projet mondialito puis le lancer (double-clic ou invite de commandes)
cd /d "%~dp0"

if not exist artisan goto :pasprojet

powershell -NoProfile -Command "$l=Get-Content -LiteralPath '%~f0' -Encoding UTF8; $a=[array]::IndexOf($l,'::PS_START'); $b=[array]::IndexOf($l,'::PS_END'); $t=($l[($a+1)..($b-1)]) -join [Environment]::NewLine; [IO.File]::WriteAllText((Join-Path $env:TEMP 'patch_modifs.ps1'), $t, (New-Object Text.UTF8Encoding($true)))"
if errorlevel 1 goto :erreur

powershell -NoProfile -ExecutionPolicy Bypass -File "%TEMP%\patch_modifs.ps1"
if errorlevel 1 goto :erreur
del "%TEMP%\patch_modifs.ps1"

call php artisan view:clear
if errorlevel 1 goto :erreur

call npm run build
if errorlevel 1 goto :erreur

echo.
echo Termine. Recharge la page dans ton navigateur avec Ctrl+F5.
pause
exit /b 0

:pasprojet
echo Fichier artisan introuvable : place ce fichier a la racine du projet mondialito.
pause
exit /b 1

:erreur
echo Une etape a echoue, voir le message ci-dessus.
pause
exit /b 1

::PS_START
$ErrorActionPreference = 'Stop'
$utf8 = New-Object System.Text.UTF8Encoding($false)

function Patch($path, $old, $new, $marker) {
    if (-not (Test-Path -LiteralPath $path)) { throw "Fichier introuvable : $path" }
    $raw = [IO.File]::ReadAllText($path, $utf8)
    $crlf = $raw.Contains("`r`n")
    $txt = $raw -replace "`r`n", "`n"
    if ($txt.Contains($marker)) { Write-Host "Deja applique : $path"; return }
    if (-not $txt.Contains($old)) { throw "Bloc a remplacer introuvable dans $path" }
    $txt = $txt.Replace($old, $new)
    if ($crlf) { $txt = $txt -replace "`n", "`r`n" }
    [IO.File]::WriteAllText($path, $txt, $utf8)
    Write-Host "Modifie : $path"
}

$old1 = @'
        $n = count($graines);
        for ($i = 0; $i < intdiv($n, 2); $i++) {
            $duels[] = [$graines[$i], $graines[$n - 1 - $i]];
        }
    }
'@

$new1 = @'
        $n = count($graines);
        for ($i = 0; $i < intdiv($n, 2); $i++) {
            $duels[] = [$graines[$i], $graines[$n - 1 - $i]];
        }
        // Jamais deux équipes de la même poule au premier tour : on échange l'adversaire avec un autre duel
        $poule = fn (string $g) => preg_match('/^\d+(?:er|e) (.+)$/u', $g, $m) ? $m[1] : null;
        foreach ($duels as $i => [$a, $b]) {
            if ($poule($a) !== null && $poule($a) === $poule($b)) {
                foreach ($duels as $k => [$c, $d]) {
                    if ($k !== $i && $poule($a) !== $poule($d) && $poule($c) !== $poule($b)) {
                        [$duels[$i][1], $duels[$k][1]] = [$d, $b];
                        break;
                    }
                }
            }
        }
    }
'@

Patch 'resources/views/components/ms/schema-tournoi.blade.php' $old1.TrimEnd() $new1.TrimEnd() 'Jamais deux équipes de la même poule'

$old2 = '<x-ms.retour :secours="route(''compte.equipes'')" libelle="Équipes et licences"'
$new2 = '<x-ms.retour :secours="route(''compte.equipes'')" libelle="Mon équipe et licences"'

Patch 'resources/views/livewire/compte/effectif.blade.php' $old2 $new2 'libelle="Mon équipe et licences"'
::PS_END
