import { createRouter, createWebHistory } from 'vue-router'
import AppLayout from '@/components/AppLayout.vue'
import HomeView from '@/views/HomeView.vue'
import LoginView from '@/views/LoginView.vue'
import PurchaseDetailView from '@/views/PurchaseDetailView.vue'
import PurchasesView from '@/views/PurchasesView.vue'
import StockView from '@/views/StockView.vue'
import VouchersView from '@/views/VouchersView.vue'
import { useAuthStore } from '@/stores/auth'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { public: true },
    },
    {
      path: '/',
      component: AppLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'home', component: HomeView },
        { path: 'purchases', name: 'purchases', component: PurchasesView },
        {
          path: 'purchases/:id(\\d+)',
          name: 'purchase-detail',
          component: PurchaseDetailView,
        },
        { path: 'vouchers', name: 'vouchers', component: VouchersView },
        { path: 'stock', name: 'stock', component: StockView },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.name === 'login' && auth.isAuthenticated) {
    return { name: 'home' }
  }

  return true
})

export default router
