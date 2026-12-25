import Chart from 'chart.js/auto';
import ChartDataLabels from 'chartjs-plugin-datalabels';
import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import flatpickr from 'flatpickr';
import { Indonesian } from 'flatpickr/dist/l10n/id.js';

Chart.register(ChartDataLabels);

window.OpstikLibs = {
    Chart,
    ChartDataLabels,
    Calendar,
    fullCalendarPlugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
    flatpickr,
};

window.initOpstikDatepickers = function initOpstikDatepickers(root = document) {
    const inputs = root.querySelectorAll('input.opstik-datepicker');
    inputs.forEach((el) => {
        if (el._flatpickr || el.classList.contains('flatpickr-input')) {
            return;
        }
        flatpickr(el, {
            locale: Indonesian,
            dateFormat: 'Y-m-d',
            altInput: true,
            altFormat: 'd/m/Y',
            altInputClass: 'opstik-input',
            allowInput: true,
            disableMobile: true,
        });
    });
};

window.syncOpstikDatepicker = function syncOpstikDatepicker(target, ymdValue) {
    const el = typeof target === 'string' ? document.querySelector(target) : target;
    if (!el) return;
    const value = ymdValue || '';
    if (el._flatpickr) {
        if (value) {
            el._flatpickr.setDate(value, false, 'Y-m-d');
        } else {
            el._flatpickr.clear(false);
        }
    } else {
        el.value = value;
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.initOpstikDatepickers(document);
});
