# ROADMAP — ERP Veterinario Independiente

> Cada fase termina en algo **usable en la clínica**. FD = Feature Document (`docs/features/NNN-*.md`). Una fase no arranca con `DEC` abiertos que la bloqueen.
> Las reglas marcadas con `*` se entregan de forma incremental a medida que existen sus tablas (ej. `BR-03` cubre mascotas en F1, citas en F2 y carnet en F3).

| Fase | Entrega | BRs | DEC antes de empezar | FD | Sale cuando… |
|---|---|---|---|---|---|
| **F0 · Cimientos** *(cerrada)* | Laravel 13 + PHP 8.5 + PostgreSQL 18 en Sail (`btree_gist`, `citext`, `pg_trgm`), drivers `database`, settings, catálogo `Permission`, `audit_logs` con trigger y visor (`003`), panel Filament 5 con la marca SFA, tests de arquitectura, scripts de composer y pnpm | BR-01, 02, 05, 56, 57, 59, 60, 62 | — | Sí (permisos y auditoría) | La suite pasa en verde con los tests de arquitectura incluidos, y el logo y los colores cambian desde Ajustes |
| **F1 · Directorio + Catálogo base + Sala de espera** | Tutores y mascotas (`004`), alta de urgencia, link de contraseña después del commit, desactivación de personal (`BR-61`), catálogo base de servicios (`BR-63` servicios), check-in, fila con `wire:poll.5s.visible` | BR-03*, 04*, 06–09, 18–23, 61, 63* | DEC-01, DEC-19 | Sí (directorio y sala) | El médico ve un check-in sin cita en ≤ 5 s **y k6 da p95 < 300 ms** (15 pantallas en polling + check-ins concurrentes) |
| **F2a · Motor de Agenda** | `doctor_profiles` (con `license_number`), `DoctorSchedule`, ausencias, `BookAppointmentAction` con GIST, reprogramación (`BR-68`), agenda en Filament 5 | BR-03*, 04*, 10–17, 18*, 68 | — | **Sí** (zona roja) | BR-11 (concurrencia) pasa **y k6 da p95 < 300 ms** (15 pantallas en polling + 2 reservas concurrentes) |
| **F2b · Portal Inertia/Vue + Web pública** | Setup de Inertia + Vue 3 + TS (`vue-tsc`), auto-registro/reserva pública (`BR-67`), portal de tutores, web institucional con SEO local | BR-03*, 14–17, 67 | DEC-15 | Sí | Una cita reservada en el portal aparece en recepción y `pnpm run types:check` + `pnpm build` pasan limpios |
| 💰 **Hito 2 (30 %)** | Demo: Pacientes + Sala de espera + Citas + Portal | | | | |
| **F3 · Clínica** | Consulta, vacunas con cálculo de refuerzo, adjuntos, récipe en PDF, consentimiento/órdenes/carnet (`BR-66`), peluquería | BR-03, 04, 24–30, 66 | DEC-01, DEC-18 | No | Un médico atiende de punta a punta y entrega el récipe y documentos PDF |
| **F4 · Caja + Inventario + Reportes** | Tasa automática y manual (`BR-58`), bloqueo de tasa usada (`BR-05*`), caja con fondo inicial y movimientos (`BR-64`), facturación bimoneda, pagos, egresos, arqueo, recepción de compras (`BR-65`), lotes FEFO, alertas, catálogo de productos (`BR-63`), vistas materializadas de reportes gerenciales | BR-05*, 23*, 36–47, 58, 63, 64, 65 | DEC-03, 04, 07, 16, 17, 18 | **Sí** (zona roja) | Un día simulado cuadra al céntimo, el stock coincide con la suma de sus movimientos y el dashboard gerencial refleja ingresos/egresos |
| **F5 · WhatsApp** | Cola escalonada, recordatorios, webhook del bot conectado a `BookAppointmentAction` | BR-51–55 | DEC-05 | **Sí** (espera externa) | 50 recordatorios salen espaciados y una reserva hecha por el bot bloquea el slot |
| **F6 · INSAI** | Expediente de viaje, requisitos por destino, validador | BR-31–35 | DEC-02 | Sí (requisitos que entrega la clínica) | Un expediente real queda `ready` o lista exactamente lo que le falta |
| **F7 · Nómina** | Empleados, comisiones congeladas, períodos y recibos, extensión de reportes gerenciales | BR-48–50 | DEC-06, 08 | No | La nómina de un mes cuadra con las facturas pagadas |
| **F8 · Despliegue** | VPS con Coolify, backups nocturnos, `optimize`, tuning de PostgreSQL 18, importación controlada desde Excel (`BR-69`), capacitación | BR-69 | — | Sí (migración de datos) | El backup se restaura en un VPS limpio, k6 se repite en el VPS real y la clínica opera un día sin soporte |
| 💰 **Hito 3 (30 %)** | Producción + capacitación | | | | |

**Fuera de alcance (Fase 2):** API móvil (Sanctum + Scramble) montada sobre las mismas Actions.

**Reglas**
- Un requisito nuevo a mitad de fase entra primero como BR con su test RED. Nunca se cuela sin test.
- Al cerrar cada fase del Roadmap se hace merge a `main` antes de abrir la siguiente.
- Al cerrar cada fase de un Feature Document se aplica el checklist de `AGENTS.md` §4.4.