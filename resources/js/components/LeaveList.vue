<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Leave Applications</h1>
      <p class="page-sub">Review and manage leave requests</p>
    </div>

    <!-- Alerts -->
    <transition name="fade">
      <div v-if="alert.show" :class="['alert', 'alert-' + alert.type]">
        {{ alert.message }}
        <button class="alert-close" @click="alert.show = false">×</button>
      </div>
    </transition>

    <!-- Filters -->
    <div class="toolbar">
      <input v-model="search" class="search-input" placeholder="🔍 Search by employee or type…" />
      <select v-model="filterStatus" class="status-filter">
        <option value="">All Statuses</option>
        <option value="pending">Pending</option>
        <option value="approved">Approved</option>
        <option value="rejected">Rejected</option>
      </select>
      <router-link to="/leaves/create" class="btn btn-primary">+ Apply Leave</router-link>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading leave applications…</p>
    </div>

    <!-- Table -->
    <div v-else-if="leaves.length" class="table-wrap">
      <table class="leave-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Employee</th>
            <th>Leave Type</th>
            <th>Period</th>
            <th>Total Days</th>
            <th>Reason</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(leave, idx) in paginated" :key="leave.leave_application_id">
            <td>{{ (page - 1) * perPage + idx + 1 }}</td>
            <td>{{ getEmployeeName(leave) }}</td>
            <td>{{ getLeaveTypeName(leave) }}</td>
            <td>{{ formatDate(leave.start_date) }} → {{ formatDate(leave.end_date) }}</td>
            <td>{{ leave.total_days }}</td>
            <td>{{ leave.reason || '-' }}</td>
            <td>
              <span :class="['status-badge', leave.status]">{{ leave.status }}</span>
            </td>
            <td class="actions-cell">
              <template v-if="leave.status === 'pending'">
                <button class="btn btn-success btn-sm" @click="changeStatus(leave, 'approved')">
                  ✓ Approve
                </button>
                <button class="btn btn-danger btn-sm" @click="changeStatus(leave, 'rejected')">
                  ✗ Reject
                </button>
              </template>
              <span v-else class="text-muted">—</span>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="pagination">
        <button @click="page = Math.max(page - 1, 1)" :disabled="page === 1">« Prev</button>
        <span>Page {{ page }} of {{ totalPages }}</span>
        <button @click="page = Math.min(page + 1, totalPages)" :disabled="page === totalPages">Next »</button>
      </div>
    </div>

    <!-- Empty state -->
    <div v-else class="empty-state">
      <p>No leave applications found.</p>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';
