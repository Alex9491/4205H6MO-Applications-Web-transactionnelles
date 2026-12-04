<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../services/http';

const recettes = ref([]);
const isLoading = ref(true);
const hasError = ref(false);

onMounted(async () => {
    try {
        const response = await api.get('/recettes');
        recettes.value = response.data.data;
    } catch {
        hasError.value = true;
    } finally {
        isLoading.value = false;
    }
});
</script>

<template>
    <div>
        <h1>Recettes</h1>

        <p v-if="isLoading">Chargement...</p>
        <p v-else-if="hasError" role="alert" class="spa-error">
            Impossible de charger les recettes.
        </p>
        <p v-else-if="recettes.length === 0">Aucune recette.</p>
        <ul v-else class="spa-list">
            <li v-for="recette in recettes" :key="recette.id">
                <RouterLink :to="{ name: 'recette', params: { id: recette.id } }">
                    {{ recette.nom }}
                </RouterLink>
            </li>
        </ul>
    </div>
</template>
