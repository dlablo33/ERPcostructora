<?php

namespace App\Console\Commands;

use App\Models\WorkflowTask;
use App\Services\Tareas\Tareas;
use App\Tareas\TiposTarea;
use Illuminate\Console\Command;

/** Abre las tareas automáticas que falten y cierra las que ya se resolvieron (corre cada hora). */
class TareasSincronizar extends Command
{
    protected $signature = 'tareas:sincronizar {--tipo= : Solo este tipo} {--legado : Cierra las tareas viejas de requisiciones que no usan el motor} {--silencioso : No avisar a los responsables (carga inicial)}';
    protected $description = 'Sincroniza las tareas automáticas con el estado de los registros';

    public function handle(): int
    {
        Tareas::$silencioso = (bool) $this->option('silencioso');
        if ($this->option('legado')) {
            $viejas = WorkflowTask::whereNull('clave')->where('module', 'requisiciones')->whereIn('status', Tareas::ABIERTAS)->get();
            foreach ($viejas as $t) {
                $t->update(['status' => 'completed', 'completed_at' => now(), 'origen' => 'auto']);
                Tareas::registrar($t, 'auto_cerrada', 'Reemplazada por el flujo automático de tareas de compras.', null);
            }
            WorkflowTask::whereNull('clave')->where('module', 'requisiciones')->update(['origen' => 'auto']);
            $this->line("Tareas anteriores cerradas: {$viejas->count()}");
        }

        $tipos = $this->option('tipo') ? [$this->option('tipo')] : array_keys(TiposTarea::todos());
        foreach ($tipos as $tipo) {
            $r = Tareas::sincronizarTipo($tipo);
            $abiertas = WorkflowTask::where('clave', 'like', "$tipo:%")->whereIn('status', Tareas::ABIERTAS)->count();
            $this->line(str_pad($tipo, 34) . " +{$r['abiertas']} nuevas  -{$r['cerradas']} cerradas  = $abiertas abiertas");
        }
        return self::SUCCESS;
    }
}
