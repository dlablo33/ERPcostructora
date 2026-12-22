<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Casa, departamento, lote, local o terreno que la empresa adquiere o construye para vender. */
class Inmueble extends Model
{
    use SoftDeletes;

    protected $table = 'inmuebles';

    protected $fillable = [
        'proyecto_id', 'clave', 'nombre', 'tipo', 'origen', 'estatus', 'manzana', 'lote', 'prototipo',
        'calle', 'num_exterior', 'num_interior', 'colonia', 'municipio', 'estado', 'codigo_postal',
        'm2_terreno', 'm2_construccion', 'recamaras', 'banos', 'estacionamientos', 'niveles',
        'precio_lista', 'precio_venta', 'costo_adquisicion', 'fecha_adquisicion', 'valor_avaluo', 'fecha_avaluo',
        'descripcion', 'notas', 'responsable_id', 'created_by', 'updated_by', 'prototipo_id', 'obra_inicio', 'obra_terminada',
        'destino', 'uso_renta', 'renta_lista', 'cuenta_predial',
    ];

    protected $casts = [
        'fecha_adquisicion' => 'date', 'fecha_avaluo' => 'date', 'obra_inicio' => 'date', 'obra_terminada' => 'date',
        'm2_terreno' => 'float', 'm2_construccion' => 'float', 'banos' => 'float',
        'precio_lista' => 'float', 'precio_venta' => 'float', 'costo_adquisicion' => 'float', 'valor_avaluo' => 'float',
        'renta_lista' => 'float', 'plano_3d' => 'array',
    ];

    public const TIPOS = [
        'casa' => 'Casa', 'departamento' => 'Departamento', 'lote' => 'Lote', 'local' => 'Local comercial',
        'terreno' => 'Terreno', 'bodega' => 'Bodega', 'otro' => 'Otro',
    ];

    public const ORIGENES = [
        'desarrollo' => 'Desarrollo propio', 'remate' => 'Remate / subasta', 'compra' => 'Compra directa', 'otro' => 'Otro',
    ];

    /** Para qué se tiene el inmueble. Sin giro de arrendamiento todo es 'venta'. */
    public const DESTINOS = [
        'venta' => 'Venta', 'renta' => 'Renta', 'ambos' => 'Venta o renta',
    ];

    /** Uso en el arrendamiento: la casa habitación está exenta de IVA (LIVA art. 20 fr. II); lo comercial causa 16 %. */
    public const USOS_RENTA = [
        'habitacional' => ['nombre' => 'Habitacional (exento de IVA)', 'iva' => false],
        'comercial' => ['nombre' => 'Comercial / oficinas / bodega (IVA 16 %)', 'iva' => true],
    ];

    /**
     * Ciclo de vida. 'vende' = cuenta como vendido (ya no es inventario); 'renta' = estatus del arrendamiento
     * (la empresa lo conserva: no es inventario para vender).
     */
    public const ESTATUS = [
        'adquisicion' => ['nombre' => 'En adquisición', 'color' => '#6b7280', 'vende' => false],
        'en_obra' => ['nombre' => 'En obra / remodelación', 'color' => '#b45309', 'vende' => false],
        'disponible' => ['nombre' => 'Disponible', 'color' => '#16a34a', 'vende' => false],
        'apartado' => ['nombre' => 'Apartado', 'color' => '#ca8a04', 'vende' => false],
        'vendido' => ['nombre' => 'Vendido', 'color' => '#2563eb', 'vende' => true],
        'escriturado' => ['nombre' => 'Escriturado', 'color' => '#7c3aed', 'vende' => true],
        'entregado' => ['nombre' => 'Entregado', 'color' => '#0f172a', 'vende' => true],
        'en_renta' => ['nombre' => 'Disponible para renta', 'color' => '#0891b2', 'vende' => false, 'renta' => true],
        'rentado' => ['nombre' => 'Rentado', 'color' => '#0f766e', 'vende' => false, 'renta' => true],
        'bloqueado' => ['nombre' => 'Bloqueado', 'color' => '#dc2626', 'vende' => false],
    ];

