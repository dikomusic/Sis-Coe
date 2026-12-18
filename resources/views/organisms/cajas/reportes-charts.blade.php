<!-- Organismo: Gráficos Analíticos del Arqueo y Reporte -->
<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 no-print">
    <!-- Gráfico 1: Dona - Distribución por Disciplina -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-3 border-b border-slate-100 dark:border-slate-800 pb-2">
            <h3 class="font-bold text-slate-800 dark:text-white text-xs uppercase tracking-wider">Ingresos por Disciplina</h3>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Distribución</span>
        </div>
        <div class="relative h-60 flex items-center justify-center">
            @if(count($porDisciplina) > 0)
                <canvas id="chartDisciplinas"></canvas>
            @else
                <p class="text-xs text-slate-400 text-center">Sin datos en este período.</p>
            @endif
        </div>
    </div>

    <!-- Gráfico 2: Barras - Ingresos por Categoría -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-3 border-b border-slate-100 dark:border-slate-800 pb-2">
            <h3 class="font-bold text-slate-800 dark:text-white text-xs uppercase tracking-wider">Ingresos por Categoría</h3>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Socio / Benef / U.E.E.</span>
        </div>
        <div class="relative h-60 flex items-center justify-center">
            @if(count($porTipoPersona) > 0)
                <canvas id="chartCategorias"></canvas>
            @else
                <p class="text-xs text-slate-400 text-center">Sin datos en este período.</p>
            @endif
        </div>
    </div>

    <!-- Gráfico 3: Línea - Tendencia de Cobros -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-4 shadow-sm">
        <div class="flex items-center justify-between mb-3 border-b border-slate-100 dark:border-slate-800 pb-2">
            <h3 class="font-bold text-slate-800 dark:text-white text-xs uppercase tracking-wider">
                {{ $filtro === 'todo' ? 'Evolución Mensual' : 'Tendencia de Cobros' }}
            </h3>
            <span class="text-[10px] text-slate-400 font-bold uppercase">Cronología</span>
        </div>
        <div class="relative h-60 flex items-center justify-center">
            @if(count($tendencia) > 0)
                <canvas id="chartSemanal"></canvas>
            @else
                <p class="text-xs text-slate-400 text-center">Sin datos en este período.</p>
            @endif
        </div>
    </div>
</div>

@push('scripts')
<script src="{{ asset('vendor/chart.umd.min.js') }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const paletaCOE = [
        '#FF0066', '#EDD00A', '#3B82F6', '#10B981',
        '#8B5CF6', '#F97316', '#06B6D4', '#64748B',
        '#EC4899', '#14B8A6', '#F43F5E', '#84CC16'
    ];

    @if(count($porDisciplina) > 0)
    const ctxDisc = document.getElementById('chartDisciplinas');
    if (ctxDisc) {
        new Chart(ctxDisc, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode(array_keys($porDisciplina->toArray())) !!},
                datasets: [{
                    data: {!! json_encode(array_column($porDisciplina->toArray(), 'total')) !!},
                    backgroundColor: paletaCOE,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, font: { size: 9, weight: 'bold' } } }
                }
            }
        });
    }
    @endif

    @if(count($porTipoPersona) > 0)
    const ctxCat = document.getElementById('chartCategorias');
    if (ctxCat) {
        new Chart(ctxCat, {
            type: 'bar',
            data: {
                labels: {!! json_encode(array_keys($porTipoPersona->toArray())) !!},
                datasets: [{
                    label: 'Recaudado (Bs.)',
                    data: {!! json_encode(array_column($porTipoPersona->toArray(), 'total')) !!},
                    backgroundColor: ['#FF0066', '#EDD00A', '#3B82F6', '#10B981'],
                    borderRadius: 6
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true }, x: { grid: { display: false } } },
                plugins: { legend: { display: false } }
            }
        });
    }
    @endif

    @if(count($tendencia) > 0)
    const ctxSem = document.getElementById('chartSemanal');
    if (ctxSem) {
        new Chart(ctxSem, {
            type: 'line',
            data: {
                labels: {!! json_encode(array_column($tendencia, 'dia')) !!},
                datasets: [{
                    label: 'Total (Bs.)',
                    data: {!! json_encode(array_column($tendencia, 'total')) !!},
                    borderColor: '#FF0066',
                    backgroundColor: 'rgba(255, 0, 102, 0.1)',
                    tension: 0.3,
                    fill: true,
                    pointBackgroundColor: '#FF0066',
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true }, x: { grid: { display: false } } },
                plugins: { legend: { display: false } }
            }
        });
    }
    @endif
});
</script>
@endpush
