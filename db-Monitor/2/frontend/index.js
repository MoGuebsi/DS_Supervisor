// Helper functions
function displayMessage(message, type) {
    let messageBox = document.getElementById('customMessageBox');
    if (!messageBox) {
        messageBox = document.createElement('div');
        messageBox.id = 'customMessageBox';
        messageBox.classList.add('custom-message-box');
        document.body.appendChild(messageBox);
    }

    messageBox.innerHTML = `<span class="icon">${type === 'success' ? '&#10003;' : '&#x2716;'}</span> ${message}`;
    messageBox.className = `custom-message-box ${type}`;
    messageBox.classList.add('show');

    setTimeout(() => {
        messageBox.classList.remove('show');
    }, 3000);
}

function htmlspecialchars(str) {
    let div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}

// DOM elements
const particlesContainer = document.getElementById('particles');
const cursorParticlesContainer = document.getElementById('cursorParticlesContainer');
const cursorLight = document.getElementById('cursorLight');
const preview = document.getElementById('dashboardPreview');
const loginOverlay = document.getElementById('loginOverlay');
const swipeIndicator = document.getElementById('swipeIndicator');
const loginForm = document.getElementById('loginForm');
const navbar = document.getElementById('navbar');
const signInLink = document.getElementById('signInLink');
const passwordInput = document.getElementById('password');
const featuresSection = document.getElementById('features-section');

const themeToggle = document.getElementById('themeToggle');
const sunIcon = document.getElementById('sun-icon');
const moonIcon = document.getElementById('moon-icon');
const body = document.body;
const navLinks = document.getElementById('navLinks');
const translationToggle = document.getElementById('translationToggle');

// Translations
const translations = {
    en: {
        'home-link': 'Home',
        'features-link': 'Features',
        'signin-link': 'Sign In',
        'get-started-button': 'Get Started',
        'hero-heading': 'Real-Time System Monitoring',
        'hero-paragraph': 'Access critical infrastructure metrics with secure supervisor authentication for unparalleled oversight.',
        'features-heading': 'Key Features',
        'feature1-heading': 'Real-Time Data Collection',
        'feature1-paragraph': 'Collect sensor data via SNMP in real-time for immediate insights into your infrastructure.',
        'feature2-heading': 'Automated Threshold Alerts',
        'feature2-paragraph': 'Receive instant email notifications when predefined thresholds are breached, ensuring timely response.',
        'feature3-heading': 'Secure Data Storage',
        'feature3-paragraph': 'All sensor data is securely logged into an SQLite database for historical analysis and reporting.',
        'feature4-heading': 'Live Web Dashboard',
        'feature4-paragraph': 'Visualize your critical infrastructure metrics through an intuitive, live web-based monitoring interface.',
        'feature5-heading': 'Robust Security',
        'feature5-paragraph': 'Utilizes SNMPv3 for secure authentication and encryption, safeguarding your monitoring system.',
        'feature6-heading': 'Predictive Maintenance Ready',
        'feature6-paragraph': 'Designed with future integration of AI for advanced time-series based failure prediction.',
        'login-heading': 'Supervisor Login',
        'id-label': 'ID',
        'password-label': 'Password',
        'signin-button': 'Sign In',
        'id-validation-error': 'ID must be exactly 10 digits.',
        'password-required-error': 'Password is required.',
        'invalid-credentials-error': 'Invalid ID or password.'
    },
    fr: {
        'home-link': 'Accueil',
        'features-link': 'Fonctionnalités',
        'signin-link': 'Se Connecter',
        'get-started-button': 'Commencer',
        'hero-heading': 'Surveillance des Systèmes en Temps Réel',
        'hero-paragraph': 'Accédez aux métriques d\'infrastructure critiques avec une authentification sécurisée du superviseur pour une surveillance inégalée.',
        'features-heading': 'Fonctionnalités Clés',
        'feature1-heading': 'Collecte de Données en Temps Réel',
        'feature1-paragraph': 'Collectez les données des capteurs via SNMP en temps réel pour des informations immédiates sur votre infrastructure.',
        'feature2-heading': 'Alertes de Seuil Automatisées',
        'feature2-paragraph': 'Recevez des notifications instantanées par e-mail lorsque les seuils prédéfinis sont dépassés, assurant une réponse rapide.',
        'feature3-heading': 'Stockage Sécurisé des Données',
        'feature3-paragraph': 'Toutes les données des capteurs sont enregistrées en toute sécurité dans une base de données SQLite pour l\'analyse historique et les rapports.',
        'feature4-heading': 'Tableau de Bord Web en Direct',
        'feature4-paragraph': 'Visualisez vos métriques d\'infrastructure critiques via une interface de surveillance web intuitive et en direct.',
        'feature5-heading': 'Sécurité Robuste',
        'feature5-paragraph': 'Utilise SNMPv3 pour une authentification et un cryptage sécurisés, protégeant votre système de surveillance.',
        'feature6-heading': 'Prêt pour la Maintenance Prédictive',
        'feature6-paragraph': 'Conçu avec l\'intégration future de l\'IA pour une prédiction avancée des pannes basée sur les séries temporelles.',
        'login-heading': 'Connexion Superviseur',
        'id-label': 'ID',
        'password-label': 'Mot de Passe',
        'signin-button': 'Se Connecter',
        'id-validation-error': 'L\'ID doit contenir exactement 10 chiffres.',
        'password-required-error': 'Le mot de passe est requis.',
        'invalid-credentials-error': 'ID ou mot de passe invalide.'
    }
};

