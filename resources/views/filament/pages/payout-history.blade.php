<x-filament-panels::page>
    <div class="revenue-overview">
        @include('filament.pages.partials.revenue-nav', [
            'title' => 'Payout History',
            'items' => $this->navItems(),
        ])

        <section class="revenue-panel">
            <div class="revenue-panel__head revenue-panel__head--split">
                <div>
                    <h3 class="revenue-panel__title">Provider payout timeline</h3>
                    <p class="revenue-panel__subtitle">Read-only payout records and provider transfer state.</p>
                </div>
                <div class="revenue-pill">{{ $this->payouts()->count() }} records</div>
            </div>

            <div class="revenue-table-wrap">
                <table class="revenue-table">
                    <thead>
                        <tr>
                            <th>Payout</th>
                            <th>Instructor</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Provider transfer</th>
                            <th>Locked</th>
                            <th>Confirmed</th>
                            <th>Failed</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->payouts() as $payout)
                            <tr>
                                <td>#{{ $payout->id }}</td>
                                <td><strong>{{ $payout->instructor->name }}</strong></td>
                                <td>{{ $this->money($payout->amount_cents, $payout->currency) }}</td>
                                <td><span class="revenue-badge revenue-badge--status">{{ $payout->status->value }}</span></td>
                                <td>{{ $payout->provider_transfer_id ?? 'Pending' }}</td>
                                <td>{{ $payout->locked_at?->format('M j, Y H:i') ?? '-' }}</td>
                                <td>{{ $payout->confirmed_at?->format('M j, Y H:i') ?? '-' }}</td>
                                <td>{{ $payout->failed_at?->format('M j, Y H:i') ?? '-' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="revenue-empty">No payouts. Run the seeders or payout command to populate history.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</x-filament-panels::page>
