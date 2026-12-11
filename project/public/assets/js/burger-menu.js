document.addEventListener("DOMContentLoaded", () => {
	const header = document.querySelector(".site-header");
	const burgerBtn = document.querySelector(".burger-btn");
	const nav = document.getElementById("primary-nav");
	const backdrop = document.querySelector("[data-nav-backdrop]");

	if (!header || !burgerBtn || !nav || !backdrop) return;

	const mobileMediaQuery = window.matchMedia("(max-width: 768px)");
	let hideBackdropTimeout = null;

	const setMenuState = (isOpen, { restoreFocus = false } = {}) => {
		clearTimeout(hideBackdropTimeout);

		burgerBtn.setAttribute("aria-expanded", String(isOpen));
		header.classList.toggle("is-menu-open", isOpen);
		nav.classList.toggle("is-open", isOpen);
		document.body.style.overflow =
			isOpen && mobileMediaQuery.matches ? "hidden" : "";

		if (isOpen) {
			backdrop.hidden = false;
			// Force reflow so the opacity transition plays smoothly
			requestAnimationFrame(() => {
				backdrop.classList.add("is-visible");
			});
		} else {
			backdrop.classList.remove("is-visible");
			hideBackdropTimeout = setTimeout(() => {
				if (!nav.classList.contains("is-open")) {
					backdrop.hidden = true;
				}
			}, 300);

			if (restoreFocus) {
				burgerBtn.focus();
			}
		}
	};

	burgerBtn.addEventListener("click", () => {
		const isExpanded = burgerBtn.getAttribute("aria-expanded") === "true";
		setMenuState(!isExpanded);
	});

	backdrop.addEventListener("click", () => {
		setMenuState(false, { restoreFocus: true });
	});

	nav.addEventListener("click", (event) => {
		if (event.target.closest("a")) {
			setMenuState(false);
		}
	});

	document.addEventListener("keydown", (event) => {
		if (event.key === "Escape" && nav.classList.contains("is-open")) {
			setMenuState(false, { restoreFocus: true });
		}
	});

	mobileMediaQuery.addEventListener("change", (event) => {
		if (!event.matches && nav.classList.contains("is-open")) {
			setMenuState(false);
		}
	});
});
