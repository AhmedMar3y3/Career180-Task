<x-filament-panels::page>
    <div class="revenue-overview">
        @include('filament.pages.partials.revenue-nav', [
            'title' => 'Overview',
            'items' => $this->navItems(),
        ])

        <section class="revenue-hero">
            <div class="revenue-hero__bar">
                <div>
                    <div class="revenue-hero__eyebrow">Money core</div>
                    <h2 class="revenue-hero__title">Instructor Revenue Ledger</h2>
                </div>
                <div class="revenue-hero__meta">{{ now()->format('M j, Y H:i') }}</div>
            </div>

            <div class="revenue-metrics">
                @foreach ($this->stats() as $stat)
                    <div class="revenue-metric">
                        <div class="revenue-metric__label">{{ $stat['label'] }}</div>
                        <div class="revenue-metric__value">{{ $stat['value'] }}</div>
                        <div class="revenue-metric__rule tone-{{ $stat['tone'] }}"></div>
                    </div>
                @endforeach
            </div>
        </section>

        <div class="revenue-columns">
            <section class="revenue-panel">
                <div class="revenue-panel__head">
                    <h3 class="revenue-panel__title">Instructor balances</h3>
                </div>

                <div class="revenue-list">
                    @forelse ($this->topBalances() as $balance)
                        <div class="revenue-row">
                            <div>
                                <div class="revenue-row__name">{{ $balance->instructor->name }}</div>
                                <div class="revenue-row__meta">{{ $balance->currency }}</div>
                            </div>

                            <div class="revenue-grid">
                                <div class="revenue-stat">
                                    <div class="revenue-stat__label">Available</div>
                                    <div class="revenue-stat__value">{{ $this->money($balance->available_cents, $balance->currency) }}</div>
                                </div>
                                <div class="revenue-stat">
                                    <div class="revenue-stat__label">Paid</div>
                                    <div class="revenue-stat__value">{{ $this->money($balance->paid_cents, $balance->currency) }}</div>
                                </div>
                                <div class="revenue-stat">
                                    <div class="revenue-stat__label">Locked</div>
                                    <div class="revenue-stat__value">{{ $this->money($balance->locked_cents, $balance->currency) }}</div>
                                </div>
                                <div class="revenue-stat">
                                    <div class="revenue-stat__label">Recoverable</div>
                                    <div class="revenue-stat__value">{{ $this->money($balance->recoverable_cents, $balance->currency) }}</div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="revenue-row">
                            <div>
                                <div class="revenue-row__name">No balances yet</div>
                                <div class="revenue-row__meta">Seed data has not been loaded.</div>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="revenue-panel">
                <div class="revenue-panel__head">
                    <h3 class="revenue-panel__title">Recent payouts</h3>
                </div>

                <div class="revenue-list">
                    @forelse ($this->recentPayouts() as $payout)
                        <div class="revenue-row">
                            <div>
                                <div class="revenue-row__name">{{ $payout->instructor->name }}</div>
                                <div class="revenue-row__meta">{{ $payout->provider_transfer_id ?? 'Provider transfer pending' }}</div>
                            </div>

                            <div class="text-right">
                                <div class="revenue-stat__value">{{ $this->money($payout->amount_cents, $payout->currency) }}</div>
                                <div class="revenue-row__meta capitalize">{{ $payout->status->value }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="revenue-row">
                            <div>
                                <div class="revenue-row__name">No payouts yet</div>
                                <div class="revenue-row__meta">Seed data has not been loaded.</div>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</x-filament-panels::page>
