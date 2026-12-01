<?php

namespace App\Livewire\Admin;

use App\Models\Kardex;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class KardexTable extends DataTableComponent
{
    protected $model = Kardex::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('fecha', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar movimientos...')
            ->setEmptyMessage('No hay movimientos de inventario que coincidan con la búsqueda.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return Kardex::query()->with(['producto', 'compra', 'venta']);
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable()->searchable(),
            Column::make('Fecha', 'fecha')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Producto', 'producto.nombre')->sortable()->searchable(),
            Column::make('Movimiento', 'tipo_movimiento')
                ->sortable()
                ->searchable()
                ->format(fn ($value) => view('livewire.admin.tables.kardex-movement', ['movement' => $value])->render())
                ->html(),
            Column::make('Cantidad', 'cantidad_movimiento')->sortable(),
            Column::make('Costo unitario', 'costo_movimiento')
                ->sortable()
                ->format(fn ($value) => $value !== null ? number_format((float) $value, 2).' Bs' : '—'),
            Column::make('Referencia', 'compra_id')
                ->format(fn ($value, Kardex $row) => $value
                    ? "Compra #{$value} — ".($row->compra?->razon_social ?? '')
                    : ($row->venta_id ? "Venta #{$row->venta_id}" : 'Inventario inicial / ajuste')),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Movimiento', 'tipo_movimiento')
                ->setFirstOption('Todos')
                ->options([
                    'entrada' => 'Entrada',
                    'salida' => 'Salida',
                    'ajuste' => 'Ajuste',
                ])
                ->filter(fn (Builder $builder, string $value) => $builder->where('tipo_movimiento', $value)),
            DateFilter::make('Fecha', 'fecha')
                ->filter(fn (Builder $builder, string $value) => $builder->whereDate('fecha', $value)),
        ];
    }
}
