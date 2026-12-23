<script setup lang="ts">
const model = defineModel<string>({ required: true })

withDefaults(
  defineProps<{
    id: string
    label: string
    type?: 'text' | 'password' | 'tel'
    error?: string
    autocomplete?: string
    inputmode?: 'text' | 'numeric' | 'tel'
    placeholder?: string
    required?: boolean
  }>(),
  {
    type: 'text',
    error: '',
    autocomplete: undefined,
    inputmode: undefined,
    placeholder: '',
    required: false,
  },
)
</script>

<template>
  <div class="space-y-1.5">
    <label :for="id" class="block text-sm font-medium text-foreground">{{ label }}</label>
    <input
      :id="id"
      v-model="model"
      :type="type"
      :autocomplete="autocomplete"
      :inputmode="inputmode"
      :placeholder="placeholder"
      :required="required"
      :aria-invalid="Boolean(error)"
      :aria-describedby="error ? `${id}-error` : undefined"
      class="min-h-11 w-full rounded-lg border bg-input px-3 text-base text-foreground placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring"
      :class="error ? 'border-destructive' : 'border-border-strong'"
    />
    <p v-if="error" :id="`${id}-error`" class="text-sm text-destructive">{{ error }}</p>
  </div>
</template>
