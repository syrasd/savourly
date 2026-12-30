<?php
declare(strict_types=1);

/**
 * Retired legacy payment endpoint.
 * All Premium orders now go exclusively through WhatsApp checkout on payment.php
 * and are activated only when an admin confirms "Payment received".
 */
http_response_code(410);
header('Content-Type: application/json; charset=UTF-8');
echo json_encode([
    'ok' => false,
    'error' => 'Gone',
    'message' => 'This endpoint is retired. Please use WhatsApp checkout on payment.php.',
]);
