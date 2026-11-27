"""Builds public/images/og-image.jpg (1200x630): the picture shown when a Bookworm link is shared."""
from PIL import Image, ImageDraw, ImageFont, ImageFilter

W, H = 1200, 630
F = 'node_modules/@fontsource/'
serif = lambda s: ImageFont.truetype(F + 'lora/files/lora-latin-700-normal.woff', s)
hand = lambda s: ImageFont.truetype(F + 'caveat/files/caveat-latin-700-normal.woff', s)
sans = lambda s: ImageFont.truetype(F + 'figtree/files/figtree-latin-500-normal.woff', s)

# The window nook, with the autumn view behind the glass.
room = Image.open('public/images/shelves/window-nook.webp').convert('RGBA')
view = Image.open('public/images/shelves/window/autumn-dusk.webp').convert('RGBA').resize((711, 742))
base = Image.new('RGBA', room.size, (159, 192, 220, 255))
base.paste(view, (645, 130))
base = Image.alpha_composite(base, room)
sash = Image.open('public/images/shelves/window-sash.webp').convert('RGBA').resize((711, 342), Image.LANCZOS)
base.alpha_composite(sash, (645, 530))
scale = H / base.height
base = base.resize((round(base.width * scale), H), Image.LANCZOS)
cx = round(1000 * scale)  # the window's centre
right = base.crop((cx - 360, 0, cx + 360, H))

# Wine panel on the left for the words, the window on the right, blended in between.
img = Image.new('RGBA', (W, H), (58, 14, 26, 255))
img.alpha_composite(right, (W - 720, 0))
shade = Image.new('RGBA', (W, H), (0, 0, 0, 0))
d = ImageDraw.Draw(shade)
for x in range(W - 720, W - 520):
    d.line([(x, 0), (x, H)], fill=(58, 14, 26, int(255 * (1 - (x - (W - 720)) / 200))))
img = Image.alpha_composite(img, shade)

mark = Image.open('public/images/brand/bookworm-mark.png').convert('RGBA').resize((120, 120), Image.LANCZOS)
img.alpha_composite(mark, (70, 70))
d = ImageDraw.Draw(img)
d.text((210, 92), 'Book', font=serif(58), fill=(255, 248, 239))
bw = d.textlength('Book', font=serif(58))
d.text((210 + bw, 92), 'worm', font=serif(58), fill=(244, 169, 184))
d.text((212, 160), 'LIVING LIBRARY', font=sans(18), fill=(241, 217, 196))
d.text((70, 250), 'Your reading life,', font=hand(78), fill=(255, 248, 239))
d.text((70, 330), 'beautifully shelved.', font=hand(78), fill=(242, 195, 139))
d.text((72, 450), 'Track your reading, keep a streak,', font=sans(28), fill=(241, 217, 196))
d.text((72, 490), 'and read with friends.', font=sans(28), fill=(241, 217, 196))
img.convert('RGB').save('public/images/og-image.jpg', quality=85, optimize=True)
print('saved', img.size)
