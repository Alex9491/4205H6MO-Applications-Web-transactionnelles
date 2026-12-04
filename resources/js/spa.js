import { createApp } from 'vue';
import '../css/spa.css';
import App from './vue/App.vue';
import router from './vue/router';

createApp(App).use(router).mount('#app');