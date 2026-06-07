<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Apply Leave</h1>
      <p class="page-sub">Submit a new leave request</p>
    </div>

    <div class="form-wrap">
      <form @submit.prevent="submitLeave" class="leave-form">
        <!-- Employee -->
        <div class="form-group">
          <label for="employee">Employee</label>
          <select id="employee" v-model="form.employee_id" class="form-input" required>
            <option v-for="emp in employees" :key="emp.employee_id" :value="emp.employee_id">
                {{ emp.name }}
            </option>
          </select>
        </div>

        <!-- Leave Type -->
        <div class="form-group">
<!-- Leave Type -->
        <div class="form-group">
          <label for="type">Leave Type</label>
          <select
            id="type"
            v-model="form.leave_type_id"
            class="form-input"
            required
          >
            <option
              v-for="type in leaveTypes"
              :key="type.id || type.leave_type_id"
              :value="type.id || type.leave_type_id"
            >{{ type.name }}</option>
          </select>
        </div>
        </div>

        <!-- Dates -->
        <div class="form-group">
          <label for="start_date">Start Date</label>
          <input id="start_date" v-model="form.start_date" type="date" class="form-input" required />
        </div>
        <div class="form-group">
          <label for="end_date">End Date</label>
          <input id="end_date" v-model="form.end_date" type="date" class="form-input" required />
        </div>

        <!-- Reason -->
        <div class="form-group">
          <label for="reason">Reason</label>
          <textarea id="reason" v-model="form.reason" class="form-input" rows="3" placeholder="Optional description"></textarea>
        </div>

        <!-- Actions -->
        <div class="form-actions">
          <router-link to="/leaves" class="btn btn-ghost">Cancel</router-link>
          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? 'Submitting…' : 'Apply Leave' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';
export default {
  name: 'LeaveForm',
  data() {
    return {
      employees: [],
      leaveTypes: [],
      form: {
        employee_id: null,
        leave_type_id: null,
        start_date: '',
        end_date: '',
        reason: '',
      },
      loading: false,
      alert: { show: false, type: '', message: '' },
    };
  },
  created() {
    this.fetchEmployees();
    this.fetchLeaveTypes();
  },
  methods: {
    async fetchEmployees() {
      try {
        const res = await api.getEmployeesForDropdown();
        this.employees = res.data;
        if (this.employees.length) this.form.employee_id = this.employees[0].employee_id;
      } catch (e) {
        this.showAlert('error', e.message || 'Failed to load employees');
      }
    },
    async fetchLeaveTypes() {
      try {
        const res = await api.getLeaveTypes();
        this.leaveTypes = res.data;
        if (this.leaveTypes.length) {
          // API may return { leave_type_id, name } or { id, name }
          const first = this.leaveTypes[0];
          this.form.leave_type_id = first.leave_type_id ?? first.id;
        }
      } catch (e) {
        this.showAlert('error', e.message || 'Failed to load leave types');
      }
    },
    async submitLeave() {
      this.loading = true;
      try {
        // Build payload ensuring IDs are integers
        const payload = {
          ...this.form,
          employee_id: parseInt(this.form.employee_id),
          leave_type_id: parseInt(this.form.leave_type_id),
        };
        console.log('Submitting leave payload:', payload);
        await api.applyLeave(payload);
        this.showAlert('success', 'Leave applied successfully!');
        setTimeout(() => this.$router.push({ name: 'leaves.index' }), 1500);
      } catch (e) {
        // Show detailed error if available
        let msg = e.message || 'Failed to apply leave';
        if (e.response && e.response.data && e.response.data.errors) {
          const errors = e.response.data.errors;
          const flat = Object.values(errors).flat().join(' ');
          msg = flat || msg;
        }
        this.showAlert('error', msg);
        console.error('Leave submission error:', e);
      } finally {
        this.loading = false;
      }
    },
    showAlert(type, message) {
      this.alert = { show: true, type, message };
      setTimeout(() => (this.alert.show = false), 4000);
    },
  },
};
</script>

<style scoped>
.page { padding: 2rem; }
.page-header { margin-bottom: 1.5rem; }
.form-wrap {
  max-width: 600px;
  margin: 0 auto;
  background: rgba(255,255,255,0.08);
  backdrop-filter: blur(8px);
  padding: 1.5rem;
  border-radius: .6rem;
}
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; margin-bottom: .3rem; color: #fff; }
.form-input {
  width: 100%;
  padding: .5rem .8rem;
  border: 1px solid #444;
  border-radius: .4rem;
  background: rgba(0,0,0,0.2);
  color: #fff;
}
.form-actions { display: flex; justify-content: flex-end; gap: .5rem; margin-top: 1rem; }
.btn { cursor: pointer; padding: .5rem 1rem; border-radius: .4rem; border: none; }
.btn-primary { background: #4a90e2; color: #fff; }
.btn-ghost { background: transparent; color: #fff; border: 1px solid #fff; }
.alert { margin-bottom: 1rem; padding: .6rem 1rem; border-radius: .4rem; }
.alert-success { background: #d4edda; color: #155724; }
.alert-error { background: #f8d7da; color: #721c24; }
</style>
