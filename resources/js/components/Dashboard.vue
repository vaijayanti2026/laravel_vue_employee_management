<template>
  <div class="dashboard-wrapper">
    <div class="dashboard-header">
      <h1 class="dashboard-title">Dashboard</h1>
      <p class="dashboard-subtitle">Key metrics at a glance</p>
    </div>
    <div v-if="loading" class="loading-state">
      <div class="spinner"></div>
      <p>Loading stats...</p>
    </div>
    <div v-else-if="error" class="error-state">
      <p class="error-msg">{{ error }}</p>
    </div>
<section class="stats-section">
  <h2 class="section-title">Key Metrics</h2>
  <div class="stats-grid">
    <div class="stat-card" v-for="stat in stats" :key="stat.label">
      <span class="stat-icon">{{ getIcon(stat.label) }}</span>
      <span class="stat-num">{{ stat.value }}</span>
      <span class="stat-label">{{ stat.label }}</span>
    </div>
  </div>
</section>

    <section class="dashboard-section">
      <h2 class="section-title">Departments</h2>
      <ul class="dept-list">
        <li v-for="dept in departments" :key="dept.name">
          {{ dept.name }} ({{ dept.count }})
        </li>
      </ul>
    </section>

    <section class="dashboard-section">
      <h2 class="section-title">Recent Employees</h2>
      <table class="emp-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Department</th>
            <th>Designation</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="emp in recent_employees" :key="emp.employee_id">
            <td>{{ emp.employee_name }}</td>
            <td>{{ emp.email }}</td>
            <td>{{ emp.department ? emp.department.name : '' }}</td>
            <td>{{ emp.designation && emp.designation.name ? emp.designation.name : '-' }}</td>
          </tr>
        </tbody>
      </table>
    </section>
  </div>
</template>

<script>
import api from '../services/api.js';
export default {
  name: 'Dashboard',
  data() {
    return {
      stats: [],
      summary: {},
      departments: [],
      monthly_chart: [],
      recent_employees: [],
      pending_leaves_list: [],
      loading: true,
      error: ''
    };
  },
  methods: {
    getIcon(label) {
      const icons = {
        'Total Employees': '👥',
        'New This Month': '🆕',
        'Present Today': '✅',
        'Late Today': '⏰',
        'Absent Today': '🚫',
        'On Leave Today': '🏖️',
        'Not Marked Today': '❔',
        'Pending Leaves': '📋',
      };
      return icons[label] || '📈';
    },
  },
  async created() {
    try {
      const res = await api.getDashboardStats();
      console.log('API Payload:', res.data);
      // Laravel may wrap response in a `data` field
      let payload = res.data;
      if (payload && payload.data) {
        payload = payload.data;
      }
      const summary = payload.summary || {};
      this.stats = Object.entries(summary).map(([key, value]) => ({
        label: key.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()),
        value
      }));
      this.summary = summary;
      this.departments = payload.departments || [];
      this.monthly_chart = payload.monthly_chart || [];
      this.recent_employees = payload.recent_employees || [];
      this.pending_leaves_list = payload.pending_leaves_list || [];
    } catch (e) {
      console.error('Failed to load dashboard stats', e);
      this.error = 'Unable to load dashboard statistics.';
    } finally {
      this.loading = false;
    }
  }
};
</script>

<style scoped>
.dashboard-wrapper {
  padding: 2rem;
  min-height: 100vh;
  background: linear-gradient(135deg, #1e3c72, #2a5298);
  color: #fff;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.dashboard-header {
  text-align: center;
  margin-bottom: 2rem;
}
.dashboard-title {
  font-size: 2.5rem;
  margin: 0;
}
.dashboard-subtitle {
  font-size: 1.2rem;
  opacity: 0.85;
}
.loading-state, .error-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  margin-top: 3rem;
}
.spinner {
  border: 4px solid rgba(255,255,255,0.2);
  border-top: 4px solid #fff;
  border-radius: 50%;
  width: 40px;
  height: 40px;
  animation: spin 1s linear infinite;
  margin-bottom: 1rem;
}
@keyframes spin { to { transform: rotate(360deg); } }
.error-msg { color: #ff6b6b; font-weight: bold; }
.stats-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
  gap: 1.5rem;
  width: 100%;
  max-width: 1200px;
}
.stat-card {
  background: rgba(255,255,255,0.12);
  border-radius: 0.75rem;
  padding: 1.5rem;
  text-align: center;
  backdrop-filter: blur(12px);
  box-shadow: 0 4px 12px rgba(0,0,0,0.15);
  transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.stat-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 20px rgba(0,0,0,0.25);
  cursor: pointer;
}
.stat-icon {
  font-size: 2rem;
  display: block;
  margin-bottom: 0.4rem;
}
.stat-num {
  font-size: 2.2rem;
  font-weight: 600;
  display: block;
  margin-bottom: 0.5rem;
}
.stat-label {
  font-size: 1rem;
  opacity: 0.9;
}
.dashboard-section {
  margin-top: 2rem;
}
.section-title {
  font-size: 1.5rem;
  margin-bottom: 0.5rem;
  color: #fff;
}
.dept-list {
  list-style: none;
  padding: 0;
}
.dept-list li {
  margin: 0.25rem 0;
}
.emp-table {
  width: 100%;
  border-collapse: collapse;
  margin-top: 1rem;
  color: #fff;
}
.emp-table th,
.emp-table td {
  padding: 0.5rem;
  border: 1px solid rgba(255,255,255,0.2);
  text-align: left;
}
.emp-table th {
  background: rgba(255,255,255,0.08);
}
</style>
