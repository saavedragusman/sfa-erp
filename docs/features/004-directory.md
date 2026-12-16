# 004 · Directorio, desactivación de personal y catálogo base de servicios

Rama: `feat/004-directory` (desde `main` `0bd5174`) · Zonas rojas: permisos, autenticación/sesiones, auditoría y correo post-commit (4R en el cierre de las fases que las tocan) · Estado: **puerta aprobada (2026-12-08) — listo para implementación TDD (fases 1 a 5)**

---

## 1. Spec

Pedido del usuario, literal:

> Vamos a diseñar la feature `004-directory` (arranque de la fase F1 del Roadmap).
>
> **IMPORTANTE — Alcance de esta sesión:**
> Tu único objetivo en esta sesión es explorar el repositorio, verificar el estado real de F0 en `main` y redactar el Feature Document completo en `docs/features/004-directory.md`.
> **NO escribas migraciones, modelos, Actions, vistas ni tests todavía.** Al terminar el documento, detente en la Puerta (`AGENTS.md` §4.3) para mi revisión y aprobación, ya que la implementación TDD la ejecutará otro worker leyendo directamente este archivo.
>
> ### 2. Alcance funcional de `004-directory`
> Cubre las siguientes reglas de `docs/business/BUSINESS_RULES.md`:
> - **BR-06:** Registro de tutores (`RegisterOwnerAction`, `DuplicateOwnerException`, `document_id` normalizado `V-`/`E-`/`J-` + dígitos único, WhatsApp en E.164 obligatorio, `email` `citext` opcional y único cuando existe).
> - **BR-07:** Alta rápida de tutor + mascota en una sola transacción (`RegisterOwnerWithPatientAction`, permisos `owners.create` y `patients.create`).
> - **BR-08:** Creación de usuario `owner` y envío del enlace para definir contraseña **solo después del commit** cuando el tutor tiene email; sin email, el tutor existe igual sin cuenta.
> - **BR-09:** Registro de mascotas (`RegisterPatientAction`, `InvalidMicrochipException`, FK `owner_id` NOT NULL con `restrict`, microchip opcional de 15 dígitos numéricos único, `birthdate <= hoy`).
> - **BR-03 (entrega incremental F1 — mascotas):** Ownership en `PatientPolicy` para que un tutor solo acceda a sus propias mascotas.
> - **BR-61:** Desactivación de personal (`DeactivateStaffMemberAction`, `deactivated_at`, exige `staff.manage` y `staff.manage_admins` si el objetivo es admin, bloquea login y acceso al panel, invalida sesiones activas e impide nuevas asignaciones sin borrar historial ni auditoría).
> - **BR-63 (entrega incremental F1 — servicios):** Catálogo base de `services` (`UpsertServiceAction`, categoría, precio USD >= 0 en `numeric(14,2)` con `brick/math`, duración en minutos > 0, desactivación/SoftDeletes sin romper historial) para que `005-waiting-room` use `service_id` real.
>
> *Fuera de alcance explícito:* Sala de espera (`005-waiting-room`, BR-18 a BR-22, DEC-01 y DEC-19), `doctor_profiles` (F2a), `products` (F3) y `BR-67` (F2b).

Reglas literales de `docs/business/BUSINESS_RULES.md`:

- **BR-03:** Un tutor solo accede a sus propias mascotas (F1), citas (F2) y carnet (F3) (ownership en la Policy).
- **BR-06:** El `document_id` normalizado (`V-/E-/J-` + dígitos) es único. El WhatsApp en E.164 es obligatorio. El email (`citext`) es opcional y único cuando existe.
- **BR-07:** Quien tenga `owners.create` y `patients.create` (sembrados en `reception`, `manager` y `admin`) registra tutor y mascota en una sola transacción.
- **BR-08:** Si el tutor tiene email, se crea su usuario `owner` y se envía el link para definir contraseña (expira en ⚙horas) **solo después del commit**. Sin email, el tutor existe igual pero sin cuenta.
- **BR-09:** Cada mascota pertenece a un solo tutor (FK `NOT NULL`, `restrict`). El microchip, si existe, tiene 15 dígitos y es único. `birthdate ≤ hoy`.
- **BR-57 (parcial — personal):** Las acciones sensibles auditan, en la misma transacción, al actor, la IP y los valores antes/después (incluye cambiar personal).
- **BR-61:** Desactivar personal exige `staff.manage` (y `staff.manage_admins` si es `admin`). Un usuario desactivado no puede iniciar sesión, pierde sus sesiones activas y no puede asignarse a nuevas citas ni entradas de sala, pero conserva su historial clínico y de auditoría.
- **BR-63 (parcial — servicios):** El catálogo de servicios y productos exige `catalog.manage` (`admin` y `manager`), `price_usd ≥ 0` y `duration_minutes > 0` para servicios. Un médico solo puede habilitarse para servicios clínicos si tiene `doctor_profile` activo *(habilitación médica en F2a)*.

---

## 2. Alcance

### Dentro de alcance
- **BR-06:** Tabla `owners`, normalización de `document_id` y WhatsApp E.164, unicidad case-insensitive de `email` (`citext`), `RegisterOwnerAction`, `UpdateOwnerAction`, `DuplicateOwnerException`.
- **BR-07:** Alta rápida atómica de tutor + mascota (`RegisterOwnerWithPatientAction`), permisos `owners.create` y `patients.create` sembrados en `reception`, `manager` y `admin`, y acción rápida en Filament 5.
- **BR-08:** Creación automática de cuenta `User` con rol `owner` cuando hay email y envío de `SetOwnerPasswordNotification` **exclusivamente después del commit** (`DB::afterCommit` + `ShouldQueue` + `$this->afterCommit()`).
- **BR-09:** Tabla `patients`, FK `owner_id NOT NULL RESTRICT`, microchip opcional de 15 dígitos numéricos único, `birthdate <= hoy`, `RegisterPatientAction`, `UpdatePatientAction`, `InvalidMicrochipException` y `DuplicateMicrochipException`.
- **BR-03 (entrega incremental F1 — mascotas):** Ownership de mascotas en `PatientPolicy` y consulta `Queries\Portal\OwnerPatientsQuery`.
- **BR-61 + BR-57:** Columna `users.deactivated_at`, `DeactivateStaffMemberAction` con auditoría transaccional `staff.deactivated`, bloqueo en login/panel (`ActiveEloquentUserProvider` + `User::canAccessPanel`), invalidación de sesiones y tokens, `Queries\Settings\ActiveStaffQuery` y acción en `StaffResource`.
- **BR-63 (entrega incremental F1 — servicios):** Tabla `services` con `SoftDeletes`, `ServiceCategory`, permiso `catalog.manage` (`admin` y `manager`), `UpsertServiceAction` (con `brick/math`), `DeactivateServiceAction`, `RestoreServiceAction`, `Queries\Catalog\ActiveServicesQuery` y `ServiceResource`.

### Fuera de alcance explícito
- **Sala de espera (`005-waiting-room`):** BR-18 a BR-23, DEC-01 y DEC-19.
- **Aislamiento de cartera médica (`BR-04`):** requiere `ClinicalSettings` y tablas de sala/agenda/consulta; inicia en `005-waiting-room` / F2a.
- **Agenda y perfiles médicos (`doctor_profiles`):** F2a (incluye la cláusula de BR-63 sobre habilitar médicos para servicios clínicos).
- **Portal Inertia/Vue y alta pública (`BR-67`, `DEC-15`):** F2b.
- **Catálogo de productos (`products` de `BR-63`) y alergias (`DEC-22`):** F3 / F4.
- **Importación masiva desde Excel (`BR-69`):** F8.
- **Correcciones a brechas detectadas en F0 (`BR-62` / `ClinicSettings`):** documentadas en §3 para decisión aparte; no se mezclan con `004-directory`.

---

## 3. Decisiones

### 3.1 Decisiones resueltas (2026-12-08)

```text
[DEC-PENDIENTE] BR-08 (URL de destino del enlace para definir contraseña del tutor en F1)
Contexto: BR-08 exige enviar el link para definir contraseña al crear un tutor con email.
          En F0 quedó confirmado que `owner` no puede entrar al panel `/vet` (`User::canAccessPanel`),
          y el Portal Inertia/Vue del tutor recién se construye en F2b.
Duda: ¿A qué pantalla apunta el enlace del correo de BR-08 durante F1?
Opciones:
  A) Ruta pública mínima en Laravel/Blade (`GET/POST /cuenta/definir-contrasena/{token}`,
     nombre `owner.password.reset`) usando el broker de contraseñas y `PasswordPolicy` (`MIN_LENGTH = 8`),
     que guarda la contraseña y muestra confirmación en español sin iniciar sesión en `/vet`.
     En F2b el portal reutiliza o reemplaza esa ruta sin cambiar `SetOwnerPasswordNotification`.
  B) Generar una URL reservada sin pantalla operativa en F1 o diferir el envío del correo hasta F2b
     (deja BR-08 incompleto o roto si se hace clic en el correo durante F1).
Recomendación técnica: A.
Resuelta: A, 2026-12-08.
```

```text
[DEC-PENDIENTE] BR-08 (Expiración en ⚙horas del enlace para definir contraseña del tutor)
Contexto: BR-08 indica "(expira en ⚙horas)". En F0, `ClinicSettings` no tiene ese campo
          y `NotificationSettings` aún no existe; BR-59 usa `config('auth.passwords.users.expire')` (60 min).
Duda: ¿De dónde sale el plazo de expiración del enlace de BR-08 en F1?
Opciones:
  A) Usar un broker dedicado `owners` en `config/auth.php` con `expire = 1440` (24 horas) en F1
     y migrarlo a `NotificationSettings` cuando esa clase se cree.
  B) Agregar `owner_password_link_expire_hours` (int, default 24, rango 1..168) en `ClinicSettings`
     desde F1 y sincronizarlo con el broker `owners`.
Recomendación técnica: A.
Resuelta: A, 2026-12-08.
```

