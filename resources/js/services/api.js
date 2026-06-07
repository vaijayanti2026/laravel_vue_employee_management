import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
    },
});

// Attach Bearer token from localStorage on every request
api.interceptors.request.use(config => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        config.headers['Authorization'] = 'Bearer ' + token;
    }
    // Attach CSRF token for Laravel
    const csrf = document.querySelector('meta[name="csrf-token"]');
    if (csrf) {
        config.headers['X-CSRF-TOKEN'] = csrf.getAttribute('content');
    }
    return config;
});

// Response interceptor
api.interceptors.response.use(
    response => response,
    error => {
        if (error.response && error.response.status === 401) {
            // If the request was for the public dashboard stats, do not redirect to login.
            const isDashboard = error.config && error.config.url && error.config.url.includes('/dashboard/stats');
            if (!isDashboard) {
                // Token expired or invalid – redirect to login for protected routes
                localStorage.removeItem('auth_token');
                localStorage.removeItem('auth_user');
                window.location.href = '/login';
            }
        }
        const message = (error.response && error.response.data && error.response.data.message)
            ? error.response.data.message
            : 'Something went wrong!';
        const errors = (error.response && error.response.data && error.response.data.errors)
            ? error.response.data.errors
            : {};
        return Promise.reject({ message, errors });
    }
);

export default {
    // ── AUTH ──────────────────────────────────────────────
    login: (data)  => api.post('/login', data),
    logout: ()     => api.post('/logout'),
    getMe: ()      => api.get('/me'),

    // ── DASHBOARD ─────────────────────────────────────────
    getDashboardStats: () => api.get('/dashboard/stats'),

    // ── DEPARTMENTS ───────────────────────────────────────
    getDepartments: ()         => api.get('/departments'),
    createDepartment: (data)   => api.post('/departments', data),
    updateDepartment: (id, data) => api.put(`/departments/${id}`, data),
    deleteDepartment: (id)     => api.delete(`/departments/${id}`),

    // ── DESIGNATIONS ──────────────────────────────────────
    getDesignations: (params)      => api.get('/designations', { params }),
    createDesignation: (data)      => api.post('/designations', data),
    updateDesignation: (id, data)  => api.put(`/designations/${id}`, data),
    deleteDesignation: (id)        => api.delete(`/designations/${id}`),

    // ── EMPLOYEES ─────────────────────────────────────────
    getEmployeesForDropdown: () => api.get('/employees_for_dropdown'),
    // Fetch full employee list (used by EmployeeList component)
    getEmployees: (params = {}) => api.get('/employees', { params }),
    getEmployee: (id)              => api.get(`/employees/${id}`),
    createEmployee: (formData)     => api.post('/employees', formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
    }),
    updateEmployee: (id, formData) => api.post(`/employees/${id}`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' }
    }),
    deleteEmployee: (id)           => api.delete(`/employees/${id}`),

    // ── ATTENDANCE ────────────────────────────────────────
    getAttendance: (params)        => api.get('/attendance', { params }),
    getAttendanceStatus: ()        => api.get('/attendance/status'),
    checkIn: ()                    => api.post('/attendance/check-in'),
    checkOut: ()                   => api.post('/attendance/check-out'),
    markAttendance: (data)         => api.post('/attendance/mark', data),
    bulkMarkAttendance: (data)     => api.post('/attendance/bulk-mark', data),
    getAttendanceReport: (params)  => api.get('/attendance/report', { params }),
    createAttendance: (data)       => api.post('/attendance', data),
    updateAttendance: (id, data)   => api.put(`/attendance/${id}`, data),
    getAttendanceDetail: (id)      => api.get(`/attendance/${id}`),
    deleteAttendance: (id)         => api.delete(`/attendance/${id}`),

    // ── LEAVE TYPES ───────────────────────────────────────
    getLeaveTypes: ()              => api.get('/leave-types'),
    createLeaveType: (data)        => api.post('/leave-types', data),
    updateLeaveType: (id, data)    => api.put(`/leave-types/${id}`, data),
    deleteLeaveType: (id)          => api.delete(`/leave-types/${id}`),

    // ── LEAVE APPLICATIONS ────────────────────────────────
    getLeaves: (params)            => api.get('/leaves', { params }),
    getLeaveList: (params)         => api.get('/leave_list', { params }),
    applyLeave: (data)             => api.post('/leaves', data),
    updateLeaveStatus: (id, data)  => api.put(`/leaves/${id}/status`, data),
    getLeaveBalance: (params)      => api.get('/leaves/balance', { params }),

    // ── EXPORTS ───────────────────────────────────────────
    exportEmployeesUrl: (params) => {
        const token = localStorage.getItem('auth_token');
        const q = params ? '?' + new URLSearchParams(params).toString() : '';
        return `/api/export/employees${q}&token=${token}`;
    },
    exportAttendanceUrl: (params) => {
        const token = localStorage.getItem('auth_token');
        const q = params ? '?' + new URLSearchParams(params).toString() : '';
        return `/api/export/attendance${q}&token=${token}`;
    },
    exportLeavesUrl: (params) => {
        const token = localStorage.getItem('auth_token');
        const q = params ? '?' + new URLSearchParams(params).toString() : '';
        return `/api/export/leaves${q}&token=${token}`;
    },
};
