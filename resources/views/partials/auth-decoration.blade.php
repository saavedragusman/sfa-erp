{{--
    Corner decoration shared by the staff login and the tutor password page: soft organic waves,
    botanical laurel sprigs and upward-facing paw prints, matching docs/design/form-contrasena.jpeg.
    The prefix lets each page keep its own CSS naming (`auth-decor*` vs `decor*`).
--}}
@php($prefix = $prefix ?? 'auth-')
<svg class="{{ $prefix }}decor {{ $prefix }}decor-top" viewBox="0 0 420 520" fill="none" aria-hidden="true">
    <defs>
        <path id="{{ $prefix }}leaf-top" d="M 0 0 C 8 -5.5 22 -5.5 34 0 C 22 5.5 8 5.5 0 0 Z" />
        <g id="{{ $prefix }}paw-top">
            <path d="M 0 -5 C -8 -5 -15 2 -15 10 C -15 15 -10 17 -4.5 15 C -1.5 14 1.5 14 4.5 15 C 10 17 15 15 15 10 C 15 2 8 -5 0 -5 Z" />
            <ellipse cx="-16" cy="-7" rx="4.8" ry="6.8" transform="rotate(-24 -16 -7)" />
            <ellipse cx="-5.8" cy="-15.5" rx="4.9" ry="7.2" transform="rotate(-8 -5.8 -15.5)" />
            <ellipse cx="5.8" cy="-15.5" rx="4.9" ry="7.2" transform="rotate(8 5.8 -15.5)" />
            <ellipse cx="16" cy="-7" rx="4.8" ry="6.8" transform="rotate(24 16 -7)" />
        </g>
    </defs>

    {{-- Ondas orgánicas muy suaves en la esquina superior derecha --}}
    <path
        d="M 110 0 C 122 54 166 96 226 122 C 294 150 374 176 420 232 L 420 0 Z"
        fill="currentColor"
        opacity="0.14"
    />
    <path
        d="M 188 0 C 204 42 246 72 298 92 C 348 112 394 134 420 176 L 420 0 Z"
        fill="currentColor"
        opacity="0.10"
    />

    {{-- Ramita 1: cuelga desde el borde superior hacia abajo-izquierda --}}
    <g fill="currentColor" opacity="0.54">
        <path
            d="M 282 -6 C 268 48 234 102 176 148"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            fill="none"
        />
        <use href="#{{ $prefix }}leaf-top" transform="translate(269.8 29.6) rotate(75) scale(1.04)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(269.8 29.6) rotate(151) scale(1.04)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(251.6 64.6) rotate(84) scale(0.98)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(251.6 64.6) rotate(160) scale(0.98)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(227.0 98.6) rotate(92) scale(0.90)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(227.0 98.6) rotate(168) scale(0.90)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(200.5 126.8) rotate(98) scale(0.80)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(200.5 126.8) rotate(174) scale(0.80)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(176.0 148.0) rotate(142) scale(0.78)" />
    </g>

    {{-- Ramita 2: nace del borde derecho y sube en arco hacia arriba-izquierda --}}
    <g fill="currentColor" opacity="0.52">
        <path
            d="M 428 398 C 402 336 374 272 332 206"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            fill="none"
        />
        <use href="#{{ $prefix }}leaf-top" transform="translate(412.1 360.6) rotate(-152) scale(1.04)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(412.1 360.6) rotate(-76) scale(1.04)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(395.1 322.6) rotate(-153) scale(0.98)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(395.1 322.6) rotate(-77) scale(0.98)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(376.4 284.2) rotate(-155) scale(0.90)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(376.4 284.2) rotate(-79) scale(0.90)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(355.6 245.4) rotate(-158) scale(0.82)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(355.6 245.4) rotate(-82) scale(0.82)" />
        <use href="#{{ $prefix }}leaf-top" transform="translate(332.0 206.0) rotate(-122) scale(0.78)" />
    </g>

    {{-- Dos huellas en espacio libre --}}
    <use href="#{{ $prefix }}paw-top" transform="translate(268 224) rotate(-14) scale(1.15)" fill="currentColor" opacity="0.52" />
    <use href="#{{ $prefix }}paw-top" transform="translate(316 338) rotate(-24) scale(0.66)" fill="currentColor" opacity="0.46" />
