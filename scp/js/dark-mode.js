/**
 * Dark Mode Toggle for OSTicket
 * Handles theme switching and persistence
 */

class DarkModeManager {
    constructor() {
        this.theme = localStorage.getItem('osticket-theme') || 'light';
        this.init();
    }

    init() {
        // Apply saved theme on page load
        this.applyTheme(this.theme);
        
        // Add toggle button to header
        this.addToggleButton();
        
        // Listen for system theme changes
        this.listenForSystemTheme();
    }

    applyTheme(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        this.theme = theme;
        localStorage.setItem('osticket-theme', theme);
        
        // Update meta theme-color for mobile browsers
        this.updateMetaThemeColor(theme);
        
        // Trigger custom event for other scripts
        document.dispatchEvent(new CustomEvent('themeChanged', { detail: { theme } }));
    }

    toggleTheme() {
        const newTheme = this.theme === 'light' ? 'dark' : 'light';
        this.applyTheme(newTheme);
        
        // Update toggle button text and icon
        this.updateToggleButton(newTheme);
        
        // Add animation effect
        this.addThemeTransitionEffect();
    }

    addToggleButton() {
        // Find the nav-links container in the header
        let navLinks = document.querySelector('.nav-links');
        
        // Si pas trouvé, essayer plusieurs fois avec un délai
        if (!navLinks) {
            setTimeout(() => {
                navLinks = document.querySelector('.nav-links');
                if (navLinks) {
                    this.createAndInsertButton(navLinks);
                }
            }, 100);
            
            setTimeout(() => {
                navLinks = document.querySelector('.nav-links');
                if (navLinks) {
                    this.createAndInsertButton(navLinks);
                }
            }, 500);
            
            setTimeout(() => {
                navLinks = document.querySelector('.nav-links');
                if (navLinks) {
                    this.createAndInsertButton(navLinks);
                }
            }, 1000);
            
            return;
        }
        
        this.createAndInsertButton(navLinks);
    }
    
    createAndInsertButton(navLinks) {
        // Vérifier si le bouton existe déjà
        if (navLinks.querySelector('.dark-mode-toggle')) {
            return;
        }

        // Create toggle button
        const toggleButton = document.createElement('button');
        toggleButton.className = 'dark-mode-toggle';
        toggleButton.setAttribute('type', 'button');
        toggleButton.setAttribute('aria-label', 'Toggle dark mode');
        toggleButton.innerHTML = this.getToggleButtonHTML(this.theme);
        
        // Add click event
        toggleButton.addEventListener('click', () => {
            this.toggleTheme();
        });

        // Insert before the logout button
        const logoutButton = navLinks.querySelector('a[href="logout.php"]');
        if (logoutButton) {
            navLinks.insertBefore(toggleButton, logoutButton);
        } else {
            navLinks.appendChild(toggleButton);
        }
    }

    updateToggleButton(theme) {
        const toggleButton = document.querySelector('.dark-mode-toggle');
        if (toggleButton) {
            toggleButton.innerHTML = this.getToggleButtonHTML(theme);
        }
    }

    getToggleButtonHTML(theme) {
        if (theme === 'dark') {
            return `
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="5"></circle>
                    <line x1="12" y1="1" x2="12" y2="3"></line>
                    <line x1="12" y1="21" x2="12" y2="23"></line>
                    <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line>
                    <line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line>
                    <line x1="1" y1="12" x2="3" y2="12"></line>
                    <line x1="21" y1="12" x2="23" y2="12"></line>
                    <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line>
                    <line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line>
                </svg>
                <span>Light Mode</span>
            `;
        } else {
            return `
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path>
                </svg>
                <span>Dark Mode</span>
            `;
        }
    }

    updateMetaThemeColor(theme) {
        let metaThemeColor = document.querySelector('meta[name="theme-color"]');
        if (!metaThemeColor) {
            metaThemeColor = document.createElement('meta');
            metaThemeColor.setAttribute('name', 'theme-color');
            document.head.appendChild(metaThemeColor);
        }
        
        metaThemeColor.setAttribute('content', theme === 'dark' ? '#0f172a' : '#ffffff');
    }

    addThemeTransitionEffect() {
        // Add a subtle flash effect during theme transition
        const flash = document.createElement('div');
        flash.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: ${this.theme === 'dark' ? '#0f172a' : '#ffffff'};
            opacity: 0;
            pointer-events: none;
            z-index: 9999;
            transition: opacity 0.3s ease;
        `;
        
        document.body.appendChild(flash);
        
        // Trigger flash effect
        setTimeout(() => {
            flash.style.opacity = '0.1';
            setTimeout(() => {
                flash.style.opacity = '0';
                setTimeout(() => {
                    document.body.removeChild(flash);
                }, 300);
            }, 100);
        }, 10);
    }

    listenForSystemTheme() {
        // Check if user prefers dark mode
        const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)');
        
        const handleSystemThemeChange = (e) => {
            // Only auto-switch if user hasn't manually set a preference
            if (!localStorage.getItem('osticket-theme')) {
                const newTheme = e.matches ? 'dark' : 'light';
                this.applyTheme(newTheme);
                this.updateToggleButton(newTheme);
            }
        };

        // Listen for system theme changes
        if (mediaQuery.addEventListener) {
            mediaQuery.addEventListener('change', handleSystemThemeChange);
        } else {
            // Fallback for older browsers
            mediaQuery.addListener(handleSystemThemeChange);
        }

        // Set initial theme based on system preference if no saved preference
        if (!localStorage.getItem('osticket-theme')) {
            const systemTheme = mediaQuery.matches ? 'dark' : 'light';
            this.applyTheme(systemTheme);
            this.updateToggleButton(systemTheme);
        }
    }

    // Public method to get current theme
    getCurrentTheme() {
        return this.theme;
    }

    // Public method to set theme programmatically
    setTheme(theme) {
        if (['light', 'dark'].includes(theme)) {
            this.applyTheme(theme);
            this.updateToggleButton(theme);
        }
    }
}

// Initialize dark mode manager when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.darkModeManager = new DarkModeManager();
});

// Also initialize immediately if DOM is already loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.darkModeManager = new DarkModeManager();
    });
} else {
    window.darkModeManager = new DarkModeManager();
}

// Fallback: try again after a delay
setTimeout(() => {
    if (!window.darkModeManager) {
        window.darkModeManager = new DarkModeManager();
    }
}, 2000);

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = DarkModeManager;
} 