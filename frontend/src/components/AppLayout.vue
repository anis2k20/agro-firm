<script setup lang="ts">
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import AppButton from './AppButton.vue'
import LocaleSwitch from './LocaleSwitch.vue'
import { useI18n } from '@/composables/useI18n'
import { useNotify } from '@/composables/useNotify'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const route = useRoute()
const { t } = useI18n()
const notify = useNotify()
const auth = useAuthStore()

const navItems = [
  { name: 'home', label: 'nav.home' },
  { name: 'purchases', label: 'nav.purchases' },
  { name: 'vouchers', label: 'nav.vouchers' },
  { name: 'stock', label: 'nav.stock' },
] as const

function isNavItemActive(name: (typeof navItems)[number]['name']): boolean {
  return route.name === name || (name === 'purchases' && route.name === 'purchase-detail')
}

async function handleLogout(): Promise<void> {
  await auth.logout()
  notify.success(t('toast.loggedOut'))
  await router.replace({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-background text-foreground">
    <header class="sticky top-0 z-20 border-b border-border bg-card">
      <div class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-2 px-4 py-3">
        <RouterLink
          :to="{ name: 'home' }"
          class="inline-flex min-h-11 items-center text-base font-semibold text-primary"
        >
          {{ t('app.portal') }}
        </RouterLink>

        <div class="flex items-center gap-2">
          <LocaleSwitch />
          <AppButton variant="ghost" class="px-3" @click="handleLogout">
            {{ t('nav.logout') }}
          </AppButton>
        </div>

        <nav class="hidden w-full items-center gap-1 md:flex" :aria-label="t('nav.label')">
          <RouterLink
            v-for="item in navItems"
            :key="item.name"
            :to="{ name: item.name }"
            class="flex min-h-11 items-center rounded-lg px-3 text-sm font-medium text-muted-foreground hover:bg-muted hover:text-foreground"
            active-class=""
            exact-active-class=""
            :class="isNavItemActive(item.name) ? 'bg-secondary text-secondary-foreground' : ''"
            :aria-current="isNavItemActive(item.name) ? 'page' : undefined"
          >
            {{ t(item.label) }}
          </RouterLink>
        </nav>
      </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 pb-28 pt-4 md:pb-8">
      <RouterView />
    </main>

    <nav
      class="fixed inset-x-0 bottom-0 z-20 border-t border-border bg-card md:hidden"
      :aria-label="t('nav.label')"
    >
      <div class="mx-auto grid max-w-3xl grid-cols-4">
        <RouterLink
          v-for="item in navItems"
          :key="item.name"
          :to="{ name: item.name }"
          class="flex min-h-14 flex-col items-center justify-center px-1 text-xs font-medium text-muted-foreground"
          active-class=""
          exact-active-class=""
          :class="isNavItemActive(item.name) ? 'text-primary' : ''"
          :aria-current="isNavItemActive(item.name) ? 'page' : undefined"
        >
          {{ t(item.label) }}
        </RouterLink>
      </div>
    </nav>
  </div>
</template>
