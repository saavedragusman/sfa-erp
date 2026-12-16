# 005 · Sala de espera en tiempo real y aislamiento de cartera médica (cierre F1)

Rama: `feat/005-waiting-room` (desde `main` `68bf32b`) · Zonas rojas: permisos, concurrencia en PostgreSQL (`UNIQUE` parciales + `FOR UPDATE`), aislamiento de datos clínicos (`BR-04`) y auditoría (`BR-57`/`BR-62`) · Estado: **cerrada — mergeada en `main` por el PR #8 (`d86d94a`) el 2026-12-16** (implementación TDD completa de fases 1 a 5 y revisión de cierre ejecutada: `assess` + 4R en las 4 fases que la exigían, todas aprobadas)

---

## 1. Spec

Pedido del usuario, literal:

> Vamos a planificar y diseñar la feature `005-waiting-room` (cierre de la fase F1 · Directorio + Sala de espera del Roadmap).
>
> **IMPORTANTE — Alcance de esta sesión:**
> Tu único objetivo en esta sesión es explorar el repositorio, verificar lo implementado en `004-directory` y redactar el Feature Document completo en `docs/features/005-waiting-room.md`.
> **NO escribas migraciones, modelos, Actions, Queries, vistas Filament/Livewire, scripts k6 ni tests todavía.** Al terminar el documento, detente en la Puerta (`AGENTS.md` §4.3) para mi revisión y aprobación, ya que la implementación TDD la ejecutará otro worker leyendo directamente este archivo.
>
> ### 2. Alcance funcional de `005-waiting-room`
> Cubre las siguientes reglas de `docs/business/BUSINESS_RULES.md` y criterios de salida de F1:
> - **BR-18 (entrega incremental F1 — sin cita):** Una mascota tiene como máximo una entrada activa (`waiting`, `in_consultation`), garantizado con índice `UNIQUE` parcial en PostgreSQL (`CheckInPatientAction` → `PatientAlreadyInWaitingRoomException`). El hook que marca una cita como `checked_in` queda diferido a F2a.
> - **BR-19 (`DEC-01`, `DEC-19`):** Toda entrada exige `service_id` (FK real a `services` creada en `004`), `priority ∈ {1, 2, 3}` (Normal, Prioritario, Urgencia) y responsable válido: médico activo (`deactivated_at IS NULL`, respetando `BR-61`) para servicios clínicos —salvo urgencia abierta sin médico fijo si `DEC-19` está resuelta como opción B— y peluquero para peluquería según lo definido en `DEC-01` (`CheckInPatientAction` → `ValidationException`).
> - **BR-20:** Ordenamiento determinista de la fila por `priority DESC, checked_in_at ASC` (`Queries\WaitingRoom\DoctorQueueQuery`).
> - **BR-21:** Transiciones válidas de estado: `waiting → in_consultation → completed` y `waiting → cancelled | no_show`. Cualquier otra transición se rechaza (`TransitionWaitingEntryAction` → `InvalidStateTransitionException`).
> - **BR-22 (`DEC-19`):** Solo el médico asignado llama al paciente (o cualquier médico en urgencia abierta con asignación atómica si `DEC-19` es opción B). Un médico tiene como máximo una entrada `in_consultation` simultánea, garantizado con índice `UNIQUE` parcial en PostgreSQL (`CallPatientAction` → `DoctorBusyException`). Recepción o médico pueden reasignar una entrada en estado `waiting` mediante `ReassignWaitingEntryAction` (solo hacia personal activo).
> - **BR-04 (entrega incremental F1 — sala):** `Queries\Clinical\AccessiblePatientsQuery` leyendo `ClinicalSettings` (`doctor_patient_isolation`). Con `true`, el médico solo ve los pacientes que tiene asignados por una entrada en sala (citas se suman en F2a y consultas en F3); con `false`, ve todos.
> - **Tiempo real Zero-DevOps y salida de F1 (`docs/ROADMAP.md`):** Tablero reactivo en Filament 5 con `wire:poll.5s.visible` (prohibido Reverb/WebSockets) y prueba de carga `k6` que valide **p95 < 300 ms** con 15 pantallas en polling + check-ins concurrentes.
>
> *Fuera de alcance explícito:* Agenda/citas (`appointments` y hook de BR-18 en F2a), consultas médicas y sesiones de peluquería clínica (F3), generación de cargos pendientes (`BR-23` / `CompleteAttentionAction` integrado con Caja en F4) y escenario `k6` de 2 reservas concurrentes (F2a).

Reglas literales de `docs/business/BUSINESS_RULES.md`:

- **BR-04:** Con ⚙`doctor_patient_isolation = true` (default `false`), un médico solo ve los pacientes que tiene asignados por una entrada en sala (`waiting`, `in_consultation`, `completed`, excluyendo `cancelled`/`no_show` en F1), una cita (F2) o una consulta previa (F3). Con `false` ve a todos.
- **BR-18:** Una mascota tiene como máximo una entrada activa (`waiting`, `in_consultation`), con UNIQUE parcial. Si llega con cita (F2), la cita pasa a `checked_in`.
- **BR-19:** Toda entrada exige `service_id` (servicio activo del catálogo), `priority ∈ {1,2,3}` y responsable: `doctor_id` activo para servicios clínicos (salvo urgencia abierta `priority = 3` sin médico fijo, DEC-19 = B), `groomer_name` para peluquería (DEC-01 = A) y responsable opcional para categoría `other`.
- **BR-20:** La fila se ordena por `priority DESC, checked_in_at ASC`.
- **BR-21:** Transiciones válidas: `waiting → in_consultation → completed` y `waiting → cancelled | no_show`. Cualquier otra se rechaza.
- **BR-22:** Solo el médico asignado llama al paciente, o cualquier médico activo disponible si es urgencia abierta sin asignar (asignación atómica, DEC-19 = B). Un médico tiene como máximo una entrada `in_consultation` (UNIQUE parcial). Recepción o el médico asignado pueden reasignar una entrada en estado `waiting` a otro médico activo.
- **BR-57 (parcial — ajustes clínicos):** Las acciones sensibles auditan, en la misma transacción, al actor, la IP y los valores antes/después (incluye cambiar ajustes).
- **BR-61 (aplicación en sala):** Un usuario desactivado (`deactivated_at IS NOT NULL`) no puede asignarse a nuevas citas ni entradas de sala.
- **BR-62 (parcial — `ClinicalSettings`):** Editar `ClinicSettings`, `BillingSettings`, `ClinicalSettings` o `NotificationSettings` exige `settings.manage`, y audita `settings.updated` con antes/después.

---

## 2. Alcance

### Dentro de alcance
- **BR-18 (entrega incremental F1 — sin cita):** tabla `waiting_room_entries`, índice `UNIQUE` parcial para impedir más de una entrada activa (`waiting`, `in_consultation`) por mascota, `CheckInPatientAction` y traducción de SQLSTATE `23505` a `PatientAlreadyInWaitingRoomException`.
- **BR-19 (`DEC-01`, `DEC-19`, `BR-61`):** FK real `service_id` a `services(id)` (validando servicio activo `withoutTrashed()`), `priority ∈ {1, 2, 3}`, validación de responsable según categoría del servicio y personal activo (`deactivated_at IS NULL`) en `CheckInPatientAction` → `ValidationException`.
- **BR-20:** ordenamiento determinista `priority DESC, checked_in_at ASC` encapsulado en `Queries\WaitingRoom\DoctorQueueQuery` y `Queries\WaitingRoom\WaitingRoomBoardQuery`.
- **BR-21:** máquina de estados estricta (`waiting → in_consultation → completed` y `waiting → cancelled | no_show`) en `WaitingRoomStatus` + `TransitionWaitingEntryAction` → `InvalidStateTransitionException`.
- **BR-22 (`DEC-19`, `BR-61`):** índice `UNIQUE` parcial para impedir más de una entrada `in_consultation` por médico, `CallPatientAction` (con asignación atómica en urgencia abierta si `DEC-19 = B` y captura de `23505` → `DoctorBusyException`) y `ReassignWaitingEntryAction` (reasignación en `waiting` hacia personal activo).
- **BR-04 + BR-62 (entrega incremental F1 — sala):** `App\Settings\ClinicalSettings` (`doctor_patient_isolation`), `UpdateClinicalSettingsAction` con auditoría `settings.updated` (`clinical_settings`), `Queries\Clinical\AccessiblePatientsQuery` y su integración en `PatientPolicy` y `PatientResource::getEloquentQuery()`.
- **UI Filament 5 + Livewire 4 (`DESIGN.md` §4 y §5):** página `Sala de espera` (`/vet/waiting-room`) basada en `docs/design/05-recepcion-sala-espera.html` y `docs/design/06-medico-mi-fila.html`, usando `QueueCard` y `wire:poll.5s.visible` únicamente sobre el componente de la fila.
- **Criterio de salida F1 (`docs/ROADMAP.md`):** script de carga `k6` (`15` pantallas en polling cada 5 s + check-ins concurrentes) demostrando **`p95 < 300 ms`** y planes de consulta sin *sequential scans*.

### Fuera de alcance explícito
- **Agenda y citas (`appointments`, `BR-10`–`BR-17`, `BR-68` y hook `checked_in` de `BR-18`):** llegan en **F2a** (que agregará `appointment_id` nullable en una migración nueva; nunca se edita una migración ya aplicada).
- **Perfiles médicos (`doctor_profiles`, `license_number`, habilitación por servicio de `BR-63`):** llegan en **F2a**.
- **Consultas médicas (`BR-24`–`BR-29`, `BR-66`) y sesiones de peluquería clínica (`BR-30`):** llegan en **F3**.
- **Generación de cargos pendientes y Caja (`BR-23`, `CompleteAttentionAction` con facturación, `BR-36`–`BR-42`):** llegan en **F4**.
- **Escenario `k6` de 2 reservas concurrentes:** pertenece al criterio de salida de **F2a**.
- **Corrección de brechas de F0/004 fuera de sala** (p. ej. `settings.manage` en `manager` de `004-directory.md` §3.2 o `PanelThemeTest` de §6.11): se mantienen fuera para no mezclar alcance.

---

## 3. Decisiones

