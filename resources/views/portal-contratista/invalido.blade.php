@extends('portal-contratista.layout')

@section('contenido')
<div class="flex min-h-screen items-center justify-center p-6">
    <div class="max-w-md rounded-xl bg-white p-8 text-center shadow">
        @if(!empty($salio))
            <i class="fas fa-door-closed mb-3 text-5xl text-[#083CAE]"></i>
            <h1 class="mb-2 text-xl font-bold text-[#083CAE]">Sesión cerrada</h1>
            <p class="text-sm text-gray-600">Para volver a entrar usa el enlace que te compartieron.</p>
        @else
            <i class="fas fa-link-slash mb-3 text-5xl text-red-500"></i>
            <h1 class="mb-2 text-xl font-bold text-[#083CAE]">El enlace no es válido</h1>
            <p class="text-sm text-gray-600">El acceso venció, fue revocado o el enlace está incompleto. Pide un enlace nuevo a la empresa que te contrató.</p>
        @endif
    </div>
</div>
@endsection