// Language functions
function translatePage(lang) {
    document.documentElement.lang = lang;
    document.querySelectorAll('[data-translate]').forEach(element => {
        const key = element.dataset.translate;
        if (translations[lang] && translations[lang][key]) {
            if (element.tagName === 'INPUT' && element.type === 'submit') {
                element.value = translations[lang][key];
            } else {
                element.textContent = translations[lang][key];
            }
        }
    });
    const loginErrorMessage = document.querySelector('.login-error-message');
    if (loginErrorMessage) {
        const currentError = loginErrorMessage.textContent.trim();
        if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['id-validation-error'])) {
            loginErrorMessage.textContent = translations[lang]['id-validation-error'];
        } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['password-required-error'])) {
            loginErrorMessage.textContent = translations[lang]['password-required-error'];
        } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['invalid-credentials-error'])) {
            loginErrorMessage.textContent = translations[lang]['invalid-credentials-error'];
        }
    }
}

function updateTranslationToggleText() {
    const translationToggle = document.getElementById('translationToggle');
    if (translationToggle) {
        const langText = currentLanguage === 'en' ? 'FR' : 'EN';
        const imgElement = translationToggle.querySelector('.translation-icon');
        translationToggle.innerHTML = '';
        if (imgElement) {
            translationToggle.appendChild(imgElement);
        }
        translationToggle.appendChild(document.createTextNode(langText));
    }
}

// Initialize language
let currentLanguage = localStorage.getItem('language') || 'en';
translatePage(currentLanguage);
updateTranslationToggleText();

// Theme functions
function applyTheme(isLight) {
    if (isLight) {
        body.classList.add('light-mode');
        navbar.classList.add('light-mode');
        if (navLinks) navLinks.classList.add('light-mode');
        document.querySelector('.login-card')?.classList.add('light-mode');
        document.querySelectorAll('input[type="number"], input[type="password"]').forEach(input => input.classList.add('light-mode'));

        sunIcon.classList.remove('active-icon');
        moonIcon.classList.add('active-icon');
        localStorage.setItem('theme', 'light');
    } else {
        body.classList.remove('light-mode');
        navbar.classList.remove('light-mode');
        if (navLinks) navLinks.classList.remove('light-mode');
        document.querySelector('.login-card')?.classList.remove('light-mode');
        document.querySelectorAll('input[type="number"], input[type="password"]').forEach(input => input.classList.remove('light-mode'));

        sunIcon.classList.add('active-icon');
        moonIcon.classList.remove('active-icon');
        localStorage.setItem('theme', 'dark');
    }
}

// Initialize theme
const savedTheme = localStorage.getItem('theme');
if (savedTheme === 'light') {
    applyTheme(true);
} else {
    applyTheme(false);
}

// Event listeners
themeToggle.addEventListener('click', () => {
    applyTheme(!body.classList.contains('light-mode'));
});

translationToggle.addEventListener('click', () => {
    currentLanguage = currentLanguage === 'en' ? 'fr' : 'en';
    localStorage.setItem('language', currentLanguage);
    translatePage(currentLanguage);
    updateTranslationToggleText();
});

// Particle effects
function createParticle() {
    const particle = document.createElement('div');
    particle.classList.add('particle');
    particle.style.left = `${Math.random() * 100}%`;
    particle.style.top = `${Math.random() * 100}%`;
    particle.style.animationDuration = `${15 + Math.random() * 10}s`;
    particle.style.animationDelay = `${Math.random() * 5}s`;
    particle.style.width = `${1 + Math.random() * 2}px`;
    particle.style.height = particle.style.width;
    particlesContainer.appendChild(particle);
    particle.addEventListener('animationend', () => particle.remove());
}

for (let i = 0; i < 100; i++) {
    createParticle();
}
setInterval(createParticle, 500);

function createShootingStar() {
    const star = document.createElement('div');
    star.classList.add('shooting-star');
    star.style.left = `${Math.random() * 100}vw`;
    star.style.top = `${Math.random() * 50}vh`;
    star.style.animationDuration = `${1.5 + Math.random() * 2}s`;
    star.style.animationDelay = `${Math.random() * 10}s`;
    document.body.appendChild(star);
    star.addEventListener('animationend', () => star.remove());
}

for (let i = 0; i < 5; i++) {
    setTimeout(createShootingStar, i * 1000);
}
setInterval(createShootingStar, 5000);

// Cursor effects
let mouseX = 0, mouseY = 0;
let cursorLightVisible = false;
let cursorLightTimeout;

