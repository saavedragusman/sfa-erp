<?php

declare(strict_types=1);

use App\Actions\Settings\UpdateClinicalSettingsAction;
use App\DTOs\Settings\ClinicalSettingsData;
use App\Enums\RoleName;
use App\Models\AuditLog;
use App\Settings\ClinicalSettings;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/StaffTestHelpers.php';

beforeEach(fn () => seedRoles());

it('BR-04 seeds clinical settings with doctor_patient_isolation disabled by default', function () {
    expect(app(ClinicalSettings::class)->doctor_patient_isolation)->toBeFalse();
});

it('BR-62 forbids updating clinical settings without settings.manage', function (RoleName $role) {
    $actor = userWithRole($role);

    expect(fn () => app(UpdateClinicalSettingsAction::class)->execute($actor, new ClinicalSettingsData(true)))
        ->toThrow(AuthorizationException::class);

    expect(app(ClinicalSettings::class)->doctor_patient_isolation)->toBeFalse()
        ->and(AuditLog::query()->where('entity_type', 'clinical_settings')->count())->toBe(0);
})->with([RoleName::Manager, RoleName::Reception, RoleName::Doctor, RoleName::Owner]);

it('BR-62 updates doctor_patient_isolation and audits clinical_settings with before and after values', function () {
    $admin = userWithRole(RoleName::Admin);

    $updated = app(UpdateClinicalSettingsAction::class)->execute($admin, new ClinicalSettingsData(true));

    expect($updated->doctor_patient_isolation)->toBeTrue()
        ->and(app(ClinicalSettings::class)->doctor_patient_isolation)->toBeTrue();

    $row = AuditLog::query()
        ->where('action', 'settings.updated')
        ->where('entity_type', 'clinical_settings')
        ->sole();

    expect($row->actor_id)->toBe($admin->getKey())
        ->and($row->entity_id)->toBe(1)
        ->and($row->before['doctor_patient_isolation'])->toBeFalse()
        ->and($row->after['doctor_patient_isolation'])->toBeTrue();
});

it('BR-57 rolls back clinical settings update if audit logging fails', function () {
    $admin = userWithRole(RoleName::Admin);

    DB::unprepared("CREATE FUNCTION test_fail_clinical_settings_audit() RETURNS trigger AS \$\$ BEGIN RAISE EXCEPTION 'clinical audit down'; END; \$\$ LANGUAGE plpgsql");
    DB::unprepared('CREATE TRIGGER test_fail_clinical_settings_audit BEFORE INSERT ON audit_logs FOR EACH ROW EXECUTE FUNCTION test_fail_clinical_settings_audit()');

    expect(fn () => app(UpdateClinicalSettingsAction::class)->execute($admin, new ClinicalSettingsData(true)))
        ->toThrow(QueryException::class, 'clinical audit down');

    expect(app(ClinicalSettings::class)->doctor_patient_isolation)->toBeFalse();
});
