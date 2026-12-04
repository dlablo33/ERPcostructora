@extends('layouts.navigation')

@section('content')
@php
    $columns = ['salary'=>'Sueldo base','attendance_bonus'=>'Bono de asistencia','productivity_bonus'=>'Bono de productividad',
        'overtime'=>'Horas extra','vacation_premium'=>'Prima vacacional','annual_bonus'=>'Aguinaldo',
        'other_income'=>'Otras percepciones','imss_withheld'=>'IMSS retenido','gross'=>'Total bruto'];
    $money = static function (int $cents): string {
        return ($cents < 0 ? '-' : '').'$'.number_format(intdiv(abs($cents), 100)).'.'.str_pad((string)(abs($cents)%100), 2, '0', STR_PAD_LEFT);
    };
    $paidEmployees = $rows->filter(fn ($row) => $row->payroll_count > 0)->count();
    $th = 'padding: 12px 8px; border: 1px solid #dee2e6; background-color: #083CAE; color: white; text-align: center; min-width: 110px;';
    $td = 'padding: 10px 8px; border: 1px solid #dee2e6; text-align: right; white-space: nowrap;';
    $input = 'padding: 7px 10px; border: 1px solid #083CAE; border-radius: 4px; font-size: 13px; background-color: white; color: #083CAE;';