Sin decisiones pendientes. Todas las decisiones abiertas fueron resueltas el 2026-12-10 y sincronizadas con `docs/business/BUSINESS_RULES.md`.

### 3.1 Decisiones resueltas (2026-12-10)

```text
[DEC-PENDIENTE] DEC-01 (BR-19, BR-30 · ¿El peluquero usa el sistema?)
Contexto: En `docs/business/BUSINESS_RULES.md` DEC-01 bloqueaba F1 / F3. En F1 aún no existe
          tabla `employees` (llega en F7). `CheckInPatientAction` (BR-19) necesita validar y
          persistir el responsable cuando `service.category = 'grooming'`, y el tablero (pantalla 05)
          necesita saber quién inicia/finaliza una entrada de peluquería.
Duda: ¿El peluquero es un empleado sin cuenta en el ERP o un usuario con rol/permisos propios?
Opciones:
  A) Empleado sin acceso al sistema en F1: `waiting_room_entries` guarda `groomer_name`
     (`varchar(120) NOT NULL` cuando `category = 'grooming'`, `doctor_id = NULL`). Recepción
     ingresa el nombre del peluquero al hacer check-in y gestiona las transiciones de la entrada
     de peluquería (`waiting → in_consultation → completed | cancelled | no_show`). No se crea
     rol `groomer`. En F7 se vincula a `employees`.
  B) Usuario con acceso al sistema: rol `groomer`, permiso `waiting_room.attend_grooming` y FK `groomer_id`.
Recomendación técnica: A.
Resuelta: A, 2026-12-10.
```

```text
[DEC-PENDIENTE] DEC-19 (BR-19, BR-22 · Urgencias sin médico fijo y reasignación)
Contexto: En `docs/business/BUSINESS_RULES.md` DEC-19 bloqueaba F1. Define si una entrada de
          servicio clínico con `priority = 3` (Urgencia) puede entrar con `doctor_id = NULL` y ser
          tomada atómicamente por el primer médico disponible.
Duda: ¿Se permiten urgencias abiertas sin médico asignado en check-in?
Opciones:
  A) Médico fijo obligatorio siempre para servicios clínicos (incluso con `priority = 3`), más reasignación.
  B) Permitir urgencias abiertas (`priority = 3` con `doctor_id = NULL` en servicios clínicos),
     más `ReassignWaitingEntryAction`. Cualquier médico activo con `waiting_room.call` y sin
     paciente `in_consultation` puede reclamar y llamar la urgencia atómicamente (`FOR UPDATE` +
     `UNIQUE` parcial de médico ocupado), quedando asignado como `doctor_id`.
Recomendación técnica: B.
Resuelta: B, 2026-12-10.
```

```text
[DEC-PENDIENTE] BR-19 (Responsable para servicios con `ServiceCategory::Other`)
Contexto: En `004-directory` se aprobó `ServiceCategory` con tres casos: `clinical`, `grooming` y
          `other` (p. ej. laboratorio, ecografía externa o procedimiento auxiliar). `BR-19` solo
          especificaba responsable para servicios clínicos y peluquería.
Duda: Al hacer check-in de un servicio con `category = 'other'`, ¿qué responsable exige `BR-19`?
Opciones:
  A) Responsable opcional: puede llevar `doctor_id` (si un médico activo lo atenderá) o quedar sin
     médico fijo (`doctor_id = NULL`), en cuyo caso recepción/staff con permiso de gestión puede
     mover su estado (`waiting → in_consultation → completed | cancelled | no_show`).
  B) Exigir `doctor_id` obligatorio igual que `ServiceCategory::Clinical`.
Recomendación técnica: A.
Resuelta: A, 2026-12-10.
```

```text
[DEC-PENDIENTE] BR-04 (Alcance temporal de entradas en sala y valor por defecto de `doctor_patient_isolation`)
Contexto: `BR-04` establece que con `doctor_patient_isolation = true`, un médico solo ve los
          pacientes asignados por una entrada en sala (F1), cita (F2) o consulta previa (F3).
Duda: Con `doctor_patient_isolation = true`, ¿qué estados de `waiting_room_entries` otorgan acceso
      al paciente en F1 y cuál es el valor por defecto del ajuste?
Opciones:
  A) Default `doctor_patient_isolation = false`; cuando está en `true`, una entrada en sala con
     `doctor_id = $actor->id` y `status IN ('waiting', 'in_consultation', 'completed')` otorga
     acceso al paciente (se excluyen `cancelled` y `no_show`).
  B) Default `doctor_patient_isolation = true`, o limitar el acceso en F1 solo a entradas activas.
Recomendación técnica: A.
Resuelta: A, 2026-12-10.
```

### 3.2 Asunciones técnicas (sin decisión de negocio pendiente)
- **Identificación de médicos elegibles en F1 (antes de `doctor_profiles` de F2a):** `tests/Arch/NoRoleChecksTest.php` prohíbe `hasRole()` / `hasAnyRole()` / `Gate::before` en `app/`. Siguiendo el patrón ya verificado en `App\Queries\Settings\ActiveStaffQuery` y `App\Support\Staff\StaffRoles`, la elegibilidad de un médico como **dato de perfil** (quién puede recibir `doctor_id` en sala y aparecer en filtros de médicos) se consulta a través de la relación `roles` por `RoleName::Doctor->value` más `deactivated_at IS NULL` (`App\Support\WaitingRoom\DoctorEligibility` y `App\Queries\WaitingRoom\ActiveDoctorsQuery`). **Toda autorización sobre el actor sigue siendo estrictamente por permisos** (`WaitingRoomEntryPolicy` / `PatientPolicy`). En F2a se agrega la exigencia de `doctor_profile` activo (`BR-63`).
- **Aislamiento de pacientes gobernado por permiso (`patients.view_all`), no por rol:** para cumplir `CONSTITUTION.md` §4 sin comprobar roles del actor, se introduce `Permission::PatientsViewAll = 'patients.view_all'` sembrado en `admin`, `manager` y `reception`, mientras `doctor` mantiene `patients.view` sin `patients.view_all`. Cuando `doctor_patient_isolation = true`, solo los usuarios sin `patients.view_all` quedan filtrados por `AccessiblePatientsQuery`. Un usuario multi-rol (`DEC-10`, p. ej. `manager` + `doctor`) conserva `patients.view_all` y no pierde acceso administrativo.
- **Autorización de `ClinicalSettings` (`BR-62`) sin romper F0:** en `main` actualmente `settings.manage` está sembrado solo en `admin` (ver `004-directory.md` §3.2 y `tests/Feature/Settings/ClinicSettingsTest.php`). `ClinicalSettingsPolicy::manage()` exige `Permission::SettingsManage->value` igual que `ClinicSettingsPolicy`, sin alterar el seeder de `settings.manage` ni romper los tests existentes de F0.
- **Compatibilidad de tests de permisos existentes:** `tests/Feature/Settings/RolesAndPermissionsSeederTest.php` ya valida permisos por conjunto (`array_intersect`) para `staff.*`, `owners.*`, `patients.*` y `catalog.manage`. Agregar los permisos `waiting_room.*` y `patients.view_all` no rompe ningún test previo y se respalda con nuevos tests en `RolesAndPermissionsSeederTest` y `DbSeedCommandTest` sobre BD vacía.
- **No existen rutas `{record}` de CRUD para sala de espera:** la sala es una página operativa (`/vet/waiting-room`) con acciones Livewire tipadas (`int $entryId`). Además, toda entrada de ID de registro recibida desde Livewire o rutas externas valida estrictamente entero positivo (`ctype_digit` / `int`) antes de consultar PostgreSQL para impedir cualquier HTTP 500 por `22P02`, y `PatientResource` (que integra `BR-04`) conserva `ResolvesNumericRecord`.

---

## 4. Diseño técnico

### 4.1 Esquema PostgreSQL 18 y concurrencia

Todas las migraciones son nuevas (nunca se editan migraciones aplicadas en `main`, `docs/CONSTITUTION.md` §6), declaran `declare(strict_types=1);`, usan `timestamptz` en UTC y definen `down()` reversible.

#### Migración 1 · `database/settings/xxxx_create_clinical_settings.php` (`BR-04`, `BR-62`)
- Usa `Spatie\LaravelSettings\Migrations\SettingsMigration`.
- `up()`:
  - `$this->migrator->add('clinical.doctor_patient_isolation', false);`
- `down()`:
  - `$this->migrator->delete('clinical.doctor_patient_isolation');`.

#### Migración 2 · `database/migrations/xxxx_create_waiting_room_entries_table.php` (`BR-18`–`BR-22`, `BR-04`)

| Columna | Tipo PostgreSQL | Nulabilidad / Default | Restricción / Índice |
|---|---|---|---|
| `id` | `bigint` identity | `NOT NULL` | PK |
| `patient_id` | `bigint` | `NOT NULL` | FK `waiting_room_entries_patient_id_foreign` → `patients(id)` `ON DELETE RESTRICT` |
| `service_id` | `bigint` | `NOT NULL` | FK `waiting_room_entries_service_id_foreign` → `services(id)` `ON DELETE RESTRICT` |
| `doctor_id` | `bigint` | `NULL` | FK `waiting_room_entries_doctor_id_foreign` → `users(id)` `ON DELETE RESTRICT` |
| `groomer_name` | `varchar(120)` | `NULL` | `CHECK (groomer_name IS NULL OR btrim(groomer_name) <> '')` (`waiting_room_entries_groomer_name_not_blank_check`) |
| `checked_in_by` | `bigint` | `NOT NULL` | FK `waiting_room_entries_checked_in_by_foreign` → `users(id)` `ON DELETE RESTRICT` |
| `priority` | `smallint` | `NOT NULL` default `1` | `CHECK (priority IN (1, 2, 3))` (`waiting_room_entries_priority_check`) |
| `status` | `varchar(24)` | `NOT NULL` default `'waiting'` | `CHECK (status IN ('waiting', 'in_consultation', 'completed', 'cancelled', 'no_show'))` (`waiting_room_entries_status_check`) |
| `notes` | `text` | `NULL` | — |
| `checked_in_at` | `timestamptz` | `NOT NULL` default `CURRENT_TIMESTAMP` | — |
| `called_at` | `timestamptz` | `NULL` | `CHECK (called_at IS NULL OR called_at >= checked_in_at)` (`waiting_room_entries_called_at_check`) |
| `completed_at` | `timestamptz` | `NULL` | `CHECK (completed_at IS NULL OR (called_at IS NOT NULL AND completed_at >= called_at))` (`waiting_room_entries_completed_at_check`) |
| `cancelled_at` | `timestamptz` | `NULL` | `CHECK (cancelled_at IS NULL OR cancelled_at >= checked_in_at)` (`waiting_room_entries_cancelled_at_check`) |
| `created_at`, `updated_at` | `timestamptz` | `NULL` | — |

