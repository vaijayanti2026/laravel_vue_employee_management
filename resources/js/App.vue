<template>
  <div id="root" class="app-wrapper">
    <!-- Navbar -->
    <nav class="navbar">
      <div class="nav-container">
        <div class="nav-brand">
          <span class="brand-icon">👥</span>
          <span class="brand-text">EmpManager</span>
        </div>
        <div class="nav-links">
          <router-link to="/" class="nav-link">Dashboard</router-link>
          <router-link to="/employees/create" class="nav-btn">
            + Add Employee
          </router-link>
        </div>
      </div>
    </nav>
<aside class="sidebar">
  <div class="sidebar-brand">
    <span class="brand-icon">👥</span>
    <span class="brand-text">EmpManager</span>
  </div>
  <nav class="sidebar-nav">
    <router-link to="/" class="sidebar-link">Dashboard</router-link>
    <router-link to="/employees/create" class="sidebar-link"> Add Employee</router-link>
    <router-link to="/employees" class="sidebar-link">Employees</router-link>
    <router-link to="/departments/create" class="sidebar-link">Add Departments</router-link>
    <router-link to="/departments" class="sidebar-link">Departments</router-link>
    <router-link to="/attendance" class="sidebar-link">Attendance</router-link>
    <router-link to="/attendance/create" class="sidebar-link">Add Attendance</router-link>
    <router-link to="/leaves/create" class="sidebar-link">Add Leaves</router-link>
    <router-link to="/leaves" class="sidebar-link">Leaves</router-link>
  </nav>
</aside>

    <!-- Page content -->
    <main class="main-content">
      <router-view />
    </main>
  </div>
</template>

<script>
export default {
  name: 'App',
};
</script>
<style scoped>
<style scoped>
/* Fixed Navbar */
.navbar {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  height: 60px;
  display: flex;
  align-items: center;
  background: rgba(255,255,255,0.12);
  backdrop-filter: blur(12px);
  padding: 0 1rem;
  z-index: 1000;
}

/* Adjust nav container */
.nav-container {
  width: 100%;
  display: flex;
  justify-content: space-between;
  align-items: center;
}

/* Navbar links */
.nav-links .nav-link,
.nav-links .nav-btn {
  margin-left: 1rem;
  color: #fff;
  text-decoration: none;
}
.nav-links .nav-btn {
  background: rgba(255,255,255,0.2);
  padding: 0.4rem 0.8rem;
  border-radius: 0.5rem;
}
.nav-links .nav-link:hover,
.nav-links .nav-btn:hover {
  background: rgba(255,255,255,0.3);
}

/* Fixed Sidebar */
.sidebar {
  position: fixed;
  top: 60px;
  left: 0;
  width: 220px;
  height: calc(100vh - 60px);
  background: rgba(0,0,0,0.2);
  backdrop-filter: blur(12px);
  color: #fff;
  display: flex;
  flex-direction: column;
  padding: 1rem;
  overflow-y: auto;
}

/* Main Content */
.main-content {
  margin-left: 220px;
  margin-top: 60px;
  padding: 1.5rem;
  min-height: calc(100vh - 60px);
  background: linear-gradient(135deg, #1e3c72, #2a5298);
  overflow-y: auto;
  animation: fadeIn 0.6s ease-out;
}

@keyframes fadeIn {
  from { opacity: 0; transform: translateY(10px); }
  to { opacity: 1; transform: none; }
}

/* Shared utilities */
.app-wrapper { display: block; }

/* Additional polish */
.nav-brand .brand-icon { font-size: 1.5rem; }
.nav-brand .brand-text { font-weight: 600; margin-left: 0.5rem; font-size: 1.2rem; }
.sidebar-brand { display: flex; align-items: center; margin-bottom: 2rem; }
.sidebar-brand .brand-icon { font-size: 1.8rem; }
.sidebar-brand .brand-text { font-weight: 600; margin-left: 0.5rem; font-size: 1.2rem; }
.sidebar-nav .sidebar-link {
  display: block;
  padding: 0.6rem 0;
  color: #fff;
  text-decoration: none;
}
.sidebar-nav .sidebar-link:hover {
  background: rgba(255,255,255,0.1);
  border-radius: 0.4rem;
}
</style>
