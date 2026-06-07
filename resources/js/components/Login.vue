<template>
  <div class="login-wrap">
    <div class="login-card">
      <div class="login-header">
        <div class="login-logo">👥</div>
        <h1 class="login-title">EmpManager</h1>
        <p class="login-sub">Sign in to your account</p>
      </div>

      <transition name="fade">
        <div v-if="error" class="alert alert-error">
          {{ error }}
          <button class="alert-close" @click="error = null">×</button>
        </div>
      </transition>

      <form @submit.prevent="handleLogin" class="login-form">
        <div class="form-group">
          <label class="form-label">Email Address</label>
          <input
            v-model="form.email"
            type="email"
            class="form-input"
            :class="{ 'input-error': errors.email }"
            placeholder="admin@example.com"
            autocomplete="email"
            required
          />
          <span v-if="errors.email" class="error-msg">{{ errors.email[0] }}</span>
        </div>

        <div class="form-group">
          <label class="form-label">Password</label>
          <div class="input-group">
            <input
              v-model="form.password"
              :type="showPass ? 'text' : 'password'"
              class="form-input"
              :class="{ 'input-error': errors.password }"
              placeholder="••••••••"
              autocomplete="current-password"
              required
            />
            <button type="button" class="input-toggle" @click="showPass = !showPass">
              {{ showPass ? '🙈' : '👁️' }}
            </button>
          </div>
          <span v-if="errors.password" class="error-msg">{{ errors.password[0] }}</span>
        </div>

        <button type="submit" class="btn btn-primary btn-full" :disabled="loading">
          <span v-if="loading" class="btn-spinner"></span>
          {{ loading ? 'Signing in…' : 'Sign In' }}
        </button>
      </form>

      <div class="demo-creds">
        <p class="demo-title">Demo Credentials</p>
        <div class="demo-grid">
          <button class="demo-pill" @click="fillCreds('admin@example.com')">Admin</button>
          <button class="demo-pill" @click="fillCreds('hr@example.com')">HR</button>
          <button class="demo-pill" @click="fillCreds('manager@example.com')">Manager</button>
          <button class="demo-pill" @click="fillCreds('employee@example.com')">Employee</button>
        </div>
        <p class="demo-note">All passwords: <code>password</code></p>
      </div>
    </div>
  </div>
</template>

<script>
import api from '../services/api.js';

export default {
  name: 'Login',
  data() {
    return {
      form: { email: '', password: '' },
      loading: false,
      error: null,
      errors: {},
      showPass: false,
    };
  },
  methods: {
    fillCreds(email) {
      this.form.email = email;
      this.form.password = 'password';
    },
    async handleLogin() {
      this.loading = true;
      this.error = null;
      this.errors = {};
      try {
        const res = await api.login(this.form);
        // Store token and user
        localStorage.setItem('auth_token', res.data.access_token);
        localStorage.setItem('auth_user', JSON.stringify(res.data.user));
        this.$router.push({ name: 'dashboard' });
      } catch (err) {
        this.error = err.message;
        this.errors = err.errors || {};
      } finally {
        this.loading = false;
      }
    },
  },
};
</script>
