const menuToggle = document.querySelector(".menu-toggle");
const navigation = document.querySelector("#primary-navigation");

if (menuToggle && navigation) {
  const closeNavigation = () => {
    navigation.classList.remove("is-open");
    menuToggle.setAttribute("aria-expanded", "false");
    menuToggle.setAttribute("aria-label", "Open navigation");
  };

  menuToggle.addEventListener("click", () => {
    const isOpen = menuToggle.getAttribute("aria-expanded") === "true";
    menuToggle.setAttribute("aria-expanded", String(!isOpen));
    menuToggle.setAttribute(
      "aria-label",
      isOpen ? "Open navigation" : "Close navigation",
    );
    navigation.classList.toggle("is-open", !isOpen);
  });

  navigation.addEventListener("click", (event) => {
    if (event.target.closest("a")) {
      closeNavigation();
    }
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && navigation.classList.contains("is-open")) {
      closeNavigation();
      menuToggle.focus();
    }
  });
}

const hero = document.querySelector(".hero");
const slideToggle = document.querySelector(".slide-toggle");
const slides = [...document.querySelectorAll(".hero-slide")];
const progressItems = [...document.querySelectorAll(".slide-progress span")];

if (hero && slideToggle && slides.length && progressItems.length === slides.length) {
  let activeSlide = 0;
  let isPaused = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
  let isHovered = false;
  let hasFocus = false;

  slideToggle.setAttribute("aria-pressed", String(isPaused));
  slideToggle.textContent = isPaused ? "Play" : "Pause";

  slideToggle.addEventListener("click", () => {
    isPaused = !isPaused;
    slideToggle.setAttribute("aria-pressed", String(isPaused));
    slideToggle.textContent = isPaused ? "Play" : "Pause";
  });

  hero.addEventListener("mouseenter", () => {
    isHovered = true;
  });

  hero.addEventListener("mouseleave", () => {
    isHovered = false;
  });

  hero.addEventListener("focusin", (event) => {
    hasFocus = !slideToggle.contains(event.target);
  });

  hero.addEventListener("focusout", () => {
    hasFocus =
      hero.contains(document.activeElement) &&
      !slideToggle.contains(document.activeElement);
  });

  function showSlide(index) {
    slides.forEach((slide, slideIndex) => {
      const isActive = slideIndex === index;
      slide.classList.toggle("is-active", isActive);
      slide.setAttribute("aria-hidden", String(!isActive));
      slide.toggleAttribute("inert", !isActive);
      progressItems[slideIndex].classList.toggle("is-active", isActive);
    });
    activeSlide = index;
  }

  window.setInterval(() => {
    if (
      !isPaused &&
      !isHovered &&
      !hasFocus &&
      document.visibilityState === "visible"
    ) {
      showSlide((activeSlide + 1) % slides.length);
    }
  }, 6500);
}

document.querySelectorAll(".current-year").forEach((year) => {
  year.textContent = new Date().getFullYear();
});