*(La exclusión mutua entre `doctor_id` y `groomer_name` se refuerza con `CHECK (NOT (doctor_id IS NOT NULL AND groomer_name IS NOT NULL))`, constraint `waiting_room_entries_single_assignee_check`.)*

#### Índices `UNIQUE` parciales obligatorios (fuente de verdad de invariantes)

1. **BR-18 — Una mascota tiene como máximo una entrada activa (`waiting`, `in_consultation`):**
   ```sql
   CREATE UNIQUE INDEX waiting_room_entries_active_patient_unique
       ON waiting_room_entries (patient_id)
       WHERE status IN ('waiting', 'in_consultation');
   ```
2. **BR-22 — Un médico tiene como máximo una entrada `in_consultation` simultánea:**
   ```sql
   CREATE UNIQUE INDEX waiting_room_entries_busy_doctor_unique
       ON waiting_room_entries (doctor_id)
       WHERE status = 'in_consultation' AND doctor_id IS NOT NULL;
   ```

#### Índices de lectura para `wire:poll.5s.visible` y `AccessiblePatientsQuery` (meta `p95 < 300 ms`)

1. **Fila del médico (`docs/CONSTITUTION.md` §7, `BR-20`, `DoctorQueueQuery`):**
   ```sql
   CREATE INDEX waiting_room_entries_doctor_queue_idx
       ON waiting_room_entries (doctor_id, status, priority DESC, checked_in_at ASC);
   ```
   Cubre `WHERE doctor_id = $1 AND status = 'waiting' ORDER BY priority DESC, checked_in_at ASC` y la lectura del paciente actual (`status = 'in_consultation'`) sin ordenamiento en memoria.
2. **Tablero completo activo y urgencias abiertas (`BR-20`, `DEC-19`, `WaitingRoomBoardQuery`):**
   ```sql
   CREATE INDEX waiting_room_entries_active_board_idx
       ON waiting_room_entries (status, priority DESC, checked_in_at ASC)
       WHERE status IN ('waiting', 'in_consultation');
   ```
   Al ser parcial, mantiene tamaño constante (solo las decenas de pacientes activos) independientemente del histórico acumulado.
3. **Columna «Atendidos hoy» y KPI «Atendidos» (rango del día en TZ de la clínica):**
   ```sql
   CREATE INDEX waiting_room_entries_completed_at_idx
       ON waiting_room_entries (completed_at DESC, doctor_id)
       WHERE status = 'completed';
   ```
4. **Aislamiento de cartera médica (`BR-04`, `AccessiblePatientsQuery`):**
   ```sql
   CREATE INDEX waiting_room_entries_doctor_patient_idx
       ON waiting_room_entries (doctor_id, patient_id)
       WHERE doctor_id IS NOT NULL AND status IN ('waiting', 'in_consultation', 'completed');
   ```
   Permite que el `WHERE EXISTS (...)` de `AccessiblePatientsQuery` y `PatientPolicy::view()` resuelva por *Index Only Scan* sin N+1 ni *sequential scans*.

#### Estrategia de concurrencia (PostgreSQL 18, Zero-DevOps)

| Operación | Mecanismo en PostgreSQL | Contención resuelta |
|---|---|---|
| `CheckInPatientAction` (`BR-18`) | `DB::transaction()` + índice `waiting_room_entries_active_patient_unique` | Dos check-ins simultáneos para la misma mascota: solo uno inserta; el segundo captura SQLSTATE `23505` (nombre de índice) → `PatientAlreadyInWaitingRoomException`. |
| `CallPatientAction` (`BR-22`, `DEC-19`) | `DB::transaction()` + `SELECT ... FOR UPDATE` sobre la entrada objetivo + índice `waiting_room_entries_busy_doctor_unique` + 1 reintento ante `40001` | (1) Dos médicos llaman la misma urgencia sin asignar (`DEC-19 = B`): el segundo espera el lock de fila, relee `status = in_consultation` con otro `doctor_id` y rechaza con `InvalidStateTransitionException` sin pisar la asignación. (2) Un mismo médico intenta llamar dos pacientes simultáneamente: el segundo falla en `waiting_room_entries_busy_doctor_unique` (`23505`) → `DoctorBusyException`. |
| `TransitionWaitingEntryAction` (`BR-21`) | `DB::transaction()` + `SELECT ... FOR UPDATE` sobre la entrada | Impide transiciones concurrentes contradictorias (p. ej. cancelar mientras el médico llama) y rechaza estados inválidos con `InvalidStateTransitionException`. Nunca permite saltar `CallPatientAction` para servicios clínicos. |
| `ReassignWaitingEntryAction` (`BR-22`) | `DB::transaction()` + `SELECT ... FOR UPDATE` sobre la entrada | Impide reasignar una entrada que acaba de pasar a `in_consultation` o estado terminal (`InvalidStateTransitionException`). |

#### Mapa obligatorio de constraints PostgreSQL → SQLSTATE para tests RED (`AGENTS.md` §6)

| Tabla | Constraint / Índice | Condición violada | SQLSTATE exacto |
|---|---|---|---|
| `waiting_room_entries` | `waiting_room_entries_active_patient_unique` | segunda entrada con `status IN ('waiting', 'in_consultation')` para el mismo `patient_id` | `23505` |
| `waiting_room_entries` | `waiting_room_entries_busy_doctor_unique` | segunda entrada con `status = 'in_consultation'` para el mismo `doctor_id` no nulo | `23505` |
| `waiting_room_entries` | `waiting_room_entries_priority_check` | `priority` fuera de `{1, 2, 3}` | `23514` |
| `waiting_room_entries` | `waiting_room_entries_status_check` | `status` fuera de `WaitingRoomStatus` | `23514` |
| `waiting_room_entries` | `waiting_room_entries_groomer_name_not_blank_check` | `groomer_name` vacío o solo espacios | `23514` |
| `waiting_room_entries` | `waiting_room_entries_single_assignee_check` | `doctor_id` y `groomer_name` ambos no nulos | `23514` |
| `waiting_room_entries` | `waiting_room_entries_called_at_check` | `called_at < checked_in_at` | `23514` |
| `waiting_room_entries` | `waiting_room_entries_completed_at_check` | `completed_at` sin `called_at` o `completed_at < called_at` | `23514` |
| `waiting_room_entries` | `waiting_room_entries_cancelled_at_check` | `cancelled_at < checked_in_at` | `23514` |
| `waiting_room_entries` | `patient_id` / `service_id` / `checked_in_by` `NOT NULL` | insertar fila omitiendo columna obligatoria | `23502` |
| `waiting_room_entries` | `waiting_room_entries_*_foreign` | FK apuntando a registro inexistente | `23503` |
| `waiting_room_entries` | `waiting_room_entries_*_foreign` (`ON DELETE RESTRICT`) | intentar borrar un `patient`, `service` o `user` referenciado | `23001` |

*(Lección de `004-directory.md` §6.4 aplicada: en PostgreSQL `ON DELETE RESTRICT` emite `23001` y valor hijo inexistente emite `23503`.)*

---

### 4.2 Contratos PHP 8.5 / Laravel 13

#### Enums (`app/Enums/`)

1. **`App\Enums\WaitingRoomStatus`** (`string`):
   - `Waiting = 'waiting'` (`En espera`)
   - `InConsultation = 'in_consultation'` (`En consulta`)
   - `Completed = 'completed'` (`Atendido`)
   - `Cancelled = 'cancelled'` (`Cancelado`)
   - `NoShow = 'no_show'` (`No asistió`)
   - Métodos:
     - `label(): string`
     - `isActive(): bool` → `in_array($this, [self::Waiting, self::InConsultation], true)`
     - `isTerminal(): bool` → `! $this->isActive()`
     - `canTransitionTo(self $target): bool`:
       - `Waiting` → `InConsultation`, `Cancelled`, `NoShow`
       - `InConsultation` → `Completed`
       - Resto → `false`
     - `values(): list<string>`

2. **`App\Enums\WaitingRoomPriority`** (`int`):
   - `Normal = 1` (`Normal`)
   - `Priority = 2` (`Prioritario`)
   - `Urgent = 3` (`Urgencia`)
   - Métodos:
     - `label(): string`
     - `isUrgent(): bool` → `$this === self::Urgent`
     - `options(): array<int, string>`

3. **`App\Enums\Permission`** (se agregan al catálogo único existente):
   - `PatientsViewAll = 'patients.view_all'` *(permite ver toda la cartera aunque `doctor_patient_isolation = true`)*
   - `WaitingRoomView = 'waiting_room.view'` *(acceder a la pantalla de Sala de espera / Mi fila)*
   - `WaitingRoomViewAll = 'waiting_room.view_all'` *(ver el tablero completo de todos los responsables)*
   - `WaitingRoomCheckIn = 'waiting_room.check_in'` *(registrar entradas en sala)*
   - `WaitingRoomCall = 'waiting_room.call'` *(llamar pacientes asignados o urgencias abiertas y finalizar la propia consulta)*
   - `WaitingRoomReassign = 'waiting_room.reassign'` *(reasignar entradas en estado `waiting`)*
   - `WaitingRoomManage = 'waiting_room.manage'` *(cancelar, marcar `no_show` y operar entradas no clínicas como peluquería y `other` sin médico)*

4. **Matriz de permisos en `Database\Seeders\RolesAndPermissionsSeeder`:**

