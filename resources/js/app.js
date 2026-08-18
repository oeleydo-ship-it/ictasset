import './bootstrap';

import * as bootstrap from 'bootstrap';
import TomSelect from 'tom-select';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);

window.bootstrap = bootstrap;
window.TomSelect = TomSelect;
window.Chart = Chart;
