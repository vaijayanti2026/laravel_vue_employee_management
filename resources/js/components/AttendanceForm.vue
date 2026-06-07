<template>
  <div class="page">
    <!-- Header -->
    <div class="page-header">
      <div>
        <router-link to="/attendance" class="back-link">← Back to Attendance Logs</router-link>
        <h1 class="page-title">{{ isEditing ? 'Edit Attendance Record' : 'Mark Attendance' }}</h1>
        <p class="page-sub">
          {{ isEditing ? 'Update the details for this employee\'s attendance log.' : 'Create a new attendance log for an employee.' }}
        </p>
      </div>
    </div>

    <!-- Loading state -->
    <div v-if="loading" class="loading-wrap">
      <div class="spinner"></div>
      <p>Loading attendance data…</p>
    </div>

    <!-- Form container -->
    <div v-else class="form-card">
      <form @submit.prevent="submitForm" novalidate>
        <div class="form-grid">
          
          <!-- Employee Selection -->
          <div class="form-group">
            <label class="form-label">Employee <span class="required">*</span></label>
            <select
              v-model="form.employee_id"
              class="form-input"
              :class="{ 'input-error': errors.employee_id }"
              :disabled="isEditing"
              required
            >
              <option value="" disabled>Select employee</option>
              <option v-for="emp in employees" :key="emp.employee_id" :value="emp.employee_id">
                {{ emp.name }}
              </option>
            </select>
            <span v-if="errors.employee_id" class="error-msg">{{ errors.employee_id[0] }}</span>
          </div>

          <!-- Date Selector -->
          <div class="form-group">
            <label class="form-label">Date <span class="required">*</span></label>
            <input
              v-model="form.date"
              type="date"
              class="form-input"
              :class="{ 'input-error': errors.date }"
              :disabled="isEditing"
              required
            />
            <span v-if="errors.date" class="error-msg">{{ errors.date[0] }}</span>
          </div>

          <!-- Check-In Time -->
          <div class="form-group">
            <label class="form-label">Check‑In Time</label>
            <input
              v-model="form.check_in"
              type="time"
              step="1"
              class="form-input"
              :class="{ 'input-error': errors.check_in }"
            />
            <span v-if="errors.check_in" class="error-msg">{{ errors.check_in[0] }}</span>
          </div>

          <!-- Check-Out Time -->
          <div class="form-group">
            <label class="form-label">Check‑Out Time</label>
            <input
              v-model="form.check_out"
              type="time"
              step="1"
              class="form-input"
              :class="{ 'input-error': errors.check_out }"
            />
            <span v-if="errors.check_out" class="error-msg">{{ errors.check_out[0] }}</span>
          </div>

          <!-- Status -->
          <div class="form-group">
            <label class="form-label">Status <span class="required">*</span></label>
            <select
              v-model="form.status"
              class="form-input"
              :class="{ 'input-error': errors.status }"
              required
            >
              <option value="present">Present</option>
              <option value="absent">Absent</option>
              <option value="half_day">Half Day</option>
              <option value="late">Late</option>
            </select>
            <span v-if="errors.status" class="error-msg">{{ errors.status[0] }}</span>
          </div>

          <!-- Remarks -->
          <div class="form-group remarks-group">
            <label class="form-label">Remarks / Description</label>
            <textarea
              v-model="form.remarks"
              class="form-input form-textarea"
              :class="{ 'input-error': errors.remarks }"
              placeholder="e.g. On-site visit, delayed due to weather, etc."
              rows="3"
            ></textarea>
            <span v-if="errors.remarks" class="error-msg">{{ errors.remarks[0] }}</span>
          </div>

        </div>

        <!-- Server general error -->
        <div v-if="serverError" class="alert alert-error">
          {{ serverError }}
        </div>

        <!-- Action buttons -->
        <div class="form-actions">
          <router-link to="/attendance" class="btn btn-ghost">Cancel</router-link>
          <button type="submit" class="btn btn-primary" :disabled="submitting">
            <span v-if="submitting" class="btn-spinner"></span>
            {{ submitting ? 'Saving…' : (isEditing ? 'Update Attendance' : 'Save Attendance') }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';

export default {
  name: 'AttendanceForm',
  props: {
    id: { type: [String, Number], default: null },
  },
  data() {
    return {
      loading: false,
      submitting: false,
      serverError: '',
      errors: {},
      employees: [],
      form: {
        employee_id: '',
        date: new Date().toISOString().split('T')[0],
        check_in: '',
        check_out: '',
        status: 'present',
        remarks: '',
      },
    };
  },
  computed: {
    isEditing() {
      return !!this.id;
    },
  },
  methods: {
    async fetchEmployees() {
      try {
        const res = await api.getEmployeesForDropdown();
        this.employees = res.data;
      } catch (e) {
        console.error('Failed to load employees for dropdown', e);
        this.serverError = 'Failed to load employee directory.';
      }
    },
    async fetchAttendanceRecord() {
      this.loading = true;
      try {
        const res = await api.getAttendanceDetail(this.id);
        const record = res.data;
        this.form = {
          employee_id: record.employee_id,
          date: record.date,
          check_in: record.check_in ? record.check_in.slice(0, 8) : '', // Slice HH:MM:SS
          check_out: record.check_out ? record.check_out.slice(0, 8) : '',
          status: record.status,
          remarks: record.remarks || '',
        };
      } catch (err) {
        this.serverError = err.message || 'Failed to load attendance record details.';
      } finally {
        this.loading = false;
      }
    },
    async submitForm() {
      this.submitting = true;
      this.errors = {};
      this.serverError = '';

      // Frontend validation
      if (!this.form.employee_id) {
        this.errors.employee_id = ['Employee selection is required.'];
        this.submitting = false;
        return;
      }
      if (!this.form.date) {
        this.errors.date = ['Date is required.'];
        this.submitting = false;
        return;
      }

      try {
        // format values
        const payload = {
          employee_id: parseInt(this.form.employee_id),
          date: this.form.date,
          check_in: this.form.check_in || null,
          check_out: this.form.check_out || null,
          status: this.form.status,
          remarks: this.form.remarks || null,
        };

        if (this.isEditing) {
          await api.updateAttendance(this.id, payload);
          this.$router.push({ path: '/attendance', query: { updated: 'true' } });
        } else {
          await api.createAttendance(payload);
          this.$router.push({ path: '/attendance', query: { created: 'true' } });
        }
      } catch (err) {
        this.errors = err.errors || {};
        this.serverError = Object.keys(err.errors || {}).length ? '' : (err.message || 'An error occurred.');
      } finally {
        this.submitting = false;
      }
    },
  },
  async mounted() {
    await this.fetchEmployees();
    if (this.isEditing) {
      await this.fetchAttendanceRecord();
    }
  },
};
</script>

<style scoped>
.page {
  padding: 2rem;
  color: #fff;
}
.page-header {
  margin-bottom: 2rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
.back-link {
  color: rgba(255, 255, 255, 0.7);
  text-decoration: none;
  font-size: 0.9rem;
  display: inline-block;
  margin-bottom: 0.5rem;
  transition: color 0.2s;
}
.back-link:hover {
  color: #fff;
}
.page-title {
  font-size: 2rem;
  font-weight: 700;
  margin: 0;
}
.page-sub {
  color: rgba(255, 255, 255, 0.7);
  margin: 0.25rem 0 0 0;
}

.loading-wrap {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 3rem;
  background: rgba(255, 255, 255, 0.08);
  border-radius: 0.6rem;
  backdrop-filter: blur(8px);
}
.spinner {
  border: 4px solid rgba(255, 255, 255, 0.1);
  width: 36px;
  height: 36px;
  border-radius: 50%;
  border-left-color: #fff;
  animation: spin 1s linear infinite;
  margin-bottom: 1rem;
}
@keyframes spin {
  0% { transform: rotate(0deg); }
  100% { transform: rotate(360deg); }
}

.form-card {
  background: rgba(255, 255, 255, 0.08);
  backdrop-filter: blur(8px);
  padding: 2rem;
  border-radius: 0.6rem;
  border: 1px solid rgba(255, 255, 255, 0.1);
  max-width: 700px;
  margin: 0 auto;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 1.5rem;
}

@media (max-width: 600px) {
  .form-grid {
    grid-template-columns: 1fr;
  }
  .remarks-group {
    grid-column: span 1 !important;
  }
}

.form-group {
  display: flex;
  flex-direction: column;
}

.remarks-group {
  grid-column: span 2;
}

.form-label {
  font-size: 0.9rem;
  font-weight: 500;
  margin-bottom: 0.5rem;
  color: rgba(255, 255, 255, 0.9);
}

.required {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 0.6rem 0.8rem;
  border: 1px solid rgba(255, 255, 255, 0.2);
  border-radius: 0.4rem;
  background: rgba(0, 0, 0, 0.2);
  color: #fff;
  font-size: 0.95rem;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.form-input:focus {
  outline: none;
  border-color: #4a90e2;
  box-shadow: 0 0 0 3px rgba(74, 144, 226, 0.25);
}

.form-input:disabled {
  background: rgba(255, 255, 255, 0.05);
  color: rgba(255, 255, 255, 0.5);
  cursor: not-allowed;
  border-color: rgba(255, 255, 255, 0.1);
}

.form-textarea {
  resize: vertical;
}

.input-error {
  border-color: #ef4444 !important;
}

.error-msg {
  color: #ef4444;
  font-size: 0.8rem;
  margin-top: 0.25rem;
}

.alert {
  padding: 0.8rem 1rem;
  border-radius: 0.4rem;
  margin-top: 1.5rem;
  font-size: 0.9rem;
}

.alert-error {
  background: rgba(239, 68, 68, 0.15);
  border: 1px solid rgba(239, 68, 68, 0.3);
  color: #fca5a5;
}

.form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
  margin-top: 2rem;
  border-top: 1px solid rgba(255, 255, 255, 0.1);
  padding-top: 1.5rem;
}

.btn {
  padding: 0.6rem 1.2rem;
  border-radius: 0.4rem;
  font-size: 0.95rem;
  font-weight: 500;
  cursor: pointer;
  border: none;
  transition: background-color 0.2s, color 0.2s;
  display: inline-flex;
  align-items: center;
  justify-content: center;
}

.btn-primary {
  background: #4a90e2;
  color: #fff;
}

.btn-primary:hover:not(:disabled) {
  background: #357abd;
}

.btn-primary:disabled {
  background: rgba(74, 144, 226, 0.5);
  cursor: not-allowed;
}

.btn-ghost {
  background: transparent;
  color: #fff;
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.btn-ghost:hover {
  background: rgba(255, 255, 255, 0.1);
}

.btn-spinner {
  border: 2px solid rgba(255, 255, 255, 0.2);
  width: 16px;
  height: 16px;
  border-radius: 50%;
  border-left-color: #fff;
  animation: spin 1s linear infinite;
  margin-right: 0.5rem;
}
</style>
