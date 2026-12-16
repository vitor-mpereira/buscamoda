import hashlib
import io
from pathlib import Path

import numpy as np
import onnxruntime as ort
from PIL import Image, ImageOps


MODEL_KEY = "siglip2-base-patch16-224-int8"
MODEL_VERSION = "dedd1e35000301332db9d8d769b3c0f9d5af72ad"
MODEL_FILENAME = "siglip2-int8.onnx"
MODEL_SHA256 = "0dd31785a2713f1113ef2272472165c69d580473dae38d7b47568ac587795e70"
DIMENSION = 768
IMAGE_SIZE = 224
MAX_PIXELS = 20_000_000
FORMATS = {"image/jpeg": "JPEG", "image/png": "PNG", "image/webp": "WEBP"}


class InvalidImage(ValueError):
    pass


def image_tensor(body: bytes, mime: str) -> np.ndarray:
    try:
        with Image.open(io.BytesIO(body), formats=list(FORMATS.values())) as image:
            if image.format != FORMATS[mime]:
                raise InvalidImage("image_format_mismatch")
            if image.width * image.height > MAX_PIXELS:
                raise InvalidImage("image_too_large")
            if getattr(image, "n_frames", 1) != 1:
                raise InvalidImage("animated_image")
            rgb = ImageOps.exif_transpose(image).convert("RGB")
            resized = rgb.resize((IMAGE_SIZE, IMAGE_SIZE), Image.Resampling.BILINEAR)
            pixels = np.asarray(resized, dtype=np.float32) / 127.5 - 1.0
    except Image.DecompressionBombError:
        raise InvalidImage("image_too_large") from None
    except InvalidImage:
        raise
    except (OSError, SyntaxError, ValueError):
        raise InvalidImage("invalid_image") from None

    return np.ascontiguousarray(pixels.transpose(2, 0, 1)[None, ...])


class SiglipEncoder:
    def __init__(self, model_directory: Path):
        model = model_directory / MODEL_FILENAME
        with model.open("rb") as weights:
            if hashlib.file_digest(weights, "sha256").hexdigest() != MODEL_SHA256:
                raise ValueError("Invalid SigLIP checkpoint checksum")

        options = ort.SessionOptions()
        options.intra_op_num_threads = 2
        options.inter_op_num_threads = 1
        self.session = ort.InferenceSession(
            str(model), sess_options=options, providers=["CPUExecutionProvider"]
        )

    def __call__(self, pixels: np.ndarray) -> list[float]:
        (output,) = self.session.run(["pooler_output"], {"pixel_values": pixels})
        if output.shape != (1, DIMENSION) or not np.isfinite(output).all():
            raise ValueError("Invalid SigLIP output")

        vector = output[0].astype(np.float64)
        norm = np.linalg.norm(vector)
        if not np.isfinite(norm) or norm <= 0:
            raise ValueError("Invalid SigLIP vector norm")

        return (vector / norm).tolist()
