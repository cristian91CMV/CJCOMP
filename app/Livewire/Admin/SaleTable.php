<?php

namespace App\Livewire\Admin;

use App\Models\Venta;
use App\Models\Cliente;
use Illuminate\Database\Eloquent\Builder;
use Rappasoft\LaravelLivewireTables\DataTableComponent;
use Rappasoft\LaravelLivewireTables\Views\Column;
use Rappasoft\LaravelLivewireTables\Views\Filters\DateFilter;
use Rappasoft\LaravelLivewireTables\Views\Filters\SelectFilter;

class SaleTable extends DataTableComponent
{
    protected $model = Venta::class;

    public function configure(): void
    {
        abort_unless(
            auth()->user()?->hasAnyRole(['admin', 'tecnico']),
            403
        );

        $this->setPrimaryKey('id')
            ->setTheme('bootstrap-4')
            ->setDefaultSort('fecha', 'desc')
            ->setPerPageAccepted([5, 10, 25, 50, -1])
            ->setPerPage(10)
            ->setSearchPlaceholder('Buscar ventas...')
            ->setEmptyMessage('No hay ventas que coincidan con la búsqueda.')
            ->setFilterLayoutSlideDown();
    }

    public function builder(): Builder
    {
        $user = auth()->user();
        abort_unless($user?->hasAnyRole(['admin', 'tecnico']), 403);

        $query = Venta::query()->withTotal()->with([
            'cliente.user',
            'detalles.producto',
            'reservas',
            'comprobantes',
            'historial',
        ]);

        if ($user->hasRole('tecnico')) {
            $query->where(function (Builder $sales) use ($user): void {
                $sales->whereHas('historial', fn (Builder $history) => $history
                    ->where('id_usuario', $user->id)
                    ->whereIn('accion', ['venta_creada', 'venta_presencial_registrada', 'comprobante_aprobado', 'comprobante_rechazado']))
                    ->orWhere(function (Builder $pending): void {
                        $pending->where('estado', 'borrador')
                            ->whereNotNull('cliente_id')
                            ->whereHas('comprobantes', fn (Builder $proofs) => $proofs->where('estado', 'pendiente'));
                    });
            });
        }

        return $query;
    }

    public function columns(): array
    {
        return [
            Column::make('#', 'id')->sortable()->searchable(),
            Column::make('Fecha', 'fecha')
                ->sortable()
                ->format(fn ($value) => $value?->format('d/m/Y H:i') ?? '-'),
            Column::make('Cliente')
                ->label(fn (Venta $row) => $row->cliente?->user?->name ?? 'Venta sin cliente vinculado')
                ->searchable(function (Builder $builder, string $search): void {
                    $builder->where(function (Builder $query) use ($search): void {
                        $query->whereHas('cliente.user', fn (Builder $clientQuery) => $clientQuery->where('name', 'like', "%{$search}%"));
                    });
                }),
            Column::make('Productos')
                ->label(fn (Venta $row) => $row->detalles
                    ->map(fn ($detalle) => ($detalle->producto?->nombre ?? $detalle->descripcion).' × '.$detalle->cantidad)
                    ->implode(', '))
                ->searchable(function (Builder $builder, string $search): void {
                    $builder->whereHas('detalles', function (Builder $details) use ($search): void {
                        $details->where('descripcion', 'like', "%{$search}%")
                            ->orWhereHas('producto', fn (Builder $product) => $product->where('nombre', 'like', "%{$search}%"));
                    });
                }),
            Column::make('Unidades')
                ->label(fn (Venta $row) => $row->detalles->sum('cantidad')),
            Column::make('Total')
                ->label(fn (Venta $row) => number_format((float) $row->total, 2).' Bs')
                ->sortable(fn (Builder $builder, string $direction) => $builder->orderBy('total', $direction)),
            Column::make('Estado', 'estado')
                ->sortable()
                ->format(function ($value, Venta $row) {
                    $status = match (true) {
                        $row->devuelta_at !== null => 'devuelta',
                        $row->entregada_at !== null => 'completada',
                        $value === 'borrador' && $row->comprobantes->contains('estado', 'pendiente') => 'en_revision',
                        $value === 'borrador' => 'pendiente_aprobacion',
                        default => $value,
                    };

                    return view('livewire.admin.tables.commercial-status', compact('status'))->render();
                })
                ->html(),
            Column::make('Acciones y comprobantes', 'id')
                ->format(fn ($value, Venta $row) => view('livewire.admin.tables.sale-actions', compact('row'))->render())
                ->html(),
        ];
    }

    public function filters(): array
    {
        $filters = [
            SelectFilter::make('Estado', 'estado')
                ->setFirstOption('Todos')
                ->options([
                    'borrador' => 'Pendiente de aprobación',
                    'confirmada' => 'Confirmada',
                    'anulada' => 'Anulada',
                    'devuelta' => 'Devuelta',
                    'pendiente_revision' => 'Pendiente de revisión',
                ])
                ->filter(function (Builder $builder, string $value): void {
                    if ($value === 'pendiente_revision') {
                        $builder->where('estado', 'borrador')
                            ->whereHas('comprobantes', fn (Builder $query) => $query->where('estado', 'pendiente'));
                        return;
                    }
                    if ($value === 'devuelta') {
                        $builder->where('estado', 'confirmada')->whereNotNull('devuelta_at');
                        return;
                    }
                    $builder->where('estado', $value);
                    if ($value === 'confirmada') {
                        $builder->whereNull('devuelta_at');
                    }
                }),
            DateFilter::make('Fecha', 'fecha')
                ->filter(fn (Builder $builder, string $value) => $builder->whereDate('fecha', $value)),
        ];

        if (auth()->user()->hasRole('admin')) {
            array_splice($filters, 1, 0, [
                SelectFilter::make('Cliente', 'cliente_id')
                    ->setFirstOption('Todos')
                    ->options(Cliente::query()
                        ->with('user:id,name')
                        ->get(['id', 'user_id'])
                        ->mapWithKeys(
                            fn (Cliente $cliente) => [$cliente->id => $cliente->user?->name ?? 'Cliente #'.$cliente->id]
                        )
                        ->all())
                    ->filter(fn (Builder $builder, string $value) => $builder->where('cliente_id', $value)),
            ]);
        }

        return $filters;
    }
}
