import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import programForm from './program-form';
import workoutSession from './workout-session';
import { initCharts } from './charts';
import { initPageProgress } from './page-transition';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('programForm', programForm);
Alpine.data('workoutSession', workoutSession);
Alpine.start();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initCharts, { once: true });
} else {
    initCharts();
}

initPageProgress();
