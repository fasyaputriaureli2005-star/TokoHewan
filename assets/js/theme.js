/**
 * Theme Toggle System
 * Mengelola dark mode dan white mode dengan localStorage
 */

class ThemeManager {
  constructor() {
    this.THEME_KEY = 'themeMode';
    this.DARK_CLASS = 'dark-mode';
    this.LIGHT_MODE = 'light';
    this.DARK_MODE = 'dark';
    
    this.init();
  }

  /**
   * Inisialisasi theme manager
   */
  init() {
    // Cek preference yang disimpan atau gunakan system preference
    const savedTheme = this.getSavedTheme();
    const prefersDark = this.prefersDarkMode();
    
    const theme = savedTheme || (prefersDark ? this.DARK_MODE : this.LIGHT_MODE);
    this.setTheme(theme);
    
    // Setup event listener untuk button toggle
    this.setupToggleButtons();
  }

  /**
   * Dapatkan theme yang disimpan dari localStorage
   */
  getSavedTheme() {
    return localStorage.getItem(this.THEME_KEY);
  }

  /**
   * Cek apakah system prefer dark mode
   */
  prefersDarkMode() {
    return window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
  }

  /**
   * Set theme ke light atau dark
   */
  setTheme(theme) {
    const html = document.documentElement;
    
    if (theme === this.DARK_MODE) {
      html.classList.add(this.DARK_CLASS);
    } else {
      html.classList.remove(this.DARK_CLASS);
    }
    
    // Simpan preference ke localStorage
    localStorage.setItem(this.THEME_KEY, theme);
    
    // Update icon dan text pada button
    this.updateThemeButton();
    
    // Dispatch event untuk component lain
    window.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme } }));
  }

  /**
   * Toggle antara light dan dark mode
   */
  toggle() {
    const currentTheme = this.getSavedTheme() || (this.prefersDarkMode() ? this.DARK_MODE : this.LIGHT_MODE);
    const newTheme = currentTheme === this.DARK_MODE ? this.LIGHT_MODE : this.DARK_MODE;
    this.setTheme(newTheme);
  }

  /**
   * Dapatkan theme saat ini
   */
  getCurrentTheme() {
    return this.getSavedTheme() || (this.prefersDarkMode() ? this.DARK_MODE : this.LIGHT_MODE);
  }

  /**
   * Update button tema dengan icon dan text yang sesuai
   */
  updateThemeButton() {
    const buttons = document.querySelectorAll('[data-theme-toggle]');
    const currentTheme = this.getCurrentTheme();
    
    buttons.forEach(button => {
      if (currentTheme === this.DARK_MODE) {
        button.innerHTML = '<i class="fas fa-sun"></i>';
        button.setAttribute('title', 'Switch to Light Mode');
        button.setAttribute('aria-label', 'Switch to Light Mode');
      } else {
        button.innerHTML = '<i class="fas fa-moon"></i>';
        button.setAttribute('title', 'Switch to Dark Mode');
        button.setAttribute('aria-label', 'Switch to Dark Mode');
      }
    });
  }

  /**
   * Setup event listener untuk button toggle
   */
  setupToggleButtons() {
    const buttons = document.querySelectorAll('[data-theme-toggle]');
    buttons.forEach(button => {
      button.addEventListener('click', () => this.toggle());
    });
  }
}

// Initialize theme manager ketika DOM sudah siap
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => {
    new ThemeManager();
  });
} else {
  new ThemeManager();
}
