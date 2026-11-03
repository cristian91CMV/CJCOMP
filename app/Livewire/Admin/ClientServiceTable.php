<?php

namespace App\Livewire\Admin;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ClientServiceTable extends DataTableComponent
{
    protected $model = Servicio::class;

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
            ->setSearchPlaceholder('Buscar servicios...')
            ->setEmptyMessage('Este cliente no tiene servicios registrados.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return Servicio::query()
            ->with('cliente')
            ->whereHas('cliente', fn (Builder $builder) => $builder->where('user_id', $this->userId));
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable()->searchable(),
            Column::make('Servicio', 'nombre_servicio')->sortable()->searchable(),
            Column::make('Fecha agendada', 'fecha_agendada')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Costo', 'costo_servicio')
                ->sortable()
                ->format(fn ($value) => $value ? 'Bs '.number_format((float) $value, 2) : '-'),
            Column::make('Estado', 'estado')
                ->format(fn ($value, Servicio $row) => view('livewire.admin.tables.client-service-status', compact('row'))->render())
                ->html(),
            Column::make('Acciones', 'id')
                ->format(fn ($value, Servicio $row) => view('livewire.admin.tables.client-service-actions', compact('row'))->render())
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
                    'iniciado' => 'Iniciado',
                    'en_progreso' => 'En progreso',
                    'completado' => 'Completado',
                    'finalizado' => 'Finalizado',
                ])
                ->filter(fn (Builder $builder, string $value) => $builder->where('estado', $value)),
        ];
    }
}
