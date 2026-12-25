<?php
/* Sunucuda saatlik zamanlanmış görev: php /yol/cron.php */
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/app/boot.php';
echo refresh()['msg'], "\n";
