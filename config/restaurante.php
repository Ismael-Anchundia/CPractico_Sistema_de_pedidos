<?php

return [
    'delivery_fee' => (float) env('RESTAURANT_DELIVERY_FEE', 1.50),
    'currency' => env('RESTAURANT_CURRENCY', 'USD'),
];