export default {
  name: 'LeaveList',
  data() {
    return {
      leaves: [],
      loading: true,
      search: '',
      filterStatus: '',
      page: 1,
      perPage: 10,
      alert: { show: false, type: 'success', message: '' },
    };
  },
  computed: {
    filtered() {
      var q = this.search.toLowerCase();
      var self = this;
      return this.leaves.filter(function(l) {
        var empName = self.getEmployeeName(l).toLowerCase();
        var typeName = self.getLeaveTypeName(l).toLowerCase();
        var matchesSearch = q ? (empName.indexOf(q) !== -1 || typeName.indexOf(q) !== -1) : true;
        var matchesStatus = self.filterStatus ? l.status === self.filterStatus : true;
        return matchesSearch && matchesStatus;
      });
    },
    totalPages() {
      return Math.ceil(this.filtered.length / this.perPage) || 1;
    },
    paginated() {
      var start = (this.page - 1) * this.perPage;
      return this.filtered.slice(start, start + this.perPage);
    },
    canApprove() {
      var userRaw = localStorage.getItem('auth_user');
      var user = userRaw ? JSON.parse(userRaw) : null;
      return user && ['admin', 'hr', 'manager'].indexOf(user.role) !== -1;
    },
  },
  methods: {
    getEmployeeName(leave) {
      if (leave.employee) {
        return leave.employee.employee_name || leave.employee.first_name || '-';
      }
      return '-';
    },
    getLeaveTypeName(leave) {
      if (leave.leave_type) {
        return leave.leave_type.name || '-';
      }
      if (leave.leaveType) {
        return leave.leaveType.name || '-';
      }
      return '-';
    },
    async fetchLeaves() {
      this.loading = true;
      try {
        var res = await api.getLeaveList();
        // API returns pagination object; actual leaves are in res.data.data
        this.leaves = res.data && res.data.data ? res.data.data : (Array.isArray(res.data) ? res.data : []);
      } catch (e) {
        this.showAlert('error', e.message || 'Failed to load leave applications');
      } finally {
        this.loading = false;
      }
    },
    async changeStatus(leave, newStatus) {
      try {
        await api.updateLeaveStatus(leave.leave_application_id, { status: newStatus });
        leave.status = newStatus;
        this.showAlert('success', 'Leave ' + newStatus);
      } catch (e) {
        this.showAlert('error', e.message);
      }
    },
    formatDate(d) {
      if (!d) return '-';
      return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    showAlert(type, msg) {
      this.alert = { show: true, type: type, message: msg };
      var self = this;
      setTimeout(function() { self.alert.show = false; }, 4000);
    },
  },
  mounted() {
    this.fetchLeaves();
  },
};
</script>

<style scoped>
.page { padding: 2rem; }
.page-header { margin-bottom: 1.5rem; }
.page-title { font-size: 1.8rem; font-weight: 700; color: #1a1a2e; margin: 0; }
.page-sub { color: #6b7280; margin-top: .25rem; }

.toolbar { display: flex; gap: 1rem; margin-bottom: 1.5rem; align-items: center; flex-wrap: wrap; }
.search-input { flex: 1; min-width: 200px; padding: .6rem 1rem; border: 1px solid #d1d5db; border-radius: .5rem; font-size: .95rem; }
.search-input:focus { outline: none; border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,.15); }
.status-filter { padding: .6rem .8rem; border: 1px solid #d1d5db; border-radius: .5rem; font-size: .95rem; background: #fff; }

.loading-wrap { text-align: center; padding: 3rem; color: #6b7280; }
.spinner { width: 36px; height: 36px; border: 3px solid #e5e7eb; border-top-color: #6366f1; border-radius: 50%; animation: spin .7s linear infinite; margin: 0 auto 1rem; }
@keyframes spin { to { transform: rotate(360deg); } }

.table-wrap { overflow-x: auto; border-radius: .5rem; box-shadow: 0 1px 3px rgba(0,0,0,.08); }
.leave-table { width: 100%; border-collapse: collapse; background: #fff; }
.leave-table th { padding: .75rem 1rem; background: #f8fafc; font-weight: 600; text-align: left; color: #374151; border-bottom: 2px solid #e5e7eb; font-size: .85rem; text-transform: uppercase; letter-spacing: .05em; }
.leave-table td { padding: .75rem 1rem; border-bottom: 1px solid #f3f4f6; color: #4b5563; font-size: .95rem; }
.leave-table tbody tr:hover { background: #f9fafb; }

.status-badge { padding: .25rem .6rem; border-radius: .3rem; font-size: .8rem; text-transform: capitalize; font-weight: 600; }
.status-badge.pending { background: #fff3cd; color: #856404; }
.status-badge.approved { background: #d4edda; color: #155724; }
.status-badge.rejected { background: #f8d7da; color: #721c24; }

.pagination { display: flex; align-items: center; justify-content: center; gap: 1rem; margin-top: 1.5rem; padding: 1rem; }
.pagination button { padding: .5rem 1rem; border: 1px solid #d1d5db; border-radius: .4rem; background: #fff; cursor: pointer; font-size: .9rem; }
.pagination button:hover:not(:disabled) { background: #f3f4f6; }
.pagination button:disabled { opacity: .5; cursor: not-allowed; }
.pagination span { color: #6b7280; font-size: .9rem; }

.btn { display: inline-flex; align-items: center; padding: .5rem 1rem; border: none; border-radius: .4rem; font-size: .9rem; font-weight: 500; cursor: pointer; text-decoration: none; transition: all .2s; }
.btn-primary { background: #6366f1; color: #fff; }
.btn-primary:hover { background: #4f46e5; }
.btn-danger { background: #ef4444; color: #fff; margin-left: .4rem; }
.btn-danger:hover { background: #dc2626; }
.btn-success { background: #22c55e; color: #fff; }
.btn-success:hover { background: #16a34a; }
.btn-sm { padding: .3rem .6rem; font-size: .8rem; }
.actions-cell { display: flex; gap: .4rem; align-items: center; }

.text-muted { color: #9ca3af; font-size: .9rem; }

.empty-state { text-align: center; padding: 3rem; color: #9ca3af; }
.empty-state p { font-size: 1.1rem; }

/* Alert styles */
.alert { padding: .75rem 1rem; border-radius: .4rem; margin-bottom: 1rem; display: flex; align-items: center; justify-content: space-between; }
.alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
.alert-close { background: none; border: none; font-size: 1.2rem; cursor: pointer; color: inherit; }

.fade-enter-active, .fade-leave-active { transition: opacity .3s; }
.fade-enter, .fade-leave-to { opacity: 0; }
</style>
