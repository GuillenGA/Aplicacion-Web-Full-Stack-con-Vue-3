<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  src: {
    type: String,
    default: ''
  },
  name: {
    type: String,
    default: '?'
  },
  size: {
    type: Number,
    default: 44
  },
  square: {
    type: Boolean,
    default: false
  }
})

const hasError = ref(false)

watch(
  () => props.src,
  () => {
    hasError.value = false
  }
)

const initials = computed(() => {
  const parts = (props.name || '?').trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return '?'
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
  return (parts[0][0] + parts[1][0]).toUpperCase()
})

const showImage = computed(() => Boolean(props.src && props.src.trim() && !hasError.value))
</script>

<template>
  <div
    class="avatar"
    :class="{ 'rounded-sq': square }"
    :style="{
      width: `${size}px`,
      height: `${size}px`,
      fontSize: `${Math.max(12, Math.round(size * 0.36))}px`
    }"
  >
    <img v-if="showImage" :src="src" :alt="name" @error="hasError = true" />
    <span v-else>{{ initials }}</span>
  </div>
</template>
