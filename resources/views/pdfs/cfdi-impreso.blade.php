@php
    use App\Services\Cfdi\Catalogos as Cat;
    use App\Services\Cfdi\Pagos;
    $formas = Pagos::FORMAS + ['99' => 'Por definir'];
    $m = fn ($v, $dec = 2) => number_format((float) $v, $dec);
    $titulos = ['I' => 'FACTURA', 'E' => 'NOTA DE CRÉDITO', 'P' => 'COMPLEMENTO DE PAGO', 'N' => 'RECIBO DE NÓMINA', 'T' => 'TRASLADO'];
    $titulo = $titulos[$d['tipo']] ?? 'CFDI';
    $emp = $d['empresa'];
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<title>{{ $titulo }} {{ trim(($d['serie'] ?? '') . '-' . ($d['folio'] ?? ''), '-') }}</title>
<style>
    @page { margin: 28px 30px 40px 30px; }
    * { font-family: 'DejaVu Sans', sans-serif; }
    body { font-size: 8px; color: #1f2937; }
    table { width: 100%; border-collapse: collapse; }
    td, th { vertical-align: top; }
    .h-emisor { font-size: 12px; font-weight: bold; color: #0b3a8f; }
    .muted { color: #6b7280; }
    .caja { border: 1px solid #cbd5e1; }
    .caja-t { background: #0b3a8f; color: #fff; font-weight: bold; padding: 3px 5px; font-size: 8px; }
    .pad { padding: 4px 5px; }
    .doc-tit { font-size: 12px; font-weight: bold; color: #0b3a8f; text-align: center; }
    .kv td { padding: 1.5px 4px; }
    .kv td.k { color: #6b7280; white-space: nowrap; width: 1%; }
    .grid th { background: #e8eefb; color: #0b3a8f; font-size: 7.5px; padding: 3px; border-bottom: 1px solid #94a3b8; text-align: left; }
    .grid td { padding: 3px; border-bottom: 1px solid #e5e7eb; font-size: 7.5px; }
    .r { text-align: right; }
    .c { text-align: center; }
    .tot td { padding: 2px 5px; }
    .tot .gran td { font-size: 10px; font-weight: bold; border-top: 1px solid #0b3a8f; color: #0b3a8f; }
    .sello { font-family: 'DejaVu Sans Mono', monospace; font-size: 6.2px; word-wrap: break-word; word-break: break-all; color: #374151; }
    .sello-t { font-weight: bold; font-size: 7px; color: #0b3a8f; margin-top: 4px; }
    .leyenda { text-align: center; font-size: 7px; color: #6b7280; margin-top: 6px; }
    .marca { position: fixed; top: 330px; left: 40px; width: 100%; font-size: 90px; font-weight: bold; transform: rotate(-30deg); opacity: .12; }
    .marca.cancelado { color: #dc2626; }
    .marca.borrador { color: #6b7280; font-size: 60px; }
    .alerta { background: #fef3c7; border: 1px solid #f59e0b; color: #92400e; padding: 4px 6px; margin-bottom: 6px; font-size: 8px; }
    .sub { font-size: 7px; color: #6b7280; }
</style>
</head>
<body>

@if($d['estatus'] === 'CANCELADO')
    <div class="marca cancelado">CANCELADO</div>
@elseif(!$d['timbrado'])
    <div class="marca borrador">SIN VALIDEZ FISCAL</div>
@endif

@if(!$d['timbrado'])
    <div class="alerta"><b>Borrador:</b> este documento aún no ha sido timbrado por el SAT y no tiene validez fiscal.</div>
@elseif(($d['cancelacion'] ?? null) === 'En proceso')
    <div class="alerta"><b>Cancelación en proceso:</b> la solicitud de cancelación está pendiente de aceptación del receptor.</div>
@endif

{{-- Encabezado: emisor + datos del comprobante --}}
<table>
    <tr>
        <td style="width: 62%; padding-right: 8px;">
            <table><tr>
                @if($emp['logo'])
                    <td style="width: 90px; padding-right: 8px;"><img src="{{ $emp['logo'] }}" style="max-width: 90px; max-height: 60px;"></td>
                @endif
                <td>
                    <div class="h-emisor">{{ $d['emisor']['Nombre'] ?? '' }}</div>
                    @if($emp['nombre_comercial'] && mb_strtoupper($emp['nombre_comercial']) !== mb_strtoupper($d['emisor']['Nombre'] ?? ''))
                        <div>{{ $emp['nombre_comercial'] }}</div>
                    @endif
                    <div><b>RFC:</b> {{ $d['emisor']['Rfc'] ?? '' }}</div>
                    <div><b>Régimen fiscal:</b> {{ Cat::texto(Cat::REGIMENES, $d['emisor']['RegimenFiscal'] ?? null) }}</div>
                    @if($emp['domicilio'])<div class="muted">{{ $emp['domicilio'] }}</div>@endif
                    @if($emp['telefono'] || $emp['email'])
                        <div class="muted">{{ $emp['telefono'] }}{{ $emp['telefono'] && $emp['email'] ? ' · ' : '' }}{{ $emp['email'] }}</div>
                    @endif
                </td>
            </tr></table>
        </td>
        <td style="width: 38%;">
            <div class="caja">
                <div class="caja-t" style="text-align:center;">{{ $titulo }} &nbsp; CFDI {{ $d['version'] }}</div>
                <table class="kv pad">
                    <tr><td class="k">Serie y folio</td><td><b style="font-size:10px;">{{ trim(($d['serie'] ?? '') . '-' . ($d['folio'] ?? ''), '-') ?: '—' }}</b></td></tr>
                    <tr><td class="k">Tipo</td><td>{{ Cat::texto(Cat::TIPOS, $d['tipo']) }}</td></tr>
                    <tr><td class="k">Folio fiscal (UUID)</td><td><b>{{ $d['uuid'] ?: 'Sin timbrar' }}</b></td></tr>
                    <tr><td class="k">Fecha de emisión</td><td>{{ $d['fecha'] }}</td></tr>
                    @if($d['fecha_timbrado'])<tr><td class="k">Fecha de certificación</td><td>{{ $d['fecha_timbrado'] }}</td></tr>@endif
                    <tr><td class="k">Lugar de expedición</td><td>{{ $d['lugar'] }}</td></tr>
                    @if($d['no_certificado'])<tr><td class="k">No. certificado emisor</td><td>{{ $d['no_certificado'] }}</td></tr>@endif
                    @if($d['no_certificado_sat'])<tr><td class="k">No. certificado SAT</td><td>{{ $d['no_certificado_sat'] }}</td></tr>@endif
                    <tr><td class="k">Estado</td><td><b style="color: {{ $d['estatus'] === 'CANCELADO' ? '#dc2626' : ($d['estatus'] === 'VIGENTE' ? '#047857' : '#6b7280') }}">{{ $d['estatus'] }}</b></td></tr>
                </table>
            </div>
        </td>
    </tr>
</table>

{{-- Receptor + condiciones --}}
<table style="margin-top: 6px;">
    <tr>
        <td style="width: 62%; padding-right: 8px;">
            <div class="caja">
                <div class="caja-t">RECEPTOR</div>
                <table class="kv pad">
                    <tr><td class="k">Nombre</td><td><b>{{ $d['receptor']['Nombre'] ?? '' }}</b></td></tr>
                    <tr><td class="k">RFC</td><td>{{ $d['receptor']['Rfc'] ?? '' }}</td></tr>
                    <tr><td class="k">Domicilio fiscal (C.P.)</td><td>{{ $d['receptor']['DomicilioFiscalReceptor'] ?? '' }}</td></tr>
                    <tr><td class="k">Régimen fiscal</td><td>{{ Cat::texto(Cat::REGIMENES, $d['receptor']['RegimenFiscalReceptor'] ?? null) }}</td></tr>
                    <tr><td class="k">Uso del CFDI</td><td>{{ Cat::texto(Cat::USOS, $d['receptor']['UsoCFDI'] ?? null) }}</td></tr>
                </table>
            </div>
        </td>
        <td style="width: 38%;">
            <div class="caja">
                <div class="caja-t">CONDICIONES</div>
                <table class="kv pad">
                    @if($d['tipo'] !== 'P')
                        <tr><td class="k">Método de pago</td><td>{{ Cat::texto(Cat::METODOS, $d['metodo_pago']) }}</td></tr>
                        @if($d['forma_pago'])<tr><td class="k">Forma de pago</td><td>{{ Cat::texto($formas, $d['forma_pago']) }}</td></tr>@endif
                    @endif
                    <tr><td class="k">Moneda</td><td>{{ $d['moneda'] }}{{ $d['tipo_cambio'] ? ' (T.C. ' . $d['tipo_cambio'] . ')' : '' }}</td></tr>
                    <tr><td class="k">Exportación</td><td>{{ Cat::texto(Cat::EXPORTACION, $d['exportacion']) }}</td></tr>
                    @if(!empty($d['global']))
                        <tr><td class="k">Información global</td><td>Periodicidad {{ $d['global']['Periodicidad'] ?? '' }}, mes {{ $d['global']['Meses'] ?? '' }}/{{ $d['global']['Año'] ?? '' }}</td></tr>
                    @endif
                </table>
            </div>
        </td>
    </tr>
</table>

@if(!empty($d['relacionados']))
    <div class="caja" style="margin-top: 6px;">
        <div class="caja-t">CFDI RELACIONADOS</div>
        <table class="kv pad">
            @foreach($d['relacionados'] as $r)
                <tr><td class="k">{{ Cat::texto(Cat::RELACIONES, $r['tipo']) }}</td><td><b>{{ $r['uuid'] }}</b></td></tr>
            @endforeach
        </table>
    </div>
@endif

{{-- Complemento de nómina 1.2 --}}
@if(!empty($d['nomina']))
    @php
        $nm = $d['nomina']; $nr = $nm['receptor'];
        $contratos = ['01' => 'Tiempo indeterminado', '02' => 'Obra determinada', '03' => 'Tiempo determinado', '04' => 'Por temporada', '05' => 'Sujeto a prueba',
            '06' => 'Capacitación inicial', '07' => 'Pago por hora laborada', '08' => 'Comisión laboral', '09' => 'Sin relación de trabajo', '10' => 'Jubilación o pensión', '99' => 'Otro'];
        $jornadas = ['01' => 'Diurna', '02' => 'Nocturna', '03' => 'Mixta', '04' => 'Por hora', '05' => 'Reducida', '06' => 'Continuada', '07' => 'Partida', '08' => 'Por turnos', '99' => 'Otra'];
        $regimenesN = ['02' => 'Sueldos', '03' => 'Jubilados', '04' => 'Pensionados', '05' => 'Asimilados cooperativas', '06' => 'Asimilados sociedades civiles',
            '07' => 'Asimilados consejos', '08' => 'Asimilados comisionistas', '09' => 'Asimilados honorarios', '10' => 'Asimilados acciones', '11' => 'Asimilados otros',
            '12' => 'Jubilados o pensionados', '13' => 'Indemnización o separación', '99' => 'Otro'];
        $periodicidades = ['01' => 'Diario', '02' => 'Semanal', '03' => 'Catorcenal', '04' => 'Quincenal', '05' => 'Mensual', '06' => 'Bimestral', '07' => 'Unidad obra', '08' => 'Comisión', '09' => 'Precio alzado', '10' => 'Decenal', '99' => 'Otra'];
        $antig = preg_match('/^P(\d+)W$/', $nr['Antigüedad'] ?? '', $mm) ? $mm[1] . ' semanas' : ($nr['Antigüedad'] ?? '');
    @endphp
    <table style="margin-top: 6px;">
        <tr>
            <td style="width: 62%; padding-right: 8px;">
                <div class="caja">
                    <div class="caja-t">DATOS DEL TRABAJADOR</div>
                    <table class="kv pad">
                        <tr><td class="k">CURP</td><td>{{ $nr['Curp'] ?? '' }}</td><td class="k">No. empleado</td><td>{{ $nr['NumEmpleado'] ?? '' }}</td></tr>
                        <tr><td class="k">NSS</td><td>{{ $nr['NumSeguridadSocial'] ?? '—' }}</td><td class="k">Puesto</td><td>{{ $nr['Puesto'] ?? '—' }}</td></tr>
                        <tr><td class="k">Inicio relación laboral</td><td>{{ $nr['FechaInicioRelLaboral'] ?? '—' }}</td><td class="k">Antigüedad</td><td>{{ $antig ?: '—' }}</td></tr>
                        <tr><td class="k">Tipo de contrato</td><td>{{ Cat::texto($contratos, $nr['TipoContrato'] ?? null) }}</td><td class="k">Jornada</td><td>{{ Cat::texto($jornadas, $nr['TipoJornada'] ?? null) }}</td></tr>
                        <tr><td class="k">Régimen</td><td>{{ Cat::texto($regimenesN, $nr['TipoRegimen'] ?? null) }}</td><td class="k">Entidad</td><td>{{ $nr['ClaveEntFed'] ?? '' }}</td></tr>
                        @if(isset($nr['SalarioDiarioIntegrado']))
                            <tr><td class="k">SBC</td><td>${{ $m($nr['SalarioBaseCotApor'] ?? 0) }}</td><td class="k">SDI</td><td>${{ $m($nr['SalarioDiarioIntegrado']) }}</td></tr>
                        @endif
                        @if(!empty($nm['emisor']['RegistroPatronal']))
                            <tr><td class="k">Registro patronal</td><td>{{ $nm['emisor']['RegistroPatronal'] }}</td><td class="k">Riesgo de puesto</td><td>Clase {{ $nr['RiesgoPuesto'] ?? '' }}</td></tr>
                        @endif
                    </table>
                </div>
            </td>
            <td style="width: 38%;">
                <div class="caja">
                    <div class="caja-t">PERIODO DE PAGO</div>
                    <table class="kv pad">
                        <tr><td class="k">Tipo de nómina</td><td>{{ ($nm['TipoNomina'] ?? '') === 'E' ? 'E - Extraordinaria' : 'O - Ordinaria' }}</td></tr>
                        <tr><td class="k">Periodicidad</td><td>{{ Cat::texto($periodicidades, $nr['PeriodicidadPago'] ?? null) }}</td></tr>
                        <tr><td class="k">Del</td><td>{{ $nm['FechaInicialPago'] ?? '' }} al {{ $nm['FechaFinalPago'] ?? '' }}</td></tr>
                        <tr><td class="k">Fecha de pago</td><td>{{ $nm['FechaPago'] ?? '' }}</td></tr>
                        <tr><td class="k">Días pagados</td><td>{{ rtrim(rtrim($nm['NumDiasPagados'] ?? '', '0'), '.') }}</td></tr>
                    </table>
                </div>
            </td>
        </tr>
    </table>

    <table style="margin-top: 8px;">
        <tr>
            <td style="width: 55%; padding-right: 6px;">
                <table class="grid">
                    <thead><tr><th colspan="2">PERCEPCIONES</th><th class="r">Gravado</th><th class="r">Exento</th></tr></thead>
                    <tbody>
                        @forelse($nm['percepciones'] as $x)
                            <tr><td style="width: 12%;">{{ $x['TipoPercepcion'] ?? '' }}</td><td>{{ $x['Concepto'] ?? '' }}</td>
                                <td class="r">{{ $m($x['ImporteGravado'] ?? 0) }}</td><td class="r">{{ $m($x['ImporteExento'] ?? 0) }}</td></tr>
                        @empty
                            <tr><td colspan="4" class="muted">Sin percepciones</td></tr>
                        @endforelse
                        @foreach($nm['otros_pagos'] as $x)
                            <tr><td>OP {{ $x['TipoOtroPago'] ?? '' }}</td><td>{{ $x['Concepto'] ?? '' }}
                                @if((float) ($x['SubsidioCausado'] ?? 0) > 0)<div class="sub">Subsidio causado ${{ $m($x['SubsidioCausado']) }} (aplicado contra el ISR)</div>@endif</td>
                                <td class="r" colspan="2">{{ $m($x['Importe'] ?? 0) }}</td></tr>
                        @endforeach
                        <tr><td colspan="2"><b>Total percepciones</b></td>
                            <td class="r"><b>{{ $m($nm['percepciones_totales']['TotalGravado'] ?? 0) }}</b></td>
                            <td class="r"><b>{{ $m($nm['percepciones_totales']['TotalExento'] ?? 0) }}</b></td></tr>
                    </tbody>
                </table>
            </td>
            <td style="width: 45%;">
                <table class="grid">
                    <thead><tr><th colspan="2">DEDUCCIONES</th><th class="r">Importe</th></tr></thead>
                    <tbody>
                        @forelse($nm['deducciones'] as $x)
                            <tr><td style="width: 12%;">{{ $x['TipoDeduccion'] ?? '' }}</td><td>{{ $x['Concepto'] ?? '' }}</td><td class="r">{{ $m($x['Importe'] ?? 0) }}</td></tr>
                        @empty
                            <tr><td colspan="3" class="muted">Sin deducciones</td></tr>
                        @endforelse
                        <tr><td colspan="2"><b>Total deducciones</b></td><td class="r"><b>{{ $m($nm['TotalDeducciones'] ?? 0) }}</b></td></tr>
                    </tbody>
                </table>
            </td>
        </tr>
    </table>
@endif

{{-- Conceptos --}}
@if(empty($d['nomina']))
<table class="grid" style="margin-top: 8px;">
    <thead>
        <tr>
            <th style="width: 9%;">Clave SAT</th>
            <th style="width: 6%;" class="r">Cant.</th>
            <th style="width: 7%;">Unidad</th>
            <th>Descripción</th>
            <th style="width: 11%;" class="r">Valor unitario</th>
            @if(collect($d['conceptos'])->sum(fn ($k) => (float) ($k['Descuento'] ?? 0)) > 0)
                <th style="width: 9%;" class="r">Descuento</th>
                @php $conDescuento = true; @endphp
            @endif
            <th style="width: 11%;" class="r">Importe</th>
        </tr>
    </thead>
    <tbody>
        @foreach($d['conceptos'] as $k)
            <tr>
                <td>{{ $k['ClaveProdServ'] ?? '' }}</td>
                <td class="r">{{ rtrim(rtrim(number_format((float) ($k['Cantidad'] ?? 0), 4, '.', ''), '0'), '.') }}</td>
                <td>{{ $k['ClaveUnidad'] ?? '' }}{{ !empty($k['Unidad']) ? ' ' . $k['Unidad'] : '' }}</td>
                <td>
                    {{ $k['Descripcion'] ?? '' }}
                    <div class="sub">
                        Objeto imp.: {{ Cat::texto(Cat::OBJETOS, $k['ObjetoImp'] ?? null) }}
                        @foreach($k['traslados'] as $t)
                            · Traslado {{ Cat::IMPUESTOS[$t['Impuesto'] ?? ''] ?? ($t['Impuesto'] ?? '') }}
                            {{ ($t['TipoFactor'] ?? '') === 'Exento' ? 'Exento' : $m((float) ($t['TasaOCuota'] ?? 0) * 100, 2) . '%' }}
                            base {{ $m($t['Base'] ?? 0) }}{{ isset($t['Importe']) ? ' = ' . $m($t['Importe']) : '' }}
                        @endforeach
                        @foreach($k['retenciones'] as $t)
                            · Retención {{ Cat::IMPUESTOS[$t['Impuesto'] ?? ''] ?? ($t['Impuesto'] ?? '') }}
                            {{ $m((float) ($t['TasaOCuota'] ?? 0) * 100, 4) }}% = {{ $m($t['Importe'] ?? 0) }}
                        @endforeach
                    </div>
                </td>
                <td class="r">{{ $m($k['ValorUnitario'] ?? 0, 2) }}</td>
                @if(!empty($conDescuento))<td class="r">{{ $m($k['Descuento'] ?? 0) }}</td>@endif
                <td class="r">{{ $m($k['Importe'] ?? 0) }}</td>
            </tr>
        @endforeach
    </tbody>
</table>
@endif

{{-- Complemento de pagos --}}
@if($d['tipo'] === 'P')
    @foreach($d['pagos'] as $p)
        <div class="caja" style="margin-top: 8px;">
            <div class="caja-t">COMPLEMENTO DE PAGO 2.0 — PAGO {{ $loop->iteration }}</div>
            <table class="kv pad">
                <tr>
                    <td class="k">Fecha de pago</td><td>{{ $p['FechaPago'] ?? '' }}</td>
                    <td class="k">Forma de pago</td><td>{{ Cat::texto($formas, $p['FormaDePagoP'] ?? null) }}</td>
                </tr>
                <tr>
                    <td class="k">Monto</td><td><b>${{ $m($p['Monto'] ?? 0) }} {{ $p['MonedaP'] ?? 'MXN' }}</b>{{ !empty($p['TipoCambioP']) && ($p['MonedaP'] ?? 'MXN') !== 'MXN' ? ' (T.C. ' . $p['TipoCambioP'] . ')' : '' }}</td>
                    <td class="k">No. de operación</td><td>{{ $p['NumOperacion'] ?? '—' }}</td>
                </tr>
                @if(!empty($p['RfcEmisorCtaOrd']) || !empty($p['CtaBeneficiario']))
                    <tr>
                        <td class="k">Cuenta ordenante</td><td>{{ $p['RfcEmisorCtaOrd'] ?? '' }} {{ $p['CtaOrdenante'] ?? '' }}</td>
                        <td class="k">Cuenta beneficiaria</td><td>{{ $p['RfcEmisorCtaBen'] ?? '' }} {{ $p['CtaBeneficiario'] ?? '' }}</td>
                    </tr>
                @endif
            </table>
            <table class="grid">
                <thead>
                    <tr>
                        <th>Documento relacionado (UUID)</th>
                        <th>Serie-folio</th>
                        <th class="c">Parc.</th>
                        <th class="r">Saldo anterior</th>
                        <th class="r">Importe pagado</th>
                        <th class="r">Saldo insoluto</th>
                        <th class="c">Obj. imp.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($p['documentos'] as $doc)
                        <tr>
                            <td>{{ $doc['IdDocumento'] ?? '' }}</td>
                            <td>{{ trim(($doc['Serie'] ?? '') . '-' . ($doc['Folio'] ?? ''), '-') }}</td>
                            <td class="c">{{ $doc['NumParcialidad'] ?? '' }}</td>
                            <td class="r">{{ $m($doc['ImpSaldoAnt'] ?? 0) }}</td>
                            <td class="r">{{ $m($doc['ImpPagado'] ?? 0) }}</td>
                            <td class="r">{{ $m($doc['ImpSaldoInsoluto'] ?? 0) }}</td>
                            <td class="c">{{ $doc['ObjetoImpDR'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endforeach
    @if(!empty($d['totales_pagos']))
        @php $tp = $d['totales_pagos']; @endphp
        <table style="margin-top: 6px;">
            <tr>
                <td style="width: 55%;"></td>
                <td>
                    <table class="tot">
                        @foreach(['TotalTrasladosBaseIVA16' => 'Base IVA 16%', 'TotalTrasladosImpuestoIVA16' => 'IVA 16% trasladado',
                                  'TotalTrasladosBaseIVA8' => 'Base IVA 8%', 'TotalTrasladosImpuestoIVA8' => 'IVA 8% trasladado',
                                  'TotalTrasladosBaseIVA0' => 'Base IVA 0%', 'TotalTrasladosBaseIVAExento' => 'Base IVA exento',
                                  'TotalRetencionesIVA' => 'IVA retenido', 'TotalRetencionesISR' => 'ISR retenido'] as $campo => $etq)
                            @if(isset($tp[$campo]))<tr><td>{{ $etq }}</td><td class="r">${{ $m($tp[$campo]) }}</td></tr>@endif
                        @endforeach
                        <tr class="gran"><td>Monto total de pagos</td><td class="r">${{ $m($tp['MontoTotalPagos'] ?? 0) }}</td></tr>
                    </table>
                </td>
            </tr>
        </table>
    @endif
@else
    {{-- Totales --}}
    <table style="margin-top: 6px;">
        <tr>
            <td style="width: 58%; padding-right: 10px;">
                <div class="caja pad">
                    <div class="muted">Importe con letra</div>
                    <div><b>{{ $d['total_letra'] }}</b></div>
                </div>
                @if($d['observaciones'])
                    <div class="caja pad" style="margin-top: 4px;">
                        <div class="muted">Observaciones</div>
                        <div>{{ $d['observaciones'] }}</div>
                    </div>
                @endif
            </td>
            <td>
                <table class="tot">
                    <tr><td>Subtotal</td><td class="r">${{ $m($d['subtotal']) }}</td></tr>
                    @if($d['descuento'] > 0)<tr><td>{{ $d['tipo'] === 'N' ? 'Deducciones' : 'Descuento' }}</td><td class="r">-${{ $m($d['descuento']) }}</td></tr>@endif
                    @forelse($d['traslados'] as $t)
                        <tr><td>{{ Cat::IMPUESTOS[$t['Impuesto'] ?? ''] ?? 'Impuesto' }} trasladado {{ ($t['TipoFactor'] ?? '') === 'Exento' ? 'exento' : $m((float) ($t['TasaOCuota'] ?? 0) * 100, 2) . '%' }}</td>
                            <td class="r">${{ $m($t['Importe'] ?? 0) }}</td></tr>
                    @empty
                        @if($d['trasladados'] > 0)<tr><td>IVA trasladado</td><td class="r">${{ $m($d['trasladados']) }}</td></tr>@endif
                    @endforelse
                    @foreach($d['retenciones'] as $t)
                        <tr><td>{{ Cat::IMPUESTOS[$t['Impuesto'] ?? ''] ?? 'Impuesto' }} retenido</td><td class="r">-${{ $m($t['Importe'] ?? 0) }}</td></tr>
                    @endforeach
                    <tr class="gran"><td>{{ $d['tipo'] === 'N' ? 'Neto a pagar' : 'Total' }}</td><td class="r">${{ $m($d['total']) }} {{ $d['moneda'] }}</td></tr>
                </table>
            </td>
        </tr>
    </table>
@endif

{{-- Timbre fiscal: QR + sellos + cadena original --}}
@if($d['timbrado'])
    <table style="margin-top: 10px; page-break-inside: avoid; table-layout: fixed;" class="caja">
        <tr>
            <td style="width: 16%; padding: 6px;">
                <img src="{{ $d['qr'] }}" style="width: 110px; height: 110px;">
            </td>
            <td style="width: 84%; padding: 5px 6px 5px 0;">
                <div class="sello-t" style="margin-top: 0;">Sello digital del CFDI</div>
                <div class="sello">{{ $d['sello'] }}</div>
                <div class="sello-t">Sello digital del SAT</div>
                <div class="sello">{{ $d['sello_sat'] }}</div>
                <div class="sello-t">Cadena original del complemento de certificación digital del SAT</div>
                <div class="sello">{{ $d['cadena_tfd'] }}</div>
                <div style="margin-top: 4px;"><span class="muted">RFC del proveedor de certificación:</span> {{ $d['rfc_pac'] }}
                    &nbsp;·&nbsp; <span class="muted">No. certificado SAT:</span> {{ $d['no_certificado_sat'] }}
                    &nbsp;·&nbsp; <span class="muted">Fecha de certificación:</span> {{ $d['fecha_timbrado'] }}</div>
            </td>
        </tr>
    </table>
    <div class="leyenda">Este documento es una representación impresa de un CFDI {{ $d['version'] }}.
        Verifique su autenticidad en verificacfdi.facturaelectronica.sat.gob.mx</div>
@endif

</body>
</html>
