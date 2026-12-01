<?php

namespace App\Livewire\Admin;

use App\Models\Compra;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class SupplierPurchaseTable extends DataTableComponent
{
    protected $model = Compra::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('fecha', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar compras...')
            ->setEmptyMessage('No hay compras de proveedores que coincidan con la búsqueda.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return Compra::query()->withTotal()->with('detalles.producto');
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable()->searchable(),
            Column::make('Fecha', 'fecha')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Proveedor', 'razon_social')->sortable()->searchable(),
            Column::make('NIT', 'nit')->searchable(),
            Column::make('Productos')
                ->label(fn (Compra $row) => $row->detalles
                    ->map(fn ($detalle) => ($detalle->producto?->nombre ?? $detalle->descripcion).' × '.$detalle->cantidad_compra)
                    ->implode(', '))
                ->searchable(function (Builder $builder, string $search): void {
                    $builder->whereHas('detalles', function (Builder $details) use ($search): void {
                        $details->where('descripcion', 'like', "%{$search}%")
                            ->orWhereHas('producto', fn (Builder $product) => $product->where('nombre', 'like', "%{$search}%"));
                    });
                }),
            Column::make('Total')
                ->label(fn (Compra $row) => number_format((float) $row->total, 2).' Bs')
                ->sortable(fn (Builder $builder, string $direction) => $builder->orderBy('total', $direction)),
            Column::make('Estado', 'estado')
                ->sortable()
                ->format(fn ($value) => view('livewire.admin.tables.commercial-status', ['status' => $value])->render())
                ->html(),
            Column::make('Acciones', 'id')
                ->format(fn ($value, Compra $row) => view('livewire.admin.tables.supplier-purchase-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Estado', 'estado')
                ->setFirstOption('Todos')
                ->options([
                    'borrador' => 'Borrador',
                    'confirmada' => 'Confirmada',
                    'anulada' => 'Anulada',
                ])
                ->filter(fn (Builder $builder, string $value) => $builder->where('estado', $value)),
            DateFilter::make('Fecha', 'fecha')
                ->filter(fn (Builder $builder, string $value) => $builder->whereDate('fecha', $value)),
        ];
    }
}
