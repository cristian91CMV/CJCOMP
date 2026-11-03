<?php

namespace App\Livewire\Admin;

use App\Models\Servicio;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ServiceTable extends DataTableComponent
{
    protected $model = Servicio::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('id', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar servicios...')
            ->setEmptyMessage('No hay servicios que coincidan con la búsqueda.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return Servicio::query()->with('cliente.user');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable()->searchable(),
            Column::make('Servicio', 'nombre_servicio')->sortable()->searchable(),
            Column::make('Cliente', 'cliente.nombre')
                ->sortable()
                ->searchable(function (Builder $builder, string $search): void {
                    $builder->where(function (Builder $query) use ($search): void {
                        $query->whereHas('cliente', function (Builder $clientQuery) use ($search): void {
                            $clientQuery->where('nombre', 'like', "%{$search}%")
                                ->orWhere('apellido_paterno', 'like', "%{$search}%")
                                ->orWhere('apellido_materno', 'like', "%{$search}%");
                        });
                    });
                })
                ->format(fn ($value, Servicio $row) => view('livewire.admin.tables.service-client', compact('row'))->render())
                ->html(),
            Column::make('Estado', 'estado')
                ->format(fn ($value, Servicio $row) => view('livewire.admin.tables.service-status', compact('row'))->render())
                ->html(),
            Column::make('Fecha agendada', 'fecha_agendada')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Fecha est. entrega', 'fecha_estimada_entrega')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Fecha finalización', 'fecha_finalizacion')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Costo', 'costo_servicio')
                ->sortable()
                ->format(fn ($value) => 'Bs '.number_format((float) $value, 2)),
            Column::make('Creado', 'created_at')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Acciones', 'id')
                ->format(fn ($value, Servicio $row) => view('livewire.admin.tables.service-actions', compact('row'))->render())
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
