<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Attendance Logs</h1>
      <p class="page-sub">Mark and view employee attendance records</p>
    </div>

    <!-- Alert -->
    <transition name="fade">
      <div v-if="alert.show" :class="['alert', `alert-${alert.type}`]">
        {{ alert.message }}
        <button class="alert-close" @click="alert.show = false">×</button>
      </div>
    </transition>

    <!-- Filters -->
    <div class="toolbar">
      <input v-model="search" class="search-input" placeholder="🔍 Search by employee or date…" />
      <div class="toolbar-actions">
        <router-link to="/attendance/create" class="btn btn-primary">Mark Attendance</router-link>
        <a :href="exportUrl" class="btn btn-ghost">Export CSV</a>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading attendance logs…</p>
    </div>

    <!-- Table -->
    <div v-else-if="records.length" class="table-wrap">
      <table class="att-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Date</th>
            <th>Employee</th>
            <th>Department</th>
            <th>Check‑In</th>
            <th>Check‑Out</th>
            <th>Status</th>
            <th>Remarks</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(rec, idx) in paginated" :key="rec.attendance_id">
            <td>{{ (page - 1) * perPage + idx + 1 }}</td>
            <td>{{ formatDate(rec.date) }}</td>
            <td>{{ rec.employee ? (rec.employee.employee_name || rec.employee.name || '—') : '—' }}</td>
            <td>{{ rec.employee && rec.employee.department ? (rec.employee.department.name || rec.employee.department || '—') : '—' }}</td>
            <td>{{ rec.check_in || '—' }}</td>
            <td>{{ rec.check_out || '—' }}</td>
            <td><span :class="['status-badge', rec.status]">{{ rec.status }}</span></td>
            <td>{{ rec.remarks || '—' }}</td>
            <td>
              <div class="action-btns">
                <router-link :to="`/attendance/${rec.attendance_id}/edit`" class="btn-icon edit" title="Edit">✏️</router-link>
                <button class="btn-icon delete" @click="confirmDelete(rec)" title="Delete">🗑️</button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Pagination -->
      <div class="pagination" v-if="totalPages > 1">
        <button @click="page = Math.max(page - 1, 1)" :disabled="page === 1">« Prev</button>
        <span>Page {{ page }} of {{ totalPages }}</span>
        <button @click="page = Math.min(page + 1, totalPages)" :disabled="page === totalPages">Next »</button>
      </div>
    </div>

    <!-- Empty state -->
    <div v-else class="empty-state">
      <p>No attendance records found.</p>
    </div>

    <!-- Delete Confirmation Modal -->
    <transition name="modal">
      <div v-if="deleteModal.show" class="modal-overlay" @click.self="deleteModal.show = false">
        <div class="modal">
          <div class="modal-icon">⚠️</div>
          <h3>Delete Attendance?</h3>
          <p>
            Are you sure you want to delete the attendance log for
            <strong>{{ deleteModal.record && deleteModal.record.employee ? (deleteModal.record.employee.employee_name || deleteModal.record.employee.name || 'Employee') : 'Employee' }}</strong>
            on <strong>{{ deleteModal.record ? formatDate(deleteModal.record.date) : '' }}</strong>? This action cannot be undone.
          </p>
          <div class="modal-actions">
            <button class="btn btn-ghost" @click="deleteModal.show = false">Cancel</button>
            <button class="btn btn-danger" :disabled="deleteModal.loading" @click="deleteRecord">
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
  name: 'AttendanceList',
  data() {
    return {
      records: [],
      loading: true,
      search: '',
      page: 1,
      perPage: 10,
      alert: { show: false, type: 'success', message: '' },
      deleteModal: { show: false, record: null, loading: false },
    };
  },
  computed: {
    filtered() {
      const q = this.search.toLowerCase();
      if (!q) return this.records;
      return this.records.filter(r => {
        const empName = r.employee.employee_name ?? r.employee.name ?? '';
        const deptName = r.employee.department.name ?? r.employee.department ?? '';
        return (
          empName.toLowerCase().includes(q) ||
          deptName.toLowerCase().includes(q) ||
          r.date.includes(q)
        );
      });
    },
    totalPages() {
      return Math.ceil(this.filtered.length / this.perPage) || 1;
    },
    paginated() {
      const start = (this.page - 1) * this.perPage;
      return this.filtered.slice(start, start + this.perPage);
    },
    exportUrl() {
      const token = localStorage.getItem('auth_token');
      const params = new URLSearchParams({});
      return `/api/export/attendance?${params.toString()}&token=${token}`;
    },
  },
  methods: {
    async fetch() {
      this.loading = true;
      try {
        const res = await api.getAttendance();
        this.records = res.data;
      } catch (e) {
        this.showAlert('error', e.message || 'Failed to fetch attendance records.');
      } finally {
        this.loading = false;
      }
    },
    formatDate(d) {
      if (!d) return '—';
      return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    },
    showAlert(type, msg) {
      this.alert = { show: true, type, message: msg };
      setTimeout(() => (this.alert.show = false), 4000);
    },
    confirmDelete(rec) {
      this.deleteModal = { show: true, record: rec, loading: false };
    },
    async deleteRecord() {
      this.deleteModal.loading = true;
      try {
        await api.deleteAttendance(this.deleteModal.record.attendance_id);
        this.records = this.records.filter(r => r.attendance_id !== this.deleteModal.record.attendance_id);
        this.deleteModal.show = false;
        this.showAlert('success', 'Attendance record deleted successfully.');
      } catch (e) {
        this.showAlert('error', e.message || 'Failed to delete attendance record.');
        this.deleteModal.show = false;
      }
    },
  },
  mounted() {
    this.fetch();
    if (this.$route.query.created) this.showAlert('success', 'Attendance log created successfully!');
    if (this.$route.query.updated) this.showAlert('success', 'Attendance log updated successfully!');
  },
};
</script>

