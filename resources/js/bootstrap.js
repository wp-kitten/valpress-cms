import axios from 'axios';
// import * as bootstrap from 'bootstrap';
import Sortable from 'sortablejs';

window.axios = axios;
// window.bootstrap = bootstrap;
window.Sortable = Sortable;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
