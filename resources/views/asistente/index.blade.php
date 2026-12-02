@extends('layouts.panel')
@section('page_title', 'Asistente virtual')
@section('page_heading', 'Asistente virtual')

@section('page_content')
<div class="row justify-content-center">
    <div class="col-xl-8">
    @unless ($consentido)
        {{-- A5 (Ley 29733): consentimiento previo, informado, expreso e inequívoco --}}
        <div class="card shadow-sm">
            <div class="card-header bg-body"><i class="bi bi-shield-check me-1"></i> Antes de usar el asistente</div>
            <div class="card-body">
                <p>El asistente responde con inteligencia artificial de <b>Google Gemini</b> (Google LLC, servidores fuera del Perú). Para responderle, el sistema le envía:</p>
                <ul class="small">
                    <li>su nombre, programa, ciclo y condición (ingresante o regular);</li>
                    <li>sus cursos desaprobados y los cursos de su matrícula;</li>
                    <li>el estado y los montos de sus pagos;</li>
                    <li>las preguntas que usted escriba.</li>
                </ul>
                <p class="small mb-2"><b>No se envían</b> su DNI, correo, teléfono, N.° de operación ni las observaciones escritas por el personal.
                    Google puede conservar y usar las consultas según sus condiciones de servicio. Usar el asistente es <b>opcional</b>: todos los trámites se hacen igual sin él, y puede retirar su consentimiento cuando quiera.</p>
                <p class="small">Más información en el <a href="{{ route('privacidad') }}" target="_blank" rel="noopener">aviso de privacidad</a>.</p>
                <form method="POST" action="{{ route('asistente.consentir') }}">
                    @csrf
                    <div class="form-check mb-3">
                        <input class="form-check-input @error('acepto') is-invalid @enderror" type="checkbox" name="acepto" value="1" id="acepto" required>
                        <label class="form-check-label" for="acepto">Acepto que mis datos indicados arriba se envíen a Google Gemini para responder mis preguntas.</label>
                        @error('acepto')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <button class="btn btn-primary"><i class="bi bi-chat-dots"></i> Aceptar y usar el asistente</button>
                </form>
            </div>
        </div>
    @else
        <div class="card shadow-sm">
            <div class="card-header bg-body d-flex justify-content-between align-items-center">
                <span><i class="bi bi-robot me-1"></i> Pregunte sobre su matrícula y sus pagos</span>
                <button type="button" id="reiniciar" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-repeat"></i> Nueva conversación</button>
            </div>
            <div id="chat" class="card-body" style="height: 55vh; overflow-y: auto" aria-live="polite">
                <div class="msg modelo">Hola, {{ auth()->user()->estudiante->nombres }}. Soy el asistente del sistema de matrículas. Puedo explicarle cuánto debe pagar, qué cursos le corresponden, el estado de sus pagos o los pasos que siguen. No realizo trámites: le indico dónde hacerlos.</div>
                @foreach ($historial as $m)
                    <div class="msg {{ $m['rol'] }}" data-md="{{ $m['rol'] === 'modelo' ? '1' : '' }}">{{ $m['texto'] }}</div>
                @endforeach
            </div>
            <div class="px-3 pb-2 d-flex flex-wrap gap-2" id="sugerencias">
                @foreach (['¿Cuánto tengo que pagar?', '¿Qué cursos me tocan?', '¿Cómo va mi pago?', '¿Puedo llevar mi curso desaprobado?', '¿Hasta cuándo hay matrícula?'] as $s)
                    <button type="button" class="btn btn-sm btn-outline-primary sugerencia">{{ $s }}</button>
                @endforeach
            </div>
            <form id="form" class="card-footer bg-body d-flex gap-2">
                <label for="pregunta" class="visually-hidden">Su pregunta</label>
                <input id="pregunta" class="form-control" maxlength="500" autocomplete="off" placeholder="Escriba su pregunta…" required>
                <button class="btn btn-primary" id="enviar"><i class="bi bi-send"></i><span class="visually-hidden">Enviar</span></button>
            </form>
        </div>
        <div class="small text-muted mt-2 d-flex justify-content-between flex-wrap gap-2">
            <span><i class="bi bi-info-circle"></i> Respuestas generadas con IA (Google Gemini); pueden contener errores. Ante dudas, consulte en Secretaría Académica o Tesorería.</span>
            <form method="POST" action="{{ route('asistente.revocar') }}" onsubmit="return confirm('¿Retirar su consentimiento? El asistente dejará de enviar sus datos.')">@csrf @method('DELETE')
                <button class="btn btn-link btn-sm p-0 text-muted">Retirar mi consentimiento</button></form>
        </div>
    @endunless
    </div>