| Permiso | `admin` | `manager` | `reception` | `doctor` | `owner` |
|---|:---:|:---:|:---:|:---:|:---:|
| *(Permisos existentes de F0 y 004)* | sin cambios | sin cambios | sin cambios | sin cambios | — |
| `patients.view_all` | Sí | Sí | Sí | — | — |
| `waiting_room.view` | Sí | Sí | Sí | Sí | — |
| `waiting_room.view_all` | Sí | Sí | Sí | — | — |
| `waiting_room.check_in` | Sí | Sí | Sí | — | — |
| `waiting_room.call` | Sí | — | — | Sí | — |
| `waiting_room.reassign` | Sí | Sí | Sí | Sí | — |
| `waiting_room.manage` | Sí | Sí | Sí | — | — |

*(Nota sobre `admin` con `waiting_room.call`: como `admin` recibe `Permission::cases()`, la Action `CallPatientAction` verifica además `DoctorEligibility::isActiveDoctor($actor)` al tomar una urgencia abierta, o que `$actor->is($entry->doctor)` para entradas asignadas; así un `admin` sin rol `doctor` no puede hacerse pasar por médico al reclamar urgencias.)*

#### Settings (`app/Settings/`)
- **`App\Settings\ClinicalSettings`** (`final class extends Settings`):
  - `public bool $doctor_patient_isolation;`
  - `public static function group(): string { return 'clinical'; }`
  - Autodescubierta automáticamente por `config/settings.php` (`auto_discover_settings => [app_path('Settings')]`).

#### Models (`app/Models/`)
- **`App\Models\WaitingRoomEntry`**:
  - `#[Fillable(['patient_id', 'service_id', 'doctor_id', 'groomer_name', 'checked_in_by', 'priority', 'status', 'notes', 'checked_in_at', 'called_at', 'completed_at', 'cancelled_at'])]`.
  - `casts()`:
    - `'priority' => WaitingRoomPriority::class`
    - `'status' => WaitingRoomStatus::class`
    - `'checked_in_at' => 'immutable_datetime'`
    - `'called_at' => 'immutable_datetime'`
    - `'completed_at' => 'immutable_datetime'`
    - `'cancelled_at' => 'immutable_datetime'`
  - Relaciones tipadas:
    - `patient(): BelongsTo<Patient, $this>`
    - `service(): BelongsTo<Service, $this>`
    - `doctor(): BelongsTo<User, $this>` *(FK `doctor_id`)*
    - `checkedInBy(): BelongsTo<User, $this>` *(FK `checked_in_by`)*
- **`App\Models\Patient`**:
  - Agrega `waitingRoomEntries(): HasMany<WaitingRoomEntry, $this>`.

#### Support (`app/Support/`)
- **`App\Support\WaitingRoom\DoctorEligibility`** (`final class`):
  - `isActiveDoctor(User $user): bool`: verifica `$user->isActive()` y `$user->roles()->where('name', RoleName::Doctor->value)->exists()` (o sobre la relación ya cargada sin lazy load). Nunca usa `hasRole()`.
- **`App\Support\WaitingRoom\WaitingRoomConflict`** (`final class`):
  - Mapea `QueryException` con SQLSTATE `23505`:
    - Si contiene `waiting_room_entries_active_patient_unique` → `PatientAlreadyInWaitingRoomException::forPatient($patientId)`.
    - Si contiene `waiting_room_entries_busy_doctor_unique` → `DoctorBusyException::forDoctor($doctorId)`.
    - Cualquier otro error se devuelve intacto sin enmascarar fallos reales.
- **`App\Support\Audit\AuditActionLabel`**:
  - Conserva `'settings.updated' => 'Ajustes de la clínica editados'` o generaliza a `'Ajustes editados'` (verificar si algún test de F0 afirma la cadena literal exacta antes de tocar la etiqueta existente; `clinical_settings` usa la misma clave `'settings.updated'` de `BR-62`).

#### DTOs (`app/DTOs/`, todos `final readonly`)
- **`App\DTOs\Settings\ClinicalSettingsData`**:
  - `public bool $doctorPatientIsolation`
  - `public static function fromForm(array $data): self`
- **`App\DTOs\WaitingRoom\CheckInPatientData`**:
  - `public int $patientId`
  - `public int $serviceId`
  - `public int $priority` *(o `WaitingRoomPriority` — recibir `int|WaitingRoomPriority` en `fromForm` y validar `{1, 2, 3}` para que `BR-19` rechace con `ValidationException` valores fuera de rango)*
  - `public ?int $doctorId = null`
  - `public ?string $groomerName = null`
  - `public ?string $notes = null`
  - `public static function fromForm(array $data): self`
- **`App\DTOs\WaitingRoom\ReassignWaitingEntryData`**:
  - `public int $doctorId`
- **`App\DTOs\WaitingRoom\TransitionWaitingEntryData`**:
  - `public WaitingRoomStatus $targetStatus`

#### Exceptions (`app/Exceptions/Domain/`, extienden `DomainException` con `public const RULE`)

| Excepción | `public const RULE` | Constructores estáticos |
|---|---|---|
| `PatientAlreadyInWaitingRoomException` | `'BR-18'` | `forPatient(int $patientId)` |
| `InvalidStateTransitionException` | `'BR-21'` | `between(WaitingRoomStatus $from, WaitingRoomStatus $to)` · `notWaitingForReassignment(WaitingRoomStatus $current)` |
| `DoctorBusyException` | `'BR-22'` | `forDoctor(int $doctorId)` |

*(Conforme a `docs/business/BUSINESS_RULES.md` línea 51, `CheckInPatientAction` lanza `Illuminate\Validation\ValidationException` para infracciones de `BR-19`: servicio inexistente o archivado, prioridad fuera de `{1, 2, 3}`, falta de médico en servicio clínico no urgente, médico inactivo o sin elegibilidad, o falta de peluquero en servicio de peluquería. `ReassignWaitingEntryAction` también lanza `ValidationException` si el destino está inactivo o no es médico elegible.)*

#### Actions (`app/Actions/`, todas `final`, método único `execute()`, sin Filament/Livewire/Request)

1. **`App\Actions\Settings\UpdateClinicalSettingsAction::execute(User $actor, ClinicalSettingsData $data): ClinicalSettings`** (`BR-04`, `BR-62`, `BR-57`)
   - Autoriza `Gate::forUser($actor)->authorize('manage', ClinicalSettings::class)`.
   - Dentro de `DB::transaction()`: captura snapshot `before`, guarda `$this->settings->doctor_patient_isolation = $data->doctorPatientIsolation`, llama `$this->settings->save()` y registra `$this->audit->recordSingleton($actor, 'settings.updated', 'clinical_settings', $before, $after)`.

2. **`App\Actions\WaitingRoom\CheckInPatientAction::execute(User $actor, CheckInPatientData $data): WaitingRoomEntry`** (`BR-18`, `BR-19`, `BR-61`)
   - Autoriza `Gate::forUser($actor)->authorize('create', WaitingRoomEntry::class)` (`waiting_room.check_in`).
   - Valida prioridad (`WaitingRoomPriority::tryFrom($data->priority)`) → `ValidationException` (`priority`).
   - Verifica existencia del paciente (`Patient::query()->whereKey($data->patientId)->exists()`) → `ValidationException` (`patient_id`).
   - Busca servicio activo (`Service::query()->whereKey($data->serviceId)->first()`, excluye soft-deleted) → `ValidationException` (`service_id`).
   - Valida responsable según `$service->category` y decisiones resueltas:
     - `ServiceCategory::Clinical`:
       - Si `$data->doctorId === null`: solo válido si `$priority === WaitingRoomPriority::Urgent` (`DEC-19 = B`); en cualquier otro caso → `ValidationException` (`doctor_id`).
       - Si `$data->doctorId !== null`: busca `User::query()->with('roles')->find($data->doctorId)`; exige que exista y cumpla `DoctorEligibility::isActiveDoctor($doctor)` (rechaza desactivados `BR-61`, `owner` o personal sin rol médico) → `ValidationException` (`doctor_id`).
       - Exige `$groomerName === null`.
     - `ServiceCategory::Grooming` (`DEC-01 = A`):
       - Exige `trim((string) $data->groomerName) !== ''` (máx. 120 caracteres) y `$data->doctorId === null` → `ValidationException` (`groomer_name`).
     - `ServiceCategory::Other`:
       - Responsable opcional: `doctor_id` puede ser `null` (operado por recepción/gestión con `waiting_room.manage`), o un médico activo validado con `DoctorEligibility::isActiveDoctor`; `$groomerName` debe ser `null`.
   - Normaliza `notes` (`trim`, vacío → `null`, máx. 500 caracteres).
   - Dentro de `DB::transaction()`: crea `WaitingRoomEntry` con `status = WaitingRoomStatus::Waiting`, `checked_in_by = $actor->getKey()`, `checked_in_at = now()`.
   - Captura `QueryException` → `WaitingRoomConflict::translate($e, patientId: $data->patientId)` → `PatientAlreadyInWaitingRoomException` (`23505`).

3. **`App\Actions\WaitingRoom\CallPatientAction::execute(User $actor, WaitingRoomEntry $entry): WaitingRoomEntry`** (`BR-21`, `BR-22`, `BR-61`, `DEC-19`)
   - Autoriza `Gate::forUser($actor)->authorize('call', $entry)` (`waiting_room.call` + titularidad preliminar).
   - Verifica `$actor->isActive()` (guarda defensiva `BR-61`).
   - Ejecuta `DB::transaction()` (con **1 reintento automático** si PostgreSQL responde SQLSTATE `40001`, `docs/CONSTITUTION.md` §6):
     1. Relee con bloqueo de fila: `$locked = WaitingRoomEntry::query()->with('service')->whereKey($entry->getKey())->lockForUpdate()->firstOrFail()`.
     2. Verifica estado: si `$locked->status !== WaitingRoomStatus::Waiting`, lanza `InvalidStateTransitionException::between($locked->status, WaitingRoomStatus::InConsultation)`.
     3. Verifica titularidad post-lock (`BR-22`):
        - Si `$locked->doctor_id !== null`: exige `$locked->doctor_id === $actor->getKey()`; si no coincide, lanza `AuthorizationException`.
        - Si `$locked->doctor_id === null`: exige `DEC-19 = B`, `$locked->priority === WaitingRoomPriority::Urgent`, `$locked->service->category === ServiceCategory::Clinical` y `DoctorEligibility::isActiveDoctor($actor)` (si no, lanza `AuthorizationException`); asigna `$locked->doctor_id = $actor->getKey()`.
     4. Verifica si `$actor` ya tiene una entrada `in_consultation` (para fallo temprano amigable) → `DoctorBusyException::forDoctor($actor->getKey())`.
     5. Actualiza `$locked->status = WaitingRoomStatus::InConsultation`, `$locked->called_at = now()` y guarda.
   - Captura `QueryException` (`23505` sobre `waiting_room_entries_busy_doctor_unique`) → `DoctorBusyException::forDoctor($actor->getKey())`.

