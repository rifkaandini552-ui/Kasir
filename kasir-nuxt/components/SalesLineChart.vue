<script setup>
import {
  Chart as ChartJS,
  BarElement,
  CategoryScale,
  LinearScale,
  Tooltip,
  Legend,
} from "chart.js";
import { Bar } from "vue-chartjs";
import { computed } from "vue";

ChartJS.register(BarElement, CategoryScale, LinearScale, Tooltip, Legend);

const props = defineProps({
  labels: { type: Array, required: true },
  values: { type: Array, required: true },
});

const chartData = computed(() => ({
  labels: props.labels,
  datasets: [
    {
      label: "Penjualan",
      data: props.values,
      backgroundColor: "#c0c0c0", // silver utama
      borderColor: "#a8a8a8", // silver gelap
      borderWidth: 1,
      borderRadius: 6,
      borderSkipped: false,
    },
  ],
}));

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: { display: false },
    tooltip: {
      backgroundColor: "#e5e5e5", // silver terang
      titleColor: "#374151", 
      bodyColor: "#374151",
      padding: 10,
      displayColors: false,
      cornerRadius: 8,
      mode: "nearest",
      intersect: true,
      callbacks: {
        label: (ctx) => {
          const v = ctx.parsed.y;
          if (v == null) return "";
          return `Total: ${v.toLocaleString("id-ID")}`;
        },
      },
    },
  },
  layout: {
    padding: { left: 6, right: 12, top: 8, bottom: 4 },
  },
  scales: {
    x: {
      grid: { display: false },
      border: { display: false },
      ticks: {
        color: "#9ca3af", // abu silver
        font: { size: 10 },
        maxRotation: 0,
        autoSkip: true,
        maxTicksLimit: 7,
      },
    },
    y: {
      grid: { 
        display: true,
        color: "#e5e7eb", // garis grid silver muda
        drawBorder: false 
      },
      border: { display: false },
      ticks: {
        color: "#6b7280", // silver gelap
        font: { size: 10 },
        padding: 6,
        maxTicksLimit: 10,
        callback(value) {
          const vals = this.chart.data.datasets[0].data;
          return vals.includes(value)
            ? value.toLocaleString("id-ID")
            : "";
        },
      },
    },
  },
};
</script>

<template>
  <Bar :data="chartData" :options="chartOptions" />
</template>