<?php

return [
    // Shared secret a courier sends with status updates. Empty means the webhook is off.
    'webhook_secret' => env('COURIER_WEBHOOK_SECRET'),
];