4. **`App\Actions\WaitingRoom\TransitionWaitingEntryAction::execute(User $actor, WaitingRoomEntry $entry, TransitionWaitingEntryData $data): WaitingRoomEntry`** (`BR-21`)
   - Autoriza `Gate::forUser($actor)->authorize('transition', [$entry, $data->targetStatus])`.
   - **No permite saltar `BR-22`:** si `$data->targetStatus === WaitingRoomStatus::InConsultation` y `$entry->service->category === ServiceCategory::Clinical`, delega en `CallPatientAction::execute($actor, $entry)` (o exige su misma verificación de titularidad + candado único de médico ocupado). Para peluquería (`DEC-01 = A`) y `other` sin médico, permite a recepción/gestión (`waiting_room.manage`) mover `waiting → in_consultation → completed`.
   - Dentro de `DB::transaction()` + `lockForUpdate()`:
     1. Relee `$locked = WaitingRoomEntry::query()->with('service')->whereKey($entry->getKey())->lockForUpdate()->firstOrFail()`.
     2. Verifica `$locked->status->canTransitionTo($data->targetStatus)`; si falla, lanza `InvalidStateTransitionException::between($locked->status, $data->targetStatus)`.
     3. Aplica timestamps consistentes:
        - `InConsultation`: `called_at = now()`
        - `Completed`: `completed_at = now()`
        - `Cancelled` | `NoShow`: `cancelled_at = now()`
     4. Guarda y retorna `$locked`.

5. **`App\Actions\WaitingRoom\ReassignWaitingEntryAction::execute(User $actor, WaitingRoomEntry $entry, ReassignWaitingEntryData $data): WaitingRoomEntry`** (`BR-22`, `BR-61`)
   - Autoriza `Gate::forUser($actor)->authorize('reassign', $entry)` (`waiting_room.reassign`; si el actor no tiene `waiting_room.view_all`, solo puede reasignar entradas donde `$entry->doctor_id === $actor->getKey()`).
   - Valida el médico destino: existe y cumple `DoctorEligibility::isActiveDoctor($targetDoctor)` (`deactivated_at IS NULL`, `BR-61`) → `ValidationException` (`doctor_id`).
   - Dentro de `DB::transaction()` + `lockForUpdate()`:
     1. Relee `$locked = WaitingRoomEntry::query()->with('service')->whereKey($entry->getKey())->lockForUpdate()->firstOrFail()`.
     2. Exige `$locked->status === WaitingRoomStatus::Waiting`; si no, lanza `InvalidStateTransitionException::notWaitingForReassignment($locked->status)`.
     3. Exige que el servicio admita médico (`$locked->service->category !== ServiceCategory::Grooming`) → `ValidationException`.
     4. Actualiza `$locked->doctor_id = $targetDoctor->getKey()` y guarda.

#### Queries (`app/Queries/`)

1. **`App\Queries\WaitingRoom\DoctorQueueQuery`** (`BR-20`, `BR-22`, `DEC-19`):
   - `waitingFor(User $doctor, bool $includeOpenUrgencies = false): Builder<WaitingRoomEntry>`:
     - `with(['patient.owner', 'service', 'doctor'])` (cero lazy loading).
     - `where('status', WaitingRoomStatus::Waiting->value)`.
     - Si `$includeOpenUrgencies` (`DEC-19 = B`): agrupa `where('doctor_id', $doctor->getKey())->orWhere(fn ($q) => $q->whereNull('doctor_id')->where('priority', WaitingRoomPriority::Urgent->value))`; si `false`: solo `where('doctor_id', $doctor->getKey())`.
     - `orderByDesc('priority')->orderBy('checked_in_at')->orderBy('id')`.
   - `currentInConsultationFor(User $doctor): ?WaitingRoomEntry`:
     - `with(['patient.owner', 'service', 'doctor'])`, `where('doctor_id', $doctor->getKey())`, `where('status', WaitingRoomStatus::InConsultation->value)`, `first()`.
   - `completedTodayCountFor(User $doctor, string $timezone): int`:
     - Cuenta `status = completed` con `completed_at` dentro del día local de `$timezone` (convertido a UTC para usar el índice `waiting_room_entries_completed_at_idx`).

2. **`App\Queries\WaitingRoom\WaitingRoomBoardQuery`** (`BR-20`, pantalla 05):
   - `activeEntries(?int $doctorId = null, ?ServiceCategory $category = null): Collection<int, WaitingRoomEntry>`:
     - Una sola query con `with(['patient.owner', 'service', 'doctor'])`, `whereIn('status', ['waiting', 'in_consultation'])`, filtros opcionales y `orderByDesc('priority')->orderBy('checked_in_at')->orderBy('id')`. Luego se particiona en PHP en `waiting` y `in_consultation` (evita duplicar consultas por poll).
   - `completedToday(string $timezone, ?int $doctorId = null, ?ServiceCategory $category = null): Collection<int, WaitingRoomEntry>`:
     - `with(['patient.owner', 'service', 'doctor'])`, `where('status', 'completed')`, `whereBetween('completed_at', [$startUtc, $endUtc])`, `orderByDesc('completed_at')`, `limit(50)`.
   - `activeCountsByAssignee(): array` *(contadores de los tabs «Todos · N», «Dra. Rincón · N», «Peluquería · N» con una única consulta agregada `GROUP BY` sobre `status IN ('waiting', 'in_consultation')`, usando el índice parcial activo)*.

3. **`App\Queries\WaitingRoom\ActiveDoctorsQuery`** (`BR-19`, `BR-61`):
   - `builder(): Builder<User>`: usuarios con `whereNull('deactivated_at')` y `whereHas('roles', fn ($q) => $q->where('name', RoleName::Doctor->value))`, `orderBy('name')`. Reutilizable en F2a (donde se sumará `whereHas('doctorProfile')`).

4. **`App\Queries\Clinical\AccessiblePatientsQuery`** (`BR-04`):
   - `forUser(User $actor): Builder<Patient>`:
     - Base: `Patient::query()->with('owner')`.
     - Si `! $actor->checkPermissionTo(Permission::PatientsView->value)`:
       - Si es tutor (tiene fila `owners`), devuelve solo sus mascotas (`whereHas('owner', fn ($q) => $q->where('user_id', $actor->getKey()))`, coherente con `BR-03`). Si no, `whereRaw('1 = 0')`.
     - Si `$actor->checkPermissionTo(Permission::PatientsViewAll->value)` **o** `! app(ClinicalSettings::class)->doctor_patient_isolation`:
       - Retorna todos los pacientes.
     - Si `doctor_patient_isolation === true` y el actor tiene `patients.view` pero no `patients.view_all`:
       - Filtra con `whereExists` sobre `waiting_room_entries`:
         ```php
         $query->whereExists(function ($sub) use ($actor): void {
             $sub->selectRaw('1')
                 ->from('waiting_room_entries')
                 ->whereColumn('waiting_room_entries.patient_id', 'patients.id')
                 ->where('waiting_room_entries.doctor_id', $actor->getKey())
                 ->whereIn('waiting_room_entries.status', [
                     WaitingRoomStatus::Waiting->value,
                     WaitingRoomStatus::InConsultation->value,
                     WaitingRoomStatus::Completed->value,
                 ]);
         });
         ```
       - *(En F2a se agrega `OR EXISTS` sobre `appointments` y en F3 sobre `consultations`, manteniendo exactamente el mismo contrato de `AccessiblePatientsQuery`.)*

---

### 4.3 Seguridad y lecciones de Filament 5 (`docs/CONSTITUTION.md` §4)

1. **Policies 100 % explícitas:**
   - **`App\Policies\WaitingRoomEntryPolicy`**: declara explícitamente las 8 habilidades estándar (`viewAny`, `view`, `create`, `update`, `delete`, `deleteAny`, `restore`, `forceDelete`) más las de dominio (`call`, `reassign`, `transition`):
     - `viewAny(User $actor)`: `waiting_room.view`
     - `view(User $actor, WaitingRoomEntry $entry)`: `waiting_room.view_all` **o** (`waiting_room.view` y (`$entry->doctor_id === $actor->getKey()` o urgencia abierta si `DEC-19 = B`))
     - `create(User $actor)`: `waiting_room.check_in`
     - `update(User $actor, WaitingRoomEntry $entry)`: `false` *(las mutaciones solo pasan por `call`, `reassign` y `transition`)*
     - `delete`, `deleteAny`, `restore`, `forceDelete`: `false` *(las entradas de sala nunca se borran; se cancelan o marcan `no_show`)*
     - `call(User $actor, WaitingRoomEntry $entry)`: `waiting_room.call` **y** (`$entry->doctor_id === $actor->getKey()` **o** (`DEC-19 = B` && `$entry->doctor_id === null` && `$entry->priority === WaitingRoomPriority::Urgent` && `DoctorEligibility::isActiveDoctor($actor)`))
     - `reassign(User $actor, WaitingRoomEntry $entry)`: `waiting_room.reassign` **y** (`waiting_room.view_all` **o** `$entry->doctor_id === $actor->getKey()`)
     - `transition(User $actor, WaitingRoomEntry $entry, WaitingRoomStatus $target)`:
       - Para `Completed`: si `$entry->doctor_id !== null`, exige `waiting_room.call` y `$entry->doctor_id === $actor->getKey()`; si no tiene médico (`grooming` en `DEC-01 = A` o `other` sin médico), exige `waiting_room.manage`.
       - Para `Cancelled` | `NoShow`: exige `waiting_room.manage` (recepción/gerente/admin).
       - Para `InConsultation`: si tiene médico o es servicio clínico, exige `call($actor, $entry)`; si es `grooming` (`DEC-01 = A`) o `other` sin médico, exige `waiting_room.manage`.
   - **`App\Policies\ClinicalSettingsPolicy`**: `manage(User $actor)` → `Permission::SettingsManage`.
   - **`App\Policies\PatientPolicy` (extensión `BR-04`)**:
     - `view(User $actor, Patient $patient)`:
       - Si tiene `patients.view_all` → `true`.
       - Si tiene `patients.view`: si `ClinicalSettings::$doctor_patient_isolation === false` → `true`; si es `true` → verifica existencia en `waiting_room_entries` asignada a `$actor` (mismo criterio que `AccessiblePatientsQuery`, sin lazy loading).
       - Si no tiene `patients.view`: mantiene intacta la rama de ownership de `BR-03` (`Owner::query()->whereKey($patient->owner_id)->where('user_id', $actor->getKey())->exists()`).
     - `PatientResource::getEloquentQuery()` delega en `app(AccessiblePatientsQuery::class)->forUser($actor)` para que tanto el listado como `resolveRecord()` en `/vet/patients/{record}/edit` respeten `BR-04`.
