import io
import json
import math
import os
import unittest
from urllib.request import Request, urlopen
from wsgiref.util import setup_testing_defaults
from wsgiref.validate import validator

import numpy as np
from PIL import Image

from app import EMBEDDING_PATH, MAX_BODY_BYTES, VisionApplication
from encoder import DIMENSION, MODEL_KEY, MODEL_VERSION


class VisionTest(unittest.TestCase):
    def setUp(self):
        self.app = VisionApplication("test-token", self.fake_encoder)
        with io.BytesIO() as buffer:
            Image.new("RGB", (32, 16), (255, 0, 0)).save(buffer, "PNG")
            self.image = buffer.getvalue()

    def fake_encoder(self, tensor):
        self.assertEqual((1, 3, 224, 224), tensor.shape)
        self.assertEqual(np.float32, tensor.dtype)
        np.testing.assert_array_equal(tensor[0, :, 0, 0], [1, -1, -1])
        return [1.0] + [0.0] * (DIMENSION - 1)

    def request(self, path=EMBEDDING_PATH, method="POST", **overrides):
        environ = {}
        setup_testing_defaults(environ)
        environ.update({
            "PATH_INFO": path,
            "REQUEST_METHOD": method,
            "QUERY_STRING": "",
            "HTTP_AUTHORIZATION": "Bearer test-token",
            "CONTENT_LENGTH": str(len(self.image)),
            "CONTENT_TYPE": "image/png",
            "wsgi.input": io.BytesIO(self.image),
            **overrides,
        })
        received = []
        response = validator(self.app)(environ, lambda status, headers: received.append(status))
        try:
            return int(received[0].split()[0]), json.loads(b"".join(response))
        finally:
            response.close()

    def test_returns_versioned_vector_for_authenticated_image(self):
        status, data = self.request()
        self.assertEqual(200, status)
        self.assertEqual((MODEL_KEY, MODEL_VERSION), (data["model_key"], data["model_version"]))
        self.assertEqual(DIMENSION, data["dimension"])
        self.assertEqual(DIMENSION, len(data["vector"]))
        self.assertAlmostEqual(1, math.hypot(*data["vector"]))

    def test_rejects_wrong_or_unconfigured_token(self):
        self.assertEqual(401, self.request(HTTP_AUTHORIZATION="Bearer wrong")[0])
        self.app = VisionApplication("", self.fake_encoder)
        self.assertEqual(401, self.request(HTTP_AUTHORIZATION="")[0])
        self.assertEqual(503, self.request("/readyz", "GET")[0])

    def test_separates_liveness_from_model_readiness(self):
        self.assertEqual(200, self.request("/readyz", "GET")[0])
        self.app = VisionApplication("test-token", None)
        self.assertEqual(200, self.request("/healthz", "GET")[0])
        self.assertEqual(503, self.request("/readyz", "GET")[0])
        self.assertEqual(503, self.request()[0])

    def test_rejects_invalid_image_and_request(self):
        self.assertEqual(415, self.request(CONTENT_TYPE="application/json")[0])
        self.assertEqual(413, self.request(CONTENT_LENGTH=str(MAX_BODY_BYTES + 1))[0])
        self.assertEqual(422, self.request(CONTENT_TYPE="image/webp")[0])
        self.assertEqual(422, self.request(CONTENT_LENGTH="4", **{"wsgi.input": io.BytesIO(b"nope")})[0])
        self.assertEqual(405, self.request(method="GET")[0])

    def test_rejects_images_over_the_pixel_limit(self):
        with io.BytesIO() as buffer:
            Image.new("L", (5001, 4000)).save(buffer, "PNG")
            large = buffer.getvalue()
        status, data = self.request(CONTENT_LENGTH=str(len(large)), **{"wsgi.input": io.BytesIO(large)})
        self.assertEqual((422, {"error": "image_too_large"}), (status, data))


@unittest.skipUnless(os.getenv("VISION_SMOKE_TEST") == "1", "Requires a running SigLIP service")
class SiglipSmokeTest(unittest.TestCase):
    def test_fixed_model_returns_distinct_unit_vectors_over_http(self):
        token = os.environ["VISION_INTERNAL_TOKEN"]
        vectors = []
        for color in ("red", "blue"):
            with io.BytesIO() as buffer:
                Image.new("RGB", (64, 48), color).save(buffer, "PNG")
                request = Request(f"http://127.0.0.1:8000{EMBEDDING_PATH}", data=buffer.getvalue(), headers={
                    "Content-Type": "image/png",
                    "Authorization": f"Bearer {token}",
                })
            with urlopen(request, timeout=5) as response:
                data = json.load(response)
            self.assertEqual((MODEL_KEY, MODEL_VERSION), (data["model_key"], data["model_version"]))
            self.assertEqual(DIMENSION, data["dimension"])
            self.assertEqual(DIMENSION, len(data["vector"]))
            self.assertAlmostEqual(1, math.hypot(*data["vector"]), places=6)
            vectors.append(data["vector"])
        self.assertLess(sum(a * b for a, b in zip(*vectors)), 0.999)
