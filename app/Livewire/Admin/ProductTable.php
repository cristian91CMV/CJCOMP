<?php

namespace App\Livewire\Admin;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ProductTable extends DataTableComponent
{
    protected $model = Producto::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasAnyRole(['admin', 'tecnico']), 403);

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('id', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar productos...')
            ->setEmptyMessage('No hay productos que coincidan con la búsqueda.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        $user = auth()->user();
        abort_unless($user?->hasAnyRole(['admin', 'tecnico']), 403);

        $query = Producto::query();
        if ($user->hasRole('tecnico')) {
            $query->select([
                'id',
                'nombre',
                'marca',
                'precio',
                'stock',
                'stock_reservado',
            ]);
        }

        return $query->with('imagenes');
    }

    public function columns(): array
    {
        $columns = [];

        if (auth()->user()->hasRole('admin')) {
            $columns[] = Column::make('ID', 'id')->sortable()->searchable();
        }

        $columns = array_merge($columns, [
            Column::make('Imagen', 'id')
                ->format(fn ($value, Producto $row) => view('livewire.admin.tables.product-image', compact('row'))->render())
                ->html(),
            Column::make('Producto', 'nombre')->sortable()->searchable(),
            Column::make('Marca', 'marca')->sortable()->searchable(),
            Column::make('Precio', 'precio')
                ->sortable()
                ->format(fn ($value) => number_format((float) $value, 2).' Bs'),
            Column::make('Disponible', 'stock')
                ->format(fn ($value, Producto $row) => view('livewire.admin.tables.product-stock', compact('row'))->render())
                ->html(),
        ]);

        if (auth()->user()->hasRole('admin')) {
            array_splice($columns, 5, 0, [Column::make('Stock', 'stock')->sortable()]);
            $columns[] = Column::make('Acciones', 'id')
                ->format(fn ($value, Producto $row) => view('livewire.admin.tables.product-actions', compact('row'))->render())
                ->html();
        }

        return $columns;
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Disponibilidad', 'disponibilidad')
                ->setFirstOption('Todas')
                ->options([
                    'disponible' => 'Disponible',
                    'agotado' => 'Agotado',
                ])
                ->filter(function (Builder $builder, string $value): void {
                    if ($value === 'disponible') {
                        $builder->whereColumn('stock', '>', 'stock_reservado');
                    } else {
                        $builder->whereColumn('stock', '<=', 'stock_reservado');
                    }
                }),
        ];
    }
}
