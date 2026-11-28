<#
.SYNOPSIS
    Membaca struktur database Microsoft Access (.mdb, .mde, .accdb, .accde)
    secara read-only melalui OLE DB dan menuliskannya sebagai teks.

.DESCRIPTION
    Dipakai untuk audit migrasi aplikasi Excel VBA/.mde ke MySQL. Skrip hanya
    membaca metadata (tabel, kolom, primary key, indeks) dan beberapa baris
    contoh. Berkas Access tidak diubah (Mode=Share Deny Write).
    Provider: ACE.OLEDB.16.0, ACE.OLEDB.12.0, lalu Jet.OLEDB.4.0.

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\read-access-schema.ps1 -Path "D:\path\aplikasi.mde"

.EXAMPLE
    powershell -ExecutionPolicy Bypass -File .\read-access-schema.ps1 -Path "D:\path\aplikasi.mde" -OutFile ".\mde-struktur.txt"
#>
[CmdletBinding()]
param(
    [Parameter(Mandatory = $true)][string]$Path,
    [string]$OutFile = '',
    [int]$SampleRows = 3
)

Set-StrictMode -Version Latest
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Data | Out-Null

if (-not (Test-Path -LiteralPath $Path)) { throw "Berkas tidak ditemukan: $Path" }
$file      = (Resolve-Path -LiteralPath $Path).Path
$extension = [System.IO.Path]::GetExtension($file).ToLowerInvariant()
$providers = @('Microsoft.ACE.OLEDB.16.0', 'Microsoft.ACE.OLEDB.12.0', 'Microsoft.Jet.OLEDB.4.0')
if ($extension -eq '.accdb' -or $extension -eq '.accde') {
    $providers = @('Microsoft.ACE.OLEDB.16.0', 'Microsoft.ACE.OLEDB.12.0')
}

$output = New-Object System.Collections.Generic.List[string]
$schemaErrors = New-Object System.Collections.Generic.List[string]
function Write-Line { param([string]$Text = '') $output.Add($Text); Write-Host $Text }
function Get-Cell {
    param($Row, [string]$Name)
    if (-not $Row.Table.Columns.Contains($Name)) { return '' }
    $value = $Row[$Name]
    if ($null -eq $value -or $value -is [System.DBNull]) { return '' }
    return $value
}
function Get-OleDbTypeName {
    param($Code)
    if ($null -eq $Code -or $Code -eq '') { return '' }
    $map = @{
        2 = 'SmallInt (I2)'; 3 = 'Integer (I4)'; 4 = 'Single (R4)'; 5 = 'Double (R8)'
        6 = 'Currency (CY)'; 7 = 'Date (DATE)'; 8 = 'BSTR'; 11 = 'Boolean (BOOL)'
        14 = 'Decimal'; 16 = 'TinyInt (I1)'; 17 = 'Byte (UI1)'; 18 = 'USmallInt (UI2)'
        19 = 'UInteger (UI4)'; 20 = 'BigInt (I8)'; 21 = 'UBigInt (UI8)'; 64 = 'FileTime'
        72 = 'GUID'; 128 = 'Binary (BYTES)'; 129 = 'Text (STR)'; 130 = 'Text (WSTR)'
        131 = 'Numeric (NUMERIC)'; 133 = 'Date (DBDATE)'; 134 = 'Time (DBTIME)'
        135 = 'DateTime (DBTIMESTAMP)'
    }
    $key = [int]$Code
    if ($map.ContainsKey($key)) { return $map[$key] }
    return "Kode $key"
}

function Get-SchemaTable {
    param($Connection, $Guid, [object[]]$Restrictions, [string]$Label = '')
    # Write-Output -NoEnumerate dipakai agar DataTable tidak dipecah menjadi
    # array baris ketika melewati pipeline PowerShell.
    # Restriction harus memakai $null, bukan string kosong ("") karena provider
    # ACE menolak string kosong dengan pesan "The parameter is incorrect".
    try {
        $table = $Connection.GetOleDbSchemaTable($Guid, $Restrictions)
        Write-Output -NoEnumerate -InputObject $table
    } catch {
        if ($Label -ne '') { $schemaErrors.Add("$Label -> $($_.Exception.Message)") }
        Write-Output -NoEnumerate -InputObject $null
    }
}

