<template>
  <div class="page">
    <div class="page-header">
      <router-link to="/" class="back-link">← Back to Employees</router-link>
      <h1 class="page-title">Employee Details</h1>
    </div>

    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading employee…</p>
    </div>

    <div v-else class="detail-card">
      <div class="detail-row"><strong>Name:</strong> {{ employee.employee_name }}</div>
      <div class="detail-row"><strong>Email:</strong> {{ employee.email }}</div>
      <div class="detail-row"><strong>Phone:</strong> {{ employee.phone || '—' }}</div>
      <div class="detail-row"><strong>Department:</strong> {{ employee.department?.name || '—' }}</div>
      <div class="detail-row"><strong>Designation:</strong> {{ employee.designation?.name || '—' }}</div>
      <div class="detail-row"><strong>Salary:</strong> {{ employee.salary ? '৳' + Number(employee.salary).toLocaleString() : '—' }}</div>
      <div class="detail-row"><strong>Joining Date:</strong> {{ formatDate(employee.joining_date) }}</div>
      <div class="detail-row"><strong>Status:</strong>
        <span :class="['status-badge', employee.status === 'active' ? 'status-active' : 'status-inactive']">
          {{ employee.status }}
        </span>
      </div>
      <!-- Attendance history placeholder -->
      <div class="attendance-history" v-if="attendance.length">
        <h3>Recent Attendance</h3>
        <table class="small-table">
          <thead>
            <tr><th>Date</th><th>Check‑In</th><th>Check‑Out</th><th>Status</th></tr>
          </thead>
          <tbody>
            <tr v-for="rec in attendance" :key="rec.id">
              <td>{{ formatDate(rec.date) }}</td>
              <td>{{ rec.check_in ?? '—' }}</td>
              <td>{{ rec.check_out ?? '—' }}</td>
              <td>{{ rec.status }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';
export default {
  name: 'EmployeeShow',
  data() {
    return { employee: null, attendance: [], loading: true };
  },
  async created() {
    const id = this.$route.params.id;
    try {
      const [empRes, attRes] = await Promise.all([
        api.getEmployee(id),
        api.getAttendance({ employee_id: id, limit: 5 })
      ]);
      this.employee = empRes.data;
      this.attendance = attRes.data;
    } catch (e) {
      console.error(e);
    } finally {
      this.loading = false;
    }
  },
  methods: {
    formatDate(d) {
      return new Date(d).toLocaleDateString('en-GB', { day: '2-digit', month: 'short', year: 'numeric' });
    }
  }
};
</script>

<style scoped>
.page { padding: 2rem; }
.detail-card { background: rgba(255,255,255,0.08); padding: 1.5rem; border-radius: .5rem; backdrop-filter: blur(8px); }
.detail-row { margin-bottom: .5rem; }
.status-badge { padding: .2rem .5rem; border-radius: .3rem; font-size: .85rem; text-transform: capitalize; }
.status-active { background:#d4edda; color:#155724; }
.status-inactive { background:#f8d7da; color:#721c24; }
.attendance-history { margin-top: 1.5rem; }
.small-table { width:100%; border-collapse:collapse; }
.small-table th, .small-table td { padding:.4rem; border:1px solid #eee; }
</style>
