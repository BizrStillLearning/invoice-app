export default defineNuxtRouteMiddleware((to, from) => {
    const token = useCookie('auth_token')

    const publicPages = ['/login', '/register', '/']

    if (!token.value && !publicPages.includes(to.path)) {
        return navigateTo('/login')
    }

    if (token.value && (to.path === '/login' || to.path === '/register')) {
        return navigateTo('/dashboard')
    }
})

