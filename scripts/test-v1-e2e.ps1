$ErrorActionPreference = "Stop"
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

Write-Host "QuestLearn AI - validation V1 bout en bout"
php vendor/phpunit/phpunit/phpunit `
  tests/Unit/CloudflareGenerateJsonTest.php `
  tests/Feature/Rag/RagCourseIndexingTest.php `
  tests/Feature/Admin/AdminLeconTest.php `
  tests/Feature/Admin/SalleDefiGenerationTest.php `
  tests/Feature/Etudiant/StudentPositionnementTest.php `
  tests/Feature/Etudiant/EtudiantCoursAccessTest.php `
  tests/Feature/Etudiant/ParcoursEtudiantV1E2ETest.php
