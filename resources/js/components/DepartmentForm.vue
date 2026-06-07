<template>
  <div class="page">
    <div class="page-header">
      <h1 class="page-title">Add Department</h1>
      <p class="page-sub">Create a new department for your organization</p>
    </div>

    <div class="form-wrap">
      <form @submit.prevent="submitDepartment" class="dept-form">
        <div class="form-group">
          <label for="name">Name</label>
          <input id="name" v-model="form.name" type="text" class="form-input" placeholder="e.g., Human Resources" required />
        </div>
        <div class="form-group">
          <label for="code">Code</label>
          <input id="code" v-model="form.code" type="text" class="form-input" placeholder="e.g., HR" required />
        </div>
        <div class="form-group">
          <label for="description">Description</label>
          <textarea id="description" v-model="form.description" class="form-input" rows="3" placeholder="Optional description"></textarea>
        </div>
        <div class="form-group">
          <label for="status">Status</label>
          <select id="status" v-model="form.status" class="form-input" required>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
          </select>
        </div>
        <div class="form-actions">
          <router-link to="/departments" class="btn btn-ghost">Cancel</router-link>
          <button type="submit" class="btn btn-primary" :disabled="loading">
            {{ loading ? 'Saving…' : 'Create Department' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';
export default {
  name: 'DepartmentForm',
  data() {
    return {
      form: {
        name: '',
        code: '',
        description: '',
        status: 'active',
      },
      loading: false,
      alert: { show: false, type: 'success', message: '' },
    };
  },
  methods: {
    async submitDepartment() {
      this.loading = true;
      try {
        await api.createDepartment(this.form);
        this.showAlert('success', 'Department created successfully!');
        // redirect back to list after a short delay
        setTimeout(() => this.$router.push({ name: 'departments.index' }), 1500);
      } catch (e) {
        this.showAlert('error', e.message || 'Failed to create department');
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
.form-wrap { max-width: 600px; margin: 0 auto; background: rgba(255,255,255,0.08); backdrop-filter: blur(8px); padding: 1.5rem; border-radius: .6rem; }
.form-group { margin-bottom: 1rem; }
.form-group label { display: block; margin-bottom: .3rem; color: #fff; }
.form-input { width: 100%; padding: .5rem .8rem; border: 1px solid #444; border-radius: .4rem; background: rgba(0,0,0,0.2); color: #fff; }
.form-actions { display: flex; justify-content: flex-end; gap: .5rem; margin-top: 1rem; }
.btn { cursor: pointer; padding: .5rem 1rem; border-radius: .4rem; border: none; }
.btn-primary { background: #4a90e2; color: #fff; }
.btn-ghost { background: transparent; color: #fff; border: 1px solid #fff; }
.alert { margin-bottom: 1rem; padding: .6rem 1rem; border-radius: .4rem; }
.alert-success { background: #d4edda; color: #155724; }
.alert-error { background: #f8d7da; color: #721c24; }
</style>
