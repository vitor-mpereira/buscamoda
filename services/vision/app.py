import hmac
import json
import logging
import os
from http import HTTPStatus
from pathlib import Path
from threading import Lock

from waitress import serve

from encoder import DIMENSION, FORMATS, MODEL_KEY, MODEL_VERSION, InvalidImage, SiglipEncoder, image_tensor


MAX_BODY_BYTES = 8 * 1024 * 1024
EMBEDDING_PATH = "/internal/v1/embeddings/image"
LOGGER = logging.getLogger(__name__)


def respond(start_response, status, payload, headers=()):
    body = json.dumps(payload, allow_nan=False).encode("utf-8")
    start_response(
        f"{status.value} {status.phrase}",
        [("Content-Type", "application/json"), ("Content-Length", str(len(body))), *headers],
    )
    return [body]


class VisionApplication:
    def __init__(self, token, encoder):
        self.authorization = f"Bearer {token}".encode() if token else b""
        self.encoder = encoder
        self.inference_lock = Lock()

    def __call__(self, environ, start_response):
        status = HTTPStatus
        path = environ["PATH_INFO"]
        method = environ["REQUEST_METHOD"]

        if path == "/healthz" and method == "GET":
            return respond(start_response, status.OK, {"status": "ok"})
        if path == "/readyz" and method == "GET":
            if not self.authorization or self.encoder is None:
                return respond(start_response, status.SERVICE_UNAVAILABLE, {"status": "unavailable"})
            return respond(start_response, status.OK, {"status": "ready"})
        if path != EMBEDDING_PATH:
            return respond(start_response, status.NOT_FOUND, {"error": "not_found"})
        if method != "POST":
            return respond(start_response, status.METHOD_NOT_ALLOWED, {"error": "method_not_allowed"}, [("Allow", "POST")])

        authorization = environ.get("HTTP_AUTHORIZATION", "").encode()
        if not self.authorization or not hmac.compare_digest(authorization, self.authorization):
            return respond(start_response, status.UNAUTHORIZED, {"error": "unauthorized"}, [("WWW-Authenticate", "Bearer")])
        if self.encoder is None:
            return respond(start_response, status.SERVICE_UNAVAILABLE, {"error": "model_unavailable"})
        return self.embed(environ, start_response)

    def embed(self, environ, start_response):
        status = HTTPStatus
        mime = environ.get("CONTENT_TYPE", "").lower()
        if mime not in FORMATS:
            return respond(start_response, status.UNSUPPORTED_MEDIA_TYPE, {"error": "unsupported_media_type"})

        try:
            length = int(environ.get("CONTENT_LENGTH") or 0)
        except ValueError:
            length = 0
        if length > MAX_BODY_BYTES:
            return respond(start_response, status.REQUEST_ENTITY_TOO_LARGE, {"error": "body_too_large"})
        if length <= 0:
            return respond(start_response, status.BAD_REQUEST, {"error": "missing_image"})

        if not self.inference_lock.acquire(blocking=False):
            return respond(start_response, status.SERVICE_UNAVAILABLE, {"error": "inference_busy"})
        try:
            body = environ["wsgi.input"].read(length)
            if len(body) != length:
                raise InvalidImage("incomplete_image")
            vector = self.encoder(image_tensor(body, mime))
            return respond(start_response, status.OK, {
                "model_key": MODEL_KEY,
                "model_version": MODEL_VERSION,
                "dimension": DIMENSION,
                "vector": vector,
            })
        except InvalidImage as error:
            return respond(start_response, status.UNPROCESSABLE_ENTITY, {"error": str(error)})
        except Exception:
            LOGGER.exception("Image inference failed")
            return respond(start_response, status.SERVICE_UNAVAILABLE, {"error": "inference_failed"})
        finally:
            self.inference_lock.release()


if __name__ == "__main__":
    logging.basicConfig(level=logging.INFO)
    token = os.getenv("VISION_INTERNAL_TOKEN", "").strip()
    encoder = None
    if token:
        try:
            encoder = SiglipEncoder(Path("/models"))
        except Exception:
            LOGGER.exception("Could not load SigLIP checkpoint")
    else:
        LOGGER.error("VISION_INTERNAL_TOKEN is required for inference")

    serve(VisionApplication(token, encoder), host="0.0.0.0", port=8000,
          threads=2, max_request_body_size=MAX_BODY_BYTES)
