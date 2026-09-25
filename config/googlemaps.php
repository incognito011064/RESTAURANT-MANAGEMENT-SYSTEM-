<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Google Maps JavaScript API
    |--------------------------------------------------------------------------
    |
    | When a key is provided, the admin location pin-picker and the public
    | home "find us" map and the admin location picker render with Google
    | Maps (Places autocomplete + draggable marker).
    |
    | Get a key from https://console.cloud.google.com (enable the Maps
    | JavaScript API and the Places API), then set GOOGLE_MAPS_API_KEY in
    | your .env file.
    |
    */
    'key' => env('GOOGLE_MAPS_API_KEY', ''),

];
