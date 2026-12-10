# DESIGN — Sistema visual del ERP Veterinario

> Referencia de interfaz para humanos y agentes. Dice **cómo se ve y se usa** la UI; **no** define comportamiento.
>
> * Si algo aquí contradice `CONSTITUTION.md`, `docs/business/BUSINESS_RULES.md` o un Feature Document, **manda el otro documento** y se reporta la contradicción.
>
> * Prototipos HTML de referencia en `docs/design/` (índice en `docs/design/index.html`) y lienzo navegable «Propuesta UI — ERP San Francisco de Asís» en §9. Los datos que aparecen ahí son ficticios.
>
> * La clínica semilla es San Francisco de Asís, pero el producto es para varias clínicas: **ningún color, nombre ni logo se escribe en el código**. Todo sale de `ClinicSettings` (CONSTITUTION §1).

## 1. Principios

1. **Móvil primero.** Se diseña a 390 px y se expande. En escritorio se agregan columnas, no funciones.

2. **Una acción principal por pantalla**, en la zona del pulgar en móvil (barra inferior fija).

3. **Toques ≥ 48 px** (44 px solo en controles secundarios densos de escritorio). Texto base de 15–16 px en móvil y 14 px en escritorio.

4. **Bimoneda siempre visible:** USD arriba y Bs. debajo, más pequeño. La tasa del día se muestra donde se cobra.

5. **El color informa, pero nunca solo:** todo estado lleva texto o ícono además del color.

6. **Calma clínica:** fondos cielo, tarjetas blancas, sombras suaves y sin degradados llamativos. El ónix se reserva para la tarjeta héroe y el menú lateral.

## 2. Tokens

### 2.1 Color de marca (vienen de `ClinicSettings`, se inyectan como CSS vars)

| Token | Default SFA | Rol | 
| ----- | ----- | ----- | 
| `--brand-primary` | `#4A749C` (azul profundo) | Acción principal, enlaces, selección | 
| `--brand-health` | `#53A5A1` (verde agua) | Salud, «al día», éxito. **Solo fondo o acento** | 
| `--brand-affection` | `#BC92C3` (lila) | Mascotas, afecto, destacados. **Solo fondo o acento** | 
| `--brand-calm` | `#E4F3FA` (azul cielo) | Fondos suaves, chips neutros | 
| `--brand-ink` | `#11161B` (negro ónix) | Texto, tarjeta héroe, menú lateral | 

**Variantes para texto (obligatorias).** El verde agua y el lila dan menos de 3:1 sobre blanco, así que no sirven para texto. Cada color de marca necesita su variante `-strong`, con **≥ 4,5:1 sobre blanco**:

| Token | Default SFA | 
| ----- | ----- | 
| `--brand-primary-strong` | `#2E5577` | 
| `--brand-health-strong` | `#2F7A76` (texto sobre `--brand-health-soft`: `#24615E`) | 
| `--brand-affection-strong` | `#8A5A93` (texto sobre `--brand-affection-soft`: `#74467D`) | 

Variantes suaves para fondo: `--brand-health-soft` `#E3F3F2` y `--brand-affection-soft` `#F3E9F5`.

> **Validación de contraste (`BR-62`):** al guardar la paleta en Ajustes, `UpdateClinicSettingsAction` calcula las variantes `-strong` y `-soft` y **rechaza la paleta** si alguna variante `-strong` no alcanza 4,5:1 sobre blanco. Así una clínica no puede elegir colores que dejen la UI ilegible.

### 2.2 Neutros y fondos

| Token | Valor | Uso | 
| ----- | ----- | ----- | 
| `--bg-app` | `#F6FBFE` | Fondo de toda la app | 
| `--bg-card` | `#FFFFFF` | Tarjetas y paneles | 
| `--bg-subtle` | `#E9F1F6` | Contenedor de controles segmentados | 
| `--border` | `#E1EEF5` | Bordes de inputs y tarjetas seleccionables | 
| `--border-strong` | `#C9DCEA` | Botón secundario | 
| `--divider` | `#EEF2F5` | Separadores de lista y tabla | 
| `--text` | `#11161B` | Texto principal | 
| `--text-muted` | `#4B5563` | Texto secundario (7:1). **No usar grises más claros para texto** | 
| `--disabled-bg` / `--disabled-text` | `#D5DEE6` / `#4B5563` | Botones deshabilitados | 

