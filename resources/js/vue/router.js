import { createRouter, createWebHistory } from 'vue-router';
import RecetteList from './pages/RecetteList.vue';
import RecetteDetail from './pages/RecetteDetail.vue';
import NotFound from './pages/NotFound.vue';

export default createRouter({
    history: createWebHistory('/app/'),
    routes: [
        { path: '/', name: 'recettes', component: RecetteList },
        { path: '/recettes/:id', name: 'recette', component: RecetteDetail },
        { path: '/:pathMatch(.*)*', component: NotFound },
    ],
});