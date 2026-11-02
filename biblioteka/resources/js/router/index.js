import { createRouter, createWebHistory } from 'vue-router';
import Home from '../pages/Home.vue';
import LibraryPage from '../pages/Library.vue';
import LoginPage from '../pages/PieslLibrary.vue';
import RegisterPage from '../pages/RegisterPage.vue';
import BookView from '../pages/BookView.vue';
import RewievPage from '../pages/RewievPage.vue';
import AdminLibrary from '../pages/AdminLibrary.vue';
import AdminBookView from  '../pages/AdminBookView.vue';
import ProfilePage from '../pages/ProfilePage.vue';
import AdminStatistics from '../pages/AdminStatistics.vue';


const routes = [
    { 
        path: '/',
        name: 'Home', 
        component: Home 
    },
    {
       path: '/library',
       name: 'Library',
       component: LibraryPage 
    },
    {
       path: '/login',
       name: 'PieslLibrary',
       component: LoginPage 
    },
    {
       path: '/register',
       name: 'Register',
       component: RegisterPage
    },
    {
        path: '/book/:isbn',
        name: 'BookView',
        component: BookView
    },
    {
        path: '/review/:isbn',
        name: 'RewievPage',
        component: RewievPage
    },
    { 
        path: '/admin', 
        name: 'AdminLibrary', 
        component: AdminLibrary 
    },
    {
        path: '/admin/book/:isbn',
        name: 'AdminBookView',
        component: AdminBookView
    },
    {
        path: '/profile',
        name: 'ProfilePage',
        component: ProfilePage,
        meta: { requiresAuth: true }
    },
    {
        path: '/admin/statistics',
        name: 'AdminStatistics',
       component: AdminStatistics
    },
    {
      path: '/read/:isbn',
      name: 'ReaderView',
      component: () => import('../pages/ReaderView.vue'),
      meta: { requiresAuth: true }
    },

];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

export default router;