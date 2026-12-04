@if(auth()->user()?->estatus === 'Activo' && in_array(auth()->user()?->rol, \App\Http\Controllers\EmployeePayrollCostController::ROLES, true))
    <nav class="nav nav-tabs" aria-label="Nómina">
        <a class="nav-link {{ !$showingCosts ? 'active' : '' }}" @if(!$showingCosts) aria-current="page" @endif href="{{ route('rh.calculo') }}">Cálculo de nómina</a>
        <a class="nav-link {{ $showingCosts ? 'active' : '' }}" @if($showingCosts) aria-current="page" @endif href="{{ route('rh.nomina.costo-personal') }}">Costo de personal</a>
    </nav>
@endif
