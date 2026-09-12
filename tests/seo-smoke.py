from html.parser import HTMLParser
from pathlib import Path
import json
import xml.etree.ElementTree as ET
from PIL import Image

ROOT = Path(__file__).resolve().parents[1]


class HeadParser(HTMLParser):
    def __init__(self):
        super().__init__()
        self.in_head = False
        self.meta = []
        self.links = []
        self.scripts = []
        self.current_script = None

    def handle_starttag(self, tag, attrs):
        values = dict(attrs)
        if tag == "head":
            self.in_head = True
        elif self.in_head and tag == "meta":
            self.meta.append(values)
        elif self.in_head and tag == "link":
            self.links.append(values)
        elif tag == "script" and values.get("type") == "application/ld+json":
            self.current_script = []

    def handle_data(self, data):
        if self.current_script is not None:
            self.current_script.append(data)

    def handle_endtag(self, tag):
        if tag == "head":
            self.in_head = False
        elif tag == "script" and self.current_script is not None:
            self.scripts.append("".join(self.current_script))
            self.current_script = None


required_meta_names = {
    "description", "author", "robots", "googlebot", "application-name",
    "referrer", "theme-color", "twitter:card", "twitter:title",
    "twitter:description", "twitter:image", "twitter:image:alt",
}
required_og = {
    "og:type", "og:site_name", "og:locale", "og:title", "og:description",
    "og:url", "og:image", "og:image:width", "og:image:height", "og:image:alt",
}

for filename in ["index.html", "security-futures-2026.html"]:
    parser = HeadParser()
    parser.feed((ROOT / filename).read_text(encoding="utf-8"))
    names = {item.get("name") for item in parser.meta}
    properties = {item.get("property") for item in parser.meta}
    rels = {item.get("rel") for item in parser.links}
    assert required_meta_names <= names, (filename, required_meta_names - names)
    assert required_og <= properties, (filename, required_og - properties)
    assert {"canonical", "icon", "apple-touch-icon", "manifest"} <= rels, (filename, rels)
    assert len([link for link in parser.links if link.get("rel") == "canonical"]) == 1
    assert parser.scripts
    for payload in parser.scripts:
        json.loads(payload)

json.loads((ROOT / "site.webmanifest").read_text(encoding="utf-8"))
ET.parse(ROOT / "sitemap.xml")
assert "Sitemap: https://icss.ng/sitemap.xml" in (ROOT / "robots.txt").read_text(encoding="utf-8")

expected_sizes = {
    "favicon-16x16.png": (16, 16),
    "favicon-32x32.png": (32, 32),
    "apple-touch-icon.png": (180, 180),
    "android-chrome-192x192.png": (192, 192),
    "android-chrome-512x512.png": (512, 512),
    "og-image.jpg": (1200, 630),
    "security-futures-2026-og.jpg": (1200, 630),
}
for filename, expected in expected_sizes.items():
    with Image.open(ROOT / "assets" / "images" / filename) as image:
        assert image.size == expected, (filename, image.size)

print("SEO metadata, structured data, sitemap, manifest, and image checks passed.")
