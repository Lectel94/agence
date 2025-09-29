@extends('menu')

@section('title', 'Resultado do Relatório')

@section('main')
<div class="welcome-card">
    <h2>Performance Comercial</h2>



</div>
<div class="main-content">
    <div class="container-fluid px-0">
        <div id="app" class="container-fluid px-4 py-4">
            <!-- Header Section -->


            <!-- Mensajes -->
            <div v-if="mensaje.texto" :class="`alert alert-${mensaje.tipo} alert-dismissible fade show`" role="alert">
                <i :class="`fas fa-${mensaje.icono} me-2`"></i>@{{ mensaje.texto }}
                <button type="button" class="btn-close" @click="limpiarMensaje"></button>
            </div>

            <!-- Tabs Navigation -->
            <div class="card mb-4">
                <div class="card-body py-3">
                    <div class="d-flex justify-content-center">
                        <div class="btn-group nav-pills" role="group">
                            <button type="button" class="btn btn-outline-primary active tab-button px-4 py-2">
                                <i class="fas fa-user-tie me-2"></i>Por Consultor
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Section -->
            <div class="card">
                <div class="card-body">
                    <h4 class="text-muted mb-3">Seleccione los parámetros para generar reportes</h4>
                    <form @submit.prevent="generarReporte">
                        <!-- Period Selection -->
                        <div class="row mb-4">
                            <div class="col-12 col-md-8">
                                <div class="d-flex flex-column flex-md-row align-items-md-center gap-2 gap-md-3">
                                    <label class="form-label mb-0 fw-semibold">Período de Análisis:</label>
                                    <div class="d-flex flex-column flex-md-row align-items-center gap-2 flex-wrap mb-3">
                                        <div class="d-flex align-items-center gap-1 flex-grow-1">
                                            <select class="form-select form-select-sm w-auto flex-grow-1 flex-md-grow-0"
                                                style="min-width: 100px;" v-model="filtros.mes_inicio" required>
                                                <option v-for="(mes, index) in meses" :value="index + 1">@{{ mes }}
                                                </option>
                                            </select>
                                            <select class="form-select form-select-sm w-auto flex-grow-1 flex-md-grow-0"
                                                style="min-width: 80px;" v-model="filtros.ano_inicio" required>
                                                <option v-for="ano in anos" :value="ano">@{{ ano }}</option>
                                            </select>
                                        </div>
                                        <span class="mx-1 mx-md-2 text-muted">a</span>
                                        <div class="d-flex align-items-center gap-1 flex-grow-1">
                                            <select class="form-select form-select-sm w-auto flex-grow-1 flex-md-grow-0"
                                                style="min-width: 100px;" v-model="filtros.mes_fin" required>
                                                <option v-for="(mes, index) in meses" :value="index + 1">@{{ mes }}
                                                </option>
                                            </select>
                                            <select class="form-select form-select-sm w-auto flex-grow-1 flex-md-grow-0"
                                                style="min-width: 80px;" v-model="filtros.ano_fin" required>
                                                <option v-for="ano in anos" :value="ano">@{{ ano }}</option>
                                            </select>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <button type="submit" class="btn btn-primary btn-icon" :disabled="cargando">
                                        <i class="fas fa-file-alt me-2"></i>
                                        <span v-if="cargando">Calculando...</span>
                                        <span v-else>Relatorio</span>
                                    </button>
                                    <button type="button" class="btn btn-success btn-icon" @click="generarGrafico"
                                        :disabled="cargandoGrafico || consultoresSeleccionados.length === 0">
                                        <i class="fas fa-chart-bar me-2"></i>
                                        <span v-if="cargandoGrafico">Generando...</span>
                                        <span v-else>Gráfico</span>
                                    </button>

                                    <!-- Nuevo botón Pizza -->
                                    <button type="button" class="btn btn-warning btn-icon" @click="generarGraficoTorta"
                                        :disabled="cargandoPizza || consultoresSeleccionados.length === 0">
                                        <i class="fas fa-chart-pie me-2"></i>
                                        <span v-if="cargandoPizza">Generando...</span>
                                        <span v-else>Pizza</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Consultants Selection -->
                        <div class="row">
                            <div class="col-12">
                                <div class="border-top pt-3">
                                    <label class="form-label fw-semibold mb-3">Selección de Consultores</label>
                                    <div class="row align-items-start">
                                        <div class="col-md-5">
                                            <div class="card">
                                                <div class="card-header py-2 bg-light">
                                                    <small class="fw-semibold">Consultores Disponibles</small>
                                                    <span class="badge bg-primary float-end">@{{
                                                        consultoresDisponibles.length }}</span>
                                                </div>
                                                <div class="card-body p-0">
                                                    <select multiple class="form-select border-0" size="8"
                                                        style="height: 200px;" v-model="seleccionadosDisponibles">
                                                        <option v-for="consultor in consultoresDisponibles"
                                                            :value="consultor.co_usuario">
                                                            @{{ consultor.no_usuario }}
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div
                                            class="col-md-2 d-flex flex-column justify-content-center align-items-center py-4">
                                            <button type="button" class="btn btn-primary mb-2 w-100"
                                                @click="moverConsultores('disponibles', 'seleccionados')">
                                                <i class="fas fa-arrow-right"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-secondary w-100"
                                                @click="moverConsultores('seleccionados', 'disponibles')">
                                                <i class="fas fa-arrow-left"></i>
                                            </button>
                                            <div class="mt-3">
                                                <button type="button" class="btn btn-sm btn-outline-primary w-100"
                                                    @click="seleccionarTodos('disponibles')">
                                                    Todos <i class="fas fa-check-double"></i>
                                                </button>
                                                <button type="button"
                                                    class="btn btn-sm btn-outline-secondary w-100 mt-1"
                                                    @click="limpiarSeleccion('disponibles')">
                                                    Limpiar <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="col-md-5">
                                            <div class="card">
                                                <div class="card-header py-2 bg-light">
                                                    <small class="fw-semibold">Consultores Seleccionados</small>
                                                    <span class="badge bg-success float-end">@{{
                                                        consultoresSeleccionados.length }}</span>
                                                </div>
                                                <div class="card-body p-0">
                                                    <select multiple class="form-select border-0" size="8"
                                                        style="height: 200px;" v-model="seleccionadosActivos">
                                                        <option v-for="consultor in consultoresSeleccionados"
                                                            :value="consultor.co_usuario">
                                                            @{{ consultor.no_usuario }}
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="row mt-4">
                            <div class="col-12">
                                <div class="d-flex justify-content-end gap-2 border-top pt-3">
                                    <button type="button" class="btn btn-outline-secondary" @click="limpiarFormulario">
                                        <i class="fas fa-redo me-2"></i>Limpiar
                                    </button>
                                    <button type="submit" class="btn btn-primary" :disabled="cargando">
                                        <i class="fas fa-play me-2"></i>
                                        <span v-if="cargando">Calculando...</span>
                                        <span v-else>Generar Reporte</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Results Section -->
            <div v-if="resultados.length > 0" class="card mt-4">
                <div class="card-header bg-success text-white">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-chart-line me-2"></i>Resultados del Reporte
                        <small class="float-end">@{{ resultados.length }} consultor(es)</small>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div v-for="(resultado, index) in resultados" :key="resultado.consultor.co_usuario" class="mb-4">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th colspan="6" class="table-info">
                                            <div class="d-flex align-items-center py-2">
                                                <i class="fas fa-user-tie text-primary me-2"></i>
                                                <strong class="h6 mb-0">@{{ resultado.consultor.no_usuario }}</strong>
                                                <span class="badge bg-primary ms-2">ID: @{{
                                                    resultado.consultor.co_usuario
                                                    }}</span>
                                            </div>
                                        </th>
                                    </tr>
                                    <tr>
                                        <th class="text-center">Período</th>
                                        <th class="text-center">Receita Líquida</th>
                                        <th class="text-center">Custo Fixo</th>
                                        <th class="text-center">Comissão</th>
                                        <th class="text-center">Lucro</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="mes in resultado.datos_mensuales" :key="`${mes.mes}-${mes.ano}`">
                                        <td class="fw-semibold">@{{ mes.mes_nombre }} de @{{ mes.ano }}</td>
                                        <td class="text-end text-success fw-bold">R$ @{{
                                            formatCurrency(mes.receita_liquida)
                                            }}</td>
                                        <td class="text-end text-danger">- R$ @{{ formatCurrency(mes.custo_fixo) }}</td>
                                        <td class="text-end text-danger">- R$ @{{ formatCurrency(mes.comissao) }}</td>
                                        <td class="text-end fw-bold"
                                            :class="mes.lucro >= 0 ? 'text-success' : 'text-danger'">
                                            @{{ mes.lucro >= 0 ? 'R$ ' : '- R$ ' }}@{{
                                            formatCurrency(Math.abs(mes.lucro))
                                            }}
                                        </td>
                                    </tr>

                                    <!-- Totales -->
                                    <tr class="table-warning">
                                        <td class="fw-bold">TOTALES</td>
                                        <td class="text-end fw-bold">R$ @{{
                                            formatCurrency(resultado.totales.receita_liquida_total) }}</td>
                                        <td class="text-end fw-bold">- R$ @{{
                                            formatCurrency(resultado.totales.custo_fixo_total) }}</td>
                                        <td class="text-end fw-bold">- R$ @{{
                                            formatCurrency(resultado.totales.comissao_total) }}</td>
                                        <td class="text-end fw-bold"
                                            :class="resultado.totales.lucro_total >= 0 ? 'text-primary' : 'text-danger'">
                                            @{{ resultado.totales.lucro_total >= 0 ? 'R$ ' : '- R$ ' }}@{{
                                            formatCurrency(Math.abs(resultado.totales.lucro_total)) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal para Gráfico -->
            <div class="modal fade" id="graficoModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-xl">
                    <div class="modal-content">
                        <div class="modal-header bg-success text-white">
                            <h5 class="modal-title">
                                <i class="fas fa-chart-bar me-2"></i>Gráfico de Desempeño - Receita Líquida vs Costo
                                Fijo
                                Promedio
                            </h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <!-- Selector de Período para el Gráfico -->
                            <div class="row mb-4" v-if="datosGrafico.periodos.length > 0">

                                <div class="d-flex align-items-end h-100">
                                    <div class="alert alert-info py-2 mb-0">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            <strong>Costo Fijo Promedio:</strong>
                                            R$ @{{ formatCurrency(datosGrafico.costo_fijo_promedio) }}
                                        </small>
                                    </div>
                                </div>

                            </div>

                            <!-- Canvas del Gráfico -->
                            <div class="chart-container" style="height: 500px;">
                                <canvas id="graficoDesempeno"></canvas>
                            </div>




                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>

                        </div>
                    </div>
                </div>
            </div>

            <!-- Nuevo Modal para Gráfico de Torta (Pizza) -->
            <div class="modal fade" id="pizzaModal" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg">
                    <div class="modal-content">
                        <div class="modal-header bg-warning text-dark">
                            <h5 class="modal-title">
                                <i class="fas fa-chart-pie me-2"></i>Distribución de Receita Líquida por Consultor
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <!-- Información del período -->
                            <div class="row mb-4">
                                <div class="col-12">
                                    <div class="alert alert-info">
                                        <small>
                                            <i class="fas fa-info-circle me-1"></i>
                                            <strong>Período analizado:</strong>
                                            @{{ filtros.mes_inicio }}/@{{ filtros.ano_inicio }} - @{{ filtros.mes_fin
                                            }}/@{{
                                            filtros.ano_fin }}
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <!-- Canvas del Gráfico de Torta -->
                            <div class="chart-container" style="height: 400px;">
                                <canvas id="graficoTorta"></canvas>
                            </div>


                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>



    </div>
</div>


<script>
    const { createApp, ref, computed, onMounted } = Vue;

        createApp({
            setup() {
                // Datos reactivos
                const consultores = ref(@json($consultores));
                const seleccionadosDisponibles = ref([]);
                const seleccionadosActivos = ref([]);
                const resultados = ref([]);
                const cargando = ref(false);



                const filtros = ref({
                    mes_inicio: 9,
                    ano_inicio: new Date().getFullYear(),
                    mes_fin: 9,
                    ano_fin: new Date().getFullYear()
                });

                const mensaje = ref({
                    texto: '',
                    tipo: 'success',
                    icono: 'check'
                });


                const datosGrafico = ref({
                    consultores: [],
                    costo_fijo_promedio: 0,
                    periodos: []
                });

                const periodoGraficoSeleccionado = ref(null);
                const cargandoGrafico = ref(false);
                let graficoChart = null;

                const cargandoPizza = ref(false);
                const datosPizza = ref([]);
                const totalReceitaPizza = ref(0);
                let graficoTorta = null;

                const meses = [
                    'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio',
                    'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'
                ];

                const anos = computed(() => {
                    const startYear = 2003;
                    const endYear = 2007;
                    return Array.from({ length: endYear - startYear + 1 }, (_, i) => startYear + i);
                });

                // Computed properties
                const consultoresDisponibles = computed(() => {
                    return consultores.value.filter(consultor =>
                        !consultoresSeleccionados.value.some(sel => sel.co_usuario === consultor.co_usuario)
                    );
                });

                const consultoresSeleccionados = computed(() => {
                    return consultores.value.filter(consultor =>
                        seleccionadosActivos.value.includes(consultor.co_usuario)
                    );
                });

                // Métodos
                const moverConsultores = (desde, hacia) => {
                    if (desde === 'disponibles') {
                        seleccionadosActivos.value = [
                            ...seleccionadosActivos.value,
                            ...seleccionadosDisponibles.value
                        ];
                        seleccionadosDisponibles.value = [];
                    } else {
                        seleccionadosActivos.value = seleccionadosActivos.value.filter(
                            id => !seleccionadosDisponibles.value.includes(id)
                        );
                    }
                };

                const seleccionarTodos = (tipo) => {
                    if (tipo === 'disponibles') {
                        seleccionadosDisponibles.value = consultoresDisponibles.value.map(c => c.co_usuario);
                    }
                };

                const limpiarSeleccion = (tipo) => {
                    if (tipo === 'disponibles') {
                        seleccionadosDisponibles.value = [];
                    }
                };

                const limpiarFormulario = () => {
                    seleccionadosActivos.value = [];
                    seleccionadosDisponibles.value = [];
                    resultados.value = [];
                    datosGrafico.value = {
                        consultores: [],
                        costo_fijo_promedio: 0,
                        periodos: []
                    };
                    periodoGraficoSeleccionado.value = null;
                    filtros.value = {
                        mes_inicio: 9,
                        ano_inicio: new Date().getFullYear(),
                        mes_fin: 9,
                        ano_fin: new Date().getFullYear()
                    };
                };

                const formatCurrency = (value) => {
                    return new Intl.NumberFormat('pt-BR', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }).format(value);
                };

                const mostrarMensaje = (texto, tipo = 'success', icono = 'check') => {
                    mensaje.value = { texto, tipo, icono };
                    setTimeout(() => mensaje.value.texto = '', 5000);
                };

                const limpiarMensaje = () => {
                    mensaje.value.texto = '';
                };

                const generarReporte = async () => {
                    if (consultoresSeleccionados.value.length === 0) {
                        mostrarMensaje('Por favor, seleccione al menos un consultor.', 'warning', 'exclamation-triangle');
                        return;
                    }

                    cargando.value = true;

                    try {
                        const response = await fetch('/api/reportes/generar', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                consultores: seleccionadosActivos.value,
                                mes_inicio: filtros.value.mes_inicio,
                                ano_inicio: filtros.value.ano_inicio,
                                mes_fin: filtros.value.mes_fin,
                                ano_fin: filtros.value.ano_fin
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            resultados.value = data.data;
                            mostrarMensaje('Reporte generado exitosamente', 'success', 'check-circle');
                        } else {
                            mostrarMensaje(data.error, 'danger', 'exclamation-triangle');
                        }

                    } catch (error) {
                        mostrarMensaje('Error al generar el reporte: ' + error.message, 'danger', 'exclamation-triangle');
                    } finally {
                        cargando.value = false;
                    }
                };

                // Métodos para el gráfico
                const generarGrafico = async () => {
                    if (consultoresSeleccionados.value.length === 0) {
                        mostrarMensaje('Por favor, seleccione al menos un consultor.', 'warning', 'exclamation-triangle');
                        return;
                    }

                    cargandoGrafico.value = true;

                    try {
                        const response = await fetch('/api/reportes/grafico', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                consultores: seleccionadosActivos.value,
                                mes_inicio: filtros.value.mes_inicio,
                                ano_inicio: filtros.value.ano_inicio,
                                mes_fin: filtros.value.mes_fin,
                                ano_fin: filtros.value.ano_fin
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            datosGrafico.value = data.data;
                            // Seleccionar el primer período por defecto
                            if (datosGrafico.value.periodos.length > 0) {
                                periodoGraficoSeleccionado.value = datosGrafico.value.periodos[0];
                            }
                            // Mostrar modal y generar gráfico
                            const modal = new bootstrap.Modal(document.getElementById('graficoModal'));
                            modal.show();

                            // Esperar a que el modal se muestre para crear el gráfico
                            setTimeout(crearGrafico, 500);

                            mostrarMensaje('Gráfico generado exitosamente', 'success', 'check-circle');
                        } else {
                            mostrarMensaje(data.error, 'danger', 'exclamation-triangle');
                        }

                    } catch (error) {
                        mostrarMensaje('Error al generar el gráfico: ' + error.message, 'danger', 'exclamation-triangle');
                    } finally {
                        cargandoGrafico.value = false;
                    }
                };

                const crearGrafico = () => {
                    if (!periodoGraficoSeleccionado.value) return;

                    const ctx = document.getElementById('graficoDesempeno').getContext('2d');

                    // Destruir gráfico anterior si existe
                    if (graficoChart) {
                        graficoChart.destroy();
                    }

                    const datosPeriodo = obtenerDatosPeriodoActual();

                    // Generar colores distintos para cada consultor
                    const coloresConsultores = generarColoresConsultores(datosGrafico.value.consultores.length);

                    // Crear datasets para cada consultor con sus colores
                    const datasetsConsultores = datosGrafico.value.consultores.map((consultor, index) => {
                        const color = coloresConsultores[index];

                        // Obtener los datos de este consultor para todos los periodos
                        const data = datosPeriodo.periodos.map(periodo => {
                            const receita = consultor.receitas.find(r =>
                                r.mes === periodo.mes &&
                                r.ano === periodo.ano
                            );
                            return receita ? receita.receita_liquida : 0;
                        });

                        return {
                            label: consultor.nombre,
                            data: data,
                            backgroundColor: color.backgroundColor,
                            borderColor: color.borderColor,
                            borderWidth: 1
                        };
                    });

                    // Combinar datasets de consultores con la línea de costo fijo
                    const datasets = [
                        ...datasetsConsultores,
                        {
                            label: 'Costo Fijo Promedio',
                            data: Array(datosPeriodo.labels.length).fill(datosGrafico.value.costo_fijo_promedio),
                            type: 'line',
                            borderColor: '#dc3545',
                            borderWidth: 2,
                            pointRadius: 0,
                            fill: false,
                            tension: 0
                        }
                    ];

                    graficoChart = new Chart(ctx, {
                        type: 'bar',
                        data: {
                            labels: datosPeriodo.labels,
                            datasets: datasets
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    title: {
                                        display: true,
                                        text: 'Valores (R$)'
                                    },
                                    ticks: {
                                        callback: function(value) {
                                            return 'R$ ' + value.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                                        }
                                    }
                                },
                                x: {
                                    title: {
                                        display: true,
                                        text: 'Períodos'
                                    }
                                }
                            },
                            plugins: {
                                title: {
                                    display: true,
                                    text: `Desempeño de Consultores - ${datosPeriodo.rangoPeriodos}`,
                                    font: {
                                        size: 16
                                    }
                                },
                                tooltip: {
                                    callbacks: {
                                        label: function(context) {
                                            let label = context.dataset.label || '';
                                            if (label) {
                                                label += ': ';
                                            }
                                            label += 'R$ ' + context.parsed.y.toLocaleString('pt-BR', {minimumFractionDigits: 2});
                                            return label;
                                        }
                                    }
                                }
                            }
                        }
                    });
                };

                const actualizarGrafico = () => {
                    crearGrafico();
                };

                const obtenerDatosPeriodoActual = () => {
                    // Obtener todos los períodos únicos disponibles
                    const periodos = obtenerTodosLosPeriodos();

                    // Crear labels para los periodos (formato: Mes/Año)
                    const labels = periodos.map(periodo =>
                        `${periodo.mes.toString().padStart(2, '0')}/${periodo.ano}`
                    );

                    // Generar texto del rango de períodos para el título
                    const rangoPeriodos = generarRangoPeriodos(periodos);

                    return {
                        labels,
                        periodos,
                        rangoPeriodos
                    };
                };

                const obtenerTodosLosPeriodos = () => {
                    const periodosSet = new Set();

                    datosGrafico.value.consultores.forEach(consultor => {
                        consultor.receitas.forEach(receita => {
                            periodosSet.add(JSON.stringify({
                                mes: receita.mes,
                                ano: receita.ano
                            }));
                        });
                    });

                    // Convertir de vuelta a objetos y ordenar por año y mes
                    return Array.from(periodosSet)
                        .map(str => JSON.parse(str))
                        .sort((a, b) => {
                            if (a.ano !== b.ano) return a.ano - b.ano;
                            return a.mes - b.mes;
                        });
                };
                const generarRangoPeriodos = (periodos) => {
                    if (periodos.length === 0) return 'Sin datos';
                    if (periodos.length === 1) {
                        const periodo = periodos[0];
                        return `${periodo.mes.toString().padStart(2, '0')}/${periodo.ano}`;
                    }

                    // Para múltiples períodos, mostrar el rango completo
                    const primerPeriodo = periodos[0];
                    const ultimoPeriodo = periodos[periodos.length - 1];

                    return `${primerPeriodo.mes.toString().padStart(2, '0')}/${primerPeriodo.ano} - ${ultimoPeriodo.mes.toString().padStart(2, '0')}/${ultimoPeriodo.ano}`;
                };

                const generarColoresConsultores = (cantidad) => {
                    const colores = [];
                    const hueStep = 360 / cantidad;

                    for (let i = 0; i < cantidad; i++) {
                        const hue = (i * hueStep) % 360;
                        colores.push(generarColorConsultor(i));
                    }

                    return colores;
                };

                const generarColorConsultor = (index) => {
                    // Paleta de colores predefinida para mejor contraste
                    const colores = [
                        { backgroundColor: '#FF638880', borderColor: '#FF6388' }, // Rosa
                        { backgroundColor: '#36A2EB80', borderColor: '#36A2EB' }, // Azul
                        { backgroundColor: '#FFCE5680', borderColor: '#FFCE56' }, // Amarillo
                        { backgroundColor: '#4BC0C080', borderColor: '#4BC0C0' }, // Turquesa
                        { backgroundColor: '#9966FF80', borderColor: '#9966FF' }, // Morado
                        { backgroundColor: '#FF9F4080', borderColor: '#FF9F40' }, // Naranja
                        { backgroundColor: '#8AC92680', borderColor: '#8AC926' }, // Verde
                        { backgroundColor: '#1982C480', borderColor: '#1982C4' }, // Azul oscuro
                        { backgroundColor: '#6A4C9380', borderColor: '#6A4C93' }, // Violeta
                        { backgroundColor: '#F15BB580', borderColor: '#F15BB5' }  // Rosa fuerte
                    ];

                    // Si hay más consultores que colores predefinidos, generar colores automáticamente
                    if (index >= colores.length) {
                        const hue = (index * 137.5) % 360; // Usar ángulo áureo para distribución uniforme
                        return {
                            backgroundColor: `hsla(${hue}, 70%, 60%, 0.5)`,
                            borderColor: `hsl(${hue}, 70%, 50%)`
                        };
                    }

                    return colores[index];
                };
                const obtenerReceitaPeriodo = (consultor) => {
                    if (!periodoGraficoSeleccionado.value) return 0;

                    const receita = consultor.receitas.find(r =>
                        r.mes === periodoGraficoSeleccionado.value.mes &&
                        r.ano === periodoGraficoSeleccionado.value.ano
                    );

                    return receita ? receita.receita_liquida : 0;
                };

                const obtenerLucroPeriodo = (consultor) => {
                    return obtenerReceitaPeriodo(consultor) - consultor.costo_fijo;
                };

                const exportarGrafico = () => {
                    if (graficoChart) {
                        const link = document.createElement('a');
                        link.download = `grafico-desempeno-${periodoGraficoSeleccionado.value.label}.png`;
                        link.href = graficoChart.toBase64Image();
                        link.click();
                    }
                };

                const generarGraficoTorta = async () => {
                    if (consultoresSeleccionados.value.length === 0) {
                        mostrarMensaje('Por favor, seleccione al menos un consultor.', 'warning', 'exclamation-triangle');
                        return;
                    }

                    cargandoPizza.value = true;

                    try {
                        const response = await fetch('/api/reportes/pizza', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            body: JSON.stringify({
                                consultores: seleccionadosActivos.value,
                                mes_inicio: filtros.value.mes_inicio,
                                ano_inicio: filtros.value.ano_inicio,
                                mes_fin: filtros.value.mes_fin,
                                ano_fin: filtros.value.ano_fin
                            })
                        });

                        const data = await response.json();

                        if (data.success) {
                            datosPizza.value = data.data.consultores;
                            totalReceitaPizza.value = data.data.total_receita_liquida;

                            // Mostrar modal y generar gráfico
                            const modal = new bootstrap.Modal(document.getElementById('pizzaModal'));
                            modal.show();

                            // Esperar a que el modal se muestre para crear el gráfico
                            setTimeout(crearGraficoTorta, 500);

                            mostrarMensaje('Gráfico de distribución generado exitosamente', 'success', 'check-circle');
                        } else {
                            mostrarMensaje(data.error, 'danger', 'exclamation-triangle');
                        }

                    } catch (error) {
                        mostrarMensaje('Error al generar el gráfico de distribución: ' + error.message, 'danger', 'exclamation-triangle');
                    } finally {
                        cargandoPizza.value = false;
                    }
                };

            const crearGraficoTorta = () => {
                const ctx = document.getElementById('graficoTorta').getContext('2d');

                // Destruir gráfico anterior si existe
                if (graficoTorta) {
                    graficoTorta.destroy();
                }

                // Preparar datos para el gráfico
                const labels = datosPizza.value.map(consultor => consultor.nombre);
                const data = datosPizza.value.map(consultor => consultor.receita_liquida);
                const porcentajes = datosPizza.value.map(consultor => consultor.porcentaje);

                // Generar colores
                const backgroundColors = generarColoresConsultores(datosPizza.value.length)
                    .map(color => color.backgroundColor.replace('80', 'FF'));

                graficoTorta = new Chart(ctx, {
                    type: 'pie',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: data,
                            backgroundColor: backgroundColors,
                            borderColor: '#ffffff',
                            borderWidth: 2,
                            hoverOffset: 15
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            title: {
                                display: true,
                                text: 'Distribución de Receita Líquida',
                                font: {
                                    size: 16,
                                    weight: 'bold'
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed;
                                        const percentage = porcentajes[context.dataIndex];

                                        return `${label}: R$ ${value.toLocaleString('pt-BR', {minimumFractionDigits: 2})} (${percentage}%)`;
                                    }
                                }
                            },
                            legend: {
                                position: 'right',
                                labels: {
                                    padding: 20,
                                    usePointStyle: true,
                                    font: {
                                        size: 12
                                    }
                                }
                            }
                        }
                    }
                });
            };

                return {
                    consultores,
                    seleccionadosDisponibles,
                    seleccionadosActivos,
                    resultados,
                    cargando,
                    filtros,
                    mensaje,
                    meses,
                    anos,
                    consultoresDisponibles,
                    consultoresSeleccionados,
                    datosGrafico,
                    periodoGraficoSeleccionado,
                    cargandoGrafico,
                    moverConsultores,
                    seleccionarTodos,
                    limpiarSeleccion,
                    limpiarFormulario,
                    formatCurrency,
                    mostrarMensaje,
                    limpiarMensaje,
                    generarReporte,
                    generarGrafico,
                    actualizarGrafico,
                    obtenerReceitaPeriodo,
                    obtenerLucroPeriodo,
                    exportarGrafico,
                    cargandoPizza,
                    datosPizza,
                    totalReceitaPizza,
                    generarGraficoTorta
                };
            }
        }).mount('#app');
</script>
@endsection