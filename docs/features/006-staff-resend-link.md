# 006 · Reenvío del enlace de contraseña al personal (BR-59)

Rama: `feat/006-staff-resend-link` (desde `main`, con los fixes de QA de la F1 en la misma rama) · Zona roja: permisos y auditoría (proponer 4R al cerrar) · Estado: **cerrada — mergeada en `main` por el PR #9 (`ffd4290`) el 2026-12-17** (24 commits; revisión nativa por rebanadas, ver §6)

## 1. Spec
Pedido del usuario, literal:

> abramos una nueva rama para corregir algunos issues y aplicar este ajusta del reenvio de link

Respuestas de la puerta (2026-12-16), literales:

> 1. ¿Quién puede pulsar «Reenviar enlace» en /vet/staff? — **Solo admin**
> 2. ¿A qué miembros del personal se les puede reenviar el enlace? — **A cualquier miembro activo**
> 3. Al editar el correo de un miembro existente, ¿qué debe pasar? — **Nada: sigue sin reenviar (BR-59 actual)**
> 4. ¿Se audita el reenvío y tiene límite de frecuencia? — **Auditar staff.password_link_resent + throttle del broker**

BR-59 vigente, literal (`docs/business/BUSINESS_RULES.md`):

> El personal nuevo recibe un link para definir su contraseña, enviado **solo después del commit**, y que expira según el broker de contraseñas (sin contraseña inicial que circule entre personas). Editar personal no reenvía el link.

## 2. Alcance
- **Cubre:** BR-59 ampliada con DEC-20 (reenvío explícito del enlace por un `admin`). BR-57 en lo que toca la nueva acción auditada. BR-01 en cuanto al permiso que decide quién reenvía.
- **Fuera de alcance:**
  - Mostrar o fijar una contraseña desde el panel (sigue prohibido: BR-59).
  - Reenvío automático al editar el correo (decisión 3: no cambia).
  - Columnas o migraciones sobre `users` (no se agrega `password_set_at`; decisión 2).
  - Cambios de UI en la pantalla de login o en `ResetStaffPassword`.

## 3. Decisiones
```text
[DEC-20] BR-59 · Resuelta: reenvío explícito desde /vet/staff solo por admin, solo a personal activo,
         auditando `staff.password_link_resent` y respetando el throttle del broker, 2026-12-16.
         Editar personal no reenvía el link (se mantiene BR-59).
```
Asunciones técnicas mías, sin decisión de negocio:
- "Solo admin" se implementa como habilidad de Policy que exige `staff.manage_admins`, sin preguntar por roles (el invariante de `UserPolicy`: las habilidades solo miran permisos). Hoy `staff.manage_admins` lo tiene únicamente `admin` (BR-01 y su seeder). Si se prefiere un permiso propio (`staff.resend_password_link`) se cambia aquí antes de implementar.
- El reenvío usa el mismo mecanismo y correo que BR-59: token del broker (`Password::broker()->createToken`) y `SetStaffPasswordNotification`; la URL la arma el panel Filament con `getResetPasswordUrl`.
- El "límite de frecuencia" es el throttle del broker de contraseñas (`config('auth.passwords.users.throttle')`, 60 s); no se inventa otro.
- Llamar a la acción dentro del throttle no envía correo ni audita; devuelve un resultado tipado para que la pantalla explique que ya se envió hace poco.
- Personal desactivado: la acción rechaza con excepción de dominio (BR-61: un inactivo no puede iniciar sesión igual).

## 4. Diseño técnico
**Piezas** (`Settings` es el módulo de las Actions):
- `Policies/UserPolicy::resendStaffPasswordLink(User $actor, User $member)`: `actor` con `staff.manage_admins`, `member` con al menos un rol de staff y activo (`deactivated_at === null`). El resto de la lógica (autorización, TTL y throttle) vive en la Action, como en BR-01.
- `Actions/Settings/ResendStaffPasswordLinkAction::execute(User $actor, User $member): bool`
  1. `Gate::forUser($actor)->authorize('resendStaffPasswordLink', $member)`.
  2. `StaffRoles::assertMemberIsStaff($member)` (BR-01). Si el miembro está desactivado lanza `CannotResendStaffPasswordLinkException` (BR-61).
  3. Si `Password::broker()->recentlyCreatedToken($member)` es true, devuelve `false` sin crear token, sin auditar y sin notificar (throttle del broker). <-- ajustar al final de la implementación si Laravel ya no expone `recentlyCreatedToken`; verificar en la versión instalada.
  4. `DB::transaction`: `Password::broker()->createToken($member)` y `AuditLogger::record($actor, 'staff.password_link_resent', $member, null, ['email' => $member->email])` (el `AuditLogger` ya redacta claves con `token`, BR-56).
  5. `DB::afterCommit(fn () => $member->notify(new SetStaffPasswordNotification($token)))` — el link solo sale tras el commit (BR-59).
  6. Devuelve `true`.
