<template>
  <div class="page">
    <!-- Header -->
    <div class="page-header">
      <div>
        <router-link to="/" class="back-link">← Back to Employees</router-link>
        <h1 class="page-title">{{ isEditing ? 'Edit Employee' : 'Add New Employee' }}</h1>
        <p class="page-sub">{{ isEditing ? 'Update the employee information below.' : 'Fill in the details to create a new employee.' }}</p>
      </div>
    </div>

    <!-- Loading (edit mode) -->
    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading employee data…</p>
    </div>

    <!-- Form -->
    <div v-else class="form-card">
      <form @submit.prevent="submitForm" novalidate>
        <div class="form-grid">

          <!-- Name -->
          <div class="form-group">
            <!-- Employee Name -->
            <div class="form-group">
              <label class="form-label">Employee Name <span class="required">*</span></label>
              <input
                v-model="form.name"
                type="text"
                class="form-input"
                :class="{ 'input-error': errors.name }"
                placeholder="e.g. John Doe"
              />
              <span v-if="errors.name" class="error-msg">{{ errors.name[0] }}</span>
            </div>
          </div>

          <!-- Email -->
          <div class="form-group">
            <label class="form-label">Email Address <span class="required">*</span></label>
            <input
              v-model="form.email"
              type="email"
              class="form-input"
              :class="{ 'input-error': errors.email }"
              placeholder="e.g. john@company.com"
            />
            <span v-if="errors.email" class="error-msg">{{ errors.email[0] }}</span>
          </div>

          <!-- Phone -->
          <div class="form-group">
            <label class="form-label">Phone Number</label>
            <input
              v-model="form.phone"
              type="text"
              class="form-input"
              :class="{ 'input-error': errors.phone }"
              placeholder="e.g. +880 1711 000000"
            />
            <span v-if="errors.phone" class="error-msg">{{ errors.phone[0] }}</span>
          </div>

          <!-- Position -->
          <div class="form-group">
            <label class="form-label">Position <span class="required">*</span></label>
            <input
              v-model="form.position"
              type="text"
              class="form-input"
              :class="{ 'input-error': errors.position }"
              placeholder="e.g. Software Engineer"
            />
            <span v-if="errors.position" class="error-msg">{{ errors.position[0] }}</span>
          </div>

          <!-- Department -->
          <div class="form-group">
            <label class="form-label">Department <span class="required">*</span></label>
            <select
              v-model="form.department"
              class="form-input"
              :class="{ 'input-error': errors.department }"
            >
              <option value="" disabled>Select department</option>
              <option v-for="dept in departments" :key="dept.department_id" :value="dept.department_id">{{ dept.name }}</option>
            </select>
            <span v-if="errors.department" class="error-msg">{{ errors.department[0] }}</span>
          </div>

          <!-- Address -->
          <div class="form-group">
            <label class="form-label">Address</label>
            <textarea
              v-model="form.address"
              class="form-input"
              :class="{ 'input-error': errors.address }"
              placeholder="e.g. 123 Main St, City"
            ></textarea>
            <span v-if="errors.address" class="error-msg">{{ errors.address[0] }}</span>
          </div>

          <!-- Photo -->
          <div class="form-group">
            <label class="form-label">Profile Photo</label>
            <input
              type="file"
              @change="e => form.photo = e.target.files[0]"
              class="form-input"
              :class="{ 'input-error': errors.photo }"
            />
            <span v-if="errors.photo" class="error-msg">{{ errors.photo[0] }}</span>
          </div>

          <!-- Joining Date -->
          <div class="form-group">
            <label class="form-label">Joining Date</label>
            <input
              v-model="form.joining_date"
              type="date"
              class="form-input"
              :class="{ 'input-error': errors.joining_date }"
            />
            <span v-if="errors.joining_date" class="error-msg">{{ errors.joining_date[0] }}</span>
          </div>
          
          <!-- Salary -->
          <div class="form-group">
            <label class="form-label">Salary (₹) <span class="required">*</span></label>
            <input
              v-model="form.salary"
              type="number"
              class="form-input"
              :class="{ 'input-error': errors.salary }"
              placeholder="e.g. 50000"
              min="0"
            />
            <span v-if="errors.salary" class="error-msg">{{ errors.salary[0] }}</span>
          </div>

          <!-- Status -->
          <div class="form-group">
            <label class="form-label">Status</label>
            <div class="radio-group">
              <label class="radio-label">
                <input type="radio" v-model="form.status" value="active" />
                <span class="radio-custom active"></span>
                Active
              </label>
              <label class="radio-label">
                <input type="radio" v-model="form.status" value="inactive" />
                <span class="radio-custom inactive"></span>
                Inactive
              </label>
            </div>
          </div>

        </div>

        <!-- Server error -->
        <div v-if="serverError" class="alert alert-error" style="margin-top:1rem">
          {{ serverError }}
        </div>

        <!-- Actions -->
        <div class="form-actions">
          <router-link to="/" class="btn btn-ghost">Cancel</router-link>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            <span v-if="submitting" class="btn-spinner"></span>
            {{ submitting ? 'Saving…' : (isEditing ? 'Update Employee' : 'Create Employee') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';

export default {
  name: 'EmployeeForm',
  props: {
    id: { type: [String, Number], default: null },
  },
  data() {
    return {
      loading: false,
      submitting: false,
      serverError: '',
      errors: {},
      // will be filled dynamically from the API
      departments: [],
      // Form data
      form: {
        name: '',
        email: '',
        phone: '',
        position: '',
        department: null, // holds department_id (nullable)
        salary: '',
        joining_date: '',
        status: 'active',
        address: '',
        photo: null,
      },
    };
  },
  computed: {
    isEditing() {
      return !!this.id;
    },
  },
  methods: {
    async fetchDepartments() {
      try {
        const res = await api.getDepartments();
        this.departments = res.data;
      } catch (e) {
        console.error('Failed to load departments', e);
      }
    },
    async fetchEmployee() {
      this.loading = true;
      try {
        const res = await api.getEmployee(this.id);
        const emp = res.data;
        this.form = {
          name: emp.employee_name || '',
          email: emp.email,
          phone: emp.phone || '',
          position: emp.position,
          department: emp.department_id || emp.department?.department_id || '',
          salary: emp.salary || '',
          joining_date: emp.joining_date || '',
          status: emp.status,
          address: emp.address || '',
          // photo not prefilled
        };
      } catch (err) {
        this.serverError = err.message;
      } finally {
        this.loading = false;
      }
    },
    async submitForm() {
      this.submitting = true;
      this.errors = {};
      this.serverError = '';
      // Front‑end validation for required fields
      if (!this.form.name.trim()) {
        this.errors.name = ['Employee name is required'];
        this.submitting = false;
        return;
      }
      if (!this.form.department) {
        this.errors.department = ['Department is required'];
        this.submitting = false;
        return;
      }
      try {
        // Build payload
        const payload = new FormData();
        payload.append('employee_name', this.form.name.trim());
        payload.append('email', this.form.email);
        if (this.form.department) {
          payload.append('department_id', this.form.department);
        }
        // Append address if provided
        if (this.form.address) {
          payload.append('address', this.form.address);
        }
        // Append photo file if selected
        if (this.form.photo) {
          payload.append('photo', this.form.photo);
        }

        // Append phone and position if provided
        if (this.form.phone) {
          payload.append('phone', this.form.phone);
        }
        if (this.form.position) {
          payload.append('position', this.form.position);
        }
        payload.append('salary', this.form.salary);
        payload.append('joining_date', this.form.joining_date);
        payload.append('status', this.form.status);


        if (this.isEditing) {
          await api.updateEmployee(this.id, payload);
          this.$router.push({ path: '/employees' });
        } else {
          await api.createEmployee(payload);
          this.$router.push({ path: '/employees' });
        }
      } catch (err) {
        this.errors = err.errors || {};
        this.serverError = Object.keys(err.errors || {}).length ? '' : err.message;
      } finally {
        this.submitting = false;
      }
    },
  },
  async mounted() {
    await this.fetchDepartments();
    if (this.isEditing) await this.fetchEmployee();
  },
};
</script>
