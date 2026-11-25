document.addEventListener("DOMContentLoaded", () => {
    const mediaRail = document.getElementById("media-rail");
    const mediaPrev = document.getElementById("media-prev");
    const mediaNext = document.getElementById("media-next");


    if (mediaRail && mediaPrev && mediaNext) {
        const step = () => {
            const firstCard = mediaRail.querySelector(".media-card");
            return firstCard ? firstCard.getBoundingClientRect().width + 18 : 320;
        };

        mediaPrev.setAttribute("aria-label", "اسلاید قبلی");
        mediaNext.setAttribute("aria-label", "اسلاید بعدی");

        mediaPrev.addEventListener("click", () => {
            mediaRail.scrollBy({ left: step(), behavior: "smooth" });
        });

        mediaNext.addEventListener("click", () => {
            mediaRail.scrollBy({ left: -step(), behavior: "smooth" });
        });
    }

    // ─── STORY SLIDE REEL & MODAL VIEWER LOGIC ───────────────
    const storyRail = document.getElementById("story-rail");
    const storyRailPrev = document.getElementById("story-rail-prev");
    const storyRailNext = document.getElementById("story-rail-next");
    const storyCards = document.querySelectorAll(".story-card");
    // Removed story modal elements
    // Story Rail Scroll buttons & Auto-play Carousel
    let autoPlayInterval = null;

    if (storyRail) {
        const startAutoPlay = () => {
            stopAutoPlay();
            autoPlayInterval = setInterval(() => {
                const cardWidth = 260;
                const currentScroll = Math.abs(storyRail.scrollLeft);
                const maxScroll = storyRail.scrollWidth - storyRail.clientWidth;

                if (currentScroll >= maxScroll - 20) {
                    storyRail.scrollTo({ left: 0, behavior: "smooth" });
                } else {
                    storyRail.scrollBy({ left: -cardWidth, behavior: "smooth" });
                }
            }, 3000);
        };

        const stopAutoPlay = () => {
            if (autoPlayInterval) clearInterval(autoPlayInterval);
        };

        startAutoPlay();

        // Pause auto-play on mouse enter or touch
        storyRail.addEventListener("mouseenter", stopAutoPlay);
        storyRail.addEventListener("mouseleave", startAutoPlay);
        storyRail.addEventListener("touchstart", stopAutoPlay, { passive: true });
        storyRail.addEventListener("touchend", startAutoPlay, { passive: true });

        if (storyRailPrev && storyRailNext) {
            storyRailPrev.addEventListener("click", () => {
                stopAutoPlay();
                storyRail.scrollBy({ left: 260, behavior: "smooth" });
                startAutoPlay();
            });
            storyRailNext.addEventListener("click", () => {
                stopAutoPlay();
                storyRail.scrollBy({ left: -260, behavior: "smooth" });
                startAutoPlay();
            });
        }
    }

    // Story Modal Logic removed as per new single-media routing

    // ═══════════════════════════════════════════════════════════
    // DAILY NARRATIVE INTERACTIVE THUMBNAILS (Decoupled & Isolated)
    // ═══════════════════════════════════════════════════════════
    const infoPanelInner = document.querySelector(".info-panel__inner");
    const infoPanelTag = document.getElementById("info-panel-tag");
    const infoPanelTitle = document.getElementById("info-panel-title");
    const infoPanelExcerpt = document.getElementById("info-panel-excerpt");
    const infoPanelAvatar = document.getElementById("info-panel-avatar");
    const infoPanelAuthor = document.getElementById("info-panel-author");
    const infoPanelDate = document.getElementById("info-panel-date");
    const infoPanelLink = document.getElementById("info-panel-link");
    const interactiveThumbItems = document.querySelectorAll(".interactive-thumb-item");

    const dailyMainCard = document.getElementById("daily-main-card");

    if (infoPanelInner && (interactiveThumbItems.length || dailyMainCard)) {
        let currentIndex = 0;
        let autoplayInterval;

        const applyInfoPanelData = (source) => {
            infoPanelInner.classList.add("is-updating");

            setTimeout(() => {
                const tag = source.getAttribute("data-tag");
                const avatar = source.getAttribute("data-avatar");
                const author = source.getAttribute("data-author");
                const date = source.getAttribute("data-date");
                const title = source.getAttribute("data-title");
                const excerpt = source.getAttribute("data-excerpt");
                const link = source.getAttribute("data-link");

                if (infoPanelTag && tag) infoPanelTag.textContent = tag;
                if (infoPanelAvatar && avatar) infoPanelAvatar.src = avatar;
                if (infoPanelAuthor && author) infoPanelAuthor.textContent = author;
                if (infoPanelDate && date) infoPanelDate.textContent = date;
                if (infoPanelTitle && title) infoPanelTitle.textContent = title;
                if (infoPanelExcerpt) infoPanelExcerpt.textContent = excerpt || "";
                if (infoPanelLink && link) infoPanelLink.href = link;
                if (infoPanelInner && link) infoPanelInner.setAttribute("data-card-link", link);

                infoPanelInner.classList.remove("is-updating");
            }, 180);
        };

        const updateInfoPanel = (thumb, index) => {
            if (index !== undefined) {
                currentIndex = index;
            } else {
                currentIndex = Array.from(interactiveThumbItems).indexOf(thumb);
            }

            if (dailyMainCard) dailyMainCard.classList.remove("is-active");
            interactiveThumbItems.forEach(item => {
                item.classList.remove("is-active");
                item.setAttribute("aria-pressed", "false");
            });
            thumb.classList.add("is-active");
            thumb.setAttribute("aria-pressed", "true");

            applyInfoPanelData(thumb);
        };

        const startAutoplay = () => {
            clearInterval(autoplayInterval);
            if (!interactiveThumbItems.length || window.matchMedia("(max-width: 1023px), (prefers-reduced-motion: reduce)").matches) return;
            autoplayInterval = setInterval(() => {
                const nextIndex = (currentIndex + 1) % interactiveThumbItems.length;
                updateInfoPanel(interactiveThumbItems[nextIndex], nextIndex);
            }, 4000);
        };

        const stopAutoplay = () => {
            clearInterval(autoplayInterval);
        };

        if (dailyMainCard) {
            const showMainLead = () => {
                stopAutoplay();
                interactiveThumbItems.forEach(item => {
                    item.classList.remove("is-active");
                    item.setAttribute("aria-pressed", "false");
                });
                dailyMainCard.classList.add("is-active");
                applyInfoPanelData(dailyMainCard);
            };
            dailyMainCard.addEventListener("mouseenter", () => {
                if (!window.matchMedia("(hover: hover)").matches) return;
                showMainLead();
            });
            dailyMainCard.addEventListener("focusin", showMainLead);
            dailyMainCard.addEventListener("mouseleave", startAutoplay);
        }

        interactiveThumbItems.forEach((thumb, index) => {
            thumb.addEventListener("mouseenter", () => {
                if (!window.matchMedia("(hover: hover)").matches) return;
                updateInfoPanel(thumb, index);
                stopAutoplay();
            });
            thumb.addEventListener("mouseleave", startAutoplay);
            thumb.addEventListener("click", () => {
                const wasActive = thumb.classList.contains("is-active");
                stopAutoplay();
                updateInfoPanel(thumb, index);
                if (wasActive) {
                    const link = thumb.getAttribute("data-link");
                    if (link && link !== "#") {
                        window.location.href = link;
                    }
                }
            });
        });

        // توقف پخش خودکار هنگام هاور روی پنل اطلاعات
        infoPanelInner.addEventListener("mouseenter", stopAutoplay);
        infoPanelInner.addEventListener("mouseleave", startAutoplay);

        // شروع پخش خودکار
        startAutoplay();
    }

    // ═══════════════════════════════════════════════════════════
    // GLOBAL CARD CLICK DELEGATION ([data-card-link])
    // Guarantees cross-browser / cross-host clickable cards
    // ═══════════════════════════════════════════════════════════
    document.addEventListener("click", (e) => {
        if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
            return;
        }

        const card = e.target.closest("[data-card-link]");
        if (!card) return;

        // If user clicked directly on a link or button control, let native behavior handle it
        if (e.target.closest("a, button, input, select, textarea")) {
            return;
        }

        const url = card.getAttribute("data-card-link");
        if (url && url !== "#") {
            window.location.href = url;
        }
    });

});
