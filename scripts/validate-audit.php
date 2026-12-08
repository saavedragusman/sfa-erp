<?php

declare(strict_types=1);

/**
 * Manual validation of the audit log (steps 14 to 16 of the staff-rbac checklist).
 *
 *   ./vendor/bin/sail php scripts/validate-audit.php
 *
 * 14. staff.created / staff.updated rows exist with actor, ip and before/after values.
 * 15. No audit row stores passwords, tokens, secrets or password hashes.
 * 16. UPDATE, DELETE and TRUNCATE on audit_logs are rejected by the database.
 *
 * Steps 14 and 15 only read. Step 16 runs inside a transaction that is always rolled back,
 * on a probe row it inserts itself, so no audit data is changed or lost.
 * Exit code: 0 when every check passes, 1 otherwise.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if ($app->isProduction()) {
    fwrite(STDERR, "Este script no se ejecuta en producción.\n");
    exit(2);
}

$failures = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $failures;

    if (! $ok) {
        $failures++;
    }

    echo sprintf("  [%s] %s%s\n", $ok ? 'OK' : 'FALLA', $label, $detail === '' ? '' : " — {$detail}");
}

function section(string $title): void
{
    echo "\n=== {$title} ===\n";
}

/**
 * @return array<string, mixed>|null
 */
function decode(mixed $json): ?array
{
    if ($json === null) {
        return null;
    }

    $decoded = json_decode((string) $json, true);

    return is_array($decoded) ? $decoded : null;
}

/**
 * Lowercased keys of an array, at any depth.
 *
 * @param  array<array-key, mixed>  $values
 * @return list<string>
 */
function allKeys(array $values): array
{
    $keys = [];

    foreach ($values as $key => $value) {
        if (is_string($key)) {
            $keys[] = strtolower($key);
        }

        if (is_array($value)) {
            $keys = [...$keys, ...allKeys($value)];
        }
    }

    return $keys;
}

function isForbiddenKey(string $key): bool
{
    return in_array($key, ['password', 'password_confirmation', 'remember_token', 'token', 'secret', 'api_key', 'hash'], true)
        || str_ends_with($key, '_hash');
}

echo 'Entorno: '.$app->environment().' | BD: '.DB::connection()->getDatabaseName()."\n";

// ---------------------------------------------------------------- 14
section('14. Filas de auditoría de personal');

$rows = DB::table('audit_logs')->whereIn('action', ['staff.created', 'staff.updated'])->orderBy('id')->get();

check('existen filas staff.created o staff.updated', $rows->isNotEmpty(), $rows->isEmpty() ? 'crea o edita personal en /vet/staff (pasos 8 y 10) y vuelve a correr' : $rows->count().' filas');

$actors = DB::table('users')->whereIn('id', $rows->pluck('actor_id')->filter()->all())->pluck('name', 'id');

foreach ($rows as $row) {
    $before = decode($row->before);
    $after = decode($row->after);
    $actor = $row->actor_id === null ? 'sistema (consola)' : ($actors[$row->actor_id] ?? "usuario #{$row->actor_id}");

    echo sprintf("  #%d %s | actor: %s | usuario afectado: #%d | ip: %s | %s\n", $row->id, $row->action, $actor, $row->entity_id, $row->ip ?? 'sin ip', $row->created_at);

    $shape = ['name', 'email', 'roles'];
    $afterOk = $after !== null && array_diff($shape, array_keys($after)) === [];

    if ($row->action === 'staff.created') {
        check("#{$row->id} creación: antes vacío y después con nombre, correo y roles", $before === null && $afterOk);
    } else {
        $beforeOk = $before !== null && array_diff($shape, array_keys($before)) === [];
        check("#{$row->id} edición: antes y después con nombre, correo y roles", $beforeOk && $afterOk);
    }

    // A null actor is only legitimate for the admin created from the console (app:create-admin).
    if ($row->actor_id === null) {
        check("#{$row->id} sin actor solo si es el admin creado por consola", $row->action === 'staff.created' && ($after['roles'] ?? null) === ['admin']);
    }
}

// ---------------------------------------------------------------- 15
section('15. Sin contraseñas, tokens ni secretos');

$all = DB::table('audit_logs')->get();
$leaks = [];

foreach ($all as $row) {
    $payload = [decode($row->before) ?? [], decode($row->after) ?? []];

    foreach ($payload as $values) {
        foreach (allKeys($values) as $key) {
            if (isForbiddenKey($key)) {
                $leaks[] = "#{$row->id} guarda la clave «{$key}»";
            }
        }
    }

    if (preg_match('/\$2[aby]\$|\$argon2/i', json_encode($payload, JSON_THROW_ON_ERROR)) === 1) {
        $leaks[] = "#{$row->id} contiene un hash de contraseña";
    }
}

check('ninguna fila guarda claves prohibidas ni hashes', $leaks === [], $leaks === [] ? $all->count().' filas revisadas' : implode('; ', $leaks));

// ---------------------------------------------------------------- 16
section('16. audit_logs solo admite inserciones');

$triggers = collect(DB::select("SELECT tgname FROM pg_trigger WHERE tgrelid = 'audit_logs'::regclass AND NOT tgisinternal"))->pluck('tgname')->all();

check('existe el trigger contra UPDATE y DELETE', in_array('audit_logs_append_only', $triggers, true));
check('existe el trigger contra TRUNCATE', in_array('audit_logs_no_truncate', $triggers, true));

$before = DB::table('audit_logs')->count();

DB::beginTransaction();

try {
    $probeId = DB::table('audit_logs')->insertGetId([
        'action' => 'validation.probe',
        'entity_type' => 'probe',
        'entity_id' => 0,
    ]);

    $mustReject = function (string $label, Closure $statement): void {
        try {
            // A nested transaction is a savepoint, so a rejected statement does not poison the outer one.
            DB::transaction($statement);
            check($label, false, 'la base de datos la aceptó');
        } catch (QueryException $e) {
            check($label, str_contains($e->getMessage(), 'append-only'), 'rechazada');
        }
    };

    $mustReject('UPDATE es rechazado', fn () => DB::table('audit_logs')->where('id', $probeId)->update(['action' => 'tampered']));
    $mustReject('DELETE es rechazado', fn () => DB::table('audit_logs')->where('id', $probeId)->delete());
    $mustReject('TRUNCATE es rechazado', fn () => DB::unprepared('TRUNCATE TABLE audit_logs'));
} finally {
    DB::rollBack();
}

check('la prueba no dejó rastro (la transacción se revirtió)', DB::table('audit_logs')->count() === $before, "{$before} filas antes y después");

// ---------------------------------------------------------------- summary
echo "\n".($failures === 0 ? "Todo correcto.\n" : "{$failures} comprobaciones fallaron.\n");

exit($failures === 0 ? 0 : 1);
