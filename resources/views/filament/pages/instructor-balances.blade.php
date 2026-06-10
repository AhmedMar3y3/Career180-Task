<x-filament-panels::page>
    <div class="revenue-overview">
        @include('filament.pages.partials.revenue-nav', [
            'title' => 'Instructor Balances',
            'items' => $this->navItems(),
        ])

        <section class="revenue-panel">
            <div class="revenue-panel__head revenue-panel__head--split">
                <div>
                    <h3 class="revenue-panel__title">Balance ledger</h3>
                    <p class="revenue-panel__subtitle">Read-only current balances by instructor and currency.</p>
                </div>
                <div class="revenue-pill">{{ $this->balances()->count() }} records</div>
            </div>

            <div class="revenue-table-wrap">
                <table class="revenue-table">
                    <thead>
                        <tr>
                            <th>Instructor</th>
                            <th>Currency</th>
                            <th>Earned</th>
                            <th>Paid</th>
                            <th>Refunded</th>
                            <th>Available</th>
                            <th>Locked</th>
                            <th>Recoverable</th>
                            <th>Last activity</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->balances() as $balance)
                            <tr>
                                <td>
                                    <strong>{{ $balance->instructor->name }}</strong>
                                </td>
                                <td><span class="revenue-badge">{{ $balance->currency }}</span></td>
                                <td>{{ $this->money($balance->earned_cents, $balance->currency) }}</td>
                                <td>{{ $this->money($balance->paid_cents, $balance->currency) }}</td>
                                <td>{{ $this->money($balance->refunded_cents, $balance->currency) }}</td>
                                <td>{{ $this->money($balance->available_cents, $balance->currency) }}</td>
                                <td>{{ $this->money($balance->locked_cents, $balance->currency) }}</td>
                                <td>{{ $this->money($balance->recoverable_cents, $balance->currency) }}</td>
                                <td>{{ $balance->last_activity_at?->format('M j, Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="revenue-empty">No instructor balances. Run the seeders to populate demo data.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
