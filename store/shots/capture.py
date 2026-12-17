"""Captures the real Club Iraqi app (Flutter web build) as iPhone 6.3" screens (1206x2622).

The page is rendered at 402x786 CSS px (DPR 3), then an iOS status bar (54 pt) and the
home-indicator area (34 pt) are added around it, like a real device screenshot.
"""
import os
from playwright.sync_api import sync_playwright
from PIL import Image, ImageDraw, ImageFont

BASE = 'http://127.0.0.1:8080/appweb/#'
OUT = 'store-out'
os.makedirs(OUT, exist_ok=True)
W, H, TOP, BOT, DPR = 402, 874, 54, 34, 3
SHOTS = [
    ('1-reels', '/videos', 'dark', 9),
    ('2-home', '/', 'light', 7),
    ('3-program', '/program/1', 'light', 7),
    ('4-article', '/article/1', 'light', 7),
    ('5-video', '/video/1', 'light', 9),
    ('6-programs', '/programs', 'light', 7),
    ('7-articles', '/articles', 'light', 7),
    ('8-home-dark', '/', 'dark', 7),
]
FONT = '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf'


def status_bar(img: Image.Image, top_rgb, bottom_rgb):
    full = Image.new('RGB', (W * DPR, H * DPR), top_rgb)
    full.paste(img, (0, TOP * DPR))
    d = ImageDraw.Draw(full)
    # bottom home-indicator band
    d.rectangle([0, (H - BOT) * DPR, W * DPR, H * DPR], fill=bottom_rgb)
    ink_top = (255, 255, 255) if sum(top_rgb) < 384 else (0, 0, 0)
    ink_bot = (255, 255, 255) if sum(bottom_rgb) < 384 else (0, 0, 0)
    bw = 140 * DPR
    d.rounded_rectangle([(W * DPR - bw) // 2, (H - 10) * DPR, (W * DPR + bw) // 2, (H - 5) * DPR], radius=3 * DPR, fill=ink_bot)
    f = ImageFont.truetype(FONT, 17 * DPR)
    d.text((50 * DPR, 18 * DPR), '9:41', font=f, fill=ink_top)
    # signal bars
    x = (W - 112) * DPR
    for i in range(4):
        h = (4 + i * 3) * DPR
        d.rounded_rectangle([x + i * 6 * DPR, 30 * DPR - h, x + i * 6 * DPR + 4 * DPR, 30 * DPR], radius=DPR, fill=ink_top)
    # wifi (simple arcs)
    cx, cy = (W - 72) * DPR, 31 * DPR
    for r in (12, 8, 4):
        d.pieslice([cx - r * DPR, cy - r * DPR, cx + r * DPR, cy + r * DPR], 225, 315, fill=ink_top)
        if r > 4:
            rr = r - 2
            d.pieslice([cx - rr * DPR, cy - rr * DPR, cx + rr * DPR, cy + rr * DPR], 225, 315, fill=top_rgb)
    # battery
    bx, by = (W - 54) * DPR, 20 * DPR
    d.rounded_rectangle([bx, by, bx + 27 * DPR, by + 13 * DPR], radius=4 * DPR, outline=ink_top, width=DPR)
    d.rounded_rectangle([bx + 2 * DPR, by + 2 * DPR, bx + 25 * DPR, by + 11 * DPR], radius=2 * DPR, fill=ink_top)
    d.rectangle([bx + 28 * DPR, by + 4 * DPR, bx + 30 * DPR, by + 9 * DPR], fill=ink_top)
    # dynamic island
    d.rounded_rectangle([(W // 2 - 62) * DPR, 11 * DPR, (W // 2 + 62) * DPR, 48 * DPR], radius=19 * DPR, fill=(0, 0, 0))
    return full


with sync_playwright() as p:
    b = p.chromium.launch(args=['--autoplay-policy=no-user-gesture-required'])
    for name, route, scheme, wait in SHOTS:
        ctx = b.new_context(viewport={'width': W, 'height': H - TOP - BOT}, device_scale_factor=DPR, is_mobile=True, has_touch=True,
                            locale='ar-IQ', color_scheme=scheme,
                            user_agent='Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1')
        pg = ctx.new_page()
        pg.on('console', lambda m: print('console:', m.text[:200]))
        pg.goto(BASE + route)
        pg.wait_for_timeout(wait * 1000)
        raw = f'{OUT}/raw-{name}.png'
        pg.screenshot(path=raw)
        im = Image.open(raw).convert('RGB')
        top = im.getpixel((im.width // 2, 2))
        bot = im.getpixel((im.width // 2, im.height - 2))
        status_bar(im, top, bot).save(f'{OUT}/{name}.png')
        print('saved', name, im.size)
        ctx.close()
    b.close()
