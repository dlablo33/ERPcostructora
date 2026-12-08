@php

    $i = $a->inmueble; $q = $a->inquilino;
    $m = fn ($v) => '$' . number_format((float) $v, 2) . ' (' . \App\Support\NumeroLetras::pesos((float) $v) . ')';
    $f = fn ($d) => $d ? \Carbon\Carbon::parse($d)->locale('es')->isoFormat('D [de] MMMM [de] YYYY') : '________';
    $arrendador = $empresa->razon_social ?? 'LA ARRENDADORA';
    $domEmpresa = trim(implode(', ', array_filter([trim(($empresa->calle ?? '') . ' ' . ($empresa->num_exterior ?? '')), $empresa->colonia ?? null, $empresa->municipio ?? null, $empresa->estado ?? null])));
    $servicios = collect($a->servicios ?? []);
    $aCargo = fn ($quien) => $servicios->filter(fn ($v) => $v === $quien)->keys()->map(fn ($k) => mb_strtolower($cat['servicios'][$k] ?? $k))->implode(', ');
    $ordinal = ['', 'PRIMERA', 'SEGUNDA', 'TERCERA', 'CUARTA', 'QUINTA', 'SEXTA', 'SÉPTIMA', 'OCTAVA', 'NOVENA', 'DÉCIMA', 'DÉCIMA PRIMERA', 'DÉCIMA SEGUNDA',
        'DÉCIMA TERCERA', 'DÉCIMA CUARTA', 'DÉCIMA QUINTA', 'DÉCIMA SEXTA', 'DÉCIMA SÉPTIMA', 'DÉCIMA OCTAVA', 'DÉCIMA NOVENA', 'VIGÉSIMA'];
    $k = 0; $clausula = function () use (&$k, $ordinal) { $k++; return $ordinal[$k] ?? "CLÁUSULA $k"; };
    $fiador = in_array($a->garantia_tipo, ['fiador', 'fiador_poliza'], true) ? ($a->fiador ?? []) : null;
    $poliza = in_array($a->garantia_tipo, ['poliza', 'fiador_poliza'], true) ? ($a->poliza ?? []) : null;
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Contrato {{ $a->folio }}</title>
    <style>
        body{font-family:Georgia,'Times New Roman',serif;color:#111;margin:0;padding:32px;font-size:13px;line-height:1.55}
        .hoja{max-width:780px;margin:0 auto} h1{font-size:16px;text-align:center;margin:0 0 4px} .sub{text-align:center;color:#555;font-size:12px;margin-bottom:18px}
        h2{font-size:13px;text-align:center;margin:18px 0 8px;letter-spacing:.05em} p{margin:0 0 9px;text-align:justify} b{font-weight:bold}
        .aviso{font-family:Arial,sans-serif;font-size:11px;background:#fff7ed;border:1px solid #fed7aa;color:#9a3412;padding:8px 10px;border-radius:6px;margin-bottom:16px}
        .firmas{display:grid;grid-template-columns:1fr 1fr;gap:48px 40px;margin-top:56px;text-align:center;font-size:12px} .firmas div{border-top:1px solid #111;padding-top:6px}
        table{width:100%;border-collapse:collapse;font-size:11px;font-family:Arial,sans-serif} th,td{border:1px solid #ccc;padding:3px 5px;text-align:left}
        .botones{text-align:right;margin-bottom:12px;font-family:Arial,sans-serif} .botones button{padding:6px 14px;border:0;border-radius:6px;background:#0f766e;color:#fff;cursor:pointer}
        @media print{.botones,.aviso{display:none} body{padding:0}}
    </style>
</head>
<body>
<div class="hoja">
    <div class="botones"><button onclick="window.print()">Imprimir / guardar PDF</button></div>
    <div class="aviso">Modelo generado con los datos del contrato {{ $a->folio }}{{ $a->estatus === 'borrador' ? ' (borrador)' : '' }}. Revísalo con tu abogado y ajústalo a la legislación civil de tu estado antes de firmarlo. Este aviso no se imprime.</div>

    <h1>CONTRATO DE ARRENDAMIENTO {{ $a->uso === 'comercial' ? 'PARA USO COMERCIAL' : 'PARA CASA HABITACIÓN' }}</h1>
    <div class="sub">Folio {{ $a->folio }}</div>

    <p>Contrato de arrendamiento que celebran por una parte <b>{{ $arrendador }}</b>, RFC {{ $empresa->rfc ?? '________' }}, a quien en lo sucesivo se le denomina
        «LA ARRENDADORA»; y por la otra <b>{{ $q->nombre }}</b>{{ $q->rfc ? ', RFC ' . $q->rfc : '' }}{{ $q->tipo_persona === 'moral' && $q->representante_legal ? ', representada por ' . $q->representante_legal : '' }},
        a quien en lo sucesivo se le denomina «LA ARRENDATARIA»{!! $fiador ? '; con la comparecencia de <b>' . e($fiador['nombre'] ?? '________') . '</b> como «EL FIADOR»' : '' !!},
        al tenor de las siguientes declaraciones y cláusulas.</p>

    <h2>DECLARACIONES</h2>
    <p><b>I.</b> Declara LA ARRENDADORA que es propietaria o tiene la libre disposición del inmueble ubicado en <b>{{ $i->direccion() ?: $i->clave }}</b>
        ({{ \App\Models\Inmueble::TIPOS[$i->tipo] ?? $i->tipo }}{{ $i->m2_construccion ? ', ' . (float) $i->m2_construccion . ' m² de construcción' : '' }}{{ $i->m2_terreno ? ', ' . (float) $i->m2_terreno . ' m² de terreno' : '' }}),
        en lo sucesivo «EL INMUEBLE», y que su domicilio es {{ $domEmpresa ?: '________' }}.</p>
    <p><b>II.</b> Declara LA ARRENDATARIA que tiene capacidad para obligarse en los términos de este contrato, que su domicilio actual es {{ $q->domicilio ?: '________' }}
        y que conoce el estado físico de EL INMUEBLE.</p>
    @if($fiador)
        <p><b>III.</b> Declara EL FIADOR que es propietario del inmueble ubicado en {{ $fiador['inmueble_garantia'] ?? '________' }}{{ !empty($fiador['folio_registro']) ? ', con folio real ' . $fiador['folio_registro'] : '' }},
            libre de gravámenes, y que su domicilio es {{ $fiador['domicilio'] ?? '________' }}.</p>
    @endif

    <h2>CLÁUSULAS</h2>
    <p><b>{{ $clausula() }}. OBJETO.</b> LA ARRENDADORA otorga en arrendamiento a LA ARRENDATARIA el uso y goce temporal de EL INMUEBLE, que se destinará exclusivamente a
        <b>{{ $a->uso_permitido ?: ($a->uso === 'comercial' ? 'uso comercial' : 'casa habitación') }}</b>{{ $a->ocupantes ? ', para un máximo de ' . $a->ocupantes . ' ocupantes' : '' }}.
        {{ $a->mascotas ? 'Se permiten mascotas, siendo LA ARRENDATARIA responsable de los daños que causen.' : 'No se permiten mascotas.' }}
        LA ARRENDATARIA no podrá subarrendar ni ceder sus derechos sin consentimiento por escrito de LA ARRENDADORA.</p>

    <p><b>{{ $clausula() }}. PLAZO.</b> El plazo del arrendamiento es de <b>{{ $a->plazo_meses }} meses</b>, del {{ $f($a->fecha_inicio) }} al {{ $f($a->fecha_fin) }}.
        {{ $a->renovacion_automatica ? 'Si ninguna de las partes avisa por escrito con 30 días de anticipación, se renovará por un periodo igual con el incremento pactado.' : 'Al terminar el plazo LA ARRENDATARIA entregará EL INMUEBLE, salvo que las partes firmen un nuevo contrato o convenio.' }}</p>

    <p><b>{{ $clausula() }}. RENTA.</b> LA ARRENDATARIA pagará una renta mensual de <b>{{ $m($c['renta']) }}</b>
        {{ $c['iva'] > 0 ? 'más el impuesto al valor agregado de ' . $m($c['iva']) . ($a->uso !== 'comercial' ? ', que corresponde a la parte de la renta por los muebles, de ' . $m($c['muebles']) : '') : ', renta exenta del impuesto al valor agregado por tratarse de casa habitación' }}{{ $c['mantenimiento'] > 0 ? ', y una cuota de mantenimiento de ' . $m($c['mantenimiento']) : '' }},
        para un total mensual de <b>{{ $m($c['total_mensual']) }}</b>. La renta se paga por mensualidades adelantadas a más tardar el día <b>{{ $a->dia_pago }}</b> de cada mes,
        mediante transferencia o depósito a la cuenta que indique LA ARRENDADORA, quien entregará el comprobante fiscal correspondiente.
        La primera renta se paga al inicio del contrato.</p>

    <p><b>{{ $clausula() }}. INCREMENTO.</b>
        @if($a->incremento_tipo === 'inpc') Al cumplirse cada año de vigencia, la renta se incrementará en la misma proporción que el Índice Nacional de Precios al Consumidor de los doce meses anteriores.
        @elseif($a->incremento_tipo === 'fijo') Al cumplirse cada año de vigencia, la renta se incrementará en un {{ (float) $a->incremento_pct }} %.
        @else La renta no tendrá incremento durante el plazo de este contrato. @endif</p>

    <p><b>{{ $clausula() }}. PAGO TARDÍO.</b> Si la renta no se paga dentro de los {{ $a->dias_gracia }} días naturales siguientes a su vencimiento, LA ARRENDATARIA pagará un interés moratorio
        del {{ (float) $a->moratorio_pct }} % mensual sobre la cantidad vencida, desde la fecha de vencimiento y hasta su pago total. La falta de pago de dos o más mensualidades
        es causa de rescisión de este contrato.</p>

    <p><b>{{ $clausula() }}. DEPÓSITO EN GARANTÍA.</b> A la firma de este contrato LA ARRENDATARIA entrega la cantidad de <b>{{ $m($a->deposito_monto) }}</b> como depósito en garantía
        del cumplimiento de sus obligaciones. El depósito no podrá aplicarse al pago de rentas y se devolverá dentro de los 30 días siguientes a la entrega de EL INMUEBLE,
        descontando los daños, adeudos de servicios o rentas pendientes que resulten.</p>

    @if($fiador || $poliza)
        <p><b>{{ $clausula() }}. GARANTÍA.</b>
            @if($fiador) EL FIADOR se constituye en fiador y principal pagador de todas las obligaciones de LA ARRENDATARIA, renunciando a los beneficios de orden y excusión, hasta la total
                desocupación y entrega de EL INMUEBLE. @endif
            @if($poliza) Las obligaciones de LA ARRENDATARIA están garantizadas además por la póliza jurídica número {{ $poliza['numero'] ?? '________' }} expedida por {{ $poliza['empresa'] ?? '________' }}{{ !empty($poliza['vigencia']) ? ', vigente hasta el ' . $f($poliza['vigencia']) : '' }}. @endif</p>
    @endif

    <p><b>{{ $clausula() }}. SERVICIOS.</b>
        @if($aCargo('inquilino')) Son a cargo de LA ARRENDATARIA los pagos de {{ $aCargo('inquilino') }}. @endif
        @if($aCargo('arrendador')) Son a cargo de LA ARRENDADORA los pagos de {{ $aCargo('arrendador') }}. @endif
        LA ARRENDATARIA entregará EL INMUEBLE al corriente en los servicios a su cargo.</p>

    <p><b>{{ $clausula() }}. CONSERVACIÓN Y MEJORAS.</b> LA ARRENDATARIA recibe EL INMUEBLE en buen estado, conforme al inventario anexo, y se obliga a conservarlo y a hacer las reparaciones
        menores que su uso requiera. Las reparaciones mayores o estructurales corresponden a LA ARRENDADORA, a quien se dará aviso inmediato. No se podrán hacer modificaciones
        sin autorización por escrito; las mejoras quedarán en beneficio de EL INMUEBLE sin costo para LA ARRENDADORA.</p>

    <p><b>{{ $clausula() }}. TERMINACIÓN ANTICIPADA.</b> Si LA ARRENDATARIA desocupa EL INMUEBLE antes del vencimiento del plazo, avisará por escrito con 30 días de anticipación
        @if($a->penalizacion_meses > 0) y pagará una pena convencional equivalente a {{ (float) $a->penalizacion_meses }} {{ (float) $a->penalizacion_meses == 1 ? 'mes' : 'meses' }} de renta ({{ $m($c['penalizacion']) }})@endif.</p>

    <p><b>{{ $clausula() }}. RESCISIÓN.</b> Son causas de rescisión, además de las de ley: la falta de pago de la renta, dar a EL INMUEBLE un uso distinto al pactado, subarrendarlo,
        causarle daños o realizar en él actividades ilícitas.</p>

    <p><b>{{ $clausula() }}. ENTREGA.</b> Al terminar el contrato, LA ARRENDATARIA entregará EL INMUEBLE desocupado, con sus llaves y en el estado en que lo recibió conforme al inventario,
        salvo el desgaste por el uso normal.</p>

    <p><b>{{ $clausula() }}. DATOS PERSONALES.</b> LA ARRENDATARIA autoriza a LA ARRENDADORA a conservar su información y documentos para el cumplimiento de este contrato y de sus
        obligaciones fiscales y de prevención de operaciones con recursos de procedencia ilícita.</p>

    <p><b>{{ $clausula() }}. JURISDICCIÓN.</b> Para la interpretación y cumplimiento de este contrato, las partes se someten a las leyes y tribunales del lugar donde se ubica EL INMUEBLE,
        renunciando a cualquier otro fuero.</p>

    <p>Leído que fue el presente contrato y enteradas las partes de su contenido y alcance, lo firman en {{ $i->municipio ?: ($empresa->municipio ?? '________') }}, {{ $i->estado ?: ($empresa->estado ?? '') }},
        el {{ $f($a->fecha_firma) }}.</p>

    <div class="firmas">
        <div>LA ARRENDADORA<br>{{ $arrendador }}</div>
        <div>LA ARRENDATARIA<br>{{ $q->nombre }}{{ $q->tipo_persona === 'moral' && $q->representante_legal ? ' · ' . $q->representante_legal : '' }}</div>
        @if($fiador)<div>EL FIADOR<br>{{ $fiador['nombre'] ?? '' }}</div>@endif
    </div>

    @if($a->inventario->count())
        <h2 style="page-break-before:always">ANEXO: INVENTARIO DE ENTREGA</h2>
        <table>
            <tr><th>Área</th><th>Elemento</th><th>Cant.</th><th>Estado</th><th>Notas</th></tr>
            @foreach($a->inventario as $r)
                <tr><td>{{ $r->area }}</td><td>{{ $r->elemento }}</td><td>{{ $r->cantidad }}</td><td>{{ $cat['estados_inventario'][$r->estado_entrega] ?? $r->estado_entrega }}</td><td>{{ $r->notas }}</td></tr>
            @endforeach
        </table>
        <div class="firmas"><div>Entrega · LA ARRENDADORA</div><div>Recibe · LA ARRENDATARIA</div></div>
    @endif
</div>
</body>
</html>
