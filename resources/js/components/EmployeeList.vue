<template>
  <div class="page">
    <!-- Header -->
    <div class="page-header">
      <div>
        <h1 class="page-title">Employees</h1>
        <p class="page-sub">Manage your workforce</p>
      </div>
      <div class="header-stats">
        <div class="stat-card">
          <span class="stat-num">{{ employees.length }}</span>
          <span class="stat-label">Total</span>
        </div>
        <div class="stat-card active">
          <span class="stat-num">{{ activeCount }}</span>
          <span class="stat-label">Active</span>
        </div>
      </div>
    </div>

    <!-- Alert -->
    <transition name="fade">
      <div v-if="alert.show" :class="['alert', `alert-${alert.type}`]">
        {{ alert.message }}
        <button class="alert-close" @click="alert.show = false">×</button>
      </div>
    </transition>

    <!-- Loading -->
    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading employees…</p>
    </div>

    <!-- Empty state -->
    <div v-else-if="employees.length === 0" class="empty-state">
      <div class="empty-icon">👤</div>
      <h3>No employees yet</h3>
      <p>Get started by adding your first employee.</p>
      <router-link to="/employees/create" class="btn btn-primary">+ Add Employee</router-link>
    </div>

    <!-- Table -->
    <div v-else class="table-wrap">
      <!-- Search bar -->
      <div class="table-toolbar">
        <input
          v-model="search"
          type="text"
          class="search-input"
          placeholder="🔍  Search by name, position or department…"
        />
      </div>

      <!-- Pagination controls (top) -->
      <div class="pagination" v-if="totalPages > 1">
        <button @click="page = Math.max(page - 1, 1)" :disabled="page === 1">« Prev</button>
        <span>Page {{ page }} of {{ totalPages }}</span>
        <button @click="page = Math.min(page + 1, totalPages)" :disabled="page === totalPages">Next »</button>
      </div>

      <table class="emp-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Employee</th>
            <th>Position</th>
            <th>Department</th>
            <th>Salary</th>
            <th>Joined</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(emp, index) in paginatedEmployees" :key="emp.employee_id" class="emp-row">
            <td class="td-num">{{ (page - 1) * perPage + index + 1 }}</td>
            <td>
              <div class="emp-info">
                  <div class="emp-avatar">{{ initials(emp.employee_name) }}</div>
                <div>
                  <div class="emp-name">{{ emp.employee_name }}</div>
                  <div class="emp-email">{{ emp.email }}</div>
                </div>
              </div>
            </td>
            <td>{{ emp.position }}</td>
            <td>
               <span class="dept-badge">{{ emp.department?.name }}</span>
            </td>
            <td>{{ emp.salary ? '৳' + Number(emp.salary).toLocaleString() : '—' }}</td>
            <td>{{ emp.joining_date ? formatDate(emp.joining_date) : '—' }}</td>
            <td>
              <span :class="['status-badge', emp.status === 'active' ? 'status-active' : 'status-inactive']">
                {{ emp.status }}
              </span>
            </td>
            <td>
              <div class="action-btns">
                 <router-link :to="`/employees/${emp.employee_id}`" class="btn-icon view" title="View">🔍</router-link>
                 <router-link :to="`/employees/${emp.employee_id}/edit`" class="btn-icon edit" title="Edit">✏️</router-link>
                 <button class="btn-icon delete" @click="confirmDelete(emp)" title="Delete">🗑️</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination controls (bottom) -->
      <div class="pagination" v-if="totalPages > 1" style="margin-top: 1rem;">
        <button @click="page = Math.max(page - 1, 1)" :disabled="page === 1">« Prev</button>
        <span>Page {{ page }} of {{ totalPages }}</span>
        <button @click="page = Math.min(page + 1, totalPages)" :disabled="page === totalPages">Next »</button>
      </div>
    </div>

    <!-- Delete Modal -->
    <transition name="modal">
      <div v-if="deleteModal.show" class="modal-overlay" @click.self="deleteModal.show = false">
        <div class="modal">
          <div class="modal-icon">⚠️</div>
          <h3>Delete Employee?</h3>
          <p>Are you sure you want to delete <strong>{{ deleteModal.employee ? (deleteModal.employee.first_name + ' ' + deleteModal.employee.last_name) : '' }}</strong>? This cannot be undone.</p>
          <div class="modal-actions">
            <button class="btn btn-ghost" @click="deleteModal.show = false">Cancel</button>
            <button class="btn btn-danger" :disabled="deleteModal.loading" @click="deleteEmployee">
              {{ deleteModal.loading ? 'Deleting…' : 'Yes, Delete' }}
            </button>
          </div>
        </div>
      </div>
    </transition>
  </div>
</template>

<script>
import api from '../services/api.js';

export default {
  name: 'EmployeeList',
  data() {
    return {
      employees: [],
      loading: true,
      search: '',
      page: 1,
      perPage: 5,
      alert: { show: false, type: 'success', message: '' },
      deleteModal: { show: false, employee: null, loading: false },
    };
  },
  computed: {
    activeCount() {
      return this.employees.filter(e => e.status === 'active').length;
    },
    filteredEmployees() {
      const q = this.search.toLowerCase();
      if (!q) return this.employees;
      return this.employees.filter(
        e => {
            const fullName = e.employee_name ?? '';
            const deptName = e.department?.name ?? '';
            return (
              fullName.toLowerCase().includes(q) ||
              (e.position?.toLowerCase().includes(q)) ||
              deptName.toLowerCase().includes(q)
            );
        }
      );
    },
    totalPages() {
      return Math.max(1, Math.ceil(this.filteredEmployees.length / this.perPage));
    },
    paginatedEmployees() {
      const start = (this.page - 1) * this.perPage;
      return this.filteredEmployees.slice(start, start + this.perPage);
    },
  },
  methods: {
    async fetchEmployees() {
      this.loading = true;
      try {
        const res = await api.getEmployees();
        const data = res.data?.data ?? res.data;
        this.employees = data;
      } catch (err) {
        this.showAlert('error', err.message);
      } finally {
        this.loading = false;
      }
    },
    confirmDelete(emp) {
       this.deleteModal = { show: true, employee: emp, loading: false };
     },
     async deleteEmployee() {
       this.deleteModal.loading = true;
       try {
         await api.deleteEmployee(this.deleteModal.employee.employee_id);
         this.employees = this.employees.filter(e => e.employee_id !== this.deleteModal.employee.employee_id);
         this.deleteModal.show = false;
         this.showAlert('success', 'Employee deleted successfully.');
       } catch (err) {
         this.showAlert('error', err.message);
         this.deleteModal.show = false;
       }
    },
    showAlert(type, message) {
      this.alert = { show: true, type, message };
      setTimeout(() => (this.alert.show = false), 4000);
    },
      initials(name) {
        // Generate initials from employee name (fallback to empty string)
        const parts = (name || '').split(' ');
        return parts
          .filter(p => p)
          .map(p => p[0])
          .slice(0, 2)
          .join('')
          .toUpperCase();
      },
    formatDate(date) {
      return new Date(date).toLocaleDateString('en-GB', {
        day: '2-digit', month: 'short', year: 'numeric',
      });
    },
  },
  mounted() {
    this.fetchEmployees();
    // Show success message from form navigation
    if (this.$route.query.created) this.showAlert('success', 'Employee created successfully!');
    if (this.$route.query.updated) this.showAlert('success', 'Employee updated successfully!');
  },
};
</script>
