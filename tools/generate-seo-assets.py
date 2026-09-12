from pathlib import Path
from PIL import Image, ImageDraw, ImageFont, ImageOps

ROOT = Path(__file__).resolve().parents[1]
IMAGES = ROOT / "assets" / "images"
LOGO = Image.open(IMAGES / "icss-official-logo.png").convert("RGB")
NAVY = "#071a35"
NAVY_2 = "#0d2b52"
GOLD = "#d9a22c"
PALE = "#eef5ef"
WHITE = "#ffffff"
MUTED = "#c4d0dd"
FONT_REGULAR = Path("C:/Windows/Fonts/segoeui.ttf")
FONT_BOLD = Path("C:/Windows/Fonts/segoeuib.ttf")


def font(size: int, bold: bool = False):
    path = FONT_BOLD if bold else FONT_REGULAR
    return ImageFont.truetype(str(path), size) if path.exists() else ImageFont.load_default()


def fit_logo(size: int, padding: int) -> Image.Image:
    canvas = Image.new("RGB", (size, size), PALE)
    fitted = ImageOps.contain(LOGO, (size - padding * 2, size - padding * 2), Image.Resampling.LANCZOS)
    canvas.paste(fitted, ((size - fitted.width) // 2, (size - fitted.height) // 2))
    return canvas


for size, name in [
    (16, "favicon-16x16.png"),
    (32, "favicon-32x32.png"),
    (180, "apple-touch-icon.png"),
    (192, "android-chrome-192x192.png"),
    (512, "android-chrome-512x512.png"),
]:
    fit_logo(size, max(1, round(size * 0.08))).save(IMAGES / name, optimize=True)

fit_logo(256, 18).save(
    IMAGES / "favicon.ico",
    format="ICO",
    sizes=[(16, 16), (32, 32), (48, 48), (64, 64), (128, 128), (256, 256)],
)


def logo_card(canvas: Image.Image, x: int, y: int, width: int = 170, height: int = 140):
    card = Image.new("RGB", (width, height), PALE)
    fitted = ImageOps.contain(LOGO, (width - 24, height - 20), Image.Resampling.LANCZOS)
    card.paste(fitted, ((width - fitted.width) // 2, (height - fitted.height) // 2))
    canvas.paste(card, (x, y))


hero = Image.open(IMAGES / "hero-icss-security.png").convert("RGB")
hero = ImageOps.fit(hero, (1200, 630), method=Image.Resampling.LANCZOS, centering=(0.62, 0.5))
overlay = Image.new("RGBA", hero.size, (0, 0, 0, 0))
od = ImageDraw.Draw(overlay)
for x in range(1200):
    alpha = int(238 - (x / 1200) * 105)
    od.line((x, 0, x, 630), fill=(7, 26, 53, max(110, alpha)))
home = Image.alpha_composite(hero.convert("RGBA"), overlay).convert("RGB")
hd = ImageDraw.Draw(home)
logo_card(home, 74, 58, 145, 120)
hd.text((74, 218), "THE INSTITUTE OF", fill=GOLD, font=font(24, True))
hd.text((74, 257), "CRIMINOLOGY AND", fill=WHITE, font=font(55, True))
hd.text((74, 324), "STRATEGIC STUDIES", fill=WHITE, font=font(55, True))
hd.text((74, 422), "Professional training, research, membership", fill=MUTED, font=font(27))
hd.text((74, 461), "and certification for a safer society.", fill=MUTED, font=font(27))
hd.rounded_rectangle((74, 532, 435, 578), radius=8, fill=GOLD)
hd.text((94, 541), "KNOWLEDGE • INTEGRITY • SERVICE", fill=NAVY, font=font(17, True))
home.save(IMAGES / "og-image.jpg", quality=91, optimize=True, progressive=True)

event = Image.new("RGB", (1200, 630), NAVY)
ed = ImageDraw.Draw(event)
for x in range(1200):
    blend = x / 1200
    colour = (7 + int(10 * blend), 26 + int(31 * blend), 53 + int(42 * blend))
    ed.line((x, 0, x, 630), fill=colour)
for radius, alpha_colour in [(225, "#27486d"), (165, "#33577c"), (105, GOLD)]:
    ed.ellipse((930 - radius, 315 - radius, 930 + radius, 315 + radius), outline=alpha_colour, width=3)
ed.ellipse((858, 243, 1002, 387), fill=GOLD, outline="#f2c65f", width=8)
ed.text((930, 289), "ICSS", anchor="mm", fill=NAVY, font=font(34, True))
logo_card(event, 70, 48, 130, 106)
ed.text((70, 188), "3RD ANNUAL INTERNATIONAL CONFERENCE", fill=GOLD, font=font(22, True))
ed.text((70, 238), "SECURITY FUTURES", fill=WHITE, font=font(58, True))
ed.text((70, 311), "INTELLIGENCE, RESILIENCE,", fill=WHITE, font=font(42, True))
ed.text((70, 367), "AND COORDINATED ACTION", fill=WHITE, font=font(42, True))
ed.rounded_rectangle((70, 448, 462, 496), radius=7, fill=GOLD)
ed.text((91, 457), "ANTICIPATE. INTEGRATE. SECURE.", fill=NAVY, font=font(19, True))
ed.text((70, 540), "NOVEMBER 18-19, 2026  •  NAF CENTRE, ABUJA  •  HYBRID", fill=MUTED, font=font(22, True))
event.save(IMAGES / "security-futures-2026-og.jpg", quality=92, optimize=True, progressive=True)

print("SEO image assets generated.")
