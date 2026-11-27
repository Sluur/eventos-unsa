<?php

namespace App\Models;

use App\Mail\EventoPublicado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class Evento extends Model
{
    use HasFactory;

    protected $appends = ['imagen_url', 'resolucion_url', 'fecha_fin'];

    protected $fillable = [
        'imagen',
        'titulo',
        'descripcion',
        'fecha_inicio',
        'duracion_minutos',
        'inscripcion_hasta',
        'cupo',
        'solo_registrados',
        'estado',
        'motivo_cancelacion',
        'resolucion_numero',
        'resolucion_archivo',
        'categoria_id',
        'lugar_id',
        'organizador_id',
    ];

    public const DURACIONES = [30, 60, 90, 120, 180, 240, 360, 480];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'duracion_minutos' => 'integer',
            'inscripcion_hasta' => 'datetime',
            'solo_registrados' => 'boolean',
        ];
    }

    protected function fechaFin(): Attribute
    {
        return Attribute::get(fn () => $this->fecha_inicio?->copy()->addMinutes($this->duracion_minutos ?? 120));
    }

    // el fin no se guarda, en las consultas se calcula con la duracion
    public static function sqlFin(): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "datetime(fecha_inicio, '+' || duracion_minutos || ' minutes')"
            : 'date_add(fecha_inicio, interval duracion_minutos minute)';
    }

    protected function imagenUrl(): Attribute
    {
        return Attribute::get(fn () => $this->imagen ? Storage::disk('public')->url($this->imagen) : null);
    }

    public function borrarImagen(): void
    {
        if ($this->imagen) {
            Storage::disk('public')->delete($this->imagen);
        }
    }

    protected function resolucionUrl(): Attribute
    {
        return Attribute::get(fn () => $this->resolucion_archivo ? Storage::disk('public')->url($this->resolucion_archivo) : null);
    }

    public function borrarResolucion(): void
    {
        if ($this->resolucion_archivo) {
            Storage::disk('public')->delete($this->resolucion_archivo);
        }
    }

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }

    public function lugar()
    {
        return $this->belongsTo(Lugar::class);
    }

    public function organizador()
    {
        return $this->belongsTo(User::class, 'organizador_id');
    }

    public function disertantes()
    {
        return $this->belongsToMany(Disertante::class, 'disertante_evento')
            ->withTimestamps();
    }

    public function mensajes()
    {
        return $this->hasMany(MensajeEvento::class);
    }

    public function materiales()
    {
        return $this->hasMany(Material::class);
    }

    public function inscripciones()
    {
        return $this->hasMany(Inscripcion::class);
    }

    public function lugaresOcupados(): int
    {
        return $this->inscripciones()->activas()->count();
    }

    public function estadoInicialInscripcion(): string
    {
        return $this->categoria->requiere_aprobacion ? 'pendiente' : 'confirmada';
    }

    public function yaPaso(): bool
    {
        return $this->fecha_inicio->isPast();
    }

    public function terminado(): bool
    {
        return $this->fecha_fin->isPast();
    }

    public function inicioAsistenciaQr()
    {
        return $this->fecha_inicio->copy()->subMinutes(15);
    }

    public function asistenciaQrAbierta(): bool
    {
        return $this->estado !== 'cancelado' && now()->between($this->inicioAsistenciaQr(), $this->fecha_fin);
    }

    // vence rapido para que una foto no sirva, y la firma es relativa para que ande con la ip de la red
    public function urlAsistenciaQr(): string
    {
        return url(URL::temporarySignedRoute('asistencia.qr', now()->addSeconds(90), ['evento' => $this->id], absolute: false));
    }

    public function cargaHoraria(): string
    {
        $horas = $this->duracion_minutos / 60;

        return str_replace('.', ',', (string) round($horas, 1)).($horas == 1 ? ' hora reloj' : ' horas reloj');
    }

    public function horario(): string
    {
        return $this->fecha_inicio->format('H:i').' a '.$this->fecha_fin->format('H:i');
    }

    public function scopeTerminados(Builder $query, bool $terminados = true): void
    {
        $query->whereRaw(self::sqlFin().($terminados ? ' < ?' : ' >= ?'), [now()]);
    }

    public function scopeSolapadosCon(Builder $query, $inicio, $fin, ?int $excepto = null): void
    {
        $query->where('estado', '!=', 'cancelado')
            ->where('fecha_inicio', '<', $fin)
            ->whereRaw(self::sqlFin().' > ?', [$inicio])
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto));
    }

    public function inscripcionSuperpuesta(?User $usuario = null, ?string $email = null, ?string $dni = null): ?Inscripcion
    {
        if (!$usuario && !$email && !$dni) {
            return null;
        }

        return Inscripcion::activas()
            ->when($usuario, fn ($q) => $q->where('user_id', $usuario->id))
            ->when(!$usuario, fn ($q) => $q->where(fn ($q) => $q
                ->when($email, fn ($q) => $q->orWhere('email_invitado', $email))
                ->when($dni, fn ($q) => $q->orWhere('dni_invitado', $dni))))
            ->whereHas('evento', fn ($q) => $q->solapadosCon($this->fecha_inicio, $this->fecha_fin, $this->id))
            ->with('evento:id,titulo')
            ->first();
    }

    public function motivoSinInscripcion(int $ocupados, ?User $usuario = null): ?string
    {
        if ($this->estado === 'cancelado') {
            return 'El evento fue cancelado.';
        }

        if ($this->estado === 'finalizado' || $this->yaPaso()) {
            return 'El evento ya pasó.';
        }

        if ($this->estado !== 'publicado') {
            return 'La inscripción no está abierta.';
        }

        if ($this->inscripcionCerrada()) {
            return 'La inscripción cerró el '.$this->inscripcion_hasta->format('d/m \a \l\a\s H:i').'.';
        }

        if ($ocupados >= $this->cupo) {
            return 'No quedan lugares disponibles.';
        }

        $superpuesta = $this->inscripcionSuperpuesta($usuario);
        if ($superpuesta) {
            return "Ya estás inscripto a «{$superpuesta->evento->titulo}» en ese horario.";
        }

        return null;
    }

    public function inscripcionCerrada(): bool
    {
        return $this->inscripcion_hasta !== null && $this->inscripcion_hasta->isPast();
    }

    public function sePuedeEditar(): bool
    {
        return !in_array($this->estado, ['finalizado', 'cancelado'], true);
    }

    public function scopeFiltrar(Builder $query, array $filtros): void
    {
        $query->when($filtros['buscar'] !== '', fn ($q) => $q->where('titulo', 'like', "%{$filtros['buscar']}%"))
            ->when($filtros['categoria'] !== '', fn ($q) => $q->where('categoria_id', $filtros['categoria']));
    }

    public function scopeEnVista(Builder $query, string $vista, User $usuario): void
    {
        $proximos = fn ($q) => $q->where('estado', 'publicado')->terminados(false);
        // los publicados que ya terminaron cuentan como finalizados aunque el comando no haya corrido
        $finalizados = fn ($q) => $q->where('estado', 'finalizado')
            ->orWhere(fn ($q) => $q->where('estado', 'publicado')->terminados());

        match ($vista) {
            'proximos' => $query->where($proximos),
            'finalizados' => $query->where($finalizados),
            'todos' => $query->where(fn ($q) => $q->where($proximos)->orWhere($finalizados)),
            'borradores', 'cancelados' => $query
                ->where('estado', $vista === 'borradores' ? 'borrador' : 'cancelado')
                ->when(!$usuario->hasRole('admin'), fn ($q) => $q->where('organizador_id', $usuario->id)),
        };
    }

    public function scopeConProximo(Builder $query): void
    {
        // proximo = publicado y todavia no termino, sirve para separar los grupos en "todos"
        $query->select('eventos.*')
            ->selectRaw("case when estado = 'publicado' and ".self::sqlFin().' >= ? then 1 else 0 end as proximo', [now()]);
    }

    public function scopeOrdenListado(Builder $query, array $filtros): void
    {
        $query->when($filtros['vista'] === 'todos', function ($q) {
            $q->orderByRaw("case when estado = 'publicado' and ".self::sqlFin().' >= ? then 1 else 0 end desc', [now()]);
        });

        if ($filtros['orden'] !== '') {
            $query->orderBy($filtros['orden'], $filtros['direccion']);

            return;
        }

        match ($filtros['vista']) {
            'finalizados', 'cancelados' => $query->orderByDesc('fecha_inicio'),
            'todos' => $query
                ->orderByRaw("case when estado = 'publicado' and ".self::sqlFin().' >= ? then fecha_inicio end asc', [now()])
                ->orderByDesc('fecha_inicio'),
            default => $query->orderBy('fecha_inicio'),
        };
    }

    public function avisarSeguidores(): void
    {
        $disertantes = $this->disertantes()->pluck('disertantes.id');

        User::where('id', '!=', $this->organizador_id)
            ->where(function ($query) use ($disertantes) {
                $query->whereHas('categoriasSeguidas', fn ($q) => $q->whereKey($this->categoria_id))
                    ->orWhereHas('disertantesSeguidos', fn ($q) => $q->whereIn('disertantes.id', $disertantes));
            })
            ->get()
            ->each(fn ($usuario) => Mail::to($usuario)->queue(new EventoPublicado($this, $usuario)));
    }

    public function puedeGestionar(User $usuario): bool
    {
        return $this->organizador_id === $usuario->id || $usuario->hasRole('admin');
    }

    public function esDisertante(User $usuario): bool
    {
        return $this->disertantes()->where('user_id', $usuario->id)->exists();
    }

    // el disertante puede tocar el contenido, la asistencia y los reportes, pero no fecha, lugar ni cupo
    public function puedeEditarContenido(User $usuario): bool
    {
        return $this->puedeGestionar($usuario) || $this->esDisertante($usuario);
    }

    public function puedeVerMateriales(User $usuario): bool
    {
        return $this->puedeEditarContenido($usuario)
            || $this->inscripciones()->where('user_id', $usuario->id)->where('estado', 'confirmada')->exists();
    }

    public function scopeACargoDe(Builder $query, User $usuario): void
    {
        $query->where(fn ($q) => $q->where('organizador_id', $usuario->id)
            ->orWhereHas('disertantes', fn ($d) => $d->where('user_id', $usuario->id)));
    }
}