### 2.3 Estados (fijos, no dependen de la clínica)

| Estado | Fondo | Texto | Borde de énfasis | Ícono | 
| ----- | ----- | ----- | ----- | ----- | 
| Urgencia / error | `#FDECEA` | `#A8221A` | `#E8A39C` | triángulo de alerta | 
| Prioritario / advertencia | `#FFF3D6` (o `#FFF8E8`) | `#7A4F00` | `#E0B44E` | signo de exclamación | 
| Normal / info | `--brand-calm` | `--brand-primary-strong` | — | reloj | 
| Al día / éxito | `--brand-health-soft` | `#24615E` | — | check | 
| Recordatorio / próximo | `--brand-affection-soft` | `#74467D` | — | campana | 

La prioridad de la sala de espera se mapea así: `3 = Urgencia`, `2 = Prioritario`, `1 = Normal` (BR-19).

### 2.4 Tipografía

| Familia | Uso | Prohibido | 
| ----- | ----- | ----- | 
| **Montserrat** 400/500/600/700 | Toda la UI | — | 
| **Cinzel** 600/700 | Nombre de la clínica y marca en el menú, cabecera de documentos PDF | Títulos de pantalla, botones, tablas | 
| **Great Vibes** | Lema y mensajes cálidos al tutor (confirmaciones) | Cualquier dato o etiqueta | 

| Escala | Tamaño / peso | Uso | 
| ----- | ----- | ----- | 
| `display` | 26–30 / 700 | Total a cobrar, título de página en escritorio | 
| `title` | 20–22 / 700 | Título de pantalla en móvil | 
| `heading` | 15–16 / 700 | Encabezado de tarjeta o sección | 
| `body` | 14–15 / 400–600 | Texto | 
| `caption` | 12–13 / 500–600 | Metadatos y ayudas | 
| `overline` | 11–13 / 700, `letter-spacing: .06–.12em`, mayúsculas | Rótulos de sección («PRÓXIMA CITA») | 

Los importes usan cifras tabulares (`font-variant-numeric: tabular-nums`).

### 2.5 Espacio, radios y sombras

* Base de 4 px. Separaciones habituales: 8, 10, 12, 16, 20 y 24. Padding de pantalla: 20 px en móvil y 28–32 px en escritorio.

* Radios: `12` (chips e inputs pequeños), `14` (inputs y botones), `16–20` (tarjetas), `24–28` (tarjeta héroe y hojas inferiores) y `999` (píldoras).

* Sombras:

  * Reposo: `0 1px 2px rgba(17,22,27,.06)`

  * Elevada: `+ 0 8px 24px rgba(74,116,156,.08)`

  * Seleccionado: `0 4px 14px rgba(74,116,156,.18)` + borde de 2 px `--brand-primary`

* Breakpoints: `< 640` móvil, `640–1023` tablet (2 columnas), `≥ 1024` escritorio (menú lateral + 2 o 3 columnas).

## 3. Implementación por superficie

> Verifica las APIs con Context7 **en la versión instalada** (Filament 5 / Livewire 4 / Tailwind CSS v4; ver `AGENTS.md` §2). Lo de abajo es la intención, no la sintaxis exacta.

* **Contrato único de tokens:** `resources/css/tokens.css` declara las CSS vars de §2 con los defaults. Un partial de Blade las sobrescribe con los valores de `ClinicSettings` en `<head>`, y lo usan tanto Filament como el portal. Nunca se escribe un hex de marca en un componente.

* **ERP (Filament 5):** tema propio del panel.

  * El color primario sale de `ClinicSettings` (nunca escrito a mano) y la fuente es Montserrat.

  * El menú lateral va en `--brand-ink`, con el ítem activo en `--brand-primary`. En tablet y móvil se colapsa a riel de íconos o drawer.

  * Las tarjetas, chips de estado y botones siguen §4 mediante clases del tema, no estilos inline por recurso.

  * Sala de espera y fila del médico: solo el componente de la fila hace `wire:poll.5s.visible` (CONSTITUTION §7).

