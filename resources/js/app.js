import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import programForm from './program-form';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('programForm', programForm);
Alpine.start();
