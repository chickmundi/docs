"""Image preparation for chick-proposal. Run with: python3 -I images.py jobs.json
jobs.json: [{"src": abs path, "out": abs path, "mode": "product"|"photo"|"logo"|"icon"|"crop", "box": [x0,y0,x1,y1] (crop/icon), "size": 600}]
- product: flatten on white, trim white margins, pad to a white square.
- photo:   flatten, centre-crop to a square (or keep ratio when "keep_ratio": true), resize.
- logo:    flatten on white, trim margins.
- icon:    flatten, crop "box" (or the central square), pad to a white square.
- crop:    crop "box" from the image as is (screenshots).
"""
import json, sys
from PIL import Image, ImageChops, ImageOps


def flat(path):
    im = Image.open(path)
    im = ImageOps.exif_transpose(im)
    if im.mode in ("RGBA", "LA", "P"):
        im = im.convert("RGBA")
        bg = Image.new("RGB", im.size, "white")
        bg.paste(im, mask=im.split()[3])
        return bg
    return im.convert("RGB")


def trim(im, thr=28):
    g = ImageChops.difference(im, Image.new("RGB", im.size, "white")).convert("L").point(lambda x: 255 if x > thr else 0)
    b = g.getbbox()
    return im.crop(b) if b else im


def square(im, pad=1.12):
    w, h = im.size
    s = int(max(w, h) * pad)
    o = Image.new("RGB", (s, s), "white")
    o.paste(im, ((s - w) // 2, (s - h) // 2))
    return o


for j in json.load(open(sys.argv[1])):
    try:
        im = flat(j["src"])
        size = j.get("size", 600)
        m = j.get("mode", "product")
        if m == "product":
            im = square(trim(im))
        elif m == "photo":
            if not j.get("keep_ratio"):
                w, h = im.size
                s = min(w, h)
                im = im.crop(((w - s) // 2, (h - s) // 2, (w + s) // 2, (h + s) // 2))
        elif m == "logo":
            im = trim(im, 12)
            size = j.get("size", 900)
        elif m == "icon":
            if j.get("box"):
                im = im.crop(tuple(j["box"]))
            else:
                im = trim(im, 12)
                w, h = im.size
                s = min(w, h)
                im = im.crop(((w - s) // 2, (h - s) // 2, (w + s) // 2, (h + s) // 2))
            im = square(im, 1.04)
            size = 400
        elif m == "crop":
            if j.get("box"):
                im = im.crop(tuple(j["box"]))
            size = j.get("size", 2400)
        im.thumbnail((size, size))
        im.save(j["out"], quality=88)
        print("ok", j["out"], im.size)
    except Exception as e:  # keep going: one bad photo must not stop the build
        print("FAILED", j.get("src"), e)