```text
[DEC-PENDIENTE] BR-06 / BR-07 / BR-09 (Matriz de permisos de lectura y edición del Directorio)
Contexto: BR-07 fija `owners.create` y `patients.create` en `reception`, `manager` y `admin`.
          Ninguna BR fija explícitamente qué roles reciben lectura (`*.view`) y edición (`*.update`)
          de tutores y mascotas, ni si `doctor` solo consulta o también edita mascotas.
Duda: ¿Qué permisos del Directorio se siembran en `reception` y `doctor`?
Opciones:
  A) `admin`, `manager` y `reception`: `owners.view`, `owners.create`, `owners.update`,
     `patients.view`, `patients.create`, `patients.update`.
     `doctor`: solo `owners.view` y `patients.view` (lectura de ficha; en F3 escribe en clínica).
  B) Igual que A, pero `doctor` también recibe `patients.update` (para cargar microchip o corregir
     datos de la mascota durante la consulta).
Recomendación técnica: A.
Resuelta: A, 2026-12-08.
```

```text
[DEC-PENDIENTE] BR-61 (Auto-desactivación, último admin activo y reactivación de personal)
Contexto: BR-61 define `DeactivateStaffMemberAction`, pero no especifica si un administrador puede
          desactivarse a sí mismo o al último `admin` activo, ni si existe reactivación en F1.
Duda: ¿Cómo proteger contra lockout y si se incluye reactivación en `004-directory`?
Opciones:
  A) Impedir auto-desactivación e impedir desactivar al último `admin` activo
     (`CannotDeactivateStaffException`, `RULE = 'BR-61'`). Sin acción de reactivación en F1
     (solo desactivación, tal como pide BR-61).
  B) Igual que A, pero incluir además `ReactivateStaffMemberAction` auditada (`staff.reactivated`)
     en `004-directory` para revertir errores operativos desde la UI.
Recomendación técnica: A.
Resuelta: A, 2026-12-08.
```

```text
[DEC-PENDIENTE] BR-63 / BR-19 (Categorías del catálogo base de servicios en F1)
Contexto: BR-19 distingue servicios clínicos (asignan médico) y peluquería (asignan peluquero).
          BR-63 indica que solo servicios clínicos exigirán `doctor_profile` en F2a.
Duda: ¿Qué casos tiene el enum `ServiceCategory` en F1?
Opciones:
  A) `clinical` (Clínico), `grooming` (Peluquería) y `other` (Otro), con método `isClinical(): bool`.
  B) Solo `clinical` y `grooming`.
Recomendación técnica: A.
Resuelta: A, 2026-12-08.
```

```text
[DEC-PENDIENTE] BR-09 / DEC-22 (Campos diferidos en `patients`: alergias y fecha de microchip)
Contexto: `DESIGN.md` §8 marca alergias (`DEC-22`) como pendiente de F3 sin BR aún.
          `BR-31` (F6 INSAI) usará `implanted_at` del microchip.
Duda: ¿Se omiten ambos campos en la migración inicial de `patients` en F1?
Opciones:
  A) Omitir `allergies` (espera `DEC-22` en F3) y omitir `microchip_implanted_at` (espera F6).
  B) Omitir `allergies` (espera `DEC-22` en F3), pero incluir `microchip_implanted_at` (`date NULL`,
     `CHECK <= CURRENT_DATE`) desde F1 para que la clínica capture el dato al registrar el chip.
Recomendación técnica: A.
Resuelta: A, 2026-12-08.
```

### 3.2 Hallazgos verificados en F0 (`main`) — fuera del alcance de `004-directory`

Al auditar `main` antes de redactar este diseño se detectaron dos cabos sueltos de F0 que **no** se modifican dentro de `004-directory` para no mezclar fases (los cambios previos de `main` ya quedaron commiteados en `5cbdd2e`, `1eb9b17` y `0bd5174`):

1. **Contradicción `BR-62` vs código/tests de F0 (`settings.manage`):** `docs/business/BUSINESS_RULES.md` establece que `settings.manage` se siembra en `admin` y `manager`, pero `database/seeders/RolesAndPermissionsSeeder.php`, `tests/Feature/Settings/ClinicSettingsTest.php` y `tests/Feature/Settings/FinancePermissionsTest.php` otorgan `settings.manage` **solo a `admin`**. Conviene resolverlo en un PR corto `fix/f0-clinic-settings` aparte (o ajustar `BUSINESS_RULES.md`).
2. **`ClinicSettings` y paleta de `DESIGN.md` §2.1:** F0 solo guarda `primary_color` (default `#f59e0b`, distinto de `#4A749C`) sin los tokens restantes ni la validación de contraste 4,5:1 de `DESIGN.md` §2.1. Queda fuera de `004-directory`.

### 3.3 Asunciones técnicas (sin decisión de negocio pendiente)
- **Normalización de `email`:** `RegisterOwnerAction` y `UpdateOwnerAction` aplican `mb_strtolower(trim($email))` (o `null` si queda vacío). Además `owners.email` usa `citext` para que PostgreSQL garantice unicidad case-insensitive incluso ante escrituras directas.
- **Colisión de correo entre `owners` y `users` (DEC-10):** si un tutor se registra con un correo que ya pertenece a un miembro del personal en `users`, la violación `23505` en `users_email_unique` (o verificación previa case-insensitive `lower(email)`) revierte toda la transacción y lanza `DuplicateOwnerException::forEmail($email)` sin crear `owner` ni despachar correo.
- **Edición de `Owner` y cuenta vinculada (`UpdateOwnerAction`):**
  - Si el tutor no tenía email (`user_id === null`) y al editar se le agrega email, se crea su `User` `owner` y se despacha `SetOwnerPasswordNotification` tras el commit (consistente con BR-08).
  - Si ya tenía cuenta (`user_id !== null`) y cambia su email, se actualiza `users.email` en la misma transacción sin reenviar enlace (mismo criterio que BR-59).
  - Si ya tenía cuenta (`user_id !== null`) no se permite vaciar el email (`ValidationException` / `CannotRemoveOwnerEmailException` o regla de dominio explícita), porque `users.email` es `NOT NULL`.
- **Re-desactivación de personal (`BR-61`):** intentar desactivar a un usuario que ya tiene `deactivated_at !== null` lanza `CannotDeactivateStaffException::alreadyDeactivated()` para no sobrescribir la fecha original ni duplicar registros de auditoría.
- **Compatibilidad con tests de F0 (`RolesAndPermissionsSeederTest`):** `tests/Feature/Settings/RolesAndPermissionsSeederTest.php` actualmente afirma `expect(permissionsOf($role))->toBe([])` en el test `BR-01 grants no staff permission to reception, doctor or owner`. Al sembrar permisos de Directorio en `reception` y `doctor`, ese test se ajusta para afirmar que ninguno de esos roles recibe permisos de **personal** (`staff.manage`, `staff.manage_admins`), preservando exactamente el invariante de BR-01 (patrón ya usado en `FinancePermissionsTest.php`).
- **Zona horaria de `birthdate <= hoy` (BR-09):** `RegisterPatientAction` y `UpdatePatientAction` validan contra `CarbonImmutable::today($clinicSettings->timezone)` (`America/Caracas`). En PostgreSQL, el `CHECK (birthdate IS NULL OR birthdate <= CURRENT_DATE)` sirve como guardián en UTC; los tests RED de constraint SQL usan `CURRENT_DATE + INTERVAL '2 days'` para no depender de la franja horaria 20:00–23:59 VET.

---

## 4. Diseño técnico

### 4.1 Esquema PostgreSQL 18

Todas las migraciones son nuevas (nunca se editan migraciones ya aplicadas en `main`, `CONSTITUTION.md` §6), declaran `declare(strict_types=1);`, usan `timestampsTz()` / `softDeletesTz()` y tienen `down()` reversible.

#### Migración 1 · `xxxx_add_deactivated_at_to_users_table.php` (`BR-61`)
- `users.deactivated_at`: `timestamptz NULL` (via `$table->timestampTz('deactivated_at')->nullable()->after('remember_token')`).
- Índice parcial: `CREATE INDEX users_active_idx ON users (id) WHERE deactivated_at IS NULL`.
- `down()`: elimina índice y columna `deactivated_at`.

#### Migración 2 · `xxxx_create_owners_table.php` (`BR-06`, `BR-08`)
| Columna | Tipo PostgreSQL | Nulabilidad / Default | Restricción / Índice |
|---|---|---|---|
| `id` | `bigint` identity | `NOT NULL` | PK |
| `user_id` | `bigint` | `NULL` | FK `owners_user_id_foreign` → `users(id)` `ON DELETE RESTRICT` · `UNIQUE` (`owners_user_id_unique`) |
| `document_id` | `varchar(20)` | `NOT NULL` | `UNIQUE` (`owners_document_id_unique`) · `CHECK (document_id ~ '^[VEJ]-[0-9]+$')` (`owners_document_id_format_check`) |
| `full_name` | `varchar(150)` | `NOT NULL` | `CHECK (btrim(full_name) <> '')` (`owners_full_name_not_blank_check`) |
| `whatsapp` | `varchar(20)` | `NOT NULL` | `CHECK (whatsapp ~ '^\+[1-9][0-9]{7,14}$')` (`owners_whatsapp_e164_check`) |
| `email` | `citext` | `NULL` | Índice único parcial `owners_email_unique ON owners (email) WHERE email IS NOT NULL` |
| `address` | `text` | `NULL` | — |
| `notes` | `text` | `NULL` | — |
| `created_at`, `updated_at` | `timestamptz` | `NULL` | — |

