<?php

return [

    // segunda firma del certificado (decano, secretario, etc.). Si queda vacia, solo firma el organizador.
    'certificado' => [
        'firma_nombre' => env('CERTIFICADO_FIRMA_NOMBRE'),
        'firma_cargo' => env('CERTIFICADO_FIRMA_CARGO'),
    ],

];
