{{-- DESIGN.md §3: the tokens live in resources/css/tokens.css and the clinic overrides them here. --}}
{!! Vite::fonts(['montserrat', 'cinzel']) !!}
<style>
    :root {
        --brand-primary: {{ $primary }};
    }
</style>
