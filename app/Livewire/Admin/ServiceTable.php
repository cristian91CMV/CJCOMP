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
        abort_unless(
            auth()->user()?->hasAnyRole(['admin', 'tecnico']),
            403
        );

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
        $user = auth()->user();
        abort_unless($user?->hasAnyRole(['admin', 'tecnico']), 403);

        $query = Servicio::query();
        if ($user->hasRole('tecnico')) {
            $query->select([
                'servicios.id',
                'servicios.nombre_servicio',
                'servicios.descripcion',
                'servicios.estado',
                'servicios.fecha_agendada',
                'servicios.fecha_estimada_entrega',
                'servicios.fecha_finalizacion',
                'servicios.costo_servicio',
                'servicios.cliente_id',
                'servicios.tecnico_id',
                'servicios.diagnostico_tecnico',
                'servicios.observaciones_tecnicas',
                'servicios.created_at',
                'servicios.updated_at',
            ]);
        } else {
            $query->select('servicios.*');
        }

        $relations = [
            'cliente:id,user_id,nombre,apellido_paterno,apellido_materno',
            'tecnico:id,name',
        ];
        if ($user->hasRole('admin')) {
            $relations[] = 'cliente.user:id,name,email';
            $relations[] = 'tecnico:id,name,email';
        }

        return $query->with($relations);
    }

    public function columns(): array
    {
        $columns = [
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
            Column::make('Técnico', 'tecnico.name')
                ->sortable()
                ->searchable()
                ->format(fn ($value) => $value ?: 'Sin asignar'),
            Column::make('Costo', 'costo_servicio')
                ->sortable()
                ->format(fn ($value) => 'Bs '.number_format((float) $value, 2)),
            Column::make('Fecha agendada', 'fecha_agendada')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Fecha est. entrega', 'fecha_estimada_entrega')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Fecha finalización', 'fecha_finalizacion')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Creado', 'created_at')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
        ];

        $columns[] =
            Column::make('Acciones', 'id')
                ->format(fn ($value, Servicio $row) => view('livewire.admin.tables.service-actions', compact('row'))->render())
                ->html();

        return $columns;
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
