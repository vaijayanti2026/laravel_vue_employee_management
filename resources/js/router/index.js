import Vue from 'vue';
import VueRouter from 'vue-router';

import Dashboard from '../components/Dashboard.vue';

import EmployeeList from '../components/EmployeeList.vue';
import EmployeeForm from '../components/EmployeeForm.vue';
import EmployeeShow from '../components/EmployeeShow.vue';
import DepartmentList from '../components/DepartmentList.vue';
import DepartmentForm from '../components/DepartmentForm.vue';
import AttendanceList from '../components/AttendanceList.vue';
import AttendanceForm from '../components/AttendanceForm.vue';
import LeaveList from '../components/LeaveList.vue';
import LeaveForm from '../components/LeaveForm.vue';

Vue.use(VueRouter);

const routes = [
    // Default Route - Dashboard (requires auth)
    {
        path: '/',
        name: 'dashboard',
        component: Dashboard,

    },

    // Dashboard Route (requires auth)
    {
        path: '/dashboard',
        name: 'dashboard-page',
        component: Dashboard,

    },

    

    // Employees
    {
        path: '/employees',
        name: 'employees.index',
        component: EmployeeList,
    },
    {
        path: '/employees/create',
        name: 'employees.create',
        component: EmployeeForm,
    },
    {
        path: '/employees/:id/edit',
        name: 'employees.edit',
        component: EmployeeForm,
        props: true,
    },
    {
        path: '/employees/:id',
        name: 'employees.show',
        component: EmployeeShow,
        props: true,
    },

    // Departments
    {
        path: '/departments',
        name: 'departments.index',
        component: DepartmentList,
    },
    {
        path: '/departments/create',
        name: 'departments.create',
        component: DepartmentForm,
    },

    // Attendance
    {
        path: '/attendance',
        name: 'attendance.index',
        component: AttendanceList,
    },
    {
        path: '/attendance/create',
        name: 'attendance.create',
        component: AttendanceForm,
    },
    {
        path: '/attendance/:id/edit',
        name: 'attendance.edit',
        component: AttendanceForm,
        props: true,
    },

    // Leaves
    {
        path: '/leaves',
        name: 'leaves.index',
        component: LeaveList,
    },
    {
        path: '/leaves/create',
        name: 'leaves.create',
        component: LeaveForm,
    }

];

const router = new VueRouter({
    mode: 'history',
    routes,
});





export default router;