2. **Protección contra claves no numéricas (`22P02` → 404):**
   - `PatientResource` mantiene `ResolvesNumericRecord` en sus páginas `{record}`.
   - Las acciones Livewire de `WaitingRoomBoard` y `QuickCheckIn` aceptan parámetros estrictamente tipados (`int $entryId`) y resuelven vía `findOrFail()`, sin construir consultas SQL con strings arbitrarios.
3. **Caché de Spatie en seeders (`WithoutModelEvents`):**
   - `RolesAndPermissionsSeeder` conserva las tres llamadas explícitas a `PermissionRegistrar::forgetCachedPermissions()`.
   - Se amplía `tests/Feature/Settings/DbSeedCommandTest.php` con un test ejecutando `artisan db:seed` sobre BD vacía (sin `beforeEach`) verificando todos los permisos nuevos de `waiting_room.*` y `patients.view_all`.
4. **Autorización probada contra backend y cumplimiento de `tests/Arch`:**
   - Toda prueba de autorización invoca las Actions y Policies directamente (además de los tests HTTP/Livewire).
   - Cero `hasRole`/`hasAnyRole`/`Gate::before` (`NoRoleChecksTest`), cero `DB::` en `App\Filament` y `App\Livewire` (`ArchitectureTest` — extender la regla si hace falta para cubrir `App\Livewire`), cero lazy loading (`Model::preventLazyLoading()`).

---

### 4.4 UI en Filament 5 basada en prototipos (`docs/design/DESIGN.md` §4 y §5)

#### Prototipos de referencia obligatorios
- **Pantalla `05 · Recepción · Sala de espera`:** `docs/design/05-recepcion-sala-espera.html` (escritorio, tablero de 3 columnas + panel lateral de «Check-in rápido» + tabs de filtro por responsable + indicador «En vivo · se actualiza cada 5 s»).
- **Pantalla `06 · Médico · Mi fila`:** `docs/design/06-medico-mi-fila.html` (móvil primero, 390 px expandible: cabecera del médico con pill «En vivo», KPIs del día, `HeroCard` del paciente `EN CONSULTA` con botón «Finalizar atención», lista «Siguen en mi fila» ordenada por prioridad y llegada con `QueueCard` y botón «Llamar a consulta» deshabilitado con explicación cuando el médico ya atiende a un paciente).
- **Componente `QueueCard` (`docs/design/DESIGN.md` §4):** Blade reutilizable (`resources/views/components/waiting-room/queue-card.blade.php`) que renderiza `StatusChip` de prioridad (`Urgencia` con borde `#E8A39C` / `--state-urgent-border`, `Prioritario` ámbar, `Normal` cielo), tiempo de espera relativo, nombre de mascota + raza, tutor, servicio · responsable (o chip/texto **«Urgencia sin asignar»** cuando `doctor_id === null` bajo `DEC-19 = B`), nota opcional en `--brand-affection-soft` y botones de acción según permisos.

#### Ajustes controlados frente a los prototipos (mandan las BRs y el alcance F1, `DESIGN.md` §9)

| Elemento del prototipo | Qué dice la BR / alcance F1 | Comportamiento implementado en `005-waiting-room` |
|---|---|---|
| `05`: botón «Llamar a consulta» en tarjetas vistas por recepción | `BR-22`: **solo el médico asignado llama al paciente** | En la vista de recepción (sin `waiting_room.call`) las tarjetas en `En espera` ofrecen **Reasignar**, **No asistió** y **Cancelar** (y en peluquería `DEC-01 = A`, **Iniciar atención**). El botón **Llamar a consulta** solo se muestra/habilita al médico autorizado con `waiting_room.call`. |
| `05`: 3.ª columna «Por cobrar» + botón «Cobrar · Bs. ...» | Caja (`BR-23`, `BR-36`–`BR-40`) llega en **F4** | En F1 la 3.ª columna se titula **`Atendidos hoy`** (`status = completed` del día actual en `ClinicSettings::timezone`), sin importes ni botón de cobro. |
| `05`: «cita 10:30» y `06`: «Próximas citas de hoy» + KPI «Citas más» | Agenda (`appointments`) llega en **F2a** | En F1 el subtítulo de check-in es «Ingreso a sala sin cita» y la vista «Mi fila» muestra 2 KPIs reales (`En espera`, `Atendidos hoy`) + `Urgencias abiertas` si `DEC-19 = B`, omitiendo el bloque de citas hasta F2a. |
| `05`/`06`: botones «Ver expediente» / «Abrir expediente» y peso «31 kg» / «Consultorio 2» | Consultas (`F3`) y `doctor_profiles` (`F2a`) aún no existen | Se muestran solo datos reales del modelo `Patient` (nombre, especie, raza si existe, edad calculada desde `birthdate` si existe, tutor). No se enlaza a rutas inexistentes ni a `/vet/patients/{id}/edit` para usuarios sin `patients.update` (evita 403). |

#### Arquitectura de página y componentes (Zero-DevOps + Tailwind v4)

1. **`App\Filament\Pages\WaitingRoom`** (`/vet/waiting-room`, ícono `Heroicon::OutlinedQueueList`, etiqueta `Sala de espera`):
   - `canAccess()`: `$user instanceof User && $user->checkPermissionTo(Permission::WaitingRoomView->value)` (sin `hasRole()`).
   - **No lleva `wire:poll` en la página completa.**
   - Determina la vista por permisos (nunca por rol):
     - Si tiene `waiting_room.view_all` y `waiting_room.call` (p. ej. `admin` o staff multi-rol): muestra un `SegmentedControl` para alternar entre **Sala completa** y **Mi fila**.
     - Si solo tiene `waiting_room.view_all` (`reception`, `manager`): muestra **Sala completa** (prototipo `05`) + panel **Check-in rápido** (solo si tiene `waiting_room.check_in`).
     - Si solo tiene `waiting_room.call` (`doctor`): muestra **Mi fila** (prototipo `06`).
2. **`App\Livewire\WaitingRoom\WaitingRoomBoard`** (`implements HasActions, HasSchemas`, `use InteractsWithActions, InteractsWithSchemas`):
   - **Único componente con `wire:poll.5s.visible`** en su contenedor raíz (`docs/CONSTITUTION.md` §7).
   - Escucha `#[On('waiting-room-updated')]` para refrescar de inmediato tras un check-in local sin esperar el ciclo de 5 s.
   - Ejecuta `CallPatientAction`, `TransitionWaitingEntryAction` y `ReassignWaitingEntryAction` traduciendo excepciones de dominio (`DoctorBusyException`, `InvalidStateTransitionException`, `AuthorizationException`, `ValidationException`) a `Notification::make()->danger()` en español (mismo patrón que `HandlesDirectoryActionErrors`).
   - En **Mi fila** (`06`): si el médico ya tiene un paciente `in_consultation`, deshabilita el botón «Llamar a consulta» en las `QueueCard` con la explicación `"Finaliza la atención de <Mascota> para llamar al siguiente."` (`DESIGN.md` §4).
3. **`App\Livewire\WaitingRoom\QuickCheckIn`** (sin `wire:poll`, para nunca interrumpir la escritura ni resetear el formulario):
   - Visible solo con `waiting_room.check_in`.
   - Búsqueda rápida de mascota/tutor (usando índices `pg_trgm` existentes de `004-directory`, `with('owner')` sin N+1), selector de servicio (`ActiveServicesQuery`), control segmentado de prioridad (`Normal` / `Prioritario` / `Urgencia`), selector condicional de médico (`ActiveDoctorsQuery`, con opción «Sin asignar (urgencia abierta)» cuando `priority = 3` y `DEC-19 = B`) o campo de peluquero (`DEC-01`), y campo opcional de observación.
   - Al enviar, invoca `CheckInPatientAction`, limpia el formulario, muestra notificación de éxito y emite `$this->dispatch('waiting-room-updated')`.
4. **`App\Filament\Pages\ManageClinicSettings` (extensión mínima `BR-04` / `BR-62`):**
   - Agrega la sección «Clínica» con el toggle **«Aislamiento de cartera médica»** (`doctor_patient_isolation`) y su texto de ayuda en español, persistido mediante `UpdateClinicalSettingsAction` dentro del guardado de ajustes (o botón propio de la sección clínica) con auditoría `settings.updated`.
5. **Estilos y accesibilidad (`Tailwind CSS v4` + `DESIGN.md` §2, §6 y §7):**
   - Cero colores hex de marca escritos a mano en vistas: todas las clases consumen las CSS vars de `resources/css/tokens.css` y se declaran en `resources/css/filament/vet/theme.css` (con `@source` cubriendo `resources/views/components/waiting-room/**/*` y `resources/views/livewire/**/*`).
   - Textos en español de Venezuela, etiquetas en imperativo (`Ingresar a sala`, `Llamar a consulta`, `Finalizar atención`, `Reasignar`, `No asistió`, `Cancelar`), tiempos en `ClinicSettings::timezone`.
   - Contraste ≥ 4,5:1, botones reales `<button>` con alto ≥ 44–48 px, `role="tablist"` / `aria-selected` / `aria-pressed`, `aria-hidden="true"` en SVG decorativos y foco visible.

---

## 5. Tareas (plan en 5 fases TDD)

