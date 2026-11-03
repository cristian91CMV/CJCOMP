<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ClientTable extends DataTableComponent
{
    protected $model = User::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('id', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar clientes...')
            ->setEmptyMessage('No hay clientes que coincidan con la búsqueda.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return User::query()
            ->role('cliente')
            ->with(['cliente', 'roles'])
            ->withCount('servicios');
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable(),
            Column::make('Avatar', 'id')
                ->format(fn ($value, User $row) => view('livewire.admin.tables.client-avatar', compact('row'))->render())
                ->html(),
            Column::make('Nombre completo', 'cliente.nombre')
                ->sortable()
                ->searchable(function (Builder $builder, string $search): void {
                    $builder->where(function (Builder $query) use ($search): void {
                        $query->where('name', 'like', "%{$search}%")
                            ->orWhereHas('cliente', function (Builder $clientQuery) use ($search): void {
                                $clientQuery->where('nombre', 'like', "%{$search}%")
                                    ->orWhere('apellido_paterno', 'like', "%{$search}%")
                                    ->orWhere('apellido_materno', 'like', "%{$search}%");
                            });
                    });
                })
                ->format(fn ($value, User $row) => trim(implode(' ', array_filter([
                    $row->cliente?->nombre ?? $row->name,
                    $row->cliente?->apellido_paterno,
                    $row->cliente?->apellido_materno,
                ])))),
            Column::make('Correo', 'email')->sortable()->searchable(),
            Column::make('Teléfono', 'cliente.telefono')->sortable()->searchable(),
            Column::make('Servicios')
                ->label(fn (User $row) => $row->servicios_count)
                ->sortable(fn (Builder $builder, string $direction) => $builder->orderBy('servicios_count', $direction)),
            Column::make('Acciones', 'id')
                ->format(fn ($value, User $row) => view('livewire.admin.tables.client-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Servicios registrados', 'servicios')
                ->setFirstOption('Todos')
                ->options(['si' => 'Con servicios', 'no' => 'Sin servicios'])
                ->filter(function (Builder $builder, string $value): void {
                    $value === 'si' ? $builder->has('servicios') : $builder->doesntHave('servicios');
                }),
        ];
    }
}
