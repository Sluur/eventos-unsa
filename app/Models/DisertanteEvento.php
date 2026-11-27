<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// la tabla pivote guarda el numero y el codigo del certificado de cada disertante
class DisertanteEvento extends Model
{
    protected $table = 'disertante_evento';

    protected $fillable = ['disertante_id', 'evento_id', 'certificado_numero', 'certificado_codigo'];

    public function disertante()
    {
        return $this->belongsTo(Disertante::class);
    }

    public function evento()
    {
        return $this->belongsTo(Evento::class);
    }
}