@endphp
<div class="min-h-screen bg-gray-50 text-gray-800">
    <section class="content container-fluid py-3">
        <!-- Costo de personal -->
        <div class="semaforo card mt-2">
            <div class="semaforo card-header" style="background-color: #f4f6f9; border-bottom: 2px solid #083CAE; padding: 15px 20px;">
                <h2 style="color: #083CAE; font-weight: bold; margin: 0; font-size: 24px; text-align: center;">
                    <i class="fas fa-coins" style="margin-right: 10px;" aria-hidden="true"></i>
                    Costo de personal
                </h2>
            </div>

            <div class="card-body p-4">
                <!-- KPIs -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 25px; width: 100%;">
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #2378e1; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Empleados con nómina</div>
                        <div style="font-size: 32px; font-weight: bold; line-height: 1.2; color: white;">{{ $paidEmployees }}</div>
                    </div>
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #28a745; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Total bruto</div>
                        <div style="font-size: 28px; font-weight: bold; line-height: 1.2; color: white;">{{ $money($totals['gross']) }}</div>
                    </div>
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #ffc107; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: #212529; margin-bottom: 3px;">IMSS retenido</div>
                        <div style="font-size: 28px; font-weight: bold; line-height: 1.2; color: #212529;">{{ $money($totals['imss_withheld']) }}</div>
                    </div>
                    <div style="border: 2px solid #083CAE; border-radius: 4px; padding: 12px 0; background-color: #17a2b8; text-align: center;">
                        <div style="font-size: 14px; font-weight: 500; color: white; margin-bottom: 3px;">Periodo</div>
                        <div style="font-size: 14px; font-weight: bold; line-height: 1.2; color: white; padding-top: 8px;">
                            {{ \Carbon\Carbon::parse($from)->format('d/m/Y') }} – {{ \Carbon\Carbon::parse($through)->format('d/m/Y') }}
                        </div>
                    </div>
                </div>

                <!-- Barra de herramientas -->
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 15px; flex-wrap: wrap;">
                    <form method="get" action="{{ route('rh.nomina.costo-personal') }}" style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                        <label for="desde" style="color: #083CAE; font-size: 13px; font-weight: 600; margin: 0;">Pagado desde</label>
                        <input id="desde" type="date" name="desde" value="{{ $from }}" required style="{{ $input }}">
                        <label for="hasta" style="color: #083CAE; font-size: 13px; font-weight: 600; margin: 0;">hasta</label>
                        <input id="hasta" type="date" name="hasta" value="{{ $through }}" required style="{{ $input }}">
                        <button type="submit" style="background-color: #083CAE; border: none; border-radius: 4px; padding: 8px 15px; cursor: pointer; font-size: 13px; display: flex; align-items: center; gap: 5px; color: white;">
                            <i class="fas fa-search" aria-hidden="true"></i> Consultar
                        </button>
                    </form>

                    <div style="position: relative; min-width: 220px;">
                        <i class="fas fa-search" style="position: absolute; left: 10px; top: 50%; transform: translateY(-50%); color: #083CAE; font-size: 12px;" aria-hidden="true"></i>
                        <input type="search" id="buscadorCosto" placeholder="Buscar empleado..." aria-label="Buscar empleado" style="width: 100%; padding: 8px 8px 8px 30px; border: 1px solid #083CAE; border-radius: 4px; font-size: 13px;">
                    </div>
                </div>

                @foreach($errors->all() as $error)
                    <div role="alert" style="padding: 10px 15px; margin-bottom: 15px; border: 1px solid #f5c6cb; border-radius: 4px; background-color: #f8d7da; color: #721c24; font-size: 13px;">
                        <i class="fas fa-exclamation-circle" aria-hidden="true"></i> {{ $error }}
                    </div>
                @endforeach

                @if($paidEmployees === 0)
                    <div role="status" style="padding: 10px 15px; margin-bottom: 15px; border: 1px solid #bee5eb; border-radius: 4px; background-color: #d1ecf1; color: #0c5460; font-size: 13px;">
                        <i class="fas fa-info-circle" aria-hidden="true"></i> No hay nóminas pagadas en las fechas seleccionadas. Cambia el periodo para consultar otros pagos.
                    </div>
                @endif

                <p style="color: #6c757d; font-size: 12px; margin-bottom: 10px;">
                    Importes de nómina pagada en MXN. El total bruto ya incluye el IMSS retenido al empleado; las cuotas patronales y los seguros a cargo de la empresa no forman parte de este total.
                </p>

                <!-- Tabla de costo de personal -->
                <div class="table-container" style="border: 1px solid #dee2e6; border-radius: 4px; overflow-x: auto; background-color: white; width: 100%;">
                    <table class="table" id="tablaCostoPersonal" style="width: 100%; border-collapse: collapse; font-size: 12px; min-width: 1200px; margin-bottom: 0; font-variant-numeric: tabular-nums;">
                        <caption class="sr-only">Importes de nómina pagada por empleado en pesos mexicanos</caption>
                        <thead>
                            <tr>
                                <th scope="col" style="{{ $th }} min-width: 200px;">Empleado</th>
                                @foreach($columns as $key => $label)
                                    <th scope="col" style="{{ $th }}">{{ $label }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($rows as $row)
                                <tr data-employee="{{ mb_strtolower($row->employee_name) }}">
                                    <th scope="row" style="padding: 10px 8px; border: 1px solid #dee2e6; text-align: left; font-weight: normal;">
                                        <strong>{{ $row->employee_name }}</strong>
                                        @unless($row->payroll_count)
                                            <br><small style="color: #6c757d; font-size: 10px;">Sin nómina pagada en el periodo</small>
                                        @endunless
                                    </th>
                                    @foreach($columns as $key => $label)
                                        <td style="{{ $td }} {{ $key === 'gross' ? 'font-weight: bold; color: #083CAE;' : '' }}">
                                            {{ $row->payroll_count ? $money((int) $row->{$key}) : '—' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($columns) + 1 }}" style="padding: 20px; border: 1px solid #dee2e6; text-align: center; color: #6c757d;">Sin empleados para mostrar.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr style="background-color: #e9ecef; font-weight: bold;">
                                <th scope="row" style="padding: 12px 8px; border: 1px solid #dee2e6; text-align: left; color: #083CAE;">Total general (MXN)</th>
                                @foreach($columns as $key => $label)
                                    <td style="{{ $td }} padding: 12px 8px; color: #083CAE;">{{ $money($totals[$key]) }}</td>
                                @endforeach
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </section>
</div>

<script>
    document.getElementById('buscadorCosto')?.addEventListener('input', function () {
        const term = this.value.trim().toLowerCase();
        document.querySelectorAll('#tablaCostoPersonal tbody tr[data-employee]').forEach(function (row) {
            row.style.display = row.dataset.employee.includes(term) ? '' : 'none';
        });
    });
</script>
@endsection
