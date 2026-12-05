{{-- Encabezado y estilos comunes de recibo y estado de cuenta (para imprimir o guardar como PDF) --}}
<style>
    *{box-sizing:border-box} body{font-family:Arial,Helvetica,sans-serif;color:#1f2937;margin:0;padding:24px;font-size:12px}
    .hoja{max-width:800px;margin:0 auto} h1{font-size:18px;margin:0} h2{font-size:13px;margin:18px 0 6px;color:#083CAE;border-bottom:1px solid #e5e7eb;padding-bottom:4px}
    table{width:100%;border-collapse:collapse} th{background:#f3f4f6;text-align:left;font-size:11px;padding:5px} td{padding:5px;border-bottom:1px solid #f1f5f9}
    .der{text-align:right} .gris{color:#6b7280} .rojo{color:#b91c1c} .verde{color:#15803d} .b{font-weight:bold}
    .cab{display:flex;justify-content:space-between;align-items:flex-start;border-bottom:3px solid #083CAE;padding-bottom:10px}
    .caja{display:grid;grid-template-columns:1fr 1fr;gap:4px 24px;margin-top:10px}
    .botones{text-align:right;margin-bottom:12px} .botones button{padding:6px 14px;border:0;border-radius:6px;background:#083CAE;color:#fff;cursor:pointer}
    @media print{.botones{display:none} body{padding:0}}
</style>
<div class="botones"><button onclick="window.print()">Imprimir / guardar PDF</button></div>
<div class="cab">
    <div>
        <h1>{{ $empresa->nombre_comercial ?: $empresa->razon_social }}</h1>
        <div class="gris">{{ $empresa->razon_social }} · RFC {{ $empresa->rfc }}</div>
        <div class="gris">{{ trim(implode(', ', array_filter([trim(($empresa->calle ?? '') . ' ' . ($empresa->num_exterior ?? '')), $empresa->colonia ?? null, $empresa->municipio ?? null, $empresa->estado ?? null]))) }}</div>
        <div class="gris">{{ implode(' · ', array_filter([$empresa->telefono ?? null, $empresa->email ?? null])) }}</div>
    </div>
    <div style="text-align:right">
        <div style="font-size:16px" class="b">{{ $titulo }}</div>
        <div class="gris">{{ $subtitulo }}</div>
    </div>
</div>
