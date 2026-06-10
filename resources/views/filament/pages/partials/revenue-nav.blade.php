<header class="revenue-shell">
    <div>
        <div class="revenue-shell__eyebrow">Instructor Revenue Ledger</div>
        <h1 class="revenue-shell__title">{{ $title }}</h1>
    </div>

    <nav class="revenue-tabs" aria-label="Revenue navigation">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" @class(['revenue-tab', 'is-active' => $item['active']])>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
</header>
