<script setup>
import { ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '../services/http';

const route = useRoute();
const recette = ref(null);
const isLoading = ref(true);
const isNotFound = ref(false);
const hasError = ref(false);

watch(
    () => route.params.id,
    async (id) => {
        isLoading.value = true;
        isNotFound.value = false;
        hasError.value = false;
        recette.value = null;

        try {
            const response = await api.get(`/recettes/${id}`);

            if (id !== route.params.id) {
                return;
            }

            recette.value = response.data.data;
        } catch (error) {
            if (id !== route.params.id) {
                return;
            }

            if (error?.response?.status === 404) {
                isNotFound.value = true;
            } else {
                hasError.value = true;
            }
        } finally {
            if (id === route.params.id) {
                isLoading.value = false;
            }
        }
    },
    { immediate: true },
);
</script>

<template>
    <div>
        <p v-if="isLoading">Chargement...</p>
        <p v-else-if="isNotFound">Ressource introuvable.</p>
        <p v-else-if="hasError" role="alert" class="spa-error">
            Impossible de charger cette recette.
        </p>
        <article v-else-if="recette" class="spa-card">
            <h1>{{ recette.nom }}</h1>
            <p>{{ recette.auteur?.nom }}</p>
            <p>{{ recette.categorie?.nom }}</p>
            <p>{{ recette.description }}</p>
        </article>

        <RouterLink :to="{ name: 'recettes' }">Retour aux recettes</RouterLink>
    </div>
</template>
