import os

# Silence TensorFlow logs completely
os.environ['TF_CPP_MIN_LOG_LEVEL'] = '3'
os.environ['TF_ENABLE_ONEDNN_OPTS'] = '0'

import sys
import json
import warnings
warnings.filterwarnings("ignore")

# Silence TensorFlow Python warnings
import tensorflow as tf
tf.get_logger().setLevel('ERROR')

import numpy as np

from tensorflow.keras.applications.mobilenet_v2 import (
    MobileNetV2,
    preprocess_input
)

from tensorflow.keras.preprocessing import image

# =========================
# LOAD MODEL ONCE
# =========================
model = MobileNetV2(
    weights='imagenet',
    include_top=False,
    pooling='avg'
)

# =========================
# FEATURE EXTRACTION
# =========================
def extract_features(img_path):

    # Check file exists
    if not os.path.exists(img_path):
        raise FileNotFoundError("Image file not found")

    # Load image
    img = image.load_img(
        img_path,
        target_size=(224, 224)
    )

    # Convert to array
    img_array = image.img_to_array(img)

    # Expand dimensions
    img_array = np.expand_dims(img_array, axis=0)

    # Preprocess
    img_array = preprocess_input(img_array)

    # Predict features
    features = model.predict(
        img_array,
        verbose=0
    )

    # Convert to Python list
    return features.flatten().astype(float).tolist()

# =========================
# MAIN
# =========================
if __name__ == "__main__":

    try:

        # Check argument
        if len(sys.argv) < 2:
            raise Exception("No image path provided")

        image_path = sys.argv[1]

        # Extract features
        features = extract_features(image_path)

        # PURE JSON OUTPUT
        sys.stdout.write(json.dumps(features))
        sys.stdout.flush()

    except Exception as e:

        error_output = {
            "error": str(e)
        }

        sys.stdout.write(json.dumps(error_output))
        sys.stdout.flush()