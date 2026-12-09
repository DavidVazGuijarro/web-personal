<?php
declare(strict_types=1);
// Estado público que consulta la app Órbita: plazas libres de la campaña de regalo y, cuando ZarpaFTP ya está a la venta,
// el enlace a su página. No expone datos personales.
require __DIR__ . '/promo.php';
ini_set('display_errors', '0');
date_default_timezone_set('Europe/Madrid');

$zarpa = promo_zarpa_url((string)($_GET['lang'] ?? 'es'));
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
echo json_encode(['left' => promo_campaign_left(), 'zarpa' => $zarpa !== null, 'zarpa_url' => $zarpa]);