$errors = @()
$connection = $null
$providerUsed = ''
$modeUsed = ''
$modes = @('Share Deny Write', 'Read')

:providerLoop foreach ($provider in $providers) {
    foreach ($mode in $modes) {
        try {
            $connection = New-Object System.Data.OleDb.OleDbConnection
            $connection.ConnectionString = "Provider=$provider;Data Source=$file;Mode=$mode;Persist Security Info=False;"
            $connection.Open()
            $providerUsed = $provider
            $modeUsed = $mode
            break providerLoop
        } catch {
            $connection = $null
            $errors += "$provider (Mode=$mode) -> $($_.Exception.Message)"
        }
    }
}
if ($null -eq $connection) { throw ("Gagal membuka berkas Access.`n" + ($errors -join "`n")) }

try {
    Write-Line "Berkas     : $file"
    Write-Line "Provider   : $providerUsed (Mode=$modeUsed)"
    Write-Line "Waktu baca : $(Get-Date -Format 'yyyy-MM-dd HH:mm:ss')"
    Write-Line ''

    $schema = Get-SchemaTable -Connection $connection -Guid ([System.Data.OleDb.OleDbSchemaGuid]::Tables) -Restrictions ([object[]]@($null, $null, $null, $null)) -Label 'Tables'
    $tableNames = @()
    if ($null -ne $schema) {
        foreach ($row in $schema.Rows) {
            if ((Get-Cell $row 'TABLE_TYPE') -eq 'TABLE') { $tableNames += (Get-Cell $row 'TABLE_NAME') }
        }
    }
    $tableNames = @($tableNames | Sort-Object -Unique)

    Write-Line "## Tabel ($($tableNames.Count))"
    foreach ($name in $tableNames) { Write-Line "- $name" }
    Write-Line ''

    foreach ($tableName in $tableNames) {
        Write-Line "## Tabel: $tableName"

        # Metadata kolom: coba dari skema OLE DB, cadangan dari DataReader.
        # Catatan: provider ACE tidak konsisten menerima restriction bertingkat
        # ("The parameter is incorrect"), jadi skema dibaca tanpa restriction
        # lalu disaring memakai kolom TABLE_NAME.
        $columnInfo = @()
        $columns = Get-SchemaTable -Connection $connection -Guid ([System.Data.OleDb.OleDbSchemaGuid]::Columns) -Restrictions $null -Label "Columns($tableName)"
        if ($null -ne $columns -and $columns.Rows.Count -gt 0) {
            foreach ($row in $columns.Rows) {
                if ((Get-Cell $row 'TABLE_NAME') -ne $tableName) { continue }
                $columnInfo += [pscustomobject]@{
                    Nama    = (Get-Cell $row 'COLUMN_NAME')
                    Tipe    = (Get-OleDbTypeName (Get-Cell $row 'DATA_TYPE'))
                    Posisi  = (Get-Cell $row 'ORDINAL_POSITION')
                    Ukuran  = (Get-Cell $row 'CHARACTER_MAXIMUM_LENGTH')
                    Presisi = (Get-Cell $row 'NUMERIC_PRECISION')
                    Skala   = (Get-Cell $row 'NUMERIC_SCALE')
                    Null    = (Get-Cell $row 'IS_NULLABLE')
                }
            }
            $posisiLengkap = (@($columnInfo | Where-Object { $_.Posisi -ne '' }).Count -eq @($columnInfo).Count)
            if ($posisiLengkap) { $columnInfo = @($columnInfo | Sort-Object { [int]$_.Posisi }) }
        }

        $sampleReader = $null
        if ($SampleRows -gt 0 -or @($columnInfo).Count -eq 0) {
            try {
                $command = $connection.CreateCommand()
                $command.CommandText = "SELECT TOP $([Math]::Max($SampleRows, 1)) * FROM [$tableName]"
                $sampleReader = $command.ExecuteReader()
            } catch {
                Write-Line "  (gagal membaca tabel: $($_.Exception.Message))"
            }
        }

        if (@($columnInfo).Count -eq 0 -and $null -ne $sampleReader) {
            $meta = $sampleReader.GetSchemaTable()
            if ($null -ne $meta) {
                foreach ($row in $meta.Rows) {
                    $columnInfo += [pscustomobject]@{
                        Nama    = (Get-Cell $row 'ColumnName')
                        Tipe    = (Get-Cell $row 'DataType')
                        Posisi  = ''
                        Ukuran  = (Get-Cell $row 'ColumnSize')
                        Presisi = (Get-Cell $row 'NumericPrecision')
                        Skala   = (Get-Cell $row 'NumericScale')
                        Null    = (Get-Cell $row 'AllowDBNull')
                    }
                }
            }
        }

        Write-Line 'Kolom:'
        if (@($columnInfo).Count -gt 0) {
            foreach ($info in $columnInfo) {
                Write-Line ("  - {0} | {1} | len={2} | prec={3} | scale={4} | null={5}" -f $info.Nama, $info.Tipe, $info.Ukuran, $info.Presisi, $info.Skala, $info.Null)
            }
        } else {
            Write-Line '  (metadata kolom tidak tersedia)'
        }

        $keys = Get-SchemaTable -Connection $connection -Guid ([System.Data.OleDb.OleDbSchemaGuid]::Primary_Keys) -Restrictions $null -Label "PrimaryKeys($tableName)"
        if ($null -ne $keys -and $keys.Rows.Count -gt 0) {
            $pkColumns = @()
            foreach ($row in $keys.Rows) {
                if ((Get-Cell $row 'TABLE_NAME') -eq $tableName) { $pkColumns += (Get-Cell $row 'COLUMN_NAME') }
            }
            if (@($pkColumns).Count -gt 0) {
                Write-Line 'Primary key:'
                foreach ($pkColumn in $pkColumns) { Write-Line ("  - " + $pkColumn) }
            }
        }

        $indexes = Get-SchemaTable -Connection $connection -Guid ([System.Data.OleDb.OleDbSchemaGuid]::Indexes) -Restrictions $null -Label "Indexes($tableName)"
        if ($null -ne $indexes -and $indexes.Rows.Count -gt 0) {
            $indexLines = @()
            foreach ($row in $indexes.Rows) {
                if ((Get-Cell $row 'TABLE_NAME') -ne $tableName) { continue }
                $indexLines += ("  - {0} | kolom={1} | unik={2} | pk={3}" -f (Get-Cell $row 'INDEX_NAME'), (Get-Cell $row 'COLUMN_NAME'), (Get-Cell $row 'UNIQUE'), (Get-Cell $row 'PRIMARY_KEY'))
            }
            if (@($indexLines).Count -gt 0) {
                Write-Line 'Index:'
                foreach ($indexLine in $indexLines) { Write-Line $indexLine }
            }
        }

        if ($SampleRows -gt 0 -and $null -ne $sampleReader) {
            $names = @()
            for ($i = 0; $i -lt $sampleReader.FieldCount; $i++) { $names += $sampleReader.GetName($i) }
            Write-Line ('Contoh baris: ' + ($names -join ' | '))
            $found = 0
            while ($sampleReader.Read()) {
                $found++
                $values = @()
                for ($i = 0; $i -lt $sampleReader.FieldCount; $i++) {
                    $value = $sampleReader.GetValue($i)
                    if ($value -is [System.DBNull]) { $values += 'NULL' } else { $values += $value.ToString() }
                }
                Write-Line ('  - ' + ($values -join ' | '))
            }
            if ($found -eq 0) { Write-Line '  (tabel kosong)' }
        }
        if ($null -ne $sampleReader) { $sampleReader.Close() }

        Write-Line ''
    }
} finally {
    $connection.Close()
    $connection.Dispose()
}

if ($schemaErrors.Count -gt 0) {
    Write-Line '## Catatan pembacaan skema'
    foreach ($note in $schemaErrors) { Write-Line "- $note" }
    Write-Line ''
}

if ($OutFile -ne '') {
    $output | Set-Content -LiteralPath $OutFile -Encoding UTF8
    Write-Host "Hasil disimpan ke: $OutFile"
}