Índices de búsqueda adicionales (aprovechando `pg_trgm` ya habilitado en F0):
- `CREATE INDEX owners_full_name_trgm_idx ON owners USING gin (full_name gin_trgm_ops)`

#### Migración 3 · `xxxx_create_patients_table.php` (`BR-09`, `BR-03`)
| Columna | Tipo PostgreSQL | Nulabilidad / Default | Restricción / Índice |
|---|---|---|---|
| `id` | `bigint` identity | `NOT NULL` | PK |
| `owner_id` | `bigint` | `NOT NULL` | FK `patients_owner_id_foreign` → `owners(id)` `ON DELETE RESTRICT` · índice `patients_owner_id_idx` |
| `name` | `varchar(120)` | `NOT NULL` | `CHECK (btrim(name) <> '')` (`patients_name_not_blank_check`) |
| `species` | `varchar(32)` | `NOT NULL` | `CHECK (species IN ('dog', 'cat', 'bird', 'exotic', 'other'))` (`patients_species_check`) |
| `breed` | `varchar(120)` | `NULL` | — |
| `sex` | `varchar(16)` | `NOT NULL` default `'unknown'` | `CHECK (sex IN ('male', 'female', 'unknown'))` (`patients_sex_check`) |
| `birthdate` | `date` | `NULL` | `CHECK (birthdate IS NULL OR birthdate <= CURRENT_DATE)` (`patients_birthdate_not_future_check`) |
| `color` | `varchar(80)` | `NULL` | — |
| `microchip` | `varchar(15)` | `NULL` | `CHECK (microchip IS NULL OR microchip ~ '^[0-9]{15}$')` (`patients_microchip_format_check`) · índice único parcial `patients_microchip_unique ON patients (microchip) WHERE microchip IS NOT NULL` |
| `notes` | `text` | `NULL` | — |
| `created_at`, `updated_at` | `timestamptz` | `NULL` | — |

Índice de búsqueda adicional:
- `CREATE INDEX patients_name_trgm_idx ON patients USING gin (name gin_trgm_ops)`

#### Migración 4 · `xxxx_create_services_table.php` (`BR-63`)
| Columna | Tipo PostgreSQL | Nulabilidad / Default | Restricción / Índice |
|---|---|---|---|
| `id` | `bigint` identity | `NOT NULL` | PK |
| `name` | `varchar(150)` | `NOT NULL` | `CHECK (btrim(name) <> '')` (`services_name_not_blank_check`) · índice único parcial `services_name_active_unique ON services (lower(name)) WHERE deleted_at IS NULL` |
| `category` | `varchar(32)` | `NOT NULL` | `CHECK (category IN ('clinical', 'grooming', 'other'))` (`services_category_check`) |
| `price_usd` | `numeric(14,2)` | `NOT NULL` | `CHECK (price_usd >= 0)` (`services_price_usd_non_negative_check`) |
| `duration_minutes` | `integer` | `NOT NULL` | `CHECK (duration_minutes > 0)` (`services_duration_minutes_positive_check`) |
| `description` | `text` | `NULL` | — |
| `deleted_at` | `timestamptz` | `NULL` | `SoftDeletes` (`CONSTITUTION.md` §6) |
| `created_at`, `updated_at` | `timestamptz` | `NULL` | — |

Índice adicional:
- `CREATE INDEX services_active_category_idx ON services (category, name) WHERE deleted_at IS NULL`

#### Mapa obligatorio de constraints PostgreSQL → SQLSTATE para tests RED (`AGENTS.md` §6)
| Tabla | Constraint / Índice | Condición violada | SQLSTATE exacto |
|---|---|---|---|
| `owners` | `owners_document_id_unique` | `document_id` repetido | `23505` |
| `owners` | `owners_email_unique` | `email` repetido (incluyendo distinto casing, `citext`) | `23505` |
| `owners` | `owners_user_id_unique` | mismo `user_id` asignado a dos tutores | `23505` |
| `owners` | `owners_document_id_format_check` | formato distinto a `V-`/`E-`/`J-` + dígitos | `23514` |
| `owners` | `owners_whatsapp_e164_check` | WhatsApp fuera de E.164 | `23514` |
| `owners` | `owners_full_name_not_blank_check` | `full_name` vacío o solo espacios | `23514` |
| `owners` | `owners_user_id_foreign` | borrar el `user` vinculado (`ON DELETE RESTRICT`) | `23001` |
| `owners` | `owners_user_id_foreign` | `user_id` inexistente | `23503` |
| `patients` | `owner_id NOT NULL` | insertar paciente sin `owner_id` | `23502` |
| `patients` | `patients_owner_id_foreign` | `owner_id` inexistente | `23503` |
| `patients` | `patients_owner_id_foreign` | borrar un `owner` con mascotas (`ON DELETE RESTRICT`) | `23001` |
| `patients` | `patients_microchip_unique` | microchip duplicado (no nulo) | `23505` |
| `patients` | `patients_microchip_format_check` | microchip que no tiene 15 dígitos numéricos | `23514` |
| `patients` | `patients_birthdate_not_future_check` | `birthdate > CURRENT_DATE` | `23514` |
| `patients` | `patients_species_check` / `patients_sex_check` | valor fuera del Enum | `23514` |
| `services` | `services_name_active_unique` | dos servicios activos con mismo nombre (case-insensitive) | `23505` |
| `services` | `services_price_usd_non_negative_check` | `price_usd < 0` | `23514` |
| `services` | `services_duration_minutes_positive_check` | `duration_minutes <= 0` | `23514` |
| `services` | `services_category_check` | categoría fuera de `ServiceCategory` | `23514` |

---

### 4.2 Contratos PHP 8.5 / Laravel 13

#### Enums (`app/Enums/`)
1. `App\Enums\Permission` (se agregan al catálogo único existente):
   - `OwnersView = 'owners.view'`
   - `OwnersCreate = 'owners.create'`
   - `OwnersUpdate = 'owners.update'`
   - `PatientsView = 'patients.view'`
   - `PatientsCreate = 'patients.create'`
   - `PatientsUpdate = 'patients.update'`
   - `CatalogManage = 'catalog.manage'`
2. Matriz confirmada en `Database\Seeders\RolesAndPermissionsSeeder`:

| Permiso | `admin` | `manager` | `reception` | `doctor` | `owner` |
|---|:---:|:---:|:---:|:---:|:---:|
| *(Permisos existentes de F0)* | sin cambios | sin cambios | — | — | — |
| `owners.view` | Sí | Sí | Sí | Sí | — |
| `owners.create` | Sí | Sí | Sí | — | — |
| `owners.update` | Sí | Sí | Sí | — | — |
| `patients.view` | Sí | Sí | Sí | Sí | — |
| `patients.create` | Sí | Sí | Sí | — | — |
| `patients.update` | Sí | Sí | Sí | — | — |
| `catalog.manage` | Sí | Sí | — | — | — |

3. `App\Enums\PatientSpecies` (`string`): `Dog = 'dog'`, `Cat = 'cat'`, `Bird = 'bird'`, `Exotic = 'exotic'`, `Other = 'other'` + `label(): string` (`Perro`, `Gato`, `Ave`, `Exótico`, `Otro`) + `options(): array<string, string>`.
4. `App\Enums\PatientSex` (`string`): `Male = 'male'`, `Female = 'female'`, `Unknown = 'unknown'` + `label(): string` (`Macho`, `Hembra`, `Desconocido`) + `options(): array<string, string>`.
5. `App\Enums\ServiceCategory` (`string`): `Clinical = 'clinical'`, `Grooming = 'grooming'`, `Other = 'other'` + `label(): string` (`Clínico`, `Peluquería`, `Otro`) + `isClinical(): bool` + `options(): array<string, string>`.

#### Models (`app/Models/`)
- `App\Models\User`:
  - `casts()`: agrega `'deactivated_at' => 'datetime'`.
  - `isActive(): bool` → `return $this->deactivated_at === null;`.
  - `scopeActive(Builder $query): Builder` → `return $query->whereNull('deactivated_at');`.
  - `owner(): HasOne<Owner, $this>`.
  - `canAccessPanel(Panel $panel): bool`: exige `$panel->getId() === VetPanelProvider::ID && $this->isActive() && $this->roles->whereIn('name', RoleName::staffValues())->isNotEmpty()`.
- `App\Models\Owner`:
  - `#[Fillable(['user_id', 'document_id', 'full_name', 'whatsapp', 'email', 'address', 'notes'])]`.
  - `user(): BelongsTo<User, $this>`, `patients(): HasMany<Patient, $this>`.
- `App\Models\Patient`:
  - `#[Fillable(['owner_id', 'name', 'species', 'breed', 'sex', 'birthdate', 'color', 'microchip', 'notes'])]`.
  - `casts()`: `'species' => PatientSpecies::class`, `'sex' => PatientSex::class`, `'birthdate' => 'immutable_date'`.
  - `owner(): BelongsTo<Owner, $this>`.
- `App\Models\Service`:
  - `use SoftDeletes;`
  - `#[Fillable(['name', 'category', 'price_usd', 'duration_minutes', 'description'])]`.
  - `casts()`: `'category' => ServiceCategory::class`, `'price_usd' => 'string'` *(nunca `float`)*, `'duration_minutes' => 'integer'`.

#### Support (`app/Support/`)
- `App\Support\Directory\VenezuelanDocumentNormalizer`:
  - `normalize(string $raw): string`: elimina espacios y puntos, convierte prefijo a mayúscula, exige `V`, `E` o `J` seguido de dígitos (p. ej. `v-12.345.678` → `V-12345678`, `j-12345678-9` → `J-123456789`); si no cumple, lanza `InvalidDocumentIdException`.
  - `format(string $normalized): string`: formatea para UI según `DESIGN.md` §6 (`V-12.345.678`).
