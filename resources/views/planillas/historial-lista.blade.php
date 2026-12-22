@forelse ($rows as $row)
    @if ($row['type'] === 'pago')
        @php $p = $row['item']; @endphp
        <button type="button" class="fila fila-pago"
            data-id="{{ $p->id }}"
            data-empleado="{{ $p->employee->name }}"
            data-periodo="{{ $p->period_start->format('d/m') }} al {{ $p->period_end->format('d/m/Y') }}"
            data-fecha="{{ $p->paid_at->format('d/m/Y g:i a') }}"
            data-dias="{{ $p->days }}"
            data-salario="{{ $plata($p->base) }}"
            data-extras="{{ $plata($p->extras) }}"
            data-rebajos="{{ $plata($p->deductions) }}"
            data-vales="{{ $plata($p->advances) }}"
            data-total="{{ $plata($p->total) }}"
            data-metodo="{{ $metodos[$p->method] ?? '' }}{{ $p->cash_session_id ? ' (de la caja)' : '' }}"
            data-usuario="{{ $p->user->name }}"
            data-items="{{ $p->items->toJson() }}"
            data-anulado="{{ $p->voided_at ? $p->void_reason : '' }}"
            data-url="{{ route('payroll.void', $p) }}">
            <strong>{{ $p->employee->name }}</strong>
            <small>{{ $p->paid_at->format('d/m') }} · Pago del {{ $p->period_start->format('d/m') }} al {{ $p->period_end->format('d/m') }}</small>
            <span class="etq {{ $p->voided_at ? 'anulado' : '' }}">{{ $p->voided_at ? 'Anulado' : $plata($p->total) }}</span>
        </button>
    @else
        @php $a = $row['item']; @endphp
        <button type="button" class="fila fila-vale"
            data-id="{{ $a->id }}"
            data-empleado="{{ $a->employee->name }}"
            data-fecha="{{ $a->given_at->format('d/m/Y') }}"
            data-monto="{{ $plata($a->amount) }}"
            data-falta="{{ $a->voided_at ? '' : $plata($a->pending()) }}"
            data-cuota="{{ $a->installment ? $plata($a->installment) : 'Todo junto' }}"
            data-metodo="{{ $metodos[$a->method] ?? '' }}{{ $a->cash_session_id ? ' (de la caja)' : '' }}"
            data-motivo="{{ $a->reason }}"
            data-anulado="{{ $a->voided_at ? $a->void_reason : '' }}"
            data-url="{{ route('payroll.advances.void', $a) }}">
            <strong>{{ $a->employee->name }}</strong>
            <small>{{ $a->given_at->format('d/m') }} · Vale: {{ $a->reason }}</small>
            <span class="etq {{ $a->voided_at ? 'anulado' : '' }}">{{ $a->voided_at ? 'Anulado' : $plata($a->amount) }}</span>
        </button>
    @endif
@empty
    <div class="vacio"><h3>No hay movimientos con estos filtros</h3></div>
@endforelse