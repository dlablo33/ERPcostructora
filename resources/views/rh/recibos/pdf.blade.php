<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Recibo de Nómina - {{ $recibo->folio }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 11px;
            color: #333;
            padding: 25px 30px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #083CAE;
            padding-bottom: 12px;
            margin-bottom: 18px;
        }
        .header .empresa h1 {
            color: #083CAE;
            font-size: 16px;
            margin-bottom: 3px;
        }
        .header .empresa p {
            font-size: 10px;
            color: #666;
        }
        .header .titulo {
            text-align: right;
        }
        .header .titulo h2 {
            color: #083CAE;
            font-size: 15px;
            letter-spacing: 1px;
        }
        .header .titulo .folio {
            font-size: 10px;
            color: #666;
            margin-top: 4px;
        }
        .estatus {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 3px;
            font-size: 9px;
            font-weight: bold;
            color: #fff;
            background: {{ $recibo->estatus_timbrado === 'Timbrado' ? '#28a745' : ($recibo->estatus_timbrado === 'Cancelado' ? '#dc3545' : ($recibo->estatus_timbrado === 'Por Timbrar' ? '#ffc107' : '#6c757d')) }};
            {{ $recibo->estatus_timbrado === 'Por Timbrar' ? 'color:#212529;' : '' }}
            margin-top: 6px;
        }
        .seccion {
            margin-bottom: 16px;
        }
        .seccion-titulo {
            background: #083CAE;
            color: #fff;
            padding: 5px 10px;
            font-size: 11px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
        }
        table.datos td {
            padding: 4px 8px;
            border: 1px solid #dee2e6;
            vertical-align: top;
        }
        table.datos td.label {
            background: #f4f6f9;
            font-weight: bold;
            width: 22%;
            color: #555;
        }
        table.conceptos th {
            background: #e9ecef;
            padding: 6px 8px;
            border: 1px solid #dee2e6;
            text-align: left;
            font-size: 10.5px;
        }
        table.conceptos th.right,
        table.conceptos td.right { text-align: right; }
        table.conceptos td {
            padding: 6px 8px;
            border: 1px solid #dee2e6;
        }
        .total-row td {
            background: #f4f6f9;
            font-weight: bold;
        }
        .neto {
            margin-top: 15px;
            background: #083CAE;
            color: #fff;
            padding: 12px 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 13px;
            font-weight: bold;
        }
        .neto .monto {
            font-size: 18px;
        }
        .footer {
            margin-top: 30px;
            padding-top: 10px;
            border-top: 1px solid #dee2e6;
            font-size: 8.5px;
            color: #888;
            text-align: center;
        }
        .uuid-box {
            margin-top: 15px;
            font-size: 9px;
            color: #555;
            background: #f4f6f9;
            padding: 8px 10px;
            border-left: 3px solid #083CAE;
        }
        .uuid-box strong { color: #083CAE; }
        .firma {
            margin-top: 40px;
            display: flex;
            justify-content: space-around;
        }
        .firma .linea {
            width: 40%;
            text-align: center;
            border-top: 1px solid #333;
            padding-top: 5px;
            font-size: 9px;
            color: #555;
        }
        .dos-columnas {
            display: table;
            width: 100%;
        }
        .dos-columnas > div {
            display: table-cell;
            width: 50%;
            vertical-align: top;
        }
        .dos-columnas > div:first-child { padding-right: 8px; }
        .dos-columnas > div:last-child { padding-left: 8px; }
    </style>
</head>
<body>

    {{-- ===== ENCABEZADO ===== --}}
    <div class="header">
        <div class="empresa">
            <h1>{{ config('app.name', 'ERP Constructora') }}</h1>
            <p>RFC: {{ config('empresa.rfc', 'XAXX010101000') }}</p>
            <p>{{ config('empresa.direccion', 'Dirección de la empresa') }}</p>
        </div>
        <div class="titulo">
            <h2>RECIBO DE NÓMINA</h2>
            <div class="folio">Folio: <strong>{{ $recibo->folio }}</strong></div>
            <div class="estatus">{{ strtoupper($recibo->estatus_timbrado) }}</div>
        </div>
    </div>

    {{-- ===== DATOS EMPLEADO / PERÍODO ===== --}}
    <div class="seccion">
        <div class="dos-columnas">
            <div>
                <div class="seccion-titulo">DATOS DEL EMPLEADO</div>
                <table class="datos">
                    <tr><td class="label">Nombre</td><td>{{ $recibo->empleado_nombre ?? '—' }}</td></tr>
                    <tr><td class="label">RFC</td><td>{{ $recibo->rfc ?? '—' }}</td></tr>
                    <tr><td class="label">CURP</td><td>{{ $recibo->curp ?? '—' }}</td></tr>
                    <tr><td class="label">NSS</td><td>{{ $recibo->nss ?? '—' }}</td></tr>
                    <tr><td class="label">Puesto</td><td>{{ $recibo->puesto ?? '—' }}</td></tr>
                    <tr><td class="label">Área</td><td>{{ $recibo->area ?? '—' }}</td></tr>
                </table>
            </div>
            <div>
                <div class="seccion-titulo">DATOS DEL PERÍODO</div>
                <table class="datos">
                    <tr><td class="label">Período</td><td>{{ $recibo->periodo ?? '—' }}</td></tr>
                    <tr><td class="label">Fecha Pago</td><td>{{ $recibo->fecha_pago ? \Carbon\Carbon::parse($recibo->fecha_pago)->format('d/m/Y') : '—' }}</td></tr>
                    <tr><td class="label">Fecha Inicio</td><td>{{ $recibo->fecha_inicio ? \Carbon\Carbon::parse($recibo->fecha_inicio)->format('d/m/Y') : '—' }}</td></tr>
                    <tr><td class="label">Fecha Fin</td><td>{{ $recibo->fecha_fin ? \Carbon\Carbon::parse($recibo->fecha_fin)->format('d/m/Y') : '—' }}</td></tr>
                    <tr><td class="label">Días Pagados</td><td>{{ $recibo->dias_pagados ?? 0 }}</td></tr>
                    <tr><td class="label">Fecha Timbrado</td><td>{{ $recibo->fecha_timbrado ? \Carbon\Carbon::parse($recibo->fecha_timbrado)->format('d/m/Y H:i') : '—' }}</td></tr>
                </table>
            </div>
        </div>
    </div>

    {{-- ===== PERCEPCIONES ===== --}}
    <div class="seccion">
        <div class="seccion-titulo">PERCEPCIONES</div>
        <table class="conceptos">
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th class="right" style="width: 25%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Sueldo / Percepciones</td>
                    <td class="right">${{ number_format($recibo->total_percepciones ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total Percepciones</td>
                    <td class="right">${{ number_format($recibo->total_percepciones ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- ===== DEDUCCIONES ===== --}}
    <div class="seccion">
        <div class="seccion-titulo">DEDUCCIONES</div>
        <table class="conceptos">
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th class="right" style="width: 25%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>Deducciones</td>
                    <td class="right">${{ number_format($recibo->total_deducciones ?? 0, 2) }}</td>
                </tr>
                <tr class="total-row">
                    <td>Total Deducciones</td>
                    <td class="right">${{ number_format($recibo->total_deducciones ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- ===== NETO ===== --}}
    <div class="neto">
        <span>NETO A PAGAR</span>
        <span class="monto">${{ number_format($recibo->neto_pagar ?? 0, 2) }}</span>
    </div>

    {{-- ===== UUID / TIMBRADO ===== --}}
    @if($recibo->uuid)
    <div class="uuid-box">
        <strong>UUID (Folio Fiscal):</strong> {{ $recibo->uuid }}<br>
        @if($recibo->fecha_timbrado)
            <strong>Fecha de Timbrado:</strong> {{ \Carbon\Carbon::parse($recibo->fecha_timbrado)->format('d/m/Y H:i:s') }}
        @endif
    </div>
    @endif

    {{-- ===== OBSERVACIONES ===== --}}
    @if(!empty($recibo->observaciones))
    <div class="seccion" style="margin-top: 15px;">
        <div class="seccion-titulo">OBSERVACIONES</div>
        <div style="padding: 8px 10px; border: 1px solid #dee2e6; font-size: 10px; white-space: pre-line;">
            {{ $recibo->observaciones }}
        </div>
    </div>
    @endif

    {{-- ===== FIRMAS ===== --}}
    <div class="firma">
        <div class="linea">Firma del Empleado</div>
        <div class="linea">Firma del Patrón</div>
    </div>

    {{-- ===== PIE ===== --}}
    <div class="footer">
        Este documento es un comprobante de pago de nómina generado electrónicamente.<br>
        {{ config('app.name', 'ERP Constructora') }} — Generado el {{ now()->format('d/m/Y H:i:s') }}
    </div>

</body>
</html>