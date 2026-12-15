import Alpine from 'alpinejs';
import Chart from 'chart.js/auto';
import programForm from './program-form';
import workoutSession from './workout-session';

window.Alpine = Alpine;
window.Chart = Chart;

Alpine.data('programForm', programForm);
Alpine.data('workoutSession', workoutSession);
Alpine.start();
