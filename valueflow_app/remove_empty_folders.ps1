# Script per eliminare cartelle e sottocartelle vuote in lib/
# Remove empty folders and subfolders in lib/

$libPath = Join-Path $PSScriptRoot "lib"

Write-Host "Ricerca cartelle vuote in: $libPath" -ForegroundColor Cyan
Write-Host "Searching for empty folders in: $libPath" -ForegroundColor Cyan
Write-Host ""

# Verifica che la cartella lib esista
if (-not (Test-Path $libPath)) {
  Write-Host "ERRORE: La cartella lib non esiste in: $libPath" -ForegroundColor Red
  Write-Host "ERROR: The lib folder does not exist at: $libPath" -ForegroundColor Red
  exit 1
}

Write-Host "Inizio rimozione cartelle vuote..." -ForegroundColor Green
Write-Host "Starting removal of empty folders..." -ForegroundColor Green
Write-Host ""

$totalRemoved = 0
$iteration = 0

# Continua a cercare e rimuovere finché non ci sono più cartelle vuote
do {
  $iteration++
  $removedThisIteration = 0
    
  Write-Host "Iterazione $iteration..." -ForegroundColor Magenta
  Write-Host "Iteration $iteration..." -ForegroundColor Magenta
    
  # Ottieni tutte le sottocartelle, ordinate per profondità (dal più profondo al meno profondo)
  $folders = Get-ChildItem -Path $libPath -Directory -Recurse -Force -ErrorAction SilentlyContinue | 
  Sort-Object { $_.FullName.Split([IO.Path]::DirectorySeparatorChar).Count } -Descending
    
  foreach ($folder in $folders) {
    # Verifica se la cartella esiste ancora (potrebbe essere stata eliminata in questa iterazione)
    if (Test-Path $folder.FullName) {
      # Verifica se la cartella è vuota (ignora .DS_Store e altri file di sistema)
      $items = Get-ChildItem -Path $folder.FullName -Force -ErrorAction SilentlyContinue | 
      Where-Object { $_.Name -ne '.DS_Store' -and $_.Name -ne 'Thumbs.db' -and $_.Name -ne 'desktop.ini' }
            
      if ($items.Count -eq 0) {
        try {
          Write-Host "  Eliminazione: $($folder.FullName)" -ForegroundColor Yellow
          Write-Host "  Removing: $($folder.FullName)" -ForegroundColor Yellow
          Remove-Item -Path $folder.FullName -Force -Recurse -ErrorAction Stop
          $removedThisIteration++
          $totalRemoved++
        }
        catch {
          Write-Host "  Errore nell'eliminazione di: $($folder.FullName)" -ForegroundColor Red
          Write-Host "  Error removing: $($folder.FullName)" -ForegroundColor Red
          Write-Host "  $($_.Exception.Message)" -ForegroundColor Red
        }
      }
    }
  }
    
  Write-Host "  Rimosse in questa iterazione: $removedThisIteration" -ForegroundColor Gray
  Write-Host "  Removed in this iteration: $removedThisIteration" -ForegroundColor Gray
  Write-Host ""
    
} while ($removedThisIteration -gt 0)

Write-Host "========================================" -ForegroundColor Cyan
Write-Host "Completato dopo $iteration iterazioni!" -ForegroundColor Green
Write-Host "Completed after $iteration iterations!" -ForegroundColor Green
Write-Host "Totale cartelle rimosse: $totalRemoved" -ForegroundColor Green
Write-Host "Total folders removed: $totalRemoved" -ForegroundColor Green
Write-Host "========================================" -ForegroundColor Cyan
