"""شيل خلفية صور الأصناف (rembg + IS-Net): خدمة محلية على 127.0.0.1 بالنموذج محمّل مرة واحدة.
POST / بصورة (bytes) ← JPEG مربع أبيض والصنف في النص على قده (?keep=1 من غير شيل الخلفية). التشغيل: python cutout.py [port]
النموذج: isnet-general-use (ذروة ~830MB و~2 ثانية). birefnet أدق بس ذروته 6GB فما ينفعش على سيرفر 4GB."""
import io, os, sys, threading
import onnxruntime as ort
from http.server import BaseHTTPRequestHandler, ThreadingHTTPServer
from PIL import Image, ImageOps
from rembg import remove
from rembg.sessions import sessions_class

MODEL = os.environ.get('CUTOUT_MODEL', 'isnet-general-use')
OUT, FILL = 1000, 0.86  # الصنف بياخد 86% من أطول ضلع والباقي هامش أبيض
opts = ort.SessionOptions()
opts.enable_cpu_mem_arena = False  # من غيره الرام بتفضل محجوزة بعد كل صورة
opts.enable_mem_pattern = False
session = next(c for c in sessions_class if c.name() == MODEL)(MODEL, opts)
lock = threading.Lock()  # طلب واحد على النموذج في نفس الوقت (رام السيرفر)


def cutout(raw: bytes, keep: bool = False) -> bytes:
    im = ImageOps.exif_transpose(Image.open(io.BytesIO(raw))).convert('RGB')
    im.thumbnail((1600, 1600))
    if keep:  # الصورة زي ما هي في مربع أبيض
        rgba = im.convert('RGBA')
    else:
        with lock:
            rgba = remove(im, session=session, post_process_mask=True)
    a = rgba.getchannel('A').point(lambda v: 0 if v < 12 else v)
    box = a.getbbox()
    if not box:
        raise ValueError('ما لقيتش منتج واضح في الصورة')
    rgba.putalpha(a)
    item = rgba.crop(box)
    s = (OUT if keep else OUT * FILL) / max(item.size)
    item = item.resize((max(1, round(item.width * s)), max(1, round(item.height * s))), Image.LANCZOS)
    bg = Image.new('RGB', (OUT, OUT), 'white')
    bg.paste(item, ((OUT - item.width) // 2, (OUT - item.height) // 2), item)
    buf = io.BytesIO()
    bg.save(buf, 'JPEG', quality=90, optimize=True)
    return buf.getvalue()


class H(BaseHTTPRequestHandler):
    def do_GET(self):
        self._send(200, b'ok', 'text/plain')

    def do_POST(self):
        n = int(self.headers.get('Content-Length') or 0)
        if not 0 < n <= 15_000_000:
            return self._send(413, 'الصورة كبيرة أوي'.encode(), 'text/plain; charset=utf-8')
        try:
            self._send(200, cutout(self.rfile.read(n), 'keep=1' in self.path), 'image/jpeg')
        except Exception as e:  # صورة بايظة أو مفيش منتج
            self._send(422, str(e).encode(), 'text/plain; charset=utf-8')

    def _send(self, code, body, ctype):
        self.send_response(code)
        self.send_header('Content-Type', ctype)
        self.send_header('Content-Length', str(len(body)))
        self.end_headers()
        self.wfile.write(body)

    def log_message(self, *a):
        pass


if __name__ == '__main__':
    ThreadingHTTPServer(('127.0.0.1', int(sys.argv[1]) if len(sys.argv) > 1 else 7071), H).serve_forever()
