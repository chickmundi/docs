# Contact sheet of every image in <outdir>/src, labelled with its file name, so Claude can pick photos for the mockup.
# Usage: python3 -I sheet.py <outdir>   ->  <outdir>/src-sheet.jpg
import sys, os, glob
from PIL import Image, ImageDraw, ImageOps
Image.MAX_IMAGE_PIXELS = 400_000_000
out = sys.argv[1]
files = sorted(glob.glob(os.path.join(out, 'src', '*')), key=lambda p: (len(os.path.basename(p)), p))
T, cols = 220, 8
rows = (len(files) + cols - 1) // cols or 1
sheet = Image.new('RGB', (cols * T, rows * (T + 22)), 'white')
d = ImageDraw.Draw(sheet)
for i, f in enumerate(files):
    try:
        im = Image.open(f); im.draft('RGB', (T * 2, T * 2)); im = ImageOps.exif_transpose(im)
        if im.mode in ('RGBA', 'LA', 'P'):
            im = im.convert('RGBA'); bg = Image.new('RGB', im.size, 'white'); bg.paste(im, mask=im.split()[-1]); im = bg
        im = im.convert('RGB'); im.thumbnail((T - 8, T - 8))
        x, y = (i % cols) * T, (i // cols) * (T + 22)
        sheet.paste(im, (x + (T - im.width) // 2, y + (T - im.height) // 2))
        d.text((x + 6, y + T + 4), os.path.basename(f), fill='black')
    except Exception as e:
        print('skip', f, e)
sheet.save(os.path.join(out, 'src-sheet.jpg'), quality=80)
print('sheet', len(files), 'images ->', os.path.join(out, 'src-sheet.jpg'))
