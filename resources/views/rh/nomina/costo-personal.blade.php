@extends('layouts.navigation')

@section('content')
<style>
    .payroll-cost .card-header { background: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px; }
    .payroll-cost h1 { color: #083CAE; font-size: 24px; font-weight: 700; }
    .payroll-cost .filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; padding: 16px; background: #f4f6f9; border-radius: 4px; }
    .payroll-cost .filters label { font-weight: 600; }
    .payroll-cost .filters button { background: #083CAE; border-color: #083CAE; }
    .payroll-cost .table { min-width: 1080px; font-size: 12px; font-variant-numeric: tabular-nums; }
    .payroll-cost .table thead th { background: #083CAE; color: #fff; vertical-align: middle; }
    .payroll-cost .table tbody th { font-weight: 600; min-width: 175px; }
    .payroll-cost .table td { white-space: nowrap; }
    .payroll-cost .table tfoot { background: #edf3ff; color: #062D8A; font-weight: 700; }
</style>

<div class="min-h-screen bg-gray-50 text-gray-800 payroll-cost">
    <section class="content container-fluid py-3">
        <div class="semaforo card mt-2">
            <div class="semaforo card-header">
                <h1 class="text-center mb-0"><i class="fas fa-coins mr-2" aria-hidden="true"></i>Costo de personal</h1>
            </div>
            <div class="card-body p-3 p-md-4">
                <form method="get" action="{{ route('rh.nomina.costo-personal') }}" class="filters mb-3">
                    <div>
                        <label for="desde">Pagado desde</label>
                        <input class="form-control" id="desde" type="date" name="desde" value="{{ $from }}" required>
                    </div>
                    <div>
                        <label for="hasta">Hasta</label>
                        <input class="form-control" id="hasta" type="date" name="hasta" value="{{ $through }}" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-search mr-1" aria-hidden="true"></i> Consultar</button>
                </form>

                @foreach($errors->all() as $error)
                    <p class="alert alert-danger" role="alert">{{ $error }}</p>
                @endforeach

                <p class="text-muted mb-3">Importes de nómina pagada en MXN. El total bruto incluye el IMSS retenido al empleado. Las cuotas patronales y los seguros a cargo de la empresa quedan fuera del total.</p>

                @if(!$rows->contains(fn ($row) => $row->payroll_count > 0))
                    <p class="alert alert-info" role="status">No hay nóminas pagadas en las fechas seleccionadas. Cambia el periodo para consultar otros pagos.</p>
                @endif

                @php
                    $columns = ['salary'=>'Sueldo base','attendance_bonus'=>'Bono de asistencia','productivity_bonus'=>'Bono de productividad',
                        'overtime'=>'Horas extra','vacation_premium'=>'Prima vacacional','annual_bonus'=>'Aguinaldo',
                        'other_income'=>'Otras percepciones','imss_withheld'=>'IMSS retenido','gross'=>'Total bruto'];
                    $money = static function (int $cents): string {
                        return ($cents < 0 ? '-' : '').'$'.number_format(intdiv(abs($cents), 100)).'.'.str_pad((string)(abs($cents)%100), 2, '0', STR_PAD_LEFT);
                    };
                @endphp

                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered mb-0">
                        <caption class="sr-only">Importes registrados por empleado en pesos mexicanos</caption>
                        <thead>
                            <tr>
                                <th scope="col">Empleado</th>
                                @foreach($columns as $label)
                                    <th scope="col" class="text-right">{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr>
                                    <th scope="row">
                                        {{ $row->employee_name }}
                                        @if(!$row->payroll_count)
                                            <small class="d-block text-muted">Sin nómina pagada en el periodo</small>
                                        @endif
                                    </th>
                                    @foreach($columns as $key => $label)
                                        <td class="text-right {{ $key === 'gross' ? 'font-weight-bold' : '' }}">{{ $row->payroll_count ? $money((int) $row->{$key}) : '—' }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($columns) + 1 }}">Sin empleados para mostrar.</td></tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th scope="row">Total general (MXN)</th>
                                @foreach($columns as $key => $label)
                                    <td class="text-right">{{ $money($totals[$key]) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
