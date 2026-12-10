# ERP Veterinario Independiente

ERP *self-hosted* para una sola clínica veterinaria: **1 clínica = 1 VPS = 1 base PostgreSQL**, un único repositorio maestro y sin forks. Está prohibido `tenant_id` y cualquier abstracción multi-tenant: lo que cambia entre clínicas se resuelve con settings. La clínica semilla es Servicios Veterinarios San Francisco de Asís (Maracaibo).

El orden de las fases está en `docs/ROADMAP.md`; las reglas de negocio, en `docs/business/BUSINESS_RULES.md`.

## Estado

| Fase | Entrega | Estado |
|---|---|---|
| **F0 · Cimientos** | Stack, settings de la clínica, catálogo de permisos, personal (RBAC), auditoría con pantalla de consulta | **Cerrada y mergeada en `main`** (2026-11-09) |
| **F1 · Directorio + Sala de espera** | Tutores, mascotas, check-in y fila con polling | Siguiente, sin empezar |

Lo que hoy se puede usar en el panel (`/vet`): login con roles, alta y edición de personal con link de contraseña, ajustes de la clínica (logo, colores, zona horaria), y el visor de auditoría de solo lectura. La tasa de cambio existe a nivel de tabla y Action, pero **todavía no tiene pantalla**.

Lo que todavía **no** existe: tutores, mascotas, citas, sala de espera, consultas, vacunas, récipe, caja, facturación, inventario por lotes, viajes INSAI, nómina, WhatsApp, portal del tutor y web pública.

## Stack

Laravel 13 · PHP 8.5 · Filament 5 (Livewire 4) para el ERP · PostgreSQL 18 · Pest · Pint · Larastan nivel 8 · Sail sobre Docker. El portal con Inertia + Vue 3 + TypeScript llega en la fase F2.

## Puesta en marcha

```bash
cp .env.example .env                        # solo la primera vez
./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail pnpm install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail artisan app:create-admin  # primer administrador (con auditoría)
```

El panel queda en `/vet`. Invocá siempre `./vendor/bin/sail`: el alias `sail` no existe en shells no interactivos.

## Comandos del día a día

```bash
./vendor/bin/sail artisan test --filter=BR-10   # pruebas de una regla
./vendor/bin/sail artisan test                  # suite completa (BD testing en PostgreSQL)
./vendor/bin/sail composer types:check          # Larastan nivel 8
./vendor/bin/sail pint --test                   # formato
./vendor/bin/sail pnpm run types:check          # vue-tsc (aplica desde F2)
./vendor/bin/sail pnpm build
./vendor/bin/sail artisan migrate:fresh --seed  # SOLO en local
```

## Documentación

| Nivel | Archivo | Autoridad sobre |
|---|---|---|
| 1 | `docs/CONSTITUTION.md` | Arquitectura y principios |
| 2 | `docs/business/BUSINESS_RULES.md` | Invariantes `BR-xx` y decisiones `DEC-xx` |
| 3 | `docs/features/NNN-slug.md` | Alcance, diseño, tareas y evidencia de una feature |
| 4 | Código y pruebas | Implementación |

`AGENTS.md` dice **cómo se trabaja**; `CLAUDE.md` es su equivalente para otros agentes.

## Convenciones

- Código, identificadores, nombres de test y mensajes de commit en inglés; textos de UI en español.
- Gestor JS: **pnpm**, nunca npm ni yarn.
- Las pruebas usan siempre PostgreSQL (`testing`), nunca SQLite.
- Sin lógica de negocio fuera de `app/Actions` y `app/Queries`.
- Cada `BR-xx` tiene su test RED con el nombre exacto del catálogo, y las zonas rojas (agenda, dinero y tasas, FEFO, permisos y auditoría, migraciones de datos) exigen Feature Document con puerta de aprobación.
- Un commit por fase, con el ID de la regla (`feat(agenda): reject overlapping appointments [BR-10]`). El agente no hace push ni merge sin que se le pida.
