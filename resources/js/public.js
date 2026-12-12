/**
 * Public website interactions.
 *
 * The hero carousel is progressively enhanced:
 * - Without JavaScript, the first slide remains visible.
 * - A single-slide hero does not initialize carousel controls.
 * - Rotation is opt-in and respects reduced-motion preferences.
 * - Keyboard and button navigation are supported.
 */

document.addEventListener("DOMContentLoaded", () => {
    const carousels = document.querySelectorAll("[data-hero-carousel]");

    carousels.forEach((carousel) => {
        const slides = Array.from(
            carousel.querySelectorAll("[data-hero-slide]"),
        );

        const controls = carousel.querySelector("[data-hero-controls]");
        const previousButton = carousel.querySelector("[data-hero-previous]");
        const nextButton = carousel.querySelector("[data-hero-next]");
        const toggleButton = carousel.querySelector("[data-hero-toggle]");
        const indicators = Array.from(
            carousel.querySelectorAll("[data-hero-indicator]"),
        );

        if (slides.length <= 1 || !controls) {
            return;
        }

        const autoplayEnabled = carousel.dataset.autoplay === "true";
        const interval = Math.max(
            5000,
            Math.min(15000, Number(carousel.dataset.interval) || 8000),
        );

        const reducedMotion = window.matchMedia(
            "(prefers-reduced-motion: reduce)",
        );

        let activeIndex = 0;
        let timer = null;
        let pointerInside = false;
        let userPaused = false;

        controls.hidden = false;

        const updateToggleLabel = () => {
            if (!toggleButton) {
                return;
            }

            const isPaused = userPaused || reducedMotion.matches;

            toggleButton.textContent = isPaused
                ? toggleButton.dataset.resumeLabel
                : toggleButton.dataset.pauseLabel;
        };

        const stopRotation = () => {
            if (timer !== null) {
                window.clearInterval(timer);
                timer = null;
            }
        };

        const startRotation = () => {
            stopRotation();

            if (
                !autoplayEnabled ||
                userPaused ||
                reducedMotion.matches ||
                pointerInside ||
                document.hidden
            ) {
                updateToggleLabel();
                return;
            }

            timer = window.setInterval(() => {
                showSlide(activeIndex + 1);
            }, interval);

            updateToggleLabel();
        };

        const showSlide = (requestedIndex) => {
            activeIndex = (requestedIndex + slides.length) % slides.length;

            slides.forEach((slide, index) => {
                const isActive = index === activeIndex;

                slide.hidden = !isActive;
                slide.inert = !isActive;
                slide.setAttribute("aria-hidden", String(!isActive));

                if (isActive) {
                    const heading = slide.querySelector("[data-hero-heading]");

                    if (heading) {
                        carousel.setAttribute("aria-labelledby", heading.id);
                    }
                }
            });

            indicators.forEach((indicator, index) => {
                const isActive = index === activeIndex;

                indicator.setAttribute("aria-current", String(isActive));
                indicator.classList.toggle("bg-brand-yellow", isActive);
                indicator.classList.toggle("bg-transparent", !isActive);
            });
        };

        const navigateTo = (index) => {
            showSlide(index);
            startRotation();
        };

        previousButton?.addEventListener("click", () => {
            navigateTo(activeIndex - 1);
        });

        nextButton?.addEventListener("click", () => {
            navigateTo(activeIndex + 1);
        });

        indicators.forEach((indicator) => {
            indicator.addEventListener("click", () => {
                navigateTo(Number(indicator.dataset.heroIndicator));
            });
        });

        toggleButton?.addEventListener("click", () => {
            userPaused = !userPaused;

            if (userPaused) {
                stopRotation();
                updateToggleLabel();
            } else {
                startRotation();
            }
        });

        // Stop rotation while the pointer is over the carousel.
        carousel.addEventListener("pointerenter", () => {
            pointerInside = true;
            stopRotation();
        });

        carousel.addEventListener("pointerleave", () => {
            pointerInside = false;
            startRotation();
        });

        // Keyboard navigation is available whenever focus is within the carousel.
        carousel.addEventListener("keydown", (event) => {
            if (
                event.target.matches(
                    'input, textarea, select, [contenteditable="true"]',
                )
            ) {
                return;
            }

            switch (event.key) {
                case "ArrowLeft":
                    event.preventDefault();
                    navigateTo(activeIndex - 1);
                    break;

                case "ArrowRight":
                    event.preventDefault();
                    navigateTo(activeIndex + 1);
                    break;

                case "Home":
                    event.preventDefault();
                    navigateTo(0);
                    break;

                case "End":
                    event.preventDefault();
                    navigateTo(slides.length - 1);
                    break;
            }
        });

        // Moving keyboard focus into the carousel stops automatic rotation.
        carousel.addEventListener("focusin", () => {
            if (autoplayEnabled) {
                userPaused = true;
                stopRotation();
                updateToggleLabel();
            }
        });

        document.addEventListener("visibilitychange", () => {
            if (document.hidden) {
                stopRotation();
            } else {
                startRotation();
            }
        });

        const handleMotionPreference = () => {
            if (reducedMotion.matches) {
                stopRotation();
            } else {
                startRotation();
            }

            updateToggleLabel();
        };

        if (typeof reducedMotion.addEventListener === "function") {
            reducedMotion.addEventListener("change", handleMotionPreference);
        } else {
            // Compatibility with older browsers.
            reducedMotion.addListener(handleMotionPreference);
        }

        showSlide(0);
        startRotation();
    });
});
