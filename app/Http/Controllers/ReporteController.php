<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReporteController extends Controller
{
    // Mostrar vista principal con Vue.js
    public function index()
    {
        // Obtener lista de consultores desde la base de datos
        $consultores = DB::table('cao_usuario as u')
            ->join('permissao_sistema as p', 'u.co_usuario', '=', 'p.co_usuario')
            ->where('p.co_sistema', 1)
            ->where('p.in_ativo', 'S')
            ->whereIn('p.co_tipo_usuario', [0, 1, 2])
            ->select('u.*')
            ->get();

        return view('con_desempenho', compact('consultores'));
    }

    // API para generar reporte (para Vue.js)
    public function generarReporteApi(Request $request)
    {
        $request->validate([
            'consultores' => 'required|array',
            'mes_inicio' => 'required|integer|between:1,12',
            'ano_inicio' => 'required|integer',
            'mes_fin' => 'required|integer|between:1,12',
            'ano_fin' => 'required|integer'
        ]);

        try {
            $consultoresSeleccionados = $request->consultores;
            $mesInicio = $request->mes_inicio;
            $anoInicio = $request->ano_inicio;
            $mesFin = $request->mes_fin;
            $anoFin = $request->ano_fin;

            // Obtener datos del reporte
            $reporteData = $this->obtenerDatosReporteConsultor(
                $consultoresSeleccionados,
                $mesInicio,
                $anoInicio,
                $mesFin,
                $anoFin
            );

            return response()->json([
                'success' => true,
                'data' => $reporteData,
                'message' => 'Reporte generado exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al generar el reporte: ' . $e->getMessage()
            ], 500);
        }
    }

    private function obtenerDatosReporteConsultor($consultoresIds, $mesInicio, $anoInicio, $mesFin, $anoFin)
    {
        $resultados = [];

        foreach ($consultoresIds as $consultorId) {
            // Obtener información del consultor
            $consultorData = DB::table('cao_usuario')
                ->where('co_usuario', $consultorId)
                ->first();

            if (!$consultorData) continue;

            // Obtener datos mensuales
            $datosMensuales = $this->calcularDatosMensualesConsultor(
                $consultorId,
                $mesInicio,
                $anoInicio,
                $mesFin,
                $anoFin
            );

            // Calcular totales
            $totales = $this->calcularTotalesConsultor($datosMensuales);

            $resultados[] = [
                'consultor' => $consultorData,
                'datos_mensuales' => $datosMensuales,
                'totales' => $totales
            ];
        }

        return $resultados;
    }

    private function calcularDatosMensualesConsultor($consultorId, $mesInicio, $anoInicio, $mesFin, $anoFin)
    {
        $datosMensuales = [];

        // Generar rango de meses
        $fechaInicio = \Carbon\Carbon::create($anoInicio, $mesInicio, 1);
        $fechaFin = \Carbon\Carbon::create($anoFin, $mesFin, 1);

        while ($fechaInicio <= $fechaFin) {
            $mes = $fechaInicio->month;
            $ano = $fechaInicio->year;

            // 1. Receita Líquida = VALOR - TOTAL_IMP_INC
            $receitaData = DB::table('cao_fatura as cf')
                ->join('cao_os as co', 'cf.co_os', '=', 'co.co_os')
                ->where('co.co_usuario', $consultorId)
                ->whereYear('cf.data_emissao', $ano)
                ->whereMonth('cf.data_emissao', $mes)
                ->select(
                    DB::raw('COALESCE(SUM(cf.valor), 0) as valor_total'),
                    DB::raw('COALESCE(SUM(cf.valor * cf.total_imp_inc / 100), 0) as total_impuestos')
                )
                ->first();

            $valor = floatval($receitaData->valor_total);
            $totalImpInc = floatval($receitaData->total_impuestos);
            $receitaLiquida = $valor - $totalImpInc;

            // 2. Custo Fixo (salario bruto)
            $custoFixo = DB::table('cao_salario')
                ->where('co_usuario', $consultorId)
                ->value('brut_salario');
            $custoFixo = floatval($custoFixo ?? 0);

            // 3. Comissão = (VALOR – (VALOR * TOTAL_IMP_INC)) * COMISSAO_CN
            $comissaoData = DB::table('cao_fatura as cf')
                ->join('cao_os as co', 'cf.co_os', '=', 'co.co_os')
                ->where('co.co_usuario', $consultorId)
                ->whereYear('cf.data_emissao', $ano)
                ->whereMonth('cf.data_emissao', $mes)
                ->select(
                    DB::raw('COALESCE(SUM((cf.valor - (cf.valor * cf.total_imp_inc / 100)) * cf.comissao_cn / 100), 0) as comissao_total')
                )
                ->first();

            $comissao = floatval($comissaoData->comissao_total ?? 0);

            // 4. Lucro = Receita Líquida - (Custo Fixo + Comissão)
            $lucro = $receitaLiquida - ($custoFixo + $comissao);

            $datosMensuales[] = [
                'mes' => $mes,
                'ano' => $ano,
                'mes_nombre' => $this->getNombreMes($mes),
                'valor' => $valor,
                'total_imp_inc' => $totalImpInc,
                'receita_liquida' => $receitaLiquida,
                'custo_fixo' => $custoFixo,
                'comissao' => $comissao,
                'lucro' => $lucro
            ];

            $fechaInicio->addMonth();
        }

        return $datosMensuales;
    }

    private function calcularTotalesConsultor($datosMensuales)
    {
        $totales = [
            'valor_total' => 0,
            'total_imp_inc_total' => 0,
            'receita_liquida_total' => 0,
            'custo_fixo_total' => 0,
            'comissao_total' => 0,
            'lucro_total' => 0
        ];

        foreach ($datosMensuales as $mes) {
            $totales['valor_total'] += $mes['valor'];
            $totales['total_imp_inc_total'] += $mes['total_imp_inc'];
            $totales['receita_liquida_total'] += $mes['receita_liquida'];
            $totales['custo_fixo_total'] += $mes['custo_fixo'];
            $totales['comissao_total'] += $mes['comissao'];
            $totales['lucro_total'] += $mes['lucro'];
        }

        return $totales;
    }

    private function getNombreMes($mes)
    {
        $meses = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
        ];

        return $meses[$mes] ?? '';
    }

     // API para generar datos del gráfico
    public function generarGraficoApi(Request $request)
    {
        $request->validate([
            'consultores' => 'required|array',
            'mes_inicio' => 'required|integer|between:1,12',
            'ano_inicio' => 'required|integer',
            'mes_fin' => 'required|integer|between:1,12',
            'ano_fin' => 'required|integer'
        ]);

        try {
            $consultoresSeleccionados = $request->consultores;
            $mesInicio = $request->mes_inicio;
            $anoInicio = $request->ano_inicio;
            $mesFin = $request->mes_fin;
            $anoFin = $request->ano_fin;

            // Obtener datos para el gráfico
            $datosGrafico = $this->obtenerDatosGrafico(
                $consultoresSeleccionados,
                $mesInicio,
                $anoInicio,
                $mesFin,
                $anoFin
            );

            return response()->json([
                'success' => true,
                'data' => $datosGrafico,
                'message' => 'Datos para gráfico generados exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al generar datos del gráfico: ' . $e->getMessage()
            ], 500);
        }
    }

    private function obtenerDatosGrafico($consultoresIds, $mesInicio, $anoInicio, $mesFin, $anoFin)
    {
        $datosGrafico = [
            'consultores' => [],
            'costo_fijo_promedio' => 0,
            'periodos' => []
        ];

        // 1. Calcular Costo Fijo Promedio
        $costoFijoPromedio = $this->calcularCostoFijoPromedio($consultoresIds);
        $datosGrafico['costo_fijo_promedio'] = $costoFijoPromedio;

        // 2. Generar períodos (meses/años)
        $periodos = $this->generarPeriodos($mesInicio, $anoInicio, $mesFin, $anoFin);
        $datosGrafico['periodos'] = $periodos;

        // 3. Obtener datos por consultor
        foreach ($consultoresIds as $consultorId) {
            $consultorData = DB::table('cao_usuario')
                ->where('co_usuario', $consultorId)
                ->first();

            if (!$consultorData) continue;

            $datosConsultor = [
                'co_usuario' => $consultorId,
                'nombre' => $consultorData->no_usuario,
                'costo_fijo' => $this->obtenerCostoFijoConsultor($consultorId),
                'receitas' => []
            ];

            // Obtener receita líquida por período
            foreach ($periodos as $periodo) {
                $receitaLiquida = $this->calcularReceitaLiquidaPeriodo(
                    $consultorId,
                    $periodo['mes'],
                    $periodo['ano']
                );

                $datosConsultor['receitas'][] = [
                    'periodo' => $periodo['label'],
                    'mes' => $periodo['mes'],
                    'ano' => $periodo['ano'],
                    'receita_liquida' => $receitaLiquida,
                    'lucro' => $receitaLiquida - $datosConsultor['costo_fijo']
                ];
            }

            $datosGrafico['consultores'][] = $datosConsultor;
        }

        return $datosGrafico;
    }

    private function calcularCostoFijoPromedio($consultoresIds)
    {
        $totalCostoFijo = DB::table('cao_salario')
            ->whereIn('co_usuario', $consultoresIds)
            ->sum('brut_salario');

        $numeroConsultores = count($consultoresIds);

        return $numeroConsultores > 0 ? $totalCostoFijo / $numeroConsultores : 0;
    }

    private function obtenerCostoFijoConsultor($consultorId)
    {
        return DB::table('cao_salario')
            ->where('co_usuario', $consultorId)
            ->value('brut_salario') ?? 0;
    }

    private function calcularReceitaLiquidaPeriodo($consultorId, $mes, $ano)
    {
        $receitaData = DB::table('cao_fatura as cf')
            ->join('cao_os as co', 'cf.co_os', '=', 'co.co_os')
            ->where('co.co_usuario', $consultorId)
            ->whereYear('cf.data_emissao', $ano)
            ->whereMonth('cf.data_emissao', $mes)
            ->select(
                DB::raw('COALESCE(SUM(cf.valor), 0) as valor_total'),
                DB::raw('COALESCE(SUM(cf.valor * cf.total_imp_inc / 100), 0) as total_impuestos')
            )
            ->first();

        $valor = floatval($receitaData->valor_total);
        $totalImpInc = floatval($receitaData->total_impuestos);

        return $valor - $totalImpInc;
    }

    private function generarPeriodos($mesInicio, $anoInicio, $mesFin, $anoFin)
    {
        $periodos = [];
        $fechaInicio = \Carbon\Carbon::create($anoInicio, $mesInicio, 1);
        $fechaFin = \Carbon\Carbon::create($anoFin, $mesFin, 1);

        while ($fechaInicio <= $fechaFin) {
            $periodos[] = [
                'mes' => $fechaInicio->month,
                'ano' => $fechaInicio->year,
                'label' => $this->getNombreMes($fechaInicio->month) . ' ' . $fechaInicio->year
            ];
            $fechaInicio->addMonth();
        }

        return $periodos;
    }


    public function generarPizzaApi(Request $request)
    {
        $request->validate([
            'consultores' => 'required|array',
            'mes_inicio' => 'required|integer|between:1,12',
            'ano_inicio' => 'required|integer',
            'mes_fin' => 'required|integer|between:1,12',
            'ano_fin' => 'required|integer'
        ]);

        try {
            $consultoresSeleccionados = $request->consultores;
            $mesInicio = $request->mes_inicio;
            $anoInicio = $request->ano_inicio;
            $mesFin = $request->mes_fin;
            $anoFin = $request->ano_fin;

            // Obtener datos para el gráfico de torta
            $datosPizza = $this->obtenerDatosPizza(
                $consultoresSeleccionados,
                $mesInicio,
                $anoInicio,
                $mesFin,
                $anoFin
            );

            return response()->json([
                'success' => true,
                'data' => $datosPizza,
                'message' => 'Datos para gráfico de distribución generados exitosamente'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => 'Error al generar datos del gráfico de distribución: ' . $e->getMessage()
            ], 500);
        }
    }

    private function obtenerDatosPizza($consultoresIds, $mesInicio, $anoInicio, $mesFin, $anoFin)
    {
        $consultoresData = [];
        $totalReceitaLiquida = 0;

        foreach ($consultoresIds as $consultorId) {
            $consultorData = DB::table('cao_usuario')
                ->where('co_usuario', $consultorId)
                ->first();

            if (!$consultorData) continue;

            // Calcular receita líquida total del consultor en el período
            $receitaLiquida = $this->calcularReceitaLiquidaTotalPeriodo(
                $consultorId,
                $mesInicio,
                $anoInicio,
                $mesFin,
                $anoFin
            );

            $consultoresData[] = [
                'co_usuario' => $consultorId,
                'nombre' => $consultorData->no_usuario,
                'receita_liquida' => $receitaLiquida
            ];

            $totalReceitaLiquida += $receitaLiquida;
        }

        // Calcular porcentajes
        foreach ($consultoresData as &$consultor) {
            $consultor['porcentaje'] = $totalReceitaLiquida > 0
                ? round(($consultor['receita_liquida'] / $totalReceitaLiquida) * 100, 2)
                : 0;
        }

        return [
            'consultores' => $consultoresData,
            'total_receita_liquida' => $totalReceitaLiquida
        ];
    }

    private function calcularReceitaLiquidaTotalPeriodo($consultorId, $mesInicio, $anoInicio, $mesFin, $anoFin)
    {
        $fechaInicio = \Carbon\Carbon::create($anoInicio, $mesInicio, 1);
        $fechaFin = \Carbon\Carbon::create($anoFin, $mesFin, 1);
        $receitaTotal = 0;

        while ($fechaInicio <= $fechaFin) {
            $mes = $fechaInicio->month;
            $ano = $fechaInicio->year;

            $receitaData = DB::table('cao_fatura as cf')
                ->join('cao_os as co', 'cf.co_os', '=', 'co.co_os')
                ->where('co.co_usuario', $consultorId)
                ->whereYear('cf.data_emissao', $ano)
                ->whereMonth('cf.data_emissao', $mes)
                ->select(
                    DB::raw('COALESCE(SUM(cf.valor), 0) as valor_total'),
                    DB::raw('COALESCE(SUM(cf.valor * cf.total_imp_inc / 100), 0) as total_impuestos')
                )
                ->first();

            $valor = floatval($receitaData->valor_total);
            $totalImpInc = floatval($receitaData->total_impuestos);
            $receitaLiquida = $valor - $totalImpInc;

            $receitaTotal += $receitaLiquida;

            $fechaInicio->addMonth();
        }

        return $receitaTotal;
    }



}