</svg>

<svg class="{{ $prefix }}decor {{ $prefix }}decor-bottom" viewBox="0 0 420 520" fill="none" aria-hidden="true">
    <defs>
        <path id="{{ $prefix }}leaf-bottom" d="M 0 0 C 8 -5.5 22 -5.5 34 0 C 22 5.5 8 5.5 0 0 Z" />
        <g id="{{ $prefix }}paw-bottom">
            <path d="M 0 -5 C -8 -5 -15 2 -15 10 C -15 15 -10 17 -4.5 15 C -1.5 14 1.5 14 4.5 15 C 10 17 15 15 15 10 C 15 2 8 -5 0 -5 Z" />
            <ellipse cx="-16" cy="-7" rx="4.8" ry="6.8" transform="rotate(-24 -16 -7)" />
            <ellipse cx="-5.8" cy="-15.5" rx="4.9" ry="7.2" transform="rotate(-8 -5.8 -15.5)" />
            <ellipse cx="5.8" cy="-15.5" rx="4.9" ry="7.2" transform="rotate(8 5.8 -15.5)" />
            <ellipse cx="16" cy="-7" rx="4.8" ry="6.8" transform="rotate(24 16 -7)" />
        </g>
    </defs>

    {{-- Ondas orgánicas muy suaves en la esquina inferior izquierda --}}
    <path
        d="M 0 184 C 46 214 96 254 134 304 C 176 360 226 436 320 520 L 0 520 Z"
        fill="currentColor"
        opacity="0.14"
    />
    <path
        d="M 0 268 C 36 294 74 328 106 370 C 140 416 184 468 242 520 L 0 520 Z"
        fill="currentColor"
        opacity="0.10"
    />

    {{-- Ramita 1: nace del borde izquierdo y sube hacia arriba-derecha --}}
    <g fill="currentColor" opacity="0.54">
        <path
            d="M -8 342 C 24 272 58 198 112 118"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            fill="none"
        />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(9.6 303.8) rotate(-103) scale(1.08)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(9.6 303.8) rotate(-27) scale(1.08)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(28.2 264.8) rotate(-102) scale(1.02)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(28.2 264.8) rotate(-26) scale(1.02)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(48.4 224.8) rotate(-100) scale(0.96)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(48.4 224.8) rotate(-24) scale(0.96)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(70.9 183.8) rotate(-98) scale(0.88)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(70.9 183.8) rotate(-22) scale(0.88)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(91.9 148.9) rotate(-96) scale(0.78)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(91.9 148.9) rotate(-20) scale(0.78)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(112.0 118.0) rotate(-56) scale(0.76)" />
    </g>

    {{-- Ramita 2: nace del borde inferior y sube hacia arriba-derecha --}}
    <g fill="currentColor" opacity="0.52">
        <path
            d="M 132 528 C 156 464 188 404 236 346"
            stroke="currentColor"
            stroke-width="2.2"
            stroke-linecap="round"
            fill="none"
        />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(149.1 486.3) rotate(-104) scale(1.04)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(149.1 486.3) rotate(-28) scale(1.04)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(169.0 445.7) rotate(-100) scale(0.98)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(169.0 445.7) rotate(-24) scale(0.98)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(192.3 405.9) rotate(-95) scale(0.90)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(192.3 405.9) rotate(-19) scale(0.90)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(215.5 372.2) rotate(-91) scale(0.80)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(215.5 372.2) rotate(-15) scale(0.80)" />
        <use href="#{{ $prefix }}leaf-bottom" transform="translate(236.0 346.0) rotate(-50) scale(0.76)" />
    </g>

    {{-- Dos huellas orientadas hacia arriba entre ambas ramitas --}}
    <use href="#{{ $prefix }}paw-bottom" transform="translate(188 232) rotate(14) scale(1.02)" fill="currentColor" opacity="0.50" />
    <use href="#{{ $prefix }}paw-bottom" transform="translate(134 334) rotate(-12) scale(1.20)" fill="currentColor" opacity="0.54" />
</svg>
