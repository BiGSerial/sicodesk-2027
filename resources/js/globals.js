// Bibliotecas globais. Fica num módulo próprio, importado primeiro: os `import` rodam antes do corpo do app.js, e os scripts
// (aviso de pendências, tutoriais) precisam do `window.bootstrap` já pronto.
import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';
import Swal from 'sweetalert2';

window.bootstrap = bootstrap;
window.Chart = Chart;
window.Swal = Swal;
