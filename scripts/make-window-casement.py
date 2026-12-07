# Window nook: turn the picture's up-and-down sash window into two casement leaves that swing
# open on side hinges, like ordinary windows.
#
#   python3 scripts/make-window-casement.py
#
# Reads public/images/shelves/window-nook.webp and window-sash.webp (made by make-window-nook.py),
# writes window-leaf-left.webp and window-leaf-right.webp (each whole window column, frame and
# see-through glass), cuts those columns out of window-nook.webp, and removes window-sash.webp.
# Run it once, on the output of make-window-nook.py.
from pathlib import Path

import numpy as np
from PIL import Image, ImageDraw, ImageFilter

shelves = Path(__file__).resolve().parent.parent / 'public' / 'images' / 'shelves'
room_path = shelves / 'window-nook.webp'
sash_path = shelves / 'window-sash.webp'
if not sash_path.exists():
    raise SystemExit('window-sash.webp is gone: this picture was already converted.')

LEAVES = {'left': (651, 110, 983, 869), 'right': (1017, 110, 1352, 869)}
SASH_AT = (645, 530)  # where make-window-nook.py cut the bottom sashes from

room = Image.open(room_path).convert('RGBA')
room.alpha_composite(Image.open(sash_path).convert('RGBA'), SASH_AT)  # the whole window again

for side, box in LEAVES.items():
    room.crop(box).save(shelves / f'window-leaf-{side}.webp', quality=88, method=6)
    print(side, 'leaf', (box[2] - box[0], box[3] - box[1]))

# Cut the columns out of the room so the open window shows the view.
mask = Image.new('L', room.size, 0)
draw = ImageDraw.Draw(mask)
for box in LEAVES.values():
    draw.rectangle((box[0] + 1, box[1] + 1, box[2] - 2, box[3] - 2), fill=255)
hole = np.array(mask.filter(ImageFilter.GaussianBlur(0.8))).astype(float) / 255
pixels = np.array(room).astype(float)
pixels[..., 3] *= 1 - hole
Image.fromarray(pixels.clip(0, 255).astype('uint8')).save(room_path, quality=80, method=6)
sash_path.unlink()
print('room cut; window-sash.webp removed')
