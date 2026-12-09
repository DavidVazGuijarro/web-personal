<?php
declare(strict_types=1);
// Estado público de la campaña de regalo: la app Órbita lo consulta para mostrar el enlace de canje. No expone datos personales.
require __DIR__ . '/promo.php';
ini_set('display_errors', '0');
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=60');
echo json_encode(['left' => promo_campaign_left()]);