* **Portal del tutor (Inertia + Vue 3 + TS, desde F2b):** los tokens se mapean en CSS mediante la directiva **`@theme` de Tailwind CSS v4** (sin `tailwind.config.js` ni directivas v3). Componentes en `resources/js/Components/ui/` (§4) con props tipadas en `resources/js/types`.

* **PDF (récipe, factura, carnet, consentimientos y órdenes — `BR-29`, `BR-66`):** Cinzel solo en la cabecera, Montserrat en el cuerpo y el logo desde `ClinicSettings`. El récipe va en 2 columnas, RX | INDICACIONES, con marca de agua (BR-29). Los archivos de fuente (`.ttf`/`.woff2`) viven **auto-hospedados en el repositorio** (`resources/fonts/` o `public/fonts/`) para que DomPDF renderice offline sin depender de CDNs externos (Zero-DevOps).

## 4. Componentes

| Componente | Especificación | Variantes / estados | 
| ----- | ----- | ----- | 
| **Button** | Alto 48–56 en móvil y 44 en escritorio, radio 14–16, Montserrat 600–700 | `primary` (`--brand-primary`, texto blanco) · `secondary` (blanco + borde `--border-strong`, texto `-strong`) · `soft` (fondo `-soft`, texto `-strong`) · `dark` (`--brand-ink`, para acciones de cierre) · `danger` (`#A8221A`) · `disabled` | 
| **StatusChip** | Píldora con 11–12 px / 700, padding 3–6 × 9–12 e ícono de 12–14 px | Tabla §2.3 | 
| **Card** | Fondo blanco, radio 16–20, padding 14–22, sombra de reposo | `selectable` (borde de 2 px transparente → `--brand-primary` al seleccionar) · `alert` (borde de 2 px del estado) | 
| **HeroCard** | Fondo `--brand-ink`, radio 24–28, texto blanco, rótulo en `overline` verde claro | Una por pantalla como máximo (próxima cita, paciente en consulta) | 
| **KpiTile** | Etiqueta `caption` + ícono en cuadrado de 36 px con fondo `-soft` + valor `display` + línea de contexto | Con barra de progreso opcional de 8 px | 
| **MoneyAmount** | USD en `display` o `heading` y Bs. debajo en `caption`, en `--brand-primary-strong` | Siempre recibe montos ya calculados por el backend (BR-38); **el front nunca convierte** | 
| **SegmentedControl / Tabs** | Contenedor `--bg-subtle`, radio 14–16, padding 4; activo blanco con sombra | `role="tablist"` / `aria-selected` | 
| **ChoiceTile** | Botón-tarjeta para elegir servicio, médico o método de pago, alto ≥ 56 | `aria-pressed` | 
| **SlotButton** | Alto 48, en cuadrícula de 3 columnas | `libre` (borde) · `seleccionado` (`--brand-ink`) · `ocupado` (gris, tachado, `disabled`) | 
| **DateStrip** | 6 días hábiles, botones de 64 px con día de la semana y número | Seleccionado en `--brand-primary` | 
| **PetSelector** | Chip de 48 px con avatar de inicial (fondo `-soft`, texto `-strong`) y nombre, más el botón «+» punteado | Seleccionado con borde de 2 px `--brand-primary` | 
| **QueueCard** | StatusChip + espera, nombre de la mascota + raza, tutor, motivo · responsable (o «Urgencia sin asignar» si aplica `DEC-19`), nota opcional en `--brand-affection-soft`, botón de acción | Urgencia con borde de énfasis rojo. La acción «Llamar» se deshabilita con una explicación si el médico ya tiene un paciente (BR-22) | 
| **VitalInput** | Input de 52–56 px, cifra en 18–20 / 700, etiqueta con unidad y ayuda debajo | `warning` (fondo `#FFF8E8`, borde `#E0B44E`, texto de ayuda en ámbar; sujeto a `DEC-21`) | 
| **BottomNav** (móvil) | 4 destinos, alto 84 con área segura, ítem de 72 × 56, ícono de 22 + etiqueta de 11 | Activo con fondo `--brand-calm` y `aria-current="page"` | 
| **BottomActionBar** (móvil) | Fija, fondo blanco, resumen arriba y botón principal de 56 debajo | Reemplaza a la BottomNav en los flujos (agendar, consulta, cierre) | 
| **AllergyBanner** | Chip de urgencia junto al nombre del paciente, **siempre visible** en la cabecera de la consulta | Sujeto a `DEC-22` | 
| **Íconos** | Trazo de 2 px, estilo lineal (tipo Lucide/Heroicons outline), 18–22 px. Sin emojis | Los botones de solo ícono llevan `aria-label` | 

