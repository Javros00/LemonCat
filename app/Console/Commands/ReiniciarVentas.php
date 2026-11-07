<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Borra las ventas de prueba para empezar a operar en limpio.
 *
 *   php artisan ventas:reiniciar            → borra ventas (conserva artículos, precios y usuarios)
 *   php artisan ventas:reiniciar --historial → además borra el historial de cambios de precio
 *   php artisan ventas:reiniciar --todo      → deja TODO como recién instalado (precios del Excel original)
 */
class ReiniciarVentas extends Command
{
    protected $signature = 'ventas:reiniciar
                            {--historial : También borrar el historial de cambios de precio}
                            {--todo : Borrar todo y volver a cargar usuarios y productos originales}
                            {--force : No pedir confirmación}';

    protected $description = 'Borra las ventas de prueba (los folios vuelven a empezar en 000001)';

    public function handle(): int
    {
        // Respaldo automático de la base SQLite antes de borrar
        $this->respaldar();

        if ($this->option('todo')) {
            $this->warn('Se borrará TODO: ventas, artículos, precios y usuarios (contraseñas vuelven a admin123 / venta123).');
            if (! $this->option('force') && ! $this->confirm('¿Seguro?')) {
                return self::FAILURE;
            }
            $this->call('migrate:fresh', ['--seed' => true, '--force' => true]);
            $this->info('Listo: sistema como recién instalado.');

            return self::SUCCESS;
        }

        $ventas = DB::table('ventas')->count();
        $this->line("Ventas registradas: {$ventas}");
        $this->line('Se conservan artículos, precios, costos y usuarios.');
        if (! $this->option('force') && ! $this->confirm('¿Borrar todas las ventas?')) {
            return self::FAILURE;
        }

        $tablas = ['venta_detalles', 'ventas'];
        if ($this->option('historial')) {
            $tablas[] = 'cambios_precio';
        }

        Schema::disableForeignKeyConstraints();
        foreach ($tablas as $t) {
            DB::table($t)->truncate(); // truncate reinicia los folios
        }
        Schema::enableForeignKeyConstraints();

        $this->info("Listo: {$ventas} ventas borradas. El siguiente folio será 000001.");

        return self::SUCCESS;
    }

    private function respaldar(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->warn('Haz un respaldo de tu base MySQL antes de continuar.');

            return;
        }
        $archivo = DB::connection()->getDatabaseName();
        if (is_file($archivo)) {
            $copia = dirname($archivo).'/respaldo_'.now()->format('Ymd_His').'.sqlite';
            copy($archivo, $copia);
            $this->line('Respaldo guardado en: '.$copia);
        }
    }
}
