<table class="table table-sm table-striped mb-0">
    <thead class="table-cabecera"><tr><th>DNI</th><th>Estudiante</th><th>Programa</th><th>Período</th><th>Ciclo</th><th>Estado</th></tr></thead>
    <tbody>
    @forelse ($matriculas as $m)
        <tr><td>{{ $m->estudiante->dni }}</td><td>{{ $m->estudiante->nombreCompleto() }}</td><td>{{ $m->estudiante->programa->nombre }}</td>
            <td>{{ $m->periodo->nombre }}</td><td>{{ $m->ciclo }}</td><td>{{ $m->estado->label() }}</td></tr>
    @empty
        <tr><td colspan="6" style="text-align:center">Sin resultados.</td></tr>
    @endforelse
    </tbody>
</table>
