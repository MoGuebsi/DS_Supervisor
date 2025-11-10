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

        // Helper function for HTML escaping (needed for PHP error messages)
        function htmlspecialchars(str) {
            let div = document.createElement('div');
            div.appendChild(document.createTextNode(str));
            return div.innerHTML;
        }

        const particlesContainer = document.getElementById('particles');
        const cursorParticlesContainer = document.getElementById('cursorParticlesContainer');
        const cursorLight = document.getElementById('cursorLight');
        const navbar = document.getElementById('navbar');
        const registrationForm = document.getElementById('registrationForm');

        const themeToggle = document.getElementById('themeToggle');
        const sunIcon = document.getElementById('sun-icon');
        const moonIcon = document.getElementById('moon-icon');
        const body = document.body;
        const navLinks = document.getElementById('navLinks');
        const translationToggle = document.getElementById('translationToggle');

        // Define translations
        const translations = {
            en: {
                'home-link': 'Home',
                'features-link': 'Features',
                'signin-link': 'Sign In',
                'get-started-button': 'Get Started',
                'register-heading': 'Register as Supervisor',
                'id-label': 'ID',
                'name-label': 'Full Name',
                'password-label': 'Password',
                'confirm-password-label': 'Confirm Password',
                'already-have-account': 'Already have an account?',
                'register-button': 'Register',
                'id-validation-error': 'ID must be exactly 10 digits.',
                'name-validation-error': 'Full Name is required and must be at least 3 characters long.',
                'password-length-error': 'Password is required and must be at least 6 characters long.',
                'password-match-error': 'Passwords do not match.',
                'password-complexity-error': 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
                'id-already-registered-error': 'This ID is already registered.'
            },
            fr: {
                'home-link': 'Accueil',
                'features-link': 'Fonctionnalités',
                'signin-link': 'Se Connecter',
                'get-started-button': 'Commencer',
                'register-heading': 'S\'inscrire en tant que Superviseur',
                'id-label': 'ID',
                'name-label': 'Nom Complet',
                'password-label': 'Mot de Passe',
                'confirm-password-label': 'Confirmer le Mot de Passe',
                'already-have-account': 'Vous avez déjà un compte ?',
                'register-button': 'S\'inscrire',
                'id-validation-error': 'L\'ID doit contenir exactement 10 chiffres.',
                'name-validation-error': 'Le nom complet est requis et doit contenir au moins 3 caractères.',
                'password-length-error': 'Le mot de passe est requis et doit contenir au moins 6 caractères.',
                'password-match-error': 'Les mots de passe ne correspondent pas.',
                'password-complexity-error': 'Le mot de passe doit contenir au moins une majuscule, une minuscule, un chiffre et un caractère spécial.',
                'id-already-registered-error': 'Cet ID est déjà enregistré.'
            }
        };

        // Function to apply translations
        function translatePage(lang) {
            document.documentElement.lang = lang; // Update HTML lang attribute
            document.querySelectorAll('[data-translate]').forEach(element => {
                const key = element.dataset.translate;
                if (translations[lang] && translations[lang][key]) {
                    if (element.tagName === 'INPUT' && element.type === 'submit') {
                        element.value = translations[lang][key];
                    } else {
                        // For anchor tags, update textContent of the anchor directly
                        element.textContent = translations[lang][key];
                    }
                }
            });
            // Update specific error messages if they are displayed
            const messageBox = document.querySelector('.message-box');
            if (messageBox) {
                const currentError = messageBox.textContent.trim();
                // Use htmlspecialchars to compare the raw PHP error message
                if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['id-validation-error'])) {
                    messageBox.textContent = translations[lang]['id-validation-error'];
                } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['name-validation-error'])) {
                    messageBox.textContent = translations[lang]['name-validation-error'];
                } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['password-length-error'])) {
                    messageBox.textContent = translations[lang]['password-length-error'];
                } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['password-match-error'])) {
                    messageBox.textContent = translations[lang]['password-match-error'];
                } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['password-complexity-error'])) {
                    messageBox.textContent = translations[lang]['password-complexity-error'];
                } else if (htmlspecialchars(currentError) === htmlspecialchars(translations['en']['id-already-registered-error'])) {
                    messageBox.textContent = translations[lang]['id-already-registered-error'];
                }
            }
            // Update the lang-toggle button text, preserving the image
            const langText = lang === 'en' ? 'FR' : 'EN';
            const imgElement = translationToggle.querySelector('.translation-icon');
            translationToggle.innerHTML = ''; // Clear current content
            if (imgElement) {
                translationToggle.appendChild(imgElement); // Re-add the image
            }
            translationToggle.appendChild(document.createTextNode(langText)); // Add the text node
        }

        // Initialize language from localStorage or default to English
        let currentLanguage = localStorage.getItem('language') || 'en';
        translatePage(currentLanguage);

        // Toggle language on button click
        translationToggle.addEventListener('click', () => {
            currentLanguage = currentLanguage === 'en' ? 'fr' : 'en';
            localStorage.setItem('language', currentLanguage);
            translatePage(currentLanguage);
        });

        function applyTheme(isLight) {
            if (isLight) {
                body.classList.add('light-mode');
                navbar.classList.add('light-mode');
                if (navLinks) navLinks.classList.add('light-mode');
                document.querySelector('.form-card')?.classList.add('light-mode');
                document.querySelectorAll('input[type="number"], input[type="password"], input[type="text"]').forEach(input => input.classList.add('light-mode'));


                sunIcon.classList.remove('active-icon');
                moonIcon.classList.add('active-icon'); // Corrected: moon icon should be active in light mode
                localStorage.setItem('theme', 'light');
            } else {
                body.classList.remove('light-mode');
                navbar.classList.remove('light-mode');
                if (navLinks) navLinks.classList.remove('light-mode'); // Corrected: remove light-mode from navLinks
                document.querySelector('.form-card')?.classList.remove('light-mode');
                document.querySelectorAll('input[type="number"], input[type="password"], input[type="text"]').forEach(input => input.classList.remove('light-mode'));

                sunIcon.classList.add('active-icon'); // Corrected: sun icon should be active in dark mode
                moonIcon.classList.remove('active-icon');
                localStorage.setItem('theme', 'dark');
            }
        }

        const savedTheme = localStorage.getItem('theme');
        if (savedTheme === 'light') {
            applyTheme(true);
        } else {
            applyTheme(false);
        }

        themeToggle.addEventListener('click', () => {
            applyTheme(!body.classList.contains('light-mode'));
        });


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


        registrationForm.addEventListener('submit', function(e) {
            const ID = document.getElementById("ID");
            const name = document.getElementById("name");
            const password = document.getElementById("password");
            const confirmPassword = document.getElementById("confirm_password");

            if (ID.value.length !== 10 || !/^\d{10}$/.test(ID.value)) {
                e.preventDefault();
                displayMessage(translations[currentLanguage]['id-validation-error'], 'error');
                ID.focus();
                return false;
            }

            if (name.value.trim().length < 3) {
                e.preventDefault();
                displayMessage(translations[currentLanguage]['name-validation-error'], 'error');
                name.focus();
                return false;
            }

            const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[!@#$%^&*()\-_=+{};:,<.>]).{6,}$/;
            if (password.value.length < 6 || !passwordRegex.test(password.value)) {
                e.preventDefault();
                displayMessage(translations[currentLanguage]['password-complexity-error'], 'error');
                password.focus();
                return false;
            }

            if (password.value !== confirmPassword.value) {
                e.preventDefault();
                displayMessage(translations[currentLanguage]['password-match-error'], 'error');
                confirmPassword.focus();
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
