import PublicLayout from '@/layouts/PublicLayout.vue'
import ProfileView from '@/views/public/ProfileView.vue'
import { PREFIXED_FIELDS } from '@/config/fields'

/**
 * Router — maps URLs to pages.
 *
 * Structure:  URL → layout (page frame) → view (page content)
 *
 *   /                    PublicLayout → ProfileView          (Developer field)
 *   /projects …          PublicLayout → ProjectsView …
 *   /projects/:id        PublicLayout → ProjectDetailView
 *   /network/projects …  same pages for another field (network | security | iot)
 *   /terminal            TerminalView (full screen, no layout)
 *   /admin/login         AdminLoginView (no layout)
 *   /admin               AdminLayout  → AdminDashboardView    (requires login)
 *   /admin/projects …    AdminLayout  → AdminProjectsView …
 *
 * Route `meta` fields:
 *   title        → browser tab title (applied in App.vue with @unhead/vue)
 *   description  → <meta name="description"> for search engines & link previews
 *   requiresAuth → redirect to /admin/login when not signed in
 *   guestOnly    → redirect signed-in admins away (the login page)
 *
 * Route param `field`: '' for Developer, else network | security | iot (src/config/fields.js).
 *
 * `() => import(...)` = lazy loading: that page's code downloads only when visited.
 */

export const routes = [
  {
    // Optional field prefix (3-in-1 portfolio): /projects is Developer, /network/projects is
    // Network… Route names are shared, and a link by name keeps the current field.
    path: `/:field(${PREFIXED_FIELDS.join('|')})?`,
    component: PublicLayout,
    children: [
      // Profile is the landing page, so it's bundled eagerly for the fastest first paint
      {
        path: '',
        name: 'profile',
        component: ProfileView,
        meta: {
          description:
            'Portfolio of Jefferson S. Caragay — aspiring full-stack developer. Projects, skills, certifications and resume.',
        },
      },
      {
        path: 'about',
        name: 'about',
        component: () => import('@/views/public/AboutView.vue'),
        meta: { title: 'About', description: 'About Jefferson S. Caragay.' },
      },
      {
        path: 'skills',
        name: 'skills',
        component: () => import('@/views/public/SkillsView.vue'),
        meta: { title: 'Skills', description: 'Skills and the projects where they were used.' },
      },
      {
        path: 'journey',
        name: 'journey',
        component: () => import('@/views/public/JourneyView.vue'),
        meta: {
          title: 'Journey',
          description: 'Education, work, certifications and projects on one timeline.',
        },
      },
      {
        path: 'contact',
        name: 'contact',
        component: () => import('@/views/public/ContactView.vue'),
        meta: { title: 'Contact', description: 'Send Jefferson S. Caragay a message.' },
      },
      {
        path: 'certifications',
        name: 'certifications',
        component: () => import('@/views/public/CertificationsView.vue'),
        meta: { title: 'Certifications', description: 'Certifications and courses completed.' },
      },
      {
        path: 'resume',
        name: 'resume',
        component: () => import('@/views/public/ResumeView.vue'),
        meta: { title: 'Resume', description: 'Resume, education and work experience.' },
      },
      {
        path: 'projects',
        name: 'projects',
        component: () => import('@/views/public/ProjectsView.vue'),
        meta: {
          title: 'Projects',
          description: 'Web and mobile projects with screenshots and demos.',
        },
      },
      {
        path: 'projects/:id(\\d+)',
        name: 'project-detail',
        component: () => import('@/views/public/ProjectDetailView.vue'),
        props: true, // passes :id to the view as a prop
        meta: { title: 'Project' },
      },
      {
        path: 'hobbies',
        name: 'hobbies',
        component: () => import('@/views/public/HobbiesView.vue'),
        meta: { title: 'Hobbies', description: 'Hobbies and interests.' },
      },
      {
        path: ':pathMatch(.*)*',
        name: 'not-found',
        component: () => import('@/views/public/NotFoundView.vue'),
        meta: { title: 'Page not found' },
      },
    ],
  },

  {
    path: '/terminal',
    name: 'terminal',
    component: () => import('@/views/TerminalView.vue'),
    meta: { title: 'Terminal', description: 'Explore the portfolio from a command line.' },
  },

  {
    path: '/admin/login',
    name: 'admin-login',
    component: () => import('@/views/admin/AdminLoginView.vue'),
    meta: { title: 'Admin sign in', guestOnly: true },
  },
  {
    path: '/admin',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: () => import('@/views/admin/AdminDashboardView.vue'),
        meta: { title: 'Admin dashboard' },
      },
      {
        path: 'profile',
        name: 'admin-profile',
        component: () => import('@/views/admin/AdminProfileView.vue'),
        meta: { title: 'Edit profile' },
      },
      {
        path: 'certifications',
        name: 'admin-certifications',
        component: () => import('@/views/admin/AdminCertificationsView.vue'),
        meta: { title: 'Manage certifications' },
      },
      {
        path: 'projects',
        name: 'admin-projects',
        component: () => import('@/views/admin/AdminProjectsView.vue'),
        meta: { title: 'Manage projects' },
      },
      {
        path: 'resume',
        name: 'admin-resume',
        component: () => import('@/views/admin/AdminResumeView.vue'),
        meta: { title: 'Manage resume' },
      },
      {
        path: 'timeline',
        name: 'admin-timeline',
        component: () => import('@/views/admin/AdminTimelineView.vue'),
        meta: { title: 'Manage timeline' },
      },
      {
        path: 'messages',
        name: 'admin-messages',
        component: () => import('@/views/admin/AdminMessagesView.vue'),
        meta: { title: 'Inbox' },
      },
      {
        path: 'hobbies',
        name: 'admin-hobbies',
        component: () => import('@/views/admin/AdminHobbiesView.vue'),
        meta: { title: 'Manage hobbies' },
      },
    ],
  },
]
