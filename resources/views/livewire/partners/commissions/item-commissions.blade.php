<div>
    <div>
        {{-- Filters --}}
        <div style="display:flex; flex-wrap:wrap; gap:12px; margin-bottom:1rem; align-items:flex-end;">
            <div style="flex:1; min-width:200px;">
                <label style="display:block; font-size:.8rem; color:#6b7280; margin-bottom:4px;">Search</label>
                <input type="text" wire:model.live.debounce.300ms="search"
                    placeholder="Item, delivery type…"
                    style="width:100%; padding:8px 12px; border:1px solid #d1d5db; border-radius:6px;">
            </div>

            <div style="min-width:200px;">
                <label style="display:block; font-size:.8rem; color:#6b7280; margin-bottom:4px;">Item</label>
                <select wire:model.live="itemId"
                    style="width:100%; padding:8px 12px; border:1px solid #d1d5db; border-radius:6px;">
                    <option value="">All Items</option>
                    @foreach($items as $id => $name)
                    <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>

            <div style="min-width:100px;">
                <label style="display:block; font-size:.8rem; color:#6b7280; margin-bottom:4px;">Per Page</label>
                <select wire:model.live="perPage"
                    style="width:100%; padding:8px 12px; border:1px solid #d1d5db; border-radius:6px;">
                    @foreach([10, 25, 50, 100] as $n)
                    <option value="{{ $n }}">{{ $n }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <button wire:click="resetFilters"
                    style="padding:8px 16px; background:#ef4444; color:#fff; border:none; border-radius:6px; cursor:pointer;">
                    Reset
                </button>
            </div>
        </div>

        {{-- Table --}}
        <div style="overflow-x: auto; margin: 1rem 0;">
            <table style="width: 100%; border-collapse: collapse; background: white; border-radius: 8px; overflow: hidden; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
                <thead>
                    <tr style="background: #4361ee; color: white;">
                        <th style="padding: 12px 16px; text-align: left; font-weight: 600;">#</th>
                        <th style="padding: 12px 16px; text-align: left; font-weight: 600;">Item</th>
                        <th style="padding: 12px 16px; text-align: left; font-weight: 600;">PickUp Partner</th>
                        <th style="padding: 12px 16px; text-align: right; font-weight: 600;">DropOff partner</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($paymentStructures as $row)
                    <tr style="border-bottom: 1px solid #e5e7eb;">
                        <td style="padding: 12px 16px;">{{ $loop->iteration + ($paymentStructures->firstItem() - 1) }}</td>
                        <td style="padding: 12px 16px;">
                            <strong>{{ $row->item?->name ?? '—' }}</strong>
                        </td>
                        <td style="padding: 12px 16px; color:#10b981; font-weight:600;">
                            Kesh {{ number_format((float) $row->pick_up_drop_off_partner_amount, 2) }}
                        </td>
                        <td style="padding: 12px 16px; text-align:right; color:#10b981; font-weight:600;">
                            Kesh {{ number_format((float) $row->pick_up_drop_off_partner_amount, 2) }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" style="padding: 24px; text-align:center; color:#6b7280;">
                            No payment structures found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $paymentStructures->links() }}
    </div>
</div>