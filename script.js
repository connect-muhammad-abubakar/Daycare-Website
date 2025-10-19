
        // Initialize animations and interactions
        document.addEventListener('DOMContentLoaded', function() {
            // Navbar entrance animation
            const navbar = document.getElementById('navbar');
            setTimeout(() => {
                navbar.classList.add('is-loaded');
            }, 100);

            // Smooth scrolling for navigation links
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function (e) {
                    e.preventDefault();
                    const target = document.querySelector(this.getAttribute('href'));
                    if (target) {
                        target.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }
                });
            });

            // Intersection Observer for section animations
            const observerOptions = {
                root: null,
                rootMargin: '0px 0px -100px 0px',
                threshold: 0.1
            };

            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                    }
                });
            }, observerOptions);

            // Observe all sections
            document.querySelectorAll('.section').forEach(section => {
                observer.observe(section);
            });

            // Form handling
            const meetingForm = document.getElementById('meetingForm');
            const meetingSuccess = document.getElementById('meetingSuccess');

            meetingForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Simulate form submission
                setTimeout(() => {
                    meetingForm.style.display = 'none';
                    meetingSuccess.style.display = 'block';
                    
                    // Reset form after showing success message
                    setTimeout(() => {
                        meetingForm.style.display = 'grid';
                        meetingSuccess.style.display = 'none';
                        meetingForm.reset();
                    }, 5000);
                }, 500);
            });

            // Job form handling
            const jobForm = document.getElementById('jobForm');
            const jobSuccess = document.getElementById('jobSuccess');

            jobForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Simulate form submission
                setTimeout(() => {
                    jobForm.style.display = 'none';
                    jobSuccess.style.display = 'block';
                    
                    // Reset form after showing success message
                    setTimeout(() => {
                        jobForm.style.display = 'grid';
                        jobSuccess.style.display = 'none';
                        jobForm.reset();
                    }, 5000);
                }, 500);
            });

            // Add active navbar link highlighting
            const navLinks = document.querySelectorAll('.nav-links a');
            const sections = document.querySelectorAll('section[id], header[id]');

            function updateActiveNavLink() {
                let currentSection = '';
                const scrollPosition = window.scrollY + 100;

                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.offsetHeight;

                    if (scrollPosition >= sectionTop && scrollPosition < sectionTop + sectionHeight) {
                        currentSection = section.getAttribute('id');
                    }
                });

                navLinks.forEach(link => {
                    link.classList.remove('active');
                    if (link.getAttribute('href') === `#${currentSection}`) {
                        link.classList.add('active');
                    }
                });
            }

            // Add active link styles
            const style = document.createElement('style');
            style.textContent = `
                .nav-links a.active {
                    color: var(--color-primary);
                    position: relative;
                }
                .nav-links a.active::after {
                    content: '';
                    position: absolute;
                    bottom: -5px;
                    left: 0;
                    right: 0;
                    height: 2px;
                    background: var(--color-primary);
                    border-radius: 1px;
                }
            `;
            document.head.appendChild(style);

            // Update active nav link on scroll
            window.addEventListener('scroll', updateActiveNavLink);
            updateActiveNavLink(); // Initial call

            // Add parallax effect to hero section
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const heroImage = document.querySelector('.hero-image');
                if (heroImage) {
                    heroImage.style.transform = `translateY(${scrolled * 0.2}px)`;
                }
            });

            // Add click animations to buttons
            document.querySelectorAll('.btn-primary, .btn-secondary').forEach(button => {
                button.addEventListener('click', function(e) {
                    // Create ripple effect
                    const ripple = document.createElement('span');
                    const rect = this.getBoundingClientRect();
                    const size = Math.max(rect.width, rect.height);
                    const x = e.clientX - rect.left - size / 2;
                    const y = e.clientY - rect.top - size / 2;
                    
                    ripple.style.cssText = `
                        position: absolute;
                        border-radius: 50%;
                        background: rgba(255, 255, 255, 0.3);
                        transform: scale(0);
                        animation: ripple 0.6s linear;
                        left: ${x}px;
                        top: ${y}px;
                        width: ${size}px;
                        height: ${size}px;
                    `;
                    
                    this.appendChild(ripple);
                    
                    setTimeout(() => {
                        ripple.remove();
                    }, 600);
                });
            });

            // Add ripple animation
            const rippleStyle = document.createElement('style');
            rippleStyle.textContent = `
                @keyframes ripple {
                    to {
                        transform: scale(2);
                        opacity: 0;
                    }
                }
                .btn-primary, .btn-secondary {
                    position: relative;
                    overflow: hidden;
                }
            `;
            document.head.appendChild(rippleStyle);

            // Add typing effect to hero title
            const heroTitle = document.querySelector('.hero-text h1');
            if (heroTitle) {
                const originalText = heroTitle.textContent;
                heroTitle.textContent = '';
                
                let i = 0;
                const typeWriter = () => {
                    if (i < originalText.length) {
                        heroTitle.textContent += originalText.charAt(i);
                        i++;
                        setTimeout(typeWriter, 50);
                    }
                };
                
                // Start typing effect after a delay
                setTimeout(typeWriter, 800);
            }

            // Add card stagger animation
            const cards = document.querySelectorAll('.program-card, .team-card');
            cards.forEach((card, index) => {
                card.style.animationDelay = `${index * 0.1}s`;
            });

            // Mobile menu toggle (simplified - would need hamburger menu in full implementation)
            const mobileBreakpoint = 768;
            
            function handleMobileNav() {
                const navLinks = document.querySelector('.nav-links');
                if (window.innerWidth <= mobileBreakpoint) {
                    // Mobile menu logic would go here
                    // For now, we hide nav links on mobile as specified in CSS
                }
            }

            window.addEventListener('resize', handleMobileNav);
            handleMobileNav();

            // Add loading states for forms
            const submitButtons = document.querySelectorAll('button[type="submit"]');
            submitButtons.forEach(button => {
                button.addEventListener('click', function() {
                    const originalText = this.textContent;
                    this.textContent = 'Sending...';
                    this.disabled = true;
                    
                    setTimeout(() => {
                        this.textContent = originalText;
                        this.disabled = false;
                    }, 5500);
                });
            });

            // Add scroll to top functionality
            const scrollToTop = document.createElement('button');
            scrollToTop.innerHTML = '↑';
            scrollToTop.style.cssText = `
                position: fixed;
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                border: none;
                background: var(--color-primary);
                color: white;
                border-radius: 50%;
                font-size: 20px;
                cursor: pointer;
                opacity: 0;
                visibility: hidden;
                transition: all 0.3s ease;
                z-index: 1000;
            `;
            
            document.body.appendChild(scrollToTop);
            
            scrollToTop.addEventListener('click', () => {
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });

            window.addEventListener('scroll', () => {
                if (window.scrollY > 300) {
                    scrollToTop.style.opacity = '1';
                    scrollToTop.style.visibility = 'visible';
                } else {
                    scrollToTop.style.opacity = '0';
                    scrollToTop.style.visibility = 'hidden';
                }
            });
        });