- `App\Support\Directory\WhatsAppNumberNormalizer`:
  - `normalize(string $raw): string`: elimina espacios, guiones y paréntesis; valida `/^\+[1-9][0-9]{7,14}$/`; si falla, lanza `InvalidWhatsAppNumberException`.
- `App\Support\Directory\MicrochipNormalizer`:
  - `normalize(?string $raw): ?string`: devuelve `null` si está vacío; elimina espacios y guiones; exige `/^[0-9]{15}$/` o lanza `InvalidMicrochipException`.
  - `format(?string $microchip): ?string`: grupos de 3 (`941 000 012 345 678`, `DESIGN.md` §6).
- `App\Support\Auth\ActiveEloquentUserProvider` (extiende `Illuminate\Auth\EloquentUserProvider`):
  - Registrado vía `Auth::provider('active-eloquent', ...)` en `AppServiceProvider::boot()` y configurado en `config/auth.php` (`providers.users.driver = 'active-eloquent'`).
  - Sobrescribe `validateCredentials(Authenticatable $user, array $credentials): bool` para devolver `false` si `$user instanceof User && ! $user->isActive()` (bloquea tanto el login de Filament como cualquier `Auth::attempt()` directo).
- `App\Support\Audit\AuditActionLabel`:
  - Agrega `'staff.deactivated' => 'Personal desactivado'`.

#### DTOs (`app/DTOs/`, todos `final readonly`)
- `App\DTOs\Directory\OwnerData`:
  - `string $documentId`, `string $fullName`, `string $whatsapp`, `?string $email = null`, `?string $address = null`, `?string $notes = null` + `fromForm(array $data): self`.
- `App\DTOs\Directory\NewPatientData`:
  - `string $name`, `PatientSpecies $species`, `?string $breed = null`, `PatientSex $sex = PatientSex::Unknown`, `?CarbonImmutable $birthdate = null`, `?string $color = null`, `?string $microchip = null`, `?string $notes = null` + `toPatientData(int $ownerId): PatientData` + `fromForm(array $data): self`.
- `App\DTOs\Directory\PatientData`:
  - `int $ownerId` + mismos campos de `NewPatientData` + `fromForm(array $data, int $ownerId): self`.
- `App\DTOs\Directory\OwnerWithPatientData`:
  - `OwnerData $owner`, `NewPatientData $patient` + `fromForm(array $data): self`.
- `App\DTOs\Directory\RegisteredOwnerWithPatient`:
  - `Owner $owner`, `Patient $patient`.
- `App\DTOs\Catalog\ServiceData`:
  - `string $name`, `ServiceCategory $category`, `string $priceUsd`, `int $durationMinutes`, `?string $description = null` + `fromForm(array $data): self`.

#### Exceptions (`app/Exceptions/Domain/`, extienden `DomainException` con `public const RULE`)
| Excepción | `public const RULE` | Constructores estáticos |
|---|---|---|
| `DuplicateOwnerException` | `'BR-06'` | `forDocumentId(string $documentId)`, `forEmail(string $email)` |
| `InvalidDocumentIdException` | `'BR-06'` | `forValue(string $value)` |
| `InvalidWhatsAppNumberException` | `'BR-06'` | `forValue(string $value)` |
| `InvalidMicrochipException` | `'BR-09'` | `forValue(string $value)` |
| `DuplicateMicrochipException` | `'BR-09'` | `forMicrochip(string $microchip)` |
| `InvalidPatientBirthdateException` | `'BR-09'` | `inFuture(string $date)` |
| `CannotDeactivateStaffException` | `'BR-61'` | `selfDeactivation()`, `lastActiveAdmin()`, `alreadyDeactivated()` |
| `InvalidServiceException` | `'BR-63'` | `negativePrice(string $price)`, `nonPositiveDuration(int $minutes)`, `duplicateName(string $name)` |

#### Actions (`app/Actions/`, todas `final`, método único `execute()`, sin Filament/Livewire/Request)
1. `App\Actions\Settings\DeactivateStaffMemberAction::execute(User $actor, User $member): User` (`BR-61`, `BR-57`)
   - Autoriza `deactivateStaff` sobre `$member` (`staff.manage`).
   - Si `StaffRoles::holdsAdmin($member)`, autoriza además `assignAdminRole` sobre `User::class` (`staff.manage_admins`).
   - Valida `StaffRoles::assertMemberIsStaff($member)` (`InvalidStaffRolesException` si es `owner`).
   - Guardas de dominio: bloquea auto-desactivación (`$actor->is($member)`), usuario ya desactivado y último admin activo (`CannotDeactivateStaffException`).
   - Dentro de `DB::transaction()`:
     1. Relee con `lockForUpdate()` el usuario (y cuenta admins activos si `$member` es `admin`).
     2. Captura snapshot `before`.
     3. Fija `deactivated_at = now()`, rota `remember_token = Str::random(60)` y guarda.
     4. Elimina filas en `config('session.table', 'sessions')` donde `user_id = $member->id`.
     5. Elimina tokens pendientes en `password_reset_tokens` donde `email = $member->email`.
     6. Registra auditoría `AuditLogger::record($actor, 'staff.deactivated', $member, $before, $after)`.
2. `App\Actions\Directory\RegisterOwnerAction::execute(User $actor, OwnerData $data): Owner` (`BR-06`, `BR-08`)
   - Autoriza `create` sobre `Owner::class` (`owners.create`).
   - Normaliza `document_id` (`VenezuelanDocumentNormalizer`), `whatsapp` (`WhatsAppNumberNormalizer`), `full_name` (`trim`), `email` (`mb_strtolower(trim(...))` o `null`).
   - Valida que `full_name` no esté vacío y `email` (si existe) tenga formato válido.
   - Dentro de `DB::transaction()`:
     1. Si `$email !== null` y existe `User` con `lower(email) = $email`, lanza `DuplicateOwnerException::forEmail($email)`.
     2. Crea `Owner` (con `user_id = null` inicialmente).
     3. Si `$email !== null`: crea `User` (`name = full_name`, `email`, `password = Str::random(64)`), asigna rol `RoleName::Owner->value`, guarda `owner.user_id = $user->id`, crea token con `Password::broker('owners')->createToken($user)` y registra `DB::afterCommit(fn () => $user->notify(new SetOwnerPasswordNotification($token)))`.
   - Captura `QueryException` (`23505`): traduce `owners_document_id_unique` → `DuplicateOwnerException::forDocumentId(...)`; `owners_email_unique` o `users_email_unique` → `DuplicateOwnerException::forEmail(...)`; cualquier otro error se relanza intacto.
3. `App\Actions\Directory\UpdateOwnerAction::execute(User $actor, Owner $owner, OwnerData $data): Owner` (`BR-06`, `BR-08`)
   - Autoriza `update` sobre `$owner` (`owners.update`).
   - Normaliza campos igual que `RegisterOwnerAction`.
   - Dentro de `DB::transaction()`: actualiza `Owner`, gestiona cuenta `User` según §3.3 (provisión post-commit si agrega email por primera vez; sincronización de `users.email` si ya tiene cuenta; rechazo si intenta borrar email de un tutor con cuenta). Traduce `23505` a `DuplicateOwnerException`.
4. `App\Actions\Directory\RegisterPatientAction::execute(User $actor, PatientData $data): Patient` (`BR-09`)
   - Autoriza `create` sobre `Patient::class` (`patients.create`).
   - Normaliza microchip (`MicrochipNormalizer`) → `InvalidMicrochipException`.
   - Valida `birthdate <= CarbonImmutable::today($clinicSettings->timezone)` → `InvalidPatientBirthdateException`.
   - Verifica existencia de `Owner` (`Owner::query()->findOrFail($data->ownerId)`).
   - Inserta `Patient`; traduce `23505` en `patients_microchip_unique` → `DuplicateMicrochipException`.
5. `App\Actions\Directory\UpdatePatientAction::execute(User $actor, Patient $patient, PatientData $data): Patient` (`BR-09`)
   - Autoriza `update` sobre `$patient` (`patients.update`), mismas validaciones y traducción de `23505`.
6. `App\Actions\Directory\RegisterOwnerWithPatientAction::execute(User $actor, OwnerWithPatientData $data): RegisteredOwnerWithPatient` (`BR-07`, `BR-06`, `BR-08`, `BR-09`)
   - Autoriza `create` sobre `Owner::class` (`owners.create`) **y** `create` sobre `Patient::class` (`patients.create`) antes de abrir la transacción.
   - Abre un único `DB::transaction()` y compone `RegisterOwnerAction::execute($actor, $data->owner)` + `RegisterPatientAction::execute($actor, $data->patient->toPatientData($owner->id))`.
   - Si el paciente falla (p. ej. microchip inválido o fecha futura), toda la transacción revierte: no persiste `Owner`, no persiste `User` y Laravel descarta el `DB::afterCommit` de `SetOwnerPasswordNotification`.
7. `App\Actions\Catalog\UpsertServiceAction::execute(User $actor, ServiceData $data, ?Service $service = null): Service` (`BR-63`)
   - Autoriza `$service === null ? 'create' : 'update'` sobre `Service::class` / `$service` (`catalog.manage`).
   - Normaliza `priceUsd` con `Brick\Math\BigDecimal` (regex `/^\d{1,12}(\.\d{1,2})?$/`, `>= 0`, `toScale(2, RoundingMode::HALF_UP)`) → `InvalidServiceException::negativePrice()`.
   - Valida `durationMinutes > 0` → `InvalidServiceException::nonPositiveDuration()`.
   - Crea o actualiza `Service` dentro de `DB::transaction()`; captura `23505` en `services_name_active_unique` → `InvalidServiceException::duplicateName()`.
