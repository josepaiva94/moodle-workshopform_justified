<script setup>
import { useData } from 'vitepress'
const { lang } = useData()
</script>

<template>
  <figure class="example">
    <figcaption>{{ lang === 'en' ? 'Clarity · mark out of 10' : 'Clareza · nota em 10' }}</figcaption>
    <div class="rule-scale" aria-hidden="true">
      <span v-for="score in 11" :key="score" :class="{ required: score <= 6 }">{{ score - 1 }}</span>
    </div>
    <div class="rule-keys">
      <span>{{ lang === 'en' ? '0–5 · Justification required' : '0–5 · Justificação obrigatória' }}</span>
      <span>{{ lang === 'en' ? '6–10 · Optional' : '6–10 · Facultativa' }}</span>
    </div>
  </figure>
</template>
