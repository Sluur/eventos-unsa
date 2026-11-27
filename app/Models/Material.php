<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Material extends Model
{
    use HasFactory;

    protected $table = 'evento_materiales';

    protected $fillable = ['evento_id', 'nombre', 'archivo', 'subido_por'];

    public function evento()
    {
        return $this->belongsTo(Evento::class);
    }

    public function autor()
    {
        return $this->belongsTo(User::class, 'subido_por');
    }

    public function borrarArchivo(): void
    {
        Storage::disk('local')->delete($this->archivo);
    }
}