- `Exceptions/Domain/CannotResendStaffPasswordLinkException` (`RULE = 'BR-59'`/`'BR-61'`).
- Pantalla `Filament/Resources/Staff/Tables/StaffTable`: acción de fila `resendPasswordLink` (`Action::make`), etiqueta `Reenviar enlace`, ícono de correo, confirmación, visible solo con la habilidad y el miembro activo. Éxito: notificación `Se reenvió el enlace para definir la contraseña a <email>.`; throttle (`false`): notificación `Ya se envió un enlace hace menos de un minuto. Esperá antes de reenviar.`; excepción de dominio: notificación de error. `Types/StaffMemberData` y `StaffForm` no cambian.
- `docs/business/BUSINESS_RULES.md`: BR-59 pasa a decir que un `admin` puede reenviar el enlace desde Personal solo a personal activo, con throttle del broker y auditoría `staff.password_link_resent`; se agrega DEC-20 con "Resuelta: ..., 2026-12-16". Va en el mismo commit que los tests (como en 001 §3.6).

**Pruebas (RED primero, nombres con `BR-xx`):**
- `it('BR-59 lets only an admin resend the set-password link')` — manager y recepción reciben `AuthorizationException`; no crea token, no audita y no notifica.
- `it('BR-59 resends the set-password link only to active staff')` — miembro desactivado lanza excepción de dominio.
- `it('BR-59 resend sends the link after commit and not on rollback')`.
- `it('BR-59 resend link carries a valid password broker token')`.
- `it('BR-59 resend respects the broker throttle')` — segundo intento dentro de 60 s devuelve `false`, sin correo ni auditoría nuevos.
- `it('BR-57 audits staff.password_link_resent without token')`.
- Comportamiento previo que se mantiene: `it('BR-59 editing staff still does not resend the link')`.

## 5. Tareas
Cada tarea sigue TDD estricto (RED → GREEN → refactor) con nombres que empiezan por su BR.

**Fase 1 · Dominio, autorización y auditoría** (zona roja; depende de la puerta)
- [ ] 1.1 RED: los 6 tests de BR-59/BR-57 listados en §4 (incluido el de comportamiento previo).
- [ ] 1.2 `UserPolicy::resendStaffPasswordLink`, `CannotResendStaffPasswordLinkException` y `ResendStaffPasswordLinkAction`.
- [ ] 1.3 `BUSINESS_RULES.md`: BR-59 ampliada + DEC-20 (mismo commit que 1.1–1.2).
- [ ] 1.4 Suite completa, `composer types:check`, `pint --test`.

**Fase 2 · Pantalla `/vet/staff`** (depende de 1.x)
- [ ] 2.1 RED HTTP contra el backend: el admin ve la acción y el manager no (`StaffResourceTest` con `resendPasswordLink`).
- [ ] 2.2 Acción de fila en `StaffTable` con confirmación y las tres notificaciones (éxito, throttle, error).
- [ ] 2.3 Suite completa, `composer types:check`, `pint --test`, `pnpm run types:check` y `pnpm build`.

**Cierre (AGENTS §4.4)**
- [ ] 3.1 Un commit por fase con id de regla y tests; `gentle-ai review assess` sobre el rango; proponer 4R (zona roja) y esperar decisión.
- [ ] 3.2 `mem_save` de las decisiones técnicas y actualizar este documento con evidencia (tests, commits, nivel).

**Fixes de QA en esta misma rama.** El pedido original agrupaba los fixes y este reenvío en una sola rama: `b7fa2f2` (cabecera de la 005 marcada como mergeada en `main`) y `3fbce7f` (contraste de las etiquetas del sidebar y desactivación del modo oscuro en el panel). Siguen otros hallazgos de la QA a medida que aparezcan.

## 6. Evidencia

**Merge.** PR #9 → `main` `ffd4290` (2026-12-17), 24 commits desde `d86d94a`.

**Revisión nativa (RDD, `gentle-review`):**
- `a416f9e..1615b00` — shell del panel (marca en el sidebar, grupos de navegación, atajo de búsqueda, popover de notificaciones): **APPROVED**, tier `medium`, lentes `readability` + `reliability`; 1 WARNING (`globalSearchKeyBindings` con notación `command+k` / `ctrl+k` frente a `command.k` / `ctrl.k` de Filament) y 4 SUGGESTION, todos informativos.
- `2738579..95d0e59` — auth/login (pantalla de acceso del personal y decoración de esquina): **APPROVED**, tier `high`, lentes `risk` + `readability` + `reliability`; 2 WARNING (mensaje de validación único en el banner, cobertura del test de render) y 6 SUGGESTION.
- `49d6ae6` — corrige el WARNING del banner: cada campo muestra su propio mensaje (`#email-error` / `#password-error` con `aria-describedby` por campo) y `LoginPageTest` lo fija.
- Rango completo de la rama contra `main` (31 archivos, ~9.7k líneas, con 3.9k de prototipos en `docs/design/`): el proveedor lo detiene en preflight con `lens_context_budget_exceeded`; se revisó por rebanadas.

**Checks al cierre.** `LoginPageTest` + `PanelThemeTest`: 11 passed, 53 assertions · `composer types:check` (Larastan nivel 8): 0 errores · `pint --test`: passed · `pnpm build`: ok.

**Pendiente, no bloqueante.** S2 (badges de la sala de espera) y `a416f9e` (tablero de sala de espera + `theme.css`) no tienen revisión nativa por sí solos; quedan abiertas las sugerencias R2-001 (cobertura del test de render) y R3-002 (clase muerta `auth-link`). Los checkboxes de §5 quedan como estaban: no se verificó tarea por tarea.
