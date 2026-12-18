# Outils de tests/v1.bat (traitement de texte). Ne pas lancer a la main.
param(
    [string]$Commande,
    [string]$A,
    [string]$B,
    [string]$C
)

$utf8 = New-Object System.Text.UTF8Encoding($false)   # UTF-8 sans BOM

function Lire([string]$chemin) {
    return [System.IO.File]::ReadAllText($chemin, $utf8).Replace("`r`n", "`n")
}

switch ($Commande) {

    # extraireId <fichier> : affiche le premier "id":N du fichier
    'extraireId' {
        $texte = Lire $A
        if ($texte -match '"id":(\d+)') { Write-Output $Matches[1] }
    }

    # normaliser <entree> <sortie> [id a masquer] : remplace les valeurs qui changent a chaque appel
    'normaliser' {
        $texte = Lire $A
        $texte = [regex]::Replace($texte, '"date_vente":"[^"]*"', '"date_vente":"DATE"')
        if ($C) { $texte = [regex]::Replace($texte, '"id":' + [regex]::Escape($C) + '(?=[,}])', '"id":ID') }
        [System.IO.File]::WriteAllText($B, $texte, $utf8)
    }

    # comparer <dossier ref> <dossier out> : OK / DIFF pour chaque fichier de reference
    'comparer' {
        $ko = 0
        foreach ($f in (Get-ChildItem -Path $A -Filter *.txt | Sort-Object Name)) {
            $autre = Join-Path $B $f.Name
            if (-not (Test-Path $autre)) { Write-Output ("MANQUE " + $f.Name); $ko = 1; continue }
            $ref = Lire $f.FullName
            $cur = Lire $autre
            if ($ref -ceq $cur) {
                Write-Output ("OK    " + $f.Name)
            } else {
                Write-Output ("DIFF  " + $f.Name)
                $ko = 1
                Compare-Object ($ref -split "`n") ($cur -split "`n") | Select-Object -First 8 |
                    ForEach-Object { Write-Output ("      " + $_.SideIndicator + " " + $_.InputObject) }
            }
        }
        exit $ko
    }

    default { Write-Output "Commande inconnue : $Commande"; exit 2 }
}