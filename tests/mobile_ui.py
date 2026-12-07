import os
from playwright.sync_api import sync_playwright

with sync_playwright() as p:
    browser = p.chromium.launch(headless=True)
    page = browser.new_page()
    for width in (320, 390, 768, 1024, 1440):
        page.set_viewport_size({"width": width, "height": 900})
        page.goto(os.getenv("APP_TEST_URL", "http://127.0.0.1:8000"))
        page.wait_for_load_state("networkidle")
        page.locator("#reviews-carousel-container").hover()
        checks = page.evaluate("""() => {
            const track = document.querySelector('#category-slider-track');
            const link = document.querySelector('a[href$="/produk"][class*="uppercase"]');
            const next = document.querySelector('#cat-next-btn');
            const review = document.querySelector('.review-slide-card');
            const reviewTrack = document.querySelector('#reviews-slider-track');
            const l = link.getBoundingClientRect();
            const n = next.getBoundingClientRect();
            return {
                controls: Math.abs((l.top+l.height/2)-(n.top+n.height/2)) < 8 && n.left > l.right,
                image: getComputedStyle(track.querySelector('img')).objectFit === 'contain',
                review: innerWidth >= 640 || Math.abs(review.offsetWidth-reviewTrack.clientWidth) < 2,
                overflow: document.body.scrollWidth <= innerWidth
            };
        }""")
        assert all(checks.values()), (width, checks)
        page.locator('[data-review-dot-index="1"]').click()
        page.wait_for_function("""() => {
            const track = document.querySelector('#reviews-slider-track');
            const card = track.querySelectorAll('.review-slide-card')[1];
            return Math.abs(track.scrollLeft-(card.offsetLeft-track.querySelector('.review-slide-card').offsetLeft)) < 2;
        }""")
        if width < 1024:
            page.evaluate("window.scrollTo({top:0,behavior:'instant'})")
            page.evaluate("window.showToast('info', 'Pemberitahuan pesanan', null, 0)")
            page.get_by_role("button", name="Buka Menu Navigasi", exact=True).click(timeout=3000)
            assert page.locator('#storefront-mobile-drawer').get_attribute('aria-hidden') == 'false'
            page.get_by_role("button", name="Tutup Menu", exact=True).click(timeout=3000)
            assert page.locator('#storefront-mobile-drawer').get_attribute('aria-hidden') == 'true'
            page.get_by_role("button", name="Buka Menu Navigasi", exact=True).click()
            page.keyboard.press('Escape')
            assert page.locator('#storefront-mobile-drawer').get_attribute('aria-hidden') == 'true'
        print(f"PASS {width}px")
    browser.close()
