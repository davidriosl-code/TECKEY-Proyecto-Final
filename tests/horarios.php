<?php
// Ejecutar: php tests/horarios.php
require __DIR__ . '/../app/models/Periods.php';
require __DIR__ . '/../app/models/Schedule.php';
require __DIR__ . '/../app/models/Cycle.php';

function verificar($ok, $mensaje) {
    if (!$ok) throw new RuntimeException($mensaje);
}

// Base de datos simulada para comprobar la lógica sin datos de producción.
class Database {
    public static $lunes = '2026-08-10';
    public static function q($sql, $params = []) {
        if (strpos($sql, 'first_monday') === false) {
            throw new RuntimeException('Consulta inesperada en la prueba');
        }
        return new class {
            public function fetchColumn() { return Database::$lunes; }
        };
    }
}

verificar(Periods::range(1, 2) === ['06:20', '08:00'], 'Rango de dos bloques');
verificar(Periods::aligned('07:10:00', '08:50:00'), 'Horario válido');
verificar(!Periods::aligned('07:15', '08:00'), 'Inicio fuera de bloque');
verificar(!Periods::aligned('08:00', '07:10'), 'Horario invertido');
verificar(Periods::index('23:00') === 20, 'Último límite del día');
verificar(Cycle::week('2026-08-10') === 'impar', 'Primera semana');
verificar(Cycle::week('2026-08-17') === 'par', 'Segunda semana');
verificar(Cycle::week('2026-08-24') === 'impar', 'Tercera semana');
Database::$lunes = null;
verificar(Cycle::week('2026-08-24') === null, 'Ciclo no configurado');

$datos = ['classroom_id'=>1, 'professor_id'=>1, 'dow'=>1,
          'week_type'=>'ambas', 'start_time'=>'07:10', 'end_time'=>'08:00', 'course'=>''];
verificar(Schedule::save($datos)['ok'] === false, 'Curso obligatorio');
$datos['course'] = 'Curso de prueba';
$datos['start_time'] = '07:15';
verificar(Schedule::save($datos)['ok'] === false, 'Bloque no permitido');
$datos['dow'] = 8;
verificar(Schedule::save($datos)['ok'] === false, 'Día no permitido');
echo "12 comprobaciones de horarios correctas\n";
