document.addEventListener("DOMContentLoaded", () => {
	const loadMoreBtn = document.getElementById("load-more-btn");
	const batchSize = 8;

	if (loadMoreBtn) {
		loadMoreBtn.addEventListener("click", () => {
			const hiddenItems = document.querySelectorAll(
				"#events-list > li[hidden]",
			);

			for (let i = 0; i < batchSize && i < hiddenItems.length; i++) {
				hiddenItems[i].removeAttribute("hidden");
			}

			if (document.querySelectorAll("#events-list > li[hidden]").length === 0) {
				loadMoreBtn.style.display = "none";
			}
		});
	}
});

document.addEventListener("DOMContentLoaded", () => {
	const dialog = document.getElementById("popup");
	if (!dialog) return;

	const content = dialog.querySelector("[data-popup-content]");
	const closeBtn = dialog.querySelector("[data-popup-close]");
	let trigger = null;

	document.addEventListener("click", (event) => {
		const link = event.target.closest("a[data-popup]");
		if (!link) return;
		if (
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey ||
			event.button !== 0
		)
			return;

		event.preventDefault();
		trigger = link;

		dialog.showModal();
	});

	closeBtn?.addEventListener("click", () => dialog.close());
	dialog.addEventListener("click", (event) => {
		if (event.target === dialog) dialog.close();
	});
	dialog.addEventListener("close", () => {
		trigger?.focus();
		trigger = null;
	});
});
