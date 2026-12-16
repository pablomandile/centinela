<?php

use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;

/*
 * Las tareas programadas corren en el mismo proceso (`Schedule::call`): en el
 * hosting compartido, lanzar otro PHP con `Schedule::command` falla cada tanto por
 * el límite de procesos, y la tarea no llega a arrancar.
 */

it('ninguna tarea programada lanza otro proceso y todas conservan su horario', function () {
    $tareas = collect(app(Schedule::class)->events());

    expect($tareas->mapWithKeys(fn (Event $t): array => [(string) $t->description => $t->expression])->all())->toEqual([
        'centinela:chequear' => '*/5 * * * *',
        'centinela:podar' => '10 4 * * 1',
    ]);

    foreach ($tareas as $tarea) {
        expect($tarea)->toBeInstanceOf(CallbackEvent::class);
    }
});

it('marca la tarea como fallida solo si el comando falla', function (int $resultado) {
    Artisan::shouldReceive('call')->once()->with('centinela:chequear')->andReturn($resultado);

    $tarea = collect(app(Schedule::class)->events())->firstOrFail(fn (Event $t): bool => $t->description === 'centinela:chequear');
    $tarea->run(app());

    expect($tarea->exitCode)->toBe($resultado);
})->with([0, 1]);
