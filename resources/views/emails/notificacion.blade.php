<!DOCTYPE html>
<html lang="es">
<head><meta charset="utf-8"><title>{{ $asunto }}</title></head>
<body style="margin:0;padding:24px;background:#f4f6f9;font-family:Arial,Helvetica,sans-serif;color:#212529">
    <table role="presentation" width="100%" style="max-width:620px;margin:0 auto;background:#ffffff;border-radius:8px;overflow:hidden;border:1px solid #dee2e6">
        <tr><td style="background:#083CAE;color:#ffffff;padding:16px 20px;font-size:18px;font-weight:bold">
            {{ $esResumen ? 'Resumen de notificaciones' : $asunto }}
        </td></tr>
        @foreach($notificaciones as $n)
            @php $color = ['danger' => '#dc3545', 'warning' => '#fd7e14', 'success' => '#28a745'][$n->type] ?? '#083CAE'; @endphp
            <tr><td style="padding:16px 20px;border-bottom:1px solid #eef0f3;border-left:4px solid {{ $color }}">
                @if($esResumen)<div style="font-size:15px;font-weight:bold;margin-bottom:4px">{{ $n->title }}</div>@endif
                <div style="font-size:14px;line-height:1.5;color:#495057">{{ $n->body }}</div>
                <div style="font-size:12px;color:#868e96;margin-top:6px">
                    {{ \App\Notificaciones\Catalogo::MODULOS[$n->modulo] ?? 'Sistema' }} · {{ $n->created_at->format('d/m/Y H:i') }}
                    @if($n->url) · <a href="{{ url($n->url) }}" style="color:#083CAE">Abrir en el sistema</a>@endif
                </div>
            </td></tr>
        @endforeach
        <tr><td style="padding:14px 20px;font-size:11px;color:#868e96">
            Recibes este correo por tus preferencias de notificaciones.
            <a href="{{ url('/notificaciones/preferencias') }}" style="color:#083CAE">Cambiar preferencias</a>
        </td></tr>
    </table>
</body>
</html>