    /** Estatus del ciclo de venta (no aplican a un inmueble que solo se renta). */
    public const ESTATUS_VENTA = ['apartado', 'vendido', 'escriturado', 'entregado'];

    public const CATEGORIAS_COSTO = [
        'adquisicion' => 'Adquisición (complemento)', 'legal' => 'Legal / notaría', 'impuestos' => 'Impuestos y derechos (ISAI, registro)',
        'adeudos' => 'Adeudos del inmueble (predial, agua, cuotas)', 'mantenimiento' => 'Mantenimiento y vigilancia',
        'obra' => 'Obra directa del inmueble', 'comision' => 'Comisión', 'otro' => 'Otro',
    ];

    public const TIPOS_ARCHIVO = [
        'foto' => 'Foto', 'escritura' => 'Escritura', 'avaluo' => 'Avalúo', 'legal' => 'Documento legal', 'plano' => 'Plano', 'otro' => 'Otro',
    ];

    public function proyecto() { return $this->belongsTo(Proyecto::class, 'proyecto_id'); }
    public function responsable() { return $this->belongsTo(User::class, 'responsable_id'); }
    public function costos() { return $this->hasMany(InmuebleCosto::class, 'inmueble_id')->orderBy('fecha')->orderBy('id'); }
    public function archivos() { return $this->hasMany(InmuebleArchivo::class, 'inmueble_id')->orderBy('id'); }
    public function historial() { return $this->hasMany(InmuebleHistorial::class, 'inmueble_id')->orderByDesc('id'); }
    public function remate() { return $this->hasOne(Remate::class, 'inmueble_id'); }
    public function prototipoModelo() { return $this->belongsTo(Prototipo::class, 'prototipo_id'); }
    public function avances() { return $this->hasMany(ObraAvance::class, 'inmueble_id'); }

    public static function esRenta(?string $estatus): bool
    {
        return (bool) (self::ESTATUS[$estatus]['renta'] ?? false);
    }

    /** ¿Se puede rentar? (destino renta o ambos) */
    public function seRenta(): bool
    {
        return in_array($this->destino ?: 'venta', ['renta', 'ambos'], true);
    }

    public function seVende(): bool
    {
        return in_array($this->destino ?: 'venta', ['venta', 'ambos'], true);
    }

    /** Uso para el arrendamiento: el capturado o el que corresponde al tipo (casa/departamento = habitacional). */
    public function usoRenta(): string
    {
        if (isset(self::USOS_RENTA[$this->uso_renta])) return $this->uso_renta;
        return in_array($this->tipo, ['casa', 'departamento'], true) ? 'habitacional' : 'comercial';
    }

    /**
     * Revisa que el estatus sea compatible con el destino. Devuelve el mensaje de error o null.
     */
    public static function conflictoDestino(string $destino, string $estatus): ?string
    {
        if ($destino === 'venta' && self::esRenta($estatus)) {
            return 'El inmueble está destinado a venta: para ponerlo «' . self::ESTATUS[$estatus]['nombre'] . '» cambia su destino a renta o a venta o renta.';
        }
        if ($destino === 'renta' && in_array($estatus, self::ESTATUS_VENTA, true)) {
            return 'El inmueble está destinado solo a renta: para venderlo cambia su destino a venta o a venta o renta.';
        }
        return null;
    }

    public function direccion(): string
    {
        return trim(implode(', ', array_filter([
            trim(($this->calle ?? '') . ' ' . ($this->num_exterior ?? '') . ($this->num_interior ? ' int. ' . $this->num_interior : '')),
            $this->colonia, $this->codigo_postal ? 'CP ' . $this->codigo_postal : null, $this->municipio, $this->estado,
        ])));
    }

    public function registrar(string $accion, ?string $comentario = null, ?string $de = null, ?string $a = null): void
    {
        InmuebleHistorial::create([
            'inmueble_id' => $this->id, 'accion' => $accion, 'estatus_anterior' => $de, 'estatus_nuevo' => $a,
            'comentario' => $comentario, 'user_id' => auth()->id(), 'created_at' => now(),
        ]);
    }
}