## 5. Pantallas de referencia

| \# | Pantalla | Superficie | Módulo / fase | BR que se ven en la UI | Prototipo (`docs/design/`) | 
| ----- | ----- | ----- | ----- | ----- | ----- | 
| 01 | Tutor · Inicio | Portal (móvil) | M1/M2 · F2b | BR-03 | `01-tutor-inicio.html` | 
| 02 | Tutor · Agendar cita | Portal (móvil) | M2 · F2b | BR-10, 12, 14, 15, 67 | `02-tutor-agendar.html` | 
| 03 | Tutor · Carnet digital | Portal (móvil) | M4 · F3 | BR-03, 27, 66 | `03-tutor-carnet.html` | 
| 04 | Gerencia · Dashboard | Filament (escritorio) | M0/M6/M7 · F4 | BR-02, 47 | `04-gerencia-dashboard.html` | 
| 05 | Recepción · Sala de espera | Filament (escritorio) | M3 · F1 | BR-18–22 | `05-recepcion-sala-espera.html` | 
| 06 | Médico · Mi fila | Filament (móvil) | M3 · F1 | BR-20, 22 | `06-medico-mi-fila.html` | 
| 07 | Caja · Cobro bimoneda | Filament (escritorio) | M6/M7 · F4 | BR-23, 36–40, 43 | `07-caja-cobro.html` | 
| 08 | Caja · Cierre y arqueo | Filament (móvil) | M6 · F4 | BR-42, 64 | `08-caja-cierre.html` | 
| 09 | Médico · Consulta | Filament (escritorio) | M4 · F3 | BR-24–26, 28, 29, 66 | `09-consulta-escritorio.html` | 
| 10 | Médico · Consulta | Filament (móvil) | M4 · F3 | BR-24 | `10-consulta-movil.html` | 

**Páginas públicas de autenticación:** referencia `docs/design/form-contrasena.jpeg`. La página
`/cuenta/definir-contrasena` sigue ese modelo (barra superior con logo, nombre y «Portal de Tutores»,
tarjeta con logo y saludo «Bienvenido» —sin repetir nombre ni lema porque el logo ya los incluye—,
campos con íconos, medidor de fuerza, aviso ámbar y pie) y consume los tokens desde
`resources/css/tokens.css`, porque no usa Tailwind.

**Correo transaccional (desde F1):** referencia `docs/design/email.jpeg`. El logotipo de la clínica
(`docs/design/logo.png`) ya contiene el nombre y el lema, así que el correo **no los repite** debajo del
logo: saluda con «Bienvenido». Los clientes de correo no soportan variables CSS, así que esos templates
interpolan los valores de `ClinicSettings` (color primario, logo, dirección, teléfono) con estilos inline,
tomando las formas y los colores de §2 y §4. Las tarjetas de beneficios (citas, historial, carnet) se
muestran **sin enlace** hasta que el módulo exista: es más fácil agregar el `href` después que recordar
que faltaba la tarjeta.

**Pantallas administrativas sin prototipo:** toda pantalla CRUD de Filament que no figure en esta tabla (Directorio de tutores y mascotas, Personal, Visor de auditoría, Catálogo de servicios/productos, Inventario, INSAI y Nómina) utiliza el **layout estándar de Filament 5 estilizado con el tema del panel (§2 y §4)**. No se construyen vistas Livewire artesanales innecesarias.

