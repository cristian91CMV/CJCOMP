<?php

namespace App\Livewire\Admin;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Permission\Models\Role;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class UserTable extends DataTableComponent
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
            ->setSearchPlaceholder('Buscar usuarios...')
            ->setEmptyMessage('No hay usuarios que coincidan con la búsqueda.');
    }

    public function builder(): Builder
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        return User::query()
            ->with('roles')
            ->where('id', '!=', auth()->id());
    }

    public function columns(): array
    {
        $roles = Role::query()
            ->orderBy('name')
            ->pluck('name')
            ->mapWithKeys(fn (string $name) => [$name => match ($name) {
                'admin' => 'Administrador',
                'tecnico' => 'Técnico',
                'cliente' => 'Cliente',
                default => ucfirst($name),
            }])
            ->all();

        return [
            Column::make('ID', 'id')->sortable()->searchable(),
            Column::make('Nombre', 'name')->sortable()->searchable(),
            Column::make('Correo', 'email')->sortable()->searchable(),
            Column::make('Rol', 'id')
                ->format(fn ($value, User $row) => view('livewire.admin.tables.user-role', [
                    'row' => $row,
                    'roles' => $roles,
                ])->render())
                ->html(),
            Column::make('Creado', 'created_at')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y') ?? '-'),
            Column::make('Acciones', 'id')
                ->format(fn ($value, User $row) => view('livewire.admin.tables.user-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Rol', 'rol')
                ->setFirstOption('Todos')
                ->options([
                    'admin' => 'Administrador',
                    'tecnico' => 'Técnico',
                    'cliente' => 'Cliente',
                ])
                ->filter(fn (Builder $builder, string $value) => $builder->role($value)),
            DateFilter::make('Fecha de creación', 'created_at')
                ->filter(fn (Builder $builder, string $value) => $builder->whereDate('created_at', $value)),
        ];
    }
}
