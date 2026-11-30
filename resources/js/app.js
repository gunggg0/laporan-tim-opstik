import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';

Chart.register(ChartDataLabels);

window.OpstikLibs = {
    Chart,
    ChartDataLabels,
    Calendar,
    fullCalendarPlugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
};
