import { registerMap, registerTheme, use } from 'echarts/core'
import { CanvasRenderer } from 'echarts/renderers'
import { BarChart, GaugeChart, LineChart, MapChart, PieChart } from 'echarts/charts'
import {
  DatasetComponent,
  GridComponent,
  LegendComponent,
  MarkLineComponent,
  TitleComponent,
  TooltipComponent,
  VisualMapComponent
} from 'echarts/components'

// Solo los módulos que usa el dashboard (el bundle no carga todo ECharts).
use([
  CanvasRenderer,
  BarChart, GaugeChart, LineChart, MapChart, PieChart,
  DatasetComponent, GridComponent, LegendComponent, MarkLineComponent, TitleComponent, TooltipComponent, VisualMapComponent
])

const FUENTE = "'Manrope Variable', 'Manrope', -apple-system, 'Segoe UI', sans-serif"

function tema ({ tinta, tinta2, borde, tooltip }) {
  return {
    backgroundColor: 'transparent',
    textStyle: { fontFamily: FUENTE, color: tinta2 },
    title: { textStyle: { color: tinta, fontWeight: 700 } },
    legend: { textStyle: { color: tinta2 } },
    tooltip: {
      backgroundColor: tooltip,
      borderColor: borde,
      textStyle: { color: tinta, fontFamily: FUENTE },
      extraCssText: 'border-radius:10px;box-shadow:0 8px 24px rgba(0,0,0,.18);'
    },
    categoryAxis: {
      axisLine: { lineStyle: { color: borde } },
      axisTick: { show: false },
      axisLabel: { color: tinta2 },
      splitLine: { lineStyle: { color: borde } }
    },
    // Etiquetas sin contorno: en pantallas oscuras el borde las emborrona.
    bar: { label: { color: tinta2, textBorderWidth: 0 } },
    line: { markLine: { label: { color: tinta2, textBorderWidth: 0 } } },
    valueAxis: {
      axisLine: { show: false },
      axisLabel: { color: tinta2 },
      splitLine: { lineStyle: { color: borde, type: 'dashed' } }
    }
  }
}

registerTheme('regcont-claro', tema({ tinta: '#1F2937', tinta2: '#6B7280', borde: 'rgba(31,41,55,0.10)', tooltip: '#FFFFFF' }))
registerTheme('regcont-oscuro', tema({ tinta: '#F8FAFC', tinta2: '#9CA3AF', borde: 'rgba(255,255,255,0.10)', tooltip: '#1A1F2B' }))

let mapaCargado = null

/** Registra el mapa de distritos (public/geo) una sola vez. */
export function cargarMapaPuno () {
  mapaCargado ??= fetch('geo/puno-provincia.json')
    .then((r) => r.json())
    .then((geo) => {
      registerMap('puno', geo)
      return geo
    })
  return mapaCargado
}
