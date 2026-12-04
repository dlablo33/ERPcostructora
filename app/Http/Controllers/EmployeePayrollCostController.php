<?php

namespace App\Http\Controllers;

use App\Models\Nomina;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class EmployeePayrollCostController extends Controller
{
    public const ROLES = ['Administrador', 'admin', 'super_admin'];

    private const AMOUNTS = [
        'salary' => 'sueldo_base',
        'attendance_bonus' => 'bono_asistencia',
        'productivity_bonus' => 'bono_productividad',
        'overtime' => 'horas_extras',
        'vacation_premium' => 'prima_vacacional',
        'annual_bonus' => 'aguinaldo_proporcional',
        'other_income' => 'otras_percepciones',
        'imss_withheld' => 'imss',
        'gross' => 'total_percepciones',
    ];

    public static function canView($user): bool
    {
        return $user?->estatus === 'Activo' && in_array($user->rol, self::ROLES, true);
    }

    public function __invoke(Request $request)
    {
        abort_unless(self::canView($request->user()), 403);
        $dates = $request->validate([
            'desde' => 'required_with:hasta|nullable|date_format:Y-m-d',
            'hasta' => 'required_with:desde|nullable|date_format:Y-m-d|after_or_equal:desde',
        ]);
        $paidPayroll = Nomina::query()->where('estatus', Nomina::ESTATUS_PAGADA)->whereNotNull('fecha_pago');
        if (isset($dates['desde'], $dates['hasta'])) {
            $from = $dates['desde'];
            $through = $dates['hasta'];
        } else {
            $range = (clone $paidPayroll)->selectRaw('min(fecha_pago) as first_payment, max(fecha_pago) as last_payment')->first();
            $from = $range->first_payment ?? today()->startOfMonth()->toDateString();
            $through = $range->last_payment ?? today()->toDateString();
        }

        $payroll = $paidPayroll
            ->whereBetween('fecha_pago', [$from, $through])
            ->selectRaw('empleado_id, count(*) as payroll_count')->groupBy('empleado_id');
        foreach (self::AMOUNTS as $alias => $column) {
            $payroll->selectRaw("coalesce(sum($column),0) * 100 as $alias");
        }
        $rows = DB::table('plantillas as employee')
            ->leftJoinSub($payroll, 'payroll', 'payroll.empleado_id', '=', 'employee.plantilla_id')
            ->where(fn ($query) => $query->where(fn ($query) => $query->where('employee.estatus', 'Activo')
                ->where('employee.borrado_logico', false)->whereNull('employee.deleted_at'))
                ->orWhereNotNull('payroll.empleado_id'))
            ->selectRaw("concat_ws(' ',employee.nombre,employee.apellido_paterno,employee.apellido_materno) as employee_name")
            ->addSelect('employee.plantilla_id', 'payroll.payroll_count', ...array_map(fn ($key) => 'payroll.'.$key, array_keys(self::AMOUNTS)))
            ->orderBy('employee.nombre')->orderBy('employee.plantilla_id')->get();

        $totals = [];
        foreach (array_keys(self::AMOUNTS) as $amount) {
            $totals[$amount] = $rows->sum(fn ($row) => (int) $row->{$amount});
        }

        return response()->view('rh.nomina.costo-personal', compact('rows', 'totals', 'from', 'through'))
            ->header('Cache-Control', 'private, no-store');
    }
}