8. `App\Actions\Catalog\DeactivateServiceAction::execute(User $actor, Service $service): Service` y `RestoreServiceAction::execute(User $actor, Service $service): Service` (`BR-63`)
   - Autorizan `delete` / `restore` (`catalog.manage`); ejecutan `delete()` (SoftDelete) o `restore()`. Nunca `forceDelete()`.

#### Queries (`app/Queries/`)
- `App\Queries\Settings\ActiveStaffQuery::builder(): Builder<User>` (`BR-61`): personal (`RoleName::staffValues()`) con `whereNull('deactivated_at')`, ordenado por `name`. Base obligatoria para selectores de responsables en `005-waiting-room` y `F2a`.
- `App\Queries\Portal\OwnerPatientsQuery::forUser(User $actor): Builder<Patient>` (`BR-03`): pacientes cuyo `owner.user_id = $actor->id`, con `with('owner')`.
- `App\Queries\Catalog\ActiveServicesQuery::builder(?ServiceCategory $category = null): Builder<Service>` (`BR-63`): servicios activos (`withoutTrashed()`), filtrables por categoría, ordenados por `category, name`. Base para `005-waiting-room`.

#### Notifications y rutas post-commit (`BR-08`)
- `App\Notifications\SetOwnerPasswordNotification`:
  - `final class` que implementa `ShouldQueue`, `use Queueable;`, llama `$this->afterCommit();` en el constructor.
  - Construye URL con `route('owner.password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()])` (sin acoplar la Action a Filament ni a `/vet`).
  - Redacta el correo en español de tú (`DESIGN.md` §6) indicando la expiración del enlace.
- Broker `owners` en `config/auth.php`:
  - `'owners' => ['provider' => 'users', 'table' => env('AUTH_PASSWORD_RESET_TOKEN_TABLE', 'password_reset_tokens'), 'expire' => 1440, 'throttle' => 60]`.
- Controlador público mínimo:
  - `App\Http\Controllers\Auth\OwnerPasswordSetupController` (`show`, `store`) en `routes/web.php` (`GET /cuenta/definir-contrasena/{token}` y `POST /cuenta/definir-contrasena`), usando `Password::broker('owners')->reset(...)` + `Password::defaults()` (`PasswordPolicy`, mínimo 8 caracteres). No usa `DB::` directamente (cumple `ArchitectureTest`).

---

### 4.3 Seguridad y lecciones de Filament 5 (`CONSTITUTION.md` §4)

