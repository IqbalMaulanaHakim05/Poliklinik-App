@props(['label', 'embedded' => false])

<div {{ $attributes->class(['data-table-panel', 'data-table-panel-embedded' => $embedded]) }}>
    <div class="data-table-scroll" role="region" aria-label="{{ $label }}" tabindex="0">
        <table class="data-table">
            <caption class="sr-only">{{ $label }}</caption>
            <thead>{{ $head }}</thead>
            <tbody>{{ $slot }}</tbody>
        </table>
    </div>
    @if(isset($footer) && $footer->isNotEmpty())
        <div class="data-table-footer">{{ $footer }}</div>
    @endif
</div>