</div>
@stop

@push('css')
<style>
    .msg { max-width: 85%; padding: .55rem .8rem; border-radius: .8rem; margin-bottom: .6rem; white-space: pre-wrap; line-height: 1.4; }
    .msg.usuario { margin-left: auto; background: var(--bs-primary); color: #fff; border-bottom-right-radius: .2rem; }
    .msg.modelo { background: var(--bs-tertiary-bg); border: 1px solid var(--bs-border-color); border-bottom-left-radius: .2rem; }
    .msg.modelo ul { margin: .2rem 0; padding-left: 1.2rem; white-space: normal; }
    .msg.error { background: var(--bs-danger-bg-subtle); color: var(--bs-danger-text-emphasis); }
</style>
@endpush

@push('js')
@if ($consentido)
<script>
(() => {
    const chat = document.getElementById('chat'), form = document.getElementById('form'), input = document.getElementById('pregunta'), btn = document.getElementById('enviar');
    const token = document.querySelector('meta[name="csrf-token"]').content;

    // Markdown mínimo y seguro: se escapa todo y solo se permiten negritas y listas.
    const md = (t) => {
        const esc = t.replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const lineas = esc.split('\n'); let html = '', enLista = false;
        for (const l of lineas) {
            const item = l.match(/^\s*[-*•]\s+(.*)$/) || l.match(/^\s*\d+[.)]\s+(.*)$/);
            if (item) { if (!enLista) { html += '<ul>'; enLista = true; } html += '<li>' + item[1] + '</li>'; continue; }
            if (enLista) { html += '</ul>'; enLista = false; }
            html += l + '\n';
        }
        if (enLista) html += '</ul>';
        return html.replace(/\*\*(.+?)\*\*/g, '<strong>$1</strong>').replace(/\n+$/, '');
    };
    const agregar = (rol, texto) => {
        const d = document.createElement('div'); d.className = 'msg ' + rol;
        if (rol === 'modelo') d.innerHTML = md(texto); else d.textContent = texto;
        chat.appendChild(d); chat.scrollTop = chat.scrollHeight; return d;
    };
    chat.querySelectorAll('[data-md="1"]').forEach(d => d.innerHTML = md(d.textContent));
    chat.scrollTop = chat.scrollHeight;

    const enviar = async (texto) => {
        texto = texto.trim(); if (!texto) return;
        agregar('usuario', texto); input.value = ''; btn.disabled = input.disabled = true;
        const espera = agregar('modelo', 'Escribiendo…');
        try {
            const r = await fetch(@json(route('asistente.preguntar')), { method: 'POST', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token }, body: JSON.stringify({ pregunta: texto }) });
            const j = await r.json().catch(() => ({}));
            espera.remove();
            if (r.ok) agregar('modelo', j.respuesta);
            else agregar('error', j.error || (r.status === 429 ? 'Demasiadas preguntas seguidas. Espere un minuto.' : (j.message || 'No se pudo obtener respuesta.')));
        } catch { espera.remove(); agregar('error', 'Sin conexión. Intente de nuevo.'); }
        btn.disabled = input.disabled = false; input.focus();
    };
    form.addEventListener('submit', e => { e.preventDefault(); enviar(input.value); });
    document.querySelectorAll('.sugerencia').forEach(b => b.addEventListener('click', () => enviar(b.textContent)));
    document.getElementById('reiniciar').addEventListener('click', async () => {
        await fetch(@json(route('asistente.reiniciar')), { method: 'DELETE', headers: { 'X-CSRF-TOKEN': token, 'Accept': 'application/json' } });
        chat.querySelectorAll('.msg:not(:first-child)').forEach(d => d.remove());
    });
})();
</script>
@endif
@endpush
