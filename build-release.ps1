#Requires -Version 5.1
<#
  Builds a distributable ZIP of this plugin without node_modules and other dev-only paths.
  Usage (from this folder in PowerShell):
    .\build-release.ps1
  Optional:
    .\build-release.ps1 -OutputPath "C:\path\to\odds-comparison-plugin-release.zip"
#>
param(
	[string] $OutputPath = ""
)

$ErrorActionPreference = "Stop"

$PluginRoot = $PSScriptRoot
$MainFile   = Join-Path $PluginRoot "odds-comparison-plugin.php"
if ( -not ( Test-Path -LiteralPath $MainFile ) ) {
	throw "Run this script from the plugin root (odds-comparison-plugin folder)."
}

if ( $OutputPath -eq "" ) {
	$OutputPath = Join-Path $PluginRoot "odds-comparison-plugin-release.zip"
}

$stagingRoot = Join-Path $env:TEMP ( "odds-comparison-release-" + [guid]::NewGuid().ToString( "N" ) )
$stagingPlugin = Join-Path $stagingRoot "odds-comparison-plugin"

try {
	New-Item -ItemType Directory -Path $stagingPlugin -Force | Out-Null

	# /E copy subdirs, /XD exclude dirs, /NFL /NDL /NJH /NJS /NP quiet summary
	$robolog = Join-Path $env:TEMP ( "robocopy-odds-" + [guid]::NewGuid().ToString( "N" ) + ".log" )
	$args = @(
		$PluginRoot,
		$stagingPlugin,
		"/E",
		"/XD", "node_modules", ".git", ".svn", ".hg", ".vscode", ".cursor",
		"/XF", "*.log", ".DS_Store", "Thumbs.db",
		"/NFL", "/NDL", "/NJH", "/NJS", "/NP"
	)
	$p = Start-Process -FilePath "robocopy.exe" -ArgumentList $args -Wait -PassThru -NoNewWindow -RedirectStandardOutput $robolog
	# Robocopy exit codes 0-7 mean success with different copy stats; >=8 is failure.
	if ( $p.ExitCode -ge 8 ) {
		throw "robocopy failed with exit code $($p.ExitCode). See log: $robolog"
	}

	if ( Test-Path -LiteralPath $OutputPath ) {
		Remove-Item -LiteralPath $OutputPath -Force
	}
	Compress-Archive -Path $stagingPlugin -DestinationPath $OutputPath -CompressionLevel Optimal -Force

	Write-Host "Release ZIP created:"
	Write-Host $OutputPath
	$sizeMb = [math]::Round( ( Get-Item -LiteralPath $OutputPath ).Length / 1MB, 2 )
	Write-Host ("Size: {0} MB" -f $sizeMb)
}
finally {
	if ( Test-Path -LiteralPath $stagingRoot ) {
		Remove-Item -LiteralPath $stagingRoot -Recurse -Force -ErrorAction SilentlyContinue
	}
}
