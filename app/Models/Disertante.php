<?php

namespace App\Models;

use App\Mail\InvitacionDisertante;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

class Disertante extends Model
{
    use HasFactory;

    protected $fillable = ['nombre', 'apellido', 'email', 'user_id', 'biografia', 'activo'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function darAcceso(): bool
    {
        $usuario = User::where('email', $this->email)->first();
        $nuevo = !$usuario;

        if ($nuevo) {
            $usuario = User::create([
                'name' => "{$this->nombre} {$this->apellido}",
                'email' => $this->email,
                'password' => Str::random(40),
            ]);
            // entra por el enlace del mail, asi que el email queda verificado
            $usuario->forceFill(['email_verified_at' => now()])->save();
        }

        $usuario->assignRole('disertante');
        $this->update(['user_id' => $usuario->id]);

        if ($nuevo) {
            $this->mandarInvitacion();
        }

        return $nuevo;
    }

    public function mandarInvitacion(): void
    {
        $this->load('user');

        Mail::to($this->user)->queue(new InvitacionDisertante($this, Password::createToken($this->user)));
    }

    public function certificadoEn(Evento $evento): DisertanteEvento
    {
        $registro = DisertanteEvento::where('disertante_id', $this->id)
            ->where('evento_id', $evento->id)
            ->firstOrFail();

        if (!$registro->certificado_numero) {
            $registro->update([
                'certificado_numero' => sprintf('EXA-D-%d-%06d', $evento->fecha_inicio->year, $registro->id),
                'certificado_codigo' => Inscripcion::codigoCertificadoNuevo(),
            ]);
        }

        return $registro;
    }

    public function eventos()
    {
        return $this->belongsToMany(Evento::class, 'disertante_evento')
            ->withTimestamps();
    }

    public function seguidores()
    {
        return $this->belongsToMany(User::class, 'disertante_user')
            ->withTimestamps();
    }
}