<style scoped>
.page { padding: 2rem; color: #fff; }
.page-header { margin-bottom: 1.5rem; }
.page-title { font-size: 2rem; font-weight: 700; margin: 0; }
.page-sub { color: rgba(255,255,255,0.7); margin-top: 0.25rem; }
.toolbar { display: flex; justify-content: space-between; margin-bottom: 1.5rem; gap: 1rem; }
.search-input { 
  padding: .6rem 1rem; 
  border: 1px solid rgba(255,255,255,0.2); 
  border-radius: .4rem; 
  width: 300px; 
  background: rgba(0,0,0,0.2); 
  color: #fff;
}
.search-input::placeholder { color: rgba(255,255,255,0.5); }
.toolbar-actions { display: flex; gap: .5rem; }
.table-wrap { 
  overflow-x: auto; 
  background: rgba(255,255,255,0.08); 
  backdrop-filter: blur(8px);
  border-radius: .6rem;
  border: 1px solid rgba(255,255,255,0.1);
}
.att-table { width: 100%; border-collapse: collapse; }
.att-table th { padding: 1rem .75rem; border-bottom: 2px solid rgba(255,255,255,0.1); text-align: left; font-weight: 600; color: rgba(255,255,255,0.9); }
.att-table td { padding: 1rem .75rem; border-bottom: 1px solid rgba(255,255,255,0.05); text-align: left; vertical-align: middle; color: rgba(255,255,255,0.8); }
.status-badge { padding: .2rem .6rem; border-radius: .3rem; text-transform: capitalize; font-size: .8rem; font-weight: 500; display: inline-block; }
.status-badge.present { background: rgba(34, 197, 94, 0.2); color: #86efac; border: 1px solid rgba(34, 197, 94, 0.4); }
.status-badge.absent { background: rgba(239, 68, 68, 0.2); color: #fca5a5; border: 1px solid rgba(239, 68, 68, 0.4); }
.status-badge.half_day { background: rgba(234, 179, 8, 0.2); color: #fef08a; border: 1px solid rgba(234, 179, 8, 0.4); }
.status-badge.late { background: rgba(59, 130, 246, 0.2); color: #bfdbfe; border: 1px solid rgba(59, 130, 246, 0.4); }

.action-btns { display: flex; gap: .4rem; }
.btn-icon { 
  background: none; 
  border: none; 
  font-size: 1rem; 
  cursor: pointer; 
  text-decoration: none; 
  display: inline-flex; 
  align-items: center; 
  justify-content: center; 
  width: 30px; 
  height: 30px; 
  border-radius: .3rem; 
  transition: background .2s; 
}
.btn-icon:hover { background: rgba(255,255,255,0.15); }

.pagination { display: flex; align-items: center; gap: 1rem; margin: 1.5rem; justify-content: flex-end; }
.pagination button {
  background: rgba(255,255,255,0.1);
  color: #fff;
  border: 1px solid rgba(255,255,255,0.2);
  padding: .4rem .8rem;
  border-radius: .3rem;
  cursor: pointer;
}
.pagination button:disabled { opacity: 0.5; cursor: not-allowed; }

.empty-state { 
  padding: 3rem; 
  text-align: center; 
  background: rgba(255,255,255,0.08); 
  border-radius: .6rem; 
  border: 1px solid rgba(255,255,255,0.1); 
  backdrop-filter: blur(8px);
}

.modal-overlay { position: fixed; inset: 0; background: rgba(0,0,0,.5); backdrop-filter: blur(4px); display: flex; align-items: center; justify-content: center; z-index: 1100; }
.modal { background: #1e293b; border: 1px solid rgba(255,255,255,0.1); padding: 2rem; border-radius: .6rem; width: 380px; text-align: center; color: #fff; }
.modal-icon { font-size: 3rem; margin-bottom: 1rem; }
.modal h3 { margin: 0 0 .5rem 0; font-size: 1.4rem; font-weight: 600; }
.modal p { color: rgba(255,255,255,0.7); margin-bottom: 1.5rem; font-size: .95rem; line-height: 1.4; }
.modal-actions { display: flex; justify-content: center; gap: .75rem; }

.btn { cursor: pointer; padding: .5rem 1rem; border-radius: .4rem; border: none; font-size: .9rem; font-weight: 500; transition: background .2s, color .2s; }
.btn-primary { background: #4a90e2; color: #fff; text-decoration: none; display: inline-flex; align-items: center; }
.btn-primary:hover { background: #357abd; }
.btn-ghost { background: transparent; color: #fff; border: 1px solid rgba(255,255,255,0.3); }
.btn-ghost:hover { background: rgba(255,255,255,0.1); }
.btn-danger { background: #ef4444; color: #fff; }
.btn-danger:hover { background: #dc2626; }
.btn-danger:disabled { background: rgba(239, 68, 68, 0.5); cursor: not-allowed; }

.alert { margin-bottom: 1.5rem; padding: .8rem 1rem; border-radius: .4rem; display: flex; justify-content: space-between; align-items: center; }
.alert-success { background: rgba(34,197,94,0.15); border: 1px solid rgba(34,197,94,0.3); color: #86efac; }
.alert-error { background: rgba(239,68,68,0.15); border: 1px solid rgba(239,68,68,0.3); color: #fca5a5; }
.alert-close { background: none; border: none; color: inherit; font-size: 1.2rem; cursor: pointer; }

.loading-wrap { display: flex; flex-direction: column; align-items: center; justify-content: center; padding: 3rem; background: rgba(255,255,255,0.08); border-radius: .6rem; }
.spinner { border: 4px solid rgba(255,255,255,0.1); width: 36px; height: 36px; border-radius: 50%; border-left-color: #fff; animation: spin 1s linear infinite; margin-bottom: 1rem; }
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>
