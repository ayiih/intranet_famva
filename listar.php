<?php
header('Content-Type: application/json; charset=utf-8');

$carpeta = $_GET['carpeta'] ?? '';

$permitidas = [
  'decretos' => __DIR__ . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR . 'decretos' . DIRECTORY_SEPARATOR,
  'comite'   => __DIR__ . DIRECTORY_SEPARATOR . 'pdfs' . DIRECTORY_SEPARATOR . 'comite' . DIRECTORY_SEPARATOR,
];

if (!isset($permitidas[$carpeta])) {
  echo json_encode([]);
  exit;
}

$dir = $permitidas[$carpeta];

// Por si no existe la carpeta
if (!is_dir($dir)) {
  echo json_encode([]);
  exit;
}

$archivos = glob($dir . '*.pdf') ?: [];
$lista = array_map('basename', $archivos);

// Opcional: ordenar alfabéticamente
sort($lista, SORT_NATURAL | SORT_FLAG_CASE);

echo json_encode($lista);
