<?php

namespace App\Livewire\Admin;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class ProductTable extends DataTableComponent
{
    protected $model = Producto::class;

    public function configure(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);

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
        abort_unless(auth()->user()?->hasRole('admin'), 403);

        $query = Producto::query();

        if (Schema::hasTable('producto_imagenes')) {
            $query->with('imagenes');
        }

        return $query;
    }

    public function columns(): array
    {
        return [
            Column::make('ID', 'id')->sortable()->searchable(),
            Column::make('Imagen', 'id')
                ->format(fn ($value, Producto $row) => view('livewire.admin.tables.product-image', compact('row'))->render())
                ->html(),
            Column::make('SKU', 'sku')->sortable()->searchable(),
            Column::make('Producto', 'nombre')->sortable()->searchable(),
            Column::make('Modelo', 'modelo')->sortable()->searchable(),
            Column::make('Marca', 'marca')->sortable()->searchable(),
            Column::make('Precio', 'precio')
                ->sortable()
                ->format(fn ($value) => number_format((float) $value, 2).' Bs'),
            Column::make('Stock físico', 'stock_fisico')->sortable(),
            Column::make('Disponible', 'stock_fisico')
                ->format(fn ($value, Producto $row) => view('livewire.admin.tables.product-stock', compact('row'))->render())
                ->html(),
            Column::make('ABC', 'categoria_abc')->sortable(),
            Column::make('Acciones', 'id')
                ->format(fn ($value, Producto $row) => view('livewire.admin.tables.product-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        return [
            SelectFilter::make('Categoría ABC', 'categoria_abc')
                ->setFirstOption('Todas')
                ->options(['A' => 'A', 'B' => 'B', 'C' => 'C'])
                ->filter(fn (Builder $builder, string $value) => $builder->where('categoria_abc', $value)),
            SelectFilter::make('Disponibilidad', 'disponibilidad')
                ->setFirstOption('Todas')
                ->options([
                    'disponible' => 'Stock suficiente',
                    'bajo' => 'Bajo stock',
                    'agotado' => 'Agotado',
                ])
                ->filter(function (Builder $builder, string $value): void {
                    if ($value === 'disponible') {
                        $builder->whereRaw('(stock_fisico - stock_reservado) > stock_seguridad');
                    } elseif ($value === 'bajo') {
                        $builder->whereRaw('(stock_fisico - stock_reservado) > 0')
                            ->whereRaw('(stock_fisico - stock_reservado) <= stock_seguridad');
                    } elseif ($value === 'agotado') {
                        $builder->whereRaw('(stock_fisico - stock_reservado) <= 0');
                    }
                }),
        ];
    }
}