1. **Policies 100 % explícitas:** todas las Policies nuevas (`OwnerPolicy`, `PatientPolicy`, `ServicePolicy`) y `UserPolicy` declaran explícitamente las 8 habilidades estándar (`viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `restore`, `forceDelete`) devolviendo `false` en todo lo no autorizado:
   - `OwnerPolicy`: `viewAny`/`view` (`owners.view`), `create` (`owners.create`), `update` (`owners.update`), `delete`/`deleteAny`/`restore`/`forceDelete` → `false`.
   - `PatientPolicy`: `viewAny` (`patients.view`), `view` (`$actor->checkPermissionTo(Permission::PatientsView->value) || Owner::query()->whereKey($patient->owner_id)->where('user_id', $actor->id)->exists()` — **sin `hasRole()` y sin lazy loading**), `create` (`patients.create`), `update` (`patients.update`), `delete`/`deleteAny`/`restore`/`forceDelete` → `false`.
   - `ServicePolicy`: `viewAny`/`view`/`create`/`update`/`delete`/`restore` (`catalog.manage`), `deleteAny`/`forceDelete` → `false`.
   - `UserPolicy`: conserva `viewAnyStaff`, `createStaff`, `updateStaff`, `assignAdminRole`, agrega `deactivateStaff` (`staff.manage`) y declara explícitamente las habilidades estándar delegando o devolviendo `false` en borrado/restauración.
   - Cada Resource de Filament sobrescribe además `get*AuthorizationResponse()` (patrón de `StaffResource` y `AuditLogResource`).
2. **Protección contra claves `{record}` no numéricas (`22P02` → 404):**
   - Trait compartido `App\Filament\Resources\Concerns\ResolvesNumericRecord`: valida `ctype_digit((string) $key)` en `resolveRecord(int|string $key)` y lanza `ModelNotFoundException` (HTTP 404). Se aplica en todas las páginas `Edit*` / `View*` de `OwnerResource`, `PatientResource`, `ServiceResource` (y se reutiliza en `EditStaff` y `ViewAuditLog`).
3. **Caché de Spatie en seeders (`WithoutModelEvents`):**
   - `RolesAndPermissionsSeeder` mantiene las llamadas explícitas a `PermissionRegistrar::forgetCachedPermissions()` antes de crear permisos, después de crearlos y al terminar `syncPermissions`.
   - Obligatorio mantener y extender `DbSeedCommandTest` ejecutando `artisan db:seed` sobre una BD vacía sin `beforeEach`.
4. **Auditoría transaccional (`BR-57`, `BR-61`):**
   - `DeactivateStaffMemberAction` escribe `staff.deactivated` dentro de la misma `DB::transaction()`. Se prueba rollback bidireccional (si falla la auditoría, no se desactiva el usuario ni se borran sesiones).
5. **Restricciones de arquitectura (`tests/Arch`):**
   - Cero `hasRole`, `hasAnyRole`, `Gate::before`, `abort*`, `dd`, `dump`.
   - Cero uso de `Illuminate\Support\Facades\DB` en `App\Filament`, `App\Http\Controllers` ni `App\Jobs`.
   - `Model::preventLazyLoading()` respetado en todas las tablas y Policies.

---

### 4.4 UI en Filament 5 (`DESIGN.md` §5)

Ninguna pantalla de `004-directory` tiene prototipo HTML propio en `docs/design/*.html`; según `DESIGN.md` §5 (*"Pantallas administrativas sin prototipo"*), todas utilizan el **layout estándar de Filament 5 estilizado con el tema del panel (`ClinicSettings`)**, sin vistas Livewire artesanales innecesarias:

- **Textos y formato (`DESIGN.md` §6):** español de Venezuela, etiquetas cortas en imperativo para el personal (`Registrar tutor`, `Alta rápida`, `Desactivar`), cédula formateada `V-12.345.678`, microchip en grupos de 3 (`941 000 012 345 678`), precios USD en `$ 25,00` con cifras tabulares.
- **Pantallas:**
  1. **`App\Filament\Resources\Staff\StaffResource` (extensión BR-61):**
     - `StaffTable`: columna badge de estado (`Activo` / `Inactivo`), filtro por estado (`Activos` por defecto o `Todos`), y acción de fila `Desactivar` con confirmación modal (`requiresConfirmation()`), visible solo si `$record->isActive()` y el actor puede desactivar al objetivo (`staff.manage`, y `staff.manage_admins` si es `admin`, y no es el mismo actor). Delega en `DeactivateStaffMemberAction`.
  2. **`App\Filament\Resources\Catalog\ServiceResource` (`/vet/services`, BR-63):**
     - `ServicesTable`: nombre, categoría (badge), precio USD (`$ 25,00`), duración (`30 min`), estado activo/archivado (`TrashedFilter`), acciones `Editar`, `Desactivar` (`DeactivateServiceAction`) y `Restaurar` (`RestoreServiceAction`). Sin `ForceDeleteAction` ni `DeleteBulkAction`.
     - `CreateService` / `EditService`: sobrescriben `handleRecordCreation()` / `handleRecordUpdate()` delegando en `UpsertServiceAction`.
  3. **`App\Filament\Resources\Directory\OwnerResource` (`/vet/owners`, BR-06, BR-07, BR-08):**
     - `OwnersTable`: cédula/RIF formateada, nombre completo, WhatsApp, correo (con badge `Sin cuenta` / `Con cuenta`), cantidad de mascotas (`withCount('patients')`, sin N+1). Búsqueda por nombre, cédula, WhatsApp y correo.
     - Acción de cabecera en `ListOwners`: **"Alta rápida (tutor + mascota)"** (visible solo si el actor tiene `owners.create` y `patients.create`), formulario con sección Tutor + sección Mascota delegando en `RegisterOwnerWithPatientAction` (BR-07).
     - `CreateOwner` / `EditOwner`: delegan en `RegisterOwnerAction` / `UpdateOwnerAction`; `OwnerForm` incluye ayuda visual y validación de formato venezolano (`V-12345678`, `+584141234567`).
     - `PatientsRelationManager`: lista y registra mascotas del tutor delegando en `RegisterPatientAction` / `UpdatePatientAction`.
  4. **`App\Filament\Resources\Directory\PatientResource` (`/vet/patients`, BR-09):**
     - `PatientsTable`: nombre, especie, raza, sexo, microchip formateado (`941 000 012 345 678`), tutor (`with('owner')`, sin N+1).
     - `CreatePatient` / `EditPatient`: delegan en `RegisterPatientAction` / `UpdatePatientAction`, con ayuda de 15 dígitos en microchip y fecha máxima hoy (zona horaria de la clínica).
- **Manejo de excepciones:** cada grupo de páginas usa un trait traductor (mismo patrón que `HandlesStaffActionErrors`) que convierte `App\Exceptions\Domain\*` y `AuthorizationException` en `Notification::make()->danger()` + `Halt`.

---

## 5. Tareas (plan en 5 fases TDD)

> Cada tarea sigue TDD estricto (RED observado → GREEN → refactor).
> Al cerrar **cada fase** se ejecuta obligatoriamente el checklist de `AGENTS.md` §4.4:
> 1. `./vendor/bin/sail artisan test --filter=BR-XX` → `./vendor/bin/sail artisan test` → `./vendor/bin/sail composer types:check` → `./vendor/bin/sail pint --test`.
> 2. Un commit convencional con el ID de la regla (sin push ni merge).
> 3. `gentle-ai review assess` sobre el rango de la fase; en fases de **zona roja** o `high`, proponer revisión 4R y esperar confirmación humana.
> 4. `mem_save` de decisiones técnicas y hallazgos no obvios.
> 5. Actualizar §6 Evidencia en este archivo.

### Fase 1 · Permisos del catálogo y desactivación de personal (`BR-61`, `BR-57`) *(zona roja: permisos, autenticación y auditoría)*
*Dependencias: aprobación de la Puerta.*

- [x] **1.1 RED · Permisos y seeder sobre BD vacía (`BR-01`, `BR-07`, `BR-63`):**
  - `it('BR-07 seeds owners.create and patients.create to reception, manager and admin')`
  - `it('BR-63 seeds catalog.manage only to admin and manager')`
  - `it('BR-01 db:seed seeds all directory and catalog permissions on an empty database')` (en `DbSeedCommandTest`, sin `beforeEach`)
  - Ajustar `BR-01 grants no staff permission to reception, doctor or owner` en `RolesAndPermissionsSeederTest` para verificar ausencia de permisos `staff.*` sin exigir array vacío.
- [x] **1.2 GREEN · `Permission` y `RolesAndPermissionsSeeder`:** agregar los casos en `App\Enums\Permission` y actualizar el mapa en `RolesAndPermissionsSeeder` manteniendo `forgetCachedPermissions()`.
- [x] **1.3 RED · Desactivación de personal (`BR-61`, `BR-57`):**
  - `it('BR-61 blocks login and new assignments for deactivated staff')` *(test exacto del catálogo)*
  - `it('BR-61 forbids deactivating staff without staff.manage')`
  - `it('BR-61 forbids manager from deactivating an admin without staff.manage_admins')`
  - `it('BR-61 invalidates active database sessions and remember token on deactivation')`
  - `it('BR-61 denies panel access immediately to a deactivated staff member')`
  - `it('BR-61 preserves user record and audit history without deleting rows')`
  - `it('BR-61 rejects self-deactivation, last active admin and already deactivated staff')`
  - `it('BR-57 audits staff deactivation with before and after values and rolls back on audit failure')`
- [x] **1.4 GREEN · Esquema, Auth, Action, Query y UI de `BR-61`:**
  - Migración `add_deactivated_at_to_users_table` (con test de `migrate:rollback` + `migrate`).
  - `User::isActive()`, `scopeActive()`, `canAccessPanel()`, `ActiveEloquentUserProvider` + `config/auth.php`, `UserPolicy::deactivateStaff` (con las 8 habilidades estándar explícitas), `CannotDeactivateStaffException`, `DeactivateStaffMemberAction`, `ActiveStaffQuery`, `AuditActionLabel`, acción `Desactivar` y badge en `StaffResource` + `ResolvesNumericRecord` en `EditStaff`.
- [x] **1.5 Cierre Fase 1:** `./vendor/bin/sail artisan test --filter=BR-61` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(staff): deactivate staff members and block access [BR-61]` · `assess` + 4R.

### Fase 2 · Catálogo base de servicios (`BR-63`) *(depende de Fase 1)*
- [x] **2.1 RED · Tabla `services` y constraints PostgreSQL (`BR-63`):**
  - `it('BR-63 rejects negative price_usd at database level')` *(SQLSTATE `23514`)*
  - `it('BR-63 rejects non-positive duration_minutes at database level')` *(SQLSTATE `23514`)*
  - `it('BR-63 rejects unknown service category at database level')` *(SQLSTATE `23514`)*
  - `it('BR-63 rejects duplicate active service name case-insensitively')` *(SQLSTATE `23505`)*
  - `it('BR-63 allows reusing a service name after soft-deleting the previous one')`
- [x] **2.2 RED · Action, Policy y Query de servicios (`BR-63`):**
  - `it('BR-63 rejects service with non-positive duration or negative price')` *(test exacto del catálogo)*
  - `it('BR-63 forbids managing services without catalog.manage')`
  - `it('BR-63 stores price_usd with brick/math scale 2 and zero price allowed')`
  - `it('BR-63 soft-deletes and restores a service without force deleting history')`
  - `it('BR-63 excludes soft-deleted services from ActiveServicesQuery')`
- [x] **2.3 GREEN · Migración, `ServiceCategory`, `Service`, `ServiceData`, `ServicePolicy`, `InvalidServiceException`, `UpsertServiceAction`, `DeactivateServiceAction`, `RestoreServiceAction`, `ActiveServicesQuery`.**
- [x] **2.4 RED + GREEN · Pantalla `ServiceResource` (`BR-63`):**
  - `it('BR-63 exposes services screen only to users with catalog.manage')` (200/403 HTTP)
  - `it('BR-63 returns 404 for non-numeric service record keys')`
  - `it('BR-63 creates, edits and archives a service through Filament using the Actions')`
- [x] **2.5 Cierre Fase 2:** `./vendor/bin/sail artisan test --filter=BR-63` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(catalog): add base veterinary services catalog [BR-63]` · `assess`.

### Fase 3 · Tutores y aprovisionamiento de cuenta post-commit (`BR-06`, `BR-08`) *(zona roja: autenticación y correo post-commit; depende de Fase 1)*
- [x] **3.1 RED · Tabla `owners` y constraints PostgreSQL (`BR-06`):**
  - `it('BR-06 rejects duplicate normalized document_id at database level')` *(SQLSTATE `23505`)*
  - `it('BR-06 rejects duplicate email case-insensitively via citext')` *(SQLSTATE `23505`)*
  - `it('BR-06 allows multiple owners without email')`
  - `it('BR-06 rejects malformed document_id and non-E.164 whatsapp at database level')` *(SQLSTATE `23514`)*
  - `it('BR-06 restricts deleting a user linked to an owner')` *(SQLSTATE `23503`)*
- [x] **3.2 RED · `RegisterOwnerAction`, `UpdateOwnerAction` y `BR-08`:**
  - `it('BR-06 rejects a second owner with the same document id')` *(test exacto del catálogo)*
  - `it('BR-06 normalizes Venezuelan document id and validates E.164 whatsapp')`
  - `it('BR-06 rejects owner email that collides with an existing owner or staff user')`
  - `it('BR-06 forbids registering or updating an owner without directory permissions')`
  - `it('BR-08 sends set-password link only for owners with email and only after commit')` *(test exacto del catálogo)*
  - `it('BR-08 does not send set-password link when transaction rolls back')`
  - `it('BR-08 creates owner without user account when email is omitted')`
  - `it('BR-08 lets an owner set their password via the emailed link without granting vet panel access')`
- [x] **3.3 GREEN · Migración `owners`, normalizadores, `Owner`, `OwnerData`, `OwnerPolicy`, excepciones `BR-06`, `RegisterOwnerAction`, `UpdateOwnerAction`, `SetOwnerPasswordNotification`, broker `owners` y ruta `owner.password.reset`.**
- [x] **3.4 Cierre Fase 3:** `./vendor/bin/sail artisan test --filter="BR-06|BR-08"` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(directory): register owners with post-commit account setup [BR-06][BR-08]` · `assess` + 4R.

### Fase 4 · Mascotas, alta rápida atómica y ownership (`BR-09`, `BR-07`, `BR-03`) *(zona roja: permisos y ownership; depende de Fase 3)*
- [x] **4.1 RED · Tabla `patients` y constraints PostgreSQL (`BR-09`):**
  - `it('BR-09 rejects patient without owner_id at database level')` *(SQLSTATE `23502`)*
  - `it('BR-09 restricts deleting an owner who has patients')` *(SQLSTATE `23503`)*
  - `it('BR-09 rejects duplicate microchip at database level')` *(SQLSTATE `23505`)*
  - `it('BR-09 rejects invalid microchip format and future birthdate at database level')` *(SQLSTATE `23514`)*
  - `it('BR-09 allows multiple patients without microchip')`
- [x] **4.2 RED · `RegisterPatientAction`, `RegisterOwnerWithPatientAction` y `PatientPolicy` (`BR-09`, `BR-07`, `BR-03`):**
  - `it('BR-09 rejects microchip that is not 15 numeric digits')` *(test exacto del catálogo)*
  - `it('BR-09 rejects duplicate microchip with DuplicateMicrochipException')`
  - `it('BR-09 rejects patient birthdate in the future using clinic timezone')`
  - `it('BR-07 registers owner and patient in one step for reception')` *(test exacto del catálogo)*
  - `it('BR-07 forbids quick registration unless actor has both owners.create and patients.create')`
  - `it('BR-07 rolls back owner, user and set-password notification if patient registration fails')`
  - `it('BR-03 prevents an owner from viewing another owner patient')` *(test exacto del catálogo)*
  - `it('BR-03 allows an owner to view only their own patients via Policy and OwnerPatientsQuery')`
  - `it('BR-03 denies every write ability on PatientPolicy to an owner')`
- [x] **4.3 GREEN · Migración `patients`, `PatientSpecies`, `PatientSex`, `MicrochipNormalizer`, `Patient`, DTOs, excepciones `BR-09`, `PatientPolicy`, `OwnerPatientsQuery`, `RegisterPatientAction`, `UpdatePatientAction`, `RegisterOwnerWithPatientAction`.**
- [x] **4.4 Cierre Fase 4:** `./vendor/bin/sail artisan test --filter="BR-03|BR-07|BR-09"` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(directory): add patients, atomic quick registration and ownership [BR-03][BR-07][BR-09]` · `assess` + 4R.

### Fase 5 · Pantallas Filament 5 del Directorio (`BR-06`, `BR-07`, `BR-09`) *(depende de Fases 3 y 4)*
- [x] **5.1 RED · HTTP, Livewire, rutas no numéricas y sin N+1:**
  - `it('BR-06 restricts OwnerResource routes by owners permissions and returns 404 for non-numeric keys')`
  - `it('BR-06 creates and edits an owner through OwnerResource with Venezuelan formatting')`
  - `it('BR-07 executes quick owner+patient registration from OwnerResource header action')`
  - `it('BR-07 hides quick registration action when actor lacks patients.create')`
  - `it('BR-09 restricts PatientResource routes by patients permissions and returns 404 for non-numeric keys')`
  - `it('BR-09 registers and lists patients without N+1 queries')`
- [x] **5.2 GREEN · `OwnerResource` (con `PatientsRelationManager` y acción de alta rápida), `PatientResource`, traductores de errores de dominio y `ResolvesNumericRecord`.**
- [x] **5.3 Cierre Fase 5:** `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(directory): add Filament resources for owners and patients [BR-06][BR-07][BR-09]` · `assess`.

---

## 6. Evidencia

| Fase | Test → resultado | Commit | Revisión (`assess` / 4R) |
|---|---|---|---|
| 1 · Permisos y `BR-61` | `--filter=BR-61`: 13 passed (55 assertions) · suite: **197 passed / 852 assertions** · `types:check`: 0 errores · `pint --test`: passed | `b11f09f` (fase) + `b47eac4` (corrección de la guarda de último admin) | `assess` = **high** (item 2) → 4R nativa **aprobada**, lineage `review-a589e8d4bf989082`; verificador independiente: **CUMPLE** sin bloqueadores |
| 2 · Servicios `BR-63` | `--filter=BR-63`: 35 passed (87 assertions) · suite: **231 passed / 934 assertions** · `types:check`: 0 errores · `pint --test`: passed | `b20e070` | `assess` = **medium**, `reviewDue: false` (fuera de zona roja, sin 4R) |
| 3 · Tutores `BR-06`, `BR-08` | `--filter="BR-06\|BR-08"`: 35 passed (89 assertions) · suite: **266 passed / 1023 assertions** · `types:check`: 0 errores · `pint --test`: passed | `f2e2977` (fase) + `0c3ca3d` (endurecimiento del enlace y validaciones) | `assess` = **high** (item 2) → 4R nativa **aprobada**, lineage `review-c5ed732b5bf6b092`; verificador independiente: **PASS** con B1/B2 y avisos A1/A2, todos corregidos en `0c3ca3d` |
| 4 · Mascotas, alta rápida y ownership `BR-09`, `BR-07`, `BR-03` | `--filter="BR-03\|BR-07\|BR-09"`: 41 passed (95 assertions) · suite: **306 passed / 1108 assertions** · `types:check`: 0 errores · `pint --test`: passed | `3b8afa7` (fase) + `39ef81e` (reglas compartidas y payloads) | `assess` = **high** (item 2) → 4R nativa **aprobada**, lineage `review-3809ee8ebebe3071`; verificador independiente: **PASS** (avisos A1–A4 no bloqueantes) |
| 5 · Pantallas Filament Directorio | `DirectoryScreensTest`: 8 passed (42 assertions) · suite: **314 passed / 1150 assertions** · `types:check`: 0 errores · `pint --test`: passed | `be18df6` | `assess` = **medium**, `reviewDue: false` (fuera de zona roja, sin 4R) |

### 6.3 Forma de entrega al publicar

La rama `feat/004-directory` supera las 2.400 líneas autoradas repartidas en commits de fase de ~400–800 líneas; al abrir el PR conviene cortarla en slices de revisión por fase (1 · personal, 2 · servicios, 3 · tutores, 4 · mascotas, 5 · pantallas) en vez de un diff único. Ver `chained-pr`.

Estado real: se entregó como **un solo PR #7** de 23 commits y ~7.825 líneas autoradas. El corte en slices no se hizo; cada fase quedó revisada por separado según la tabla de §6, pero el PR quedó muy por encima del slice de ~400 líneas del `chained-pr`.

### 6.11 Entrega a `main` (integración de la F1 y merge de PR #7)

Orden real de la entrega:

1. **PR #6** (`fix/f0-branding`) mergeado a `main` como `f93f51c`.
2. **`main` traído a `feat/004-directory`** con merge organizativo (no rebase), commit `0fc737a` (padres `ac10a52` + `f93f51c`). Único conflicto: `vite.config.js`, resuelto con la unión de las entradas de Vite (`resources/css/app.css`, `resources/css/tokens.css`, `resources/css/filament/vet/theme.css`, `resources/js/app.js`). `tokens.css` y `design-tokens.blade.php` auto-mergearon por ser idénticos en ambas ramas. `VetPanelProvider` quedó con `->viteTheme('resources/css/filament/vet/theme.css')` de #6 y los recursos de Directorio/Catálogo de #7; las migraciones de settings no colisionan (`2026_12_09_000000` de marca, `000100` de contacto y `000200` de slogan).
3. **Verificación del bloque integrado:** `pnpm build` con `app.css`, `tokens.css` y `filament/vet/theme.css` en el manifest · suite **327 passed / 1189 assertions** · `types:check`: 0 errores · `pint --test`: passed.
4. **4R del slice del merge** (`ac10a52..0fc737a`, 5 archivos / 184 líneas — no del diff acumulado de la rama, que excede el presupuesto de contexto de las lentes): lentes `risk` + `reliability`, lineage `review-6aebdd44547c65c8`, resultado **aprobado** con cuatro hallazgos no bloqueantes: R1-001 (escape del color en el parcial de tokens, no demostrado porque el parcial está fuera del candidato), R3-reliability-1 (`PanelThemeTest` puede pasar en vacío sin `public/build/manifest.json`), R3-reliability-2 (un manifest previo al cambio deja el panel sin CSS hasta reconstruir assets) y R3-reliability-3 (`down()` de la migración de marca no distingue un color elegido del default).
5. **PR #7 mergeado** a `main` como `68bf32b` (2026-12-10). El árbol de `main` es idéntico al de `0fc737a`, así que los checks del punto 3 cubren exactamente lo que quedó en `main`.

Deuda nueva de esta entrega: R3-reliability-1 y R3-reliability-2 (test del tema del panel que no puede fallar, y acoplamiento del CSS del panel al manifest de build en cada despliegue).

### 6.0 Pausa del 2026-12-08 (reanudación)

Estado exacto al pausar:

- **Rama:** `feat/004-directory`, basada en `main` `0bd5174`.
- **Fase 1: cerrada** en `b11f09f` (implementación), `b47eac4` (corrección de la guarda de último admin), `382cc33` (evidencia). 4R nativa aprobada (`review-a589e8d4bf989082`).
- **Fase 2 (`BR-63`): RED ya escrito y fallando** en `tests/Feature/Catalog/ServiceTableTest.php`, `ServiceCatalogTest.php` y `ServiceResourceTest.php`. La implementación GREEN se delegó a un worker en segundo plano y **todavía no está commiteada**; al reanudar, `git status` mostrará ese trabajo en curso y hay que revisarlo (o descartarlo y rehacerlo) antes de continuar.
- **Fases 3, 4 y 5: sin empezar.**

Para reanudar, por este orden:

1. `./vendor/bin/sail up -d` · `git status` · revisar el diff pendiente de la Fase 2.
2. Cerrar la Fase 2 con el checklist de §4.4: `--filter=BR-63` → suite completa → `composer types:check` → `pint --test` → commit `feat(catalog): add base veterinary services catalog [BR-63]` → `assess` sobre el rango de la fase.
3. Seguir con la Fase 3 (zona roja: autenticación y correo post-commit; su cierre exige `assess` + 4R).

Deuda técnica declarada de la Fase 1: la serialización de la guarda de último admin (`pg_advisory_xact_lock`) no tiene un test determinista de dos conexiones porque el arnés usa `RefreshDatabase` transaccional; los tests de las tres guardas y de atomicidad cubren el comportamiento normal.

Desviación menor del diseño en la Fase 2: `InvalidServiceException` agrega la fábrica `malformedPrice()` (además de `negativePrice`, `nonPositiveDuration` y `duplicateName`) para un precio que no es un decimal válido; §4.2 solo enumeraba tres.

### 6.7 Notas del cierre de Fase 5 (`assess` medium, sin 4R)

- El GREEN lo redactó un worker; revisé los 15 archivos y agregué dos tests que faltaban: el alta desde `CreatePatient` y el alta desde `PatientsRelationManager` (ese camino usa `CreateAction::using()`/`EditAction::using()`, el punto de extensión real de Filament 5, y no estaba ejercitado por ningún test).
- **Corregí una aserción mía** en `DirectoryScreensTest`: tras revocar `patients.create` al rol, el test volvía a crear un usuario del mismo rol y esperaba ver la acción; ahora devuelve el permiso antes de la segunda mitad, que es exactamente el límite que hay que probar.
- `DuplicateOwnerException` y `DuplicateMicrochipException` comparten el mensaje «Ya existe un registro con ese dato.» porque las excepciones no exponen un motivo; distinguir documento de correo requiere exponerlo, y queda para cuando la UI necesite ese detalle.
- El relation manager muestra las mascotas con la misma `PatientPolicy` que `PatientResource`: no hay regla propia, porque la Policy es la autoridad.

### 6.8 Correo de activación del tutor (`docs/design/email.jpeg`)

- El template `resources/views/mail/owner-activation.blade.php` (+ versión de texto) sigue la referencia:
  logo de la clínica, saludo «Bienvenido» (el logo ya trae nombre y lema, así que no se repiten), tarjeta
  héroe con el botón, aviso de expiración de 24 h, URL de respaldo y pie con dirección y teléfono.
- Los valores salen de `ClinicSettings` a través de `ClinicBranding` (se agregaron `address()` y `phone()`),
  así que la clínica cambia su correo sin tocar código.
- Las tres tarjetas de beneficios de la referencia (Gestión de Citas, Historial Médico, Carnet Sanitario) se
  muestran **sin enlace**: decisión del humano (2026-12-09), porque agregar el `href` cuando exista el módulo
  es más simple que recordar que faltaba la tarjeta. Sin íconos, porque los clientes de correo no renderizan
  SVG de forma confiable.
- `ClinicSettings` incorpora `contact_email` y `website` (migración de settings
  `2026_12_09_000100_add_clinic_contact_fields`), ambos opcionales: el pie imprime solo lo que existe y el
  correo de contacto y el sitio se editan en Ajustes con validación de formato.

### 6.9 Pantalla pública de contraseña (`docs/design/form-contrasena.jpeg`)

- `resources/views/auth/owner-password-setup.blade.php` se rehizo según la referencia: barra superior con
  logo, nombre y «Portal de Tutores», teléfono y ayuda; tarjeta con logo, nombre en Cinzel y lema; campos
  con íconos, medidor de fuerza y botones de ojo; botón principal; aviso ámbar de enlace vencido; contacto
  de recepción y pie legal.
- Consume el contrato de tokens (`resources/css/tokens.css` como entrada de Vite) y las fuentes del
  parcial `partials/design-tokens`, igual que el panel: la página no usa Tailwind.
- `ClinicSettings` incorpora `slogan` (opcional, editable en Ajustes); si está vacío no se imprime. El
  default de la migración es `null`: una clínica nueva no hereda el lema de otra. La clínica semilla lo
  escribe una vez en Ajustes.
- La insignia «Tutor registrado» solo aparece cuando el token **y** el correo corresponden a una cuenta de
  tutor, para no reintroducir el oráculo de cuentas que se corrigió en la Fase 3.

### 6.10 Correcciones de la 4R del bloque de diseño (`review-c07ee98bead9b731`)

- **R3-001 (regresión real):** el correo del formulario quedó `readonly`, así que un enlace sin query
  string (cliente de correo que la corta, un copiar/pegar parcial) dejaba el formulario inutilizable. Ahora
  el campo es editable salvo cuando la cuenta ya está confirmada, y hay un test que envía sin `?email=`.
- **R2-001:** el pie agrupaba cuatro condiciones en una sola guarda y podía imprimir una línea vacía;
  ahora cada párrafo tiene su guarda (también en el correo).
- **R2-002:** el color primario lo pasa el controlador; la vista ya no resuelve `ClinicBranding` desde el
  contenedor.
- **R3-003:** el default del lema pasó a `null` (una instalación nueva no imprime el lema de otra clínica).
- **R3-004:** se agregó el test del lema a través de `UpdateClinicSettingsAction` (incluye blanco → `null`).
- **R4-get-db-load:** el GET público, que ahora resuelve la cuenta para la insignia, quedó con
  `throttle:30,1` además del `throttle:6,1` del POST.
- **R2-003 / R3-005 / R4-dev-port-drift:** el mapeo de Mailpit (1030/8030) quedó documentado en `compose.yaml`.
- **R4-mail-branding-db-coupling:** no requiere cambio: `ClinicBranding::read()` ya captura cualquier
  fallo del store de settings y devuelve los valores por defecto, así que un store caído degrada el correo
  en vez de romper el envío.

### 6.6 Notas del cierre de Fase 4 (`assess` high + 4R: `review-3809ee8ebebe3071`)

Corregido en `39ef81e` (con RED observado antes del cambio):

- **R2-001 / R3-002 (duplicación):** la guarda de nombre y el límite de `birthdate` contra la zona de la clínica se movieron a `App\Support\Directory\PatientRules`, compartido por `RegisterPatientAction` y `UpdatePatientAction`.
- **R3-001 / R4-002 (forma del fallo en el payload):** `NewPatientData::fromForm()` ya no filtra `ValueError` (especie o sexo fuera del Enum) ni `InvalidFormatException` (fecha inválida); lanza `InvalidPatientDataException` con `RULE = 'BR-09'`.

Deuda declarada:

- **R3-003 (cobertura):** el camino de error de la edición (microchip duplicado al editar, fecha futura al editar, nombre en blanco al editar) está cubierto solo por la simetría con el alta y por los helpers compartidos; falta su test explícito.
- **R3-004 / R4-003:** los helpers globales de Pest en `tests/Feature/Directory/` siguen siendo un riesgo de colisión al agregar archivos (mismo patrón ya anotado en la Fase 3).
- **R4-001:** `MicrochipConflict` reemplaza la `QueryException` original por la excepción de dominio sin registrar el SQLSTATE; un operador no ve rastro de base de datos ante una tormenta de conflictos. Loguearlo pertenece a la capa de observabilidad, no a esta fase.
- **Verificador A1/A2/A3/A4:** no hay test positivo de que `patients.view` conceda la lectura al personal (la rama existe y está revisada por inspección), el `UpdatePatientAction` no tiene test de permiso, y el test de zona horaria no fuerza un caso donde UTC y la clínica difieran de fecha.

### 6.5 Notas del cierre de Fase 3 (`assess` high + 4R: `review-c5ed732b5bf6b092`)

Corregido en `0c3ca3d` (los tres con RED observado contra el código anterior de la fase):

- **R1-001 (broker compartido):** la ruta pública solo sirve cuentas con fila `owners`, así que un token de personal ya no es canjeable ahí y su ventana de 24 h no extiende el enlace de 60 min del panel.
- **R1-002 (oráculo de cuentas) + R1-003 (sin límite):** un único mensaje de error para todo fallo y `throttle:6,1` en el POST público.
- **R3-001 (RIF):** el normalizador acepta el dígito de control que el propio §4.2 documenta (`j-12345678-9` → `J-123456789`).
- **R3-002 (lazy load):** la edición lee la cuenta con la fila bloqueada (`with('user')` + `lockForUpdate`).
- **R3-003 (forma del fallo):** `full_name` vacío y email malformado ahora lanzan `InvalidOwnerDataException` (RULE `BR-06`) antes de tocar la base de datos; la columna `citext` no valida formato por sí sola.

Deuda declarada, no bloqueante:

- **R2-001:** la provisión de cuenta (usuario + rol + token + notificación post-commit) está duplicada en `RegisterOwnerAction` y `UpdateOwnerAction`. Extraerla cuando la F2b toque el portal, para no mover código dos veces.
- **R4-postcommit-link-no-recovery:** el enlace es *fire-and-forget* tras el commit; si el envío falla, el tutor queda con una cuenta sin contraseña conocida y no hay reenvío. El reenvío pertenece a F2b (portal del tutor); hoy la clínica lo resuelve reeditando el correo o por base de datos.
- **R2-004:** los helpers globales de Pest de `tests/Feature/Directory/` pueden colisionar con los de otro archivo si alguien repite el nombre.

### 6.4 Corrección del mapa de SQLSTATE (`RESTRICT` vs `NO ACTION`)

El mapa de §4.1 estaba mal en las filas de FK con `ON DELETE RESTRICT`: PostgreSQL responde `23001` (`restrict_violation`) cuando la fila padre se borra con `RESTRICT`, y `23503` (`foreign_key_violation`) solo con `NO ACTION` o cuando el valor hijo no existe. Como `CONSTITUTION.md` §6 exige `restrict` por defecto en datos clínicos y financieros —y `audit_logs.actor_id` ya lo usa—, el esquema se queda con `RESTRICT` y los tests afirman `23001`. Corregidas las filas `owners_user_id_foreign` y `patients_owner_id_foreign`.

### 6.2 Notas del cierre de Fase 2 (`assess` medium, sin 4R)

- La Fase 2 no es zona roja según el encabezado de este documento (permisos, autenticación/sesiones, auditoría y correo post-commit), así que `assess` = `medium` con `reviewDue: false` no dispara 4R. El precio queda blindado igualmente por `numeric(14,2)` + `brick/math` y por los `CHECK` de la tabla.
- El GREEN lo redactó un worker en segundo plano y se cortó por un `ECONNRESET`; al retomar revisé los 20 archivos del diff y corregí dos desvíos: `ActiveServicesQuery` ordenaba `category` descendente (el diseño fija `category, name` ascendente) y el formulario aceptaba un precio negativo que la Action rechazaba después.

### 6.1 Notas del cierre de Fase 1 (`assess` high + 4R)

Hallazgos **no bloqueantes** de la 4R nativa (`review-a589e8d4bf989082`, lentes `risk` + `reliability`) y su disposición:

- **R1-last-admin-toctou / R3-002 (WARNING, concurrencia):** la guarda de «último admin activo» solo bloqueaba la fila objetivo, así que dos desactivaciones simultáneas de los dos últimos admins podían leer `count = 2` y dejar la clínica sin ningún admin activo. **Corregido en `b47eac4`** con `pg_advisory_xact_lock` transaccional (`CONSTITUTION.md` §2: la concurrencia se resuelve en PostgreSQL). *Deuda declarada:* el arnés de pruebas es transaccional (`RefreshDatabase`), así que la serialización no tiene un test determinista de dos conexiones; los tests de las tres guardas y de atomicidad siguen verdes.
- **R3-001 (WARNING, falso positivo):** afirmaba que `admin` o `manager` quedaba sin los permisos nuevos. Verificado: `admin` recibe `Permission::cases()` (todos) y `manager` los siete explícitamente; el verificador independiente confirmó la matriz completa contra §4.2.
- **R3-003 (SUGGESTION, sesiones):** el borrado de sesiones depende del driver `database`; es contractual (`CONSTITUTION.md` §2 prohíbe Redis), no una configuración opcional.
- **Verificador (advisory):** el caso de rollback por fallo de auditoría no precarga sesiones del segundo objetivo, y `StaffRoles::assertMemberIsStaff` solo rechaza `owner` (un usuario sin roles pasaría; hoy ninguna ruta crea usuarios sin rol). Ambas quedan como deuda menor, no como bloqueo.