**Dónde mirar y cómo leer un prototipo:** abre `docs/design/index.html` para navegar las 10 pantallas estáticas con datos de ejemplo. Cada `.html` es referencia visual con estilos inline para medir espaciados, jerarquía, copy y colores; **no se copia el markup literal** al código, sino que se reimplementa como componentes Vue o vistas de Filament usando los tokens de §2.

## 6. Lenguaje y formato

* **Idioma:** español de Venezuela. Al tutor se le habla de **tú**, en tono cálido («Te recordaremos por WhatsApp…»), para mantener un producto estándar vendible a cualquier clínica sin *forks*. En el personal, etiquetas cortas en imperativo («Cobrar», «Llamar a consulta»).

* **Fechas:** `Jue 12 nov · 10:30 a. m.`. Hora en formato de 12 h con `a. m.` / `p. m.` y siempre en la zona horaria de `ClinicSettings`.

* **Dinero:** `$ 1.234,56` y `Bs. 1.234,56` (punto de miles, coma decimal). USD primero.

* **Documento de identidad:** `V-12.345.678`. **Microchip:** en grupos de 3 (`941 000 012 345 678`).

* **Estados vacíos:** una frase que diga qué hacer y un botón, sin ilustraciones genéricas.

## 7. Accesibilidad (checklist de cada PR de UI)

* [ ] Contraste del texto ≥ 4,5:1, incluidos los textos pequeños y grises.

* [ ] Elementos reales: `<button>`, `<a href>`, `<label for>` + `<input>`. Nunca `@click` en un `div`.

* [ ] Los botones de solo ícono tienen `aria-label`; los SVG decorativos, `aria-hidden="true"`.

* [ ] Selección con `aria-pressed` / `aria-selected` y navegación activa con `aria-current="page"`.

* [ ] Ningún estado se comunica solo con color.

* [ ] Las áreas táctiles cumplen §1.3.

* [ ] El foco es visible (anillo de 2 px `--brand-primary` con offset de 2).

## 8. Propuestas de UI sin regla de negocio (no implementar hasta resolverlas)

Aparecen en los prototipos pero no tienen BR. Un agente que las encuentre las trata como `[DEC-PENDIENTE]` (AGENTS.md §5) y consulta su estado en `docs/business/BUSINESS_RULES.md`:

1. **`DEC-20` (F4) · Justificación obligatoria** cuando el arqueo de caja tiene diferencia (pantalla 08). BR-42 solo pide guardar la diferencia.

2. **`DEC-21` (F3) · Rangos clínicos de constantes vitales por especie**, con aviso visual en `VitalInput` (pantallas 09 y 10). BR-24 solo define límites físicos.

3. **`DEC-22` (F3) · Registro de alergias** del paciente (`AllergyBanner`) y cruce con el récipe (pantalla 09). No existe ni el campo ni la regla.

4. **`DEC-07` (F4) · Vuelto en el cobro:** la pantalla 07 todavía no lo muestra hasta resolver DEC-07.

## 9. Uso por agentes

* **Antes de cualquier tarea de UI** se leen §2–§5 y el prototipo `docs/design/NN-*.html` de la pantalla afectada. Si la pantalla no tiene prototipo en §5, se usa el layout estándar de Filament 5 con el tema del panel.

* Ruteo ODD:

  * Estilos, labels y ajustes visuales van **inline** (AGENTS.md §4.1), con revisión pasiva.

  * Un componente nuevo de §4 se crea una vez en su capa (tema de Filament o `Components/ui`) y se reutiliza.

* **Nunca** se escriben colores de marca, nombre ni logo de la clínica; siempre `ClinicSettings` → CSS vars.

* Si un prototipo muestra algo que contradice `docs/business/BUSINESS_RULES.md`, **manda la BR**: se ajusta la UI y se anota el hallazgo.

* Lienzo de prototipos (navegables con Play): https://claude.ai/artifact/R8QT6TD7wuezrDkaPG3eqW