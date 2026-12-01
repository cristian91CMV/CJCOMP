<?php

namespace App\Livewire\Client;

use App\Models\Venta;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;

class PurchaseTable extends DataTableComponent
{
    protected $model = Venta::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('cliente'), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('fecha', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar compras...')
            ->setEmptyMessage('Todavía no tienes compras registradas.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('cliente'), 403);

        return Venta::query()
            ->withTotal()
            ->with(['detalles.producto', 'reservas', 'comprobantes'])
            ->whereHas('cliente', fn (Builder $builder) => $builder->where('user_id', auth()->id()))
            ->whereIn('estado', ['borrador', 'confirmada', 'anulada']);
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable()->searchable(),
            Column::make('Fecha', 'fecha')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Productos')
                ->label(fn (Venta $row) => $row->detalles
                    ->map(fn ($detalle) => ($detalle->producto?->nombre ?? $detalle->descripcion)
                        .' × '.$detalle->cantidad
                        .' · '.number_format((float) $detalle->precio_unitario, 2).' Bs c/u'
                        .' · Subtotal '.number_format($detalle->cantidad * (float) $detalle->precio_unitario, 2).' Bs')
                    ->implode(', '))
                ->searchable(function (Builder $builder, string $search): void {
                    $builder->whereHas('detalles', function (Builder $details) use ($search): void {
                        $details->where('descripcion', 'like', "%{$search}%")
                            ->orWhereHas('producto', fn (Builder $product) => $product->where('nombre', 'like', "%{$search}%"));
                    });
                }),
            Column::make('Observaciones')
                ->label(fn (Venta $row) => $row->observaciones ?: '—'),
            Column::make('Total')
                ->label(fn (Venta $row) => number_format((float) $row->total, 2).' Bs')
                ->sortable(fn (Builder $builder, string $direction) => $builder->orderBy('total', $direction)),
            Column::make('Estado', 'estado')
                ->format(fn ($value, Venta $row) => view('livewire.admin.tables.commercial-status', [
                    'status' => $row->devuelta_at
                        ? 'devuelta'
                        : match ($value) {
                            'borrador' => 'pendiente_aprobacion',
                            default => $value,
                        },
                ])->render())
                ->html(),
            Column::make('Comprobantes', 'id')
                ->format(fn ($value, Venta $row) => view('livewire.client.purchase-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        return [
            DateFilter::make('Fecha', 'fecha')
                ->filter(fn (Builder $builder, string $value) => $builder->whereDate('fecha', $value)),
        ];
    }
}
