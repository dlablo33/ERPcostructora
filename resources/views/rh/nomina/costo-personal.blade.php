@extends('layouts.navigation')

@section('content')
<nav class="nav nav-tabs mb-3" aria-label="Nómina">
    <a class="nav-link" href="{{ route('rh.calculo') }}">Cálculo de nómina</a>
    <span class="nav-link active" aria-current="page">Costo de personal</span>
</nav>
<section class="container-fluid py-3">
    <h1 class="h4" style="color: #083CAE">Costo de personal</h1>
    <form method="get" class="form-inline mb-3">
        <label for="desde" class="mr-2">Pagado desde</label>
        <input class="form-control mr-3" id="desde" type="date" name="desde" value="{{ $from }}" required>
        <label for="hasta" class="mr-2">Hasta</label>
        <input class="form-control mr-3" id="hasta" type="date" name="hasta" value="{{ $through }}" required>
        <button class="btn btn-primary">Consultar</button>
    </form>
    @foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
    <p>El total corresponde al bruto de nómina pagada. El IMSS mostrado es la retención del empleado y ya está incluido en el bruto.
        Las cuotas patronales y seguros pagados por la empresa no están identificados en estos registros.</p>

    @php
        $columns = ['salary'=>'Sueldo base','attendance_bonus'=>'Bono de asistencia','productivity_bonus'=>'Bono de productividad',
            'overtime'=>'Horas extra','vacation_premium'=>'Prima vacacional','annual_bonus'=>'Aguinaldo',
            'other_income'=>'Otras percepciones','imss_withheld'=>'IMSS retenido','gross'=>'Total bruto'];
        $money = static function (int $cents): string {
            return ($cents < 0 ? '-' : '').'$'.number_format(intdiv(abs($cents), 100)).'.'.str_pad((string)(abs($cents)%100), 2, '0', STR_PAD_LEFT);
        };
    @endphp
    <div class="table-responsive">
        <table class="table table-striped table-bordered bg-white">
            <caption class="sr-only">Importes registrados por empleado en pesos mexicanos</caption>
            <thead class="thead-light"><tr>
                <th scope="col">Empleado</th>
                @foreach($columns as $label)<th scope="col" class="text-right">{{ $label }}</th>@endforeach
            </tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <th scope="row">{{ $row->employee_name }} @if(!$row->payroll_count)<small class="d-block text-muted">Sin nómina pagada en el periodo</small>@endif</th>
                        @foreach($columns as $key => $label)<td class="text-right">{{ $row->payroll_count ? $money((int)$row->{$key}) : '—' }}</td>@endforeach
                    </tr>
                @empty
                    <tr><td colspan="{{ count($columns) + 1 }}">Sin empleados para mostrar.</td></tr>
                @endforelse
            </tbody>
            <tfoot class="thead-light font-weight-bold"><tr>
                <th scope="row">Total general (MXN)</th>
                @foreach($columns as $key => $label)<td class="text-right">{{ $money($totals[$key]) }}</td>@endforeach
            </tr></tfoot>
        </table>
    </div>
</section>
@endsection
