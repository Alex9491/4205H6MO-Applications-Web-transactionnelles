<script setup>
import SessionStatus from './components/SessionStatus.vue';
</script>

<template>
    <nav class="spa-nav">
        <RouterLink :to="{ name: 'recettes' }">Recettes</RouterLink>
        <SessionStatus />
    </nav>

    <main class="spa-main">
        <RouterView />
    </main>
</template>