<?php

namespace App\Livewire\Partners\Commissions;

use App\Models\Item;
use App\Models\PaymentStructure;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ItemCommissions extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'type', except: '')]
    public string $deliveryType = '';

    #[Url(as: 'item', except: '')]
    public string $itemId = '';

    #[Url(as: 'partner', except: '')]
    public string $partnerType = '';

    public int $perPage = 10;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }
    public function updatedDeliveryType(): void
    {
        $this->resetPage();
    }
    public function updatedItemId(): void
    {
        $this->resetPage();
    }
    public function updatedPartnerType(): void
    {
        $this->resetPage();
    }
    public function updatedPerPage(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'deliveryType', 'itemId', 'partnerType']);
        $this->resetPage();
    }

    public function render()
    {
        $paymentStructures = PaymentStructure::query()
            ->with('item')
            ->when($this->search !== '', function ($q) {
                $q->where(function ($q) {
                    $q->where('delivery_type', 'like', "%{$this->search}%")
                        ->orWhere('pick_up_drop_off_partner_type', 'like', "%{$this->search}%")
                        ->orWhereHas(
                            'item',
                            fn($q) =>
                            $q->where('name', 'like', "%{$this->search}%")
                        );
                });
            })
            ->when(
                $this->deliveryType !== '',
                fn($q) =>
                $q->where('delivery_type', $this->deliveryType)
            )
            ->when(
                $this->itemId !== '',
                fn($q) =>
                $q->where('item_id', $this->itemId)
            )
            ->when(
                $this->partnerType !== '',
                fn($q) =>
                $q->where('pick_up_drop_off_partner_type', $this->partnerType)
            )
            ->latest('id')
            ->paginate($this->perPage);

        return view('livewire.partners.commissions.item-commissions', [
            'paymentStructures' => $paymentStructures,
            'items'             => Item::orderBy('name')->pluck('name', 'id'),
            'deliveryTypes'     => PaymentStructure::query()
                ->select('delivery_type')
                ->distinct()
                ->pluck('delivery_type')
                ->filter(),
            'partnerTypes'      => PaymentStructure::query()
                ->select('pick_up_drop_off_partner_type')
                ->distinct()
                ->pluck('pick_up_drop_off_partner_type')
                ->filter(),
        ]);
    }
}