> Cada tarea sigue TDD estricto (RED observado → GREEN → refactor).
> Al cerrar **cada fase** se ejecuta obligatoriamente el checklist de `AGENTS.md` §4.4:
> 1. `./vendor/bin/sail artisan test --filter=BR-XX` → `./vendor/bin/sail artisan test` → `./vendor/bin/sail composer types:check` → `./vendor/bin/sail pint --test` *(y `./vendor/bin/sail pnpm build` cuando se modifique CSS/tema)*.
> 2. Un commit convencional con el ID de la regla (sin push ni merge).
> 3. `gentle-ai review assess` sobre el rango de la fase; en fases de **zona roja** o `high`, proponer revisión 4R y esperar confirmación humana.
> 4. `mem_save` de decisiones técnicas y hallazgos no obvios.
> 5. Actualizar §6 Evidencia en este archivo.

### Fase 1 · Permisos, `ClinicalSettings` y esquema PostgreSQL `waiting_room_entries` (`BR-04`, `BR-18`, `BR-19`, `BR-22`, `BR-62`) *(zona roja: permisos, auditoría y constraints de concurrencia)*
*Dependencias: aprobación de la Puerta (`DEC-01`, `DEC-19`, `BR-19/other` y `BR-04` ya resueltas).*

- [x] **1.1 RED · Permisos y seeder sobre BD vacía (`BR-01`, `BR-04`, `BR-18`–`BR-22`):**
  - `it('BR-04 seeds patients.view_all to admin, manager and reception but not doctor')`
  - `it('BR-18 seeds waiting room permissions to admin, manager, reception and doctor according to matrix')`
  - `it('BR-01 db:seed seeds all waiting room permissions on an empty database')` *(en `DbSeedCommandTest`, sin `beforeEach`)*
- [x] **1.2 RED · `ClinicalSettings` y `UpdateClinicalSettingsAction` (`BR-04`, `BR-57`, `BR-62`):**
  - `it('BR-62 forbids updating clinical settings without settings.manage')`
  - `it('BR-62 updates doctor_patient_isolation and audits clinical_settings with before and after values')`
  - `it('BR-57 rolls back clinical settings update if audit logging fails')`
- [x] **1.3 RED · Tabla `waiting_room_entries` y constraints PostgreSQL con SQLSTATE exacto (`BR-18`, `BR-19`, `BR-21`, `BR-22`):**
  - `it('BR-18 enforces one active waiting room entry per patient at database level')` *(SQLSTATE `23505`)*
  - `it('BR-18 allows a new waiting room entry for a patient after the previous one is completed or cancelled')`
  - `it('BR-22 enforces at most one in_consultation entry per doctor at database level')` *(SQLSTATE `23505`)*
  - `it('BR-19 rejects priority and status outside allowed enum values at database level')` *(SQLSTATE `23514`)*
  - `it('BR-19 rejects inconsistent timestamps and dual assignee at database level')` *(SQLSTATE `23514`)*
  - `it('BR-18 restricts deleting patient, service or user referenced by waiting_room_entries')` *(SQLSTATE `23001`)*
  - `it('BR-18 rejects null patient_id, service_id or checked_in_by and unknown foreign keys')` *(SQLSTATE `23502` / `23503`)*
  - Test de reversibilidad de migración (`migrate:rollback` + `migrate`).
- [x] **1.4 GREEN · `Permission`, `RolesAndPermissionsSeeder`, `WaitingRoomStatus`, `WaitingRoomPriority`, `ClinicalSettings`, migración de settings, `ClinicalSettingsPolicy`, `ClinicalSettingsData`, `UpdateClinicalSettingsAction`, migración `create_waiting_room_entries_table` y `WaitingRoomEntry`.**
- [x] **1.5 Cierre Fase 1:** `./vendor/bin/sail artisan test --filter="BR-01|BR-04|BR-18|BR-19|BR-22|BR-62"` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(waiting-room): add permissions, clinical settings and waiting_room_entries schema [BR-18][BR-62]` · `assess` + 4R.

### Fase 2 · Check-in, ordenamiento de fila y aislamiento de cartera (`BR-18`, `BR-19`, `BR-20`, `BR-04`, `BR-61`) *(zona roja: permisos y aislamiento de datos; depende de Fase 1)*

- [x] **2.1 RED · `CheckInPatientAction` (`BR-18`, `BR-19`, `BR-61`):**
  - `it('BR-18 rejects a second active entry for the same patient')` *(test exacto del catálogo → `PatientAlreadyInWaitingRoomException`)*
  - `it('BR-18 forbids check-in without waiting_room.check_in permission')`
  - `it('BR-19 requires a doctor for clinical services and a groomer for grooming')` *(test exacto del catálogo → `ValidationException`)*
  - `it('BR-19 allows an unassigned open urgency when priority is urgent')`
  - `it('BR-19 allows optional doctor for other category services')`
  - `it('BR-19 rejects archived services and priorities outside 1..3')`
  - `it('BR-61 rejects assigning a deactivated doctor on check-in')`
- [x] **2.2 RED · `DoctorQueueQuery` y `WaitingRoomBoardQuery` (`BR-20`):**
  - `it('BR-20 orders queue by priority desc then arrival asc')` *(test exacto del catálogo)*
  - `it('BR-20 excludes non-waiting entries and loads relations without N+1 queries')`
  - `it('BR-20 includes open urgencies in doctor queue when requested under DEC-19')`
- [x] **2.3 RED · `AccessiblePatientsQuery` y `PatientPolicy` (`BR-04`, `BR-03`):**
  - `it('BR-04 hides unassigned patients from doctor when isolation mode is on')` *(test exacto del catálogo)*
  - `it('BR-04 shows assigned patients in waiting, in_consultation and completed to doctor when isolation mode is on')` *(excluido `cancelled` y `no_show`)*
  - `it('BR-04 shows all patients to doctor when isolation mode is off')`
  - `it('BR-04 never hides patients from reception, manager or admin when isolation mode is on')`
  - `it('BR-04 enforces patient isolation in PatientPolicy view and PatientResource query while preserving BR-03 owner access')`
- [x] **2.4 GREEN · `DoctorEligibility`, `WaitingRoomConflict`, `PatientAlreadyInWaitingRoomException`, `CheckInPatientData`, `CheckInPatientAction`, `ActiveDoctorsQuery`, `DoctorQueueQuery`, `WaitingRoomBoardQuery`, `AccessiblePatientsQuery`, actualización de `PatientPolicy` y `PatientResource`.**
- [x] **2.5 Cierre Fase 2:** `./vendor/bin/sail artisan test --filter="BR-04|BR-18|BR-19|BR-20|BR-61"` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(waiting-room): implement patient check-in, queue ordering and doctor isolation [BR-04][BR-18][BR-19][BR-20]` · `assess` + 4R.

### Fase 3 · Transiciones de estado, llamada atómica y reasignación (`BR-21`, `BR-22`, `BR-61`, `DEC-19`) *(zona roja: concurrencia y permisos; depende de Fase 2)*

- [x] **3.1 RED · `TransitionWaitingEntryAction` (`BR-21`):**
  - `it('BR-21 rejects transition from completed back to waiting')` *(test exacto del catálogo → `InvalidStateTransitionException`)*
  - `it('BR-21 rejects invalid transitions from cancelled, no_show and waiting to completed')`
  - `it('BR-21 allows waiting to cancelled and no_show for authorized staff and records cancelled_at')`
  - `it('BR-21 allows in_consultation to completed for assigned doctor and records completed_at')`
  - `it('BR-21 does not allow bypassing BR-22 busy doctor check via TransitionWaitingEntryAction')`
- [x] **3.2 RED · `CallPatientAction` y `ReassignWaitingEntryAction` (`BR-22`, `BR-61`, `DEC-19`):**
  - `it('BR-22 prevents a doctor from having two patients in consultation')` *(test exacto del catálogo → `DoctorBusyException`)*
  - `it('BR-22 allows only the assigned doctor to call their waiting patient')`
  - `it('BR-22 atomically assigns an open urgency to the first doctor who calls it and rejects a second doctor')` *(incluye verificación de contención)*
  - `it('BR-22 allows reception or assigned doctor to reassign a waiting entry to an active doctor')`
  - `it('BR-22 rejects reassigning an entry that is not in waiting status or to a deactivated doctor')`
  - `it('BR-22 forbids a doctor from reassigning another doctor waiting entry')`
  - `it('BR-22 denies all destructive abilities explicitly in WaitingRoomEntryPolicy')`
- [x] **3.3 GREEN · `WaitingRoomEntryPolicy` (8 habilidades estándar + `call`, `reassign`, `transition`), `InvalidStateTransitionException`, `DoctorBusyException`, DTOs, `CallPatientAction`, `TransitionWaitingEntryAction` y `ReassignWaitingEntryAction`.**
- [x] **3.4 Cierre Fase 3:** `./vendor/bin/sail artisan test --filter="BR-21|BR-22|BR-61"` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(waiting-room): enforce state transitions, atomic patient calls and reassignment [BR-21][BR-22]` · `assess` + 4R.

### Fase 4 · Tablero reactivo Filament 5 (`05`/`06`), `QueueCard` y toggle de aislamiento (`BR-04`, `BR-18`–`BR-22`, `wire:poll.5s.visible`) *(depende de Fases 1–3)*

- [x] **4.1 RED · Pantallas Filament/Livewire, polling acotado y seguridad UI:**
  - `it('BR-18 grants access to /vet/waiting-room only to staff with waiting_room.view permission')`
  - `it('BR-18 renders wire:poll.5s.visible only on WaitingRoomBoard and not on the full page or QuickCheckIn')`
  - `it('BR-19 creates a waiting room entry from QuickCheckIn and refreshes the board without N+1 queries')`
  - `it('BR-22 shows Call button only for authorized doctor and disables it when doctor already has a patient in consultation')`
  - `it('BR-22 lets reception reassign, mark no_show and cancel waiting entries without showing Call button')`
  - `it('BR-22 lets doctor call next patient and complete consultation from Mi fila view')`
  - `it('BR-04 toggles doctor_patient_isolation from ManageClinicSettings and audits the change')`
  - Verificar `tests/Arch/ArchitectureTest.php` y `tests/Arch/NoRoleChecksTest.php` en verde (sin `hasRole` ni `DB::` en Filament/Livewire).
- [x] **4.2 GREEN · `App\Filament\Pages\WaitingRoom`, `App\Livewire\WaitingRoom\WaitingRoomBoard`, `App\Livewire\WaitingRoom\QuickCheckIn`, componente `<x-waiting-room.queue-card />`, estilos en `resources/css/filament/vet/theme.css` (usando tokens de `tokens.css`), toggle de `ClinicalSettings` en `ManageClinicSettings` y compilación `./vendor/bin/sail pnpm build`.**
- [x] **4.3 Cierre Fase 4:** `./vendor/bin/sail pnpm build` · `./vendor/bin/sail artisan test --filter="WaitingRoom|BR-04|BR-18|BR-19|BR-20|BR-21|BR-22"` · `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `feat(waiting-room): build reactive Filament waiting room board and doctor queue [BR-18][BR-20][BR-22]` · `assess`.

