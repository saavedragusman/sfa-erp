{{--
    Corner decoration shared by the staff login and the tutor password page: a leafy sprig, paw
    prints and big soft leaf silhouettes, matching docs/design/form-contrasena.jpeg.
    The prefix lets each page keep its own CSS naming (`auth-decor*` vs `decor*`).
--}}
@php($prefix = $prefix ?? 'auth-')
<svg class="{{ $prefix }}decor {{ $prefix }}decor-top" viewBox="0 0 340 340" fill="none" aria-hidden="true">
    <ellipse cx="310" cy="52" rx="128" ry="58" transform="rotate(-38 310 52)" fill="currentColor" opacity="0.42"/>
    <ellipse cx="236" cy="26" rx="74" ry="32" transform="rotate(-22 236 26)" fill="currentColor" opacity="0.32"/>
    <path d="M338 6C296 44 258 96 232 166" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
    <ellipse cx="288" cy="26" rx="28" ry="12" transform="rotate(-55 288 26)" fill="currentColor"/>
    <ellipse cx="264" cy="58" rx="28" ry="12" transform="rotate(-50 264 58)" fill="currentColor"/>
    <ellipse cx="242" cy="92" rx="28" ry="12" transform="rotate(-45 242 92)" fill="currentColor"/>
    <ellipse cx="222" cy="128" rx="28" ry="12" transform="rotate(-38 222 128)" fill="currentColor"/>
    <ellipse cx="330" cy="58" rx="28" ry="12" transform="rotate(35 330 58)" fill="currentColor"/>
    <ellipse cx="306" cy="94" rx="28" ry="12" transform="rotate(28 306 94)" fill="currentColor"/>
    <ellipse cx="282" cy="132" rx="28" ry="12" transform="rotate(22 282 132)" fill="currentColor"/>
    <ellipse cx="258" cy="170" rx="28" ry="12" transform="rotate(16 258 170)" fill="currentColor"/>
    <ellipse cx="214" cy="250" rx="27" ry="21" transform="rotate(-18 214 250)" fill="currentColor"/>
    <circle cx="186" cy="224" r="9" fill="currentColor"/>
    <circle cx="204" cy="214" r="9.5" fill="currentColor"/>
    <circle cx="224" cy="218" r="9.5" fill="currentColor"/>
    <circle cx="240" cy="232" r="8.5" fill="currentColor"/>
    <ellipse cx="300" cy="298" rx="15" ry="12" transform="rotate(-14 300 298)" fill="currentColor"/>
    <circle cx="284" cy="282" r="5.2" fill="currentColor"/>
    <circle cx="296" cy="276" r="5.4" fill="currentColor"/>
    <circle cx="309" cy="279" r="5.4" fill="currentColor"/>
    <circle cx="318" cy="289" r="4.8" fill="currentColor"/>
</svg>
<svg class="{{ $prefix }}decor {{ $prefix }}decor-bottom" viewBox="0 0 340 340" fill="none" aria-hidden="true">
    <g transform="translate(340 340) rotate(180)">
        <ellipse cx="310" cy="52" rx="128" ry="58" transform="rotate(-38 310 52)" fill="currentColor" opacity="0.42"/>
        <ellipse cx="236" cy="26" rx="74" ry="32" transform="rotate(-22 236 26)" fill="currentColor" opacity="0.32"/>
        <path d="M338 6C296 44 258 96 232 166" stroke="currentColor" stroke-width="4" stroke-linecap="round"/>
        <ellipse cx="288" cy="26" rx="28" ry="12" transform="rotate(-55 288 26)" fill="currentColor"/>
        <ellipse cx="264" cy="58" rx="28" ry="12" transform="rotate(-50 264 58)" fill="currentColor"/>
        <ellipse cx="242" cy="92" rx="28" ry="12" transform="rotate(-45 242 92)" fill="currentColor"/>
        <ellipse cx="222" cy="128" rx="28" ry="12" transform="rotate(-38 222 128)" fill="currentColor"/>
        <ellipse cx="330" cy="58" rx="28" ry="12" transform="rotate(35 330 58)" fill="currentColor"/>
        <ellipse cx="306" cy="94" rx="28" ry="12" transform="rotate(28 306 94)" fill="currentColor"/>
        <ellipse cx="282" cy="132" rx="28" ry="12" transform="rotate(22 282 132)" fill="currentColor"/>
        <ellipse cx="258" cy="170" rx="28" ry="12" transform="rotate(16 258 170)" fill="currentColor"/>
        <ellipse cx="214" cy="250" rx="27" ry="21" transform="rotate(-18 214 250)" fill="currentColor"/>
        <circle cx="186" cy="224" r="9" fill="currentColor"/>
        <circle cx="204" cy="214" r="9.5" fill="currentColor"/>
        <circle cx="224" cy="218" r="9.5" fill="currentColor"/>
        <circle cx="240" cy="232" r="8.5" fill="currentColor"/>
    </g>
</svg>
