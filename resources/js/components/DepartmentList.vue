<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Departments</h1>
      <p class="page-sub">Manage departments</p>
    </div>
    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading departments…</p>
    </div>
    <div v-else>
      <table class="dept-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Name</th>
            <th>Code</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(dept, idx) in departments" :key="dept.department_id">
            <td>{{ idx + 1 }}</td>
            <td>{{ dept.name }}</td>
            <td>{{ dept.code }}</td>
            <td>{{ dept.status }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';
export default {
  name: 'DepartmentList',
  data() {
    return { departments: [], loading: true };
  },
  async created() {
    try {
      const res = await api.getDepartments();
      this.departments = res.data;
    } catch (e) {
      console.error(e);
    } finally {
      this.loading = false;
    }
  },
};
</script>

<style scoped>
.page { padding: 2rem; }
.dept-table { width: 100%; border-collapse: collapse; }
.dept-table th, .dept-table td { padding: .75rem; border: 1px solid #eee; }
</style>