### Fase 5 · Prueba de carga `k6` (`p95 < 300 ms`) y criterios de salida de F1 *(depende de Fase 4)*

- [x] **5.1 Preparación de datos de carga local (`WaitingRoomLoadSeeder`, solo entorno local/testing, nunca producción):**
  - Siembra 4 médicos activos, 2 recepcionistas, catálogo base de servicios, 200 tutores/mascotas y 1.000 entradas históricas `completed` + 12 entradas activas para probar los índices con volumen realista.
- [x] **5.2 Verificación de planes SQL (`EXPLAIN (ANALYZE, BUFFERS)`):**
  - Confirmar uso de `waiting_room_entries_doctor_queue_idx`, `waiting_room_entries_active_board_idx`, `waiting_room_entries_completed_at_idx` y `waiting_room_entries_doctor_patient_idx` sin *Sequential Scans* en `waiting_room_entries`.
- [x] **5.3 Script `k6` (`tests/Performance/k6/waiting-room-f1.js`):**
  - **Escenario `polling_screens`:** 15 VUs autenticados (recepción + médicos) enviando el ciclo real de actualización del componente `WaitingRoomBoard` cada 5 s durante 60 s (`POST /livewire-.../update`).
  - **Escenario `concurrent_checkins`:** 4 VUs concurrentes ejecutando check-ins reales (pacientes distintos + 1 escenario de colisión controlada verificando respuesta limpia sin 5xx).
  - **Thresholds obligatorios:** `http_req_duration{endpoint:poll}: ['p(95)<300']`, `http_req_duration{endpoint:checkin}: ['p(95)<300']`, `http_req_failed: ['rate<0.01']`, `checks: ['rate>0.99']`.
- [x] **5.4 Ejecución y registro de evidencia de salida F1:**
  - Ejecutado contra Sail (`BASE_URL=http://laravel.test`) con `grafana/k6` en red `veterinaria_sail`: **529/529 checks (100 %)**, **0/274 fallos HTTP (0,00 %)**, `poll` **p95 = 180,68 ms** (`avg 132,57 ms`), `checkin` **p95 = 78,38 ms** (`avg 69,13 ms`).
- [x] **5.5 Cierre Fase 5:** `./vendor/bin/sail artisan test` · `./vendor/bin/sail composer types:check` · `./vendor/bin/sail pint --test` · commit `test(waiting-room): add k6 load test verifying F1 polling p95 target [BR-18][BR-20]` · `assess` · actualizar §6 Evidencia.

---

## 6. Evidencia

| Fase | Test → resultado | Commit | Revisión (`assess` / 4R) |
|---|---|---|---|
| 1 · Permisos, `ClinicalSettings` y esquema `waiting_room_entries` | Fase 1: 25 passed (94 assertions) · suite: **352 passed / 1283 assertions** · `types:check`: 0 errores · `pint --test`: passed | `7794d01` | `assess`: **medium** (`68bf32b..7794d01`, 18 paths / 1538 líneas, `review_due: false`) · 4R **aprobada** `review-b22928b45694b501` (risk+reliability, tier `high` por escalado ítem 2) — 6 hallazgos advisory, 0 bloqueantes |
| 2 · Check-in, orden de fila y aislamiento `BR-04` | Fase 2: 16 passed (49 assertions) · suite: **368 passed / 1332 assertions** · `types:check`: 0 errores · `pint --test`: passed | `3608a77` | `assess`: **medium** (`7794d01..3608a77`, 17 paths / 1488 líneas, `review_due: false`) · 4R **aprobada** `review-a81f1cc59bb40cc6` (risk+reliability, tier `high` por escalado ítem 2) — 4 advisory (2 `WARNING`), 0 bloqueantes |
| 3 · Transiciones, llamada atómica y reasignación | Fase 3: 17 passed (59 assertions) · suite: **385 passed / 1391 assertions** · `types:check`: 0 errores · `pint --test`: passed | `df4d821` | `assess`: **medium** (`3608a77..df4d821`, 9 paths / 751 líneas, `review_due: false`) · 4R **aprobada** `review-fa9d5ea1bd4e0ed1` (risk+resilience+reliability, tier `high` por escalado ítem 4) — 11 advisory (5 `WARNING`), 0 bloqueantes |
| 4 · Tablero reactivo Filament 5 (`05`/`06`) y `wire:poll.5s.visible` | Fase 4: 58 passed (209 assertions) · `pnpm build`: passed (980 ms) · suite: **392 passed / 1431 assertions** · `types:check`: 0 errores · `pint --test`: passed | `aa297e5` | `assess`: **medium** (`df4d821..aa297e5`, 12 paths / 2231 líneas, `review_due: false`) — **sin 4R**: no es zona roja y el tier no es `high` |
| 5 · Carga `k6` (15 pantallas + check-ins, `p95 < 300 ms`) y salida F1 | `EXPLAIN ANALYZE`: 4 índices en uso (`0,068–0,268 ms`, 0 *Seq Scan* en `waiting_room_entries`) · `k6` (`grafana/k6`): 529/529 checks (100 %), 0/274 fallos, `poll` **p95 = 180,68 ms**, `checkin` **p95 = 78,38 ms** · suite: **392 passed / 1431 assertions** · `types:check`: 0 errores · `pint --test`: passed | `4152efa` | `assess`: **high** (`aa297e5..4152efa`, `process_boundary: shell_process` en `tests/Performance/k6/waiting-room-f1.js`) · 4R **aprobada** `review-6eb727dfdc5f94c6` (reliability+resilience) — 8 advisory (4 `WARNING`), 0 bloqueantes |
| Hardening tras 4R · servicio archivado, guardas post-lock y guarda de entorno del seeder | suite: **395 passed / 1439 assertions** · `types:check`: 0 errores · `pint --test`: passed | `2eaf46d` | `assess`: **medium** (`4152efa..2eaf46d`, 7 paths / 155 líneas, `review_due: false`) — **sin 4R nueva**: solo corrige hallazgos de la 4R y trae sus tests |

### 6.1 Deuda declarada por la 4R (hallazgos no bloqueantes)

Ninguno abrió corrección ni bloquea el cierre; se registran para F2a/F3 y para el PR de cierre.

- **Fase 1:** `ClinicalSettingsData::fromForm` castea con `(bool)` laxo. Verificado al cerrar: `ManageClinicSettings` (Fase 4) **no** usa `fromForm` y el `Toggle` de Filament entrega `bool`, así que hoy no es alcanzable; el método queda como código muerto a eliminar cuando se toque ese DTO. `WaitingRoomEntry::$fillable` expone `status` y los timestamps de ciclo de vida (masa-asignable) — conviene recortarlo cuando las Actions de F2a escriban esos campos.
- **Fase 2:** `activeCountsByAssignee`, `completedToday` y los contadores de `DoctorQueueQuery` no tienen aserción de feature (los buckets por médico/peluquería/urgencia abierta y la ventana de día UTC quedan sin prueba); el agregado usa el literal `priority = 3` en vez de `WaitingRoomPriority::Urgent`; la rama de médico ocupado de `WaitingRoomConflict::translate` es inalcanzable desde el único caller de la fase.
- **Fase 3:** la guarda BR-22 es un `exists()` **sin lock** dentro de la transacción: con dos llamadas concurrentes del mismo médico la integridad depende solo del `UNIQUE` parcial (fuera de este candidato); el test "toma atómica de urgencia" es secuencial con snapshots rancios, no contención real; `TransitionWaitingEntryAction` decide la delegación a `CallPatientAction` sobre el modelo **sin lock** (ruta genérica sin chequeo de médico ocupado si el snapshot está rancio); `ReassignWaitingEntryAction` valida elegibilidad del médico **fuera** de la transacción (TOCTOU con `BR-61`); el re-fetch con lock carga `service` sin `withTrashed()` mientras el pre-chequeo sí lo usa (servicio retirado → error PHP en vez de excepción de dominio); el reintento único de `40001` es silencioso y solo `CallPatientAction` lo aplica.
- **Fase 5:** con los valores por defecto del script (`PATIENT_IDS` vacío, `COLLISION_PATIENT_ID=0`) el escenario `concurrent_checkins` no emite tráfico de check-in y aun así pasa los thresholds: la evidencia `checkin p95` requiere cableado de entorno no documentado en la invocación `BASE_URL`-only; la colisión controlada de `BR-18` solo se afirma como `200` (un check-in exitoso también lo cumple); `WaitingRoomLoadSeeder` no tiene guarda de entorno (`run()` no valida `local`/`testing`).

#### Hardening aplicado tras la 4R
- **`WaitingRoomEntry::service()`:** encadena `->withTrashed()` para evitar fallos en `CallPatientAction`, `TransitionWaitingEntryAction` y `ReassignWaitingEntryAction` cuando un servicio fue archivado después del check-in.
- **`ReassignWaitingEntryAction` y `TransitionWaitingEntryAction`:** validan al médico destino con `lockForUpdate()` dentro de la transacción (cierra TOCTOU con `BR-61`) y revalidan la delegación a `CallPatientAction` sobre `$locked` post-lock (evita bypass ante snapshots rancios).
- **`WaitingRoomLoadSeeder`:** exige `app()->environment(['local', 'testing'])` y lanza `RuntimeException` fuera de esos entornos.
