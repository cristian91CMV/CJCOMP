<?php

namespace App\Livewire\Admin;

use App\Models\Pedido;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ClientOrderTable extends DataTableComponent
{
    protected $model = Pedido::class;

    public int $userId;

    public function mount(int $userId): void
    {
        $this->userId = $userId;
    }

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('id', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(5)
            ->setSearchPlaceholder('Buscar pedidos...')
            ->setEmptyMessage('Este cliente no tiene compras registradas.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return Pedido::query()
            ->whereHas('cliente', fn (Builder $builder) => $builder->where('user_id', $this->userId));
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable()->searchable(),
            Column::make('Fecha', 'fecha_pedido')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Total', 'total')
                ->sortable()
                ->format(fn ($value) => $value ? 'S/ '.number_format((float) $value, 2) : '-'),
            Column::make('Estado', 'estado')
                ->format(fn ($value, Pedido $row) => view('livewire.admin.tables.order-status', compact('row'))->render())
                ->html(),
            Column::make('Acciones', 'id')
                ->format(fn ($value, Pedido $row) => view('livewire.admin.tables.client-order-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Estado', 'estado')
                ->setFirstOption('Todos')
                ->options([
                    'pendiente' => 'Pendiente',
                    'confirmado' => 'Confirmado',
                    'procesando' => 'Procesando',
                    'enviado' => 'Enviado',
                    'entregado' => 'Entregado',
                    'completado' => 'Completado',
                    'cancelado' => 'Cancelado',
                    'rechazado' => 'Rechazado',
                ])
                ->filter(fn (Builder $builder, string $value) => $builder->where('estado', $value)),
            DateFilter::make('Fecha', 'fecha_pedido')
                ->filter(fn (Builder $builder, string $value) => $builder->whereDate('fecha_pedido', $value)),
        ];
    }
}