document.addEventListener('mousemove', (e) => {
    mouseX = e.clientX;
    mouseY = e.clientY;
    cursorLight.style.left = `${mouseX}px`;
    cursorLight.style.top = `${mouseY}px`;
    if (!cursorLightVisible) {
        cursorLight.style.opacity = '1';
        cursorLightVisible = true;
    }
    clearTimeout(cursorLightTimeout);
    cursorLightTimeout = setTimeout(() => {
        cursorLight.style.opacity = '0';
        cursorLightVisible = false;
    }, 800);
});

document.addEventListener('mouseleave', () => {
    clearTimeout(cursorLightTimeout);
    cursorLight.style.opacity = '0';
    cursorLightVisible = false;
});

// Cursor particles
const activeCursorParticles = [];
const MAX_CURSOR_PARTICLES = 40;
const PARTICLE_SPEED_ACCELERATION = 0.05;
const PARTICLE_LIFESPAN = 3000;

function createCursorParticle() {
    if (activeCursorParticles.length >= MAX_CURSOR_PARTICLES) return;
    const particle = document.createElement('div');
    particle.classList.add('cursor-particle');
    let spawnX, spawnY;
    const edge = Math.floor(Math.random() * 4);
    const buffer = 50;

    if (edge === 0) { spawnX = Math.random() * window.innerWidth; spawnY = -buffer; }
    else if (edge === 1) { spawnX = window.innerWidth + buffer; spawnY = Math.random() * window.innerHeight; }
    else if (edge === 2) { spawnX = Math.random() * window.innerWidth; spawnY = window.innerHeight + buffer; }
    else { spawnX = -buffer; spawnY = Math.random() * window.innerHeight; }

    particle.style.left = `${spawnX}px`;
    particle.style.top = `${spawnY}px`;
    particle.x = spawnX;
    particle.y = spawnY;
    particle.vx = (Math.random() - 0.5) * 2;
    particle.vy = (Math.random() - 0.5) * 2;
    particle.birthTime = Date.now();
    cursorParticlesContainer.appendChild(particle);
    activeCursorParticles.push(particle);
    setTimeout(() => { particle.style.opacity = '1'; }, 10);
}

setInterval(createCursorParticle, 100);

function animateCursorParticles() {
    const now = Date.now();
    for (let i = activeCursorParticles.length - 1; i >= 0; i--) {
        const particle = activeCursorParticles[i];
        if (now - particle.birthTime > PARTICLE_LIFESPAN ||
            particle.x < -100 || particle.x > window.innerWidth + 100 ||
            particle.y < -100 || particle.y > window.innerHeight + 100) {
            particle.remove();
            activeCursorParticles.splice(i, 1);
            continue;
        }
        const dx = mouseX - particle.x;
        const dy = mouseY - particle.y;
        const distance = Math.sqrt(dx * dx + dy * dy);
        if (distance > 10) {
            particle.vx += (dx / distance) * PARTICLE_SPEED_ACCELERATION;
            particle.vy += (dy / distance) * PARTICLE_SPEED_ACCELERATION;
        }
        particle.vx *= 0.98;
        particle.vy *= 0.98;
        particle.x += particle.vx;
        particle.y += particle.vy;
        particle.style.left = `${particle.x}px`;
        particle.style.top = `${particle.y}px`;
        if (distance < 50) {
            particle.style.opacity = `${distance / 50}`;
        } else {
            particle.style.opacity = '1';
        }
    }
    requestAnimationFrame(animateCursorParticles);
}
requestAnimationFrame(animateCursorParticles);

// Login functions
function showLogin() {
    loginOverlay.style.display = 'flex';
    loginOverlay.scrollIntoView({ behavior: 'smooth', block: 'start' });
    passwordInput.focus();
}

function hideLogin() {
    loginOverlay.style.display = 'none';
}

// UI event listeners
swipeIndicator.addEventListener('click', () => {
    featuresSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
});

signInLink.addEventListener('click', (e) => {
    e.preventDefault();
    showLogin();
});

loginOverlay.addEventListener('click', (e) => {
    if (e.target === loginOverlay) {
        hideLogin();
    }
});

loginForm.addEventListener('submit', function(e) {
    const ID = document.getElementById("ID");
    const password = document.getElementById("password");
    
    if (ID.value.length !== 10 || !/^\d{10}$/.test(ID.value)) {
        e.preventDefault();
        displayMessage(translations[currentLanguage]['id-validation-error'], 'error');
        ID.focus();
        return false;
    }
    
    if (password.value.trim() === "") {
        e.preventDefault();
        displayMessage(translations[currentLanguage]['password-required-error'], 'error');
        password.focus();
        return false;
    }
    
    return true;
});

window.addEventListener('scroll', () => {
    if (window.scrollY > 50) {
        navbar.classList.add('scrolled');
    } else {
        navbar.classList.remove('scrolled');
    }
});

// Make functions available globally for PHP error handling
window.showLogin = showLogin;
window.displayMessage = displayMessage;
window.translations = translations;
window.currentLanguage = currentLanguage;